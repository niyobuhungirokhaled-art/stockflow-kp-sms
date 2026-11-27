import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/services/database_helper.dart';
import 'package:stockflow_kp/utils/sale_units.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  test(
    'offline package sales deduct base stock and retain unit data for sync',
    () async {
      SharedPreferences.setMockInitialValues({'current_branch_id': 1});
      final directory = await Directory.systemTemp.createTemp(
        'offline-unit-sale-',
      );
      sqfliteFfiInit();
      databaseFactory = databaseFactoryFfi;
      await databaseFactory.setDatabasesPath(directory.path);
      final helper = DatabaseHelper();
      final db = await helper.database;
      addTearDown(() async {
        await db.close();
        await directory.delete(recursive: true);
      });
      final localId = await helper.saveInventoryItem(
        name: 'Box of pieces',
        category: 'General',
        sellPrice: 3000,
        buyPrice: 2000,
        sku: 'BOX-1',
        barcode: '',
        openingStock: 30,
        alertLevel: 5,
        description: '',
        isOnlineVisible: false,
        isService: 0,
        unit: 'Pieces',
        purchaseUnit: 'Box',
        purchaseUnitFactor: 12,
        purchaseUnitSellPrice: 30000,
        allowsDecimal: false,
      );
      final raw = (await helper.getInventoryItems(branchId: 1)).first;
      final item = <String, dynamic>{
        ...SaleUnits.metadata(raw),
        'productId': raw['id'],
        'productLocalId': localId,
        'name': raw['name'],
        'price': raw['price'],
        'stock': raw['stock'],
        'unit': raw['unit'],
      };
      final box = SaleUnits.line(item, SaleUnits.options(item).first, 2, 30000);
    final pieces = SaleUnits.line(item, SaleUnits.options(item).last, 5, 3000);
      await db.execute("CREATE TRIGGER reject_stock_update BEFORE UPDATE ON product_stocks BEGIN SELECT RAISE(ABORT, 'forced stock failure'); END");
      await expectLater(
        helper.saveOfflineSale(
          saleData: {'branch_id': 1, 'sale_date': '2026-10-22'},
          billingItems: [box],
        ),
        throwsException,
      );
      expect((await db.query('sales')), isEmpty);
      expect((await helper.getInventoryItems(branchId: 1)).first['stock'], 30);
      await db.execute('DROP TRIGGER reject_stock_update');
      final sale = await helper.saveOfflineSale(
        saleData: {
          'client_request_id': 'sale-retry-test',
          'branch_id': 1,
          'sale_date': '2026-10-16',
        'total_amount': 75000,
        'paid_amount': 75000,
          'payment_method': 'cash',
          'payment_status': 'paid',
          'sale_status': 'completed',
        },
      billingItems: [box, pieces],
      );
      for (final paid in [0, 30, 100]) {
        final credit = await helper.saveOfflineSale(
          saleData: {'branch_id': 1, 'sale_date': '2026-10-16', 'total_amount': 100, 'paid_amount': paid, 'payment_status': 'due'},
          billingItems: [],
        );
        expect(credit['due_amount'], 100 - paid);
      }
      final stock =
          (await helper.getInventoryItems(branchId: 1)).first['stock'];
    expect(stock, 1);
      final stored = (sale['items'] as List).first;
      expect(stored['quantity'], 24);
      expect(stored['price'], 2500);
      expect(stored['input_quantity'], 2);
      expect(stored['input_price'], 30000);
      expect(stored['input_unit_name'], 'Box');
      final queued = await helper.getUnsyncedSales();
      expect(queued.first['raw_payload'], contains('sale-retry-test'));
      final replay = await helper.prepareSaleSyncPayload(sale['local_id'] as int, {
        'branch_id': 1, 'items': [{'product_id': 1, 'quantity': 29, 'price': 1000}],
      });
      final retried = await helper.prepareSaleSyncPayload(sale['local_id'] as int, {
        'branch_id': 1, 'items': [{'product_id': 1, 'quantity': 999, 'price': 1000}],
      });
      expect(replay['client_request_id'], 'sale-retry-test');
      expect(retried, replay);

      expect(
        (queued.first['items'] as List).first['sale_unit_local_id'],
        raw['purchase_unit_id'],
      );
    },
  );
}
