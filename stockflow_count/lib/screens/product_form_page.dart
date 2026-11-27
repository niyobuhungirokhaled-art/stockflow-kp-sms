import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:uuid/uuid.dart';
import '../services/api_service.dart';
import '../services/project_models.dart';

class ProductFormPage extends StatefulWidget {
  const ProductFormPage({
    super.key,
    required this.api,
    required this.projectId,
    this.product,
    this.barcode,
  });
  final ApiService api;
  final int projectId;
  final TempProduct? product;
  final String? barcode;
  @override
  State<ProductFormPage> createState() => _ProductFormPageState();
}

class _ProductFormPageState extends State<ProductFormPage> {
  final _form = GlobalKey<FormState>();
  final _uuid = const Uuid().v4();
  final _fields = <String, TextEditingController>{};
  bool _saving = false;
  bool _lookingUp = false;
  TempProduct? _existing;
  String? _lookupMessage;
  Map<String, dynamic>? _pending;
  String? _error;
  @override
  void initState() {
    super.initState();
    for (final key in [
      'name',
      'barcode',
      'sku',
      'brand',
      'category',
      'unit',
      'purchase_price',
      'selling_price',
    ]) {
      _fields[key] = TextEditingController(
        text:
            widget.product?.data[key]?.toString() ??
            (key == 'barcode' ? widget.barcode ?? '' : ''),
      );
    }
  }

  @override
  void dispose() {
    for (final c in _fields.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _scan() async {
    final value = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (_) => const BarcodeScannerPage()),
    );
    if (value != null && mounted) {
      setState(() => _fields['barcode']!.text = value);
      await _lookupBarcode();
    }
  }

  Future<void> _lookupBarcode() async {
    final barcode = _fields['barcode']!.text.trim();
    if (barcode.isEmpty || _lookingUp || widget.product != null) return;
    setState(() {
      _lookingUp = true;
      _error = null;
      _existing = null;
      _lookupMessage = null;
    });
    try {
      final products = await widget.api.findTempProducts(
        widget.projectId,
        search: barcode,
      );
      if (!mounted) return;
      final matches =
          products
              .where((p) => p.status != 'rejected' && p.barcode == barcode)
              .toList();
      setState(() {
        if (matches.length == 1) {
          _existing = matches.single;
          for (final field in _fields.entries) {
            field.value.text = _existing!.data[field.key]?.toString() ?? '';
          }
          _lookupMessage = 'Product found: ${_existing!.name}';
        } else {
          _lookupMessage =
              matches.isEmpty
                  ? 'No product with this barcode in this project. Enter its details to register it.'
                  : 'Multiple products use this barcode. Select the product in Scan & Count.';
        }
      });
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _lookingUp = false);
    }
  }

  Future<void> _save() async {
    if (_lookingUp) return;
    if (_existing != null) {
      Navigator.pop(context, _existing);
      return;
    }
    if (_saving || !_form.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    _pending ??= {
      if (widget.product == null) 'uuid': _uuid,
      for (final field in _fields.entries)
        field.key:
            field.value.text.trim().isEmpty ? null : field.value.text.trim(),
    };
    try {
      final product = await widget.api.saveTempProduct(
        widget.projectId,
        _pending!,
        productId: widget.product?.id,
      );
      if (mounted) Navigator.pop(context, product);
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = '$e';
          // Validation/authorization errors are definitive; network failures retain
          // the exact UUID and payload so Save safely retries the same operation.
          if (e is ApiException &&
              [400, 401, 403, 404, 409, 422].contains(e.statusCode)) {
            _pending = null;
          }
        });
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(widget.product == null ? 'Add product' : 'Edit product'),
      backgroundColor: const Color(0xFF3E279C),
      flexibleSpace: const DecoratedBox(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Color(0xFF4826B4), Color(0xFF38268D)],
          ),
        ),
      ),
      foregroundColor: Colors.white,
    ),
    body: Form(
      key: _form,
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Temporary product',
              style: TextStyle(fontSize: 24, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 8),
            const Text(
              'Saved to this counting project for review. Official stock will not change.',
            ),
            const SizedBox(height: 20),
            if (_lookingUp) const LinearProgressIndicator(),
            if (_lookupMessage != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: Text(_lookupMessage!),
              ),
            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: Text(
                  _error!,
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
              ),
            if (_pending != null && !_saving)
              const Padding(
                padding: EdgeInsets.only(bottom: 16),
                child: Text(
                  'Save again to retry the same product. Fields are locked until the request is resolved.',
                ),
              ),
            for (final field in [
              ('name', 'Product name', true),
              ('barcode', 'Barcode', false),
              ('sku', 'SKU', false),
              ('brand', 'Brand', false),
              ('category', 'Category', false),
              ('unit', 'Unit (e.g. pcs, bottle, kg)', true),
              ('purchase_price', 'Purchase price', false),
              ('selling_price', 'Selling price', false),
            ])
              Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: TextFormField(
                  controller: _fields[field.$1],
                  enabled:
                      !_saving &&
                      !_lookingUp &&
                      _pending == null &&
                      _existing == null,
                  maxLength:
                      field.$1 == 'unit'
                          ? 50
                          : field.$1.endsWith('price')
                          ? 16
                          : 255,
                  keyboardType:
                      field.$1.endsWith('price')
                          ? const TextInputType.numberWithOptions(decimal: true)
                          : TextInputType.text,
                  decoration: InputDecoration(
                    labelText: '${field.$2}${field.$3 ? ' *' : ''}',
                    counterText: '',
                    suffixIcon:
                        field.$1 == 'barcode'
                            ? IconButton(
                              tooltip: 'Scan barcode',
                              onPressed:
                                  _saving || _lookingUp || _pending != null
                                      ? null
                                      : _scan,
                              icon: const Icon(Icons.qr_code_scanner),
                            )
                            : null,
                  ),
                  onFieldSubmitted:
                      field.$1 == 'barcode' ? (_) => _lookupBarcode() : null,
                  validator: (value) {
                    final v = value?.trim() ?? '';
                    if (field.$3 && v.isEmpty) return 'Required';
                    if (field.$1.endsWith('price') &&
                        v.isNotEmpty &&
                        !RegExp(r'^\d{1,13}(\.\d{1,2})?$').hasMatch(v)) {
                      return 'Use a nonnegative price with up to 2 decimal places';
                    }
                    return null;
                  },
                ),
              ),
            FilledButton.icon(
              onPressed: _saving || _lookingUp ? null : _save,
              icon:
                  _saving
                      ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                      : const Icon(Icons.check),
              label: Text(
                _saving
                    ? 'Saving…'
                    : _existing != null
                    ? 'Use existing product'
                    : 'Save product',
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

class BarcodeScannerPage extends StatefulWidget {
  const BarcodeScannerPage({super.key});
  @override
  State<BarcodeScannerPage> createState() => _BarcodeScannerPageState();
}

class _BarcodeScannerPageState extends State<BarcodeScannerPage> {
  final _camera = MobileScannerController();
  bool _done = false;
  @override
  void dispose() {
    _camera.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: Colors.black,
    appBar: AppBar(
      title: const Text('Scan barcode'),
      backgroundColor: const Color(0xFF3E279C),
      flexibleSpace: const DecoratedBox(
        decoration: BoxDecoration(
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [Color(0xFF4826B4), Color(0xFF38268D)],
          ),
        ),
      ),
      foregroundColor: Colors.white,
      actions: [
        IconButton(
          tooltip: 'Toggle flashlight',
          onPressed: _camera.toggleTorch,
          icon: const Icon(Icons.flash_on),
        ),
      ],
    ),
    body: Stack(
      fit: StackFit.expand,
      children: [
        MobileScanner(
          controller: _camera,
          errorBuilder:
              (context, error) => const Center(
                child: Padding(
                  padding: EdgeInsets.all(24),
                  child: Text(
                    'Camera unavailable. Allow camera access in settings, or go back and enter the barcode manually.',
                    style: TextStyle(color: Colors.white),
                    textAlign: TextAlign.center,
                  ),
                ),
              ),
          onDetect: (capture) {
            if (_done) return;
            final code =
                capture.barcodes
                    .map((b) => b.rawValue)
                    .whereType<String>()
                    .where((v) => v.isNotEmpty)
                    .firstOrNull;
            if (code != null) {
              _done = true;
              Navigator.pop(context, code);
            }
          },
        ),
        Center(
          child: IgnorePointer(
            child: Container(
              width: 260,
              height: 170,
              decoration: BoxDecoration(
                border: Border.all(color: Colors.white, width: 3),
                borderRadius: BorderRadius.circular(20),
              ),
            ),
          ),
        ),
        const Positioned(
          bottom: 40,
          left: 24,
          right: 24,
          child: Text(
            'Place the barcode inside the frame',
            textAlign: TextAlign.center,
            style: TextStyle(color: Colors.white, fontSize: 17),
          ),
        ),
      ],
    ),
  );
}
