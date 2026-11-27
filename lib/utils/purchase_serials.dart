import 'dart:convert';

/// One display line per device, including devices with multiple identifiers.
List<String> purchaseSerialLines(
  Map item, {
  String separator = ' / ',
  bool inStockOnly = false,
}) {
  List<String> lines(dynamic value) {
    if (value is String) {
      final trimmed = value.trim();
      if (trimmed.isEmpty) return [];
      if (trimmed.startsWith('[')) {
        try {
          return lines(jsonDecode(trimmed));
        } on FormatException {
          // Older clients also store plain text.
        }
      }
      return trimmed
          .split(RegExp(r'\r\n|\r|\n'))
          .map((line) => line.trim())
          .where((line) => line.isNotEmpty)
          .toList();
    }
    if (value is! List) return [];
    final result = <String>[];
    for (final device in value) {
      if (device is Map) {
        if (inStockOnly &&
            (device['status'] == 'sold' || device['sale_item_id'] != null)) {
          continue;
        }
        final ids = device['identifiers'];
        final identifiers =
            ids is List
                ? ids.map(
                  (id) =>
                      id is Map
                          ? id['identifier'] ?? id['identifier_value']
                          : id,
                )
                : [device['imei'], device['serial_number']];
        final line = identifiers
            .where((id) => id != null)
            .map((id) => id.toString().trim())
            .where((id) => id.isNotEmpty)
            .toSet()
            .join(separator);
        if (line.isNotEmpty) result.add(line);
      } else if (device is List) {
        final line = device
            .map((id) => id.toString().trim())
            .where((id) => id.isNotEmpty)
            .join(separator);
        if (line.isNotEmpty) result.add(line);
      } else if (device != null && device.toString().trim().isNotEmpty) {
        result.add(device.toString().trim());
      }
    }
    return result;
  }

  if (inStockOnly && item['in_stock_serials'] is List) {
    return lines(item['in_stock_serials']);
  }
  final serials = item['serials'];
  if (serials is List && serials.isNotEmpty) return lines(serials);
  if (inStockOnly &&
      (double.tryParse(item['remaining_qty']?.toString() ?? '') ?? 1) <= 0) {
    return [];
  }
  return lines(item['serial_entries']);
}
