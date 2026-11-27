import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/services/database_helper.dart';
import 'package:stockflow_kp/services/product_api_service.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  late Directory directory;
  late Database db;
  final helper = DatabaseHelper();

  Map<String, dynamic> product(int id, {String? name}) => {
    'id': id,
    'branch_id': 1,
    'name': name ?? 'Product $id',
    'sku': 'SKU-$id',
    'category': {'id': 10, 'name': 'General'},
    'unit': {'id': 20, 'name': 'Piece', 'short_name': 'pc'},
    'purchase_unit': {'id': 30, 'name': 'Box', 'short_name': 'box'},
    'purchase_unit_factor': 12,
    'stocks': [
      {'branch_id': 1, 'quantity': 5},
    ],
  };

  setUpAll(() async {
    directory = await Directory.systemTemp.createTemp('stockflow-sync-lock-');
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(directory.path);
    SharedPreferences.setMockInitialValues({'current_branch_id': 1});
    db = await helper.database;
  });

  tearDownAll(() async {
    await db.close();
    await directory.delete(recursive: true);
  });

  test(
    '1000-product sync lets inventory reads finish between batches',
    () async {
      var finished = false;
      final counts = <int>[];
      final sync = helper
          .syncProductsFromBackend(List.generate(1000, (i) => product(i + 1)))
          .whenComplete(() => finished = true);
      while (!finished) {
        final rows = await db.rawQuery(
          'SELECT COUNT(*) AS count FROM products',
        );
        counts.add(rows.first['count'] as int);
        await Future<void>.delayed(Duration.zero);
      }
      await sync;
      expect(counts.any((count) => count > 0 && count < 1000), isTrue);
      expect((await db.query('products')).length, 1000);
      final stock = await db.rawQuery(
        'SELECT SUM(quantity) AS quantity FROM product_stocks',
      );
      expect(stock.first['quantity'], 5000);
      final boxes = await db.query('units', where: 'id = ?', whereArgs: [30]);
      expect(boxes, hasLength(1));
    },
    timeout: const Timeout(Duration(seconds: 60)),
  );

  test('overlapping product snapshots finish in request order', () async {
    final first = helper.syncProductsFromBackend(
      List.generate(101, (i) => product(i + 1, name: 'Old ${i + 1}')),
      purgeMissing: false,
    );
    final second = helper.syncProductsFromBackend([
      product(1, name: 'Newest name'),
    ], purgeMissing: false);
    await Future.wait([first, second]);
    final rows = await db.query('products', where: 'id = ?', whereArgs: [1]);
    expect(rows.single['name'], 'Newest name');
    expect((await db.query('products')).length, 1000);
  });

  test('failed sync releases the queue for the next snapshot', () async {
    await db.execute("CREATE TEMP TRIGGER reject_invalid_product BEFORE INSERT ON products WHEN NEW.name = 'Invalid' BEGIN SELECT RAISE(ABORT, 'forced product sync failure'); END");
    final failed = helper.syncProductsFromBackend([
      product(1002, name: 'Invalid'),
    ], purgeMissing: false);
    final failureCheck = expectLater(failed, throwsA(isA<DatabaseException>()));
    final next = helper.syncProductsFromBackend([
      product(1001),
    ], purgeMissing: false);
    await failureCheck;
    await next;
    await db.execute('DROP TRIGGER reject_invalid_product');
    expect(
      await db.query('products', where: 'id = ?', whereArgs: [1001]),
      hasLength(1),
    );
  });
  test('offline tracked opening stock keeps every identifier for later upload', () async {
    final localId = await helper.saveInventoryItem(
      name: 'Tracked phone', category: 'General', sellPrice: 200,
      buyPrice: 100, sku: 'TRACKED-1', barcode: '', openingStock: 2,
      alertLevel: 1, description: '', isOnlineVisible: false, isService: 0,
      trackSerials: true, allowsDecimal: false,
      openingSerialEntries: '000001,000002\nSN-2',
    );
    final pending = (await helper.getUnsyncedProducts()).singleWhere((item) => item['local_id'] == localId);
    expect(pending['track_serials'], 1);
    expect(pending['opening_serial_entries'], '000001,000002\nSN-2');
    expect(pending['stock'], 2);
    final payload = await ProductApiService.productUnitPayload(pending);
    expect(payload['track_serials'], isTrue);
    expect(payload['serial_entries'], '000001,000002\nSN-2');
    expect(payload['allows_decimal'], isFalse);
  });

}
