import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../widgets/report_bottom_nav_bar.dart';

class ConsolidatedReportPage extends StatefulWidget {
  const ConsolidatedReportPage({super.key});

  @override
  State<ConsolidatedReportPage> createState() => _ConsolidatedReportPageState();
}

class _ConsolidatedReportPageState extends State<ConsolidatedReportPage> {
  bool _isLoading = true;
  bool _isDownloadingPdf = false;
  String? _errorMessage;
  String _selectedDateRange = 'this_month';
  DateTime? _startDate;
  DateTime? _endDate;

  Map<String, dynamic> _grandSummary = {};
  List<dynamic> _branchMetrics = [];
  Map<String, dynamic> _insights = {};

  final currencyFormatter = NumberFormat.currency(
    symbol: 'TSh ',
    decimalDigits: 0,
  );

  double? _calcChange(double current, double previous) {
    if (previous == 0) return null;
    return ((current - previous) / previous.abs()) * 100.0;
  }

  @override
  void initState() {
    super.initState();
    _fetchReport();
  }

  Future<void> _fetchReport({bool isSilent = false}) async {
    if (!isSilent) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    String? startStr;
    String? endStr;
    if (_selectedDateRange == 'custom' && _startDate != null && _endDate != null) {
      startStr = DateFormat('yyyy-MM-dd').format(_startDate!);
      endStr = DateFormat('yyyy-MM-dd').format(_endDate!);
    }

    final result = await ProductApiService.fetchConsolidatedReport(
      dateRange: _selectedDateRange,
      startDate: startStr,
      endDate: endStr,
    );

    if (mounted) {
      if (result.isSuccess && result.data != null) {
        setState(() {
          _grandSummary = result.data!['grand_summary'] ?? {};
          _branchMetrics = result.data!['branch_metrics'] ?? [];
          _insights = (result.data!['insights'] is Map)
              ? Map<String, dynamic>.from(result.data!['insights'])
              : {};
          _isLoading = false;
          _errorMessage = null;
        });
      } else {
        setState(() {
          _isLoading = false;
          _errorMessage = result.message ?? 'Imeshindwa kupata Ripoti Jumuishi';
        });
      }
    }
  }

  Future<void> _downloadPdf() async {
    setState(() => _isDownloadingPdf = true);
    try {
      String? startStr;
      String? endStr;
      if (_selectedDateRange == 'custom' && _startDate != null && _endDate != null) {
        startStr = DateFormat('yyyy-MM-dd').format(_startDate!);
        endStr = DateFormat('yyyy-MM-dd').format(_endDate!);
      }
      await ProductApiService.downloadConsolidatedPdf(
        context,
        dateRange: _selectedDateRange,
        startDate: startStr,
        endDate: endStr,
      );
    } finally {
      if (mounted) setState(() => _isDownloadingPdf = false);
    }
  }

  Future<void> _selectCustomDateRange() async {
    final DateTimeRange? picked = await showDateRangePicker(
      context: context,
      initialDateRange: _startDate != null && _endDate != null
          ? DateTimeRange(start: _startDate!, end: _endDate!)
          : DateTimeRange(
              start: DateTime.now().subtract(const Duration(days: 30)),
              end: DateTime.now(),
            ),
      firstDate: DateTime(2020),
      lastDate: DateTime.now(),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: Theme.of(context).colorScheme.copyWith(
                  primary: Theme.of(context).primaryColor,
                ),
          ),
          child: child!,
        );
      },
    );

    if (picked != null) {
      setState(() {
        _selectedDateRange = 'custom';
        _startDate = picked.start;
        _endDate = picked.end;
      });
      _fetchReport();
    }
  }

  @override
  Widget build(BuildContext context) {
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';

    final totalSales = double.tryParse(_grandSummary['total_sales']?.toString() ?? '0') ?? 0.0;
    final paidSales = double.tryParse(_grandSummary['paid_sales']?.toString() ?? '0') ?? 0.0;
    final dueSales = double.tryParse(_grandSummary['due_sales']?.toString() ?? '0') ?? 0.0;
    final cogs = double.tryParse(_grandSummary['cogs']?.toString() ?? '0') ?? 0.0;
    final expenses = double.tryParse(_grandSummary['expenses']?.toString() ?? '0') ?? 0.0;
    final opex = double.tryParse(_grandSummary['operating_expenses']?.toString() ?? '0') ?? 0.0;
    final stockLosses = double.tryParse(_grandSummary['adjustment_losses']?.toString() ?? '0') ?? 0.0;
    final netProfit = double.tryParse(_grandSummary['net_profit']?.toString() ?? '0') ?? 0.0;
    final marginPercent = double.tryParse(_grandSummary['margin_percent']?.toString() ?? '0') ?? 0.0;
    final stockValue = double.tryParse(_grandSummary['stock_value']?.toString() ?? '0') ?? 0.0;
    final lowStockCount = _grandSummary['low_stock_count'] ?? 0;

    final prevMap = (_insights['previous'] is Map) ? Map<String, dynamic>.from(_insights['previous']) : {};
    final prevRev = double.tryParse(prevMap['revenue']?.toString() ?? '0') ?? 0.0;
    final prevProfit = double.tryParse(prevMap['profit']?.toString() ?? '0') ?? 0.0;
    final revDelta = _calcChange(totalSales, prevRev);
    final profitDelta = _calcChange(netProfit, prevProfit);

    final profitShareEnabled = _grandSummary['profit_share_enabled'] == true;
    final profitSharePercentage = double.tryParse(_grandSummary['profit_share_percentage']?.toString() ?? '0') ?? 0.0;
    final profitShareAmount = double.tryParse(_grandSummary['profit_share_amount']?.toString() ?? '0') ?? 0.0;
    final netProfitAfterShare = double.tryParse(_grandSummary['net_profit_after_share']?.toString() ?? '0') ?? 0.0;

    return Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        backgroundColor: ThemeHelper.cardColor(context),
        elevation: 0.5,
        iconTheme: IconThemeData(color: ThemeHelper.textColor(context)),
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              isSwahili ? 'Ripoti Jumuishi' : 'Consolidated Report',
              style: TextStyle(
                color: ThemeHelper.textColor(context),
                fontWeight: FontWeight.bold,
                fontSize: 15,
              ),
            ),
            Text(
              isSwahili ? 'Uchambuzi wa matawi yote' : 'Multi-branch performance overview',
              style: TextStyle(
                color: ThemeHelper.textMuted(context),
                fontSize: 10,
              ),
            ),
          ],
        ),
        actions: [
          if (_isDownloadingPdf)
            const Padding(
              padding: EdgeInsets.all(14.0),
              child: SizedBox(
                width: 18,
                height: 18,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            )
          else
            IconButton(
              icon: const Icon(Icons.picture_as_pdf_rounded, color: Colors.redAccent, size: 20),
              onPressed: _downloadPdf,
              tooltip: isSwahili ? 'Pakua PDF' : 'Export PDF',
            ),
          IconButton(
            icon: Icon(Icons.refresh_rounded, color: ThemeHelper.textColor(context), size: 20),
            onPressed: () => _fetchReport(),
            tooltip: 'Refresh',
          ),
        ],
      ),
      body: Column(
        children: [
          // Filter bar
          Container(
            padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 10),
            color: ThemeHelper.cardColor(context),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _buildFilterChip('this_month', isSwahili ? 'Mwezi Huu' : 'This Month'),
                  _buildFilterChip('this_week', isSwahili ? 'Wiki Hii' : 'This Week'),
                  _buildFilterChip('today', isSwahili ? 'Leo' : 'Today'),
                  _buildFilterChip('yesterday', isSwahili ? 'Jana' : 'Yesterday'),
                  _buildFilterChip('last_month', isSwahili ? 'Mwezi Uliopita' : 'Last Month'),
                  InkWell(
                    onTap: _selectCustomDateRange,
                    borderRadius: BorderRadius.circular(16),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      margin: const EdgeInsets.only(right: 5),
                      decoration: BoxDecoration(
                        color: _selectedDateRange == 'custom'
                            ? Theme.of(context).primaryColor
                            : ThemeHelper.bgColor(context),
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(
                          color: _selectedDateRange == 'custom'
                              ? Theme.of(context).primaryColor
                              : ThemeHelper.dividerColor(context),
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.calendar_today_rounded,
                            size: 11,
                            color: _selectedDateRange == 'custom'
                                ? Colors.white
                                : ThemeHelper.textColor(context),
                          ),
                          const SizedBox(width: 4),
                          Text(
                            _selectedDateRange == 'custom' && _startDate != null && _endDate != null
                                ? '${DateFormat('dd/MM').format(_startDate!)} - ${DateFormat('dd/MM').format(_endDate!)}'
                                : (isSwahili ? 'Chagua Tarehe' : 'Custom Date'),
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: _selectedDateRange == 'custom'
                                  ? Colors.white
                                  : ThemeHelper.textColor(context),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          const Divider(height: 1, thickness: 1),

          // Main body
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : _errorMessage != null
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24.0),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.apartment_rounded, size: 48, color: ThemeHelper.textMuted(context)),
                              const SizedBox(height: 12),
                              Text(
                                _errorMessage!,
                                textAlign: TextAlign.center,
                                style: TextStyle(
                                  color: ThemeHelper.textColor(context),
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              const SizedBox(height: 12),
                              ElevatedButton.icon(
                                onPressed: _fetchReport,
                                icon: const Icon(Icons.refresh_rounded, size: 16),
                                label: Text(isSwahili ? 'Jaribu Tena' : 'Try Again', style: const TextStyle(fontSize: 12)),
                              ),
                            ],
                          ),
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: () => _fetchReport(isSilent: true),
                        child: SingleChildScrollView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.all(12.0),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              // Executive Summary Section Header
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    isSwahili ? 'MUHTASARI WA BIASHARA YOTE' : 'EXECUTIVE GRAND SUMMARY',
                                    style: TextStyle(
                                      color: ThemeHelper.textMuted(context),
                                      fontSize: 10,
                                      fontWeight: FontWeight.w800,
                                      letterSpacing: 1.0,
                                    ),
                                  ),
                                  TextButton.icon(
                                    onPressed: _downloadPdf,
                                    style: TextButton.styleFrom(
                                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                      minimumSize: Size.zero,
                                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                    ),
                                    icon: const Icon(Icons.picture_as_pdf_rounded, size: 14, color: Colors.redAccent),
                                    label: Text(
                                      isSwahili ? 'Pakua PDF' : 'PDF Report',
                                      style: const TextStyle(fontSize: 10, color: Colors.redAccent, fontWeight: FontWeight.bold),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 8),

                              // Key KPI Cards Grid
                              Row(
                                children: [
                                  Expanded(
                                    child: _buildKpiCard(
                                      context,
                                      title: isSwahili ? 'Jumla ya Mauzo' : 'Total Sales',
                                      value: currencyFormatter.format(totalSales),
                                      subtitle: 'Paid: ${currencyFormatter.format(paidSales)} | Due: ${currencyFormatter.format(dueSales)}',
                                      deltaPercent: revDelta,
                                      icon: Icons.payments_outlined,
                                      accentColor: const Color(0xFF3B82F6),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: _buildKpiCard(
                                      context,
                                      title: isSwahili ? 'Faida Halisi' : 'Net Profit',
                                      value: currencyFormatter.format(netProfit),
                                      subtitle: 'Margin: ${marginPercent.toStringAsFixed(1)}% | Gross: ${currencyFormatter.format(totalSales - cogs)}',
                                      deltaPercent: profitDelta,
                                      icon: Icons.trending_up_rounded,
                                      accentColor: netProfit >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 8),

                              Row(
                                children: [
                                  Expanded(
                                    child: _buildKpiCard(
                                      context,
                                      title: isSwahili ? 'Thamani ya Stock' : 'Stock Valuation',
                                      value: currencyFormatter.format(stockValue),
                                      subtitle: '$lowStockCount low stock • ${(_insights['suggestions'] as List?)?.length ?? 0} transfer tips',
                                      icon: Icons.inventory_2_outlined,
                                      accentColor: const Color(0xFF8B5CF6),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: _buildKpiCard(
                                      context,
                                      title: isSwahili ? 'OPEX na Upotevu' : 'OPEX & Stock Losses',
                                      value: currencyFormatter.format(expenses),
                                      subtitle: 'OPEX: ${currencyFormatter.format(opex)} | Loss: ${currencyFormatter.format(stockLosses)}',
                                      icon: Icons.account_balance_wallet_outlined,
                                      accentColor: const Color(0xFFF59E0B),
                                    ),
                                  ),
                                ],
                              ),

                              if (profitShareEnabled) ...[
                                const SizedBox(height: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFF8B5CF6).withValues(alpha: 0.08),
                                    borderRadius: BorderRadius.circular(10),
                                    border: Border.all(color: const Color(0xFF8B5CF6).withValues(alpha: 0.25)),
                                  ),
                                  child: Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            isSwahili ? 'Gawio la Faida ($profitSharePercentage%)' : 'Profit Share ($profitSharePercentage%)',
                                            style: TextStyle(
                                              color: ThemeHelper.textColor(context),
                                              fontWeight: FontWeight.bold,
                                              fontSize: 11,
                                            ),
                                          ),
                                          const SizedBox(height: 1),
                                          Text(
                                            'Remaining Net Profit: ${currencyFormatter.format(netProfitAfterShare)}',
                                            style: TextStyle(
                                              color: ThemeHelper.textMuted(context),
                                              fontSize: 10,
                                            ),
                                          ),
                                        ],
                                      ),
                                      Text(
                                        currencyFormatter.format(profitShareAmount),
                                        style: const TextStyle(
                                          color: Color(0xFF8B5CF6),
                                          fontWeight: FontWeight.bold,
                                          fontSize: 13,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ],

                              const SizedBox(height: 18),

                              // Branch Performance List Header
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  Text(
                                    isSwahili ? 'ULINGANISHO WA MATAWI' : 'BRANCH PERFORMANCE COMPARISON',
                                    style: TextStyle(
                                      color: ThemeHelper.textMuted(context),
                                      fontSize: 10,
                                      fontWeight: FontWeight.w800,
                                      letterSpacing: 1.0,
                                    ),
                                  ),
                                  Text(
                                    '${_branchMetrics.length} ${isSwahili ? "Matawi" : "Branches"}',
                                    style: TextStyle(
                                      color: ThemeHelper.textMuted(context),
                                      fontSize: 10,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 8),

                              if (_branchMetrics.isEmpty)
                                Center(
                                  child: Padding(
                                    padding: const EdgeInsets.all(20.0),
                                    child: Text(
                                      isSwahili ? 'Hakuna takwimu za matawi zilizopatikana' : 'No branch data found',
                                      style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 11),
                                    ),
                                  ),
                                )
                                else
                                  ListView.builder(
                                    shrinkWrap: true,
                                    physics: const NeverScrollableScrollPhysics(),
                                    itemCount: _branchMetrics.length,
                                    itemBuilder: (context, index) {
                                      final b = _branchMetrics[index];
                                      return _buildBranchCard(context, b, index + 1, profitShareEnabled, profitSharePercentage);
                                    },
                                  ),

                                // Smart Enterprise Insights Sections
                                const SizedBox(height: 12),
                                _buildPaymentModesSection(context, isSwahili),
                                const SizedBox(height: 12),
                                _buildSmartTransfersSection(context, isSwahili),
                                const SizedBox(height: 12),
                                _buildDeadStockSection(context, isSwahili),
                                const SizedBox(height: 12),
                                _buildInTransitSection(context, isSwahili),
                                const SizedBox(height: 12),
                                _buildTopPerformersSection(context, isSwahili),
                                const SizedBox(height: 16),
                              ],
                            ),
                          ),
                        ),
            ),
          ],
        ),
        bottomNavigationBar: const ReportBottomNavBar(activeIndex: 4),
      );
    }

    Widget _buildFilterChip(String key, String label) {
      final isSelected = _selectedDateRange == key;
      return InkWell(
        onTap: () {
          setState(() {
            _selectedDateRange = key;
          });
          _fetchReport();
        },
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
          margin: const EdgeInsets.only(right: 5),
          decoration: BoxDecoration(
            color: isSelected ? Theme.of(context).primaryColor : ThemeHelper.bgColor(context),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: isSelected ? Theme.of(context).primaryColor : ThemeHelper.dividerColor(context),
            ),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: isSelected ? Colors.white : ThemeHelper.textColor(context),
            ),
          ),
        ),
      );
    }

    Widget _buildKpiCard(
      BuildContext context, {
      required String title,
      required String value,
      required String subtitle,
      required IconData icon,
      required Color accentColor,
      double? deltaPercent,
    }) {
      return Container(
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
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
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Text(
                    title,
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 10,
                      fontWeight: FontWeight.w600,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: accentColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Icon(icon, color: accentColor, size: 14),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Row(
              children: [
                Expanded(
                  child: Text(
                    value,
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontWeight: FontWeight.bold,
                      fontSize: 12,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                if (deltaPercent != null)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
                    decoration: BoxDecoration(
                      color: (deltaPercent >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444)).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      '${deltaPercent >= 0 ? '+' : ''}${deltaPercent.toStringAsFixed(1)}%',
                      style: TextStyle(
                        color: deltaPercent >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444),
                        fontSize: 8.5,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 2),
            Text(
              subtitle,
              style: TextStyle(
                color: ThemeHelper.textMuted(context),
                fontSize: 9,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      );
    }

    Widget _buildBranchCard(
      BuildContext context,
      Map<String, dynamic> b,
      int rank,
      bool profitShareEnabled,
      double profitSharePercentage,
    ) {
      final isSwahili = Localizations.localeOf(context).languageCode == 'sw';
      final isMain = b['is_main'] == 1 || b['is_main'] == true;
      final bId = b['id']?.toString() ?? '';
      final bSales = double.tryParse(b['total_sales']?.toString() ?? '0') ?? 0.0;
      final bPaid = double.tryParse(b['paid_sales']?.toString() ?? '0') ?? 0.0;
      final bDue = double.tryParse(b['due_sales']?.toString() ?? '0') ?? 0.0;
      final bProfit = double.tryParse(b['net_profit']?.toString() ?? '0') ?? 0.0;
      final bMargin = double.tryParse(b['margin_percent']?.toString() ?? '0') ?? 0.0;
      final bOpex = double.tryParse(b['operating_expenses']?.toString() ?? '0') ?? 0.0;
      final bLosses = double.tryParse(b['adjustment_losses']?.toString() ?? '0') ?? 0.0;
      final bCogs = double.tryParse(b['cogs']?.toString() ?? '0') ?? 0.0;
      final bStockVal = double.tryParse(b['stock_value']?.toString() ?? '0') ?? 0.0;
      final bLowStock = b['low_stock_count'] ?? 0;
      final bSalesCount = b['sales_count'] ?? 0;

      final bShareAmount = double.tryParse(b['profit_share_amount']?.toString() ?? '0') ?? 0.0;
      final bNetAfterShare = double.tryParse(b['net_profit_after_share']?.toString() ?? '0') ?? 0.0;

      final coverMap = (_insights['cover'] is Map) ? Map<String, dynamic>.from(_insights['cover']) : {};
      final coverDays = coverMap[bId];
      final targetsMap = (_insights['targets'] is Map) ? Map<String, dynamic>.from(_insights['targets']) : {};
      final branchTarget = (targetsMap[bId] is Map) ? Map<String, dynamic>.from(targetsMap[bId]) : null;
      final targetAmt = double.tryParse(branchTarget?['target']?.toString() ?? '0') ?? 0.0;
      final achievePct = double.tryParse(branchTarget?['achievement_percent']?.toString() ?? '0') ?? 0.0;

      final rankColor = rank == 1
          ? const Color(0xFFF59E0B)
          : rank == 2
              ? const Color(0xFF94A3B8)
              : rank == 3
                  ? const Color(0xFFD97706)
                  : Theme.of(context).primaryColor;

      return Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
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
            // Branch Header & Rank
            Row(
              children: [
                Container(
                  width: 24,
                  height: 24,
                  decoration: BoxDecoration(
                    color: rankColor.withValues(alpha: 0.12),
                    shape: BoxShape.circle,
                    border: Border.all(color: rankColor, width: 1.2),
                  ),
                  child: Center(
                    child: Text(
                      '#$rank',
                      style: TextStyle(
                        color: rankColor,
                        fontWeight: FontWeight.w800,
                        fontSize: 10,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Row(
                    children: [
                      Flexible(
                        child: Text(
                          b['name'] ?? 'Branch',
                          style: TextStyle(
                            color: ThemeHelper.textColor(context),
                            fontWeight: FontWeight.bold,
                            fontSize: 13,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      if (isMain) ...[
                        const SizedBox(width: 4),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                          decoration: BoxDecoration(
                            color: Theme.of(context).primaryColor.withValues(alpha: 0.15),
                            borderRadius: BorderRadius.circular(4),
                          ),
                          child: Text(
                            'MAIN',
                            style: TextStyle(
                              color: Theme.of(context).primaryColor,
                              fontSize: 8,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: (bProfit >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444)).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Text(
                    'Margin: ${bMargin.toStringAsFixed(1)}%',
                    style: TextStyle(
                      color: bProfit >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444),
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            const Divider(height: 1),
            const SizedBox(height: 8),

            // Details grid inside branch card
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isSwahili ? 'Jumla ya Mauzo' : 'Total Sales',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 10),
                      ),
                      const SizedBox(height: 1),
                      Text(
                        currencyFormatter.format(bSales),
                        style: TextStyle(
                          color: ThemeHelper.textColor(context),
                          fontWeight: FontWeight.bold,
                          fontSize: 11,
                        ),
                      ),
                      Text(
                        'Paid: ${currencyFormatter.format(bPaid)} | $bSalesCount orders',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 9),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isSwahili ? 'Faida Halisi' : 'Net Profit',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 10),
                      ),
                      const SizedBox(height: 1),
                      Text(
                        currencyFormatter.format(bProfit),
                        style: TextStyle(
                          color: bProfit >= 0 ? const Color(0xFF10B981) : const Color(0xFFEF4444),
                          fontWeight: FontWeight.bold,
                          fontSize: 11,
                        ),
                      ),
                      Text(
                        'Credit/Due: ${currencyFormatter.format(bDue)}',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 9),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),

            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isSwahili ? 'COGS, OPEX & Upotevu' : 'COGS, OPEX & Losses',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 10),
                      ),
                      const SizedBox(height: 1),
                      Text(
                        'COGS: ${currencyFormatter.format(bCogs)}',
                        style: TextStyle(
                          color: ThemeHelper.textColor(context),
                          fontSize: 10.5,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Text(
                        'OPEX: ${currencyFormatter.format(bOpex)} | Loss: ${currencyFormatter.format(bLosses)}',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 9),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isSwahili ? 'Stock & Mzunguko' : 'Stock & Turnover',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 10),
                      ),
                      const SizedBox(height: 1),
                      Text(
                        currencyFormatter.format(bStockVal),
                        style: TextStyle(
                          color: ThemeHelper.textColor(context),
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      Text(
                        'Cover: ${coverDays != null ? '${coverDays}d' : 'N/A'} | Low: $bLowStock',
                        style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 9),
                      ),
                    ],
                  ),
                ),
              ],
            ),

            if (targetAmt > 0) ...[
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    isSwahili
                        ? 'Lengo: ${currencyFormatter.format(targetAmt)}'
                        : 'Target: ${currencyFormatter.format(targetAmt)}',
                    style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 9.5, fontWeight: FontWeight.w600),
                  ),
                  Text(
                    '${achievePct.toStringAsFixed(1)}%',
                    style: TextStyle(
                      color: achievePct >= 100 ? const Color(0xFF10B981) : Theme.of(context).primaryColor,
                      fontSize: 9.5,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 3),
              ClipRRect(
                borderRadius: BorderRadius.circular(6),
                child: LinearProgressIndicator(
                  value: (achievePct / 100.0).clamp(0.02, 1.0),
                  minHeight: 5,
                  backgroundColor: ThemeHelper.dividerColor(context),
                  valueColor: AlwaysStoppedAnimation<Color>(
                    achievePct >= 100 ? const Color(0xFF10B981) : Theme.of(context).primaryColor,
                  ),
                ),
              ),
            ],

            // Per-Branch Profit Sharing Division if enabled
            if (profitShareEnabled) ...[
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(8),
                decoration: BoxDecoration(
                  color: const Color(0xFF8B5CF6).withValues(alpha: 0.07),
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: const Color(0xFF8B5CF6).withValues(alpha: 0.2)),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        'Profit Share (${profitSharePercentage.toStringAsFixed(1)}%): ${currencyFormatter.format(bShareAmount)}',
                        style: const TextStyle(
                          color: Color(0xFF8B5CF6),
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        'Net After Share: ${currencyFormatter.format(bNetAfterShare)}',
                        textAlign: TextAlign.end,
                        style: TextStyle(
                          color: ThemeHelper.textColor(context),
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                        ),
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

    Widget _buildPaymentModesSection(BuildContext context, bool isSwahili) {
      final totals = (_insights['paymentTotals'] is Map)
          ? Map<String, dynamic>.from(_insights['paymentTotals'])
          : {};
      if (totals.isEmpty) return const SizedBox.shrink();

      final cash = double.tryParse(totals['cash']?.toString() ?? '0') ?? 0.0;
      final mobile = double.tryParse(totals['mobile_money']?.toString() ?? '0') ?? 0.0;
      final bank = (double.tryParse(totals['bank_card']?.toString() ?? '0') ?? 0.0) +
          (double.tryParse(totals['other']?.toString() ?? '0') ?? 0.0);
      final credit = double.tryParse(totals['outstanding_receivables']?.toString() ?? '0') ?? 0.0;

      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              isSwahili ? 'NJIA ZA MALIPO NA MADENI (CASH FLOW)' : 'PAYMENT MODES & RECEIVABLES',
              style: TextStyle(
                color: ThemeHelper.textMuted(context),
                fontSize: 10,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.8,
              ),
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: _buildMiniStat(context, 'Cash (Taslimu)', currencyFormatter.format(cash), const Color(0xFF10B981)),
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: _buildMiniStat(context, 'Mobile Money', currencyFormatter.format(mobile), const Color(0xFF3B82F6)),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Row(
              children: [
                Expanded(
                  child: _buildMiniStat(context, 'Bank / POS Card', currencyFormatter.format(bank), const Color(0xFF6366F1)),
                ),
                const SizedBox(width: 6),
                Expanded(
                  child: _buildMiniStat(context, isSwahili ? 'Madeni (Credit)' : 'Receivables', currencyFormatter.format(credit), const Color(0xFFEF4444)),
                ),
              ],
            ),
          ],
        ),
      );
    }

    Widget _buildMiniStat(BuildContext context, String label, String value, Color color) {
      return Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.07),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: color.withValues(alpha: 0.2)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 9)),
            const SizedBox(height: 2),
            Text(
              value,
              style: TextStyle(color: color, fontWeight: FontWeight.bold, fontSize: 11),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      );
    }

    Widget _buildSmartTransfersSection(BuildContext context, bool isSwahili) {
      final suggestions = (_insights['suggestions'] is List) ? List<dynamic>.from(_insights['suggestions']) : [];
      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  isSwahili ? 'USAMBAZAJI WA STOCK (SMART TRANSFERS)' : 'SMART STOCK TRANSFER SUGGESTIONS',
                  style: TextStyle(
                    color: ThemeHelper.textMuted(context),
                    fontSize: 10,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.8,
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                    color: const Color(0xFF3B82F6).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    '${suggestions.length}',
                    style: const TextStyle(color: Color(0xFF3B82F6), fontSize: 9, fontWeight: FontWeight.bold),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            if (suggestions.isEmpty)
              Text(
                isSwahili
                    ? 'Hakuna bidhaa inayohitaji kuhamishwa kati ya matawi kwa sasa.'
                    : 'No immediate inter-branch transfer suggestions.',
                style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 10.5),
              )
            else
              ...suggestions.take(8).map((s) {
                final map = Map<String, dynamic>.from(s);
                return Padding(
                  padding: const EdgeInsets.symmetric(vertical: 4),
                  child: Row(
                    children: [
                      const Icon(Icons.swap_horiz_rounded, size: 15, color: Color(0xFF3B82F6)),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              map['name']?.toString() ?? '',
                              style: TextStyle(color: ThemeHelper.textColor(context), fontSize: 11, fontWeight: FontWeight.w600),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            Text(
                              '${map['from']} → ${map['to']}',
                              style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 9.5),
                            ),
                          ],
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                        decoration: BoxDecoration(
                          color: const Color(0xFF10B981).withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          'Qty: ${map['quantity']}',
                          style: const TextStyle(color: Color(0xFF10B981), fontSize: 9.5, fontWeight: FontWeight.bold),
                        ),
                      ),
                    ],
                  ),
                );
              }),
          ],
        ),
      );
    }

    Widget _buildDeadStockSection(BuildContext context, bool isSwahili) {
      final slow = (_insights['slow'] is List) ? List<dynamic>.from(_insights['slow']) : [];
      final deadSummary = (_insights['deadStockSummary'] is Map)
          ? Map<String, dynamic>.from(_insights['deadStockSummary'])
          : {};
      final totalDeadVal = double.tryParse(deadSummary['total_value']?.toString() ?? '0') ?? 0.0;

      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  isSwahili ? 'BIDHAA ZINAZOTOKA POLEPOLE (60+ DAYS)' : 'SLOW-MOVING & DEAD STOCK (60+ DAYS)',
                  style: TextStyle(
                    color: ThemeHelper.textMuted(context),
                    fontSize: 10,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.8,
                  ),
                ),
                Text(
                  currencyFormatter.format(totalDeadVal),
                  style: const TextStyle(color: Color(0xFFEF4444), fontSize: 10, fontWeight: FontWeight.bold),
                ),
              ],
            ),
            const SizedBox(height: 6),
            if (slow.isEmpty)
              Text(
                isSwahili ? 'Hakuna bidhaa zilizokaa siku 60+ bila kuuzika.' : 'No slow-moving stock (60+ days) detected.',
                style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 10.5),
              )
            else
              ...slow.take(6).map((item) {
                final m = Map<String, dynamic>.from(item);
                final days = m['days'] ?? 60;
                return Padding(
                  padding: const EdgeInsets.symmetric(vertical: 3.5),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          '${m['name']} (${m['branch']})',
                          style: TextStyle(color: ThemeHelper.textColor(context), fontSize: 10.5, fontWeight: FontWeight.w500),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      Text(
                        'Qty: ${m['quantity']} • ${days}d',
                        style: const TextStyle(color: Color(0xFFEF4444), fontSize: 9.5, fontWeight: FontWeight.bold),
                      ),
                    ],
                  ),
                );
              }),
          ],
        ),
      );
    }

    Widget _buildInTransitSection(BuildContext context, bool isSwahili) {
      final transit = (_insights['transit'] is List) ? List<dynamic>.from(_insights['transit']) : [];
      if (transit.isEmpty) return const SizedBox.shrink();

      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              isSwahili ? 'MZIGO ULIO NJIANI (IN-TRANSIT STOCK)' : 'INTER-BRANCH IN-TRANSIT STOCK',
              style: TextStyle(
                color: ThemeHelper.textMuted(context),
                fontSize: 10,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.8,
              ),
            ),
            const SizedBox(height: 6),
            ...transit.map((t) {
              final m = Map<String, dynamic>.from(t);
              final val = double.tryParse(m['value']?.toString() ?? '0') ?? 0.0;
              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 3),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      '${m['transfer_number'] ?? 'Transfer'} (${m['status'] ?? 'in_transit'})',
                      style: TextStyle(color: ThemeHelper.textColor(context), fontSize: 10.5, fontWeight: FontWeight.w600),
                    ),
                    Text(
                      currencyFormatter.format(val),
                      style: const TextStyle(color: Color(0xFFF59E0B), fontSize: 10.5, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
              );
            }),
          ],
        ),
      );
    }

    Widget _buildTopPerformersSection(BuildContext context, bool isSwahili) {
      final customers = (_insights['customers'] is List) ? List<dynamic>.from(_insights['customers']) : [];
      if (customers.isEmpty) return const SizedBox.shrink();

      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              isSwahili ? 'WATEJA WANAOONGOZA (TOP CUSTOMERS)' : 'TOP PERFORMING CUSTOMERS',
              style: TextStyle(
                color: ThemeHelper.textMuted(context),
                fontSize: 10,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.8,
              ),
            ),
            const SizedBox(height: 6),
            ...customers.take(5).map((c) {
              final m = Map<String, dynamic>.from(c);
              final rev = double.tryParse(m['revenue']?.toString() ?? '0') ?? 0.0;
              final cogs = double.tryParse(m['cogs']?.toString() ?? '0') ?? 0.0;
              final profit = rev - cogs;
              return Padding(
                padding: const EdgeInsets.symmetric(vertical: 3.5),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        m['name']?.toString() ?? 'Customer',
                        style: TextStyle(color: ThemeHelper.textColor(context), fontSize: 10.5, fontWeight: FontWeight.w600),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    Text(
                      '${currencyFormatter.format(rev)} (Profit: ${currencyFormatter.format(profit)})',
                      style: const TextStyle(color: Color(0xFF10B981), fontSize: 9.5, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
              );
            }),
          ],
        ),
      );
    }
}
