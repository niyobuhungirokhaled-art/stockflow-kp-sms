import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/services/product_tracing_pdf.dart';

void main() {
  test('generates a PDF from an unsynced product without activity', () async {
    final bytes = await ProductTracingPdf.build(
      product: {
        'local_id': 1,
        'name': 'Local item',
        'unit': 'Pieces',
        'rawPurchasePrice': 2000,
        'rawSalesPrice': 3000,
      },
      stock: 24,
      movements: [],
      period: 'All Time',
      activity: 'All',
    );
    expect(ascii.decode(bytes.take(5).toList()), '%PDF-');
    expect(bytes.length, greaterThan(500));
  });

  test('prints multiple pages of locally available activity', () async {
    final bytes = await ProductTracingPdf.build(
      product: {'name': 'Local item', 'unit': 'Pieces'},
      stock: 24,
      movements: List.generate(
        75,
        (index) => {
          'created_at': '2026-10-16T08:00:00',
          'type': 'purchase',
          'quantity': 12,
          'stock_after': 24,
          'note':
              'Purchase recorded locally with a detailed note for batch $index.',
        },
      ),
      period: 'Today',
      activity: 'Purchases',
    );
    expect(ascii.decode(bytes.take(5).toList()), '%PDF-');
    expect(bytes.length, greaterThan(1000));
  });
}
