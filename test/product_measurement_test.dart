import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/utils/product_measurement.dart';

void main() {
  test('measured units support fractional inventory quantities', () {
    for (final unit in [
      'Meter',
      'Metre',
      'Mita',
      'm',
      'Metter',
      'kg',
      'Litre',
    ]) {
      expect(ProductMeasurement.isMeasuredUnit(unit), isTrue, reason: unit);
    }
    for (final unit in [null, '', 'Piece', 'Box', 'Pair']) {
      expect(ProductMeasurement.isMeasuredUnit(unit), isFalse, reason: unit);
    }
    expect(
      ProductMeasurement.toStockQuantity('4.5', factor: 1, allowsDecimal: true),
      4.5,
    );
    expect(
      ProductMeasurement.toStockQuantity(
        '4.5',
        factor: 1,
        allowsDecimal: false,
      ),
      isNull,
    );
  });

  test(
    'converts large-unit buying cost to small-unit cost like the web form',
    () {
      expect(ProductMeasurement.stockBuyingPrice('24000', factor: 12), 2000);
      expect(ProductMeasurement.stockBuyingPrice('100', factor: 3), 33.33);
      expect(ProductMeasurement.stockBuyingPrice('0', factor: 12), 0);
      expect(ProductMeasurement.stockBuyingPrice('bad', factor: 12), isNull);
      expect(ProductMeasurement.stockBuyingPrice('100', factor: 0), isNull);
    },
  );

  test('converts packages into stock units for stock and alerts', () {
    expect(
      ProductMeasurement.toStockQuantity('2', factor: 12, allowsDecimal: false),
      24,
    );
    expect(
      ProductMeasurement.toStockQuantity(
        '0.5',
        factor: 12,
        allowsDecimal: false,
      ),
      6,
    );
    expect(
      ProductMeasurement.toStockQuantity(
        '0.250',
        factor: 1,
        allowsDecimal: true,
      ),
      0.25,
    );
    expect(
      ProductMeasurement.toStockQuantity(
        '',
        factor: 12,
        allowsDecimal: false,
        emptyValue: 10,
      ),
      120,
    );
  });

  test('rejects invalid quantities and incompatible converted fractions', () {
    for (final text in ['abc', '-1', 'NaN', 'Infinity', '0.0001']) {
      expect(
        ProductMeasurement.toStockQuantity(
          text,
          factor: 1,
          allowsDecimal: true,
        ),
        isNull,
      );
    }
    expect(
      ProductMeasurement.toStockQuantity(
        '0.5',
        factor: 3,
        allowsDecimal: false,
      ),
      isNull,
    );
    expect(
      ProductMeasurement.toStockQuantity(
        '0.001',
        factor: 0.5,
        allowsDecimal: true,
      ),
      isNull,
    );
    expect(
      ProductMeasurement.toStockQuantity('1', factor: 0, allowsDecimal: true),
      isNull,
    );
  });

  test('accepts conversion precision and limits package prices to cents', () {
    expect(
      ProductMeasurement.parseNonnegative('1.123456', decimalPlaces: 6),
      1.123456,
    );
    expect(
      ProductMeasurement.parseNonnegative('1.1234567', decimalPlaces: 6),
      isNull,
    );
    expect(
      ProductMeasurement.parseNonnegative('1200.50', decimalPlaces: 2),
      1200.5,
    );
    expect(
      ProductMeasurement.parseNonnegative('1200.501', decimalPlaces: 2),
      isNull,
    );
    expect(ProductMeasurement.parseNonnegative('0', decimalPlaces: 2), 0);
  });
}
