import 'package:flutter/material.dart';
import '../l10n/app_localizations.dart';
import '../utils/sale_units.dart';
import '../utils/theme_helper.dart';
import '../utils/product_measurement.dart';

Future<Map<String, dynamic>?> selectSaleUnit(
  BuildContext context,
  Map<String, dynamic> item, {
  required double availableStock,
  Map<String, dynamic>? initial,
}) => showDialog<Map<String, dynamic>>(
  context: context,
  builder:
      (_) => SaleUnitDialog(
        item: item,
        availableStock: availableStock,
        initial: initial,
      ),
);

class SaleUnitDialog extends StatefulWidget {
  final Map<String, dynamic> item;
  final double availableStock;
  final Map<String, dynamic>? initial;
  const SaleUnitDialog({
    super.key,
    required this.item,
    required this.availableStock,
    this.initial,
  });
  @override
  State<SaleUnitDialog> createState() => _SaleUnitDialogState();
}

class _SaleUnitDialogState extends State<SaleUnitDialog> {
  final _quantity = TextEditingController();
  final _price = TextEditingController();
  late List<SaleUnitOption> _units;
  late SaleUnitOption _unit;
  String? _error;
  @override
  void initState() {
    super.initState();
    _units = SaleUnits.options(widget.item);
    _unit = _units.firstWhere(
      (unit) =>
          widget.initial != null &&
          unit.localId == widget.initial!['sale_unit_local_id'] &&
          unit.name == widget.initial!['unit'],
      orElse: () => _units.first,
    );
    _quantity.text = (widget.initial?['quantity'] ?? 1).toString();
    _price.text = (widget.initial?['price'] ?? _unit.price)?.toString() ?? '';
  }

  @override
  void dispose() {
    _quantity.dispose();
    _price.dispose();
    super.dispose();
  }

  void _submit() {
    final l10n = AppLocalizations.of(context)!;
    final qty = double.tryParse(_quantity.text.trim());
    final price = ProductMeasurement.parseNonnegative(
      _price.text,
      decimalPlaces: 2,
    );
    if (qty == null ||
        !SaleUnits.validQuantity(widget.item, qty, _unit.factor)) {
      setState(() => _error = l10n.saleUnitInvalidQuantity);
      return;
    }
    if (price == null) {
      setState(() => _error = l10n.saleUnitInvalidPrice);
      return;
    }
    if (!SaleUnits.isService(widget.item) &&
        qty * _unit.factor > widget.availableStock + 0.0000001) {
      setState(() => _error = l10n.saleUnitInsufficientStock);
      return;
    }
    Navigator.pop(context, SaleUnits.line(widget.item, _unit, qty, price));
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final baseUnit = widget.item['stock_unit'] ?? widget.item['unit'] ?? 'Pcs';
    final quantity = double.tryParse(_quantity.text) ?? 0;
    final allowsDecimal =
        SaleUnits.isService(widget.item) ||
        SaleUnits.allowsDecimal(widget.item);
    return AlertDialog(
      backgroundColor: ThemeHelper.cardColor(context),
      title: Text(
        widget.item['name']?.toString() ?? '',
        style: TextStyle(color: ThemeHelper.textColor(context)),
      ),
      content: SizedBox(
        width: 360,
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (_units.length > 1) ...[
                DropdownButtonFormField<SaleUnitOption>(
                  key: const ValueKey('sale-unit'),
                  value: _unit,
                  isExpanded: true,
                  decoration: InputDecoration(labelText: l10n.saleUnitLabel),
                  items:
                      _units
                          .map(
                            (unit) => DropdownMenuItem(
                              value: unit,
                              child: Text(unit.name),
                            ),
                          )
                          .toList(),
                  onChanged:
                      (unit) => setState(() {
                        _unit = unit!;
                        _price.text = unit.price?.toString() ?? '';
                        _error = null;
                      }),
                ),
                const SizedBox(height: 12),
                Text(
                  '1 ${_unit.name} = ${_unit.factor} $baseUnit',
                  style: TextStyle(color: ThemeHelper.textMuted(context)),
                ),
                const SizedBox(height: 12),
              ],
              TextField(
                key: const ValueKey('sale-unit-quantity'),
                controller: _quantity,
                keyboardType: TextInputType.numberWithOptions(
                  decimal: allowsDecimal,
                ),
                decoration: InputDecoration(
                  labelText: l10n.quantity,
                  suffixText: _unit.name,
                  helperText:
                      allowsDecimal
                          ? (Localizations.localeOf(context).languageCode ==
                                  'sw'
                              ? 'Mfano 4.5; hadi nafasi 3 za desimali.'
                              : 'Example: 4.5; up to 3 decimal places.')
                          : null,
                ),
                onChanged: (_) => setState(() => _error = null),
              ),
              const SizedBox(height: 12),
              TextField(
                key: const ValueKey('sale-unit-price'),
                controller: _price,
                keyboardType: const TextInputType.numberWithOptions(
                  decimal: true,
                ),
                decoration: InputDecoration(
                  labelText: '${l10n.saleUnitSellingPrice} / ${_unit.name}',
                  prefixText: 'TSh ',
                ),
              ),
              if (!SaleUnits.isService(widget.item)) ...[
                const SizedBox(height: 14),
                Text(
                  '${l10n.saleUnitAvailableStock}: ${widget.availableStock} $baseUnit',
                ),
                Text(
                  '${l10n.saleUnitStockDeduction}: ${quantity * _unit.factor} $baseUnit',
                ),
              ],
              if (_error != null) ...[
                const SizedBox(height: 12),
                Text(_error!, style: const TextStyle(color: Colors.redAccent)),
              ],
            ],
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(l10n.cancel),
        ),
        FilledButton(
          onPressed: _submit,
          child: Text(widget.initial == null ? l10n.add : l10n.saveChanges),
        ),
      ],
    );
  }
}
