import 'package:flutter/material.dart';
import '../services/apiservice.dart';
import '../utils/theme_helper.dart';
import '../main.dart';
import 'branch_form_page.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/report_bottom_nav_bar.dart';
import '../models/business_owner.dart';
import '../services/database_helper.dart';
import 'dashboard_page.dart';

class BranchesPage extends StatefulWidget {
  const BranchesPage({super.key});

  @override
  State<BranchesPage> createState() => _BranchesPageState();
}

class _BranchesPageState extends State<BranchesPage> {
  List<dynamic> _branches = [];
  bool _isLoading = true;
  int _maxBranches = 1;
  int _currentCount = 0;
  String _searchQuery = '';
  BusinessOwner? _owner;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  InputDecoration _buildInputDecoration({required String label}) {
    return InputDecoration(
      labelText: label,
      labelStyle: TextStyle(color: _textMuted),
      filled: true,
      fillColor: _bgColor,
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: _dividerColor),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppColors.orange, width: 1.5),
      ),
    );
  }

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _loadData();
  }

  Future<void> _loadOwner() async {
    final owner = await DatabaseHelper().getOwner();
    if (mounted) {
      setState(() {
        _owner = owner;
      });
    }
  }

  bool _hasPermission(String key) {
    return _owner?.hasPermission(key) ?? false;
  }

  void _handleSidebarTabSelected(int index) {
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (context) => DashboardPage(initialIndex: index),
      ),
    );
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    try {
      final data = await ApiService.fetchBranches();
      setState(() {
        _branches = data['branches'] ?? [];
        _maxBranches = data['max_branches'] ?? 1;
        _currentCount = data['current_count'] ?? _branches.length;
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Failed to load branches: $e')));
      }
    }
  }

  void _showAddBranchModal() async {
    if (_currentCount >= _maxBranches) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            'Plan limit reached. You can only have $_maxBranches branch(es).',
          ),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    final result = await Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const BranchFormPage()),
    );

    if (result == true) {
      _loadData();
    }
  }

  void _showEditBranchModal(dynamic branch) async {
    final result = await Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => BranchFormPage(branch: branch)),
    );

    if (result == true) {
      _loadData();
    }
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final isDesktop = MediaQuery.of(context).size.width >= 800;

    final scaffold = Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        title: Text(
          'Manage Branches',
          style: TextStyle(
            color: _textColor,
            fontWeight: FontWeight.bold,
            fontSize: 20,
          ),
        ),
        backgroundColor: Colors.transparent,
        elevation: 0,
        iconTheme: IconThemeData(color: _textColor),
      ),
      body:
          _isLoading
              ? const Center(
                child: CircularProgressIndicator(color: AppColors.orange),
              )
              : RefreshIndicator(
                onRefresh: _loadData,
                color: AppColors.orange,
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildHeader(),
                      const SizedBox(height: 20),
                      _buildSearchBox(),
                      const SizedBox(height: 16),
                      _branches.isEmpty
                          ? _buildEmptyState()
                          : _buildBranchList(),
                    ],
                  ),
                ),
              ),
      bottomNavigationBar:
          isDesktop
              ? null
              : const ReportBottomNavBar(activeIndex: 4, useMainTabs: true),
    );

    if (isDesktop) {
      return Row(
        children: [
          DesktopSidebar(
            currentIndex: -7,
            onTabSelected: _handleSidebarTabSelected,
            ownerName: _owner?.name ?? 'Business Owner',
            businessType: _owner?.businessType ?? 'Store',
            hasPermission: _hasPermission,
          ),
          Expanded(child: scaffold),
        ],
      );
    }
    return scaffold;
  }

  Widget _buildHeader() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Branches',
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: _textColor,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                '$_currentCount of $_maxBranches Allowed',
                style: TextStyle(fontSize: 13, color: _textMuted),
              ),
            ],
          ),
          ElevatedButton.icon(
            onPressed: _showAddBranchModal,
            icon: const Icon(Icons.add, size: 18, color: Colors.white),
            label: const Text(
              'Add Branch',
              style: TextStyle(
                fontWeight: FontWeight.bold,
                color: Colors.white,
              ),
            ),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.orange,
              elevation: 0,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchBox() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Container(
        height: 48,
        decoration: BoxDecoration(
          color: _cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: _dividerColor),
        ),
        child: TextField(
          style: TextStyle(color: _textColor),
          decoration: InputDecoration(
            hintText: 'Search branches...',
            hintStyle: TextStyle(color: _textMuted, fontSize: 14),
            prefixIcon: Icon(Icons.search, color: _textMuted, size: 20),
            border: InputBorder.none,
            contentPadding: const EdgeInsets.symmetric(vertical: 14),
          ),
          onChanged: (val) {
            setState(() => _searchQuery = val.toLowerCase());
          },
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    final isDark = ThemeHelper.isDark(context);
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(vertical: 60),
      margin: const EdgeInsets.symmetric(horizontal: 16),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: _dividerColor),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: isDark ? const Color(0xFF1E293B) : const Color(0xFFF1F5F9),
              shape: BoxShape.circle,
            ),
            child: Icon(Icons.storefront, size: 48, color: _textMuted),
          ),
          const SizedBox(height: 16),
          Text(
            'No branches found',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.bold,
              color: _textColor,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Try adjusting your search.',
            style: TextStyle(color: _textMuted),
          ),
        ],
      ),
    );
  }

  Widget _buildBranchList() {
    var filteredBranches =
        _branches.where((b) {
          final name = b['name'].toString().toLowerCase();
          return name.contains(_searchQuery);
        }).toList();

    if (filteredBranches.isEmpty) return _buildEmptyState();

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: _dividerColor),
      ),
      child: ListView.separated(
        shrinkWrap: true,
        physics: const NeverScrollableScrollPhysics(),
        itemCount: filteredBranches.length,
        separatorBuilder:
            (context, index) => Divider(height: 1, color: _dividerColor),
        itemBuilder: (context, index) {
          final branch = filteredBranches[index];
          return _buildBranchListItem(branch);
        },
      ),
    );
  }

  Widget _buildBranchListItem(dynamic branch) {
    final bool isMain = branch['is_main'] == 1 || branch['is_main'] == true;
    final bool isActive = branch['status'] == 'active';
    final isDark = ThemeHelper.isDark(context);

    return Padding(
      padding: const EdgeInsets.all(16),
      child: LayoutBuilder(
        builder: (context, constraints) {
          bool isSmall = constraints.maxWidth < 400;

          if (isSmall) {
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      children: [
                        CircleAvatar(
                          radius: 20,
                          backgroundColor:
                              isDark
                                  ? const Color(0xFF1E293B)
                                  : const Color(0xFFEFF6FF),
                          child: const Icon(
                            Icons.store,
                            color: AppColors.orange,
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              branch['name'],
                              style: TextStyle(
                                fontWeight: FontWeight.bold,
                                fontSize: 14,
                                color: _textColor,
                              ),
                            ),
                            Text(
                              branch['code'] ?? '',
                              style: TextStyle(fontSize: 12, color: _textMuted),
                            ),
                          ],
                        ),
                      ],
                    ),
                    IconButton(
                      icon: Icon(Icons.edit, color: _textMuted, size: 20),
                      onPressed: () => _showEditBranchModal(branch),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    if (isMain)
                      Container(
                        margin: const EdgeInsets.only(right: 8),
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color:
                              isDark
                                  ? const Color(0xFF2E1065)
                                  : const Color(0xFFFAF5FF),
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(
                            color:
                                isDark
                                    ? const Color(0xFF581C87)
                                    : const Color(0xFFE9D5FF),
                          ),
                        ),
                        child: Text(
                          'Main Branch',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color:
                                isDark
                                    ? const Color(0xFFD8B4FE)
                                    : const Color(0xFF9333EA),
                          ),
                        ),
                      ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color:
                            isActive
                                ? (isDark
                                    ? const Color(0xFF052E16)
                                    : const Color(0xFFF0FDF4))
                                : (isDark
                                    ? const Color(0xFF450A0A)
                                    : const Color(0xFFFEF2F2)),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color:
                              isActive
                                  ? (isDark
                                      ? const Color(0xFF14532D)
                                      : const Color(0xFFBBF7D0))
                                  : (isDark
                                      ? const Color(0xFF7F1D1D)
                                      : const Color(0xFFFECACA)),
                        ),
                      ),
                      child: Text(
                        isActive ? 'Active' : 'Inactive',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color:
                              isActive
                                  ? (isDark
                                      ? const Color(0xFF4ADE80)
                                      : const Color(0xFF16A34A))
                                  : (isDark
                                      ? const Color(0xFFFCA5A5)
                                      : const Color(0xFFEF4444)),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            );
          }

          return Row(
            children: [
              CircleAvatar(
                radius: 20,
                backgroundColor:
                    isDark ? const Color(0xFF1E293B) : const Color(0xFFEFF6FF),
                child: const Icon(
                  Icons.store,
                  color: AppColors.orange,
                  size: 20,
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                flex: 3,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      branch['name'],
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                        color: _textColor,
                      ),
                    ),
                    Text(
                      branch['code'] ?? '',
                      style: TextStyle(fontSize: 12, color: _textMuted),
                    ),
                  ],
                ),
              ),
              Expanded(
                flex: 2,
                child: Align(
                  alignment: Alignment.centerLeft,
                  child:
                      isMain
                          ? Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color:
                                  isDark
                                      ? const Color(0xFF2E1065)
                                      : const Color(0xFFFAF5FF),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(
                                color:
                                    isDark
                                        ? const Color(0xFF581C87)
                                        : const Color(0xFFE9D5FF),
                              ),
                            ),
                            child: Text(
                              'Main Branch',
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color:
                                    isDark
                                        ? const Color(0xFFD8B4FE)
                                        : const Color(0xFF9333EA),
                              ),
                            ),
                          )
                          : const SizedBox.shrink(),
                ),
              ),
              Expanded(
                flex: 2,
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color:
                          isActive
                              ? (isDark
                                  ? const Color(0xFF052E16)
                                  : const Color(0xFFF0FDF4))
                              : (isDark
                                  ? const Color(0xFF450A0A)
                                  : const Color(0xFFFEF2F2)),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color:
                            isActive
                                ? (isDark
                                    ? const Color(0xFF14532D)
                                    : const Color(0xFFBBF7D0))
                                : (isDark
                                    ? const Color(0xFF7F1D1D)
                                    : const Color(0xFFFECACA)),
                      ),
                    ),
                    child: Text(
                      isActive ? 'Active' : 'Inactive',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.bold,
                        color:
                            isActive
                                ? (isDark
                                    ? const Color(0xFF4ADE80)
                                    : const Color(0xFF16A34A))
                                : (isDark
                                    ? const Color(0xFFFCA5A5)
                                    : const Color(0xFFEF4444)),
                      ),
                    ),
                  ),
                ),
              ),
              IconButton(
                icon: Icon(Icons.edit, color: _textMuted, size: 20),
                onPressed: () => _showEditBranchModal(branch),
              ),
            ],
          );
        },
      ),
    );
  }
}
