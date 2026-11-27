import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/models/product_serial.dart';
import 'package:stockflow_kp/utils/sale_scan_match.dart';

void main() {
  final devices = [
    ProductSerialItem.fromJson({
      'id': 1,
      'branch_id': 44,
      'status': 'in_stock',
      'identifiers': ['001234', 'IMEI-SECOND'],
    }),
    ProductSerialItem.fromJson({
      'id': 2,
      'branch_id': 44,
      'status': 'sold',
      'identifiers': ['SOLD-123'],
    }),
    ProductSerialItem.fromJson({
      'id': 3,
      'branch_id': 45,
      'status': 'in_stock',
      'identifiers': ['OTHER-123'],
    }),
  ];
  test(
    'scan matches either identifier with whitespace and case normalization',
    () {
      expect(
        scannedDeviceIdentifier(devices, '  imei-second\n', branchId: 44),
        'IMEI-SECOND',
      );
      expect(
        scannedDeviceIdentifier(devices, '001234', branchId: 44),
        '001234',
      );
    },
  );
  test(
    'scans never select partial identifiers, sold devices or another branch',
    () {
      for (final code in ['1234', '001', '', 'SOLD-123', 'OTHER-123']) {
        expect(scannedDeviceIdentifier(devices, code, branchId: 44), isNull);
      }
    },
  );
  test(
    'ordinary products match barcode or SKU without requiring device tracking',
    () {
      final product = {
        'barcode': '001234',
        'sku': 'ITEM-ABC',
        'track_serials': false,
      };
      expect(scannedProductCode(product, '001234'), isTrue);
      expect(scannedProductCode(product, ' item-abc '), isTrue);
      expect(scannedProductCode(product, '1234'), isFalse);
      expect(scannedProductCode(product, ''), isFalse);
      expect(scannedProductCode({'barcode': null, 'sku': ''}, '000'), isFalse);
    },
  );
  test('secondary identifier can match legacy device responses', () {
    final legacy = ProductSerialItem.fromJson({
      'id': 4,
      'branch_id': 44,
      'status': 'in_stock',
      'primary_identifier': 'PRIMARY',
      'secondary_identifier': 'SECONDARY',
    });
    expect(
      scannedDeviceIdentifier([legacy], 'SECONDARY', branchId: 44),
      'SECONDARY',
    );
  });
  test(
    'sold device lookup returns its sale history using either identifier',
    () {
      final sold = ProductSerialItem.fromJson({
        'id': 20,
        'branch_id': 44,
        'status': 'sold',
        'identifiers': ['00011', '00022'],
        'sale_id': 50,
        'sale_no': 'INV-50',
        'customer_name': 'Customer',
        'sale_date': '2026-10-20T15:00:00Z',
        'purchase_no': 'PUR-20',
      });
      final found = soldDeviceForScan([sold], ' 00022 ', branchId: 44);
      expect(found, same(sold));
      expect(found!.saleId, 50);
      expect(found.saleNo, 'INV-50');
      expect(found.customerName, 'Customer');
      expect(found.purchaseNo, 'PUR-20');
      expect(scannedDeviceIdentifier([sold], '00022', branchId: 44), isNull);
    },
  );
  test(
    'sold lookup never treats a partial ID or another branch as a match',
    () {
      final sold = ProductSerialItem.fromJson({
        'id': 21,
        'branch_id': 44,
        'status': 'sold',
        'identifiers': ['00011'],
      });
      expect(soldDeviceForScan([sold], '11', branchId: 44), isNull);
      expect(soldDeviceForScan([sold], '00011', branchId: 45), isNull);
      expect(soldDeviceForScan([sold], '', branchId: 44), isNull);
    },
  );
  test('available stock is not reported as already sold', () {
    final available = ProductSerialItem.fromJson({
      'id': 22,
      'branch_id': 44,
      'status': 'in_stock',
      'identifiers': ['00011'],
    });
    expect(soldDeviceForScan([available], '00011', branchId: 44), isNull);
  });
}
