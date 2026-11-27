import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';

class RecordPaymentFormPage extends StatefulWidget {
  final int txId;
  final double dueAmount;
  final bool isSale;
  final String title;
  final String subtitle;

  const RecordPaymentFormPage({
    super.key,
    required this.txId,
    required this.dueAmount,
    required this.isSale,
    required this.title,
    required this.subtitle,
  });

  @override
  State<RecordPaymentFormPage> createState() => _RecordPaymentFormPageState();
}

class _RecordPaymentFormPageState extends State<RecordPaymentFormPage> {
  late TextEditingController _amountController;
  final TextEditingController _noteController = TextEditingController();
  String _method = 'cash';
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _amountController = TextEditingController(text: widget.dueAmount.toStringAsFixed(0));
  }

  Future<void> _savePayment() async {
    final amt = double.tryParse(_amountController.text) ?? 0.0;
    if (amt <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter a valid amount')),
      );
      return;
    }

    setState(() => _isLoading = true);

    var res;
    if (widget.isSale) {
      res = await ProductApiService.addPaymentToSale(
        saleId: widget.txId,
        amount: amt,
        method: _method,
        note: _noteController.text,
      );
    } else {
      res = await ProductApiService.addPaymentToPurchase(
        purchaseId: widget.txId,
        amount: amt,
        method: _method,
        note: _noteController.text,
      );
    }

    if (!mounted) return;
    setState(() => _isLoading = false);

    if (res.isSuccess) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Payment recorded successfully!')),
      );
      Navigator.pop(context, true); // Return true to indicate success
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res.message ?? 'An error occurred')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        backgroundColor: cardColor,
        elevation: 0,
        centerTitle: true,
        title: Text(
          'Record Payment',
          style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 16),
        ),
        iconTheme: IconThemeData(color: textColor),
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Summary Card
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: widget.isSale ? const Color(0xFFEFF6FF) : const Color(0xFFFFF7ED),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: widget.isSale ? const Color(0xFFBFDBFE) : const Color(0xFFFED7AA),
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          widget.title,
                          style: TextStyle(
                            color: widget.isSale ? const Color(0xFF1E3A8A) : const Color(0xFF9A3412),
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${widget.isSale ? "Customer" : "Supplier"}: ${widget.subtitle}',
                          style: TextStyle(
                            color: widget.isSale ? const Color(0xFF1E40AF) : const Color(0xFFC2410C),
                            fontSize: 14,
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          'Amount Due',
                          style: TextStyle(
                            color: widget.isSale ? const Color(0xFF1E3A8A) : const Color(0xFF9A3412),
                            fontSize: 12,
                          ),
                        ),
                        Text(
                          'TSh ${NumberFormat('#,###').format(widget.dueAmount)}',
                          style: TextStyle(
                            color: widget.isSale ? const Color(0xFF1E3A8A) : const Color(0xFF9A3412),
                            fontWeight: FontWeight.w900,
                            fontSize: 24,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Form Fields
                  Text('Payment Amount (TSh)', style: TextStyle(color: textColor, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _amountController,
                    keyboardType: TextInputType.number,
                    style: TextStyle(color: textColor, fontSize: 18, fontWeight: FontWeight.bold),
                    decoration: InputDecoration(
                      filled: true,
                      fillColor: cardColor,
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide(color: dividerColor),
                      ),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide(color: dividerColor),
                      ),
                    ),
                  ),
                  const SizedBox(height: 20),

                  Text('Payment Method', style: TextStyle(color: textColor, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  DropdownButtonFormField<String>(
                    value: _method,
                    dropdownColor: cardColor,
                    style: TextStyle(color: textColor),
                    decoration: InputDecoration(
                      filled: true,
                      fillColor: cardColor,
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide(color: dividerColor),
                      ),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide(color: dividerColor),
                      ),
                    ),
                    items: const [
                      DropdownMenuItem(value: 'cash', child: Text('Cash')),
                      DropdownMenuItem(value: 'bank', child: Text('Bank')),
                      DropdownMenuItem(value: 'mobile_money', child: Text('Mobile Money')),
                    ],
                    onChanged: (val) {
                      if (val != null) {
                        setState(() => _method = val);
                      }
                    },
                  ),
                  const SizedBox(height: 20),

                  Text('Note (Optional)', style: TextStyle(color: textColor, fontWeight: FontWeight.bold)),
                  const SizedBox(height: 8),
                  TextField(
                    controller: _noteController,
                    style: TextStyle(color: textColor),
                    maxLines: 3,
                    decoration: InputDecoration(
                      hintText: 'Enter any payment notes here...',
                      hintStyle: TextStyle(color: mutedColor),
                      filled: true,
                      fillColor: cardColor,
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide(color: dividerColor),
                      ),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide(color: dividerColor),
                      ),
                    ),
                  ),
                ],
              ),
            ),
      bottomNavigationBar: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: cardColor,
          border: Border(top: BorderSide(color: dividerColor)),
        ),
        child: ElevatedButton(
          style: ElevatedButton.styleFrom(
            backgroundColor: const Color(0xFF10B981),
            padding: const EdgeInsets.symmetric(vertical: 16),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
          ),
          onPressed: _isLoading ? null : _savePayment,
          child: const Text(
            'Save Payment',
            style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.bold),
          ),
        ),
      ),
    );
  }
}
