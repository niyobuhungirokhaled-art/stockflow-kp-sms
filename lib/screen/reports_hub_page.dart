import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import 'sales_page.dart';
import 'inventory_page.dart';
import 'purchases_page.dart';
import 'expenses_page.dart';
import 'profit_loss_page.dart';
import 'fast_moving_products_page.dart';
import 'consolidated_report_page.dart';
import 'stock_transfers_page.dart';
import '../models/business_owner.dart';
import '../services/database_helper.dart';
import '../widgets/desktop_sidebar.dart';
import 'dashboard_page.dart';

class ReportsHubPage extends StatefulWidget {
  final bool showDesktopSidebar;
  const ReportsHubPage({
    super.key,
    this.showDesktopSidebar = true,
  });

  @override
  State<ReportsHubPage> createState() => _ReportsHubPageState();
}

class _ReportsHubPageState extends State<ReportsHubPage> {
  bool _isLoading = true;
  bool _hasMultipleBranches = false;
  Map<String, dynamic> _summaryData = {};
  BusinessOwner? _owner;

  Future<void> _loadOwner() async {
    final owner = await DatabaseHelper().getOwner();
    if (mounted) {
      setState(() {
        _owner = owner;
      });
    }
  }

  Future<void> _checkBranches() async {
    try {
      final branches = await DatabaseHelper().getAllBranches();
      if (mounted) {
        setState(() {
          _hasMultipleBranches = branches.length > 1;
        });
      }
    } catch (e) {
      debugPrint('Error checking branches: $e');
    }
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  void _handleSidebarTabSelected(int index) {
    Navigator.pushReplacement(
      context,
      PageRouteBuilder(
        pageBuilder: (context, anim1, anim2) => DashboardPage(initialIndex: index),
        transitionDuration: Duration.zero,
      ),
    );
  }

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _checkBranches();
    _fetchSummary();
  }

  Future<void> _fetchSummary() async {
    if (mounted) setState(() => _isLoading = true);
    try {
      final res = await ProductApiService.fetchReportSummary();
      if (res.isSuccess && res.data != null) {
        if (mounted) {
          setState(() {
            _summaryData = res.data!;
            if (_summaryData['has_multiple_branches'] == true ||
                (_summaryData['branches_count'] != null &&
                    int.tryParse(_summaryData['branches_count'].toString())! > 1)) {
              _hasMultipleBranches = true;
            }
          });
        }
      }
    } catch (e) {
      debugPrint('Error fetching reports summary: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';

    final currencyFormatter = NumberFormat.currency(
      symbol: 'TSh ',
      decimalDigits: 0,
    );

    final salesTotal =
        double.tryParse(
          _summaryData['sales']?['total_amount']?.toString() ??
              _summaryData['product_sales']?.toString() ??
              '0',
        ) ??
        0.0;
    final salesCount = _summaryData['sales']?['count'] ?? 0;

    final inventoryTotalItems =
        _summaryData['inventory']?['total_stock'] ??
        _summaryData['inventory']?['total_items'] ??
        0;
    final lowStockCount = _summaryData['inventory']?['low_stock_count'] ?? 0;

    final expenseTotal =
        double.tryParse(
          _summaryData['expenses']?['total_amount']?.toString() ?? '0',
        ) ??
        0.0;

    final netProfit =
        double.tryParse(
          _summaryData['profit']?['net_profit']?.toString() ?? '0',
        ) ??
        0.0;

    final screenWidth = MediaQuery.of(context).size.width;
    final bool isDesktop = screenWidth >= 800;

    final mainScaffold = Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        backgroundColor: ThemeHelper.cardColor(context),
        elevation: 0.5,
        automaticallyImplyLeading: false,
        title: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: Theme.of(context).primaryColor.withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(
                Icons.bar_chart_rounded,
                color: Theme.of(context).primaryColor,
                size: 22,
              ),
            ),
            const SizedBox(width: 12),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  l10n?.reportsAnalyticsTitle ?? (isSwahili ? 'Ripoti na Uchambuzi' : 'Reports & Analytics'),
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 18,
                  ),
                ),
                Text(
                  l10n?.reportsAnalyticsSubtitle ?? (isSwahili ? 'Ripoti na Uchambuzi wa Biashara' : 'Business Reports & Financial Analytics'),
                  style: TextStyle(
                    color: ThemeHelper.textMuted(context),
                    fontSize: 11,
                  ),
                ),
              ],
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: Icon(Icons.refresh, color: ThemeHelper.textColor(context)),
            onPressed: _fetchSummary,
            tooltip: 'Refresh Reports',
          ),
        ],
      ),
      body:
          _isLoading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                onRefresh: _fetchSummary,
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.all(16.0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildCategoryPills(context),
                      const SizedBox(height: 16),

                      Text(
                        'REPORTS MODULES',
                        style: TextStyle(
                          color: ThemeHelper.textMuted(context),
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 1.2,
                        ),
                      ),
                      const SizedBox(height: 12),

                      // 1. Sales Reports
                      if (_hasPermission('view_sales_reports')) ...[
                        _buildReportCard(
                          context,
                          title: 'Sales Reports',
                          subtitle: 'Track sales history, payments & invoices',
                          icon: Icons.bar_chart_outlined,
                          accentColor: const Color(0xFF3B82F6),
                          kpiLabel: isSwahili ? 'Mauzo ya Mwezi Huu' : 'Total Sales This Month',
                          kpiValue: currencyFormatter.format(salesTotal),
                          badgeText: '$salesCount Orders',
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => const SalesPage(
                                      showReportBottomNav: true,
                                    ),
                              ),
                            );
                          },
                        ),
                        const SizedBox(height: 12),
                      ],

                      // 2. Inventory Reports
                      if (_hasPermission('view_inventory_reports')) ...[
                        _buildReportCard(
                          context,
                          title: 'Inventory Reports',
                          subtitle: 'Stock levels, valuation & movement',
                          icon: Icons.inventory_2_outlined,
                          accentColor: const Color(0xFF8B5CF6),
                          kpiLabel: 'Total Stock Items',
                          kpiValue: '$inventoryTotalItems Items',
                          badgeText:
                              lowStockCount > 0
                                  ? '$lowStockCount Low Stock'
                                  : 'Stock Normal',
                          badgeColor:
                              lowStockCount > 0
                                  ? Colors.redAccent
                                  : Colors.green,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => const InventoryPage(
                                      showReportBottomNav: true,
                                    ),
                              ),
                            );
                          },
                        ),
                        const SizedBox(height: 12),
                      ],

                      // 3. Fast Moving Products Report
                      _buildReportCard(
                        context,
                        title: l10n?.fastMovingProductsTitle ?? 'Fast Moving Products',
                        subtitle: l10n?.fastMovingProductsSubtitle ?? (isSwahili ? 'Uchambuzi wa bidhaa zinazouza kwa kasi' : 'Fast-selling products analysis & reorder alerts'),
                        icon: Icons.trending_up_rounded,
                        accentColor: const Color(0xFFF59E0B),
                        kpiLabel: isSwahili ? 'Uchambuzi wa Mauzo' : 'Fast Sales Analysis',
                        kpiValue: isSwahili ? 'Bidhaa Zinazotoka Kasi' : 'Top Selling Items',
                        badgeText: 'FAST MOVING',
                        badgeColor: const Color(0xFFF59E0B),
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => const FastMovingProductsPage(),
                            ),
                          );
                        },
                      ),
                      const SizedBox(height: 12),

                      // 4. Expense Reports
                      if (_hasPermission('view_expense_reports')) ...[
                        _buildReportCard(
                          context,
                          title: 'Expense Reports',
                          subtitle: 'Operational costs & spending categories',
                          icon: Icons.account_balance_wallet_outlined,
                          accentColor: const Color(0xFFF59E0B),
                          kpiLabel: 'Total Expenses',
                          kpiValue: currencyFormatter.format(expenseTotal),
                          badgeText: 'Expense Records',
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const ExpensesPage(),
                              ),
                            );
                          },
                        ),
                        const SizedBox(height: 12),
                      ],

                      // 5. Profit & Loss
                      if (_hasPermission('view_profit_loss')) ...[
                        _buildReportCard(
                          context,
                          title: 'Profit & Loss',
                          subtitle: 'Comprehensive financial profit statement',
                          icon: Icons.pie_chart_outline_rounded,
                          accentColor:
                              netProfit >= 0
                                  ? const Color(0xFF10B981)
                                  : const Color(0xFFEF4444),
                          kpiLabel: 'Net Profit / Loss',
                          kpiValue: currencyFormatter.format(netProfit),
                          badgeText: netProfit >= 0 ? 'NET PROFIT' : 'NET LOSS',
                          badgeColor:
                              netProfit >= 0 ? Colors.green : Colors.red,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const ProfitLossPage(),
                              ),
                            );
                          },
                        ),
                        const SizedBox(height: 12),
                      ],

                      // 6. Consolidated Report (Multi-Branch)
                      if (_hasMultipleBranches) ...[
                        _buildReportCard(
                          context,
                          title: isSwahili ? 'Ripoti Jumuishi' : 'Consolidated Report',
                          subtitle: isSwahili ? 'Muhtasari wa utendaji wa matawi yote' : 'Executive multi-branch financial comparison',
                          icon: Icons.apartment_rounded,
                          accentColor: const Color(0xFF6366F1),
                          kpiLabel: isSwahili ? 'Matawi Biashara' : 'Multi-Branch',
                          kpiValue: isSwahili ? 'Matawi Yote' : 'All Active Branches',
                          badgeText: 'MULTI-BRANCH',
                          badgeColor: const Color(0xFF6366F1),
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const ConsolidatedReportPage(),
                              ),
                            );
                          },
                        ),
                        const SizedBox(height: 12),
                        _buildReportCard(
                          context,
                          title: isSwahili ? 'Uhamisho wa Stock' : 'Stock Transfers',
                          subtitle: isSwahili ? 'Hamisha na kupokea stock kati ya matawi' : 'Transfer & receive stock between branches',
                          icon: Icons.swap_horiz_rounded,
                          accentColor: const Color(0xFFEC4899),
                          kpiLabel: isSwahili ? 'Uhamisho wa Stock' : 'Inter-Branch Stock',
                          kpiValue: isSwahili ? 'Tuma & Pokea' : 'Transfer & Receive',
                          badgeText: 'STOCK TRANSFERS',
                          badgeColor: const Color(0xFFEC4899),
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const StockTransfersPage(),
                              ),
                            );
                          },
                        ),
                        const SizedBox(height: 24),
                      ],
                    ],
                  ),
                ),
              ),
    );

    if (isDesktop && widget.showDesktopSidebar) {
      return Scaffold(
        backgroundColor: ThemeHelper.bgColor(context),
        body: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            DesktopSidebar(
              currentIndex: 4,
              onTabSelected: _handleSidebarTabSelected,
              ownerName: _owner?.name ?? 'Business Owner',
              businessType: _owner?.businessType ?? 'Retail',
              hasPermission: _hasPermission,
            ),
            Expanded(child: mainScaffold),
          ],
        ),
      );
    }

    return mainScaffold;
  }

  Widget _buildCategoryPills(BuildContext context) {
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';
    final categories = [
      {
        'label': 'All Modules',
        'icon': Icons.grid_view_rounded,
        'action': () {},
      },
      if (_hasPermission('view_sales_reports'))
        {
          'label': 'Sales',
          'icon': Icons.bar_chart_outlined,
          'action': () {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder:
                    (context) => const SalesPage(showReportBottomNav: true),
              ),
            );
          },
        },
      if (_hasPermission('view_inventory_reports'))
        {
          'label': 'Inventory',
          'icon': Icons.inventory_2_outlined,
          'action': () {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder:
                    (context) => const InventoryPage(showReportBottomNav: true),
              ),
            );
          },
        },
      if (_hasPermission('view_purchase_reports'))
        {
          'label': 'Purchases',
          'icon': Icons.shopping_bag_outlined,
          'action': () {
            Navigator.push(
              context,
              MaterialPageRoute(builder: (context) => const PurchasesPage()),
            );
          },
        },
      if (_hasPermission('view_expense_reports'))
        {
          'label': 'Expenses',
          'icon': Icons.account_balance_wallet_outlined,
          'action': () {
            Navigator.push(
              context,
              MaterialPageRoute(builder: (context) => const ExpensesPage()),
            );
          },
        },
      if (_hasPermission('view_profit_loss'))
        {
          'label': 'Profit & Loss',
          'icon': Icons.pie_chart_outline_rounded,
          'action': () {
            Navigator.push(
              context,
              MaterialPageRoute(builder: (context) => const ProfitLossPage()),
            );
          },
        },
      if (_hasMultipleBranches)
        {
          'label': isSwahili ? 'Ripoti Jumuishi' : 'Consolidated',
          'icon': Icons.apartment_rounded,
          'action': () {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (context) => const ConsolidatedReportPage(),
              ),
            );
          },
        },
    ];

    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children:
            categories.map((cat) {
              final isAll = cat['label'] == 'All Modules';
              return Padding(
                padding: const EdgeInsets.only(right: 8.0),
                child: InkWell(
                  onTap: cat['action'] as VoidCallback,
                  borderRadius: BorderRadius.circular(20),
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 8,
                    ),
                    decoration: BoxDecoration(
                      color:
                          isAll
                              ? Theme.of(context).primaryColor
                              : ThemeHelper.cardColor(context),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color:
                            isAll
                                ? Theme.of(context).primaryColor
                                : ThemeHelper.dividerColor(context),
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          cat['icon'] as IconData,
                          size: 14,
                          color:
                              isAll
                                  ? Colors.white
                                  : ThemeHelper.textColor(context),
                        ),
                        const SizedBox(width: 6),
                        Text(
                          cat['label'] as String,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color:
                                isAll
                                    ? Colors.white
                                    : ThemeHelper.textColor(context),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }).toList(),
      ),
    );
  }

  Widget _buildReportCard(
    BuildContext context, {
    required String title,
    required String subtitle,
    required IconData icon,
    required Color accentColor,
    required String kpiLabel,
    required String kpiValue,
    required String badgeText,
    Color? badgeColor,
    required VoidCallback onTap,
  }) {
    final cardBg = ThemeHelper.cardColor(context);
    final borderColor = ThemeHelper.dividerColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: cardBg,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: borderColor),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.03),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: accentColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Icon(icon, color: accentColor, size: 26),
            ),
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Text(
                          title,
                          style: TextStyle(
                            color: textColor,
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Flexible(
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 3,
                          ),
                          decoration: BoxDecoration(
                            color: (badgeColor ?? accentColor).withValues(
                              alpha: 0.12,
                            ),
                            borderRadius: BorderRadius.circular(6),
                            border: Border.all(
                              color: (badgeColor ?? accentColor).withValues(
                                alpha: 0.3,
                              ),
                            ),
                          ),
                          child: Text(
                            badgeText,
                            style: TextStyle(
                              color: badgeColor ?? accentColor,
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    style: TextStyle(color: textMuted, fontSize: 12),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 8),
                  Text.rich(
                    TextSpan(
                      children: [
                        TextSpan(
                          text: '$kpiLabel: ',
                          style: TextStyle(color: textMuted, fontSize: 11),
                        ),
                        TextSpan(
                          text: kpiValue,
                          style: TextStyle(
                            color: textColor,
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Icon(Icons.chevron_right, color: textMuted),
          ],
        ),
      ),
    );
  }
}
