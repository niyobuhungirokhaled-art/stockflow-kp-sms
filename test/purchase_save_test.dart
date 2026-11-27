import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:stockflow_kp/screen/add_purchase_page.dart';
import 'package:stockflow_kp/services/database_helper.dart';

void main() {
  testWidgets(
    'Confirm submits once and keeps the form when the server rejects a device',
    (tester) async {
      SharedPreferences.setMockInitialValues({'current_branch_id': 44});
      late Directory directory;
      late Database db;
      await tester.runAsync(() async {
        directory = await Directory.systemTemp.createTemp('purchase-save-');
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
              home: AddPurchasePage(
                editPurchase: {
                  'id': 127,
                  'store_status': 'draft',
                  'purchase_date': '2026-10-20',
                  'items': [
                    {
                      'product_id': 4061,
                      'product_name': 'Phone',
                      'quantity': 1.0,
                      'buy_price': 8000.0,
                      'serial_entries': [
                        ['001', '002'],
                      ],
                    },
                  ],
                },
              ),
            ),
          );
          await tester.runAsync(() async {
            await Future<void>.delayed(const Duration(milliseconds: 200));
          });
          await tester.pumpAndSettle();
          await tester.ensureVisible(find.text('Receive Purchase Stock'));
          await tester.tap(find.text('Receive Purchase Stock'));
          await tester.pumpAndSettle();
          await tester.tap(find.text('Confirm'));
          await tester.runAsync(() async {
            await Future<void>.delayed(const Duration(milliseconds: 200));
          });
          await tester.pumpAndSettle();
          expect(submissions, 1);
          expect(find.text('This IMEI is already registered.'), findsOneWidget);
          expect(find.byType(AddPurchasePage), findsOneWidget);
          final button = tester.widget<ElevatedButton>(
            find.widgetWithText(ElevatedButton, 'Receive Purchase Stock'),
          );
          expect(button.onPressed, isNotNull);
          expect(tester.takeException(), isNull);
          await tester.runAsync(() async {
            expect(await db.query('purchases'), isEmpty);
            expect(await db.query('product_stocks'), isEmpty);
          });
          await tester.pumpWidget(const SizedBox.shrink());
        },
        () => MockClient((request) async {
          if (request.method == 'PUT') {
            submissions++;
            final payload = jsonDecode(request.body) as Map;
            expect(payload['items'][0]['serial_entries'], '001, 002');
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
          return http.Response('{"data":[]}', 404);
        }),
      );
    },
  );
}
