import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/screen/item_details_page.dart';
import 'package:stockflow_kp/services/database_helper.dart';

void main() {
  testWidgets('long product values fit a narrow item details screen', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(360, 800);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    SharedPreferences.setMockInitialValues({});
    late Directory directory;
    await tester.runAsync(() async {
      directory = await Directory.systemTemp.createTemp('item-layout-');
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
        home: ItemDetailsPage(
          item: {
            'local_id': 1,
            'name': 'A long product name for the inventory screen',
            'category': 'Electrical supplies and construction materials',
            'unit': 'Pieces in warehouse',
            'stock': 1234567.25,
            'rawSalesPrice': 12500000,
            'rawPurchasePrice': 9678000,
          },
        ),
      ),
    );
    await tester.runAsync(() async {
      await Future<void>.delayed(const Duration(milliseconds: 150));
    });
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
    for (final width in [745.0, 1040.0, 1440.0]) {
      tester.view.physicalSize = Size(width, 900);
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull, reason: 'Screen width $width');
    }
    await tester.pumpWidget(const SizedBox.shrink());
  });
}
