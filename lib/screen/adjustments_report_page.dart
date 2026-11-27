import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../widgets/report_bottom_nav_bar.dart';

class AdjustmentsReportPage extends StatefulWidget {
  const AdjustmentsReportPage({super.key});

  @override
  State<AdjustmentsReportPage> createState() => _AdjustmentsReportPageState();
}

class _AdjustmentsReportPageState extends State<AdjustmentsReportPage> {
  bool _isLoading = false;
  List<dynamic> _adjustments = [];
  String _selectedDateRange = 'this_month';
  int? _selectedBranchId;
  String _selectedType =
      ''; // '' = all, 'additions' = add, 'reductions' = reduce
  int _currentPage = 1;
  int _lastPage = 1;

  final Map<String, String> _dateRanges = {
    'today': 'Today',
    'this_week': 'This Week',
    'this_month': 'This Month',
    'last_month': 'Last Month',
    'all_time': 'All Time',
  };

  @override
  void initState() {
    super.initState();
    _fetchAdjustments(refresh: true);
  }

  Future<void> _fetchAdjustments({bool refresh = false}) async {
    if (refresh) {
      _currentPage = 1;
      _adjustments.clear();
    }

    if (mounted) setState(() => _isLoading = true);

    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');

      final result = await ProductApiService.fetchAdjustmentsReport(
        dateRange: _selectedDateRange,
        branchId: _selectedBranchId ?? branchId,
        type: _selectedType,
        page: _currentPage,
      );

      if (result.isSuccess && result.data != null) {
        final paginatedData = result.data as Map<String, dynamic>;
        setState(() {
          if (refresh) {
            _adjustments = List.from(paginatedData['data'] ?? []);
          } else {
            _adjustments.addAll(List.from(paginatedData['data'] ?? []));
          }
          _lastPage = paginatedData['last_page'] ?? 1;
        });
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(result.message ?? 'Failed to load adjustments'),
          ),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text('Error: $e')));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Widget _buildTabs() {
    return Container(
      margin: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(24),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Row(
        children: [
          _buildTabItem('All', ''),
          _buildTabItem('Additions', 'additions'),
          _buildTabItem('Losses/Reductions', 'reductions'),
        ],
      ),
    );
  }

  Widget _buildTabItem(String title, String typeValue) {
    final isSelected = _selectedType == typeValue;
    Color activeColor = Colors.blue;
    if (typeValue == 'additions') activeColor = Colors.green;
    if (typeValue == 'reductions') activeColor = Colors.red;

    return Expanded(
      child: GestureDetector(
        onTap: () {
          setState(() {
            _selectedType = typeValue;
          });
          _fetchAdjustments(refresh: true);
        },
        child: Container(
          padding: const EdgeInsets.symmetric(vertical: 12),
          decoration: BoxDecoration(
            color: isSelected ? activeColor : Colors.transparent,
            borderRadius: BorderRadius.circular(24),
          ),
          alignment: Alignment.center,
          child: Text(
            title,
            style: TextStyle(
              fontSize: 12,
              fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
              color: isSelected ? Colors.white : ThemeHelper.textColor(context),
            ),
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final currencyFormat = NumberFormat.currency(
      symbol: 'TZS ',
      decimalDigits: 0,
    );

    return Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        title: Text(
          'Stock Adjustments',
          style: TextStyle(color: ThemeHelper.textColor(context), fontSize: 16),
        ),
        backgroundColor: ThemeHelper.cardColor(context),
        iconTheme: IconThemeData(color: ThemeHelper.textColor(context)),
        elevation: 0,
      ),
      body: Column(
        children: [
          _buildTabs(),
          Expanded(
            child:
                _isLoading && _adjustments.isEmpty
                    ? const Center(child: CircularProgressIndicator())
                    : RefreshIndicator(
                      onRefresh: () => _fetchAdjustments(refresh: true),
                      child: ListView.builder(
                        itemCount:
                            _adjustments.length +
                            (_currentPage < _lastPage ? 1 : 0),
                        itemBuilder: (context, index) {
                          if (index == _adjustments.length) {
                            return Center(
                              child: TextButton(
                                onPressed: () {
                                  _currentPage++;
                                  _fetchAdjustments();
                                },
                                child: const Text('Load More'),
                              ),
                            );
                          }
                          final item = _adjustments[index];
                          final isAdd = item['type'] == 'adjustment_add';
                          final qty = item['quantity']?.toString() ?? '0';
                          final cost =
                              double.tryParse(
                                item['total_cost']?.toString() ?? '0',
                              ) ??
                              0;
                          final dateStr = item['created_at']?.toString() ?? '';
                          final date =
                              dateStr.isNotEmpty
                                  ? DateTime.tryParse(dateStr)
                                  : null;

                          return Card(
                            margin: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 6,
                            ),
                            color: ThemeHelper.cardColor(context),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                              side: BorderSide(
                                color: ThemeHelper.dividerColor(context),
                              ),
                            ),
                            child: ListTile(
                              leading: CircleAvatar(
                                backgroundColor:
                                    isAdd
                                        ? Colors.green.withValues(alpha: 0.1)
                                        : Colors.red.withValues(alpha: 0.1),
                                child: Icon(
                                  isAdd
                                      ? Icons.arrow_upward
                                      : Icons.arrow_downward,
                                  color: isAdd ? Colors.green : Colors.red,
                                ),
                              ),
                              title: Text(
                                item['product']?['name'] ?? 'Unknown Product',
                                style: TextStyle(
                                  color: ThemeHelper.textColor(context),
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              subtitle: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const SizedBox(height: 4),
                                  Text(
                                    '${isAdd ? "+" : "-"}$qty units  •  ${item["note"] ?? ""}',
                                    style: TextStyle(
                                      color: ThemeHelper.textMuted(context),
                                      fontSize: 12,
                                    ),
                                  ),
                                  if (date != null)
                                    Text(
                                      DateFormat(
                                        'dd MMM yyyy, HH:mm',
                                      ).format(date),
                                      style: TextStyle(
                                        color: ThemeHelper.textMuted(context),
                                        fontSize: 11,
                                      ),
                                    ),
                                ],
                              ),
                              trailing: Text(
                                currencyFormat.format(cost),
                                style: TextStyle(
                                  color: isAdd ? Colors.green : Colors.red,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ),
                          );
                        },
                      ),
                    ),
          ),
        ],
      ),
      bottomNavigationBar: const ReportBottomNavBar(activeIndex: 4),
    );
  }
}
