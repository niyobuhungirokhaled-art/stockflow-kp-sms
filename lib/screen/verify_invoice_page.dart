import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../services/database_helper.dart';
import '../utils/theme_helper.dart';

class VerifyInvoicePage extends StatefulWidget {
  const VerifyInvoicePage({super.key});

  @override
  State<VerifyInvoicePage> createState() => _VerifyInvoicePageState();
}

class _VerifyInvoicePageState extends State<VerifyInvoicePage> {
  final MobileScannerController _scannerController = MobileScannerController();
  final TextEditingController _manualController = TextEditingController();
  bool _isProcessing = false;
  String? _resultMessage;
  bool _isValid = false;
  bool _isSwahili = false; // We will set this in build context

  @override
  void dispose() {
    _scannerController.dispose();
    _manualController.dispose();
    super.dispose();
  }

  Future<void> _verifyInvoice(String data) async {
    if (_isProcessing) return;
    
    setState(() {
      _isProcessing = true;
      _resultMessage = null;
    });

    String invoiceNo = data;
    // Extract invoice number if it's a URL (from QR code)
    if (data.contains('/verify/')) {
      invoiceNo = data.split('/verify/').last.trim();
    }

    try {
      final db = await DatabaseHelper().database;
      final result = await db.query(
        'sales',
        where: 'sale_no = ? OR id = ? OR local_id = ?',
        whereArgs: [invoiceNo, invoiceNo, invoiceNo],
      );

      setState(() {
        if (result.isNotEmpty) {
          _isValid = true;
          final sale = result.first;
          final date = sale['sale_date'] ?? 'N/A';
          final amount = sale['total'] ?? sale['paid_amount'] ?? sale['subtotal'] ?? 'N/A';
          final customer = sale['customer_name'] ?? (_isSwahili ? 'Mteja wa kawaida' : 'Walk-in Customer');
          
          _resultMessage = _isSwahili 
            ? '✅ INVOICE HALALI (AUTHENTIC)\n\n'
              'Namba ya Mauzo: $invoiceNo\n'
              'Mteja: $customer\n'
              'Tarehe: $date\n'
              'Kiasi: TZS $amount\n\n'
              'Invoice hii imetambuliwa rasmi kwenye Mfumo.'
            : '✅ VALID INVOICE (AUTHENTIC)\n\n'
              'Invoice No: $invoiceNo\n'
              'Customer: $customer\n'
              'Date: $date\n'
              'Amount: TZS $amount\n\n'
              'This invoice is officially recognized in the system.';
        } else {
          _isValid = false;
          _resultMessage = _isSwahili
            ? '❌ INVOICE FEKI (INVALID)\n\n'
              'Invoice namba "$invoiceNo" haipo kwenye mfumo au imetengenezwa nje ya StockFlow KP.'
            : '❌ FAKE INVOICE (INVALID)\n\n'
              'Invoice number "$invoiceNo" does not exist in the system or was generated outside StockFlow KP.';
        }
      });
    } catch (e) {
      setState(() {
        _isValid = false;
        _resultMessage = _isSwahili ? 'Tatizo kwenye kuhakiki: $e' : 'Verification error: $e';
      });
    } finally {
      setState(() {
        _isProcessing = false;
      });
    }
  }

  void _showResultDialog() {
    if (_resultMessage == null) return;
    
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        backgroundColor: ThemeHelper.cardColor(context),
        title: Row(
          children: [
            Icon(
              _isValid ? Icons.verified_user : Icons.gpp_bad,
              color: _isValid ? Colors.green : Colors.red,
            ),
            const SizedBox(width: 8),
            Text(
              _isValid 
                  ? (_isSwahili ? 'Imethibitishwa' : 'Verified') 
                  : (_isSwahili ? 'Kughushi (Fake)' : 'Forged (Fake)'),
              style: TextStyle(
                color: _isValid ? Colors.green : Colors.red,
                fontWeight: FontWeight.bold,
              ),
            ),
          ],
        ),
        content: Text(
          _resultMessage!,
          style: TextStyle(color: ThemeHelper.textColor(context), height: 1.5),
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(context);
              setState(() => _resultMessage = null);
              _scannerController.start();
            },
            child: const Text('OK', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = ThemeHelper.bgColor(context);
    final textColor = ThemeHelper.textColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    
    // Check current locale
    final l10n = AppLocalizations.of(context);
    _isSwahili = l10n?.localeName == 'sw';

    return Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        backgroundColor: cardColor,
        elevation: 1,
        iconTheme: IconThemeData(color: textColor),
        title: Text(
          _isSwahili ? 'Hakiki Invoice (Verify)' : 'Verify Invoice',
          style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 18),
        ),
        centerTitle: true,
      ),
      body: Column(
        children: [
          Expanded(
            flex: 5,
            child: Stack(
              children: [
                MobileScanner(
                  controller: _scannerController,
                  onDetect: (capture) {
                    final barcodes = capture.barcodes;
                    if (barcodes.isNotEmpty && !_isProcessing) {
                      final code = barcodes.first.rawValue;
                      if (code != null && code.isNotEmpty) {
                        _scannerController.stop();
                        _verifyInvoice(code).then((_) => _showResultDialog());
                      }
                    }
                  },
                ),
                // Scanner Target Overlay
                Center(
                  child: Container(
                    width: 250,
                    height: 250,
                    decoration: BoxDecoration(
                      border: Border.all(color: Colors.greenAccent, width: 3),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Stack(
                      children: [
                        Align(
                          alignment: Alignment.center,
                          child: Container(
                            height: 2,
                            width: 230,
                            color: Colors.greenAccent.withValues(alpha: 0.5),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                Positioned(
                  bottom: 30,
                  left: 0,
                  right: 0,
                  child: Center(
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 10),
                      decoration: BoxDecoration(
                        color: Colors.black.withValues(alpha: 0.7),
                        borderRadius: BorderRadius.circular(30),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          const Icon(Icons.qr_code_scanner, color: Colors.white, size: 18),
                          const SizedBox(width: 8),
                          Flexible(
                            child: Text(
                              _isSwahili ? 'Mwelekezee Kamera kwenye QR Code' : 'Point the Camera at the QR Code',
                              style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold),
                              textAlign: TextAlign.center,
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
          Expanded(
            flex: 4,
            child: Container(
              decoration: BoxDecoration(
                color: cardColor,
                borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
                boxShadow: [
                  BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 10, offset: const Offset(0, -5))
                ],
              ),
              padding: const EdgeInsets.all(24.0),
              child: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.keyboard, color: Colors.blue),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            _isSwahili ? 'Au ingiza Namba ya Invoice kwa mkono:' : 'Or enter Invoice Number manually:',
                            style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 15),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: _manualController,
                      style: TextStyle(color: textColor),
                      decoration: InputDecoration(
                        hintText: _isSwahili ? 'Mfano: INV-2026-001' : 'Example: INV-2026-001',
                        hintStyle: TextStyle(color: ThemeHelper.textMuted(context)),
                        filled: true,
                        fillColor: bgColor,
                        prefixIcon: const Icon(Icons.receipt_long, color: Colors.blue),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                        ),
                      ),
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.infinity,
                      height: 54,
                      child: ElevatedButton(
                        onPressed: () {
                          if (_manualController.text.trim().isNotEmpty) {
                            _scannerController.stop();
                            _verifyInvoice(_manualController.text.trim()).then((_) => _showResultDialog());
                          }
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.blue.shade700,
                          elevation: 2,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: _isProcessing 
                            ? const SizedBox(width: 24, height: 24, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2.5))
                            : Text(
                                _isSwahili ? 'HAKIKI INVOICE' : 'VERIFY INVOICE', 
                                style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 16)
                              ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
