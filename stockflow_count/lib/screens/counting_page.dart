import 'package:flutter/material.dart';
import 'package:uuid/uuid.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../services/api_service.dart';
import '../services/project_models.dart';
import 'product_form_page.dart';
import 'project_pages.dart' show MyCountsPage;

class CountingPage extends StatefulWidget {
  const CountingPage({super.key, required this.api, required this.project});
  final ApiService api;
  final CountProject project;
  @override
  State<CountingPage> createState() => _CountingPageState();
}

class _CountingPageState extends State<CountingPage> {
  final _camera = MobileScannerController(autoStart: false);
  bool _cameraVisible = false;
  bool _detecting = false;
  int _savedHere = 0;
  final _search = TextEditingController();
  final _quantity = TextEditingController(text: '1');
  List<TempProduct> _products = [];
  TempProduct? _selected;
  int? _zone;
  bool _loading = true, _saving = false;
  Map<String, dynamic>? _pending;
  String? _error;
  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _camera.dispose();
    _search.dispose();
    _quantity.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final products = await widget.api.tempProducts(widget.project.id);
      if (mounted) {
        setState(() {
          _products = products.where((p) => p.status != 'rejected').toList();
          _error = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _scan() async {
    if (_cameraVisible) return;
    setState(() => _cameraVisible = true);
    await _camera.start();
  }

  Future<void> _detected(BarcodeCapture capture) async {
    if (_detecting || _saving || _pending != null) return;
    final codes = capture.barcodes
        .map((b) => b.rawValue)
        .whereType<String>()
        .where((s) => s.isNotEmpty);
    if (codes.isEmpty) return;
    _detecting = true;
    await _camera.stop();
    if (!mounted) return;
    _search.text = codes.first;
    await _find(scanned: codes.first);
    if (mounted) setState(() => _cameraVisible = false);
    _detecting = false;
  }

  Future<void> _find({String? scanned}) async {
    setState(() {
      _loading = true;
      _error = null;
      _selected = null;
    });
    try {
      final products = await widget.api.findTempProducts(
        widget.project.id,
        search: _search.text.trim(),
      );
      if (mounted) {
        setState(() {
          _products = products.where((p) => p.status != 'rejected').toList();
          final barcode = scanned ?? _search.text.trim();
          final exact = _products.where((p) => p.barcode == barcode).toList();
          if (exact.length == 1) _selected = exact.single;
          if (scanned != null && exact.isEmpty) {
            _error =
                'Barcode $scanned is not registered in this project. Register the product to add its name.';
          }
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _add() async {
    final product = await Navigator.push<TempProduct>(
      context,
      MaterialPageRoute(
        builder:
            (_) => ProductFormPage(
              api: widget.api,
              projectId: widget.project.id,
              barcode: _search.text.trim(),
            ),
      ),
    );
    if (product != null && mounted) {
      await _load();
      if (mounted) setState(() => _selected = product);
    }
  }

  Future<void> _save() async {
    if (_saving || _selected == null) return;
    if (_zone == null) {
      setState(
        () =>
            _error =
                widget.project.zones.isEmpty
                    ? 'Ask the supervisor to set up shelves before counting.'
                    : 'Select the shelf where this product was counted.',
      );
      return;
    }
    final quantity = _quantity.text.trim();
    if (!RegExp(r'^\d{1,12}(\.\d{1,3})?$').hasMatch(quantity)) {
      setState(
        () =>
            _error =
                'Enter a nonnegative quantity with up to 3 decimal places.',
      );
      return;
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      _pending ??= {
        'uuid': const Uuid().v4(),
        'temp_product_id': _selected!.id,
        'quantity': quantity,
        'zone_id': _zone,
        'device_id': await widget.api.deviceId(),
        'counted_at': DateTime.now().toUtc().toIso8601String(),
      };
      await widget.api.saveCount(widget.project.id, _pending!);
      if (mounted) {
        setState(() {
          _pending = null;
          _savedHere++;
          _selected = null;
          _quantity.text = '1';
          _search.clear();
        });
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Count saved to backend.')),
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = '$e';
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
  Widget build(BuildContext context) {
    final locked = _saving || _pending != null;
    final term = _search.text.trim().toLowerCase();
    final matches =
        _products
            .where(
              (p) =>
                  term.isEmpty ||
                  p.name.toLowerCase().contains(term) ||
                  (p.barcode ?? '').toLowerCase().contains(term) ||
                  (p.sku ?? '').toLowerCase().contains(term),
            )
            .toList();
    return Scaffold(
      appBar: AppBar(
        title: const Text('Scan & Count'),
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
            tooltip: 'Counted products',
            icon: const Icon(Icons.checklist),
            onPressed:
                () => Navigator.push<void>(
                  context,
                  MaterialPageRoute(
                    builder:
                        (_) => MyCountsPage(
                          api: widget.api,
                          projectId: widget.project.id,
                          all: true,
                        ),
                  ),
                ),
          ),
          IconButton(
            tooltip: 'Toggle flashlight',
            onPressed: _cameraVisible ? _camera.toggleTorch : null,
            icon: const Icon(Icons.flash_on_rounded),
          ),
          IconButton(
            tooltip: 'Scan barcode',
            onPressed: locked ? null : _scan,
            icon: const Icon(Icons.qr_code_scanner),
          ),
        ],
      ),
      bottomNavigationBar:
          _selected == null
              ? null
              : SafeArea(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                  child: FilledButton.icon(
                    onPressed: _saving ? null : _save,
                    icon: const Icon(Icons.check),
                    label: Text(_saving ? 'Saving…' : 'Save Count'),
                  ),
                ),
              ),
      body: ListView(
        padding: EdgeInsets.zero,
        children: [
          _scanner(locked),
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (_selected == null) ...[
                  Text(
                    widget.project.name,
                    style: const TextStyle(
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: _search,
                    enabled: !locked,
                    decoration: InputDecoration(
                      labelText: 'Barcode, SKU or product name',
                      prefixIcon: const Icon(Icons.search),
                      suffixIcon: IconButton(
                        tooltip: 'Search products',
                        onPressed: locked || _loading ? null : _find,
                        icon: const Icon(Icons.arrow_forward),
                      ),
                    ),
                    onSubmitted: (_) {
                      if (!locked && !_loading) _find();
                    },
                    onChanged: (_) => setState(() => _selected = null),
                  ),
                  const SizedBox(height: 14),
                ],
                if (_loading) const Center(child: CircularProgressIndicator()),
                if (_error != null)
                  Text(
                    _error!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                if (_pending != null && !_saving)
                  const Text(
                    'Retry Save Count to send the same counting event safely.',
                  ),
                if (_selected == null && !_loading) ...[
                  for (final product in matches.take(30))
                    Card(
                      child: ListTile(
                        enabled: !locked,
                        leading: const Icon(Icons.inventory_2_outlined),
                        title: Text(product.name),
                        subtitle: Text(
                          'SKU: ${product.sku ?? '—'} • Unit: ${product.unit}',
                        ),
                        onTap: () => setState(() => _selected = product),
                      ),
                    ),
                  if (matches.isEmpty)
                    const Padding(
                      padding: EdgeInsets.all(20),
                      child: Text('No matching temporary product found.'),
                    ),
                  if (widget.project.allows('can_create_products'))
                    TextButton.icon(
                      onPressed: locked ? null : _add,
                      icon: const Icon(Icons.add),
                      label: const Text('Register new product'),
                    ),
                ],
                if (_selected != null) ...[
                  Card(
                    child: ListTile(
                      leading: const Icon(
                        Icons.inventory_2,
                        color: Color(0xFF4923D7),
                      ),
                      title: Text(
                        _selected!.name,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      subtitle: Text(
                        'SKU: ${_selected!.sku ?? '—'} • Unit: ${_selected!.unit}',
                      ),
                      trailing: const Icon(
                        Icons.check_circle,
                        color: Colors.green,
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  TextField(
                    controller: _quantity,
                    enabled: !locked,
                    keyboardType: const TextInputType.numberWithOptions(
                      decimal: true,
                    ),
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 25,
                      fontWeight: FontWeight.w700,
                    ),
                    decoration: InputDecoration(
                      labelText: 'Quantity',
                      prefixIcon: IconButton(
                        tooltip: 'Decrease quantity',
                        onPressed: locked ? null : () => _step(-1),
                        icon: const Icon(Icons.remove),
                      ),
                      suffixIcon: IconButton(
                        tooltip: 'Increase quantity',
                        onPressed: locked ? null : () => _step(1),
                        icon: const Icon(Icons.add),
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  DropdownButtonFormField<int>(
                    value: _zone,
                    decoration: const InputDecoration(
                      labelText: 'Shelf *',
                      prefixIcon: Icon(Icons.location_on_outlined),
                    ),
                    items: [
                      const DropdownMenuItem<int>(
                        value: null,
                        child: Text('Select shelf'),
                      ),
                      ...widget.project.zones
                          .where(
                            (z) =>
                                widget
                                        .project
                                        .data['shelf_assignments_enabled'] !=
                                    true ||
                                widget.project.myRole == 'supervisor' ||
                                z['assigned_to_me'] == true,
                          )
                          .map(
                            (z) => DropdownMenuItem(
                              value: (z['id'] as num).toInt(),
                              child: Text(z['name'] as String),
                            ),
                          ),
                    ],
                    onChanged: locked ? null : (v) => setState(() => _zone = v),
                  ),
                ],
                const SizedBox(height: 16),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEEEDF8),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    'Saved this session: $_savedHere   |   Project entries: ${widget.project.entriesCount + _savedHere}',
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 12),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  void _step(int delta) {
    final value = ((double.tryParse(_quantity.text) ?? 0) + delta).clamp(
      0,
      999999999999,
    );
    _quantity.text =
        value == value.roundToDouble()
            ? value.toInt().toString()
            : value.toString();
  }

  Widget _scanner(bool locked) => SizedBox(
    height: 260,
    child: Stack(
      fit: StackFit.expand,
      children: [
        if (_cameraVisible)
          MobileScanner(
            controller: _camera,
            onDetect: _detected,
            errorBuilder:
                (context, error) => const ColoredBox(
                  color: Color(0xFF252339),
                  child: Center(
                    child: Padding(
                      padding: EdgeInsets.all(28),
                      child: Text(
                        'Allow camera access to scan, or enter a barcode below.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: Colors.white),
                      ),
                    ),
                  ),
                ),
          ),
        if (!_cameraVisible)
          ColoredBox(
            color: const Color(0xFF252339),
            child: Center(
              child: TextButton.icon(
                onPressed: locked ? null : _scan,
                icon: const Icon(
                  Icons.qr_code_scanner,
                  color: Colors.white,
                  size: 30,
                ),
                label: const Text(
                  'Tap to scan barcode',
                  style: TextStyle(color: Colors.white),
                ),
              ),
            ),
          ),
        const Center(
          child: IgnorePointer(
            child: SizedBox(
              width: 230,
              height: 150,
              child: CustomPaint(painter: _ScanFramePainter()),
            ),
          ),
        ),
      ],
    ),
  );
}

class _ScanFramePainter extends CustomPainter {
  const _ScanFramePainter();
  @override
  void paint(Canvas canvas, Size size) {
    final paint =
        Paint()
          ..color = const Color(0xFFFF5252)
          ..style = PaintingStyle.stroke
          ..strokeWidth = 3
          ..strokeCap = StrokeCap.round;
    const corner = 25.0;
    for (final point in [
      Offset.zero,
      Offset(size.width, 0),
      Offset(0, size.height),
      Offset(size.width, size.height),
    ]) {
      final dx = point.dx == 0 ? corner : -corner;
      final dy = point.dy == 0 ? corner : -corner;
      canvas.drawPath(
        Path()
          ..moveTo(point.dx + dx, point.dy)
          ..lineTo(point.dx, point.dy)
          ..lineTo(point.dx, point.dy + dy),
        paint,
      );
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
