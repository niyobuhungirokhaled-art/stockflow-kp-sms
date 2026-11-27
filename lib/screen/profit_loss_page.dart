import 'dart:io';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:share_plus/share_plus.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:path/path.dart' as p;
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import 'sales_page.dart';
import 'expenses_page.dart';
import 'adjustments_report_page.dart';
import '../widgets/report_bottom_nav_bar.dart';
import '../widgets/desktop_sidebar.dart';
import '../models/business_owner.dart';
import '../services/database_helper.dart';
import 'dashboard_page.dart';

class ProfitLossPage extends StatefulWidget {
  const ProfitLossPage({super.key});

  @override
  State<ProfitLossPage> createState() => _ProfitLossPageState();
}

class _ProfitLossPageState extends State<ProfitLossPage> {
  bool _isLoading = false;
  Map<String, dynamic> _profitData = {};
  List<dynamic> _branches = [];
  String _selectedDateRange = 'this_month';
  int? _selectedBranchId;
  DateTime? _customFromDate;
  DateTime? _customToDate;

  final Map<String, String> _dateRanges = {
    'today': 'Today',
    'this_week': 'This Week',
    'this_month': 'This Month',
    'last_month': 'Last Month',
    'custom': 'Custom Range',
  };

  BusinessOwner? _owner;

  Future<void> _loadOwner() async {
    final owner = await DatabaseHelper().getOwner();
    if (mounted) {
      setState(() {
        _owner = owner;
      });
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
    _initBranchAndFetch();
  }

  Future<void> _initBranchAndFetch() async {
    final prefs = await SharedPreferences.getInstance();
    final branchId = prefs.getInt('current_branch_id');
    if (mounted) {
      setState(() {
        _selectedBranchId = branchId;
      });
      _fetchReport();
    }
  }

  Future<void> _fetchReport() async {
    setState(() => _isLoading = true);
    try {
      String? fromStr;
      String? toStr;
      if (_selectedDateRange == 'custom') {
        if (_customFromDate != null) {
          fromStr = DateFormat('yyyy-MM-dd').format(_customFromDate!);
        }
        if (_customToDate != null) {
          toStr = DateFormat('yyyy-MM-dd').format(_customToDate!);
        }
      }

      final result = await ProductApiService.fetchProfitReport(
        dateRange: _selectedDateRange,
        branchId: _selectedBranchId,
        fromDate: fromStr,
        toDate: toStr,
      );

      if (result.isSuccess && result.data != null) {
        final dataMap = result.data as Map<String, dynamic>;
        setState(() {
          _profitData = dataMap['profit_data'] ?? {};
          _branches = dataMap['branches'] ?? [];
        });
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(result.message ?? 'Failed to load profit report'),
            backgroundColor: const Color(0xFFEF4444),
          ),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('An error occurred: $e'),
          backgroundColor: const Color(0xFFEF4444),
        ),
      );
    } finally {
      setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final currencyFormat = NumberFormat.currency(symbol: 'TZS ', decimalDigits: 0);

    final revenue = double.tryParse(_profitData['revenue']?.toString() ?? '') ?? 0.0;
    final grossProfit = double.tryParse(_profitData['gross_profit']?.toString() ?? '') ?? 0.0;
    final netProfit = double.tryParse(_profitData['net_profit']?.toString() ?? '') ?? 0.0;
    final cogs = double.tryParse(_profitData['cogs']?.toString() ?? '') ?? 0.0;
    final expenses = double.tryParse(_profitData['expenses']?.toString() ?? '') ?? 0.0;
    final adjustmentLosses = double.tryParse(_profitData['adjustment_losses']?.toString() ?? '') ?? 0.0;
    final profitMargin = double.tryParse(_profitData['profit_margin']?.toString() ?? '') ?? 0.0;
    final profitShareEnabled = _profitData['profit_share_enabled'] == true || _profitData['profit_share_enabled'] == 1;
    final profitSharePercentage = double.tryParse(_profitData['profit_share_percentage']?.toString() ?? '') ?? 0.0;
    final profitShareAmount = double.tryParse(_profitData['profit_share_amount']?.toString() ?? '') ?? 0.0;
    final netProfitAfterShare = double.tryParse(_profitData['net_profit_after_share']?.toString() ?? '') ?? netProfit;

    final isProfit = netProfit >= 0;
    final screenWidth = MediaQuery.of(context).size.width;
    final bool isDesktop = screenWidth >= 800;

    final pageScaffold = Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        title: Text(
          'Profit & Loss Statement',
          style: TextStyle(
            color: ThemeHelper.textColor(context),
            fontWeight: FontWeight.bold,
            fontSize: 18,
          ),
        ),
        backgroundColor: ThemeHelper.cardColor(context),
        elevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: ThemeHelper.textColor(context)),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
          IconButton(
            icon: Icon(Icons.refresh, color: ThemeHelper.textColor(context)),
            onPressed: _fetchReport,
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _fetchReport,
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    // Filters row
                    _buildFiltersSection(),
                    const SizedBox(height: 16),

                    // Net Profit Hero Banner
                    _buildHeroNetProfitBanner(
                      netProfit,
                      profitMargin,
                      currencyFormat,
                      isProfit,
                      profitShareEnabled: profitShareEnabled,
                      profitSharePercentage: profitSharePercentage,
                      profitShareAmount: profitShareAmount,
                      netProfitAfterShare: netProfitAfterShare,
                    ),
                    const SizedBox(height: 16),

                    // Financial Statement Cards
                    _buildFinancialStatement(
                      revenue: revenue,
                      cogs: cogs,
                      grossProfit: grossProfit,
                      expenses: expenses,
                      adjustmentLosses: adjustmentLosses,
                      netProfit: netProfit,
                      currencyFormat: currencyFormat,
                      profitShareEnabled: profitShareEnabled,
                      profitSharePercentage: profitSharePercentage,
                      profitShareAmount: profitShareAmount,
                      netProfitAfterShare: netProfitAfterShare,
                    ),
                    const SizedBox(height: 20),

                    // Profit Margin / Cost Breakdown Visual chart
                    _buildVisualSummary(revenue, cogs, expenses, adjustmentLosses, netProfit),
                  ],
                ),
              ),
            ),
      bottomNavigationBar: _isLoading
          ? null
          : Container(
              padding: const EdgeInsets.symmetric(
                vertical: 12,
                horizontal: 16,
              ),
              decoration: BoxDecoration(
                color: ThemeHelper.cardColor(context),
                border: Border(
                  top: BorderSide(
                    color: ThemeHelper.dividerColor(context),
                  ),
                ),
              ),
              child: SafeArea(
                top: false,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceAround,
                      children: [
                        _buildBottomActionItem(
                          Icons.file_download_outlined,
                          'Excel',
                          () => _exportCSV(currencyFormat),
                        ),
                        _buildBottomActionItem(
                          Icons.picture_as_pdf_outlined,
                          'PDF',
                          () => _exportPDF(currencyFormat),
                        ),
                        _buildBottomActionItem(
                          Icons.share_outlined,
                          'Share',
                          () => _shareSummary(currencyFormat),
                        ),
                        _buildBottomActionItem(
                          Icons.more_horiz,
                          'More',
                          () => _showMoreActionsSheet(),
                        ),
                      ],
                    ),
                    if (!isDesktop) ...[
                      const SizedBox(height: 8),
                      const ReportBottomNavBar(activeIndex: 4),
                    ],
                  ],
                ),
              ),
            ),
    );

    if (isDesktop) {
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
            Expanded(child: pageScaffold),
          ],
        ),
      );
    }

    return pageScaffold;
  }

  Widget _buildFiltersSection() {
    return Card(
      color: ThemeHelper.cardColor(context),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: ThemeHelper.dividerColor(context)),
      ),
      elevation: 0,
      child: Padding(
        padding: const EdgeInsets.all(12.0),
        child: Column(
          children: [
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Date Range',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF64748B),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: ThemeHelper.dividerColor(context)),
                        ),
                        child: DropdownButtonHideUnderline(
                          child: DropdownButton<String>(
                            value: _selectedDateRange,
                            isExpanded: true,
                            dropdownColor: ThemeHelper.cardColor(context),
                            items: _dateRanges.entries.map((e) {
                              return DropdownMenuItem<String>(
                                value: e.key,
                                child: Text(
                                  e.value,
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              );
                            }).toList(),
                            onChanged: (val) {
                              if (val != null) {
                                setState(() {
                                  _selectedDateRange = val;
                                  if (val != 'custom') {
                                    _fetchReport();
                                  } else {
                                    _selectCustomDateRange();
                                  }
                                });
                              }
                            },
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Branch',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF64748B),
                        ),
                      ),
                      const SizedBox(height: 4),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(8),
                          border: Border.all(color: ThemeHelper.dividerColor(context)),
                        ),
                        child: DropdownButtonHideUnderline(
                          child: DropdownButton<int?>(
                            value: _selectedBranchId,
                            isExpanded: true,
                            dropdownColor: ThemeHelper.cardColor(context),
                            hint: Text(
                              'All Branches',
                              style: TextStyle(
                                fontSize: 12,
                                color: ThemeHelper.textColor(context),
                              ),
                            ),
                            items: [
                              DropdownMenuItem<int?>(
                                value: null,
                                child: Text(
                                  'All Branches',
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                              ..._branches.map((b) {
                                return DropdownMenuItem<int?>(
                                  value: b['id'] as int?,
                                  child: Text(
                                    b['name']?.toString() ?? '',
                                    style: TextStyle(
                                      fontSize: 12,
                                      color: ThemeHelper.textColor(context),
                                    ),
                                  ),
                                );
                              }),
                            ],
                            onChanged: (val) {
                              setState(() {
                                _selectedBranchId = val;
                              });
                              _fetchReport();
                            },
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            if (_selectedDateRange == 'custom' && _customFromDate != null && _customToDate != null) ...[
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      'Selected Range: ${DateFormat('dd MMM yy').format(_customFromDate!)} - ${DateFormat('dd MMM yy').format(_customToDate!)}',
                      style: const TextStyle(
                        fontSize: 11,
                        color: Color(0xFF64748B),
                        fontWeight: FontWeight.w500,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  TextButton(
                    onPressed: _selectCustomDateRange,
                    style: TextButton.styleFrom(padding: EdgeInsets.zero),
                    child: const Text('Change', style: TextStyle(fontSize: 11)),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }

  Future<void> _selectCustomDateRange() async {
    final DateTimeRange? picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(2020),
      lastDate: DateTime.now().add(const Duration(days: 365)),
      initialDateRange: _customFromDate != null && _customToDate != null
          ? DateTimeRange(start: _customFromDate!, end: _customToDate!)
          : DateTimeRange(
              start: DateTime.now().subtract(const Duration(days: 30)),
              end: DateTime.now(),
            ),
    );

    if (picked != null) {
      setState(() {
        _customFromDate = picked.start;
        _customToDate = picked.end;
      });
      _fetchReport();
    }
  }

  Widget _buildHeroNetProfitBanner(
    double netProfit,
    double profitMargin,
    NumberFormat format,
    bool isProfit, {
    bool profitShareEnabled = false,
    double profitSharePercentage = 0.0,
    double profitShareAmount = 0.0,
    double netProfitAfterShare = 0.0,
  }) {
    final Color primaryColor = isProfit ? const Color(0xFF10B981) : const Color(0xFFEF4444);
    final Color bgColor = isProfit ? const Color(0xFFECFDF5) : const Color(0xFFFEF2F2);
    final IconData icon = isProfit ? Icons.trending_up : Icons.trending_down;

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: primaryColor.withValues(alpha: 0.2), width: 1.5),
        boxShadow: [
          BoxShadow(
            color: primaryColor.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                isProfit ? 'NET PROFIT' : 'NET LOSS',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w900,
                  color: primaryColor,
                  letterSpacing: 1.2,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: primaryColor.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  children: [
                    Icon(icon, color: primaryColor, size: 14),
                    const SizedBox(width: 4),
                    Text(
                      '${profitMargin.toStringAsFixed(1)}% Margin',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.bold,
                        color: primaryColor,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            format.format(netProfit),
            style: TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w900,
              color: primaryColor,
              letterSpacing: -1.0,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            isProfit ? 'Keep up the excellent performance!' : 'High expenses or losses occurred during this period.',
            style: TextStyle(
              fontSize: 11,
              color: primaryColor.withValues(alpha: 0.8),
              fontWeight: FontWeight.w500,
            ),
          ),
          if (profitShareEnabled && profitShareAmount > 0) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
              decoration: BoxDecoration(
                color: const Color(0xFF8B5CF6).withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0xFF8B5CF6).withValues(alpha: 0.3)),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      'Profit Share (${profitSharePercentage.toStringAsFixed(1)}%): ${format.format(profitShareAmount)}',
                      style: const TextStyle(fontSize: 10, color: Color(0xFF8B5CF6), fontWeight: FontWeight.bold),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      'Net After Share: ${format.format(netProfitAfterShare)}',
                      textAlign: TextAlign.end,
                      style: TextStyle(fontSize: 10, color: primaryColor, fontWeight: FontWeight.bold),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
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

  Widget _buildFinancialStatement({
    required double revenue,
    required double cogs,
    required double grossProfit,
    required double expenses,
    required double adjustmentLosses,
    required double netProfit,
    required NumberFormat currencyFormat,
    bool profitShareEnabled = false,
    double profitSharePercentage = 0.0,
    double profitShareAmount = 0.0,
    double netProfitAfterShare = 0.0,
  }) {
    return Card(
      color: ThemeHelper.cardColor(context),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: ThemeHelper.dividerColor(context)),
      ),
      elevation: 0,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'FINANCIAL BREAKDOWN',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w800,
                color: ThemeHelper.textColor(context).withValues(alpha: 0.6),
                letterSpacing: 1.0,
              ),
            ),
            const SizedBox(height: 16),

            // Revenue
            _buildFinancialRow('Total Revenue', revenue, isBold: true),
            const SizedBox(height: 8),
            _buildSubRow('Product Revenue', double.tryParse(_profitData['product_revenue']?.toString() ?? '') ?? 0.0, currencyFormat),
            _buildSubRow('Service Revenue', double.tryParse(_profitData['service_revenue']?.toString() ?? '') ?? 0.0, currencyFormat),
            const Divider(height: 24),

            // COGS
            _buildFinancialRow('Cost of Goods Sold (COGS)', -cogs, isNegative: true, isBold: true),
            const SizedBox(height: 8),
            _buildSubRow('Product COGS', -(double.tryParse(_profitData['product_cogs']?.toString() ?? '') ?? 0.0), currencyFormat, isNegative: true),
            _buildSubRow('Service Materials Cost', -(double.tryParse(_profitData['service_cogs']?.toString() ?? '') ?? 0.0), currencyFormat, isNegative: true),
            const Divider(height: 24),

            // Gross Profit
            _buildFinancialRow('Gross Profit', grossProfit, isBold: true, valueColor: grossProfit >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444)),
            const Divider(height: 24),

            // Expenses & Adjustments
            _buildFinancialRow('Operating Expenses', -expenses, isNegative: true, isBold: true, onTap: () {
              Navigator.push(context, MaterialPageRoute(builder: (_) => const ExpensesPage()));
            }),
            const SizedBox(height: 8),
            _buildSubRow('Stock Adjustment Losses', -adjustmentLosses, currencyFormat, isNegative: true, onTap: () {
              Navigator.push(context, MaterialPageRoute(builder: (_) => const AdjustmentsReportPage()));
            }),
            const Divider(height: 24),

            // Net Profit
            _buildFinancialRow(
              'Net Profit / Loss',
              netProfit,
              isBold: true,
              valueColor: netProfit >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444),
            ),

            if (profitShareEnabled) ...[
              const Divider(height: 24),
              _buildSubRow(
                'Profit Share (${profitSharePercentage.toStringAsFixed(1)}%)',
                profitShareAmount,
                currencyFormat,
                valueColor: const Color(0xFF8B5CF6),
              ),
              const SizedBox(height: 8),
              _buildFinancialRow(
                'Net Profit After Share',
                netProfitAfterShare,
                isBold: true,
                valueColor: netProfitAfterShare >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildFinancialRow(
    String label,
    double amount, {
    bool isBold = false,
    bool isNegative = false,
    Color? valueColor,
    VoidCallback? onTap,
  }) {
    final format = NumberFormat.currency(symbol: 'TZS ', decimalDigits: 0);
    final absAmount = amount.abs();
    final sign = amount < 0 ? '-' : '';

    final row = Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Row(
              children: [
                Flexible(
                  child: Text(
                    label,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: isBold ? FontWeight.bold : FontWeight.normal,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                ),
                if (onTap != null) ...[
                  const SizedBox(width: 6),
                  Icon(Icons.open_in_new, size: 12, color: ThemeHelper.textMuted(context)),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            child: FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerRight,
              child: Text(
                '$sign${format.format(absAmount)}',
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: isBold ? FontWeight.bold : FontWeight.w600,
                  color: valueColor ?? (isNegative ? const Color(0xFFEF4444) : ThemeHelper.textColor(context)),
                ),
              ),
            ),
          ),
        ],
      ),
    );

    if (onTap != null) {
      return InkWell(onTap: onTap, child: row);
    }
    return row;
  }

  Widget _buildSubRow(
    String label,
    double amount,
    NumberFormat format, {
    bool isNegative = false,
    Color? valueColor,
    VoidCallback? onTap,
  }) {
    final absAmount = amount.abs();
    final sign = amount < 0 ? '-' : '';

    final row = Padding(
      padding: const EdgeInsets.only(left: 12.0, bottom: 6.0, top: 4.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Expanded(
            child: Row(
              children: [
                Flexible(
                  child: Text(
                    label,
                    style: const TextStyle(
                      fontSize: 11,
                      color: Color(0xFF64748B),
                    ),
                  ),
                ),
                if (onTap != null) ...[
                  const SizedBox(width: 4),
                  const Icon(Icons.open_in_new, size: 10, color: Color(0xFF64748B)),
                ],
              ],
            ),
          ),
          const SizedBox(width: 8),
          Flexible(
            child: FittedBox(
              fit: BoxFit.scaleDown,
              alignment: Alignment.centerRight,
              child: Text(
                '$sign${format.format(absAmount)}',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                  color: valueColor ?? (isNegative ? const Color(0xFFEF4444) : const Color(0xFF475569)),
                ),
              ),
            ),
          ),
        ],
      ),
    );

    if (onTap != null) {
      return InkWell(onTap: onTap, child: row);
    }
    return row;
  }

  Widget _buildVisualSummary(
    double revenue,
    double cogs,
    double expenses,
    double adjustmentLosses,
    double netProfit,
  ) {
    final totalInflow = revenue;
    final double profitRatio = totalInflow > 0 ? (netProfit.clamp(0.0, double.infinity) / totalInflow) : 0.0;
    final double cogsRatio = totalInflow > 0 ? (cogs / totalInflow) : 0.0;
    final double expensesRatio = totalInflow > 0 ? (expenses / totalInflow) : 0.0;
    final double adjustmentsRatio = totalInflow > 0 ? (adjustmentLosses / totalInflow) : 0.0;

    return Card(
      color: ThemeHelper.cardColor(context),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: ThemeHelper.dividerColor(context)),
      ),
      elevation: 0,
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'INFLOW VS OUTFLOW RATIO',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w800,
                color: ThemeHelper.textColor(context).withValues(alpha: 0.6),
                letterSpacing: 1.0,
              ),
            ),
            const SizedBox(height: 16),
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: SizedBox(
                height: 24,
                width: double.infinity,
                child: Row(
                  children: [
                    if (profitRatio > 0)
                      Expanded(
                        flex: (profitRatio * 100).round(),
                        child: Container(
                          color: const Color(0xFF10B981),
                          child: const Center(
                            child: Text(
                              'Profit',
                              style: TextStyle(color: Colors.white, fontSize: 8, fontWeight: FontWeight.bold),
                            ),
                          ),
                        ),
                      ),
                    if (cogsRatio > 0)
                      Expanded(
                        flex: (cogsRatio * 100).round(),
                        child: Container(
                          color: const Color(0xFFF59E0B),
                          child: const Center(
                            child: Text(
                              'COGS',
                              style: TextStyle(color: Colors.white, fontSize: 8, fontWeight: FontWeight.bold),
                            ),
                          ),
                        ),
                      ),
                    if (expensesRatio > 0)
                      Expanded(
                        flex: (expensesRatio * 100).round(),
                        child: Container(
                          color: const Color(0xFFEF4444),
                          child: const Center(
                            child: Text(
                              'Expenses',
                              style: TextStyle(color: Colors.white, fontSize: 8, fontWeight: FontWeight.bold),
                            ),
                          ),
                        ),
                      ),
                    if (adjustmentsRatio > 0)
                      Expanded(
                        flex: (adjustmentsRatio * 100).round(),
                        child: Container(
                          color: const Color(0xFF7C3AED),
                          child: const Center(
                            child: Text(
                              'Losses',
                              style: TextStyle(color: Colors.white, fontSize: 8, fontWeight: FontWeight.bold),
                            ),
                          ),
                        ),
                      ),
                    if (totalInflow == 0)
                      Expanded(
                        child: Container(
                          color: const Color(0xFFE2E8F0),
                          child: const Center(
                            child: Text(
                              'No Activity',
                              style: TextStyle(color: Color(0xFF64748B), fontSize: 9, fontWeight: FontWeight.bold),
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 16),
            // Legend rows
            Wrap(
              spacing: 16,
              runSpacing: 8,
              children: [
                _buildLegendItem(const Color(0xFF10B981), 'Net Profit (${(profitRatio * 100).toStringAsFixed(0)}%)'),
                _buildLegendItem(const Color(0xFFF59E0B), 'COGS (${(cogsRatio * 100).toStringAsFixed(0)}%)'),
                _buildLegendItem(const Color(0xFFEF4444), 'Operating Expenses (${(expensesRatio * 100).toStringAsFixed(0)}%)'),
                _buildLegendItem(const Color(0xFF7C3AED), 'Adjustment Losses (${(adjustmentsRatio * 100).toStringAsFixed(0)}%)'),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildLegendItem(Color color, String label) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 10,
          height: 10,
          decoration: BoxDecoration(
            color: color,
            shape: BoxShape.circle,
          ),
        ),
        const SizedBox(width: 6),
        Text(
          label,
          style: const TextStyle(fontSize: 10, color: Color(0xFF64748B), fontWeight: FontWeight.w500),
        ),
      ],
    );
  }

  Widget _buildBottomActionItem(IconData icon, String label, VoidCallback onTap) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 8),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: ThemeHelper.textColor(context), size: 22),
            const SizedBox(height: 4),
            Text(
              label,
              style: TextStyle(
                color: ThemeHelper.textColor(context),
                fontSize: 10,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }

  String _generateCSVReport(NumberFormat currencyFormat) {
    final revenue = double.tryParse(_profitData['revenue']?.toString() ?? '') ?? 0.0;
    final cogs = double.tryParse(_profitData['cogs']?.toString() ?? '') ?? 0.0;
    final grossProfit = double.tryParse(_profitData['gross_profit']?.toString() ?? '') ?? 0.0;
    final expenses = double.tryParse(_profitData['expenses']?.toString() ?? '') ?? 0.0;
    final adjustmentLosses = double.tryParse(_profitData['adjustment_losses']?.toString() ?? '') ?? 0.0;
    final netProfit = double.tryParse(_profitData['net_profit']?.toString() ?? '') ?? 0.0;
    final profitMargin = double.tryParse(_profitData['profit_margin']?.toString() ?? '') ?? 0.0;

    final branchName = _selectedBranchId != null
        ? (_branches.firstWhere((b) => b['id'] == _selectedBranchId, orElse: () => {'name': 'Specific Branch'})['name'] ?? 'Specific Branch')
        : 'All Branches';

    return 'STOCKFLOW KP - PROFIT & LOSS STATEMENT\r\n'
        'Period,${_selectedDateRange.toUpperCase()}\r\n'
        'Branch,$branchName\r\n'
        'Generated,${DateFormat('dd MMM yyyy HH:mm').format(DateTime.now())}\r\n\r\n'
        'Metric,Amount\r\n'
        'Total Revenue,${revenue.toStringAsFixed(2)}\r\n'
        'Cost of Goods Sold (COGS),-${cogs.toStringAsFixed(2)}\r\n'
        'Gross Profit,${grossProfit.toStringAsFixed(2)}\r\n'
        'Operating Expenses,-${expenses.toStringAsFixed(2)}\r\n'
        'Stock Adjustment Losses,-${adjustmentLosses.toStringAsFixed(2)}\r\n'
        'Net Profit / Loss,${netProfit.toStringAsFixed(2)}\r\n'
        'Profit Margin %,${profitMargin.toStringAsFixed(1)}%\r\n';
  }

  Future<void> _exportCSV(NumberFormat currencyFormat) async {
    try {
      final csvContent = _generateCSVReport(currencyFormat);
      final tempDir = Directory.systemTemp;
      final file = File(p.join(tempDir.path, 'profit_loss_report_${DateTime.now().millisecondsSinceEpoch}.csv'));
      await file.writeAsString(csvContent);
      
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile(file.path, mimeType: 'text/csv')],
          text: 'StockFlow KP Profit & Loss Report CSV Export',
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Failed to export CSV: $e')),
      );
    }
  }

  String _generateTextReport(NumberFormat currencyFormat) {
    final revenue = double.tryParse(_profitData['revenue']?.toString() ?? '') ?? 0.0;
    final cogs = double.tryParse(_profitData['cogs']?.toString() ?? '') ?? 0.0;
    final grossProfit = double.tryParse(_profitData['gross_profit']?.toString() ?? '') ?? 0.0;
    final expenses = double.tryParse(_profitData['expenses']?.toString() ?? '') ?? 0.0;
    final adjustmentLosses = double.tryParse(_profitData['adjustment_losses']?.toString() ?? '') ?? 0.0;
    final netProfit = double.tryParse(_profitData['net_profit']?.toString() ?? '') ?? 0.0;
    final profitMargin = double.tryParse(_profitData['profit_margin']?.toString() ?? '') ?? 0.0;

    final branchName = _selectedBranchId != null
        ? (_branches.firstWhere((b) => b['id'] == _selectedBranchId, orElse: () => {'name': 'Specific Branch'})['name'] ?? 'Specific Branch')
        : 'All Branches';

    return '''
========================================
STOCKFLOW KP - PROFIT & LOSS STATEMENT
========================================
Period: ${_selectedDateRange.toUpperCase()}
Branch: $branchName
Generated: ${DateFormat('dd MMM yyyy, HH:mm').format(DateTime.now())}
----------------------------------------
1. Total Revenue:        ${currencyFormat.format(revenue)}
2. Cost of Goods (COGS): -${currencyFormat.format(cogs)}
----------------------------------------
GROSS PROFIT:            ${currencyFormat.format(grossProfit)}
----------------------------------------
3. Operating Expenses:   -${currencyFormat.format(expenses)}
4. Stock Adjust. Losses: -${currencyFormat.format(adjustmentLosses)}
----------------------------------------
NET PROFIT / LOSS:       ${currencyFormat.format(netProfit)}
PROFIT MARGIN:           ${profitMargin.toStringAsFixed(1)}%
========================================
''';
  }

  Future<void> _exportPDF(NumberFormat currencyFormat) async {
    try {
      final textReport = _generateTextReport(currencyFormat);
      final tempDir = Directory.systemTemp;
      final file = File(p.join(tempDir.path, 'profit_loss_report_${DateTime.now().millisecondsSinceEpoch}.txt'));
      await file.writeAsString(textReport);
      
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile(file.path, mimeType: 'text/plain')],
          text: 'StockFlow KP Profit & Loss Report Document',
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Failed to generate report: $e')),
      );
    }
  }

  Future<void> _shareSummary(NumberFormat currencyFormat) async {
    try {
      final textReport = _generateTextReport(currencyFormat);
      await SharePlus.instance.share(
        ShareParams(
          text: textReport,
          subject: 'Profit & Loss Statement',
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Failed to share: $e')),
      );
    }
  }

  void _showMoreActionsSheet() {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return Container(
          decoration: BoxDecoration(
            color: ThemeHelper.cardColor(context),
            borderRadius: const BorderRadius.only(
              topLeft: Radius.circular(20),
              topRight: Radius.circular(20),
            ),
          ),
          child: SafeArea(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const SizedBox(height: 8),
                Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: ThemeHelper.dividerColor(context),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                const SizedBox(height: 16),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      'More Options',
                      style: TextStyle(
                        color: ThemeHelper.textColor(context),
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                const Divider(height: 1),
                ListTile(
                  leading: Icon(
                    Icons.receipt_long_outlined,
                    color: ThemeHelper.textColor(context),
                  ),
                  title: Text(
                    'View Detailed Transaction Log',
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  subtitle: Text(
                    'Go to the transactions page to see itemized entries.',
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 12,
                    ),
                  ),
                  onTap: () {
                    Navigator.pop(context); // Close bottom sheet
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (context) => const SalesPage()),
                    );
                  },
                ),
                ListTile(
                  leading: const Icon(
                    Icons.info_outline,
                    color: Colors.blueAccent,
                  ),
                  title: Text(
                    'Calculation Explanation',
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  subtitle: Text(
                    'Understand how gross and net profit are calculated.',
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 12,
                    ),
                  ),
                  onTap: () {
                    Navigator.pop(context); // Close bottom sheet
                    _showCalculationExplanationDialog();
                  },
                ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        );
      },
    );
  }

  void _showCalculationExplanationDialog() {
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          backgroundColor: ThemeHelper.cardColor(context),
          title: Row(
            children: [
              const Icon(Icons.calculate_outlined, color: Colors.blueAccent),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Profit & Loss Breakdown',
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 18,
                  ),
                ),
              ),
            ],
          ),
          content: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  '1. Total Revenue:',
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Total sales amount of products and services recorded during the selected period.',
                  style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 13),
                ),
                const SizedBox(height: 12),
                Text(
                  '2. Cost of Goods Sold (COGS):',
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Total purchase cost of goods sold and materials used to deliver services.',
                  style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 13),
                ),
                const SizedBox(height: 12),
                Text(
                  '3. Gross Profit:',
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Total Revenue minus Cost of Goods Sold (COGS) before deducting operating expenses.',
                  style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 13),
                ),
                const SizedBox(height: 12),
                Text(
                  '4. Operating Expenses:',
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Operational business expenses recorded for this period (e.g., rent, utilities, salaries, etc.).',
                  style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 13),
                ),
                const SizedBox(height: 12),
                Text(
                  '5. Net Profit:',
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  'Gross Profit minus Expenses and Stock Adjustment Losses. This is the net profit remaining.',
                  style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 13),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('OK'),
            ),
          ],
        );
      },
    );
  }
}
