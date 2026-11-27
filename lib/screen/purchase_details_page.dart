import 'dart:convert';
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:http/http.dart' as http;
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/business_owner.dart';
import '../utils/theme_helper.dart';
import '../utils/purchase_serials.dart';
import 'add_purchase_page.dart';
import '../services/apiservice.dart';
import '../services/product_api_service.dart';
import '../services/database_helper.dart';
import '../main.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/report_bottom_nav_bar.dart';
import 'dashboard_page.dart';

class PurchaseDetailsPage extends StatefulWidget {
  final Map<String, dynamic> purchase;

  const PurchaseDetailsPage({super.key, required this.purchase});

  @override
  State<PurchaseDetailsPage> createState() => _PurchaseDetailsPageState();
}

class _PurchaseDetailsPageState extends State<PurchaseDetailsPage> {
  bool _isLoading = false;
  Map<String, dynamic> _purchaseDetails = {};
  String _currency = 'TZS';
  BusinessOwner? _owner;
  String _ownerName = '';
  String _businessType = 'both';
  bool _isLoadingPurchaseHistory = false;
  Map<String, List<Map<String, dynamic>>> _purchaseHistoryByProduct = {};
  bool _isLoadingPurchaseSales = false;
  Map<String, List<Map<String, dynamic>>> _salesByPurchaseProduct = {};
  bool _isLoadingPurchaseAdjustments = false;
  Map<String, List<Map<String, dynamic>>> _adjustmentsByPurchaseProduct = {};

  @override
  void initState() {
    super.initState();
    ApiService.permissionsNotifier.addListener(_onPermissionsChanged);
    _loadCurrency();
    _fetchDetails();
  }

  @override
  void dispose() {
    ApiService.permissionsNotifier.removeListener(_onPermissionsChanged);
    super.dispose();
  }

  void _onPermissionsChanged() async {
    final owner = await DatabaseHelper().getOwner();
    if (mounted) {
      setState(() {
        _owner = owner;
        _purchaseDetails.remove('can_pay_supplier');
      });
    }
  }

  Future<void> _loadCurrency() async {
    try {
      final owner = await DatabaseHelper().getOwner();
      if (owner != null && mounted) {
        setState(() {
          _owner = owner;
          _ownerName = owner.name;
          _businessType = owner.businessType;
          if (owner.currency.isNotEmpty) {
            _currency = owner.currency;
          }
        });
      }
      final freshOwner = await ApiService.refreshCurrentUserPermissions();
      if (freshOwner != null && mounted) {
        setState(() => _owner = freshOwner);
      }
    } catch (_) {}
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  bool get _canPaySupplier {
    if (_purchaseDetails['can_pay_supplier'] is bool) {
      return _purchaseDetails['can_pay_supplier'] as bool;
    }
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    final isEnterprise = _purchaseDetails['is_enterprise_finance'] == true;
    if (isEnterprise) {
      return _hasPermission('manage_supplier_payments');
    }
    return _hasPermission('manage_purchases') ||
        _hasPermission('manage_supplier_payments');
  }

  Future<void> _fetchDetails() async {
    final purchaseId = widget.purchase['id'];
    if (purchaseId == null) {
      if (mounted) setState(() => _isLoading = false);
      return;
    }

    if (mounted) setState(() => _isLoading = true);

    try {
      final res = await ProductApiService.fetchPurchaseDetails(purchaseId);
      if (res.isSuccess && res.data != null) {
        final dynamic detailPayload = res.data!['data'];
        final details =
            _asStringMap(detailPayload) ?? _asStringMap(res.data) ?? {};
        if (details['is_enterprise_finance'] != null) {
          final prefs = await SharedPreferences.getInstance();
          await prefs.setBool(
            'is_enterprise_finance',
            details['is_enterprise_finance'] == true,
          );
        }
        if (mounted) {
          setState(() {
            _purchaseDetails = details;
            _isLoading = false;
          });
        }
      } else {
        if (mounted) setState(() => _isLoading = false);
      }
    } catch (e) {
      debugPrint('Error fetching purchase details: $e');
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _loadPurchaseRelatedSales([
    Map<String, dynamic>? detailData,
  ]) async {
    final currentPurchase = _purchaseDataForHistory(detailData);
    final currentItems = _extractPurchaseItems(currentPurchase);

    if (currentItems.isEmpty) {
      if (mounted) {
        setState(() {
          _salesByPurchaseProduct = {};
          _isLoadingPurchaseSales = false;
        });
      }
      return;
    }

    if (mounted) setState(() => _isLoadingPurchaseSales = true);

    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      final sales = await _fetchSalesForPurchaseInfo(branchId, currentPurchase);
      final grouped = _buildSalesForPurchaseInfoMap(
        currentItems: currentItems,
        sales: sales,
        currentPurchase: currentPurchase,
      );

      if (mounted) {
        setState(() {
          _salesByPurchaseProduct = grouped;
          _isLoadingPurchaseSales = false;
        });
      }
    } catch (e) {
      debugPrint('Error loading purchase related sales: $e');
      if (mounted) {
        setState(() {
          _salesByPurchaseProduct = {};
          _isLoadingPurchaseSales = false;
        });
      }
    }
  }

  Future<void> _loadPurchaseStockAdjustments([
    Map<String, dynamic>? detailData,
  ]) async {
    final currentPurchase = _purchaseDataForHistory(detailData);
    final currentItems = _extractPurchaseItems(currentPurchase);

    if (currentItems.isEmpty) {
      if (mounted) {
        setState(() {
          _adjustmentsByPurchaseProduct = {};
          _isLoadingPurchaseAdjustments = false;
        });
      }
      return;
    }

    if (mounted) setState(() => _isLoadingPurchaseAdjustments = true);

    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      final purchaseDate = _parsePurchaseDate(currentPurchase);
      final startDate =
          purchaseDate == null
              ? null
              : DateFormat('yyyy-MM-dd').format(purchaseDate);
      final endDate = DateFormat('yyyy-MM-dd').format(DateTime.now());
      final grouped = <String, List<Map<String, dynamic>>>{};

      for (final item in currentItems) {
        final key = _historyKeyForItem(item);
        if (key.isEmpty) continue;
        grouped[key] = <Map<String, dynamic>>[];

        var movements = const <dynamic>[];
        final productId = _remoteProductIdForItem(item);
        if (productId != null) {
          final result = await ProductApiService.fetchProductStockMovements(
            productId,
            branchId: branchId,
            startDate: startDate,
            endDate: startDate == null ? null : endDate,
          );
          if (result.isSuccess && result.data != null) {
            movements = _extractStockMovementList(result.data);
          }
        }

        grouped[key] = _buildAdjustmentEntriesForPurchase(
          purchase: currentPurchase,
          item: item,
          movements: movements,
        );
      }

      if (mounted) {
        setState(() {
          _adjustmentsByPurchaseProduct = grouped;
          _isLoadingPurchaseAdjustments = false;
        });
      }
    } catch (e) {
      debugPrint('Error loading purchase stock adjustments: $e');
      if (mounted) {
        setState(() {
          _adjustmentsByPurchaseProduct = {};
          _isLoadingPurchaseAdjustments = false;
        });
      }
    }
  }

  Future<void> _loadProductPurchaseHistory([
    Map<String, dynamic>? detailData,
  ]) async {
    final currentPurchase = _purchaseDataForHistory(detailData);
    final currentItems = _extractPurchaseItems(currentPurchase);

    if (currentItems.isEmpty) {
      if (mounted) {
        setState(() {
          _purchaseHistoryByProduct = {};
          _isLoadingPurchaseHistory = false;
        });
      }
      return;
    }

    if (mounted) setState(() => _isLoadingPurchaseHistory = true);

    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      final purchases = await _fetchRecentPurchasesForHistory(branchId);
      final grouped = _buildPurchaseHistoryMap(
        currentItems: currentItems,
        purchases: purchases,
        fallbackPurchase: currentPurchase,
      );

      if (mounted) {
        setState(() {
          _purchaseHistoryByProduct = grouped;
          _isLoadingPurchaseHistory = false;
        });
      }
    } catch (e) {
      debugPrint('Error loading product purchase history: $e');
      final grouped = _buildPurchaseHistoryMap(
        currentItems: currentItems,
        purchases: const [],
        fallbackPurchase: currentPurchase,
      );

      if (mounted) {
        setState(() {
          _purchaseHistoryByProduct = grouped;
          _isLoadingPurchaseHistory = false;
        });
      }
    }
  }

  Future<List<dynamic>> _fetchRecentPurchasesForHistory(int? branchId) async {
    final purchases = <dynamic>[];

    for (var page = 1; page <= 3; page++) {
      final res = await ProductApiService.fetchPurchasesFromBackend(
        branchId: branchId,
        page: page,
      );
      if (!res.isSuccess || res.data == null) break;

      purchases.addAll(_extractPurchaseList(res.data));
      if (!_hasMorePurchasePages(res.data, page)) break;
    }

    return purchases;
  }

  Future<List<dynamic>> _fetchSalesForPurchaseInfo(
    int? branchId,
    Map<String, dynamic> currentPurchase,
  ) async {
    final purchaseDate = _parsePurchaseDate(currentPurchase);
    final startDate =
        purchaseDate == null
            ? null
            : DateFormat('yyyy-MM-dd').format(purchaseDate);
    final endDate = DateFormat('yyyy-MM-dd').format(DateTime.now());

    final res = await ProductApiService.fetchSalesFromBackend(
      branchId: branchId,
      startDate: startDate,
      endDate: startDate == null ? null : endDate,
    );

    if (res.isSuccess && res.data != null) {
      return _extractResponseList(res.data);
    }

    return DatabaseHelper().getSales(branchId: branchId);
  }

  Map<String, List<Map<String, dynamic>>> _buildSalesForPurchaseInfoMap({
    required List<dynamic> currentItems,
    required List<dynamic> sales,
    required Map<String, dynamic> currentPurchase,
  }) {
    final grouped = <String, List<Map<String, dynamic>>>{};
    final sortedSales = List<dynamic>.from(sales)..sort((a, b) {
      final aDate = _parseSaleDate(_asStringMap(a) ?? {});
      final bDate = _parseSaleDate(_asStringMap(b) ?? {});
      return (aDate ?? DateTime.fromMillisecondsSinceEpoch(0)).compareTo(
        bDate ?? DateTime.fromMillisecondsSinceEpoch(0),
      );
    });

    for (final purchaseItem in currentItems) {
      final key = _historyKeyForItem(purchaseItem);
      if (key.isEmpty) continue;

      final soldQty = _soldQuantityForPurchaseItem(purchaseItem);
      final addedQty = _addedQuantityForItem(purchaseItem);
      final exactMatches = <Map<String, dynamic>>[];
      final productMatches = <Map<String, dynamic>>[];

      for (final sale in sortedSales) {
        final saleMap = _asStringMap(sale);
        if (saleMap == null) continue;

        final saleItems = _extractSaleItems(saleMap);
        for (final saleItem in saleItems) {
          if (!_itemsRepresentSameProduct(purchaseItem, saleItem)) continue;

          final exactMatch = _saleItemMatchesPurchaseBatch(
            sale: saleMap,
            saleItem: saleItem,
            purchase: currentPurchase,
            purchaseItem: purchaseItem,
          );
          if (!exactMatch &&
              !_saleCanBelongToPurchase(saleMap, currentPurchase)) {
            continue;
          }

          final entry = _buildSaleEntry(
            sale: saleMap,
            item: saleItem,
            purchaseItem: purchaseItem,
            isExactBatchMatch: exactMatch,
          );

          if (exactMatch) {
            exactMatches.add(entry);
          } else {
            productMatches.add(entry);
          }
        }
      }

      final exactQty = exactMatches.fold<double>(
        0.0,
        (sum, entry) =>
            sum + (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0),
      );
      final effectiveSoldQty = soldQty + addedQty;
      final remainingUnmatchedQty = (effectiveSoldQty - exactQty).clamp(
        0.0,
        effectiveSoldQty,
      );
      final entries = <Map<String, dynamic>>[
        ...exactMatches,
        ..._capSaleEntriesToSoldQuantity(productMatches, remainingUnmatchedQty),
      ];

      entries.sort((a, b) {
        final aDate = a['date'] as DateTime?;
        final bDate = b['date'] as DateTime?;
        return (bDate ?? DateTime.fromMillisecondsSinceEpoch(0)).compareTo(
          aDate ?? DateTime.fromMillisecondsSinceEpoch(0),
        );
      });

      grouped[key] = entries.take(12).toList();
    }

    return grouped;
  }

  List<Map<String, dynamic>> _capSaleEntriesToSoldQuantity(
    List<Map<String, dynamic>> entries,
    double soldQty,
  ) {
    if (soldQty <= 0) return <Map<String, dynamic>>[];

    var remaining = soldQty;
    final capped = <Map<String, dynamic>>[];

    for (final entry in entries) {
      if (remaining <= 0) break;

      final qty = double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0;
      if (qty <= 0) continue;

      final appliedQty = qty > remaining ? remaining : qty;
      final sellingPrice =
          double.tryParse(entry['price']?.toString() ?? '') ?? 0.0;
      final buyPrice =
          double.tryParse(entry['buyPrice']?.toString() ?? '') ?? 0.0;
      final adjusted =
          Map<String, dynamic>.from(entry)
            ..['quantity'] = appliedQty
            ..['total'] = appliedQty * sellingPrice
            ..['grossProfit'] = (sellingPrice - buyPrice) * appliedQty
            ..['isEstimatedBatchMatch'] = true;

      capped.add(adjusted);
      remaining -= appliedQty;
    }

    return capped;
  }

  Map<String, List<Map<String, dynamic>>> _buildPurchaseHistoryMap({
    required List<dynamic> currentItems,
    required List<dynamic> purchases,
    required Map<String, dynamic> fallbackPurchase,
  }) {
    final grouped = <String, List<Map<String, dynamic>>>{};

    for (final item in currentItems) {
      final key = _historyKeyForItem(item);
      if (key.isNotEmpty) grouped[key] = <Map<String, dynamic>>[];
    }

    final purchaseSources = purchases.isEmpty ? [fallbackPurchase] : purchases;

    for (final purchase in purchaseSources) {
      final purchaseMap = _asStringMap(purchase);
      if (purchaseMap == null) continue;
      final historyItems = _extractPurchaseItems(purchaseMap);

      for (final historyItem in historyItems) {
        for (final currentItem in currentItems) {
          if (!_itemsRepresentSameProduct(currentItem, historyItem)) continue;

          final key = _historyKeyForItem(currentItem);
          if (key.isEmpty) continue;

          grouped
              .putIfAbsent(key, () => <Map<String, dynamic>>[])
              .add(
                _buildHistoryEntry(
                  purchase: purchaseMap,
                  item: historyItem,
                  isCurrent: _isCurrentPurchase(purchaseMap, fallbackPurchase),
                ),
              );
          break;
        }
      }
    }

    for (final currentItem in currentItems) {
      final key = _historyKeyForItem(currentItem);
      if (key.isEmpty) continue;

      grouped.putIfAbsent(key, () => <Map<String, dynamic>>[]);
      if (grouped[key]!.isEmpty) {
        grouped[key]!.add(
          _buildHistoryEntry(
            purchase: fallbackPurchase,
            item: currentItem,
            isCurrent: true,
          ),
        );
      }

      grouped[key]!.sort((a, b) {
        final aDate = a['date'] as DateTime?;
        final bDate = b['date'] as DateTime?;
        return (bDate ?? DateTime.fromMillisecondsSinceEpoch(0)).compareTo(
          aDate ?? DateTime.fromMillisecondsSinceEpoch(0),
        );
      });

      if (grouped[key]!.length > 8) {
        grouped[key] = grouped[key]!.take(8).toList();
      }
    }

    return grouped;
  }

  Map<String, dynamic> _buildHistoryEntry({
    required Map<String, dynamic> purchase,
    required dynamic item,
    required bool isCurrent,
  }) {
    final itemMap = _asStringMap(item) ?? {};
    final qty =
        _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ?? 0.0;
    final addedQty = isCurrent ? _addedQuantityForItem(item) : 0.0;
    final effectiveQty = qty + addedQty;
    final adjustedOut = isCurrent ? _adjustedOutQuantityForItem(item) : 0.0;
    final trueRemaining = (effectiveQty - adjustedOut).clamp(0.0, effectiveQty);
    final sold =
        effectiveQty > trueRemaining + adjustedOut
            ? effectiveQty - trueRemaining - adjustedOut
            : 0.0;
    final rawPrice =
        _firstDouble(itemMap, [
          'buy_price',
          'purchase_price',
          'unit_price',
          'price',
          'cost',
          'net_unit_cost',
        ]) ??
        0.0;
    final rawSubtotal = _firstDouble(itemMap, ['subtotal', 'total']);
    final total =
        (rawSubtotal ?? (qty * rawPrice)) +
        (isCurrent ? _addedValueForItem(item) : 0.0);
    final price =
        rawPrice > 0
            ? rawPrice
            : (effectiveQty > 0 ? total / effectiveQty : 0.0);
    final supplier = _firstString([
      purchase['supplier'] is Map ? purchase['supplier']['name'] : null,
      purchase['supplier_name'],
      purchase['supplierName'],
    ]);

    return {
      'purchaseNo':
          _firstString([
                purchase['purchase_no'],
                purchase['reference_no'],
                purchase['id'],
              ]).isEmpty
              ? 'N/A'
              : _firstString([
                purchase['purchase_no'],
                purchase['reference_no'],
                purchase['id'],
              ]),
      'date': _parsePurchaseDate(purchase),
      'supplier': supplier.isEmpty ? 'Walk-in' : supplier,
      'quantity': effectiveQty,
      'sold': sold,
      'remaining': trueRemaining,
      'price': price,
      'total': total,
      'isCurrent': isCurrent,
    };
  }

  Map<String, dynamic> _buildSaleEntry({
    required Map<String, dynamic> sale,
    required dynamic item,
    required dynamic purchaseItem,
    required bool isExactBatchMatch,
  }) {
    final itemMap = _asStringMap(item) ?? {};
    final qty = _firstDouble(itemMap, ['quantity', 'qty', 'sold_qty']) ?? 0.0;
    final rawPrice =
        _firstDouble(itemMap, [
          'price',
          'sell_price',
          'unit_price',
          'rate',
          'amount',
        ]) ??
        0.0;
    final rawTotal = _firstDouble(itemMap, ['subtotal', 'total', 'line_total']);
    final total = rawTotal ?? (qty * rawPrice);
    final price = rawPrice > 0 ? rawPrice : (qty > 0 ? total / qty : 0.0);
    final buyPrice = _buyingPriceForPurchaseItem(purchaseItem);
    final customer = _firstString([
      sale['customer'] is Map ? sale['customer']['name'] : null,
      sale['customer_name'],
      sale['customerName'],
    ]);
    final saleNo = _firstString([
      sale['sale_no'],
      sale['invoice_no'],
      sale['reference_no'],
      sale['id'],
    ]);

    return {
      'saleNo': saleNo.isEmpty ? 'N/A' : saleNo,
      'date': _parseSaleDate(sale),
      'customer': customer.isEmpty ? 'Cash Sale' : customer,
      'quantity': qty,
      'price': price,
      'buyPrice': buyPrice,
      'grossProfit': (price - buyPrice) * qty,
      'total': total,
      'paymentStatus': _firstString([sale['payment_status'], sale['status']]),
      'isExactBatchMatch': isExactBatchMatch,
    };
  }

  Map<String, dynamic> _purchaseDataForHistory([
    Map<String, dynamic>? preferred,
  ]) {
    if (preferred != null && preferred.isNotEmpty) return preferred;
    if (_purchaseDetails.isNotEmpty) return _purchaseDetails;

    final raw = _asStringMap(widget.purchase['raw_purchase']);
    if (raw != null && raw.isNotEmpty) return raw;

    return Map<String, dynamic>.from(widget.purchase);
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

  List<dynamic> _extractSaleItems(Map<String, dynamic> saleData) {
    final sources = [
      saleData['items'],
      saleData['sale_details'],
      saleData['details'],
      saleData['sale_items'],
      saleData['raw_items'],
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

  List<dynamic> _extractPurchaseList(Map<String, dynamic>? response) {
    return _extractResponseList(response);
  }

  List<dynamic> _extractResponseList(Map<String, dynamic>? response) {
    final dynamic data = response?['data'];
    if (data is List) return data;
    if (data is Map && data['data'] is List) return data['data'];
    return const [];
  }

  List<dynamic> _extractStockMovementList(Map<String, dynamic>? response) {
    final dynamic data = response?['data'];
    if (data is List) return data;
    if (data is Map && data['data'] is List) return data['data'];
    return const [];
  }

  List<Map<String, dynamic>> _buildAdjustmentEntriesForPurchase({
    required Map<String, dynamic> purchase,
    required dynamic item,
    required List<dynamic> movements,
  }) {
    final unitCost = _buyingPriceForPurchaseItem(item);
    final entries = <Map<String, dynamic>>[];
    final unmatchedReduceMovements = <Map<String, dynamic>>[];

    for (final movement in movements) {
      final movementMap = _asStringMap(movement);
      if (movementMap == null) continue;

      final type = _stringValue(movementMap['type']);
      if (type != 'adjustment_reduce' && type != 'adjustment_add') continue;

      final exactMatch = _stockMovementMatchesPurchaseBatch(
        movement: movementMap,
        purchase: purchase,
        purchaseItem: item,
      );
      if (!exactMatch) {
        if (type == 'adjustment_reduce' &&
            !_stockMovementHasPurchaseBatchReference(movementMap) &&
            _stockMovementCanBelongToPurchase(movementMap, purchase)) {
          unmatchedReduceMovements.add(movementMap);
        }
        continue;
      }

      final entry = _buildAdjustmentEntryFromMovement(
        movementMap,
        unitCost: unitCost,
      );
      if (entry != null) entries.add(entry);
    }

    final fallbackQty =
        unmatchedReduceMovements.isNotEmpty
            ? _missingAdjustmentQuantityForItem(item, entries)
            : 0.0;
    if (fallbackQty > 0) {
      entries.addAll(
        _capAdjustmentEntriesToQuantity(
          unmatchedReduceMovements
              .map(
                (movement) => _buildAdjustmentEntryFromMovement(
                  movement,
                  unitCost: unitCost,
                  isEstimatedBatchMatch: true,
                ),
              )
              .whereType<Map<String, dynamic>>()
              .toList(),
          fallbackQty,
        ),
      );
    }

    entries.sort((a, b) {
      final aDate = a['date'] as DateTime?;
      final bDate = b['date'] as DateTime?;
      return (bDate ?? DateTime.fromMillisecondsSinceEpoch(0)).compareTo(
        aDate ?? DateTime.fromMillisecondsSinceEpoch(0),
      );
    });

    return entries.take(10).toList();
  }

  Map<String, dynamic>? _buildAdjustmentEntryFromMovement(
    Map<String, dynamic> movement, {
    required double unitCost,
    bool isEstimatedBatchMatch = false,
  }) {
    final type = _stringValue(movement['type']);
    final qty =
        _firstDouble(movement, [
          'quantity',
          'qty',
          'adjusted_quantity',
          'difference',
        ]) ??
        0.0;
    if (qty <= 0) return null;

    final stockAfter = _firstDouble(movement, [
      'after_quantity',
      'stock_after',
      'current_stock',
    ]);
    final note = _firstString([movement['note'], movement['reason']]);
    final branchName = _firstString([
      _asStringMap(movement['branch'])?['name'],
      movement['branch_name'],
    ]);
    final creatorName = _firstString([
      _asStringMap(movement['creator'])?['name'],
      movement['created_by_name'],
    ]);

    return {
      'type': type,
      'date': _parseStockMovementDate(movement),
      'quantity': qty,
      'stockAfter': stockAfter,
      'note': note,
      'branch': branchName,
      'creator': creatorName,
      'unitCost': unitCost,
      'value': qty * unitCost,
      'isEstimatedBatchMatch': isEstimatedBatchMatch,
    };
  }

  double _missingAdjustmentQuantityForItem(
    dynamic item,
    List<Map<String, dynamic>> exactEntries,
  ) {
    final itemMap = _asStringMap(item) ?? {};
    final qty =
        _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ?? 0.0;
    final effectiveQty = qty + _addedQuantityForItem(item);
    if (effectiveQty <= 0) return 0.0;

    final remaining =
        _firstDouble(itemMap, ['remaining_qty', 'remaining', 'balance_qty']) ??
        effectiveQty;
    final stockOut = (effectiveQty - remaining).clamp(0.0, effectiveQty);
    final key = _historyKeyForItem(item);
    final salesQty = (_salesByPurchaseProduct[key] ?? const [])
        .fold<double>(
          0.0,
          (sum, entry) =>
              sum +
              (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0),
        )
        .clamp(0.0, stockOut);
    final exactReduced = exactEntries.fold<double>(0.0, (sum, entry) {
      if (entry['type'] != 'adjustment_reduce') return sum;
      return sum +
          (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0);
    });
    final expectedReduced = stockOut - salesQty;
    final missing = expectedReduced - exactReduced;
    return missing > 0 ? missing : 0.0;
  }

  List<Map<String, dynamic>> _capAdjustmentEntriesToQuantity(
    List<Map<String, dynamic>> entries,
    double quantity,
  ) {
    if (quantity <= 0) return <Map<String, dynamic>>[];

    final sorted = List<Map<String, dynamic>>.from(entries)..sort((a, b) {
      final aDate = a['date'] as DateTime?;
      final bDate = b['date'] as DateTime?;
      return (aDate ?? DateTime.fromMillisecondsSinceEpoch(0)).compareTo(
        bDate ?? DateTime.fromMillisecondsSinceEpoch(0),
      );
    });

    var remaining = quantity;
    final capped = <Map<String, dynamic>>[];
    for (final entry in sorted) {
      if (remaining <= 0) break;

      final qty = double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0;
      if (qty <= 0) continue;

      final appliedQty = qty > remaining ? remaining : qty;
      final unitCost =
          double.tryParse(entry['unitCost']?.toString() ?? '') ?? 0.0;
      capped.add(
        Map<String, dynamic>.from(entry)
          ..['quantity'] = appliedQty
          ..['value'] = appliedQty * unitCost,
      );
      remaining -= appliedQty;
    }

    return capped;
  }

  double _estimatedReduceQuantity(List<Map<String, dynamic>> entries) {
    return entries.fold<double>(0.0, (sum, entry) {
      if (entry['type'] != 'adjustment_reduce') return sum;
      if (entry['isEstimatedBatchMatch'] != true) return sum;
      return sum +
          (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0);
    });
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

  bool _itemsRepresentSameProduct(dynamic a, dynamic b) {
    final aIds = _productIdValues(a).toSet();
    final bIds = _productIdValues(b).toSet();
    if (aIds.intersection(bIds).isNotEmpty) return true;

    final aSku = _itemSku(a).toLowerCase();
    final bSku = _itemSku(b).toLowerCase();
    if (aSku.isNotEmpty && aSku != 'n/a' && aSku == bSku) return true;

    final aBarcode = _itemBarcode(a).toLowerCase();
    final bBarcode = _itemBarcode(b).toLowerCase();
    if (aBarcode.isNotEmpty && aBarcode == bBarcode) return true;

    final aName = _productName(a).toLowerCase();
    final bName = _productName(b).toLowerCase();
    return aName.isNotEmpty && aName == bName;
  }

  bool _saleItemMatchesPurchaseBatch({
    required Map<String, dynamic> sale,
    required dynamic saleItem,
    required Map<String, dynamic> purchase,
    required dynamic purchaseItem,
  }) {
    final saleItemMap = _asStringMap(saleItem);
    final purchaseItemMap = _asStringMap(purchaseItem);
    if (saleItemMap == null || purchaseItemMap == null) return false;

    final purchaseItemIds =
        [
          purchaseItemMap['id'],
          purchaseItemMap['local_id'],
          purchaseItemMap['purchase_item_id'],
          purchaseItemMap['purchase_detail_id'],
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();

    final saleItemPurchaseRefs =
        [
          saleItemMap['purchase_item_id'],
          saleItemMap['purchase_detail_id'],
          saleItemMap['purchase_item_local_id'],
          saleItemMap['purchase_detail_local_id'],
          saleItemMap['stock_id'],
          saleItemMap['batch_id'],
          _asStringMap(saleItemMap['purchase_item'])?['id'],
          _asStringMap(saleItemMap['purchase_detail'])?['id'],
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();

    if (purchaseItemIds.intersection(saleItemPurchaseRefs).isNotEmpty) {
      return true;
    }

    final purchaseIds =
        [
          purchase['id'],
          widget.purchase['id'],
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();
    final salePurchaseRefs =
        [
          saleItemMap['purchase_id'],
          saleItemMap['purchaseId'],
          saleItemMap['source_purchase_id'],
          saleItemMap['batch_purchase_id'],
          sale['purchase_id'],
          _asStringMap(saleItemMap['purchase'])?['id'],
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();

    return purchaseIds.intersection(salePurchaseRefs).isNotEmpty &&
        _itemsRepresentSameProduct(purchaseItem, saleItem);
  }

  bool _stockMovementMatchesPurchaseBatch({
    required Map<String, dynamic> movement,
    required Map<String, dynamic> purchase,
    required dynamic purchaseItem,
  }) {
    final itemMap = _asStringMap(purchaseItem) ?? {};
    final movementPurchaseRefs =
        [
          movement['purchase_id'],
          movement['purchaseId'],
          movement['source_purchase_id'],
          movement['batch_purchase_id'],
          _asStringMap(movement['purchase'])?['id'],
          _asStringMap(movement['reference'])?['id'],
          if (_isPurchaseReference(movement)) movement['reference_id'],
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();
    final purchaseIds =
        [
          purchase['id'],
          widget.purchase['id'],
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();

    if (purchaseIds.intersection(movementPurchaseRefs).isNotEmpty) {
      return true;
    }

    final movementItemRefs =
        [
          movement['purchase_item_id'],
          movement['purchase_detail_id'],
          movement['purchase_item_local_id'],
          movement['purchase_detail_local_id'],
          movement['stock_id'],
          movement['batch_id'],
          _asStringMap(movement['purchase_item'])?['id'],
          _asStringMap(movement['purchase_detail'])?['id'],
          ..._stockMovementAllocationPurchaseItemIds(movement),
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();
    final itemRefs =
        [
          itemMap['id'],
          itemMap['local_id'],
          itemMap['purchase_item_id'],
          itemMap['purchase_detail_id'],
          itemMap['stock_id'],
          itemMap['batch_id'],
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();

    return itemRefs.intersection(movementItemRefs).isNotEmpty;
  }

  bool _stockMovementHasPurchaseBatchReference(Map<String, dynamic> movement) {
    final refs =
        [
          movement['purchase_id'],
          movement['purchaseId'],
          movement['source_purchase_id'],
          movement['batch_purchase_id'],
          _asStringMap(movement['purchase'])?['id'],
          _asStringMap(movement['reference'])?['id'],
          if (_isPurchaseReference(movement)) movement['reference_id'],
          movement['purchase_item_id'],
          movement['purchase_detail_id'],
          movement['purchase_item_local_id'],
          movement['purchase_detail_local_id'],
          movement['stock_id'],
          movement['batch_id'],
          _asStringMap(movement['purchase_item'])?['id'],
          _asStringMap(movement['purchase_detail'])?['id'],
          ..._stockMovementAllocationPurchaseItemIds(movement),
        ].map(_stringValue).where((value) => value.isNotEmpty).toSet();

    return refs.isNotEmpty;
  }

  bool _isPurchaseReference(Map<String, dynamic> movement) {
    final referenceType = _stringValue(movement['reference_type']);
    if (referenceType.toLowerCase().contains('purchase')) return true;

    final referenceMap = _asStringMap(movement['reference']);
    final referenceName = _firstString([
      referenceMap?['purchase_no'],
      referenceMap?['reference_no'],
      referenceMap?['supplier_name'],
    ]);
    return referenceName.isNotEmpty;
  }

  List<dynamic> _stockMovementAllocationPurchaseItemIds(
    Map<String, dynamic> movement,
  ) {
    final allocations = movement['allocations'];
    if (allocations is! List) return const [];

    return allocations
        .map((allocation) {
          final allocationMap = _asStringMap(allocation);
          if (allocationMap == null) return null;
          return allocationMap['purchase_item_id'] ??
              _asStringMap(allocationMap['purchase_item'])?['id'];
        })
        .where((value) => _stringValue(value).isNotEmpty)
        .toList();
  }

  bool _stockMovementCanBelongToPurchase(
    Map<String, dynamic> movement,
    Map<String, dynamic> purchase,
  ) {
    final purchaseDate = _parsePurchaseDate(purchase);
    final movementDate = _parseStockMovementDate(movement);

    if (purchaseDate == null || movementDate == null) return true;

    final purchaseDay = DateTime(
      purchaseDate.year,
      purchaseDate.month,
      purchaseDate.day,
    );
    final movementDay = DateTime(
      movementDate.year,
      movementDate.month,
      movementDate.day,
    );

    return !movementDay.isBefore(purchaseDay);
  }

  bool _isCurrentPurchase(
    Map<String, dynamic> purchase,
    Map<String, dynamic> fallbackPurchase,
  ) {
    final purchaseId = _stringValue(purchase['id']);
    final currentId = _firstString([
      fallbackPurchase['id'],
      widget.purchase['id'],
    ]);
    if (purchaseId.isNotEmpty && currentId.isNotEmpty) {
      return purchaseId == currentId;
    }

    final purchaseNo = _stringValue(purchase['purchase_no']);
    final currentNo = _firstString([
      fallbackPurchase['purchase_no'],
      widget.purchase['purchase_no'],
    ]);
    return purchaseNo.isNotEmpty && purchaseNo == currentNo;
  }

  bool _saleCanBelongToPurchase(
    Map<String, dynamic> sale,
    Map<String, dynamic> purchase,
  ) {
    final purchaseDate = _parsePurchaseDate(purchase);
    final saleDate = _parseSaleDate(sale);

    if (purchaseDate == null || saleDate == null) return true;

    final purchaseDay = DateTime(
      purchaseDate.year,
      purchaseDate.month,
      purchaseDate.day,
    );
    final saleDay = DateTime(saleDate.year, saleDate.month, saleDate.day);

    return !saleDay.isBefore(purchaseDay);
  }

  String _historyKeyForItem(dynamic item) {
    final ids = _productIdValues(item);
    if (ids.isNotEmpty) return 'id:${ids.first}';

    final sku = _itemSku(item);
    if (sku.isNotEmpty && sku.toLowerCase() != 'n/a') {
      return 'sku:${sku.toLowerCase()}';
    }

    final name = _productName(item);
    return name.isEmpty ? '' : 'name:${name.toLowerCase()}';
  }

  List<String> _productIdValues(dynamic item) {
    final itemMap = _asStringMap(item);
    final productMap = _asStringMap(itemMap?['product']);
    final ids = <String>[];

    for (final value in [
      itemMap?['product_id'],
      itemMap?['productId'],
      productMap?['id'],
      itemMap?['product_local_id'],
      itemMap?['productLocalId'],
      productMap?['local_id'],
    ]) {
      final parsed = _stringValue(value);
      if (parsed.isNotEmpty) ids.add(parsed);
    }

    return ids.toSet().toList();
  }

  String _productName(dynamic item) {
    final itemMap = _asStringMap(item);
    final productMap = _asStringMap(itemMap?['product']);
    return _firstString([
      productMap?['name'],
      productMap?['product_name'],
      itemMap?['name'],
      itemMap?['product_name'],
    ]);
  }

  String _itemSku(dynamic item) {
    final itemMap = _asStringMap(item);
    final productMap = _asStringMap(itemMap?['product']);
    return _firstString([productMap?['sku'], itemMap?['sku']]);
  }

  String _itemBarcode(dynamic item) {
    final itemMap = _asStringMap(item);
    final productMap = _asStringMap(itemMap?['product']);
    return _firstString([productMap?['barcode'], itemMap?['barcode']]);
  }

  int? _remoteProductIdForItem(dynamic item) {
    final itemMap = _asStringMap(item);
    final productMap = _asStringMap(itemMap?['product']);
    final candidates = [
      productMap?['id'],
      itemMap?['product_id'],
      itemMap?['productId'],
    ];

    for (final value in candidates) {
      final parsed = int.tryParse(value?.toString() ?? '');
      if (parsed != null && parsed > 0) return parsed;
    }

    return null;
  }

  DateTime? _parsePurchaseDate(Map<String, dynamic> purchase) {
    final dateString = _firstString([
      purchase['purchase_date'],
      purchase['date'],
      purchase['created_at'],
    ]);
    if (dateString.isEmpty) return null;

    try {
      return ThemeHelper.parseDateSafely(dateString);
    } catch (_) {
      return DateTime.tryParse(dateString);
    }
  }

  DateTime? _parseSaleDate(Map<String, dynamic> sale) {
    final dateString = _firstString([
      sale['sale_date'],
      sale['date'],
      sale['created_at'],
    ]);
    if (dateString.isEmpty) return null;

    try {
      return ThemeHelper.parseDateSafely(dateString);
    } catch (_) {
      return DateTime.tryParse(dateString);
    }
  }

  DateTime? _parseStockMovementDate(Map<String, dynamic> movement) {
    final dateString = _firstString([
      movement['created_at'],
      movement['date'],
      movement['movement_date'],
    ]);
    if (dateString.isEmpty) return null;

    try {
      return DateTime.parse(dateString).toLocal();
    } catch (_) {
      try {
        return ThemeHelper.parseDateSafely(dateString);
      } catch (_) {
        return null;
      }
    }
  }

  double _buyingPriceForPurchaseItem(dynamic item) {
    final itemMap = _asStringMap(item) ?? {};
    final qty =
        _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ?? 0.0;
    final rawUnitCost =
        _firstDouble(itemMap, [
          'buy_price',
          'purchase_price',
          'unit_price',
          'price',
          'cost',
          'net_unit_cost',
        ]) ??
        0.0;
    if (rawUnitCost > 0) return rawUnitCost;

    final rawLineCost = _firstDouble(itemMap, ['subtotal', 'total']);
    return qty > 0 && rawLineCost != null ? rawLineCost / qty : 0.0;
  }

  double _soldQuantityForPurchaseItem(dynamic item) {
    final itemMap = _asStringMap(item) ?? {};
    final qty =
        _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ?? 0.0;
    final remaining =
        _firstDouble(itemMap, ['remaining_qty', 'remaining', 'balance_qty']) ??
        qty;
    final sold = qty - remaining;
    return sold > 0 ? sold : 0.0;
  }

  double _adjustedOutQuantityForItem(dynamic item) {
    final key = _historyKeyForItem(item);
    final adjustments = _adjustmentsByPurchaseProduct[key] ?? const [];
    return adjustments.fold<double>(0.0, (sum, entry) {
      if (entry['type'] != 'adjustment_reduce') return sum;
      return sum +
          (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0);
    });
  }

  double _correctionQuantityForItem(dynamic item) {
    final key = _historyKeyForItem(item);
    final adjustments = _adjustmentsByPurchaseProduct[key] ?? const [];
    return adjustments.fold<double>(0.0, (sum, entry) {
      if (entry['type'] != 'adjustment_reduce') return sum;
      if (!_isCorrectionAdjustment(entry)) return sum;
      return sum +
          (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0);
    });
  }

  double _lossAdjustedQuantityForItem(dynamic item) {
    final adjustedQty = _adjustedOutQuantityForItem(item);
    final correctionQty = _correctionQuantityForItem(item);
    return (adjustedQty - correctionQty).clamp(0.0, adjustedQty);
  }

  double _addedQuantityForItem(dynamic item) {
    final key = _historyKeyForItem(item);
    final adjustments = _adjustmentsByPurchaseProduct[key] ?? const [];
    return adjustments.fold<double>(0.0, (sum, entry) {
      if (entry['type'] != 'adjustment_add') return sum;
      return sum +
          (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0);
    });
  }

  double _addedValueForItem(dynamic item) {
    final key = _historyKeyForItem(item);
    final adjustments = _adjustmentsByPurchaseProduct[key] ?? const [];
    return adjustments.fold<double>(0.0, (sum, entry) {
      if (entry['type'] != 'adjustment_add') return sum;
      return sum + (double.tryParse(entry['value']?.toString() ?? '') ?? 0.0);
    });
  }

  double _adjustmentLossForItem(dynamic item) {
    final key = _historyKeyForItem(item);
    final adjustments = _adjustmentsByPurchaseProduct[key] ?? const [];
    return adjustments.fold<double>(0.0, (sum, entry) {
      if (entry['type'] != 'adjustment_reduce') return sum;
      if (_isCorrectionAdjustment(entry)) return sum;
      return sum + (double.tryParse(entry['value']?.toString() ?? '') ?? 0.0);
    });
  }

  bool _isCorrectionAdjustment(Map<String, dynamic> entry) {
    final note = _firstString([entry['note'], entry['reason']]).toLowerCase();
    return note.contains('correction');
  }

  double _salesQuantityForItem(dynamic item) {
    final key = _historyKeyForItem(item);
    final sales = _salesByPurchaseProduct[key] ?? const [];
    return sales.fold<double>(
      0.0,
      (sum, entry) =>
          sum + (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0),
    );
  }

  double _trueSoldQuantityForItem(dynamic item, double stockOutQty) {
    final salesQty = _salesQuantityForItem(item);
    if (salesQty > 0) return salesQty;

    final adjustedOut = _adjustedOutQuantityForItem(item);
    final sold = stockOutQty - adjustedOut;
    return sold > 0 ? sold : 0.0;
  }

  double _trueRemainingQuantityForItem(dynamic item, double purchasedQty) {
    final soldQty = _salesQuantityForItem(item);
    final adjustedQty = _adjustedOutQuantityForItem(item);
    final trueRemaining = purchasedQty - soldQty - adjustedQty;
    return trueRemaining.clamp(0.0, purchasedQty);
  }

  _PurchaseProfitReport _buildPurchaseProfitReportData(
    List<dynamic> items,
    double grandTotal,
  ) {
    var purchasedQty = 0.0;
    var soldQty = 0.0;
    var adjustedQty = 0.0;
    var remainingQty = 0.0;
    var purchaseCost = 0.0;
    var soldCost = 0.0;
    var adjustmentLoss = 0.0;
    var correctionQty = 0.0;
    var lossAdjustedQty = 0.0;
    var remainingCost = 0.0;
    var salesRevenue = 0.0;
    final products = <_ProductProfitPoint>[];

    for (final item in items) {
      final itemMap = _asStringMap(item) ?? {};
      final qty =
          _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ?? 0.0;
      final addedQty = _addedQuantityForItem(item);
      final effectiveQty = qty + addedQty;
      final remaining =
          _firstDouble(itemMap, [
            'remaining_qty',
            'remaining',
            'balance_qty',
          ]) ??
          effectiveQty;
      final stockOut = (effectiveQty - remaining).clamp(0.0, effectiveQty);
      final rawUnitCost =
          _firstDouble(itemMap, [
            'buy_price',
            'purchase_price',
            'unit_price',
            'price',
            'cost',
            'net_unit_cost',
          ]) ??
          0.0;
      final rawLineCost = _firstDouble(itemMap, ['subtotal', 'total']);
      final addedValue = _addedValueForItem(item);
      final lineCost = (rawLineCost ?? (qty * rawUnitCost)) + addedValue;
      final unitCost =
          rawUnitCost > 0
              ? rawUnitCost
              : (effectiveQty > 0 ? lineCost / effectiveQty : 0.0);
      final itemAdjustedQty = _adjustedOutQuantityForItem(item);
      final itemCorrectionQty = _correctionQuantityForItem(item);
      final itemLossAdjustedQty = _lossAdjustedQuantityForItem(item);
      final key = _historyKeyForItem(item);
      final sales = _salesByPurchaseProduct[key] ?? const [];
      final itemRevenue = sales.fold<double>(
        0.0,
        (sum, entry) =>
            sum + (double.tryParse(entry['total']?.toString() ?? '') ?? 0.0),
      );
      final itemSalesQty = sales.fold<double>(
        0.0,
        (sum, entry) =>
            sum + (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0),
      );
      final itemSoldQty =
          itemSalesQty > 0
              ? itemSalesQty
              : (stockOut - itemAdjustedQty).clamp(0.0, effectiveQty);
      final itemAdjustmentLoss = _adjustmentLossForItem(item);
      final itemTrueRemaining = (effectiveQty - itemSoldQty - itemAdjustedQty)
          .clamp(0.0, effectiveQty);
      final itemSoldCost = itemSoldQty * unitCost;
      final itemRemainingCost = itemTrueRemaining * unitCost;

      purchasedQty += effectiveQty;
      soldQty += itemSoldQty;
      adjustedQty += itemAdjustedQty;
      correctionQty += itemCorrectionQty;
      lossAdjustedQty += itemLossAdjustedQty;
      remainingQty += itemTrueRemaining;
      purchaseCost += lineCost;
      soldCost += itemSoldCost;
      adjustmentLoss += itemAdjustmentLoss;
      remainingCost += itemRemainingCost;
      salesRevenue += itemRevenue;

      products.add(
        _ProductProfitPoint(
          name:
              _productName(item).isEmpty
                  ? 'Unknown Product'
                  : _productName(item),
          purchasedQty: qty,
          soldQty: itemSoldQty,
          adjustedQty: itemAdjustedQty,
          correctionQty: itemCorrectionQty,
          lossAdjustedQty: itemLossAdjustedQty,
          revenue: itemRevenue,
          adjustmentLoss: itemAdjustmentLoss,
          cost: itemSoldCost + itemAdjustmentLoss,
          profit: itemRevenue - itemSoldCost - itemAdjustmentLoss,
        ),
      );
    }

    if (purchaseCost <= 0 && grandTotal > 0) {
      purchaseCost = grandTotal;
    }

    products.sort((a, b) => b.profit.compareTo(a.profit));

    return _PurchaseProfitReport(
      purchasedQty: purchasedQty,
      soldQty: soldQty,
      adjustedQty: adjustedQty,
      correctionQty: correctionQty,
      lossAdjustedQty: lossAdjustedQty,
      remainingQty: remainingQty,
      purchaseCost: purchaseCost,
      soldCost: soldCost,
      adjustmentLoss: adjustmentLoss,
      remainingCost: remainingCost,
      salesRevenue: salesRevenue,
      realizedProfit: salesRevenue - soldCost - adjustmentLoss,
      products: products.take(8).toList(),
      hasSalesDetails: _salesByPurchaseProduct.values.any(
        (rows) => rows.isNotEmpty,
      ),
    );
  }

  double? _firstDouble(Map<String, dynamic> map, List<String> keys) {
    for (final key in keys) {
      final value = map[key];
      if (value == null) continue;

      final parsed = double.tryParse(value.toString());
      if (parsed != null) return parsed;
    }
    return null;
  }

  String _firstString(List<dynamic> values) {
    for (final value in values) {
      final parsed = _stringValue(value);
      if (parsed.isNotEmpty) return parsed;
    }
    return '';
  }

  String _stringValue(dynamic value) => value?.toString().trim() ?? '';

  Map<String, dynamic>? _asStringMap(dynamic value) {
    if (value is! Map) return null;
    return value.map((key, value) => MapEntry(key.toString(), value));
  }

  Future<void> _shareOrderWithSupplier(
    Map<String, dynamic> purchaseData,
    List<dynamic> items,
    String dateStr,
    double grandTotal,
  ) async {
    // Enrich categories from local DB if missing
    try {
      final inventoryItems = await DatabaseHelper().getInventoryItems();
      final Map<String, String> catMap = {};
      for (var item in inventoryItems) {
        final pid = item['id']?.toString() ?? item['local_id']?.toString();
        final cat = item['category']?.toString();
        if (pid != null &&
            cat != null &&
            cat.isNotEmpty &&
            cat != 'Uncategorized') {
          catMap[pid] = cat;
        }
      }

      for (var i in items) {
        if (i is Map) {
          final pid =
              i['product_id']?.toString() ?? i['product']?['id']?.toString();
          if (pid != null && catMap.containsKey(pid)) {
            i['category'] = catMap[pid];
            if (i['product'] is Map) {
              i['product']['category'] = catMap[pid];
            }
          }
        }
      }
    } catch (_) {}

    final formatter = NumberFormat('#,###');
    final purchaseNo =
        purchaseData['purchase_no'] ?? widget.purchase['purchase_no'] ?? 'N/A';
    final rawSupplierName =
        widget.purchase['subtitle'] ??
        purchaseData['supplier_name'] ??
        purchaseData['supplier']?['name'];
    final supplierName =
        (rawSupplierName == null || rawSupplierName.toString().trim().isEmpty)
            ? 'Walk-in'
            : rawSupplierName.toString();
    final note =
        purchaseData['note']?.toString() ??
        widget.purchase['note']?.toString() ??
        '';

    final owner = await DatabaseHelper().getOwner();
    final companyName = owner?.name ?? 'My Company';
    final companyEmail = owner?.email ?? '';
    final companyPhone = '';

    // Fetch Invoice Settings
    final res = await ProductApiService.fetchInvoiceSettings();
    final invoiceSettings = res.isSuccess ? (res.data ?? {}) : {};

    final primaryColorHex =
        invoiceSettings['invoice_color']?.toString() ?? '#1e88e5';
    final primaryColor = PdfColor.fromHex(primaryColorHex);

    final bool showStamp =
        invoiceSettings['show_stamp'] == true ||
        invoiceSettings['show_stamp'] == 1 ||
        invoiceSettings['show_stamp'] == 'true';
    final bool showSignature =
        invoiceSettings['show_signature'] == true ||
        invoiceSettings['show_signature'] == 1 ||
        invoiceSettings['show_signature'] == 'true';

    pw.MemoryImage? stampImage;
    pw.MemoryImage? signatureImage;

    if (showStamp && invoiceSettings['stamp_url'] != null) {
      try {
        final response = await http.get(
          Uri.parse(invoiceSettings['stamp_url']),
        );
        if (response.statusCode == 200) {
          stampImage = pw.MemoryImage(response.bodyBytes);
        }
      } catch (e) {
        debugPrint('Unable to load invoice stamp: $e');
      }
    }

    if (showSignature && invoiceSettings['digital_signature_url'] != null) {
      try {
        final response = await http.get(
          Uri.parse(invoiceSettings['digital_signature_url']),
        );
        if (response.statusCode == 200) {
          signatureImage = pw.MemoryImage(response.bodyBytes);
        }
      } catch (e) {
        debugPrint('Unable to load invoice signature: $e');
      }
    }

    final pdf = pw.Document();

    pdf.addPage(
      pw.MultiPage(
        pageFormat: PdfPageFormat.a4,
        margin: const pw.EdgeInsets.all(32),
        build: (pw.Context context) {
          return [
            // Header
            pw.Row(
              mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
              crossAxisAlignment: pw.CrossAxisAlignment.start,
              children: [
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.start,
                  children: [
                    pw.Text(
                      companyName,
                      style: pw.TextStyle(
                        fontSize: 24,
                        fontWeight: pw.FontWeight.bold,
                        color: primaryColor,
                      ),
                    ),
                    pw.SizedBox(height: 4),
                    if (companyEmail.isNotEmpty)
                      pw.Text(
                        companyEmail,
                        style: const pw.TextStyle(
                          fontSize: 10,
                          color: PdfColors.grey700,
                        ),
                      ),
                    if (companyPhone.isNotEmpty)
                      pw.Text(
                        companyPhone,
                        style: const pw.TextStyle(
                          fontSize: 10,
                          color: PdfColors.grey700,
                        ),
                      ),
                  ],
                ),
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.end,
                  children: [
                    pw.Text(
                      'PURCHASE ORDER',
                      style: pw.TextStyle(
                        fontSize: 20,
                        fontWeight: pw.FontWeight.bold,
                        color: primaryColor,
                      ),
                    ),
                    pw.SizedBox(height: 4),
                    pw.Text(
                      'PO No: $purchaseNo',
                      style: const pw.TextStyle(fontSize: 12),
                    ),
                    pw.Text(
                      'Date: $dateStr',
                      style: const pw.TextStyle(fontSize: 12),
                    ),
                  ],
                ),
              ],
            ),
            pw.SizedBox(height: 30),

            // Supplier Info
            pw.Container(
              padding: const pw.EdgeInsets.all(12),
              decoration: const pw.BoxDecoration(
                color: PdfColors.grey200,
                borderRadius: pw.BorderRadius.all(pw.Radius.circular(8)),
              ),
              child: pw.Column(
                crossAxisAlignment: pw.CrossAxisAlignment.start,
                children: [
                  pw.Text(
                    'Order To:',
                    style: const pw.TextStyle(
                      fontSize: 10,
                      color: PdfColors.grey700,
                    ),
                  ),
                  pw.SizedBox(height: 4),
                  pw.Text(
                    supplierName,
                    style: pw.TextStyle(
                      fontSize: 14,
                      fontWeight: pw.FontWeight.bold,
                    ),
                  ),
                ],
              ),
            ),
            pw.SizedBox(height: 20),

            // Items Table
            pw.TableHelper.fromTextArray(
              headers: [
                'Category',
                'Item Description',
                'Qty',
                'Unit Price',
                'Subtotal',
              ],
              headerStyle: pw.TextStyle(
                fontWeight: pw.FontWeight.bold,
                color: PdfColors.white,
              ),
              headerDecoration: pw.BoxDecoration(color: primaryColor),
              cellAlignment: pw.Alignment.centerRight,
              cellAlignments: {
                0: pw.Alignment.centerLeft,
                1: pw.Alignment.centerLeft,
                2: pw.Alignment.centerRight,
                3: pw.Alignment.centerRight,
                4: pw.Alignment.centerRight,
              },
              data:
                  items.map((i) {
                    final prodObj = i['product'];

                    String categoryStr = 'Uncategorized';
                    if (prodObj != null && prodObj['category'] != null) {
                      final cat = prodObj['category'];
                      categoryStr =
                          cat is Map
                              ? (cat['name'] ?? 'Uncategorized')
                              : cat.toString();
                    } else if (i['category'] != null) {
                      final cat = i['category'];
                      categoryStr =
                          cat is Map
                              ? (cat['name'] ?? 'Uncategorized')
                              : cat.toString();
                    }
                    final name =
                        prodObj != null
                            ? (prodObj['name'] ??
                                prodObj['product_name'] ??
                                'Item')
                            : (i['name'] ?? i['product_name'] ?? 'Item');
                    final qty =
                        double.tryParse(
                          i['quantity']?.toString() ??
                              i['qty']?.toString() ??
                              '1',
                        ) ??
                        1.0;
                    final qtyStr =
                        (qty == qty.roundToDouble())
                            ? qty.toInt().toString()
                            : qty.toString();
                    final rawPrice =
                        double.tryParse(
                          i['buy_price']?.toString() ??
                              i['purchase_price']?.toString() ??
                              i['unit_price']?.toString() ??
                              i['price']?.toString() ??
                              '0',
                        ) ??
                        0.0;
                    final subtotal =
                        i['subtotal'] != null
                            ? (double.tryParse(i['subtotal'].toString()) ??
                                (qty * rawPrice))
                            : (qty * rawPrice);
                    final unitPrice =
                        rawPrice > 0
                            ? rawPrice
                            : (qty > 0 ? (subtotal / qty) : 0.0);

                    return [
                      categoryStr,
                      name.toString(),
                      qtyStr,
                      '$_currency ${formatter.format(unitPrice)}',
                      '$_currency ${formatter.format(subtotal)}',
                    ];
                  }).toList(),
            ),
            pw.SizedBox(height: 10),

            // Grand Total
            pw.Row(
              mainAxisAlignment: pw.MainAxisAlignment.end,
              children: [
                pw.Container(
                  padding: const pw.EdgeInsets.all(10),
                  decoration: pw.BoxDecoration(
                    border: pw.Border.all(color: primaryColor, width: 2),
                    borderRadius: const pw.BorderRadius.all(
                      pw.Radius.circular(6),
                    ),
                  ),
                  child: pw.Row(
                    children: [
                      pw.Text(
                        'Grand Total: ',
                        style: pw.TextStyle(
                          fontSize: 14,
                          fontWeight: pw.FontWeight.bold,
                        ),
                      ),
                      pw.Text(
                        '$_currency ${formatter.format(grandTotal)}',
                        style: pw.TextStyle(
                          fontSize: 14,
                          fontWeight: pw.FontWeight.bold,
                          color: primaryColor,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            pw.SizedBox(height: 30),

            // Notes
            if (note.isNotEmpty) ...[
              pw.Text(
                'Notes / Instructions:',
                style: pw.TextStyle(
                  fontSize: 12,
                  fontWeight: pw.FontWeight.bold,
                ),
              ),
              pw.SizedBox(height: 4),
              pw.Text(
                note,
                style: const pw.TextStyle(
                  fontSize: 10,
                  color: PdfColors.grey800,
                ),
              ),
            ],

            pw.SizedBox(height: 60),

            // Footer (Signature & Stamp)
            pw.Row(
              mainAxisAlignment: pw.MainAxisAlignment.spaceBetween,
              crossAxisAlignment: pw.CrossAxisAlignment.end,
              children: [
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.center,
                  children: [
                    if (signatureImage != null)
                      pw.Container(height: 50, child: pw.Image(signatureImage))
                    else
                      pw.SizedBox(height: 50),
                    pw.Container(width: 150, height: 1, color: PdfColors.black),
                    pw.SizedBox(height: 4),
                    pw.Text(
                      'Authorized Signature',
                      style: pw.TextStyle(
                        fontSize: 10,
                        fontWeight: pw.FontWeight.bold,
                      ),
                    ),
                  ],
                ),
                pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.center,
                  children: [
                    if (stampImage != null)
                      pw.Container(height: 60, child: pw.Image(stampImage))
                    else ...[
                      pw.SizedBox(height: 50),
                      pw.Container(
                        width: 150,
                        height: 1,
                        color: PdfColors.grey400,
                      ),
                    ],
                    pw.SizedBox(height: 4),
                    pw.Text(
                      'Official Stamp',
                      style: pw.TextStyle(
                        fontSize: 10,
                        fontWeight: pw.FontWeight.bold,
                        color: PdfColors.grey600,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ];
        },
      ),
    );

    await Printing.layoutPdf(
      onLayout: (_) async => await pdf.save(),
      name: 'Purchase_Order_$purchaseNo',
    );
  }

  Future<void> _showRecordPaymentDialog({
    required int purchaseId,
    required String purchaseNo,
    required String supplierName,
    required double dueAmount,
  }) async {
    if (!_canPaySupplier) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'You do not have permission to record supplier payments.',
          ),
          backgroundColor: Color(0xFFEF4444),
        ),
      );
      return;
    }
    if (purchaseId <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'This purchase must be synced online before recording a payment.',
          ),
          backgroundColor: Color(0xFFEF4444),
        ),
      );
      return;
    }
    final prefs = await SharedPreferences.getInstance();
    final isEnterprise =
        _purchaseDetails['is_enterprise_finance'] == true ||
        (prefs.getBool('is_enterprise_finance') ?? false);
    if (!mounted) return;

    final money = NumberFormat('#,##0.00');
    final amountCtrl = TextEditingController(
      text: dueAmount > 0 ? dueAmount.toStringAsFixed(2) : '',
    );
    final referenceCtrl = TextEditingController();
    final noteCtrl = TextEditingController();
    String method = 'cash';
    DateTime paidDate = DateTime.now();
    bool submitting = false;
    String? errorText;

    final saved = await showDialog<bool>(
      context: context,
      builder:
          (dialogContext) => StatefulBuilder(
            builder: (ctx, setDialogState) {
              final enteredAmount =
                  double.tryParse(
                    amountCtrl.text.replaceAll(',', '').trim(),
                  ) ??
                  0.0;
              final exceedsDue = enteredAmount > (dueAmount + 0.005);
              final isValidAmount = enteredAmount > 0 && !exceedsDue;
              final remainingAfter =
                  isValidAmount
                      ? (dueAmount - enteredAmount).clamp(0.0, double.infinity)
                      : dueAmount;

              return AlertDialog(
                title: Row(
                  children: [
                    const Icon(
                      Icons.payments_outlined,
                      color: Color(0xFF10B981),
                      size: 22,
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        'Record Payment ($purchaseNo)',
                        style: const TextStyle(fontSize: 16),
                      ),
                    ),
                  ],
                ),
                content: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 8,
                        ),
                        margin: const EdgeInsets.only(bottom: 10),
                        decoration: BoxDecoration(
                          color: const Color(0xFF10B981).withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(8),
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
                                'Online Only — Payment is recorded directly on the server.',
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
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: ThemeHelper.bgColor(ctx),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Supplier: $supplierName',
                              style: const TextStyle(
                                fontWeight: FontWeight.w600,
                                fontSize: 13,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              'Current Balance: $_currency ${money.format(dueAmount)}',
                              style: const TextStyle(
                                color: Color(0xFFEF4444),
                                fontWeight: FontWeight.w700,
                                fontSize: 13.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                      TextField(
                        controller: amountCtrl,
                        keyboardType: const TextInputType.numberWithOptions(
                          decimal: true,
                        ),
                        onChanged: (_) => setDialogState(() {}),
                        decoration: InputDecoration(
                          labelText: 'Payment Amount *',
                          border: const OutlineInputBorder(),
                          isDense: true,
                          errorText:
                              exceedsDue
                                  ? 'Amount cannot exceed remaining balance'
                                  : null,
                        ),
                      ),
                      const SizedBox(height: 10),
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 10,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(
                            0xFF1264F4,
                          ).withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(
                            color: const Color(
                              0xFF1264F4,
                            ).withValues(alpha: 0.2),
                          ),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Remaining After Payment',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                            Text(
                              isValidAmount
                                  ? '$_currency ${money.format(remainingAfter)}'
                                  : '—',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w800,
                                color:
                                    isValidAmount && remainingAfter <= 0.005
                                        ? const Color(0xFF10B981)
                                        : const Color(0xFF1264F4),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),
                      DropdownButtonFormField<String>(
                        value: method,
                        decoration: const InputDecoration(
                          labelText: 'Payment Method *',
                          border: OutlineInputBorder(),
                          isDense: true,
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
                          if (!isEnterprise)
                            const DropdownMenuItem(
                              value: 'cheque',
                              child: Text('Cheque'),
                            ),
                        ],
                        onChanged: (val) {
                          if (val != null) {
                            setDialogState(() => method = val);
                          }
                        },
                      ),
                      const SizedBox(height: 12),
                      InkWell(
                        onTap: () async {
                          final picked = await showDatePicker(
                            context: ctx,
                            initialDate: paidDate,
                            firstDate: DateTime(2000),
                            lastDate: DateTime.now().add(
                              const Duration(days: 365),
                            ),
                          );
                          if (picked != null) {
                            setDialogState(() => paidDate = picked);
                          }
                        },
                        child: InputDecorator(
                          decoration: const InputDecoration(
                            labelText: 'Payment Date *',
                            border: OutlineInputBorder(),
                            isDense: true,
                            suffixIcon: Icon(Icons.calendar_today, size: 18),
                          ),
                          child: Text(
                            DateFormat('yyyy-MM-dd').format(paidDate),
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: referenceCtrl,
                        decoration: const InputDecoration(
                          labelText: 'Reference (Optional)',
                          hintText: 'Receipt, transaction ID, etc.',
                          border: OutlineInputBorder(),
                          isDense: true,
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: noteCtrl,
                        maxLines: 2,
                        decoration: const InputDecoration(
                          labelText: 'Note (Optional)',
                          border: OutlineInputBorder(),
                          isDense: true,
                        ),
                      ),
                      if (errorText != null) ...[
                        const SizedBox(height: 10),
                        Text(
                          errorText!,
                          style: const TextStyle(
                            color: Color(0xFFEF4444),
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                actions: [
                  TextButton(
                    onPressed:
                        submitting ? null : () => Navigator.pop(ctx, false),
                    child: const Text('Cancel'),
                  ),
                  FilledButton(
                    style: FilledButton.styleFrom(
                      backgroundColor: const Color(0xFF10B981),
                    ),
                    onPressed:
                        submitting || !isValidAmount
                            ? null
                            : () async {
                              setDialogState(() {
                                submitting = true;
                                errorText = null;
                              });
                              final res =
                                  await ProductApiService.addPaymentToPurchase(
                                    purchaseId: purchaseId,
                                    amount: enteredAmount,
                                    method: method,
                                    paidAt: DateFormat(
                                      'yyyy-MM-dd',
                                    ).format(paidDate),
                                    reference: referenceCtrl.text.trim(),
                                    note: noteCtrl.text.trim(),
                                  );
                              if (!ctx.mounted) return;
                              if (res.isSuccess) {
                                Navigator.pop(ctx, true);
                              } else {
                                setDialogState(() {
                                  submitting = false;
                                  errorText =
                                      res.message ??
                                      'Failed to record payment.';
                                });
                              }
                            },
                    child: Text(submitting ? 'Saving...' : 'Save Payment'),
                  ),
                ],
              );
            },
          ),
    );

    if (saved == true && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Payment recorded successfully.'),
          backgroundColor: Color(0xFF10B981),
        ),
      );
      await _fetchDetails();
    }
  }

  @override
  Widget build(BuildContext context) {
    final purchase = widget.purchase;
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final screenWidth = MediaQuery.sizeOf(context).width;
    final useLargeScreenLayout = screenWidth >= 900;
    final maxContentWidth =
        screenWidth >= 1440
            ? 1280.0
            : screenWidth >= 1100
            ? 1120.0
            : double.infinity;

    final formatter = NumberFormat('#,###');
    final raw = purchase['raw_purchase'] ?? {};

    final purchaseData = _purchaseDetails.isNotEmpty ? _purchaseDetails : raw;

    final purchaseNo =
        purchaseData['purchase_no'] ?? purchase['purchase_no'] ?? 'N/A';
    final rawSupplierName =
        purchase['subtitle'] ??
        purchaseData['supplier_name'] ??
        purchaseData['supplier']?['name'];
    final supplierName =
        (rawSupplierName == null || rawSupplierName.toString().trim().isEmpty)
            ? 'Walk-in'
            : rawSupplierName.toString();

    DateTime? pDate = purchase['date'] is DateTime ? purchase['date'] : null;
    if (pDate == null) {
      final dateToParse =
          purchaseData['purchase_date']?.toString() ??
          purchaseData['created_at']?.toString() ??
          purchase['purchase_date']?.toString() ??
          purchase['created_at']?.toString() ??
          '';
      if (dateToParse.isNotEmpty) {
        try {
          pDate = DateTime.parse(dateToParse);
        } catch (_) {}
      }
    }
    final dateStr =
        pDate != null
            ? DateFormat('MMM dd, yyyy').format(pDate)
            : 'Unknown Date';

    final grandTotal =
        double.tryParse(
          purchaseData['total']?.toString() ??
              purchaseData['grand_total']?.toString() ??
              purchaseData['amount']?.toString() ??
              purchase['amount']?.toString() ??
              '0',
        ) ??
        0.0;

    // Parse items
    List<dynamic> items = [];
    final itemsSource =
        purchaseData['purchase_items'] ??
        purchaseData['items'] ??
        raw['purchase_items'] ??
        raw['items'];
    if (itemsSource != null) {
      if (itemsSource is List) {
        items = itemsSource;
      } else if (itemsSource is String) {
        // Fallback for some offline scenarios
        try {
          // jsonDecode(itemsSource)
          items = [];
        } catch (_) {}
      }
    }

    final storeStatus =
        purchaseData['store_status']?.toString().toLowerCase() ??
        purchase['store_status']?.toString().toLowerCase() ??
        'active';
    final paidAmount =
        double.tryParse(
          purchaseData['paid_amount']?.toString() ??
              raw['paid_amount']?.toString() ??
              '0',
        ) ??
        0.0;
    final dueAmount =
        double.tryParse(
          purchaseData['due_amount']?.toString() ??
              raw['due_amount']?.toString() ??
              '',
        ) ??
        (grandTotal - paidAmount).clamp(0.0, double.infinity);
    final rawPaymentStatus =
        (purchaseData['payment_status'] ??
                purchaseData['status'] ??
                purchase['status'] ??
                'due')
            .toString()
            .toLowerCase();
    final paymentStatus =
        (grandTotal > 0 && (paidAmount >= grandTotal || dueAmount <= 0))
            ? 'paid'
            : rawPaymentStatus;
    Color payColor;
    String payText;
    if (storeStatus == 'draft') {
      payColor = const Color(0xFF3B82F6);
      payText = 'PROPOSAL/DRAFT';
    } else if (paymentStatus == 'paid') {
      payColor = const Color(0xFF10B981);
      payText = AppLocalizations.of(context)!.statusPaid;
    } else if (paymentStatus == 'partial') {
      payColor = const Color(0xFFF59E0B);
      payText = AppLocalizations.of(context)!.statusPartial;
    } else {
      payColor = const Color(0xFFEF4444);
      payText = AppLocalizations.of(context)!.statusDue;
    }

    final detailsScaffold = Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        backgroundColor: cardColor,
        elevation: 0,
        centerTitle: true,
        title: Text(
          AppLocalizations.of(context)!.purchaseDetailsTitle,
          style: TextStyle(
            color: textColor,
            fontWeight: FontWeight.bold,
            fontSize: 16,
          ),
        ),
        leading: IconButton(
          icon: Icon(Icons.arrow_back_ios_new, size: 18, color: textColor),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.share, color: Color(0xFF0EA5E9)),
            tooltip: 'Share Order with Supplier',
            onPressed:
                () => _shareOrderWithSupplier(
                  purchaseData,
                  items,
                  dateStr,
                  grandTotal,
                ),
          ),
        ],
      ),
      body: Stack(
        children: [
          RefreshIndicator(
            onRefresh: _fetchDetails,
            child: SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: EdgeInsets.all(useLargeScreenLayout ? 20 : 16),
              child: Align(
                alignment: Alignment.topCenter,
                child: ConstrainedBox(
                  constraints: BoxConstraints(maxWidth: maxContentWidth),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Header Info Card
                      Container(
                        padding: const EdgeInsets.all(20),
                        decoration: BoxDecoration(
                          color: cardColor,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(
                            color: ThemeHelper.dividerColor(context),
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(
                                alpha: isDark ? 0.2 : 0.02,
                              ),
                              blurRadius: 10,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        AppLocalizations.of(
                                          context,
                                        )!.purchaseNoLabel,
                                        style: TextStyle(
                                          color: ThemeHelper.textMuted(context),
                                          fontSize: 11,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        purchaseNo,
                                        style: TextStyle(
                                          color: textColor,
                                          fontSize: 16,
                                          fontWeight: FontWeight.w900,
                                        ),
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 10,
                                    vertical: 6,
                                  ),
                                  decoration: BoxDecoration(
                                    color: payColor.withValues(alpha: 0.1),
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Text(
                                    payText,
                                    style: TextStyle(
                                      color: payColor,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 11,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 16),
                            Divider(color: ThemeHelper.dividerColor(context)),
                            const SizedBox(height: 16),
                            Row(
                              children: [
                                _buildInfoCol(
                                  Icons.calendar_today_outlined,
                                  AppLocalizations.of(context)!.dateLabel,
                                  dateStr,
                                  textColor,
                                  context,
                                ),
                                _buildInfoCol(
                                  Icons.local_shipping_outlined,
                                  AppLocalizations.of(context)!.supplierLabel,
                                  supplierName,
                                  textColor,
                                  context,
                                ),
                              ],
                            ),
                            const SizedBox(height: 14),
                            Builder(
                              builder: (_) {
                                double totalPurchased = 0;
                                double totalRemaining = 0;
                                for (final item in items) {
                                  final itemMap = _asStringMap(item) ?? {};
                                  final qty =
                                      _firstDouble(itemMap, [
                                        'quantity',
                                        'qty',
                                        'purchased_qty',
                                      ]) ??
                                      0.0;
                                  final rem =
                                      _firstDouble(itemMap, [
                                        'remaining_qty',
                                        'remaining',
                                        'balance_qty',
                                      ]) ??
                                      qty;
                                  totalPurchased += qty;
                                  totalRemaining += rem;
                                }
                                final remColor =
                                    totalRemaining <= 0 && totalPurchased > 0
                                        ? const Color(0xFFEF4444)
                                        : totalRemaining < totalPurchased
                                        ? const Color(0xFFF59E0B)
                                        : const Color(0xFF10B981);
                                return Container(
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: ThemeHelper.bgColor(context),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Row(
                                    children: [
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              'Buying Cost',
                                              style: TextStyle(
                                                color: ThemeHelper.textMuted(
                                                  context,
                                                ),
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            ),
                                            const SizedBox(height: 4),
                                            Text(
                                              '$_currency ${formatter.format(grandTotal)}',
                                              style: TextStyle(
                                                color: textColor,
                                                fontSize: 15,
                                                fontWeight: FontWeight.w800,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              'Stock Remain',
                                              style: TextStyle(
                                                color: ThemeHelper.textMuted(
                                                  context,
                                                ),
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            ),
                                            const SizedBox(height: 4),
                                            Text(
                                              '${_formatQty(totalRemaining)} / ${_formatQty(totalPurchased)}',
                                              style: TextStyle(
                                                color: remColor,
                                                fontSize: 15,
                                                fontWeight: FontWeight.w800,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                );
                              },
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 20),

                      // Items Section Header
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            '${AppLocalizations.of(context)!.itemsLabel} (${items.length})',
                            style: TextStyle(
                              color: textColor,
                              fontWeight: FontWeight.bold,
                              fontSize: 16,
                            ),
                          ),
                          Text(
                            '${_formatQty(items.fold<double>(0, (sum, item) => sum + (_firstDouble(_asStringMap(item) ?? {}, ['remaining_qty', 'remaining', 'balance_qty']) ?? _effectivePurchasedQuantity(item))))} Remaining',
                            style: const TextStyle(
                              color: Color(0xFF10B981),
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),

                      if (items.isEmpty)
                        Container(
                          padding: const EdgeInsets.all(20),
                          decoration: BoxDecoration(
                            color: cardColor,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: ThemeHelper.dividerColor(context),
                            ),
                          ),
                          child: Center(
                            child: Text(
                              'No items found in this purchase.',
                              style: TextStyle(
                                color: ThemeHelper.textMuted(context),
                              ),
                            ),
                          ),
                        )
                      else
                        _buildPurchaseItemsTable(
                          items: items,
                          formatter: formatter,
                          cardColor: cardColor,
                          textColor: textColor,
                        ),
                      const SizedBox(height: 20),

                      // Total Section
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0EA5E9).withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(
                            color: const Color(
                              0xFF0EA5E9,
                            ).withValues(alpha: 0.3),
                          ),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(
                              child: Text(
                                '${AppLocalizations.of(context)!.grandTotalLabel}:',
                                style: const TextStyle(
                                  color: Color(0xFF0369A1),
                                  fontWeight: FontWeight.bold,
                                  fontSize: 14,
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              '$_currency ${formatter.format(grandTotal)}',
                              style: const TextStyle(
                                color: Color(0xFF0369A1),
                                fontWeight: FontWeight.w900,
                                fontSize: 18,
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 16),
                      if ((purchaseData['note']?.toString() ??
                              widget.purchase['note']?.toString() ??
                              '')
                          .isNotEmpty) ...[
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: cardColor,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(
                              color: ThemeHelper.dividerColor(context),
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  const Icon(
                                    Icons.notes_outlined,
                                    size: 16,
                                    color: Color(0xFF10B981),
                                  ),
                                  const SizedBox(width: 8),
                                  Text(
                                    'Order Notes',
                                    style: TextStyle(
                                      color: textColor,
                                      fontWeight: FontWeight.bold,
                                      fontSize: 13,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Text(
                                purchaseData['note']?.toString() ??
                                    widget.purchase['note']?.toString() ??
                                    '',
                                style: TextStyle(
                                  color: ThemeHelper.textMuted(context),
                                  fontSize: 13,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 16),
                      ],
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed:
                                  () => _shareOrderWithSupplier(
                                    purchaseData,
                                    items,
                                    dateStr,
                                    grandTotal,
                                  ),
                              icon: const Icon(
                                Icons.share,
                                color: Color(0xFF0EA5E9),
                                size: 18,
                              ),
                              label: const Text(
                                'Share Order',
                                style: TextStyle(
                                  color: Color(0xFF0EA5E9),
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13,
                                ),
                              ),
                              style: OutlinedButton.styleFrom(
                                padding: const EdgeInsets.symmetric(
                                  vertical: 14,
                                ),
                                side: const BorderSide(
                                  color: Color(0xFF0EA5E9),
                                  width: 1.5,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                            ),
                          ),
                          if (storeStatus == 'draft') ...[
                            const SizedBox(width: 10),
                            Expanded(
                              child: ElevatedButton.icon(
                                onPressed: () async {
                                  final res = await Navigator.push(
                                    context,
                                    MaterialPageRoute(
                                      builder:
                                          (context) => AddPurchasePage(
                                            editPurchase: purchaseData,
                                          ),
                                    ),
                                  );
                                  if (!context.mounted) return;
                                  if (res == true) {
                                    Navigator.pop(context, true);
                                  }
                                },
                                icon: const Icon(
                                  Icons.edit_document,
                                  color: Colors.white,
                                  size: 18,
                                ),
                                label: const Text(
                                  'Receive / Edit',
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 13,
                                  ),
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: const Color(0xFF10B981),
                                  padding: const EdgeInsets.symmetric(
                                    vertical: 14,
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  elevation: 0,
                                ),
                              ),
                            ),
                          ] else if (paymentStatus != 'paid' &&
                              dueAmount > 0 &&
                              _canPaySupplier) ...[
                            const SizedBox(width: 10),
                            Expanded(
                              child: ElevatedButton.icon(
                                onPressed: () {
                                  final pId =
                                      int.tryParse(
                                        (purchaseData['id'] ?? purchase['id'])
                                                ?.toString() ??
                                            '',
                                      ) ??
                                      0;
                                  _showRecordPaymentDialog(
                                    purchaseId: pId,
                                    purchaseNo: purchaseNo.toString(),
                                    supplierName: supplierName,
                                    dueAmount: dueAmount,
                                  );
                                },
                                icon: const Icon(
                                  Icons.payments_outlined,
                                  color: Colors.white,
                                  size: 18,
                                ),
                                label: const Text(
                                  'Record Payment',
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 13,
                                  ),
                                ),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: const Color(0xFF10B981),
                                  padding: const EdgeInsets.symmetric(
                                    vertical: 14,
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  elevation: 0,
                                ),
                              ),
                            ),
                          ],
                        ],
                      ),
                      const SizedBox(height: 30),
                    ],
                  ),
                ),
              ),
            ),
          ), // End of RefreshIndicator
          if (_isLoading)
            const Positioned(
              top: 0,
              left: 0,
              right: 0,
              child: LinearProgressIndicator(minHeight: 2),
            ),
        ],
      ),
      bottomNavigationBar:
          useLargeScreenLayout
              ? null
              : const ReportBottomNavBar(activeIndex: 2),
    );

    if (!useLargeScreenLayout) {
      return detailsScaffold;
    }

    return Scaffold(
      backgroundColor: bgColor,
      body: Row(
        children: [_buildDesktopSidebar(), Expanded(child: detailsScaffold)],
      ),
    );
  }

  Widget _buildDesktopSidebar() {
    return DesktopSidebar(
      currentIndex: -2,
      onTabSelected: _handleSidebarTabSelected,
      ownerName: _ownerName,
      businessType: _businessType,
      hasPermission: _hasPermission,
    );
  }

  void _handleSidebarTabSelected(int index) {
    if (index == -2) return;

    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (context) => DashboardPage(initialIndex: index),
      ),
    );
  }

  Widget _buildPurchaseProfitReport({
    required List<dynamic> items,
    required double grandTotal,
    required NumberFormat formatter,
    required bool useLargeScreenLayout,
  }) {
    final report = _buildPurchaseProfitReportData(items, grandTotal);
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final cardColor = ThemeHelper.cardColor(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final margin =
        report.salesRevenue > 0
            ? (report.realizedProfit / report.salesRevenue) * 100
            : 0.0;
    final sellThrough =
        report.purchasedQty > 0 ? (report.soldQty / report.purchasedQty) : 0.0;
    final stockMovementThrough =
        report.purchasedQty > 0
            ? ((report.soldQty + report.adjustedQty) / report.purchasedQty)
            : 0.0;
    final positiveProfit = report.realizedProfit >= 0;
    final bestProduct =
        report.products.isEmpty
            ? null
            : report.products.reduce(
              (best, item) => item.profit > best.profit ? item : best,
            );
    final reportMessage =
        report.hasSalesDetails
            ? positiveProfit
                ? 'Good purchase. This batch is already making profit.'
                : 'Watch this batch. Sales have not covered COGS and stock losses yet.'
            : report.adjustmentLoss > 0
            ? 'Stock loss recorded. Profit will recover only after more sales.'
            : report.correctionQty > 0
            ? 'Correction recorded. Stock count changed without creating a loss.'
            : 'No sales matched yet. Profit will appear here after these items are sold.';
    final financialCards = [
      _ReportMetricData(
        label: 'COGS',
        value: '$_currency ${formatter.format(report.soldCost)}',
        helper: 'Cost of sold units',
        icon: Icons.shopping_bag_outlined,
        color: const Color(0xFF0EA5E9),
      ),
      _ReportMetricData(
        label: 'Sales Revenue',
        value: '$_currency ${formatter.format(report.salesRevenue)}',
        helper: 'Sales from this purchase',
        icon: Icons.point_of_sale_rounded,
        color: const Color(0xFF8B5CF6),
      ),
      _ReportMetricData(
        label: 'Stock Loss',
        value: '$_currency ${formatter.format(report.adjustmentLoss)}',
        helper:
            report.correctionQty > 0 && report.adjustmentLoss <= 0
                ? 'Corrections excluded'
                : 'Damaged/destroyed stock',
        icon: Icons.warning_amber_rounded,
        color: const Color(0xFFEF4444),
      ),
      _ReportMetricData(
        label: 'Net Profit',
        value: '$_currency ${formatter.format(report.realizedProfit)}',
        helper: 'Revenue - COGS - losses',
        icon:
            positiveProfit
                ? Icons.trending_up_rounded
                : Icons.trending_down_rounded,
        color:
            positiveProfit ? const Color(0xFF10B981) : const Color(0xFFEF4444),
      ),
    ];

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: dividerColor),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(
              alpha: ThemeHelper.isDark(context) ? 0.18 : 0.025,
            ),
            blurRadius: 14,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: const Color(0xFF0EA5E9).withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.auto_graph_rounded,
                  color: Color(0xFF0EA5E9),
                  size: 21,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Smart Purchase Report',
                      style: TextStyle(
                        color: textColor,
                        fontSize: 17,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      reportMessage,
                      style: TextStyle(
                        color:
                            report.hasSalesDetails
                                ? positiveProfit
                                    ? const Color(0xFF10B981)
                                    : const Color(0xFFF59E0B)
                                : mutedColor,
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: (positiveProfit
                          ? const Color(0xFF10B981)
                          : const Color(0xFFEF4444))
                      .withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  '${margin.toStringAsFixed(1)}% Margin',
                  style: TextStyle(
                    color:
                        positiveProfit
                            ? const Color(0xFF10B981)
                            : const Color(0xFFEF4444),
                    fontSize: 11,
                    fontWeight: FontWeight.w900,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          LayoutBuilder(
            builder: (context, constraints) {
              final wide = constraints.maxWidth >= 860;
              final metricWidth =
                  wide
                      ? (constraints.maxWidth - 30) / 4
                      : constraints.maxWidth >= 560
                      ? (constraints.maxWidth - 10) / 2
                      : constraints.maxWidth;

              return Wrap(
                spacing: 10,
                runSpacing: 10,
                children:
                    financialCards
                        .map(
                          (card) =>
                              _buildReportMetricCard(card, width: metricWidth),
                        )
                        .toList(),
              );
            },
          ),
          const SizedBox(height: 14),
          _buildReportInsightStrip(
            formatter: formatter,
            report: report,
            bestProduct: bestProduct,
            sellThrough: sellThrough,
          ),
          const SizedBox(height: 14),
          _buildStockFlowBar(report, formatter, stockMovementThrough),
          const SizedBox(height: 14),
          _buildProfitReportChart(report, formatter),
        ],
      ),
    );
  }

  Widget _buildReportMetricCard(
    _ReportMetricData metric, {
    required double width,
  }) {
    return SizedBox(
      width: width,
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: metric.color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: metric.color.withValues(alpha: 0.16)),
        ),
        child: Row(
          children: [
            Icon(metric.icon, color: metric.color, size: 20),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    metric.label,
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    metric.value,
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontSize: 13,
                      fontWeight: FontWeight.w900,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 3),
                  Text(
                    metric.helper,
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 9,
                      fontWeight: FontWeight.w600,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStockFlowBar(
    _PurchaseProfitReport report,
    NumberFormat formatter,
    double stockMovementThrough,
  ) {
    final dividerColor = ThemeHelper.dividerColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final textColor = ThemeHelper.textColor(context);
    final movementParts = [
      '${_formatQty(report.purchasedQty)} Purchased',
      '${_formatQty(report.soldQty)} Sold',
      if (report.lossAdjustedQty > 0)
        '${_formatQty(report.lossAdjustedQty)} Loss'
      else if (report.adjustedQty > 0)
        '0 Loss',
      if (report.correctionQty > 0)
        '${_formatQty(report.correctionQty)} Corrected',
      '${_formatQty(report.remainingQty)} Remaining',
    ];

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: ThemeHelper.bgColor(context),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: dividerColor.withValues(alpha: 0.25)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  movementParts.join(' -> '),
                  style: TextStyle(
                    color: textColor,
                    fontSize: 12,
                    fontWeight: FontWeight.w900,
                  ),
                ),
              ),
              Text(
                '${(stockMovementThrough * 100).toStringAsFixed(0)}% Moved',
                style: TextStyle(
                  color: const Color(0xFF10B981),
                  fontSize: 12,
                  fontWeight: FontWeight.w900,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(999),
            child: LinearProgressIndicator(
              value: stockMovementThrough.clamp(0.0, 1.0),
              minHeight: 10,
              backgroundColor: dividerColor.withValues(alpha: 0.35),
              valueColor: const AlwaysStoppedAnimation<Color>(
                Color(0xFF10B981),
              ),
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: Text(
                  'Remaining stock value',
                  style: TextStyle(
                    color: mutedColor,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
              Text(
                '$_currency ${formatter.format(report.remainingCost)}',
                style: TextStyle(
                  color: textColor,
                  fontSize: 11,
                  fontWeight: FontWeight.w900,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildReportInsightStrip({
    required NumberFormat formatter,
    required _PurchaseProfitReport report,
    required _ProductProfitPoint? bestProduct,
    required double sellThrough,
  }) {
    final twoToneBg = ThemeHelper.bgColor(context);

    return LayoutBuilder(
      builder: (context, constraints) {
        final wide = constraints.maxWidth >= 760;
        final tileWidth =
            wide ? (constraints.maxWidth - 20) / 3 : constraints.maxWidth;

        return Wrap(
          spacing: 10,
          runSpacing: 10,
          children: [
            _buildInsightTile(
              width: tileWidth,
              label: 'Quick Answer',
              value:
                  report.realizedProfit > 0
                      ? 'Profit is growing'
                      : report.salesRevenue > 0
                      ? 'Needs more sales'
                      : 'Not sold yet',
              detail:
                  'Profit so far: $_currency ${formatter.format(report.realizedProfit)}',
              icon: Icons.lightbulb_outline_rounded,
              color:
                  report.realizedProfit >= 0
                      ? const Color(0xFF10B981)
                      : const Color(0xFFF59E0B),
              background: twoToneBg,
            ),
            _buildInsightTile(
              width: tileWidth,
              label: 'Best Product',
              value: bestProduct?.name ?? 'Waiting for sales',
              detail:
                  bestProduct == null
                      ? 'Sell items to see the winner'
                      : 'Profit: $_currency ${formatter.format(bestProduct.profit)}',
              icon: Icons.emoji_events_outlined,
              color: const Color(0xFF8B5CF6),
              background: twoToneBg,
            ),
            _buildInsightTile(
              width: tileWidth,
              label: 'Stock Movement',
              value: '${(sellThrough * 100).toStringAsFixed(0)}% sold',
              detail:
                  report.correctionQty > 0
                      ? '${_formatQty(report.correctionQty)} corrected • ${_formatQty(report.remainingQty)} left'
                      : '${_formatQty(report.adjustedQty)} adjusted • ${_formatQty(report.remainingQty)} left',
              icon: Icons.inventory_2_outlined,
              color: const Color(0xFF0EA5E9),
              background: twoToneBg,
            ),
          ],
        );
      },
    );
  }

  Widget _buildInsightTile({
    required double width,
    required String label,
    required String value,
    required String detail,
    required IconData icon,
    required Color color,
    required Color background,
  }) {
    return SizedBox(
      width: width,
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: background,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: color.withValues(alpha: 0.18)),
        ),
        child: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: color, size: 18),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    value,
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontSize: 12,
                      fontWeight: FontWeight.w900,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 2),
                  Text(
                    detail,
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildProfitReportChart(
    _PurchaseProfitReport report,
    NumberFormat formatter,
  ) {
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final points =
        report.products
            .where((point) => point.revenue > 0 || point.cost > 0)
            .toList();

    return Container(
      height: 230,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: ThemeHelper.bgColor(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: dividerColor.withValues(alpha: 0.25)),
      ),
      child:
          points.isEmpty
              ? Center(
                child: Text(
                  'No sold items yet for profit chart.',
                  style: TextStyle(
                    color: mutedColor,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              )
              : Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          'Product Profit Picture',
                          style: TextStyle(
                            color: textColor,
                            fontSize: 12,
                            fontWeight: FontWeight.w900,
                          ),
                        ),
                      ),
                      Text(
                        'Blue=sales  Orange=costs  Green=net profit',
                        style: TextStyle(
                          color: mutedColor,
                          fontSize: 10,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Expanded(
                    child: CustomPaint(
                      painter: _PurchaseProfitChartPainter(
                        points: points,
                        textColor: textColor,
                        mutedColor: mutedColor,
                        dividerColor: dividerColor,
                      ),
                      child: const SizedBox.expand(),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      _buildChartLegend('Sales Money', const Color(0xFF0EA5E9)),
                      const SizedBox(width: 12),
                      _buildChartLegend('Costs', const Color(0xFFF59E0B)),
                      const SizedBox(width: 12),
                      _buildChartLegend('Net Profit', const Color(0xFF10B981)),
                    ],
                  ),
                ],
              ),
    );
  }

  Widget _buildChartLegend(String label, Color color) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 8,
          height: 8,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 5),
        Text(
          label,
          style: TextStyle(
            color: ThemeHelper.textMuted(context),
            fontSize: 10,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }

  double _effectivePurchasedQuantity(dynamic item) {
    final itemMap = _asStringMap(item) ?? {};
    final qty =
        _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ?? 0.0;
    return qty + _addedQuantityForItem(item);
  }

  Widget _buildPurchaseItemsTable({
    required List<dynamic> items,
    required NumberFormat formatter,
    required Color cardColor,
    required Color textColor,
  }) {
    final dividerColor = ThemeHelper.dividerColor(context);
    final mutedColor = ThemeHelper.textMuted(context);

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      physics: const BouncingScrollPhysics(),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children:
            List.generate(items.length, (idx) {
              final item = items[idx];
              final itemMap = _asStringMap(item) ?? {};
              final productMap = _asStringMap(itemMap['product']);
              final name = _firstString([
                productMap?['name'],
                productMap?['product_name'],
                itemMap['name'],
                itemMap['product_name'],
              ]);
              final purchasedQty =
                  _firstDouble(itemMap, ['quantity', 'qty', 'purchased_qty']) ??
                  0.0;
              final remainingQty =
                  _firstDouble(itemMap, [
                    'remaining_qty',
                    'remaining',
                    'balance_qty',
                  ]) ??
                  purchasedQty;
              final rawPrice =
                  _firstDouble(itemMap, [
                    'buy_price',
                    'purchase_price',
                    'unit_price',
                    'price',
                    'cost',
                    'net_unit_cost',
                  ]) ??
                  0.0;
              final rawSubtotal = _firstDouble(itemMap, ['subtotal', 'total']);
              final totalCost = rawSubtotal ?? (purchasedQty * rawPrice);
              final unitCost =
                  rawPrice > 0
                      ? rawPrice
                      : (purchasedQty > 0 ? totalCost / purchasedQty : 0.0);

              final stockColor =
                  remainingQty <= 0 && purchasedQty > 0
                      ? const Color(0xFFEF4444)
                      : remainingQty < purchasedQty
                      ? const Color(0xFFF59E0B)
                      : const Color(0xFF10B981);

              final serialsToDisplay = purchaseSerialLines(
                itemMap,
                inStockOnly: remainingQty > 0,
              );

              return Container(
                width: items.length == 1 ? 330 : 295,
                margin: EdgeInsets.only(
                  right: idx < items.length - 1 ? 12 : 0,
                  bottom: 4,
                ),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: cardColor,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: dividerColor),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(9),
                          decoration: BoxDecoration(
                            color: const Color(
                              0xFF10B981,
                            ).withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Icon(
                            Icons.inventory_2_outlined,
                            color: Color(0xFF10B981),
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                name.isEmpty ? 'Unknown Product' : name,
                                style: TextStyle(
                                  color: textColor,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 15,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'Buying Price: $_currency ${formatter.format(unitCost)}',
                                style: TextStyle(
                                  color: mutedColor,
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: stockColor.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Text(
                                'Stock Remain',
                                style: TextStyle(
                                  color: stockColor,
                                  fontSize: 10,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '${_formatQty(remainingQty)} / ${_formatQty(purchasedQty)}',
                                style: TextStyle(
                                  color: stockColor,
                                  fontSize: 14,
                                  fontWeight: FontWeight.w900,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    if (serialsToDisplay.isNotEmpty) ...[
                      const SizedBox(height: 12),
                      Divider(height: 1, color: dividerColor),
                      const SizedBox(height: 10),
                      Text(
                        'IMEI / Serial Numbers (${serialsToDisplay.length}):',
                        style: TextStyle(
                          color: mutedColor,
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        children: [
                          for (final serial in serialsToDisplay)
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 8,
                                vertical: 4,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(
                                  0xFF1264F4,
                                ).withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(6),
                                border: Border.all(
                                  color: const Color(
                                    0xFF1264F4,
                                  ).withValues(alpha: 0.25),
                                ),
                              ),
                              child: Text(
                                serial,
                                style: const TextStyle(
                                  color: Color(0xFF1264F4),
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                        ],
                      ),
                    ],
                  ],
                ),
              );
            }),
      ),
    );
  }

  // ignore: unused_element
  Widget _buildProductSalesFromPurchase({
    required dynamic item,
    required double soldQty,
    required bool useLargeScreenLayout,
    required NumberFormat formatter,
  }) {
    final key = _historyKeyForItem(item);
    final sales = _salesByPurchaseProduct[key] ?? const [];
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final bgColor = ThemeHelper.bgColor(context);

    Widget body;
    if (_isLoadingPurchaseSales && sales.isEmpty) {
      body = Row(
        children: [
          const SizedBox(
            width: 14,
            height: 14,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(
            'Loading related sales...',
            style: TextStyle(
              color: mutedColor,
              fontSize: 11,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      );
    } else if (sales.isEmpty) {
      body = Text(
        soldQty > 0
            ? 'Sold quantity is ${_formatQty(soldQty)}, but matching sale invoice details were not returned for this item.'
            : 'No sales recorded from this purchase yet.',
        style: TextStyle(color: mutedColor, fontSize: 11),
      );
    } else if (useLargeScreenLayout) {
      body = _buildDesktopPurchaseSalesTable(sales, formatter);
    } else {
      body = Column(
        children:
            sales
                .map((entry) => _buildMobilePurchaseSaleRow(entry, formatter))
                .toList(),
      );
    }

    final shownQty = sales.fold<double>(
      0,
      (sum, entry) =>
          sum + (double.tryParse(entry['quantity']?.toString() ?? '') ?? 0.0),
    );

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: dividerColor.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.receipt_long_outlined,
                size: 15,
                color: Color(0xFFF59E0B),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  'Sales From This Purchase',
                  style: TextStyle(
                    color: textColor,
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              Text(
                'Sold ${_formatQty(shownQty > 0 ? shownQty : soldQty)}',
                style: TextStyle(
                  color: const Color(0xFFF59E0B),
                  fontSize: 10,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          body,
        ],
      ),
    );
  }

  // ignore: unused_element
  Widget _buildProductAdjustmentsFromPurchase({
    required dynamic item,
    required NumberFormat formatter,
  }) {
    final key = _historyKeyForItem(item);
    final adjustments = _adjustmentsByPurchaseProduct[key] ?? const [];
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final bgColor = ThemeHelper.bgColor(context);
    final adjustedQty = _adjustedOutQuantityForItem(item);

    Widget body;
    if (_isLoadingPurchaseAdjustments && adjustments.isEmpty) {
      body = Row(
        children: [
          const SizedBox(
            width: 14,
            height: 14,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(
            'Loading stock adjustments...',
            style: TextStyle(
              color: mutedColor,
              fontSize: 11,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      );
    } else if (adjustments.isEmpty) {
      body = Text(
        'No stock adjustment recorded for this purchase item.',
        style: TextStyle(color: mutedColor, fontSize: 11),
      );
    } else {
      body = Column(
        children:
            adjustments
                .map(
                  (entry) =>
                      _buildAdjustmentRow(entry: entry, formatter: formatter),
                )
                .toList(),
      );
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: dividerColor.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.tune_rounded,
                size: 15,
                color: Color(0xFFEF4444),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  'Stock Adjustments From This Purchase',
                  style: TextStyle(
                    color: textColor,
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              Text(
                'Adjusted ${_formatQty(adjustedQty)}',
                style: const TextStyle(
                  color: Color(0xFFEF4444),
                  fontSize: 10,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          body,
        ],
      ),
    );
  }

  Widget _buildAdjustmentRow({
    required Map<String, dynamic> entry,
    required NumberFormat formatter,
  }) {
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final isReduce = entry['type'] == 'adjustment_reduce';
    final color = isReduce ? const Color(0xFFEF4444) : const Color(0xFF10B981);
    final label = isReduce ? 'Stock Reduced' : 'Stock Added';
    final note = entry['note']?.toString() ?? '';
    final branch = entry['branch']?.toString() ?? '';
    final creator = entry['creator']?.toString() ?? '';
    final meta = [
      _formatAdjustmentDate(entry),
      if (branch.isNotEmpty) branch,
      if (creator.isNotEmpty) creator,
    ].join(' • ');

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8),
      decoration: BoxDecoration(
        border: Border(
          bottom: BorderSide(color: dividerColor.withValues(alpha: 0.14)),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 28,
            height: 28,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(
              isReduce ? Icons.remove_rounded : Icons.add_rounded,
              color: color,
              size: 16,
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    color: textColor,
                    fontSize: 11,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                if (note.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    note,
                    style: TextStyle(color: mutedColor, fontSize: 10),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
                const SizedBox(height: 2),
                Text(
                  meta,
                  style: TextStyle(color: mutedColor, fontSize: 10),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                '${isReduce ? '-' : '+'}${_formatQty(entry['quantity'])}',
                style: TextStyle(
                  color: color,
                  fontSize: 12,
                  fontWeight: FontWeight.w900,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                'Cost $_currency ${formatter.format(entry['value'] ?? 0)}',
                style: TextStyle(color: mutedColor, fontSize: 10),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ignore: unused_element
  Widget _buildProductProfitSummary({
    required double revenue,
    required double cost,
    required double adjustmentLoss,
    required double profit,
    required NumberFormat formatter,
  }) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final compact = constraints.maxWidth < 640;
        final tileWidth =
            compact ? constraints.maxWidth : (constraints.maxWidth - 24) / 4;

        return Wrap(
          spacing: 8,
          runSpacing: 8,
          children: [
            _buildProductMoneyTile(
              width: tileWidth,
              label: 'Revenue',
              value: '$_currency ${formatter.format(revenue)}',
              color: const Color(0xFF0EA5E9),
            ),
            _buildProductMoneyTile(
              width: tileWidth,
              label: 'Cost',
              value: '$_currency ${formatter.format(cost)}',
              color: const Color(0xFFF59E0B),
            ),
            _buildProductMoneyTile(
              width: tileWidth,
              label: 'Stock Loss',
              value: '$_currency ${formatter.format(adjustmentLoss)}',
              color: const Color(0xFFEF4444),
            ),
            _buildProductMoneyTile(
              width: tileWidth,
              label: 'Net Profit',
              value: '$_currency ${formatter.format(profit)}',
              color:
                  profit >= 0
                      ? const Color(0xFF10B981)
                      : const Color(0xFFEF4444),
            ),
          ],
        );
      },
    );
  }

  Widget _buildProductMoneyTile({
    required double width,
    required String label,
    required String value,
    required Color color,
  }) {
    return SizedBox(
      width: width,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: color.withValues(alpha: 0.12)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              label,
              style: TextStyle(
                color: ThemeHelper.textMuted(context),
                fontSize: 10,
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(width: 8),
            Flexible(
              child: Text(
                value,
                textAlign: TextAlign.end,
                style: TextStyle(
                  color: color,
                  fontSize: 11,
                  fontWeight: FontWeight.w900,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDesktopPurchaseSalesTable(
    List<Map<String, dynamic>> sales,
    NumberFormat formatter,
  ) {
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return Column(
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          decoration: BoxDecoration(
            color: ThemeHelper.cardColor(context),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Row(
            children: [
              _buildHistoryHeaderCell('Date', flex: 2),
              _buildHistoryHeaderCell('Sale', flex: 3),
              _buildHistoryHeaderCell('Customer', flex: 3),
              _buildHistoryHeaderCell('Qty', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Buying Price', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Selling Price', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Profit', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Total', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Status', flex: 2, alignEnd: true),
            ],
          ),
        ),
        ...sales.map((entry) {
          final isEstimated = entry['isEstimatedBatchMatch'] == true;
          return Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
            decoration: BoxDecoration(
              border: Border(
                bottom: BorderSide(color: dividerColor.withValues(alpha: 0.15)),
              ),
            ),
            child: Row(
              children: [
                _buildHistoryValueCell(_formatSaleDate(entry), flex: 2),
                _buildHistoryValueCell(
                  _saleInvoiceLabel(entry),
                  flex: 3,
                  highlight: !isEstimated,
                ),
                _buildHistoryValueCell(
                  entry['customer']?.toString() ?? 'Cash Sale',
                  flex: 3,
                  muted: true,
                ),
                _buildHistoryValueCell(
                  _formatQty(entry['quantity']),
                  flex: 2,
                  alignEnd: true,
                ),
                _buildHistoryValueCell(
                  '$_currency ${formatter.format(entry['buyPrice'] ?? 0)}',
                  flex: 2,
                  alignEnd: true,
                  muted: true,
                ),
                _buildHistoryValueCell(
                  '$_currency ${formatter.format(entry['price'] ?? 0)}',
                  flex: 2,
                  alignEnd: true,
                ),
                _buildHistoryValueCell(
                  '$_currency ${formatter.format(entry['grossProfit'] ?? 0)}',
                  flex: 2,
                  alignEnd: true,
                ),
                _buildHistoryValueCell(
                  '$_currency ${formatter.format(entry['total'] ?? 0)}',
                  flex: 2,
                  alignEnd: true,
                ),
                _buildHistoryValueCell(
                  _formatSaleStatus(entry['paymentStatus']),
                  flex: 2,
                  alignEnd: true,
                  muted: true,
                ),
              ],
            ),
          );
        }),
        Padding(
          padding: const EdgeInsets.only(top: 8),
          child: Text(
            'Exact purchase-batch sales are shown first. When the API has no batch ID, matching product/date sales are capped to the sold quantity.',
            style: TextStyle(color: mutedColor, fontSize: 10),
          ),
        ),
      ],
    );
  }

  Widget _buildMobilePurchaseSaleRow(
    Map<String, dynamic> entry,
    NumberFormat formatter,
  ) {
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final isEstimated = entry['isEstimatedBatchMatch'] == true;

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8),
      decoration: BoxDecoration(
        border: Border(
          bottom: BorderSide(color: dividerColor.withValues(alpha: 0.15)),
        ),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _saleInvoiceLabel(entry),
                  style: TextStyle(
                    color: isEstimated ? textColor : const Color(0xFF0EA5E9),
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  '${_formatSaleDate(entry)} • ${entry['customer'] ?? 'Cash Sale'}',
                  style: TextStyle(color: mutedColor, fontSize: 10),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  'Buy $_currency ${formatter.format(entry['buyPrice'] ?? 0)} • Sell $_currency ${formatter.format(entry['price'] ?? 0)}',
                  style: TextStyle(color: mutedColor, fontSize: 10),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                'Qty ${_formatQty(entry['quantity'])}',
                style: TextStyle(
                  color: textColor,
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                _formatSaleStatus(entry['paymentStatus']),
                style: TextStyle(color: mutedColor, fontSize: 10),
              ),
              const SizedBox(height: 2),
              Text(
                'Profit $_currency ${formatter.format(entry['grossProfit'] ?? 0)}',
                style: const TextStyle(
                  color: Color(0xFF10B981),
                  fontSize: 10,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
          const SizedBox(width: 12),
          Text(
            '$_currency ${formatter.format(entry['total'] ?? 0)}',
            style: const TextStyle(
              color: Color(0xFF10B981),
              fontSize: 11,
              fontWeight: FontWeight.w900,
            ),
          ),
        ],
      ),
    );
  }

  // ignore: unused_element
  Widget _buildProductPurchaseHistory({
    required dynamic item,
    required bool useLargeScreenLayout,
    required NumberFormat formatter,
  }) {
    final key = _historyKeyForItem(item);
    final history = _purchaseHistoryByProduct[key] ?? const [];
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final bgColor = ThemeHelper.bgColor(context);

    Widget body;
    if (_isLoadingPurchaseHistory && history.isEmpty) {
      body = Row(
        children: [
          const SizedBox(
            width: 14,
            height: 14,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 8),
          Text(
            'Loading purchase history...',
            style: TextStyle(
              color: mutedColor,
              fontSize: 11,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      );
    } else if (history.isEmpty) {
      body = Text(
        'No previous purchasing history found for this product.',
        style: TextStyle(color: mutedColor, fontSize: 11),
      );
    } else if (useLargeScreenLayout) {
      body = _buildDesktopPurchaseHistoryTable(history, formatter);
    } else {
      body = Column(
        children:
            history
                .map(
                  (entry) => _buildMobilePurchaseHistoryRow(entry, formatter),
                )
                .toList(),
      );
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: dividerColor.withValues(alpha: 0.25)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.history_rounded,
                size: 15,
                color: Color(0xFF0EA5E9),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  'Product Purchasing History',
                  style: TextStyle(
                    color: textColor,
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
              if (history.length > 1)
                Text(
                  '${history.length} recent',
                  style: TextStyle(
                    color: mutedColor,
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          body,
        ],
      ),
    );
  }

  Widget _buildDesktopPurchaseHistoryTable(
    List<Map<String, dynamic>> history,
    NumberFormat formatter,
  ) {
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return Column(
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
          decoration: BoxDecoration(
            color: ThemeHelper.cardColor(context),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Row(
            children: [
              _buildHistoryHeaderCell('Date', flex: 2),
              _buildHistoryHeaderCell('Purchase', flex: 3),
              _buildHistoryHeaderCell('Supplier', flex: 3),
              _buildHistoryHeaderCell('Qty', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Unit Cost', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Remaining', flex: 2, alignEnd: true),
              _buildHistoryHeaderCell('Total', flex: 2, alignEnd: true),
            ],
          ),
        ),
        ...history.map((entry) {
          final isCurrent = entry['isCurrent'] == true;
          return Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
            decoration: BoxDecoration(
              border: Border(
                bottom: BorderSide(color: dividerColor.withValues(alpha: 0.15)),
              ),
            ),
            child: Row(
              children: [
                _buildHistoryValueCell(_formatHistoryDate(entry), flex: 2),
                _buildHistoryValueCell(
                  _historyPurchaseLabel(entry),
                  flex: 3,
                  highlight: isCurrent,
                ),
                _buildHistoryValueCell(
                  entry['supplier']?.toString() ?? 'Walk-in',
                  flex: 3,
                  muted: true,
                ),
                _buildHistoryValueCell(
                  _formatQty(entry['quantity']),
                  flex: 2,
                  alignEnd: true,
                ),
                _buildHistoryValueCell(
                  '$_currency ${formatter.format(entry['price'] ?? 0)}',
                  flex: 2,
                  alignEnd: true,
                ),
                _buildHistoryValueCell(
                  _formatQty(entry['remaining']),
                  flex: 2,
                  alignEnd: true,
                  muted: true,
                ),
                _buildHistoryValueCell(
                  '$_currency ${formatter.format(entry['total'] ?? 0)}',
                  flex: 2,
                  alignEnd: true,
                ),
              ],
            ),
          );
        }),
        if (history.length == 8)
          Padding(
            padding: const EdgeInsets.only(top: 8),
            child: Text(
              'Showing the latest 8 matching purchase records.',
              style: TextStyle(color: mutedColor, fontSize: 10),
            ),
          ),
      ],
    );
  }

  Widget _buildMobilePurchaseHistoryRow(
    Map<String, dynamic> entry,
    NumberFormat formatter,
  ) {
    final textColor = ThemeHelper.textColor(context);
    final mutedColor = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final isCurrent = entry['isCurrent'] == true;

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8),
      decoration: BoxDecoration(
        border: Border(
          bottom: BorderSide(color: dividerColor.withValues(alpha: 0.15)),
        ),
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _historyPurchaseLabel(entry),
                  style: TextStyle(
                    color: isCurrent ? const Color(0xFF0EA5E9) : textColor,
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  '${_formatHistoryDate(entry)} • ${entry['supplier'] ?? 'Walk-in'}',
                  style: TextStyle(color: mutedColor, fontSize: 10),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Text(
                'Qty ${_formatQty(entry['quantity'])}',
                style: TextStyle(
                  color: textColor,
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                'Left ${_formatQty(entry['remaining'])}',
                style: TextStyle(color: mutedColor, fontSize: 10),
              ),
            ],
          ),
          const SizedBox(width: 12),
          Text(
            '$_currency ${formatter.format(entry['total'] ?? 0)}',
            style: const TextStyle(
              color: Color(0xFF10B981),
              fontSize: 11,
              fontWeight: FontWeight.w900,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildHistoryHeaderCell(
    String label, {
    required int flex,
    bool alignEnd = false,
  }) {
    return Expanded(
      flex: flex,
      child: Text(
        label,
        textAlign: alignEnd ? TextAlign.end : TextAlign.start,
        style: TextStyle(
          color: ThemeHelper.textMuted(context),
          fontSize: 10,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  Widget _buildHistoryValueCell(
    String value, {
    required int flex,
    bool alignEnd = false,
    bool muted = false,
    bool highlight = false,
  }) {
    return Expanded(
      flex: flex,
      child: Text(
        value,
        textAlign: alignEnd ? TextAlign.end : TextAlign.start,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          color:
              highlight
                  ? const Color(0xFF0EA5E9)
                  : muted
                  ? ThemeHelper.textMuted(context)
                  : ThemeHelper.textColor(context),
          fontSize: 11,
          fontWeight: highlight ? FontWeight.w800 : FontWeight.w600,
        ),
      ),
    );
  }

  String _historyPurchaseLabel(Map<String, dynamic> entry) {
    final purchaseNo = entry['purchaseNo']?.toString() ?? 'N/A';
    return entry['isCurrent'] == true ? '$purchaseNo • Current' : purchaseNo;
  }

  String _saleInvoiceLabel(Map<String, dynamic> entry) {
    final saleNo = entry['saleNo']?.toString() ?? 'N/A';
    return entry['isEstimatedBatchMatch'] == true
        ? '$saleNo • Matched'
        : saleNo;
  }

  String _formatHistoryDate(Map<String, dynamic> entry) {
    final date = entry['date'] as DateTime?;
    if (date == null) return 'Unknown';
    return DateFormat('MMM dd, yyyy').format(date);
  }

  String _formatSaleDate(Map<String, dynamic> entry) {
    final date = entry['date'] as DateTime?;
    if (date == null) return 'Unknown';
    return DateFormat('MMM dd, yyyy').format(date);
  }

  String _formatAdjustmentDate(Map<String, dynamic> entry) {
    final date = entry['date'] as DateTime?;
    if (date == null) return 'Unknown';
    return DateFormat('MMM dd, yyyy • hh:mm a').format(date);
  }

  String _formatSaleStatus(dynamic status) {
    final value = status?.toString().trim();
    if (value == null || value.isEmpty) return 'N/A';
    return value[0].toUpperCase() + value.substring(1).toLowerCase();
  }

  String _formatQty(dynamic value) {
    final qty = double.tryParse(value?.toString() ?? '') ?? 0.0;
    if (qty == qty.roundToDouble()) return qty.toInt().toString();
    return NumberFormat('#,##0.##').format(qty);
  }

  Widget _buildInfoCol(
    IconData icon,
    String label,
    String value,
    Color textColor,
    BuildContext context,
  ) {
    return Expanded(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: AppColors.primaryBlue.withValues(alpha: 0.1),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, size: 16, color: AppColors.primaryBlue),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    color: ThemeHelper.textMuted(context),
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  value,
                  style: TextStyle(
                    color: textColor,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ignore: unused_element
  Widget _buildItemStockBadge(
    String label,
    String value,
    Color color,
    BuildContext context,
  ) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            '$label: ',
            style: TextStyle(
              color: ThemeHelper.textMuted(context),
              fontSize: 11,
              fontWeight: FontWeight.w500,
            ),
          ),
          Text(
            value,
            style: TextStyle(
              color: color,
              fontSize: 11,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }
}

class _PurchaseProfitReport {
  final double purchasedQty;
  final double soldQty;
  final double adjustedQty;
  final double correctionQty;
  final double lossAdjustedQty;
  final double remainingQty;
  final double purchaseCost;
  final double soldCost;
  final double adjustmentLoss;
  final double remainingCost;
  final double salesRevenue;
  final double realizedProfit;
  final List<_ProductProfitPoint> products;
  final bool hasSalesDetails;

  const _PurchaseProfitReport({
    required this.purchasedQty,
    required this.soldQty,
    required this.adjustedQty,
    required this.correctionQty,
    required this.lossAdjustedQty,
    required this.remainingQty,
    required this.purchaseCost,
    required this.soldCost,
    required this.adjustmentLoss,
    required this.remainingCost,
    required this.salesRevenue,
    required this.realizedProfit,
    required this.products,
    required this.hasSalesDetails,
  });
}

class _ProductProfitPoint {
  final String name;
  final double purchasedQty;
  final double soldQty;
  final double adjustedQty;
  final double correctionQty;
  final double lossAdjustedQty;
  final double revenue;
  final double cost;
  final double adjustmentLoss;
  final double profit;

  const _ProductProfitPoint({
    required this.name,
    required this.purchasedQty,
    required this.soldQty,
    required this.adjustedQty,
    required this.correctionQty,
    required this.lossAdjustedQty,
    required this.revenue,
    required this.cost,
    required this.adjustmentLoss,
    required this.profit,
  });
}

class _ReportMetricData {
  final String label;
  final String value;
  final String helper;
  final IconData icon;
  final Color color;

  const _ReportMetricData({
    required this.label,
    required this.value,
    required this.helper,
    required this.icon,
    required this.color,
  });
}

class _PurchaseProfitChartPainter extends CustomPainter {
  final List<_ProductProfitPoint> points;
  final Color textColor;
  final Color mutedColor;
  final Color dividerColor;

  const _PurchaseProfitChartPainter({
    required this.points,
    required this.textColor,
    required this.mutedColor,
    required this.dividerColor,
  });

  @override
  void paint(Canvas canvas, Size size) {
    if (points.isEmpty || size.width <= 0 || size.height <= 0) return;

    final labelStyle = TextStyle(
      color: mutedColor,
      fontSize: 9,
      fontWeight: FontWeight.w700,
    );
    final valueStyle = TextStyle(
      color: textColor,
      fontSize: 9,
      fontWeight: FontWeight.w800,
    );
    final axisPaint =
        Paint()
          ..color = dividerColor.withValues(alpha: 0.45)
          ..strokeWidth = 1;
    final revenuePaint =
        Paint()
          ..color = const Color(0xFF0EA5E9)
          ..style = PaintingStyle.fill;
    final costPaint =
        Paint()
          ..color = const Color(0xFFF59E0B)
          ..style = PaintingStyle.fill;
    final profitPaint =
        Paint()
          ..color = const Color(0xFF10B981)
          ..style = PaintingStyle.fill;
    final lossPaint =
        Paint()
          ..color = const Color(0xFFEF4444)
          ..style = PaintingStyle.fill;

    const labelWidth = 92.0;
    const valueWidth = 54.0;
    final chartLeft = labelWidth;
    final chartRight = size.width - valueWidth;
    final chartWidth = (chartRight - chartLeft).clamp(40.0, size.width);
    final rowHeight = size.height / points.length;
    final maxValue = points.fold<double>(0.0, (max, point) {
      final pointMax = [
        point.revenue.abs(),
        point.cost.abs(),
        point.profit.abs(),
      ].reduce((a, b) => a > b ? a : b);
      return pointMax > max ? pointMax : max;
    });
    final scale = maxValue <= 0 ? 0.0 : chartWidth / maxValue;

    canvas.drawLine(
      Offset(chartLeft, 0),
      Offset(chartLeft, size.height),
      axisPaint,
    );

    for (var i = 0; i < points.length; i++) {
      final point = points[i];
      final top = i * rowHeight;
      final centerY = top + rowHeight / 2;
      final name =
          point.name.length > 15
              ? '${point.name.substring(0, 14)}...'
              : point.name;

      _paintText(
        canvas,
        name,
        Offset(0, centerY - 6),
        labelStyle,
        maxWidth: labelWidth - 8,
      );

      final barHeight = (rowHeight * 0.17).clamp(5.0, 8.0);
      final revenueWidth = point.revenue * scale;
      final costWidth = point.cost * scale;
      final profitWidth = point.profit.abs() * scale;

      _paintBar(
        canvas,
        Rect.fromLTWH(
          chartLeft,
          centerY - barHeight - 2,
          revenueWidth,
          barHeight,
        ),
        revenuePaint,
      );
      _paintBar(
        canvas,
        Rect.fromLTWH(chartLeft, centerY + 2, costWidth, barHeight),
        costPaint,
      );
      _paintBar(
        canvas,
        Rect.fromLTWH(
          chartLeft,
          centerY + barHeight + 6,
          profitWidth,
          barHeight,
        ),
        point.profit >= 0 ? profitPaint : lossPaint,
      );

      _paintText(
        canvas,
        _compactMoney(point.profit),
        Offset(chartRight + 8, centerY - 6),
        valueStyle.copyWith(
          color:
              point.profit >= 0
                  ? const Color(0xFF10B981)
                  : const Color(0xFFEF4444),
        ),
        maxWidth: valueWidth - 8,
      );

      if (i < points.length - 1) {
        canvas.drawLine(
          Offset(0, top + rowHeight),
          Offset(size.width, top + rowHeight),
          axisPaint..color = dividerColor.withValues(alpha: 0.16),
        );
      }
    }
  }

  void _paintBar(Canvas canvas, Rect rect, Paint paint) {
    if (rect.width <= 0) return;
    canvas.drawRRect(
      RRect.fromRectAndRadius(rect, const Radius.circular(999)),
      paint,
    );
  }

  void _paintText(
    Canvas canvas,
    String text,
    Offset offset,
    TextStyle style, {
    required double maxWidth,
  }) {
    final painter = TextPainter(
      text: TextSpan(text: text, style: style),
      maxLines: 1,
      ellipsis: '...',
      textDirection: ui.TextDirection.ltr,
    )..layout(maxWidth: maxWidth);
    painter.paint(canvas, offset);
  }

  String _compactMoney(double value) {
    final abs = value.abs();
    final sign = value < 0 ? '-' : '';
    if (abs >= 1000000000) {
      return '$sign${(abs / 1000000000).toStringAsFixed(1)}B';
    }
    if (abs >= 1000000) return '$sign${(abs / 1000000).toStringAsFixed(1)}M';
    if (abs >= 1000) return '$sign${(abs / 1000).toStringAsFixed(1)}K';
    return '$sign${abs.toStringAsFixed(0)}';
  }

  @override
  bool shouldRepaint(covariant _PurchaseProfitChartPainter oldDelegate) {
    return oldDelegate.points != points ||
        oldDelegate.textColor != textColor ||
        oldDelegate.mutedColor != mutedColor ||
        oldDelegate.dividerColor != dividerColor;
  }
}
