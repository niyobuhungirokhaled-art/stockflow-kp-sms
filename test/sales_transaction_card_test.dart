import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/widgets/sales_transaction_card.dart';

void main() {
  test(
    'offline item summaries preserve fractional sale quantities and units',
    () {
      expect(
        SalesTransactionCard.itemSummary({
          'raw_items':
              '[{"name":"Cable","quantity":25,"input_quantity":2.5,"input_unit_name":"Roll"}]',
        }),
        'Cable × 2.5 Roll',
      );
      expect(SalesTransactionCard.itemSummary({'raw_items': 'invalid'}), '');
      expect(
        SalesTransactionCard.itemSkus({
          'items': [
            {
              'product': {'name': 'Cable', 'sku': 'CB-001'},
            },
            null,
          ],
        }),
        'CB-001',
      );
    },
  );

  for (final width in [320.0, 600.0, 820.0, 1280.0]) {
    for (final scale in [1.0, 2.0]) {
      testWidgets(
        'sale fits width $width at text scale $scale and opens details',
        (tester) async {
          tester.view.physicalSize = Size(width, 900);
          tester.view.devicePixelRatio = 1;
          addTearDown(tester.view.resetPhysicalSize);
          addTearDown(tester.view.resetDevicePixelRatio);
          var opened = false;
          await tester.pumpWidget(
            MaterialApp(
              theme: ThemeData(
                brightness: scale == 2 ? Brightness.dark : Brightness.light,
              ),
              home: MediaQuery(
                data: MediaQueryData(
                  size: Size(width, 900),
                  textScaler: TextScaler.linear(scale),
                ),
                child: Scaffold(
                  body: SingleChildScrollView(
                    child: SalesTransactionCard(
                      wide: width >= 800 && scale == 1,
                      onTap: () => opened = true,
                      transaction: {
                        'title': 'Sale #OFFLINE-SAL-12345678901234567890',
                        'subtitle':
                            'A very long customer and business name for narrow screens',
                        'amount': 1234567890123.0,
                        'date': DateTime(2026, 11, 10, 15, 45),
                        'status': 'partially_paid',
                        'creator':
                            'A very long employee name responsible for the sale',
                        'serial_numbers': [
                          '1234567890123456789012345678901234567890',
                          '09876543210987654321',
                        ],
                        'raw_tx': {
                          'is_synced': 0,
                          'items': [
                            {'name': 'A long product name', 'quantity': 2.5},
                          ],
                          'items_sum_total_cost': 100000000000,
                          'items_sum_subtotal': 120000000000,
                          'items_sum_profit_amount': 20000000000,
                        },
                      },
                    ),
                  ),
                ),
              ),
            ),
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);
          expect(find.text('Pending sync'), findsOneWidget);
          await tester.tap(find.byType(InkWell).first);
          expect(opened, isTrue);
        },
      );
    }
  }
}
