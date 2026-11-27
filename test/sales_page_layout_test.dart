import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'package:stockflow_kp/models/business_owner.dart';
import 'package:stockflow_kp/screen/sales_page.dart';
import 'package:stockflow_kp/services/database_helper.dart';
import 'package:stockflow_kp/widgets/sales_transaction_card.dart';
import 'package:stockflow_kp/widgets/sales_category_tabs.dart';

void main() {
  testWidgets('sales page adapts to available space and filters cached sales', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(390, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    SharedPreferences.setMockInitialValues({});
    late Directory directory;
    await tester.runAsync(() async {
      directory = await Directory.systemTemp.createTemp('sales-layout-');
      sqfliteFfiInit();
      databaseFactory = databaseFactoryFfi;
      await databaseFactory.setDatabasesPath(directory.path);
      await DatabaseHelper().saveOwner(
        BusinessOwner(
          userId: 1,
          name: 'Owner',
          email: 'owner@example.test',
          role: 'business_owner',
          businessId: 1,
          token: '',
          currency: 'TSh',
          businessType: 'Retail',
        ),
      );
      await DatabaseHelper().saveSales([
        for (var i = 1; i <= 3; i++)
          {
            'id': i,
            'sale_no': 'SAL-00$i',
            'sale_date': '2026-11-0$i',
            'total': i * 1000,
            'payment_status': 'paid',
            'customer': {'name': i == 1 ? 'Amina' : 'Juma'},
            'items': [
              {'name': i == 1 ? 'Cable' : 'Charger', 'quantity': 2.5},
            ],
          },
        {
          'id': 4,
          'sale_no': 'PRF-004',
          'sale_date': '2026-11-04',
          'total': 4000,
          'sale_status': 'proforma',
        },
        {
          'id': 5,
          'sale_no': 'SAL-005',
          'sale_date': '2026-11-05',
          'total': 5000,
          'sale_status': 'returned',
        },
      ]);
    });
    addTearDown(() async {
      await (await DatabaseHelper().database).close();
      await directory.delete(recursive: true);
    });
    Widget app(double scale) => MaterialApp(
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      supportedLocales: AppLocalizations.supportedLocales,
      locale: const Locale('en'),
      builder:
          (context, child) => MediaQuery(
            data: MediaQuery.of(
              context,
            ).copyWith(textScaler: TextScaler.linear(scale)),
            child: child!,
          ),
      home: const SalesPage(showDesktopSidebar: false),
    );
    await tester.pumpWidget(app(1));
    await tester.runAsync(() async {
      await Future<void>.delayed(const Duration(milliseconds: 300));
    });
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    await tester.enterText(find.byType(TextField), 'amina cable');
    await tester.pumpAndSettle();
    expect(find.text('1 / 5 sales'), findsOneWidget);
    expect(
      tester
          .widget<SalesCategoryTabs>(find.byType(SalesCategoryTabs))
          .counts[SalesCategory.quotations],
      0,
    );
    await tester.scrollUntilVisible(
      find.byType(SalesTransactionCard),
      150,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('Amina'), findsOneWidget);
    await tester.drag(find.byType(CustomScrollView), const Offset(0, 800));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Clear search'));
    await tester.pumpAndSettle();
    final tabs = tester.widget<SalesCategoryTabs>(
      find.byType(SalesCategoryTabs),
    );
    expect(tabs.counts, {
      SalesCategory.sales: 3,
      SalesCategory.quotations: 1,
      SalesCategory.returns: 1,
    });
    for (final category in [SalesCategory.quotations, SalesCategory.returns]) {
      await tester.ensureVisible(
        find.byKey(ValueKey('sales-category-${category.name}')),
      );
      await tester.tap(find.byKey(ValueKey('sales-category-${category.name}')));
      await tester.pumpAndSettle();
      expect(find.text('1 / 5 sales'), findsOneWidget);
      final card = tester.widget<SalesTransactionCard>(
        find.byType(SalesTransactionCard).first,
      );
      expect(
        card.transaction['status'],
        category == SalesCategory.quotations ? 'proforma' : 'returned',
      );
    }
    await tester.tap(find.byKey(const ValueKey('sales-category-sales')));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Sort sales'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Lowest amount').last);
    await tester.pumpAndSettle();
    final cards = tester.widgetList<SalesTransactionCard>(
      find.byType(SalesTransactionCard),
    );
    expect(cards.first.transaction['sale_no'], 'SAL-001');
    for (final size in [
      const Size(320, 568),
      const Size(900, 500),
      const Size(1280, 900),
    ]) {
      tester.view.physicalSize = size;
      await tester.pumpWidget(app(1));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull, reason: 'Screen $size');
    }
    tester.view.physicalSize = const Size(320, 568);
    await tester.pumpWidget(app(2));
    await tester.pumpAndSettle();

    expect(
      tester.takeException(),
      isNull,
      reason: 'Large text on a narrow screen',
    );
    await tester.pumpWidget(const SizedBox.shrink());
    // Let SQLite operations finish before closing the fixture database, then
    // advance outstanding request timeout timers after the page is disposed.
    await tester.runAsync(() async {
      await Future<void>.delayed(const Duration(milliseconds: 300));
    });
    await tester.pump(const Duration(seconds: 15));
    await tester.runAsync(() async {
      await Future<void>.delayed(const Duration(milliseconds: 300));
    });
    await tester.pump(const Duration(seconds: 15));
  });
}
