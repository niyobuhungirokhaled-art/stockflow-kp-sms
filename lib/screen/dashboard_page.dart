import 'package:flutter/material.dart';
import 'dart:async';
import 'dart:ui' as ui;
import 'package:intl/intl.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../utils/theme_helper.dart';
import 'dart:math' as math;
import '../main.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'add_item_page.dart';
import 'customers_page.dart';
import 'add_sale_page.dart';
import '../services/database_helper.dart';
import 'more.dart';
import 'inventory_page.dart';
import 'sales_page.dart';
import 'add_expense_page.dart';
import 'expenses_page.dart';
import 'profit_loss_page.dart';
import 'branches_page.dart';
import 'manage_categories_page.dart';
import 'services_page.dart';
import 'service_records_page.dart';
import 'suppliers_page.dart';
import 'add_supplier_page.dart';

import '../services/product_api_service.dart';
import '../services/apiservice.dart';
import '../services/order_notification_service.dart';
import 'purchases_page.dart';
import '../models/api_result.dart';
import '../models/business_owner.dart';
import 'reports_hub_page.dart';
import 'external_orders_page.dart';
import 'transaction_details_page.dart';
import 'ecommerce_chats_page.dart';
import 'stock_transfers_page.dart';
import '../widgets/desktop_sidebar.dart';

class DashboardPage extends StatefulWidget {
  final int initialIndex;

  const DashboardPage({super.key, this.initialIndex = 0});

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  // Temporarily hide service features from the dashboard for this release.
  static const bool _showServiceFeatures = false;
  bool _isDashboardOptionVisible(String key) =>
      _showServiceFeatures ||
      !const {'new_service', 'total_services', 'service_records', 'service_categories'}.contains(key);

  int _currentIndex = 0;
  final Set<int> _visitedTabs = {0};
  String? _inventoryStockFilter;
  String? _inventoryTypeFilter;
  String? _inventoryCategoryFilter;
  String _currentBranchName = 'Main Branch';
  int? _currentBranchId;
  Timer? _autoRefreshTimer;
  bool _isSyncing = false;
  String _businessType = 'both';
  String _ownerName = '';
  BusinessOwner? _owner;
  String _topSellingPeriod = 'This Month';
  String _salesOverviewPeriod = 'This Week';
  List<String> _enabledQuickActions = [];
  List<String> _quickActionsOrder = [];
  List<String> _enabledMetrics = [];
  List<String> _metricsOrder = [];
  List<String> _enabledSections = [];
  List<String> _sectionsOrder = [];
  Map<String, dynamic> _stats = {
    'totalProducts': 0,
    'lowStockCount': 0,
    'outOfStockCount': 0,
    'branchCount': 0,
    'categoryCount': 0,
    'serviceCategoryCount': 0,
    'totalServices': 0,
    'totalServiceRecords': 0,
    'todayRevenue': 0.0,
    'todayOrdersCount': 0,
    'todayExpenses': 0.0,
    'yesterdayRevenue': 0.0,
    'todayNetProfit': 0.0,
    'todayGrossProfit': 0.0,
    'weeklySales': <double>[0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0],
    'recentActivity': <Map<String, dynamic>>[],
  };

  @override
  void initState() {
    super.initState();
    _currentIndex = widget.initialIndex;
    ApiService.permissionsNotifier.addListener(_onPermissionsChanged);
    _initDashboard();
    _startAutoRefreshTimer();
  }

  @override
  void dispose() {
    ApiService.permissionsNotifier.removeListener(_onPermissionsChanged);
    _autoRefreshTimer?.cancel();
    super.dispose();
  }

  void _onPermissionsChanged() {
    if (mounted) {
      _loadBusinessType();
    }
  }

  void _startAutoRefreshTimer() {
    _autoRefreshTimer?.cancel();
    _autoRefreshTimer = Timer.periodic(const Duration(minutes: 1), (
      timer,
    ) async {
      if (mounted) {
        await _loadStats();
        _syncAllData();
      }
    });
  }

  Future<void> _initDashboard() async {
    // Load local cached dashboard config and stats concurrently for instant UI rendering
    await Future.wait([
      _loadBusinessType(),
      _loadCurrentBranch(),
    ]);
    await _loadStats();
    if (mounted) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          OrderNotificationService().startListening(context);
        }
      });
    }
    // Run full network sync in background without blocking the initial frame
    unawaited(_syncAllData(force: true));
  }

  List<String> _getDefaultActions(String type) {
    List<String> actions = [];
    if (type == 'pos') {
      actions = [
        'new_sale',
        'new_item',
        'new_purchase',
        'suppliers',
        'customers',
        'new_expense',
        'stock_transfer',
      ];
    } else if (type == 'service') {
      actions = ['new_service', 'customers', 'new_expense'];
    } else {
      actions = [
        'new_sale',
        'new_item',
        'new_service',
        'new_purchase',
        'suppliers',
        'customers',
        'new_expense',
        'stock_transfer',
      ];
    }

    // Filter actions by permissions
    return actions.where(_isDashboardOptionVisible).where((action) {
      switch (action) {
        case 'new_sale':
          return _hasPermission('manage_sales');
        case 'new_item':
        case 'stock_transfer':
          return _hasPermission('manage_inventory');
        case 'new_purchase':
          return _hasPermission('manage_purchases');
        case 'suppliers':
          return _hasPermission('manage_suppliers') ||
              _hasPermission('manage_purchases');
        case 'customers':
          return _hasPermission('manage_customers');
        case 'new_expense':
          return _hasPermission('manage_expenses');
        case 'new_service':
          return _hasPermission('manage_services');
        default:
          return true;
      }
    }).toList();
  }

  List<String> _getDefaultMetrics(String type) {
    List<String> metrics = [];
    if (type == 'pos') {
      metrics = [
        'total_stock',
        'low_stock',
        'active_branches',
        'product_categories',
        'today_sales',
      ];
    } else if (type == 'service') {
      metrics = [
        'total_services',
        'service_records',
        'service_categories',
        'active_branches',
      ];
    } else {
      metrics = [
        'total_stock',
        'total_services',
        'service_records',
        'service_categories',
        'low_stock',
        'active_branches',
        'product_categories',
        'today_sales',
      ];
    }

    // Filter metrics by permissions
    return metrics.where(_isDashboardOptionVisible).where((metric) {
      switch (metric) {
        case 'total_stock':
        case 'low_stock':
        case 'product_categories':
          return _hasPermission('manage_inventory') ||
              _hasPermission('view_inventory');
        case 'today_sales':
          return _hasPermission('manage_sales');
        case 'active_branches':
          return _hasPermission('manage_branches');
        case 'total_services':
        case 'service_records':
        case 'service_categories':
          return _hasPermission('manage_services');
        default:
          return true;
      }
    }).toList();
  }

  Future<void> _loadQuickActions() async {
    final prefs = await SharedPreferences.getInstance();
    final savedEnabled = prefs.getStringList('dashboard_quick_actions');
    final savedOrder = prefs.getStringList('dashboard_quick_actions_order');
    final defaultOrder = _getDefaultActions(_businessType);
    setState(() {
      _quickActionsOrder = savedOrder ?? List.from(defaultOrder);
      _enabledQuickActions = savedEnabled ?? List.from(defaultOrder);

      _quickActionsOrder.remove('service_records');
      _enabledQuickActions.remove('service_records');

      for (final key in defaultOrder) {
        if (key != 'service_records' && !_quickActionsOrder.contains(key)) {
          _quickActionsOrder.add(key);
        }
      }
    });
  }

  Future<void> _loadMetricsConfig() async {
    final prefs = await SharedPreferences.getInstance();
    final savedEnabled = prefs.getStringList('dashboard_metrics_enabled');
    final savedOrder = prefs.getStringList('dashboard_metrics_order');
    final defaultOrder = _getDefaultMetrics(_businessType);
    setState(() {
      _metricsOrder = savedOrder ?? List.from(defaultOrder);
      _enabledMetrics = savedEnabled ?? List.from(defaultOrder);
      for (final key in defaultOrder) {
        if (!_metricsOrder.contains(key)) {
          _metricsOrder.add(key);
        }
      }
    });
  }

  Future<void> _loadSectionsConfig() async {
    final prefs = await SharedPreferences.getInstance();
    final savedEnabled = prefs.getStringList('dashboard_sections_enabled');
    final savedOrder = prefs.getStringList('dashboard_sections_order');
    List<String> defaultOrder = [
      'hero',
      'actions',
      'metrics',
      'charts',
      'activity',
    ];

    // Filter sections by permissions
    defaultOrder =
        defaultOrder.where((section) {
          if (section == 'charts') return _hasPermission('manage_sales');
          if (section == 'activity')
            return _hasPermission('manage_sales') ||
                _hasPermission('manage_expenses') ||
                _hasPermission('manage_purchases');
          return true;
        }).toList();

    setState(() {
      _sectionsOrder = savedOrder ?? List.from(defaultOrder);
      _enabledSections = savedEnabled ?? List.from(defaultOrder);
      for (final key in defaultOrder) {
        if (!_sectionsOrder.contains(key)) {
          _sectionsOrder.add(key);
        }
      }
    });
  }

  Future<void> _loadBusinessType() async {
    final owner = await DatabaseHelper().getOwner();
    if (owner != null && mounted) {
      setState(() {
        _businessType = owner.businessType;
        _ownerName = owner.name;
        _owner = owner;
      });
      await Future.wait([
        _loadQuickActions(),
        _loadMetricsConfig(),
        _loadSectionsConfig(),
      ]);
    }
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  bool _isProformaSale(dynamic sale) {
    if (sale is! Map) return false;
    final saleStatus = sale['sale_status']?.toString().toLowerCase();
    final paymentStatus = sale['payment_status']?.toString().toLowerCase();
    final paymentMethod = sale['payment_method']?.toString().toLowerCase();
    final saleNo = sale['sale_no']?.toString().toLowerCase() ?? '';
    final note = sale['note']?.toString().toLowerCase() ?? '';
    return saleStatus == 'proforma' ||
        paymentStatus == 'proforma' ||
        paymentMethod == 'proforma' ||
        saleNo.startsWith('prf') ||
        saleNo.startsWith('offline-prf') ||
        note.contains('proforma') ||
        sale['is_proforma'] == true ||
        sale['is_proforma'] == 1;
  }

  bool _isReturnedSale(dynamic sale) {
    if (sale is! Map) return false;
    final saleStatus = sale['sale_status']?.toString().toLowerCase();
    final paymentStatus = sale['payment_status']?.toString().toLowerCase();
    final returnsCount = int.tryParse(sale['returns_count']?.toString() ?? '0') ?? 0;
    final returnsList = sale['returns'];
    final hasReturns = returnsCount > 0 || (returnsList is List && returnsList.isNotEmpty);
    return saleStatus == 'returned' ||
        paymentStatus == 'returned' ||
        hasReturns ||
        sale['is_returned'] == true ||
        sale['is_returned'] == 1;
  }

  DateTime? _lastSyncCompletedAt;

  Future<void> _loadStats() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      final stats = await DatabaseHelper().getDashboardStats(
        branchId: branchId,
        topSellingPeriod: _topSellingPeriod,
      );
      if (mounted) {
        setState(() {
          final prevExpenses = _stats['todayExpenses'] as double? ?? 0.0;
          final prevNetProfit = _stats['todayNetProfit'] as double? ?? 0.0;
          final prevGrossProfit = _stats['todayGrossProfit'] as double? ?? 0.0;

          final List<dynamic> rawAct = stats['recentActivity'] ?? [];
          final List<Map<String, dynamic>> uiAct =
              rawAct.map((item) {
                final isSale = item['type'] == 'sale';
                return {
                  'type': item['type'],
                  'dateTime': item['dateTime'] as DateTime,
                  'title': item['title'],
                  'subtitle': item['subtitle'],
                  'amountText': item['amountText'],
                  'color':
                      isSale
                          ? const Color(0xFF16A34A)
                          : const Color(0xFFEF4444),
                  'icon':
                      isSale
                          ? Icons.shopping_cart_outlined
                          : Icons.payments_outlined,
                };
              }).toList();

          _stats = {
            ..._stats,
            ...stats,
            'todayExpenses': prevExpenses,
            'todayNetProfit': prevNetProfit,
            'todayGrossProfit': prevGrossProfit,
            'recentActivity': uiAct,
          };
        });
      }
    } catch (e) {
      debugPrint('Dashboard: Error loading local stats: $e');
    }
  }

  Future<void> _syncAllData({bool force = false}) async {
    if (_isSyncing) return;
    if (!force &&
        _lastSyncCompletedAt != null &&
        DateTime.now().difference(_lastSyncCompletedAt!) <
            const Duration(seconds: 15)) {
      await _loadStats();
      return;
    }

    if (mounted) {
      setState(() => _isSyncing = true);
    }

    try {
      // 1. Refresh permissions & branches in parallel
      await Future.wait([
        ApiService.refreshCurrentUserPermissions(),
        ApiService.fetchBranches(),
      ]);
      if (mounted) {
        await Future.wait([
          _loadBusinessType(),
          _loadCurrentBranch(),
        ]);
      }

      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');

      // 2. Upload any unsynced local records concurrently
      await Future.wait([
        ProductApiService.uploadUnsyncedProducts(),
        ProductApiService.uploadUnsyncedCustomers(),
        if (_showServiceFeatures) ProductApiService.uploadUnsyncedServices(),
        if (_showServiceFeatures)
          ProductApiService.uploadUnsyncedServiceRecords(),
        if (_showServiceFeatures)
          ProductApiService.uploadUnsyncedServiceRequests(),
        ProductApiService.uploadUnsyncedPurchases(),
        ProductApiService.uploadUnsyncedSales(),
      ]);

      // 3. Fetch core catalog & sales data concurrently from backend
      final now = DateTime.now();
      final todayStr = DateFormat('yyyy-MM-dd').format(now);

      final productFuture = ProductApiService.fetchProductsFromBackend(
        branchId: branchId,
      );
      final categoryFuture = ProductApiService.fetchCategoriesFromBackend();
      final unitFuture = ProductApiService.fetchUnitsFromBackend();
      final customerFuture = ProductApiService.fetchCustomersFromBackend();
      final salesFuture = ProductApiService.fetchSalesFromBackend(
        branchId: branchId,
      );
      final expensesFuture = ProductApiService.fetchExpenses(
        branchId: branchId,
      );
      final profitFuture = ProductApiService.fetchProfitReport(
        dateRange: 'custom',
        fromDate: todayStr,
        toDate: todayStr,
        branchId: branchId,
      );

      final productResult = await productFuture;
      final categoryResult = await categoryFuture;
      final unitResult = await unitFuture;
      final customerResult = await customerFuture;
      final salesResult = await salesFuture;
      final expensesResult = await expensesFuture;
      final profitResult = await profitFuture;

      // 4. Persist synced catalog data into SQLite
      if (productResult.isSuccess && productResult.data != null) {
        await DatabaseHelper().syncProductsFromBackend(
          productResult.data!,
          branchId: branchId,
          purgeMissing: true,
        );
      }
      if (categoryResult.isSuccess && categoryResult.data != null) {
        await DatabaseHelper().syncProductCategoriesFromBackend(
          categoryResult.data!,
        );
      }
      if (unitResult.isSuccess && unitResult.data != null) {
        await DatabaseHelper().syncUnitsFromBackend(unitResult.data!);
      }
      if (customerResult.isSuccess && customerResult.data != null) {
        await DatabaseHelper().syncCustomersFromBackend(customerResult.data!);
      }

      if (_showServiceFeatures) {
        final sFuture = ProductApiService.fetchServicesFromBackend();
        final srFuture = ProductApiService.fetchServiceRecordsFromBackend();
        final sreqFuture = ProductApiService.fetchServiceRequestsFromBackend();
        final scFuture = ProductApiService.fetchServiceCategoriesFromBackend();

        final sRes = await sFuture;
        final srRes = await srFuture;
        final sreqRes = await sreqFuture;
        final scRes = await scFuture;
        if (sRes.isSuccess && sRes.data != null) {
          await DatabaseHelper().syncServicesFromBackend(sRes.data!);
        }
        if (srRes.isSuccess && srRes.data != null) {
          await DatabaseHelper().syncServiceRecordsFromBackend(srRes.data!);
        }
        if (sreqRes.isSuccess && sreqRes.data != null) {
          await DatabaseHelper().syncServiceRequestsFromBackend(sreqRes.data!);
        }
        if (scRes.isSuccess && scRes.data != null) {
          await DatabaseHelper().syncServiceCategoriesFromBackend(scRes.data!);
        }
      }

      // 5. Process sales
      List<dynamic> salesList = [];
      if (salesResult.isSuccess && salesResult.data != null) {
        final resData = salesResult.data!;
        final dynamic salesData = resData['data'];
        if (salesData is List) {
          salesList = salesData;
        } else if (salesData is Map && salesData['data'] is List) {
          salesList = salesData['data'];
        }
        try {
          await DatabaseHelper().saveSales(
            salesList,
            branchId: branchId,
            purgeMissing: true,
          );
        } catch (e) {
          debugPrint('DashboardSync: Error saving sales to SQLite: $e');
        }
      }

      // 6. Process expenses & profit
      double todayExpenses = _stats['todayExpenses'] as double? ?? 0.0;
      if (expensesResult.isSuccess && expensesResult.data != null) {
        final dynamic expensesData = expensesResult.data!['data'];
        if (expensesData is List) {
          double calcExpenses = 0.0;
          for (final exp in expensesData) {
            final expDateStr = exp['expense_date']?.toString() ?? '';
            if (expDateStr.isNotEmpty) {
              try {
                final parsedDate = ThemeHelper.parseDateSafely(expDateStr);
                if (parsedDate.year == now.year &&
                    parsedDate.month == now.month &&
                    parsedDate.day == now.day) {
                  calcExpenses +=
                      double.tryParse(exp['amount']?.toString() ?? '') ?? 0.0;
                }
              } catch (_) {
                if (expDateStr.startsWith(todayStr)) {
                  calcExpenses +=
                      double.tryParse(exp['amount']?.toString() ?? '') ?? 0.0;
                }
              }
            }
          }
          todayExpenses = calcExpenses;
        }
      }

      double todayNetProfit = _stats['todayNetProfit'] as double? ?? 0.0;
      double todayGrossProfit = _stats['todayGrossProfit'] as double? ?? 0.0;
      if (profitResult.isSuccess && profitResult.data != null) {
        final profitData = profitResult.data!['profit_data'];
        if (profitData is Map) {
          todayNetProfit =
              double.tryParse(profitData['net_profit']?.toString() ?? '') ??
              0.0;
          todayGrossProfit =
              double.tryParse(profitData['gross_profit']?.toString() ?? '') ??
              0.0;
        }
      }

      await _loadStats();
      if (mounted) {
        setState(() {
          _stats['todayExpenses'] = todayExpenses;
          _stats['todayNetProfit'] = todayNetProfit;
          _stats['todayGrossProfit'] = todayGrossProfit;
        });
      }
      _lastSyncCompletedAt = DateTime.now();
    } catch (e) {
      debugPrint('DashboardSync: Sync error: $e');
    } finally {
      if (mounted) {
        setState(() => _isSyncing = false);
      }
    }
  }

  Future<void> _loadBranchInfo() => _loadCurrentBranch();

  Future<void> _loadCurrentBranch() async {
    final prefs = await SharedPreferences.getInstance();
    String? storedBranch = prefs.getString('current_branch_name');
    int? storedBranchId = prefs.getInt('current_branch_id');
    if (storedBranch != null && storedBranchId != null) {
      setState(() {
        _currentBranchName = storedBranch;
        _currentBranchId = storedBranchId;
      });
    } else {
      // Default to database's main branch if not set
      final mainBranch = await DatabaseHelper().getBranch();
      if (mainBranch != null) {
        setState(() {
          _currentBranchName = mainBranch.name;
          _currentBranchId = mainBranch.id;
        });
        prefs.setString('current_branch_name', mainBranch.name);
        prefs.setInt('current_branch_id', mainBranch.id);
      }
    }
  }

  Future<void> _showBranchPicker() async {
    final branches = await DatabaseHelper().getAllBranches();

    if (!mounted) return;
    showModalBottomSheet(
      context: context,
      backgroundColor: ThemeHelper.bgColor(context),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                margin: const EdgeInsets.only(top: 12, bottom: 8),
                height: 4,
                width: 40,
                decoration: BoxDecoration(
                  color: ThemeHelper.dividerColor(context),
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(16.0),
                child: Row(
                  children: [
                    Icon(
                      Icons.storefront,
                      color: ThemeHelper.textColor(context),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      'Select Branch',
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                        color: ThemeHelper.textColor(context),
                      ),
                    ),
                  ],
                ),
              ),
              Divider(color: ThemeHelper.dividerColor(context), height: 1),
              if (branches.isEmpty)
                Padding(
                  padding: const EdgeInsets.all(32.0),
                  child: Text(
                    'No branches found.',
                    style: TextStyle(color: ThemeHelper.textMuted(context)),
                  ),
                )
              else
                ListView.builder(
                  shrinkWrap: true,
                  itemCount: branches.length,
                  itemBuilder: (context, index) {
                    final b = branches[index];
                    final isSelected = b.name == _currentBranchName;
                    return ListTile(
                      leading: Icon(
                        Icons.store,
                        color:
                            isSelected
                                ? AppColors.primaryBlue
                                : ThemeHelper.textMuted(context),
                      ),
                      title: Text(
                        b.name,
                        style: TextStyle(
                          color: ThemeHelper.textColor(context),
                          fontWeight:
                              isSelected ? FontWeight.bold : FontWeight.normal,
                        ),
                      ),
                      trailing:
                          isSelected
                              ? const Icon(
                                Icons.check_circle,
                                color: AppColors.primaryBlue,
                              )
                              : null,
                      onTap: () async {
                        final prefs = await SharedPreferences.getInstance();
                        await prefs.setString('current_branch_name', b.name);
                        await prefs.setInt('current_branch_id', b.id);
                        setState(() {
                          _currentBranchName = b.name;
                          _currentBranchId = b.id;
                        });
                        await _loadStats(); // Update UI stats immediately from SQLite
                        _syncAllData(); // Trigger update for this branch in the background
                        if (context.mounted) Navigator.pop(context);
                      },
                    );
                  },
                ),
              const SizedBox(height: 16),
            ],
          ),
        );
      },
    );
  }

  void _showStockAlertsModal() {
    final isSw = Localizations.localeOf(context).languageCode == 'sw';
    final isDark = ThemeHelper.isDark(context);
    final cardBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    final List<Map<String, dynamic>> lowStockList =
        List<Map<String, dynamic>>.from(_stats['lowStockItemsList'] ?? []);

    final int lowStockCount = (_stats['lowStockCount'] as num?)?.toInt() ?? 0;
    final int outOfStockCount =
        (_stats['outOfStockCount'] as num?)?.toInt() ?? 0;
    final int totalAlerts =
        lowStockList.isNotEmpty
            ? lowStockList.length
            : (lowStockCount + outOfStockCount);

    showDialog(
      context: context,
      builder: (context) {
        return Dialog(
          backgroundColor: cardBg,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          child: Container(
            width: 440,
            constraints: const BoxConstraints(maxHeight: 520),
            padding: const EdgeInsets.all(20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Header
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEF4444).withValues(alpha: 0.12),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.notifications_active_rounded,
                        color: Color(0xFFEF4444),
                        size: 22,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            isSw
                                ? 'Tahadhari za Stoko (Stock Alerts)'
                                : 'Stock Alerts',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.bold,
                              color: textColor,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            totalAlerts > 0
                                ? (isSw
                                    ? '$totalAlerts bidhaa zinahitaji kuongezwa stoko'
                                    : '$totalAlerts items need restocking')
                                : (isSw
                                    ? 'Hakuna tahadhari za stoko kwa sasa'
                                    : 'No stock alerts at the moment'),
                            style: TextStyle(fontSize: 12, color: textMuted),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      icon: Icon(Icons.close, color: textMuted, size: 20),
                      onPressed: () => Navigator.pop(context),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                Divider(color: ThemeHelper.dividerColor(context), height: 1),
                const SizedBox(height: 12),

                // Content
                if (lowStockList.isEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 36),
                    child: Center(
                      child: Column(
                        children: [
                          const Icon(
                            Icons.check_circle_outline_rounded,
                            color: Color(0xFF10B981),
                            size: 48,
                          ),
                          const SizedBox(height: 12),
                          Text(
                            isSw
                                ? 'Stoko ipo vizuri! Hakuna bidhaa iliyopungua.'
                                : 'Stock is healthy! No low stock items.',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                              color: textColor,
                            ),
                          ),
                        ],
                      ),
                    ),
                  )
                else
                  Flexible(
                    child: ListView.separated(
                      shrinkWrap: true,
                      itemCount: lowStockList.length,
                      separatorBuilder: (_, __) => const SizedBox(height: 8),
                      itemBuilder: (context, index) {
                        final item = lowStockList[index];
                        final name = item['name']?.toString() ?? 'Product';
                        final currentStock = item['current_stock'] ?? 0;
                        final minStock = item['min_stock'] ?? 5;
                        final status =
                            item['status']?.toString() ?? 'Low Stock';
                        final isOutOfStock =
                            status.contains('Out') ||
                            (currentStock is num && currentStock <= 0);

                        return Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color:
                                isOutOfStock
                                    ? const Color(
                                      0xFFEF4444,
                                    ).withValues(alpha: 0.08)
                                    : const Color(
                                      0xFFF97316,
                                    ).withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(
                              color:
                                  isOutOfStock
                                      ? const Color(
                                        0xFFEF4444,
                                      ).withValues(alpha: 0.2)
                                      : const Color(
                                        0xFFF97316,
                                      ).withValues(alpha: 0.2),
                            ),
                          ),
                          child: Row(
                            children: [
                              Icon(
                                isOutOfStock
                                    ? Icons.warning_amber_rounded
                                    : Icons.error_outline_rounded,
                                color:
                                    isOutOfStock
                                        ? const Color(0xFFEF4444)
                                        : const Color(0xFFF97316),
                                size: 22,
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      name,
                                      style: TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.bold,
                                        color: textColor,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      isSw
                                          ? 'Stoko Iliyobaki: $currentStock pcs  |  Min: $minStock pcs'
                                          : 'Stock Level: $currentStock pcs  |  Min: $minStock pcs',
                                      style: TextStyle(
                                        fontSize: 11,
                                        color: textMuted,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color:
                                      isOutOfStock
                                          ? const Color(0xFFEF4444)
                                          : const Color(0xFFF97316),
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  isOutOfStock
                                      ? (isSw ? 'Imeisha' : 'Out of Stock')
                                      : (isSw ? 'Imepungua' : 'Low Stock'),
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 10,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        );
                      },
                    ),
                  ),

                const SizedBox(height: 16),
                Divider(color: ThemeHelper.dividerColor(context), height: 1),
                const SizedBox(height: 12),

                // Action Button
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: () {
                      Navigator.pop(context);
                      setState(() {
                        _currentIndex = 2;
                        _inventoryStockFilter = 'Low / Out';
                        _inventoryTypeFilter = 'All';
                        _inventoryCategoryFilter = 'All';
                      });
                    },
                    icon: const Icon(Icons.inventory_2_outlined, size: 18),
                    label: Text(
                      isSw
                          ? 'Fungua Inventory (Kagua Stoko)'
                          : 'Open Inventory (View Stock)',
                    ),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF10B981),
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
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

  Future<void> _logout() async {
    bool? confirm = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            title: const Text('Logout'),
            content: const Text('Are you sure you want to log out?'),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Cancel'),
              ),
              TextButton(
                onPressed: () => Navigator.pop(context, true),
                child: const Text(
                  'Logout',
                  style: TextStyle(color: Colors.red),
                ),
              ),
            ],
          ),
    );

    if (confirm == true) {
      await DatabaseHelper().clearOwner();
      if (!mounted) return;
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (context) => const WelcomePage()),
        (route) => false,
      );
    }
  }

  void _showLanguageSelector() {
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          backgroundColor: ThemeHelper.cardColor(context),
          title: Text(
            'Chagua Lugha / Choose Language',
            style: TextStyle(color: ThemeHelper.textColor(context)),
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ListTile(
                title: Text(
                  'English 🇺🇸',
                  style: TextStyle(color: ThemeHelper.textColor(context)),
                ),
                onTap: () async {
                  localeNotifier.value = const Locale('en', '');
                  final prefs = await SharedPreferences.getInstance();
                  await prefs.setString('app_language_code', 'en');
                  if (context.mounted) Navigator.pop(context);
                },
              ),
              ListTile(
                title: Text(
                  'Kiswahili 🇹🇿',
                  style: TextStyle(color: ThemeHelper.textColor(context)),
                ),
                onTap: () async {
                  localeNotifier.value = const Locale('sw', '');
                  final prefs = await SharedPreferences.getInstance();
                  await prefs.setString('app_language_code', 'sw');
                  if (context.mounted) Navigator.pop(context);
                },
              ),
            ],
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      child: LayoutBuilder(
        builder: (context, constraints) {
          final isDesktop = constraints.maxWidth >= 800;
          _visitedTabs.add(_currentIndex);

          Widget pageContent;
          if (isDesktop) {
            pageContent = SafeArea(
              bottom: false,
              child: _buildTabContent(_currentIndex, isDesktop),
            );
            if (_currentIndex != 0 && _currentIndex != 2) {
              pageContent = Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 1400),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 24.0),
                    child: pageContent,
                  ),
                ),
              );
            }
          } else {
            pageContent = SafeArea(
              bottom: false,
              child: IndexedStack(
                index: _currentIndex,
                children: List.generate(5, (index) {
                  if (!_visitedTabs.contains(index)) {
                    return const SizedBox.shrink();
                  }
                  return _buildTabContent(index, isDesktop);
                }),
              ),
            );
          }

          return Scaffold(
            backgroundColor:
                isDesktop
                    ? (ThemeHelper.isDark(context)
                        ? const Color(0xFF0F172A)
                        : const Color(0xFFF8FAFC))
                    : ThemeHelper.bgColor(context),
            drawer: isDesktop ? null : _buildDrawer(),
            body:
                isDesktop
                    ? Row(
                      children: [
                        ValueListenableBuilder<int>(
                          valueListenable:
                              OrderNotificationService().unreadCountNotifier,
                          builder: (context, unreadCount, child) {
                            return DesktopSidebar(
                              currentIndex: _currentIndex,
                              onTabSelected: (index) {
                                setState(() {
                                  _currentIndex = index;
                                  if (index == 2) {
                                    _inventoryStockFilter = null;
                                    _inventoryTypeFilter = null;
                                    _inventoryCategoryFilter = null;
                                  }
                                });
                              },
                              ownerName: _ownerName,
                              businessType: _businessType,
                              hasPermission: _hasPermission,
                              unreadCount: unreadCount,
                            );
                          },
                        ),
                        Expanded(child: pageContent),
                      ],
                    )
                    : pageContent,
            bottomNavigationBar: isDesktop ? null : _buildBottomNavBar(),
          );
        },
      ),
    );
  }

  Widget _buildTabContent(int index, bool isDesktop) {
    switch (index) {
      case 4:
        return MorePage(
          onProfileUpdated: () {
            _loadBusinessType();
            _loadStats();
          },
        );
      case 3:
        return const ReportsHubPage(showDesktopSidebar: false);
      case 2:
        return _businessType == 'service'
            ? (_showServiceFeatures
                ? const ServiceRecordsPage()
                : _buildDashboardContent(isDesktop: isDesktop))
            : InventoryPage(
                branchId: _currentBranchId,
                initialStockFilter: _inventoryStockFilter,
                initialTypeFilter: _inventoryTypeFilter,
                initialCategoryFilter: _inventoryCategoryFilter,
                showDesktopSidebar: false,
              );
      case 1:
        return const SalesPage(showDesktopSidebar: false);
      case 0:
      default:
        return _buildDashboardContent(isDesktop: isDesktop);
    }
  }

  Widget _buildDashboardContent({bool isDesktop = false}) {
    if (isDesktop) {
      return _buildDesktopDashboardLayout();
    }

    final List<Widget> children = [];
    children.add(const SizedBox(height: 12));
    children.add(_buildGreetingHeader());

    Widget? heroCard;
    Widget? quickActions;
    Widget? metricsGrid;
    Widget? chartsSection;
    Widget? recentActivity;

    bool hasVisibleSections = false;
    for (final section in _sectionsOrder) {
      if (!_enabledSections.contains(section)) continue;
      hasVisibleSections = true;

      if (section == 'hero' && _hasPermission('manage_sales')) {
        heroCard = _buildHeroCard();
      } else if (section == 'actions') {
        quickActions = _buildQuickActions();
      } else if (section == 'metrics') {
        metricsGrid = _buildMetricsGrid(isDesktop: isDesktop);
      } else if (section == 'charts' && _hasPermission('manage_sales')) {
        chartsSection = _buildChartsSection();
      } else if (section == 'activity' &&
          (_hasPermission('manage_sales') ||
              _hasPermission('manage_expenses') ||
              _hasPermission('manage_purchases'))) {
        recentActivity = _buildRecentActivity();
      }
    }

    if (isDesktop && (chartsSection != null && recentActivity != null)) {
      if (heroCard != null) {
        children.add(const SizedBox(height: 20));
        children.add(heroCard);
      }
      if (quickActions != null) {
        children.add(const SizedBox(height: 24));
        children.add(quickActions);
      }
      if (metricsGrid != null) {
        children.add(const SizedBox(height: 24));
        children.add(metricsGrid);
      }
      children.add(const SizedBox(height: 24));
      children.add(
        Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(flex: 3, child: chartsSection),
            const SizedBox(width: 24),
            Expanded(flex: 2, child: recentActivity),
          ],
        ),
      );
    } else {
      for (final section in _sectionsOrder) {
        if (!_enabledSections.contains(section)) continue;

        if (section == 'hero' && heroCard != null) {
          children.add(const SizedBox(height: 20));
          children.add(heroCard);
        } else if (section == 'actions' && quickActions != null) {
          children.add(const SizedBox(height: 24));
          children.add(quickActions);
        } else if (section == 'metrics' && metricsGrid != null) {
          children.add(const SizedBox(height: 24));
          children.add(metricsGrid);
        } else if (section == 'charts' && chartsSection != null) {
          children.add(const SizedBox(height: 24));
          children.add(chartsSection);
        } else if (section == 'activity' && recentActivity != null) {
          children.add(const SizedBox(height: 24));
          children.add(recentActivity);
        }
      }
    }

    if (!hasVisibleSections) {
      children.add(const SizedBox(height: 48));
      children.add(
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 24.0),
          child: Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: ThemeHelper.cardColor(context),
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: ThemeHelper.dividerColor(context)),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.dashboard_customize_outlined,
                  size: 48,
                  color:
                      ThemeHelper.isDark(context)
                          ? const Color(0xFF3B82F6)
                          : const Color(0xFF2563EB),
                ),
                const SizedBox(height: 16),
                Text(
                  Localizations.localeOf(context).languageCode == 'sw'
                      ? 'Dashboard Ipo Wazi'
                      : 'Dashboard is Empty',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w900,
                    color: ThemeHelper.textColor(context),
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  Localizations.localeOf(context).languageCode == 'sw'
                      ? 'Umezima sehemu zote za dashibodi. Sanidi hapa chini ili kuzionyesha tena.'
                      : 'You have disabled all dashboard sections. Customize below to show them again.',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 12,
                    color: ThemeHelper.textMuted(context),
                  ),
                ),
                const SizedBox(height: 20),
                ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF2563EB),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(
                      horizontal: 24,
                      vertical: 12,
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  onPressed: _showEditQuickActionsDialog,
                  icon: const Icon(Icons.edit_outlined, size: 16),
                  label: Text(
                    Localizations.localeOf(context).languageCode == 'sw'
                        ? 'Sanidi Dashboard'
                        : 'Customize Dashboard',
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    }

    children.add(const SizedBox(height: 30));

    return Column(
      children: [
        // Top App Bar
        _buildAppBar(),

        // Scrollable Content
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => _syncAllData(force: true),
            color: const Color(0xFF34D399),
            child: SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: children,
              ),
            ),
          ),
        ),
      ],
    );
  }

  // ---------------------------------------------------------
  // DESKTOP DASHBOARD LAYOUT (Matching user mockup)
  // ---------------------------------------------------------
  Widget _buildDesktopDashboardLayout() {
    return Column(
      children: [
        // 1. Top Desktop Navigation Header Bar
        _buildDesktopTopHeader(),

        // 2. Scrollable Body Canvas
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => _syncAllData(force: true),
            color: const Color(0xFF10B981),
            child: SingleChildScrollView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Row 1: Greeting + Action Bar
                  _buildDesktopGreetingRow(),
                  const SizedBox(height: 20),

                  // Row 2: 5 KPI Metrics Cards
                  _buildDesktop5MetricsRow(),
                  const SizedBox(height: 20),

                  // Row 3: Sales Overview (62% width) + Recent Activity (38% width)
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        flex: 62,
                        child: _buildDesktopSalesOverviewCard(),
                      ),
                      const SizedBox(width: 20),
                      Expanded(
                        flex: 38,
                        child: _buildDesktopRecentActivityCard(),
                      ),
                    ],
                  ),
                  const SizedBox(height: 20),

                  // Row 4: Quick Actions Bar
                  _buildDesktopQuickActionsBar(),
                  const SizedBox(height: 20),

                  // Row 5: Low Stock Items Table (50% width) + Top Selling Products Table (50% width)
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        flex: 50,
                        child: _buildDesktopLowStockTableCard(),
                      ),
                      const SizedBox(width: 20),
                      Expanded(
                        flex: 50,
                        child: _buildDesktopTopSellingTableCard(),
                      ),
                    ],
                  ),
                  const SizedBox(height: 30),
                ],
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildDesktopTopHeader() {
    final isDark = ThemeHelper.isDark(context);
    final bgColor = isDark ? const Color(0xFF0F172A) : Colors.white;
    final dividerColor = ThemeHelper.dividerColor(context);
    final textColor = ThemeHelper.textColor(context);

    final ownerInitials =
        _ownerName.isNotEmpty
            ? _ownerName
                .split(' ')
                .map((e) => e.isNotEmpty ? e[0] : '')
                .take(2)
                .join()
                .toUpperCase()
            : 'PK';

    return Container(
      height: 64,
      padding: const EdgeInsets.symmetric(horizontal: 24),
      decoration: BoxDecoration(
        color: bgColor,
        border: Border(
          bottom: BorderSide(
            color: dividerColor.withValues(alpha: 0.6),
            width: 1,
          ),
        ),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          // Left Search Field
          Flexible(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Container(
                height: 40,
                padding: const EdgeInsets.symmetric(horizontal: 12),
                decoration: BoxDecoration(
                  color:
                      isDark
                          ? const Color(0xFF1E293B)
                          : const Color(0xFFF8FAFC),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: dividerColor, width: 1),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.search_rounded,
                      size: 20,
                      color: ThemeHelper.textMuted(context),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: TextField(
                        decoration: InputDecoration(
                          hintText:
                              'Search products, customers, invoices, or scan barcode...',
                          hintStyle: TextStyle(
                            fontSize: 13,
                            color: ThemeHelper.textMuted(context),
                          ),
                          border: InputBorder.none,
                          isDense: true,
                          contentPadding: EdgeInsets.zero,
                        ),
                        style: TextStyle(fontSize: 13, color: textColor),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color:
                            isDark
                                ? const Color(0xFF334155)
                                : const Color(0xFFE2E8F0),
                        borderRadius: BorderRadius.circular(5),
                      ),
                      child: Text(
                        'Ctrl K',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: ThemeHelper.textMuted(context),
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.all(4),
                      decoration: BoxDecoration(
                        color:
                            isDark
                                ? const Color(0xFF334155)
                                : const Color(0xFFE2E8F0),
                        borderRadius: BorderRadius.circular(5),
                      ),
                      child: Icon(
                        Icons.qr_code_scanner_rounded,
                        size: 16,
                        color: ThemeHelper.textMuted(context),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),

          // Right Controls
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Branch Chip
              InkWell(
                onTap: _showBranchPicker,
                borderRadius: BorderRadius.circular(20),
                child: Container(
                  constraints: const BoxConstraints(maxWidth: 160),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color:
                        isDark
                            ? const Color(0xFF1E293B)
                            : const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: dividerColor, width: 1),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.location_on_rounded,
                        size: 15,
                        color: Color(0xFF3B82F6),
                      ),
                      const SizedBox(width: 6),
                      Flexible(
                        child: Text(
                          _currentBranchName.isNotEmpty
                              ? _currentBranchName
                              : 'Main Branch',
                          style: TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w600,
                            color: textColor,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        Icons.arrow_drop_down_rounded,
                        size: 18,
                        color: ThemeHelper.textMuted(context),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 10),

              // Online Status
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 5,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFF10B981).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Row(
                  children: [
                    CircleAvatar(radius: 4, backgroundColor: Color(0xFF10B981)),
                    SizedBox(width: 6),
                    Text(
                      'Online',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF10B981),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 14),

              // Notification Bell
              InkWell(
                onTap: _showStockAlertsModal,
                borderRadius: BorderRadius.circular(20),
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color:
                            isDark
                                ? const Color(0xFF1E293B)
                                : const Color(0xFFF1F5F9),
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        Icons.notifications_none_rounded,
                        size: 20,
                        color: textColor,
                      ),
                    ),
                    if (((_stats['lowStockCount'] as num?)?.toInt() ?? 0) > 0)
                      Positioned(
                        right: -2,
                        top: -2,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 5,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEF4444),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(
                              color:
                                  isDark
                                      ? const Color(0xFF0F172A)
                                      : Colors.white,
                              width: 1.5,
                            ),
                          ),
                          child: Text(
                            ((_stats['lowStockCount'] as num?)?.toInt() ?? 0) >
                                    99
                                ? '99+'
                                : '${_stats['lowStockCount']}',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 9,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              const SizedBox(width: 16),

              // User Profile Section
              Flexible(
                child: InkWell(
                  onTap: () => setState(() => _currentIndex = 4),
                  borderRadius: BorderRadius.circular(20),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 6,
                      vertical: 4,
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        CircleAvatar(
                          radius: 18,
                          backgroundColor: const Color(0xFFDBEAFE),
                          child: Text(
                            ownerInitials,
                            style: const TextStyle(
                              color: Color(0xFF2563EB),
                              fontWeight: FontWeight.w900,
                              fontSize: 13,
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Flexible(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(
                                _ownerName.isNotEmpty
                                    ? _ownerName
                                    : 'Petson K.',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                  color: textColor,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                              Text(
                                'Administrator',
                                style: TextStyle(
                                  fontSize: 11,
                                  color: ThemeHelper.textMuted(context),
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
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildDesktopGreetingRow() {
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final isDark = ThemeHelper.isDark(context);

    final todayFormatted = DateFormat(
      'EEEE, d MMMM yyyy',
    ).format(DateTime.now());
    final ownerNameText = _ownerName.isNotEmpty ? _ownerName : 'Petson';

    return Wrap(
      alignment: WrapAlignment.spaceBetween,
      crossAxisAlignment: WrapCrossAlignment.center,
      spacing: 16,
      runSpacing: 12,
      children: [
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Flexible(
                  child: Text(
                    'Good Morning, $ownerNameText!',
                    style: TextStyle(
                      fontSize: 22,
                      fontWeight: FontWeight.w800,
                      color: textColor,
                      letterSpacing: -0.5,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                const SizedBox(width: 8),
                const Text('👋', style: TextStyle(fontSize: 20)),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              "Here's what's happening in your business today.",
              style: TextStyle(fontSize: 13, color: textMuted),
            ),
          ],
        ),
        Wrap(
          crossAxisAlignment: WrapCrossAlignment.center,
          spacing: 12,
          runSpacing: 8,
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: isDark ? const Color(0xFF1E293B) : Colors.white,
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: ThemeHelper.dividerColor(context)),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    Icons.calendar_today_rounded,
                    size: 15,
                    color: Color(0xFF64748B),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    todayFormatted,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: textColor,
                    ),
                  ),
                ],
              ),
            ),
            ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF10B981),
                foregroundColor: Colors.white,
                elevation: 0,
                padding: const EdgeInsets.symmetric(
                  horizontal: 18,
                  vertical: 14,
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              onPressed: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(builder: (context) => const AddSalePage()),
                );
              },
              icon: const Icon(Icons.add_rounded, size: 18),
              label: const Text(
                'New Sale (POS)',
                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13.5),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildDesktop5MetricsRow() {
    final todayRev = (_stats['todayRevenue'] as num?)?.toDouble() ?? 0.0;
    final yesterdayRev =
        (_stats['yesterdayRevenue'] as num?)?.toDouble() ?? 0.0;
    final todayOrd = (_stats['todayOrdersCount'] as num?)?.toInt() ?? 0;
    final lowStock = (_stats['lowStockCount'] as num?)?.toInt() ?? 0;
    final outOfStock = (_stats['outOfStockCount'] as num?)?.toInt() ?? 0;
    final totalCust = (_stats['totalCustomers'] as num?)?.toInt() ?? 0;

    final revTrend =
        yesterdayRev > 0
            ? '${(((todayRev - yesterdayRev) / yesterdayRev) * 100).toStringAsFixed(0)}% vs yesterday'
            : (todayRev > 0 ? '+100% vs yesterday' : '0% vs yesterday');
    final isRevPos = todayRev >= yesterdayRev;

    return Row(
      children: [
        Expanded(
          child: _buildDesktopMetricCard(
            title: "Today's Sales",
            value: 'TZS ${NumberFormat('#,###').format(todayRev.toInt())}',
            trendText: revTrend,
            isPositive: isRevPos,
            icon: Icons.account_balance_wallet_rounded,
            iconBg: const Color(0xFFD1FAE5),
            iconColor: const Color(0xFF10B981),
            barColor: const Color(0xFF10B981),
            onTap: () {
              setState(() {
                _currentIndex = 1; // Sales / Transactions tab
              });
            },
          ),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: _buildDesktopMetricCard(
            title: 'Total Orders',
            value: '$todayOrd',
            trendText: todayOrd > 0 ? 'Active sales today' : 'No sales today',
            isPositive: todayOrd > 0,
            icon: Icons.shopping_cart_rounded,
            iconBg: const Color(0xFFDBEAFE),
            iconColor: const Color(0xFF3B82F6),
            barColor: const Color(0xFF3B82F6),
            onTap: () {
              setState(() {
                _currentIndex = 1; // Sales / Transactions tab
              });
            },
          ),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: _buildDesktopMetricCard(
            title: 'Low Stock Items',
            value: '$lowStock',
            trendText: lowStock > 0 ? 'Stock low' : 'Stock healthy',
            isPositive: lowStock == 0,
            icon: Icons.inventory_2_rounded,
            iconBg: const Color(0xFFFFEDD5),
            iconColor: const Color(0xFFF97316),
            barColor: const Color(0xFFF97316),
            onTap: () {
              setState(() {
                _currentIndex = 2; // Inventory tab
                _inventoryStockFilter = 'low';
              });
            },
          ),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: _buildDesktopMetricCard(
            title: 'Out of Stock',
            value: '$outOfStock',
            trendText: outOfStock > 0 ? 'Needs attention' : 'All in stock',
            isPositive: outOfStock == 0,
            icon: Icons.warning_amber_rounded,
            iconBg: const Color(0xFFFEE2E2),
            iconColor: const Color(0xFFEF4444),
            barColor: const Color(0xFFEF4444),
            onTap: () {
              setState(() {
                _currentIndex = 2; // Inventory tab
                _inventoryStockFilter = 'out_of_stock';
              });
            },
          ),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: _buildDesktopMetricCard(
            title: 'Total Customers',
            value: '$totalCust',
            trendText: '$totalCust registered',
            isPositive: true,
            icon: Icons.people_alt_rounded,
            iconBg: const Color(0xFFF3E8FF),
            iconColor: const Color(0xFFA855F7),
            barColor: const Color(0xFFA855F7),
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const CustomersPage()),
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _buildDesktopMetricCard({
    required String title,
    required String value,
    required String trendText,
    required bool isPositive,
    required IconData icon,
    required Color iconBg,
    required Color iconColor,
    required Color barColor,
    VoidCallback? onTap,
  }) {
    final isDark = ThemeHelper.isDark(context);
    final cardBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return Material(
      color: Colors.transparent,
      borderRadius: BorderRadius.circular(12),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: cardBg,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: ThemeHelper.dividerColor(context)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Container(
                    width: 36,
                    height: 36,
                    decoration: BoxDecoration(
                      color: iconBg,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Icon(icon, color: iconColor, size: 18),
                  ),
                  Flexible(
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        Container(
                          width: 4,
                          height: 12,
                          decoration: BoxDecoration(
                            color: barColor.withValues(alpha: 0.3),
                            borderRadius: BorderRadius.circular(2),
                          ),
                        ),
                        const SizedBox(width: 2),
                        Container(
                          width: 4,
                          height: 18,
                          decoration: BoxDecoration(
                            color: barColor.withValues(alpha: 0.6),
                            borderRadius: BorderRadius.circular(2),
                          ),
                        ),
                        const SizedBox(width: 2),
                        Container(
                          width: 4,
                          height: 26,
                          decoration: BoxDecoration(
                            color: barColor,
                            borderRadius: BorderRadius.circular(2),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Text(
                title,
                style: TextStyle(
                  fontSize: 12,
                  color: textMuted,
                  fontWeight: FontWeight.w500,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 4),
              Text(
                value,
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w800,
                  color: textColor,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: 6),
              Row(
                children: [
                  Icon(
                    isPositive
                        ? Icons.arrow_drop_up_rounded
                        : Icons.arrow_drop_down_rounded,
                    size: 16,
                    color:
                        isPositive
                            ? const Color(0xFF10B981)
                            : const Color(0xFFEF4444),
                  ),
                  Expanded(
                    child: Text(
                      trendText,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color:
                            isPositive
                                ? const Color(0xFF10B981)
                                : const Color(0xFFEF4444),
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildDesktopSalesOverviewCard() {
    final isDark = ThemeHelper.isDark(context);
    final cardBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    final weeklySalesList =
        (_stats['weeklySales'] as List<dynamic>?)
            ?.map((e) => (e as num).toDouble())
            .toList() ??
        [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
    final totalWeeklySales = weeklySalesList.reduce((a, b) => a + b);

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Sales Overview',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: textColor,
                ),
              ),
              PopupMenuButton<String>(
                initialValue: _salesOverviewPeriod,
                tooltip: 'Select Period',
                onSelected: (String newValue) {
                  if (_salesOverviewPeriod != newValue) {
                    setState(() {
                      _salesOverviewPeriod = newValue;
                    });
                    _loadStats();
                  }
                },
                itemBuilder:
                    (BuildContext context) => <PopupMenuEntry<String>>[
                      const PopupMenuItem<String>(
                        value: 'This Week',
                        child: Text('This Week'),
                      ),
                      const PopupMenuItem<String>(
                        value: 'This Month',
                        child: Text('This Month'),
                      ),
                      const PopupMenuItem<String>(
                        value: 'This Year',
                        child: Text('This Year'),
                      ),
                    ],
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    border: Border.all(
                      color: ThemeHelper.dividerColor(context),
                    ),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    children: [
                      Text(
                        _salesOverviewPeriod,
                        style: TextStyle(fontSize: 12, color: textColor),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        Icons.keyboard_arrow_down_rounded,
                        size: 16,
                        color: textMuted,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Text(
                'TZS ${NumberFormat('#,###').format(totalWeeklySales.toInt())}',
                style: TextStyle(
                  fontSize: 22,
                  fontWeight: FontWeight.w900,
                  color: textColor,
                ),
              ),
              const SizedBox(width: 10),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: const Color(0xFF10B981).withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: const Text(
                  'This week sales',
                  style: TextStyle(
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF10B981),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),

          SizedBox(
            height: 180,
            width: double.infinity,
            child: CustomPaint(
              painter: _DesktopLineChartPainter(
                weeklySales: weeklySalesList,
                isDark: isDark,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDesktopRecentActivityCard() {
    final isDark = ThemeHelper.isDark(context);
    final cardBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    final List<Map<String, dynamic>> activities =
        List<Map<String, dynamic>>.from(_stats['recentActivity'] ?? []);

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Recent Activity',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: textColor,
                ),
              ),
              InkWell(
                onTap: () => setState(() => _currentIndex = 1),
                child: const Text(
                  'View All ->',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF2563EB),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          if (activities.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 36),
              child: Center(
                child: Text(
                  'No recent activities recorded yet',
                  style: TextStyle(fontSize: 13, color: textMuted),
                ),
              ),
            )
          else
            ...activities.take(5).map((act) {
              final dt =
                  act['dateTime'] is DateTime
                      ? act['dateTime'] as DateTime
                      : DateTime.tryParse(act['dateTime']?.toString() ?? '') ??
                          DateTime.now();
              final timeStr = DateFormat('hh:mm a').format(dt);
              final type = act['type']?.toString() ?? 'sale';

              IconData icon = Icons.shopping_bag_rounded;
              Color bg = const Color(0xFFD1FAE5);
              Color iconCol = const Color(0xFF10B981);
              Color amtCol = const Color(0xFF10B981);

              if (type == 'expense') {
                icon = Icons.receipt_rounded;
                bg = const Color(0xFFFEE2E2);
                iconCol = const Color(0xFFEF4444);
                amtCol = const Color(0xFFEF4444);
              } else if (type == 'purchase') {
                icon = Icons.shopping_cart_rounded;
                bg = const Color(0xFFDBEAFE);
                iconCol = const Color(0xFF3B82F6);
                amtCol = textColor;
              }

              return _buildActivityItem(
                timeStr,
                icon,
                bg,
                iconCol,
                act['title']?.toString() ?? 'Activity',
                act['subtitle']?.toString() ?? '',
                act['amountText']?.toString() ?? '-',
                amtCol,
              );
            }),
        ],
      ),
    );
  }

  Widget _buildActivityItem(
    String time,
    IconData icon,
    Color bg,
    Color iconCol,
    String title,
    String subtitle,
    String amount,
    Color amountCol,
  ) {
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        children: [
          SizedBox(
            width: 60,
            child: Text(
              time,
              style: TextStyle(
                fontSize: 11,
                color: textMuted,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(color: bg, shape: BoxShape.circle),
            child: Icon(icon, color: iconCol, size: 16),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: textColor,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                Text(
                  subtitle,
                  style: TextStyle(fontSize: 11, color: textMuted),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          Text(
            amount,
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.bold,
              color: amountCol,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDesktopQuickActionsBar() {
    final textColor = ThemeHelper.textColor(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Quick Actions',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
            color: textColor,
          ),
        ),
        const SizedBox(height: 12),
        Row(
          children: [
            Expanded(
              child: _buildDesktopActionBtn(
                'New Sale (POS)',
                Icons.shopping_cart_outlined,
                const Color(0xFFECFDF5),
                const Color(0xFF10B981),
                () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const AddSalePage(),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildDesktopActionBtn(
                'New Purchase',
                Icons.local_shipping_outlined,
                const Color(0xFFEFF6FF),
                const Color(0xFF3B82F6),
                () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const PurchasesPage(),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildDesktopActionBtn(
                'Add Product',
                Icons.inventory_2_outlined,
                const Color(0xFFFFF7ED),
                const Color(0xFFF97316),
                () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const AddItemPage(),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildDesktopActionBtn(
                'Add Customer',
                Icons.person_add_alt_outlined,
                const Color(0xFFF5F3FF),
                const Color(0xFFA855F7),
                () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const CustomersPage(),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildDesktopActionBtn(
                'Record Expense',
                Icons.receipt_long_outlined,
                const Color(0xFFFEF2F2),
                const Color(0xFFEF4444),
                () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const AddExpensePage(),
                    ),
                  );
                },
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: _buildDesktopActionBtn(
                'View Reports',
                Icons.insert_chart_outlined_rounded,
                const Color(0xFFF8FAFC),
                const Color(0xFF64748B),
                () {
                  setState(() => _currentIndex = 3);
                },
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildDesktopActionBtn(
    String title,
    IconData icon,
    Color bg,
    Color color,
    VoidCallback onTap,
  ) {
    return Material(
      color: Colors.transparent,
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 8),
          decoration: BoxDecoration(
            color: bg,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: color.withValues(alpha: 0.2)),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 16, color: color),
              const SizedBox(width: 6),
              Flexible(
                child: Text(
                  title,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: color,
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

  Widget _buildDesktopLowStockTableCard() {
    final isDark = ThemeHelper.isDark(context);
    final cardBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    final List<Map<String, dynamic>> lowStockList =
        List<Map<String, dynamic>>.from(_stats['lowStockItemsList'] ?? []);

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Low Stock Items',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: textColor,
                ),
              ),
              InkWell(
                onTap: () => setState(() => _currentIndex = 2),
                child: const Text(
                  'View All ->',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF2563EB),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Row(
              children: [
                SizedBox(
                  width: 24,
                  child: Text(
                    '#',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                Expanded(
                  flex: 3,
                  child: Text(
                    'Product',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                Expanded(
                  flex: 2,
                  child: Text(
                    'Current Stock',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                Expanded(
                  flex: 2,
                  child: Text(
                    'Min. Stock',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                Expanded(
                  flex: 2,
                  child: Text(
                    'Status',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                SizedBox(
                  width: 60,
                  child: Text(
                    'Action',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 8),

          if (lowStockList.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 24),
              child: Center(
                child: Text(
                  'All inventory items are sufficiently in stock',
                  style: TextStyle(fontSize: 13, color: textMuted),
                ),
              ),
            )
          else
            ...lowStockList.asMap().entries.map((entry) {
              final idx = entry.key + 1;
              final item = entry.value;
              final status = item['status']?.toString() ?? 'Low Stock';
              final isOutOfStock = status.contains('Out');
              final badgeBg =
                  isOutOfStock
                      ? const Color(0xFFFEF2F2)
                      : const Color(0xFFFFF7ED);
              final badgeCol =
                  isOutOfStock
                      ? const Color(0xFFEF4444)
                      : const Color(0xFFF97316);

              return _buildLowStockTableRow(
                '$idx',
                item['name']?.toString() ?? 'Product',
                '${item['current_stock'] ?? 0} pcs',
                '${item['min_stock'] ?? 5} pcs',
                status,
                badgeBg,
                badgeCol,
              );
            }),
        ],
      ),
    );
  }

  Widget _buildLowStockTableRow(
    String num,
    String name,
    String current,
    String min,
    String status,
    Color badgeBg,
    Color badgeColor,
  ) {
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      child: Row(
        children: [
          SizedBox(
            width: 24,
            child: Text(num, style: TextStyle(fontSize: 12, color: textMuted)),
          ),
          Expanded(
            flex: 3,
            child: Row(
              children: [
                Container(
                  width: 24,
                  height: 24,
                  decoration: BoxDecoration(
                    color: const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: const Icon(
                    Icons.inventory_2_outlined,
                    size: 14,
                    color: Color(0xFF64748B),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    name,
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                      color: textColor,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            flex: 2,
            child: Text(
              current,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.bold,
                color: badgeColor,
              ),
            ),
          ),
          Expanded(
            flex: 2,
            child: Text(min, style: TextStyle(fontSize: 12, color: textMuted)),
          ),
          Expanded(
            flex: 2,
            child: Align(
              alignment: Alignment.centerLeft,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
                decoration: BoxDecoration(
                  color: badgeBg,
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  status,
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.bold,
                    color: badgeColor,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ),
          ),
          SizedBox(
            width: 60,
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(
                padding: EdgeInsets.zero,
                minimumSize: const Size(56, 26),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(6),
                ),
              ),
              onPressed: () => setState(() => _currentIndex = 2),
              child: const Text(
                'Update',
                style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.bold),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDesktopTopSellingTableCard() {
    final isDark = ThemeHelper.isDark(context);
    final cardBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    final List<Map<String, dynamic>> topSellingList =
        List<Map<String, dynamic>>.from(_stats['topSellingProductsList'] ?? []);

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: cardBg,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Top Selling Products',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: textColor,
                ),
              ),
              PopupMenuButton<String>(
                initialValue: _topSellingPeriod,
                tooltip: 'Select Period',
                onSelected: (String newValue) {
                  if (_topSellingPeriod != newValue) {
                    setState(() {
                      _topSellingPeriod = newValue;
                    });
                    _loadStats();
                  }
                },
                itemBuilder:
                    (BuildContext context) => <PopupMenuEntry<String>>[
                      const PopupMenuItem<String>(
                        value: 'This Week',
                        child: Text('This Week'),
                      ),
                      const PopupMenuItem<String>(
                        value: 'This Month',
                        child: Text('This Month'),
                      ),
                      const PopupMenuItem<String>(
                        value: 'This Year',
                        child: Text('This Year'),
                      ),
                      const PopupMenuItem<String>(
                        value: 'All Time',
                        child: Text('All Time'),
                      ),
                    ],
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    border: Border.all(
                      color: ThemeHelper.dividerColor(context),
                    ),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Row(
                    children: [
                      Text(
                        _topSellingPeriod,
                        style: TextStyle(fontSize: 12, color: textColor),
                      ),
                      const SizedBox(width: 4),
                      Icon(
                        Icons.keyboard_arrow_down_rounded,
                        size: 16,
                        color: textMuted,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),

          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC),
              borderRadius: BorderRadius.circular(8),
            ),
            child: Row(
              children: [
                SizedBox(
                  width: 24,
                  child: Text(
                    '#',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                Expanded(
                  flex: 4,
                  child: Text(
                    'Product',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                Expanded(
                  flex: 2,
                  child: Text(
                    'Sold',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                  ),
                ),
                Expanded(
                  flex: 3,
                  child: Text(
                    'Revenue',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                      color: textMuted,
                    ),
                    textAlign: TextAlign.right,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 8),

          if (topSellingList.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 24),
              child: Center(
                child: Text(
                  'No sales records to analyze top selling items yet',
                  style: TextStyle(fontSize: 13, color: textMuted),
                ),
              ),
            )
          else
            ...topSellingList.asMap().entries.map((entry) {
              final idx = entry.key + 1;
              final item = entry.value;
              final rev = (item['revenue'] as num?)?.toDouble() ?? 0.0;

              return _buildTopSellingTableRow(
                '$idx',
                item['name']?.toString() ?? 'Product',
                '${item['sold'] ?? 0} pcs',
                'TZS ${NumberFormat('#,###').format(rev.toInt())}',
              );
            }),
        ],
      ),
    );
  }

  Widget _buildTopSellingTableRow(
    String num,
    String name,
    String sold,
    String revenue,
  ) {
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      child: Row(
        children: [
          SizedBox(
            width: 24,
            child: Text(num, style: TextStyle(fontSize: 12, color: textMuted)),
          ),
          Expanded(
            flex: 4,
            child: Row(
              children: [
                Container(
                  width: 24,
                  height: 24,
                  decoration: BoxDecoration(
                    color: const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: const Icon(
                    Icons.shopping_bag_outlined,
                    size: 14,
                    color: Color(0xFF64748B),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    name,
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                      color: textColor,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            flex: 2,
            child: Text(sold, style: TextStyle(fontSize: 12, color: textColor)),
          ),
          Expanded(
            flex: 3,
            child: Text(
              revenue,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.bold,
                color: textColor,
              ),
              textAlign: TextAlign.right,
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------
  // 1. APP BAR
  // ---------------------------------------------------------
  Widget _buildAppBar() {
    final isDark = ThemeHelper.isDark(context);
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          // Left: Menu / Drawer Icon
          Builder(
            builder: (context) {
              return GestureDetector(
                onTap: () {
                  Scaffold.of(context).openDrawer();
                },
                child: Icon(
                  Icons.menu,
                  color: ThemeHelper.textColor(context),
                  size: 24,
                ),
              );
            },
          ),
          const SizedBox(width: 12),
          // Logo & Brand Name
          Expanded(
            child: Row(
              children: [
                // Logo
                Container(
                  width: 32,
                  height: 32,
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(8),
                    color: const Color(0xFF10B981).withValues(alpha: 0.15),
                  ),
                  child: const Center(
                    child: Icon(
                      Icons.trending_up,
                      color: Color(0xFF10B981),
                      size: 18,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                // Brand Name
                Flexible(
                  child: RichText(
                    text: TextSpan(
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w900,
                        letterSpacing: -0.5,
                      ),
                      children: [
                        TextSpan(
                          text: 'STOCKFLOW ',
                          style: TextStyle(
                            color: ThemeHelper.textColor(context),
                          ),
                        ),
                        const TextSpan(
                          text: 'KP',
                          style: TextStyle(color: Color(0xFF10B981)),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),

          // Right: Action Icons
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              // Notification Bell
              InkWell(
                onTap: _showStockAlertsModal,
                borderRadius: BorderRadius.circular(20),
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color:
                            isDark
                                ? const Color(0xFF1E293B).withValues(alpha: 0.3)
                                : ThemeHelper.cardColor(context),
                        shape: BoxShape.circle,
                        border: Border.all(
                          color:
                              isDark
                                  ? Colors.white.withValues(alpha: 0.05)
                                  : ThemeHelper.dividerColor(context),
                        ),
                      ),
                      child: Icon(
                        Icons.notifications_none_outlined,
                        color: ThemeHelper.textColor(
                          context,
                        ).withValues(alpha: 0.8),
                        size: 20,
                      ),
                    ),
                    if (((_stats['lowStockCount'] as num?)?.toInt() ?? 0) > 0)
                      Positioned(
                        right: -2,
                        top: -2,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 5,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEF4444),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(
                              color:
                                  isDark
                                      ? const Color(0xFF090D1A)
                                      : Colors.white,
                              width: 1.5,
                            ),
                          ),
                          child: Text(
                            ((_stats['lowStockCount'] as num?)?.toInt() ?? 0) >
                                    99
                                ? '99+'
                                : '${_stats['lowStockCount']}',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 8,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------
  // 1b. SIDE NAVIGATION DRAWER
  // ---------------------------------------------------------
  Widget _buildDrawer() {
    final l10n = AppLocalizations.of(context)!;
    final isDark = ThemeHelper.isDark(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final languageCode = Localizations.localeOf(context).languageCode;

    return Drawer(
      backgroundColor:
          isDark ? const Color(0xFF090D1A) : ThemeHelper.bgColor(context),
      child: Column(
        children: [
          // Drawer Header
          Container(
            width: double.infinity,
            padding: const EdgeInsets.only(
              top: 60,
              bottom: 24,
              left: 20,
              right: 20,
            ),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors:
                    isDark
                        ? [const Color(0xFF10172D), const Color(0xFF0A0F20)]
                        : [const Color(0xFFEFF6FF), Colors.white],
              ),
              border: Border(bottom: BorderSide(color: dividerColor, width: 1)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Brand Logo & Name
                Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        borderRadius: BorderRadius.circular(10),
                        color: const Color(0xFF10B981).withValues(alpha: 0.15),
                      ),
                      child: ClipRRect(
                        borderRadius: BorderRadius.circular(10),
                        child: Image.asset(
                          'assets/favicon.png',
                          width: 36,
                          height: 36,
                          fit: BoxFit.cover,
                          errorBuilder:
                              (context, error, stackTrace) => const Center(
                                child: Icon(
                                  Icons.trending_up,
                                  color: Color(0xFF10B981),
                                  size: 20,
                                ),
                              ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    RichText(
                      text: TextSpan(
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w900,
                          letterSpacing: -0.5,
                        ),
                        children: [
                          TextSpan(
                            text: 'STOCKFLOW ',
                            style: TextStyle(color: textColor),
                          ),
                          const TextSpan(
                            text: 'KP',
                            style: TextStyle(color: Color(0xFF10B981)),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 24),
                // User Details Row
                Row(
                  children: [
                    CircleAvatar(
                      radius: 24,
                      backgroundColor: const Color(
                        0xFF3B82F6,
                      ).withValues(alpha: 0.15),
                      child: const Icon(
                        Icons.person,
                        color: Color(0xFF3B82F6),
                        size: 24,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _ownerName.isNotEmpty ? _ownerName : 'User Profile',
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 15,
                              color: textColor,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 2),
                          Text(
                            _currentBranchName,
                            style: TextStyle(color: textMuted, fontSize: 12),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          // Drawer Body
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 8),
              children: [
                // Direct POS Counter Link
                if (_hasPermission('manage_sales') ||
                    _hasPermission('add_sale'))
                  ListTile(
                    leading: Container(
                      padding: const EdgeInsets.all(6),
                      decoration: BoxDecoration(
                        color: const Color(0xFF10B981).withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Icon(
                        Icons.point_of_sale_rounded,
                        color: Color(0xFF10B981),
                        size: 20,
                      ),
                    ),
                    title: Text(
                      languageCode == 'sw'
                          ? 'Fungua POS (Kuuza)'
                          : 'Open POS Counter',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      languageCode == 'sw'
                          ? 'Uza kwa haraka kupitia POS'
                          : 'Fast sales counter & checkout',
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFF10B981),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: const Text(
                        'POS ⚡',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const AddSalePage(),
                        ),
                      );
                    },
                  ),
                const SizedBox(height: 4),

                // Wasambazaji (Suppliers)
                if (_hasPermission('manage_suppliers') ||
                    _hasPermission('manage_purchases'))
                  ListTile(
                    leading: const Icon(
                      Icons.local_shipping_outlined,
                      color: Color(0xFF0EA5E9),
                    ),
                    title: Text(
                      languageCode == 'sw'
                          ? 'Wasambazaji (Suppliers)'
                          : 'Suppliers',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      languageCode == 'sw'
                          ? 'Tazama na sajili wasambazaji'
                          : 'Manage business suppliers',
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: const Icon(Icons.chevron_right, size: 18),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const SuppliersPage(),
                        ),
                      );
                    },
                  ),
                const SizedBox(height: 4),

                // Wateja (Customers)
                if (_hasPermission('manage_customers'))
                  ListTile(
                    leading: const Icon(
                      Icons.people_outline,
                      color: Color(0xFFEA580C),
                    ),
                    title: Text(
                      languageCode == 'sw' ? 'Wateja (Customers)' : 'Customers',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      languageCode == 'sw'
                          ? 'Orodha ya wateja na madeni'
                          : 'Customer directory & balances',
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: const Icon(Icons.chevron_right, size: 18),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const CustomersPage(),
                        ),
                      );
                    },
                  ),
                const SizedBox(height: 4),

                // Manunuzi (Purchases)
                if (_hasPermission('manage_purchases'))
                  ListTile(
                    leading: const Icon(
                      Icons.shopping_cart_outlined,
                      color: Color(0xFF7C3AED),
                    ),
                    title: Text(
                      languageCode == 'sw'
                          ? 'Manunuzi (Purchases)'
                          : 'Purchases',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      languageCode == 'sw'
                          ? 'Kumbukumbu za manunuzi ya stoki'
                          : 'Stock purchase orders & invoices',
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: const Icon(Icons.chevron_right, size: 18),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const PurchasesPage(),
                        ),
                      );
                    },
                  ),
                const SizedBox(height: 4),

                // Stoki na Bidhaa (Inventory)
                if (_hasPermission('manage_inventory') ||
                    _hasPermission('view_inventory'))
                  ListTile(
                    leading: const Icon(
                      Icons.inventory_2_outlined,
                      color: Color(0xFF16A34A),
                    ),
                    title: Text(
                      languageCode == 'sw'
                          ? 'Stoki & Bidhaa'
                          : 'Inventory & Products',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      languageCode == 'sw'
                          ? 'Kagua na uhariri stoki yako'
                          : 'View and manage product stock',
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: const Icon(Icons.chevron_right, size: 18),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      setState(() {
                        _currentIndex = 2; // Inventory Tab
                      });
                    },
                  ),
                const SizedBox(height: 4),

                // Matumizi (Expenses)
                if (_hasPermission('manage_expenses'))
                  ListTile(
                    leading: const Icon(
                      Icons.account_balance_wallet_outlined,
                      color: Color(0xFFEF4444),
                    ),
                    title: Text(
                      languageCode == 'sw' ? 'Matumizi (Expenses)' : 'Expenses',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      languageCode == 'sw'
                          ? 'Kumbukumbu za matumizi ya biashara'
                          : 'Track business expenses',
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: const Icon(Icons.chevron_right, size: 18),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const ExpensesPage(),
                        ),
                      );
                    },
                  ),
                const SizedBox(height: 4),

                // Ripoti (Reports Hub)
                if (_hasPermission('view_reports'))
                  ListTile(
                    leading: const Icon(
                      Icons.insert_chart_outlined_rounded,
                      color: Color(0xFF2563EB),
                    ),
                    title: Text(
                      languageCode == 'sw'
                          ? 'Ripoti (Reports Hub)'
                          : 'Reports Hub',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      languageCode == 'sw'
                          ? 'Ripoti za mauzo, faida na stoki'
                          : 'Sales, profit & stock analytics',
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: const Icon(Icons.chevron_right, size: 18),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const ReportsHubPage(),
                        ),
                      );
                    },
                  ),
                const SizedBox(height: 4),

                // Branch Selector
                if ((_stats['branchCount'] as int? ?? 0) > 1)
                  ListTile(
                    leading: const Icon(
                      Icons.storefront,
                      color: Color(0xFF3B82F6),
                    ),
                    title: Text(
                      languageCode == 'sw' ? 'Matawi Yako' : 'Your Branches',
                      style: TextStyle(
                        color: textColor,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    subtitle: Text(
                      _currentBranchName,
                      style: TextStyle(color: textMuted, fontSize: 11),
                    ),
                    trailing: const Icon(Icons.chevron_right, size: 18),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close Drawer
                      _showBranchPicker();
                    },
                  ),
                const SizedBox(height: 4),

                // Language Selector
                ListTile(
                  leading: const Icon(
                    Icons.translate,
                    color: Color(0xFF10B981),
                  ),
                  title: Text(
                    languageCode == 'sw' ? 'Chagua Lugha' : 'Choose Language',
                    style: TextStyle(
                      color: textColor,
                      fontWeight: FontWeight.w600,
                      fontSize: 14,
                    ),
                  ),
                  subtitle: Text(
                    languageCode == 'sw' ? 'Kiswahili' : 'English',
                    style: TextStyle(color: textMuted, fontSize: 11),
                  ),
                  trailing: const Icon(Icons.chevron_right, size: 18),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  onTap: () {
                    Navigator.pop(context); // Close Drawer
                    _showLanguageSelector();
                  },
                ),
                const SizedBox(height: 4),

                // Customize Dashboard Layout
                ListTile(
                  leading: const Icon(
                    Icons.dashboard_customize_outlined,
                    color: Color(0xFFEC4899),
                  ),
                  title: Text(
                    languageCode == 'sw'
                        ? 'Sanidi Dashboard'
                        : 'Customize Dashboard',
                    style: TextStyle(
                      color: textColor,
                      fontWeight: FontWeight.w600,
                      fontSize: 14,
                    ),
                  ),
                  subtitle: Text(
                    languageCode == 'sw'
                        ? 'Panga na uonyeshe sehemu mbalimbali'
                        : 'Reorder and show sections',
                    style: TextStyle(color: textMuted, fontSize: 11),
                  ),
                  trailing: const Icon(Icons.chevron_right, size: 18),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  onTap: () {
                    Navigator.pop(context); // Close Drawer
                    _showEditQuickActionsDialog();
                  },
                ),
                const SizedBox(height: 4),

                // Manual Sync Action
                ListTile(
                  leading:
                      _isSyncing
                          ? const SizedBox(
                            width: 20,
                            height: 20,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Color(0xFF10B981),
                            ),
                          )
                          : const Icon(Icons.sync, color: Color(0xFFF59E0B)),
                  title: Text(
                    languageCode == 'sw' ? 'Oanisha Data' : 'Sync All Data',
                    style: TextStyle(
                      color: textColor,
                      fontWeight: FontWeight.w600,
                      fontSize: 14,
                    ),
                  ),
                  subtitle: Text(
                    languageCode == 'sw'
                        ? 'Sawazisha data na seva'
                        : 'Sync local database with server',
                    style: TextStyle(color: textMuted, fontSize: 11),
                  ),
                  trailing: const Icon(Icons.chevron_right, size: 18),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  onTap: () async {
                    Navigator.pop(context); // Close Drawer
                    await _syncAllData();
                  },
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(
                    horizontal: 16.0,
                    vertical: 8.0,
                  ),
                  child: Divider(),
                ),
                // Logout Button
                ListTile(
                  leading: const Icon(Icons.logout, color: Color(0xFFEF4444)),
                  title: Text(
                    l10n.logout,
                    style: const TextStyle(
                      color: Color(0xFFEF4444),
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                    ),
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  onTap: () {
                    Navigator.pop(context); // Close Drawer
                    _logout();
                  },
                ),
              ],
            ),
          ),
          // Footer / Version
          SafeArea(
            top: false,
            child: Padding(
              padding: const EdgeInsets.all(20.0),
              child: Text(
                'StockFlow KP v1.3.6',
                style: TextStyle(
                  color: textMuted.withValues(alpha: 0.5),
                  fontSize: 10,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------
  // 2. GREETING HEADER
  // ---------------------------------------------------------
  Widget _buildGreetingHeader() {
    final l10n = AppLocalizations.of(context)!;
    final now = DateTime.now();
    final hour = now.hour;
    String greeting;
    final nameToShow = _ownerName.isNotEmpty ? _ownerName : 'User';
    if (hour < 12) {
      greeting = l10n.goodMorning(nameToShow);
    } else if (hour < 16) {
      greeting = l10n.goodAfternoon(nameToShow);
    } else if (hour < 20) {
      greeting = l10n.goodEvening(nameToShow);
    } else {
      greeting = l10n.goodNight(nameToShow);
    }

    // Set locale dynamically for formatting the date
    final String languageCode = Localizations.localeOf(context).languageCode;
    final isDark = ThemeHelper.isDark(context);
    final hasMultipleBranches = (_stats['branchCount'] as int? ?? 0) > 1;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Top Row: Personalized greeting + Chat Icon button
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Flexible(
                        child: Text(
                          greeting,
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                            color: ThemeHelper.textColor(context),
                            letterSpacing: -0.5,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const SizedBox(width: 6),
                      const Text('👋', style: TextStyle(fontSize: 20)),
                    ],
                  ),
                  const SizedBox(height: 3),
                  Text(
                    DateFormat(
                      'EEEE, d MMMM yyyy',
                      languageCode,
                    ).format(now),
                    style: TextStyle(
                      fontSize: 12,
                      color: ThemeHelper.textMuted(context),
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 12),
            // Chat Icon Button with unread badge
            Material(
              color: Colors.transparent,
              child: InkWell(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const EcommerceChatsPage(),
                    ),
                  );
                },
                borderRadius: BorderRadius.circular(100),
                child: Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: ThemeHelper.cardColor(context),
                    shape: BoxShape.circle,
                    border: Border.all(color: ThemeHelper.dividerColor(context)),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(
                          alpha: isDark ? 0.25 : 0.04,
                        ),
                        blurRadius: 8,
                        offset: const Offset(0, 2),
                      ),
                    ],
                  ),
                  child: Center(
                    child: ValueListenableBuilder<int>(
                      valueListenable:
                          OrderNotificationService().unreadChatCountNotifier,
                      builder: (context, unreadCount, child) {
                        final icon = Icon(
                          Icons.chat_bubble_outline_rounded,
                          size: 19,
                          color: Theme.of(context).primaryColor,
                        );
                        if (unreadCount > 0) {
                          return Badge(
                            label: Text(
                              unreadCount.toString(),
                              style: const TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            backgroundColor: const Color(0xFFEF4444),
                            child: icon,
                          );
                        }
                        return icon;
                      },
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),

        // Sub Row: Branch Selector Pill + Health Status Badge
        Wrap(
          spacing: 8,
          runSpacing: 8,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            if (hasMultipleBranches)
              Material(
                color: Colors.transparent,
                child: InkWell(
                  onTap: _showBranchPicker,
                  borderRadius: BorderRadius.circular(100),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: ThemeHelper.cardColor(context),
                      borderRadius: BorderRadius.circular(100),
                      border: Border.all(
                        color: ThemeHelper.dividerColor(context),
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(
                            alpha: isDark ? 0.2 : 0.03,
                          ),
                          blurRadius: 4,
                          offset: const Offset(0, 1),
                        ),
                      ],
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          padding: const EdgeInsets.all(4),
                          decoration: BoxDecoration(
                            color:
                                isDark
                                    ? const Color(
                                      0xFF3B82F6,
                                    ).withValues(alpha: 0.15)
                                    : const Color(0xFFEFF6FF),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            Icons.storefront_rounded,
                            color:
                                isDark
                                    ? const Color(0xFF60A5FA)
                                    : const Color(0xFF2563EB),
                            size: 13,
                          ),
                        ),
                        const SizedBox(width: 6),
                        ConstrainedBox(
                          constraints: const BoxConstraints(maxWidth: 130),
                          child: Text(
                            _currentBranchName,
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: ThemeHelper.textColor(context),
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        const SizedBox(width: 4),
                        Icon(
                          Icons.keyboard_arrow_down_rounded,
                          color: ThemeHelper.textMuted(context),
                          size: 16,
                        ),
                      ],
                    ),
                  ),
                ),
              ),

            // Health Status Badge
            Container(
              padding: const EdgeInsets.symmetric(
                horizontal: 10,
                vertical: 6,
              ),
              decoration: BoxDecoration(
                color: const Color(
                  0xFF10B981,
                ).withValues(alpha: isDark ? 0.14 : 0.08),
                borderRadius: BorderRadius.circular(100),
                border: Border.all(
                  color: const Color(
                    0xFF10B981,
                  ).withValues(alpha: isDark ? 0.28 : 0.2),
                ),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: 7,
                    height: 7,
                    decoration: const BoxDecoration(
                      color: Color(0xFF10B981),
                      shape: BoxShape.circle,
                    ),
                  ),
                  const SizedBox(width: 6),
                  Text(
                    l10n.everythingHealthy,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color:
                          isDark
                              ? const Color(0xFF34D399)
                              : const Color(0xFF059669),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ],
    );
  }

  // ---------------------------------------------------------
  // 3. HERO REVENUE CARD
  // ---------------------------------------------------------
  Widget _buildHeroCard() {
    final l10n = AppLocalizations.of(context)!;
    final todayRevenue = _stats['todayRevenue'] as double? ?? 0.0;
    final todayOrdersCount = _stats['todayOrdersCount'] as int? ?? 0;
    final avgOrderValue =
        todayOrdersCount > 0 ? (todayRevenue / todayOrdersCount) : 0.0;
    final yesterdayRevenue = _stats['yesterdayRevenue'] as double? ?? 0.0;

    double growthPercent = 0.0;
    bool isPositive = true;

    if (yesterdayRevenue > 0) {
      growthPercent =
          ((todayRevenue - yesterdayRevenue) / yesterdayRevenue) * 100;
      isPositive = growthPercent >= 0;
    } else if (todayRevenue > 0) {
      growthPercent = 100.0;
      isPositive = true;
    } else {
      growthPercent = 0.0;
      isPositive = true;
    }

    final formatter = NumberFormat.currency(symbol: 'TZS ', decimalDigits: 0);
    final revenueText = formatter.format(todayRevenue);
    final avgText = formatter.format(avgOrderValue);

    final String growthText =
        '${isPositive ? "+" : ""}${growthPercent.toStringAsFixed(1)}%';
    final Color badgeBgColor =
        isPositive
            ? const Color(0xFF10B981).withValues(alpha: 0.2)
            : const Color(0xFFEF4444).withValues(alpha: 0.2);
    final Color badgeTextColor =
        isPositive ? const Color(0xFF34D399) : const Color(0xFFF87171);
    final IconData trendIcon =
        isPositive ? Icons.trending_up : Icons.trending_down;

    final isDark = ThemeHelper.isDark(context);
    return Material(
      color: Colors.transparent,
      borderRadius: BorderRadius.circular(24),
      child: InkWell(
        onTap: () {
          setState(() {
            _visitedTabs.add(1);
            _currentIndex = 1;
          });
        },
        borderRadius: BorderRadius.circular(24),
        child: Container(
          width: double.infinity,
          height: 160,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(24),
            gradient: LinearGradient(
              colors:
                  isDark
                      ? [const Color(0xFF0F1B3A), const Color(0xFF0A0F24)]
                      : [const Color(0xFF1E3A8A), const Color(0xFF3B82F6)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            border: Border.all(
              color:
                  isDark
                      ? const Color(0xFF1E293B).withValues(alpha: 0.5)
                      : Colors.transparent,
            ),
            boxShadow: [
              BoxShadow(
                color:
                    isDark
                        ? const Color(0xFF000000).withValues(alpha: 0.4)
                        : const Color(0xFF2563EB).withValues(alpha: 0.2),
                blurRadius: 20,
                offset: const Offset(0, 10),
              ),
            ],
          ),
          child: Stack(
            children: [
              // The Line Chart Background
              Positioned.fill(
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(20),
                  child: CustomPaint(painter: HeroChartPainter()),
                ),
              ),

              // Content
              Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 18,
                  vertical: 14,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    // Top Row
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          l10n.todaySales,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const Icon(
                          Icons.arrow_forward_ios_rounded,
                          color: Colors.white70,
                          size: 13,
                        ),
                      ],
                    ),

                // Value & Growth
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      revenueText,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 24,
                        fontWeight: FontWeight.w900,
                        letterSpacing: -0.5,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 6,
                            vertical: 3,
                          ),
                          decoration: BoxDecoration(
                            color: badgeBgColor,
                            borderRadius: BorderRadius.circular(4),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(trendIcon, color: badgeTextColor, size: 12),
                              const SizedBox(width: 4),
                              Text(
                                growthText,
                                style: TextStyle(
                                  color: badgeTextColor,
                                  fontSize: 10,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          l10n.vsYesterday,
                          style: const TextStyle(
                            color: Colors.white70,
                            fontSize: 10,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),

                // Bottom Row Stats
                Row(
                  children: [
                    Expanded(
                      child: _buildHeroBottomStat(
                        (_showServiceFeatures && _businessType == 'service')
                            ? Icons.assignment_turned_in_outlined
                            : Icons.shopping_bag_outlined,
                        (_showServiceFeatures && _businessType == 'service')
                            ? l10n.todaysJobs
                            : l10n.todaysOrders,
                        "$todayOrdersCount",
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      width: 1,
                      height: 24,
                      color: ThemeHelper.cardColor(
                        context,
                      ).withValues(alpha: 0.2),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: _buildHeroBottomStat(
                        Icons.show_chart_rounded,
                        (_showServiceFeatures && _businessType == 'service')
                            ? l10n.avgJobValue
                            : l10n.avgOrderValue,
                        avgText,
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
        ),
      ),
    );
  }

  Widget _buildHeroBottomStat(IconData icon, String title, String value) {
    return Row(
      children: [
        Container(
          padding: const EdgeInsets.all(6),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, color: Colors.white, size: 14),
        ),
        const SizedBox(width: 6),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.6),
                  fontSize: 9,
                  fontWeight: FontWeight.w500,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              Text(
                value,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
      ],
    );
  }

  // ---------------------------------------------------------
  // 4. QUICK ACTIONS
  // ---------------------------------------------------------
  void _showEditQuickActionsDialog() async {
    final prefs = await SharedPreferences.getInstance();
    if (!mounted) return;

    final List<Map<String, dynamic>> allActions = [];
    for (final key in _quickActionsOrder.where(_isDashboardOptionVisible)) {
      if (key == 'new_sale' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allActions.add({
          'key': 'new_sale',
          'title': 'New Sale',
          'swahili': 'Mauzo Mpya',
          'icon': Icons.shopping_cart_outlined,
        });
      } else if (key == 'new_item' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allActions.add({
          'key': 'new_item',
          'title': 'New Items',
          'swahili': 'Bidhaa Mpya',
          'icon': Icons.inventory_2_outlined,
        });
      } else if (key == 'new_service' &&
          (_businessType == 'service' || _businessType == 'both')) {
        allActions.add({
          'key': 'new_service',
          'title': 'New Service',
          'swahili': 'Huduma Mpya',
          'icon': Icons.business_center_outlined,
        });
      } else if (key == 'service_records' &&
          (_businessType == 'service' || _businessType == 'both')) {
        allActions.add({
          'key': 'service_records',
          'title': 'Service Records',
          'swahili': 'Kumbukumbu za Huduma',
          'icon': Icons.assignment_turned_in_outlined,
        });
      } else if (key == 'new_purchase' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allActions.add({
          'key': 'new_purchase',
          'title': 'New Purchase',
          'swahili': 'Manunuzi Mpya',
          'icon': Icons.local_shipping_outlined,
        });
      } else if (key == 'customers') {
        allActions.add({
          'key': 'customers',
          'title': 'Customers',
          'swahili': 'Wateja',
          'icon': Icons.people_outline,
        });
      } else if (key == 'new_expense') {
        allActions.add({
          'key': 'new_expense',
          'title': 'New Expense',
          'swahili': 'Matumizi Mpya',
          'icon': Icons.account_balance_wallet_outlined,
        });
      } else if (key == 'stock_transfer' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allActions.add({
          'key': 'stock_transfer',
          'title': 'Stock Transfer',
          'swahili': 'Uhamisho wa Stoo',
          'icon': Icons.swap_horiz,
        });
      }
    }

    final List<Map<String, dynamic>> allMetrics = [];
    for (final key in _metricsOrder.where(_isDashboardOptionVisible)) {
      if (key == 'total_stock' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allMetrics.add({
          'key': 'total_stock',
          'title': 'Total Stock Items',
          'swahili': 'Jumla ya Bidhaa za Stoo',
          'icon': Icons.inventory_2_outlined,
        });
      } else if (key == 'total_services' &&
          (_businessType == 'service' || _businessType == 'both')) {
        allMetrics.add({
          'key': 'total_services',
          'title': 'Total Services',
          'swahili': 'Jumla ya Huduma',
          'icon': Icons.business_center_outlined,
        });
      } else if (key == 'service_records' &&
          (_businessType == 'service' || _businessType == 'both')) {
        allMetrics.add({
          'key': 'service_records',
          'title': 'Service Records',
          'swahili': 'Kumbukumbu za Huduma',
          'icon': Icons.assignment_turned_in_outlined,
        });
      } else if (key == 'service_categories' &&
          (_businessType == 'service' || _businessType == 'both')) {
        allMetrics.add({
          'key': 'service_categories',
          'title': 'Service Categories',
          'swahili': 'Kundi la Huduma',
          'icon': Icons.design_services_outlined,
        });
      } else if (key == 'low_stock' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allMetrics.add({
          'key': 'low_stock',
          'title': 'Low Stock Items',
          'swahili': 'Bidhaa Chini ya Kiwango',
          'icon': Icons.warning_amber_outlined,
        });
      } else if (key == 'active_branches') {
        allMetrics.add({
          'key': 'active_branches',
          'title': 'Active Branches',
          'swahili': 'Matawi Yenye Nguvu',
          'icon': Icons.storefront_outlined,
        });
      } else if (key == 'product_categories' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allMetrics.add({
          'key': 'product_categories',
          'title': 'Product Categories',
          'swahili': 'Kundi la Bidhaa',
          'icon': Icons.category_outlined,
        });
      } else if (key == 'today_sales' &&
          (_businessType == 'pos' || _businessType == 'both')) {
        allMetrics.add({
          'key': 'today_sales',
          'title': 'Today\'s Sales',
          'swahili': 'Mauzo ya Leo',
          'icon': Icons.monetization_on_outlined,
        });
      } else if (key == 'today_expenses') {
        allMetrics.add({
          'key': 'today_expenses',
          'title': 'Today\'s Expenses',
          'swahili': 'Matumizi ya Leo',
          'icon': Icons.payments_outlined,
        });
      } else if (key == 'today_profit') {
        allMetrics.add({
          'key': 'today_profit',
          'title': 'Today\'s Profit',
          'swahili': 'Faida ya Leo',
          'icon': Icons.monetization_on_outlined,
        });
      }
    }

    final List<Map<String, dynamic>> allSections = [];
    for (final key in _sectionsOrder) {
      if (key == 'hero') {
        allSections.add({
          'key': 'hero',
          'title': 'Revenue Card',
          'swahili': 'Kadi ya Mapato',
          'icon': Icons.credit_card,
        });
      } else if (key == 'actions') {
        allSections.add({
          'key': 'actions',
          'title': 'Quick Actions',
          'swahili': 'Njia za Mkato',
          'icon': Icons.grid_view,
        });
      } else if (key == 'metrics') {
        allSections.add({
          'key': 'metrics',
          'title': 'Metrics Grid',
          'swahili': 'Vipimo',
          'icon': Icons.analytics_outlined,
        });
      } else if (key == 'charts') {
        allSections.add({
          'key': 'charts',
          'title': 'Charts & Analytics',
          'swahili': 'Chati na Uchambuzi',
          'icon': Icons.bar_chart,
        });
      } else if (key == 'activity') {
        allSections.add({
          'key': 'activity',
          'title': 'Recent Activity',
          'swahili': 'Miamala ya Hivi Karibuni',
          'icon': Icons.history,
        });
      }
    }

    List<String> tempSelectedActions = List.from(_enabledQuickActions);
    List<String> tempSelectedMetrics = List.from(_enabledMetrics);
    List<String> tempSelectedSections = List.from(_enabledSections);

    await showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (bottomSheetContext) {
        final l10n = AppLocalizations.of(context)!;
        final String languageCode =
            Localizations.localeOf(context).languageCode;
        final cardColor = ThemeHelper.cardColor(context);
        final textColor = ThemeHelper.textColor(context);
        final textMuted = ThemeHelper.textMuted(context);
        final dividerColor = ThemeHelper.dividerColor(context);

        return StatefulBuilder(
          builder: (dialogContext, setDialogState) {
            return Container(
              height: MediaQuery.of(context).size.height * 0.85,
              width: MediaQuery.of(context).size.width,
              decoration: BoxDecoration(
                color: cardColor,
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(24),
                ),
              ),
              child: DefaultTabController(
                length: 3,
                child: Column(
                  children: [
                    // Header Bar
                    Padding(
                      padding: const EdgeInsets.only(
                        left: 20,
                        right: 10,
                        top: 16,
                        bottom: 8,
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  l10n.editMenu,
                                  style: TextStyle(
                                    color: textColor,
                                    fontSize: 16,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  l10n.dragToOrderDesc,
                                  style: TextStyle(
                                    color: textMuted,
                                    fontSize: 11,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          IconButton(
                            icon: Icon(Icons.close, color: textColor),
                            onPressed: () => Navigator.pop(context),
                          ),
                        ],
                      ),
                    ),
                    Divider(color: dividerColor),
                    // Tabs
                    TabBar(
                      labelColor: const Color(0xFF2563EB),
                      unselectedLabelColor: textMuted,
                      indicatorColor: const Color(0xFF2563EB),
                      indicatorSize: TabBarIndicatorSize.tab,
                      tabs: [
                        Tab(text: l10n.actionsTab),
                        Tab(text: l10n.metricsTab),
                        Tab(text: l10n.layoutTab),
                      ],
                    ),
                    // Tab Content
                    Expanded(
                      child: TabBarView(
                        children: [
                          // Quick Actions Tab
                          ReorderableListView.builder(
                            itemCount: allActions.length,
                            onReorder: (oldIndex, newIndex) {
                              if (newIndex > oldIndex) newIndex -= 1;
                              setDialogState(() {
                                final item = allActions.removeAt(oldIndex);
                                allActions.insert(newIndex, item);
                              });
                            },
                            itemBuilder: (context, index) {
                              final act = allActions[index];
                              final key = act['key'] as String;
                              final isChecked = tempSelectedActions.contains(
                                key,
                              );

                              final String mainTitle =
                                  languageCode == 'sw'
                                      ? act['swahili']
                                      : act['title'];
                              final String subTitle =
                                  languageCode == 'sw'
                                      ? act['title']
                                      : act['swahili'];

                              return ListTile(
                                key: ValueKey('action_$key'),
                                contentPadding: const EdgeInsets.symmetric(
                                  horizontal: 20,
                                  vertical: 4,
                                ),
                                leading: Checkbox(
                                  activeColor: const Color(0xFF2563EB),
                                  value: isChecked,
                                  onChanged: (val) {
                                    setDialogState(() {
                                      if (val == true) {
                                        if (!tempSelectedActions.contains(
                                          key,
                                        )) {
                                          tempSelectedActions.add(key);
                                        }
                                      } else {
                                        tempSelectedActions.remove(key);
                                      }
                                    });
                                  },
                                ),
                                title: Text(
                                  mainTitle,
                                  style: TextStyle(
                                    color: textColor,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 14,
                                  ),
                                ),
                                subtitle: Text(
                                  subTitle,
                                  style: TextStyle(
                                    color: textMuted,
                                    fontSize: 12,
                                  ),
                                ),
                                trailing: const Icon(
                                  Icons.drag_handle,
                                  color: Colors.grey,
                                ),
                              );
                            },
                          ),
                          // Metric Cards Tab
                          ReorderableListView.builder(
                            itemCount: allMetrics.length,
                            onReorder: (oldIndex, newIndex) {
                              if (newIndex > oldIndex) newIndex -= 1;
                              setDialogState(() {
                                final item = allMetrics.removeAt(oldIndex);
                                allMetrics.insert(newIndex, item);
                              });
                            },
                            itemBuilder: (context, index) {
                              final metric = allMetrics[index];
                              final key = metric['key'] as String;
                              final isChecked = tempSelectedMetrics.contains(
                                key,
                              );

                              final String mainTitle =
                                  languageCode == 'sw'
                                      ? metric['swahili']
                                      : metric['title'];
                              final String subTitle =
                                  languageCode == 'sw'
                                      ? metric['title']
                                      : metric['swahili'];

                              return ListTile(
                                key: ValueKey('metric_$key'),
                                contentPadding: const EdgeInsets.symmetric(
                                  horizontal: 20,
                                  vertical: 4,
                                ),
                                leading: Checkbox(
                                  activeColor: const Color(0xFF2563EB),
                                  value: isChecked,
                                  onChanged: (val) {
                                    setDialogState(() {
                                      if (val == true) {
                                        if (!tempSelectedMetrics.contains(
                                          key,
                                        )) {
                                          tempSelectedMetrics.add(key);
                                        }
                                      } else {
                                        tempSelectedMetrics.remove(key);
                                      }
                                    });
                                  },
                                ),
                                title: Text(
                                  mainTitle,
                                  style: TextStyle(
                                    color: textColor,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 14,
                                  ),
                                ),
                                subtitle: Text(
                                  subTitle,
                                  style: TextStyle(
                                    color: textMuted,
                                    fontSize: 12,
                                  ),
                                ),
                                trailing: const Icon(
                                  Icons.drag_handle,
                                  color: Colors.grey,
                                ),
                              );
                            },
                          ),
                          // Dashboard Sections Layout Tab
                          ReorderableListView.builder(
                            itemCount: allSections.length,
                            onReorder: (oldIndex, newIndex) {
                              if (newIndex > oldIndex) newIndex -= 1;
                              setDialogState(() {
                                final item = allSections.removeAt(oldIndex);
                                allSections.insert(newIndex, item);
                              });
                            },
                            itemBuilder: (context, index) {
                              final section = allSections[index];
                              final key = section['key'] as String;
                              final isChecked = tempSelectedSections.contains(
                                key,
                              );

                              final String mainTitle =
                                  languageCode == 'sw'
                                      ? section['swahili']
                                      : section['title'];
                              final String subTitle =
                                  languageCode == 'sw'
                                      ? section['title']
                                      : section['swahili'];

                              return ListTile(
                                key: ValueKey('section_$key'),
                                contentPadding: const EdgeInsets.symmetric(
                                  horizontal: 20,
                                  vertical: 4,
                                ),
                                leading: Checkbox(
                                  activeColor: const Color(0xFF2563EB),
                                  value: isChecked,
                                  onChanged: (val) {
                                    setDialogState(() {
                                      if (val == true) {
                                        if (!tempSelectedSections.contains(
                                          key,
                                        )) {
                                          tempSelectedSections.add(key);
                                        }
                                      } else {
                                        tempSelectedSections.remove(key);
                                      }
                                    });
                                  },
                                ),
                                title: Text(
                                  mainTitle,
                                  style: TextStyle(
                                    color: textColor,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 14,
                                  ),
                                ),
                                subtitle: Text(
                                  subTitle,
                                  style: TextStyle(
                                    color: textMuted,
                                    fontSize: 12,
                                  ),
                                ),
                                trailing: const Icon(
                                  Icons.drag_handle,
                                  color: Colors.grey,
                                ),
                              );
                            },
                          ),
                        ],
                      ),
                    ),
                    Divider(color: dividerColor),
                    // Action Buttons
                    SafeArea(
                      top: false,
                      bottom: true,
                      child: Padding(
                        padding: const EdgeInsets.only(
                          left: 16.0,
                          right: 16.0,
                          top: 8.0,
                          bottom: 12.0,
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.end,
                          children: [
                            TextButton(
                              onPressed: () => Navigator.pop(context),
                              child: Text(
                                l10n.cancel,
                                style: TextStyle(
                                  color:
                                      ThemeHelper.isDark(context)
                                          ? Colors.white70
                                          : textMuted,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                            const SizedBox(width: 16),
                            ElevatedButton(
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF2563EB),
                                foregroundColor: Colors.white,
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 32,
                                  vertical: 12,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              onPressed: () async {
                                // Extract updated orders
                                final newActionsOrder =
                                    allActions
                                        .map((e) => e['key'] as String)
                                        .toList();
                                final newMetricsOrder =
                                    allMetrics
                                        .map((e) => e['key'] as String)
                                        .toList();
                                final newSectionsOrder =
                                    allSections
                                        .map((e) => e['key'] as String)
                                        .toList();

                                setState(() {
                                  _quickActionsOrder = newActionsOrder;
                                  _enabledQuickActions = List.from(
                                    tempSelectedActions,
                                  );
                                  _metricsOrder = newMetricsOrder;
                                  _enabledMetrics = List.from(
                                    tempSelectedMetrics,
                                  );
                                  _sectionsOrder = newSectionsOrder;
                                  _enabledSections = List.from(
                                    tempSelectedSections,
                                  );
                                });

                                await prefs.setStringList(
                                  'dashboard_quick_actions',
                                  tempSelectedActions,
                                );
                                await prefs.setStringList(
                                  'dashboard_quick_actions_order',
                                  newActionsOrder,
                                );
                                await prefs.setStringList(
                                  'dashboard_metrics_enabled',
                                  tempSelectedMetrics,
                                );
                                await prefs.setStringList(
                                  'dashboard_metrics_order',
                                  newMetricsOrder,
                                );
                                await prefs.setStringList(
                                  'dashboard_sections_enabled',
                                  tempSelectedSections,
                                );
                                await prefs.setStringList(
                                  'dashboard_sections_order',
                                  newSectionsOrder,
                                );

                                if (bottomSheetContext.mounted) {
                                  Navigator.pop(bottomSheetContext);
                                }
                              },
                              child: Text(
                                l10n.saveConfig,
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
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
      },
    );
  }

  Widget _buildQuickActions() {
    final l10n = AppLocalizations.of(context)!;
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';
    List<Widget> actions = [];

    // Helper to append a spacer between items
    void addSpacerIfNeeded() {
      if (actions.isNotEmpty) {
        actions.add(const SizedBox(width: 12));
      }
    }

    for (final key in _quickActionsOrder.where(_isDashboardOptionVisible)) {
      if (!_enabledQuickActions.contains(key)) continue;

      if (key == 'new_sale' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          _hasPermission('manage_sales')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            l10n.newSale,
            Icons.shopping_cart_outlined,
            const Color(0xFFEFF6FF),
            const Color(0xFF2563EB),
            onTap: () async {
              final bool? added = await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const AddSalePage()),
              );
              if (added == true) {
                _loadStats();
                _syncAllData();
              }
            },
          ),
        );
      } else if (key == 'new_item' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          _hasPermission('manage_inventory')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            l10n.newItems,
            Icons.inventory_2_outlined,
            const Color(0xFFF0FDF4),
            const Color(0xFF16A34A),
            onTap: () async {
              final bool? added = await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const AddItemPage()),
              );
              if (added == true) {
                _loadStats();
                _syncAllData();
              }
            },
          ),
        );
      } else if (key == 'new_service' &&
          (_businessType == 'service' || _businessType == 'both') &&
          _hasPermission('manage_services')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            l10n.newService,
            Icons.business_center_outlined,
            const Color(0xFFF5F3FF),
            const Color(0xFF7C3AED),
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder:
                      (context) =>
                          const ServicesPage(showDesktopSidebar: false),
                ),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'service_records' &&
          (_businessType == 'service' || _businessType == 'both') &&
          _hasPermission('manage_services')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            l10n.serviceRecords,
            Icons.assignment_turned_in_outlined,
            const Color(0xFFF0FDFA),
            const Color(0xFF0D9488),
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => const ServiceRecordsPage(),
                ),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'new_purchase' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          _hasPermission('manage_purchases')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            l10n.newPurchase,
            Icons.local_shipping_outlined,
            const Color(0xFFF5F3FF),
            const Color(0xFF7C3AED),
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const PurchasesPage()),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'suppliers' &&
          (_hasPermission('manage_suppliers') ||
              _hasPermission('manage_purchases'))) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            isSwahili ? 'Wasambazaji' : l10n.suppliers,
            Icons.local_shipping_outlined,
            const Color(0xFFE0F2FE),
            const Color(0xFF0EA5E9),
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const SuppliersPage()),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'customers' && _hasPermission('manage_customers')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            l10n.customers,
            Icons.people_outline,
            const Color(0xFFFFF7ED),
            const Color(0xFFEA580C),
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const CustomersPage()),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'new_expense' && _hasPermission('manage_expenses')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            l10n.newExpense,
            Icons.account_balance_wallet_outlined,
            const Color(0xFFFEF2F2),
            const Color(0xFFEF4444),
            onTap: () async {
              final bool? added = await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const AddExpensePage()),
              );
              if (added == true) {
                _loadStats();
                _syncAllData();
              }
            },
          ),
        );
      } else if (key == 'stock_transfer' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          _hasPermission('manage_inventory')) {
        addSpacerIfNeeded();
        actions.add(
          _buildActionBtn(
            isSwahili ? 'Uhamisho wa Stoo' : l10n.stockTransfer,
            Icons.swap_horiz,
            const Color(0xFFF0FDFA),
            const Color(0xFF0D9488),
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => const StockTransfersPage(),
                ),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      }
    }

    // Always include Online Storefront Orders Quick Action if user has sales permission
    if (_hasPermission('manage_sales')) {
      addSpacerIfNeeded();
      actions.add(
        ValueListenableBuilder<int>(
          valueListenable: OrderNotificationService().unreadCountNotifier,
          builder: (context, unreadCount, child) {
            return Stack(
              clipBehavior: Clip.none,
              children: [
                _buildActionBtn(
                  isSwahili ? 'Oda Mtandaoni' : 'Online Orders',
                  Icons.shopping_bag_outlined,
                  const Color(0xFFECFDF5),
                  const Color(0xFF10B981),
                  onTap: () async {
                    await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const ExternalOrdersPage(),
                      ),
                    );
                    _loadStats();
                    _syncAllData();
                  },
                ),
                if (unreadCount > 0)
                  Positioned(
                    top: -4,
                    right: -4,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEF4444),
                        borderRadius: BorderRadius.circular(10),
                        boxShadow: [
                          BoxShadow(
                            color: const Color(
                              0xFFEF4444,
                            ).withValues(alpha: 0.4),
                            blurRadius: 4,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: Text(
                        '$unreadCount MPYA',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 9,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ),
              ],
            );
          },
        ),
      );
    }

    if (actions.isEmpty) {
      return const SizedBox.shrink();
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Text(
                  l10n.quickActions,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: ThemeHelper.textColor(context),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color:
                        ThemeHelper.isDark(context)
                            ? const Color(0xFF1E293B)
                            : const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: Row(
                    children: [
                      Text(
                        Localizations.localeOf(context).languageCode == 'sw'
                            ? 'Sogeza'
                            : 'Slide',
                        style: TextStyle(
                          fontSize: 8,
                          fontWeight: FontWeight.bold,
                          color: ThemeHelper.textMuted(context),
                        ),
                      ),
                      const SizedBox(width: 2),
                      Icon(
                        Icons.double_arrow,
                        size: 8,
                        color: ThemeHelper.textMuted(context),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            GestureDetector(
              onTap: _showEditQuickActionsDialog,
              child: Row(
                children: [
                  Text(
                    l10n.editMenu,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: ThemeHelper.textMuted(context),
                    ),
                  ),
                  const SizedBox(width: 4),
                  Icon(
                    Icons.edit_outlined,
                    size: 14,
                    color: ThemeHelper.textMuted(context),
                  ),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          clipBehavior: Clip.none,
          child: Row(children: actions),
        ),
      ],
    );
  }

  Widget _buildActionBtn(
    String title,
    IconData icon,
    Color bgColor,
    Color iconColor, {
    VoidCallback? onTap,
  }) {
    final isDark = ThemeHelper.isDark(context);
    return GestureDetector(
      onTap: onTap,
      child: Column(
        children: [
          Container(
            width: 60,
            height: 60,
            decoration: BoxDecoration(
              color: isDark ? ThemeHelper.cardColor(context) : bgColor,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color:
                    isDark
                        ? ThemeHelper.dividerColor(context)
                        : bgColor.withValues(alpha: 0.5),
              ),
            ),
            child: Center(
              child: Icon(
                icon,
                color: isDark ? iconColor.withValues(alpha: 0.9) : iconColor,
                size: 24,
              ),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            title,
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w600,
              color: ThemeHelper.textColor(context),
            ),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------
  // 5. METRICS GRID
  // ---------------------------------------------------------
  Widget _buildMetricsGrid({bool isDesktop = false}) {
    final l10n = AppLocalizations.of(context)!;
    List<Widget> cards = [];

    for (final key in _metricsOrder.where(_isDashboardOptionVisible)) {
      if (!_enabledMetrics.contains(key)) continue;

      if (key == 'total_stock' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          (_hasPermission('manage_inventory') ||
              _hasPermission('view_inventory'))) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.totalStock,
            value: _stats['totalProducts'].toString(),
            icon: Icons.inventory_2_outlined,
            iconColor: const Color(0xFF2563EB),
            bgColor: const Color(0xFFEFF6FF),
            changeText: 'Synced from server',
            changeColor: const Color(0xFF16A34A),
            vsText: '',
            sparklineColor: const Color(0xFF2563EB),
            sparklineData: [2, 3, 2, 4, 3, 5, 4, 6],
            onTap: () {
              setState(() {
                _inventoryStockFilter = 'All';
                _inventoryTypeFilter = 'All';
                _inventoryCategoryFilter = 'All';
                _currentIndex = 2; // Switch to Inventory tab
              });
            },
          ),
        );
      } else if (key == 'total_services' &&
          (_businessType == 'service' || _businessType == 'both') &&
          _hasPermission('manage_services')) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.totalServices,
            value: _stats['totalServices'].toString(),
            icon: Icons.business_center_outlined,
            iconColor: const Color(0xFF7C3AED),
            bgColor: const Color(0xFFF5F3FF),
            changeText: 'Offered services',
            changeColor: const Color(0xFF7C3AED),
            vsText: '',
            sparklineColor: const Color(0xFF7C3AED),
            sparklineData: [3, 4, 5, 4, 6, 5, 7],
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder:
                      (context) =>
                          const ServicesPage(showDesktopSidebar: false),
                ),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'service_records' &&
          (_businessType == 'service' || _businessType == 'both') &&
          _hasPermission('manage_services')) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.serviceRecords,
            value: _stats['totalServiceRecords'].toString(),
            icon: Icons.assignment_turned_in_outlined,
            iconColor: const Color(0xFF0D9488),
            bgColor: const Color(0xFFF0FDFA),
            changeText: 'Completed jobs',
            changeColor: const Color(0xFF0D9488),
            vsText: '',
            sparklineColor: const Color(0xFF0D9488),
            sparklineData: [2, 5, 4, 6, 7, 5, 8],
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => const ServiceRecordsPage(),
                ),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'service_categories' &&
          (_businessType == 'service' || _businessType == 'both') &&
          _hasPermission('manage_services')) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.serviceCategories,
            value: _stats['serviceCategoryCount'].toString(),
            icon: Icons.design_services_outlined,
            iconColor: const Color(0xFF16A34A),
            bgColor: const Color(0xFFF0FDF4),
            changeText: 'Active service types',
            changeColor: const Color(0xFF16A34A),
            vsText: '',
            sparklineColor: const Color(0xFF16A34A),
            sparklineData: [5, 4, 6, 3, 4, 2, 3],
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder:
                      (context) => const ManageCategoriesPage(isService: true),
                ),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'low_stock' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          (_hasPermission('manage_inventory') ||
              _hasPermission('view_inventory'))) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.lowStockItems,
            value: _stats['lowStockCount'].toString(),
            icon: Icons.warning_amber_outlined,
            iconColor: const Color(0xFFEA580C),
            bgColor: const Color(0xFFFFF7ED),
            changeText:
                _stats['lowStockCount'] > 0 ? 'Needs attention' : 'All good',
            changeColor:
                _stats['lowStockCount'] > 0
                    ? const Color(0xFFEA580C)
                    : const Color(0xFF16A34A),
            vsText: '',
            sparklineColor: const Color(0xFFEA580C),
            sparklineData: [2, 2, 3, 2, 4, 3, 2, 4],
            onTap: () {
              setState(() {
                _inventoryStockFilter = 'Low / Out';
                _inventoryTypeFilter = 'All';
                _inventoryCategoryFilter = 'All';
                _currentIndex = 2; // Switch to Inventory tab
              });
            },
          ),
        );
      } else if (key == 'active_branches' &&
          _hasPermission('manage_branches')) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.activeBranches,
            value: _stats['branchCount'].toString(),
            icon: Icons.storefront_outlined,
            iconColor: const Color(0xFF7C3AED),
            bgColor: const Color(0xFFF5F3FF),
            changeText: 'Synced branches',
            changeColor: const Color(0xFF94A3B8),
            vsText: '',
            sparklineColor: const Color(0xFF7C3AED),
            sparklineData: [1, 1, 1, 2, 2, 2, 2, 2],
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const BranchesPage()),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'product_categories' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          (_hasPermission('manage_inventory') ||
              _hasPermission('view_inventory'))) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.productCategories,
            value: _stats['categoryCount'].toString(),
            icon: Icons.category_outlined,
            iconColor: const Color(0xFFDB2777),
            bgColor: const Color(0xFFFDF2F8),
            changeText: 'Active categories',
            changeColor: const Color(0xFF16A34A),
            vsText: '',
            sparklineColor: const Color(0xFFDB2777),
            sparklineData: [3, 4, 3, 5, 4, 6, 5, 7],
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder:
                      (context) => const ManageCategoriesPage(isService: false),
                ),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'today_sales' &&
          (_businessType == 'pos' || _businessType == 'both') &&
          _hasPermission('manage_sales')) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.todaySales,
            value:
                (() {
                  final todayRevenue = _stats['todayRevenue'] as double? ?? 0.0;
                  if (todayRevenue >= 1000000) {
                    return 'TZS ${(todayRevenue / 1000000).toStringAsFixed(2)}M';
                  } else if (todayRevenue >= 1000) {
                    return 'TZS ${(todayRevenue / 1000).toStringAsFixed(1)}K';
                  } else {
                    return 'TZS ${todayRevenue.toStringAsFixed(0)}';
                  }
                })(),
            icon: Icons.assignment_outlined,
            iconColor: const Color(0xFF0D9488),
            bgColor: const Color(0xFFF0FDFA),
            changeText: 'Synced live',
            changeColor: const Color(0xFF16A34A),
            vsText: '',
            sparklineColor: const Color(0xFF0D9488),
            sparklineData: [4, 5, 4, 6, 7, 6, 8, 9],
            onTap: () {
              setState(() {
                _currentIndex = 1; // Switch to Transactions tab
              });
            },
          ),
        );
      } else if (key == 'today_expenses' && _hasPermission('manage_expenses')) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.todayExpenses,
            value:
                (() {
                  final todayExpenses =
                      _stats['todayExpenses'] as double? ?? 0.0;
                  if (todayExpenses >= 1000000) {
                    return 'TZS ${(todayExpenses / 1000000).toStringAsFixed(2)}M';
                  } else if (todayExpenses >= 1000) {
                    return 'TZS ${(todayExpenses / 1000).toStringAsFixed(1)}K';
                  } else {
                    return 'TZS ${todayExpenses.toStringAsFixed(0)}';
                  }
                })(),
            icon: Icons.payments_outlined,
            iconColor: const Color(0xFFEF4444),
            bgColor: const Color(0xFFFEF2F2),
            changeText: 'Synced live',
            changeColor: const Color(0xFFEF4444),
            vsText: '',
            sparklineColor: const Color(0xFFEF4444),
            sparklineData: [2, 4, 3, 2, 5, 3, 4, 2],
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const ExpensesPage()),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      } else if (key == 'today_profit' && _hasPermission('manage_sales')) {
        cards.add(
          _buildGridMetricCard(
            title: l10n.todayProfit,
            value:
                (() {
                  final profit = _stats['todayNetProfit'] as double? ?? 0.0;
                  final sign = profit < 0 ? '-' : '';
                  final absProfit = profit.abs();
                  if (absProfit >= 1000000) {
                    return '$sign TZS ${(absProfit / 1000000).toStringAsFixed(2)}M';
                  } else if (absProfit >= 1000) {
                    return '$sign TZS ${(absProfit / 1000).toStringAsFixed(1)}K';
                  } else {
                    return '$sign TZS ${absProfit.toStringAsFixed(0)}';
                  }
                })(),
            icon: Icons.monetization_on_outlined,
            iconColor: const Color(0xFF10B981),
            bgColor: const Color(0xFFECFDF5),
            changeText: 'Net income today',
            changeColor: const Color(0xFF10B981),
            vsText: '',
            sparklineColor: const Color(0xFF10B981),
            sparklineData: [4, 6, 5, 8, 7, 9, 8, 10],
            onTap: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const ProfitLossPage()),
              );
              _loadStats();
              _syncAllData();
            },
          ),
        );
      }
    }

    if (cards.isEmpty) {
      return Container(
        padding: const EdgeInsets.symmetric(vertical: 24),
        alignment: Alignment.center,
        child: Text(
          l10n.noMetricsEnabled,
          style: TextStyle(
            color: ThemeHelper.textMuted(context),
            fontSize: 13,
            fontStyle: FontStyle.italic,
          ),
        ),
      );
    }

    final String metricsTitle =
        Localizations.localeOf(context).languageCode == 'sw'
            ? 'Vipimo vya Leo'
            : "Today's Metrics";

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Text(
                  metricsTitle,
                  style: TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                    color: ThemeHelper.textColor(context),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 6,
                    vertical: 2,
                  ),
                  decoration: BoxDecoration(
                    color:
                        ThemeHelper.isDark(context)
                            ? const Color(0xFF1E293B)
                            : const Color(0xFFF1F5F9),
                    borderRadius: BorderRadius.circular(4),
                  ),
                  child: Row(
                    children: [
                      Text(
                        Localizations.localeOf(context).languageCode == 'sw'
                            ? 'Sogeza'
                            : 'Slide',
                        style: TextStyle(
                          fontSize: 8,
                          fontWeight: FontWeight.bold,
                          color: ThemeHelper.textMuted(context),
                        ),
                      ),
                      const SizedBox(width: 2),
                      Icon(
                        Icons.double_arrow,
                        size: 8,
                        color: ThemeHelper.textMuted(context),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            GestureDetector(
              onTap: _showEditQuickActionsDialog,
              child: Row(
                children: [
                  Text(
                    l10n.editMenu,
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                      color: ThemeHelper.textMuted(context),
                    ),
                  ),
                  const SizedBox(width: 4),
                  Icon(
                    Icons.edit_outlined,
                    size: 14,
                    color: ThemeHelper.textMuted(context),
                  ),
                ],
              ),
            ),
          ],
        ),
        const SizedBox(height: 12),
        isDesktop
            ? Wrap(
              spacing: 16,
              runSpacing: 16,
              children:
                  cards.map((card) {
                    return SizedBox(width: 175, height: 135, child: card);
                  }).toList(),
            )
            : SizedBox(
              height: 135,
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                clipBehavior: Clip.none,
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children:
                      cards.asMap().entries.map((entry) {
                        final index = entry.key;
                        final card = entry.value;
                        return Container(
                          width: 165,
                          margin: EdgeInsets.only(
                            right: index == cards.length - 1 ? 0 : 12,
                          ),
                          child: card,
                        );
                      }).toList(),
                ),
              ),
            ),
      ],
    );
  }

  Widget _buildGridMetricCard({
    required String title,
    required String value,
    required IconData icon,
    required Color iconColor,
    required Color bgColor,
    required String changeText,
    required Color changeColor,
    required String vsText,
    required Color sparklineColor,
    required List<double> sparklineData,
    VoidCallback? onTap,
  }) {
    final isDark = ThemeHelper.isDark(context);
    final finalBgColor = isDark ? iconColor.withValues(alpha: 0.15) : bgColor;

    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            // Header
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(6),
                  decoration: BoxDecoration(
                    color: finalBgColor,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(icon, color: iconColor, size: 14),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    title,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                      color: ThemeHelper.textMuted(context),
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 2),
            // Value
            FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerLeft,
              child: Text(
                value,
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.w900,
                  color: ThemeHelper.textColor(context),
                  letterSpacing: -0.5,
                ),
              ),
            ),
            const SizedBox(height: 2),
            // Change text
            Row(
              children: [
                Text(
                  changeText,
                  style: TextStyle(
                    fontSize: 9,
                    fontWeight: FontWeight.bold,
                    color: changeColor,
                  ),
                ),
                if (vsText.isNotEmpty) ...[
                  const SizedBox(width: 4),
                  Text(
                    vsText,
                    style: const TextStyle(
                      fontSize: 9,
                      color: Color(0xFF94A3B8),
                    ),
                  ),
                ],
              ],
            ),
            const Spacer(),
            // Sparkline
            SizedBox(
              height: 20,
              width: double.infinity,
              child: CustomPaint(
                painter: SparklinePainter(
                  color: sparklineColor,
                  data: sparklineData,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ---------------------------------------------------------
  // 6. CHARTS SECTION
  // ---------------------------------------------------------
  Widget _buildChartsSection() {
    final l10n = AppLocalizations.of(context)!;
    final String languageCode = Localizations.localeOf(context).languageCode;

    final List<double> weeklySales = List<double>.from(
      _stats['weeklySales'] ?? [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0],
    );
    final double weeklyTotal = weeklySales.reduce((a, b) => a + b);
    final currencyFormatter = NumberFormat.currency(
      symbol: 'TZS ',
      decimalDigits: 0,
    );

    double maxVal = weeklySales.reduce((a, b) => a > b ? a : b);
    final int todayIndex = DateTime.now().weekday - 1; // 0 = Mon, 6 = Sun

    String formatCompact(double val) {
      if (val >= 1000000) {
        return '${(val / 1000000).toStringAsFixed(1)}M';
      } else if (val >= 1000) {
        return '${(val / 1000).toStringAsFixed(0)}K';
      } else {
        return val.toStringAsFixed(0);
      }
    }

    final totalProducts = _stats['totalProducts'] as int? ?? 0;
    final lowStockCount = _stats['lowStockCount'] as int? ?? 0;
    final outOfStockCount = _stats['outOfStockCount'] as int? ?? 0;

    int outOfStock = outOfStockCount;
    int critical = 0;
    int low = 0;

    if (lowStockCount > outOfStockCount) {
      int remainingLow = lowStockCount - outOfStockCount;
      critical = remainingLow ~/ 2;
      low = remainingLow - critical;
    }

    final healthy = (totalProducts - lowStockCount).clamp(0, totalProducts);

    double healthyPercent = 100.0;
    double lowPercent = 0.0;
    double criticalPercent = 0.0;
    double outOfStockPercent = 0.0;

    if (totalProducts > 0) {
      healthyPercent = (healthy / totalProducts) * 100;
      lowPercent = (low / totalProducts) * 100;
      criticalPercent = (critical / totalProducts) * 100;
      outOfStockPercent = (outOfStock / totalProducts) * 100;
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Sales Overview
        Container(
          height: 200,
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: ThemeHelper.cardColor(context),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: ThemeHelper.dividerColor(context)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    l10n.salesOverview,
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 6,
                      vertical: 2,
                    ),
                    decoration: BoxDecoration(
                      border: Border.all(
                        color: ThemeHelper.dividerColor(context),
                      ),
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: Row(
                      children: [
                        Text(
                          l10n.thisWeek,
                          style: TextStyle(
                            fontSize: 9,
                            color: ThemeHelper.textColor(context),
                          ),
                        ),
                        const Icon(Icons.keyboard_arrow_down, size: 10),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                currencyFormatter.format(weeklyTotal),
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w900,
                ),
              ),
              const Spacer(),
              // Bar Chart
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                crossAxisAlignment: CrossAxisAlignment.end,
                children: List.generate(7, (idx) {
                  final weekdays = List.generate(7, (i) {
                    final now = DateTime.now();
                    final difference = now.weekday - 1; // days since Monday
                    final monday = now.subtract(Duration(days: difference));
                    final day = monday.add(Duration(days: i));
                    return DateFormat('E', languageCode).format(day);
                  });
                  final val = weeklySales[idx];
                  double h = 8.0;
                  if (maxVal > 0) {
                    h = (val / maxVal) * 80.0 + 8.0;
                  }
                  final isToday = idx == todayIndex;
                  return _buildBar(
                    weekdays[idx],
                    h,
                    isToday,
                    val > 0 ? formatCompact(val) : null,
                  );
                }),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildBar(
    String label,
    double height,
    bool isHighlighted, [
    String? topLabel,
  ]) {
    return Column(
      mainAxisAlignment: MainAxisAlignment.end,
      children: [
        if (topLabel != null)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 2),
            margin: const EdgeInsets.only(bottom: 4),
            decoration: BoxDecoration(
              color: const Color(0xFF2563EB),
              borderRadius: BorderRadius.circular(4),
            ),
            child: Text(
              topLabel,
              style: TextStyle(
                color: ThemeHelper.cardColor(context),
                fontSize: 6,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
        Container(
          width: 12,
          height: height,
          decoration: BoxDecoration(
            color:
                isHighlighted
                    ? const Color(0xFF2563EB)
                    : const Color(0xFFBFDBFE),
            borderRadius: BorderRadius.circular(4),
          ),
        ),
        const SizedBox(height: 6),
        Text(
          label,
          style: TextStyle(fontSize: 8, color: ThemeHelper.textMuted(context)),
        ),
      ],
    );
  }

  Widget _buildLegendRow(Color color, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              Container(
                width: 6,
                height: 6,
                decoration: BoxDecoration(color: color, shape: BoxShape.circle),
              ),
              const SizedBox(width: 4),
              Text(
                label,
                style: TextStyle(
                  fontSize: 8,
                  color: ThemeHelper.textMuted(context),
                ),
              ),
            ],
          ),
          Text(
            value,
            style: const TextStyle(fontSize: 8, fontWeight: FontWeight.bold),
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------
  // 7. RECENT ACTIVITY
  // ---------------------------------------------------------
  Widget _buildRecentActivity() {
    final l10n = AppLocalizations.of(context)!;
    final List<Map<String, dynamic>> recentActivities =
        List<Map<String, dynamic>>.from(_stats['recentActivity'] ?? []);

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                l10n.recentActivity,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w800,
                ),
              ),
              GestureDetector(
                onTap: () {
                  setState(() {
                    _currentIndex = 1; // Switch to Transactions tab
                  });
                },
                child: Row(
                  children: [
                    Text(
                      l10n.viewAll,
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: ThemeHelper.textMuted(context),
                      ),
                    ),
                    Icon(
                      Icons.chevron_right,
                      size: 14,
                      color: ThemeHelper.textMuted(context),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          if (recentActivities.isEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 24.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(
                    Icons.history,
                    size: 32,
                    color: ThemeHelper.textMuted(context),
                  ),
                  const SizedBox(height: 8),
                  Text(
                    l10n.noRecentActivities,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    l10n.recentTransactionsHere,
                    style: TextStyle(
                      fontSize: 10,
                      color: ThemeHelper.textMuted(context),
                    ),
                  ),
                ],
              ),
            )
          else
            ...recentActivities.map((act) {
              final parsedDate = act['dateTime'] as DateTime;
              final timeStr = DateFormat('hh:mm a').format(parsedDate);

              final title = act['title'] as String;
              String displayTitle = title;
              if (title == 'Sale completed') {
                displayTitle = l10n.saleCompleted;
              } else if (title == 'Expense recorded') {
                displayTitle = l10n.expenseRecorded;
              }

              final subtitle = act['subtitle'] as String;
              String displaySubtitle = subtitle;
              if (subtitle.contains('Walk-in')) {
                displaySubtitle = subtitle.replaceAll('Walk-in', l10n.walkIn);
              }

              return GestureDetector(
                onTap: () async {
                  final saleId = int.tryParse(act['id']?.toString() ?? '') ?? 0;
                  if (act['type'] == 'sale' && saleId > 0) {
                    await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder:
                            (context) => TransactionDetailsPage(saleId: saleId),
                      ),
                    );
                    _syncAllData();
                  }
                },
                child: _buildActivityListItem(
                  time: timeStr,
                  icon: act['icon'] as IconData,
                  iconColor: act['color'] as Color,
                  bgColor: (act['color'] as Color).withValues(alpha: 0.1),
                  title: displayTitle,
                  subtitle: displaySubtitle,
                  rightValue: act['amountText'] as String?,
                  rightColor: act['color'] as Color,
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildActivityListItem({
    required String time,
    required IconData icon,
    required Color iconColor,
    required Color bgColor,
    required String title,
    required String subtitle,
    String? rightValue,
    Color? rightColor,
    bool showArrow = false,
  }) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Row(
        children: [
          SizedBox(
            width: 50,
            child: Text(
              time,
              style: TextStyle(
                fontSize: 10,
                color: ThemeHelper.textMuted(context),
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(color: bgColor, shape: BoxShape.circle),
            child: Icon(icon, color: iconColor, size: 16),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                    color: ThemeHelper.textColor(context),
                  ),
                ),
                Text(
                  subtitle,
                  style: const TextStyle(
                    fontSize: 10,
                    color: Color(0xFF94A3B8),
                  ),
                ),
              ],
            ),
          ),
          if (rightValue != null)
            Text(
              rightValue,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.bold,
                color: rightColor,
              ),
            ),
          if (showArrow)
            const Icon(Icons.chevron_right, size: 16, color: Color(0xFF94A3B8)),
        ],
      ),
    );
  }

  // ---------------------------------------------------------
  // 8. BOTTOM NAVIGATION BAR
  // ---------------------------------------------------------
  Widget _buildBottomNavBar() {
    final l10n = AppLocalizations.of(context)!;
    final bottomInset = MediaQuery.of(context).padding.bottom;
    return Container(
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 16,
            offset: const Offset(0, -4),
          ),
        ],
        border: Border(
          top: BorderSide(
            color: ThemeHelper.dividerColor(context),
            width: 0.5,
          ),
        ),
      ),
      // Top padding for the nav items + bottom inset for the system gesture bar
      padding: EdgeInsets.only(
        top: 10,
        bottom: bottomInset > 0 ? bottomInset : 12,
        left: 8,
        right: 8,
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: [
          _buildNavItem(0, Icons.home_filled, l10n.navDashboard),
          if (_hasPermission('manage_sales') ||
              _hasPermission('manage_expenses') ||
              _hasPermission('manage_purchases'))
            _buildNavItem(1, Icons.payments_outlined, l10n.navTransactions),
          if (_businessType == 'service'
              ? (_showServiceFeatures && _hasPermission('manage_services'))
              : (_hasPermission('manage_inventory') ||
                  _hasPermission('view_inventory')))
            _buildNavItem(
              2,
              _businessType == 'service'
                  ? Icons.assignment_turned_in_outlined
                  : Icons.inventory_2_outlined,
              _businessType == 'service'
                  ? l10n.navServiceJobs
                  : l10n.navInventory,
            ),
          if (_hasPermission('view_reports') ||
              _hasPermission('view_sales_reports') ||
              _hasPermission('view_inventory_reports') ||
              _hasPermission('view_purchase_reports') ||
              _hasPermission('view_expense_reports') ||
              _hasPermission('view_profit_loss'))
            _buildNavItem(3, Icons.assignment_outlined, l10n.navReports),
          ValueListenableBuilder<int>(
            valueListenable: OrderNotificationService().unreadCountNotifier,
            builder: (context, unreadCount, child) {
              return _buildNavItem(
                4,
                Icons.grid_view_outlined,
                l10n.navMore,
                badgeCount: unreadCount,
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildNavItem(
    int index,
    IconData icon,
    String label, {
    int badgeCount = 0,
  }) {
    final isActive = _currentIndex == index;
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final activeColor = AppColors.orange;
    final inactiveColor = isDark ? const Color(0xFF64748B) : const Color(0xFF94A3B8);
    final activeBg = AppColors.orange.withValues(alpha: 0.10);

    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: () {
        setState(() {
          _currentIndex = index;
          if (index == 2) {
            _inventoryStockFilter = null;
            _inventoryTypeFilter = null;
            _inventoryCategoryFilter = null;
          }
        });
        _loadBusinessType();
        _loadStats();
      },
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 220),
        curve: Curves.easeInOut,
        padding: EdgeInsets.symmetric(
          horizontal: isActive ? 16 : 8,
          vertical: 6,
        ),
        decoration: BoxDecoration(
          color: isActive ? activeBg : Colors.transparent,
          borderRadius: BorderRadius.circular(20),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Stack(
              clipBehavior: Clip.none,
              children: [
                AnimatedSwitcher(
                  duration: const Duration(milliseconds: 180),
                  child: Icon(
                    icon,
                    key: ValueKey(isActive),
                    color: isActive ? activeColor : inactiveColor,
                    size: 22,
                  ),
                ),
                if (badgeCount > 0)
                  Positioned(
                    right: -5,
                    top: -5,
                    child: Container(
                      padding: const EdgeInsets.all(2),
                      decoration: const BoxDecoration(
                        color: Color(0xFFEF4444),
                        shape: BoxShape.circle,
                      ),
                      constraints: const BoxConstraints(
                        minWidth: 15,
                        minHeight: 15,
                      ),
                      child: Text(
                        '$badgeCount',
                        textAlign: TextAlign.center,
                        style: TextStyle(
                          color: ThemeHelper.cardColor(context),
                          fontSize: 8,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 3),
            AnimatedDefaultTextStyle(
              duration: const Duration(milliseconds: 180),
              style: TextStyle(
                color: isActive ? activeColor : inactiveColor,
                fontSize: 10,
                fontWeight: isActive ? FontWeight.w700 : FontWeight.w400,
              ),
              child: Text(label),
            ),
          ],
        ),
      ),
    );
  }
}

// =========================================================
// CUSTOM PAINTERS FOR CHARTS
// =========================================================

class HeroChartPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final path = Path();

    // Smooth bezier curve coordinates matching the screenshot roughly
    path.moveTo(size.width * 0.45, size.height * 0.65);
    path.quadraticBezierTo(
      size.width * 0.5,
      size.height * 0.5,
      size.width * 0.55,
      size.height * 0.6,
    );
    path.quadraticBezierTo(
      size.width * 0.65,
      size.height * 0.7,
      size.width * 0.7,
      size.height * 0.5,
    );
    path.quadraticBezierTo(
      size.width * 0.8,
      size.height * 0.35,
      size.width * 0.85,
      size.height * 0.45,
    );
    path.quadraticBezierTo(
      size.width * 0.9,
      size.height * 0.5,
      size.width * 0.95,
      size.height * 0.35,
    );

    // Neon glow paint
    final glowPaint =
        Paint()
          ..color = const Color(0xFF38BDF8).withValues(alpha: 0.3)
          ..strokeWidth = 6
          ..style = PaintingStyle.stroke;
    canvas.drawPath(path, glowPaint);

    // Main line paint
    final linePaint =
        Paint()
          ..color = const Color(0xFF38BDF8)
          ..strokeWidth = 2.5
          ..style = PaintingStyle.stroke;
    canvas.drawPath(path, linePaint);

    // Draw gradient fill below
    final fillPath = Path.from(path);
    fillPath.lineTo(size.width * 0.95, size.height);
    fillPath.lineTo(size.width * 0.45, size.height);
    fillPath.close();

    final fillPaint =
        Paint()
          ..shader = LinearGradient(
            begin: Alignment.topCenter,
            end: Alignment.bottomCenter,
            colors: [
              const Color(0xFF38BDF8).withValues(alpha: 0.2),
              const Color(0xFF38BDF8).withValues(alpha: 0.0),
            ],
          ).createShader(Rect.fromLTWH(0, 0, size.width, size.height));

    canvas.drawPath(fillPath, fillPaint);

    // End dot glowing halo
    canvas.drawCircle(
      Offset(size.width * 0.95, size.height * 0.35),
      6,
      Paint()..color = const Color(0xFF38BDF8).withValues(alpha: 0.4),
    );
    // End dot white center
    canvas.drawCircle(
      Offset(size.width * 0.95, size.height * 0.35),
      3,
      Paint()..color = Colors.white,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class SparklinePainter extends CustomPainter {
  final Color color;
  final List<double> data;

  SparklinePainter({required this.color, required this.data});

  @override
  void paint(Canvas canvas, Size size) {
    if (data.isEmpty) return;

    final paint =
        Paint()
          ..color = color
          ..strokeWidth = 1.5
          ..style = PaintingStyle.stroke;

    final path = Path();

    double minVal = data.reduce(math.min);
    double maxVal = data.reduce(math.max);
    double range = maxVal - minVal;
    if (range == 0) range = 1;

    double stepX = size.width / (data.length - 1);

    for (int i = 0; i < data.length; i++) {
      double x = i * stepX;
      double y = size.height - ((data[i] - minVal) / range) * size.height;
      if (i == 0) {
        path.moveTo(x, y);
      } else {
        path.lineTo(x, y);
      }
    }

    canvas.drawPath(path, paint);

    // Draw dot at end
    final dotPaint = Paint()..color = color;
    double endY = size.height - ((data.last - minVal) / range) * size.height;
    canvas.drawCircle(Offset(size.width, endY), 2.5, dotPaint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => true;
}

class DonutChartPainter extends CustomPainter {
  final double healthyPercent;
  final double lowStockPercent;
  final double outOfStockPercent;

  DonutChartPainter({
    required this.healthyPercent,
    required this.lowStockPercent,
    required this.outOfStockPercent,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width / 2, size.height / 2);
    final radius = size.width / 2;

    final rect = Rect.fromCircle(center: center, radius: radius);

    // Healthy (Green)
    final paint1 =
        Paint()
          ..color = const Color(0xFF10B981)
          ..style = PaintingStyle.stroke
          ..strokeWidth = 8
          ..strokeCap = StrokeCap.round;

    // Low (Orange)
    final paint2 =
        Paint()
          ..color = const Color(0xFFF59E0B)
          ..style = PaintingStyle.stroke
          ..strokeWidth = 8
          ..strokeCap = StrokeCap.round;

    // Out of Stock (Red)
    final paint3 =
        Paint()
          ..color = const Color(0xFFEF4444)
          ..style = PaintingStyle.stroke
          ..strokeWidth = 8
          ..strokeCap = StrokeCap.round;

    double startAngle = -math.pi / 2;

    // Draw Out of Stock
    double sweep3 = (outOfStockPercent / 100) * 2 * math.pi;
    if (sweep3 > 0) {
      canvas.drawArc(rect, startAngle, sweep3, false, paint3);
      startAngle += sweep3 + 0.05;
    }

    // Draw Low
    double sweep2 = (lowStockPercent / 100) * 2 * math.pi;
    if (sweep2 > 0) {
      canvas.drawArc(rect, startAngle, sweep2, false, paint2);
      startAngle += sweep2 + 0.05;
    }

    // Draw Healthy
    double sweep1 =
        2 * math.pi -
        (sweep3 + sweep2 + (sweep3 > 0 ? 0.05 : 0) + (sweep2 > 0 ? 0.05 : 0));
    if (sweep1 > 0) {
      canvas.drawArc(rect, startAngle, sweep1, false, paint1);
    }
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => true;
}

class _DesktopLineChartPainter extends CustomPainter {
  final List<double> weeklySales;
  final bool isDark;

  _DesktopLineChartPainter({required this.weeklySales, required this.isDark});

  @override
  void paint(Canvas canvas, Size size) {
    double maxVal = 1.0;
    if (weeklySales.isNotEmpty) {
      for (final v in weeklySales) {
        if (v > maxVal) maxVal = v;
      }
    }

    final points = <Offset>[];
    final count = weeklySales.isNotEmpty ? weeklySales.length : 7;
    for (int i = 0; i < count; i++) {
      final val = i < weeklySales.length ? weeklySales[i] : 0.0;
      final x = (size.width / (count - 1)) * i;
      final y = size.height * 0.80 - ((val / maxVal) * (size.height * 0.65));
      points.add(Offset(x, y));
    }

    // Fill Gradient Area
    final fillPath = Path()..moveTo(points[0].dx, points[0].dy);
    for (int i = 1; i < points.length; i++) {
      fillPath.lineTo(points[i].dx, points[i].dy);
    }
    fillPath.lineTo(size.width, size.height);
    fillPath.lineTo(0, size.height);
    fillPath.close();

    final fillGradient = LinearGradient(
      begin: Alignment.topCenter,
      end: Alignment.bottomCenter,
      colors: [
        const Color(0xFF10B981).withValues(alpha: 0.30),
        const Color(0xFF10B981).withValues(alpha: 0.0),
      ],
    );

    canvas.drawPath(
      fillPath,
      Paint()
        ..shader = fillGradient.createShader(
          Rect.fromLTWH(0, 0, size.width, size.height),
        ),
    );

    // Stroke Path
    final strokePath = Path()..moveTo(points[0].dx, points[0].dy);
    for (int i = 1; i < points.length; i++) {
      strokePath.lineTo(points[i].dx, points[i].dy);
    }

    final linePaint =
        Paint()
          ..color = const Color(0xFF10B981)
          ..strokeWidth = 3.0
          ..style = PaintingStyle.stroke
          ..strokeCap = StrokeCap.round;

    canvas.drawPath(strokePath, linePaint);

    // Draw Node Dots
    final dotPaint = Paint()..color = const Color(0xFF10B981);
    final dotInnerPaint = Paint()..color = Colors.white;

    for (final pt in points) {
      canvas.drawCircle(pt, 5, dotPaint);
      canvas.drawCircle(pt, 2.5, dotInnerPaint);
    }

    // Days text at bottom
    final days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    final textStyle = TextStyle(
      color: isDark ? const Color(0xFF94A3B8) : const Color(0xFF64748B),
      fontSize: 11,
      fontWeight: FontWeight.w500,
    );

    for (int i = 0; i < points.length; i++) {
      final textSpan = TextSpan(text: days[i], style: textStyle);
      final textPainter = TextPainter(
        text: textSpan,
        textDirection: ui.TextDirection.ltr,
      )..layout();
      textPainter.paint(
        canvas,
        Offset(points[i].dx - (textPainter.width / 2), size.height - 14),
      );
    }
  }

  @override
  bool shouldRepaint(covariant _DesktopLineChartPainter oldDelegate) =>
      oldDelegate.weeklySales != weeklySales || oldDelegate.isDark != isDark;
}
