import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/utils/purchase_serials.dart';

void main() {
  test(
    'nested purchase identifiers retain device grouping and leading zeros',
    () {
      expect(
        purchaseSerialLines({
          'serial_entries': [
            ['001', '002'],
            ['SN3'],
          ],
        }),
        ['001 / 002', 'SN3'],
      );
      expect(
        purchaseSerialLines({
          'serial_entries': '[["001","002"],["SN3"]]',
        }, separator: ', '),
        ['001, 002', 'SN3'],
      );
    },
  );
  test('device records use current identifiers and exclude sold devices', () {
    final item = {
      'serials': [
        {
          'status': 'in_stock',
          'identifiers': [
            {'identifier': '0001'},
            {'identifier': '0002'},
          ],
        },
        {
          'status': 'sold',
          'sale_item_id': 12,
          'identifiers': [
            {'identifier': 'SOLD'},
          ],
        },
      ],
    };
    expect(purchaseSerialLines(item), ['0001 / 0002', 'SOLD']);
    expect(purchaseSerialLines(item, inStockOnly: true), ['0001 / 0002']);
  });
  test(
    'empty available device list does not fall back to sold identifiers',
    () {
      expect(
        purchaseSerialLines({
          'in_stock_serials': [],
          'serial_entries': [
            ['SOLD'],
          ],
        }, inStockOnly: true),
        isEmpty,
      );
      expect(
        purchaseSerialLines({
          'remaining_qty': 0,
          'serial_entries': [
            ['SOLD'],
          ],
        }, inStockOnly: true),
        isEmpty,
      );
    },
  );
  test('legacy text and legacy device fields remain readable', () {
    expect(purchaseSerialLines({'serial_entries': 'IMEI1\nIMEI2'}), [
      'IMEI1',
      'IMEI2',
    ]);
    expect(
      purchaseSerialLines({
        'serials': [
          {'imei': '001', 'serial_number': 'SN'},
        ],
      }),
      ['001 / SN'],
    );
  });
}
