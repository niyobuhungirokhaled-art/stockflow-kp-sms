import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/models/business_owner.dart';
import 'package:stockflow_kp/services/database_helper.dart';
import 'package:stockflow_kp/services/product_api_service.dart';
import 'package:stockflow_kp/services/sales_catalog_sync.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  late Directory directory;
  late Database db;

  setUpAll(() async {
    SharedPreferences.setMockInitialValues({'current_branch_id': 4});
    directory = await Directory.systemTemp.createTemp('sales-catalog-');
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(directory.path);
    db = await DatabaseHelper().database;
    await DatabaseHelper().saveOwner(
      BusinessOwner(
        userId: 1,
        name: 'Cashier',
        email: 'cashier@example.test',
        role: 'business_owner',
        businessId: 1,
        branchId: 4,
        token: 'test-token',
        currency: 'TZS',
        businessType: 'pos',
      ),
    );
  });

  tearDownAll(() async {
    await db.close();
    await directory.delete(recursive: true);
  });

  test(
    'a product added on another device is cached by Sales without opening Inventory',
    () async {
      final result = await http.runWithClient(
        () => SalesCatalogSync().refresh(branchId: 4),
        () => MockClient((request) async {
          expect(request.url.queryParameters['branch_id'], '4');
          expect(request.headers['Authorization'], 'Bearer test-token');
          return http.Response(
            jsonEncode({
              'data': [
                {
                  'id': 9,
                  'name': 'Added on another device',
                  'branch_id': 4,
                  'sell_price': 200,
                  'sku': 'REMOTE-9',
                  'stocks': [
                    {'branch_id': 4, 'quantity': 12},
                  ],
                },
              ],
              'last_page': 1,
            }),
            200,
          );
        }),
      );
      expect(result.isSuccess, isTrue);
      final items = await DatabaseHelper().getInventoryItems(branchId: 4);
      expect(items.single['name'], 'Added on another device');
      expect(items.single['stock'], 12);
    },
  );

  test(
    'failure on a later page cannot return a successful partial stock snapshot',
    () async {
      final result = await http.runWithClient(
        () => ProductApiService.fetchProductsFromBackend(branchId: 4),
        () => MockClient((request) async {
          if (request.url.queryParameters['page'] == '1') {
            return http.Response(
              jsonEncode({
                'data': [
                  {'id': 9},
                ],
                'last_page': 2,
              }),
              200,
            );
          }
          return http.Response(jsonEncode({'message': 'Unavailable'}), 503);
        }),
      );
      expect(result.isSuccess, isFalse);
      expect(result.data, isNull);
      expect(
        (await DatabaseHelper().getInventoryItems(branchId: 4)).single['stock'],
        12,
      );
    },
  );

  test('unexpected empty pages and malformed responses are rejected', () async {
    for (final body in [
      {'data': [], 'last_page': 2},
      {'message': 'Not a product catalog'},
    ]) {
      final result = await http.runWithClient(
        () => ProductApiService.fetchProductsFromBackend(branchId: 4),
        () => MockClient((_) async => http.Response(jsonEncode(body), 200)),
      );
      expect(result.isSuccess, isFalse);
    }
  });
}
