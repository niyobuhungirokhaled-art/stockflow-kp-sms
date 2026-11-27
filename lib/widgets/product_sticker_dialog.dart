import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import '../utils/theme_helper.dart';

class ProductStickerDialog extends StatefulWidget {
  final Map<String, dynamic> item;

  const ProductStickerDialog({super.key, required this.item});

  static Future<void> show(BuildContext context, {required Map<String, dynamic> item}) {
    return showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) => ProductStickerDialog(item: item),
    );
  }

  @override
  State<ProductStickerDialog> createState() => _ProductStickerDialogState();
}

class _ProductStickerDialogState extends State<ProductStickerDialog> {
  String _selectedFormat = 'qr'; // 'qr' or 'barcode'
  String _businessName = 'Stockflow Merchant';
  bool _isGeneratingPdf = false;

  @override
  void initState() {
    super.initState();
    _loadBusinessName();
  }

  Future<void> _loadBusinessName() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final name = prefs.getString('current_branch_name') ??
          prefs.getString('business_name') ??
          'Stockflow Merchant';
      if (mounted) {
        setState(() {
          _businessName = name;
        });
      }
    } catch (_) {}
  }

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);
  final Color _greenColor = const Color(0xFF10B981);

  String _formatCurrency(double amount) {
    final formatter = NumberFormat('#,##0.##');
    return 'TSh ${formatter.format(amount)}';
  }

  String get _productName => widget.item['name'] ?? 'Product Item';
  String get _unit => widget.item['unit'] ?? 'Pcs';
  double get _salesPrice => (widget.item['rawSalesPrice'] as num?)?.toDouble() ?? 0.0;
  String get _sku => widget.item['sku']?.toString().isNotEmpty == true
      ? widget.item['sku'].toString()
      : widget.item['barcode']?.toString().isNotEmpty == true
          ? widget.item['barcode'].toString()
          : 'SKU-${widget.item['id'] ?? widget.item['local_id'] ?? '1001'}';

  String get _barcodeData {
    if (widget.item['barcode']?.toString().isNotEmpty == true) {
      return widget.item['barcode'].toString();
    }
    if (widget.item['sku']?.toString().isNotEmpty == true) {
      return widget.item['sku'].toString();
    }
    final int? remoteId = widget.item['id'] as int?;
    final int? localId = widget.item['local_id'] as int?;
    return (remoteId ?? localId ?? 1001).toString();
  }

  String get _qrCodePayload {
    final int? remoteId = widget.item['id'] as int?;
    const String storefrontUrl = 'https://dukalangu.stockflow.world';
    if (remoteId != null) {
      return '$storefrontUrl/product/$remoteId';
    }
    return '$storefrontUrl/product/${widget.item['local_id']}?sku=$_sku';
  }

  Future<Uint8List> _generateStickerPdf() async {
    final pdf = pw.Document();

    final String name = _productName;
    final String priceStr = _formatCurrency(_salesPrice);
    final String unitStr = _unit;
    final String codeData = _selectedFormat == 'qr' ? _qrCodePayload : _barcodeData;
    final String business = _businessName;

    // Define label page format: 50mm x 35mm
    const double widthMm = 50;
    const double heightMm = 35;

    pdf.addPage(
      pw.Page(
        pageFormat: const PdfPageFormat(
          widthMm * PdfPageFormat.mm,
          heightMm * PdfPageFormat.mm,
          marginAll: 3 * PdfPageFormat.mm,
        ),
        build: (pw.Context context) {
          return pw.Container(
            padding: const pw.EdgeInsets.all(4),
            decoration: pw.BoxDecoration(
              border: pw.Border.all(color: PdfColors.grey400, width: 0.8),
              borderRadius: pw.BorderRadius.circular(4),
            ),
            child: pw.Column(
              crossAxisAlignment: pw.CrossAxisAlignment.center,
              mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
              children: [
                // Business Header
                pw.Text(
                  business.toUpperCase(),
                  style: pw.TextStyle(
                    fontSize: 7,
                    fontWeight: pw.FontWeight.bold,
                    color: PdfColors.grey700,
                  ),
                  maxLines: 1,
                  overflow: pw.TextOverflow.clip,
                ),
                pw.SizedBox(height: 2),

                // Product Name
                pw.Text(
                  name,
                  textAlign: pw.TextAlign.center,
                  style: pw.TextStyle(
                    fontSize: 9,
                    fontWeight: pw.FontWeight.bold,
                    color: PdfColors.black,
                  ),
                  maxLines: 1,
                  overflow: pw.TextOverflow.clip,
                ),
                pw.SizedBox(height: 2),

                // Code (QR Code for URL or Barcode for Number)
                pw.Expanded(
                  child: pw.Center(
                    child: _selectedFormat == 'qr'
                        ? pw.BarcodeWidget(
                            barcode: pw.Barcode.qrCode(),
                            data: codeData,
                            width: 50,
                            height: 50,
                          )
                        : pw.BarcodeWidget(
                            barcode: pw.Barcode.code128(),
                            data: codeData,
                            width: 100,
                            height: 32,
                            drawText: true,
                            textStyle: const pw.TextStyle(fontSize: 6),
                          ),
                  ),
                ),
                pw.SizedBox(height: 2),

                // Price Footer
                pw.Row(
                  mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
                  children: [
                    pw.Text(
                      'Unit: $unitStr',
                      style: const pw.TextStyle(fontSize: 6, color: PdfColors.grey700),
                    ),
                    pw.Text(
                      priceStr,
                      style: pw.TextStyle(
                        fontSize: 8,
                        fontWeight: pw.FontWeight.bold,
                        color: PdfColors.green900,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );

    return pdf.save();
  }

  Future<void> _printSticker() async {
    setState(() => _isGeneratingPdf = true);
    try {
      final bytes = await _generateStickerPdf();
      await Printing.layoutPdf(
        onLayout: (_) async => bytes,
        name: 'Sticker_${_productName.replaceAll(' ', '_')}',
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Print error: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _isGeneratingPdf = false);
    }
  }

  Future<void> _shareSticker() async {
    setState(() => _isGeneratingPdf = true);
    try {
      final bytes = await _generateStickerPdf();
      await Printing.sharePdf(
        bytes: bytes,
        filename: 'Sticker_${_productName.replaceAll(' ', '_')}.pdf',
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Share error: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) setState(() => _isGeneratingPdf = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        top: 20,
        bottom: MediaQuery.of(context).padding.bottom + 20,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header title & close
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  Icon(Icons.qr_code_2_rounded, color: _greenColor, size: 24),
                  const SizedBox(width: 8),
                  Text(
                    'Product Sticker / Label',
                    style: TextStyle(
                      color: _textColor,
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
              IconButton(
                icon: Icon(Icons.close, color: _textColor),
                onPressed: () => Navigator.pop(context),
              ),
            ],
          ),
          const SizedBox(height: 16),

          // Code Format Selector (QR Code vs Barcode)
          Container(
            padding: const EdgeInsets.all(4),
            decoration: BoxDecoration(
              color: _bgColor,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
            ),
            child: Row(
              children: [
                Expanded(
                  child: GestureDetector(
                    onTap: () => setState(() => _selectedFormat = 'qr'),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      decoration: BoxDecoration(
                        color: _selectedFormat == 'qr' ? _greenColor : Colors.transparent,
                        borderRadius: BorderRadius.circular(9),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.qr_code_2_rounded,
                            size: 18,
                            color: _selectedFormat == 'qr' ? Colors.white : _textMuted,
                          ),
                          const SizedBox(width: 6),
                          Text(
                            'QR Code',
                            style: TextStyle(
                              color: _selectedFormat == 'qr' ? Colors.white : _textMuted,
                              fontSize: 13,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                Expanded(
                  child: GestureDetector(
                    onTap: () => setState(() => _selectedFormat = 'barcode'),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      decoration: BoxDecoration(
                        color: _selectedFormat == 'barcode' ? _greenColor : Colors.transparent,
                        borderRadius: BorderRadius.circular(9),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(
                            Icons.qr_code_scanner_rounded,
                            size: 18,
                            color: _selectedFormat == 'barcode' ? Colors.white : _textMuted,
                          ),
                          const SizedBox(width: 6),
                          Text(
                            'Barcode',
                            style: TextStyle(
                              color: _selectedFormat == 'barcode' ? Colors.white : _textMuted,
                              fontSize: 13,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),

          // Live Product Sticker Preview Card
          Center(
            child: Container(
              width: 240,
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: Colors.grey.shade300, width: 1.5),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.08),
                    blurRadius: 12,
                    offset: const Offset(0, 4),
                  ),
                ],
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  // Merchant Header
                  Text(
                    _businessName.toUpperCase(),
                    style: TextStyle(
                      color: Colors.grey.shade700,
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 0.5,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 4),

                  // Product Title
                  Text(
                    _productName,
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      color: Colors.black,
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 10),

                  // Interactive QR / Barcode Preview
                  if (_selectedFormat == 'qr') ...[
                    QrImageView(
                      data: _qrCodePayload,
                      version: QrVersions.auto,
                      size: 130.0,
                      gapless: false,
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Scan to view item online',
                      style: TextStyle(color: Colors.grey.shade600, fontSize: 9),
                    ),
                  ] else ...[
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 10),
                      decoration: BoxDecoration(
                        color: Colors.grey.shade50,
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Column(
                        children: [
                          Icon(Icons.barcode_reader, size: 48, color: Colors.grey.shade800),
                          const SizedBox(height: 4),
                          Text(
                            _barcodeData,
                            style: const TextStyle(
                              fontFamily: 'monospace',
                              fontWeight: FontWeight.bold,
                              fontSize: 12,
                              color: Colors.black87,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],

                  const SizedBox(height: 12),
                  const Divider(height: 1, color: Colors.black12),
                  const SizedBox(height: 8),

                  // Price Footer
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Unit: $_unit',
                        style: TextStyle(color: Colors.grey.shade600, fontSize: 10),
                      ),
                      Text(
                        _formatCurrency(_salesPrice),
                        style: const TextStyle(
                          color: Color(0xFF15803D),
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          // Open E-Commerce Link Preview Button
          OutlinedButton.icon(
            onPressed: () async {
              final Uri uri = Uri.parse(_qrCodePayload);
              if (await canLaunchUrl(uri)) {
                await launchUrl(uri, mode: LaunchMode.externalApplication);
              } else {
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text('Product Link: $_qrCodePayload')),
                  );
                }
              }
            },
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(vertical: 12),
              side: BorderSide(color: _dividerColor.withValues(alpha: 0.4)),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            icon: Icon(Icons.open_in_new_rounded, color: _textColor, size: 18),
            label: Text(
              'Open Product in E-Commerce Store',
              style: TextStyle(
                color: _textColor,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          const SizedBox(height: 12),

          // Action Buttons: Print & Share
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: _isGeneratingPdf ? null : _shareSticker,
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    side: BorderSide(color: _greenColor),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  icon: Icon(Icons.share_outlined, color: _greenColor, size: 20),
                  label: Text(
                    'Share Sticker',
                    style: TextStyle(
                      color: _greenColor,
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: ElevatedButton.icon(
                  onPressed: _isGeneratingPdf ? null : _printSticker,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _greenColor,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    elevation: 0,
                  ),
                  icon: _isGeneratingPdf
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                        )
                      : const Icon(Icons.print_rounded, color: Colors.white, size: 20),
                  label: Text(
                    _isGeneratingPdf ? 'Preparing...' : 'Print Sticker',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
