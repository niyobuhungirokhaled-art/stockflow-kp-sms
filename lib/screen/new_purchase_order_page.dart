import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../models/supplier.dart';
import '../widgets/report_bottom_nav_bar.dart';

class NewPurchaseOrderPage extends StatefulWidget {
  final Map<String, dynamic>? editOrder;

  const NewPurchaseOrderPage({super.key, this.editOrder});

  @override
  State<NewPurchaseOrderPage> createState() => _NewPurchaseOrderPageState();
}

class _NewPurchaseOrderPageState extends State<NewPurchaseOrderPage> {
  final DatabaseHelper _dbHelper = DatabaseHelper();

  List<Supplier> _suppliers = [];
  List<Map<String, dynamic>> _products = [];
  int? _branchId;

  Supplier? _selectedSupplier;
  DateTime _orderDate = DateTime.now();
  DateTime _expectedDeliveryDate = DateTime.now().add(const Duration(days: 7));
  List<Map<String, dynamic>> _cartItems = [];

  bool _isLoading = true;
  bool _isSaving = false;

  final TextEditingController _noteController = TextEditingController();
  final NumberFormat _currencyFormatter = NumberFormat('#,##0.##');

  @override
  void initState() {
    super.initState();
    _initializeData();
  }

  Future<void> _initializeData() async {
    final prefs = await SharedPreferences.getInstance();

    final results = await Future.wait([
      _dbHelper.getSuppliers(),
      _dbHelper.getInventoryItems(),
    ]);

    if (!mounted) return;

    setState(() {
      _branchId = prefs.getInt('current_branch_id');
      _suppliers = results[0] as List<Supplier>;

      _products = (results[1] as List<Map<String, dynamic>>)
          .where((p) => p['is_service'] != 1)
          .toList();

      if (widget.editOrder != null) {
        final ep = widget.editOrder!;
        if (ep['supplier'] != null) {
          final supId = ep['supplier']['id'];
          try {
            _selectedSupplier = _suppliers.firstWhere((s) => s.id == supId);
          } catch (_) {}
        }

        if (ep['purchase_date'] != null) {
          try {
            _orderDate = DateTime.parse(ep['purchase_date']);
          } catch (_) {}
        }
        if (ep['expected_delivery_date'] != null) {
          try {
            _expectedDeliveryDate = DateTime.parse(ep['expected_delivery_date']);
          } catch (_) {}
        }

        if (ep['items'] != null && ep['items'] is List) {
          _cartItems = [];
          for (var item in ep['items']) {
            _cartItems.add({
              'product_id': item['product_id'],
              'product_name': item['product_name'] ?? item['product']?['name'] ?? 'Unknown',
              'buy_price': item['buy_price'],
              'quantity': item['quantity'],
              'total': item['subtotal'] ?? item['total'] ?? 0,
            });
          }
        }
      }

      _isLoading = false;
    });

    // Background fetch suppliers from backend, register to local SQLite, & update UI
    try {
      final res = await ProductApiService.fetchSuppliersFromBackend(branchId: _branchId);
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
                final match = _suppliers.where((s) => s.id == _selectedSupplier!.id || s.name == _selectedSupplier!.name);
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
  }

  double get _grandTotal {
    double total = 0.0;
    for (var item in _cartItems) {
      final qty = (item['quantity'] as num).toDouble();
      final price = (item['buy_price'] as num).toDouble();
      total += (qty * price);
    }
    return total;
  }

  Future<void> _selectOrderDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _orderDate,
      firstDate: DateTime(2020),
      lastDate: DateTime(2030),
    );
    if (picked != null) {
      setState(() => _orderDate = picked);
    }
  }

  Future<void> _selectDeliveryDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _expectedDeliveryDate,
      firstDate: DateTime(2020),
      lastDate: DateTime(2030),
    );
    if (picked != null) {
      setState(() => _expectedDeliveryDate = picked);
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
            final filtered = _suppliers.where((s) {
              final q = search.toLowerCase();
              return s.name.toLowerCase().contains(q) || (s.phone?.contains(q) ?? false);
            }).toList();

            return Padding(
              padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
              child: Container(
                constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.6),
                decoration: BoxDecoration(
                  color: bgColor,
                  borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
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
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              'Select Supplier',
                              style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 17),
                            ),
                            IconButton(
                              icon: Icon(Icons.close, color: ThemeHelper.textMuted(context)),
                              onPressed: () => Navigator.pop(context),
                            ),
                          ],
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                        child: TextField(
                          onChanged: (v) => setModalState(() => search = v),
                          style: TextStyle(color: textColor, fontSize: 14),
                          decoration: InputDecoration(
                            hintText: 'Search supplier name or phone...',
                            hintStyle: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 14),
                            prefixIcon: Icon(Icons.search, color: ThemeHelper.textMuted(context), size: 20),
                            filled: true,
                            fillColor: cardColor,
                            contentPadding: const EdgeInsets.symmetric(vertical: 10),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: BorderSide.none,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 8),
                      Expanded(
                        child: filtered.isEmpty
                            ? Center(
                                child: Text(
                                  'No suppliers found',
                                  style: TextStyle(color: ThemeHelper.textMuted(context)),
                                ),
                              )
                            : ListView.separated(
                                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                                itemCount: filtered.length,
                                separatorBuilder: (context, index) => const SizedBox(height: 8),
                                itemBuilder: (context, index) {
                                  final s = filtered[index];
                                  final isSelected = _selectedSupplier?.id == s.id;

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
                                        borderRadius: BorderRadius.circular(12),
                                        border: Border.all(
                                          color: isSelected
                                              ? const Color(0xFF0EA5E9)
                                              : ThemeHelper.dividerColor(context).withValues(alpha: 0.3),
                                          width: isSelected ? 1.5 : 1,
                                        ),
                                      ),
                                      child: Row(
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.all(10),
                                            decoration: BoxDecoration(
                                              color: const Color(0xFF8B5CF6).withValues(alpha: 0.1),
                                              shape: BoxShape.circle,
                                            ),
                                            child: const Icon(Icons.storefront_outlined, color: Color(0xFF8B5CF6), size: 18),
                                          ),
                                          const SizedBox(width: 12),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  s.name,
                                                  style: TextStyle(
                                                    color: textColor,
                                                    fontWeight: FontWeight.bold,
                                                    fontSize: 14,
                                                  ),
                                                ),
                                                if (s.phone != null && s.phone!.isNotEmpty)
                                                  Text(
                                                    s.phone!,
                                                    style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 12),
                                                  ),
                                              ],
                                            ),
                                          ),
                                          if (isSelected)
                                            const Icon(Icons.check_circle, color: Color(0xFF0EA5E9), size: 20),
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
        orElse: () => {
          'name': item['name'] ?? item['product_name'] ?? 'Product',
          'purchase_price': item['buy_price'],
          'price': item['buy_price'],
          'id': pId,
        },
      );
    }

    double currentQty = activeCartIndex != null
        ? (double.tryParse(_cartItems[activeCartIndex]['quantity'].toString()) ?? 1.0)
        : 1.0;

    double currentBuyPrice = activeCartIndex != null
        ? (double.tryParse(_cartItems[activeCartIndex]['buy_price'].toString()) ?? 0.0)
        : (selectedProduct != null
            ? (double.tryParse(selectedProduct['purchase_price']?.toString() ?? selectedProduct['price']?.toString() ?? '0') ?? 0.0)
            : 0.0);

    final qtyController = TextEditingController(
      text: currentQty == currentQty.roundToDouble()
          ? currentQty.toInt().toString()
          : currentQty.toString(),
    );
    final priceController = TextEditingController(
      text: currentBuyPrice == currentBuyPrice.roundToDouble()
          ? currentBuyPrice.toInt().toString()
          : currentBuyPrice.toString(),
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

        return StatefulBuilder(
          builder: (context, setModalState) {
            final filteredProducts = _products.where((p) {
              final name = p['name'].toString().toLowerCase();
              return name.contains(searchQuery.toLowerCase());
            }).toList();

            final subtotal = currentQty * currentBuyPrice;

            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(context).viewInsets.bottom,
              ),
              child: Container(
                decoration: BoxDecoration(
                  color: bgColor,
                  borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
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
                            if (selectedProduct != null && activeCartIndex == null)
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
                                    ? 'Add Product'
                                    : (activeCartIndex != null ? 'Edit Item' : 'Add Item'),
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
                                backgroundColor: dividerColor.withValues(alpha: 0.2),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),

                        // State 1: Search & Product List
                        if (selectedProduct == null) ...[
                          TextField(
                            onChanged: (val) => setModalState(() => searchQuery = val),
                            style: TextStyle(color: textColor),
                            decoration: InputDecoration(
                              hintText: 'Search product...',
                              hintStyle: TextStyle(color: mutedColor),
                              prefixIcon: Icon(Icons.search, color: mutedColor),
                              filled: true,
                              fillColor: cardColor,
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide.none,
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          ConstrainedBox(
                            constraints: BoxConstraints(
                              maxHeight: MediaQuery.of(context).size.height * 0.45,
                            ),
                            child: filteredProducts.isEmpty
                                ? Padding(
                                    padding: const EdgeInsets.symmetric(vertical: 24),
                                    child: Text(
                                      'No products found',
                                      style: TextStyle(color: mutedColor),
                                    ),
                                  )
                                : ListView.builder(
                                    shrinkWrap: true,
                                    itemCount: filteredProducts.length,
                                    itemBuilder: (context, index) {
                                      final p = filteredProducts[index];
                                      final pId = p['id'] ?? p['local_id'];
                                      final isInCart = _cartItems.any(
                                        (element) => element['product_id'] == pId,
                                      );
                                      final price = double.tryParse(p['price']?.toString() ?? '0') ?? 0.0;

                                      return Container(
                                        margin: const EdgeInsets.only(bottom: 8),
                                        decoration: BoxDecoration(
                                          color: cardColor,
                                          borderRadius: BorderRadius.circular(12),
                                          border: Border.all(
                                            color: dividerColor.withValues(alpha: 0.3),
                                          ),
                                        ),
                                        child: ListTile(
                                          dense: true,
                                          contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 2),
                                          title: Text(
                                            p['name'],
                                            style: TextStyle(
                                              color: textColor,
                                              fontWeight: FontWeight.bold,
                                              fontSize: 15,
                                            ),
                                          ),
                                          subtitle: Padding(
                                            padding: const EdgeInsets.only(top: 4.0),
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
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
                                                  'Price: TZS ${_currencyFormatter.format(price)} • Stock: ${p['stock'] ?? 0} ${p['unit'] ?? ''}',
                                                  style: TextStyle(
                                                    color: mutedColor,
                                                    fontSize: 13,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                          trailing: Icon(
                                            isInCart ? Icons.check_circle : Icons.add_circle_outline,
                                            color: isInCart ? const Color(0xFF10B981) : const Color(0xFF0EA5E9),
                                            size: 22,
                                          ),
                                          onTap: () {
                                            setModalState(() {
                                              selectedProduct = p;
                                              currentQty = 1.0;
                                              currentBuyPrice = double.tryParse(p['purchase_price']?.toString() ?? p['price']?.toString() ?? '0') ?? 0.0;
                                              qtyController.text = '1';
                                              priceController.text = currentBuyPrice == currentBuyPrice.roundToDouble()
                                                  ? currentBuyPrice.toInt().toString()
                                                  : currentBuyPrice.toString();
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
                              border: Border.all(color: dividerColor.withValues(alpha: 0.3)),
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
                                  'Buying price: TZS ${_currencyFormatter.format(currentBuyPrice)}',
                                  style: TextStyle(color: mutedColor, fontSize: 13),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 16),

                          // Quantity Stepper
                          Align(
                            alignment: Alignment.centerLeft,
                            child: Text(
                              'Quantity',
                              style: TextStyle(color: textColor, fontWeight: FontWeight.w600, fontSize: 14),
                            ),
                          ),
                          const SizedBox(height: 8),
                          Container(
                            decoration: BoxDecoration(
                              color: cardColor,
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: dividerColor.withValues(alpha: 0.4)),
                            ),
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                IconButton(
                                  icon: const Icon(Icons.remove_circle_outline),
                                  color: currentQty > 1 ? const Color(0xFF0EA5E9) : mutedColor,
                                  onPressed: currentQty > 1
                                      ? () {
                                          setModalState(() {
                                            currentQty -= 1;
                                            qtyController.text = currentQty == currentQty.roundToDouble()
                                                ? currentQty.toInt().toString()
                                                : currentQty.toString();
                                          });
                                        }
                                      : null,
                                ),
                                SizedBox(
                                  width: 80,
                                  child: TextField(
                                    controller: qtyController,
                                    textAlign: TextAlign.center,
                                    keyboardType: const TextInputType.numberWithOptions(decimal: true),
                                    style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 18),
                                    decoration: const InputDecoration(border: InputBorder.none),
                                    onChanged: (val) {
                                      final parsed = double.tryParse(val);
                                      if (parsed != null && parsed > 0) {
                                        setModalState(() => currentQty = parsed);
                                      }
                                    },
                                  ),
                                ),
                                IconButton(
                                  icon: const Icon(Icons.add_circle_outline),
                                  color: const Color(0xFF0EA5E9),
                                  onPressed: () {
                                    setModalState(() {
                                      currentQty += 1;
                                      qtyController.text = currentQty == currentQty.roundToDouble()
                                          ? currentQty.toInt().toString()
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
                              'Buy Price',
                              style: TextStyle(color: textColor, fontWeight: FontWeight.w600, fontSize: 14),
                            ),
                          ),
                          const SizedBox(height: 8),
                          TextField(
                            controller: priceController,
                            keyboardType: const TextInputType.numberWithOptions(decimal: true),
                            style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 16),
                            onChanged: (val) {
                              final parsed = double.tryParse(val);
                              if (parsed != null) {
                                setModalState(() => currentBuyPrice = parsed);
                              }
                            },
                            decoration: InputDecoration(
                              prefixText: 'TZS | ',
                              prefixStyle: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 15),
                              filled: true,
                              fillColor: cardColor,
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(14),
                                borderSide: BorderSide.none,
                              ),
                            ),
                          ),
                          const SizedBox(height: 14),

                          // Subtotal
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Subtotal',
                                style: TextStyle(color: mutedColor, fontWeight: FontWeight.w600, fontSize: 14),
                              ),
                              Text(
                                'TZS ${_currencyFormatter.format(subtotal)}',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.w900, fontSize: 16),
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
                                final pId = selectedProduct!['id'] ?? selectedProduct!['local_id'];
                                setState(() {
                                  if (activeCartIndex != null) {
                                    _cartItems[activeCartIndex]['quantity'] = currentQty;
                                    _cartItems[activeCartIndex]['buy_price'] = currentBuyPrice;
                                  } else {
                                    final existingIdx = _cartItems.indexWhere(
                                      (item) => item['product_id'] == pId,
                                    );
                                    if (existingIdx != -1) {
                                      _cartItems[existingIdx]['quantity'] += currentQty;
                                      _cartItems[existingIdx]['buy_price'] = currentBuyPrice;
                                    } else {
                                      _cartItems.add({
                                        'product_id': pId,
                                        'local_id': selectedProduct!['local_id'],
                                        'name': selectedProduct!['name'],
                                        'category': selectedProduct!['category'],
                                        'quantity': currentQty,
                                        'buy_price': currentBuyPrice,
                                      });
                                    }
                                  }
                                });
                                Navigator.pop(context);
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF0EA5E9),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                elevation: 0,
                              ),
                              child: Text(
                                activeCartIndex != null ? 'Update Item' : 'Add Product',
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
            );
          },
        );
      },
    );
  }

  Future<void> _savePurchaseOrder({required String orderStatus}) async {
    if (_isSaving || _cartItems.isEmpty) return;

    setState(() => _isSaving = true);

    try {
      final branchId = widget.editOrder?['branch']?['id'] ?? widget.editOrder?['branch_id'] ??
          _branchId ?? (await _dbHelper.getOwner())?.branchId;
      if (branchId == null) throw Exception('Please select a branch before creating a purchase order.');

      final poData = {
        'branch_id': branchId,
        'supplier_id': _selectedSupplier?.id,
        'supplier_name': _selectedSupplier?.name ?? 'Walk-in',
        'purchase_date': DateFormat('yyyy-MM-dd').format(_orderDate),
        'expected_delivery_date': DateFormat('yyyy-MM-dd').format(_expectedDeliveryDate),
        'total': _grandTotal,
        'paid_amount': 0.0,
        'payment_status': 'pending',
        'payment_method': 'credit',
        'store_status': 'draft',
        'order_status': orderStatus,
        'note': _noteController.text.trim(),
        'items': _cartItems.map((i) => {
          'product_id': i['product_id'],
          'quantity': i['quantity'],
          'buy_price': i['buy_price'],
        }).toList(),
      };

      if (widget.editOrder != null) {
        final res = await ProductApiService.updatePurchaseToBackend(
          widget.editOrder!['id'],
          poData,
        );
        if (res.isSuccess) {
          if (mounted) {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(
                content: Text('Purchase Order Updated!', style: TextStyle(color: Colors.white)),
                backgroundColor: Colors.green,
              ),
            );
            Navigator.pop(context, true);
          }
        } else {
          throw Exception(res.message ?? 'Failed to update Purchase Order');
        }
        return;
      }

      final res = await ProductApiService.savePurchaseToBackend(poData);
      if (res.isSuccess) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                orderStatus == 'sent' ? 'Purchase Order Created!' : 'Draft Saved Successfully!',
                style: const TextStyle(color: Colors.white),
              ),
              backgroundColor: Colors.green,
            ),
          );
          Navigator.pop(context, true);
        }
      } else if (res.errorDetails?.startsWith('network:') == true) {
        await _dbHelper.insertPurchase(poData, isSynced: 0);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Saved on this device — upload pending. It will appear in Purchases.'),
              backgroundColor: Colors.blue,
            ),
          );
          Navigator.pop(context, true);
        }
      } else {
        throw Exception(res.message ?? 'Backend rejected this order. Please correct it and try again.');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Error: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);

    return Scaffold(
      backgroundColor: bgColor,
      resizeToAvoidBottomInset: true,
      appBar: AppBar(
        backgroundColor: cardColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        title: const Text(
          'New Purchase Order',
          style: TextStyle(
            fontWeight: FontWeight.bold,
            fontSize: 19,
          ),
        ),
        centerTitle: true,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : Column(
              children: [
                Expanded(
                  child: CustomScrollView(
                    slivers: [
                      SliverPadding(
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                        sliver: SliverList(
                          delegate: SliverChildListDelegate([
                            // Order Details Section
                            Text(
                              'Order Details',
                              style: TextStyle(
                                color: textColor,
                                fontWeight: FontWeight.bold,
                                fontSize: 16,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                              decoration: BoxDecoration(
                                color: cardColor,
                                borderRadius: BorderRadius.circular(16),
                                border: Border.all(
                                  color: ThemeHelper.dividerColor(context).withValues(alpha: 0.4),
                                ),
                              ),
                              child: Column(
                                children: [
                                  // Supplier Picker Row
                                  InkWell(
                                    onTap: _showSupplierPickerModal,
                                    borderRadius: BorderRadius.circular(8),
                                    child: Padding(
                                      padding: const EdgeInsets.symmetric(vertical: 6),
                                      child: Row(
                                        children: [
                                          const Icon(
                                            Icons.storefront_outlined,
                                            size: 18,
                                            color: Color(0xFF8B5CF6),
                                          ),
                                          const SizedBox(width: 10),
                                          Text(
                                            'Supplier',
                                            style: TextStyle(
                                              color: ThemeHelper.textMuted(context),
                                              fontSize: 14,
                                            ),
                                          ),
                                          const Spacer(),
                                          Text(
                                            _selectedSupplier?.name ?? 'Select Supplier',
                                            style: TextStyle(
                                              color: _selectedSupplier != null ? textColor : ThemeHelper.textMuted(context),
                                              fontWeight: FontWeight.w600,
                                              fontSize: 14,
                                            ),
                                          ),
                                          const SizedBox(width: 4),
                                          Icon(
                                            Icons.chevron_right,
                                            size: 18,
                                            color: ThemeHelper.textMuted(context),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                  Divider(
                                    height: 12,
                                    color: ThemeHelper.dividerColor(context).withValues(alpha: 0.3),
                                  ),
                                  // Order Date Row
                                  InkWell(
                                    onTap: _selectOrderDate,
                                    borderRadius: BorderRadius.circular(8),
                                    child: Padding(
                                      padding: const EdgeInsets.symmetric(vertical: 6),
                                      child: Row(
                                        children: [
                                          const Icon(
                                            Icons.calendar_today_outlined,
                                            size: 18,
                                            color: Color(0xFF0EA5E9),
                                          ),
                                          const SizedBox(width: 10),
                                          Text(
                                            'Order Date',
                                            style: TextStyle(
                                              color: ThemeHelper.textMuted(context),
                                              fontSize: 14,
                                            ),
                                          ),
                                          const Spacer(),
                                          Text(
                                            DateFormat('MMM dd, yyyy').format(_orderDate),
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
                                            color: ThemeHelper.textMuted(context),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                  Divider(
                                    height: 12,
                                    color: ThemeHelper.dividerColor(context).withValues(alpha: 0.3),
                                  ),
                                  // Expected Delivery Row
                                  InkWell(
                                    onTap: _selectDeliveryDate,
                                    borderRadius: BorderRadius.circular(8),
                                    child: Padding(
                                      padding: const EdgeInsets.symmetric(vertical: 6),
                                      child: Row(
                                        children: [
                                          const Icon(
                                            Icons.local_shipping_outlined,
                                            size: 18,
                                            color: Color(0xFFF59E0B),
                                          ),
                                          const SizedBox(width: 10),
                                          Text(
                                            'Expected Delivery',
                                            style: TextStyle(
                                              color: ThemeHelper.textMuted(context),
                                              fontSize: 14,
                                            ),
                                          ),
                                          const Spacer(),
                                          Text(
                                            DateFormat('MMM dd, yyyy').format(_expectedDeliveryDate),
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
                                            color: ThemeHelper.textMuted(context),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                  Divider(
                                    color: ThemeHelper.dividerColor(context).withValues(alpha: 0.4),
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.symmetric(vertical: 4),
                                    child: Row(
                                      crossAxisAlignment: CrossAxisAlignment.start,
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
                                            style: TextStyle(color: textColor, fontSize: 13),
                                            decoration: InputDecoration(
                                              hintText: 'Order Notes / Delivery Instructions...',
                                              hintStyle: TextStyle(
                                                color: ThemeHelper.textMuted(context),
                                                fontSize: 13,
                                              ),
                                              border: InputBorder.none,
                                              isDense: true,
                                              contentPadding: EdgeInsets.zero,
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
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  'Products',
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
                                    'Add Product',
                                    style: TextStyle(
                                      color: Color(0xFF0EA5E9),
                                      fontWeight: FontWeight.bold,
                                      fontSize: 14,
                                    ),
                                  ),
                                  style: TextButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                                    minimumSize: Size.zero,
                                    tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                    backgroundColor: const Color(0xFF0EA5E9).withValues(alpha: 0.1),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(16),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            if (_cartItems.isEmpty)
                              Container(
                                width: double.infinity,
                                padding: const EdgeInsets.symmetric(vertical: 18),
                                decoration: BoxDecoration(
                                  color: cardColor,
                                  borderRadius: BorderRadius.circular(16),
                                  border: Border.all(
                                    color: ThemeHelper.dividerColor(context).withValues(alpha: 0.3),
                                  ),
                                ),
                                child: Column(
                                  children: [
                                    Icon(
                                      Icons.inventory_2_outlined,
                                      size: 32,
                                      color: ThemeHelper.textMuted(context).withValues(alpha: 0.5),
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      'No products added yet',
                                      style: TextStyle(
                                        color: ThemeHelper.textMuted(context),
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
                          padding: const EdgeInsets.symmetric(horizontal: 16),
                          sliver: SliverList(
                            delegate: SliverChildBuilderDelegate((context, index) {
                              final item = _cartItems[index];
                              final qty = (item['quantity'] as num).toDouble();
                              final price = (item['buy_price'] as num).toDouble();
                              final subtotal = qty * price;
                              final pName = item['name'] ?? item['product_name'] ?? 'Product';

                              return Container(
                                margin: const EdgeInsets.only(bottom: 8),
                                decoration: BoxDecoration(
                                  color: cardColor,
                                  borderRadius: BorderRadius.circular(14),
                                  border: Border.all(
                                    color: ThemeHelper.dividerColor(context).withValues(alpha: 0.3),
                                  ),
                                ),
                                child: Padding(
                                  padding: const EdgeInsets.all(12),
                                  child: Row(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              pName,
                                              style: TextStyle(
                                                color: textColor,
                                                fontWeight: FontWeight.bold,
                                                fontSize: 15,
                                              ),
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                            ),
                                            const SizedBox(height: 4),
                                            Row(
                                              children: [
                                                Text(
                                                  'Qty: ${qty.toString().replaceAll(RegExp(r'([.]*0)(?!.*\d)'), '')}',
                                                  style: TextStyle(
                                                    color: ThemeHelper.textMuted(context),
                                                    fontSize: 13,
                                                    fontWeight: FontWeight.w500,
                                                  ),
                                                ),
                                                const SizedBox(width: 16),
                                                Text(
                                                  '@ TZS ${_currencyFormatter.format(price)}',
                                                  style: TextStyle(
                                                    color: ThemeHelper.textMuted(context),
                                                    fontSize: 13,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ],
                                        ),
                                      ),
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.end,
                                        children: [
                                          Text(
                                            _currencyFormatter.format(subtotal),
                                            style: TextStyle(
                                              color: textColor,
                                              fontWeight: FontWeight.bold,
                                              fontSize: 15,
                                            ),
                                          ),
                                          const SizedBox(height: 2),
                                          Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              InkWell(
                                                onTap: () {
                                                  _showAddProductModal(
                                                    editCartIndex: index,
                                                  );
                                                },
                                                child: const Padding(
                                                  padding: EdgeInsets.fromLTRB(4, 2, 8, 2),
                                                  child: Text(
                                                    'Edit',
                                                    style: TextStyle(
                                                      color: Color(0xFF0EA5E9),
                                                      fontSize: 12,
                                                      fontWeight: FontWeight.w600,
                                                    ),
                                                  ),
                                                ),
                                              ),
                                              InkWell(
                                                onTap: () {
                                                  setState(() => _cartItems.removeAt(index));
                                                },
                                                child: const Padding(
                                                  padding: EdgeInsets.fromLTRB(4, 2, 0, 2),
                                                  child: Icon(
                                                    Icons.delete_outline,
                                                    size: 18,
                                                    color: Color(0xFFEF4444),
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

                      // Grand Total Card
                      SliverToBoxAdapter(
                        child: Padding(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 20),
                          child: Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: cardColor,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(
                                color: ThemeHelper.dividerColor(context).withValues(alpha: 0.3),
                              ),
                            ),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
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
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                // Bottom Actions: Save Draft & Create Purchase Order
                SafeArea(
                  top: false,
                  child: Container(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
                    decoration: BoxDecoration(
                      color: cardColor,
                      border: Border(
                        top: BorderSide(
                          color: ThemeHelper.dividerColor(context).withValues(alpha: 0.3),
                        ),
                      ),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: SizedBox(
                            height: 48,
                            child: OutlinedButton(
                              onPressed: _cartItems.isEmpty || _isSaving
                                  ? null
                                  : () => _savePurchaseOrder(orderStatus: 'draft'),
                              style: OutlinedButton.styleFrom(
                                side: const BorderSide(color: Color(0xFF3B82F6), width: 1.5),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(14),
                                ),
                              ),
                              child: const Text(
                                'Save Draft',
                                style: TextStyle(
                                  color: Color(0xFF3B82F6),
                                  fontWeight: FontWeight.bold,
                                  fontSize: 15,
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: SizedBox(
                            height: 48,
                            child: ElevatedButton(
                              onPressed: _cartItems.isEmpty || _isSaving
                                  ? null
                                  : () => _savePurchaseOrder(orderStatus: 'sent'),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF3B82F6),
                                disabledBackgroundColor: ThemeHelper.dividerColor(context),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(14),
                                ),
                                elevation: 0,
                              ),
                              child: _isSaving
                                  ? const SizedBox(
                                      width: 20,
                                      height: 20,
                                      child: CircularProgressIndicator(
                                        color: Colors.white,
                                        strokeWidth: 2.5,
                                      ),
                                    )
                                  : const Text(
                                      'Create Order',
                                      style: TextStyle(
                                        color: Colors.white,
                                        fontWeight: FontWeight.bold,
                                        fontSize: 15,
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
      bottomNavigationBar: const ReportBottomNavBar(activeIndex: 2),
    );
  }
}
