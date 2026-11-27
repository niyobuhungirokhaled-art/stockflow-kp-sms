import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../services/apiservice.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../utils/image_helper.dart';
import '../utils/purchase_serials.dart';
import '../models/business_owner.dart';
import '../models/supplier.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/report_bottom_nav_bar.dart';
import 'barcode_scanner_page.dart';
import 'dashboard_page.dart';

class AddPurchasePage extends StatefulWidget {
  final Map<String, dynamic>? editPurchase;

  const AddPurchasePage({super.key, this.editPurchase});

  @override
  State<AddPurchasePage> createState() => _AddPurchasePageState();
}

class _AddPurchasePageState extends State<AddPurchasePage> {
  final DatabaseHelper _dbHelper = DatabaseHelper();

  List<Supplier> _suppliers = [];
  List<Map<String, dynamic>> _products = [];
  int? _branchId;
  BusinessOwner? _owner;

  Supplier? _selectedSupplier;
  DateTime _selectedDate = DateTime.now();
  DateTime? _selectedDueDate;
  double _discount = 0.0;
  double _taxRate = 0.0;
  bool _isEnterpriseFinance = false;
  bool _payInFull = true;
  bool _payLaterSelected = false;
  String _paymentMethod = 'cash';
  List<Map<String, dynamic>> _cartItems = [];

  bool _isLoading = true;
  bool _isSaving = false;

  final TextEditingController _noteController = TextEditingController();
  final TextEditingController _paidAmountController = TextEditingController(
    text: '0',
  );
  final NumberFormat _currencyFormatter = NumberFormat('#,##0.##');

  @override
  void initState() {
    super.initState();
    ApiService.permissionsNotifier.addListener(_onPermissionsChanged);
    _initializeData();
  }

  @override
  void dispose() {
    ApiService.permissionsNotifier.removeListener(_onPermissionsChanged);
    _noteController.dispose();
    _paidAmountController.dispose();
    super.dispose();
  }

  void _onPermissionsChanged() async {
    final prefs = await SharedPreferences.getInstance();
    final owner = await DatabaseHelper().getOwner();
    if (!mounted) return;
    setState(() {
      _owner = owner;
      _isEnterpriseFinance = prefs.getBool('is_enterprise_finance') ?? false;
      if (!_canPaySupplier) {
        _payInFull = false;
        _payLaterSelected = true;
        _paidAmountController.text = '0';
      }
    });
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  bool get _canPaySupplier {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    if (_isEnterpriseFinance) {
      return _hasPermission('manage_supplier_payments');
    }
    return _hasPermission('manage_purchases') ||
        _hasPermission('manage_supplier_payments');
  }

  void _handleSidebarTabSelected(int index) {
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (context) => DashboardPage(initialIndex: index),
      ),
    );
  }

  Future<void> _initializeData() async {
    final prefs = await SharedPreferences.getInstance();
    final currentBranchId = prefs.getInt('current_branch_id');

    final results = await Future.wait([
      _dbHelper.getSuppliers(),
      _dbHelper.getInventoryItems(branchId: currentBranchId),
      _dbHelper.getOwner(),
    ]);

    if (!mounted) return;

    setState(() {
      _branchId = currentBranchId;
      _isEnterpriseFinance = prefs.getBool('is_enterprise_finance') ?? false;
      _owner = results.length > 2 ? results[2] as BusinessOwner? : null;
      _suppliers = results[0] as List<Supplier>;

      _products =
          (results[1] as List<Map<String, dynamic>>)
              .where((p) => p['is_service'] != 1)
              .toList();

      if (widget.editPurchase != null) {
        final ep = widget.editPurchase!;

        if (ep['supplier'] != null) {
          final supId = ep['supplier']['id'];
          try {
            _selectedSupplier = _suppliers.firstWhere((s) => s.id == supId);
          } catch (e) {
            // keep null if supplier not in local DB
          }
        }

        if (ep['purchase_date'] != null) {
          try {
            _selectedDate = DateTime.parse(ep['purchase_date']);
          } catch (e) {
            debugPrint('Invalid purchase date: $e');
          }
        }

        if (ep['due_date'] != null && ep['due_date'].toString().isNotEmpty) {
          try {
            _selectedDueDate = DateTime.parse(ep['due_date'].toString());
          } catch (_) {}
        }

        if (ep['note'] != null) {
          _noteController.text = ep['note'].toString();
        }

        if (ep['discount'] != null) {
          _discount = double.tryParse(ep['discount'].toString()) ?? 0.0;
        }

        if (ep['items'] != null && ep['items'] is List) {
          _cartItems = [];
          for (var item in ep['items']) {
            final pName =
                item['product_name'] ??
                item['product']?['name'] ??
                item['name'] ??
                'Unknown';
            _cartItems.add({
              'product_id': item['product_id'],
              'track_serials':
                  item['track_serials'] == true ||
                  item['track_serials'] == 1 ||
                  item['product']?['track_serials'] == true ||
                  item['product']?['track_serials'] == 1,
              'name': pName,
              'product_name': pName,
              'buy_price': item['buy_price'],
              'quantity': item['quantity'],
              'total': item['subtotal'] ?? item['total'] ?? 0,
              'serial_entries': purchaseSerialLines({
                'serial_entries': item['serial_entries'],
              }, separator: ', ').join('\n'),
            });
          }
        }

        final taxVal = double.tryParse(ep['tax']?.toString() ?? '0') ?? 0.0;
        final afterDiscount = (_subTotal - _discount).clamp(
          0.0,
          double.infinity,
        );
        if (taxVal > 0 && afterDiscount > 0) {
          _taxRate = ((taxVal / afterDiscount) * 100.0);
        }

        final existingPaid =
            double.tryParse(ep['paid_amount']?.toString() ?? '0') ?? 0.0;
        if (_isEnterpriseFinance) {
          _payInFull = false;
          _payLaterSelected = true;
          _paidAmountController.text = '0.00';
        } else if ((existingPaid - _grandTotal).abs() <= 0.01 &&
            _grandTotal > 0) {
          _payInFull = true;
          _payLaterSelected = false;
          _paidAmountController.text = _grandTotal.toStringAsFixed(2);
        } else if (existingPaid <= 0) {
          _payInFull = false;
          _payLaterSelected = true;
          _paidAmountController.text = '0';
        } else {
          _payInFull = false;
          _payLaterSelected = false;
          _paidAmountController.text = existingPaid.toStringAsFixed(2);
        }
      }

      _isLoading = false;
    });

    // Refresh live subscription plan status and user permissions from backend
    try {
      await ApiService.refreshCurrentUserPermissions();
      await ApiService.fetchSubscription();
      final latestOwner = await _dbHelper.getOwner();
      final latestEnterprise = prefs.getBool('is_enterprise_finance') ?? false;
      if (mounted) {
        setState(() {
          if (latestOwner != null) {
            _owner = latestOwner;
          }
          _isEnterpriseFinance = latestEnterprise;
          if (!_canPaySupplier) {
            _payInFull = false;
            _payLaterSelected = true;
            _paidAmountController.text = '0';
          }
        });
      }
    } catch (_) {}

    // Background fetch suppliers from backend, register to local SQLite, & update UI
    try {
      final res = await ProductApiService.fetchSuppliersFromBackend(
        branchId: _branchId,
      );
      if (res.isSuccess && res.data != null) {
        final dynamic data = res.data!['data'];
        List<dynamic> bSuppliers = [];
        if (data is List) {
          bSuppliers = data;
        } else if (data is Map && data['data'] is List) {
          bSuppliers = data['data'];
        }

        if (bSuppliers.isNotEmpty) {
          await _dbHelper.syncSuppliersFromBackend(bSuppliers);
          final updatedSuppliers = await _dbHelper.getSuppliers();
          if (mounted) {
            setState(() {
              _suppliers = updatedSuppliers;
              if (_selectedSupplier != null) {
                final match = _suppliers.where(
                  (s) =>
                      s.id == _selectedSupplier!.id ||
                      s.name == _selectedSupplier!.name,
                );
                if (match.isNotEmpty) {
                  _selectedSupplier = match.first;
                }
              }
            });
          }
        }
      }
    } catch (e) {
      debugPrint('Background supplier sync error: $e');
    }

    try {
      if (_branchId != null) {
        final res = await ProductApiService.fetchProductsFromBackend(
          branchId: _branchId,
        );
        if (res.isSuccess && res.data != null) {
          await _dbHelper.syncProductsFromBackend(
            res.data!,
            branchId: _branchId,
            purgeMissing: false,
          );
          final updatedProducts = await _dbHelper.getInventoryItems(
            branchId: _branchId,
          );
          if (mounted) {
            setState(() {
              _products =
                  updatedProducts.where((p) => p['is_service'] != 1).toList();
            });
          }
        }
      }
    } catch (e) {
      debugPrint('Background product sync error: $e');
    }
  }

  double get _subTotal {
    double total = 0.0;
    for (var item in _cartItems) {
      final qty = (item['quantity'] as num).toDouble();
      final price = (item['buy_price'] as num).toDouble();
      total += (qty * price);
    }
    return total;
  }

  double get _taxAmount {
    final taxable = (_subTotal - _discount).clamp(0.0, double.infinity);
    return (taxable * (_taxRate / 100.0));
  }

  double get _grandTotal {
    final taxable = (_subTotal - _discount).clamp(0.0, double.infinity);
    return taxable + _taxAmount;
  }

  double get _paidAmount {
    if (_isEnterpriseFinance) return 0.0;
    if (_payInFull) return _grandTotal.clamp(0.0, double.infinity);
    final raw =
        double.tryParse(
          _paidAmountController.text.replaceAll(',', '').trim(),
        ) ??
        0.0;
    return raw.clamp(0.0, _grandTotal);
  }

  double get _dueAmount {
    return (_grandTotal - _paidAmount).clamp(0.0, double.infinity);
  }

  void _syncPaidInputIfFull() {
    if (_isEnterpriseFinance) {
      _paidAmountController.text = '0.00';
      return;
    }
    if (_payInFull) {
      _paidAmountController.text =
          _grandTotal > 0 ? _grandTotal.toStringAsFixed(2) : '0';
    }
  }

  void _editDiscountDialog() {
    final TextEditingController discountController = TextEditingController(
      text: _discount > 0 ? _discount.toStringAsFixed(0) : '',
    );
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: const Text('Apply Purchase Discount'),
          content: TextField(
            controller: discountController,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(
              labelText: 'Supplier Discount (TZS)',
              border: OutlineInputBorder(),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () {
                setState(() {
                  final entered =
                      double.tryParse(discountController.text) ?? 0.0;
                  _discount = entered.clamp(
                    0.0,
                    _subTotal > 0 ? _subTotal : entered,
                  );
                  _syncPaidInputIfFull();
                });
                Navigator.pop(context);
              },
              child: const Text('Apply'),
            ),
          ],
        );
      },
    );
  }

  void _editTaxDialog() {
    final TextEditingController taxController = TextEditingController(
      text: _taxRate > 0 ? _taxRate.toStringAsFixed(2) : '',
    );
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          title: const Text('Purchase Tax (%)'),
          content: TextField(
            controller: taxController,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            decoration: const InputDecoration(
              labelText: 'Tax Rate (%)',
              suffixText: '%',
              border: OutlineInputBorder(),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Cancel'),
            ),
            ElevatedButton(
              onPressed: () {
                setState(() {
                  final entered = double.tryParse(taxController.text) ?? 0.0;
                  _taxRate = entered.clamp(0.0, 100.0);
                  _syncPaidInputIfFull();
                });
                Navigator.pop(context);
              },
              child: const Text('Apply'),
            ),
          ],
        );
      },
    );
  }

  Future<void> _selectDate() async {
    final DateTime? picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime(2020),
      lastDate: DateTime(2030),
      builder: (context, child) {
        return Theme(
          data:
              ThemeHelper.isDark(context)
                  ? ThemeData.dark()
                  : ThemeData.light(),
          child: child!,
        );
      },
    );
    if (picked != null && picked != _selectedDate) {
      setState(() => _selectedDate = picked);
    }
  }

  void _showSupplierPickerModal() {
    String search = '';
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        final bgColor = ThemeHelper.bgColor(context);
        final cardColor = ThemeHelper.cardColor(context);
        final textColor = ThemeHelper.textColor(context);

        return StatefulBuilder(
          builder: (context, setModalState) {
            final filtered =
                _suppliers.where((s) {
                  final q = search.toLowerCase();
                  return s.name.toLowerCase().contains(q) ||
                      (s.phone?.contains(q) ?? false);
                }).toList();

            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(context).viewInsets.bottom,
              ),
              child: Container(
                constraints: BoxConstraints(
                  maxHeight: MediaQuery.of(context).size.height * 0.6,
                ),
                decoration: BoxDecoration(
                  color: bgColor,
                  borderRadius: const BorderRadius.vertical(
                    top: Radius.circular(24),
                  ),
                ),
                child: SafeArea(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        margin: const EdgeInsets.only(top: 12, bottom: 8),
                        height: 4,
                        width: 40,
                        decoration: BoxDecoration(
                          color: ThemeHelper.dividerColor(context),
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 8,
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              'Select Stock Supplier',
                              style: TextStyle(
                                color: textColor,
                                fontWeight: FontWeight.bold,
                                fontSize: 17,
                              ),
                            ),
                            IconButton(
                              icon: Icon(
                                Icons.close,
                                color: ThemeHelper.textMuted(context),
                              ),
                              onPressed: () => Navigator.pop(context),
                            ),
                          ],
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 4,
                        ),
                        child: TextField(
                          onChanged: (v) => setModalState(() => search = v),
                          style: TextStyle(color: textColor, fontSize: 14),
                          decoration: InputDecoration(
                            hintText: 'Search supplier name or phone...',
                            hintStyle: TextStyle(
                              color: ThemeHelper.textMuted(context),
                              fontSize: 14,
                            ),
                            prefixIcon: Icon(
                              Icons.search,
                              color: ThemeHelper.textMuted(context),
                              size: 20,
                            ),
                            filled: true,
                            fillColor: cardColor,
                            contentPadding: const EdgeInsets.symmetric(
                              vertical: 10,
                            ),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: BorderSide.none,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Expanded(
                        child:
                            filtered.isEmpty
                                ? Center(
                                  child: Text(
                                    'No stock suppliers found',
                                    style: TextStyle(
                                      color: ThemeHelper.textMuted(context),
                                    ),
                                  ),
                                )
                                : ListView.separated(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 16,
                                    vertical: 8,
                                  ),
                                  itemCount: filtered.length,
                                  separatorBuilder:
                                      (context, index) =>
                                          const SizedBox(height: 8),
                                  itemBuilder: (context, index) {
                                    final s = filtered[index];
                                    final isSelected =
                                        _selectedSupplier?.id == s.id;

                                    return InkWell(
                                      onTap: () {
                                        setState(() => _selectedSupplier = s);
                                        Navigator.pop(context);
                                      },
                                      borderRadius: BorderRadius.circular(12),
                                      child: Container(
                                        padding: const EdgeInsets.all(12),
                                        decoration: BoxDecoration(
                                          color: cardColor,
                                          borderRadius: BorderRadius.circular(
                                            12,
                                          ),
                                          border: Border.all(
                                            color:
                                                isSelected
                                                    ? const Color(0xFF0EA5E9)
                                                    : ThemeHelper.dividerColor(
                                                      context,
                                                    ).withValues(alpha: 0.3),
                                            width: isSelected ? 1.5 : 1,
                                          ),
                                        ),
                                        child: Row(
                                          children: [
                                            Container(
                                              padding: const EdgeInsets.all(10),
                                              decoration: BoxDecoration(
                                                color: const Color(
                                                  0xFF8B5CF6,
                                                ).withValues(alpha: 0.1),
                                                shape: BoxShape.circle,
                                              ),
                                              child: const Icon(
                                                Icons.storefront_outlined,
                                                color: Color(0xFF8B5CF6),
                                                size: 18,
                                              ),
                                            ),
                                            const SizedBox(width: 12),
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                    s.name,
                                                    style: TextStyle(
                                                      color: textColor,
                                                      fontWeight:
                                                          FontWeight.bold,
                                                      fontSize: 14,
                                                    ),
                                                  ),
                                                  if (s.phone != null &&
                                                      s.phone!.isNotEmpty)
                                                    Text(
                                                      s.phone!,
                                                      style: TextStyle(
                                                        color:
                                                            ThemeHelper.textMuted(
                                                              context,
                                                            ),
                                                        fontSize: 12,
                                                      ),
                                                    ),
                                                ],
                                              ),
                                            ),
                                            if (isSelected)
                                              const Icon(
                                                Icons.check_circle,
                                                color: Color(0xFF0EA5E9),
                                                size: 20,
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
                ),
              ),
            );
          },
        );
      },
    );
  }

  void _showAddProductModal({int? editCartIndex}) {
    if (!mounted) return;

    Map<String, dynamic>? selectedProduct;
    int? activeCartIndex = editCartIndex;

    if (editCartIndex != null && editCartIndex < _cartItems.length) {
      final item = _cartItems[editCartIndex];
      final pId = item['product_id'];
      selectedProduct = _products.firstWhere(
        (p) => (p['id'] ?? p['local_id']) == pId,
        orElse:
            () => {
              'name': item['name'] ?? item['product_name'] ?? 'Product',
              'purchase_price': item['buy_price'],
              'price': item['buy_price'],
              'id': pId,
              'track_serials': item['track_serials'],
            },
      );
    }

    double currentQty =
        activeCartIndex != null
            ? (double.tryParse(
                  _cartItems[activeCartIndex]['quantity'].toString(),
                ) ??
                1.0)
            : 1.0;

    double currentBuyPrice =
        activeCartIndex != null
            ? (double.tryParse(
                  _cartItems[activeCartIndex]['buy_price'].toString(),
                ) ??
                0.0)
            : (selectedProduct != null
                ? (double.tryParse(
                      selectedProduct['purchase_price']?.toString() ??
                          selectedProduct['price']?.toString() ??
                          '0',
                    ) ??
                    0.0)
                : 0.0);

    final qtyController = TextEditingController(
      text:
          currentQty == currentQty.roundToDouble()
              ? currentQty.toInt().toString()
              : currentQty.toString(),
    );
    final priceController = TextEditingController(
      text:
          currentBuyPrice == currentBuyPrice.roundToDouble()
              ? currentBuyPrice.toInt().toString()
              : currentBuyPrice.toString(),
    );
    final serialEntriesController = TextEditingController(
      text:
          activeCartIndex != null
              ? (_cartItems[activeCartIndex]['serial_entries']?.toString() ??
                  '')
              : '',
    );

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        String searchQuery = '';
        final cardColor = ThemeHelper.cardColor(context);
        final textColor = ThemeHelper.textColor(context);
        final mutedColor = ThemeHelper.textMuted(context);
        final bgColor = ThemeHelper.bgColor(context);
        final dividerColor = ThemeHelper.dividerColor(context);
        final screenSize = MediaQuery.sizeOf(context);
        final isWideDialog = screenSize.width >= 900;

        return StatefulBuilder(
          builder: (context, setModalState) {
            final filteredProducts =
                _products.where((p) {
                  final name = p['name'].toString().toLowerCase();
                  return name.contains(searchQuery.toLowerCase());
                }).toList();

            final subtotal = currentQty * currentBuyPrice;

            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(context).viewInsets.bottom,
              ),
              child: Align(
                alignment: Alignment.bottomCenter,
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: isWideDialog ? 860 : double.infinity,
                    maxHeight: screenSize.height * 0.88,
                  ),
                  child: Container(
                    decoration: BoxDecoration(
                      color: bgColor,
                      borderRadius: BorderRadius.vertical(
                        top: const Radius.circular(24),
                        bottom:
                            isWideDialog
                                ? const Radius.circular(24)
                                : Radius.zero,
                      ),
                    ),
                    child: SafeArea(
                      top: false,
                      child: SingleChildScrollView(
                        physics: const BouncingScrollPhysics(),
                        padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            // Handle bar
                            Container(
                              margin: const EdgeInsets.only(bottom: 12),
                              height: 4,
                              width: 40,
                              decoration: BoxDecoration(
                                color: dividerColor,
                                borderRadius: BorderRadius.circular(10),
                              ),
                            ),

                            // Header State
                            Row(
                              children: [
                                if (selectedProduct != null &&
                                    activeCartIndex == null)
                                  IconButton(
                                    icon: const Icon(Icons.arrow_back),
                                    color: textColor,
                                    onPressed: () {
                                      setModalState(() {
                                        selectedProduct = null;
                                      });
                                    },
                                  ),
                                Expanded(
                                  child: Text(
                                    selectedProduct == null
                                        ? 'Add Stock Item'
                                        : (activeCartIndex != null
                                            ? 'Edit Stock Item'
                                            : 'Add Stock Item'),
                                    style: TextStyle(
                                      fontSize: 18,
                                      fontWeight: FontWeight.bold,
                                      color: textColor,
                                    ),
                                  ),
                                ),
                                IconButton(
                                  icon: const Icon(Icons.close),
                                  onPressed: () => Navigator.pop(context),
                                  color: mutedColor,
                                  style: IconButton.styleFrom(
                                    backgroundColor: dividerColor.withValues(
                                      alpha: 0.2,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),

                            // State 1: Search & Product List
                            if (selectedProduct == null) ...[
                              TextField(
                                onChanged:
                                    (val) =>
                                        setModalState(() => searchQuery = val),
                                style: TextStyle(color: textColor),
                                decoration: InputDecoration(
                                  hintText: 'Search inventory product...',
                                  hintStyle: TextStyle(color: mutedColor),
                                  prefixIcon: Icon(
                                    Icons.search,
                                    color: mutedColor,
                                  ),
                                  filled: true,
                                  fillColor: cardColor,
                                  contentPadding: const EdgeInsets.symmetric(
                                    horizontal: 16,
                                    vertical: 12,
                                  ),
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(12),
                                    borderSide: BorderSide.none,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 12),
                              ConstrainedBox(
                                constraints: BoxConstraints(
                                  maxHeight:
                                      MediaQuery.of(context).size.height *
                                      (isWideDialog ? 0.56 : 0.45),
                                ),
                                child:
                                    filteredProducts.isEmpty
                                        ? Padding(
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 24,
                                          ),
                                          child: Text(
                                            'No inventory products found',
                                            style: TextStyle(color: mutedColor),
                                          ),
                                        )
                                        : ListView.builder(
                                          shrinkWrap: true,
                                          itemCount: filteredProducts.length,
                                          itemBuilder: (context, index) {
                                            final p = filteredProducts[index];
                                            final pId =
                                                p['id'] ?? p['local_id'];
                                            final productName =
                                                p['name']?.toString() ??
                                                'Product';
                                            final productImage =
                                                p['image'] ??
                                                p['images'] ??
                                                p['image_url'] ??
                                                p['photo'];
                                            final hasImage =
                                                ImageHelper.cleanImagePath(
                                                  productImage,
                                                ) !=
                                                null;
                                            final initial =
                                                productName.isNotEmpty
                                                    ? productName[0]
                                                        .toUpperCase()
                                                    : 'P';
                                            final isInCart = _cartItems.any(
                                              (element) =>
                                                  element['product_id'] == pId,
                                            );
                                            final price =
                                                double.tryParse(
                                                  p['price']?.toString() ?? '0',
                                                ) ??
                                                0.0;

                                            return Container(
                                              margin: const EdgeInsets.only(
                                                bottom: 8,
                                              ),
                                              decoration: BoxDecoration(
                                                color: cardColor,
                                                borderRadius:
                                                    BorderRadius.circular(12),
                                                border: Border.all(
                                                  color: dividerColor
                                                      .withValues(alpha: 0.3),
                                                ),
                                              ),
                                              child: ListTile(
                                                dense: true,
                                                contentPadding:
                                                    const EdgeInsets.symmetric(
                                                      horizontal: 14,
                                                      vertical: 8,
                                                    ),
                                                leading: Container(
                                                  width: 54,
                                                  height: 54,
                                                  decoration: BoxDecoration(
                                                    color: bgColor,
                                                    borderRadius:
                                                        BorderRadius.circular(
                                                          12,
                                                        ),
                                                    border: Border.all(
                                                      color: dividerColor
                                                          .withValues(
                                                            alpha: 0.25,
                                                          ),
                                                    ),
                                                    image:
                                                        hasImage
                                                            ? DecorationImage(
                                                              image:
                                                                  ImageHelper.getProductImage(
                                                                    productImage,
                                                                    targetWidth:
                                                                        120,
                                                                    targetHeight:
                                                                        120,
                                                                  ),
                                                              fit: BoxFit.cover,
                                                              onError:
                                                                  (
                                                                    exception,
                                                                    stackTrace,
                                                                  ) {},
                                                            )
                                                            : null,
                                                  ),
                                                  child:
                                                      hasImage
                                                          ? null
                                                          : Center(
                                                            child: Text(
                                                              initial,
                                                              style: const TextStyle(
                                                                color: Color(
                                                                  0xFF10B981,
                                                                ),
                                                                fontSize: 18,
                                                                fontWeight:
                                                                    FontWeight
                                                                        .bold,
                                                              ),
                                                            ),
                                                          ),
                                                ),
                                                title: Text(
                                                  productName,
                                                  style: TextStyle(
                                                    color: textColor,
                                                    fontWeight: FontWeight.bold,
                                                    fontSize: 15,
                                                  ),
                                                ),
                                                subtitle: Padding(
                                                  padding:
                                                      const EdgeInsets.only(
                                                        top: 4.0,
                                                      ),
                                                  child: Column(
                                                    crossAxisAlignment:
                                                        CrossAxisAlignment
                                                            .start,
                                                    children: [
                                                      Text(
                                                        'Category: ${p['category'] ?? 'Uncategorized'}',
                                                        style: TextStyle(
                                                          color: mutedColor,
                                                          fontSize: 12,
                                                        ),
                                                      ),
                                                      const SizedBox(height: 2),
                                                      Text(
                                                        'Selling price: TZS ${_currencyFormatter.format(price)} | Current stock: ${p['stock'] ?? 0} ${p['unit'] ?? ''}',
                                                        style: TextStyle(
                                                          color: mutedColor,
                                                          fontSize: 13,
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                ),
                                                trailing: Icon(
                                                  isInCart
                                                      ? Icons.check_circle
                                                      : Icons
                                                          .add_circle_outline,
                                                  color:
                                                      isInCart
                                                          ? const Color(
                                                            0xFF10B981,
                                                          )
                                                          : const Color(
                                                            0xFF0EA5E9,
                                                          ),
                                                  size: 22,
                                                ),
                                                onTap: () {
                                                  setModalState(() {
                                                    selectedProduct = p;
                                                    currentQty = 1.0;
                                                    currentBuyPrice =
                                                        double.tryParse(
                                                          p['purchase_price']
                                                                  ?.toString() ??
                                                              p['price']
                                                                  ?.toString() ??
                                                              '0',
                                                        ) ??
                                                        0.0;
                                                    qtyController.text = '1';
                                                    priceController.text =
                                                        currentBuyPrice ==
                                                                currentBuyPrice
                                                                    .roundToDouble()
                                                            ? currentBuyPrice
                                                                .toInt()
                                                                .toString()
                                                            : currentBuyPrice
                                                                .toString();
                                                  });
                                                },
                                              ),
                                            );
                                          },
                                        ),
                              ),
                            ]
                            // State 2: Product Configuration Form
                            else ...[
                              // Product Card Info
                              Container(
                                width: double.infinity,
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: cardColor,
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(
                                    color: dividerColor.withValues(alpha: 0.3),
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      selectedProduct!['name'] ?? 'Product',
                                      style: TextStyle(
                                        color: textColor,
                                        fontWeight: FontWeight.bold,
                                        fontSize: 16,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      'Supplier cost: TZS ${_currencyFormatter.format(currentBuyPrice)}',
                                      style: TextStyle(
                                        color: mutedColor,
                                        fontSize: 13,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 16),

                              // Quantity Stepper
                              Align(
                                alignment: Alignment.centerLeft,
                                child: Text(
                                  'Quantity Received',
                                  style: TextStyle(
                                    color: textColor,
                                    fontWeight: FontWeight.w600,
                                    fontSize: 14,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 8),
                              Container(
                                decoration: BoxDecoration(
                                  color: cardColor,
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(
                                    color: dividerColor.withValues(alpha: 0.4),
                                  ),
                                ),
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 4,
                                ),
                                child: Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    IconButton(
                                      icon: const Icon(
                                        Icons.remove_circle_outline,
                                      ),
                                      color:
                                          currentQty > 1
                                              ? const Color(0xFF0EA5E9)
                                              : mutedColor,
                                      onPressed:
                                          currentQty > 1
                                              ? () {
                                                setModalState(() {
                                                  currentQty -= 1;
                                                  qtyController.text =
                                                      currentQty ==
                                                              currentQty
                                                                  .roundToDouble()
                                                          ? currentQty
                                                              .toInt()
                                                              .toString()
                                                          : currentQty
                                                              .toString();
                                                });
                                              }
                                              : null,
                                    ),
                                    SizedBox(
                                      width: 80,
                                      child: TextField(
                                        controller: qtyController,
                                        textAlign: TextAlign.center,
                                        keyboardType:
                                            const TextInputType.numberWithOptions(
                                              decimal: true,
                                            ),
                                        style: TextStyle(
                                          color: textColor,
                                          fontWeight: FontWeight.bold,
                                          fontSize: 18,
                                        ),
                                        decoration: const InputDecoration(
                                          border: InputBorder.none,
                                        ),
                                        onChanged: (val) {
                                          final parsed = double.tryParse(val);
                                          if (parsed != null && parsed > 0) {
                                            setModalState(
                                              () => currentQty = parsed,
                                            );
                                          }
                                        },
                                      ),
                                    ),
                                    IconButton(
                                      icon: const Icon(
                                        Icons.add_circle_outline,
                                      ),
                                      color: const Color(0xFF0EA5E9),
                                      onPressed: () {
                                        setModalState(() {
                                          currentQty += 1;
                                          qtyController.text =
                                              currentQty ==
                                                      currentQty.roundToDouble()
                                                  ? currentQty
                                                      .toInt()
                                                      .toString()
                                                  : currentQty.toString();
                                        });
                                      },
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 16),

                              // Buy Price Input
                              Align(
                                alignment: Alignment.centerLeft,
                                child: Text(
                                  'Supplier Unit Cost',
                                  style: TextStyle(
                                    color: textColor,
                                    fontWeight: FontWeight.w600,
                                    fontSize: 14,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 8),
                              TextField(
                                controller: priceController,
                                keyboardType:
                                    const TextInputType.numberWithOptions(
                                      decimal: true,
                                    ),
                                style: TextStyle(
                                  color: textColor,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                ),
                                onChanged: (val) {
                                  final parsed = double.tryParse(val);
                                  if (parsed != null) {
                                    setModalState(
                                      () => currentBuyPrice = parsed,
                                    );
                                  }
                                },
                                decoration: InputDecoration(
                                  prefixText: 'TZS | ',
                                  prefixStyle: TextStyle(
                                    color: textColor,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 15,
                                  ),
                                  filled: true,
                                  fillColor: cardColor,
                                  contentPadding: const EdgeInsets.symmetric(
                                    horizontal: 16,
                                    vertical: 14,
                                  ),
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(14),
                                    borderSide: BorderSide.none,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 16),

                              if (selectedProduct?['track_serials'] == true ||
                                  selectedProduct?['track_serials'] == 1) ...[
                                // IMEI / Serial Numbers (Optional or Required for Serialized Devices)
                                Row(
                                  mainAxisAlignment:
                                      MainAxisAlignment.spaceBetween,
                                  children: [
                                    Expanded(
                                      child: Text(
                                        'IMEI / Serial Numbers (type or scan, 1 device per line)',
                                        style: TextStyle(
                                          color: textColor,
                                          fontWeight: FontWeight.w600,
                                          fontSize: 13.5,
                                        ),
                                      ),
                                    ),
                                    TextButton.icon(
                                      style: TextButton.styleFrom(
                                        visualDensity: VisualDensity.compact,
                                      ),
                                      onPressed: () async {
                                        final scanned = await Navigator.push<
                                          String
                                        >(
                                          context,
                                          MaterialPageRoute(
                                            builder:
                                                (_) =>
                                                    const BarcodeScannerPage(),
                                          ),
                                        );
                                        if (scanned != null &&
                                            scanned.trim().isNotEmpty) {
                                          final currentText =
                                              serialEntriesController.text
                                                  .trim();
                                          final updated =
                                              currentText.isEmpty
                                                  ? scanned.trim()
                                                  : '$currentText\n${scanned.trim()}';
                                          serialEntriesController.text =
                                              updated;
                                          final linesCount =
                                              updated
                                                  .split(RegExp(r'\r\n|\r|\n'))
                                                  .where(
                                                    (l) => l.trim().isNotEmpty,
                                                  )
                                                  .length;
                                          if (linesCount > currentQty) {
                                            setModalState(() {
                                              currentQty =
                                                  linesCount.toDouble();
                                              qtyController.text =
                                                  linesCount.toString();
                                            });
                                          } else {
                                            setModalState(() {});
                                          }
                                        }
                                      },
                                      icon: const Icon(
                                        Icons.qr_code_scanner_rounded,
                                        size: 17,
                                      ),
                                      label: const Text('Scan IMEI'),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                TextField(
                                  controller: serialEntriesController,
                                  maxLines: 3,
                                  style: TextStyle(
                                    color: textColor,
                                    fontSize: 13.5,
                                  ),
                                  onChanged: (val) {
                                    final linesCount =
                                        val
                                            .split(RegExp(r'\r\n|\r|\n'))
                                            .where((l) => l.trim().isNotEmpty)
                                            .length;
                                    if (linesCount > 0) {
                                      setModalState(() {
                                        currentQty = linesCount.toDouble();
                                        qtyController.text =
                                            linesCount.toString();
                                      });
                                    }
                                  },
                                  decoration: InputDecoration(
                                    hintText:
                                        'Example:\n356789101234567\n356789101234568, 356789101234569',
                                    hintStyle: TextStyle(
                                      color: mutedColor,
                                      fontSize: 12,
                                    ),
                                    filled: true,
                                    fillColor: cardColor,
                                    contentPadding: const EdgeInsets.symmetric(
                                      horizontal: 14,
                                      vertical: 12,
                                    ),
                                    border: OutlineInputBorder(
                                      borderRadius: BorderRadius.circular(14),
                                      borderSide: BorderSide.none,
                                    ),
                                  ),
                                ),
                                const SizedBox(height: 14),
                              ] else ...[
                                Text(
                                  'Barcode / IMEI scanning is not required for this product.',
                                  style: TextStyle(
                                    color: mutedColor,
                                    fontSize: 12,
                                  ),
                                ),
                                const SizedBox(height: 14),
                              ],
                              // Subtotal
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    'Line Stock Cost',
                                    style: TextStyle(
                                      color: mutedColor,
                                      fontWeight: FontWeight.w600,
                                      fontSize: 14,
                                    ),
                                  ),
                                  Text(
                                    'TZS ${_currencyFormatter.format(subtotal)}',
                                    style: TextStyle(
                                      color: textColor,
                                      fontWeight: FontWeight.w900,
                                      fontSize: 16,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 20),

                              // Action Button
                              SizedBox(
                                width: double.infinity,
                                height: 50,
                                child: ElevatedButton(
                                  onPressed: () {
                                    final pId =
                                        selectedProduct!['id'] ??
                                        selectedProduct!['local_id'];
                                    final tracksDevices =
                                        selectedProduct?['track_serials'] ==
                                            true ||
                                        selectedProduct?['track_serials'] == 1;
                                    final serialEntries =
                                        tracksDevices
                                            ? serialEntriesController.text
                                                .trim()
                                            : '';
                                    setState(() {
                                      if (activeCartIndex != null) {
                                        _cartItems[activeCartIndex]['quantity'] =
                                            currentQty;
                                        _cartItems[activeCartIndex]['buy_price'] =
                                            currentBuyPrice;
                                        _cartItems[activeCartIndex]['serial_entries'] =
                                            serialEntries;
                                      } else {
                                        final existingIdx = _cartItems
                                            .indexWhere(
                                              (item) =>
                                                  item['product_id'] == pId,
                                            );
                                        if (existingIdx != -1) {
                                          _cartItems[existingIdx]['quantity'] +=
                                              currentQty;
                                          _cartItems[existingIdx]['buy_price'] =
                                              currentBuyPrice;
                                          if (serialEntries.isNotEmpty) {
                                            final prev =
                                                _cartItems[existingIdx]['serial_entries']
                                                    ?.toString()
                                                    .trim() ??
                                                '';
                                            _cartItems[existingIdx]['serial_entries'] =
                                                prev.isEmpty
                                                    ? serialEntries
                                                    : '$prev\n$serialEntries';
                                          }
                                        } else {
                                          _cartItems.add({
                                            'product_id': pId,
                                            'track_serials': tracksDevices,
                                            'local_id':
                                                selectedProduct!['local_id'],
                                            'name': selectedProduct!['name'],
                                            'category':
                                                selectedProduct!['category'],
                                            'quantity': currentQty,
                                            'buy_price': currentBuyPrice,
                                            'serial_entries': serialEntries,
                                          });
                                        }
                                      }
                                      _syncPaidInputIfFull();
                                    });
                                    Navigator.pop(context);
                                  },
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: const Color(0xFF0EA5E9),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(14),
                                    ),
                                    elevation: 0,
                                  ),
                                  child: Text(
                                    activeCartIndex != null
                                        ? 'Update Stock Item'
                                        : 'Add to Purchase',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 16,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            );
          },
        );
      },
    );
  }

  void _showReceiveDialog() {
    final TextEditingController amountController = TextEditingController(
      text: _grandTotal.toString(),
    );
    DateTime? selectedDueDate;
    showDialog(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (ctx, setDialogState) {
            final paidVal =
                double.tryParse(amountController.text.trim()) ?? 0.0;
            final hasBalanceDue = paidVal < _grandTotal && _grandTotal > 0;
            return AlertDialog(
              title: const Text('Receive Purchase Stock'),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Record the amount paid for this stock purchase:',
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: amountController,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      onChanged: (_) => setDialogState(() {}),
                      decoration: const InputDecoration(
                        labelText: 'Amount Paid to Supplier',
                        border: OutlineInputBorder(),
                        prefixText: 'Tsh ',
                      ),
                    ),
                    if (hasBalanceDue) ...[
                      const SizedBox(height: 12),
                      Text(
                        'Balance Due: TZS ${_currencyFormatter.format(_grandTotal - paidVal)}',
                        style: const TextStyle(
                          color: Color(0xFFEF4444),
                          fontWeight: FontWeight.w700,
                          fontSize: 13,
                        ),
                      ),
                      const SizedBox(height: 12),
                      InkWell(
                        onTap: () async {
                          final picked = await showDatePicker(
                            context: ctx,
                            initialDate:
                                selectedDueDate ??
                                DateTime.now().add(const Duration(days: 7)),
                            firstDate: DateTime(2020),
                            lastDate: DateTime(2035),
                          );
                          if (picked != null) {
                            setDialogState(() => selectedDueDate = picked);
                          }
                        },
                        child: InputDecorator(
                          decoration: const InputDecoration(
                            labelText: 'Supplier Payment Due Date (Optional)',
                            border: OutlineInputBorder(),
                            isDense: true,
                            suffixIcon: Icon(Icons.calendar_today, size: 18),
                          ),
                          child: Text(
                            selectedDueDate != null
                                ? DateFormat(
                                  'yyyy-MM-dd',
                                ).format(selectedDueDate!)
                                : 'Select due date',
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(ctx),
                  child: const Text('Cancel'),
                ),
                ElevatedButton(
                  onPressed: () {
                    Navigator.pop(ctx);
                    final paid = double.tryParse(amountController.text) ?? 0.0;
                    _savePurchase(
                      storeStatus: 'active',
                      paidAmount: paid,
                      dueDate:
                          selectedDueDate != null
                              ? DateFormat(
                                'yyyy-MM-dd',
                              ).format(selectedDueDate!)
                              : null,
                    );
                  },
                  child: const Text('Confirm'),
                ),
              ],
            );
          },
        );
      },
    );
  }

  Future<void> _savePurchase({
    String storeStatus = 'active',
    double? paidAmount,
    String? dueDate,
  }) async {
    if (_cartItems.isEmpty || _isSaving) return;

    setState(() => _isSaving = true);

    try {
      final branchId = _branchId ?? _owner?.branchId;
      if (branchId == null) {
        throw StateError('Select a branch before saving a purchase.');
      }

      final requestedPaid =
          _canPaySupplier
              ? (paidAmount ?? _paidAmount).clamp(0.0, _grandTotal)
              : 0.0;
      final actualPaid = _isEnterpriseFinance ? 0.0 : requestedPaid;
      String paymentStatus = 'due';
      if (requestedPaid >= _grandTotal && _grandTotal > 0) {
        paymentStatus = 'paid';
      } else if (requestedPaid > 0) {
        paymentStatus = 'partial';
      }

      final effectiveDueDate =
          dueDate ??
          ((_grandTotal - requestedPaid) > 0.005
              ? DateFormat('yyyy-MM-dd').format(
                _selectedDueDate ?? _selectedDate.add(const Duration(days: 30)),
              )
              : null);

      final purchaseData = {
        'branch_id': branchId,
        'supplier_id': _selectedSupplier?.id,
        'supplier_name': _selectedSupplier?.name ?? 'Walk-in',
        'purchase_date': DateFormat('yyyy-MM-dd').format(_selectedDate),
        if (effectiveDueDate != null && effectiveDueDate.isNotEmpty)
          'due_date': effectiveDueDate,
        'subtotal': _subTotal,
        'discount': _discount,
        'tax': _taxRate,
        'total': _grandTotal,
        'paid_amount': actualPaid,
        'payment_status': paymentStatus,
        'status': paymentStatus,
        'payment_method': _paymentMethod,
        'note': _noteController.text.trim(),
        'items':
            _cartItems
                .map(
                  (i) => {
                    'product_id': i['product_id'],
                    'quantity': i['quantity'],
                    'buy_price': i['buy_price'],
                    if (i['serial_entries'] != null &&
                        i['serial_entries'].toString().trim().isNotEmpty)
                      'serial_entries': i['serial_entries'].toString().trim(),
                  },
                )
                .toList(),
        'store_status': storeStatus,
      };

      final rawId =
          widget.editPurchase?['id'] ??
          widget.editPurchase?['raw_purchase']?['id'];
      final purchaseId = int.tryParse(rawId?.toString() ?? '');
      if (widget.editPurchase != null &&
          (purchaseId == null || purchaseId <= 0)) {
        throw StateError('Sync this draft before receiving it.');
      }
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Saving purchase online...'),
          duration: Duration(seconds: 30),
        ),
      );
      final result =
          purchaseId == null
              ? await ProductApiService.savePurchaseToBackend(purchaseData)
              : await ProductApiService.updatePurchaseToBackend(
                purchaseId,
                purchaseData,
              );
      if (!mounted) return;
      ScaffoldMessenger.of(context).hideCurrentSnackBar();
      if (!result.isSuccess) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              result.errorDetails?.startsWith('network:') == true
                  ? 'Purchase & supplier payment require an active internet connection (Online only).'
                  : (result.message ??
                      'Purchase could not be saved. Your entries are still here.'),
            ),
            backgroundColor: Colors.red,
          ),
        );
        return;
      }

      if (_isEnterpriseFinance &&
          storeStatus == 'active' &&
          requestedPaid > 0.005) {
        final savedPurchaseId =
            int.tryParse(
              (result.data?['data']?['id'] ?? result.data?['id'] ?? purchaseId)
                      ?.toString() ??
                  '',
            ) ??
            0;
        if (savedPurchaseId > 0) {
          final payRes = await ProductApiService.addPaymentToPurchase(
            purchaseId: savedPurchaseId,
            amount: requestedPaid,
            method: _paymentMethod,
            paidAt: DateFormat('yyyy-MM-dd').format(_selectedDate),
            note: 'Initial payment recorded online via app',
          );
          if (!mounted) return;
          if (!payRes.isSuccess) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(
                  'Stock saved, but payment could not be completed: ${payRes.message ?? 'Check connection and pay via Purchases.'}',
                ),
                backgroundColor: Colors.orange,
              ),
            );
          }
        }
      }

      // Refresh from the server so cached quantities include exactly the received stock.
      var stockRefreshed = false;
      try {
        final products = await ProductApiService.fetchProductsFromBackend(
          branchId: branchId,
        ).timeout(const Duration(seconds: 15));
        if (products.isSuccess && products.data != null) {
          await _dbHelper.syncProductsFromBackend(
            products.data!,
            branchId: branchId,
          );
          stockRefreshed = true;
        }
      } catch (_) {
        // The purchase is confirmed even if refreshing the local inventory fails.
      }
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            stockRefreshed
                ? 'Purchase saved and stock updated.'
                : 'Purchase saved. Refresh inventory to load the latest stock.',
          ),
          backgroundColor: Colors.green,
        ),
      );
      Navigator.pop(context, true);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Error: $e')));
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  Widget _buildDesktopPurchaseHeader(Color cardColor, Color textColor) {
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final itemCount = _cartItems.length;
    final supplierName = _selectedSupplier?.name ?? 'No supplier selected';

    return Container(
      padding: const EdgeInsets.fromLTRB(24, 18, 24, 18),
      decoration: BoxDecoration(
        color: cardColor,
        border: Border(
          bottom: BorderSide(color: dividerColor.withValues(alpha: 0.6)),
        ),
      ),
      child: Row(
        children: [
          IconButton(
            tooltip: 'Back',
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back_rounded),
            color: textColor,
          ),
          const SizedBox(width: 10),
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: const Color(0xFF10B981).withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Icon(
              Icons.inventory_2_outlined,
              color: Color(0xFF10B981),
              size: 22,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Add Stock Purchase',
                  style: TextStyle(
                    color: textColor,
                    fontWeight: FontWeight.w900,
                    fontSize: 20,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  '$supplierName | $itemCount item${itemCount == 1 ? '' : 's'} | TZS ${_currencyFormatter.format(_grandTotal)}',
                  style: TextStyle(
                    color: mutedColor,
                    fontSize: 13,
                    fontWeight: FontWeight.w500,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          _buildHeaderMetric(
            label: 'Items Cost',
            value: 'TZS ${_currencyFormatter.format(_subTotal)}',
            icon: Icons.receipt_long_outlined,
            color: const Color(0xFF0EA5E9),
          ),
          const SizedBox(width: 10),
          _buildHeaderMetric(
            label: 'Stock Total',
            value: 'TZS ${_currencyFormatter.format(_grandTotal)}',
            icon: Icons.payments_outlined,
            color: const Color(0xFF10B981),
          ),
        ],
      ),
    );
  }

  Widget _buildHeaderMetric({
    required String label,
    required String value,
    required IconData icon,
    required Color color,
  }) {
    return Container(
      constraints: const BoxConstraints(minWidth: 170),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: color.withValues(alpha: 0.18)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                label,
                style: TextStyle(
                  color: ThemeHelper.textMuted(context),
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: TextStyle(
                  color: ThemeHelper.textColor(context),
                  fontSize: 13,
                  fontWeight: FontWeight.w900,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final isDesktop = MediaQuery.sizeOf(context).width >= 900;

    final pageScaffold = Scaffold(
      backgroundColor: bgColor,
      resizeToAvoidBottomInset: true,
      appBar:
          isDesktop
              ? null
              : AppBar(
                backgroundColor: cardColor,
                elevation: 0,
                scrolledUnderElevation: 0,
                title: const Text(
                  'Add Stock Purchase',
                  style: TextStyle(fontWeight: FontWeight.bold, fontSize: 19),
                ),
                centerTitle: true,
              ),
      body:
          _isLoading
              ? const Center(child: CircularProgressIndicator())
              : Column(
                children: [
                  if (isDesktop)
                    _buildDesktopPurchaseHeader(cardColor, textColor),
                  Expanded(
                    child: Align(
                      alignment: Alignment.topCenter,
                      child: ConstrainedBox(
                        constraints: BoxConstraints(
                          maxWidth: isDesktop ? 1180 : double.infinity,
                        ),
                        child: CustomScrollView(
                          slivers: [
                            SliverPadding(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 16,
                                vertical: 14,
                              ),
                              sliver: SliverList(
                                delegate: SliverChildListDelegate([
                                  // Compact Purchase Details Section
                                  Text(
                                    'Stock Purchase Details',
                                    style: TextStyle(
                                      color: textColor,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 16,
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 14,
                                      vertical: 10,
                                    ),
                                    decoration: BoxDecoration(
                                      color: cardColor,
                                      borderRadius: BorderRadius.circular(16),
                                      border: Border.all(
                                        color: ThemeHelper.dividerColor(
                                          context,
                                        ).withValues(alpha: 0.4),
                                      ),
                                    ),
                                    child: Column(
                                      children: [
                                        // Date Row
                                        InkWell(
                                          onTap: _selectDate,
                                          borderRadius: BorderRadius.circular(
                                            8,
                                          ),
                                          child: Padding(
                                            padding: const EdgeInsets.symmetric(
                                              vertical: 6,
                                            ),
                                            child: Row(
                                              children: [
                                                const Icon(
                                                  Icons.calendar_today_outlined,
                                                  size: 18,
                                                  color: Color(0xFF0EA5E9),
                                                ),
                                                const SizedBox(width: 10),
                                                Text(
                                                  'Purchase Date',
                                                  style: TextStyle(
                                                    color:
                                                        ThemeHelper.textMuted(
                                                          context,
                                                        ),
                                                    fontSize: 14,
                                                  ),
                                                ),
                                                const Spacer(),
                                                Text(
                                                  DateFormat(
                                                    'MMM dd, yyyy',
                                                  ).format(_selectedDate),
                                                  style: TextStyle(
                                                    color: textColor,
                                                    fontWeight: FontWeight.w600,
                                                    fontSize: 14,
                                                  ),
                                                ),
                                                const SizedBox(width: 4),
                                                Icon(
                                                  Icons.chevron_right,
                                                  size: 18,
                                                  color: ThemeHelper.textMuted(
                                                    context,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ),
                                        Divider(
                                          height: 12,
                                          color: ThemeHelper.dividerColor(
                                            context,
                                          ).withValues(alpha: 0.3),
                                        ),
                                        // Supplier Picker Row
                                        InkWell(
                                          onTap: _showSupplierPickerModal,
                                          borderRadius: BorderRadius.circular(
                                            8,
                                          ),
                                          child: Padding(
                                            padding: const EdgeInsets.symmetric(
                                              vertical: 6,
                                            ),
                                            child: Row(
                                              children: [
                                                const Icon(
                                                  Icons.storefront_outlined,
                                                  size: 18,
                                                  color: Color(0xFF8B5CF6),
                                                ),
                                                const SizedBox(width: 10),
                                                Text(
                                                  'Stock Supplier',
                                                  style: TextStyle(
                                                    color:
                                                        ThemeHelper.textMuted(
                                                          context,
                                                        ),
                                                    fontSize: 14,
                                                  ),
                                                ),
                                                const Spacer(),
                                                Text(
                                                  _selectedSupplier?.name ??
                                                      'Select Supplier',
                                                  style: TextStyle(
                                                    color:
                                                        _selectedSupplier !=
                                                                null
                                                            ? textColor
                                                            : ThemeHelper.textMuted(
                                                              context,
                                                            ),
                                                    fontWeight: FontWeight.w600,
                                                    fontSize: 14,
                                                  ),
                                                ),
                                                const SizedBox(width: 4),
                                                Icon(
                                                  Icons.chevron_right,
                                                  size: 18,
                                                  color: ThemeHelper.textMuted(
                                                    context,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ),
                                        Divider(
                                          color: ThemeHelper.dividerColor(
                                            context,
                                          ).withValues(alpha: 0.4),
                                        ),
                                        Padding(
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 4,
                                          ),
                                          child: Row(
                                            crossAxisAlignment:
                                                CrossAxisAlignment.start,
                                            children: [
                                              const Icon(
                                                Icons.notes_outlined,
                                                size: 18,
                                                color: Color(0xFF10B981),
                                              ),
                                              const SizedBox(width: 10),
                                              Expanded(
                                                child: TextField(
                                                  controller: _noteController,
                                                  maxLines: 2,
                                                  style: TextStyle(
                                                    color: textColor,
                                                    fontSize: 13,
                                                  ),
                                                  decoration: InputDecoration(
                                                    hintText:
                                                        'Supplier invoice, delivery note, or receiving notes...',
                                                    hintStyle: TextStyle(
                                                      color:
                                                          ThemeHelper.textMuted(
                                                            context,
                                                          ),
                                                      fontSize: 13,
                                                    ),
                                                    border: InputBorder.none,
                                                    isDense: true,
                                                    contentPadding:
                                                        EdgeInsets.zero,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(height: 20),

                                  // Products Section Header
                                  Row(
                                    mainAxisAlignment:
                                        MainAxisAlignment.spaceBetween,
                                    children: [
                                      Text(
                                        'Stock Items',
                                        style: TextStyle(
                                          color: textColor,
                                          fontWeight: FontWeight.bold,
                                          fontSize: 16,
                                        ),
                                      ),
                                      TextButton.icon(
                                        onPressed: _showAddProductModal,
                                        icon: const Icon(
                                          Icons.add,
                                          size: 18,
                                          color: Color(0xFF0EA5E9),
                                        ),
                                        label: const Text(
                                          'Add Item',
                                          style: TextStyle(
                                            color: Color(0xFF0EA5E9),
                                            fontWeight: FontWeight.bold,
                                            fontSize: 14,
                                          ),
                                        ),
                                        style: TextButton.styleFrom(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 12,
                                            vertical: 4,
                                          ),
                                          minimumSize: Size.zero,
                                          tapTargetSize:
                                              MaterialTapTargetSize.shrinkWrap,
                                          backgroundColor: const Color(
                                            0xFF0EA5E9,
                                          ).withValues(alpha: 0.1),
                                          shape: RoundedRectangleBorder(
                                            borderRadius: BorderRadius.circular(
                                              16,
                                            ),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  if (_cartItems.isEmpty)
                                    Container(
                                      width: double.infinity,
                                      padding: const EdgeInsets.symmetric(
                                        vertical: 18,
                                      ),
                                      decoration: BoxDecoration(
                                        color: cardColor,
                                        borderRadius: BorderRadius.circular(16),
                                        border: Border.all(
                                          color: ThemeHelper.dividerColor(
                                            context,
                                          ).withValues(alpha: 0.3),
                                        ),
                                      ),
                                      child: Column(
                                        children: [
                                          Icon(
                                            Icons.shopping_bag_outlined,
                                            size: 32,
                                            color: ThemeHelper.textMuted(
                                              context,
                                            ).withValues(alpha: 0.5),
                                          ),
                                          const SizedBox(height: 6),
                                          Text(
                                            'No stock items selected yet',
                                            style: TextStyle(
                                              color: ThemeHelper.textMuted(
                                                context,
                                              ),
                                              fontSize: 14,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                ]),
                              ),
                            ),

                            if (_cartItems.isNotEmpty)
                              SliverPadding(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 16,
                                ),
                                sliver: SliverList(
                                  delegate: SliverChildBuilderDelegate((
                                    context,
                                    index,
                                  ) {
                                    final item = _cartItems[index];
                                    final qty =
                                        (item['quantity'] as num).toDouble();
                                    final price =
                                        (item['buy_price'] as num).toDouble();
                                    final subtotal = qty * price;
                                    final pName =
                                        item['name'] ??
                                        item['product_name'] ??
                                        'Product';

                                    return Container(
                                      margin: const EdgeInsets.only(bottom: 8),
                                      decoration: BoxDecoration(
                                        color: cardColor,
                                        borderRadius: BorderRadius.circular(14),
                                        border: Border.all(
                                          color: ThemeHelper.dividerColor(
                                            context,
                                          ).withValues(alpha: 0.3),
                                        ),
                                      ),
                                      child: Padding(
                                        padding: const EdgeInsets.all(12),
                                        child: Row(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                    pName,
                                                    style: TextStyle(
                                                      color: textColor,
                                                      fontWeight:
                                                          FontWeight.bold,
                                                      fontSize: 15,
                                                    ),
                                                    maxLines: 1,
                                                    overflow:
                                                        TextOverflow.ellipsis,
                                                  ),
                                                  const SizedBox(height: 4),
                                                  Row(
                                                    children: [
                                                      Text(
                                                        'Received: ${qty.toString().replaceAll(RegExp(r'([.]*0)(?!.*\d)'), '')}',
                                                        style: TextStyle(
                                                          color:
                                                              ThemeHelper.textMuted(
                                                                context,
                                                              ),
                                                          fontSize: 13,
                                                          fontWeight:
                                                              FontWeight.w500,
                                                        ),
                                                      ),
                                                      const SizedBox(width: 16),
                                                      Text(
                                                        'Cost: TZS ${_currencyFormatter.format(price)}',
                                                        style: TextStyle(
                                                          color:
                                                              ThemeHelper.textMuted(
                                                                context,
                                                              ),
                                                          fontSize: 13,
                                                        ),
                                                      ),
                                                    ],
                                                  ),
                                                  if (item['serial_entries'] !=
                                                          null &&
                                                      item['serial_entries']
                                                          .toString()
                                                          .trim()
                                                          .isNotEmpty) ...[
                                                    const SizedBox(height: 6),
                                                    Container(
                                                      padding:
                                                          const EdgeInsets.symmetric(
                                                            horizontal: 8,
                                                            vertical: 3,
                                                          ),
                                                      decoration: BoxDecoration(
                                                        color: const Color(
                                                          0xFF1264F4,
                                                        ).withValues(
                                                          alpha: 0.1,
                                                        ),
                                                        borderRadius:
                                                            BorderRadius.circular(
                                                              6,
                                                            ),
                                                      ),
                                                      child: Text(
                                                        'IMEI/SN: ${item['serial_entries'].toString().split(RegExp(r'\r\n|\r|\n')).where((l) => l.trim().isNotEmpty).length} recorded',
                                                        style: const TextStyle(
                                                          color: Color(
                                                            0xFF1264F4,
                                                          ),
                                                          fontSize: 11.5,
                                                          fontWeight:
                                                              FontWeight.w600,
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                ],
                                              ),
                                            ),
                                            Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.end,
                                              children: [
                                                Text(
                                                  _currencyFormatter.format(
                                                    subtotal,
                                                  ),
                                                  style: TextStyle(
                                                    color: textColor,
                                                    fontWeight: FontWeight.bold,
                                                    fontSize: 15,
                                                  ),
                                                ),
                                                const SizedBox(height: 2),
                                                Row(
                                                  mainAxisSize:
                                                      MainAxisSize.min,
                                                  children: [
                                                    InkWell(
                                                      onTap: () {
                                                        _showAddProductModal(
                                                          editCartIndex: index,
                                                        );
                                                      },
                                                      child: Padding(
                                                        padding:
                                                            const EdgeInsets.fromLTRB(
                                                              4,
                                                              2,
                                                              8,
                                                              2,
                                                            ),
                                                        child: Text(
                                                          'Edit',
                                                          style: TextStyle(
                                                            color: const Color(
                                                              0xFF0EA5E9,
                                                            ),
                                                            fontSize: 12,
                                                            fontWeight:
                                                                FontWeight.w600,
                                                          ),
                                                        ),
                                                      ),
                                                    ),
                                                    InkWell(
                                                      onTap: () {
                                                        setState(() {
                                                          _cartItems.removeAt(
                                                            index,
                                                          );
                                                          _syncPaidInputIfFull();
                                                        });
                                                      },
                                                      child: const Padding(
                                                        padding:
                                                            EdgeInsets.fromLTRB(
                                                              4,
                                                              2,
                                                              0,
                                                              2,
                                                            ),
                                                        child: Icon(
                                                          Icons.delete_outline,
                                                          size: 18,
                                                          color: Color(
                                                            0xFFEF4444,
                                                          ),
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ],
                                            ),
                                          ],
                                        ),
                                      ),
                                    );
                                  }, childCount: _cartItems.length),
                                ),
                              ),

                            // Subtotal breakdown & Grand total section
                            SliverToBoxAdapter(
                              child: Padding(
                                padding: const EdgeInsets.fromLTRB(
                                  16,
                                  12,
                                  16,
                                  20,
                                ),
                                child: Container(
                                  padding: const EdgeInsets.all(14),
                                  decoration: BoxDecoration(
                                    color: cardColor,
                                    borderRadius: BorderRadius.circular(16),
                                    border: Border.all(
                                      color: ThemeHelper.dividerColor(
                                        context,
                                      ).withValues(alpha: 0.3),
                                    ),
                                  ),
                                  child: Column(
                                    children: [
                                      Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            'Items Cost',
                                            style: TextStyle(
                                              color: ThemeHelper.textMuted(
                                                context,
                                              ),
                                              fontSize: 13,
                                            ),
                                          ),
                                          Text(
                                            _currencyFormatter.format(
                                              _subTotal,
                                            ),
                                            style: TextStyle(
                                              color: textColor,
                                              fontSize: 13,
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 6),
                                      InkWell(
                                        onTap: _editDiscountDialog,
                                        child: Padding(
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 4.0,
                                          ),
                                          child: Row(
                                            mainAxisAlignment:
                                                MainAxisAlignment.spaceBetween,
                                            children: [
                                              Row(
                                                children: [
                                                  Text(
                                                    'Supplier Discount',
                                                    style: TextStyle(
                                                      color:
                                                          ThemeHelper.textMuted(
                                                            context,
                                                          ),
                                                      fontSize: 13,
                                                    ),
                                                  ),
                                                  const SizedBox(width: 4),
                                                  Icon(
                                                    Icons.edit,
                                                    size: 14,
                                                    color:
                                                        Theme.of(
                                                          context,
                                                        ).primaryColor,
                                                  ),
                                                ],
                                              ),
                                              Text(
                                                '-${_currencyFormatter.format(_discount)}',
                                                style: TextStyle(
                                                  color: Colors.redAccent,
                                                  fontSize: 13,
                                                  fontWeight: FontWeight.w600,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                      const SizedBox(height: 6),
                                      InkWell(
                                        onTap: _editTaxDialog,
                                        child: Padding(
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 4.0,
                                          ),
                                          child: Row(
                                            mainAxisAlignment:
                                                MainAxisAlignment.spaceBetween,
                                            children: [
                                              Row(
                                                children: [
                                                  Text(
                                                    'Purchase Tax (${_taxRate.toStringAsFixed(_taxRate % 1 == 0 ? 0 : 2)}%)',
                                                    style: TextStyle(
                                                      color:
                                                          ThemeHelper.textMuted(
                                                            context,
                                                          ),
                                                      fontSize: 13,
                                                    ),
                                                  ),
                                                  const SizedBox(width: 4),
                                                  Icon(
                                                    Icons.edit,
                                                    size: 14,
                                                    color:
                                                        Theme.of(
                                                          context,
                                                        ).primaryColor,
                                                  ),
                                                ],
                                              ),
                                              Text(
                                                '+${_currencyFormatter.format(_taxAmount)}',
                                                style: TextStyle(
                                                  color: textColor,
                                                  fontSize: 13,
                                                  fontWeight: FontWeight.w600,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                      Divider(
                                        height: 16,
                                        color: ThemeHelper.dividerColor(
                                          context,
                                        ).withValues(alpha: 0.3),
                                      ),
                                      Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            'Grand Total',
                                            style: TextStyle(
                                              color: textColor,
                                              fontSize: 15,
                                              fontWeight: FontWeight.bold,
                                            ),
                                          ),
                                          Text(
                                            'TZS ${_currencyFormatter.format(_grandTotal)}',
                                            style: TextStyle(
                                              color: textColor,
                                              fontSize: 17,
                                              fontWeight: FontWeight.w900,
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 14),
                                      Container(
                                        width: double.infinity,
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 10,
                                          vertical: 8,
                                        ),
                                        margin: const EdgeInsets.only(
                                          bottom: 12,
                                        ),
                                        decoration: BoxDecoration(
                                          color: const Color(
                                            0xFF10B981,
                                          ).withValues(alpha: 0.1),
                                          borderRadius: BorderRadius.circular(
                                            10,
                                          ),
                                          border: Border.all(
                                            color: const Color(
                                              0xFF10B981,
                                            ).withValues(alpha: 0.25),
                                          ),
                                        ),
                                        child: Row(
                                          children: const [
                                            Icon(
                                              Icons.cloud_done_outlined,
                                              size: 16,
                                              color: Color(0xFF10B981),
                                            ),
                                            SizedBox(width: 8),
                                            Expanded(
                                              child: Text(
                                                'Online Only — Purchases and supplier payments are saved directly on the server.',
                                                style: TextStyle(
                                                  fontSize: 11.5,
                                                  fontWeight: FontWeight.w600,
                                                  color: Color(0xFF10B981),
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                      if (_canPaySupplier) ...[
                                        Align(
                                          alignment: Alignment.centerLeft,
                                          child: Text(
                                            'Amount Paid',
                                            style: TextStyle(
                                              color: textColor,
                                              fontSize: 13,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                        ),
                                        const SizedBox(height: 8),
                                        Container(
                                          padding: const EdgeInsets.all(3),
                                          decoration: BoxDecoration(
                                            color: ThemeHelper.bgColor(context),
                                            borderRadius:
                                                BorderRadius.circular(10),
                                            border: Border.all(
                                              color: ThemeHelper.dividerColor(
                                                context,
                                              ).withValues(alpha: 0.4),
                                            ),
                                          ),
                                          child: Row(
                                            children: [
                                              Expanded(
                                                child: InkWell(
                                                  onTap: () {
                                                    setState(() {
                                                      _payInFull = true;
                                                      _payLaterSelected = false;
                                                      _syncPaidInputIfFull();
                                                    });
                                                  },
                                                  borderRadius:
                                                      BorderRadius.circular(8),
                                                  child: Container(
                                                    padding:
                                                        const EdgeInsets.symmetric(
                                                          vertical: 8,
                                                        ),
                                                    decoration: BoxDecoration(
                                                      color:
                                                          _payInFull
                                                              ? cardColor
                                                              : Colors
                                                                  .transparent,
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            8,
                                                          ),
                                                      boxShadow:
                                                          _payInFull
                                                              ? [
                                                                BoxShadow(
                                                                  color: Colors
                                                                      .black
                                                                      .withValues(
                                                                        alpha:
                                                                            0.08,
                                                                      ),
                                                                  blurRadius: 3,
                                                                  offset:
                                                                      const Offset(
                                                                        0,
                                                                        1,
                                                                      ),
                                                                ),
                                                              ]
                                                              : null,
                                                    ),
                                                    alignment: Alignment.center,
                                                    child: Text(
                                                      'Pay in Full',
                                                      style: TextStyle(
                                                        color:
                                                            _payInFull
                                                                ? textColor
                                                                : ThemeHelper.textMuted(
                                                                  context,
                                                                ),
                                                        fontWeight:
                                                            _payInFull
                                                                ? FontWeight
                                                                    .w700
                                                                : FontWeight
                                                                    .w500,
                                                        fontSize: 12.5,
                                                      ),
                                                    ),
                                                  ),
                                                ),
                                              ),
                                              Expanded(
                                                child: InkWell(
                                                  onTap: () {
                                                    setState(() {
                                                      _payInFull = false;
                                                      _payLaterSelected = true;
                                                      _paidAmountController
                                                          .text = '0';
                                                    });
                                                  },
                                                  borderRadius:
                                                      BorderRadius.circular(8),
                                                  child: Container(
                                                    padding:
                                                        const EdgeInsets.symmetric(
                                                          vertical: 8,
                                                        ),
                                                    decoration: BoxDecoration(
                                                      color:
                                                          _payLaterSelected
                                                              ? cardColor
                                                              : Colors
                                                                  .transparent,
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            8,
                                                          ),
                                                      boxShadow:
                                                          _payLaterSelected
                                                              ? [
                                                                BoxShadow(
                                                                  color: Colors
                                                                      .black
                                                                      .withValues(
                                                                        alpha:
                                                                            0.08,
                                                                      ),
                                                                  blurRadius: 3,
                                                                  offset:
                                                                      const Offset(
                                                                        0,
                                                                        1,
                                                                      ),
                                                                ),
                                                              ]
                                                              : null,
                                                    ),
                                                    alignment: Alignment.center,
                                                    child: Text(
                                                      'Pay Later (Credit)',
                                                      style: TextStyle(
                                                        color:
                                                            _payLaterSelected
                                                                ? textColor
                                                                : ThemeHelper.textMuted(
                                                                  context,
                                                                ),
                                                        fontWeight:
                                                            _payLaterSelected
                                                                ? FontWeight
                                                                    .w700
                                                                : FontWeight
                                                                    .w500,
                                                        fontSize: 12.5,
                                                      ),
                                                    ),
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                        const SizedBox(height: 10),
                                        TextField(
                                          controller: _paidAmountController,
                                          keyboardType:
                                              const TextInputType.numberWithOptions(
                                                decimal: true,
                                              ),
                                          textAlign: TextAlign.end,
                                          style: TextStyle(
                                            color: textColor,
                                            fontWeight: FontWeight.w700,
                                            fontSize: 14,
                                          ),
                                          onChanged: (_) {
                                            setState(() {
                                              _payInFull = false;
                                              _payLaterSelected = false;
                                            });
                                          },
                                          decoration: InputDecoration(
                                            prefixIcon: Padding(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    horizontal: 12,
                                                    vertical: 12,
                                                  ),
                                              child: Text(
                                                'TZS',
                                                style: TextStyle(
                                                  color: ThemeHelper.textMuted(
                                                    context,
                                                  ),
                                                  fontWeight: FontWeight.w600,
                                                  fontSize: 13,
                                                ),
                                              ),
                                            ),
                                            prefixIconConstraints:
                                                const BoxConstraints(
                                                  minWidth: 0,
                                                  minHeight: 0,
                                                ),
                                            isDense: true,
                                            contentPadding:
                                                const EdgeInsets.symmetric(
                                                  horizontal: 12,
                                                  vertical: 11,
                                                ),
                                            border: OutlineInputBorder(
                                              borderRadius:
                                                  BorderRadius.circular(10),
                                            ),
                                          ),
                                        ),
                                        if (_paidAmount > 0) ...[
                                          const SizedBox(height: 10),
                                          DropdownButtonFormField<String>(
                                            value: _paymentMethod,
                                            decoration: InputDecoration(
                                              labelText: 'Payment Method',
                                              isDense: true,
                                              border: OutlineInputBorder(
                                                borderRadius:
                                                    BorderRadius.circular(10),
                                              ),
                                            ),
                                            items: [
                                              const DropdownMenuItem(
                                                value: 'cash',
                                                child: Text('Cash'),
                                              ),
                                              const DropdownMenuItem(
                                                value: 'bank',
                                                child: Text('Bank'),
                                              ),
                                              const DropdownMenuItem(
                                                value: 'mobile_money',
                                                child: Text('Mobile Money'),
                                              ),
                                              if (!_isEnterpriseFinance)
                                                const DropdownMenuItem(
                                                  value: 'cheque',
                                                  child: Text('Cheque'),
                                                ),
                                            ],
                                            onChanged: (val) {
                                              if (val != null) {
                                                setState(
                                                  () => _paymentMethod = val,
                                                );
                                              }
                                            },
                                          ),
                                        ],
                                      ] else ...[
                                        Container(
                                          width: double.infinity,
                                          padding: const EdgeInsets.all(10),
                                          decoration: BoxDecoration(
                                            color: ThemeHelper.bgColor(context),
                                            borderRadius:
                                                BorderRadius.circular(10),
                                            border: Border.all(
                                              color: ThemeHelper.dividerColor(
                                                context,
                                              ).withValues(alpha: 0.4),
                                            ),
                                          ),
                                          child: Row(
                                            children: [
                                              Icon(
                                                Icons.lock_outline_rounded,
                                                size: 16,
                                                color: ThemeHelper.textMuted(
                                                  context,
                                                ),
                                              ),
                                              const SizedBox(width: 8),
                                              Expanded(
                                                child: Text(
                                                  'Stock will be received on credit (Unpaid). Supplier payment requires payment permission.',
                                                  style: TextStyle(
                                                    color:
                                                        ThemeHelper.textMuted(
                                                          context,
                                                        ),
                                                    fontSize: 12,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ],
                                      if (_dueAmount > 0.005 &&
                                          _cartItems.isNotEmpty) ...[
                                        const SizedBox(height: 10),
                                        InkWell(
                                          onTap: () async {
                                            final picked = await showDatePicker(
                                              context: context,
                                              initialDate:
                                                  _selectedDueDate ??
                                                  _selectedDate.add(
                                                    const Duration(days: 30),
                                                  ),
                                              firstDate: DateTime(2020),
                                              lastDate: DateTime(2035),
                                            );
                                            if (picked != null) {
                                              setState(
                                                () => _selectedDueDate = picked,
                                              );
                                            }
                                          },
                                          borderRadius: BorderRadius.circular(
                                            10,
                                          ),
                                          child: InputDecorator(
                                            decoration: InputDecoration(
                                              labelText:
                                                  'Supplier Payment Due Date',
                                              isDense: true,
                                              border: OutlineInputBorder(
                                                borderRadius:
                                                    BorderRadius.circular(10),
                                              ),
                                              suffixIcon: const Icon(
                                                Icons.calendar_today,
                                                size: 16,
                                              ),
                                            ),
                                            child: Text(
                                              DateFormat('yyyy-MM-dd').format(
                                                _selectedDueDate ??
                                                    _selectedDate.add(
                                                      const Duration(days: 30),
                                                    ),
                                              ),
                                              style: TextStyle(
                                                color: textColor,
                                                fontSize: 13,
                                              ),
                                            ),
                                          ),
                                        ),
                                      ],
                                      const SizedBox(height: 12),
                                      Container(
                                        width: double.infinity,
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 12,
                                          vertical: 10,
                                        ),
                                        decoration: BoxDecoration(
                                          color: ThemeHelper.bgColor(context),
                                          borderRadius: BorderRadius.circular(
                                            10,
                                          ),
                                          border: Border.all(
                                            color: ThemeHelper.dividerColor(
                                              context,
                                            ).withValues(alpha: 0.4),
                                          ),
                                        ),
                                        child: Row(
                                          children: [
                                            Icon(
                                              _cartItems.isEmpty
                                                  ? Icons.info_outline_rounded
                                                  : (_dueAmount > 0.005
                                                      ? Icons
                                                          .error_outline_rounded
                                                      : Icons
                                                          .check_circle_outline_rounded),
                                              size: 18,
                                              color:
                                                  _cartItems.isEmpty
                                                      ? ThemeHelper.textMuted(
                                                        context,
                                                      )
                                                      : (_dueAmount > 0.005
                                                          ? const Color(
                                                            0xFFEF4444,
                                                          )
                                                          : const Color(
                                                            0xFF10B981,
                                                          )),
                                            ),
                                            const SizedBox(width: 8),
                                            Expanded(
                                              child: Text(
                                                _cartItems.isEmpty
                                                    ? "You haven't added any items yet"
                                                    : (_dueAmount > 0.005
                                                        ? 'Balance Due: TZS ${_currencyFormatter.format(_dueAmount)}'
                                                        : 'Paid in Full'),
                                                style: TextStyle(
                                                  color:
                                                      _cartItems.isEmpty
                                                          ? ThemeHelper.textMuted(
                                                            context,
                                                          )
                                                          : (_dueAmount > 0.005
                                                              ? const Color(
                                                                0xFFEF4444,
                                                              )
                                                              : const Color(
                                                                0xFF10B981,
                                                              )),
                                                  fontWeight: FontWeight.w700,
                                                  fontSize: 13,
                                                ),
                                              ),
                                            ),
                                          ],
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
                    ),
                  ),

                  // Bottom Action Bar - Matching Web (Save & Receive Stock + Save as Draft)
                  SafeArea(
                    top: false,
                    child: Container(
                      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
                      decoration: BoxDecoration(
                        color: cardColor,
                        border: Border(
                          top: BorderSide(
                            color: ThemeHelper.dividerColor(
                              context,
                            ).withValues(alpha: 0.3),
                          ),
                        ),
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            flex: 2,
                            child: SizedBox(
                              height: 48,
                              child: OutlinedButton(
                                onPressed:
                                    _cartItems.isEmpty || _isSaving
                                        ? null
                                        : () => _savePurchase(
                                          storeStatus: 'draft',
                                          paidAmount: _paidAmount,
                                        ),
                                style: OutlinedButton.styleFrom(
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                ),
                                child: const Text(
                                  'Save as Draft',
                                  style: TextStyle(
                                    fontWeight: FontWeight.w700,
                                    fontSize: 13.5,
                                  ),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            flex: 3,
                            child: SizedBox(
                              height: 48,
                              child: ElevatedButton(
                                onPressed:
                                    _cartItems.isEmpty || _isSaving
                                        ? null
                                        : () => _savePurchase(
                                          storeStatus: 'active',
                                          paidAmount: _paidAmount,
                                        ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: const Color(0xFF10B981),
                                  disabledBackgroundColor:
                                      ThemeHelper.dividerColor(context),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  elevation: 0,
                                ),
                                child:
                                    _isSaving
                                        ? const SizedBox(
                                          width: 22,
                                          height: 22,
                                          child: CircularProgressIndicator(
                                            color: Colors.white,
                                            strokeWidth: 2.5,
                                          ),
                                        )
                                        : Text(
                                          widget.editPurchase != null
                                              ? 'Complete Purchase Order'
                                              : 'Save & Receive Stock',
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontWeight: FontWeight.bold,
                                            fontSize: 14.5,
                                          ),
                                        ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
      bottomNavigationBar:
          isDesktop ? null : const ReportBottomNavBar(activeIndex: 2),
    );

    if (!isDesktop) return pageScaffold;

    return Scaffold(
      backgroundColor: bgColor,
      body: Row(
        children: [
          DesktopSidebar(
            currentIndex: -2,
            onTabSelected: _handleSidebarTabSelected,
            ownerName: _owner?.name ?? 'Business Owner',
            businessType: _owner?.businessType ?? 'Retail',
            hasPermission: _hasPermission,
          ),
          Expanded(child: pageScaffold),
        ],
      ),
    );
  }
}
