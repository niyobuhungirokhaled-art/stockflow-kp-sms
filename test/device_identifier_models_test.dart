import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/models/branch.dart';
import 'package:stockflow_kp/models/product_serial.dart';

void main() {
  test(
    'Electronics capability comes from the server and survives local caching',
    () {
      final branch = Branch.fromApiResponse({
        'id': 91,
        'business_id': 3,
        'name': 'Main Branch',
        'is_main': true,
        'supports_serial_tracking': true,
      });
      expect(branch.isElectronics, isTrue);
      expect(Branch.fromMap(branch.toMap()).isElectronics, isTrue);
    },
  );

  test('Branch 44 and contact text do not grant Electronics capability', () {
    final branch = Branch(
      id: 44,
      businessId: 3,
      name: 'Electronics support',
      email: 'electronics@example.com',
      isMain: true,
    );
    expect(branch.isElectronics, isFalse);
  });

  test(
    'Device rows preserve product, batch, all identifiers and leading zeros',
    () {
      final device = ProductSerialItem.fromJson({
        'id': '17',
        'product_id': '4061',
        'purchase_item_id': '123',
        'branch_id': 44,
        'identifiers': [
          '000012345678901',
          'SN-01',
          'ASSET-01',
          'AA:BB:CC:DD:EE:FF',
        ],
        'status': 'in_stock',
      });
      expect(device.productId, 4061);
      expect(device.purchaseItemId, 123);
      expect(device.identifiers, hasLength(4));
      expect(device.primaryIdentifier, '000012345678901');
      expect(device.isInStock, isTrue);
    },
  );
}
