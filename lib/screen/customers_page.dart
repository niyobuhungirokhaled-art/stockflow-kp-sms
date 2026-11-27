import 'package:flutter/material.dart';
import '../main.dart'; // For AppColors
import '../models/business_owner.dart';
import '../models/customer.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/report_bottom_nav_bar.dart';
import 'add_customer_page.dart';
import 'dashboard_page.dart';

class CustomersPage extends StatefulWidget {
  final bool showDesktopSidebar;

  const CustomersPage({super.key, this.showDesktopSidebar = true});

  @override
  State<CustomersPage> createState() => _CustomersPageState();
}

class _CustomersPageState extends State<CustomersPage> {
  final TextEditingController _searchController = TextEditingController();
  List<Customer> _allCustomers = [];
  List<Customer> _filteredCustomers = [];
  bool _isLoading = false;
  bool _isSyncing = false;
  BusinessOwner? _owner;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _loadCustomers();
    _syncCustomersSilently();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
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

  Future<void> _loadCustomers() async {
    setState(() => _isLoading = true);
    try {
      final dbHelper = DatabaseHelper();
      final list = await dbHelper.getCustomers();
      setState(() {
        _allCustomers = list;
        _filterCustomers(_searchController.text);
      });
    } catch (e) {
      debugPrint('Error loading customers: $e');
    } finally {
      setState(() => _isLoading = false);
    }
  }

  void _filterCustomers(String query) {
    if (query.trim().isEmpty) {
      setState(() {
        _filteredCustomers = List.from(_allCustomers);
      });
    } else {
      final q = query.toLowerCase().trim();
      setState(() {
        _filteredCustomers =
            _allCustomers.where((c) {
              final nameMatch = c.name.toLowerCase().contains(q);
              final phoneMatch = c.phone?.toLowerCase().contains(q) ?? false;
              final emailMatch = c.email?.toLowerCase().contains(q) ?? false;
              final addressMatch =
                  c.address?.toLowerCase().contains(q) ?? false;
              return nameMatch || phoneMatch || emailMatch || addressMatch;
            }).toList();
      });
    }
  }

  Future<void> _syncCustomersSilently() async {
    if (_isSyncing) return;
    setState(() => _isSyncing = true);
    try {
      await ProductApiService.uploadUnsyncedCustomers();
      final result = await ProductApiService.fetchCustomersFromBackend();
      if (result.isSuccess && result.data != null) {
        await DatabaseHelper().syncCustomersFromBackend(result.data!);
        await _loadCustomers();
      }
    } catch (e) {
      debugPrint('Sync failed: $e');
    } finally {
      setState(() => _isSyncing = false);
    }
  }

  Future<void> _handleRefresh() async {
    await _syncCustomersSilently();
    await _loadCustomers();
  }

  Future<void> _openAddCustomer() async {
    final bool? added = await Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const AddCustomerPage()),
    );
    if (added == true) {
      _loadCustomers();
    }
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

  Widget _buildRightCustomerOverviewPanel() {
    final totalCustomers = _allCustomers.length;
    final syncedCount = _allCustomers.where((c) => c.isSynced).length;
    final unsyncedCount = totalCustomers - syncedCount;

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
                    color: AppColors.primaryBlue.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: const Icon(
                    Icons.people_outline_rounded,
                    color: AppColors.primaryBlue,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Text(
                  'Customers Overview',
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
                  // KPI Summary Card
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: AppColors.primaryBlue.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(
                        color: AppColors.primaryBlue.withValues(alpha: 0.2),
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'TOTAL CUSTOMERS',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color: AppColors.primaryBlue,
                            letterSpacing: 0.5,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '$totalCustomers',
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.w900,
                            color: AppColors.primaryBlue,
                          ),
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Icon(
                              Icons.cloud_done,
                              size: 14,
                              color: Colors.green.shade600,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              '$syncedCount Synced',
                              style: TextStyle(fontSize: 11, color: _textMuted),
                            ),
                            const SizedBox(width: 12),
                            Icon(
                              Icons.cloud_upload_outlined,
                              size: 14,
                              color: Colors.orange.shade700,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              '$unsyncedCount Unsynced',
                              style: TextStyle(fontSize: 11, color: _textMuted),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),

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
                      onPressed: _openAddCustomer,
                      icon: const Icon(
                        Icons.add,
                        size: 16,
                        color: Colors.white,
                      ),
                      label: const Text(
                        '+ Ongeza Mteja',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primaryBlue,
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
                      onPressed: _isSyncing ? null : _handleRefresh,
                      icon: Icon(Icons.sync, size: 16, color: _textColor),
                      label: Text(
                        _isSyncing ? 'Syncing...' : 'Sync Data',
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

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.of(context).size.width;
    final bool isDesktop = screenWidth >= 800;

    final totalCount = _allCustomers.length;
    final activeCount = _allCustomers.where((c) => c.status == 'active').length;
    final syncedCount = _allCustomers.where((c) => c.isSynced).length;

    final mainContent = Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Center Body Content
        Expanded(
          child: Column(
            children: [
              // Executive KPI Cards on Desktop
              if (isDesktop)
                Padding(
                  padding: const EdgeInsets.all(20.0),
                  child: Row(
                    children: [
                      Expanded(
                        child: _buildKpiCard(
                          title: 'JUMLA YA WATEJA',
                          value: totalCount.toString(),
                          subtitle: 'Registered Customers',
                          icon: Icons.people_outline,
                          color: AppColors.primaryBlue,
                        ),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: _buildKpiCard(
                          title: 'WATEJA HAI / ACTIVE',
                          value: activeCount.toString(),
                          subtitle: '$activeCount active in system',
                          icon: Icons.check_circle_outline,
                          color: const Color(0xFF10B981),
                        ),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: _buildKpiCard(
                          title: 'DATA SYNC STATUS',
                          value: '$syncedCount / $totalCount',
                          subtitle:
                              syncedCount == totalCount
                                  ? 'All synced'
                                  : '${totalCount - syncedCount} pending sync',
                          icon: Icons.cloud_done_outlined,
                          color: const Color(0xFF06B6D4),
                        ),
                      ),
                    ],
                  ),
                ),

              // Search & Info Header
              Padding(
                padding: EdgeInsets.symmetric(
                  horizontal: isDesktop ? 20 : 16,
                  vertical: 12,
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Container(
                        decoration: BoxDecoration(
                          color: _cardColor,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: _dividerColor),
                        ),
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        child: Row(
                          children: [
                            Icon(Icons.search, size: 20, color: _textMuted),
                            const SizedBox(width: 8),
                            Expanded(
                              child: TextField(
                                controller: _searchController,
                                onChanged: _filterCustomers,
                                style: TextStyle(
                                  fontSize: 13,
                                  color: _textColor,
                                ),
                                decoration: InputDecoration(
                                  hintText:
                                      'Tafuta mteja kwa jina, simu, barua pepe, makazi...',
                                  hintStyle: TextStyle(
                                    fontSize: 13,
                                    color: _textMuted.withValues(alpha: 0.6),
                                  ),
                                  border: InputBorder.none,
                                  isDense: true,
                                  contentPadding: const EdgeInsets.symmetric(
                                    vertical: 12,
                                  ),
                                ),
                              ),
                            ),
                            if (_searchController.text.isNotEmpty)
                              GestureDetector(
                                onTap: () {
                                  _searchController.clear();
                                  _filterCustomers('');
                                },
                                child: Icon(
                                  Icons.close,
                                  size: 18,
                                  color: _textMuted,
                                ),
                              ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),

              // Customer Count & Filter Summary
              Padding(
                padding: EdgeInsets.symmetric(
                  horizontal: isDesktop ? 20 : 20,
                  vertical: 4,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'Jumla ya Wateja: ${_filteredCustomers.length}',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: _textMuted,
                      ),
                    ),
                    if (_allCustomers.any((c) => !c.isSynced))
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.orange.withValues(alpha: 0.1),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.cloud_upload_outlined,
                              size: 12,
                              color: Colors.orange,
                            ),
                            const SizedBox(width: 4),
                            Text(
                              'Unsynced',
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: Colors.orange.shade800,
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 8),

              // Main List / Grid / Loader / Empty State
              Expanded(
                child: RefreshIndicator(
                  onRefresh: _handleRefresh,
                  color: AppColors.primaryBlue,
                  child:
                      _isLoading && _allCustomers.isEmpty
                          ? const Center(
                            child: CircularProgressIndicator(
                              color: AppColors.primaryBlue,
                            ),
                          )
                          : _filteredCustomers.isEmpty
                          ? _buildEmptyState()
                          : _buildCustomersTable(isDesktop: isDesktop),
                ),
              ),
            ],
          ),
        ),

        // Right Overview Intelligence Panel on Desktop
        if (isDesktop) _buildRightCustomerOverviewPanel(),
      ],
    );

    if (isDesktop && widget.showDesktopSidebar) {
      return Scaffold(
        backgroundColor: _bgColor,
        body: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            DesktopSidebar(
              currentIndex: -4,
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
                    'Wateja / Customers',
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
                        onPressed: _openAddCustomer,
                        icon: const Icon(
                          Icons.add,
                          size: 16,
                          color: Colors.white,
                        ),
                        label: const Text(
                          '+ Ongeza Mteja',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 13,
                          ),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primaryBlue,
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
                      icon:
                          _isSyncing
                              ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: AppColors.primaryBlue,
                                ),
                              )
                              : Icon(Icons.sync, color: _textColor),
                      onPressed: _isSyncing ? null : _handleRefresh,
                      tooltip: 'Sync Data',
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
        title: Text(
          'Wateja / Customers',
          style: TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.w700,
            color: _textColor,
          ),
        ),
        centerTitle: true,
        backgroundColor: _bgColor,
        elevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back_ios_new, size: 18, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
          IconButton(
            icon:
                _isSyncing
                    ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: AppColors.primaryBlue,
                      ),
                    )
                    : Icon(Icons.sync, color: _textColor),
            onPressed: _isSyncing ? null : _handleRefresh,
          ),
        ],
      ),
      body: mainContent,
      floatingActionButton:
          isDesktop
              ? null
              : FloatingActionButton.extended(
                heroTag: null,
                onPressed: _openAddCustomer,
                backgroundColor: AppColors.primaryBlue,
                elevation: 4,
                icon: const Icon(Icons.add, color: Colors.white),
                label: const Text(
                  'Ongeza Mteja',
                  style: TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.bold,
                    fontSize: 13,
                  ),
                ),
              ),
      bottomNavigationBar:
          isDesktop
              ? null
              : const ReportBottomNavBar(activeIndex: 4, useMainTabs: true),
    );
  }

  Widget _buildEmptyState() {
    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 80, horizontal: 24),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: AppColors.primaryBlue.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(
                Icons.people_outline,
                size: 60,
                color: AppColors.primaryBlue.withValues(alpha: 0.6),
              ),
            ),
            const SizedBox(height: 20),
            Text(
              'Hakuna Wateja Waliopatikana',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.bold,
                color: _textColor,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              _searchController.text.isNotEmpty
                  ? 'Jaribu kutafuta kwa jina lingine au namba tofauti ya simu.'
                  : 'Sajili mteja wako wa kwanza kwa kubofya kitufe cha Ongeza Mteja hapo chini.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 12, color: _textMuted, height: 1.4),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCustomersTable({required bool isDesktop}) {
    final minWidth = isDesktop ? 980.0 : 860.0;

    return SingleChildScrollView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: EdgeInsets.fromLTRB(
        isDesktop ? 20 : 16,
        8,
        isDesktop ? 20 : 16,
        24,
      ),
      child: Container(
        width: double.infinity,
        decoration: BoxDecoration(
          color: _cardColor,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: _dividerColor),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.02),
              blurRadius: 10,
              offset: const Offset(0, 4),
            ),
          ],
        ),
        clipBehavior: Clip.antiAlias,
        child: SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: ConstrainedBox(
            constraints: BoxConstraints(minWidth: minWidth),
            child: DataTable(
              headingRowHeight: 46,
              dataRowMinHeight: 58,
              dataRowMaxHeight: 66,
              horizontalMargin: 16,
              columnSpacing: 18,
              dividerThickness: 0.6,
              headingRowColor: WidgetStatePropertyAll(
                ThemeHelper.isDark(context)
                    ? const Color(0xFF111827)
                    : const Color(0xFFF8FAFC),
              ),
              columns: const [
                DataColumn(label: Text('#')),
                DataColumn(label: Text('Customer')),
                DataColumn(label: Text('Phone')),
                DataColumn(label: Text('Email')),
                DataColumn(label: Text('Address')),
                DataColumn(label: Text('Status')),
                DataColumn(label: Text('Sync')),
                DataColumn(label: Text('Actions')),
              ],
              rows:
                  _filteredCustomers.asMap().entries.map((entry) {
                    final index = entry.key;
                    final customer = entry.value;
                    final isActive = customer.status == 'active';

                    return DataRow(
                      cells: [
                        DataCell(
                          Text(
                            '${index + 1}',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: _textMuted,
                            ),
                          ),
                        ),
                        DataCell(_buildCustomerIdentity(customer)),
                        DataCell(_buildPlainCell(customer.phone ?? 'No phone')),
                        DataCell(_buildPlainCell(customer.email ?? '-')),
                        DataCell(_buildPlainCell(customer.address ?? '-')),
                        DataCell(
                          _buildStatusPill(
                            isActive ? 'Hai / Active' : 'Sio Hai',
                            isActive
                                ? const Color(0xFF0369A1)
                                : Colors.grey.shade700,
                            isActive
                                ? const Color(0xFFE0F2FE)
                                : Colors.grey.shade100,
                            isActive
                                ? const Color(0xFFBAE6FD)
                                : Colors.grey.shade300,
                          ),
                        ),
                        DataCell(
                          Icon(
                            customer.isSynced
                                ? Icons.cloud_done
                                : Icons.cloud_off,
                            size: 18,
                            color:
                                customer.isSynced
                                    ? const Color(0xFF10B981)
                                    : Colors.orange,
                          ),
                        ),
                        DataCell(
                          IconButton(
                            tooltip: 'Edit Customer',
                            icon: const Icon(
                              Icons.edit_outlined,
                              size: 18,
                              color: AppColors.primaryBlue,
                            ),
                            onPressed: () => _openEditCustomer(customer),
                          ),
                        ),
                      ],
                    );
                  }).toList(),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildCustomerIdentity(Customer customer) {
    final initials =
        customer.name.isNotEmpty
            ? customer.name
                .trim()
                .split(' ')
                .where((part) => part.isNotEmpty)
                .map((part) => part[0])
                .take(2)
                .join()
                .toUpperCase()
            : 'C';

    return Row(
      children: [
        Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            color: AppColors.primaryBlue.withValues(alpha: 0.12),
            shape: BoxShape.circle,
          ),
          child: Center(
            child: Text(
              initials,
              style: const TextStyle(
                color: AppColors.primaryBlue,
                fontSize: 12,
                fontWeight: FontWeight.w800,
              ),
            ),
          ),
        ),
        const SizedBox(width: 10),
        SizedBox(
          width: 180,
          child: Text(
            customer.name,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 13,
              color: _textColor,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildPlainCell(String value) {
    return SizedBox(
      width: 140,
      child: Text(
        value,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: TextStyle(
          fontSize: 12,
          color: value == '-' ? _textMuted : _textColor,
          fontWeight: FontWeight.w500,
        ),
      ),
    );
  }

  Widget _buildStatusPill(
    String label,
    Color textColor,
    Color backgroundColor,
    Color borderColor,
  ) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: borderColor),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: textColor,
          fontSize: 10,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  Future<void> _openEditCustomer(Customer customer) async {
    final bool? updated = await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => AddCustomerPage(customerToEdit: customer),
      ),
    );
    if (updated == true) {
      _loadCustomers();
    }
  }
}
