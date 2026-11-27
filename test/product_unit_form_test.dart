import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/screen/add_item_page.dart';
import 'package:stockflow_kp/services/database_helper.dart';

void main() {
  testWidgets(
    'opens large units first and keeps their selling price independent',
    (tester) async {
      SharedPreferences.setMockInitialValues({});
      late Directory directory;
      await tester.runAsync(() async {
        directory = await Directory.systemTemp.createTemp('product-unit-form-');
        sqfliteFfiInit();
        databaseFactory = databaseFactoryFfi;
        await databaseFactory.setDatabasesPath(directory.path);
        await DatabaseHelper().database;
      });
      addTearDown(() async {
        await (await DatabaseHelper().database).close();
        await directory.delete(recursive: true);
      });

      await tester.pumpWidget(
        const MaterialApp(
          home: AddItemPage(
            itemToEdit: {
              'name': 'Packaged item',
              'is_service': false,
              'unit': 'Pieces',
              'purchase_unit_name': 'Box',
              'purchase_unit_factor': 12,
              'purchase_unit_sell_price': 30000,
              'rawPurchasePrice': 2000,
              'rawSalesPrice': 3000,
              'allows_decimal': false,
              'stock_alert_level': 10,
            },
          ),
        ),
      );
      await tester.runAsync(() async {
        await Future<void>.delayed(const Duration(milliseconds: 150));
      });
      await tester.pumpAndSettle();

      expect(find.text('Large unit'), findsOneWidget);
      expect(find.text('Small unit'), findsOneWidget);
      expect(find.text('1 Box = 12 Pieces'), findsOneWidget);
      expect(
        tester.getTopLeft(find.text('Large unit')).dy,
        lessThan(tester.getTopLeft(find.text('Small unit')).dy),
      );

      TextField fieldWith(String text) => tester
          .widgetList<TextField>(find.byType(TextField))
          .firstWhere((field) => field.controller?.text == text);
      expect(fieldWith('24000.00').controller!.text, '24000.00');
      expect(find.text('Buying Price / Box (TZS)'), findsOneWidget);
      expect(find.text('Selling Price / Box (TZS)'), findsOneWidget);
      expect(find.text('Selling Price / Pieces (TZS)'), findsOneWidget);

      final smallPrice = find.byWidget(fieldWith('3000'));
      await tester.ensureVisible(smallPrice);
      await tester.enterText(smallPrice, '3500');
      await tester.pump();
      expect(fieldWith('30000').controller!.text, '30000');
      expect(find.text('= TZS 2000.00 / Pieces'), findsOneWidget);
      expect(tester.takeException(), isNull);
      await tester.pumpWidget(const SizedBox.shrink());
    },
  );
}
