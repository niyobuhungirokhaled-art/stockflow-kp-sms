import 'dart:typed_data';
import 'package:intl/intl.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;

class ProductTracingPdf {
  static Future<Uint8List> build({
    required Map<String, dynamic> product,
    required double stock,
    required List<Map<String, dynamic>> movements,
    required String period,
    required String activity,
    DateTime? generatedAt,
  }) async {
    final document = pw.Document();
    final quantity = NumberFormat('#,##0.###');
    final money = NumberFormat('#,##0.00');
    final rawUnit = product['unit'];
    final unit =
        rawUnit is Map
            ? rawUnit['name'] ?? rawUnit['short_name'] ?? 'Pcs'
            : rawUnit ?? 'Pcs';
    double number(dynamic value) =>
        double.tryParse(value?.toString() ?? '') ?? 0;
    final buying = number(product['rawPurchasePrice'] ?? product['buy_price']);
    final selling = number(product['rawSalesPrice'] ?? product['sell_price']);
    String date(dynamic value) {
      final parsed = DateTime.tryParse(value?.toString() ?? '');
      return parsed == null
          ? '-'
          : DateFormat('dd MMM yyyy HH:mm').format(parsed.toLocal());
    }

    final rows =
        movements
            .map(
              (movement) => [
                date(movement['created_at']),
                (movement['type'] ?? 'Activity').toString().replaceAll(
                  '_',
                  ' ',
                ),
                quantity.format(number(movement['quantity'])),
                quantity.format(
                  number(movement['after_quantity'] ?? movement['stock_after']),
                ),
                (movement['note'] ?? '').toString(),
              ],
            )
            .toList();
    document.addPage(
      pw.MultiPage(
        pageFormat: PdfPageFormat.a4,
        margin: const pw.EdgeInsets.all(28),
        footer:
            (context) => pw.Align(
              alignment: pw.Alignment.centerRight,
              child: pw.Text(
                'Page ${context.pageNumber} of ${context.pagesCount}',
                style: const pw.TextStyle(fontSize: 9),
              ),
            ),
        build:
            (context) => [
              pw.Text(
                'Product Activity Report',
                style: pw.TextStyle(
                  fontSize: 22,
                  fontWeight: pw.FontWeight.bold,
                ),
              ),
              pw.SizedBox(height: 6),
              pw.Text(
                product['name']?.toString() ?? 'Item',
                style: pw.TextStyle(
                  fontSize: 16,
                  fontWeight: pw.FontWeight.bold,
                ),
              ),
              pw.Text(
                'Generated: ${date((generatedAt ?? DateTime.now()).toIso8601String())}',
              ),
              pw.Text('Period: $period | Activity: $activity'),
              pw.SizedBox(height: 14),
              pw.Text('Current stock: ${quantity.format(stock)} $unit'),
              pw.Text('Buying price: TSh ${money.format(buying)} / $unit'),
              pw.Text('Selling price: TSh ${money.format(selling)} / $unit'),
              pw.Text(
                'Stock value (cost): TSh ${money.format(stock * buying)}',
              ),
              pw.SizedBox(height: 14),
              pw.Text(
                'Activity available in the app (${rows.length} entries)',
                style: pw.TextStyle(fontWeight: pw.FontWeight.bold),
              ),
              pw.SizedBox(height: 8),
              if (rows.isEmpty)
                pw.Text('No activity is loaded for the selected filters.')
              else
                pw.TableHelper.fromTextArray(
                  headers: [
                    'Date',
                    'Activity',
                    'Quantity ($unit)',
                    'Stock after',
                    'Note',
                  ],
                  data: rows,
                  headerDecoration: const pw.BoxDecoration(
                    color: PdfColors.green800,
                  ),
                  headerStyle: pw.TextStyle(
                    color: PdfColors.white,
                    fontWeight: pw.FontWeight.bold,
                    fontSize: 9,
                  ),
                  cellStyle: const pw.TextStyle(fontSize: 9),
                  cellAlignment: pw.Alignment.centerLeft,
                  cellPadding: const pw.EdgeInsets.all(6),
                  columnWidths: {
                    0: const pw.FlexColumnWidth(1.6),
                    4: const pw.FlexColumnWidth(2),
                  },
                ),
            ],
      ),
    );
    return document.save();
  }
}
