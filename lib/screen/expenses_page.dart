import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/business_owner.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/report_bottom_nav_bar.dart';
import 'add_expense_page.dart';
import 'dashboard_page.dart';

class ExpensesPage extends StatefulWidget {
  final bool showDesktopSidebar;

  const ExpensesPage({super.key, this.showDesktopSidebar = true});

  @override
  State<ExpensesPage> createState() => _ExpensesPageState();
}

class _ExpensesPageState extends State<ExpensesPage> {
  bool _isLoading = false;
  List<Map<String, dynamic>> _allExpenses = [];
  List<Map<String, dynamic>> _filteredExpenses = [];
  String _searchQuery = '';
  String _selectedCategory = 'All';
  BusinessOwner? _owner;

  final List<String> _categories = [
    'All',
    'Rent',
    'Salary',
    'Utilities',
    'Marketing',
    'Stock Purchase',
    'Logistics / Transport',
    'Repairs / Maintenance',
    'Tax / License',
    'Other',
  ];

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _fetchExpenses();
  }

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
        pageBuilder:
            (context, anim1, anim2) => DashboardPage(initialIndex: index),
        transitionDuration: Duration.zero,
      ),
    );
  }

  Future<void> _fetchExpenses() async {
    if (mounted) setState(() => _isLoading = true);

    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      final res = await ProductApiService.fetchExpenses(branchId: branchId);
      if (res.isSuccess && res.data != null) {
        final rawList = res.data!['data'];
        if (rawList is List) {
          final list = List<Map<String, dynamic>>.from(
            rawList.map((item) => Map<String, dynamic>.from(item)),
          );
          setState(() {
            _allExpenses = list;
          });
          _filterExpenses();
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(res.message ?? 'Failed to load expenses'),
              backgroundColor: Colors.red,
            ),
          );
        }
      }
    } catch (e) {
      debugPrint('Error fetching expenses: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _filterExpenses() {
    setState(() {
      _filteredExpenses =
          _allExpenses.where((exp) {
            final title = (exp['title'] ?? '').toString().toLowerCase();
            final note = (exp['note'] ?? '').toString().toLowerCase();
            final category = (exp['category'] ?? 'Other').toString();
            final matchesSearch =
                title.contains(_searchQuery.toLowerCase()) ||
                note.contains(_searchQuery.toLowerCase());
            final matchesCategory =
                _selectedCategory == 'All' || category == _selectedCategory;
            return matchesSearch && matchesCategory;
          }).toList();
    });
  }

  Future<void> _openAddExpense() async {
    final bool? added = await Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const AddExpensePage()),
    );
    if (added == true) {
      _fetchExpenses();
    }
  }

  Future<void> _deleteExpense(int id) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            backgroundColor: _cardColor,
            title: Text('Delete Expense', style: TextStyle(color: _textColor)),
            content: Text(
              'Are you sure you want to delete this expense record?',
              style: TextStyle(color: _textColor),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text(
                  'Cancel',
                  style: TextStyle(color: Colors.grey),
                ),
              ),
              ElevatedButton(
                onPressed: () => Navigator.pop(context, true),
                style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
                child: const Text(
                  'Delete',
                  style: TextStyle(color: Colors.white),
                ),
              ),
            ],
          ),
    );

    if (confirmed != true) return;

    if (mounted) setState(() => _isLoading = true);

    try {
      final res = await ProductApiService.deleteExpense(id);
      if (res.isSuccess) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Expense deleted successfully'),
              backgroundColor: Colors.green,
            ),
          );
        }
        _fetchExpenses();
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(res.message ?? 'Failed to delete expense'),
              backgroundColor: Colors.red,
            ),
          );
        }
      }
    } catch (e) {
      debugPrint('Error deleting expense: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  double get _totalAmount {
    double total = 0.0;
    for (var exp in _filteredExpenses) {
      total += double.tryParse(exp['amount']?.toString() ?? '') ?? 0.0;
    }
    return total;
  }

  Widget _buildKpiCard({
    required String title,
    required String value,
    required String subtitle,
    required IconData icon,
    required Color color,
  }) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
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
              color: color.withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, color: color, size: 24),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: _textMuted,
                    letterSpacing: 0.5,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  value,
                  style: TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: _textColor,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: TextStyle(fontSize: 11, color: _textMuted),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildExpenseCardItem(
    Map<String, dynamic> exp,
    NumberFormat currencyFormatter,
  ) {
    final id = exp['id'] as int?;
    final title = exp['title'] ?? 'Expense';
    final note = exp['note'] ?? '';
    final amount = double.tryParse(exp['amount']?.toString() ?? '') ?? 0.0;
    final dateStr = exp['expense_date'] ?? '';
    final category = exp['category'] ?? 'Other';
    final branchName = exp['branch']?['name'] ?? '';

    DateTime? parsedDate;
    if (dateStr.isNotEmpty) {
      try {
        parsedDate = DateTime.parse(dateStr);
      } catch (_) {}
    }

    return Card(
      color: _cardColor,
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 12),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: _dividerColor.withValues(alpha: 0.15)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Expanded(
                      child: Text(
                        title,
                        style: TextStyle(
                          color: _textColor,
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      currencyFormatter.format(amount),
                      style: const TextStyle(
                        color: Color(0xFFEF4444),
                        fontSize: 15,
                        fontWeight: FontWeight.w900,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEF4444).withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: Text(
                        category,
                        style: const TextStyle(
                          color: Color(0xFFEF4444),
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    if (branchName.isNotEmpty) ...[
                      const SizedBox(width: 8),
                      Icon(
                        Icons.storefront_outlined,
                        size: 12,
                        color: _textMuted,
                      ),
                      const SizedBox(width: 4),
                      Expanded(
                        child: Text(
                          branchName,
                          style: TextStyle(color: _textMuted, fontSize: 11),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ],
                  ],
                ),
                if (note.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(
                    note,
                    style: TextStyle(color: _textMuted, fontSize: 12),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ],
            ),
            Column(
              children: [
                Divider(
                  height: 12,
                  color: _dividerColor.withValues(alpha: 0.1),
                ),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      parsedDate != null
                          ? DateFormat('dd MMM yyyy').format(parsedDate)
                          : dateStr,
                      style: TextStyle(color: _textMuted, fontSize: 11),
                    ),
                    if (id != null)
                      IconButton(
                        icon: const Icon(
                          Icons.delete_outline,
                          color: Colors.red,
                          size: 18,
                        ),
                        constraints: const BoxConstraints(),
                        padding: EdgeInsets.zero,
                        onPressed: () => _deleteExpense(id),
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

  Widget _buildRightExpenseOverviewPanel(NumberFormat currencyFormatter) {
    Map<String, double> categoryTotals = {};
    for (var exp in _allExpenses) {
      final cat = (exp['category'] ?? 'Other').toString();
      final amt = double.tryParse(exp['amount']?.toString() ?? '') ?? 0.0;
      categoryTotals[cat] = (categoryTotals[cat] ?? 0.0) + amt;
    }

    final totalAll = categoryTotals.values.fold(0.0, (sum, val) => sum + val);

    return Container(
      width: 320,
      decoration: BoxDecoration(
        color: _cardColor,
        border: Border(
          left: BorderSide(
            color: _dividerColor.withValues(alpha: 0.8),
            width: 1,
          ),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              border: Border(
                bottom: BorderSide(
                  color: _dividerColor.withValues(alpha: 0.6),
                  width: 1,
                ),
              ),
            ),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEF4444).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Icon(
                    Icons.account_balance_wallet_outlined,
                    color: Color(0xFFEF4444),
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Text(
                  'Expenses Overview',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: _textColor,
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Total Summary Card
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEF4444).withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: const Color(0xFFEF4444).withValues(alpha: 0.2),
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'TOTAL EXPENSE OUTFLOW',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFFEF4444),
                            letterSpacing: 0.5,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          currencyFormatter.format(_totalAmount),
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w900,
                            color: Color(0xFFEF4444),
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${_filteredExpenses.length} records in view',
                          style: TextStyle(fontSize: 11, color: _textMuted),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 24),

                  Text(
                    'CATEGORY BREAKDOWN',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: _textMuted,
                      letterSpacing: 0.8,
                    ),
                  ),
                  const SizedBox(height: 12),

                  if (categoryTotals.isEmpty)
                    Text(
                      'No category data available',
                      style: TextStyle(fontSize: 12, color: _textMuted),
                    )
                  else
                    ...categoryTotals.entries.map((entry) {
                      final pct = totalAll > 0 ? (entry.value / totalAll) : 0.0;
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  entry.key,
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                    color: _textColor,
                                  ),
                                ),
                                Text(
                                  currencyFormatter.format(entry.value),
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: _textColor,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            ClipRRect(
                              borderRadius: BorderRadius.circular(4),
                              child: LinearProgressIndicator(
                                value: pct,
                                minHeight: 6,
                                backgroundColor: _dividerColor.withValues(
                                  alpha: 0.3,
                                ),
                                valueColor: const AlwaysStoppedAnimation<Color>(
                                  Color(0xFFEF4444),
                                ),
                              ),
                            ),
                          ],
                        ),
                      );
                    }),

                  const SizedBox(height: 24),

                  Text(
                    'QUICK ACTIONS',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: _textMuted,
                      letterSpacing: 0.8,
                    ),
                  ),
                  const SizedBox(height: 12),

                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      onPressed: _openAddExpense,
                      icon: const Icon(
                        Icons.add,
                        size: 16,
                        color: Colors.white,
                      ),
                      label: const Text(
                        '+ Add New Expense',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFFEF4444),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        elevation: 0,
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      onPressed: _fetchExpenses,
                      icon: Icon(Icons.refresh, size: 16, color: _textColor),
                      label: Text(
                        'Refresh Expenses',
                        style: TextStyle(
                          color: _textColor,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        side: BorderSide(color: _dividerColor),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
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
    );
  }

  Widget _buildExpensesTable(NumberFormat currencyFormatter) {
    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
      child: Container(
        decoration: BoxDecoration(
          color: _cardColor,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: _dividerColor),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.02),
              blurRadius: 12,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        child: Column(
          children: [
            _buildExpenseTableHeader(),
            ...List.generate(_filteredExpenses.length, (index) {
              return _buildExpenseTableRow(
                _filteredExpenses[index],
                currencyFormatter,
                showDivider: index != _filteredExpenses.length - 1,
              );
            }),
          ],
        ),
      ),
    );
  }

  Widget _buildExpenseTableHeader() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(14)),
        border: Border(bottom: BorderSide(color: _dividerColor)),
      ),
      child: Row(
        children: [
          _buildTableHeaderCell('Date', flex: 2),
          _buildTableHeaderCell('Expense', flex: 3),
          _buildTableHeaderCell('Category', flex: 2),
          _buildTableHeaderCell('Branch', flex: 2),
          _buildTableHeaderCell('Notes', flex: 3),
          _buildTableHeaderCell('Amount', flex: 2, alignEnd: true),
          _buildTableHeaderCell('Actions', flex: 1, alignEnd: true),
        ],
      ),
    );
  }

  Widget _buildExpenseTableRow(
    Map<String, dynamic> exp,
    NumberFormat currencyFormatter, {
    required bool showDivider,
  }) {
    final id = int.tryParse(exp['id']?.toString() ?? '');
    final title = exp['title']?.toString() ?? 'Expense';
    final note = exp['note']?.toString() ?? '-';
    final amount = double.tryParse(exp['amount']?.toString() ?? '') ?? 0.0;
    final category = exp['category']?.toString() ?? 'Other';
    final branchName = exp['branch']?['name']?.toString() ?? '-';
    final date = _formatExpenseDate(exp['expense_date']?.toString() ?? '');

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        border:
            showDivider
                ? Border(bottom: BorderSide(color: _dividerColor))
                : null,
      ),
      child: Row(
        children: [
          _buildTableValueCell(date, flex: 2, muted: true),
          Expanded(
            flex: 3,
            child: Row(
              children: [
                Container(
                  width: 32,
                  height: 32,
                  decoration: BoxDecoration(
                    color: const Color(0xFFEF4444).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(
                    Icons.account_balance_wallet_outlined,
                    color: Color(0xFFEF4444),
                    size: 17,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    title,
                    style: TextStyle(
                      color: _textColor,
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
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
            child: Align(
              alignment: Alignment.centerLeft,
              child: _buildExpenseCategoryBadge(category),
            ),
          ),
          _buildTableValueCell(branchName, flex: 2, muted: branchName == '-'),
          _buildTableValueCell(note, flex: 3, muted: note == '-'),
          Expanded(
            flex: 2,
            child: Text(
              currencyFormatter.format(amount),
              textAlign: TextAlign.end,
              style: const TextStyle(
                color: Color(0xFFEF4444),
                fontSize: 13,
                fontWeight: FontWeight.w900,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),
          Expanded(
            flex: 1,
            child: Align(
              alignment: Alignment.centerRight,
              child: IconButton(
                tooltip: 'Delete Expense',
                onPressed: id == null ? null : () => _deleteExpense(id),
                icon: const Icon(Icons.delete_outline, size: 18),
                color: const Color(0xFFEF4444),
                constraints: const BoxConstraints(minWidth: 36, minHeight: 36),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildTableHeaderCell(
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
          color: _textMuted,
          fontSize: 11,
          fontWeight: FontWeight.w900,
        ),
      ),
    );
  }

  Widget _buildTableValueCell(
    String value, {
    required int flex,
    bool muted = false,
  }) {
    return Expanded(
      flex: flex,
      child: Text(
        value,
        style: TextStyle(
          color: muted ? _textMuted : _textColor,
          fontSize: 12,
          fontWeight: FontWeight.w600,
        ),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
      ),
    );
  }

  Widget _buildExpenseCategoryBadge(String category) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: const Color(0xFFEF4444).withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(
          color: const Color(0xFFEF4444).withValues(alpha: 0.16),
        ),
      ),
      child: Text(
        category,
        style: const TextStyle(
          color: Color(0xFFEF4444),
          fontSize: 10,
          fontWeight: FontWeight.w900,
        ),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
      ),
    );
  }

  String _formatExpenseDate(String dateStr) {
    if (dateStr.isEmpty) return '-';
    try {
      return DateFormat('dd MMM yyyy').format(DateTime.parse(dateStr));
    } catch (_) {
      return dateStr;
    }
  }

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.of(context).size.width;
    final bool isDesktop = screenWidth >= 800;
    final currencyFormatter = NumberFormat.currency(
      symbol: 'TZS ',
      decimalDigits: 0,
    );

    // Calculate executive KPIs
    Map<String, double> catTotals = {};
    for (var exp in _allExpenses) {
      final c = (exp['category'] ?? 'Other').toString();
      final a = double.tryParse(exp['amount']?.toString() ?? '') ?? 0.0;
      catTotals[c] = (catTotals[c] ?? 0.0) + a;
    }
    String topCat = '-';
    double topCatAmt = 0.0;
    catTotals.forEach((k, v) {
      if (v > topCatAmt) {
        topCatAmt = v;
        topCat = k;
      }
    });
    final avgExpense =
        _filteredExpenses.isNotEmpty
            ? (_totalAmount / _filteredExpenses.length)
            : 0.0;

    final mainContent = Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Center Body Content
        Expanded(
          child: Column(
            children: [
              // Summary Banner / KPI Cards
              if (isDesktop)
                Padding(
                  padding: const EdgeInsets.all(20.0),
                  child: Row(
                    children: [
                      Expanded(
                        child: _buildKpiCard(
                          title: 'TOTAL OUTFLOW',
                          value: currencyFormatter.format(_totalAmount),
                          subtitle: '${_filteredExpenses.length} entries shown',
                          icon: Icons.account_balance_wallet_outlined,
                          color: const Color(0xFFEF4444),
                        ),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: _buildKpiCard(
                          title: 'TOP CATEGORY',
                          value: topCat,
                          subtitle:
                              topCatAmt > 0
                                  ? currencyFormatter.format(topCatAmt)
                                  : 'No entries',
                          icon: Icons.pie_chart_outline_rounded,
                          color: const Color(0xFF8B5CF6),
                        ),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: _buildKpiCard(
                          title: 'AVERAGE EXPENSE',
                          value: currencyFormatter.format(avgExpense),
                          subtitle: 'per recorded entry',
                          icon: Icons.analytics_outlined,
                          color: const Color(0xFF3B82F6),
                        ),
                      ),
                    ],
                  ),
                )
              else
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.all(16),
                  padding: const EdgeInsets.all(20),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(20),
                    gradient: const LinearGradient(
                      colors: [Color(0xFFEF4444), Color(0xFFF87171)],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: const Color(0xFFEF4444).withValues(alpha: 0.2),
                        blurRadius: 12,
                        offset: const Offset(0, 6),
                      ),
                    ],
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Total Outflow',
                        style: TextStyle(
                          color: Colors.white70,
                          fontSize: 13,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        currencyFormatter.format(_totalAmount),
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 28,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'Showing ${_filteredExpenses.length} expense entries',
                        style: const TextStyle(
                          color: Colors.white70,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),

              // Search Bar
              Padding(
                padding: EdgeInsets.symmetric(horizontal: isDesktop ? 20 : 16),
                child: TextField(
                  style: TextStyle(color: _textColor),
                  decoration: InputDecoration(
                    hintText: 'Search expenses by title or notes...',
                    hintStyle: TextStyle(color: _textMuted),
                    prefixIcon: Icon(Icons.search, color: _textMuted),
                    filled: true,
                    fillColor: _cardColor,
                    contentPadding: const EdgeInsets.symmetric(vertical: 0),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: BorderSide.none,
                    ),
                  ),
                  onChanged: (val) {
                    setState(() {
                      _searchQuery = val;
                    });
                    _filterExpenses();
                  },
                ),
              ),

              // Category Badges
              if (isDesktop)
                Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 20,
                    vertical: 14,
                  ),
                  child: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children:
                        _categories.map((cat) {
                          final isSelected = _selectedCategory == cat;
                          return InkWell(
                            onTap: () {
                              setState(() {
                                _selectedCategory = cat;
                              });
                              _filterExpenses();
                            },
                            borderRadius: BorderRadius.circular(20),
                            child: AnimatedContainer(
                              duration: const Duration(milliseconds: 150),
                              padding: const EdgeInsets.symmetric(
                                horizontal: 14,
                                vertical: 7,
                              ),
                              decoration: BoxDecoration(
                                color:
                                    isSelected
                                        ? const Color(0xFFEF4444)
                                        : _cardColor,
                                borderRadius: BorderRadius.circular(20),
                                border: Border.all(
                                  color:
                                      isSelected
                                          ? Colors.transparent
                                          : _dividerColor.withValues(
                                            alpha: 0.2,
                                          ),
                                ),
                              ),
                              child: Text(
                                cat,
                                style: TextStyle(
                                  color: isSelected ? Colors.white : _textColor,
                                  fontSize: 12,
                                  fontWeight:
                                      isSelected
                                          ? FontWeight.bold
                                          : FontWeight.w500,
                                ),
                              ),
                            ),
                          );
                        }).toList(),
                  ),
                )
              else
                Container(
                  height: 40,
                  margin: const EdgeInsets.symmetric(vertical: 12),
                  child: ListView.builder(
                    scrollDirection: Axis.horizontal,
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: _categories.length,
                    itemBuilder: (context, index) {
                      final cat = _categories[index];
                      final isSelected = _selectedCategory == cat;
                      return GestureDetector(
                        onTap: () {
                          setState(() {
                            _selectedCategory = cat;
                          });
                          _filterExpenses();
                        },
                        child: Container(
                          margin: const EdgeInsets.only(right: 8),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 8,
                          ),
                          decoration: BoxDecoration(
                            color:
                                isSelected
                                    ? const Color(0xFFEF4444)
                                    : _cardColor,
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color:
                                  isSelected
                                      ? Colors.transparent
                                      : _dividerColor.withValues(alpha: 0.1),
                            ),
                          ),
                          child: Center(
                            child: Text(
                              cat,
                              style: TextStyle(
                                color: isSelected ? Colors.white : _textColor,
                                fontSize: 12,
                                fontWeight:
                                    isSelected
                                        ? FontWeight.bold
                                        : FontWeight.normal,
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ),

              // Expense List / Grid
              Expanded(
                child:
                    _isLoading
                        ? const Center(child: CircularProgressIndicator())
                        : _filteredExpenses.isEmpty
                        ? Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(
                                Icons.payments_outlined,
                                size: 64,
                                color: _textMuted,
                              ),
                              const SizedBox(height: 12),
                              Text(
                                'No expenses found',
                                style: TextStyle(
                                  color: _textColor,
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ],
                          ),
                        )
                        : isDesktop
                        ? _buildExpensesTable(currencyFormatter)
                        : ListView.builder(
                          padding: const EdgeInsets.symmetric(horizontal: 16),
                          itemCount: _filteredExpenses.length,
                          itemBuilder:
                              (context, index) => _buildExpenseCardItem(
                                _filteredExpenses[index],
                                currencyFormatter,
                              ),
                        ),
              ),
            ],
          ),
        ),

        // Right Overview Intelligence Panel on Desktop
        if (isDesktop) _buildRightExpenseOverviewPanel(currencyFormatter),
      ],
    );

    if (isDesktop && widget.showDesktopSidebar) {
      return Scaffold(
        backgroundColor: _bgColor,
        body: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            DesktopSidebar(
              currentIndex: -6,
              onTabSelected: _handleSidebarTabSelected,
              ownerName: _owner?.name ?? 'Business Owner',
              businessType: _owner?.businessType ?? 'Retail',
              hasPermission: _hasPermission,
            ),
            Expanded(
              child: Scaffold(
                backgroundColor: _bgColor,
                appBar: AppBar(
                  backgroundColor: _cardColor,
                  elevation: 0.5,
                  automaticallyImplyLeading: false,
                  title: Text(
                    'Expenses',
                    style: TextStyle(
                      color: _textColor,
                      fontWeight: FontWeight.bold,
                      fontSize: 18,
                    ),
                  ),
                  actions: [
                    Padding(
                      padding: const EdgeInsets.only(right: 12),
                      child: ElevatedButton.icon(
                        onPressed: _openAddExpense,
                        icon: const Icon(
                          Icons.add,
                          size: 16,
                          color: Colors.white,
                        ),
                        label: const Text(
                          '+ New Expense',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 13,
                          ),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFFEF4444),
                          elevation: 0,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(8),
                          ),
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 8,
                          ),
                        ),
                      ),
                    ),
                    IconButton(
                      icon: Icon(Icons.refresh, color: _textColor),
                      onPressed: _fetchExpenses,
                      tooltip: 'Refresh',
                    ),
                  ],
                ),
                body: mainContent,
              ),
            ),
          ],
        ),
      );
    }

    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _bgColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Expenses',
          style: TextStyle(
            color: _textColor,
            fontSize: 20,
            fontWeight: FontWeight.w600,
          ),
        ),
        actions: [
          IconButton(
            icon: Icon(Icons.refresh, color: _textColor),
            onPressed: _fetchExpenses,
          ),
        ],
      ),
      body: mainContent,
      floatingActionButton:
          isDesktop
              ? null
              : FloatingActionButton(
                heroTag: null,
                onPressed: _openAddExpense,
                backgroundColor: const Color(0xFFEF4444),
                foregroundColor: Colors.white,
                child: const Icon(Icons.add),
              ),
      bottomNavigationBar:
          isDesktop ? null : const ReportBottomNavBar(activeIndex: 3),
    );
  }
}
