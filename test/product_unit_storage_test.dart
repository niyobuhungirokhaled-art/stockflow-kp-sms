import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/services/database_helper.dart';
import 'package:stockflow_kp/services/product_api_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test(
    'product conversion survives local edits, API caching and offline payload mapping',
    () async {
      final directory = await Directory.systemTemp.createTemp(
        'stockflow-product-units-',
      );
      sqfliteFfiInit();
      databaseFactory = databaseFactoryFfi;
      await databaseFactory.setDatabasesPath(directory.path);
      SharedPreferences.setMockInitialValues({'current_branch_id': 37});
      final helper = DatabaseHelper();
      final db = await helper.database;
      try {
        await helper.saveUnitLocally(
          name: 'Piece',
          shortName: 'pc',
          remoteId: 71,
        );
        await helper.saveUnitLocally(
          name: 'Box',
          shortName: 'box',
          remoteId: 91,
        );
        final id = await helper.saveInventoryItem(
          name: 'Soap',
          category: 'General',
          unit: 'Piece',
          purchaseUnit: 'Box',
          purchaseUnitFactor: 12,
          purchaseUnitSellPrice: 10000,
          allowsDecimal: false,
          sellPrice: 1000,
          buyPrice: 600,
          sku: 'SOAP',
          barcode: '',
          openingStock: 24,
          alertLevel: 6,
          description: '',
          isOnlineVisible: false,
          isService: 0,
        );
        var rows = await db.query(
          'products',
          where: 'local_id = ?',
          whereArgs: [id],
        );
        var payload = await ProductApiService.productUnitPayload(rows.first);
        expect(payload['unit_id'], 71);
        expect(payload['purchase_unit_id'], 91);
        expect(payload['purchase_unit_factor'], 12);
        expect(payload['purchase_unit_sell_price'], 10000);
        expect(payload['allows_decimal'], false);
        expect(
          (await helper.getUnsyncedProducts()).first['purchase_unit_factor'],
          12,
        );
        expect(
          (await helper.getInventoryItems(
            branchId: 37,
          )).first['purchase_unit_name'],
          'Box',
        );

        await helper.markProductAsSynced(id, 500);
        await helper.syncProductsFromBackend([
          {
            'id': 500,
            'name': 'Soap',
            'sku': 'SOAP',
            'branch_id': 37,
            'unit': {'id': 71, 'name': 'Piece', 'short_name': 'pc'},
            'purchase_unit': {'id': 91, 'name': 'Box', 'short_name': 'box'},
            'purchase_unit_id': 91,
            'purchase_unit_factor': '12.000000',
            'purchase_unit_sell_price': '10000.00',
            'allows_decimal': false,
            'sell_price': 1000,
            'buy_price': 600,
            'status': 'active',
            'stocks': [
              {'branch_id': 37, 'quantity': 24},
            ],
          },
        ], purgeMissing: false);
        final inventory = (await helper.getInventoryItems(branchId: 37)).first;
        expect(inventory['purchase_unit_name'], 'Box');
        expect(inventory['purchase_unit_factor'], 12);
        expect(inventory['stock'], 24);
        expect(inventory['price'], 1000);

        await helper.updateInventoryItem(
          localId: id,
          name: 'Soap',
          category: 'General',
          unit: 'Piece',
          purchaseUnit: 'Box',
          purchaseUnitFactor: 10,
          purchaseUnitSellPrice: 8500,
          allowsDecimal: false,
          sellPrice: 1000,
          buyPrice: 600,
          sku: 'SOAP',
          barcode: '',
          alertLevel: 6,
          description: '',
          isOnlineVisible: false,
          isService: 0,
        );
        rows = await helper.getUnsyncedProducts();
        payload = await ProductApiService.productUnitPayload(rows.first);
        expect(payload['purchase_unit_factor'], 10);
        expect(payload['purchase_unit_sell_price'], 8500);
        expect(payload['purchase_unit_id'], 91);
        expect(
          (await helper.getInventoryItems(branchId: 37)).first['stock'],
          24,
        );

        await helper.updateInventoryItem(
          localId: id,
          name: 'Soap',
          category: 'General',
          unit: 'Piece',
          allowsDecimal: false,
          sellPrice: 1000,
          buyPrice: 600,
          sku: 'SOAP',
          barcode: '',
          alertLevel: 6,
          description: '',
          isOnlineVisible: false,
          isService: 0,
        );
        rows = await helper.getUnsyncedProducts();
        payload = await ProductApiService.productUnitPayload(rows.first);
        expect(payload['purchase_unit_id'], '');
        expect(payload['purchase_unit_sell_price'], '');
        expect(payload['purchase_unit_factor'], 1);
      } finally {
        await db.close();
        await directory.delete(recursive: true);
      }
    },
  );
}
