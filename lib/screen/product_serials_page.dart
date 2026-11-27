import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../models/product_serial.dart';
import '../utils/theme_helper.dart';
import '../widgets/report_bottom_nav_bar.dart';
import '../services/product_api_service.dart';
import 'barcode_scanner_page.dart';

class ProductSerialsPage extends StatefulWidget {
  final int productId;
  final String productName;
  final String? productSku;
  final int? branchId;

  const ProductSerialsPage({
    super.key,
    required this.productId,
    required this.productName,
    this.productSku,
    this.branchId,
  });

  @override
  State<ProductSerialsPage> createState() => _ProductSerialsPageState();
}

class _ProductSerialsPageState extends State<ProductSerialsPage> {
  final _search = TextEditingController();
  Timer? _searchDebounce;
  List<ProductSerialItem> _serials = [];
  bool _loading = true;
  bool _canSetup = false;
  num? _stockQuantity;
  num _missingQuantity = 0;
  int _registeredQuantity = 0;
  bool _trackingComplete = false;
  String? _error;
  String? _status;
  int _total = 0, _inStock = 0, _sold = 0, _request = 0;
  bool? _tableView;

  static const _accent = Color(0xFF10B981); // Emerald Green
  static const _blue = Color(0xFF3B82F6);
  static const _orange = Color(0xFFF59E0B);

  Color get _bg => ThemeHelper.bgColor(context);
  Color get _card => ThemeHelper.cardColor(context);
  Color get _text => ThemeHelper.textColor(context);
  Color get _muted => ThemeHelper.textMuted(context);
  Color get _divider => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final request = ++_request;
    setState(() {
      _loading = true;
      _error = null;
    });
    final result = await ProductApiService.fetchProductSerials(
      widget.productId,
      branchId: widget.branchId,
      status: _status,
      search: _search.text.trim(),
    );
    if (!mounted || request != _request) return;
    setState(() {
      _loading = false;
      if (!result.isSuccess || result.data == null) {
        _error = result.message ?? 'Could not load device identifiers.';
        return;
      }
      final data = result.data!;
      final product = Map<String, dynamic>.from(data['product'] as Map? ?? {});
      _serials = data['serials'] as List<ProductSerialItem>;
      _total = (data['total_count'] as num?)?.toInt() ?? _serials.length;
      _inStock = (data['in_stock_count'] as num?)?.toInt() ?? 0;
      _sold = (data['sold_count'] as num?)?.toInt() ?? 0;
      _canSetup = product['can_setup'] == true;
      _stockQuantity = product['stock_quantity'] as num?;
      _missingQuantity = product['missing_quantity'] as num? ?? 0;
      _registeredQuantity =
          (product['registered_quantity'] as num?)?.toInt() ?? 0;
      _trackingComplete = product['tracking_complete'] == true;
    });
  }

  Future<void> _setup() async {
    if (!_canSetup || (_stockQuantity != null && _missingQuantity <= 0)) return;
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      backgroundColor: _card,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder:
          (sheetContext) => Theme(
            data: Theme.of(sheetContext).copyWith(
              inputDecorationTheme: InputDecorationTheme(
                filled: true,
                fillColor: ThemeHelper.bgColor(sheetContext),
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 12,
                ),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: BorderSide(
                    color: ThemeHelper.dividerColor(sheetContext),
                  ),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                  borderSide: const BorderSide(color: _accent, width: 1.5),
                ),
              ),
            ),
            child: _ExistingDeviceSetupSheet(
              productId: widget.productId,
              productName: widget.productName,
              branchId: widget.branchId,
            ),
          ),
    );
    if (!mounted || saved != true) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Device numbers saved successfully!'),
        backgroundColor: _accent,
      ),
    );
    await _load();
  }

  Future<void> _scanSearch() async {
    _searchDebounce?.cancel();
    final value = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (_) => const BarcodeScannerPage()),
    );
    if (!mounted || value == null || value.trim().isEmpty) return;
    _search.text = value.trim();
    await _load();
  }

  // Update IMEI / Serial by scanning a QR code, barcode, or typing manually.
  Future<void> _showEditSerialDialog(ProductSerialItem device) async {
    final controller = TextEditingController(text: device.primaryIdentifier);
    bool saving = false;

    try {
      await showDialog<void>(
        context: context,
        builder:
            (dialogContext) => StatefulBuilder(
              builder:
                  (dialogContext, setDialogState) => AlertDialog(
                    backgroundColor: _card,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                    title: Text(
                      'Update IMEI / Serial',
                      style: TextStyle(
                        color: _text,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    content: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Scan the new code or enter it manually.',
                          style: TextStyle(color: _muted, fontSize: 13),
                        ),
                        const SizedBox(height: 14),
                        TextField(
                          controller: controller,
                          enabled: !saving,
                          style: TextStyle(color: _text),
                          decoration: InputDecoration(
                            labelText: 'IMEI / Serial Number',
                            labelStyle: TextStyle(color: _muted),
                            suffixIcon: IconButton(
                              tooltip: 'Scan QR / Barcode',
                              onPressed:
                                  saving
                                      ? null
                                      : () async {
                                        final scanned = await Navigator.push<
                                          String
                                        >(
                                          dialogContext,
                                          MaterialPageRoute(
                                            builder:
                                                (_) =>
                                                    const BarcodeScannerPage(),
                                          ),
                                        );
                                        if (!dialogContext.mounted ||
                                            scanned == null ||
                                            scanned.trim().isEmpty)
                                          return;
                                        controller.text = scanned.trim();
                                        controller.selection =
                                            TextSelection.collapsed(
                                              offset: controller.text.length,
                                            );
                                      },
                              icon: const Icon(
                                Icons.qr_code_scanner_rounded,
                                color: _accent,
                              ),
                            ),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderSide: const BorderSide(
                                color: _accent,
                                width: 1.5,
                              ),
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                        ),
                      ],
                    ),
                    actions: [
                      TextButton(
                        onPressed:
                            saving ? null : () => Navigator.pop(dialogContext),
                        child: Text('Cancel', style: TextStyle(color: _muted)),
                      ),
                      FilledButton(
                        style: FilledButton.styleFrom(backgroundColor: _accent),
                        onPressed:
                            saving
                                ? null
                                : () async {
                                  final newId = controller.text.trim();
                                  if (newId.isEmpty) {
                                    ScaffoldMessenger.of(
                                      dialogContext,
                                    ).showSnackBar(
                                      const SnackBar(
                                        content: Text(
                                          'Scan or enter an IMEI / Serial number.',
                                        ),
                                      ),
                                    );
                                    return;
                                  }
                                  if (newId ==
                                      device.primaryIdentifier.trim()) {
                                    Navigator.pop(dialogContext);
                                    return;
                                  }
                                  setDialogState(() => saving = true);
                                  try {
                                    final result =
                                        await ProductApiService.updateProductSerialIdentifier(
                                          serialId: device.id,
                                          newIdentifier: newId,
                                        );
                                    if (!dialogContext.mounted) return;
                                    if (result.isSuccess) {
                                      Navigator.pop(dialogContext);
                                      if (mounted) {
                                        ScaffoldMessenger.of(
                                          context,
                                        ).showSnackBar(
                                          const SnackBar(
                                            content: Text(
                                              'IMEI / Serial updated successfully!',
                                            ),
                                            backgroundColor: _accent,
                                          ),
                                        );
                                        await _load();
                                      }
                                    } else {
                                      ScaffoldMessenger.of(
                                        dialogContext,
                                      ).showSnackBar(
                                        SnackBar(
                                          content: Text(
                                            result.message ??
                                                'Failed to update',
                                          ),
                                          backgroundColor: Colors.red,
                                        ),
                                      );
                                    }
                                  } catch (e) {
                                    if (dialogContext.mounted) {
                                      ScaffoldMessenger.of(
                                        dialogContext,
                                      ).showSnackBar(
                                        SnackBar(
                                          content: Text('Could not update: $e'),
                                        ),
                                      );
                                    }
                                  } finally {
                                    if (dialogContext.mounted)
                                      setDialogState(() => saving = false);
                                  }
                                },
                        child: Text(saving ? 'Saving...' : 'Save'),
                      ),
                    ],
                  ),
            ),
      );
    } finally {
      controller.dispose();
    }
  }

  BoxDecoration _panel({Color? border, Color? bg}) => BoxDecoration(
    color: bg ?? _card,
    borderRadius: BorderRadius.circular(16),
    border: Border.all(
      color: border ?? _divider.withValues(alpha: 0.35),
      width: border != null ? 1.5 : 1.0,
    ),
  );

  Future<void> _copy(String value) async {
    await Clipboard.setData(ClipboardData(text: value));
    if (!mounted) return;
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(
          content: Text('Copied: $value'),
          behavior: SnackBarBehavior.floating,
          duration: const Duration(seconds: 2),
        ),
      );
  }

  Widget _statusBadge(ProductSerialItem device) {
    final color =
        device.isInStock
            ? _accent
            : device.isSold
            ? _blue
            : _muted;
    final icon =
        device.isInStock
            ? Icons.check_circle_rounded
            : device.isSold
            ? Icons.shopping_bag_rounded
            : Icons.info_outline_rounded;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: .12),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 13, color: color),
          const SizedBox(width: 5),
          Text(
            device.isInStock
                ? 'In Stock'
                : device.isSold
                ? 'Sold'
                : device.status,
            style: TextStyle(
              color: color,
              fontSize: 12,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }

  Widget _filterCard(
    String label,
    int count,
    String? status,
    IconData icon,
    Color color,
  ) {
    final selected = _status == status;
    return Expanded(
      child: InkWell(
        onTap: () {
          if (_status == status) return;
          _searchDebounce?.cancel();
          setState(() => _status = status);
          _load();
        },
        borderRadius: BorderRadius.circular(16),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
          decoration: _panel(
            border: selected ? color : null,
            bg: selected ? color.withValues(alpha: 0.08) : _card,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Container(
                    padding: const EdgeInsets.all(6),
                    decoration: BoxDecoration(
                      color: color.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(icon, color: color, size: 16),
                  ),
                  if (selected)
                    Icon(Icons.check_circle, color: color, size: 16),
                ],
              ),
              const SizedBox(height: 10),
              Text(
                '$count',
                style: TextStyle(
                  color: _text,
                  fontSize: 22,
                  fontWeight: FontWeight.w900,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                label,
                style: TextStyle(
                  color: selected ? color : _muted,
                  fontSize: 12,
                  fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  List<String> _identifiers(ProductSerialItem device) =>
      device.identifiers.isNotEmpty
          ? device.identifiers
          : [device.primaryIdentifier];

  Widget _identifierBox(
    ProductSerialItem device,
    String value, {
    bool primary = false,
    int index = 0,
  }) => Container(
    margin: const EdgeInsets.only(top: 8),
    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
    decoration: BoxDecoration(
      color: primary ? _accent.withValues(alpha: 0.06) : _bg,
      borderRadius: BorderRadius.circular(10),
      border: Border.all(
        color:
            primary
                ? _accent.withValues(alpha: 0.3)
                : _divider.withValues(alpha: 0.3),
      ),
    ),
    child: Row(
      children: [
        Icon(
          primary ? Icons.qr_code_2_rounded : Icons.tag_rounded,
          size: 18,
          color: primary ? _accent : _muted,
        ),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                primary ? 'PRIMARY IMEI / SERIAL' : 'EXTRA ID #${index + 1}',
                style: TextStyle(
                  fontSize: 9,
                  letterSpacing: 0.6,
                  fontWeight: FontWeight.w700,
                  color: primary ? _accent : _muted,
                ),
              ),
              SelectableText(
                value,
                style: TextStyle(
                  fontFamily: 'monospace',
                  fontSize: 14,
                  color: _text,
                  fontWeight: primary ? FontWeight.w800 : FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
        // Kitufe cha Ku-edit namba moja kwa moja
        if (primary)
          IconButton(
            onPressed: () => _showEditSerialDialog(device),
            icon: const Icon(Icons.edit_outlined, size: 17, color: _accent),
            tooltip: 'Edit IMEI / Serial',
            visualDensity: VisualDensity.compact,
          ),
        IconButton(
          onPressed: () => _copy(value),
          icon: Icon(Icons.copy_rounded, size: 17, color: _muted),
          tooltip: 'Copy number',
          visualDensity: VisualDensity.compact,
        ),
      ],
    ),
  );

  Widget _deviceCard(ProductSerialItem device) {
    final ids = _identifiers(device);
    final partyName = device.isSold ? device.customerName : device.supplierName;
    final refTitle =
        device.isSold
            ? (device.saleNo ?? 'Sale #${device.saleId ?? '—'}')
            : (device.purchaseNo ?? 'Opening Stock');

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: _panel(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: _bg,
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  'Device #${device.id}',
                  style: TextStyle(
                    color: _text,
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              if (device.purchaseItemId != null) ...[
                const SizedBox(width: 8),
                Text(
                  'Batch #${device.purchaseItemId}',
                  style: TextStyle(color: _muted, fontSize: 12),
                ),
              ],
              const Spacer(),
              _statusBadge(device),
            ],
          ),
          for (final (index, value) in ids.indexed)
            _identifierBox(device, value, primary: index == 0, index: index),
          const SizedBox(height: 10),
          Divider(height: 1, color: _divider.withValues(alpha: 0.25)),
          const SizedBox(height: 10),
          Row(
            children: [
              Icon(
                device.isSold
                    ? Icons.receipt_long_rounded
                    : Icons.inventory_2_outlined,
                size: 16,
                color: _muted,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  partyName != null && partyName.trim().isNotEmpty
                      ? '$refTitle • $partyName'
                      : refTitle,
                  style: TextStyle(
                    color: _muted,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _table(double width) => Container(
    decoration: _panel(),
    clipBehavior: Clip.antiAlias,
    child: SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: ConstrainedBox(
        constraints: BoxConstraints(minWidth: width),
        child: DataTable(
          headingRowColor: WidgetStatePropertyAll(_bg),
          columnSpacing: 24,
          horizontalMargin: 16,
          dataRowMinHeight: 72,
          dataRowMaxHeight: double.infinity,
          columns: const [
            DataColumn(label: Text('Device')),
            DataColumn(label: Text('Batch')),
            DataColumn(label: Text('IMEI / Serial Numbers')),
            DataColumn(label: Text('Status')),
            DataColumn(label: Text('Reference')),
          ],
          rows:
              _serials
                  .map(
                    (device) => DataRow(
                      cells: [
                        DataCell(
                          Text(
                            '#${device.id}',
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                        ),
                        DataCell(
                          Text(
                            device.purchaseItemId == null
                                ? '—'
                                : '#${device.purchaseItemId}',
                          ),
                        ),
                        DataCell(
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 6),
                            child: SizedBox(
                              width: 290,
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  for (final (idx, val)
                                      in _identifiers(device).indexed)
                                    _identifierBox(
                                      device,
                                      val,
                                      primary: idx == 0,
                                      index: idx,
                                    ),
                                ],
                              ),
                            ),
                          ),
                        ),
                        DataCell(_statusBadge(device)),
                        DataCell(
                          Text(
                            device.isSold
                                ? device.saleNo ?? 'Sold'
                                : device.purchaseNo ?? 'Opening stock',
                          ),
                        ),
                      ],
                    ),
                  )
                  .toList(),
        ),
      ),
    ),
  );

  String _quantity(num value) =>
      value == value.roundToDouble()
          ? value.toInt().toString()
          : value.toString();

  Widget _coverageBanner() {
    final bool isComplete = _trackingComplete;
    final bool hasMissing = _missingQuantity > 0;
    final Color color =
        isComplete
            ? _accent
            : hasMissing
            ? _orange
            : _muted;

    final String title =
        isComplete
            ? 'All Stock Devices Registered'
            : hasMissing
            ? '${_quantity(_missingQuantity)} Device IDs Missing'
            : 'Stock Check Notice';

    final String subtitle =
        isComplete
            ? 'All ${_quantity(_stockQuantity!)} devices in stock have their IMEI/Serial numbers recorded.'
            : hasMissing
            ? '$_registeredQuantity of ${_quantity(_stockQuantity!)} devices in stock are registered.'
            : (_stockQuantity! > 0 || _registeredQuantity > 0)
            ? 'Recorded device IDs do not match current stock. Please refresh or reconcile.'
            : 'No remaining stock requires device registration.';

    return Container(
      margin: const EdgeInsets.only(top: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: color.withValues(alpha: .1),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.15),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  isComplete
                      ? Icons.verified_rounded
                      : Icons.qr_code_scanner_rounded,
                  color: color,
                  size: 20,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      style: TextStyle(
                        color: _text,
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      style: TextStyle(
                        color: _muted,
                        fontSize: 12,
                        height: 1.3,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (_canSetup && hasMissing) ...[
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              height: 44,
              child: FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: _accent,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                onPressed: _loading ? null : _setup,
                icon: const Icon(Icons.qr_code_scanner_rounded, size: 18),
                label: Text(
                  'Register Remaining ${_quantity(_missingQuantity)} Devices',
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _emptyState() => Padding(
    padding: const EdgeInsets.symmetric(vertical: 36),
    child: Column(
      children: [
        Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: _accent.withValues(alpha: .1),
            shape: BoxShape.circle,
          ),
          child: const Icon(Icons.qr_code_2_rounded, color: _accent, size: 40),
        ),
        const SizedBox(height: 16),
        Text(
          _error != null ? 'Unable to load devices' : 'No devices found',
          style: TextStyle(
            fontSize: 17,
            fontWeight: FontWeight.w800,
            color: _text,
          ),
        ),
        const SizedBox(height: 6),
        Text(
          _error ??
              (_search.text.isNotEmpty || _status != null
                  ? 'Try searching another IMEI/Serial or clear the active filter.'
                  : (_canSetup
                      ? 'Tap the button above to scan and register IMEI/Serial numbers for your stock.'
                      : 'No IMEI or Serial numbers have been recorded for this product yet.')),
          textAlign: TextAlign.center,
          style: TextStyle(color: _muted, fontSize: 13),
        ),
        const SizedBox(height: 14),
        if (_error != null)
          FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: _accent),
            onPressed: _load,
            icon: const Icon(Icons.refresh, size: 18),
            label: const Text('Try Again'),
          )
        else if (_search.text.isNotEmpty || _status != null)
          OutlinedButton.icon(
            onPressed: () {
              _searchDebounce?.cancel();
              _search.clear();
              setState(() => _status = null);
              _load();
            },
            icon: const Icon(Icons.filter_alt_off_outlined, size: 18),
            label: const Text('Show All Devices'),
          ),
      ],
    ),
  );

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: _bg,
    bottomNavigationBar: const ReportBottomNavBar(activeIndex: -1),
    appBar: AppBar(
      backgroundColor: _bg,
      elevation: 0,
      scrolledUnderElevation: 0,
      title: Text(
        'IMEI & Serial Numbers',
        style: TextStyle(
          color: _text,
          fontSize: 19,
          fontWeight: FontWeight.w800,
        ),
      ),
      actions: [
        IconButton(
          onPressed: _loading ? null : _load,
          icon: Icon(Icons.refresh_rounded, color: _text),
          tooltip: 'Refresh',
        ),
      ],
    ),
    body: SafeArea(
      top: false,
      child: Align(
        alignment: Alignment.topCenter,
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1100),
          child: LayoutBuilder(
            builder: (context, constraints) {
              final isWideScreen = constraints.maxWidth >= 720;
              final tableView = _tableView ?? isWideScreen;

              return RefreshIndicator(
                onRefresh: _load,
                color: _accent,
                child: CustomScrollView(
                  keyboardDismissBehavior:
                      ScrollViewKeyboardDismissBehavior.onDrag,
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    SliverPadding(
                      padding: const EdgeInsets.fromLTRB(16, 6, 16, 0),
                      sliver: SliverToBoxAdapter(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Container(
                              padding: const EdgeInsets.all(14),
                              decoration: _panel(),
                              child: Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: _accent.withValues(alpha: .12),
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                    child: const Icon(
                                      Icons.smartphone_rounded,
                                      color: _accent,
                                      size: 24,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          widget.productName,
                                          style: TextStyle(
                                            color: _text,
                                            fontSize: 16,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                        const SizedBox(height: 3),
                                        Text(
                                          widget.productSku?.isNotEmpty == true
                                              ? 'SKU: ${widget.productSku}'
                                              : 'Product #${widget.productId}',
                                          style: TextStyle(
                                            color: _muted,
                                            fontSize: 12,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                _filterCard(
                                  'All Recorded',
                                  _total,
                                  null,
                                  Icons.qr_code_rounded,
                                  _blue,
                                ),
                                const SizedBox(width: 8),
                                _filterCard(
                                  'In Stock',
                                  _inStock,
                                  'in_stock',
                                  Icons.check_circle_outline_rounded,
                                  _accent,
                                ),
                                const SizedBox(width: 8),
                                _filterCard(
                                  'Sold',
                                  _sold,
                                  'sold',
                                  Icons.shopping_bag_outlined,
                                  _orange,
                                ),
                              ],
                            ),
                            if (_stockQuantity != null &&
                                _error == null &&
                                !_loading)
                              _coverageBanner(),
                            const SizedBox(height: 14),
                            TextField(
                              controller: _search,
                              onSubmitted: (_) {
                                _searchDebounce?.cancel();
                                _load();
                              },
                              onChanged: (_) {
                                setState(() {});
                                _searchDebounce?.cancel();
                                _searchDebounce = Timer(
                                  const Duration(milliseconds: 350),
                                  _load,
                                );
                              },
                              style: TextStyle(color: _text, fontSize: 14),
                              decoration: InputDecoration(
                                hintText:
                                    'Search or scan IMEI / Serial number...',
                                hintStyle: TextStyle(
                                  color: _muted,
                                  fontSize: 13,
                                ),
                                prefixIcon: Icon(
                                  Icons.search_rounded,
                                  color: _muted,
                                ),
                                filled: true,
                                fillColor: _card,
                                contentPadding: const EdgeInsets.symmetric(
                                  horizontal: 14,
                                  vertical: 12,
                                ),
                                border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(14),
                                  borderSide: BorderSide(
                                    color: _divider.withValues(alpha: 0.35),
                                  ),
                                ),
                                enabledBorder: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(14),
                                  borderSide: BorderSide(
                                    color: _divider.withValues(alpha: 0.35),
                                  ),
                                ),
                                focusedBorder: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(14),
                                  borderSide: const BorderSide(
                                    color: _accent,
                                    width: 1.5,
                                  ),
                                ),
                                suffixIcon: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    if (_search.text.isNotEmpty)
                                      IconButton(
                                        onPressed: () {
                                          _searchDebounce?.cancel();
                                          _search.clear();
                                          _load();
                                        },
                                        icon: const Icon(Icons.clear, size: 18),
                                        tooltip: 'Clear search',
                                      ),
                                    Padding(
                                      padding: const EdgeInsets.only(right: 6),
                                      child: IconButton(
                                        style: IconButton.styleFrom(
                                          backgroundColor: _accent.withValues(
                                            alpha: 0.12,
                                          ),
                                          shape: RoundedRectangleBorder(
                                            borderRadius: BorderRadius.circular(
                                              10,
                                            ),
                                          ),
                                        ),
                                        onPressed: _scanSearch,
                                        icon: const Icon(
                                          Icons.qr_code_scanner_rounded,
                                          color: _accent,
                                          size: 20,
                                        ),
                                        tooltip: 'Scan barcode / IMEI',
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                            const SizedBox(height: 14),
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    _status == 'in_stock'
                                        ? 'Devices In Stock ($_inStock)'
                                        : _status == 'sold'
                                        ? 'Sold Devices ($_sold)'
                                        : 'All Registered Devices (${_serials.length})',
                                    style: TextStyle(
                                      color: _text,
                                      fontSize: 15,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                ),
                                if (isWideScreen) ...[
                                  IconButton(
                                    onPressed:
                                        () =>
                                            setState(() => _tableView = false),
                                    icon: Icon(
                                      Icons.view_agenda_outlined,
                                      color: !tableView ? _accent : _muted,
                                    ),
                                    tooltip: 'Card view',
                                  ),
                                  IconButton(
                                    onPressed:
                                        () => setState(() => _tableView = true),
                                    icon: Icon(
                                      Icons.table_rows_outlined,
                                      color: tableView ? _accent : _muted,
                                    ),
                                    tooltip: 'Table view',
                                  ),
                                ],
                              ],
                            ),
                            const SizedBox(height: 8),
                            if (_loading)
                              const Padding(
                                padding: EdgeInsets.only(bottom: 12),
                                child: LinearProgressIndicator(color: _accent),
                              ),
                          ],
                        ),
                      ),
                    ),
                    if (!_loading && (_error != null || _serials.isEmpty))
                      SliverPadding(
                        padding: const EdgeInsets.symmetric(horizontal: 24),
                        sliver: SliverToBoxAdapter(child: _emptyState()),
                      )
                    else if (_error == null && _serials.isNotEmpty)
                      if (tableView)
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                          sliver: SliverToBoxAdapter(
                            child: _table(constraints.maxWidth - 32),
                          ),
                        )
                      else
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                          sliver: SliverList(
                            delegate: SliverChildBuilderDelegate(
                              (_, index) => _deviceCard(_serials[index]),
                              childCount: _serials.length,
                            ),
                          ),
                        ),
                  ],
                ),
              );
            },
          ),
        ),
      ),
    ),
  );
}

class _DeviceFields {
  final primary = TextEditingController();
  final additional = TextEditingController();
  bool showExtra = false;

  void dispose() {
    primary.dispose();
    additional.dispose();
  }
}

class _BatchFields {
  final Map<String, dynamic> batch;
  final List<_DeviceFields> devices;
  _BatchFields(this.batch)
    : devices = List.generate(
        (batch['remaining_quantity'] as num).toInt(),
        (_) => _DeviceFields(),
      );
  void dispose() {
    for (final device in devices) {
      device.dispose();
    }
  }
}

class _ExistingDeviceSetupSheet extends StatefulWidget {
  final int productId;
  final String productName;
  final int? branchId;
  const _ExistingDeviceSetupSheet({
    required this.productId,
    required this.productName,
    this.branchId,
  });
  @override
  State<_ExistingDeviceSetupSheet> createState() =>
      _ExistingDeviceSetupSheetState();
}

class _ExistingDeviceSetupSheetState extends State<_ExistingDeviceSetupSheet> {
  final _form = GlobalKey<FormState>();
  List<_BatchFields> _batches = [];
  bool _loading = true, _saving = false;
  String? _error;

  static const _accent = Color(0xFF10B981);

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final batch in _batches) {
      batch.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    final result = await ProductApiService.fetchProductSerialSetup(
      widget.productId,
      branchId: widget.branchId,
    );
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (!result.isSuccess || result.data == null) {
        _error = result.message ?? 'Could not load batches.';
        return;
      }
      if (result.data!.any((b) {
        final quantity = b['remaining_quantity'] as num;
        return quantity <= 0 || quantity != quantity.floor();
      })) {
        _error =
            'Device quantities must be whole numbers. Reconcile the batch stock first.';
        return;
      }
      _batches = result.data!.map(_BatchFields.new).toList();
      for (final device in _devices) {
        device.primary.addListener(_updateProgress);
      }
    });
  }

  Iterable<_DeviceFields> get _devices =>
      _batches.expand((batch) => batch.devices);
  int get _requiredCount => _devices.length;
  int get _enteredCount =>
      _devices.where((device) => device.primary.text.trim().isNotEmpty).length;
  int get _remainingCount => _requiredCount - _enteredCount;

  void _updateProgress() {
    if (mounted) setState(() {});
  }

  Future<void> _scanNextDevice() async {
    if (_saving || _remainingCount <= 0) return;
    final device = _devices.firstWhere(
      (device) => device.primary.text.trim().isEmpty,
    );
    await _scan(device.primary);
  }

  Future<void> _scan(TextEditingController controller) async {
    final value = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (_) => const BarcodeScannerPage()),
    );
    if (!mounted || value == null || value.trim().isEmpty) return;
    final identifier = value.trim().toUpperCase();
    final used = _devices
        .expand(
          (device) => [
            if (device.primary != controller) device.primary.text,
            if (device.additional != controller)
              ...device.additional.text.split(','),
          ],
        )
        .any((value) => value.trim().toUpperCase() == identifier);
    if (used) {
      setState(
        () =>
            _error =
                'This IMEI/Serial number ($identifier) is already entered above.',
      );
      return;
    }
    setState(() => _error = null);
    controller.text = identifier;
  }

  Future<void> _save() async {
    if (_saving) return;
    if (_remainingCount > 0) {
      setState(
        () =>
            _error =
                'Please enter or scan $_remainingCount more device numbers before saving.',
      );
      return;
    }
    if (!(_form.currentState?.validate() ?? false)) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    final input = <String, dynamic>{
      for (final batch in _batches)
        batch.batch['id'].toString(): {
          'expected_quantity': batch.batch['remaining_quantity'],
          'devices':
              batch.devices
                  .map(
                    (d) => {
                      'identifier': d.primary.text.trim(),
                      'additional_identifiers': d.additional.text.trim(),
                    },
                  )
                  .toList(),
        },
    };
    final result = await ProductApiService.setupExistingProductSerials(
      widget.productId,
      input,
      branchId: widget.branchId,
    );
    if (!mounted) return;
    if (result.isSuccess) {
      Navigator.pop(context, true);
      return;
    }
    setState(() {
      _saving = false;
      _error = result.message ?? 'Could not save device identifiers.';
    });
  }

  Widget _buildDeviceEntryCard(int index, _DeviceFields device) {
    final bool isFilled = device.primary.text.trim().isNotEmpty;
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final bgColor = ThemeHelper.bgColor(context);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color:
              isFilled
                  ? _accent.withValues(alpha: 0.45)
                  : ThemeHelper.dividerColor(context).withValues(alpha: 0.35),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color:
                      isFilled ? _accent : mutedColor.withValues(alpha: 0.15),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (isFilled) ...[
                      const Icon(Icons.check, size: 12, color: Colors.white),
                      const SizedBox(width: 4),
                    ],
                    Text(
                      'Device #${index + 1}',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: isFilled ? Colors.white : textColor,
                      ),
                    ),
                  ],
                ),
              ),
              const Spacer(),
              InkWell(
                onTap:
                    () => setState(() => device.showExtra = !device.showExtra),
                borderRadius: BorderRadius.circular(8),
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 4,
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        device.showExtra ? Icons.remove : Icons.add,
                        size: 14,
                        color: _accent,
                      ),
                      const SizedBox(width: 3),
                      Text(
                        device.showExtra ? 'Hide extra ID' : 'Add IMEI 2 / SN',
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: _accent,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          TextFormField(
            controller: device.primary,
            enabled: !_saving,
            maxLength: 100,
            textInputAction: TextInputAction.next,
            style: TextStyle(
              color: textColor,
              fontSize: 14,
              fontWeight: FontWeight.w600,
            ),
            validator:
                (value) =>
                    value == null || value.trim().isEmpty
                        ? 'Please enter or scan IMEI / Serial number'
                        : null,
            decoration: InputDecoration(
              counterText: '',
              fillColor: ThemeHelper.cardColor(context),
              hintText: 'Type or scan main IMEI / Serial...',
              hintStyle: TextStyle(color: mutedColor, fontSize: 13),
              suffixIcon: IconButton(
                onPressed: _saving ? null : () => _scan(device.primary),
                icon: const Icon(Icons.qr_code_scanner_rounded, color: _accent),
                tooltip: 'Scan barcode',
              ),
            ),
          ),
          if (device.showExtra || device.additional.text.isNotEmpty) ...[
            const SizedBox(height: 8),
            TextFormField(
              controller: device.additional,
              enabled: !_saving,
              maxLength: 1000,
              style: TextStyle(color: textColor, fontSize: 13),
              decoration: InputDecoration(
                counterText: '',
                fillColor: ThemeHelper.cardColor(context),
                hintText: 'Optional: IMEI 2, MAC address (separate by comma)',
                hintStyle: TextStyle(color: mutedColor, fontSize: 12),
                suffixIcon: IconButton(
                  onPressed: _saving ? null : () => _scan(device.additional),
                  icon: Icon(
                    Icons.qr_code_scanner_rounded,
                    color: mutedColor,
                    size: 18,
                  ),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);

    return PopScope(
      canPop: !_saving,
      child: SizedBox(
        height: MediaQuery.sizeOf(context).height * .92,
        child: Padding(
          padding: EdgeInsets.fromLTRB(
            16,
            8,
            16,
            16 +
                MediaQuery.viewInsetsOf(context).bottom +
                MediaQuery.viewPaddingOf(context).bottom,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Register Stock Devices',
                          style: TextStyle(
                            color: textColor,
                            fontSize: 18,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          widget.productName,
                          style: TextStyle(color: mutedColor, fontSize: 13),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _saving ? null : () => Navigator.pop(context),
                    icon: const Icon(Icons.close_rounded),
                    tooltip: 'Close',
                  ),
                ],
              ),
              const SizedBox(height: 10),
              if (!_loading && _batches.isNotEmpty)
                Container(
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: _accent.withValues(alpha: .1),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: _accent.withValues(alpha: 0.3)),
                  ),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _remainingCount > 0
                                      ? '$_enteredCount of $_requiredCount Registered'
                                      : 'All $_requiredCount Devices Ready!',
                                  style: TextStyle(
                                    color: textColor,
                                    fontWeight: FontWeight.w800,
                                    fontSize: 14,
                                  ),
                                ),
                                Text(
                                  _remainingCount > 0
                                      ? '$_remainingCount more left to scan'
                                      : 'Tap Save below to finish',
                                  style: TextStyle(
                                    color: mutedColor,
                                    fontSize: 12,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          if (_remainingCount > 0)
                            FilledButton.icon(
                              style: FilledButton.styleFrom(
                                backgroundColor: _accent,
                                foregroundColor: Colors.white,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(10),
                                ),
                              ),
                              onPressed: _saving ? null : _scanNextDevice,
                              icon: const Icon(
                                Icons.qr_code_scanner_rounded,
                                size: 18,
                              ),
                              label: const Text(
                                'Scan Next',
                                style: TextStyle(fontWeight: FontWeight.bold),
                              ),
                            ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      ClipRRect(
                        borderRadius: BorderRadius.circular(6),
                        child: LinearProgressIndicator(
                          minHeight: 6,
                          value:
                              _requiredCount == 0
                                  ? 0
                                  : _enteredCount / _requiredCount,
                          color: _accent,
                          backgroundColor: _accent.withValues(alpha: 0.2),
                        ),
                      ),
                    ],
                  ),
                ),
              if (_error != null)
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.red.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: Colors.red.withValues(alpha: 0.3),
                    ),
                  ),
                  child: Text(
                    _error!,
                    style: const TextStyle(
                      color: Colors.red,
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              Expanded(
                child:
                    _loading
                        ? const Center(
                          child: CircularProgressIndicator(color: _accent),
                        )
                        : _batches.isEmpty
                        ? Center(
                          child: Text(
                            'No remaining batches available.',
                            style: TextStyle(color: mutedColor),
                          ),
                        )
                        : Form(
                          key: _form,
                          child: ListView.builder(
                            itemCount: _batches.length,
                            itemBuilder: (context, batchIdx) {
                              final batch = _batches[batchIdx];
                              final enteredInBatch =
                                  batch.devices
                                      .where(
                                        (d) => d.primary.text.trim().isNotEmpty,
                                      )
                                      .length;

                              return Container(
                                margin: const EdgeInsets.only(bottom: 16),
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: ThemeHelper.cardColor(context),
                                  borderRadius: BorderRadius.circular(16),
                                  border: Border.all(
                                    color: ThemeHelper.dividerColor(
                                      context,
                                    ).withValues(alpha: 0.4),
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      mainAxisAlignment:
                                          MainAxisAlignment.spaceBetween,
                                      children: [
                                        Text(
                                          batch.batch['purchase_no'] ??
                                              'Batch #${batch.batch['id']}',
                                          style: TextStyle(
                                            color: textColor,
                                            fontSize: 15,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                        Text(
                                          '$enteredInBatch / ${batch.devices.length} Done',
                                          style: const TextStyle(
                                            color: _accent,
                                            fontSize: 12,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                      ],
                                    ),
                                    if (batch.batch['branch_name'] != null) ...[
                                      const SizedBox(height: 2),
                                      Text(
                                        'Branch: ${batch.batch['branch_name']}',
                                        style: TextStyle(
                                          color: mutedColor,
                                          fontSize: 12,
                                        ),
                                      ),
                                    ],
                                    const SizedBox(height: 12),
                                    for (
                                      var i = 0;
                                      i < batch.devices.length;
                                      i++
                                    )
                                      _buildDeviceEntryCard(
                                        i,
                                        batch.devices[i],
                                      ),
                                  ],
                                ),
                              );
                            },
                          ),
                        ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                height: 50,
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: _accent,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                  onPressed:
                      _loading ||
                              _saving ||
                              _batches.isEmpty ||
                              _remainingCount > 0
                          ? null
                          : _save,
                  icon:
                      _saving
                          ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                          : const Icon(Icons.check_circle_outline_rounded),
                  label: Text(
                    _saving
                        ? 'Saving Device Numbers...'
                        : _remainingCount > 0
                        ? 'Enter $_remainingCount More to Save'
                        : 'Save All $_requiredCount Device Numbers',
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
