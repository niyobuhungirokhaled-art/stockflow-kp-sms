import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:share_plus/share_plus.dart';
import 'package:printing/printing.dart';
import '../services/product_tracing_pdf.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../utils/theme_helper.dart';
import '../utils/image_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import 'add_item_page.dart';
import 'edit_product_description_page.dart';
import 'product_serials_page.dart';
import 'barcode_scanner_page.dart';
import '../widgets/product_sticker_dialog.dart';

class ItemDetailsPage extends StatefulWidget {
  final Map<String, dynamic> item;

  const ItemDetailsPage({super.key, required this.item});

  @override
  State<ItemDetailsPage> createState() => _ItemDetailsPageState();
}

class _PurchaseBatchOption {
  final int? purchaseId;
  final int? purchaseItemId;
  final int? batchId;
  final String purchaseNo;
  final String supplier;
  final DateTime? date;
  final double quantity;
  final double remaining;
  final double buyPrice;

  const _PurchaseBatchOption({
    required this.purchaseId,
    required this.purchaseItemId,
    required this.batchId,
    required this.purchaseNo,
    required this.supplier,
    required this.date,
    required this.quantity,
    required this.remaining,
    required this.buyPrice,
  });

  String get identity =>
      '${purchaseId ?? ''}:${purchaseItemId ?? ''}:${batchId ?? ''}';
}

class _ItemDetailsPageState extends State<ItemDetailsPage>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  late double _currentStock;
  bool _isLoadingHistory = false;
  bool _showHistory = true; // Inafunguka moja kwa moja kwa urahisi
  bool _showMoreDetails = false;
  List<dynamic> _movements = [];
  String? _historyError;
  String _selectedActivityFilter = 'All';
  String _selectedPeriodFilter = 'All Time';
  DateTimeRange? _selectedDateRange;
  Map<String, dynamic>? _productDescription;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _currentStock = (widget.item['stock'] as num?)?.toDouble() ?? 0.0;
    _loadHistory();
    _loadProductDescription();
  }

  Future<void> _loadProductDescription() async {
    final int localId = widget.item['local_id'] as int;
    final int? remoteId = widget.item['id'] as int?;
    try {
      final desc = await DatabaseHelper().getProductDescription(
        localId,
        remoteId,
      );
      if (mounted) {
        setState(() {
          _productDescription = desc;
        });
      }
    } catch (_) {}
  }

  bool get _hasActiveFilters =>
      _selectedPeriodFilter != 'All Time' ||
      _selectedActivityFilter != 'All' ||
      _selectedDateRange != null;

  void _clearFilters() {
    setState(() {
      _selectedPeriodFilter = 'All Time';
      _selectedActivityFilter = 'All';
      _selectedDateRange = null;
    });
    _loadHistory();
  }

  Future<void> _pickDateRange() async {
    final now = DateTime.now();
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(2020),
      lastDate: DateTime(now.year + 5),
      initialDateRange:
          _selectedDateRange ??
          DateTimeRange(start: now.subtract(const Duration(days: 7)), end: now),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: ColorScheme.light(
              primary: _greenColor,
              onPrimary: Colors.white,
              surface: _cardColor,
              onSurface: _textColor,
            ),
          ),
          child: child!,
        );
      },
    );
    if (picked != null) {
      setState(() {
        _selectedDateRange = picked;
        _selectedPeriodFilter = 'Custom';
      });
      _loadHistory();
    }
  }

  Future<void> _loadHistory() async {
    final int? remoteId = widget.item['id'] as int?;
    if (remoteId == null) {
      setState(() {
        _historyError = 'Product not synced with server yet.';
      });
      return;
    }

    setState(() {
      _isLoadingHistory = true;
      _historyError = null;
    });

    try {
      final prefs = await SharedPreferences.getInstance();
      final int? branchId = prefs.getInt('current_branch_id');

      String? startDateStr;
      String? endDateStr;

      final now = DateTime.now();
      if (_selectedPeriodFilter == 'Today') {
        startDateStr = DateFormat('yyyy-MM-dd').format(now);
        endDateStr = DateFormat('yyyy-MM-dd').format(now);
      } else if (_selectedPeriodFilter == 'This Week') {
        final startOfWeek = now.subtract(Duration(days: now.weekday - 1));
        startDateStr = DateFormat('yyyy-MM-dd').format(startOfWeek);
        endDateStr = DateFormat('yyyy-MM-dd').format(now);
      } else if (_selectedPeriodFilter == 'This Month') {
        final startOfMonth = DateTime(now.year, now.month, 1);
        startDateStr = DateFormat('yyyy-MM-dd').format(startOfMonth);
        endDateStr = DateFormat('yyyy-MM-dd').format(now);
      } else if (_selectedPeriodFilter == 'Custom' &&
          _selectedDateRange != null) {
        startDateStr = DateFormat(
          'yyyy-MM-dd',
        ).format(_selectedDateRange!.start);
        endDateStr = DateFormat('yyyy-MM-dd').format(_selectedDateRange!.end);
      }

      String? typeParam;
      if (_selectedActivityFilter == 'Sales') {
        typeParam = 'sale';
      } else if (_selectedActivityFilter == 'Added') {
        typeParam = 'in';
      } else if (_selectedActivityFilter == 'Reduced') {
        typeParam = 'out';
      } else if (_selectedActivityFilter == 'Purchases') {
        typeParam = 'purchase';
      }

      final result = await ProductApiService.fetchProductStockMovements(
        remoteId,
        branchId: branchId,
        startDate: startDateStr,
        endDate: endDateStr,
        type: typeParam,
      );
      if (result.isSuccess && result.data != null) {
        final List<dynamic> movementsList =
            (result.data!['data'] as List?) ?? [];

        double? latestStock;
        if (result.data!['current_stock'] != null) {
          latestStock = double.tryParse(
            result.data!['current_stock'].toString(),
          );
        } else if (movementsList.isNotEmpty &&
            movementsList.first['stock_after'] != null) {
          latestStock = double.tryParse(
            movementsList.first['stock_after'].toString(),
          );
        }

        if (latestStock != null) {
          final int? localId = widget.item['local_id'] as int?;
          if (localId != null) {
            await DatabaseHelper().updateSingleProductStock(
              localId: localId,
              stock: latestStock,
              branchId: branchId,
            );
          }
        }

        if (mounted) {
          setState(() {
            _movements = movementsList;
            if (latestStock != null &&
                _selectedActivityFilter == 'All' &&
                _selectedPeriodFilter == 'All Time' &&
                _selectedDateRange == null) {
              _currentStock = latestStock;
            }
            _isLoadingHistory = false;
          });
        }
      } else {
        setState(() {
          _historyError = result.message ?? 'Failed to load stock movements.';
          _isLoadingHistory = false;
        });
      }
    } catch (e) {
      setState(() {
        _historyError = e.toString();
        _isLoadingHistory = false;
      });
    }
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final Color _greenColor = const Color(0xFF10B981); // Emerald
  final Color _orangeColor = const Color(0xFFF59E0B); // Amber
  final Color _redColor = const Color(0xFFEF4444); // Red
  final Color _blueColor = const Color(0xFF3B82F6); // Blue

  String _formatCurrency(double amount) {
    final formatter = NumberFormat('#,##0.##');
    return 'TSh ${formatter.format(amount)}';
  }

  String _formatUnit(double qty, String unit) {
    String qtyStr =
        (qty == qty.roundToDouble()) ? qty.toInt().toString() : qty.toString();
    String cleanUnit = unit.trim().toLowerCase();
    if (cleanUnit == 'bag' || cleanUnit == 'bags') {
      return '$qtyStr ${qty == 1 ? 'Bag' : 'Bags'}';
    } else if (cleanUnit == 'pc' ||
        cleanUnit == 'pcs' ||
        cleanUnit == 'piece' ||
        cleanUnit == 'pieces') {
      return '$qtyStr ${qty == 1 ? 'pc' : 'pcs'}';
    } else if (cleanUnit == 'box' || cleanUnit == 'boxes') {
      return '$qtyStr ${qty == 1 ? 'Box' : 'Boxes'}';
    } else if (cleanUnit == 'kg' || cleanUnit == 'kgs') {
      return '$qtyStr kg';
    } else if (cleanUnit == 'ltr' ||
        cleanUnit == 'liter' ||
        cleanUnit == 'liters') {
      return '$qtyStr Ltr';
    }
    return '$qtyStr ${unit.toUpperCase()}';
  }

  Future<List<_PurchaseBatchOption>> _loadPurchaseBatchOptions({
    required int productId,
    int? localProductId,
    required int branchId,
  }) async {
    final batches = <_PurchaseBatchOption>[];

    for (var page = 1; page <= 3; page++) {
      final result = await ProductApiService.fetchPurchasesFromBackend(
        branchId: branchId,
        page: page,
      );
      if (!result.isSuccess || result.data == null) break;

      final purchases = _extractResponseList(result.data);
      for (final purchase in purchases) {
        final purchaseMap = _asStringMap(purchase);
        if (purchaseMap == null) continue;

        for (final item in _extractPurchaseItems(purchaseMap)) {
          final itemMap = _asStringMap(item);
          if (itemMap == null) continue;
          if (!_purchaseItemMatchesProduct(
            itemMap,
            productId: productId,
            localProductId: localProductId,
          )) {
            continue;
          }

          final purchaseId = _firstInt([
            purchaseMap['id'],
            purchaseMap['purchase_id'],
          ]);
          final purchaseItemId = _firstInt([
            itemMap['id'],
            itemMap['purchase_item_id'],
            itemMap['purchase_detail_id'],
          ]);
          final batchId = _firstInt([
            itemMap['batch_id'],
            itemMap['stock_id'],
            purchaseItemId,
          ]);
          if (purchaseId == null && purchaseItemId == null && batchId == null) {
            continue;
          }

          final qty =
              _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ??
              0.0;
          final remaining =
              _firstDouble(itemMap, [
                'remaining_qty',
                'remaining',
                'balance_qty',
              ]) ??
              qty;
          final buyPrice =
              _firstDouble(itemMap, [
                'buy_price',
                'purchase_price',
                'unit_price',
                'price',
                'cost',
              ]) ??
              0.0;
          final date = _parseFlexibleDate(
            _firstString([
              purchaseMap['purchase_date'],
              purchaseMap['date'],
              purchaseMap['created_at'],
            ]),
          );
          final purchaseNo = _firstString([
            purchaseMap['purchase_no'],
            purchaseMap['reference_no'],
            purchaseMap['id'],
          ]);
          final supplier = _firstString([
            _asStringMap(purchaseMap['supplier'])?['name'],
            purchaseMap['supplier_name'],
            purchaseMap['supplierName'],
          ]);

          batches.add(
            _PurchaseBatchOption(
              purchaseId: purchaseId,
              purchaseItemId: purchaseItemId,
              batchId: batchId,
              purchaseNo:
                  purchaseNo.isEmpty
                      ? 'Purchase #${purchaseId ?? '-'}'
                      : purchaseNo,
              supplier: supplier.isEmpty ? 'Walk-in' : supplier,
              date: date,
              quantity: qty,
              remaining: remaining,
              buyPrice: buyPrice,
            ),
          );
        }
      }

      if (!_hasMorePurchasePages(result.data, page)) break;
    }

    batches.sort((a, b) {
      final aDate = a.date ?? DateTime.fromMillisecondsSinceEpoch(0);
      final bDate = b.date ?? DateTime.fromMillisecondsSinceEpoch(0);
      return bDate.compareTo(aDate);
    });

    final seen = <String>{};
    return batches.where((batch) => seen.add(batch.identity)).toList();
  }

  List<dynamic> _extractResponseList(Map<String, dynamic>? response) {
    final dynamic data = response?['data'];
    if (data is List) return data;
    if (data is Map && data['data'] is List) return data['data'];
    return const [];
  }

  bool _hasMorePurchasePages(Map<String, dynamic>? response, int page) {
    final dynamic data = response?['data'];
    if (data is! Map) return false;
    final currentPage =
        int.tryParse(data['current_page']?.toString() ?? '') ?? page;
    final lastPage =
        int.tryParse(data['last_page']?.toString() ?? '') ?? currentPage;
    return currentPage < lastPage;
  }

  List<dynamic> _extractPurchaseItems(Map<String, dynamic> purchaseData) {
    final sources = [
      purchaseData['purchase_items'],
      purchaseData['items'],
      purchaseData['raw_items'],
    ];
    for (final source in sources) {
      if (source is List) return source;
      if (source is String && source.trim().isNotEmpty) {
        try {
          final decoded = jsonDecode(source);
          if (decoded is List) return decoded;
        } catch (_) {}
      }
    }
    return const [];
  }

  bool _purchaseItemMatchesProduct(
    Map<String, dynamic> item, {
    required int productId,
    int? localProductId,
  }) {
    final product = _asStringMap(item['product']);
    final ids =
        [
          item['product_id'],
          item['productId'],
          item['product_local_id'],
          product?['id'],
          product?['local_id'],
        ].map((value) => value?.toString()).whereType<String>();

    final productIds = {
      productId.toString(),
      if (localProductId != null) localProductId.toString(),
    };
    return ids.any(productIds.contains);
  }

  Map<String, dynamic>? _asStringMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) {
      return value.map((key, val) => MapEntry(key.toString(), val));
    }
    return null;
  }

  String _firstString(List<dynamic> values) {
    for (final value in values) {
      final text = value?.toString().trim() ?? '';
      if (text.isNotEmpty && text.toLowerCase() != 'null') return text;
    }
    return '';
  }

  int? _firstInt(List<dynamic> values) {
    for (final value in values) {
      final parsed = int.tryParse(value?.toString() ?? '');
      if (parsed != null && parsed > 0) return parsed;
    }
    return null;
  }

  double? _firstDouble(Map<String, dynamic> data, List<String> keys) {
    for (final key in keys) {
      final parsed = double.tryParse(data[key]?.toString() ?? '');
      if (parsed != null) return parsed;
    }
    return null;
  }

  DateTime? _parseFlexibleDate(String dateString) {
    if (dateString.isEmpty) return null;
    try {
      return ThemeHelper.parseDateSafely(dateString);
    } catch (_) {
      return DateTime.tryParse(dateString);
    }
  }

  Future<void> _handleMenuAction(String result) async {
    final String unit = widget.item['unit'] ?? 'Pcs';
    final double rawSales =
        (widget.item['rawSalesPrice'] as num?)?.toDouble() ?? 0.0;

    if (result == 'serials') {
      final remoteId =
          widget.item['id'] != null
              ? int.tryParse(widget.item['id'].toString())
              : null;
      if (remoteId != null) {
        final prefs = await SharedPreferences.getInstance();
        final branchId =
            prefs.getInt('current_branch_id') ??
            (widget.item['branch_id'] is int
                ? widget.item['branch_id']
                : int.tryParse(widget.item['branch_id']?.toString() ?? ''));
        if (mounted) {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder:
                  (context) => ProductSerialsPage(
                    productId: remoteId,
                    productName: widget.item['name']?.toString() ?? '',
                    productSku: widget.item['sku']?.toString(),
                    branchId: branchId,
                  ),
            ),
          );
        }
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please sync this product first.')),
        );
      }
    } else if (result == 'print_tracing') {
      await _printLocalTracing();
    } else if (result == 'share') {
      final String shareText =
          'Check out this product:\n\n'
          'Name: ${widget.item['name']}\n'
          'Selling Price: ${_formatCurrency(rawSales)}\n'
          'Stock Available: ${_formatUnit(_currentStock, unit)}\n'
          'Category: ${widget.item['category'] ?? 'N/A'}';
      await SharePlus.instance.share(ShareParams(text: shareText));
    } else if (result == 'edit') {
      final bool? updated = await Navigator.push(
        context,
        MaterialPageRoute(
          builder: (context) => AddItemPage(itemToEdit: widget.item),
        ),
      );
      if (updated == true && mounted) {
        Navigator.pop(context, true);
      }
    } else if (result == 'edit_description') {
      final bool? updated = await Navigator.push(
        context,
        MaterialPageRoute(
          builder: (context) => EditProductDescriptionPage(item: widget.item),
        ),
      );
      if (updated == true && mounted) {
        Navigator.pop(context, true);
      }
    } else if (result == 'generate_sticker') {
      ProductStickerDialog.show(context, item: widget.item);
    } else if (result == 'delete') {
      _confirmDelete();
    }
  }

  @override
  Widget build(BuildContext context) {
    final String name = widget.item['name'] ?? 'Item';
    final String unit = widget.item['unit'] ?? 'Pcs';
    final double rawSales =
        (widget.item['rawSalesPrice'] as num?)?.toDouble() ?? 0.0;
    final double rawPurchase =
        (widget.item['rawPurchasePrice'] as num?)?.toDouble() ?? 0.0;
    final double alertLevel =
        (widget.item['stock_alert_level'] as num?)?.toDouble() ?? 10.0;

    final double totalStockCost = rawPurchase * _currentStock;
    final double totalPotentialRevenue = rawSales * _currentStock;
    final double totalPotentialProfit = totalPotentialRevenue - totalStockCost;

    String stockStatus = 'Healthy';
    Color statusColor = _greenColor;
    if (_currentStock <= 0) {
      stockStatus = 'Out of Stock';
      statusColor = _redColor;
    } else if (_currentStock <= alertLevel) {
      stockStatus = 'Low Stock';
      statusColor = _orangeColor;
    }

    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _bgColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back_rounded, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Product Details',
          style: TextStyle(
            color: _textColor,
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          IconButton(
            tooltip: 'Edit Product',
            icon: Icon(Icons.edit_outlined, color: _textColor, size: 22),
            onPressed: () => _handleMenuAction('edit'),
          ),
          IconButton(
            tooltip: 'Refresh stock history',
            icon: Icon(Icons.refresh_rounded, color: _textColor),
            onPressed: _loadHistory,
          ),
          PopupMenuButton<String>(
            icon: Icon(Icons.more_vert_rounded, color: _textColor),
            color: _cardColor,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
            ),
            onSelected: _handleMenuAction,
            itemBuilder:
                (BuildContext context) => <PopupMenuEntry<String>>[
                  const PopupMenuItem<String>(
                    value: 'serials',
                    child: Row(
                      children: [
                        Icon(
                          Icons.qr_code_scanner,
                          color: Color(0xFF1264F4),
                          size: 18,
                        ),
                        SizedBox(width: 12),
                        Text(
                          'IMEI / Serial Numbers',
                          style: TextStyle(
                            color: Color(0xFF1264F4),
                            fontSize: 14,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                  ),
                  PopupMenuItem<String>(
                    value: 'print_tracing',
                    child: Row(
                      children: [
                        const Icon(
                          Icons.picture_as_pdf_outlined,
                          color: Color(0xFF3B82F6),
                          size: 18,
                        ),
                        const SizedBox(width: 12),
                        Text(
                          'Print Product Tracing PDF',
                          style: TextStyle(
                            color: _textColor,
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  PopupMenuItem<String>(
                    value: 'generate_sticker',
                    child: Row(
                      children: [
                        const Icon(
                          Icons.qr_code_2_rounded,
                          color: Color(0xFF10B981),
                          size: 18,
                        ),
                        const SizedBox(width: 12),
                        Text(
                          'Product Sticker / Barcode',
                          style: TextStyle(
                            color: _textColor,
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  PopupMenuItem<String>(
                    value: 'share',
                    child: Row(
                      children: [
                        Icon(Icons.share_outlined, color: _textColor, size: 18),
                        const SizedBox(width: 12),
                        Text(
                          'Share Product',
                          style: TextStyle(color: _textColor, fontSize: 14),
                        ),
                      ],
                    ),
                  ),
                  PopupMenuItem<String>(
                    value: 'edit_description',
                    child: Row(
                      children: [
                        const Icon(
                          Icons.storefront_rounded,
                          color: Color(0xFF10B981),
                          size: 18,
                        ),
                        const SizedBox(width: 12),
                        Text(
                          'Edit Storefront Info',
                          style: TextStyle(
                            color: _textColor,
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const PopupMenuDivider(),
                  const PopupMenuItem<String>(
                    value: 'delete',
                    child: Row(
                      children: [
                        Icon(Icons.delete_outline, color: Colors.red, size: 18),
                        SizedBox(width: 12),
                        Text(
                          'Delete Item',
                          style: TextStyle(
                            color: Colors.red,
                            fontSize: 14,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
          ),
        ],
      ),
      body: Column(
        children: [
          Expanded(
            child: SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 680),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // 1. Kadi Kuu (Rahisi na Smart)
                      _buildSimpleProductSummary(
                        name: name,
                        unit: unit,
                        sellingPrice: rawSales,
                        buyingPrice: rawPurchase,
                        stockStatus: stockStatus,
                        statusColor: statusColor,
                      ),
                      const SizedBox(height: 12),

                      // 2. Vitufe vya Haraka (Quick Shortcuts)
                      _buildQuickActionStrip(),
                      const SizedBox(height: 16),

                      // 3. Historia ya Stoo (Stock History)
                      _buildSimpleSection(
                        icon: Icons.history_rounded,
                        iconColor: _blueColor,
                        title: 'Stock History',
                        subtitle:
                            _movements.isEmpty
                                ? 'See when stock was added or sold'
                                : '${_movements.length} recorded movements',
                        expanded: _showHistory,
                        onTap:
                            () => setState(() => _showHistory = !_showHistory),
                        content: SizedBox(
                          height: 430,
                          child: _buildActivityTab(unit),
                        ),
                      ),
                      const SizedBox(height: 12),

                      // 4. Taarifa Zaidi na Thamani ya Mzigo
                      _buildSimpleSection(
                        icon: Icons.analytics_outlined,
                        iconColor: _greenColor,
                        title: 'Value & More Information',
                        subtitle:
                            'Total stock value, profit estimate & specifications',
                        expanded: _showMoreDetails,
                        onTap:
                            () => setState(
                              () => _showMoreDetails = !_showMoreDetails,
                            ),
                        content: Column(
                          children: [
                            _buildInventoryIntelligenceCard(
                              alertLevel,
                              unit,
                              totalStockCost,
                              totalPotentialRevenue,
                              totalPotentialProfit,
                              stockStatus,
                              statusColor,
                            ),
                            const SizedBox(height: 12),
                            _buildDetailsTab(shrinkWrap: true),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
          _buildBottomActionButtons(),
        ],
      ),
    );
  }

  Widget _buildSimpleProductSummary({
    required String name,
    required String unit,
    required double sellingPrice,
    required double buyingPrice,
    required String stockStatus,
    required Color statusColor,
  }) {
    final image = widget.item['image']?.toString();
    final hasImage = image != null && image.trim().isNotEmpty;
    final String category = widget.item['category']?.toString() ?? 'General';
    final double unitProfit = sellingPrice - buyingPrice;

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.25)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Sehemu ya Juu: Picha + Jina + Beji
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Container(
                height: 72,
                width: 72,
                decoration: BoxDecoration(
                  color: _bgColor,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: _dividerColor.withValues(alpha: 0.2),
                  ),
                  image:
                      hasImage
                          ? DecorationImage(
                            image: ImageHelper.getProductImage(image),
                            fit: BoxFit.cover,
                          )
                          : null,
                ),
                child:
                    hasImage
                        ? null
                        : Icon(
                          Icons.inventory_2_rounded,
                          size: 32,
                          color: _greenColor,
                        ),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      name,
                      style: TextStyle(
                        fontSize: 19,
                        fontWeight: FontWeight.w800,
                        color: _textColor,
                        height: 1.2,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      runSpacing: 6,
                      children: [
                        // Beji ya Hali ya Stoo
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: statusColor.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Container(
                                width: 7,
                                height: 7,
                                decoration: BoxDecoration(
                                  color: statusColor,
                                  shape: BoxShape.circle,
                                ),
                              ),
                              const SizedBox(width: 6),
                              Text(
                                stockStatus == 'Healthy'
                                    ? 'In Stock'
                                    : stockStatus,
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: statusColor,
                                ),
                              ),
                            ],
                          ),
                        ),
                        // Beji ya Kundi (Category)
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: _blueColor.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            category,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: _blueColor,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 18),

          // Boksi Kuu la Idadi ya Stoo Iliyopo (Rahisi Kusomeka)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.07),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: statusColor.withValues(alpha: 0.25)),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'AVAILABLE IN STOCK',
                      style: TextStyle(
                        fontSize: 11,
                        letterSpacing: 0.8,
                        fontWeight: FontWeight.w700,
                        color: _textMuted,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      _formatUnit(_currentStock, unit),
                      style: TextStyle(
                        fontSize: 28,
                        fontWeight: FontWeight.w900,
                        color: _textColor,
                      ),
                    ),
                  ],
                ),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.15),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    _currentStock <= 0
                        ? Icons.warning_amber_rounded
                        : Icons.layers_rounded,
                    color: statusColor,
                    size: 26,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),

          // Viboksi vya Bei ya Kuuza na Kununua
          Row(
            children: [
              Expanded(
                child: _buildSimplePrice(
                  label: 'Selling Price',
                  value: sellingPrice,
                  color: _greenColor,
                  icon: Icons.sell_outlined,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _buildSimplePrice(
                  label: 'Buying Price',
                  value: buyingPrice,
                  color: _textColor,
                  icon: Icons.shop_2,
                ),
              ),
            ],
          ),

          // Faida kwa Kipande Kimoja (Unit Profit Banner)
          if (sellingPrice > 0 && buyingPrice > 0) ...[
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: _bgColor,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      Icon(
                        Icons.trending_up_rounded,
                        size: 16,
                        color: unitProfit >= 0 ? _greenColor : _redColor,
                      ),
                      const SizedBox(width: 6),
                      Text(
                        'Profit per 1 $unit',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: _textMuted,
                        ),
                      ),
                    ],
                  ),
                  Text(
                    _formatCurrency(unitProfit),
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: unitProfit >= 0 ? _greenColor : _redColor,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSimplePrice({
    required String label,
    required double value,
    required Color color,
    required IconData icon,
  }) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 14, color: _textMuted),
              const SizedBox(width: 5),
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                  color: _textMuted,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              _formatCurrency(value),
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w800,
                color: color,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickActionStrip() {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          _buildQuickActionChip(
            icon: Icons.qr_code_2_rounded,
            label: 'Sticker / Barcode',
            color: _greenColor,
            onTap: () => _handleMenuAction('generate_sticker'),
          ),
          const SizedBox(width: 8),
          _buildQuickActionChip(
            icon: Icons.qr_code_scanner_rounded,
            label: 'Serial / IMEI',
            color: _blueColor,
            onTap: () => _handleMenuAction('serials'),
          ),
          const SizedBox(width: 8),
          _buildQuickActionChip(
            icon: Icons.picture_as_pdf_outlined,
            label: 'PDF Report',
            color: _orangeColor,
            onTap: () => _handleMenuAction('print_tracing'),
          ),
          const SizedBox(width: 8),
          _buildQuickActionChip(
            icon: Icons.share_outlined,
            label: 'Share',
            color: _textColor,
            onTap: () => _handleMenuAction('share'),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickActionChip({
    required IconData icon,
    required String label,
    required Color color,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
        decoration: BoxDecoration(
          color: _cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: _dividerColor.withValues(alpha: 0.25)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 16, color: color),
            const SizedBox(width: 6),
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: _textColor,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSimpleSection({
    required IconData icon,
    required Color iconColor,
    required String title,
    required String subtitle,
    required bool expanded,
    required VoidCallback onTap,
    required Widget content,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.25)),
      ),
      child: Column(
        children: [
          InkWell(
            onTap: onTap,
            borderRadius: BorderRadius.circular(16),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(9),
                    decoration: BoxDecoration(
                      color: iconColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(icon, color: iconColor, size: 22),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          title,
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w700,
                            color: _textColor,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          subtitle,
                          style: TextStyle(fontSize: 12, color: _textMuted),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.all(4),
                    decoration: BoxDecoration(
                      color: _bgColor,
                      shape: BoxShape.circle,
                    ),
                    child: Icon(
                      expanded
                          ? Icons.keyboard_arrow_up_rounded
                          : Icons.keyboard_arrow_down_rounded,
                      color: _textMuted,
                      size: 20,
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (expanded) ...[
            Divider(height: 1, color: _dividerColor.withValues(alpha: 0.25)),
            Padding(padding: const EdgeInsets.all(12), child: content),
          ],
        ],
      ),
    );
  }

  Widget _buildInventoryIntelligenceCard(
    double alertLevel,
    String unit,
    double totalStockCost,
    double totalPotentialRevenue,
    double totalPotentialProfit,
    String stockStatus,
    Color statusColor,
  ) {
    final double marginPct =
        totalPotentialRevenue > 0
            ? (totalPotentialProfit / totalPotentialRevenue * 100)
            : 0.0;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.insights_rounded, color: _greenColor, size: 20),
                  const SizedBox(width: 8),
                  Text(
                    'Total Stock Value',
                    style: TextStyle(
                      color: _textColor,
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
              if (totalPotentialRevenue > 0)
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 8,
                    vertical: 3,
                  ),
                  decoration: BoxDecoration(
                    color: (marginPct >= 0 ? _greenColor : _redColor)
                        .withValues(alpha: 0.15),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    '${marginPct >= 0 ? '+' : ''}${marginPct.toStringAsFixed(1)}% Margin',
                    style: TextStyle(
                      color: marginPct >= 0 ? _greenColor : _redColor,
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: _buildHealthMetric(
                  label: 'Stock Cost',
                  value: _formatCurrency(totalStockCost),
                ),
              ),
              Expanded(
                child: _buildHealthMetric(
                  label: 'Expected Sales',
                  value: _formatCurrency(totalPotentialRevenue),
                  valueColor: _blueColor,
                ),
              ),
              Expanded(
                child: _buildHealthMetric(
                  label: 'Expected Profit',
                  value: _formatCurrency(totalPotentialProfit),
                  valueColor: _greenColor,
                  alignment: CrossAxisAlignment.end,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildHealthMetric({
    required String label,
    required String value,
    Color? valueColor,
    CrossAxisAlignment alignment = CrossAxisAlignment.start,
  }) {
    return Column(
      crossAxisAlignment: alignment,
      children: [
        Text(label, style: TextStyle(color: _textMuted, fontSize: 11)),
        const SizedBox(height: 4),
        FittedBox(
          fit: BoxFit.scaleDown,
          alignment:
              alignment == CrossAxisAlignment.end
                  ? Alignment.centerRight
                  : Alignment.centerLeft,
          child: Text(
            value,
            style: TextStyle(
              color: valueColor ?? _textColor,
              fontSize: 13,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _printLocalTracing() async {
    try {
      final period =
          _selectedDateRange == null
              ? _selectedPeriodFilter
              : '${DateFormat('dd MMM yyyy').format(_selectedDateRange!.start)} - ${DateFormat('dd MMM yyyy').format(_selectedDateRange!.end)}';
      final bytes = await ProductTracingPdf.build(
        product: Map<String, dynamic>.from(widget.item),
        stock: _currentStock,
        movements:
            _filteredMovements
                .map((row) => Map<String, dynamic>.from(row as Map))
                .toList(),
        period: period,
        activity: _selectedActivityFilter,
      );
      if (!mounted) return;
      await Printing.layoutPdf(
        onLayout: (_) async => bytes,
        name: 'Product_Activity_${widget.item['local_id'] ?? 'local'}',
      );
    } catch (error) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Could not print product report: $error')),
      );
    }
  }

  List<dynamic> get _filteredMovements =>
      _movements.where((movement) {
        final type = movement['type'] ?? '';
        if (_selectedActivityFilter == 'Sales') {
          return type == 'sale';
        }
        if (_selectedActivityFilter == 'Added') {
          return type == 'adjustment_add' ||
              type == 'opening_stock' ||
              type == 'add' ||
              type == 'purchase' ||
              type == 'return_in';
        }
        if (_selectedActivityFilter == 'Reduced') {
          return type == 'adjustment_reduce' ||
              type == 'reduce' ||
              type == 'waste' ||
              type == 'return_out' ||
              type == 'out';
        }
        if (_selectedActivityFilter == 'Purchases') {
          return type == 'purchase';
        }
        return true;
      }).toList();

  Widget _buildActivityTab(String unit) {
    final bool hasActiveFilters = _hasActiveFilters;
    final filteredMovements = _filteredMovements;

    return Column(
      children: [
        Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: _bgColor,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Period Filter Chips
              Row(
                children: [
                  Expanded(
                    child: SingleChildScrollView(
                      scrollDirection: Axis.horizontal,
                      child: Row(
                        children: [
                          ...[
                            'All Time',
                            'Today',
                            'This Week',
                            'This Month',
                          ].map((period) {
                            final isSelected = period == _selectedPeriodFilter;
                            return Padding(
                              padding: const EdgeInsets.only(right: 6),
                              child: ChoiceChip(
                                showCheckmark: false,
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 6,
                                ),
                                visualDensity: VisualDensity.compact,
                                label: Text(period),
                                selected: isSelected,
                                selectedColor: _blueColor,
                                backgroundColor: _cardColor,
                                labelStyle: TextStyle(
                                  color: isSelected ? Colors.white : _textMuted,
                                  fontSize: 12,
                                  fontWeight:
                                      isSelected
                                          ? FontWeight.bold
                                          : FontWeight.normal,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(10),
                                  side: BorderSide(
                                    color:
                                        isSelected
                                            ? _blueColor
                                            : _dividerColor.withValues(
                                              alpha: 0.2,
                                            ),
                                  ),
                                ),
                                onSelected: (val) {
                                  if (val) {
                                    setState(() {
                                      _selectedPeriodFilter = period;
                                      _selectedDateRange = null;
                                    });
                                    _loadHistory();
                                  }
                                },
                              ),
                            );
                          }),
                          Padding(
                            padding: const EdgeInsets.only(right: 6),
                            child: ActionChip(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 6,
                              ),
                              visualDensity: VisualDensity.compact,
                              avatar: Icon(
                                Icons.date_range,
                                size: 14,
                                color:
                                    _selectedPeriodFilter == 'Custom'
                                        ? Colors.white
                                        : _textMuted,
                              ),
                              label: Text(
                                _selectedPeriodFilter == 'Custom' &&
                                        _selectedDateRange != null
                                    ? '${DateFormat('dd MMM').format(_selectedDateRange!.start)} - ${DateFormat('dd MMM').format(_selectedDateRange!.end)}'
                                    : 'Custom Date',
                              ),
                              backgroundColor:
                                  _selectedPeriodFilter == 'Custom'
                                      ? _blueColor
                                      : _cardColor,
                              labelStyle: TextStyle(
                                color:
                                    _selectedPeriodFilter == 'Custom'
                                        ? Colors.white
                                        : _textMuted,
                                fontSize: 12,
                                fontWeight:
                                    _selectedPeriodFilter == 'Custom'
                                        ? FontWeight.bold
                                        : FontWeight.normal,
                              ),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                                side: BorderSide(
                                  color:
                                      _selectedPeriodFilter == 'Custom'
                                          ? _blueColor
                                          : _dividerColor.withValues(
                                            alpha: 0.2,
                                          ),
                                ),
                              ),
                              onPressed: _pickDateRange,
                            ),
                          ),
                          if (hasActiveFilters)
                            ActionChip(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 6,
                              ),
                              visualDensity: VisualDensity.compact,
                              avatar: const Icon(
                                Icons.close,
                                size: 14,
                                color: Colors.redAccent,
                              ),
                              label: const Text('Clear'),
                              backgroundColor: Colors.redAccent.withValues(
                                alpha: 0.12,
                              ),
                              labelStyle: const TextStyle(
                                color: Colors.redAccent,
                                fontSize: 12,
                                fontWeight: FontWeight.bold,
                              ),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                                side: const BorderSide(color: Colors.redAccent),
                              ),
                              onPressed: _clearFilters,
                            ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              // Activity Filter Chips
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children:
                      ['All', 'Sales', 'Added', 'Reduced', 'Purchases'].map((
                        filter,
                      ) {
                        final isSelected = filter == _selectedActivityFilter;
                        return Padding(
                          padding: const EdgeInsets.only(right: 6),
                          child: ChoiceChip(
                            showCheckmark: false,
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 6,
                            ),
                            visualDensity: VisualDensity.compact,
                            label: Text(filter),
                            selected: isSelected,
                            selectedColor: _greenColor,
                            backgroundColor: _cardColor,
                            labelStyle: TextStyle(
                              color: isSelected ? Colors.white : _textMuted,
                              fontSize: 12,
                              fontWeight:
                                  isSelected
                                      ? FontWeight.bold
                                      : FontWeight.normal,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                              side: BorderSide(
                                color:
                                    isSelected
                                        ? _greenColor
                                        : _dividerColor.withValues(alpha: 0.2),
                              ),
                            ),
                            onSelected: (val) {
                              if (val) {
                                setState(() {
                                  _selectedActivityFilter = filter;
                                });
                                _loadHistory();
                              }
                            },
                          ),
                        );
                      }).toList(),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 10),
        Expanded(
          child: _buildHistoryBody(filteredMovements, hasActiveFilters, unit),
        ),
      ],
    );
  }

  Widget _buildHistoryBody(
    List<dynamic> filteredMovements,
    bool hasActiveFilters,
    String unit,
  ) {
    if (_isLoadingHistory) {
      return Center(child: CircularProgressIndicator(color: _greenColor));
    }

    if (_historyError != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(20.0),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(Icons.history_toggle_off, size: 40, color: _textMuted),
              const SizedBox(height: 10),
              Text(
                _historyError!,
                textAlign: TextAlign.center,
                style: TextStyle(color: _textMuted, fontSize: 13),
              ),
              const SizedBox(height: 10),
              ElevatedButton.icon(
                onPressed: _loadHistory,
                icon: const Icon(Icons.refresh, color: Colors.white, size: 18),
                label: const Text(
                  'Try Again',
                  style: TextStyle(color: Colors.white),
                ),
                style: ElevatedButton.styleFrom(backgroundColor: _greenColor),
              ),
            ],
          ),
        ),
      );
    }

    if (filteredMovements.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.history_rounded,
              size: 40,
              color: _textMuted.withValues(alpha: 0.5),
            ),
            const SizedBox(height: 10),
            Text(
              hasActiveFilters
                  ? 'No stock movements for this filter.'
                  : 'No stock movements yet.',
              style: TextStyle(color: _textMuted, fontSize: 13),
            ),
          ],
        ),
      );
    }

    final NumberFormat qtyFormat = NumberFormat('#,##0.##');

    return ListView.builder(
      itemCount: filteredMovements.length,
      itemBuilder: (context, index) {
        final movement = filteredMovements[index];
        final type = movement['type'] ?? 'unknown';
        final double quantity =
            double.tryParse(movement['quantity']?.toString() ?? '') ?? 0.0;
        final double after =
            double.tryParse(movement['after_quantity']?.toString() ?? '') ??
            0.0;
        final String note = movement['note'] ?? '';
        final String createdAtStr = movement['created_at'] ?? '';
        final String creatorName = movement['creator']?['name'] ?? 'Admin';

        String formattedDate = 'N/A';
        try {
          if (createdAtStr.isNotEmpty) {
            final parsedDate = DateTime.parse(createdAtStr).toLocal();
            formattedDate = DateFormat(
              'dd MMM yyyy • hh:mm a',
            ).format(parsedDate);
          }
        } catch (_) {}

        bool isAddition = true;
        String typeLabel = 'Stock Added';
        IconData typeIcon = Icons.add_rounded;
        Color typeColor = _greenColor;

        if (type == 'sale') {
          isAddition = false;
          typeLabel = 'Sold';
          typeIcon = Icons.shopping_cart_outlined;
          typeColor = _redColor;
        } else if (type == 'adjustment_reduce') {
          isAddition = false;
          typeLabel = 'Removed';
          typeIcon = Icons.remove_rounded;
          typeColor = _orangeColor;
        } else if (type == 'opening_stock') {
          typeLabel = 'Opening Stock';
          typeIcon = Icons.inventory_2_outlined;
          typeColor = _blueColor;
        } else if (type == 'purchase') {
          typeLabel = 'Purchased';
          typeIcon = Icons.shopping_bag_outlined;
          typeColor = const Color(0xFF8B5CF6);
        }

        return Container(
          margin: const EdgeInsets.only(bottom: 8),
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: _bgColor,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: _dividerColor.withValues(alpha: 0.18)),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: typeColor.withValues(alpha: 0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(typeIcon, color: typeColor, size: 18),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      typeLabel,
                      style: TextStyle(
                        color: _textColor,
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    if (note.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        note,
                        style: TextStyle(color: _textColor, fontSize: 12),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                    const SizedBox(height: 3),
                    Text(
                      '$formattedDate • $creatorName',
                      style: TextStyle(color: _textMuted, fontSize: 11),
                    ),
                  ],
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    '${isAddition ? '+' : '-'}${_formatUnit(quantity, unit)}',
                    style: TextStyle(
                      color: typeColor,
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    'Left: ${qtyFormat.format(after)}',
                    style: TextStyle(color: _textMuted, fontSize: 11),
                  ),
                ],
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildDetailsTab({bool shrinkWrap = false}) {
    final bool isService = widget.item['is_service'] ?? false;
    final String type = isService ? 'Service' : 'Physical Product';
    final String sku = widget.item['sku'] ?? 'N/A';
    final String barcode = widget.item['barcode'] ?? 'N/A';
    final String category = widget.item['category'] ?? 'Uncategorized';
    final String unit = widget.item['unit'] ?? 'Pcs';
    final double alertLevel =
        (widget.item['stock_alert_level'] as num?)?.toDouble() ?? 10.0;

    final bool isOnline =
        widget.item['is_online_visible'] == true ||
        (_productDescription?['is_online_visible'] == 1 ||
            _productDescription?['is_online_visible'] == true);

    final String onlineTitle =
        _productDescription?['title']?.toString() ?? widget.item['name'] ?? '';
    final String shortDesc =
        _productDescription?['short_description']?.toString() ??
        widget.item['description'] ??
        '';
    final String fullDesc =
        _productDescription?['full_description']?.toString() ?? '';
    final String seoKeywords =
        _productDescription?['seo_keywords']?.toString() ?? '';

    List<Map<String, String>> specs = [];
    if (_productDescription?['specifications'] != null) {
      try {
        final parsed = json.decode(
          _productDescription!['specifications'].toString(),
        );
        if (parsed is List) {
          for (var row in parsed) {
            if (row is Map) {
              specs.add({
                'key': row['key']?.toString() ?? '',
                'value': row['value']?.toString() ?? '',
              });
            }
          }
        }
      } catch (_) {}
    }

    List<String> tags = [];
    if (_productDescription?['tags'] != null) {
      try {
        final parsed = json.decode(_productDescription!['tags'].toString());
        if (parsed is List) {
          for (var t in parsed) {
            if (t != null && t.toString().isNotEmpty) {
              tags.add(t.toString());
            }
          }
        }
      } catch (_) {}
    }

    return ListView(
      shrinkWrap: shrinkWrap,
      physics:
          shrinkWrap
              ? const NeverScrollableScrollPhysics()
              : const AlwaysScrollableScrollPhysics(),
      padding: EdgeInsets.zero,
      children: [
        // Storefront Status Card
        Container(
          margin: const EdgeInsets.only(bottom: 10),
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color:
                isOnline
                    ? _greenColor.withValues(alpha: 0.08)
                    : _orangeColor.withValues(alpha: 0.08),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color:
                  isOnline
                      ? _greenColor.withValues(alpha: 0.3)
                      : _orangeColor.withValues(alpha: 0.3),
            ),
          ),
          child: Row(
            children: [
              Icon(
                isOnline ? Icons.language_rounded : Icons.storefront_outlined,
                color: isOnline ? _greenColor : _orangeColor,
                size: 22,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      isOnline ? 'Online Storefront: LIVE' : 'In-Store Only',
                      style: TextStyle(
                        color: isOnline ? _greenColor : _orangeColor,
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    Text(
                      isOnline
                          ? 'Customers can see this online.'
                          : 'Hidden from online shop.',
                      style: TextStyle(color: _textMuted, fontSize: 11),
                    ),
                  ],
                ),
              ),
              TextButton.icon(
                onPressed: () async {
                  final shouldRefresh = await Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder:
                          (context) =>
                              EditProductDescriptionPage(item: widget.item),
                    ),
                  );
                  if (shouldRefresh == true) {
                    _loadProductDescription();
                  }
                },
                icon: const Icon(Icons.edit_rounded, size: 14),
                label: const Text('Edit'),
                style: TextButton.styleFrom(foregroundColor: _greenColor),
              ),
            ],
          ),
        ),

        if (onlineTitle.isNotEmpty)
          _buildDetailRow('Online Title', onlineTitle),
        _buildDetailRow('Category', category),
        _buildDetailRow('Item Type', type),
        _buildDetailRow('Low Stock Alert', _formatUnit(alertLevel, unit)),
        _buildDetailRow('SKU Code', sku),
        _buildDetailRow('Barcode', barcode),

        if (shortDesc.isNotEmpty)
          _buildDetailRow('Short Description', shortDesc),

        if (fullDesc.isNotEmpty)
          Container(
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: _bgColor,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Full Description',
                  style: TextStyle(color: _textMuted, fontSize: 12),
                ),
                const SizedBox(height: 4),
                Text(
                  fullDesc,
                  style: TextStyle(color: _textColor, fontSize: 13),
                ),
              ],
            ),
          ),

        if (specs.isNotEmpty)
          Container(
            margin: const EdgeInsets.only(bottom: 8),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: _bgColor,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Specifications',
                  style: TextStyle(color: _textMuted, fontSize: 12),
                ),
                const SizedBox(height: 6),
                ...specs.map(
                  (spec) => Padding(
                    padding: const EdgeInsets.symmetric(vertical: 3),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          spec['key'] ?? '',
                          style: TextStyle(color: _textColor, fontSize: 13),
                        ),
                        Text(
                          spec['value'] ?? '',
                          style: TextStyle(
                            color: _greenColor,
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),

        if (tags.isNotEmpty)
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children:
                tags
                    .map(
                      (tag) => Chip(
                        label: Text(tag, style: const TextStyle(fontSize: 11)),
                        backgroundColor: _greenColor.withValues(alpha: 0.1),
                      ),
                    )
                    .toList(),
          ),

        if (seoKeywords.isNotEmpty)
          _buildDetailRow('SEO Keywords', seoKeywords),
      ],
    );
  }

  Widget _buildDetailRow(String title, String content) {
    return Container(
      margin: const EdgeInsets.only(bottom: 6),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: BorderRadius.circular(10),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(title, style: TextStyle(color: _textMuted, fontSize: 12)),
          const SizedBox(width: 12),
          Expanded(
            child: Text(
              content,
              textAlign: TextAlign.end,
              style: TextStyle(
                color: _textColor,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // Bottom Bar iliyo salama dhidi ya System Navbar ya Simu
  Widget _buildBottomActionButtons() {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: _cardColor,
        border: Border(
          top: BorderSide(color: _dividerColor.withValues(alpha: 0.25)),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, -3),
          ),
        ],
      ),
      child: SafeArea(
        top: false,
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 680),
            child: Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              child: Row(
                children: [
                  Expanded(
                    child: SizedBox(
                      height: 50,
                      child: ElevatedButton.icon(
                        onPressed: () => _showAdjustStockDialog('add'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _greenColor,
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                          elevation: 0,
                        ),
                        icon: const Icon(Icons.add_circle_outline, size: 20),
                        label: const Text(
                          'Add Stock (+)',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: SizedBox(
                      height: 50,
                      child: ElevatedButton.icon(
                        onPressed: () => _showAdjustStockDialog('reduce'),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _orangeColor,
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                          elevation: 0,
                        ),
                        icon: const Icon(Icons.remove_circle_outline, size: 20),
                        label: const Text(
                          'Remove (-)',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _showAdjustStockDialog(String type) async {
    final int? remoteId = int.tryParse(widget.item['id']?.toString() ?? '');
    final int? localId = int.tryParse(
      widget.item['local_id']?.toString() ?? '',
    );

    if (remoteId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Cannot adjust stock for unsynced item.'),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    final prefs = await SharedPreferences.getInstance();
    final int? branchId = prefs.getInt('current_branch_id');
    if (branchId == null) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Please select a branch first.'),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }
    if (!mounted) return;

    final tracksDevices =
        widget.item['track_serials'] == true ||
        widget.item['track_serials'] == 1 ||
        widget.item['track_serials'] == '1';
    final serialsController = TextEditingController();
    String? errorText;
    final qtyController = TextEditingController();
    final noteController = TextEditingController();
    final priceController = TextEditingController(
      text: (widget.item['rawPurchasePrice'] ?? '').toString(),
    );
    final batchOptionsFuture = _loadPurchaseBatchOptions(
      productId: remoteId,
      localProductId: localId,
      branchId: branchId,
    ).then(
      (batches) =>
          type == 'reduce'
              ? batches.where((batch) => batch.remaining > 0).toList()
              : batches,
    );
    _PurchaseBatchOption? selectedBatch;

    String selectedReason = type == 'add' ? 'Restock Purchase' : 'Damaged';
    final List<String> reductionReasons = [
      'Damaged',
      'Expired',
      'Lost',
      'Internal Use',
      'Correction',
      'Transfer',
      'Other',
    ];
    final List<String> additionReasons = [
      'Restock Purchase',
      'Correction / Audit',
      'Supplier Return',
      'Transfer In',
      'Other',
    ];

    bool isSubmitting = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (sheetContext) {
        return StatefulBuilder(
          builder: (dialogContext, setDialogState) {
            final reasons = type == 'add' ? additionReasons : reductionReasons;

            return Container(
              decoration: BoxDecoration(
                color: _cardColor,
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(20),
                ),
              ),
              padding: EdgeInsets.only(
                left: 20,
                right: 20,
                top: 20,
                bottom:
                    MediaQuery.of(dialogContext).viewInsets.bottom +
                    MediaQuery.viewPaddingOf(dialogContext).bottom +
                    20,
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          type == 'add'
                              ? 'Add Product Stock (+)'
                              : 'Remove / Reduce Stock (-)',
                          style: TextStyle(
                            color: _textColor,
                            fontSize: 17,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        IconButton(
                          icon: Icon(Icons.close, color: _textColor),
                          onPressed: () => Navigator.pop(dialogContext),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    FutureBuilder<List<_PurchaseBatchOption>>(
                      future: batchOptionsFuture,
                      builder: (context, snapshot) {
                        final isLoading =
                            snapshot.connectionState == ConnectionState.waiting;
                        final batches = snapshot.data ?? const [];
                        final accentColor =
                            type == 'add' ? _greenColor : _orangeColor;

                        if (isLoading) {
                          return Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 14,
                            ),
                            decoration: BoxDecoration(
                              border: Border.all(
                                color: _dividerColor.withValues(alpha: 0.35),
                              ),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Row(
                              children: [
                                SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: accentColor,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Text(
                                  'Loading purchase references...',
                                  style: TextStyle(color: _textMuted),
                                ),
                              ],
                            ),
                          );
                        }

                        if (batches.isEmpty) {
                          selectedBatch = null;
                          return Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: _orangeColor.withValues(alpha: 0.08),
                              border: Border.all(
                                color: _orangeColor.withValues(alpha: 0.35),
                              ),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(
                              type == 'add'
                                  ? 'No purchase reference found for this product. Create/receive a purchase first.'
                                  : 'No purchase batch with remaining stock found for this product.',
                              style: TextStyle(
                                color: _textColor,
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          );
                        }

                        selectedBatch ??= batches.first;
                        if (!batches.any(
                          (batch) => batch.identity == selectedBatch!.identity,
                        )) {
                          selectedBatch = batches.first;
                        }

                        return DropdownButtonFormField<_PurchaseBatchOption>(
                          value: selectedBatch,
                          isExpanded: true,
                          dropdownColor: _cardColor,
                          style: TextStyle(color: _textColor, fontSize: 14),
                          decoration: InputDecoration(
                            labelText:
                                type == 'add'
                                    ? 'Purchase Reference *'
                                    : 'Purchase Batch *',
                            labelStyle: TextStyle(color: _textMuted),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderSide: BorderSide(color: accentColor),
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          items:
                              batches.map((batch) {
                                final date =
                                    batch.date == null
                                        ? ''
                                        : DateFormat(
                                          'dd MMM yyyy',
                                        ).format(batch.date!);
                                final stockText =
                                    '${_formatUnit(batch.remaining, widget.item['unit'] ?? 'pcs')} left';
                                return DropdownMenuItem<_PurchaseBatchOption>(
                                  value: batch,
                                  child: Text(
                                    [
                                      batch.purchaseNo,
                                      if (date.isNotEmpty) date,
                                      stockText,
                                    ].join(' • '),
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                );
                              }).toList(),
                          selectedItemBuilder:
                              (context) =>
                                  batches
                                      .map(
                                        (batch) => Text(
                                          '${batch.purchaseNo} • ${_formatUnit(batch.remaining, widget.item['unit'] ?? 'pcs')} left',
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                      )
                                      .toList(),
                          onChanged: (batch) {
                            setDialogState(() {
                              selectedBatch = batch;
                              if (type == 'add' && batch != null) {
                                priceController.text =
                                    batch.buyPrice > 0
                                        ? batch.buyPrice.toStringAsFixed(0)
                                        : priceController.text;
                              }
                            });
                          },
                        );
                      },
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: qtyController,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      style: TextStyle(color: _textColor, fontSize: 14),
                      decoration: InputDecoration(
                        labelText: 'Quantity *',
                        labelStyle: TextStyle(color: _textMuted),
                        hintText: 'e.g. 10',
                        hintStyle: TextStyle(
                          color: _textMuted.withValues(alpha: 0.5),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderSide: BorderSide(
                            color: type == 'add' ? _greenColor : _orangeColor,
                          ),
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                    const SizedBox(height: 10),
                    DropdownButtonFormField<String>(
                      value: selectedReason,
                      dropdownColor: _cardColor,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      decoration: InputDecoration(
                        labelText: 'Reason / Purpose *',
                        labelStyle: TextStyle(color: _textMuted),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderSide: BorderSide(
                            color: type == 'add' ? _greenColor : _orangeColor,
                          ),
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      items:
                          reasons.map((reason) {
                            return DropdownMenuItem<String>(
                              value: reason,
                              child: Text(reason),
                            );
                          }).toList(),
                      onChanged: (val) {
                        if (val != null) {
                          setDialogState(() {
                            selectedReason = val;
                          });
                        }
                      },
                    ),
                    const SizedBox(height: 10),
                    if (type == 'add') ...[
                      TextField(
                        controller: priceController,
                        keyboardType: const TextInputType.numberWithOptions(
                          decimal: true,
                        ),
                        style: TextStyle(color: _textColor, fontSize: 14),
                        decoration: InputDecoration(
                          labelText: 'Purchase Unit Price (Optional)',
                          labelStyle: TextStyle(color: _textMuted),
                          hintText: 'e.g. 5000',
                          hintStyle: TextStyle(
                            color: _textMuted.withValues(alpha: 0.5),
                          ),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                          focusedBorder: OutlineInputBorder(
                            borderSide: BorderSide(color: _greenColor),
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                      ),
                      const SizedBox(height: 10),
                    ],
                    if (type == 'add' && tracksDevices) ...[
                      Row(
                        children: [
                          const Expanded(
                            child: Text(
                              'IMEI / Serial numbers *',
                              style: TextStyle(fontWeight: FontWeight.bold),
                            ),
                          ),
                          TextButton.icon(
                            onPressed:
                                isSubmitting
                                    ? null
                                    : () async {
                                      final code = await Navigator.push<String>(
                                        dialogContext,
                                        MaterialPageRoute(
                                          builder:
                                              (_) => const BarcodeScannerPage(),
                                        ),
                                      );
                                      if (!dialogContext.mounted ||
                                          code == null ||
                                          code.trim().isEmpty) {
                                        return;
                                      }
                                      final previous =
                                          serialsController.text.trim();
                                      serialsController.text =
                                          previous.isEmpty
                                              ? code.trim()
                                              : '$previous\n${code.trim()}';
                                    },
                            icon: const Icon(Icons.qr_code_scanner),
                            label: const Text('Scan'),
                          ),
                        ],
                      ),
                      TextField(
                        controller: serialsController,
                        maxLines: 4,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          hintText:
                              'One NEW device per line. IMEI1, IMEI2 for the same device.',
                          hintStyle: TextStyle(color: _textMuted),
                          helperText:
                              'Enter exactly one device for every unit you are adding.',
                          helperMaxLines: 2,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                      ),
                      const SizedBox(height: 10),
                    ],
                    TextField(
                      controller: noteController,
                      style: TextStyle(color: _textColor, fontSize: 14),
                      decoration: InputDecoration(
                        labelText: 'Additional Notes (Optional)',
                        labelStyle: TextStyle(color: _textMuted),
                        hintText: 'e.g. End of month audit adjustment',
                        hintStyle: TextStyle(
                          color: _textMuted.withValues(alpha: 0.5),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderSide: BorderSide(
                            color: type == 'add' ? _greenColor : _orangeColor,
                          ),
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                    const SizedBox(height: 20),
                    if (errorText != null) ...[
                      Text(
                        errorText!,
                        style: TextStyle(
                          color: _redColor,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 12),
                    ],
                    SizedBox(
                      height: 50,
                      child: ElevatedButton(
                        onPressed:
                            isSubmitting
                                ? null
                                : () async {
                                  final double? quantity = double.tryParse(
                                    qtyController.text,
                                  );
                                  if (quantity == null ||
                                      !quantity.isFinite ||
                                      quantity <= 0) {
                                    setDialogState(
                                      () =>
                                          errorText =
                                              'Please enter a valid quantity.',
                                    );
                                    return;
                                  }
                                  final batch = selectedBatch;
                                  if (batch == null) {
                                    setDialogState(
                                      () =>
                                          errorText =
                                              'Please select a purchase reference first.',
                                    );
                                    return;
                                  }
                                  if (type == 'reduce' &&
                                      quantity > batch.remaining) {
                                    setDialogState(
                                      () =>
                                          errorText =
                                              'The selected batch has only ${batch.remaining} units remaining.',
                                    );
                                    return;
                                  }
                                  if (type == 'add' && tracksDevices) {
                                    final lines =
                                        serialsController.text
                                            .split(RegExp(r'\r\n|\r|\n'))
                                            .where(
                                              (line) => line.trim().isNotEmpty,
                                            )
                                            .toList();
                                    final identifiers =
                                        lines
                                            .expand((line) => line.split(','))
                                            .map(
                                              (id) => id.trim().toUpperCase(),
                                            )
                                            .toList();
                                    if (quantity != quantity.roundToDouble() ||
                                        lines.length != quantity ||
                                        identifiers.any((id) => id.isEmpty) ||
                                        identifiers.toSet().length !=
                                            identifiers.length) {
                                      setDialogState(
                                        () =>
                                            errorText =
                                                'Enter $quantity new devices, one per line, with unique IMEI/serial numbers.',
                                      );
                                      return;
                                    }
                                  }

                                  final sheetNavigator = Navigator.of(
                                    sheetContext,
                                  );
                                  final pageMessenger = ScaffoldMessenger.of(
                                    context,
                                  );

                                  try {
                                    setDialogState(() {
                                      isSubmitting = true;
                                      errorText = null;
                                    });

                                    final double? buyPrice = double.tryParse(
                                      priceController.text,
                                    );

                                    String fullNote = '[$selectedReason]';
                                    if (noteController.text.trim().isNotEmpty) {
                                      fullNote +=
                                          ' ${noteController.text.trim()}';
                                    }

                                    final result =
                                        await ProductApiService.adjustProductStock(
                                          productId: remoteId,
                                          branchId: branchId,
                                          type: type,
                                          quantity: quantity,
                                          note: fullNote,
                                          serialEntries:
                                              type == 'add' && tracksDevices
                                                  ? serialsController.text
                                                      .trim()
                                                  : null,
                                          buyPrice: buyPrice,
                                          purchaseId: batch.purchaseId,
                                          purchaseItemId: batch.purchaseItemId,
                                          batchId: batch.batchId,
                                        );

                                    if (!mounted || !dialogContext.mounted) {
                                      return;
                                    }
                                    if (result.isSuccess) {
                                      if (localId != null) {
                                        await DatabaseHelper().updateLocalStock(
                                          localId,
                                          quantity,
                                          type,
                                        );
                                      }

                                      if (!mounted || !dialogContext.mounted) {
                                        return;
                                      }
                                      sheetNavigator.pop();

                                      setState(() {
                                        _currentStock +=
                                            type == 'add'
                                                ? quantity
                                                : -quantity;
                                      });
                                      _loadHistory();
                                      pageMessenger.showSnackBar(
                                        SnackBar(
                                          content: Text(
                                            type == 'add'
                                                ? 'Stock added and synced successfully!'
                                                : 'Stock adjusted and synced successfully!',
                                          ),
                                          backgroundColor: _greenColor,
                                        ),
                                      );
                                    } else {
                                      setDialogState(() {
                                        errorText =
                                            result.message ??
                                            'Failed to adjust stock.';
                                        isSubmitting = false;
                                      });
                                    }
                                  } catch (e) {
                                    if (!mounted || !dialogContext.mounted) {
                                      return;
                                    }
                                    setDialogState(() {
                                      errorText = 'Error: $e';
                                      isSubmitting = false;
                                    });
                                  }
                                },
                        style: ElevatedButton.styleFrom(
                          backgroundColor:
                              type == 'add' ? _greenColor : _orangeColor,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                          elevation: 0,
                        ),
                        child:
                            isSubmitting
                                ? const SizedBox(
                                  height: 20,
                                  width: 20,
                                  child: CircularProgressIndicator(
                                    color: Colors.white,
                                    strokeWidth: 2,
                                  ),
                                )
                                : Text(
                                  type == 'add'
                                      ? 'Confirm Add Stock'
                                      : 'Confirm Stock Adjustment',
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 15,
                                    fontWeight: FontWeight.bold,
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
      },
    );
  }

  void _confirmDelete() {
    showDialog(
      context: context,
      builder:
          (context) => AlertDialog(
            backgroundColor: _cardColor,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(14),
            ),
            title: Text(
              'Delete Item',
              style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
            ),
            content: Text(
              'Are you sure you want to delete "${widget.item['name']}"? This action cannot be undone.',
              style: TextStyle(color: _textMuted),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: Text('Cancel', style: TextStyle(color: _textMuted)),
              ),
              ElevatedButton(
                onPressed: () async {
                  final remoteId =
                      widget.item['id'] != null
                          ? int.tryParse(widget.item['id'].toString())
                          : null;
                  final localId =
                      (widget.item['local_id'] != null
                          ? int.tryParse(widget.item['local_id'].toString())
                          : null) ??
                      remoteId;

                  bool backendDeleted = true;
                  String? backendError;

                  if (remoteId != null) {
                    final result =
                        await ProductApiService.deleteProductFromBackend(
                          remoteId,
                        );
                    if (!result.isSuccess) {
                      backendDeleted = false;
                      backendError = result.message;
                    }
                  }

                  if (localId != null) {
                    await DatabaseHelper().deleteInventoryItem(localId);
                  }

                  if (context.mounted) {
                    final String msg =
                        backendDeleted
                            ? 'Product "${widget.item['name']}" deleted successfully'
                            : 'Deleted locally. Backend sync failed: ${backendError ?? "Unknown error"}';
                    ScaffoldMessenger.of(
                      context,
                    ).showSnackBar(SnackBar(content: Text(msg)));
                    Navigator.pop(context);
                    Navigator.pop(context, true);
                  }
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: _redColor,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                child: const Text(
                  'Delete',
                  style: TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
    );
  }
}
