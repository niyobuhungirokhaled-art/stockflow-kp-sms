import 'dart:convert';

/// Recovers legacy queued purchases while preserving the full payload for new ones.
Map<String, dynamic> pendingPurchasePayload(Map<String, dynamic> row) {
  final saved = row['raw_payload'];
  if (saved is String && saved.isNotEmpty) {
    final decoded = jsonDecode(saved);
    if (decoded is Map) return Map<String, dynamic>.from(decoded);
  }
  final items = row['raw_items'];
  return {
    'branch_id': row['branch_id'],
    if (row['supplier_id'] != null) 'supplier_id': row['supplier_id'],
    'supplier_name': row['supplier_name'],
    'purchase_date': row['purchase_date'],
    'total': row['total'],
    'paid_amount': row['paid_amount'] ?? 0,
    'payment_status': row['payment_status'],
    'payment_method': row['payment_method'],
    'store_status': row['store_status'] ??
        (row['payment_status'] == 'pending' ? 'draft' : 'active'),
    if (row['note'] != null) 'note': row['note'],
    'items': items is String ? jsonDecode(items) : items ?? [],
  };
}
