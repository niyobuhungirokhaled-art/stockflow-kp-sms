import 'package:flutter/material.dart';
import '../main.dart'; // For AppColors
import '../models/business_owner.dart';
import '../models/supplier.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/report_bottom_nav_bar.dart';
import 'add_supplier_page.dart';
import 'dashboard_page.dart';

class SuppliersPage extends StatefulWidget {
  final bool showDesktopSidebar;

  const SuppliersPage({super.key, this.showDesktopSidebar = true});

  @override
  State<SuppliersPage> createState() => _SuppliersPageState();
}

class _SuppliersPageState extends State<SuppliersPage> {
  final TextEditingController _searchController = TextEditingController();
  List<Supplier> _allSuppliers = [];
  List<Supplier> _filteredSuppliers = [];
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
    _loadSuppliers();
    _syncSuppliersSilently();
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

  Future<void> _loadSuppliers() async {
    setState(() => _isLoading = true);
    try {
      final dbHelper = DatabaseHelper();
      final list = await dbHelper.getSuppliers();
      setState(() {
        _allSuppliers = list;
        _filterSuppliers(_searchController.text);
      });
    } catch (e) {
      debugPrint('Error loading suppliers: $e');
    } finally {
      setState(() => _isLoading = false);
    }
  }

  void _filterSuppliers(String query) {
    if (query.trim().isEmpty) {
      setState(() {
        _filteredSuppliers = List.from(_allSuppliers);
      });
    } else {
      final q = query.toLowerCase().trim();
      setState(() {
        _filteredSuppliers =
            _allSuppliers.where((s) {
              final nameMatch = s.name.toLowerCase().contains(q);
              final phoneMatch = s.phone?.toLowerCase().contains(q) ?? false;
              final emailMatch = s.email?.toLowerCase().contains(q) ?? false;
              final addressMatch =
                  s.address?.toLowerCase().contains(q) ?? false;
              return nameMatch || phoneMatch || emailMatch || addressMatch;
            }).toList();
      });
    }
  }

  Future<void> _syncSuppliersSilently() async {
    if (_isSyncing) return;
    setState(() => _isSyncing = true);
    try {
      await ProductApiService.uploadUnsyncedSuppliers();
      final result = await ProductApiService.fetchSuppliersFromBackend();
      if (result.isSuccess && result.data != null) {
        final dynamic data = result.data!['data'];
        List<dynamic> supplierList = [];
        if (data is List) {
          supplierList = data;
        } else if (data is Map && data['data'] is List) {
          supplierList = data['data'];
        }
        await DatabaseHelper().syncSuppliersFromBackend(supplierList);
        await _loadSuppliers();
      }
    } catch (e) {
      debugPrint('Sync failed: $e');
    } finally {
      setState(() => _isSyncing = false);
    }
  }

  Future<void> _handleRefresh() async {
    await _syncSuppliersSilently();
    await _loadSuppliers();
  }

  Future<void> _openAddSupplier() async {
    final bool? added = await Navigator.push(
      context,
      MaterialPageRoute(builder: (context) => const AddSupplierPage()),
    );
    if (added == true) {
      _loadSuppliers();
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

  Widget _buildRightSupplierOverviewPanel() {
    final totalSuppliers = _allSuppliers.length;
    final syncedCount = _allSuppliers.where((s) => s.isSynced).length;
    final unsyncedCount = totalSuppliers - syncedCount;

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
                    Icons.local_shipping_outlined,
                    color: AppColors.primaryBlue,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Text(
                  'Suppliers Overview',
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
                          'TOTAL SUPPLIERS',
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color: AppColors.primaryBlue,
                            letterSpacing: 0.5,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          '$totalSuppliers',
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
                      onPressed: _openAddSupplier,
                      icon: const Icon(
                        Icons.add,
                        size: 16,
                        color: Colors.white,
                      ),
                      label: const Text(
                        '+ Ongeza Msambazaji',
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
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final screenWidth = MediaQuery.of(context).size.width;
    final bool isDesktop = screenWidth >= 800;

    final totalCount = _allSuppliers.length;
    final activeCount = _allSuppliers.where((s) => s.status == 'active').length;
    final syncedCount = _allSuppliers.where((s) => s.isSynced).length;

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
                          title: 'WASAMBAZAJI WOTE',
                          value: totalCount.toString(),
                          subtitle: 'Registered Suppliers',
                          icon: Icons.local_shipping_outlined,
                          color: const Color(0xFF06B6D4),
                        ),
                      ),
                      const SizedBox(width: 16),
                      Expanded(
                        child: _buildKpiCard(
                          title: 'WASAMBAZAJI HAI / ACTIVE',
                          value: activeCount.toString(),
                          subtitle: '$activeCount active partners',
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
                          color: const Color(0xFF8B5CF6),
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
                                onChanged: _filterSuppliers,
                                style: TextStyle(
                                  fontSize: 13,
                                  color: _textColor,
                                ),
                                decoration: InputDecoration(
                                  hintText:
                                      'Tafuta msambazaji kwa jina, simu, barua pepe, anwani...',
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
                                  _filterSuppliers('');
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

              // Count & Filter Summary
              Padding(
                padding: EdgeInsets.symmetric(
                  horizontal: isDesktop ? 20 : 20,
                  vertical: 4,
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      'Jumla ya Wasambazaji: ${_filteredSuppliers.length}',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: _textMuted,
                      ),
                    ),
                    if (_allSuppliers.any((s) => !s.isSynced))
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
                      _isLoading && _allSuppliers.isEmpty
                          ? const Center(
                            child: CircularProgressIndicator(
                              color: AppColors.primaryBlue,
                            ),
                          )
                          : _filteredSuppliers.isEmpty
                          ? _buildEmptyState()
                          : isDesktop
                          ? _buildSuppliersTable()
                          : ListView.builder(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 8,
                            ),
                            itemCount: _filteredSuppliers.length,
                            itemBuilder: (context, index) {
                              final supplier = _filteredSuppliers[index];
                              return _buildSupplierCard(supplier, isDark);
                            },
                          ),
                ),
              ),
            ],
          ),
        ),

        // Right Overview Intelligence Panel on Desktop
        if (isDesktop) _buildRightSupplierOverviewPanel(),
      ],
    );

    if (isDesktop && widget.showDesktopSidebar) {
      return Scaffold(
        backgroundColor: _bgColor,
        body: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            DesktopSidebar(
              currentIndex: -5,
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
                    'Wasambazaji / Suppliers',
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
                        onPressed: _openAddSupplier,
                        icon: const Icon(
                          Icons.add,
                          size: 16,
                          color: Colors.white,
                        ),
                        label: const Text(
                          '+ Ongeza Msambazaji',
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
          'Wasambazaji / Suppliers',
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
                onPressed: _openAddSupplier,
                backgroundColor: AppColors.primaryBlue,
                elevation: 4,
                icon: const Icon(Icons.add, color: Colors.white),
                label: const Text(
                  'Ongeza Msambazaji',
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
                Icons.local_shipping_outlined,
                size: 60,
                color: AppColors.primaryBlue.withValues(alpha: 0.6),
              ),
            ),
            const SizedBox(height: 20),
            Text(
              'Hakuna Wasambazaji Waliopatikana',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.bold,
                color: _textColor,
              ),
            ),
            const SizedBox(height: 8),
            Text(
              _searchController.text.isNotEmpty
                  ? 'Jaribu kutafuta kwa jina lingine au namba tofauti.'
                  : 'Sajili msambazaji wako wa kwanza kwa kubofya kitufe cha Ongeza hapo chini.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 12, color: _textMuted, height: 1.4),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _editSupplier(Supplier supplier) async {
    final bool? updated = await Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => AddSupplierPage(supplierToEdit: supplier),
      ),
    );
    if (updated == true) {
      _loadSuppliers();
    }
  }

  Widget _buildSuppliersTable() {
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
            _buildSupplierTableHeader(),
            ...List.generate(_filteredSuppliers.length, (index) {
              final supplier = _filteredSuppliers[index];
              return _buildSupplierTableRow(
                supplier,
                showDivider: index != _filteredSuppliers.length - 1,
              );
            }),
          ],
        ),
      ),
    );
  }

  Widget _buildSupplierTableHeader() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(14)),
        border: Border(bottom: BorderSide(color: _dividerColor)),
      ),
      child: Row(
        children: [
          _buildTableHeaderCell('Supplier', flex: 3),
          _buildTableHeaderCell('Phone', flex: 2),
          _buildTableHeaderCell('Email', flex: 3),
          _buildTableHeaderCell('Address', flex: 3),
          _buildTableHeaderCell('Status', flex: 2),
          _buildTableHeaderCell('Sync', flex: 2),
          _buildTableHeaderCell('Actions', flex: 1, alignEnd: true),
        ],
      ),
    );
  }

  Widget _buildSupplierTableRow(
    Supplier supplier, {
    required bool showDivider,
  }) {
    final initials =
        supplier.name.isNotEmpty
            ? supplier.name
                .trim()
                .split(' ')
                .where((part) => part.isNotEmpty)
                .map((part) => part[0])
                .take(2)
                .join()
                .toUpperCase()
            : 'S';
    final isActive = supplier.status == 'active';

    return InkWell(
      onTap: () => _editSupplier(supplier),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          border:
              showDivider
                  ? Border(bottom: BorderSide(color: _dividerColor))
                  : null,
        ),
        child: Row(
          children: [
            Expanded(
              flex: 3,
              child: Row(
                children: [
                  Container(
                    width: 34,
                    height: 34,
                    decoration: BoxDecoration(
                      color:
                          isActive
                              ? AppColors.primaryBlue
                              : Colors.grey.shade500,
                      shape: BoxShape.circle,
                    ),
                    child: Center(
                      child: Text(
                        initials,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 12,
                          fontWeight: FontWeight.w900,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          supplier.name,
                          style: TextStyle(
                            color: _textColor,
                            fontSize: 13,
                            fontWeight: FontWeight.w800,
                          ),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'ID: ${supplier.id ?? supplier.localId ?? '-'}',
                          style: TextStyle(color: _textMuted, fontSize: 10),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            _buildTableValueCell(supplier.phone ?? '-', flex: 2),
            _buildTableValueCell(supplier.email ?? '-', flex: 3),
            _buildTableValueCell(supplier.address ?? '-', flex: 3),
            Expanded(
              flex: 2,
              child: Align(
                alignment: Alignment.centerLeft,
                child: _buildSupplierStatusBadge(isActive),
              ),
            ),
            Expanded(
              flex: 2,
              child: Align(
                alignment: Alignment.centerLeft,
                child: _buildSupplierSyncBadge(supplier.isSynced),
              ),
            ),
            Expanded(
              flex: 1,
              child: Align(
                alignment: Alignment.centerRight,
                child: IconButton(
                  tooltip: 'Edit Supplier',
                  onPressed: () => _editSupplier(supplier),
                  icon: const Icon(Icons.edit_outlined, size: 18),
                  color: AppColors.primaryBlue,
                  constraints: const BoxConstraints(
                    minWidth: 36,
                    minHeight: 36,
                  ),
                ),
              ),
            ),
          ],
        ),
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

  Widget _buildTableValueCell(String value, {required int flex}) {
    return Expanded(
      flex: flex,
      child: Text(
        value,
        style: TextStyle(
          color: value == '-' ? _textMuted : _textColor,
          fontSize: 12,
          fontWeight: FontWeight.w600,
        ),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
      ),
    );
  }

  Widget _buildSupplierStatusBadge(bool isActive) {
    final color = isActive ? const Color(0xFF10B981) : Colors.grey;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.18)),
      ),
      child: Text(
        isActive ? 'Active' : 'Inactive',
        style: TextStyle(
          color: color,
          fontSize: 10,
          fontWeight: FontWeight.w900,
        ),
      ),
    );
  }

  Widget _buildSupplierSyncBadge(bool isSynced) {
    final color = isSynced ? const Color(0xFF10B981) : Colors.orange.shade700;
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(
          isSynced ? Icons.cloud_done : Icons.cloud_upload_outlined,
          size: 15,
          color: color,
        ),
        const SizedBox(width: 5),
        Text(
          isSynced ? 'Synced' : 'Pending',
          style: TextStyle(
            color: color,
            fontSize: 11,
            fontWeight: FontWeight.w800,
          ),
        ),
      ],
    );
  }

  Widget _buildSupplierCard(Supplier supplier, bool isDark) {
    final initials =
        supplier.name.isNotEmpty
            ? supplier.name
                .trim()
                .split(' ')
                .map((e) => e[0])
                .take(2)
                .join()
                .toUpperCase()
            : 'S';

    final isActive = supplier.status == 'active';

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.2 : 0.02),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(16),
        child: Theme(
          data: Theme.of(context).copyWith(dividerColor: Colors.transparent),
          child: ExpansionTile(
            leading: Container(
              width: 44,
              height: 44,
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors:
                      isActive
                          ? [AppColors.primaryBlue, const Color(0xFF60A5FA)]
                          : [Colors.grey.shade400, Colors.grey.shade500],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                shape: BoxShape.circle,
              ),
              child: Center(
                child: Text(
                  initials,
                  style: const TextStyle(
                    color: Colors.white,
                    fontWeight: FontWeight.w800,
                    fontSize: 14,
                  ),
                ),
              ),
            ),
            title: Row(
              children: [
                Expanded(
                  child: Text(
                    supplier.name,
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: _textColor,
                    ),
                  ),
                ),
                // Sync badge
                Icon(
                  supplier.isSynced ? Icons.cloud_done : Icons.cloud_off,
                  size: 16,
                  color:
                      supplier.isSynced
                          ? const Color(0xFF10B981)
                          : Colors.orange,
                ),
              ],
            ),
            subtitle: Text(
              supplier.phone ?? 'Namba haipo / No phone',
              style: TextStyle(fontSize: 12, color: _textMuted),
            ),
            trailing: Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color:
                    isActive ? const Color(0xFFE0F2FE) : Colors.grey.shade100,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(
                  color:
                      isActive ? const Color(0xFFBAE6FD) : Colors.grey.shade300,
                ),
              ),
              child: Text(
                isActive ? 'Hai / Active' : 'Sio Hai',
                style: TextStyle(
                  fontSize: 10,
                  fontWeight: FontWeight.bold,
                  color:
                      isActive ? const Color(0xFF0369A1) : Colors.grey.shade600,
                ),
              ),
            ),
            children: [
              Padding(
                padding: const EdgeInsets.only(
                  left: 20,
                  right: 20,
                  bottom: 16,
                  top: 4,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Divider(color: _dividerColor),
                    const SizedBox(height: 8),
                    if (supplier.email != null) ...[
                      _buildDetailRow(
                        Icons.mail_outline,
                        'Barua Pepe / Email',
                        supplier.email!,
                      ),
                      const SizedBox(height: 8),
                    ],
                    if (supplier.address != null) ...[
                      _buildDetailRow(
                        Icons.location_on_outlined,
                        'Makazi / Address',
                        supplier.address!,
                      ),
                      const SizedBox(height: 8),
                    ],
                    Row(
                      mainAxisAlignment: MainAxisAlignment.end,
                      children: [
                        TextButton.icon(
                          onPressed: () => _editSupplier(supplier),
                          icon: const Icon(
                            Icons.edit,
                            size: 16,
                            color: AppColors.primaryBlue,
                          ),
                          label: const Text(
                            'Edit Supplier',
                            style: TextStyle(
                              fontSize: 12,
                              color: AppColors.primaryBlue,
                              fontWeight: FontWeight.bold,
                            ),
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

  Widget _buildDetailRow(IconData icon, String label, String value) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 16, color: _textMuted),
        const SizedBox(width: 8),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: TextStyle(
                  fontSize: 10,
                  color: _textMuted,
                  fontWeight: FontWeight.w500,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: TextStyle(
                  fontSize: 12,
                  color: _textColor,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
