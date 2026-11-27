import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/utils/sale_units.dart';

final packagedProduct = <String, dynamic>{
  'productId': 100,
  'productLocalId': 1,
  'name': 'Box of pieces',
  'price': 3000,
  'stock': 30,
  'unit': 'Pieces',
  'unit_local_id': 1,
  'unit_remote_id': 11,
  'purchase_unit_id': 2,
  'purchase_unit_remote_id': 22,
  'purchase_unit_name': 'Box',
  'purchase_unit_factor': 12,
  'purchase_unit_sell_price': 30000,
  'allows_decimal': 0,
};

void main() {
  test('decimal sales preserve metres, totals and stock deductions', () {
    final cable = {
      ...packagedProduct,
      'unit': 'Metre',
      'purchase_unit_id': null,
      'allows_decimal': '1',
      'stock': 5.8,
      'price': 1000,
    };
    expect(SaleUnits.validQuantity(cable, 4.5, 1), isTrue);
    final line = SaleUnits.line(
      cable,
      SaleUnits.options(cable).first,
      4.5,
      1000,
    );
    expect(SaleUnits.stockQuantity(line), 4.5);
    expect(
      SaleUnits.number(line['quantity']) * SaleUnits.number(line['price']),
      4500,
    );
    expect(SaleUnits.validQuantity(cable, 0.001, 1), isTrue);
    expect(SaleUnits.validQuantity(cable, 4.5001, 1), isFalse);
    expect(
      SaleUnits.validQuantity({...cable, 'allows_decimal': false}, 4.5, 1),
      isFalse,
    );
    expect(
      SaleUnits.validQuantity({...cable, 'track_serials': true}, 4.5, 1),
      isFalse,
    );
  });

  test('large unit comes first with its independent selling price', () {
    final units = SaleUnits.options(packagedProduct);
    expect(units.first.name, 'Box');
    expect(units.first.price, 30000);
    expect(units.last.price, 3000);
    final line = SaleUnits.line(packagedProduct, units.first, 2, 30000);
    expect(line['unit_id'], 22);
    expect(SaleUnits.stockQuantity(line), 24);
  });
  test('mixed units reserve shared stock but stay as separate cart rows', () {
    final units = SaleUnits.options(packagedProduct);
    final box = SaleUnits.line(packagedProduct, units.first, 2, 30000);
    final pieces = SaleUnits.line(packagedProduct, units.last, 5, 3000);
    expect(SaleUnits.reserved([box, pieces], packagedProduct), 29);
    expect(SaleUnits.sameLine(box, pieces), false);
    expect(SaleUnits.reserved([box, pieces], packagedProduct, excluding: 0), 5);
  });
  test('validates entered quantities and converted stock precision', () {
    expect(SaleUnits.validQuantity(packagedProduct, 0.5, 12), false);
    final decimal = {...packagedProduct, 'allows_decimal': 1};
    expect(SaleUnits.validQuantity(decimal, 0.5, 12), true);
    expect(SaleUnits.validQuantity(decimal, 0.001, 0.5), false);
    expect(SaleUnits.validQuantity(decimal, double.infinity, 12), false);
  });
}
