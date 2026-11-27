import 'package:flutter/material.dart';
import '../services/product_api_service.dart';

/// Revalues a remaining purchase batch using the same rules as the web app.
class BatchPriceDialog extends StatefulWidget {
  final List<Map<String, dynamic>> items;
  final bool canEditSellingPrice;
  const BatchPriceDialog({
    super.key,
    required this.items,
    required this.canEditSellingPrice,
  });

  @override
  State<BatchPriceDialog> createState() => _BatchPriceDialogState();
}

class _BatchPriceDialogState extends State<BatchPriceDialog> {
  final _form = GlobalKey<FormState>();
  final _buy = TextEditingController();
  final _sell = TextEditingController();
  final _reason = TextEditingController();
  int _selected = 0;
  bool _saving = false;
  String? _error;
  Map<String, dynamic> get _item => widget.items[_selected];
  String get _oldBuy =>
      (_item['stock_buy_price'] ?? _item['buy_price'] ?? 0).toString();
  String get _oldSell => (_item['product']?['sell_price'] ?? 0).toString();

  @override
  void initState() {
    super.initState();
    _fillPrices();
  }

  void _fillPrices() {
    _buy.text = _oldBuy;
    _sell.text = _oldSell;
    _error = null;
  }

  @override
  void dispose() {
    _buy.dispose();
    _sell.dispose();
    _reason.dispose();
    super.dispose();
  }

  String? _validatePrice(String? input, int decimals) {
    final value = input?.trim() ?? '';
    if (!RegExp('^\\d+(?:\\.\\d{1,$decimals})?\$').hasMatch(value)) {
      return 'Enter a positive price or zero (up to $decimals decimals).';
    }
    final number = double.tryParse(value);
    if (number == null || !number.isFinite || number > 999999999999.99) {
      return 'Enter a valid price.';
    }
    return null;
  }

  Future<void> _save() async {
    if (_saving || !(_form.currentState?.validate() ?? false)) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    final result = await ProductApiService.updateBatchPrices(
      batchId: int.parse(_item['id'].toString()),
      buyPrice: _buy.text.trim(),
      expectedBuyPrice: _oldBuy,
      sellPrice: _sell.text.trim(),
      expectedSellPrice: _oldSell,
      reason: _reason.text.trim(),
    );
    if (!mounted) return;
    if (result.isSuccess) {
      Navigator.pop(context, true);
    } else {
      setState(() {
        _saving = false;
        _error = result.message ?? 'Could not update prices.';
      });
    }
  }

  @override
  Widget build(BuildContext context) => PopScope(
    canPop: !_saving,
    child: AlertDialog(
      title: const Text('Edit buying & selling prices'),
      content: SizedBox(
        width: 460,
        child: SingleChildScrollView(
          child: Form(
            key: _form,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                DropdownButtonFormField<int>(
                  value: _selected,
                  isExpanded: true,
                  decoration: const InputDecoration(
                    labelText: 'Product / Batch',
                    border: OutlineInputBorder(),
                  ),
                  items: List.generate(widget.items.length, (index) {
                    final item = widget.items[index];
                    return DropdownMenuItem(
                      value: index,
                      child: Text(
                        '${item['product']?['name'] ?? 'Product'} · Batch #${item['id']}',
                        overflow: TextOverflow.ellipsis,
                      ),
                    );
                  }),
                  onChanged:
                      _saving
                          ? null
                          : (value) {
                            if (value == null) return;
                            setState(() {
                              _selected = value;
                              _fillPrices();
                            });
                          },
                ),
                const SizedBox(height: 8),
                Text('Remaining quantity: ${_item['remaining_qty']}'),
                const SizedBox(height: 16),
                TextFormField(
                  controller: _buy,
                  enabled: !_saving,
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  validator: (value) => _validatePrice(value, 6),
                  decoration: const InputDecoration(
                    labelText: 'Buying price per stock unit',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 16),
                TextFormField(
                  controller: _sell,
                  enabled: !_saving && widget.canEditSellingPrice,
                  keyboardType: const TextInputType.numberWithOptions(
                    decimal: true,
                  ),
                  validator: (value) => _validatePrice(value, 2),
                  decoration: const InputDecoration(
                    labelText: 'Selling price per stock unit',
                    border: OutlineInputBorder(),
                  ),
                ),
                if (!widget.canEditSellingPrice)
                  const Padding(
                    padding: EdgeInsets.only(top: 8),
                    child: Text(
                      'Editing the selling price requires product editing permission.',
                    ),
                  ),
                const SizedBox(height: 16),
                TextFormField(
                  controller: _reason,
                  enabled: !_saving,
                  maxLength: 1000,
                  minLines: 2,
                  maxLines: 3,
                  validator:
                      (value) =>
                          value == null || value.trim().isEmpty
                              ? 'Enter a reason for this change.'
                              : null,
                  decoration: const InputDecoration(
                    labelText: 'Reason',
                    border: OutlineInputBorder(),
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Buying price applies to the remaining stock in this batch. Selling price applies to this product across batches and branches. Purchase invoices and past sales stay unchanged.',
                ),
                if (_error != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 12),
                    child: Text(
                      _error!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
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
          child: const Text('Cancel'),
        ),
        FilledButton(
          onPressed: _saving ? null : _save,
          child:
              _saving
                  ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                  : const Text('Save prices'),
        ),
      ],
    ),
  );
}
