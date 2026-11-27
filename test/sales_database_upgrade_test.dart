import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/services/database_helper.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  test('upgrade preserves pending sales and their request ID', () async {
    SharedPreferences.setMockInitialValues({});
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    final dir = await Directory.systemTemp.createTemp('stockflow-upgrade-');
    await databaseFactory.setDatabasesPath(dir.path);
    final path = '${dir.path}/stockflow.db';
    final old = await openDatabase(path, version: 18, onCreate: (db, _) async {
      await db.execute('CREATE TABLE sales (local_id INTEGER PRIMARY KEY, id INTEGER, branch_id INTEGER, sale_no TEXT, total REAL, paid_amount REAL, due_amount REAL, payment_status TEXT, sale_status TEXT, raw_items TEXT, raw_payload TEXT, is_synced INTEGER, sync_action TEXT)');
      await db.insert('sales', {'local_id': 7, 'branch_id': 1, 'sale_no': 'OFFLINE-7', 'total': 100, 'paid_amount': 0, 'due_amount': 0, 'raw_items': '[]', 'raw_payload': '{"client_request_id":"old-id"}', 'is_synced': 0, 'sync_action': 'create'});
    });
    await old.close();
    final helper = DatabaseHelper();
    final db = await helper.database;
    final sales = await helper.getUnsyncedSales();
    expect(sales.single['local_id'], 7);
    expect(sales.single['raw_payload'], contains('old-id'));
    expect((await helper.getSales()).single['due_amount'], 100);
    expect((await db.query('sales')).single['due_amount'], 0);
    await helper.recordSaleSyncFailure(7, review: true, error: 'invalid stock');
    expect(await helper.getUnsyncedSales(), isEmpty);
    final rejected = (await db.query('sales', where: 'local_id = ?', whereArgs: [7])).single;
    expect(rejected['sync_state'], 'requires_review');
    expect(rejected['sync_error'], 'invalid stock');
    expect(rejected['raw_payload'], contains('old-id'));
    await helper.retrySaleSync(7);
    expect((await helper.getUnsyncedSales()).single['local_id'], 7);
    await db.insert('sales', {'local_id': 8, 'id': 77, 'is_synced': 1});
    await helper.markSaleAsSynced(7, 77, 'S-77', remoteSale: {'total': 100, 'paid_amount': 20, 'due_amount': 80, 'payment_status': 'partial'});
    final synced = (await db.query('sales', where: 'local_id = ?', whereArgs: [7])).single;
    expect(synced['id'], 77);
    expect(synced['due_amount'], 80);
    expect(synced['sync_state'], 'synced');
    expect((await db.query('sales')).length, 1);
    await db.close();
    await dir.delete(recursive: true);
  });
}
