import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../utils/theme_helper.dart';

/// A sale uses the same information in a compact card or an aligned desktop row.
class SalesTransactionCard extends StatelessWidget {
  const SalesTransactionCard({
    super.key,
    required this.transaction,
    required this.wide,
    required this.onTap,
  });

  final Map<String, dynamic> transaction;
  final bool wide;
  final VoidCallback onTap;

  static List<Map> _items(dynamic sale) {
    if (sale is! Map) return const [];
    dynamic items = sale['items'] ?? sale['raw_items'];
    if (items is String) {
      try {
        items = jsonDecode(items);
      } catch (_) {
        return const [];
      }
    }
    return items is List ? items.whereType<Map>().toList() : const [];
  }

  static String itemSummary(dynamic sale) => _items(sale)
      .map((item) {
        final product = item['product'];
        final service = item['service'];
        final name =
            (product is Map ? product['name'] : null) ??
            (service is Map ? service['name'] : null) ??
            item['name'] ??
            'Item';
        final quantity = item['input_quantity'] ?? item['quantity'] ?? 1;
        final unit = item['input_unit_name'] ?? item['unit'] ?? '';
        return '$name × $quantity $unit'.trim();
      })
      .join(', ');

  static String itemSkus(dynamic sale) => _items(sale)
      .map((item) {
        final product = item['product'];
        return (product is Map ? product['sku'] : null) ?? item['sku'] ?? '';
      })
      .join(' ');

  @override
  Widget build(BuildContext context) {
    final tx = transaction;
    final textColor = ThemeHelper.textColor(context);
    final muted = ThemeHelper.textMuted(context);
    final formatter = NumberFormat.currency(symbol: 'TSh ', decimalDigits: 0);
    final raw = tx['raw_tx'] is Map ? tx['raw_tx'] as Map : const {};
    final status = tx['status']?.toString().toLowerCase() ?? 'due';
    final statusColor = switch (status) {
      'paid' => const Color(0xFF059669),
      'proforma' => const Color(0xFF6366F1),
      'returned' => const Color(0xFF64748B),
      'partial' || 'partially_paid' => const Color(0xFFD97706),
      _ => const Color(0xFFDC2626),
    };
    final unsynced = raw['is_synced'] == 0 || raw['is_synced'] == false;
    final date = DateFormat(
      'dd MMM yyyy • h:mm a',
    ).format(tx['date'] as DateTime);
    final items = tx['item_summary']?.toString() ?? itemSummary(raw);
    final serials = (tx['serial_numbers'] as List?) ?? const [];
    Widget line(
      String text, {
      bool bold = false,
      Color? color,
      int lines = 1,
    }) => Text(
      text,
      maxLines: lines,
      overflow: TextOverflow.ellipsis,
      style: TextStyle(
        fontSize: 13,
        color: color ?? muted,
        fontWeight: bold ? FontWeight.w600 : FontWeight.normal,
      ),
    );
    Widget badge(String text, Color color) => Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        text,
        style: TextStyle(
          color: color,
          fontSize: 12,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
    final identity = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        line(
          tx['title'].toString(),
          bold: true,
          color: const Color(0xFF3B82F6),
        ),
        const SizedBox(height: 5),
        line(tx['subtitle'].toString(), bold: true, color: textColor),
        if (items.isNotEmpty) ...[
          const SizedBox(height: 5),
          line(items, lines: 2),
        ],
      ],
    );
    final amount = Text(
      formatter.format(tx['amount']),
      maxLines: 2,
      overflow: TextOverflow.ellipsis,
      style: TextStyle(
        color: textColor,
        fontWeight: FontWeight.w800,
        fontSize: 16,
      ),
    );
    final statuses = Wrap(
      spacing: 6,
      runSpacing: 6,
      children: [
        badge(status.replaceAll('_', ' ').toUpperCase(), statusColor),
        if (unsynced) badge(raw['sync_state'] == 'requires_review' ? 'Sync needs review' : 'Pending sync', const Color(0xFFD97706)),
      ],
    );
    final metadata = Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        line(date, lines: 2),
        const SizedBox(height: 4),
        line(tx['creator']?.toString() ?? ''),
      ],
    );
    final cost = double.tryParse(raw['items_sum_total_cost']?.toString() ?? '');
    final subtotal = double.tryParse(
      raw['items_sum_subtotal']?.toString() ?? '',
    );
    final profit = double.tryParse(
      raw['items_sum_profit_amount']?.toString() ?? '',
    );
    final discount = double.tryParse(raw['discount']?.toString() ?? '') ?? 0;
    final metrics = <String>[
      if (cost != null) 'BP: ${formatter.format(cost)}',
      if (subtotal != null) 'SP: ${formatter.format(subtotal)}',
      if (profit != null) 'Profit: ${formatter.format(profit - discount)}',
    ];
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Material(
        color: ThemeHelper.cardColor(context),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: BorderSide(color: ThemeHelper.dividerColor(context)),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (wide)
                  Row(
                    children: [
                      Expanded(
                        flex: 4,
                        child: Padding(
                          padding: const EdgeInsets.only(right: 16),
                          child: identity,
                        ),
                      ),
                      Expanded(
                        flex: 2,
                        child: Padding(
                          padding: const EdgeInsets.only(right: 12),
                          child: metadata,
                        ),
                      ),
                      Expanded(flex: 2, child: statuses),
                      Expanded(
                        flex: 2,
                        child: Align(
                          alignment: Alignment.centerRight,
                          child: amount,
                        ),
                      ),
                      const SizedBox(
                        width: 24,
                        child: Icon(Icons.chevron_right, size: 20),
                      ),
                    ],
                  )
                else ...[
                  identity,
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 12,
                    runSpacing: 8,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [amount, statuses],
                  ),
                  const SizedBox(height: 12),
                  metadata,
                ],
                if (metrics.isNotEmpty || serials.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 14,
                    runSpacing: 6,
                    children: [
                      for (final metric in metrics) line(metric),
                      if (serials.isNotEmpty)
                        line(
                          'IMEI / Serial: ${serials.take(2).join(', ')}${serials.length > 2 ? ' +${serials.length - 2}' : ''}',
                        ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}
