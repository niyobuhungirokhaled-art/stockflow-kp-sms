import 'package:flutter/material.dart';
import '../models/api_result.dart';

class SaleReturnDialog extends StatefulWidget {
  final List<Map<String, dynamic>> items;
  final bool isSw;
  final Future<ApiResult<Map<String, dynamic>>> Function(
    Map<String, double> quantities,
    String refundMethod,
    String reason,
    String note,
  )
  onSubmit;

  const SaleReturnDialog({
    super.key,
    required this.items,
    required this.isSw,
    required this.onSubmit,
  });

  @override
  State<SaleReturnDialog> createState() => _SaleReturnDialogState();
}

class _SaleReturnDialogState extends State<SaleReturnDialog> {
  final _form = GlobalKey<FormState>();
  final _note = TextEditingController();
  final Map<String, TextEditingController> _quantities = {};
  String _refundMethod = 'cash';
  String? _reason;
  String? _error;
  bool _saving = false;

  String _txt(String en, String sw) => widget.isSw ? sw : en;

  @override
  void initState() {
    super.initState();
    for (final item in widget.items) {
      _quantities[item['id'].toString()] = TextEditingController(text: '0');
    }
  }

  @override
  void dispose() {
    _note.dispose();
    for (final controller in _quantities.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    if (_saving || !_form.currentState!.validate()) return;
    final quantities = <String, double>{};
    for (final entry in _quantities.entries) {
      final quantity = double.parse(entry.value.text.trim());
      if (quantity > 0) quantities[entry.key] = quantity;
    }
    if (quantities.isEmpty) {
      setState(
        () =>
            _error = _txt(
              'Choose at least one quantity to return.',
              'Chagua quantity ya angalau bidhaa moja.',
            ),
      );
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final result = await widget.onSubmit(
        quantities,
        _refundMethod,
        _reason!,
        _note.text.trim(),
      );
      if (!mounted) return;
      if (result.isSuccess && result.data != null) {
        Navigator.pop(context, result.data);
      } else {
        setState(
          () =>
              _error =
                  result.message ??
                  _txt('Return failed.', 'Marejesho yameshindwa.'),
        );
      }
    } catch (_) {
      if (mounted) {
        setState(
          () =>
              _error = _txt(
                'Could not confirm the return. Check the sale online before trying again.',
                'Haikuwezekana kuthibitisha marejesho. Angalia sale mtandaoni kabla ya kujaribu tena.',
              ),
        );
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: !_saving,
      child: AlertDialog(
        title: Text(_txt('Return Items', 'Rudisha Bidhaa')),
        content: SizedBox(
          width: 480,
          child: SingleChildScrollView(
            child: Form(
              key: _form,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _txt(
                      'Enter quantities in the stock units shown. Returned value reduces the balance first; any excess payment is refunded.',
                      'Weka quantity kwa vipimo vya stoku vilivyoonyeshwa. Marejesho yanapunguza deni kwanza; malipo yaliyozidi yanarejeshwa.',
                    ),
                  ),
                  const SizedBox(height: 16),
                  for (final item in widget.items) ...[
                    Text(
                      item['product']?['name']?.toString() ??
                          item['product_name']?.toString() ??
                          'Product',
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                    Text(
                      '${_txt('Available to return', 'Unaweza kurudisha')}: ${item['returnable_quantity']} ${item['return_unit']}',
                    ),
                    TextFormField(
                      key: ValueKey('return-quantity-${item['id']}'),
                      controller: _quantities[item['id'].toString()],
                      enabled: !_saving,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      decoration: InputDecoration(
                        labelText: _txt(
                          'Return quantity',
                          'Quantity ya kurudisha',
                        ),
                        suffixText: item['return_unit']?.toString(),
                      ),
                      validator: (value) {
                        final quantity = double.tryParse(value?.trim() ?? '');
                        final max =
                            double.tryParse(
                              item['returnable_quantity'].toString(),
                            ) ??
                            0;
                        if (quantity == null ||
                            !quantity.isFinite ||
                            quantity < 0 ||
                            quantity > max) {
                          return _txt(
                            'Enter a quantity between 0 and $max.',
                            'Weka quantity kati ya 0 na $max.',
                          );
                        }
                        if (item['return_allows_decimal'] != true &&
                            quantity != quantity.truncateToDouble()) {
                          return _txt(
                            'Use whole quantities for this product.',
                            'Tumia quantity kamili kwa bidhaa hii.',
                          );
                        }
                        if ((quantity * 1000 - (quantity * 1000).round())
                                .abs() >
                            0.000001) {
                          return _txt(
                            'Use at most 3 decimal places.',
                            'Tumia desimali zisizozidi 3.',
                          );
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: 16),
                  ],
                  DropdownButtonFormField<String>(
                    value: _refundMethod,
                    decoration: InputDecoration(
                      labelText: _txt(
                        'Refund method',
                        'Njia ya kurejesha malipo',
                      ),
                    ),
                    items: [
                      DropdownMenuItem(
                        value: 'cash',
                        child: Text(_txt('Cash', 'Taslimu')),
                      ),
                      DropdownMenuItem(
                        value: 'bank',
                        child: Text(_txt('Bank', 'Benki')),
                      ),
                      DropdownMenuItem(
                        value: 'mobile_money',
                        child: Text(_txt('Mobile money', 'Pesa ya simu')),
                      ),
                      DropdownMenuItem(
                        value: 'cheque',
                        child: Text(_txt('Cheque', 'Hundi')),
                      ),
                    ],
                    onChanged:
                        _saving
                            ? null
                            : (value) => setState(() => _refundMethod = value!),
                  ),
                  DropdownButtonFormField<String>(
                    value: _reason,
                    isExpanded: true,
                    decoration: InputDecoration(
                      labelText: _txt(
                        'Reason for return',
                        'Sababu ya kurudisha',
                      ),
                    ),
                    items: [
                      DropdownMenuItem(
                        value: 'customer_did_not_like',
                        child: Text(
                          _txt('Customer did not like it', 'Mteja hakupenda'),
                        ),
                      ),
                      DropdownMenuItem(
                        value: 'wrong_item',
                        child: Text(_txt('Wrong item', 'Bidhaa isiyo sahihi')),
                      ),
                      DropdownMenuItem(
                        value: 'damaged_item',
                        child: Text(_txt('Damaged item', 'Bidhaa imeharibika')),
                      ),
                      DropdownMenuItem(
                        value: 'quality_issue',
                        child: Text(_txt('Quality issue', 'Tatizo la ubora')),
                      ),
                      DropdownMenuItem(
                        value: 'other',
                        child: Text(_txt('Other', 'Nyingine')),
                      ),
                    ],
                    onChanged:
                        _saving
                            ? null
                            : (value) => setState(() => _reason = value),
                    validator:
                        (value) =>
                            value == null
                                ? _txt('Choose a reason.', 'Chagua sababu.')
                                : null,
                  ),
                  TextFormField(
                    controller: _note,
                    enabled: !_saving,
                    maxLength: 1000,
                    maxLines: 2,
                    decoration: InputDecoration(
                      labelText: _txt('Note (optional)', 'Maelezo (si lazima)'),
                    ),
                  ),
                  if (_error != null)
                    Text(
                      _error!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    ),
                ],
              ),
            ),
          ),
        ),
        actions: [
          TextButton(
            onPressed: _saving ? null : () => Navigator.pop(context),
            child: Text(_txt('Cancel', 'Ghairi')),
          ),
          FilledButton(
            onPressed: _saving ? null : _submit,
            child:
                _saving
                    ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                    : Text(_txt('Confirm Return', 'Thibitisha Marejesho')),
          ),
        ],
      ),
    );
  }
}
