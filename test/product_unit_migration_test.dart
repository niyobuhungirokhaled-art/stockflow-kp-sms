import 'dart:io';
import 'package:flutter_test/flutter_test.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/services/database_helper.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('adds conversion columns to an existing database without deleting products', () async {
    final directory = await Directory.systemTemp.createTemp('stockflow-unit-migration-');
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(directory.path);
    final existing = await databaseFactory.openDatabase(
      '${directory.path}/stockflow.db',
      options: OpenDatabaseOptions(version: 18, onCreate: (db, version) async {
        await db.execute('CREATE TABLE products (local_id INTEGER PRIMARY KEY, id INTEGER, name TEXT)');
        await db.insert('products', {'local_id': 1, 'id': 100, 'name': 'Existing product'});
      }),
    );
    await existing.close();
    final db = await DatabaseHelper().database;
    try {
      final product = (await db.query('products')).single;
      expect(product['name'], 'Existing product');
      expect(product['purchase_unit_id'], null);
      expect(product['purchase_unit_factor'], 1);
      expect(product['purchase_unit_sell_price'], null);
      expect(product['allows_decimal'], 1);
      expect(await db.getVersion(), 18);
    } finally {
      await db.close();
      await directory.delete(recursive: true);
    }
  });
}
