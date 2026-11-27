import 'dart:async';
import 'dart:convert';
import '../utils/stock_request_id.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'package:intl/intl.dart';
import 'package:pdf/pdf.dart';
import 'package:printing/printing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/customer.dart';
import '../models/business_owner.dart';
import '../models/product_serial.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../services/sales_catalog_sync.dart';
import '../utils/image_helper.dart';
import '../utils/invoice_bluetooth_printer.dart';
import '../utils/invoice_pdf_generator.dart';
import '../utils/theme_helper.dart';
import '../utils/sale_units.dart';
import '../utils/sale_scan_match.dart';
import '../widgets/sale_unit_dialog.dart';
import 'add_item_page.dart';
import 'barcode_scanner_page.dart';
import 'transaction_details_page.dart';
import 'dashboard_page.dart';
import 'invoice_preview_page.dart';
import 'printer_settings_page.dart';
import '../widgets/desktop_sidebar.dart';

class AddSalePage extends StatefulWidget {
  final Map<String, dynamic>? duplicateSaleData;
  const AddSalePage({super.key, this.duplicateSaleData});

  @override
  State<AddSalePage> createState() => _AddSalePageState();
}

class _AddSalePageState extends State<AddSalePage> with WidgetsBindingObserver {
  // Navigation sidebar state
  bool _isSidebarVisible = true;

  // State fields
  String _invoiceNumber = '';
  DateTime _selectedDate = DateTime.now();
  Customer? _selectedCustomer;
  List<Map<String, dynamic>> _billingItems =
      []; // List of selected items in the cart

  // Overall sale adjustments
  double _overallDiscountAmountFixed = 0.0;
  double _taxPercent = 0.0;
  double _additionalCharges = 0.0;
  bool _isRoundOffEnabled = false;
  String _paymentStatus = 'paid';

  bool _isLoading = false;
  bool _submittingSale = false;
  String? _checkoutFingerprint;
  String? _checkoutRequestId;
  String? _checkoutSaleNo;
  bool _anySaleSaved = false;
  bool _showInvoiceSidebar = false;
  bool _invoiceSidebarThermal = false;
  Map<String, dynamic>? _lastInvoiceSaleData;
  Map<String, dynamic> _lastInvoiceSettings = {};
  String _lastInvoiceCustomerName = 'Cash Sale';
  String _lastInvoiceBusinessName = 'My Business';

  // POS Desktop Catalog State
  List<Map<String, dynamic>> _catalogItems = [];
  List<Map<String, dynamic>> _filteredCatalogItems = [];
  bool _isLoadingCatalog = false;
  bool _isRefreshingCatalog = false;
  bool _catalogActive = true;
  final _catalogSync = SalesCatalogSync();
  Future<bool>? _catalogRefreshFuture;
  Timer? _catalogRefreshTimer;
  String _posSearchQuery = '';
  String _posFilterCategory = 'all';
  bool _isGridView = true;
  String _sortOption = 'Name A-Z';
  final TextEditingController _posSearchController = TextEditingController();

  String _cashierName = 'Cashier';
  String _cashierInitials = 'C';
  String _branchName = 'Main Branch';
  BusinessOwner? _owner;
  final Map<int, List<ProductSerialItem>> _productSerialsCache = {};
  final Map<int, Future<List<ProductSerialItem>>> _serialLoads = {};

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final NumberFormat _currencyFormatter = NumberFormat('#,##0.##');
  final NumberFormat _quantityFormatter = NumberFormat('#,##0.###');

  @override
  void initState() {
    super.initState();
    _generateMockInvoiceNumber();
    WidgetsBinding.instance.addObserver(this);
    _loadCatalogItems().then((_) {
      if (mounted) unawaited(_refreshCatalog());
    });
    if (widget.duplicateSaleData != null) {
      _prefillDuplicateData();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _catalogRefreshTimer?.cancel();
    _posSearchController.dispose();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    _catalogActive = state == AppLifecycleState.resumed;
    if (state == AppLifecycleState.resumed && mounted) {
      unawaited(_refreshCatalog());
    }
  }

  Future<bool> _refreshCatalog({bool showFeedback = false}) {
    if (!mounted || !_catalogActive || _isLoading) return Future.value(false);
    return _catalogRefreshFuture ??= _refreshCatalogFromServer(showFeedback)
        .whenComplete(() => _catalogRefreshFuture = null);
  }

  Future<bool> _refreshCatalogFromServer(bool showFeedback) async {
    setState(() => _isRefreshingCatalog = true);
    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id') ?? _owner?.branchId;
      final result = await _catalogSync.refresh(branchId: branchId);
      if (!mounted) return false;
      if (result.isSuccess) {
        _productSerialsCache.clear();
        await _loadCatalogItems(showSpinner: false);
      }
      if (showFeedback && mounted) {
        final isSw = Localizations.localeOf(context).languageCode == 'sw';
        final message = result.isSuccess
            ? (isSw ? 'Bidhaa na stock zimesasishwa.' : 'Products and stock refreshed.')
            : result.message == 'pending_stock_changes'
                ? (isSw ? 'Kuna mabadiliko ya offline ambayo bado hayajatumwa. Data iliyohifadhiwa inaendelea kutumika.' : 'Offline changes are still pending. Your saved catalog is still available.')
                : (isSw ? 'Hatukuweza kupata bidhaa mpya. Data iliyohifadhiwa inaendelea kutumika; jaribu tena ukiwa na internet.' : 'Could not refresh products. Your saved catalog is still available; retry when online.');
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
      }
      return result.isSuccess;
    } catch (error) {
      debugPrint('Sales catalog refresh failed: $error');
      return false;
    } finally {
      if (mounted) setState(() => _isRefreshingCatalog = false);
    }
  }

  Widget _catalogRefreshButton() {
    final isSw = Localizations.localeOf(context).languageCode == 'sw';
    return IconButton(
      tooltip: isSw ? 'Sasisha bidhaa na stock' : 'Refresh products and stock',
      onPressed: _isRefreshingCatalog || _isLoading ? null : () => _refreshCatalog(showFeedback: true),
      icon: _isRefreshingCatalog
          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
          : const Icon(Icons.refresh),
    );
  }

  Future<void> _loadCatalogItems({bool showSpinner = true}) async {
    if (!mounted) return;
    if (showSpinner) setState(() => _isLoadingCatalog = true);
    try {
      final dbHelper = DatabaseHelper();
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');

      final owner = await dbHelper.getOwner();
      _owner = owner;
      if (owner != null && owner.name.isNotEmpty) {
        _cashierName = owner.name;
        final parts = owner.name.trim().split(' ');
        if (parts.length >= 2 && parts[0].isNotEmpty && parts[1].isNotEmpty) {
          _cashierInitials = '${parts[0][0]}${parts[1][0]}'.toUpperCase();
        } else if (parts.isNotEmpty && parts[0].isNotEmpty) {
          _cashierInitials = parts[0][0].toUpperCase();
        }
      }

      final branchNamePref = prefs.getString('current_branch_name');
      if (branchNamePref != null && branchNamePref.isNotEmpty) {
        _branchName = branchNamePref;
      }

      final rawItems = await dbHelper.getInventoryItems(branchId: branchId);
      final formattedItems =
          rawItems.map((item) {
            final stock = (item['stock'] as num?)?.toDouble() ?? 0.0;
            final salesPrice =
                (item['price'] ?? item['sell_price'] ?? 0.0) as num;

            String itemSku =
                (item['sku'] ?? item['barcode'] ?? item['code'])
                    ?.toString()
                    .trim() ??
                '';
            if (itemSku.isEmpty) {
              final cleanName =
                  (item['name'] ?? 'ITEM')
                      .toString()
                      .replaceAll(RegExp(r'[^a-zA-Z0-9]'), '')
                      .toUpperCase();
              final prefix =
                  cleanName.length >= 4 ? cleanName.substring(0, 4) : cleanName;
              itemSku = '$prefix-PC';
            }

            return {
              ...SaleUnits.metadata(item),
              'productId': item['id'],
              'productLocalId': item['local_id'],
              'name': item['name'] ?? 'Unknown Item',
              'sku': itemSku,
              'barcode': item['barcode']?.toString() ?? '',
              'category': item['category'] ?? 'Uncategorized',
              'price': salesPrice.toDouble(),
              'stock': stock,
              'unit': item['unit'] ?? 'Pcs',
              'isService':
                  item['is_service'] == 1 || item['is_service'] == true,
              'track_serials':
                  item['track_serials'] == 1 || item['track_serials'] == true,
              'image': item['image'],
            };
          }).toList();

      final rawServices = await dbHelper.getServices();
      final formattedServices =
          rawServices.map((svc) {
            final salesPrice = (svc['price'] ?? 0.0) as num;
            String svcSku =
                (svc['sku'] ?? svc['code'])?.toString().trim() ?? '';
            if (svcSku.isEmpty) {
              final cleanName =
                  (svc['name'] ?? 'SVC')
                      .toString()
                      .replaceAll(RegExp(r'[^a-zA-Z0-9]'), '')
                      .toUpperCase();
              final prefix =
                  cleanName.length >= 4 ? cleanName.substring(0, 4) : cleanName;
              svcSku = '$prefix-SVC';
            }
            return {
              'productId': svc['id'],
              'productLocalId': svc['local_id'],
              'name': svc['name'] ?? 'Unknown Service',
              'sku': svcSku,
              'category': 'Services',
              'price': salesPrice.toDouble(),
              'stock': 999.0,
              'unit': 'Huduma',
              'isService': true,
              'image': svc['image'],
            };
          }).toList();

      if (!mounted) return;
      _catalogItems = [...formattedItems, ...formattedServices];
      for (final line in _billingItems) {
        final source = _catalogItems.where(
          (row) =>
              row['productId'] == line['productId'] &&
              SaleUnits.isService(row) == SaleUnits.isService(line),
        );
        if (source.isEmpty) continue;
        final item = source.first;
        final units = SaleUnits.options(item);
        final unit = units.firstWhere(
          (unit) =>
              unit.name == line['unit'] ||
              (unit.factor == SaleUnits.factor(line) && unit.factor != 1),
          orElse: () => units.last,
        );
        final updated = SaleUnits.line(
          item,
          unit,
          SaleUnits.number(line['quantity']),
          SaleUnits.number(line['price']),
        );
        final existingSerials = line['serial_numbers'];
        line.addAll(updated);
        if (existingSerials != null) {
          line['serial_numbers'] = existingSerials;
        }
      }
      _applyCatalogFilter();
    } catch (e) {
      debugPrint('Error loading POS catalog: $e');
    } finally {
      if (mounted) setState(() => _isLoadingCatalog = false);
    }
  }

  bool _hasPermission(String permission) {
    return _owner?.hasPermission(permission) ?? false;
  }

  bool _isItemSerialized(Map<String, dynamic> item) {
    if (item['isService'] == true || item['isService'] == 1) return false;
    final val = item['track_serials'] ?? item['trackSerials'];
    return val == true || val == 1 || val?.toString() == '1';
  }

  Future<void> _preloadSerializedProducts(int? branchId) async {
    final serializedItems = _catalogItems.where(_isItemSerialized).toList();
    for (final item in serializedItems) {
      final productId = (item['productId'] as num?)?.toInt();
      if (productId == null || productId <= 0) continue;
      await _ensureProductSerialsLoaded(productId, branchId: branchId);
    }
  }

  Future<List<ProductSerialItem>> _ensureProductSerialsLoaded(
    int productId, {
    int? branchId,
    bool forceRefresh = false,
  }) async {
    final pending = _serialLoads[productId];
    if (pending != null) return pending;
    if (!forceRefresh && _productSerialsCache.containsKey(productId)) {
      return _productSerialsCache[productId]!;
    }
    final request = _fetchProductSerials(productId, branchId: branchId);
    _serialLoads[productId] = request;
    try {
      return await request;
    } finally {
      _serialLoads.remove(productId);
    }
  }

  Future<List<ProductSerialItem>> _fetchProductSerials(int productId, {int? branchId}) async {
    try {
      int? effectiveBranchId = branchId;
      if (effectiveBranchId == null) {
        final prefs = await SharedPreferences.getInstance();
        effectiveBranchId = prefs.getInt('current_branch_id');
      }
      final result = await ProductApiService.fetchProductSerials(
        productId,
        branchId: effectiveBranchId,
        status: 'in_stock',
      );
      if (result.isSuccess && result.data != null) {
        final serials =
            (result.data!['serials'] as List<ProductSerialItem>? ?? const [])
                .where((s) => s.isInStock)
                .toList();
        _productSerialsCache[productId] = serials;
        if (mounted && _posSearchQuery.trim().isNotEmpty) {
          _applyCatalogFilter();
        }
        return serials;
      }
    } catch (e) {
      debugPrint('Error loading product serials for $productId: $e');
    }
    return _productSerialsCache[productId] ?? const [];
  }

  String? _matchedSerialForItem(Map<String, dynamic> item, String query) {
    final q = query.trim().toLowerCase();
    if (q.isEmpty || !_isItemSerialized(item)) return null;
    final productId = (item['productId'] as num?)?.toInt();
    if (productId == null) return null;
    final serials = _productSerialsCache[productId];
    if (serials == null || serials.isEmpty) return null;
    for (final s in serials) {
      for (final id in s.identifiers) {
        if (id.toLowerCase().contains(q)) {
          return id;
        }
      }
      if (s.primaryIdentifier.toLowerCase().contains(q)) {
        return s.primaryIdentifier;
      }
    }
    return null;
  }

  void _applyCatalogFilter() {
    setState(() {
      _filteredCatalogItems =
          _catalogItems.where((item) {
            if (_posFilterCategory == 'products' && item['isService'] == true) {
              return false;
            }
            if (_posFilterCategory == 'services' && item['isService'] != true) {
              return false;
            }
            if (_posFilterCategory != 'all' &&
                _posFilterCategory != 'products' &&
                _posFilterCategory != 'services' &&
                item['category'].toString().toLowerCase() !=
                    _posFilterCategory.toLowerCase()) {
              return false;
            }

            if (_posSearchQuery.isNotEmpty) {
              final q = _posSearchQuery.toLowerCase().trim();
              final nameMatch = item['name'].toString().toLowerCase().contains(
                q,
              );
              final catMatch = item['category']
                  .toString()
                  .toLowerCase()
                  .contains(q);
              final skuMatch = (item['sku']?.toString().toLowerCase() ?? '')
                  .contains(q);
              final barcodeMatch =
                  (item['barcode']?.toString().toLowerCase() ?? '').contains(q);
              final priceMatch = item['price'].toString().contains(q);
              final serialMatch =
                  _matchedSerialForItem(item, _posSearchQuery) != null;
              return nameMatch ||
                  catMatch ||
                  skuMatch ||
                  barcodeMatch ||
                  priceMatch ||
                  serialMatch;
            }

            return true;
          }).toList();
    });
  }

  // Helper method to add item to POS cart
  double _availableStock(Map<String, dynamic> item, {int? excluding}) {
    final catalog = _catalogItems.firstWhere(
      (row) => SaleUnits.sameProduct(row, item),
      orElse: () => item,
    );
    return SaleUnits.number(catalog['stock']) -
        SaleUnits.reserved(_billingItems, item, excluding: excluding);
  }

  bool _acceptCartLine(Map<String, dynamic> line, {String? matchedSerial}) {
    if (!SaleUnits.isService(line) &&
        (!SaleUnits.validQuantity(
              line,
              SaleUnits.number(line['quantity']),
              SaleUnits.factor(line),
            ) ||
            SaleUnits.stockQuantity(line) >
                _availableStock(line) + 0.0000001)) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            AppLocalizations.of(context)!.saleUnitInsufficientStock,
          ),
        ),
      );
      return false;
    }
    setState(() {
      final index = _billingItems.indexWhere(
        (row) => SaleUnits.sameLine(row, line),
      );
      if (index < 0) {
        final newSerials = <String>[
          ...(line['serial_numbers'] as List?)?.map((e) => e.toString()) ??
              const [],
        ];
        if (matchedSerial != null &&
            matchedSerial.trim().isNotEmpty &&
            !newSerials.any(
              (s) => s.toLowerCase() == matchedSerial.trim().toLowerCase(),
            )) {
          newSerials.add(matchedSerial.trim());
        }
        line['serial_numbers'] = newSerials;
        _billingItems.add(line);
      } else {
        _billingItems[index]['quantity'] =
            SaleUnits.number(_billingItems[index]['quantity']) +
            SaleUnits.number(line['quantity']);
        if (matchedSerial != null && matchedSerial.trim().isNotEmpty) {
          final existing = <String>[
            ...(_billingItems[index]['serial_numbers'] as List?)?.map(
                  (e) => e.toString(),
                ) ??
                const [],
          ];
          if (!existing.any(
            (s) => s.toLowerCase() == matchedSerial.trim().toLowerCase(),
          )) {
            existing.add(matchedSerial.trim());
            _billingItems[index]['serial_numbers'] = existing;
          }
        }
      }
    });
    if (_isItemSerialized(line)) {
      final productId = (line['productId'] as num?)?.toInt();
      if (productId != null && productId > 0) {
        unawaited(_ensureProductSerialsLoaded(productId));
      }
    }
    return true;
  }

  Future<void> _addItemToCart(
    Map<String, dynamic> item, {
    bool chooseQuantity = false,
    String? preselectedSerial,
  }) async {
    final matchedSerial =
        preselectedSerial ?? _matchedSerialForItem(item, _posSearchQuery);
    final units = SaleUnits.options(item);
    final line =
        units.length > 1 ||
                chooseQuantity ||
                (!SaleUnits.isService(item) && SaleUnits.allowsDecimal(item))
            ? await selectSaleUnit(
              context,
              item,
              availableStock: _availableStock(item),
            )
            : SaleUnits.line(item, units.first, 1, units.first.price ?? 0);
    if (!mounted || line == null) return;
    _acceptCartLine(line, matchedSerial: matchedSerial);
  }

  void _updateCartItemQuantity(int index, double delta) {
    final item = _billingItems[index];
    final next = SaleUnits.number(item['quantity']) + delta;
    if (next <= 0) {
      setState(() => _billingItems.removeAt(index));
      return;
    }
    if (!SaleUnits.isService(item) &&
        (!SaleUnits.validQuantity(item, next, SaleUnits.factor(item)) ||
            next * SaleUnits.factor(item) >
                _availableStock(item, excluding: index) + 0.0000001)) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            AppLocalizations.of(context)!.saleUnitInsufficientStock,
          ),
        ),
      );
      return;
    }
    setState(() => _billingItems[index]['quantity'] = next);
  }

  void _prefillDuplicateData() {
    final duplicate = widget.duplicateSaleData!;
    // 1. Populate Customer
    if (duplicate['customer'] != null) {
      try {
        _selectedCustomer = Customer.fromApiResponse(duplicate['customer']);
      } catch (_) {}
    }

    // 2. Populate Billing Items
    final items = duplicate['items'] as List?;
    if (items != null) {
      _billingItems =
          items.map<Map<String, dynamic>>((item) {
            final product = item['product'] as Map<String, dynamic>?;
            final qty =
                double.tryParse(
                  (item['input_quantity'] ?? item['quantity'])?.toString() ??
                      '',
                ) ??
                1.0;
            final price =
                double.tryParse(
                  (item['input_price'] ?? item['price'])?.toString() ?? '',
                ) ??
                0.0;
            return {
              'productId': product?['id'] ?? item['product_id'],
              'productLocalId': product?['local_id'],
              'name': product?['name'] ?? 'Unknown',
              'price': price,
              'quantity': qty,
              'unit':
                  item['input_unit_name'] ??
                  (product?['unit'] is Map
                      ? product!['unit']['short_name'] ??
                          product['unit']['name']
                      : product?['unit']) ??
                  'PCS',
              'conversion_factor': item['conversion_factor'] ?? 1,
              'unit_id': item['unit_id'],
              'isService': product?['is_service'] ?? item['is_service'],
            };
          }).toList();
    }

    // 3. Populate adjustments
    _overallDiscountAmountFixed =
        double.tryParse(duplicate['discount']?.toString() ?? '') ?? 0.0;
    _taxPercent = double.tryParse(duplicate['tax']?.toString() ?? '') ?? 0.0;
    _additionalCharges =
        double.tryParse(duplicate['shipping_charges']?.toString() ?? '') ?? 0.0;
  }

  void _generateMockInvoiceNumber() {
    final randomDigits = DateTime.now().millisecondsSinceEpoch
        .toString()
        .substring(9);
    setState(() {
      _invoiceNumber = 'INV-$randomDigits';
    });
  }

  void _resetForm() {
    setState(() {
      _billingItems.clear();
      _selectedCustomer = null;
      _overallDiscountAmountFixed = 0.0;
      _taxPercent = 0.0;
      _additionalCharges = 0.0;
      _isRoundOffEnabled = false;
      _paymentStatus = 'paid';
      _selectedDate = DateTime.now();
      _generateMockInvoiceNumber();
    });
  }

  // Calculate totals
  double get _subtotal {
    double total = 0.0;
    for (var item in _billingItems) {
      final qty = (item['quantity'] as num).toDouble();
      final price = (item['price'] as num).toDouble();

      final itemTotal = qty * price;
      total += itemTotal;
    }
    return total;
  }

  double get _overallDiscountAmount {
    return _overallDiscountAmountFixed;
  }

  double get _overallDiscountPercent {
    if (_subtotal == 0) return 0.0;
    return (_overallDiscountAmountFixed / _subtotal) * 100.0;
  }

  double get _taxAmount {
    final baseAmount = _subtotal - _overallDiscountAmount;
    return baseAmount * (_taxPercent / 100.0);
  }

  double get _grandTotal {
    final base =
        _subtotal - _overallDiscountAmount + _taxAmount + _additionalCharges;
    return _isRoundOffEnabled ? base.roundToDouble() : base;
  }

  Future<void> _selectDate() async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime(2020),
      lastDate: DateTime(2030),
      builder: (context, child) {
        final isDark = Theme.of(context).brightness == Brightness.dark;
        return Theme(
          data:
              isDark
                  ? ThemeData.dark().copyWith(
                    colorScheme: const ColorScheme.dark(
                      primary: Color(0xFF10B981),
                      onPrimary: Colors.white,
                      surface: Color(0xFF1F2937),
                      onSurface: Colors.white,
                    ),
                  )
                  : ThemeData.light().copyWith(
                    colorScheme: const ColorScheme.light(
                      primary: Color(0xFF10B981),
                      onPrimary: Colors.white,
                      surface: Colors.white,
                      onSurface: Colors.black87,
                    ),
                  ),
          child: child!,
        );
      },
    );
    if (picked != null && picked != _selectedDate) {
      setState(() {
        _selectedDate = picked;
      });
    }
  }

  // Save/Submit the sale
  Future<void> _saveSale({bool isProforma = false}) async {
    if (_submittingSale) return;
    _submittingSale = true;
    try {
    if (_billingItems.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context)!.pleaseAddAtLeastOneItem),
          backgroundColor: Colors.redAccent,
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    for (var i = 0; i < _billingItems.length; i++) {
      final item = _billingItems[i];
      final quantity = SaleUnits.number(item['quantity']);
      if (!SaleUnits.validQuantity(item, quantity, SaleUnits.factor(item))) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              AppLocalizations.of(context)!.saleUnitInvalidQuantity,
            ),
          ),
        );
        return;
      }
      if (!isProforma &&
          !SaleUnits.isService(item) &&
          SaleUnits.stockQuantity(item) >
              _availableStock(item, excluding: i) + 0.0000001) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              AppLocalizations.of(context)!.saleUnitInsufficientStock,
            ),
          ),
        );
        return;
      }
      if (!isProforma && _isItemSerialized(item)) {
        final requiredCount = quantity.round();
        final selectedSerials =
            (item['serial_numbers'] as List?)
                ?.map((e) => e.toString().trim())
                .where((e) => e.isNotEmpty)
                .toList() ??
            const <String>[];
        if (selectedSerials.length != requiredCount) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                'Please select or verify $requiredCount IMEI/Serial number(s) for "${item['name']}" (${selectedSerials.length}/$requiredCount selected).',
              ),
              backgroundColor: Colors.orange.shade800,
              behavior: SnackBarBehavior.floating,
            ),
          );
          await _openSerialSelectorForCartItem(i);
          return;
        }
      }
    }

    setState(() => _isLoading = true);

    try {
      // Let an in-flight cache update finish before saving stock movements.
      await _catalogRefreshFuture;
      if (!mounted) return;
      final dbHelper = DatabaseHelper();
      final prefs = await SharedPreferences.getInstance();
      int? branchId = prefs.getInt('current_branch_id');
      if (branchId == null) {
        final owner = await dbHelper.getOwner();
        branchId = owner?.branchId;
      }

      if (branchId == null) {
        throw Exception(
          'Branch ID could not be found. Please confirm you are signed in.',
        );
      }

      // Format items array for API
      final apiItems =
          _billingItems.map((item) {
            final isService =
                item['isService'] == 1 ||
                item['isService'] == true ||
                item['is_service'] == 1;
            final serialList =
                (item['serial_numbers'] as List?)
                    ?.map((e) => e.toString().trim())
                    .where((e) => e.isNotEmpty)
                    .toList() ??
                const <String>[];
            return {
              if (isService)
                'service_id': item['productId']
              else
                'product_id': item['productId'],
              'quantity': item['quantity'],
              'price': item['price'],
              if (serialList.isNotEmpty)
                'serial_numbers': serialList.join('\n'),
            };
          }).toList();

      final baseWithoutRoundOff =
          _subtotal - _overallDiscountAmount + _taxAmount + _additionalCharges;
      final roundOffAmount =
          _isRoundOffEnabled ? (_grandTotal - baseWithoutRoundOff) : 0.0;

      final saleData = {
        'branch_id': branchId,
        if (_selectedCustomer != null) 'customer_id': _selectedCustomer!.id,
        'sale_no':
            isProforma
                ? 'PRF-${DateTime.now().millisecondsSinceEpoch.toString().substring(8)}'
                : null,
        'sale_date': DateFormat('yyyy-MM-dd').format(_selectedDate),
        'subtotal': _subtotal,
        'discount': _overallDiscountAmount,
        'tax': _taxPercent,
        'tax_amount': _taxAmount,
        'additional_charges': _additionalCharges,
        'round_off': roundOffAmount,
        'total_amount': _grandTotal,
        'grand_total': _grandTotal,
        'paid_amount':
            isProforma ? 0.0 : (_paymentStatus == 'paid' ? _grandTotal : 0.0),
        'payment_method':
            isProforma
                ? 'proforma'
                : (_paymentStatus == 'paid' ? 'cash' : 'unpaid'),
        'sale_status': isProforma ? 'proforma' : 'completed',
        'payment_status': isProforma ? 'proforma' : _paymentStatus,
        'is_proforma': isProforma,
        'note':
            isProforma
                ? 'Proforma Invoice / Quote'
                : 'Sale processed via mobile client',
        'items': apiItems,
      };

      // An unchanged checkout keeps its request ID if an attempt fails before
      // it can be persisted; editing the transaction starts a new attempt.
      final fingerprintData = Map<String, dynamic>.from(saleData)..remove('sale_no');
      final fingerprint = jsonEncode(fingerprintData);
      if (_checkoutFingerprint != fingerprint) {
        _checkoutFingerprint = fingerprint;
        _checkoutRequestId = StockRequestId.create();
        _checkoutSaleNo = saleData['sale_no'] as String?;
      }
      saleData['sale_no'] = _checkoutSaleNo;
      saleData['client_request_id'] = _checkoutRequestId;

      bool isOnlineSuccess = false;
      Map<String, dynamic>? createdSaleMap;

      try {
        for (var index = 0; index < _billingItems.length; index++) {
          final item = _billingItems[index];
          if (!SaleUnits.isService(item) &&
              item['sale_unit_local_id'] != null) {
            final payload = await ProductApiService.productUnitPayload({
              'unit_id': item['sale_unit_local_id'],
            });
            apiItems[index]['unit_id'] = payload['unit_id'];
          }
        }
        final apiResult = await ProductApiService.saveSaleToBackend(
          saleData: saleData,
        );

        if (!apiResult.isSuccess && (apiResult.errorDetails ?? '').startsWith('http_4')) {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(content: Text(apiResult.message ?? 'Sale was rejected. Review the stock and try again.')),
            );
          }
          return;
        }

        if (apiResult.isSuccess && apiResult.data != null) {
          isOnlineSuccess = true;
          final dynamic newSaleData = apiResult.data?['data'];
          if (newSaleData != null) {
            createdSaleMap = Map<String, dynamic>.from(newSaleData);
            try {
              await dbHelper.saveSales([newSaleData], purgeMissing: false);
            } catch (e) {
              debugPrint('Error saving new sale to SQLite: $e');
            }
          }

          // Decrease stock locally in SQLite database (skip for service items & proforma)
          if (!isProforma) {
            for (var item in _billingItems) {
              final isService =
                  item['isService'] == 1 || item['isService'] == true;
              if (isService) continue;

              final prodLocalId = item['productLocalId'] as int?;
              if (prodLocalId != null) {
                final qty = SaleUnits.stockQuantity(item);
                await dbHelper.updateLocalStock(
                  prodLocalId,
                  qty,
                  'decrease',
                  branchId: branchId,
                  serverConfirmed: true,
                );
              }
            }
          }
        }
      } catch (e) {
        debugPrint('Online sale save failed, saving offline... $e');
      }

      if (!isOnlineSuccess) {
        final owner = await dbHelper.getOwner();
        createdSaleMap = await dbHelper.saveOfflineSale(
          saleData: saleData,
          billingItems: _billingItems,
          customerName: _selectedCustomer?.name,
          creatorName: owner?.name,
        );
      }

      if (mounted) {
        final serverSaleNo = createdSaleMap?['sale_no'] ?? '';
        final successMsg =
            isProforma
                ? 'Proforma invoice ($serverSaleNo) created successfully. Stock was not reduced.'
                : (isOnlineSuccess
                    ? (serverSaleNo.isNotEmpty
                        ? 'Sale ($serverSaleNo) saved successfully. Stock has been updated.'
                        : 'Sale saved successfully. Stock has been updated!')
                    : 'Sale ($serverSaleNo) saved offline and will sync when the connection is restored.');

        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              successMsg,
              style: const TextStyle(fontWeight: FontWeight.w600),
            ),
            backgroundColor:
                isOnlineSuccess
                    ? const Color(0xFF10B981)
                    : Colors.orange.shade800,
            behavior: SnackBarBehavior.floating,
          ),
        );

        setState(() {
          _anySaleSaved = true;
        });

        // Fetch Invoice settings for the PDF (use cache when offline)
        Map<String, dynamic> settings = await ProductApiService.getCachedInvoiceSettings();
        if (isOnlineSuccess) {
          try {
            final settingsResult = await ProductApiService.fetchInvoiceSettings();
            if (settingsResult.isSuccess && settingsResult.data != null) {
              settings = settingsResult.data!;
            }
          } catch (_) {}
        }

        final owner = await dbHelper.getOwner();
        final totalAmountSaved = _grandTotal;
        final customerNameSaved = _selectedCustomer?.name ?? 'Cash Purchase';
        final finalSaleDataMap = {
          ...saleData,
          if (createdSaleMap != null) ...createdSaleMap,
          'subtotal': createdSaleMap?['subtotal'] ?? saleData['subtotal'],
          'tax':
              createdSaleMap?['tax_amount'] ??
              saleData['tax_amount'] ??
              createdSaleMap?['tax'] ??
              saleData['tax'],
          'total_amount':
              isProforma
                  ? saleData['total_amount']
                  : (createdSaleMap?['total_amount'] ??
                      createdSaleMap?['total'] ??
                      saleData['total_amount']),
          'grand_total':
              isProforma
                  ? saleData['grand_total']
                  : (createdSaleMap?['grand_total'] ??
                      createdSaleMap?['total'] ??
                      saleData['grand_total']),
          'paid_amount':
              isProforma
                  ? 0.0
                  : (createdSaleMap?['paid_amount'] ?? saleData['paid_amount']),
          'payment_method':
              isProforma
                  ? 'proforma'
                  : (createdSaleMap?['payment_method'] ??
                      saleData['payment_method']),
          'sale_status':
              isProforma
                  ? 'proforma'
                  : (createdSaleMap?['sale_status'] ?? saleData['sale_status']),
          'payment_status':
              isProforma
                  ? 'proforma'
                  : (createdSaleMap?['payment_status'] ??
                      saleData['payment_status']),
          'is_proforma': isProforma,
          'items': createdSaleMap?['items'] ?? saleData['items'],
        };

        if (isOnlineSuccess) {
          try {
            await dbHelper.saveSales([finalSaleDataMap], purgeMissing: false);
          } catch (e) {
            debugPrint('Error saving final sale snapshot to SQLite: $e');
          }
        }
        // Receipts show the units the customer bought, while persisted items
        // keep the normalized stock quantities and their conversion metadata.
        finalSaleDataMap['items'] =
            _billingItems
                .map(
                  (item) => {
                    ...item,
                    'is_service': SaleUnits.isService(item) ? 1 : 0,
                    'subtotal':
                        SaleUnits.number(item['quantity']) *
                        SaleUnits.number(item['price']),
                  },
                )
                .toList();

        // Reset form & reload catalog stock immediately so screen is ready for next sale!
        _checkoutFingerprint = null;
        _checkoutRequestId = null;
        _checkoutSaleNo = null;
        _resetForm();
        _loadCatalogItems();

        if (mounted) {
          setState(() {
            _showInvoiceSidebar = true;
            _invoiceSidebarThermal = false;
            _lastInvoiceSaleData = finalSaleDataMap;
            _lastInvoiceSettings = settings;
            _lastInvoiceCustomerName = customerNameSaved;
            _lastInvoiceBusinessName = owner?.name ?? 'My Business';
          });

          _showSaleSuccessDialog(
            saleDataMap: finalSaleDataMap,
            customerName: customerNameSaved,
            businessName: owner?.name ?? 'My Business',
            invoiceSettings: settings,
            totalAmount: totalAmountSaved,
            isOnline: isOnlineSuccess,
            isProforma: isProforma,
          );

          if (!isProforma) {
            unawaited(
              _autoPrintReceiptIfEnabled(
                saleDataMap: finalSaleDataMap,
                customerName: customerNameSaved,
                businessName: owner?.name ?? 'My Business',
              ),
            );
          }
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('${AppLocalizations.of(context)!.errorPrefix} $e'),
            backgroundColor: Colors.redAccent,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
    } finally {
      _submittingSale = false;
    }
  }

  Future<void> _autoPrintReceiptIfEnabled({
    required Map<String, dynamic> saleDataMap,
    required String customerName,
    required String businessName,
  }) async {
    if (_isDesktopPlatform) return;

    final prefs = await SharedPreferences.getInstance();
    final autoPrint =
        prefs.getBool(InvoiceBluetoothPrinter.autoPrintAfterSaleKey) ?? false;
    if (!autoPrint) return;

    final printed = await InvoiceBluetoothPrinter.printReceipt(
      saleData: saleDataMap,
      customerName: customerName,
      businessName: businessName,
    );
    if (!mounted || printed) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Automatic printing failed. Check printer settings.'),
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  Future<void> _printReceiptFromSaleDialog({
    required Map<String, dynamic> saleDataMap,
    required String customerName,
    required String businessName,
  }) async {
    if (_isDesktopPlatform) {
      await Printing.layoutPdf(
        name:
            'Receipt_${saleDataMap['sale_no'] ?? DateTime.now().millisecondsSinceEpoch}',
        format: PdfPageFormat.roll80,
        onLayout:
            (_) => InvoicePdfGenerator.generateInvoicePdf(
              saleData: saleDataMap,
              customerName: customerName,
              businessName: businessName,
              invoiceSettings: const {},
              isThermal: true,
            ),
      );
      return;
    }

    final printed = await InvoiceBluetoothPrinter.printReceipt(
      saleData: saleDataMap,
      customerName: customerName,
      businessName: businessName,
    );
    if (!mounted) return;

    if (printed) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Receipt printed successfully.'),
          backgroundColor: Color(0xFF10B981),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Printer is not connected. Open printer settings first.'),
        behavior: SnackBarBehavior.floating,
      ),
    );
    Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const PrinterSettingsPage()),
    );
  }

  bool get _isDesktopPlatform =>
      defaultTargetPlatform == TargetPlatform.linux ||
      defaultTargetPlatform == TargetPlatform.windows ||
      defaultTargetPlatform == TargetPlatform.macOS;

  Future<void> _shareSalePdfFromDialog({
    required Map<String, dynamic> saleDataMap,
    required String customerName,
    required String businessName,
    required Map<String, dynamic> invoiceSettings,
    required bool isProforma,
  }) async {
    final pdfBytes = await InvoicePdfGenerator.generateInvoicePdf(
      saleData: saleDataMap,
      customerName: customerName,
      businessName: businessName,
      invoiceSettings: invoiceSettings,
      isThermal: false,
    );
    final documentName = isProforma ? 'Proforma' : 'Invoice';
    await Printing.sharePdf(
      bytes: pdfBytes,
      filename:
          '${documentName}_${saleDataMap['sale_no'] ?? DateTime.now().millisecondsSinceEpoch}.pdf',
    );
  }

  void _showSaleSuccessDialog({
    required Map<String, dynamic> saleDataMap,
    required String customerName,
    required String businessName,
    required Map<String, dynamic> invoiceSettings,
    required double totalAmount,
    required bool isOnline,
    required bool isProforma,
  }) {
    final rawSaleNo = saleDataMap['sale_no']?.toString();
    final saleNo =
        (rawSaleNo != null && rawSaleNo.trim().isNotEmpty)
            ? rawSaleNo
            : 'INV-${DateTime.now().millisecondsSinceEpoch.toString().substring(7)}';
    final accentColor =
        isProforma ? const Color(0xFFF59E0B) : const Color(0xFF10B981);
    final documentLabel = isProforma ? 'Proforma' : 'Invoice';

    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) {
        return Dialog(
          backgroundColor: const Color(0xFF0F172A),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(20),
          ),
          child: Container(
            width: 420,
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                // Glowing Green Checkmark Container
                Container(
                  width: 72,
                  height: 72,
                  decoration: BoxDecoration(
                    color: accentColor.withValues(alpha: 0.15),
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: accentColor.withValues(alpha: 0.4),
                      width: 2,
                    ),
                  ),
                  child: Center(
                    child: Icon(
                      isProforma
                          ? Icons.request_quote_rounded
                          : Icons.check_circle_rounded,
                      color: accentColor,
                      size: 48,
                    ),
                  ),
                ),
                const SizedBox(height: 16),

                Text(
                  isProforma ? 'Proforma Created!' : 'Sale Completed!',
                  style: const TextStyle(
                    fontSize: 20,
                    fontWeight: FontWeight.bold,
                    color: Colors.white,
                  ),
                  textAlign: TextAlign.center,
                ),
                const SizedBox(height: 4),

                Text(
                  isOnline
                      ? '$documentLabel #: $saleNo'
                      : '$documentLabel #: $saleNo (Offline)',
                  style: TextStyle(
                    fontSize: 12,
                    color: Colors.white.withValues(alpha: 0.6),
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 16),

                // Amount & Payment Status Summary Card
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 14,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.04),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.1),
                    ),
                  ),
                  child: Column(
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            isProforma ? 'Proforma Total:' : 'Amount Paid:',
                            style: TextStyle(
                              fontSize: 12,
                              color: Colors.white.withValues(alpha: 0.7),
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: accentColor.withValues(alpha: 0.2),
                              borderRadius: BorderRadius.circular(6),
                            ),
                            child: Text(
                              isProforma ? 'PROFORMA' : 'PAID',
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: accentColor,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),
                      Align(
                        alignment: Alignment.centerLeft,
                        child: Text(
                          'TSh ${_currencyFormatter.format(totalAmount)}',
                          style: TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.w900,
                            color: accentColor,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 24),

                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed:
                            () => _printReceiptFromSaleDialog(
                              saleDataMap: saleDataMap,
                              customerName: customerName,
                              businessName: businessName,
                            ),
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          side: BorderSide(
                            color: Colors.white.withValues(alpha: 0.25),
                          ),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        icon: const Icon(
                          Icons.print_rounded,
                          size: 16,
                          color: Colors.white,
                        ),
                        label: const Text(
                          'Print',
                          style: TextStyle(
                            fontSize: 12,
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed:
                            () => _shareSalePdfFromDialog(
                              saleDataMap: saleDataMap,
                              customerName: customerName,
                              businessName: businessName,
                              invoiceSettings: invoiceSettings,
                              isProforma: isProforma,
                            ),
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          side: BorderSide(
                            color: Colors.white.withValues(alpha: 0.25),
                          ),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        icon: const Icon(
                          Icons.picture_as_pdf_rounded,
                          size: 16,
                          color: Colors.white,
                        ),
                        label: const Text(
                          'Share PDF',
                          style: TextStyle(
                            fontSize: 12,
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: () {
                      Navigator.pop(ctx);
                    },
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF10B981),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      elevation: 2,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    icon: const Icon(
                      Icons.check_rounded,
                      size: 16,
                      color: Colors.white,
                    ),
                    label: Text(
                      isProforma ? 'Done' : 'Done / New Sale',
                      style: const TextStyle(
                        fontSize: 13,
                        color: Colors.white,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  // Open "Select Party for Sale" bottom sheet
  void _openCustomerSelector() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return _CustomerSelectorSheet(
          onSelect: (customer) {
            setState(() {
              _selectedCustomer = customer;
            });
          },
          currentSelected: _selectedCustomer,
        );
      },
    );
  }

  // Open "Search & Select Item" bottom sheet
  void _openItemSelector() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return _ItemSelectorSheet(
          refreshCatalog: _refreshCatalog,
          availableStock: (item) => _availableStock(item),
          onItemAdded: _acceptCartLine,
        );
      },
    );
  }

  Widget _productThumbnail(dynamic image, {double size = 64}) {
    final placeholder = Container(
      width: size,
      height: size,
      color: _dividerColor.withValues(alpha: 0.3),
      child: Icon(Icons.inventory_2_outlined, color: _textMuted),
    );
    return ClipRRect(
      borderRadius: BorderRadius.circular(10),
      child: ImageHelper.cleanImagePath(image) == null
          ? placeholder
          : Image(
              image: ImageHelper.getProductImage(image, targetWidth: 192, targetHeight: 192),
              width: size,
              height: size,
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) => placeholder,
            ),
    );
  }

  void _showScannedProduct(Map<String, dynamic> product, String code) {
    if (!mounted) return;
    final isSw = Localizations.localeOf(context).languageCode == 'sw';
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(
        backgroundColor: _cardColor,
        behavior: SnackBarBehavior.floating,
        duration: const Duration(seconds: 6),
        content: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _productThumbnail(product['image'], size: 72),
            const SizedBox(width: 12),
            Expanded(child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(isSw ? 'Bidhaa iliyoscanwa' : 'Scanned product', style: const TextStyle(color: Color(0xFF10B981), fontSize: 12)),
                Text(product['name']?.toString() ?? '', style: TextStyle(color: _textColor, fontWeight: FontWeight.bold, fontSize: 16)),
                Text('TZS ${NumberFormat('#,##0.##').format(SaleUnits.number(product['price']))}', style: TextStyle(color: _textColor)),
                Text(code, style: TextStyle(color: _textMuted, fontSize: 12)),
              ],
            )),
          ],
        ),
      ));
  }

  Future<void> _showSoldDeviceDetails(Map<String, dynamic> product, ProductSerialItem device) async {
    if (!mounted) return;
    final isSw = Localizations.localeOf(context).languageCode == 'sw';
    final saleDate = DateTime.tryParse(device.saleDate ?? '');
    final viewSale = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: _cardColor,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (sheetContext) => SafeArea(
        child: ConstrainedBox(
          constraints: BoxConstraints(maxHeight: MediaQuery.sizeOf(sheetContext).height * 0.85),
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(children: [
                  const Icon(Icons.info_outline, color: Colors.orange),
                  const SizedBox(width: 8),
                  Expanded(child: Text(isSw ? 'Kifaa hiki kimeshauzwa' : 'This device has already been sold', style: TextStyle(color: _textColor, fontWeight: FontWeight.bold, fontSize: 18))),
                  IconButton(onPressed: () => Navigator.pop(sheetContext), icon: const Icon(Icons.close)),
                ]),
                const SizedBox(height: 16),
                Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  _productThumbnail(product['image'], size: 88),
                  const SizedBox(width: 16),
                  Expanded(child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(product['name']?.toString() ?? '', style: TextStyle(color: _textColor, fontWeight: FontWeight.bold, fontSize: 18)),
                    const SizedBox(height: 6),
                    Text(device.identifiers.isNotEmpty ? device.identifiers.join(' / ') : device.primaryIdentifier, style: TextStyle(color: _textMuted)),
                  ])),
                ]),
                const SizedBox(height: 20),
                for (final entry in <String, String>{
                  isSw ? 'Namba ya mauzo' : 'Sale number': device.saleNo ?? '—',
                  isSw ? 'Mteja' : 'Customer': device.customerName ?? (isSw ? 'Mteja wa kawaida' : 'Walk-in'),
                  isSw ? 'Tarehe ya mauzo' : 'Sale date': saleDate == null ? '—' : DateFormat('dd MMM yyyy').format(saleDate.toLocal()),
                  isSw ? 'Namba ya purchase' : 'Purchase number': device.purchaseNo ?? '—',
                  'Supplier': device.supplierName ?? '—',
                }.entries)
                  Padding(padding: const EdgeInsets.symmetric(vertical: 6), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(entry.key, style: TextStyle(color: _textMuted, fontSize: 12)),
                    Text(entry.value, style: TextStyle(color: _textColor, fontWeight: FontWeight.w600)),
                  ])),
                const SizedBox(height: 20),
                if (device.saleId != null && (_owner?.role == 'business_owner' || _hasPermission('view_sales') || _hasPermission('manage_sales')))
                  SizedBox(width: double.infinity, child: FilledButton.icon(
                    onPressed: () => Navigator.pop(sheetContext, true),
                    icon: const Icon(Icons.receipt_long),
                    label: Text(isSw ? 'Angalia mauzo' : 'View sale'),
                  )),
              ],
            ),
          ),
        ),
      ),
    );
    if (viewSale == true && mounted && device.saleId != null) {
      await Navigator.push(context, MaterialPageRoute(builder: (_) => TransactionDetailsPage(saleId: device.saleId!)));
    }
  }

  // Open QR Scanner Dialog
  Future<void> _openQRScanner() async {
    final scannedBarcode = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (context) => const BarcodeScannerPage()),
    );

    if (scannedBarcode != null && scannedBarcode.isNotEmpty) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
        content: Text('Looking up scanned code...'),
        duration: Duration(seconds: 30),
      ));
      var refreshed = false;
      final dbHelper = DatabaseHelper();
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      Map<String, dynamic> match = {};
      for (var attempt = 0; attempt < 2; attempt++) {
        if (attempt == 1) {
          refreshed = await _refreshCatalog();
          if (!mounted) return;
        }
        for (final catalogItem in _catalogItems.where(_isItemSerialized)) {
          final productId = int.tryParse(catalogItem['productId']?.toString() ?? '');
          if (productId == null) continue;
          // Wait for an ongoing preload and refresh again on a cache miss.
          await _ensureProductSerialsLoaded(productId, branchId: branchId);
          final devices = await _ensureProductSerialsLoaded(productId, branchId: branchId, forceRefresh: attempt == 1);
          if (!mounted) return;
          final identifier = scannedDeviceIdentifier(devices, scannedBarcode, branchId: branchId);
          if (identifier != null && (attempt == 1 || _availableStock(catalogItem) > 0)) {
            ScaffoldMessenger.of(context).hideCurrentSnackBar();
            await _addItemToCart(catalogItem, preselectedSerial: identifier);
            _showScannedProduct(catalogItem, identifier);
            return;
          }
          if (attempt == 1) {
            final result = await ProductApiService.fetchProductSerials(
              productId,
              branchId: branchId,
              status: 'sold',
              search: scannedBarcode.trim(),
            );
            if (!mounted) return;
            if (result.isSuccess && result.data != null) {
              final sold = soldDeviceForScan(
                result.data!['serials'] as List<ProductSerialItem>? ?? const [],
                scannedBarcode,
                branchId: branchId,
              );
              if (sold != null) {
                ScaffoldMessenger.of(context).hideCurrentSnackBar();
                await _showSoldDeviceDetails(catalogItem, sold);
                return;
              }
            }
          }
        }
        final rawItems = await dbHelper.getInventoryItems(branchId: branchId);
        match = rawItems.firstWhere((item) => scannedProductCode(item, scannedBarcode), orElse: () => {});
        if (match.isNotEmpty && (attempt == 1 || match['is_service'] == true || match['is_service'] == 1 || (num.tryParse(match['stock']?.toString() ?? '') ?? 0) > 0)) break;
      }
      if (!mounted) return;
      ScaffoldMessenger.of(context).hideCurrentSnackBar();
      if (match.isNotEmpty) {
        if (!mounted) return;
        final product = <String, dynamic>{
          ...SaleUnits.metadata(match),
          'productId': match['id'],
          'productLocalId': match['local_id'],
          'name': match['name'],
          'price': match['price'] ?? match['sell_price'] ?? 0,
          'stock': match['stock'],
          'unit': match['unit'] ?? 'Pcs',
          'isService': match['is_service'],
          'track_serials':
              match['track_serials'] == 1 ||
              match['track_serials'] == true ||
              match['track_serials']?.toString() == '1',
          'image': match['image'],
        };
        await _addItemToCart(product);
        _showScannedProduct(product, scannedBarcode);
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                refreshed
                    ? 'No in-stock product found in this branch for: "$scannedBarcode"'
                    : 'Could not verify "$scannedBarcode". Check your connection and retry.',
              ),
              backgroundColor: Colors.orangeAccent,
              behavior: SnackBarBehavior.floating,
            ),
          );
        }
      }
    }
  }

  Future<void> _editBillingItem(int index) async {
    if (index < 0 || index >= _billingItems.length) return;
    final current = _billingItems[index];
    final existingSerials = current['serial_numbers'];
    final source = _catalogItems.firstWhere(
      (row) => SaleUnits.sameProduct(row, current),
      orElse: () => current,
    );
    final updated = await selectSaleUnit(
      context,
      source,
      availableStock: _availableStock(current, excluding: index),
      initial: current,
    );
    if (!mounted || updated == null) return;
    if (existingSerials != null) {
      updated['serial_numbers'] = existingSerials;
    }
    setState(() => _billingItems[index] = updated);
  }

  Future<void> _openSerialSelectorForCartItem(int index) async {
    if (index < 0 || index >= _billingItems.length) return;
    final item = _billingItems[index];
    final productId = (item['productId'] as num?)?.toInt();
    if (productId == null || productId <= 0) return;

    final requiredQty = (item['quantity'] as num?)?.round() ?? 1;
    final initialSelected =
        (item['serial_numbers'] as List?)
            ?.map((e) => e.toString().trim())
            .where((e) => e.isNotEmpty)
            .toList() ??
        <String>[];

    List<ProductSerialItem> availableSerials =
        await _ensureProductSerialsLoaded(productId);
    if (!mounted) return;

    final selected = List<String>.from(initialSelected);
    final textController = TextEditingController();
    String? verificationMessage;
    bool? verificationPositive;
    bool isRefreshing = false;

    final result = await showModalBottomSheet<List<String>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: _cardColor,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (sheetCtx) {
        return StatefulBuilder(
          builder: (ctx, setModalState) {
            final query = textController.text.trim().toLowerCase();
            final filteredSerials =
                query.isEmpty
                    ? availableSerials
                    : availableSerials.where((s) {
                      return s.primaryIdentifier.toLowerCase().contains(
                            query,
                          ) ||
                          s.identifiers.any(
                            (id) => id.toLowerCase().contains(query),
                          );
                    }).toList();

            bool isStockMatch(String rawVal) {
              final target = rawVal.trim().toLowerCase();
              if (target.isEmpty) return false;
              return availableSerials.any(
                (s) =>
                    s.primaryIdentifier.toLowerCase() == target ||
                    s.identifiers.any((id) => id.toLowerCase() == target),
              );
            }

            String canonicalSerialValue(String rawVal) {
              final target = rawVal.trim().toLowerCase();
              for (final s in availableSerials) {
                for (final id in s.identifiers) {
                  if (id.toLowerCase() == target) return id;
                }
                if (s.primaryIdentifier.toLowerCase() == target) {
                  return s.primaryIdentifier;
                }
              }
              return rawVal.trim();
            }

            void verifyAndAddInput(String rawInput) {
              final val = rawInput.trim();
              if (val.isEmpty) return;
              final existsInStock = isStockMatch(val);
              if (!existsInStock) {
                setModalState(() {
                  verificationPositive = false;
                  verificationMessage =
                      '✗ IMEI/Serial "$val" is not in stock for "${item['name']}"!';
                });
                return;
              }
              final canonical = canonicalSerialValue(val);
              final alreadySelected = selected.any(
                (s) => s.toLowerCase() == canonical.toLowerCase(),
              );
              setModalState(() {
                verificationPositive = true;
                if (alreadySelected) {
                  verificationMessage =
                      '✓ IMEI/Serial "$canonical" is in stock and already selected.';
                } else {
                  selected.add(canonical);
                  textController.clear();
                  verificationMessage =
                      '✓ IMEI/Serial "$canonical" is in stock and has been added!';
                }
              });
            }

            return Padding(
              padding: EdgeInsets.only(
                left: 18,
                right: 18,
                top: 16,
                bottom: MediaQuery.of(ctx).viewInsets.bottom + 18,
              ),
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.of(ctx).size.height * 0.82,
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(
                          Icons.qr_code_2_rounded,
                          color: Color(0xFF10B981),
                          size: 22,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                item['name']?.toString() ?? 'Product',
                                style: TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.w800,
                                  color: _textColor,
                                ),
                              ),
                              Text(
                                'Verify or select IMEI / Serial (${selected.length} / $requiredQty required)',
                                style: TextStyle(
                                  fontSize: 11.5,
                                  color:
                                      selected.length == requiredQty
                                          ? const Color(0xFF10B981)
                                          : const Color(0xFFF59E0B),
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          tooltip: 'Refresh Serials',
                          onPressed:
                              isRefreshing
                                  ? null
                                  : () async {
                                    setModalState(() => isRefreshing = true);
                                    availableSerials =
                                        await _ensureProductSerialsLoaded(
                                          productId,
                                          forceRefresh: true,
                                        );
                                    setModalState(() => isRefreshing = false);
                                  },
                          icon:
                              isRefreshing
                                  ? const SizedBox(
                                    width: 16,
                                    height: 16,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                    ),
                                  )
                                  : Icon(
                                    Icons.refresh,
                                    size: 18,
                                    color: _textMuted,
                                  ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),

                    // Search / Verify Input + Scan button
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: textController,
                            style: TextStyle(fontSize: 13, color: _textColor),
                            onChanged: (v) {
                              final trimmed = v.trim();
                              setModalState(() {
                                if (trimmed.isEmpty) {
                                  verificationMessage = null;
                                  verificationPositive = null;
                                } else if (isStockMatch(trimmed)) {
                                  verificationPositive = true;
                                  verificationMessage =
                                      '✓ IMEI/Serial "$trimmed" is in stock for this product!';
                                } else if (trimmed.length >= 4) {
                                  final partialCount = filteredSerials.length;
                                  if (partialCount > 0) {
                                    verificationPositive = true;
                                    verificationMessage =
                                        'Matches $partialCount IMEI/Serial number(s) in stock.';
                                  } else {
                                    verificationPositive = false;
                                    verificationMessage =
                                        '✗ No IMEI/Serial matching "$trimmed" was found in stock!';
                                  }
                                }
                              });
                            },
                            onSubmitted: verifyAndAddInput,
                            decoration: InputDecoration(
                              hintText:
                                  'Enter or scan an IMEI / Serial to verify...',
                              hintStyle: TextStyle(
                                fontSize: 12,
                                color: _textMuted,
                              ),
                              prefixIcon: const Icon(
                                Icons.manage_search_rounded,
                                size: 18,
                                color: Color(0xFF10B981),
                              ),
                              suffixIcon:
                                  textController.text.isNotEmpty
                                      ? IconButton(
                                        icon: const Icon(Icons.check_circle),
                                        color: const Color(0xFF10B981),
                                        tooltip: 'Select this IMEI',
                                        onPressed:
                                            () => verifyAndAddInput(
                                              textController.text,
                                            ),
                                      )
                                      : null,
                              filled: true,
                              fillColor: _bgColor,
                              contentPadding: const EdgeInsets.symmetric(
                                horizontal: 12,
                                vertical: 10,
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(10),
                                borderSide: BorderSide(color: _dividerColor),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        IconButton.filledTonal(
                          onPressed: () async {
                            final scanned = await Navigator.push<String>(
                              ctx,
                              MaterialPageRoute(
                                builder: (_) => const BarcodeScannerPage(),
                              ),
                            );
                            if (scanned != null && scanned.trim().isNotEmpty) {
                              textController.text = scanned.trim();
                              verifyAndAddInput(scanned.trim());
                            }
                          },
                          icon: const Icon(Icons.qr_code_scanner, size: 19),
                          tooltip: 'Scan IMEI/Serial',
                        ),
                      ],
                    ),

                    if (verificationMessage != null) ...[
                      const SizedBox(height: 8),
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 7,
                        ),
                        decoration: BoxDecoration(
                          color:
                              verificationPositive == true
                                  ? const Color(
                                    0xFF10B981,
                                  ).withValues(alpha: 0.12)
                                  : const Color(
                                    0xFFEF4444,
                                  ).withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(
                            color:
                                verificationPositive == true
                                    ? const Color(0xFF10B981)
                                    : const Color(0xFFEF4444),
                          ),
                        ),
                        child: Text(
                          verificationMessage!,
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color:
                                verificationPositive == true
                                    ? const Color(0xFF10B981)
                                    : const Color(0xFFEF4444),
                          ),
                        ),
                      ),
                    ],

                    const SizedBox(height: 12),
                    Text(
                      'Available IMEI / Serial Numbers (${availableSerials.length}):',
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: _textMuted,
                      ),
                    ),
                    const SizedBox(height: 6),

                    Flexible(
                      child:
                          availableSerials.isEmpty
                              ? Padding(
                                padding: const EdgeInsets.symmetric(
                                  vertical: 16,
                                ),
                                child: Text(
                                  'No registered IMEI/Serial numbers are in stock for this product.',
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: _textMuted,
                                  ),
                                ),
                              )
                              : SingleChildScrollView(
                                child: Wrap(
                                  spacing: 6,
                                  runSpacing: 6,
                                  children:
                                      filteredSerials.map((serialItem) {
                                        final val =
                                            serialItem.primaryIdentifier;
                                        final labelText =
                                            serialItem.identifiers.isNotEmpty
                                                ? serialItem.identifiers.join(
                                                  ' / ',
                                                )
                                                : val;
                                        final isChosen = selected.any(
                                          (s) =>
                                              s.toLowerCase() ==
                                                  val.toLowerCase() ||
                                              serialItem.identifiers.any(
                                                (id) =>
                                                    id.toLowerCase() ==
                                                    s.toLowerCase(),
                                              ),
                                        );
                                        return FilterChip(
                                          selected: isChosen,
                                          label: Text(
                                            labelText,
                                            style: TextStyle(
                                              fontSize: 11,
                                              fontWeight: FontWeight.w700,
                                              color:
                                                  isChosen
                                                      ? const Color(0xFF10B981)
                                                      : _textColor,
                                            ),
                                          ),
                                          selectedColor: const Color(
                                            0xFF10B981,
                                          ).withValues(alpha: 0.16),
                                          checkmarkColor: const Color(
                                            0xFF10B981,
                                          ),
                                          backgroundColor: _bgColor,
                                          onSelected: (v) {
                                            setModalState(() {
                                              if (isChosen) {
                                                selected.removeWhere(
                                                  (s) =>
                                                      s.toLowerCase() ==
                                                          val.toLowerCase() ||
                                                      serialItem.identifiers.any(
                                                        (id) =>
                                                            id.toLowerCase() ==
                                                            s.toLowerCase(),
                                                      ),
                                                );
                                              } else {
                                                selected.add(val);
                                              }
                                            });
                                          },
                                        );
                                      }).toList(),
                                ),
                              ),
                    ),

                    const SizedBox(height: 14),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.end,
                      children: [
                        TextButton(
                          onPressed: () => Navigator.pop(ctx),
                          child: const Text('Ghairi'),
                        ),
                        const SizedBox(width: 8),
                        ElevatedButton.icon(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF10B981),
                            foregroundColor: Colors.white,
                          ),
                          onPressed: () => Navigator.pop(ctx, selected),
                          icon: const Icon(Icons.check, size: 16),
                          label: Text(
                            'Hifadhi (${selected.length}/$requiredQty)',
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );

    if (result != null && mounted) {
      setState(() {
        _billingItems[index]['serial_numbers'] = result;
      });
    }
  }

  Widget _buildCartItemSerialSection(int index) {
    if (index < 0 || index >= _billingItems.length) {
      return const SizedBox.shrink();
    }
    final item = _billingItems[index];
    if (!_isItemSerialized(item)) return const SizedBox.shrink();

    final requiredQty = (item['quantity'] as num?)?.round() ?? 1;
    final selectedSerials =
        (item['serial_numbers'] as List?)
            ?.map((e) => e.toString().trim())
            .where((e) => e.isNotEmpty)
            .toList() ??
        const <String>[];
    final isComplete = selectedSerials.length == requiredQty && requiredQty > 0;

    return Padding(
      padding: const EdgeInsets.only(top: 6),
      child: InkWell(
        onTap: () => _openSerialSelectorForCartItem(index),
        borderRadius: BorderRadius.circular(8),
        child: Container(
          width: double.infinity,
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
          decoration: BoxDecoration(
            color:
                isComplete
                    ? const Color(0xFF10B981).withValues(alpha: 0.08)
                    : const Color(0xFFF59E0B).withValues(alpha: 0.10),
            borderRadius: BorderRadius.circular(8),
            border: Border.all(
              color:
                  isComplete
                      ? const Color(0xFF10B981).withValues(alpha: 0.4)
                      : const Color(0xFFF59E0B).withValues(alpha: 0.5),
            ),
          ),
          child: Row(
            children: [
              Icon(
                isComplete
                    ? Icons.verified_rounded
                    : Icons.qr_code_scanner_rounded,
                size: 14,
                color:
                    isComplete
                        ? const Color(0xFF10B981)
                        : const Color(0xFFD97706),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  selectedSerials.isEmpty
                      ? 'Verify / Select IMEI or Serial ($requiredQty required)'
                      : 'IMEI (${selectedSerials.length}/$requiredQty): ${selectedSerials.join(', ')}',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color:
                        isComplete
                            ? const Color(0xFF10B981)
                            : const Color(0xFFD97706),
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              const SizedBox(width: 4),
              const Icon(
                Icons.chevron_right,
                size: 15,
                color: Color(0xFF10B981),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showQuantityDialogForCatalogItem(Map<String, dynamic> item) {
    _addItemToCart(item, chooseQuantity: true);
  }

  void _showAddDiscountDialog() {
    final controller = TextEditingController(
      text:
          _overallDiscountAmountFixed > 0
              ? _overallDiscountAmountFixed.toStringAsFixed(0)
              : '',
    );
    showDialog(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            double currentVal = double.tryParse(controller.text) ?? 0.0;
            double pct = _subtotal > 0 ? (currentVal / _subtotal) * 100 : 0.0;
            return AlertDialog(
              title: Text(AppLocalizations.of(context)!.addDiscountTsh),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(
                    controller: controller,
                    keyboardType: const TextInputType.numberWithOptions(
                      decimal: true,
                    ),
                    decoration: InputDecoration(
                      hintText: AppLocalizations.of(context)!.eg5000,
                    ),
                    onChanged: (val) {
                      setDialogState(() {});
                    },
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Sawa na ${_currencyFormatter.format(pct)}%',
                    style: const TextStyle(fontSize: 12, color: Colors.grey),
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: Text(AppLocalizations.of(context)!.cancel),
                ),
                TextButton(
                  onPressed: () {
                    setState(() {
                      _overallDiscountAmountFixed =
                          double.tryParse(controller.text) ?? 0.0;
                    });
                    Navigator.pop(context);
                  },
                  child: Text(AppLocalizations.of(context)!.apply),
                ),
              ],
            );
          },
        );
      },
    );
  }

  void _showAddTaxDialog() {
    final controller = TextEditingController(text: _taxPercent.toString());
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: Text(AppLocalizations.of(context)!.addTaxPercent),
          content: TextField(
            controller: controller,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context)!.eg18,
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: Text(AppLocalizations.of(context)!.cancel),
            ),
            TextButton(
              onPressed: () {
                setState(() {
                  _taxPercent = double.tryParse(controller.text) ?? 0.0;
                });
                Navigator.pop(context);
              },
              child: Text(AppLocalizations.of(context)!.apply),
            ),
          ],
        );
      },
    );
  }

  void _showAddChargesDialog() {
    final controller = TextEditingController(
      text: _additionalCharges.toString(),
    );
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: Text(AppLocalizations.of(context)!.addAdditionalChargesTsh),
          content: TextField(
            controller: controller,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context)!.eg1000,
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: Text(AppLocalizations.of(context)!.cancel),
            ),
            TextButton(
              onPressed: () {
                setState(() {
                  _additionalCharges = double.tryParse(controller.text) ?? 0.0;
                });
                Navigator.pop(context);
              },
              child: Text(AppLocalizations.of(context)!.apply),
            ),
          ],
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final isDesktop = constraints.maxWidth >= 800;

        return PopScope<bool>(
          canPop: false,
          onPopInvokedWithResult: (didPop, result) {
            if (didPop) return;
            Navigator.of(context).pop(_anySaleSaved);
          },
          child: Scaffold(
            backgroundColor: _bgColor,
            appBar: _buildPosAppBar(isDesktop),
            body: isDesktop ? _buildDesktopPosBody() : _buildMobilePosBody(),
            bottomNavigationBar: isDesktop ? null : _buildMobileBottomBar(),
          ),
        );
      },
    );
  }

  PreferredSizeWidget _buildPosAppBar(bool isDesktop) {
    if (!isDesktop) {
      return AppBar(
        title: Text(
          AppLocalizations.of(context)!.addSale,
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w700,
            color: _textColor,
          ),
        ),
        actions: [_catalogRefreshButton()],
        centerTitle: false,
        backgroundColor: _bgColor,
        elevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back_ios_new, size: 18, color: _textColor),
          onPressed: () => Navigator.pop(context, _anySaleSaved),
        ),
      );
    }

    final isDark = Theme.of(context).brightness == Brightness.dark;
    final topBarBg = isDark ? const Color(0xFF0F172A) : Colors.white;
    final topBarBorder =
        isDark ? Colors.white.withValues(alpha: 0.1) : const Color(0xFFE5E7EB);

    return PreferredSize(
      preferredSize: const Size.fromHeight(64),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        decoration: BoxDecoration(
          color: topBarBg,
          border: Border(bottom: BorderSide(color: topBarBorder, width: 1)),
        ),
        child: Row(
          children: [
            IconButton(
              icon: Icon(
                _isSidebarVisible ? Icons.menu_open : Icons.menu,
                color: _textColor,
                size: 20,
              ),
              tooltip: _isSidebarVisible ? 'Hide Sidebar' : 'Show Sidebar',
              onPressed: () {
                setState(() {
                  _isSidebarVisible = !_isSidebarVisible;
                });
              },
            ),
            IconButton(
              icon: Icon(Icons.arrow_back, color: _textColor, size: 20),
              onPressed: () => Navigator.pop(context, _anySaleSaved),
            ),
            const SizedBox(width: 4),
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(7),
                  decoration: BoxDecoration(
                    color: const Color(0xFF10B981),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(
                    Icons.shopping_cart_outlined,
                    color: Colors.white,
                    size: 18,
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  'StockFlow',
                  style: TextStyle(
                    color: _textColor,
                    fontWeight: FontWeight.w900,
                    fontSize: 18,
                  ),
                ),
                const SizedBox(width: 10),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFF10B981).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Text(
                    'POS Terminal',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF10B981),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(width: 24),
            // Search field
            Expanded(
              child: SizedBox(
                height: 40,
                child: TextField(
                  controller: _posSearchController,
                  onChanged: (val) {
                    setState(() {
                      _posSearchQuery = val;
                      _applyCatalogFilter();
                    });
                  },
                  style: TextStyle(fontSize: 13, color: _textColor),
                  decoration: InputDecoration(
                    hintText: 'Search products, categories, barcode...',
                    hintStyle: TextStyle(
                      fontSize: 12,
                      color: _textMuted.withValues(alpha: 0.7),
                    ),
                    prefixIcon: Icon(Icons.search, color: _textMuted, size: 18),
                    suffixIcon: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        if (_posSearchQuery.isNotEmpty)
                          IconButton(
                            icon: Icon(
                              Icons.clear,
                              size: 16,
                              color: _textMuted,
                            ),
                            onPressed: () {
                              _posSearchController.clear();
                              setState(() {
                                _posSearchQuery = '';
                                _applyCatalogFilter();
                              });
                            },
                          ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 6,
                            vertical: 3,
                          ),
                          margin: const EdgeInsets.only(right: 8),
                          decoration: BoxDecoration(
                            color: _bgColor,
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(
                              color: _dividerColor.withValues(alpha: 0.3),
                            ),
                          ),
                          child: Text(
                            'Ctrl + K',
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                              color: _textMuted,
                            ),
                          ),
                        ),
                      ],
                    ),
                    filled: true,
                    fillColor:
                        isDark
                            ? const Color(0xFF1E293B)
                            : const Color(0xFFF3F4F6),
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 0,
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                      borderSide: BorderSide.none,
                    ),
                  ),
                ),
              ),
            ),
            const SizedBox(width: 16),
            // Right Header Action Buttons
            Row(
              children: [
                OutlinedButton.icon(
                  onPressed: _openQRScanner,
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 10,
                    ),
                    side: BorderSide(
                      color: _dividerColor.withValues(alpha: 0.4),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                  icon: Icon(
                    Icons.qr_code_scanner,
                    size: 16,
                    color: _textColor,
                  ),
                  label: Text(
                    'Scan Barcode',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: _textColor,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                OutlinedButton.icon(
                  onPressed: _openItemSelector,
                  style: OutlinedButton.styleFrom(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 10,
                    ),
                    side: BorderSide(
                      color: _dividerColor.withValues(alpha: 0.4),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(8),
                    ),
                  ),
                  icon: Icon(Icons.add, size: 16, color: _textColor),
                  label: Text(
                    '+ Add Custom Item',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: _textColor,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                // Notification Bell with Badge
                Stack(
                  children: [
                    IconButton(
                      icon: Icon(
                        Icons.notifications_none,
                        color: _textColor,
                        size: 20,
                      ),
                      onPressed: () {},
                    ),
                    Positioned(
                      right: 6,
                      top: 6,
                      child: Container(
                        padding: const EdgeInsets.all(3),
                        decoration: const BoxDecoration(
                          color: Colors.redAccent,
                          shape: BoxShape.circle,
                        ),
                        child: const Text(
                          '3',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 8,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(width: 8),
                // User Chip
                PopupMenuButton<String>(
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color:
                          isDark
                              ? const Color(0xFF1E293B)
                              : const Color(0xFFF3F4F6),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Row(
                      children: [
                        CircleAvatar(
                          radius: 14,
                          backgroundColor: const Color(0xFF10B981),
                          child: Text(
                            _cashierInitials,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              _cashierName,
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.bold,
                                color: _textColor,
                              ),
                            ),
                            Text(
                              _selectedCustomer == null
                                  ? 'Walk-in Customer'
                                  : (_selectedCustomer!.name),
                              style: TextStyle(
                                fontSize: 9.5,
                                color: _textMuted,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(width: 4),
                        Icon(
                          Icons.keyboard_arrow_down,
                          size: 16,
                          color: _textMuted,
                        ),
                      ],
                    ),
                  ),
                  itemBuilder:
                      (context) => [
                        PopupMenuItem(
                          child: Text('Cashier: $_cashierName'),
                          onTap: () {},
                        ),
                        PopupMenuItem(
                          child: Text('Branch: $_branchName'),
                          onTap: () {},
                        ),
                      ],
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDesktopPosBody() {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // =========================
        // SIDEBAR
        // =========================
        if (_isSidebarVisible)
          DesktopSidebar(
            currentIndex: 1,
            onTabSelected: (index) {
              if (index == 1) return;
              Navigator.pushReplacement(
                context,
                PageRouteBuilder(
                  pageBuilder:
                      (context, anim1, anim2) =>
                          DashboardPage(initialIndex: index),
                  transitionDuration: Duration.zero,
                ),
              );
            },
            ownerName: _cashierName,
            businessType: 'pos',
            hasPermission: _hasPermission,
          ),

        // =========================
        // MAIN POS CONTENT
        // =========================
        Expanded(
          child: Padding(
            padding: const EdgeInsets.all(16.0),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // ==========================================================
                // LEFT CATALOG COLUMN - 65%
                // ==========================================================
                Expanded(
                  flex: 65,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // =========================
                      // TOP HEADER
                      // =========================
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: const Color(
                                0xFF10B981,
                              ).withValues(alpha: 0.12),
                              shape: BoxShape.circle,
                            ),
                            child: const Icon(
                              Icons.add_shopping_cart,
                              color: Color(0xFF10B981),
                              size: 22,
                            ),
                          ),

                          const SizedBox(width: 12),

                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Add Sale',
                                style: TextStyle(
                                  fontSize: 20,
                                  fontWeight: FontWeight.w900,
                                  color: _textColor,
                                ),
                              ),
                              Text(
                                'Select products to add to cart',
                                style: TextStyle(
                                  fontSize: 12,
                                  color: _textMuted,
                                ),
                              ),
                            ],
                          ),
                          const Spacer(),
                          _catalogRefreshButton(),
                        ],
                      ),

                      const SizedBox(height: 16),

                      // =========================
                      // CATEGORY FILTERS
                      // =========================
                      _buildCategoryFilterPills(),

                      const SizedBox(height: 14),

                      // =========================
                      // PRODUCT GRID
                      // =========================
                      Expanded(
                        child:
                            _isLoadingCatalog
                                ? const Center(
                                  child: CircularProgressIndicator(
                                    color: Color(0xFF10B981),
                                  ),
                                )
                                : _buildCatalogGrid(),
                      ),
                    ],
                  ),
                ),

                const SizedBox(width: 16),

                // ==========================================================
                // RIGHT CART COLUMN - 35%
                // ==========================================================
                Expanded(
                  flex: 35,
                  child: Container(
                    padding: const EdgeInsets.all(16.0),
                    decoration: BoxDecoration(
                      color: _cardColor,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: _dividerColor.withValues(alpha: 0.2),
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.03),
                          blurRadius: 12,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),

                    child:
                        _showInvoiceSidebar && _lastInvoiceSaleData != null
                            ? _buildDesktopInvoiceSidebar()
                            : Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                // =========================
                                // CUSTOMER HEADER
                                // =========================
                                _buildDesktopCartTopHeader(),

                                const SizedBox(height: 14),

                                // =========================
                                // CART TITLE + CLEAR CART
                                // =========================
                                Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text(
                                      'Cart Items (${_billingItems.length})',
                                      style: TextStyle(
                                        fontSize: 16,
                                        fontWeight: FontWeight.w800,
                                        color: _textColor,
                                      ),
                                    ),

                                    OutlinedButton.icon(
                                      onPressed:
                                          _billingItems.isEmpty
                                              ? null
                                              : () {
                                                setState(() {
                                                  _billingItems.clear();
                                                });
                                              },
                                      style: OutlinedButton.styleFrom(
                                        side: const BorderSide(
                                          color: Color(0xFFEF4444),
                                        ),
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 10,
                                          vertical: 6,
                                        ),
                                        shape: RoundedRectangleBorder(
                                          borderRadius: BorderRadius.circular(
                                            8,
                                          ),
                                        ),
                                      ),
                                      icon: const Icon(
                                        Icons.delete_outline,
                                        size: 14,
                                        color: Color(0xFFEF4444),
                                      ),
                                      label: const Text(
                                        'Clear Cart',
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.bold,
                                          color: Color(0xFFEF4444),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),

                                const SizedBox(height: 10),

                                // =========================
                                // CART TABLE HEADER
                                // =========================
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 8,
                                    vertical: 8,
                                  ),
                                  decoration: BoxDecoration(
                                    color: _bgColor,
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: const Row(
                                    children: [
                                      SizedBox(
                                        width: 16,
                                        child: Text(
                                          '#',
                                          style: TextStyle(
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                            color: Colors.grey,
                                          ),
                                        ),
                                      ),

                                      SizedBox(width: 6),

                                      Expanded(
                                        flex: 4,
                                        child: Text(
                                          'Item',
                                          style: TextStyle(
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                            color: Colors.grey,
                                          ),
                                        ),
                                      ),

                                      Expanded(
                                        flex: 2,
                                        child: Text(
                                          'Price',
                                          style: TextStyle(
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                            color: Colors.grey,
                                          ),
                                        ),
                                      ),

                                      Expanded(
                                        flex: 3,
                                        child: Center(
                                          child: Text(
                                            'Qty',
                                            style: TextStyle(
                                              fontSize: 10,
                                              fontWeight: FontWeight.bold,
                                              color: Colors.grey,
                                            ),
                                          ),
                                        ),
                                      ),

                                      Expanded(
                                        flex: 2,
                                        child: Text(
                                          'Total',
                                          textAlign: TextAlign.end,
                                          style: TextStyle(
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                            color: Colors.grey,
                                          ),
                                        ),
                                      ),

                                      SizedBox(
                                        width: 28,
                                        child: Center(
                                          child: Text(
                                            'Action',
                                            style: TextStyle(
                                              fontSize: 9,
                                              fontWeight: FontWeight.bold,
                                              color: Colors.grey,
                                            ),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ),

                                const SizedBox(height: 4),

                                // =========================
                                // CART ITEMS
                                // =========================
                                Expanded(
                                  child:
                                      _billingItems.isEmpty
                                          ? Center(
                                            child: Column(
                                              mainAxisAlignment:
                                                  MainAxisAlignment.center,
                                              children: [
                                                Icon(
                                                  Icons.shopping_bag_outlined,
                                                  size: 48,
                                                  color: _textMuted.withValues(
                                                    alpha: 0.3,
                                                  ),
                                                ),

                                                const SizedBox(height: 8),

                                                Text(
                                                  'Cart is empty',
                                                  style: TextStyle(
                                                    fontSize: 13,
                                                    fontWeight: FontWeight.bold,
                                                    color: _textMuted,
                                                  ),
                                                ),

                                                const SizedBox(height: 2),

                                                Text(
                                                  'Tap products from catalog to add',
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    color: _textMuted,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          )
                                          : ListView.separated(
                                            itemCount: _billingItems.length,
                                            separatorBuilder:
                                                (context, index) => Divider(
                                                  height: 1,
                                                  color: _dividerColor
                                                      .withValues(alpha: 0.15),
                                                ),
                                            itemBuilder:
                                                (context, index) =>
                                                    _buildDesktopCartItemTile(
                                                      index,
                                                    ),
                                          ),
                                ),

                                const SizedBox(height: 10),

                                // =========================
                                // DISCOUNT / TAX / CHARGES
                                // =========================
                                _buildDesktopAdjustmentsSection(),

                                const SizedBox(height: 12),

                                // =========================
                                // TOTALS
                                // =========================
                                _buildDesktopTotalsBreakdownCard(),

                                const SizedBox(height: 14),

                                // =========================
                                // BOTTOM ACTION BUTTONS
                                // =========================
                                Row(
                                  children: [
                                    // CANCEL SALE
                                    OutlinedButton.icon(
                                      onPressed: () {
                                        setState(() {
                                          _billingItems.clear();
                                        });
                                      },
                                      style: OutlinedButton.styleFrom(
                                        side: const BorderSide(
                                          color: Color(0xFFEF4444),
                                        ),
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 14,
                                          vertical: 12,
                                        ),
                                        shape: RoundedRectangleBorder(
                                          borderRadius: BorderRadius.circular(
                                            10,
                                          ),
                                        ),
                                      ),
                                      icon: const Icon(
                                        Icons.delete_outline,
                                        size: 16,
                                        color: Color(0xFFEF4444),
                                      ),
                                      label: const Text(
                                        'Cancel Sale',
                                        style: TextStyle(
                                          fontWeight: FontWeight.bold,
                                          fontSize: 12,
                                          color: Color(0xFFEF4444),
                                        ),
                                      ),
                                    ),

                                    const SizedBox(width: 8),

                                    // PROFORMA BUTTON
                                    SizedBox(
                                      height: 44,
                                      child: OutlinedButton.icon(
                                        onPressed:
                                            _isLoading
                                                ? null
                                                : () =>
                                                    _saveSale(isProforma: true),
                                        style: OutlinedButton.styleFrom(
                                          side: const BorderSide(
                                            color: Color(0xFF3B82F6),
                                          ),
                                          foregroundColor: const Color(
                                            0xFF3B82F6,
                                          ),
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 12,
                                            vertical: 12,
                                          ),
                                          shape: RoundedRectangleBorder(
                                            borderRadius: BorderRadius.circular(
                                              10,
                                            ),
                                          ),
                                        ),
                                        icon: const Icon(
                                          Icons.request_quote_outlined,
                                          size: 16,
                                        ),
                                        label: const Text(
                                          'Proforma',
                                          style: TextStyle(
                                            fontWeight: FontWeight.bold,
                                            fontSize: 12,
                                          ),
                                        ),
                                      ),
                                    ),

                                    const SizedBox(width: 8),

                                    // PAY BUTTON
                                    Expanded(
                                      child: SizedBox(
                                        height: 44,
                                        child: ElevatedButton(
                                          onPressed:
                                              _isLoading ? null : _saveSale,
                                          style: ElevatedButton.styleFrom(
                                            backgroundColor: const Color(
                                              0xFF10B981,
                                            ),
                                            foregroundColor: Colors.white,
                                            elevation: 0,
                                            shape: RoundedRectangleBorder(
                                              borderRadius:
                                                  BorderRadius.circular(10),
                                            ),
                                          ),
                                          child: Row(
                                            mainAxisAlignment:
                                                MainAxisAlignment.center,
                                            children: [
                                              const Icon(
                                                Icons.credit_card_outlined,
                                                size: 18,
                                              ),

                                              const SizedBox(width: 8),

                                              Text(
                                                'Pay TSh ${_currencyFormatter.format(_grandTotal)}',
                                                style: const TextStyle(
                                                  fontSize: 13.5,
                                                  fontWeight: FontWeight.w900,
                                                ),
                                              ),

                                              const SizedBox(width: 8),

                                              const Icon(
                                                Icons.arrow_forward,
                                                size: 16,
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildDesktopInvoiceSidebar() {
    final saleData = _lastInvoiceSaleData!;
    final isProforma =
        saleData['sale_status'] == 'proforma' ||
        saleData['payment_status'] == 'proforma' ||
        saleData['is_proforma'] == true;
    final documentName = isProforma ? 'Proforma' : 'Invoice';
    final primaryColor = _invoiceAccentColor();
    final saleNo = saleData['sale_no']?.toString() ?? 'SALES';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(
              width: 38,
              height: 38,
              decoration: BoxDecoration(
                color: primaryColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                isProforma
                    ? Icons.request_quote_outlined
                    : Icons.receipt_long_outlined,
                color: primaryColor,
                size: 20,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    '$documentName Preview',
                    style: TextStyle(
                      color: _textColor,
                      fontSize: 16,
                      fontWeight: FontWeight.w900,
                    ),
                  ),
                  Text(
                    '#$saleNo',
                    style: TextStyle(
                      color: _textMuted,
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            IconButton(
              tooltip: 'Back to cart',
              onPressed: () {
                setState(() {
                  _showInvoiceSidebar = false;
                });
              },
              icon: Icon(Icons.close, color: _textMuted, size: 20),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: Container(
                height: 34,
                decoration: BoxDecoration(
                  color: _bgColor,
                  borderRadius: BorderRadius.circular(9),
                  border: Border.all(
                    color: _dividerColor.withValues(alpha: 0.25),
                  ),
                ),
                child: Row(
                  children: [
                    _buildInvoiceFormatButton(
                      label: 'A4',
                      icon: Icons.description_outlined,
                      selected: !_invoiceSidebarThermal,
                      primaryColor: primaryColor,
                      onTap: () {
                        if (_invoiceSidebarThermal) {
                          setState(() => _invoiceSidebarThermal = false);
                        }
                      },
                    ),
                    _buildInvoiceFormatButton(
                      label: '80mm',
                      icon: Icons.receipt_long_outlined,
                      selected: _invoiceSidebarThermal,
                      primaryColor: primaryColor,
                      onTap: () {
                        if (!_invoiceSidebarThermal) {
                          setState(() => _invoiceSidebarThermal = true);
                        }
                      },
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 8),
            IconButton.filledTonal(
              tooltip: 'Bluetooth print',
              onPressed: _printInvoiceFromSidebar,
              icon: const Icon(Icons.bluetooth_connected, size: 18),
            ),
            const SizedBox(width: 4),
            IconButton.filledTonal(
              tooltip: 'Open full preview',
              onPressed: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder:
                        (context) => InvoicePreviewPage(
                          saleData: saleData,
                          customerName: _lastInvoiceCustomerName,
                          businessName: _lastInvoiceBusinessName,
                          invoiceSettings: _lastInvoiceSettings,
                        ),
                  ),
                );
              },
              icon: const Icon(Icons.open_in_full, size: 17),
            ),
          ],
        ),
        const SizedBox(height: 12),
        Expanded(
          child: ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: PdfPreview(
              key: ValueKey('sidebar-$saleNo-$_invoiceSidebarThermal'),
              build:
                  (format) => InvoicePdfGenerator.generateInvoicePdf(
                    saleData: saleData,
                    customerName: _lastInvoiceCustomerName,
                    businessName: _lastInvoiceBusinessName,
                    invoiceSettings: _lastInvoiceSettings,
                    isThermal: _invoiceSidebarThermal,
                  ),
              initialPageFormat:
                  _invoiceSidebarThermal
                      ? PdfPageFormat.roll80
                      : PdfPageFormat.a4,
              maxPageWidth: _invoiceSidebarThermal ? 320 : 520,
              scrollViewDecoration: BoxDecoration(color: _bgColor),
              padding: const EdgeInsets.all(10),
              canChangeOrientation: false,
              canChangePageFormat: false,
              canDebug: false,
              pdfFileName:
                  '${_invoiceSidebarThermal ? (isProforma ? 'Proforma' : 'Receipt') : documentName}_$saleNo.pdf',
              loadingWidget: const Center(
                child: CircularProgressIndicator(color: Color(0xFF10B981)),
              ),
            ),
          ),
        ),
        const SizedBox(height: 12),
        SizedBox(
          width: double.infinity,
          height: 44,
          child: ElevatedButton.icon(
            onPressed: () {
              setState(() {
                _showInvoiceSidebar = false;
              });
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF10B981),
              foregroundColor: Colors.white,
              elevation: 0,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            icon: const Icon(Icons.add_shopping_cart_rounded, size: 18),
            label: const Text(
              'New Sale',
              style: TextStyle(fontWeight: FontWeight.w900),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildInvoiceFormatButton({
    required String label,
    required IconData icon,
    required bool selected,
    required Color primaryColor,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(8),
        child: Container(
          height: double.infinity,
          decoration: BoxDecoration(
            color: selected ? primaryColor : Colors.transparent,
            borderRadius: BorderRadius.circular(8),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 14, color: selected ? Colors.white : _textMuted),
              const SizedBox(width: 5),
              Text(
                label,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: selected ? Colors.white : _textColor,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Color _invoiceAccentColor() {
    final raw = _lastInvoiceSettings['invoice_color']?.toString() ?? '#10B981';
    try {
      return Color(int.parse(raw.replaceAll('#', '0xFF')));
    } catch (_) {
      return const Color(0xFF10B981);
    }
  }

  Future<void> _printInvoiceFromSidebar() async {
    final saleData = _lastInvoiceSaleData;
    if (saleData == null) return;

    final printed = await InvoiceBluetoothPrinter.printReceipt(
      saleData: saleData,
      customerName: _lastInvoiceCustomerName,
      businessName: _lastInvoiceBusinessName,
    );
    if (!mounted) return;
    if (printed) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Printed successfully!'),
          backgroundColor: Color(0xFF10B981),
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Bluetooth printer disconnected. Opening settings...'),
        behavior: SnackBarBehavior.floating,
      ),
    );
    Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const PrinterSettingsPage()),
    );
  }

  Widget _buildCategoryFilterPills() {
    final categoriesSet = <String>{};
    for (var item in _catalogItems) {
      final cat = item['category']?.toString().trim();
      if (cat != null &&
          cat.isNotEmpty &&
          cat.toLowerCase() != 'uncategorized') {
        categoriesSet.add(cat);
      }
    }
    final sortedCategories =
        categoriesSet.toList()
          ..sort((a, b) => a.toLowerCase().compareTo(b.toLowerCase()));

    final allCategories = <String>['All', ...sortedCategories];

    return Row(
      children: [
        // Category Pills (Horizontal List)
        Expanded(
          child: SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children:
                  allCategories.map((cat) {
                    final isAll = cat == 'All' || cat == 'all';
                    final filterKey = isAll ? 'all' : cat;
                    final isSelected =
                        _posFilterCategory.toLowerCase() ==
                        filterKey.toLowerCase();

                    return Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(
                          cat,
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight:
                                isSelected ? FontWeight.bold : FontWeight.w500,
                            color: isSelected ? Colors.white : _textColor,
                          ),
                        ),
                        selected: isSelected,
                        selectedColor: const Color(0xFF10B981),
                        backgroundColor: _bgColor,
                        showCheckmark: false,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 8,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(20),
                          side: BorderSide(
                            color:
                                isSelected
                                    ? const Color(0xFF10B981)
                                    : _dividerColor.withValues(alpha: 0.3),
                          ),
                        ),
                        onSelected: (selected) {
                          if (selected) {
                            setState(() {
                              _posFilterCategory = filterKey;
                              _applyCatalogFilter();
                            });
                          }
                        },
                      ),
                    );
                  }).toList(),
            ),
          ),
        ),
        const SizedBox(width: 12),

        // Layout Toggle & Sort Controls
        Row(
          children: [
            Container(
              decoration: BoxDecoration(
                color: _bgColor,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: _dividerColor.withValues(alpha: 0.3)),
              ),
              child: Row(
                children: [
                  IconButton(
                    icon: Icon(
                      Icons.grid_view,
                      size: 16,
                      color: _isGridView ? const Color(0xFF10B981) : _textMuted,
                    ),
                    padding: const EdgeInsets.all(6),
                    constraints: const BoxConstraints(),
                    onPressed: () => setState(() => _isGridView = true),
                  ),
                  IconButton(
                    icon: Icon(
                      Icons.format_list_bulleted,
                      size: 16,
                      color:
                          !_isGridView ? const Color(0xFF10B981) : _textMuted,
                    ),
                    padding: const EdgeInsets.all(6),
                    constraints: const BoxConstraints(),
                    onPressed: () => setState(() => _isGridView = false),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: _bgColor,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: _dividerColor.withValues(alpha: 0.3)),
              ),
              child: DropdownButtonHideUnderline(
                child: DropdownButton<String>(
                  value: _sortOption,
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: _textColor,
                  ),
                  icon: Icon(
                    Icons.keyboard_arrow_down,
                    size: 16,
                    color: _textMuted,
                  ),
                  items: const [
                    DropdownMenuItem(
                      value: 'Name A-Z',
                      child: Text('Sort: Name A-Z'),
                    ),
                    DropdownMenuItem(
                      value: 'Price Low-High',
                      child: Text('Sort: Price Low-High'),
                    ),
                    DropdownMenuItem(
                      value: 'Price High-Low',
                      child: Text('Sort: Price High-Low'),
                    ),
                  ],
                  onChanged: (val) {
                    if (val != null) {
                      setState(() {
                        _sortOption = val;
                        if (val == 'Name A-Z') {
                          _filteredCatalogItems.sort(
                            (a, b) => a['name'].toString().compareTo(
                              b['name'].toString(),
                            ),
                          );
                        } else if (val == 'Price Low-High') {
                          _filteredCatalogItems.sort(
                            (a, b) => (a['price'] as num).compareTo(
                              b['price'] as num,
                            ),
                          );
                        } else if (val == 'Price High-Low') {
                          _filteredCatalogItems.sort(
                            (a, b) => (b['price'] as num).compareTo(
                              a['price'] as num,
                            ),
                          );
                        }
                      });
                    }
                  },
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  void _showProductImagePreview(Map<String, dynamic> item) {
    final rawImage = item['image'];
    final hasImage = rawImage != null && rawImage.toString().trim().isNotEmpty;
    final isService = item['isService'] == true;
    final name = item['name']?.toString() ?? 'Product';

    showDialog(
      context: context,
      builder: (dialogContext) {
        final isDark = Theme.of(dialogContext).brightness == Brightness.dark;
        final dialogBg = isDark ? const Color(0xFF111827) : Colors.white;
        final previewBg =
            isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC);
        final titleColor = isDark ? Colors.white : const Color(0xFF111827);
        final mutedColor = isDark ? Colors.white70 : const Color(0xFF64748B);

        return Dialog(
          backgroundColor: dialogBg,
          insetPadding: const EdgeInsets.all(24),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          child: SizedBox(
            width: 560,
            height: 620,
            child: Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(18, 14, 10, 10),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              name,
                              style: TextStyle(
                                color: titleColor,
                                fontSize: 16,
                                fontWeight: FontWeight.w800,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            Text(
                              hasImage
                                  ? 'Scroll or pinch to zoom'
                                  : 'No product image available',
                              style: TextStyle(
                                color: mutedColor,
                                fontSize: 11,
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        icon: Icon(Icons.close, color: mutedColor, size: 20),
                        onPressed: () => Navigator.pop(dialogContext),
                      ),
                    ],
                  ),
                ),
                Divider(height: 1, color: mutedColor.withValues(alpha: 0.18)),
                Expanded(
                  child: Container(
                    width: double.infinity,
                    color: previewBg,
                    child:
                        hasImage
                            ? InteractiveViewer(
                              minScale: 0.8,
                              maxScale: 5,
                              child: Center(
                                child: Image(
                                  image: ImageHelper.getProductImage(
                                    rawImage,
                                    targetWidth: 900,
                                    targetHeight: 900,
                                  ),
                                  fit: BoxFit.contain,
                                  errorBuilder:
                                      (context, error, stackTrace) => Icon(
                                        isService
                                            ? Icons.build_circle_outlined
                                            : Icons.inventory_2_outlined,
                                        size: 82,
                                        color: mutedColor.withValues(
                                          alpha: 0.45,
                                        ),
                                      ),
                                ),
                              ),
                            )
                            : Center(
                              child: Icon(
                                isService
                                    ? Icons.build_circle_outlined
                                    : Icons.inventory_2_outlined,
                                size: 82,
                                color: mutedColor.withValues(alpha: 0.45),
                              ),
                            ),
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildCatalogGrid() {
    if (_filteredCatalogItems.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.inventory_2_outlined,
              size: 48,
              color: _textMuted.withValues(alpha: 0.4),
            ),
            const SizedBox(height: 8),
            Text(
              'No products found matching criteria.',
              style: TextStyle(color: _textMuted, fontSize: 13),
            ),
          ],
        ),
      );
    }

    return GridView.builder(
      gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
        maxCrossAxisExtent: 210,
        childAspectRatio: 0.62,
        crossAxisSpacing: 14,
        mainAxisSpacing: 14,
      ),
      itemCount: _filteredCatalogItems.length,
      itemBuilder: (context, index) {
        final item = _filteredCatalogItems[index];
        final isService = item['isService'] == true;
        final displayUnit = SaleUnits.options(item).first;
        final price = displayUnit.price ?? (item['price'] as num).toDouble();
        final priceUnit =
            displayUnit.price == null ? item['unit'] : displayUnit.name;
        final stock = (item['stock'] as num).toDouble();
        final name = item['name'].toString();
        final sku = item['sku']?.toString() ?? 'SKU-001';
        final rawImage = item['image'];
        final hasImage =
            rawImage != null && rawImage.toString().trim().isNotEmpty;
        final unitStr = item['unit'] ?? 'PC';

        final cartQty = SaleUnits.reserved(_billingItems, item);
        final effectiveStock = isService ? 999.0 : (stock - cartQty);

        String stockText = 'In Stock: ${_quantityFormatter.format(effectiveStock)} $unitStr';
        Color stockColor = const Color(0xFF10B981); // Green

        if (isService) {
          stockText = 'In Stock: Unlimited';
          stockColor = const Color(0xFF3B82F6);
        } else if (effectiveStock <= 0) {
          stockText = 'Out of Stock';
          stockColor = const Color(0xFFEF4444); // Red
        } else if (effectiveStock <= 5) {
          stockText = 'In Stock: ${_quantityFormatter.format(effectiveStock)} $unitStr';
          stockColor = const Color(0xFFF59E0B); // Warning Orange
        }

        final isSelectedInCart = cartQty > 0;

        return InkWell(
          onTap: () => _addItemToCart(item),
          onLongPress: () => _showQuantityDialogForCatalogItem(item),
          borderRadius: BorderRadius.circular(14),
          child: Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: _cardColor,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color:
                    isSelectedInCart
                        ? const Color(0xFF10B981)
                        : _dividerColor.withValues(alpha: 0.25),
                width: isSelectedInCart ? 1.5 : 1,
              ),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.02),
                  blurRadius: 6,
                  offset: const Offset(0, 2),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Product Image Container (Centered, crisp contain)
                Expanded(
                  child: MouseRegion(
                    cursor:
                        hasImage
                            ? SystemMouseCursors.zoomIn
                            : SystemMouseCursors.basic,
                    child: GestureDetector(
                      behavior: HitTestBehavior.opaque,
                      onTap:
                          hasImage
                              ? () => _showProductImagePreview(item)
                              : null,
                      child: Stack(
                        children: [
                          Center(
                            child: Padding(
                              padding: const EdgeInsets.all(4),
                              child:
                                  hasImage
                                      ? Image(
                                        image: ImageHelper.getProductImage(
                                          rawImage,
                                          targetWidth: 220,
                                          targetHeight: 220,
                                        ),
                                        fit: BoxFit.contain,
                                        errorBuilder:
                                            (
                                              context,
                                              error,
                                              stackTrace,
                                            ) => Icon(
                                              isService
                                                  ? Icons.build_circle_outlined
                                                  : Icons.inventory_2_outlined,
                                              size: 64,
                                              color: _textMuted.withValues(
                                                alpha: 0.35,
                                              ),
                                            ),
                                      )
                                      : Icon(
                                        isService
                                            ? Icons.build_circle_outlined
                                            : Icons.inventory_2_outlined,
                                        size: 64,
                                        color: _textMuted.withValues(
                                          alpha: 0.35,
                                        ),
                                      ),
                            ),
                          ),
                          if (hasImage)
                            Positioned(
                              top: 0,
                              right: 0,
                              child: Container(
                                width: 24,
                                height: 24,
                                decoration: BoxDecoration(
                                  color: _cardColor.withValues(alpha: 0.92),
                                  shape: BoxShape.circle,
                                  border: Border.all(
                                    color: _dividerColor.withValues(
                                      alpha: 0.25,
                                    ),
                                  ),
                                ),
                                child: const Icon(
                                  Icons.zoom_in,
                                  size: 14,
                                  color: Color(0xFF10B981),
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 8),

                // Product Title
                Text(
                  name,
                  style: TextStyle(
                    color: _textColor,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),

                // SKU Code
                Text(
                  sku,
                  style: TextStyle(
                    color: _textMuted,
                    fontSize: 10,
                    fontWeight: FontWeight.w500,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                if (_matchedSerialForItem(item, _posSearchQuery) != null) ...[
                  const SizedBox(height: 3),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 6,
                      vertical: 2,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFF10B981).withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(5),
                      border: Border.all(
                        color: const Color(0xFF10B981).withValues(alpha: 0.4),
                      ),
                    ),
                    child: Text(
                      '✓ IMEI: ${_matchedSerialForItem(item, _posSearchQuery)}',
                      style: const TextStyle(
                        fontSize: 9.5,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF10B981),
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
                const SizedBox(height: 4),

                // Stock Indicator Dot & Text
                Row(
                  children: [
                    Container(
                      width: 6,
                      height: 6,
                      decoration: BoxDecoration(
                        color: stockColor,
                        shape: BoxShape.circle,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Text(
                      stockText,
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.bold,
                        color: stockColor,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),

                // Bottom Price & (+) Button
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Flexible(
                      child: Text(
                        'TSh ${_currencyFormatter.format(price)} /$priceUnit',
                        style: const TextStyle(
                          color: Color(0xFF10B981),
                          fontSize: 13,
                          fontWeight: FontWeight.w900,
                        ),
                      ),
                    ),
                    Container(
                      width: 28,
                      height: 28,
                      decoration: BoxDecoration(
                        color:
                            effectiveStock <= 0 && !isService
                                ? _dividerColor.withValues(alpha: 0.5)
                                : const Color(0xFF10B981),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.add,
                        color: Colors.white,
                        size: 16,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildDesktopCartTopHeader() {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: const BoxDecoration(
                  color: Color(0xFF10B981),
                  shape: BoxShape.circle,
                ),
                child: const Icon(Icons.person, color: Colors.white, size: 20),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _selectedCustomer == null
                          ? 'Cash Sale'
                          : _selectedCustomer!.name,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: _textColor,
                      ),
                    ),
                    Text(
                      _selectedCustomer == null
                          ? 'Walk-in Customer'
                          : (_selectedCustomer!.phone ?? 'Registered Customer'),
                      style: TextStyle(fontSize: 11, color: _textMuted),
                    ),
                  ],
                ),
              ),
              OutlinedButton.icon(
                onPressed: _openCustomerSelector,
                style: OutlinedButton.styleFrom(
                  side: BorderSide(color: _dividerColor.withValues(alpha: 0.4)),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 6,
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                icon: Icon(Icons.swap_horiz, size: 14, color: _textColor),
                label: Text(
                  'Change Customer',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: _textColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              // Date pill
              InkWell(
                onTap: _selectDate,
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: _cardColor,
                    borderRadius: BorderRadius.circular(6),
                    border: Border.all(
                      color: _dividerColor.withValues(alpha: 0.3),
                    ),
                  ),
                  child: Row(
                    children: [
                      Icon(
                        Icons.calendar_today_outlined,
                        size: 12,
                        color: _textMuted,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        DateFormat('dd MMM yyyy').format(_selectedDate),
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: _textColor,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 6),
              // Invoice pill
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: _cardColor,
                  borderRadius: BorderRadius.circular(6),
                  border: Border.all(
                    color: _dividerColor.withValues(alpha: 0.3),
                  ),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.description_outlined,
                      size: 12,
                      color: _textMuted,
                    ),
                    const SizedBox(width: 4),
                    Text(
                      _invoiceNumber,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: _textColor,
                      ),
                    ),
                  ],
                ),
              ),
              const Spacer(),
              // Price List Dropdown
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: _cardColor,
                  borderRadius: BorderRadius.circular(6),
                  border: Border.all(
                    color: _dividerColor.withValues(alpha: 0.3),
                  ),
                ),
                child: Row(
                  children: [
                    Text(
                      'Price List: ',
                      style: TextStyle(fontSize: 10, color: _textMuted),
                    ),
                    Text(
                      'Retail',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: _textColor,
                      ),
                    ),
                    Icon(Icons.arrow_drop_down, size: 16, color: _textColor),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildDesktopCartItemTile(int index) {
    final item = _billingItems[index];
    final qty = (item['quantity'] as num).toDouble();
    final price = (item['price'] as num).toDouble();
    final totalVal = qty * price;

    final rawImage = item['image'];
    final hasImage = rawImage != null && rawImage.toString().trim().isNotEmpty;
    final isService = item['isService'] == 1 || item['isService'] == true;
    final sku = item['sku']?.toString() ?? 'MAJI-PC';

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 2),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              // Index #
              SizedBox(
                width: 16,
                child: Text(
                  '${index + 1}',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: _textMuted,
                  ),
                ),
              ),
              const SizedBox(width: 6),

              // Thumbnail + Item Name + SKU
              Expanded(
                flex: 4,
                child: Row(
                  children: [
                    Container(
                      width: 30,
                      height: 30,
                      decoration: BoxDecoration(
                        color: _bgColor,
                        borderRadius: BorderRadius.circular(6),
                        border: Border.all(
                          color: _dividerColor.withValues(alpha: 0.2),
                        ),
                        image:
                            hasImage
                                ? DecorationImage(
                                  image: ImageHelper.getProductImage(
                                    rawImage,
                                    targetWidth: 64,
                                    targetHeight: 64,
                                  ),
                                  fit: BoxFit.cover,
                                  onError: (exception, stackTrace) {},
                                )
                                : null,
                      ),
                      child:
                          !hasImage
                              ? Icon(
                                isService
                                    ? Icons.build_circle_outlined
                                    : Icons.inventory_2_outlined,
                                size: 15,
                                color:
                                    isService
                                        ? const Color(0xFF3B82F6)
                                        : const Color(0xFF10B981),
                              )
                              : null,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Text(
                            item['name'].toString(),
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.bold,
                              color: _textColor,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          Text(
                            sku,
                            style: TextStyle(fontSize: 9.5, color: _textMuted),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),

              // Price
              Expanded(
                flex: 2,
                child: Text(
                  'TSh ${_currencyFormatter.format(price)}',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                    color: _textColor,
                  ),
                ),
              ),

              // Qty Stepper [ -  1  + ]
              Expanded(
                flex: 3,
                child: Center(
                  child: Container(
                    height: 26,
                    padding: const EdgeInsets.symmetric(horizontal: 4),
                    decoration: BoxDecoration(
                      color: _bgColor,
                      borderRadius: BorderRadius.circular(6),
                      border: Border.all(
                        color: _dividerColor.withValues(alpha: 0.3),
                      ),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        InkWell(
                          onTap: () => _updateCartItemQuantity(index, -1.0),
                          child: const Padding(
                            padding: EdgeInsets.symmetric(horizontal: 4),
                            child: Icon(
                              Icons.remove,
                              size: 12,
                              color: Colors.grey,
                            ),
                          ),
                        ),
                        InkWell(
                          onTap: () => _editBillingItem(index),
                          child: Tooltip(
                            message: 'Bonyeza kubadili kiasi, mfano 4.5',
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 6,
                                vertical: 2,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(
                                  0xFF10B981,
                                ).withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(4),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    _quantityFormatter.format(qty),
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.bold,
                                      color: _textColor,
                                    ),
                                  ),
                                  const SizedBox(width: 2),
                                  const Icon(
                                    Icons.edit,
                                    size: 9,
                                    color: Color(0xFF10B981),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                        InkWell(
                          onTap: () => _updateCartItemQuantity(index, 1.0),
                          child: const Padding(
                            padding: EdgeInsets.symmetric(horizontal: 4),
                            child: Icon(
                              Icons.add,
                              size: 12,
                              color: Color(0xFF10B981),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),

              // Total Price
              Expanded(
                flex: 2,
                child: Text(
                  'TSh ${_currencyFormatter.format(totalVal)}',
                  textAlign: TextAlign.end,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.bold,
                    color: _textColor,
                  ),
                ),
              ),

              // Action Red Trash Icon
              SizedBox(
                width: 28,
                child: IconButton(
                  padding: EdgeInsets.zero,
                  constraints: const BoxConstraints(),
                  icon: const Icon(
                    Icons.delete_outline,
                    size: 16,
                    color: Color(0xFFEF4444),
                  ),
                  onPressed: () {
                    setState(() {
                      _billingItems.removeAt(index);
                    });
                  },
                ),
              ),
            ],
          ),
          _buildCartItemSerialSection(index),
        ],
      ),
    );
  }

  Widget _buildDesktopAdjustmentsSection() {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          // % Discount
          InkWell(
            onTap: _showAddDiscountDialog,
            borderRadius: BorderRadius.circular(20),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: const Color(0xFFECFDF5),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: const Color(0xFF10B981).withValues(alpha: 0.3),
                ),
              ),
              child: Row(
                children: [
                  const Icon(Icons.percent, size: 12, color: Color(0xFF10B981)),
                  const SizedBox(width: 4),
                  Text(
                    _overallDiscountAmountFixed > 0
                        ? 'Disc: TSh ${_currencyFormatter.format(_overallDiscountAmountFixed)}'
                        : '% Discount',
                    style: const TextStyle(
                      color: Color(0xFF10B981),
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(width: 6),

          // + Tax
          InkWell(
            onTap: _showAddTaxDialog,
            borderRadius: BorderRadius.circular(20),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: const Color(0xFFEFF6FF),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: const Color(0xFF3B82F6).withValues(alpha: 0.3),
                ),
              ),
              child: Row(
                children: [
                  const Icon(Icons.add, size: 12, color: Color(0xFF3B82F6)),
                  const SizedBox(width: 4),
                  Text(
                    _taxPercent > 0 ? 'Tax: ${_taxPercent}%' : '+ Tax',
                    style: const TextStyle(
                      color: Color(0xFF3B82F6),
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(width: 6),

          // Charges
          InkWell(
            onTap: _showAddChargesDialog,
            borderRadius: BorderRadius.circular(20),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: const Color(0xFFF5F3FF),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: const Color(0xFF8B5CF6).withValues(alpha: 0.3),
                ),
              ),
              child: Row(
                children: [
                  const Icon(
                    Icons.access_time_rounded,
                    size: 12,
                    color: Color(0xFF8B5CF6),
                  ),
                  const SizedBox(width: 4),
                  Text(
                    _additionalCharges > 0
                        ? 'Charges: TSh ${_currencyFormatter.format(_additionalCharges)}'
                        : 'Charges',
                    style: const TextStyle(
                      color: Color(0xFF8B5CF6),
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(width: 6),

          // Round Off
          InkWell(
            onTap: () {
              setState(() {
                _isRoundOffEnabled = !_isRoundOffEnabled;
              });
            },
            borderRadius: BorderRadius.circular(20),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: const Color(0xFFFFF7ED),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: const Color(0xFFF59E0B).withValues(alpha: 0.3),
                ),
              ),
              child: Row(
                children: [
                  Icon(
                    _isRoundOffEnabled ? Icons.check_circle : Icons.balance,
                    size: 12,
                    color: const Color(0xFFF59E0B),
                  ),
                  const SizedBox(width: 4),
                  const Text(
                    'Round Off',
                    style: TextStyle(
                      color: Color(0xFFF59E0B),
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(width: 6),

          // Note
          InkWell(
            onTap: () {},
            borderRadius: BorderRadius.circular(20),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: _bgColor,
                borderRadius: BorderRadius.circular(20),
                border: Border.all(color: _dividerColor.withValues(alpha: 0.3)),
              ),
              child: Row(
                children: [
                  Icon(Icons.edit_note_rounded, size: 14, color: _textMuted),
                  const SizedBox(width: 4),
                  Text(
                    'Note',
                    style: TextStyle(
                      color: _textColor,
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDesktopTotalsBreakdownCard() {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
      ),
      child: Column(
        children: [
          _buildTotalRow(
            'Subtotal',
            'TSh ${_currencyFormatter.format(_subtotal)}',
          ),
          _buildTotalRow(
            'Discount',
            _overallDiscountAmountFixed > 0
                ? '- TSh ${_currencyFormatter.format(_overallDiscountAmount)}'
                : '- TSh 0',
            valueColor: const Color(0xFF10B981),
          ),
          _buildTotalRow(
            'Tax',
            _taxPercent > 0
                ? '+ TSh ${_currencyFormatter.format(_taxAmount)}'
                : '+ TSh 0',
          ),
          _buildTotalRow(
            'Charges',
            _additionalCharges > 0
                ? '+ TSh ${_currencyFormatter.format(_additionalCharges)}'
                : '+ TSh 0',
          ),
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 6),
            child: Divider(height: 1),
          ),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Grand Total',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w800,
                  color: _textColor,
                ),
              ),
              Text(
                'TSh ${_currencyFormatter.format(_grandTotal)}',
                style: const TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w900,
                  color: Color(0xFF10B981),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildMobilePosBody() {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Row: Invoice Number Dropdown & Date Selector
            Row(
              children: [
                Expanded(
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      color: _cardColor,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: _dividerColor),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Invoice Number',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.w600,
                            color: _textMuted,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              _invoiceNumber,
                              style: TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                                color: _textColor,
                              ),
                            ),
                            Icon(
                              Icons.keyboard_arrow_down,
                              size: 18,
                              color: _textMuted,
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: GestureDetector(
                    onTap: _selectDate,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 12,
                      ),
                      decoration: BoxDecoration(
                        color: _cardColor,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: _dividerColor),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Date',
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w600,
                              color: _textMuted,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                DateFormat('dd MMM yyyy').format(_selectedDate),
                                style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.w700,
                                  color: _textColor,
                                ),
                              ),
                              Icon(
                                Icons.calendar_today_outlined,
                                size: 16,
                                color: _textMuted,
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),

            // Customer Selector Card
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: _cardColor,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: _dividerColor),
              ),
              child: Row(
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: const BoxDecoration(
                      color: Color(0xFFE8F5E9),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.payments_outlined,
                      color: Color(0xFF2E7D32),
                      size: 20,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _selectedCustomer == null
                              ? 'Cash Sale'
                              : _selectedCustomer!.name,
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                            color: _textColor,
                          ),
                        ),
                        if (_selectedCustomer?.email != null ||
                            _selectedCustomer?.phone != null)
                          const SizedBox(height: 2),
                        if (_selectedCustomer?.email != null ||
                            _selectedCustomer?.phone != null)
                          Text(
                            _selectedCustomer?.email ??
                                _selectedCustomer?.phone ??
                                '',
                            style: TextStyle(fontSize: 11, color: _textMuted),
                          ),
                      ],
                    ),
                  ),
                  TextButton.icon(
                    onPressed: _openCustomerSelector,
                    style: TextButton.styleFrom(
                      backgroundColor: const Color(0xFFE8F5E9),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 8,
                      ),
                    ),
                    icon: const Icon(
                      Icons.sync,
                      size: 14,
                      color: Color(0xFF2E7D32),
                    ),
                    label: const Text(
                      'Change',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF2E7D32),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Payment Status Selector
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
              decoration: BoxDecoration(
                color: _cardColor,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: _dividerColor),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'Payment Status',
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: _textColor,
                    ),
                  ),
                  DropdownButton<String>(
                    value: _paymentStatus,
                    underline: const SizedBox(),
                    dropdownColor: _cardColor,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: _textColor,
                    ),
                    items: [
                      DropdownMenuItem(
                        value: 'paid',
                        child: Text(AppLocalizations.of(context)!.paidStatus),
                      ),
                      DropdownMenuItem(
                        value: 'unpaid',
                        child: Text(AppLocalizations.of(context)!.unpaidStatus),
                      ),
                    ],
                    onChanged: (val) {
                      if (val != null) {
                        setState(() => _paymentStatus = val);
                      }
                    },
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Add Items Button and QR scan Button
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: _openItemSelector,
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF10B981)),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                    icon: const Icon(
                      Icons.add_circle_outline,
                      color: Color(0xFF10B981),
                      size: 18,
                    ),
                    label: const Text(
                      'Add Items',
                      style: TextStyle(
                        color: Color(0xFF10B981),
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                InkWell(
                  onTap: _openQRScanner,
                  borderRadius: BorderRadius.circular(12),
                  child: Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(
                      border: Border.all(
                        color: const Color(0xFF10B981).withValues(alpha: 0.3),
                      ),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: const Icon(
                      Icons.qr_code_scanner,
                      color: Color(0xFF10B981),
                      size: 20,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 24),

            // Billing Items Container
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: _cardColor,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: _dividerColor),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Billing Items (${_billingItems.length})',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w800,
                          color: _textColor,
                        ),
                      ),
                      const Icon(Icons.remove, size: 16, color: Colors.grey),
                    ],
                  ),
                  const Divider(height: 24),

                  if (_billingItems.isEmpty)
                    Center(
                      child: Padding(
                        padding: const EdgeInsets.symmetric(vertical: 24.0),
                        child: Text(
                          AppLocalizations.of(context)!.emptyCartMsg,
                          style: TextStyle(fontSize: 12, color: _textMuted),
                        ),
                      ),
                    ),

                  ...List.generate(_billingItems.length, (index) {
                    final item = _billingItems[index];
                    final qty = (item['quantity'] as num).toDouble();
                    final price = (item['price'] as num).toDouble();
                    final totalVal = qty * price;

                    return Padding(
                      padding: const EdgeInsets.only(bottom: 12.0),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _productThumbnail(item['image']),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Flexible(
                                      child: Text(
                                        item['name'],
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.bold,
                                          color: _textColor,
                                        ),
                                      ),
                                    ),
                                    if (item['isService'] == 1 ||
                                        item['isService'] == true) ...[
                                      const SizedBox(width: 6),
                                      Container(
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 5,
                                          vertical: 1.5,
                                        ),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFEFF6FF),
                                          borderRadius: BorderRadius.circular(
                                            4,
                                          ),
                                          border: Border.all(
                                            color: const Color(0xFFBFDBFE),
                                          ),
                                        ),
                                        child: const Text(
                                          'HUDUMA',
                                          style: TextStyle(
                                            fontSize: 8,
                                            fontWeight: FontWeight.bold,
                                            color: Color(0xFF1D4ED8),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '${_quantityFormatter.format(qty)} ${item['unit']} x TSh ${_currencyFormatter.format(price)} = TSh ${_currencyFormatter.format(totalVal)}',
                                  style: TextStyle(
                                    fontSize: 11,
                                    color: _textMuted,
                                  ),
                                ),
                                _buildCartItemSerialSection(index),
                              ],
                            ),
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Text(
                                'TSh ${_currencyFormatter.format(totalVal)}',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: _textColor,
                                ),
                              ),
                              Row(
                                children: [
                                  IconButton(
                                    icon: const Icon(
                                      Icons.edit,
                                      size: 14,
                                      color: Colors.grey,
                                    ),
                                    onPressed: () => _editBillingItem(index),
                                    padding: EdgeInsets.zero,
                                    constraints: const BoxConstraints(),
                                  ),
                                  const SizedBox(width: 8),
                                  IconButton(
                                    icon: const Icon(
                                      Icons.delete,
                                      size: 14,
                                      color: Colors.redAccent,
                                    ),
                                    onPressed: () {
                                      setState(() {
                                        _billingItems.removeAt(index);
                                      });
                                    },
                                    padding: EdgeInsets.zero,
                                    constraints: const BoxConstraints(),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ],
                      ),
                    );
                  }),

                  if (_billingItems.isNotEmpty) const Divider(height: 24),
                  if (_billingItems.isNotEmpty)
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          AppLocalizations.of(context)!.subtotal,
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: _textColor,
                          ),
                        ),
                        Text(
                          'TSh ${_currencyFormatter.format(_subtotal)}',
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: _textColor,
                          ),
                        ),
                      ],
                    ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Action links (+ Add Discount, + Add TAX, etc.)
            Align(
              alignment: Alignment.centerRight,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  TextButton.icon(
                    onPressed: _showAddDiscountDialog,
                    icon: const Icon(
                      Icons.add,
                      size: 16,
                      color: Color(0xFF10B981),
                    ),
                    label: Text(
                      _overallDiscountAmountFixed > 0
                          ? 'Discount: TSh ${_currencyFormatter.format(_overallDiscountAmountFixed)}'
                          : AppLocalizations.of(context)!.addDiscount,
                      style: const TextStyle(
                        color: Color(0xFF10B981),
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  TextButton.icon(
                    onPressed: _showAddTaxDialog,
                    icon: const Icon(
                      Icons.add,
                      size: 16,
                      color: Color(0xFF10B981),
                    ),
                    label: Text(
                      _taxPercent > 0
                          ? 'TAX: ${_taxPercent}%'
                          : AppLocalizations.of(context)!.addTax,
                      style: const TextStyle(
                        color: Color(0xFF10B981),
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  TextButton.icon(
                    onPressed: _showAddChargesDialog,
                    icon: const Icon(
                      Icons.add,
                      size: 16,
                      color: Color(0xFF10B981),
                    ),
                    label: Text(
                      _additionalCharges > 0
                          ? 'Charges: TSh ${_currencyFormatter.format(_additionalCharges)}'
                          : 'Add Additional Charges',
                      style: const TextStyle(
                        color: Color(0xFF10B981),
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  TextButton.icon(
                    onPressed: () {
                      setState(() {
                        _isRoundOffEnabled = !_isRoundOffEnabled;
                      });
                    },
                    icon: Icon(
                      _isRoundOffEnabled ? Icons.check_box : Icons.add,
                      size: 16,
                      color: const Color(0xFF10B981),
                    ),
                    label: const Text(
                      'Round Off',
                      style: TextStyle(
                        color: Color(0xFF10B981),
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // Totals Details
            if (_overallDiscountAmountFixed > 0 ||
                _taxPercent > 0 ||
                _additionalCharges > 0)
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: _cardColor,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: _dividerColor),
                ),
                child: Column(
                  children: [
                    if (_overallDiscountAmountFixed > 0)
                      _buildTotalRow(
                        AppLocalizations.of(context)!.overallDiscount,
                        '- TSh ${_currencyFormatter.format(_overallDiscountAmount)}',
                      ),
                    if (_taxPercent > 0)
                      _buildTotalRow(
                        'TAX (${_taxPercent}%)',
                        '+ TSh ${_currencyFormatter.format(_taxAmount)}',
                      ),
                    if (_additionalCharges > 0)
                      _buildTotalRow(
                        'Additional Charges',
                        '+ TSh ${_currencyFormatter.format(_additionalCharges)}',
                      ),
                    const Divider(height: 16),
                    _buildTotalRow(
                      AppLocalizations.of(context)!.grandTotal,
                      'TSh ${_currencyFormatter.format(_grandTotal)}',
                      isBold: true,
                    ),
                  ],
                ),
              ),
            const SizedBox(height: 32),
          ],
        ),
      ),
    );
  }

  Widget _buildMobileBottomBar() {
    return Container(
      padding: EdgeInsets.only(
        left: 16,
        right: 16,
        top: 12,
        bottom: MediaQuery.of(context).padding.bottom + 12,
      ),
      decoration: BoxDecoration(
        color: _cardColor,
        border: Border(top: BorderSide(color: _dividerColor, width: 1)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            offset: const Offset(0, -4),
            blurRadius: 10,
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppLocalizations.of(context)!.grandTotal,
                  style: TextStyle(
                    fontSize: 12,
                    color: _textMuted,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'TSh ${_currencyFormatter.format(_grandTotal)}',
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w900,
                    color: Color(0xFF10B981),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          SizedBox(
            height: 50,
            child: OutlinedButton(
              onPressed: _isLoading ? null : () => _saveSale(isProforma: true),
              style: OutlinedButton.styleFrom(
                side: const BorderSide(color: Color(0xFF3B82F6)),
                foregroundColor: const Color(0xFF3B82F6),
                padding: const EdgeInsets.symmetric(horizontal: 10),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: const Row(
                children: [
                  Icon(Icons.request_quote_outlined, size: 16),
                  SizedBox(width: 4),
                  Text(
                    'Proforma',
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(width: 8),
          SizedBox(
            height: 50,
            width: 130,
            child: ElevatedButton(
              onPressed: _isLoading ? null : _saveSale,
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF10B981),
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child:
                  _isLoading
                      ? const CircularProgressIndicator(color: Colors.white)
                      : const Text(
                        'Save Sale',
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                        ),
                      ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTotalRow(
    String label,
    String value, {
    bool isBold = false,
    Color? valueColor,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: isBold ? FontWeight.bold : FontWeight.normal,
              color: _textMuted,
            ),
          ),
          Text(
            value,
            style: TextStyle(
              fontSize: 12,
              fontWeight: isBold ? FontWeight.bold : FontWeight.w600,
              color: valueColor ?? _textColor,
            ),
          ),
        ],
      ),
    );
  }
}

// -----------------------------------------------------------------------------
// Customer selector bottom sheet
// -----------------------------------------------------------------------------
class _CustomerSelectorSheet extends StatefulWidget {
  final Function(Customer?) onSelect;
  final Customer? currentSelected;

  const _CustomerSelectorSheet({
    required this.onSelect,
    required this.currentSelected,
  });

  @override
  State<_CustomerSelectorSheet> createState() => _CustomerSelectorSheetState();
}

class _CustomerSelectorSheetState extends State<_CustomerSelectorSheet> {
  final _searchController = TextEditingController();
  List<Customer> _customers = [];
  List<Customer> _filteredCustomers = [];
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _loadCustomers();
  }

  Future<void> _loadCustomers() async {
    setState(() => _isLoading = true);
    try {
      final customersList = await DatabaseHelper().getCustomers();
      setState(() {
        _customers = customersList;
        _filteredCustomers = customersList;
      });
    } catch (e) {
      // Fail silently
    } finally {
      setState(() => _isLoading = false);
    }
  }

  void _filterCustomers(String query) {
    setState(() {
      _filteredCustomers =
          _customers.where((customer) {
            final nameMatches = customer.name.toLowerCase().contains(
              query.toLowerCase(),
            );
            final phoneMatches =
                customer.phone?.toLowerCase().contains(query.toLowerCase()) ??
                false;
            final emailMatches =
                customer.email?.toLowerCase().contains(query.toLowerCase()) ??
                false;
            return nameMatches || phoneMatches || emailMatches;
          }).toList();
    });
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return Container(
      height: MediaQuery.of(context).size.height * 0.75,
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Center(
            child: Container(
              width: 48,
              height: 4,
              decoration: BoxDecoration(
                color: textMuted.withValues(alpha: 0.3),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            'Select Party for Sale',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: textColor,
            ),
          ),
          const SizedBox(height: 12),

          // Search Field
          TextField(
            controller: _searchController,
            onChanged: _filterCustomers,
            style: TextStyle(fontSize: 13, color: textColor),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context)!.enterPartyName,
              hintStyle: TextStyle(
                fontSize: 12,
                color: textMuted.withValues(alpha: 0.6),
              ),
              prefixIcon: Icon(Icons.search, size: 18, color: textMuted),
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 12,
              ),
              filled: true,
              fillColor: cardColor,
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: dividerColor),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: Color(0xFF10B981)),
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Cash Sale (Default Option)
          ListTile(
            onTap: () {
              widget.onSelect(null);
              Navigator.pop(context);
            },
            leading: CircleAvatar(
              backgroundColor: const Color(0xFFE8F5E9),
              child: const Icon(Icons.payments, color: Color(0xFF2E7D32)),
            ),
            title: Text(
              'Cash Sale',
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: textColor,
              ),
            ),
            subtitle: Text(
              'Walk-in Customer / Quick Cash Sale',
              style: TextStyle(fontSize: 11, color: textMuted),
            ),
            trailing:
                widget.currentSelected == null
                    ? const Icon(Icons.check_circle, color: Color(0xFF2E7D32))
                    : null,
          ),
          const Divider(),

          Expanded(
            child:
                _isLoading
                    ? const Center(child: CircularProgressIndicator())
                    : _filteredCustomers.isEmpty
                    ? Center(
                      child: Text(
                        'No customers found.',
                        style: TextStyle(fontSize: 12, color: textMuted),
                      ),
                    )
                    : ListView.builder(
                      itemCount: _filteredCustomers.length,
                      itemBuilder: (context, index) {
                        final customer = _filteredCustomers[index];
                        final isSelected =
                            widget.currentSelected?.localId == customer.localId;

                        return ListTile(
                          onTap: () {
                            widget.onSelect(customer);
                            Navigator.pop(context);
                          },
                          leading: CircleAvatar(
                            backgroundColor: const Color(0xFFF3F4F6),
                            child: Text(
                              customer.name.substring(0, 1).toUpperCase(),
                              style: const TextStyle(
                                fontWeight: FontWeight.bold,
                                color: Colors.blueGrey,
                              ),
                            ),
                          ),
                          title: Text(
                            customer.name,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: textColor,
                            ),
                          ),
                          subtitle: Text(
                            customer.phone ?? customer.email ?? 'Customer',
                            style: TextStyle(fontSize: 11, color: textMuted),
                          ),
                          trailing:
                              isSelected
                                  ? const Icon(
                                    Icons.check_circle,
                                    color: Color(0xFF10B981),
                                  )
                                  : null,
                        );
                      },
                    ),
          ),
        ],
      ),
    );
  }
}

// -----------------------------------------------------------------------------
// Item selector bottom sheet
// -----------------------------------------------------------------------------
class _ItemSelectorSheet extends StatefulWidget {
  final bool Function(Map<String, dynamic>) onItemAdded;
  final double Function(Map<String, dynamic>) availableStock;
  final Future<bool> Function({bool showFeedback}) refreshCatalog;

  const _ItemSelectorSheet({
    required this.onItemAdded,
    required this.availableStock,
    required this.refreshCatalog,
  });

  @override
  State<_ItemSelectorSheet> createState() => _ItemSelectorSheetState();
}

class _ItemSelectorSheetState extends State<_ItemSelectorSheet> {
  final _searchController = TextEditingController();
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _filteredItems = [];
  List<Map<String, dynamic>> _categories = [];
  String? _selectedCategory;
  String _filterType = 'all'; // 'all', 'product', 'service'
  String _businessType = 'both';
  bool _isLoading = false;
  bool _isRefreshing = false;
  Timer? _refreshTimer;

  @override
  void initState() {
    super.initState();
    _loadItemsAndCategories().then((_) {
      if (mounted) unawaited(_refreshItems());
    });
    _refreshTimer = Timer.periodic(const Duration(seconds: 60), (_) {
      if (mounted && (ModalRoute.of(context)?.isCurrent ?? false)) unawaited(_refreshItems());
    });
  }

  @override
  void dispose() {
    _refreshTimer?.cancel();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _refreshItems({bool showFeedback = false}) async {
    if (_isRefreshing || !mounted) return;
    setState(() => _isRefreshing = true);
    try {
      await widget.refreshCatalog(showFeedback: showFeedback);
      if (mounted) await _loadItemsAndCategories(showSpinner: false);
    } finally {
      if (mounted) setState(() => _isRefreshing = false);
    }
  }

  Future<void> _loadItemsAndCategories({bool showSpinner = true}) async {
    if (!mounted) return;
    if (showSpinner) setState(() => _isLoading = true);
    try {
      final dbHelper = DatabaseHelper();
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');

      // Load raw inventory items
      final rawItems = await dbHelper.getInventoryItems(branchId: branchId);
      final formattedItems =
          rawItems.map((item) {
            final stock = (item['stock'] as num?)?.toDouble() ?? 0.0;
            final salesPrice =
                (item['price'] ?? item['sell_price'] ?? 0.0) as num;
            return {
              ...SaleUnits.metadata(item),
              'productId': item['id'],
              'productLocalId': item['local_id'],
              'name': item['name'] ?? 'Unknown Item',
              'category': item['category'] ?? 'Uncategorized',
              'price': salesPrice.toDouble(),
              'stock': stock,
              'unit': item['unit'] ?? 'Pcs',
              'is_service': item['is_service'],
              'image': item['image'],
            };
          }).toList();

      // Load services
      final rawServices = await dbHelper.getServices();
      final serviceCategories = await dbHelper.getServiceCategories();
      final formattedServices =
          rawServices.map((svc) {
            final catId = svc['service_category_id'];
            final cat = serviceCategories.firstWhere(
              (c) => c['id'] == catId || c['local_id'] == catId,
              orElse: () => {},
            );
            final catName = cat['name'] ?? 'Uncategorized';
            final cost = (svc['cost'] ?? 0.0) as num;

            return {
              'productId': svc['id'],
              'productLocalId': svc['local_id'],
              'name': svc['name'] ?? 'Unknown Service',
              'category': catName,
              'price': cost.toDouble(),
              'stock': 999999.0, // Services don't run out of stock
              'unit': 'Svc',
              'is_service': 1,
              'image': svc['image'],
            };
          }).toList();

      // Combine both
      final allItems = [...formattedItems, ...formattedServices];

      // Load product categories
      final dbCats = await dbHelper.getProductCategories();
      // Combine categories (you might want a single unique list, but for now just appending)
      final allCategories = [...dbCats, ...serviceCategories];

      final owner = await dbHelper.getOwner();
      final fetchedBizType = owner?.businessType ?? 'both';

      if (!mounted) return;
      setState(() {
        _businessType = fetchedBizType;
        if (_businessType == 'pos') {
          _filterType = 'product';
        } else if (_businessType == 'service') {
          _filterType = 'service';
        }
        _items = allItems;
        _filteredItems = allItems;
        _categories = allCategories;
      });

      _filterItems();
    } catch (e) {
      // Fail silently
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _filterItems() {
    final query = _searchController.text.toLowerCase();
    setState(() {
      _filteredItems =
          _items.where((item) {
            final matchesQuery = item['name'].toLowerCase().contains(query);
            final matchesCategory =
                _selectedCategory == null ||
                item['category'] == _selectedCategory;

            bool matchesFilter = true;
            if (_filterType == 'product') {
              matchesFilter =
                  (item['is_service'] == 0 ||
                      item['is_service'] == false ||
                      item['is_service'] == null);
            } else if (_filterType == 'service') {
              matchesFilter =
                  (item['is_service'] == 1 || item['is_service'] == true);
            }

            return matchesQuery && matchesCategory && matchesFilter;
          }).toList();
    });
  }

  Future<void> _showQuantityDialog(Map<String, dynamic> item) async {
    final selected = await selectSaleUnit(
      context,
      item,
      availableStock: widget.availableStock(item),
    );
    if (!mounted || selected == null) return;
    if (widget.onItemAdded(selected)) Navigator.pop(context);
  }

  Widget _buildFilterSegment(
    String type,
    String label,
    IconData icon,
    Color textColor,
    Color textMuted,
  ) {
    final isSelected = _filterType == type;
    final activeColor = const Color(0xFF10B981);

    return Expanded(
      child: GestureDetector(
        onTap: () {
          setState(() {
            _filterType = type;
          });
          _filterItems();
        },
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          curve: Curves.easeInOut,
          padding: const EdgeInsets.symmetric(vertical: 8),
          decoration: BoxDecoration(
            color:
                isSelected
                    ? activeColor.withValues(alpha: 0.1)
                    : Colors.transparent,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(
              color:
                  isSelected
                      ? activeColor.withValues(alpha: 0.3)
                      : Colors.transparent,
              width: 1,
            ),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 14, color: isSelected ? activeColor : textMuted),
              const SizedBox(width: 4),
              Flexible(
                child: Text(
                  label,
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight:
                        isSelected ? FontWeight.bold : FontWeight.normal,
                    color: isSelected ? activeColor : textMuted,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return Container(
      height: MediaQuery.of(context).size.height * 0.85,
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Center(
            child: Container(
              width: 48,
              height: 4,
              decoration: BoxDecoration(
                color: textMuted.withValues(alpha: 0.3),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          const SizedBox(height: 16),

          Row(children: [
            Expanded(child: Text(AppLocalizations.of(context)!.searchAndSelectItem, style: TextStyle(color: textColor, fontWeight: FontWeight.w600))),
            IconButton(
              tooltip: Localizations.localeOf(context).languageCode == 'sw' ? 'Sasisha bidhaa na stock' : 'Refresh products and stock',
              onPressed: _isRefreshing ? null : () => _refreshItems(showFeedback: true),
              icon: _isRefreshing
                  ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                  : const Icon(Icons.refresh),
            ),
          ]),
          // Search Field
          TextField(
            controller: _searchController,
            onChanged: (val) => _filterItems(),
            style: TextStyle(fontSize: 13, color: textColor),
            decoration: InputDecoration(
              hintText: AppLocalizations.of(context)!.searchAndSelectItem,
              hintStyle: TextStyle(
                fontSize: 12,
                color: textMuted.withValues(alpha: 0.6),
              ),
              prefixIcon: Icon(Icons.search, size: 18, color: textMuted),
              contentPadding: const EdgeInsets.symmetric(
                horizontal: 16,
                vertical: 12,
              ),
              filled: true,
              fillColor: cardColor,
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide(color: dividerColor),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: const BorderSide(color: Color(0xFF10B981)),
              ),
            ),
          ),
          const SizedBox(height: 12),

          // Segmented filter buttons (All, Products, Services)
          if (_businessType == 'both') ...[
            Container(
              padding: const EdgeInsets.all(4),
              decoration: BoxDecoration(
                color: cardColor,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: dividerColor),
              ),
              child: Row(
                children: [
                  _buildFilterSegment(
                    'all',
                    'Zote',
                    Icons.grid_view_outlined,
                    textColor,
                    textMuted,
                  ),
                  _buildFilterSegment(
                    'product',
                    'Bidhaa',
                    Icons.shopping_bag_outlined,
                    textColor,
                    textMuted,
                  ),
                  _buildFilterSegment(
                    'service',
                    'Huduma',
                    Icons.handyman_outlined,
                    textColor,
                    textMuted,
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],

          // Category filter & Add New Item Row
          Row(
            children: [
              Expanded(
                child: Container(
                  height: 38,
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  decoration: BoxDecoration(
                    color: cardColor,
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: dividerColor),
                  ),
                  child: DropdownButtonHideUnderline(
                    child: DropdownButton<String>(
                      value: _selectedCategory,
                      hint: const Text(
                        'Category',
                        style: TextStyle(fontSize: 11),
                      ),
                      items: [
                        DropdownMenuItem<String>(
                          value: null,
                          child: Text(
                            AppLocalizations.of(context)!.allCategories,
                            style: TextStyle(fontSize: 11),
                          ),
                        ),
                        ..._categories.map((cat) {
                          final name = cat['name'] ?? '';
                          return DropdownMenuItem<String>(
                            value: name,
                            child: Text(
                              name,
                              style: const TextStyle(fontSize: 11),
                            ),
                          );
                        }),
                      ],
                      onChanged: (val) {
                        setState(() {
                          _selectedCategory = val;
                        });
                        _filterItems();
                      },
                    ),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              ElevatedButton.icon(
                onPressed: () async {
                  final added = await Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const AddItemPage(),
                    ),
                  );
                  if (added == true) {
                    _loadItemsAndCategories();
                  }
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: cardColor,
                  elevation: 0,
                  side: BorderSide(color: dividerColor),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 10,
                  ),
                ),
                icon: const Icon(Icons.add, size: 14, color: Color(0xFF10B981)),
                label: Text(
                  'Add New Item',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: textColor,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          Expanded(
            child:
                _isLoading
                    ? const Center(child: CircularProgressIndicator())
                    : _filteredItems.isEmpty
                    ? Center(
                      child: Text(
                        AppLocalizations.of(context)!.noProductsOrServicesFound,
                        style: TextStyle(fontSize: 12, color: textMuted),
                      ),
                    )
                    : ListView.builder(
                      itemCount: _filteredItems.length,
                      itemBuilder: (context, index) {
                        final item = _filteredItems[index];
                        final isService =
                            item['is_service'] == 1 ||
                            item['is_service'] == true;
                        final stock =
                            (item['stock'] as num?)?.toDouble() ?? 0.0;
                        final displayUnit = SaleUnits.options(item).first;
                        final price =
                            displayUnit.price ??
                            (item['price'] as num?)?.toDouble() ??
                            0;
                        final priceUnit =
                            displayUnit.price == null
                                ? item['unit']
                                : displayUnit.name;

                        final rawImage = item['image'];
                        final hasImage =
                            rawImage != null &&
                            rawImage.toString().trim().isNotEmpty;

                        return InkWell(
                          onTap: () => _showQuantityDialog(item),
                          child: Container(
                            margin: const EdgeInsets.only(bottom: 12),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: cardColor,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: dividerColor),
                            ),
                            child: Row(
                              children: [
                                CircleAvatar(
                                  backgroundColor:
                                      isService
                                          ? const Color(0xFFEFF6FF)
                                          : const Color(0xFFE8F5E9),
                                  backgroundImage:
                                      hasImage
                                          ? ImageHelper.getProductImage(
                                            rawImage,
                                            targetWidth: 80,
                                            targetHeight: 80,
                                          )
                                          : null,
                                  child:
                                      !hasImage
                                          ? Icon(
                                            isService
                                                ? Icons.handyman_outlined
                                                : Icons.shopping_bag_outlined,
                                            color:
                                                isService
                                                    ? const Color(0xFF3B82F6)
                                                    : const Color(0xFF10B981),
                                            size: 18,
                                          )
                                          : null,
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Expanded(
                                            child: Text(
                                              item['name'],
                                              style: TextStyle(
                                                fontSize: 13,
                                                fontWeight: FontWeight.bold,
                                                color: textColor,
                                              ),
                                              overflow: TextOverflow.ellipsis,
                                            ),
                                          ),
                                          if (isService) ...[
                                            const SizedBox(width: 6),
                                            Container(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    horizontal: 5,
                                                    vertical: 1.5,
                                                  ),
                                              decoration: BoxDecoration(
                                                color: const Color(0xFFEFF6FF),
                                                borderRadius:
                                                    BorderRadius.circular(4),
                                                border: Border.all(
                                                  color: const Color(
                                                    0xFFBFDBFE,
                                                  ),
                                                ),
                                              ),
                                              child: const Text(
                                                'HUDUMA',
                                                style: TextStyle(
                                                  fontSize: 8,
                                                  fontWeight: FontWeight.bold,
                                                  color: Color(0xFF1D4ED8),
                                                ),
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        item['category'],
                                        style: TextStyle(
                                          fontSize: 11,
                                          color: textMuted,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      Wrap(
                                        spacing: 12,
                                        runSpacing: 4,
                                        children: [
                                          Text(
                                            'TSh ${NumberFormat('#,##0.##').format(price)} /$priceUnit',
                                            style: const TextStyle(
                                              fontSize: 12,
                                              fontWeight: FontWeight.bold,
                                              color: Color(0xFF10B981),
                                            ),
                                          ),
                                          if (!isService)
                                            Text(
                                              'Stock: ${NumberFormat('#,##0.###').format(stock)} ${item['unit']}',
                                              style: TextStyle(
                                                fontSize: 11,
                                                color:
                                                    stock <= 0
                                                        ? Colors.red
                                                        : Colors.grey,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            )
                                          else
                                            const Text(
                                              'Stock: N/A',
                                              style: TextStyle(
                                                fontSize: 11,
                                                color: Colors.grey,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                                const Icon(
                                  Icons.add_shopping_cart,
                                  size: 16,
                                  color: Color(0xFF10B981),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
          ),
        ],
      ),
    );
  }
}
