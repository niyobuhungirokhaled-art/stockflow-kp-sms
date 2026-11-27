import 'dart:typed_data';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:intl/intl.dart';
import 'package:http/http.dart' as http;

class InvoicePdfGenerator {
  static final _currencyFormatter = NumberFormat('#,##0.##');

  static Future<Uint8List> generateInvoicePdf({
    required Map<String, dynamic> saleData,
    required String customerName,
    required String businessName,
    String? vatNumber,
    String? vrn,
    String? branchPhone,
    required Map<String, dynamic> invoiceSettings,
    bool isThermal = false,
  }) async {
    if (isThermal) {
      return _generateThermalPdf(
        saleData: saleData,
        customerName: customerName,
        businessName: businessName,
        vatNumber: vatNumber,
        vrn: vrn,
        branchPhone: branchPhone,
        invoiceSettings: invoiceSettings,
      );
    } else {
      return _generateA4Pdf(
        saleData: saleData,
        customerName: customerName,
        businessName: businessName,
        vatNumber: vatNumber,
        vrn: vrn,
        branchPhone: branchPhone,
        invoiceSettings: invoiceSettings,
      );
    }
  }

  static Future<Uint8List> _generateA4Pdf({
    required Map<String, dynamic> saleData,
    required String customerName,
    required String businessName,
    String? vatNumber,
    String? vrn,
    String? branchPhone,
    required Map<String, dynamic> invoiceSettings,
  }) async {
    final pdf = pw.Document();

    final primaryColorHex =
        invoiceSettings['invoice_color']?.toString() ?? '#10B981';
    final primaryColor = PdfColor.fromHex(primaryColorHex);
    final darkColor = PdfColor.fromHex('#111827');
    final grayColor = PdfColor.fromHex('#6B7280');
    final lightBg = PdfColor.fromHex('#F9FAFB');

    final String invoiceNo = saleData['sale_no']?.toString() ?? 'N/A';
    final String saleId = saleData['id']?.toString() ?? invoiceNo;
    final String rawDateStr =
        saleData['sale_date']?.toString() ??
        saleData['created_at']?.toString() ??
        '';
    String invoiceDate = DateFormat('dd MMM yyyy').format(DateTime.now());
    if (rawDateStr.isNotEmpty) {
      try {
        final parsedDate = DateTime.tryParse(rawDateStr);
        if (parsedDate != null) {
          invoiceDate = DateFormat('dd MMM yyyy').format(parsedDate.toLocal());
        } else {
          invoiceDate = rawDateStr.split('T').first;
        }
      } catch (_) {
        invoiceDate = rawDateStr;
      }
    }
    final List<dynamic> items = saleData['items'] ?? [];
    double parseDouble(dynamic value) {
      if (value == null) return 0.0;
      if (value is num) return value.toDouble();
      if (value is String) return double.tryParse(value) ?? 0.0;
      return 0.0;
    }

    final bool isProforma =
        saleData['sale_status'] == 'proforma' ||
        saleData['payment_status'] == 'proforma' ||
        saleData['is_proforma'] == true;
    final double subtotal = parseDouble(
      saleData['subtotal'] ??
          saleData['total_amount'] ??
          saleData['grand_total'] ??
          saleData['total'] ??
          saleData['paid_amount'],
    );
    final double discount = parseDouble(saleData['discount']);
    final double tax = parseDouble(saleData['tax_amount'] ?? saleData['tax']);
    final double totalAmount = parseDouble(
      saleData['total_amount'] ??
          saleData['grand_total'] ??
          saleData['total'] ??
          saleData['paid_amount'],
    );
    final double paidAmount =
        isProforma ? 0.0 : parseDouble(saleData['paid_amount']);
    final double balance =
        (totalAmount - paidAmount).clamp(0.0, double.infinity).toDouble();
    final String paymentMode = saleData['payment_method']?.toString() ?? 'Cash';
    final String documentTitle =
        isProforma ? 'PROFORMA INVOICE' : 'SALES INVOICE';
    final String docNoLabel = isProforma ? 'Proforma No.' : 'Invoice No.';
    final String docDateLabel = isProforma ? 'Proforma Date' : 'Invoice Date';

    // Fetch stamp and signature images if available and enabled
    pw.MemoryImage? stampImage;
    pw.MemoryImage? signatureImage;

    final bool showStamp =
        invoiceSettings['show_stamp'] == true ||
        invoiceSettings['show_stamp'] == 1 ||
        invoiceSettings['show_stamp'] == 'true';
    final bool showSignature =
        invoiceSettings['show_signature'] == true ||
        invoiceSettings['show_signature'] == 1 ||
        invoiceSettings['show_signature'] == 'true';

    if (showStamp && invoiceSettings['stamp_url'] != null) {
      try {
        final response = await http.get(
          Uri.parse(invoiceSettings['stamp_url']),
        );
        if (response.statusCode == 200) {
          stampImage = pw.MemoryImage(response.bodyBytes);
        }
      } catch (e) {
        // Ignore image fetch errors
      }
    }

    if (showSignature && invoiceSettings['digital_signature_url'] != null) {
      try {
        final response = await http.get(
          Uri.parse(invoiceSettings['digital_signature_url']),
        );
        if (response.statusCode == 200) {
          signatureImage = pw.MemoryImage(response.bodyBytes);
        }
      } catch (e) {
        // Ignore image fetch errors
      }
    }

    pdf.addPage(
      pw.MultiPage(
        pageFormat: PdfPageFormat.a4,
        margin: const pw.EdgeInsets.all(32),
        build: (pw.Context context) {
          return [
            // HEADER
            pw.Row(
              mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
              crossAxisAlignment: pw.CrossAxisAlignment.start,
              children: [
                // Left Side (Logo & Business Info)
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.start,
                  children: [
                    pw.Text(
                      businessName,
                      style: pw.TextStyle(
                        fontSize: 24,
                        fontWeight: pw.FontWeight.bold,
                        color: darkColor,
                      ),
                    ),
                    pw.Text(
                      'Smart Stock. Smooth Flow.',
                      style: pw.TextStyle(fontSize: 10, color: grayColor),
                    ),
                    pw.SizedBox(height: 12),
                    _buildInfoRow('Tanzania', grayColor),
                    if (branchPhone != null && branchPhone.isNotEmpty)
                      _buildInfoRow(branchPhone, grayColor)
                    else
                      _buildInfoRow('+255', grayColor),
                    _buildInfoRow('info@stockflowkp.com', grayColor),
                    pw.SizedBox(height: 12),
                    pw.Row(
                      children: [
                        if (vatNumber != null && vatNumber.isNotEmpty)
                          pw.Text(
                            'TIN: $vatNumber',
                            style: pw.TextStyle(color: grayColor, fontSize: 10),
                          ),
                        if (vrn != null && vrn.isNotEmpty)
                          pw.Text(
                            '  VRN: $vrn',
                            style: pw.TextStyle(color: grayColor, fontSize: 10),
                          ),
                      ],
                    ),
                  ],
                ),

                // Right Side (Invoice Details)
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.end,
                  children: [
                    pw.Text(
                      documentTitle,
                      style: pw.TextStyle(
                        fontSize: 22,
                        fontWeight: pw.FontWeight.bold,
                        color: primaryColor,
                      ),
                    ),
                    pw.SizedBox(height: 12),
                    _buildInvoiceDetailRow(
                      docNoLabel,
                      ':',
                      invoiceNo,
                      darkColor,
                    ),
                    _buildInvoiceDetailRow(
                      docDateLabel,
                      ':',
                      invoiceDate,
                      darkColor,
                    ),
                    _buildInvoiceDetailRow(
                      'Payment Mode',
                      ':',
                      isProforma
                          ? 'PROFORMA / QUOTE'
                          : paymentMode.toUpperCase(),
                      darkColor,
                    ),
                    pw.SizedBox(height: 8),
                    pw.Row(
                      mainAxisAlignment: pw.MainAxisAlignment.end,
                      children: [
                        pw.Text(
                          'Status   :   ',
                          style: pw.TextStyle(fontSize: 10, color: darkColor),
                        ),
                        pw.Container(
                          padding: const pw.EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 4,
                          ),
                          decoration: pw.BoxDecoration(
                            color:
                                isProforma
                                    ? PdfColor.fromHex('#F59E0B')
                                    : primaryColor,
                            borderRadius: pw.BorderRadius.circular(12),
                          ),
                          child: pw.Text(
                            isProforma
                                ? 'PROFORMA'
                                : (saleData['payment_status']
                                        ?.toString()
                                        .toUpperCase() ??
                                    'COMPLETED'),
                            style: pw.TextStyle(
                              color: PdfColors.white,
                              fontSize: 9,
                              fontWeight: pw.FontWeight.bold,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ],
            ),

            pw.SizedBox(height: 16),
            pw.Divider(color: PdfColors.grey300),
            pw.SizedBox(height: 12),

            // Party (Customer)
            pw.Row(
              children: [
                pw.Text(
                  'Party:  ',
                  style: pw.TextStyle(
                    fontSize: 12,
                    fontWeight: pw.FontWeight.bold,
                    color: primaryColor,
                  ),
                ),
                pw.Text(
                  customerName,
                  style: pw.TextStyle(fontSize: 12, color: darkColor),
                ),
              ],
            ),

            pw.SizedBox(height: 16),

            // ITEMS TABLE
            pw.Table(
              border: pw.TableBorder.all(color: PdfColors.grey300),
              children: [
                // Table Header
                pw.TableRow(
                  decoration: pw.BoxDecoration(color: primaryColor),
                  children: [
                    _buildTableHeader('S.N.'),
                    _buildTableHeader('Item Name'),
                    _buildTableHeader('Quantity'),
                    _buildTableHeader('Rate'),
                    _buildTableHeader('Amount'),
                  ],
                ),
                ...items.map((item) {
                  final itemPrice = parseDouble(item['price']);
                  final itemQty = parseDouble(item['quantity']);
                  final index = items.indexOf(item) + 1;
                  return pw.TableRow(
                    children: [
                      _buildTableCell(
                        index.toString(),
                        align: pw.TextAlign.center,
                      ),
                      _buildTableCell(
                        item['name'] ?? item['product']?['name'] ?? 'Item',
                        align: pw.TextAlign.left,
                      ),
                      _buildTableCell(
                        '${item['quantity']} ${item['unit'] ?? 'PCS'}',
                        align: pw.TextAlign.center,
                      ),
                      _buildTableCell(
                        _currencyFormatter.format(itemPrice),
                        align: pw.TextAlign.right,
                      ),
                      _buildTableCell(
                        _currencyFormatter.format(itemPrice * itemQty),
                        align: pw.TextAlign.right,
                      ),
                    ],
                  );
                }),
              ],
            ),

            pw.SizedBox(height: 24),

            // TOTALS SECTION
            pw.Row(
              crossAxisAlignment: pw.CrossAxisAlignment.start,
              children: [
                // Left side empty space to keep totals on the right
                pw.Expanded(flex: 1, child: pw.SizedBox()),
                pw.SizedBox(width: 32),
                // Numbers
                pw.Expanded(
                  flex: 1,
                  child: pw.Column(
                    crossAxisAlignment: pw.CrossAxisAlignment.end,
                    children: [
                      _buildSummaryRow(
                        'Subtotal',
                        ':',
                        _currencyFormatter.format(subtotal),
                        darkColor,
                      ),
                      pw.SizedBox(height: 6),
                      _buildSummaryRow(
                        'Discount',
                        ':',
                        _currencyFormatter.format(discount),
                        darkColor,
                      ),
                      pw.SizedBox(height: 6),
                      _buildSummaryRow(
                        'Tax',
                        ':',
                        _currencyFormatter.format(tax),
                        darkColor,
                      ),
                      pw.SizedBox(height: 8),
                      pw.Divider(color: PdfColors.grey300),
                      pw.SizedBox(height: 8),
                      _buildSummaryRow(
                        'Total Amount',
                        ':',
                        _currencyFormatter.format(totalAmount),
                        darkColor,
                        isBold: true,
                      ),
                      pw.SizedBox(height: 6),
                      _buildSummaryRow(
                        isProforma ? 'Quoted Amount' : 'Paid Amount',
                        ':',
                        _currencyFormatter.format(
                          isProforma ? totalAmount : paidAmount,
                        ),
                        darkColor,
                      ),
                      pw.SizedBox(height: 6),
                      _buildSummaryRow(
                        'Balance',
                        ':',
                        _currencyFormatter.format(balance),
                        isProforma ? PdfColor.fromHex('#F59E0B') : primaryColor,
                        isBold: true,
                      ),
                    ],
                  ),
                ),
              ],
            ),

            pw.SizedBox(height: 48),
            pw.Divider(color: PdfColors.grey300),
            pw.SizedBox(height: 24),

            // STAMP, SIGNATURE, QR
            pw.Row(
              mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
              crossAxisAlignment: pw.CrossAxisAlignment.center,
              children: [
                // Stamp
                pw.Container(
                  width: 100,
                  height: 100,
                  child:
                      stampImage != null ? pw.Image(stampImage) : pw.SizedBox(),
                ),

                // Signature
                pw.Column(
                  children: [
                    pw.Container(
                      height: 50,
                      width: 120,
                      child:
                          signatureImage != null
                              ? pw.Image(signatureImage)
                              : pw.SizedBox(),
                    ),
                    pw.SizedBox(height: 4),
                    pw.Text(
                      'Authorized Signature',
                      style: pw.TextStyle(
                        fontSize: 10,
                        fontWeight: pw.FontWeight.bold,
                        color: darkColor,
                      ),
                    ),
                    pw.Text(
                      'Cashier',
                      style: pw.TextStyle(fontSize: 9, color: grayColor),
                    ),
                  ],
                ),

                // QR Code
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.center,
                  children: [
                    pw.Text(
                      'SCAN TO VERIFY',
                      style: pw.TextStyle(
                        fontSize: 10,
                        fontWeight: pw.FontWeight.bold,
                        color: primaryColor,
                      ),
                    ),
                    pw.SizedBox(height: 4),
                    pw.Container(
                      height: 80,
                      width: 80,
                      child: pw.BarcodeWidget(
                        barcode: pw.Barcode.qrCode(),
                        data: 'https://stockflow.world/verify/$saleId',
                        color: darkColor,
                      ),
                    ),
                  ],
                ),
              ],
            ),

            pw.Spacer(),

            // Footer
            pw.Column(
              crossAxisAlignment: pw.CrossAxisAlignment.center,
              children: [
                pw.Text(
                  'Thank you for your business!',
                  style: pw.TextStyle(
                    fontSize: 12,
                    fontWeight: pw.FontWeight.bold,
                    color: darkColor,
                  ),
                ),
                pw.SizedBox(height: 4),
                pw.Text(
                  'Powered by StockFlowKP',
                  style: pw.TextStyle(fontSize: 9, color: grayColor),
                ),
              ],
            ),
          ];
        },
      ),
    );

    return pdf.save();
  }

  static pw.Widget _buildInfoRow(String text, PdfColor color) {
    return pw.Padding(
      padding: const pw.EdgeInsets.only(bottom: 4),
      child: pw.Text(text, style: pw.TextStyle(fontSize: 10, color: color)),
    );
  }

  static pw.Widget _buildInvoiceDetailRow(
    String label,
    String colon,
    String value,
    PdfColor color,
  ) {
    return pw.Padding(
      padding: const pw.EdgeInsets.only(bottom: 6),
      child: pw.Row(
        mainAxisAlignment: pw.MainAxisAlignment.end,
        children: [
          pw.Container(
            width: 80,
            child: pw.Text(
              label,
              style: pw.TextStyle(fontSize: 10, color: color),
            ),
          ),
          pw.Text(colon, style: pw.TextStyle(fontSize: 10, color: color)),
          pw.SizedBox(width: 16),
          pw.Container(
            width: 100,
            child: pw.Text(
              value,
              style: pw.TextStyle(
                fontSize: 10,
                fontWeight: pw.FontWeight.bold,
                color: color,
              ),
            ),
          ),
        ],
      ),
    );
  }

  static pw.Widget _buildTableHeader(String text) {
    return pw.Padding(
      padding: const pw.EdgeInsets.symmetric(vertical: 8, horizontal: 4),
      child: pw.Text(
        text,
        style: pw.TextStyle(
          fontSize: 10,
          fontWeight: pw.FontWeight.bold,
          color: PdfColors.white,
        ),
        textAlign: pw.TextAlign.center,
      ),
    );
  }

  static pw.Widget _buildTableCell(
    String text, {
    pw.TextAlign align = pw.TextAlign.center,
  }) {
    return pw.Padding(
      padding: const pw.EdgeInsets.symmetric(vertical: 10, horizontal: 8),
      child: pw.Text(
        text,
        style: const pw.TextStyle(fontSize: 10, color: PdfColors.black),
        textAlign: align,
      ),
    );
  }

  static pw.Widget _buildSummaryRow(
    String label,
    String colon,
    String value,
    PdfColor color, {
    bool isBold = false,
  }) {
    return pw.Row(
      mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
      children: [
        pw.Text(
          label,
          style: pw.TextStyle(
            fontSize: 10,
            fontWeight: isBold ? pw.FontWeight.bold : pw.FontWeight.normal,
            color: color,
          ),
        ),
        pw.Row(
          children: [
            pw.Text(colon, style: pw.TextStyle(fontSize: 10, color: color)),
            pw.SizedBox(width: 16),
            pw.Container(
              width: 90,
              alignment: pw.Alignment.centerRight,
              child: pw.Text(
                value,
                style: pw.TextStyle(
                  fontSize: 10,
                  fontWeight:
                      isBold ? pw.FontWeight.bold : pw.FontWeight.normal,
                  color: color,
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  static Future<Uint8List> _generateThermalPdf({
    required Map<String, dynamic> saleData,
    required String customerName,
    required String businessName,
    String? vatNumber,
    String? vrn,
    String? branchPhone,
    required Map<String, dynamic> invoiceSettings,
  }) async {
    final pdf = pw.Document();

    final primaryColorHex =
        invoiceSettings['invoice_color']?.toString() ?? '#10B981';
    final darkColor = PdfColor.fromHex('#111827');

    final String invoiceNo = saleData['sale_no']?.toString() ?? 'N/A';
    final String saleId = saleData['id']?.toString() ?? invoiceNo;
    final String rawDateStr =
        saleData['sale_date']?.toString() ??
        saleData['created_at']?.toString() ??
        '';
    String invoiceDate = DateFormat('dd MMM yyyy HH:mm').format(DateTime.now());
    if (rawDateStr.isNotEmpty) {
      try {
        final parsedDate = DateTime.tryParse(rawDateStr);
        if (parsedDate != null) {
          invoiceDate = DateFormat(
            'dd MMM yyyy HH:mm',
          ).format(parsedDate.toLocal());
        } else {
          invoiceDate = rawDateStr.split('.').first.replaceAll('T', ' ');
        }
      } catch (_) {
        invoiceDate = rawDateStr;
      }
    }
    final List<dynamic> items = saleData['items'] ?? [];

    double parseDouble(dynamic value) {
      if (value == null) return 0.0;
      if (value is num) return value.toDouble();
      if (value is String) return double.tryParse(value) ?? 0.0;
      return 0.0;
    }

    final bool isProforma =
        saleData['sale_status'] == 'proforma' ||
        saleData['payment_status'] == 'proforma' ||
        saleData['is_proforma'] == true;
    final double subtotal = parseDouble(
      saleData['subtotal'] ??
          saleData['total_amount'] ??
          saleData['grand_total'] ??
          saleData['total'] ??
          saleData['paid_amount'],
    );
    final double discount = parseDouble(saleData['discount']);
    final double tax = parseDouble(saleData['tax_amount'] ?? saleData['tax']);
    final double totalAmount = parseDouble(
      saleData['total_amount'] ??
          saleData['grand_total'] ??
          saleData['total'] ??
          saleData['paid_amount'],
    );
    final String paymentMode =
        isProforma
            ? 'PROFORMA / QUOTE'
            : (saleData['payment_method']?.toString() ?? 'Cash');

    // 80mm thermal receipt format (approx 72mm printable width)
    pdf.addPage(
      pw.Page(
        pageFormat: PdfPageFormat.roll80,
        margin: const pw.EdgeInsets.symmetric(horizontal: 10, vertical: 15),
        build: (pw.Context context) {
          return pw.Column(
            crossAxisAlignment: pw.CrossAxisAlignment.center,
            children: [
              pw.Text(
                businessName.toUpperCase(),
                style: pw.TextStyle(
                  fontSize: 16,
                  fontWeight: pw.FontWeight.bold,
                  color: darkColor,
                ),
                textAlign: pw.TextAlign.center,
              ),
              pw.SizedBox(height: 4),
              if (branchPhone != null && branchPhone.isNotEmpty)
                pw.Text(branchPhone, style: const pw.TextStyle(fontSize: 8)),
              if (vatNumber != null && vatNumber.isNotEmpty)
                pw.Text(
                  'TIN: $vatNumber',
                  style: const pw.TextStyle(fontSize: 8),
                ),
              if (vrn != null && vrn.isNotEmpty)
                pw.Text('VRN: $vrn', style: const pw.TextStyle(fontSize: 8)),

              pw.SizedBox(height: 10),
              pw.Divider(thickness: 1, borderStyle: pw.BorderStyle.dashed),
              pw.SizedBox(height: 6),

              if (isProforma)
                pw.Text(
                  'PROFORMA INVOICE',
                  style: pw.TextStyle(
                    fontSize: 12,
                    fontWeight: pw.FontWeight.bold,
                  ),
                ),
              if (isProforma) pw.SizedBox(height: 6),
              pw.Row(
                mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                children: [
                  pw.Text(
                    isProforma ? 'PRF No:' : 'RCPT No:',
                    style: const pw.TextStyle(fontSize: 9),
                  ),
                  pw.Text(
                    invoiceNo,
                    style: pw.TextStyle(
                      fontSize: 9,
                      fontWeight: pw.FontWeight.bold,
                    ),
                  ),
                ],
              ),
              pw.Row(
                mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                children: [
                  pw.Text('Date:', style: const pw.TextStyle(fontSize: 9)),
                  pw.Text(invoiceDate, style: const pw.TextStyle(fontSize: 9)),
                ],
              ),
              pw.Row(
                mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                children: [
                  pw.Text(
                    isProforma ? 'Status:' : 'Pay Mode:',
                    style: const pw.TextStyle(fontSize: 9),
                  ),
                  pw.Text(
                    paymentMode.toUpperCase(),
                    style: const pw.TextStyle(fontSize: 9),
                  ),
                ],
              ),
              pw.Row(
                mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                children: [
                  pw.Text('Customer:', style: const pw.TextStyle(fontSize: 9)),
                  pw.Text(customerName, style: const pw.TextStyle(fontSize: 9)),
                ],
              ),

              pw.SizedBox(height: 6),
              pw.Divider(thickness: 1, borderStyle: pw.BorderStyle.dashed),
              pw.SizedBox(height: 6),

              // Items Header
              pw.Row(
                children: [
                  pw.Expanded(
                    flex: 3,
                    child: pw.Text(
                      'Item',
                      style: pw.TextStyle(
                        fontSize: 9,
                        fontWeight: pw.FontWeight.bold,
                      ),
                    ),
                  ),
                  pw.Expanded(
                    flex: 1,
                    child: pw.Text(
                      'Qty',
                      style: pw.TextStyle(
                        fontSize: 9,
                        fontWeight: pw.FontWeight.bold,
                      ),
                      textAlign: pw.TextAlign.center,
                    ),
                  ),
                  pw.Expanded(
                    flex: 2,
                    child: pw.Text(
                      'Total',
                      style: pw.TextStyle(
                        fontSize: 9,
                        fontWeight: pw.FontWeight.bold,
                      ),
                      textAlign: pw.TextAlign.right,
                    ),
                  ),
                ],
              ),
              pw.SizedBox(height: 4),

              // Items List
              ...items.map((item) {
                final itemPrice = parseDouble(item['price']);
                final itemQty = parseDouble(item['quantity']);
                final total = itemPrice * itemQty;
                return pw.Padding(
                  padding: const pw.EdgeInsets.symmetric(vertical: 2),
                  child: pw.Row(
                    crossAxisAlignment: pw.CrossAxisAlignment.start,
                    children: [
                      pw.Expanded(
                        flex: 3,
                        child: pw.Text(
                          item['name'] ?? item['product']?['name'] ?? 'Item',
                          style: const pw.TextStyle(fontSize: 9),
                        ),
                      ),
                      pw.Expanded(
                        flex: 1,
                        child: pw.Text(
                          '${itemQty.toStringAsFixed(1)}',
                          style: const pw.TextStyle(fontSize: 9),
                          textAlign: pw.TextAlign.center,
                        ),
                      ),
                      pw.Expanded(
                        flex: 2,
                        child: pw.Text(
                          _currencyFormatter.format(total),
                          style: const pw.TextStyle(fontSize: 9),
                          textAlign: pw.TextAlign.right,
                        ),
                      ),
                    ],
                  ),
                );
              }),

              pw.SizedBox(height: 6),
              pw.Divider(thickness: 1, borderStyle: pw.BorderStyle.dashed),
              pw.SizedBox(height: 6),

              // Totals
              if (discount > 0)
                pw.Row(
                  mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                  children: [
                    pw.Text(
                      'Subtotal:',
                      style: const pw.TextStyle(fontSize: 9),
                    ),
                    pw.Text(
                      _currencyFormatter.format(subtotal),
                      style: const pw.TextStyle(fontSize: 9),
                    ),
                  ],
                ),
              if (discount > 0)
                pw.Row(
                  mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                  children: [
                    pw.Text(
                      'Discount:',
                      style: const pw.TextStyle(fontSize: 9),
                    ),
                    pw.Text(
                      _currencyFormatter.format(discount),
                      style: const pw.TextStyle(fontSize: 9),
                    ),
                  ],
                ),
              if (tax > 0)
                pw.Row(
                  mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                  children: [
                    pw.Text('Tax:', style: const pw.TextStyle(fontSize: 9)),
                    pw.Text(
                      _currencyFormatter.format(tax),
                      style: const pw.TextStyle(fontSize: 9),
                    ),
                  ],
                ),
              pw.SizedBox(height: 4),
              pw.Row(
                mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                children: [
                  pw.Text(
                    'TOTAL:',
                    style: pw.TextStyle(
                      fontSize: 12,
                      fontWeight: pw.FontWeight.bold,
                    ),
                  ),
                  pw.Text(
                    _currencyFormatter.format(totalAmount),
                    style: pw.TextStyle(
                      fontSize: 12,
                      fontWeight: pw.FontWeight.bold,
                    ),
                  ),
                ],
              ),

              pw.SizedBox(height: 12),
              pw.BarcodeWidget(
                barcode: pw.Barcode.qrCode(),
                data: 'https://stockflowkp.com/verify/$invoiceNo',
                width: 60,
                height: 60,
              ),
              pw.SizedBox(height: 8),

              pw.Text(
                'Thank you for your business!',
                style: const pw.TextStyle(fontSize: 9),
                textAlign: pw.TextAlign.center,
              ),
              pw.Text(
                'Powered by StockFlowKP',
                style: const pw.TextStyle(fontSize: 7),
                textAlign: pw.TextAlign.center,
              ),
            ],
          );
        },
      ),
    );

    return pdf.save();
  }
}
