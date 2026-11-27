import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/superadmin/dashboard_ui.dart';

void main() {
  const titles = [
    'Overview',
    'Businesses',
    'Plans',
    'Payments',
    'Customers & Visits',
    'Income & Expenses',
  ];
  const icons = [
    Icons.dashboard_outlined,
    Icons.storefront_outlined,
    Icons.workspace_premium_outlined,
    Icons.receipt_long_outlined,
    Icons.people_outline,
    Icons.account_balance_wallet_outlined,
  ];
  for (final width in [390.0, 1024.0, 1440.0]) {
    testWidgets('dashboard fits $width and navigation remains usable', (
      tester,
    ) async {
      tester.view.physicalSize = Size(width, 1100);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      int? destination;
      await tester.pumpWidget(
        MaterialApp(
          home: AdminDashboardShell(
            selected: 0,
            titles: titles,
            icons: icons,
            name: 'System Administrator',
            onSelect: (index) => destination = index,
            onRefresh: () {},
            onLogout: () {},
            child: AdminOverview(
              stats: const {
                'total_businesses': 30,
                'active_businesses': 28,
                'suspended_businesses': 2,
                'total_users': 156,
                'active_plans': 4,
                'pending_payments': 3,
                'approved_revenue': 1250000,
              },
              onSelect: (index) => destination = index,
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
      if (width < 850) {
        expect(find.byType(NavigationBar), findsOneWidget);
        await tester.tap(find.byType(NavigationDestination).at(4));
        await tester.pumpAndSettle();
        expect(destination, 4);
        await tester.tap(find.byTooltip('Open menu'));
        await tester.pumpAndSettle();
      }
      await tester.tap(find.text('Customers & Visits'));
      await tester.pumpAndSettle();
      expect(destination, 4);
      expect(tester.takeException(), isNull);
    });
  }

  testWidgets('dark overview handles an empty platform', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: ThemeData.dark(),
        home: AdminDashboardShell(
          selected: 0,
          titles: titles,
          icons: icons,
          name: '',
          onSelect: (_) {},
          child: AdminOverview(stats: const {}, onSelect: (_) {}),
        ),
      ),
    );
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(
      find.text('No businesses registered yet.'),
      300,
      scrollable: find.byType(Scrollable).last,
    );
    expect(find.text('No businesses registered yet.'), findsOneWidget);
    expect(tester.takeException(), isNull);
  });
}
