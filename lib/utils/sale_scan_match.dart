import '../models/product_serial.dart';

String? scannedDeviceIdentifier(
  Iterable<ProductSerialItem> devices,
  String code, {
  int? branchId,
}) {
  final target = code.trim().toUpperCase();
  if (target.isEmpty) return null;
  for (final device in devices) {
    if (!device.isInStock ||
        (branchId != null && device.branchId != branchId)) {
      continue;
    }
    for (final identifier in {
      ...device.identifiers,
      device.primaryIdentifier,
      if (device.secondaryIdentifier != null) device.secondaryIdentifier!,
    }) {
      if (identifier.trim().toUpperCase() == target) return identifier;
    }
  }
  return null;
}

bool scannedProductCode(Map product, String code) {
  final target = code.trim().toUpperCase();
  if (target.isEmpty) return false;
  return ['barcode', 'sku'].any((key) {
    final value = product[key]?.toString().trim().toUpperCase() ?? '';
    return value.isNotEmpty && value == target;
  });
}

ProductSerialItem? soldDeviceForScan(
  Iterable<ProductSerialItem> devices,
  String code, {
  int? branchId,
}) {
  final target = code.trim().toUpperCase();
  if (target.isEmpty) return null;
  for (final device in devices) {
    if (!device.isSold || (branchId != null && device.branchId != branchId)) {
      continue;
    }
    final identifiers = [
      ...device.identifiers,
      device.primaryIdentifier,
      if (device.secondaryIdentifier != null) device.secondaryIdentifier!,
    ];
    if (identifiers.any((id) => id.trim().toUpperCase() == target)) {
      return device;
    }
  }
  return null;
}
