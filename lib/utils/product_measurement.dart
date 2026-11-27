class ProductMeasurement {
  static bool isMeasuredUnit(String? unit) => RegExp(
    r'\b(kg|g|gram|grams|kilogram|kilograms|kilo|l|lt|ltr|litre|litres|liter|liters|lita|ml|m|metre|metres|meter|meters|metter|mita|cm|mm)\b',
    caseSensitive: false,
  ).hasMatch(unit ?? '');

  static double? stockBuyingPrice(
    String largeUnitPrice, {
    required double factor,
  }) {
    final price = parseNonnegative(largeUnitPrice, decimalPlaces: 2);
    if (price == null || !factor.isFinite || factor <= 0) return null;
    // Match the web form's cost per small unit, rounded to currency precision.
    final converted = price / factor;
    if (!converted.isFinite) return null;
    return double.parse(converted.toStringAsFixed(2));
  }

  static double? parseNonnegative(String text, {required int decimalPlaces}) {
    final value = double.tryParse(text.trim());
    if (value == null || !value.isFinite || value < 0) return null;
    final scale = switch (decimalPlaces) {
      2 => 100.0,
      3 => 1000.0,
      6 => 1000000.0,
      _ => throw ArgumentError.value(decimalPlaces),
    };
    final scaled = value * scale;
    if (!scaled.isFinite || (scaled - scaled.round()).abs() > 0.000001) {
      return null;
    }
    return value;
  }

  static double? toStockQuantity(
    String text, {
    required double factor,
    required bool allowsDecimal,
    double emptyValue = 0,
  }) {
    final entered =
        text.trim().isEmpty
            ? emptyValue
            : parseNonnegative(text, decimalPlaces: 3);
    if (entered == null || !factor.isFinite || factor <= 0) return null;
    final quantity = entered * factor;
    final valid = parseNonnegative(quantity.toString(), decimalPlaces: 3);
    if (valid == null ||
        (!allowsDecimal && valid != valid.truncateToDouble())) {
      return null;
    }
    return valid;
  }
}
