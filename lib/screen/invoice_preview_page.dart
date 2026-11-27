import 'package:flutter/material.dart';
import 'package:pdf/pdf.dart';
import 'package:printing/printing.dart';
import '../utils/invoice_bluetooth_printer.dart';
import '../utils/invoice_pdf_generator.dart';
import 'printer_settings_page.dart';

class InvoicePreviewPage extends StatefulWidget {
  final Map<String, dynamic> saleData;
  final String customerName;
  final String businessName;
  final String? vatNumber;
  final String? vrn;
  final String? branchPhone;
  final Map<String, dynamic> invoiceSettings;

  const InvoicePreviewPage({
    super.key,
    required this.saleData,
    required this.customerName,
    required this.businessName,
    this.vatNumber,
    this.vrn,
    this.branchPhone,
    required this.invoiceSettings,
  });

  @override
  State<InvoicePreviewPage> createState() => _InvoicePreviewPageState();
}

class _InvoicePreviewPageState extends State<InvoicePreviewPage> {
  bool _isThermal = false;

  @override
  Widget build(BuildContext context) {
    final isProforma =
        widget.saleData['sale_status'] == 'proforma' ||
        widget.saleData['payment_status'] == 'proforma' ||
        widget.saleData['is_proforma'] == true;
    final documentName = isProforma ? 'Proforma' : 'Invoice';
    final primaryColor = Color(
      int.parse(
        (widget.invoiceSettings['invoice_color']?.toString() ?? '#10B981')
            .replaceAll('#', '0xFF'),
      ),
    );

    return Scaffold(
      backgroundColor: const Color(0xFF0F172A),
      appBar: AppBar(
        title: Text(
          _isThermal
              ? (isProforma ? 'Proforma (80mm)' : 'POS Receipt (80mm)')
              : '$documentName (A4)',
          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
        centerTitle: true,
        backgroundColor: const Color(0xFF1E293B),
        foregroundColor: Colors.white,
        elevation: 1,
        actions: [
          // Format Switcher Segment (A4 vs Thermal)
          Container(
            margin: const EdgeInsets.symmetric(vertical: 8, horizontal: 8),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(color: Colors.white.withValues(alpha: 0.15)),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                InkWell(
                  onTap: () {
                    if (_isThermal) setState(() => _isThermal = false);
                  },
                  borderRadius: const BorderRadius.horizontal(
                    left: Radius.circular(9),
                  ),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: !_isThermal ? primaryColor : Colors.transparent,
                      borderRadius: const BorderRadius.horizontal(
                        left: Radius.circular(9),
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.description_outlined,
                          size: 14,
                          color: !_isThermal ? Colors.white : Colors.white60,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          'A4 $documentName',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight:
                                !_isThermal
                                    ? FontWeight.bold
                                    : FontWeight.normal,
                            color: !_isThermal ? Colors.white : Colors.white60,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                InkWell(
                  onTap: () {
                    if (!_isThermal) setState(() => _isThermal = true);
                  },
                  borderRadius: const BorderRadius.horizontal(
                    right: Radius.circular(9),
                  ),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: _isThermal ? primaryColor : Colors.transparent,
                      borderRadius: const BorderRadius.horizontal(
                        right: Radius.circular(9),
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.receipt_long_outlined,
                          size: 14,
                          color: _isThermal ? Colors.white : Colors.white60,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          '80mm Receipt',
                          style: TextStyle(
                            fontSize: 11,
                            fontWeight:
                                _isThermal
                                    ? FontWeight.bold
                                    : FontWeight.normal,
                            color: _isThermal ? Colors.white : Colors.white60,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),

          // Bluetooth Direct Print Button
          IconButton(
            icon: const Icon(
              Icons.bluetooth_connected,
              color: Color(0xFF38BDF8),
            ),
            tooltip: 'Print to Bluetooth POS',
            onPressed: () async {
              bool printed = await InvoiceBluetoothPrinter.printReceipt(
                saleData: widget.saleData,
                customerName: widget.customerName,
                businessName: widget.businessName,
                vatNumber: widget.vatNumber,
                vrn: widget.vrn,
                branchPhone: widget.branchPhone,
              );
              if (!mounted) return;
              if (printed) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Printed successfully!'),
                    backgroundColor: Color(0xFF10B981),
                  ),
                );
              } else {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text(
                      'Bluetooth printer disconnected. Opening printer settings...',
                    ),
                  ),
                );
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => const PrinterSettingsPage(),
                  ),
                );
              }
            },
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: PdfPreview(
        key: ValueKey(_isThermal),
        build:
            (format) => InvoicePdfGenerator.generateInvoicePdf(
              saleData: widget.saleData,
              customerName: widget.customerName,
              businessName: widget.businessName,
              vatNumber: widget.vatNumber,
              vrn: widget.vrn,
              branchPhone: widget.branchPhone,
              invoiceSettings: widget.invoiceSettings,
              isThermal: _isThermal,
            ),
        initialPageFormat: _isThermal ? PdfPageFormat.roll80 : PdfPageFormat.a4,
        maxPageWidth: _isThermal ? 440 : 840,
        scrollViewDecoration: const BoxDecoration(color: Color(0xFF0F172A)),
        padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
        canChangeOrientation: false,
        canChangePageFormat: false,
        canDebug: false,
        pdfFileName:
            '${_isThermal ? (isProforma ? 'Proforma' : 'Receipt') : documentName}_${widget.saleData['sale_no'] ?? 'SALES'}.pdf',
        loadingWidget: const Center(
          child: CircularProgressIndicator(color: Color(0xFF10B981)),
        ),
      ),
    );
  }
}
