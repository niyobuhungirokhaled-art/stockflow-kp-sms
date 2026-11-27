import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/screen/item_details_page.dart';
import 'package:stockflow_kp/services/database_helper.dart';

void main() {
  testWidgets(
    'tracked Add Stock validates device rows and displays server errors inside the sheet',
    (tester) async {
      SharedPreferences.setMockInitialValues({'current_branch_id': 44});
      late Directory directory;
      late Database db;
      await tester.runAsync(() async {
        directory = await Directory.systemTemp.createTemp('item-stock-add-');
        sqfliteFfiInit();
        databaseFactory = databaseFactoryFfi;
        await databaseFactory.setDatabasesPath(directory.path);
        db = await DatabaseHelper().database;
      });
      addTearDown(() async {
        await db.close();
        await directory.delete(recursive: true);
      });
      var submissions = 0;
      await http.runWithClient(
        () async {
          await tester.pumpWidget(
            const MaterialApp(
              home: ItemDetailsPage(
                item: {
                  'id': 4061,
                  'local_id': 1,
                  'name': 'Tracked phone',
                  'stock': 0.0,
                  'unit': 'pcs',
                  'category': 'Phones',
                  'track_serials': true,
                  'rawSalesPrice': 10000.0,
                  'rawPurchasePrice': 8000.0,
                },
              ),
            ),
          );
          await tester.runAsync(() async {
            await Future<void>.delayed(const Duration(milliseconds: 200));
          });
          await tester.pumpAndSettle();
          await tester.tap(find.text('Add Stock (+)'));
          await tester.runAsync(() async {
            await Future<void>.delayed(const Duration(milliseconds: 200));
          });
          await tester.pumpAndSettle();
          expect(find.text('IMEI / Serial numbers *'), findsOneWidget);
          final quantity = find.byWidgetPredicate(
            (widget) =>
                widget is TextField &&
                widget.decoration?.labelText == 'Quantity *',
          );
          final identifiers = find.byWidgetPredicate(
            (widget) => widget is TextField && widget.maxLines == 4,
          );
          await tester.enterText(quantity, '2');
          await tester.enterText(identifiers, '001');
          await tester.ensureVisible(find.text('Confirm Add Stock'));
          await tester.tap(find.text('Confirm Add Stock'));
          await tester.pumpAndSettle();
          expect(submissions, 0);
          expect(
            find.text(
              'Enter 2.0 new devices, one per line, with unique IMEI/serial numbers.',
            ),
            findsOneWidget,
          );
          await tester.ensureVisible(identifiers);
          await tester.enterText(identifiers, '001\n002');
          await tester.ensureVisible(find.text('Confirm Add Stock'));
          await tester.tap(find.text('Confirm Add Stock'));
          await tester.runAsync(() async {
            await Future<void>.delayed(const Duration(milliseconds: 200));
          });
          await tester.pumpAndSettle();
          expect(submissions, 1);
          expect(find.text('This IMEI is already registered.'), findsOneWidget);
          expect(find.text('Confirm Add Stock'), findsOneWidget);
          expect(tester.takeException(), isNull);
          await tester.pumpWidget(const SizedBox.shrink());
        },
        () => MockClient((request) async {
          if (request.method == 'POST') {
            submissions++;
            final payload = jsonDecode(request.body) as Map;
            expect(payload['serial_entries'], '001\n002');
            expect(payload['purchase_item_id'], 500);
            return http.Response(
              jsonEncode({
                'message': 'Validation failed',
                'errors': {
                  'serial_entries': ['This IMEI is already registered.'],
                },
              }),
              422,
            );
          }
          if (request.url.path.endsWith('/purchases')) {
            return http.Response(
              jsonEncode({
                'data': [
                  {
                    'id': 155,
                    'purchase_no': 'PUR-00002',
                    'store_status': 'active',
                    'items': [
                      {
                        'id': 500,
                        'product_id': 4061,
                        'quantity': 1,
                        'remaining_qty': 0,
                        'buy_price': 8000,
                      },
                    ],
                  },
                ],
              }),
              200,
            );
          }
          return http.Response('{"message":"Not found"}', 404);
        }),
      );
    },
  );
}
