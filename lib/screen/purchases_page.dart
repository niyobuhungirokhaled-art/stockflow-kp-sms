import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../models/business_owner.dart';
import '../services/apiservice.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../utils/purchase_serials.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/batch_price_dialog.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'add_purchase_page.dart';
import 'dashboard_page.dart';
import 'new_purchase_order_page.dart';
import 'purchase_details_page.dart';
import '../widgets/report_bottom_nav_bar.dart';

class PurchasesPage extends StatefulWidget {
  const PurchasesPage({super.key});

  @override
  State<PurchasesPage> createState() => _PurchasesPageState();
}

class _PurchasesPageState extends State<PurchasesPage> {
  bool _isLoading = false;
  List<Map<String, dynamic>> _allPurchases = [];
  List<Map<String, dynamic>> _filteredPurchases = [];
  Map<String, dynamic> _supplierDebtTotals = {
    'total_due': 0.0,
    'suppliers_count': 0,
    'purchases_count': 0,
    'overdue_count': 0,
  };
  List<Map<String, dynamic>> _supplierDebts = [];
  bool _showSupplierDebts = false;
  String _currency = 'TZS';
  String _searchQuery = '';
  String _selectedDateRange = 'All Time';
  String _selectedStockFilter = 'all';
  String _paymentFilter = 'all';
  bool _showFilters = false;
  bool get _hasActiveFilters =>
      _paymentFilter != 'all' ||
      _selectedStockFilter != 'all' ||
      _selectedDateRange != 'All Time';
  String? _loadError;
  int _page = 1;
  int _lastPage = 1;
  final _searchController = TextEditingController();
  DateTime? _customStartDate;
  DateTime? _customEndDate;
  BusinessOwner? _owner;
  String _ownerName = '';
  String _businessType = 'both';
  bool _isEnterpriseFinance = false;
  bool? _serverCanPaySupplier;

  @override
  void initState() {
    super.initState();
    ApiService.permissionsNotifier.addListener(_onPermissionsChanged);
    _loadSidebarContext();
    _fetchPurchases();
  }

  @override
  void dispose() {
    ApiService.permissionsNotifier.removeListener(_onPermissionsChanged);
    _searchController.dispose();
    super.dispose();
  }

  void _onPermissionsChanged() async {
    final prefs = await SharedPreferences.getInstance();
    final owner = await DatabaseHelper().getOwner();
    if (!mounted) return;
    setState(() {
      _owner = owner;
      _isEnterpriseFinance = prefs.getBool('is_enterprise_finance') ?? false;
      _serverCanPaySupplier = null;
    });
  }

  Future<void> _loadSidebarContext() async {
    final prefs = await SharedPreferences.getInstance();
    final owner = await DatabaseHelper().getOwner();
    if (!mounted) return;

    setState(() {
      _owner = owner;
      _isEnterpriseFinance = prefs.getBool('is_enterprise_finance') ?? false;
      _ownerName = owner?.name ?? '';
      _businessType = owner?.businessType ?? 'both';
      if (owner != null && owner.currency.isNotEmpty) {
        _currency = owner.currency;
      }
    });

    final freshOwner = await ApiService.refreshCurrentUserPermissions();
    if (freshOwner != null && mounted) {
      setState(() {
        _owner = freshOwner;
        _isEnterpriseFinance = prefs.getBool('is_enterprise_finance') ?? false;
      });
    }
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  bool get _canPaySupplier {
    if (_serverCanPaySupplier != null) return _serverCanPaySupplier!;
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    if (_isEnterpriseFinance) {
      return _hasPermission('manage_supplier_payments');
    }
    return _hasPermission('manage_purchases') ||
        _hasPermission('manage_supplier_payments');
  }

  Future<void> _fetchPurchases({bool loadMore = false}) async {
    if (_isLoading) return;
    final page = loadMore ? _page + 1 : 1;
    if (mounted) {
      setState(() {
        _isLoading = true;
        _loadError = null;
      });
    }

    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      final res = await ProductApiService.fetchPurchasesFromBackend(
        branchId: branchId,
        page: page,
      );
      if (!mounted) return;
      if (!res.isSuccess || res.data == null) {
        setState(() => _loadError = res.message ?? 'Could not load purchases.');
        return;
      }
      List<dynamic> purchaseList = [];

      if (res.isSuccess && res.data != null) {
        final dynamic data = res.data!['data'];
        if (data is List) {
          purchaseList = data;
        } else if (data is Map && data['data'] is List) {
          purchaseList = data['data'];
        }
      }

      List<Map<String, dynamic>> pList = [];

      for (var purchase in purchaseList) {
        final createdAtStr = purchase['created_at']?.toString() ?? '';
        final purchaseDateStr = purchase['purchase_date']?.toString() ?? '';
        final dateToParse =
            purchaseDateStr.isNotEmpty ? purchaseDateStr : createdAtStr;

        DateTime? pDate;
        if (dateToParse.isNotEmpty) {
          try {
            pDate = ThemeHelper.parseDateSafely(dateToParse);
          } catch (_) {}
        }
        pDate ??= DateTime.now();

        final rawSupplierName =
            purchase['supplier'] != null
                ? (purchase['supplier']['name']?.toString())
                : (purchase['supplier_name']?.toString());
        final supplierName =
            (rawSupplierName == null || rawSupplierName.trim().isEmpty)
                ? 'Walk-in'
                : rawSupplierName;

        final totalVal =
            double.tryParse(purchase['total']?.toString() ?? '') ?? 0.0;
        final paidVal =
            double.tryParse(purchase['paid_amount']?.toString() ?? '') ?? 0.0;
        final rawDueVal =
            double.tryParse(purchase['due_amount']?.toString() ?? '') ??
            (totalVal - paidVal).clamp(0.0, double.infinity);
        final effectiveDueVal =
            (totalVal > 0 && paidVal >= totalVal)
                ? 0.0
                : rawDueVal.clamp(0.0, totalVal > 0 ? totalVal : double.infinity);
        final effectiveStatus =
            (totalVal > 0 && (paidVal >= totalVal || effectiveDueVal <= 0))
                ? 'paid'
                : (purchase['payment_status'] ?? purchase['status'] ?? 'due')
                    .toString();

        final normalizedPurchase = Map<String, dynamic>.from(purchase as Map);
        normalizedPurchase['due_amount'] = effectiveDueVal;
        normalizedPurchase['payment_status'] = effectiveStatus;
        normalizedPurchase['status'] = effectiveStatus;

        pList.add({
          'id': purchase['id'],
          'purchase_no': purchase['purchase_no'] ?? 'N/A',
          'title': 'Purchase #${purchase['purchase_no'] ?? purchase['id']}',
          'subtitle': supplierName,
          'amount': totalVal,
          'date': pDate,
          'status': effectiveStatus,
          'store_status': purchase['store_status'] ?? 'active',
          'raw_purchase': normalizedPurchase,
        });
      }

      pList.sort(
        (a, b) => (b['date'] as DateTime).compareTo(a['date'] as DateTime),
      );

      final summary = res.data!['summary'];
      final remoteEnterprise =
          res.data!['is_enterprise_finance'] ??
          (summary is Map ? summary['is_enterprise_finance'] : null);
      final remoteCanPay =
          res.data!['can_pay_supplier'] ??
          (summary is Map ? summary['can_pay_supplier'] : null);
      if (remoteEnterprise is bool) {
        final prefs = await SharedPreferences.getInstance();
        await prefs.setBool('is_enterprise_finance', remoteEnterprise);
      }
      Map<String, dynamic>? remoteDebtTotals;
      List<Map<String, dynamic>>? remoteSupplierDebts;
      if (summary is Map) {
        if (summary['supplier_debt_totals'] is Map) {
          remoteDebtTotals = Map<String, dynamic>.from(
            summary['supplier_debt_totals'] as Map,
          );
        }
        if (summary['supplier_debts'] is List) {
          remoteSupplierDebts =
              (summary['supplier_debts'] as List)
                  .whereType<Map>()
                  .map((e) => Map<String, dynamic>.from(e))
                  .toList();
        }
      }

      if (mounted) {
        setState(() {
          if (remoteEnterprise is bool) {
            _isEnterpriseFinance = remoteEnterprise;
          }
          if (remoteCanPay is bool) {
            _serverCanPaySupplier = remoteCanPay;
          }
          final pagination = res.data!['data'];
          _page = page;
          _lastPage =
              pagination is Map
                  ? (pagination['last_page'] as num?)?.toInt() ?? page
                  : page;
          _allPurchases = loadMore ? [..._allPurchases, ...pList] : pList;
          if (remoteDebtTotals != null && remoteSupplierDebts != null) {
            _supplierDebtTotals = remoteDebtTotals;
            _supplierDebts = remoteSupplierDebts;
          } else {
            _recomputeLocalSupplierDebts();
          }
          _filterPurchases();
        });
      }
    } catch (e) {
      debugPrint('Error fetching purchases: $e');
      if (mounted) {
        setState(
          () => _loadError = 'Could not load purchases. Please try again.',
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _recomputeLocalSupplierDebts() {
    final Map<String, Map<String, dynamic>> grouped = {};
    final today = DateTime(
      DateTime.now().year,
      DateTime.now().month,
      DateTime.now().day,
    );

    for (final p in _allPurchases) {
      if (p['store_status'] == 'draft') continue;
      final raw = p['raw_purchase'] as Map? ?? {};
      final total =
          double.tryParse(
            raw['total']?.toString() ?? p['amount']?.toString() ?? '',
          ) ??
          0.0;
      final paid = double.tryParse(raw['paid_amount']?.toString() ?? '') ?? 0.0;
      final due =
          double.tryParse(raw['due_amount']?.toString() ?? '') ??
          (total - paid).clamp(0.0, double.infinity);
      if (due <= 0) continue;

      final supplierId =
          raw['supplier_id']?.toString() ??
          raw['supplier']?['id']?.toString() ??
          'walkin';
      final supplierName = p['subtitle']?.toString() ?? 'Walk-in / Unassigned';
      final supplierPhone = raw['supplier']?['phone']?.toString();
      final dueDateStr = raw['due_date']?.toString();
      DateTime? dueDate;
      if (dueDateStr != null && dueDateStr.isNotEmpty) {
        try {
          dueDate = ThemeHelper.parseDateSafely(dueDateStr);
        } catch (_) {}
      }
      final isOverdue = dueDate != null && dueDate.isBefore(today);

      final entry = grouped.putIfAbsent(
        supplierId,
        () => {
          'supplier_id': raw['supplier_id'] ?? raw['supplier']?['id'],
          'supplier_name': supplierName,
          'supplier_phone': supplierPhone,
          'purchases_count': 0,
          'total_purchases': 0.0,
          'total_paid': 0.0,
          'total_due': 0.0,
          'oldest_due_date': dueDateStr,
          'overdue_count': 0,
          'next_due_purchase_id': p['id'],
          'next_due_purchase_no': p['purchase_no'],
        },
      );

      entry['purchases_count'] = (entry['purchases_count'] as int) + 1;
      entry['total_purchases'] = (entry['total_purchases'] as double) + total;
      entry['total_paid'] = (entry['total_paid'] as double) + paid;
      entry['total_due'] = (entry['total_due'] as double) + due;
      if (isOverdue) {
        entry['overdue_count'] = (entry['overdue_count'] as int) + 1;
      }
    }

    final list =
        grouped.values.toList()..sort(
          (a, b) =>
              (b['total_due'] as num).compareTo(a['total_due'] as num),
        );

    _supplierDebts = list;
    _supplierDebtTotals = {
      'total_due': list.fold<double>(
        0.0,
        (sum, e) => sum + ((e['total_due'] as num?)?.toDouble() ?? 0.0),
      ),
      'suppliers_count': list.length,
      'purchases_count': list.fold<int>(
        0,
        (sum, e) => sum + ((e['purchases_count'] as num?)?.toInt() ?? 0),
      ),
      'overdue_count': list.fold<int>(
        0,
        (sum, e) => sum + ((e['overdue_count'] as num?)?.toInt() ?? 0),
      ),
    };
  }

  void _filterPurchases() {
    List<Map<String, dynamic>> temp = List.from(_allPurchases);

    temp =
        temp.where((p) {
          final stockStatus = _purchaseBatchStockStatus(p);
          if (_selectedStockFilter == 'all') return true;
          if (_selectedStockFilter == 'available') {
            return stockStatus != 'sold_out';
          }
          if (_selectedStockFilter == 'sold_out') {
            return stockStatus == 'sold_out';
          }
          if (_selectedStockFilter == 'partial') {
            return stockStatus == 'partial_stock' || stockStatus == 'partial';
          }
          if (_selectedStockFilter == 'in_stock') {
            return stockStatus == 'in_stock';
          }
          return true;
        }).toList();

    if (_paymentFilter != 'all') {
      temp =
          temp
              .where(
                (p) {
                  if (_paymentFilter == 'draft') {
                    return p['store_status'] == 'draft';
                  }
                  if (p['store_status'] == 'draft') return false;
                  if (_paymentFilter == 'due') {
                    final raw = p['raw_purchase'] as Map? ?? {};
                    final due =
                        double.tryParse(raw['due_amount']?.toString() ?? '') ??
                        0.0;
                    return due > 0 ||
                        p['status'] == 'due' ||
                        p['status'] == 'unpaid' ||
                        p['status'] == 'partial';
                  }
                  return p['status'] == _paymentFilter;
                },
              )
              .toList();
    }

    if (_searchQuery.isNotEmpty) {
      temp =
          temp.where((p) {
            final title = p['title'].toString().toLowerCase();
            final subtitle = p['subtitle'].toString().toLowerCase();
            final query = _searchQuery.toLowerCase();
            if (title.contains(query) || subtitle.contains(query)) return true;

            final items = _extractPurchaseItems(p);
            for (final item in items) {
              if (item is! Map) continue;
              final pName =
                  (item['product']?['name'] ?? item['product_name'] ?? '')
                      .toString()
                      .toLowerCase();
              final pSku =
                  (item['product']?['sku'] ?? item['sku'] ?? '')
                      .toString()
                      .toLowerCase();
              final serialEntries =
                  (item['serial_entries'] ?? '').toString().toLowerCase();
              final serialsList =
                  (item['serials'] is List)
                      ? (item['serials'] as List).join(' ').toLowerCase()
                      : '';
              if (pName.contains(query) ||
                  pSku.contains(query) ||
                  serialEntries.contains(query) ||
                  serialsList.contains(query)) {
                return true;
              }
            }
            return false;
          }).toList();
    }

    final now = DateTime.now();
    if (_selectedDateRange == 'Today') {
      temp =
          temp.where((p) {
            final d = p['date'] as DateTime;
            return d.year == now.year &&
                d.month == now.month &&
                d.day == now.day;
          }).toList();
    } else if (_selectedDateRange == 'Yesterday') {
      final yest = now.subtract(const Duration(days: 1));
      temp =
          temp.where((p) {
            final d = p['date'] as DateTime;
            return d.year == yest.year &&
                d.month == yest.month &&
                d.day == yest.day;
          }).toList();
    } else if (_selectedDateRange == 'This Week') {
      final startOfWeek = now.subtract(Duration(days: now.weekday - 1));
      temp =
          temp.where((p) {
            final d = p['date'] as DateTime;
            return d.isAfter(startOfWeek.subtract(const Duration(days: 1)));
          }).toList();
    } else if (_selectedDateRange == 'This Month') {
      temp =
          temp.where((p) {
            final d = p['date'] as DateTime;
            return d.year == now.year && d.month == now.month;
          }).toList();
    } else if (_selectedDateRange == 'Custom' &&
        _customStartDate != null &&
        _customEndDate != null) {
      temp =
          temp.where((p) {
            final d = p['date'] as DateTime;
            return d.isAfter(
                  _customStartDate!.subtract(const Duration(days: 1)),
                ) &&
                d.isBefore(_customEndDate!.add(const Duration(days: 1)));
          }).toList();
    }

    setState(() {
      _filteredPurchases = temp;
    });
  }

  List<dynamic> _extractPurchaseItems(Map<String, dynamic> purchase) {
    final raw = purchase['raw_purchase'];
    final itemsSource =
        raw != null
            ? (raw['purchase_items'] ?? raw['items'])
            : (purchase['purchase_items'] ?? purchase['items']);
    return itemsSource is List ? itemsSource : const [];
  }

  ({double totalQty, double totalRemaining}) _purchaseStockTotals(
    List<dynamic> items,
  ) {
    double totalQty = 0;
    double totalRemaining = 0;

    for (var item in items) {
      final qty =
          double.tryParse(
            item['quantity']?.toString() ?? item['qty']?.toString() ?? '0',
          ) ??
          0.0;
      final remaining =
          double.tryParse(
            item['remaining_qty']?.toString() ??
                item['remaining']?.toString() ??
                item['balance_qty']?.toString() ??
                item['quantity']?.toString() ??
                item['qty']?.toString() ??
                '0',
          ) ??
          qty;
      totalQty += qty;
      totalRemaining += remaining;
    }

    return (totalQty: totalQty, totalRemaining: totalRemaining);
  }

  String _purchaseBatchStockStatus(Map<String, dynamic> purchase) {
    final raw = purchase['raw_purchase'];
    final rawStatus = raw?['batch_stock_status']?.toString() ?? '';
    if (rawStatus.isNotEmpty) return rawStatus;

    final totals = _purchaseStockTotals(_extractPurchaseItems(purchase));
    if (totals.totalQty <= 0) return 'in_stock';
    if (totals.totalRemaining <= 0) return 'sold_out';
    if (totals.totalRemaining < totals.totalQty) return 'partial_stock';
    return 'in_stock';
  }

  void _showAddPurchaseOptions() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        final l10n = AppLocalizations.of(context)!;
        final cardColor = ThemeHelper.cardColor(context);
        final textColor = ThemeHelper.textColor(context);
        final mutedColor = ThemeHelper.textMuted(context);

        return SafeArea(
          child: Container(
            margin: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: cardColor,
              borderRadius: BorderRadius.circular(24),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.15),
                  blurRadius: 20,
                  offset: const Offset(0, -4),
                ),
              ],
            ),
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: 36,
                  height: 4,
                  decoration: BoxDecoration(
                    color: ThemeHelper.dividerColor(context),
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  'Select Action',
                  style: TextStyle(
                    color: textColor,
                    fontWeight: FontWeight.bold,
                    fontSize: 16,
                  ),
                ),
                const SizedBox(height: 16),

                // Option 1: Add Purchase
                InkWell(
                  onTap: () {
                    Navigator.pop(context);
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const AddPurchasePage(),
                      ),
                    ).then((_) => _fetchPurchases());
                  },
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      color: ThemeHelper.bgColor(context),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: ThemeHelper.dividerColor(
                          context,
                        ).withValues(alpha: 0.3),
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: const Color(
                              0xFF10B981,
                            ).withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(
                            Icons.add_shopping_cart_rounded,
                            color: Color(0xFF10B981),
                            size: 22,
                          ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                l10n.addPurchaseBtn,
                                style: TextStyle(
                                  color: textColor,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 15,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Receive stock into inventory',
                                style: TextStyle(
                                  color: mutedColor,
                                  fontSize: 12,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Icon(
                          Icons.chevron_right_rounded,
                          color: mutedColor,
                          size: 20,
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 10),

                // Option 2: New Purchase Order
                InkWell(
                  onTap: () {
                    Navigator.pop(context);
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const NewPurchaseOrderPage(),
                      ),
                    ).then((_) => _fetchPurchases());
                  },
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      color: ThemeHelper.bgColor(context),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: ThemeHelper.dividerColor(
                          context,
                        ).withValues(alpha: 0.3),
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: const Color(
                              0xFF3B82F6,
                            ).withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(
                            Icons.assignment_add,
                            color: Color(0xFF3B82F6),
                            size: 22,
                          ),
                        ),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'New Purchase Order',
                                style: TextStyle(
                                  color: textColor,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 15,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Order products from a supplier',
                                style: TextStyle(
                                  color: mutedColor,
                                  fontSize: 12,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Icon(
                          Icons.chevron_right_rounded,
                          color: mutedColor,
                          size: 20,
                        ),
                      ],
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

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final screenWidth = MediaQuery.sizeOf(context).width;
    final useLargeScreenLayout = screenWidth >= 800;
    final purchasesContent = _buildPurchasesContent(
      cardColor: cardColor,
      textColor: textColor,
      useLargeScreenLayout: useLargeScreenLayout,
    );

    return Scaffold(
      backgroundColor: bgColor,
      appBar:
          useLargeScreenLayout
              ? null
              : AppBar(
                backgroundColor: cardColor,
                elevation: 1,
                title: Text(
                  l10n.purchasesPageTitle,
                  style: TextStyle(
                    color: textColor,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                iconTheme: IconThemeData(color: textColor),
              ),
      floatingActionButton: null,
      body:
          useLargeScreenLayout
              ? Row(
                children: [
                  _buildDesktopSidebar(),
                  Expanded(
                    child: SafeArea(
                      bottom: false,
                      child: Column(
                        children: [
                          _buildDesktopHeader(l10n, cardColor, textColor),
                          Expanded(child: purchasesContent),
                        ],
                      ),
                    ),
                  ),
                ],
              )
              : purchasesContent,
      bottomNavigationBar:
          useLargeScreenLayout
              ? null
              : const ReportBottomNavBar(activeIndex: 2),
    );
  }

  Widget _buildPurchasesContent({
    required Color cardColor,
    required Color textColor,
    required bool useLargeScreenLayout,
  }) => Align(
    alignment: Alignment.topCenter,
    child: ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: 1100),
      child: RefreshIndicator(
        onRefresh: _fetchPurchases,
        color: const Color(0xFF1264F4),
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          slivers: [
            SliverPadding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
              sliver: SliverToBoxAdapter(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Purchases',
                                style: TextStyle(
                                  fontSize: 20,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Stock remain, buying price & supplier records',
                                style: TextStyle(
                                  color: ThemeHelper.textMuted(context),
                                  fontSize: 12,
                                ),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          onPressed:
                              _isLoading ? null : () => _fetchPurchases(),
                          icon: const Icon(Icons.refresh_rounded),
                          tooltip: 'Refresh purchases',
                        ),
                        const SizedBox(width: 4),
                        FilledButton.icon(
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF1264F4),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 14,
                              vertical: 10,
                            ),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                          ),
                          onPressed: _showAddPurchaseOptions,
                          icon: const Icon(Icons.add, size: 18),
                          label: const Text('New Purchase'),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    _buildFilteredTotalsSummary(cardColor, textColor),
                    _buildSupplierDebtsSection(cardColor, textColor),
                    _buildFilterBar(cardColor, textColor),
                    const SizedBox(height: 6),
                    if (_isLoading) const LinearProgressIndicator(minHeight: 2),
                    if (_loadError != null)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              _loadError!,
                              style: TextStyle(
                                color: Theme.of(context).colorScheme.error,
                              ),
                            ),
                            TextButton(
                              onPressed: () => _fetchPurchases(),
                              child: const Text('Try again'),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
            ),
            if (!_isLoading && _filteredPurchases.isEmpty)
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.all(32),
                  child: Column(
                    children: [
                      Icon(
                        Icons.shopping_bag_outlined,
                        size: 42,
                        color: ThemeHelper.textMuted(context),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        AppLocalizations.of(context)!.noPurchasesFound,
                        textAlign: TextAlign.center,
                      ),
                    ],
                  ),
                ),
              )
            else
              SliverPadding(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 0),
                sliver: SliverList(
                  delegate: SliverChildBuilderDelegate(
                    (_, index) => _buildPurchaseCard(
                      _filteredPurchases[index],
                      cardColor,
                    ),
                    childCount: _filteredPurchases.length,
                  ),
                ),
              ),
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${_filteredPurchases.length} shown · ${_allPurchases.length} loaded',
                      style: TextStyle(
                        color: ThemeHelper.textMuted(context),
                        fontSize: 12,
                      ),
                    ),
                    if (_page < _lastPage) ...[
                      const SizedBox(height: 4),
                      Text(
                        'Load more to search and filter older purchases.',
                        style: TextStyle(
                          color: ThemeHelper.textMuted(context),
                          fontSize: 12,
                        ),
                      ),
                      const SizedBox(height: 12),
                      OutlinedButton.icon(
                        onPressed:
                            _isLoading
                                ? null
                                : () => _fetchPurchases(loadMore: true),
                        icon: const Icon(Icons.expand_more),
                        label: Text(
                          _isLoading ? 'Loading...' : 'Load more purchases',
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    ),
  );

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

  Widget _buildDesktopHeader(
    AppLocalizations l10n,
    Color cardColor,
    Color textColor,
  ) {
    final dividerColor = ThemeHelper.dividerColor(context);

    return Container(
      height: 64,
      padding: const EdgeInsets.symmetric(horizontal: 20),
      decoration: BoxDecoration(
        color: cardColor,
        border: Border(
          bottom: BorderSide(
            color: dividerColor.withValues(alpha: 0.65),
            width: 1,
          ),
        ),
      ),
      child: Row(
        children: [
          IconButton(
            icon: Icon(Icons.arrow_back, color: textColor, size: 20),
            onPressed: () {
              if (Navigator.canPop(context)) {
                Navigator.pop(context);
              } else {
                _handleSidebarTabSelected(0);
              }
            },
          ),
          const SizedBox(width: 8),
          Text(
            l10n.purchasesPageTitle,
            style: TextStyle(
              color: textColor,
              fontSize: 20,
              fontWeight: FontWeight.w800,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterBar(Color cardColor, Color textColor) {
    final muted = ThemeHelper.textMuted(context);
    final divider = ThemeHelper.dividerColor(context);

    Widget quickPill({
      required String label,
      required bool selected,
      required VoidCallback onTap,
      Color activeColor = const Color(0xFF1264F4),
    }) => InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(20),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color:
              selected
                  ? activeColor.withValues(alpha: 0.14)
                  : ThemeHelper.bgColor(context),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: selected ? activeColor : divider,
            width: selected ? 1.2 : 1,
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            color: selected ? activeColor : textColor,
            fontSize: 12,
            fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
          ),
        ),
      ),
    );

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: divider),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _searchController,
                  onChanged: (value) {
                    _searchQuery = value;
                    _filterPurchases();
                  },
                  decoration: InputDecoration(
                    isDense: true,
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 10,
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                    prefixIcon: const Icon(Icons.search, size: 19),
                    suffixIcon:
                        _searchQuery.isNotEmpty
                            ? IconButton(
                              icon: const Icon(Icons.clear_rounded, size: 18),
                              onPressed: () {
                                _searchController.clear();
                                _searchQuery = '';
                                _filterPurchases();
                              },
                            )
                            : null,
                    hintText: 'Search supplier, product or #PO...',
                  ),
                ),
              ),
              const SizedBox(width: 8),
              IconButton(
                onPressed: () => setState(() => _showFilters = !_showFilters),
                tooltip: _showFilters ? 'Hide filters' : 'More filters',
                isSelected: _showFilters || _hasActiveFilters,
                icon: Icon(
                  Icons.tune_rounded,
                  color:
                      _showFilters || _hasActiveFilters
                          ? const Color(0xFF1264F4)
                          : muted,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                quickPill(
                  label: 'All (${_allPurchases.length})',
                  selected:
                      _paymentFilter == 'all' && _selectedStockFilter == 'all',
                  onTap: () {
                    _paymentFilter = 'all';
                    _selectedStockFilter = 'all';
                    _filterPurchases();
                  },
                ),
                const SizedBox(width: 8),
                quickPill(
                  label: 'In Stock',
                  selected: _selectedStockFilter == 'available',
                  activeColor: const Color(0xFF10B981),
                  onTap: () {
                    _selectedStockFilter =
                        _selectedStockFilter == 'available'
                            ? 'all'
                            : 'available';
                    _filterPurchases();
                  },
                ),
                const SizedBox(width: 8),
                quickPill(
                  label: 'Due',
                  selected: _paymentFilter == 'due',
                  activeColor: const Color(0xFFEF4444),
                  onTap: () {
                    _paymentFilter = _paymentFilter == 'due' ? 'all' : 'due';
                    _filterPurchases();
                  },
                ),
                const SizedBox(width: 8),
                quickPill(
                  label: 'Paid',
                  selected: _paymentFilter == 'paid',
                  activeColor: const Color(0xFF10B981),
                  onTap: () {
                    _paymentFilter = _paymentFilter == 'paid' ? 'all' : 'paid';
                    _filterPurchases();
                  },
                ),
                const SizedBox(width: 8),
                quickPill(
                  label: 'Draft Orders',
                  selected: _paymentFilter == 'draft',
                  activeColor: const Color(0xFFF59E0B),
                  onTap: () {
                    _paymentFilter =
                        _paymentFilter == 'draft' ? 'all' : 'draft';
                    _filterPurchases();
                  },
                ),
              ],
            ),
          ),
          if (_showFilters) ...[
            const SizedBox(height: 12),
            Wrap(
              spacing: 10,
              runSpacing: 10,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                _dropdownFilter(
                  'Stock status',
                  _selectedStockFilter,
                  const {
                    'all': 'All stock',
                    'available': 'Available stock',
                    'in_stock': 'In stock',
                    'partial': 'Partial stock',
                    'sold_out': 'Sold out',
                  },
                  (value) {
                    _selectedStockFilter = value;
                    _filterPurchases();
                  },
                ),
                _dropdownFilter(
                  'Date',
                  _selectedDateRange,
                  const {
                    'All Time': 'All time',
                    'Today': 'Today',
                    'Yesterday': 'Yesterday',
                    'This Week': 'This week',
                    'This Month': 'This month',
                    'Custom': 'Custom range',
                  },
                  (value) async {
                    if (value == 'Custom') {
                      final range = await showDateRangePicker(
                        context: context,
                        firstDate: DateTime(2000),
                        lastDate: DateTime.now(),
                        initialDateRange:
                            _customStartDate == null || _customEndDate == null
                                ? null
                                : DateTimeRange(
                                  start: _customStartDate!,
                                  end: _customEndDate!,
                                ),
                      );
                      if (!mounted || range == null) return;
                      _customStartDate = range.start;
                      _customEndDate = range.end;
                    }
                    _selectedDateRange = value;
                    _filterPurchases();
                  },
                ),
                if (_selectedDateRange == 'Custom' &&
                    _customStartDate != null &&
                    _customEndDate != null)
                  Text(
                    '${DateFormat.yMMMd().format(_customStartDate!)} – ${DateFormat.yMMMd().format(_customEndDate!)}',
                    style: const TextStyle(fontSize: 12),
                  ),
                TextButton(
                  onPressed: () {
                    _searchController.clear();
                    _searchQuery = '';
                    _paymentFilter = 'all';
                    _selectedStockFilter = 'all';
                    _selectedDateRange = 'All Time';
                    _customStartDate = null;
                    _customEndDate = null;
                    _filterPurchases();
                  },
                  child: const Text('Reset'),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _dropdownFilter(
    String label,
    String value,
    Map<String, String> options,
    ValueChanged<String> onChanged,
  ) => SizedBox(
    width: 170,
    child: DropdownButtonFormField<String>(
      value: value,
      key: ValueKey('$label:$value'),
      isExpanded: true,
      decoration: InputDecoration(
        labelText: label,
        isDense: true,
        border: const OutlineInputBorder(),
      ),
      items:
          options.entries
              .map(
                (entry) => DropdownMenuItem(
                  value: entry.key,
                  child: Text(entry.value),
                ),
              )
              .toList(),
      onChanged: (value) {
        if (value != null) onChanged(value);
      },
    ),
  );

  Widget _buildSupplierDebtsSection(Color cardColor, Color textColor) {
    final money = NumberFormat('#,##0.00');
    final muted = ThemeHelper.textMuted(context);
    final divider = ThemeHelper.dividerColor(context);
    final totalDue =
        (_supplierDebtTotals['total_due'] as num?)?.toDouble() ?? 0.0;
    final suppliersCount =
        (_supplierDebtTotals['suppliers_count'] as num?)?.toInt() ?? 0;
    final purchasesCount =
        (_supplierDebtTotals['purchases_count'] as num?)?.toInt() ?? 0;

    if (purchasesCount <= 0 && _supplierDebts.isEmpty) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: const Color(0xFFEF4444).withValues(alpha: 0.35),
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(7),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEF4444).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Icon(
                    Icons.account_balance_wallet_outlined,
                    size: 17,
                    color: Color(0xFFEF4444),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Supplier Debt: $_currency ${money.format(totalDue)}',
                        style: TextStyle(
                          color: textColor,
                          fontWeight: FontWeight.w800,
                          fontSize: 13.5,
                        ),
                      ),
                      Text(
                        '$suppliersCount supplier(s) · $purchasesCount unpaid bill(s)',
                        style: TextStyle(color: muted, fontSize: 11.5),
                      ),
                    ],
                  ),
                ),
                if (_supplierDebts.isNotEmpty)
                  TextButton.icon(
                    style: TextButton.styleFrom(
                      visualDensity: VisualDensity.compact,
                    ),
                    onPressed:
                        () => setState(
                          () => _showSupplierDebts = !_showSupplierDebts,
                        ),
                    icon: Icon(
                      _showSupplierDebts
                          ? Icons.expand_less_rounded
                          : Icons.expand_more_rounded,
                      size: 18,
                    ),
                    label: Text(
                      _showSupplierDebts
                          ? 'Hide'
                          : (_canPaySupplier ? 'Pay Debt' : 'View Debt'),
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
              ],
            ),
            if (_supplierDebts.isNotEmpty && _showSupplierDebts) ...[
              const SizedBox(height: 10),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                physics: const BouncingScrollPhysics(),
                child: Row(
                  children: [
                    for (int i = 0; i < _supplierDebts.length; i++) ...[
                      if (i > 0) const SizedBox(width: 10),
                      Builder(
                        builder: (_) {
                          final debt = _supplierDebts[i];
                          return Container(
                            width: 250,
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 10,
                            ),
                            decoration: BoxDecoration(
                              color: ThemeHelper.bgColor(context),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(
                                color: divider.withValues(alpha: 0.6),
                              ),
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        debt['supplier_name']?.toString() ??
                                            'Walk-in / Unassigned',
                                        style: TextStyle(
                                          color: textColor,
                                          fontWeight: FontWeight.w700,
                                          fontSize: 13,
                                        ),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        'Due: $_currency ${money.format((debt['total_due'] as num?) ?? 0)}',
                                        style: const TextStyle(
                                          color: Color(0xFFEF4444),
                                          fontSize: 12,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                if (_canPaySupplier &&
                                    debt['next_due_purchase_id'] != null)
                                  FilledButton.tonalIcon(
                                    style: FilledButton.styleFrom(
                                      visualDensity: VisualDensity.compact,
                                      backgroundColor: const Color(
                                        0xFF10B981,
                                      ).withValues(alpha: 0.14),
                                      foregroundColor: const Color(0xFF10B981),
                                    ),
                                    onPressed:
                                        () => _showRecordPaymentDialog(
                                          purchaseId:
                                              int.tryParse(
                                                debt['next_due_purchase_id']
                                                    .toString(),
                                              ) ??
                                              0,
                                          purchaseNo:
                                              debt['next_due_purchase_no']
                                                  ?.toString() ??
                                              '#${debt['next_due_purchase_id']}',
                                          supplierName:
                                              debt['supplier_name']
                                                  ?.toString() ??
                                              'Supplier',
                                          dueAmount:
                                              (debt['total_due'] as num?)
                                                  ?.toDouble() ??
                                              0.0,
                                        ),
                                    icon: const Icon(
                                      Icons.payments_outlined,
                                      size: 15,
                                    ),
                                    label: const Text(
                                      'Pay',
                                      style: TextStyle(
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                  ),
                              ],
                            ),
                          );
                        },
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildFilteredTotalsSummary(Color cardColor, Color textColor) {
    if (_filteredPurchases.isEmpty) return const SizedBox.shrink();
    final money = NumberFormat('#,##0');
    final muted = ThemeHelper.textMuted(context);
    final divider = ThemeHelper.dividerColor(context);
    double totalPurchases = 0.0;
    double totalRemainingStock = 0.0;
    double totalBoughtStock = 0.0;
    double totalDue = 0.0;

    for (final p in _filteredPurchases) {
      final raw = p['raw_purchase'] as Map? ?? {};
      final amount = (p['amount'] as num?)?.toDouble() ?? 0.0;
      final paid = double.tryParse(raw['paid_amount']?.toString() ?? '') ?? 0.0;
      final due =
          double.tryParse(raw['due_amount']?.toString() ?? '') ??
          (amount - paid).clamp(0.0, double.infinity);
      totalPurchases += amount;
      if (p['store_status'] != 'draft') {
        totalDue += due;
        final items = _extractPurchaseItems(p);
        final totals = _purchaseStockTotals(items);
        totalRemainingStock += totals.totalRemaining;
        totalBoughtStock += totals.totalQty;
      }
    }

    Widget summaryBox({
      required String label,
      required String value,
      required Color color,
      required IconData icon,
    }) => Container(
      width: 210,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: divider),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(7),
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Icon(icon, size: 17, color: color),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    color: muted,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  value,
                  style: TextStyle(
                    color: textColor,
                    fontWeight: FontWeight.w800,
                    fontSize: 13.5,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ],
      ),
    );

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        physics: const BouncingScrollPhysics(),
        child: Row(
          children: [
            summaryBox(
              label: 'Total Buying Price',
              value: '$_currency ${money.format(totalPurchases)}',
              color: const Color(0xFF1264F4),
              icon: Icons.shopping_bag_outlined,
            ),
            const SizedBox(width: 10),
            summaryBox(
              label: 'Stock Remain',
              value:
                  '${totalRemainingStock.toStringAsFixed(0)} / ${totalBoughtStock.toStringAsFixed(0)} pcs',
              color:
                  totalRemainingStock > 0
                      ? const Color(0xFF10B981)
                      : const Color(0xFFEF4444),
              icon: Icons.inventory_2_outlined,
            ),
            const SizedBox(width: 10),
            summaryBox(
              label: 'Balance Due',
              value: '$_currency ${money.format(totalDue)}',
              color:
                  totalDue > 0
                      ? const Color(0xFFEF4444)
                      : const Color(0xFF10B981),
              icon: Icons.account_balance_wallet_outlined,
            ),
          ],
        ),
      ),
    );
  }

  void _openPurchase(Map<String, dynamic> purchase) {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => PurchaseDetailsPage(purchase: purchase),
      ),
    ).then((_) {
      if (mounted) _fetchPurchases();
    });
  }

  void _editDraftProposal(Map<String, dynamic> purchase) {
    final raw = purchase['raw_purchase'];
    final editMap =
        raw is Map<String, dynamic>
            ? raw
            : (raw is Map ? Map<String, dynamic>.from(raw) : purchase);
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => AddPurchasePage(editPurchase: editMap),
      ),
    ).then((_) {
      if (mounted) _fetchPurchases();
    });
  }

  Future<void> _activateDraftProposal(Map<String, dynamic> purchase) async {
    final id = int.tryParse(purchase['id']?.toString() ?? '');
    if (id == null) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder:
          (ctx) => AlertDialog(
            title: const Text('Convert to Final Purchase'),
            content: Text(
              'Convert ${purchase['purchase_no']} from draft proposal to a final purchase and add its items to stock?',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(ctx, false),
                child: const Text('Cancel'),
              ),
              FilledButton(
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFF10B981),
                ),
                onPressed: () => Navigator.pop(ctx, true),
                child: const Text('Convert to Final'),
              ),
            ],
          ),
    );
    if (confirmed != true || !mounted) return;

    final res = await ProductApiService.activatePurchaseInBackend(id);
    if (!mounted) return;
    if (res.isSuccess) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            res.data?['message']?.toString() ??
                'Purchase converted to final and added to stock.',
          ),
          backgroundColor: const Color(0xFF10B981),
        ),
      );
      await _fetchPurchases();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res.message ?? 'Failed to activate purchase.'),
          backgroundColor: const Color(0xFFEF4444),
        ),
      );
    }
  }

  Future<void> _confirmDeletePurchase(Map<String, dynamic> purchase) async {
    final id = int.tryParse(purchase['id']?.toString() ?? '');
    if (id == null) return;
    final purchaseNo = purchase['purchase_no']?.toString() ?? '#$id';

    final confirmed = await showDialog<bool>(
      context: context,
      builder:
          (ctx) => AlertDialog(
            title: const Text('Delete Purchase'),
            content: Text(
              'Delete purchase $purchaseNo? This will reverse its stock and remove any sales connected to this purchase batch.',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(ctx, false),
                child: const Text('Cancel'),
              ),
              FilledButton(
                style: FilledButton.styleFrom(
                  backgroundColor: const Color(0xFFEF4444),
                ),
                onPressed: () => Navigator.pop(ctx, true),
                child: const Text('Delete'),
              ),
            ],
          ),
    );
    if (confirmed != true || !mounted) return;

    final res = await ProductApiService.deletePurchaseFromBackend(id);
    if (!mounted) return;
    if (res.isSuccess) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            res.data?['message']?.toString() ??
                'Purchase $purchaseNo deleted successfully.',
          ),
        ),
      );
      await _fetchPurchases();
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res.message ?? 'Failed to delete purchase.'),
          backgroundColor: const Color(0xFFEF4444),
        ),
      );
    }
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
    final isEnterprise = prefs.getBool('is_enterprise_finance') ?? false;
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
      await _fetchPurchases();
    }
  }

  List<Map<String, dynamic>> _editableBatches(Map<String, dynamic> purchase) =>
      _extractPurchaseItems(purchase)
          .where(
            (item) =>
                item['id'] != null &&
                (double.tryParse(item['remaining_qty']?.toString() ?? '') ??
                        0) >
                    0,
          )
          .map((item) => Map<String, dynamic>.from(item as Map))
          .toList();

  Future<void> _editPrices(Map<String, dynamic> purchase) async {
    final items = _editableBatches(purchase);
    if (items.isEmpty) return;
    final saved = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder:
          (_) => BatchPriceDialog(
            items: items,
            canEditSellingPrice:
                _hasPermission('manage_inventory') ||
                _hasPermission('edit_products') ||
                _owner?.role == 'manager',
          ),
    );
    if (!mounted || saved != true) return;
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Prices updated successfully.')),
    );
    await _fetchPurchases();
  }

  Widget _badge(String label, Color color) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
    decoration: BoxDecoration(
      color: color.withValues(alpha: .12),
      borderRadius: BorderRadius.circular(6),
    ),
    child: Text(
      label,
      style: TextStyle(color: color, fontSize: 12, fontWeight: FontWeight.w600),
    ),
  );

  List<String> _extractItemSerials(dynamic item) =>
      item is Map ? purchaseSerialLines(item) : const [];

  Widget _buildPurchaseCard(Map<String, dynamic> purchase, Color cardColor) {
    final money = NumberFormat('#,##0');
    final raw = purchase['raw_purchase'] as Map;
    final items = _extractPurchaseItems(purchase);
    final draft = purchase['store_status'] == 'draft';
    final status = purchase['status'].toString();
    final totalAmt = purchase['amount'] as double;
    final paidAmt = double.tryParse(raw['paid_amount']?.toString() ?? '') ?? 0.0;
    final rawDue =
        double.tryParse(raw['due_amount']?.toString() ?? '') ??
        (totalAmt - paidAmt).clamp(0.0, double.infinity);
    final due =
        (totalAmt > 0 && paidAmt >= totalAmt)
            ? 0.0
            : rawDue.clamp(0.0, totalAmt > 0 ? totalAmt : double.infinity);
    final stock = _purchaseBatchStockStatus(purchase);
    final stockColor =
        stock == 'sold_out'
            ? const Color(0xFFEF4444)
            : stock == 'partial_stock' || stock == 'partial'
            ? const Color(0xFFF59E0B)
            : const Color(0xFF10B981);
    final totals = _purchaseStockTotals(items);
    final muted = ThemeHelper.textMuted(context);
    final textColor = ThemeHelper.textColor(context);
    final divider = ThemeHelper.dividerColor(context);
    final purchaseId = int.tryParse(purchase['id']?.toString() ?? '') ?? 0;

    return Container(
      margin: const EdgeInsets.only(top: 12),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: divider),
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(14),
        child: InkWell(
          onTap: () => _openPurchase(purchase),
          borderRadius: BorderRadius.circular(14),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // 1. Header: Supplier, Date & Purchase No, Status Badge, Actions
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(9),
                      decoration: BoxDecoration(
                        color: const Color(0xFF1264F4).withValues(alpha: .1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(
                        Icons.storefront_outlined,
                        size: 20,
                        color: Color(0xFF1264F4),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            purchase['subtitle'].toString(),
                            style: TextStyle(
                              color: textColor,
                              fontWeight: FontWeight.w800,
                              fontSize: 15,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${DateFormat('d MMM yyyy').format(purchase['date'] as DateTime)} · ${purchase['purchase_no']}',
                            style: TextStyle(color: muted, fontSize: 12),
                          ),
                        ],
                      ),
                    ),
                    _badge(
                      draft
                          ? 'Draft'
                          : due > 0
                          ? 'Due'
                          : status == 'paid'
                          ? 'Paid'
                          : 'Paid',
                      draft
                          ? Colors.blue
                          : due > 0
                          ? const Color(0xFFEF4444)
                          : const Color(0xFF10B981),
                    ),
                    PopupMenuButton<String>(
                      tooltip: 'Purchase actions',
                      onSelected: (action) {
                        switch (action) {
                          case 'view':
                            _openPurchase(purchase);
                            break;
                          case 'edit_draft':
                            _editDraftProposal(purchase);
                            break;
                          case 'activate':
                            _activateDraftProposal(purchase);
                            break;
                          case 'payment':
                            _showRecordPaymentDialog(
                              purchaseId: purchaseId,
                              purchaseNo: purchase['purchase_no'].toString(),
                              supplierName: purchase['subtitle'].toString(),
                              dueAmount: due,
                            );
                            break;
                          case 'prices':
                            _editPrices(purchase);
                            break;
                          case 'delete':
                            _confirmDeletePurchase(purchase);
                            break;
                        }
                      },
                      itemBuilder:
                          (_) => [
                            const PopupMenuItem(
                              value: 'view',
                              child: Row(
                                children: [
                                  Icon(Icons.visibility_outlined, size: 18),
                                  SizedBox(width: 8),
                                  Text('View Details'),
                                ],
                              ),
                            ),
                            if (draft) ...[
                              const PopupMenuItem(
                                value: 'edit_draft',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.edit_outlined,
                                      size: 18,
                                      color: Color(0xFFF59E0B),
                                    ),
                                    SizedBox(width: 8),
                                    Text('Edit Proposal'),
                                  ],
                                ),
                              ),
                              const PopupMenuItem(
                                value: 'activate',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.check_circle_outline,
                                      size: 18,
                                      color: Color(0xFF10B981),
                                    ),
                                    SizedBox(width: 8),
                                    Text('Convert to Final'),
                                  ],
                                ),
                              ),
                            ],
                            if (!draft && due > 0 && _canPaySupplier)
                              const PopupMenuItem(
                                value: 'payment',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.payments_outlined,
                                      size: 18,
                                      color: Color(0xFF10B981),
                                    ),
                                    SizedBox(width: 8),
                                    Text('Record Payment'),
                                  ],
                                ),
                              ),
                            if (!draft &&
                                _hasPermission('manage_purchases') &&
                                _editableBatches(purchase).isNotEmpty)
                              const PopupMenuItem(
                                value: 'prices',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.currency_exchange,
                                      size: 18,
                                      color: Color(0xFF1264F4),
                                    ),
                                    SizedBox(width: 8),
                                    Text('Edit buying / selling prices'),
                                  ],
                                ),
                              ),
                            if (_hasPermission('manage_purchases'))
                              const PopupMenuItem(
                                value: 'delete',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.delete_outline,
                                      size: 18,
                                      color: Color(0xFFEF4444),
                                    ),
                                    SizedBox(width: 8),
                                    Text(
                                      'Delete Purchase',
                                      style: TextStyle(
                                        color: Color(0xFFEF4444),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                          ],
                      icon: Icon(Icons.more_vert, color: muted, size: 20),
                    ),
                  ],
                ),

                // 2. Products list preview (Horizontally scrollable product cards)
                if (items.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    physics: const BouncingScrollPhysics(),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        for (int idx = 0; idx < items.length; idx++) ...[
                          if (idx > 0) const SizedBox(width: 10),
                          Builder(
                            builder: (_) {
                              final item = items[idx];
                              final name =
                                  item['product']?['name']?.toString() ??
                                  item['product_name']?.toString() ??
                                  'Product';
                              final qty =
                                  double.tryParse(
                                    item['quantity']?.toString() ??
                                        item['qty']?.toString() ??
                                        '0',
                                  ) ??
                                  0.0;
                              final rem =
                                  double.tryParse(
                                    item['remaining_qty']?.toString() ?? '',
                                  ) ??
                                  qty;
                              final buyPrice =
                                  double.tryParse(
                                    item['unit_cost']?.toString() ??
                                        item['buy_price']?.toString() ??
                                        '0',
                                  ) ??
                                  0.0;
                              final serials = _extractItemSerials(item);

                              return Container(
                                width: items.length == 1 ? 290 : 250,
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: ThemeHelper.bgColor(context),
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(
                                    color: divider.withValues(alpha: 0.6),
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Expanded(
                                          child: Text(
                                            name,
                                            style: TextStyle(
                                              color: textColor,
                                              fontSize: 13,
                                              fontWeight: FontWeight.w700,
                                            ),
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 7,
                                            vertical: 2,
                                          ),
                                          decoration: BoxDecoration(
                                            color: (rem <= 0
                                                    ? const Color(0xFFEF4444)
                                                    : const Color(0xFF10B981))
                                                .withValues(alpha: 0.12),
                                            borderRadius: BorderRadius.circular(
                                              6,
                                            ),
                                          ),
                                          child: Text(
                                            'Remain: ${rem.toStringAsFixed(0)}/${qty.toStringAsFixed(0)}',
                                            style: TextStyle(
                                              color:
                                                  rem <= 0
                                                      ? const Color(0xFFEF4444)
                                                      : const Color(0xFF10B981),
                                              fontSize: 11,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      'Buying Price: $_currency ${money.format(buyPrice)}',
                                      style: TextStyle(
                                        color: muted,
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                    if (serials.isNotEmpty) ...[
                                      const SizedBox(height: 6),
                                      SingleChildScrollView(
                                        scrollDirection: Axis.horizontal,
                                        child: Row(
                                          children: [
                                            for (
                                              int sIdx = 0;
                                              sIdx < serials.length;
                                              sIdx++
                                            ) ...[
                                              if (sIdx > 0)
                                                const SizedBox(width: 6),
                                              Container(
                                                padding:
                                                    const EdgeInsets.symmetric(
                                                      horizontal: 6,
                                                      vertical: 2,
                                                    ),
                                                decoration: BoxDecoration(
                                                  color: const Color(
                                                    0xFF1264F4,
                                                  ).withValues(alpha: 0.1),
                                                  borderRadius:
                                                      BorderRadius.circular(5),
                                                ),
                                                child: Text(
                                                  serials[sIdx],
                                                  style: const TextStyle(
                                                    color: Color(0xFF1264F4),
                                                    fontSize: 10.5,
                                                    fontWeight: FontWeight.w700,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ],
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              );
                            },
                          ),
                        ],
                      ],
                    ),
                  ),
                ],

                const SizedBox(height: 10),

                // 3. Bottom Simple Strip: Total Buying Cost, Stock Remain, & Pay Due button if any
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Total Buying Cost',
                            style: TextStyle(color: muted, fontSize: 11),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '$_currency ${money.format(purchase['amount'] as num)}',
                            style: TextStyle(
                              color: textColor,
                              fontWeight: FontWeight.w800,
                              fontSize: 14,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Stock Remain',
                            style: TextStyle(color: muted, fontSize: 11),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            draft
                                ? '${totals.totalQty.toStringAsFixed(0)} pcs (Draft)'
                                : '${totals.totalRemaining.toStringAsFixed(0)} / ${totals.totalQty.toStringAsFixed(0)} pcs',
                            style: TextStyle(
                              color: draft ? Colors.blue : stockColor,
                              fontWeight: FontWeight.w800,
                              fontSize: 14,
                            ),
                          ),
                        ],
                      ),
                    ),
                    if (!draft && due > 0 && purchaseId > 0)
                      InkWell(
                        onTap:
                            _canPaySupplier
                                ? () => _showRecordPaymentDialog(
                                  purchaseId: purchaseId,
                                  purchaseNo: purchase['purchase_no'].toString(),
                                  supplierName: purchase['subtitle'].toString(),
                                  dueAmount: due,
                                )
                                : () {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    const SnackBar(
                                      content: Text(
                                        'You do not have permission to record supplier payments.',
                                      ),
                                      backgroundColor: Color(0xFFEF4444),
                                    ),
                                  );
                                },
                        borderRadius: BorderRadius.circular(8),
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(
                              0xFFEF4444,
                            ).withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(
                              color: const Color(
                                0xFFEF4444,
                              ).withValues(alpha: 0.35),
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Icon(
                                    _canPaySupplier
                                        ? Icons.payments_outlined
                                        : Icons.lock_outline_rounded,
                                    size: 12,
                                    color: const Color(0xFFEF4444),
                                  ),
                                  const SizedBox(width: 4),
                                  Text(
                                    _canPaySupplier ? 'Pay Due' : 'Balance Due',
                                    style: const TextStyle(
                                      color: Color(0xFFEF4444),
                                      fontSize: 10.5,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ],
                              ),
                              Text(
                                money.format(due),
                                style: const TextStyle(
                                  color: Color(0xFFEF4444),
                                  fontWeight: FontWeight.w800,
                                  fontSize: 12.5,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
