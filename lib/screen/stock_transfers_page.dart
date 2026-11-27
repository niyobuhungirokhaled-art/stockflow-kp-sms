import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/product_api_service.dart';
import '../services/database_helper.dart';
import '../models/business_owner.dart';
import '../utils/theme_helper.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/report_bottom_nav_bar.dart';
import 'dashboard_page.dart';

class StockTransfersPage extends StatefulWidget {
  final bool showDesktopSidebar;
  final int? initialIndex;

  const StockTransfersPage({
    super.key,
    this.showDesktopSidebar = true,
    this.initialIndex,
  });

  @override
  State<StockTransfersPage> createState() => _StockTransfersPageState();
}

class _StockTransfersPageState extends State<StockTransfersPage> {
  bool _isLoading = true;
  String? _errorMessage;
  List<dynamic> _transfers = [];
  Map<String, dynamic> _stats = {};
  BusinessOwner? _owner;
  
  String _selectedStatus = 'all';
  int? _selectedFromBranchId;
  int? _selectedToBranchId;
  String _searchQuery = '';
  int _currentPage = 1;

  final currencyFormat = NumberFormat.currency(symbol: 'TZS ', decimalDigits: 0);

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _fetchTransfers();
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
        pageBuilder: (context, anim1, anim2) => DashboardPage(initialIndex: index),
        transitionDuration: Duration.zero,
      ),
    );
  }

  Future<void> _fetchTransfers({bool isSilent = false}) async {
    if (!isSilent) {
      setState(() {
        _isLoading = true;
        _errorMessage = null;
      });
    }

    final result = await ProductApiService.fetchStockTransfers(
      status: _selectedStatus,
      fromBranchId: _selectedFromBranchId,
      toBranchId: _selectedToBranchId,
      search: _searchQuery,
      page: _currentPage,
    );

    if (mounted) {
      if (result.isSuccess && result.data != null) {
        setState(() {
          _transfers = result.data!['transfers'] ?? [];
          _stats = result.data!['stats'] ?? {};
          _isLoading = false;
          _errorMessage = null;
        });
      } else {
        setState(() {
          _isLoading = false;
          _errorMessage = result.message ?? 'Failed to load stock transfers';
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.of(context).size.width;
    final bool isDesktop = screenWidth >= 800;

    final totalTransfers = _stats['total_transfers'] ?? _transfers.length;
    final pendingCount = _stats['pending_count'] ?? 0;
    final completedCount = _stats['completed_count'] ?? 0;
    final totalSentQty = _stats['total_sent_quantity'] ?? 0;

    final mainContent = Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Main Body Content
        Expanded(
          child: Column(
            children: [
              // Filter Tabs Bar
              Container(
                color: ThemeHelper.cardColor(context),
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                child: Row(
                  children: [
                    Expanded(
                      child: SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(
                          children: [
                            _buildStatusTab('all', 'All Transfers'),
                            _buildStatusTab('in_transit', 'In Transit ($pendingCount)'),
                            _buildStatusTab('completed', 'Completed ($completedCount)'),
                            _buildStatusTab('cancelled', 'Cancelled'),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const Divider(height: 1),

              Expanded(
                child: _isLoading
                    ? const Center(child: CircularProgressIndicator())
                    : _errorMessage != null
                        ? _buildErrorView()
                        : RefreshIndicator(
                            onRefresh: () => _fetchTransfers(isSilent: true),
                            child: SingleChildScrollView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              padding: EdgeInsets.all(isDesktop ? 20 : 12),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  // KPI Cards
                                  _buildKpiRow(totalTransfers, pendingCount, completedCount, totalSentQty),
                                  const SizedBox(height: 16),

                                  Text(
                                    'TRANSFERS LIST',
                                    style: TextStyle(
                                      fontSize: 11,
                                      fontWeight: FontWeight.w800,
                                      color: ThemeHelper.textMuted(context),
                                      letterSpacing: 1.0,
                                    ),
                                  ),
                                  const SizedBox(height: 8),

                                  if (_transfers.isEmpty)
                                    _buildEmptyState()
                                  else
                                    ..._transfers.map((t) => _buildTransferCard(t)),
                                ],
                              ),
                            ),
                          ),
              ),
            ],
          ),
        ),

        // Right Transfer Overview Intelligence Panel
        if (isDesktop) _buildRightTransferOverviewPanel(),
      ],
    );

    if (isDesktop && widget.showDesktopSidebar) {
      return Scaffold(
        backgroundColor: ThemeHelper.bgColor(context),
        body: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            DesktopSidebar(
              currentIndex: -10,
              onTabSelected: _handleSidebarTabSelected,
              ownerName: _owner?.name ?? 'Business Owner',
              businessType: _owner?.businessType ?? 'Retail',
              hasPermission: _hasPermission,
            ),
            Expanded(
              child: Scaffold(
                backgroundColor: ThemeHelper.bgColor(context),
                appBar: AppBar(
                  title: Text(
                    'Stock Transfers',
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontWeight: FontWeight.bold,
                      fontSize: 18,
                    ),
                  ),
                  backgroundColor: ThemeHelper.cardColor(context),
                  elevation: 0.5,
                  automaticallyImplyLeading: false,
                  actions: [
                    Padding(
                      padding: const EdgeInsets.only(right: 12),
                      child: ElevatedButton.icon(
                        onPressed: _openCreateTransferSheet,
                        icon: const Icon(Icons.add_rounded, size: 16, color: Colors.white),
                        label: const Text(
                          '+ New Transfer',
                          style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Theme.of(context).primaryColor,
                          elevation: 0,
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                        ),
                      ),
                    ),
                    IconButton(
                      icon: Icon(Icons.refresh_rounded, color: ThemeHelper.textColor(context)),
                      onPressed: () => _fetchTransfers(),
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
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        title: Text(
          'Stock Transfers',
          style: TextStyle(
            color: ThemeHelper.textColor(context),
            fontWeight: FontWeight.bold,
            fontSize: 18,
          ),
        ),
        backgroundColor: ThemeHelper.cardColor(context),
        elevation: 0.5,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: ThemeHelper.textColor(context)),
          onPressed: () => Navigator.pop(context),
        ),
        actions: [
          if (isDesktop)
            Padding(
              padding: const EdgeInsets.only(right: 12),
              child: ElevatedButton.icon(
                onPressed: _openCreateTransferSheet,
                icon: const Icon(Icons.add_rounded, size: 16, color: Colors.white),
                label: const Text(
                  '+ New Transfer',
                  style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 13),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: Theme.of(context).primaryColor,
                  elevation: 0,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                ),
              ),
            ),
          IconButton(
            icon: Icon(Icons.refresh_rounded, color: ThemeHelper.textColor(context)),
            onPressed: () => _fetchTransfers(),
            tooltip: 'Refresh',
          ),
        ],
      ),
      floatingActionButton: isDesktop
          ? null
          : FloatingActionButton.extended(
              onPressed: _openCreateTransferSheet,
              backgroundColor: Theme.of(context).primaryColor,
              icon: const Icon(Icons.add_rounded, color: Colors.white),
              label: const Text('New Transfer', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
            ),
      body: mainContent,
      bottomNavigationBar:
          isDesktop
              ? null
              : const ReportBottomNavBar(activeIndex: 2, useMainTabs: true),
    );
  }

  Widget _buildRightTransferOverviewPanel() {
    final totalTransfers = _stats['total_transfers'] ?? _transfers.length;
    final pendingCount = _stats['pending_count'] ?? 0;
    final completedCount = _stats['completed_count'] ?? 0;
    final cancelledCount = _stats['cancelled_count'] ?? 0;
    final totalSentQty = _stats['total_sent_quantity'] ?? 0;

    final double completionRate = totalTransfers > 0 ? (completedCount / totalTransfers) : 1.0;

    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return Container(
      width: 320,
      decoration: BoxDecoration(
        color: cardColor,
        border: Border(
          left: BorderSide(
            color: dividerColor.withValues(alpha: 0.25),
            width: 1,
          ),
        ),
      ),
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: const Color(0xFF3B82F6).withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Icon(
                    Icons.sync_alt_rounded,
                    color: Color(0xFF3B82F6),
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Text(
                  'Transfers Overview',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: textColor,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),

            // Health Status Box
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: ThemeHelper.bgColor(context),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: dividerColor.withValues(alpha: 0.2)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'TRANSFER HEALTH',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          color: textMuted,
                          letterSpacing: 0.8,
                        ),
                      ),
                      Text(
                        '${(completionRate * 100).round()}% Completed',
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF10B981),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(4),
                    child: LinearProgressIndicator(
                      value: completionRate,
                      minHeight: 6,
                      backgroundColor: dividerColor.withValues(alpha: 0.3),
                      valueColor: const AlwaysStoppedAnimation<Color>(Color(0xFF10B981)),
                    ),
                  ),
                  const SizedBox(height: 14),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      _buildMiniBadge(Icons.local_shipping_outlined, 'In Transit', '$pendingCount', const Color(0xFFF59E0B)),
                      _buildMiniBadge(Icons.check_circle_outline, 'Completed', '$completedCount', const Color(0xFF10B981)),
                      _buildMiniBadge(Icons.cancel_outlined, 'Cancelled', '$cancelledCount', const Color(0xFFEF4444)),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Total Units Moved Card
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    const Color(0xFF10B981).withValues(alpha: 0.12),
                    const Color(0xFF3B82F6).withValues(alpha: 0.05),
                  ],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFF10B981).withValues(alpha: 0.25)),
              ),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: const Color(0xFF10B981).withValues(alpha: 0.15),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.inventory_2_outlined,
                      color: Color(0xFF10B981),
                      size: 20,
                    ),
                  ),
                  const SizedBox(width: 14),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'TOTAL UNITS MOVED',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          color: textMuted,
                          letterSpacing: 0.8,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${(double.tryParse(totalSentQty.toString()) ?? 0).toStringAsFixed(0)} pcs',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w900,
                          color: textColor,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 24),

            // Quick Actions Section
            Text(
              'QUICK ACTIONS',
              style: TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w800,
                color: textMuted,
                letterSpacing: 0.8,
              ),
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              height: 42,
              child: ElevatedButton.icon(
                onPressed: _openCreateTransferSheet,
                icon: const Icon(Icons.add_rounded, size: 18, color: Colors.white),
                label: const Text(
                  '+ New Transfer',
                  style: TextStyle(
                    fontWeight: FontWeight.bold,
                    fontSize: 13,
                    color: Colors.white,
                  ),
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: Theme.of(context).primaryColor,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                  elevation: 0,
                ),
              ),
            ),
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              height: 40,
              child: OutlinedButton.icon(
                onPressed: () => _fetchTransfers(),
                icon: Icon(Icons.refresh_rounded, size: 16, color: textColor),
                label: Text(
                  'Refresh Data',
                  style: TextStyle(
                    fontWeight: FontWeight.w600,
                    fontSize: 12,
                    color: textColor,
                  ),
                ),
                style: OutlinedButton.styleFrom(
                  side: BorderSide(color: dividerColor.withValues(alpha: 0.4)),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
              ),
            ),
            const SizedBox(height: 28),

            // Recent Transfer Activity Stream
            Text(
              'RECENT TRANSFERS',
              style: TextStyle(
                fontSize: 10,
                fontWeight: FontWeight.w800,
                color: textMuted,
                letterSpacing: 0.8,
              ),
            ),
            const SizedBox(height: 12),
            if (_transfers.isEmpty)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 12),
                child: Text(
                  'No recent transfers logged.',
                  style: TextStyle(fontSize: 12, color: textMuted, fontStyle: FontStyle.italic),
                ),
              )
            else
              ..._transfers.take(5).map((t) => _buildRecentTransferActivityItem(t)),
          ],
        ),
      ),
    );
  }

  Widget _buildMiniBadge(IconData icon, String label, String value, Color color) {
    return Column(
      children: [
        Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 12, color: color),
            const SizedBox(width: 4),
            Text(
              value,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.bold,
                color: ThemeHelper.textColor(context),
              ),
            ),
          ],
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: TextStyle(
            fontSize: 9,
            color: ThemeHelper.textMuted(context),
            fontWeight: FontWeight.w500,
          ),
        ),
      ],
    );
  }

  Widget _buildRecentTransferActivityItem(Map<String, dynamic> transfer) {
    final status = transfer['status']?.toString() ?? 'pending';
    final transferNumber = transfer['transfer_number']?.toString() ?? '';
    final fromBranch = transfer['from_branch']?['name']?.toString() ?? 'Origin';
    final toBranch = transfer['to_branch']?['name']?.toString() ?? 'Destination';
    final totalItems = transfer['total_items'] ?? 0;

    Color statusColor;
    if (status == 'completed') {
      statusColor = const Color(0xFF10B981);
    } else if (status == 'cancelled') {
      statusColor = const Color(0xFFEF4444);
    } else {
      statusColor = const Color(0xFFF59E0B);
    }

    return InkWell(
      onTap: () => _openTransferDetailsSheet(transfer),
      borderRadius: BorderRadius.circular(10),
      child: Container(
        margin: const EdgeInsets.only(bottom: 8),
        padding: const EdgeInsets.all(10),
        decoration: BoxDecoration(
          color: ThemeHelper.bgColor(context),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: ThemeHelper.dividerColor(context).withValues(alpha: 0.3)),
        ),
        child: Row(
          children: [
            Container(
              width: 8,
              height: 36,
              decoration: BoxDecoration(
                color: statusColor,
                borderRadius: BorderRadius.circular(4),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    transferNumber,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '$fromBranch ➔ $toBranch',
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
            const SizedBox(width: 8),
            Text(
              '$totalItems items',
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: ThemeHelper.textMuted(context),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStatusTab(String statusKey, String label) {
    final isSelected = _selectedStatus == statusKey;
    return InkWell(
      onTap: () {
        setState(() {
          _selectedStatus = statusKey;
        });
        _fetchTransfers();
      },
      borderRadius: BorderRadius.circular(20),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        margin: const EdgeInsets.only(right: 6),
        decoration: BoxDecoration(
          color: isSelected ? Theme.of(context).primaryColor : ThemeHelper.bgColor(context),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: isSelected ? Theme.of(context).primaryColor : ThemeHelper.dividerColor(context),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: isSelected ? Colors.white : ThemeHelper.textColor(context),
          ),
        ),
      ),
    );
  }

  Widget _buildKpiRow(int total, int pending, int completed, dynamic totalQty) {
    return Row(
      children: [
        Expanded(
          child: _buildMiniStatCard(
            'In Transit',
            '$pending',
            Icons.local_shipping_outlined,
            const Color(0xFFF59E0B),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _buildMiniStatCard(
            'Completed',
            '$completed',
            Icons.check_circle_outline,
            const Color(0xFF10B981),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _buildMiniStatCard(
            'Units Moved',
            '${(double.tryParse(totalQty.toString()) ?? 0).toStringAsFixed(0)}',
            Icons.inventory_2_outlined,
            const Color(0xFF3B82F6),
          ),
        ),
      ],
    );
  }

  Widget _buildMiniStatCard(String label, String value, IconData icon, Color color) {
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
                label,
                style: TextStyle(fontSize: 10, color: ThemeHelper.textMuted(context), fontWeight: FontWeight.bold),
              ),
              Icon(icon, size: 16, color: color),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            value,
            style: TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: ThemeHelper.textColor(context)),
          ),
        ],
      ),
    );
  }

  Widget _buildTransferCard(Map<String, dynamic> transfer) {
    final status = transfer['status']?.toString() ?? 'pending';
    final transferNumber = transfer['transfer_number']?.toString() ?? '';
    final fromBranch = transfer['from_branch']?['name']?.toString() ?? 'Origin';
    final toBranch = transfer['to_branch']?['name']?.toString() ?? 'Destination';
    final totalItems = transfer['total_items'] ?? 0;
    final totalQty = double.tryParse(transfer['total_sent_quantity']?.toString() ?? '0') ?? 0.0;
    final dispatchedAt = transfer['dispatched_at'] != null
        ? DateFormat('dd MMM yyyy, HH:mm').format(DateTime.parse(transfer['dispatched_at']))
        : 'Pending';

    Color statusColor;
    String statusText;
    if (status == 'completed') {
      statusColor = const Color(0xFF10B981);
      statusText = 'COMPLETED';
    } else if (status == 'cancelled') {
      statusColor = const Color(0xFFEF4444);
      statusText = 'CANCELLED';
    } else {
      statusColor = const Color(0xFFF59E0B);
      statusText = 'IN TRANSIT';
    }

    return Card(
      color: ThemeHelper.cardColor(context),
      margin: const EdgeInsets.only(bottom: 10),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: ThemeHelper.dividerColor(context)),
      ),
      elevation: 0,
      child: InkWell(
        onTap: () => _openTransferDetailsSheet(transfer),
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    transferNumber,
                    style: TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: statusColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(6),
                      border: Border.all(color: statusColor.withValues(alpha: 0.3)),
                    ),
                    child: Text(
                      statusText,
                      style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: statusColor),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('FROM', style: TextStyle(fontSize: 9, color: ThemeHelper.textMuted(context), fontWeight: FontWeight.bold)),
                        Text(fromBranch, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: ThemeHelper.textColor(context))),
                      ],
                    ),
                  ),
                  const Icon(Icons.arrow_forward_rounded, size: 16, color: Color(0xFF64748B)),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('TO', style: TextStyle(fontSize: 9, color: ThemeHelper.textMuted(context), fontWeight: FontWeight.bold)),
                        Text(toBranch, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: ThemeHelper.textColor(context))),
                      ],
                    ),
                  ),
                ],
              ),
              const Divider(height: 20),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    '$totalItems items (${totalQty.toStringAsFixed(0)} units)',
                    style: TextStyle(fontSize: 11, color: ThemeHelper.textMuted(context)),
                  ),
                  Text(
                    dispatchedAt,
                    style: TextStyle(fontSize: 11, color: ThemeHelper.textMuted(context)),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Padding(
      padding: const EdgeInsets.all(40),
      child: Center(
        child: Column(
          children: [
            Icon(Icons.swap_horiz_rounded, size: 48, color: ThemeHelper.textMuted(context)),
            const SizedBox(height: 12),
            Text(
              'No Stock Transfers Found',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: ThemeHelper.textColor(context)),
            ),
            const SizedBox(height: 4),
            Text(
              'Tap "+ New Transfer" to send stock between branches.',
              style: TextStyle(fontSize: 12, color: ThemeHelper.textMuted(context)),
              textAlign: TextAlign.center,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildErrorView() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24.0),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.error_outline_rounded, size: 48, color: Colors.redAccent),
            const SizedBox(height: 12),
            Text(
              _errorMessage!,
              textAlign: TextAlign.center,
              style: TextStyle(color: ThemeHelper.textColor(context), fontSize: 13),
            ),
            const SizedBox(height: 16),
            ElevatedButton.icon(
              onPressed: () => _fetchTransfers(),
              icon: const Icon(Icons.refresh_rounded, size: 16),
              label: const Text('Try Again'),
            ),
          ],
        ),
      ),
    );
  }

  // -------------------------------------------------------------
  // Transfer Details Modal Sheet
  // -------------------------------------------------------------
  void _openTransferDetailsSheet(Map<String, dynamic> transfer) async {
    final transferId = transfer['id'];
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        return _TransferDetailsModal(
          transferId: transferId,
          onStatusUpdated: () {
            Navigator.pop(ctx);
            _fetchTransfers();
          },
        );
      },
    );
  }

  // -------------------------------------------------------------
  // Create Transfer Modal Sheet
  // -------------------------------------------------------------
  void _openCreateTransferSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        return _CreateTransferModal(
          onTransferCreated: () {
            Navigator.pop(ctx);
            _fetchTransfers();
          },
        );
      },
    );
  }
}

// ============================================================================
// TRANSFER DETAILS MODAL WIDGET
// ============================================================================
class _TransferDetailsModal extends StatefulWidget {
  final int transferId;
  final VoidCallback onStatusUpdated;

  const _TransferDetailsModal({required this.transferId, required this.onStatusUpdated});

  @override
  State<_TransferDetailsModal> createState() => _TransferDetailsModalState();
}

class _TransferDetailsModalState extends State<_TransferDetailsModal> {
  bool _isLoading = true;
  bool _isProcessing = false;
  Map<String, dynamic>? _transfer;
  Map<int, double> _receivedQuantities = {};

  final currencyFormat = NumberFormat.currency(symbol: 'TZS ', decimalDigits: 0);

  @override
  void initState() {
    super.initState();
    _loadDetails();
  }

  Future<void> _loadDetails() async {
    setState(() => _isLoading = true);
    final result = await ProductApiService.fetchStockTransferDetails(widget.transferId);
    if (mounted) {
      if (result.isSuccess && result.data != null) {
        final data = result.data as Map<String, dynamic>;
        final items = (data['items'] as List<dynamic>?) ?? [];
        final Map<int, double> map = {};
        for (var item in items) {
          final id = item['id'] as int;
          final sent = double.tryParse(item['quantity_sent']?.toString() ?? '0') ?? 0.0;
          final rec = double.tryParse(item['quantity_received']?.toString() ?? '') ?? sent;
          map[id] = rec;
        }
        setState(() {
          _transfer = data;
          _receivedQuantities = map;
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result.message ?? 'Failed to load details')),
        );
      }
    }
  }

  Future<void> _receiveTransfer() async {
    setState(() => _isProcessing = true);
    try {
      final result = await ProductApiService.receiveStockTransfer(
        widget.transferId,
        itemReceivedQuantities: _receivedQuantities,
      );
      if (mounted) {
        if (result.isSuccess) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(result.message ?? 'Stock transfer received successfully!'),
              backgroundColor: const Color(0xFF10B981),
            ),
          );
          widget.onStatusUpdated();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(result.message ?? 'Failed to receive transfer'),
              backgroundColor: const Color(0xFFEF4444),
            ),
          );
        }
      }
    } finally {
      if (mounted) setState(() => _isProcessing = false);
    }
  }

  Future<void> _cancelTransfer() async {
    final controller = TextEditingController();
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        backgroundColor: ThemeHelper.cardColor(ctx),
        title: const Text('Cancel Stock Transfer'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Stock will be returned to the origin branch.'),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              decoration: const InputDecoration(
                labelText: 'Reason for cancellation',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Back')),
          ElevatedButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFFEF4444)),
            child: const Text('Cancel Transfer', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );

    if (confirm == true) {
      setState(() => _isProcessing = true);
      try {
        final result = await ProductApiService.cancelStockTransfer(
          widget.transferId,
          rejectionReason: controller.text,
        );
        if (mounted) {
          if (result.isSuccess) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(result.message ?? 'Stock transfer cancelled!'),
                backgroundColor: const Color(0xFF10B981),
              ),
            );
            widget.onStatusUpdated();
          } else {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(result.message ?? 'Failed to cancel transfer'),
                backgroundColor: const Color(0xFFEF4444),
              ),
            );
          }
        }
      } finally {
        if (mounted) setState(() => _isProcessing = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(context).size.height * 0.88,
      ),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
      ),
      child: _isLoading
          ? const SizedBox(height: 250, child: Center(child: CircularProgressIndicator()))
          : _transfer == null
              ? const SizedBox(height: 250, child: Center(child: Text('Transfer not found')))
              : Column(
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
                    Padding(
                      padding: const EdgeInsets.all(16),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                _transfer!['transfer_number']?.toString() ?? 'Transfer Details',
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: ThemeHelper.textColor(context),
                                ),
                              ),
                              Text(
                                '${_transfer!['from_branch']?['name']} ➔ ${_transfer!['to_branch']?['name']}',
                                style: TextStyle(fontSize: 11, color: ThemeHelper.textMuted(context)),
                              ),
                            ],
                          ),
                          IconButton(
                            icon: const Icon(Icons.picture_as_pdf_rounded, color: Colors.redAccent),
                            onPressed: () => ProductApiService.downloadStockTransferPdf(context, widget.transferId),
                          ),
                        ],
                      ),
                    ),
                    const Divider(height: 1),

                    Expanded(
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'ITEMS TO TRANSFER',
                              style: TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.bold,
                                color: ThemeHelper.textMuted(context),
                                letterSpacing: 1.0,
                              ),
                            ),
                            const SizedBox(height: 8),

                            ...((_transfer!['items'] as List<dynamic>?) ?? []).map((item) {
                              final itemId = item['id'] as int;
                              final productName = item['product']?['name']?.toString() ?? 'Product';
                              final unitName = item['product']?['unit']?['name']?.toString() ?? 'pcs';
                              final sentQty = double.tryParse(item['quantity_sent']?.toString() ?? '0') ?? 0.0;
                              final isPending = _transfer!['status'] == 'in_transit' || _transfer!['status'] == 'pending';

                              return Container(
                                margin: const EdgeInsets.only(bottom: 8),
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: ThemeHelper.bgColor(context),
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: ThemeHelper.dividerColor(context)),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      productName,
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.bold,
                                        color: ThemeHelper.textColor(context),
                                      ),
                                    ),
                                    const SizedBox(height: 6),
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Text(
                                          'Sent: ${sentQty.toStringAsFixed(0)} $unitName',
                                          style: TextStyle(fontSize: 11, color: ThemeHelper.textMuted(context)),
                                        ),
                                        if (isPending)
                                          Row(
                                            children: [
                                              const Text('Received: ', style: TextStyle(fontSize: 11)),
                                              SizedBox(
                                                width: 60,
                                                height: 32,
                                                child: TextField(
                                                  keyboardType: TextInputType.number,
                                                  controller: TextEditingController(
                                                    text: (_receivedQuantities[itemId] ?? sentQty).toStringAsFixed(0),
                                                  ),
                                                  onChanged: (val) {
                                                    final parsed = double.tryParse(val);
                                                    if (parsed != null) {
                                                      _receivedQuantities[itemId] = parsed;
                                                    }
                                                  },
                                                  textAlign: TextAlign.center,
                                                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold),
                                                  decoration: const InputDecoration(
                                                    contentPadding: EdgeInsets.symmetric(horizontal: 4, vertical: 4),
                                                    border: OutlineInputBorder(),
                                                  ),
                                                ),
                                              ),
                                            ],
                                          )
                                        else
                                          Text(
                                            'Received: ${(double.tryParse(item['quantity_received']?.toString() ?? '0') ?? 0.0).toStringAsFixed(0)} $unitName',
                                            style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Color(0xFF10B981)),
                                          ),
                                      ],
                                    ),
                                  ],
                                ),
                              );
                            }),
                          ],
                        ),
                      ),
                    ),

                    if (_transfer!['status'] == 'in_transit' || _transfer!['status'] == 'pending')
                      Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: ThemeHelper.cardColor(context),
                          border: Border(top: BorderSide(color: ThemeHelper.dividerColor(context))),
                        ),
                        child: SafeArea(
                          top: false,
                          child: Row(
                            children: [
                              Expanded(
                                child: OutlinedButton(
                                  onPressed: _isProcessing ? null : _cancelTransfer,
                                  style: OutlinedButton.styleFrom(
                                    foregroundColor: const Color(0xFFEF4444),
                                    side: const BorderSide(color: Color(0xFFEF4444)),
                                    padding: const EdgeInsets.symmetric(vertical: 12),
                                  ),
                                  child: const Text('Cancel Transfer'),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: ElevatedButton(
                                  onPressed: _isProcessing ? null : _receiveTransfer,
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: const Color(0xFF10B981),
                                    padding: const EdgeInsets.symmetric(vertical: 12),
                                  ),
                                  child: _isProcessing
                                      ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                      : const Text('Receive Stock', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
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
}

// ============================================================================
// CREATE TRANSFER MODAL WIDGET
// ============================================================================
class _CreateTransferModal extends StatefulWidget {
  final VoidCallback onTransferCreated;

  const _CreateTransferModal({required this.onTransferCreated});

  @override
  State<_CreateTransferModal> createState() => _CreateTransferModalState();
}

class _CreateTransferModalState extends State<_CreateTransferModal> {
  bool _isLoading = true;
  bool _isSaving = false;
  List<dynamic> _branches = [];
  List<dynamic> _products = [];

  int? _fromBranchId;
  int? _toBranchId;
  double _shippingCost = 0.0;
  final _notesController = TextEditingController();

  final Map<int, double> _selectedQuantities = {};

  @override
  void initState() {
    super.initState();
    _loadCreateData();
  }

  Future<void> _loadCreateData() async {
    setState(() => _isLoading = true);
    final result = await ProductApiService.fetchStockTransferCreateData(fromBranchId: _fromBranchId);
    if (mounted) {
      if (result.isSuccess && result.data != null) {
        setState(() {
          _branches = result.data!['branches'] ?? [];
          _fromBranchId = result.data!['from_branch_id'] as int?;
          _products = result.data!['products'] ?? [];
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _onOriginBranchChanged(int? newFromId) async {
    if (newFromId == null) return;
    setState(() {
      _fromBranchId = newFromId;
      _selectedQuantities.clear();
      _isLoading = true;
    });
    final result = await ProductApiService.fetchStockTransferCreateData(fromBranchId: newFromId);
    if (mounted) {
      if (result.isSuccess && result.data != null) {
        setState(() {
          _products = result.data!['products'] ?? [];
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _submitTransfer() async {
    if (_fromBranchId == null || _toBranchId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select both Origin and Target branches.')),
      );
      return;
    }

    if (_fromBranchId == _toBranchId) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Origin and Target branch must be different.')),
      );
      return;
    }

    final itemsPayload = <Map<String, dynamic>>[];
    _selectedQuantities.forEach((productId, qty) {
      if (qty > 0) {
        itemsPayload.add({
          'product_id': productId,
          'quantity': qty,
        });
      }
    });

    if (itemsPayload.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please select quantity (>0) for at least 1 product.')),
      );
      return;
    }

    setState(() => _isSaving = true);
    try {
      final result = await ProductApiService.createStockTransfer(
        fromBranchId: _fromBranchId!,
        toBranchId: _toBranchId!,
        shippingCost: _shippingCost,
        notes: _notesController.text,
        items: itemsPayload,
      );

      if (mounted) {
        if (result.isSuccess) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(result.message ?? 'Stock transfer created successfully!'),
              backgroundColor: const Color(0xFF10B981),
            ),
          );
          widget.onTransferCreated();
        } else {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(result.message ?? 'Failed to create stock transfer'),
              backgroundColor: const Color(0xFFEF4444),
            ),
          );
        }
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      constraints: BoxConstraints(
        maxHeight: MediaQuery.of(context).size.height * 0.90,
      ),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
      ),
      child: Column(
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
          Padding(
            padding: const EdgeInsets.all(16),
            child: Align(
              alignment: Alignment.centerLeft,
              child: Text(
                'New Stock Transfer',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                  color: ThemeHelper.textColor(context),
                ),
              ),
            ),
          ),
          const Divider(height: 1),

          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : SingleChildScrollView(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Origin Branch Dropdown
                        const Text('Origin Branch (From)', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 4),
                        DropdownButtonFormField<int>(
                          value: _fromBranchId,
                          decoration: const InputDecoration(border: OutlineInputBorder(), contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8)),
                          items: _branches.map((b) => DropdownMenuItem<int>(value: b['id'] as int, child: Text(b['name']?.toString() ?? ''))).toList(),
                          onChanged: _onOriginBranchChanged,
                        ),
                        const SizedBox(height: 12),

                        // Destination Branch Dropdown
                        const Text('Target Branch (To)', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 4),
                        DropdownButtonFormField<int>(
                          value: _toBranchId,
                          hint: const Text('Select Target Branch'),
                          decoration: const InputDecoration(border: OutlineInputBorder(), contentPadding: EdgeInsets.symmetric(horizontal: 12, vertical: 8)),
                          items: _branches
                              .where((b) => b['id'] != _fromBranchId)
                              .map((b) => DropdownMenuItem<int>(value: b['id'] as int, child: Text(b['name']?.toString() ?? '')))
                              .toList(),
                          onChanged: (val) => setState(() => _toBranchId = val),
                        ),
                        const SizedBox(height: 16),

                        // Products Section Header
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text('SELECT PRODUCTS', style: TextStyle(fontSize: 10, fontWeight: FontWeight.bold, letterSpacing: 1.0)),
                            Text('${_products.length} products available', style: TextStyle(fontSize: 10, color: ThemeHelper.textMuted(context))),
                          ],
                        ),
                        const SizedBox(height: 8),

                        if (_products.isEmpty)
                          Container(
                            padding: const EdgeInsets.all(16),
                            decoration: BoxDecoration(
                              color: ThemeHelper.bgColor(context),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: const Center(
                              child: Text('No available stock in this branch to transfer.'),
                            ),
                          )
                        else
                          ..._products.map((prod) {
                            final pId = prod['id'] as int;
                            final pName = prod['name']?.toString() ?? '';
                            final stock = double.tryParse(prod['available_stock']?.toString() ?? '0') ?? 0.0;
                            final unit = prod['unit']?['name']?.toString() ?? 'pcs';

                            return Container(
                              margin: const EdgeInsets.only(bottom: 8),
                              padding: const EdgeInsets.all(10),
                              decoration: BoxDecoration(
                                color: ThemeHelper.bgColor(context),
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: ThemeHelper.dividerColor(context)),
                              ),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(pName, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                                        Text('Stock: ${stock.toStringAsFixed(0)} $unit', style: TextStyle(fontSize: 10, color: ThemeHelper.textMuted(context))),
                                      ],
                                    ),
                                  ),
                                  SizedBox(
                                    width: 80,
                                    height: 34,
                                    child: TextField(
                                      keyboardType: TextInputType.number,
                                      decoration: const InputDecoration(
                                        hintText: '0',
                                        contentPadding: EdgeInsets.symmetric(horizontal: 6, vertical: 4),
                                        border: OutlineInputBorder(),
                                      ),
                                      onChanged: (val) {
                                        final parsed = double.tryParse(val) ?? 0.0;
                                        if (parsed > stock) {
                                          ScaffoldMessenger.of(context).showSnackBar(
                                            SnackBar(content: Text('Cannot transfer more than available stock (${stock.toStringAsFixed(0)})')),
                                          );
                                          _selectedQuantities[pId] = stock;
                                        } else {
                                          _selectedQuantities[pId] = parsed;
                                        }
                                      },
                                    ),
                                  ),
                                ],
                              ),
                            );
                          }),

                        const SizedBox(height: 12),
                        const Text('Notes / Driver Info (Optional)', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                        const SizedBox(height: 4),
                        TextField(
                          controller: _notesController,
                          maxLines: 2,
                          decoration: const InputDecoration(
                            hintText: 'Enter driver name, vehicle # or notes...',
                            border: OutlineInputBorder(),
                          ),
                        ),
                      ],
                    ),
                  ),
          ),

          // Bottom Action Bar
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: ThemeHelper.cardColor(context),
              border: Border(top: BorderSide(color: ThemeHelper.dividerColor(context))),
            ),
            child: SafeArea(
              top: false,
              child: SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: _isSaving ? null : _submitTransfer,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Theme.of(context).primaryColor,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                  child: _isSaving
                      ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                      : const Text('Dispatch Stock Transfer', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold, fontSize: 15)),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
