import 'product_measurement.dart';

class SaleUnitOption {
  final dynamic localId;
  final dynamic remoteId;
  final String name;
  final double factor;
  final double? price;
  const SaleUnitOption(
    this.localId,
    this.remoteId,
    this.name,
    this.factor,
    this.price,
  );
}

class SaleUnits {
  static bool allowsDecimal(Map item) {
    final serialized = item['track_serials'] ?? item['trackSerials'];
    if (serialized == true || serialized == 1 || serialized == '1') {
      return false;
    }
    final setting = item['allows_decimal'];
    return setting == null || setting == true || setting == 1 || setting == '1';
  }

  static bool isService(Map item) =>
      item['isService'] == true ||
      item['isService'] == 1 ||
      item['is_service'] == true ||
      item['is_service'] == 1;
  static double number(dynamic value, [double fallback = 0]) =>
      double.tryParse(value?.toString() ?? '') ?? fallback;
  static Map<String, dynamic> metadata(Map raw) => {
    'unit_local_id': raw['unit_id'],
    'unit_remote_id': raw['unit_remote_id'],
    'purchase_unit_id': raw['purchase_unit_id'],
    'purchase_unit_remote_id': raw['purchase_unit_remote_id'],
    'purchase_unit_name': raw['purchase_unit_name'],
    'purchase_unit_factor': raw['purchase_unit_factor'],
    'purchase_unit_sell_price': raw['purchase_unit_sell_price'],
    'allows_decimal': raw['allows_decimal'],
  };
  static List<SaleUnitOption> options(Map item) {
    final base = SaleUnitOption(
      item['unit_local_id'],
      item['unit_remote_id'],
      (item['stock_unit'] ?? item['unit'] ?? 'Pcs').toString(),
      1,
      number(item['base_price'] ?? item['price']),
    );
    final factor = number(item['purchase_unit_factor']);
    final name = item['purchase_unit_name']?.toString();
    if (!isService(item) &&
        name != null &&
        name.isNotEmpty &&
        factor.isFinite &&
        factor > 0 &&
        item['purchase_unit_id'] != null) {
      return [
        SaleUnitOption(
          item['purchase_unit_id'],
          item['purchase_unit_remote_id'],
          name,
          factor,
          double.tryParse(item['purchase_unit_sell_price']?.toString() ?? ''),
        ),
        base,
      ];
    }
    return [base];
  }

  static double factor(Map item) => number(item['conversion_factor'], 1);
  static double stockQuantity(Map item) =>
      number(item['quantity']) * factor(item);
  static bool sameProduct(Map a, Map b) =>
      isService(a) == isService(b) &&
      (a['productLocalId'] ?? a['productId']) ==
          (b['productLocalId'] ?? b['productId']);
  static bool sameLine(Map a, Map b) =>
      sameProduct(a, b) &&
      a['sale_unit_local_id'] == b['sale_unit_local_id'] &&
      a['unit'] == b['unit'] &&
      number(a['price']) == number(b['price']);
  static double reserved(
    List<Map<String, dynamic>> cart,
    Map item, {
    int? excluding,
  }) {
    double total = 0;
    for (var i = 0; i < cart.length; i++) {
      if (i != excluding && sameProduct(cart[i], item)) {
        total += stockQuantity(cart[i]);
      }
    }
    return total;
  }

  static bool validQuantity(Map item, double quantity, double factor) {
    if (!quantity.isFinite || quantity <= 0) return false;
    if (isService(item)) return true;
    final allows = allowsDecimal(item);
    return ProductMeasurement.toStockQuantity(
              quantity.toString(),
              factor: 1,
              allowsDecimal: allows,
            ) !=
            null &&
        ProductMeasurement.toStockQuantity(
              quantity.toString(),
              factor: factor,
              allowsDecimal: allows,
            ) !=
            null;
  }

  static Map<String, dynamic> line(
    Map<String, dynamic> item,
    SaleUnitOption unit,
    double quantity,
    double price,
  ) => {
    ...item,
    'quantity': quantity,
    'price': price,
    'base_price': item['base_price'] ?? item['price'],
    'stock_unit': item['stock_unit'] ?? item['unit'],
    'unit': unit.name,
    'sale_unit_local_id': unit.localId,
    'unit_id': unit.remoteId,
    'conversion_factor': unit.factor,
    'isService': isService(item) ? 1 : 0,
  };
}
