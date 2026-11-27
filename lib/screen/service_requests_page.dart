import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../models/service_request.dart';
import '../models/customer.dart';
import 'complete_service_request_page.dart';
import 'add_service_request_page.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';

class ServiceRequestsPage extends StatefulWidget {
  const ServiceRequestsPage({super.key});

  @override
  State<ServiceRequestsPage> createState() => _ServiceRequestsPageState();
}

class _ServiceRequestsPageState extends State<ServiceRequestsPage>
    with SingleTickerProviderStateMixin {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';

  // Tab/Segment selection
  String _selectedTab = 'ALL';

  // Filter Dropdowns selection
  String _statusFilter = 'All Status';
  String _priorityFilter = 'All Priority';
  String _dateFilter = 'All Dates';

  bool _isLoading = true;
  List<ServiceRequest> _apiRequests = [];
  List<Map<String, dynamic>> _services = [];
  List<Customer> _customers = [];
  int? _branchId;

  @override
  void initState() {
    super.initState();
    _loadRequests();
    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.trim().toLowerCase();
      });
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadRequests() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      final prefs = await SharedPreferences.getInstance();
      final owner = await DatabaseHelper().getOwner();
      final activeBranchId =
          prefs.getInt('current_branch_id') ?? owner?.branchId;

      // 1. Fetch from local database first
      final localRequests = await DatabaseHelper().getServiceRequests(
        branchId: activeBranchId,
      );
      final services = await DatabaseHelper().getServices();
      final customers = await DatabaseHelper().getCustomers();

      if (!mounted) return;
      setState(() {
        _apiRequests = localRequests;
        _services = services;
        _customers = customers;
        _branchId = activeBranchId;
      });

      // 2. Fetch from backend to update cache if online
      final result = await ProductApiService.fetchServiceRequestsFromBackend();
      if (result.isSuccess && result.data != null) {
        await DatabaseHelper().syncServiceRequestsFromBackend(result.data!);
      }

      final servicesRes = await ProductApiService.fetchServicesFromBackend();
      if (servicesRes.isSuccess && servicesRes.data != null) {
        await DatabaseHelper().syncServicesFromBackend(servicesRes.data!);
      }

      final customersRes = await ProductApiService.fetchCustomersFromBackend();
      if (customersRes.isSuccess && customersRes.data != null) {
        await DatabaseHelper().syncCustomersFromBackend(customersRes.data!);
      }

      // 3. Load fresh data after sync is done
      final freshRequests = await DatabaseHelper().getServiceRequests(
        branchId: activeBranchId,
      );
      final freshServices = await DatabaseHelper().getServices();
      final freshCustomers = await DatabaseHelper().getCustomers();

      if (!mounted) return;
      setState(() {
        _apiRequests = freshRequests;
        _services = freshServices;
        _customers = freshCustomers;
        _branchId = activeBranchId;
      });
    } catch (e) {
      debugPrint('Error fetching/loading service requests: $e');
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _syncRequests() async {
    final l10n = AppLocalizations.of(context)!;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(l10n.syncingServiceRequests),
        backgroundColor: const Color(0xFF2563EB),
        behavior: SnackBarBehavior.floating,
      ),
    );
    try {
      await ProductApiService.uploadUnsyncedServiceRequests();
      await _loadRequests();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.syncCompleted),
            backgroundColor: Colors.green,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(l10n.syncFailed(e.toString())),
            backgroundColor: Colors.red,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    }
  }

  List<ServiceRequest> get _displayList {
    final List<ServiceRequest> baseList = _apiRequests;

    return baseList.where((req) {
      // 1. Search filter
      final reqNo = (req.requestNo ?? req.requestNumber ?? '').toLowerCase();
      final prob = (req.problem ?? req.problemDescription ?? '').toLowerCase();
      final client = (req.customerNotes ?? 'Walk-in').toLowerCase();

      final matchesSearch =
          reqNo.contains(_searchQuery) ||
          prob.contains(_searchQuery) ||
          client.contains(_searchQuery);

      if (!matchesSearch) {
        return false;
      }

      // 2. Tab Filter
      if (_selectedTab != 'ALL') {
        final String statusStr = (req.status ?? 'Pending').toUpperCase();
        if (_selectedTab == 'PENDING' && statusStr != 'PENDING') {
          return false;
        }
        if (_selectedTab == 'IN PROGRESS' &&
            statusStr != 'IN PROGRESS' &&
            statusStr != 'IN_PROGRESS') {
          return false;
        }
        if (_selectedTab == 'COMPLETED' && statusStr != 'COMPLETED') {
          return false;
        }
        if (_selectedTab == 'CANCELLED' &&
            statusStr != 'CANCELLED' &&
            statusStr != 'CANCELED') {
          return false;
        }
      }

      // 3. Status Dropdown Filter
      if (_statusFilter != 'All Status') {
        final reqStatus = (req.status ?? 'Pending').toLowerCase().replaceAll(
          '_',
          ' ',
        );
        final targetStatus = _statusFilter.toLowerCase();
        if (reqStatus != targetStatus) {
          return false;
        }
      }

      // 4. Priority Dropdown Filter
      if (_priorityFilter != 'All Priority') {
        final reqPriority = (req.priority ?? 'Medium').toLowerCase();
        final targetPriority = _priorityFilter.toLowerCase();
        if (reqPriority != targetPriority) {
          return false;
        }
      }

      // 5. Date Dropdown Filter
      if (_dateFilter != 'All Dates') {
        final reqDate = req.requestedDate ?? DateTime.now();
        final now = DateTime.now();
        if (_dateFilter == 'Today') {
          if (reqDate.year != now.year ||
              reqDate.month != now.month ||
              reqDate.day != now.day) {
            return false;
          }
        } else if (_dateFilter == 'Yesterday') {
          final yesterday = now.subtract(const Duration(days: 1));
          if (reqDate.year != yesterday.year ||
              reqDate.month != yesterday.month ||
              reqDate.day != yesterday.day) {
            return false;
          }
        } else if (_dateFilter == 'This Week') {
          final difference = now.difference(reqDate).inDays;
          if (difference > 7) {
            return false;
          }
        }
      }

      return true;
    }).toList();
  }

  int get _countTotal {
    return _apiRequests.where((req) {
      final reqNo = (req.requestNo ?? req.requestNumber ?? '').toLowerCase();
      final prob = (req.problem ?? req.problemDescription ?? '').toLowerCase();
      final client = (req.customerNotes ?? 'Walk-in').toLowerCase();
      final matchesSearch =
          reqNo.contains(_searchQuery) ||
          prob.contains(_searchQuery) ||
          client.contains(_searchQuery);
      if (!matchesSearch) {
        return false;
      }

      if (_statusFilter != 'All Status') {
        final reqStatus = (req.status ?? 'Pending').toLowerCase().replaceAll(
          '_',
          ' ',
        );
        final targetStatus = _statusFilter.toLowerCase();
        if (reqStatus != targetStatus) {
          return false;
        }
      }

      if (_priorityFilter != 'All Priority') {
        final reqPriority = (req.priority ?? 'Medium').toLowerCase();
        final targetPriority = _priorityFilter.toLowerCase();
        if (reqPriority != targetPriority) {
          return false;
        }
      }

      if (_dateFilter != 'All Dates') {
        final reqDate = req.requestedDate ?? DateTime.now();
        final now = DateTime.now();
        if (_dateFilter == 'Today') {
          if (reqDate.year != now.year ||
              reqDate.month != now.month ||
              reqDate.day != now.day) {
            return false;
          }
        } else if (_dateFilter == 'Yesterday') {
          final yesterday = now.subtract(const Duration(days: 1));
          if (reqDate.year != yesterday.year ||
              reqDate.month != yesterday.month ||
              reqDate.day != yesterday.day) {
            return false;
          }
        } else if (_dateFilter == 'This Week') {
          final difference = now.difference(reqDate).inDays;
          if (difference > 7) {
            return false;
          }
        }
      }
      return true;
    }).length;
  }

  int _countByStatus(String statusName) {
    return _apiRequests.where((req) {
      final reqNo = (req.requestNo ?? req.requestNumber ?? '').toLowerCase();
      final prob = (req.problem ?? req.problemDescription ?? '').toLowerCase();
      final client = (req.customerNotes ?? 'Walk-in').toLowerCase();
      final matchesSearch =
          reqNo.contains(_searchQuery) ||
          prob.contains(_searchQuery) ||
          client.contains(_searchQuery);
      if (!matchesSearch) {
        return false;
      }

      if (_statusFilter != 'All Status') {
        final reqStatus = (req.status ?? 'Pending').toLowerCase().replaceAll(
          '_',
          ' ',
        );
        final targetStatus = _statusFilter.toLowerCase();
        if (reqStatus != targetStatus) {
          return false;
        }
      }

      if (_priorityFilter != 'All Priority') {
        final reqPriority = (req.priority ?? 'Medium').toLowerCase();
        final targetPriority = _priorityFilter.toLowerCase();
        if (reqPriority != targetPriority) {
          return false;
        }
      }

      if (_dateFilter != 'All Dates') {
        final reqDate = req.requestedDate ?? DateTime.now();
        final now = DateTime.now();
        if (_dateFilter == 'Today') {
          if (reqDate.year != now.year ||
              reqDate.month != now.month ||
              reqDate.day != now.day) {
            return false;
          }
        } else if (_dateFilter == 'Yesterday') {
          final yesterday = now.subtract(const Duration(days: 1));
          if (reqDate.year != yesterday.year ||
              reqDate.month != yesterday.month ||
              reqDate.day != yesterday.day) {
            return false;
          }
        } else if (_dateFilter == 'This Week') {
          final difference = now.difference(reqDate).inDays;
          if (difference > 7) {
            return false;
          }
        }
      }

      final s = (req.status ?? 'Pending').toUpperCase();
      if (statusName == 'PENDING') {
        return s == 'PENDING';
      }
      if (statusName == 'IN PROGRESS') {
        return s == 'IN PROGRESS' || s == 'IN_PROGRESS';
      }
      if (statusName == 'COMPLETED') {
        return s == 'COMPLETED';
      }
      if (statusName == 'CANCELLED') {
        return s == 'CANCELLED' || s == 'CANCELED';
      }
      return false;
    }).length;
  }

  Color _getStatusColor(String? status) {
    final s = (status ?? 'Pending').toUpperCase();
    if (s == 'IN PROGRESS' || s == 'IN_PROGRESS') {
      return const Color(0xFF2563EB);
    }
    if (s == 'COMPLETED') {
      return const Color(0xFF16A34A);
    }
    if (s == 'CANCELLED' || s == 'CANCELED') {
      return const Color(0xFFEF4444);
    }
    return const Color(0xFFEA580C); // Pending
  }

  Color _getStatusBgColor(String? status) {
    final s = (status ?? 'Pending').toUpperCase();
    if (s == 'IN PROGRESS' || s == 'IN_PROGRESS') {
      return const Color(0xFFEFF6FF);
    }
    if (s == 'COMPLETED') {
      return const Color(0xFFF0FDF4);
    }
    if (s == 'CANCELLED' || s == 'CANCELED') {
      return const Color(0xFFFEF2F2);
    }
    return const Color(0xFFFFF7ED); // Pending
  }

  IconData _getIconForService(String? problem) {
    final p = (problem ?? '').toLowerCase();
    if (p.contains('oil') || p.contains('car') || p.contains('gari')) {
      return Icons.directions_car;
    }
    if (p.contains('phone') || p.contains('screen') || p.contains('simu')) {
      return Icons.phone_android;
    }
    if (p.contains('ac') ||
        p.contains('cooling') ||
        p.contains('conditioner')) {
      return Icons.ac_unit;
    }
    if (p.contains('computer') ||
        p.contains('maintenance') ||
        p.contains('laptop')) {
      return Icons.laptop_mac;
    }
    if (p.contains('printer') ||
        p.contains('print') ||
        p.contains('karatasi')) {
      return Icons.print;
    }
    return Icons.build_circle_outlined;
  }

  @override
  Widget build(BuildContext context) {
    final currencyFormatter = NumberFormat('#,##0', 'en_US');
    final l10n = AppLocalizations.of(context)!;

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
          l10n.serviceRequests,
          style: TextStyle(
            color: _textColor,
            fontSize: 20,
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.sync, color: Color(0xFF2563EB)),
            onPressed: _syncRequests,
          ),
          const SizedBox(width: 8),
        ],
      ),
      body:
          _isLoading
              ? const Center(
                child: CircularProgressIndicator(color: Color(0xFF2563EB)),
              )
              : SingleChildScrollView(
                padding: const EdgeInsets.symmetric(
                  horizontal: 16.0,
                  vertical: 8.0,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Title + Subtitle + Action Button
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                l10n.serviceRequests,
                                style: TextStyle(
                                  fontSize:
                                      MediaQuery.of(context).size.width < 360
                                          ? 20
                                          : 24,
                                  fontWeight: FontWeight.w900,
                                  color: _textColor,
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                l10n.serviceRequestsDesc,
                                style: TextStyle(
                                  fontSize: 12,
                                  color: _textMuted,
                                  fontWeight: FontWeight.w500,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        ElevatedButton(
                          onPressed: () async {
                            final added = await Navigator.push<bool>(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => AddServiceRequestPage(
                                      services: _services,
                                      customers: _customers,
                                      branchId: _branchId,
                                      nextRequestNumberSuffix:
                                          _apiRequests.length + 1,
                                    ),
                              ),
                            );
                            if (added == true) {
                              _loadRequests();
                            }
                          },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2563EB),
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10),
                            ),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 8,
                            ),
                            elevation: 0,
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.add, size: 14),
                              if (MediaQuery.of(context).size.width >= 360) ...[
                                const SizedBox(width: 4),
                                Text(
                                  l10n.newRequest,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),

                    // Search and Filter Button Row
                    Row(
                      children: [
                        Expanded(
                          child: Container(
                            decoration: BoxDecoration(
                              color: _cardColor,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: _dividerColor),
                            ),
                            child: TextField(
                              controller: _searchController,
                              decoration: InputDecoration(
                                hintText: l10n.searchRequestHint,
                                hintStyle: TextStyle(
                                  color: _textMuted,
                                  fontSize: 14,
                                ),
                                prefixIcon: Icon(
                                  Icons.search,
                                  color: _textMuted,
                                ),
                                border: InputBorder.none,
                                contentPadding: const EdgeInsets.symmetric(
                                  vertical: 12,
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Container(
                          decoration: BoxDecoration(
                            color: _cardColor,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: _dividerColor),
                          ),
                          child: IconButton(
                            icon: const Icon(
                              Icons.tune_outlined,
                              color: Color(0xFF2563EB),
                            ),
                            onPressed: () {
                              // Quick Reset filters
                              setState(() {
                                _statusFilter = 'All Status';
                                _priorityFilter = 'All Priority';
                                _dateFilter = 'All Dates';
                              });
                            },
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),

                    // Filter Dropdowns Row
                    const SizedBox(height: 8),

                    // Requests List
                    _displayList.isEmpty
                        ? Center(
                          child: Padding(
                            padding: const EdgeInsets.all(40.0),
                            child: Column(
                              children: [
                                Icon(
                                  Icons.assignment_late_outlined,
                                  size: 48,
                                  color: _textMuted,
                                ),
                                const SizedBox(height: 12),
                                Text(
                                  l10n.emptyServiceRequests,
                                  style: TextStyle(
                                    color: _textMuted,
                                    fontSize: 14,
                                  ),
                                ),
                                const SizedBox(height: 16),
                                ElevatedButton.icon(
                                  onPressed: () async {
                                    final added = await Navigator.push<bool>(
                                      context,
                                      MaterialPageRoute(
                                        builder:
                                            (context) => AddServiceRequestPage(
                                              services: _services,
                                              customers: _customers,
                                              branchId: _branchId,
                                              nextRequestNumberSuffix:
                                                  _apiRequests.length + 1,
                                            ),
                                      ),
                                    );
                                    if (added == true) {
                                      _loadRequests();
                                    }
                                  },
                                  icon: const Icon(Icons.add, size: 16),
                                  label: Text(
                                    l10n.createNewRequestBtn,
                                    style: const TextStyle(
                                      fontWeight: FontWeight.bold,
                                      fontSize: 14,
                                    ),
                                  ),
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: const Color(0xFF2563EB),
                                    foregroundColor: Colors.white,
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(10),
                                    ),
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 16,
                                      vertical: 10,
                                    ),
                                    elevation: 0,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        )
                        : ListView.builder(
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          itemCount: _displayList.length,
                          itemBuilder: (context, index) {
                            final req = _displayList[index];
                            final iconColor = _getStatusColor(req.status);
                            final iconBg = _getStatusBgColor(req.status);
                            final formattedDate =
                                req.requestedDate != null
                                    ? DateFormat(
                                      'dd MMM yyyy',
                                    ).format(req.requestedDate!)
                                    : 'Unknown Date';
                            final formattedTime =
                                req.requestedDate != null
                                    ? DateFormat(
                                      'hh:mm a',
                                    ).format(req.requestedDate!)
                                    : 'Unknown Time';

                            return GestureDetector(
                              onTap: () => _showRequestDetailsSheet(req),
                              child: Container(
                                margin: const EdgeInsets.only(bottom: 14),
                                decoration: BoxDecoration(
                                  color: _cardColor,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: _dividerColor.withValues(
                                      alpha: 0.15,
                                    ),
                                  ),
                                ),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(16),
                                  child: IntrinsicHeight(
                                    child: Row(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.stretch,
                                      children: [
                                        // Colored Accent Left Border
                                        Container(width: 4, color: iconColor),
                                        const SizedBox(width: 12),

                                        // Circular icon container
                                        Padding(
                                          padding: const EdgeInsets.symmetric(
                                            vertical: 16.0,
                                          ),
                                          child: Align(
                                            alignment: Alignment.topCenter,
                                            child: Container(
                                              width: 46,
                                              height: 46,
                                              decoration: BoxDecoration(
                                                color: iconBg,
                                                shape: BoxShape.circle,
                                              ),
                                              child: Icon(
                                                _getIconForService(req.problem),
                                                color: iconColor,
                                                size: 22,
                                              ),
                                            ),
                                          ),
                                        ),
                                        const SizedBox(width: 12),

                                        // Middle Details
                                        Expanded(
                                          child: Padding(
                                            padding: const EdgeInsets.symmetric(
                                              vertical: 16.0,
                                            ),
                                            child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.start,
                                              children: [
                                                // Row 1: SRV-00036 and Status Badge
                                                Row(
                                                  mainAxisAlignment:
                                                      MainAxisAlignment
                                                          .spaceBetween,
                                                  children: [
                                                    Text(
                                                      req.requestNumber ??
                                                          req.requestNo ??
                                                          'SRV-00000',
                                                      style: TextStyle(
                                                        fontSize: 15,
                                                        fontWeight:
                                                            FontWeight.bold,
                                                        color: _textColor,
                                                      ),
                                                    ),
                                                    Container(
                                                      padding:
                                                          const EdgeInsets.symmetric(
                                                            horizontal: 8,
                                                            vertical: 3,
                                                          ),
                                                      decoration: BoxDecoration(
                                                        color: iconBg,
                                                        borderRadius:
                                                            BorderRadius.circular(
                                                              8,
                                                            ),
                                                      ),
                                                      child: Text(
                                                        req.status ?? 'Pending',
                                                        style: TextStyle(
                                                          fontSize: 11,
                                                          fontWeight:
                                                              FontWeight.bold,
                                                          color: iconColor,
                                                        ),
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                                const SizedBox(height: 6),
                                                // Row 2: Service Description & Priority
                                                Row(
                                                  mainAxisAlignment:
                                                      MainAxisAlignment
                                                          .spaceBetween,
                                                  children: [
                                                    Expanded(
                                                      child: Text(
                                                        req.problem ??
                                                            'No service description',
                                                        style: TextStyle(
                                                          fontSize: 14,
                                                          fontWeight:
                                                              FontWeight.w600,
                                                          color: _textColor,
                                                        ),
                                                        maxLines: 1,
                                                        overflow:
                                                            TextOverflow
                                                                .ellipsis,
                                                      ),
                                                    ),
                                                    const SizedBox(width: 8),
                                                    Row(
                                                      mainAxisSize:
                                                          MainAxisSize.min,
                                                      children: [
                                                        Text(
                                                          req.priority ??
                                                              'Medium',
                                                          style: TextStyle(
                                                            fontSize: 11,
                                                            color: _textMuted,
                                                            fontWeight:
                                                                FontWeight.bold,
                                                          ),
                                                        ),
                                                        const SizedBox(
                                                          width: 4,
                                                        ),
                                                        Container(
                                                          width: 6,
                                                          height: 6,
                                                          decoration: BoxDecoration(
                                                            shape:
                                                                BoxShape.circle,
                                                            color:
                                                                req.priority
                                                                            ?.toUpperCase() ==
                                                                        'HIGH'
                                                                    ? Colors.red
                                                                    : (req.priority
                                                                                ?.toUpperCase() ==
                                                                            'MEDIUM'
                                                                        ? Colors
                                                                            .orange
                                                                        : Colors
                                                                            .green),
                                                          ),
                                                        ),
                                                      ],
                                                    ),
                                                  ],
                                                ),
                                                const SizedBox(height: 6),
                                                // Row 3: Client Name & Billed Amount
                                                Row(
                                                  mainAxisAlignment:
                                                      MainAxisAlignment
                                                          .spaceBetween,
                                                  children: [
                                                    Expanded(
                                                      child: Row(
                                                        children: [
                                                          Icon(
                                                            Icons
                                                                .person_outline_rounded,
                                                            size: 14,
                                                            color: _textMuted,
                                                          ),
                                                          const SizedBox(
                                                            width: 4,
                                                          ),
                                                          Expanded(
                                                            child: Text(
                                                              req.customerNotes ??
                                                                  l10n.walkIn,
                                                              style: TextStyle(
                                                                fontSize: 12,
                                                                color:
                                                                    _textMuted,
                                                                fontWeight:
                                                                    FontWeight
                                                                        .w500,
                                                              ),
                                                              maxLines: 1,
                                                              overflow:
                                                                  TextOverflow
                                                                      .ellipsis,
                                                            ),
                                                          ),
                                                        ],
                                                      ),
                                                    ),
                                                    const SizedBox(width: 8),
                                                    Text(
                                                      'TZS ${currencyFormatter.format(req.price)}',
                                                      style: TextStyle(
                                                        fontSize: 13,
                                                        fontWeight:
                                                            FontWeight.w800,
                                                        color: _textColor,
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                                const SizedBox(height: 6),
                                                // Row 4: Date & Time
                                                Row(
                                                  children: [
                                                    Icon(
                                                      Icons
                                                          .calendar_today_outlined,
                                                      size: 12,
                                                      color: _textMuted,
                                                    ),
                                                    const SizedBox(width: 4),
                                                    Text(
                                                      formattedDate,
                                                      style: TextStyle(
                                                        fontSize: 11,
                                                        color: _textMuted,
                                                      ),
                                                    ),
                                                    const SizedBox(width: 10),
                                                    Icon(
                                                      Icons.access_time,
                                                      size: 12,
                                                      color: _textMuted,
                                                    ),
                                                    const SizedBox(width: 4),
                                                    Text(
                                                      formattedTime,
                                                      style: TextStyle(
                                                        fontSize: 11,
                                                        color: _textMuted,
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ],
                                            ),
                                          ),
                                        ),

                                        // Actions Dots Button
                                        Padding(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 4.0,
                                          ),
                                          child: Align(
                                            alignment: Alignment.centerRight,
                                            child: IconButton(
                                              icon: Icon(
                                                Icons.more_vert,
                                                color: _textMuted,
                                              ),
                                              onPressed:
                                                  () =>
                                                      _showRequestDetailsSheet(
                                                        req,
                                                      ),
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                  ],
                ),
              ),
      bottomNavigationBar: _buildBottomNavBar(),
    );
  }

  Widget _buildBottomNavBar() {
    final l10n = AppLocalizations.of(context)!;
    return Container(
      decoration: BoxDecoration(
        color: _cardColor,
        border: Border(top: BorderSide(color: _dividerColor)),
      ),
      padding: const EdgeInsets.symmetric(vertical: 8),
      child: SafeArea(
        top: false,
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: [
            _buildBottomNavItem(
              'ALL',
              Icons.assignment_outlined,
              l10n.statusAll,
              badgeCount: _countTotal,
            ),
            _buildBottomNavItem(
              'PENDING',
              Icons.access_time_outlined,
              l10n.statusPending,
              badgeCount: _countByStatus('PENDING'),
            ),
            _buildBottomNavItem(
              'IN PROGRESS',
              Icons.construction_outlined,
              l10n.statusInProgress,
              badgeCount: _countByStatus('IN PROGRESS'),
            ),
            _buildBottomNavItem(
              'COMPLETED',
              Icons.check_circle_outline,
              l10n.statusCompleted,
              badgeCount: _countByStatus('COMPLETED'),
            ),
            _buildBottomNavItem(
              'CANCELLED',
              Icons.cancel_outlined,
              l10n.statusCancelled,
              badgeCount: _countByStatus('CANCELLED'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBottomNavItem(
    String tabKey,
    IconData icon,
    String label, {
    int badgeCount = 0,
  }) {
    final bool isActive = _selectedTab == tabKey;
    final Color activeColor = const Color(0xFF2563EB);
    final Color inactiveColor = _textMuted;

    return Expanded(
      child: GestureDetector(
        onTap: () {
          setState(() {
            _selectedTab = tabKey;
          });
        },
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 250),
          curve: Curves.easeInOut,
          padding: EdgeInsets.symmetric(
            horizontal: isActive ? 6 : 4,
            vertical: 8,
          ),
          decoration: BoxDecoration(
            color:
                isActive
                    ? activeColor.withValues(alpha: 0.08)
                    : Colors.transparent,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Icon(
                    icon,
                    color: isActive ? activeColor : inactiveColor,
                    size: 22,
                  ),
                  if (badgeCount > 0)
                    Positioned(
                      right: -6,
                      top: -6,
                      child: Container(
                        padding: const EdgeInsets.all(2),
                        decoration: const BoxDecoration(
                          color: Color(0xFFEF4444),
                          shape: BoxShape.circle,
                        ),
                        constraints: const BoxConstraints(
                          minWidth: 16,
                          minHeight: 16,
                        ),
                        child: Center(
                          child: Text(
                            badgeCount > 99 ? '99+' : '$badgeCount',
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 8,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 4),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: TextStyle(
                  color: isActive ? activeColor : inactiveColor,
                  fontSize: 10,
                  fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showRequestDetailsSheet(ServiceRequest req) {
    final l10n = AppLocalizations.of(context)!;
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      isScrollControlled: true,
      builder: (context) {
        return Container(
          padding: const EdgeInsets.all(24),
          decoration: BoxDecoration(
            color: _cardColor,
            borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    req.requestNumber ?? req.requestNo ?? l10n.details,
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: _textColor,
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close),
                    onPressed: () => Navigator.pop(context),
                  ),
                ],
              ),
              const Divider(),
              const SizedBox(height: 12),
              _buildDetailRow(l10n.serviceProblem, req.problem ?? 'N/A'),
              _buildDetailRow(l10n.client, req.customerNotes ?? l10n.walkIn),
              _buildDetailRow(l10n.status, _getLocalizedStatus(req.status, l10n)),
              _buildDetailRow(l10n.priority, _getLocalizedPriority(req.priority, l10n)),
              _buildDetailRow(
                l10n.requestedDate,
                req.requestedDate != null
                    ? DateFormat(
                      'dd MMM yyyy hh:mm a',
                    ).format(req.requestedDate!)
                    : 'N/A',
              ),
              _buildDetailRow(
                l10n.totalSalesAmount,
                'TZS ${NumberFormat('#,##0').format(req.price)}',
                trailing: IconButton(
                  icon: const Icon(
                    Icons.edit,
                    size: 16,
                    color: Color(0xFF2563EB),
                  ),
                  constraints: const BoxConstraints(),
                  padding: const EdgeInsets.symmetric(horizontal: 8),
                  onPressed: () {
                    Navigator.pop(context);
                    _openEditPriceDialog(req);
                  },
                ),
              ),
              _buildDetailRow(
                l10n.paidAmount,
                'TZS ${NumberFormat('#,##0').format(req.totalPaidAmount ?? 0)}',
              ),
              _buildDetailRow(
                l10n.dueAmount,
                'TZS ${NumberFormat('#,##0').format(req.totalDueAmount ?? 0)}',
              ),
              const SizedBox(height: 20),
              Builder(
                builder: (context) {
                  final normalizedStatus = (req.status ?? 'Pending')
                       .toUpperCase()
                       .replaceAll('_', ' ');
                  if (normalizedStatus == 'PENDING' ||
                      normalizedStatus == 'IN PROGRESS') {
                    return Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            icon: const Icon(Icons.engineering_outlined),
                            label: Text(
                              l10n.assignTechniciansAndTools,
                              style: const TextStyle(fontWeight: FontWeight.bold),
                            ),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF10B981),
                              foregroundColor: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              padding: const EdgeInsets.symmetric(vertical: 14),
                            ),
                            onPressed: () {
                              Navigator.pop(context);
                              _openDispatchDialog(req);
                            },
                          ),
                        ),
                        const SizedBox(height: 8),
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            icon: const Icon(Icons.check_circle_outline),
                            label: Text(
                              l10n.completeRequest,
                              style: const TextStyle(fontWeight: FontWeight.bold),
                            ),
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF2563EB),
                              foregroundColor: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                              padding: const EdgeInsets.symmetric(vertical: 14),
                            ),
                            onPressed: () async {
                              Navigator.pop(context);
                              final completed = await Navigator.push<bool>(
                                context,
                                MaterialPageRoute(
                                  builder:
                                      (context) => CompleteServiceRequestPage(
                                        request: req,
                                      ),
                                ),
                              );
                              if (completed == true) {
                                  _loadRequests();
                              }
                            },
                          ),
                        ),
                        const SizedBox(height: 8),
                      ],
                    );
                  }
                  return const SizedBox.shrink();
                },
              ),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _textColor,
                    side: BorderSide(color: _dividerColor),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                    padding: const EdgeInsets.symmetric(vertical: 14),
                  ),
                  onPressed: () => Navigator.pop(context),
                  child: Text(
                    l10n.close,
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
              ),
              const SizedBox(height: 8),
            ],
          ),
        );
      },
    );
  }

  void _openEditPriceDialog(ServiceRequest req) {
    final l10n = AppLocalizations.of(context)!;
    final s = _services.firstWhere(
      (element) => element['id'] == req.serviceId,
      orElse: () => <String, dynamic>{},
    );
    final baseCost = (s['cost'] as num?)?.toDouble() ?? 0.0;
    final currentPrice = req.price;
    final initialMultiplier =
        req.complexityMultiplier ??
        (baseCost > 0 ? currentPrice / baseCost : 1.0);

    final priceController = TextEditingController(
      text: currentPrice.toStringAsFixed(0),
    );
    final multiplierController = TextEditingController(
      text: initialMultiplier.toStringAsFixed(2),
    );
    final messenger = ScaffoldMessenger.of(context);

    showDialog(
      context: context,
      builder: (dialogContext) {
        return StatefulBuilder(
          builder: (dialogStateContext, setDialogState) {
            return AlertDialog(
              backgroundColor: _cardColor,
              title: Text(
                l10n.editServicePriceTitle,
                style: TextStyle(
                  color: _textColor,
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                ),
              ),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (baseCost > 0) ...[
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            l10n.baseCost,
                            style: TextStyle(color: _textMuted, fontSize: 13),
                          ),
                          Text(
                            'TZS ${NumberFormat('#,##0').format(baseCost)}',
                            style: TextStyle(
                              color: _textColor,
                              fontWeight: FontWeight.bold,
                              fontSize: 13,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                    ],
                    TextField(
                      controller: multiplierController,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: l10n.complexityMultiplier,
                        hintText: 'e.g. 1.0, 1.5, 2.0',
                      ),
                      onChanged: (val) {
                        final mult = double.tryParse(val) ?? 1.0;
                        if (baseCost > 0) {
                          final finalPrice = baseCost * mult;
                          priceController.text = finalPrice.toStringAsFixed(0);
                        }
                      },
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: priceController,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: l10n.newPriceLabel,
                        hintText: l10n.newPriceHint,
                      ),
                      onChanged: (val) {
                        final enteredCost = double.tryParse(val) ?? 0.0;
                        if (baseCost > 0) {
                          final mult = enteredCost / baseCost;
                          multiplierController.text = mult.toStringAsFixed(2);
                        }
                      },
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogStateContext),
                  child: Text(
                    l10n.cancel,
                    style: const TextStyle(color: Colors.red),
                  ),
                ),
                TextButton(
                  onPressed: () async {
                    final newPrice = double.tryParse(
                      priceController.text.trim(),
                    );
                    final complexityMultiplier =
                        double.tryParse(multiplierController.text.trim()) ??
                        1.0;

                    if (newPrice == null ||
                        newPrice < 0 ||
                        complexityMultiplier < 0.1) {
                      messenger.showSnackBar(
                        SnackBar(
                          content: Text(
                            l10n.validPriceError,
                          ),
                          backgroundColor: Colors.red,
                        ),
                      );
                      return;
                    }

                    Navigator.pop(dialogStateContext);
                    if (!mounted) return;
                    setState(() {
                      _isLoading = true;
                    });

                    try {
                      // Update SQLite record
                      final updatedReq = ServiceRequest(
                        localId: req.localId,
                        id: req.id,
                        businessId: req.businessId,
                        branchId: req.branchId,
                        serviceId: req.serviceId,
                        customerId: req.customerId,
                        requestNo: req.requestNo,
                        requestNumber: req.requestNumber,
                        requestedDate: req.requestedDate,
                        targetDate: req.targetDate,
                        status: req.status,
                        priority: req.priority,
                        complexityMultiplier: complexityMultiplier,
                        problem: req.problem,
                        problemDescription: req.problemDescription,
                        diagnosis: req.diagnosis,
                        customerNotes: req.customerNotes,
                        internalNotes: req.internalNotes,
                        technicianNotes: req.technicianNotes,
                        createdBy: req.createdBy,
                        totalMaterialCost: req.totalMaterialCost,
                        totalServiceLaborCost: newPrice,
                        totalActualCost: req.totalActualCost,
                        totalSalesAmount: newPrice,
                        totalPaidAmount: req.totalPaidAmount,
                        totalDueAmount: req.totalDueAmount,
                        paymentStatus: req.paymentStatus,
                        isSynced: false,
                      );

                      await DatabaseHelper().saveServiceRequestLocally(
                        updatedReq,
                      );

                      // Update backend
                      if (req.id != null) {
                        final reqMap = {
                          'service_id': req.serviceId,
                          'branch_id': req.branchId,
                          'customer_id': req.customerId,
                          'priority': req.priority?.toLowerCase() ?? 'medium',
                          'problem': req.problem,
                          'status': req.status?.toLowerCase() ?? 'pending',
                          'requested_date':
                              req.requestedDate?.toIso8601String() ??
                              DateTime.now().toIso8601String(),
                          'complexity_multiplier': complexityMultiplier,
                        };

                        await ProductApiService.saveServiceRequestToBackend(
                          requestData: reqMap,
                          requestId: req.id,
                        );
                      }

                      if (mounted) {
                        messenger.showSnackBar(
                          SnackBar(
                            content: Text(l10n.priceUpdatedSuccess),
                            backgroundColor: Colors.green,
                          ),
                        );
                      }
                    } catch (e) {
                      if (mounted) {
                        messenger.showSnackBar(
                          SnackBar(
                            content: Text('Error: $e'),
                            backgroundColor: Colors.red,
                          ),
                        );
                      }
                    }

                    if (!mounted) return;
                    await _loadRequests();
                    if (!mounted) return;
                    setState(() {
                      _isLoading = false;
                    });
                  },
                  child: Text(
                    l10n.saveChanges,
                    style: const TextStyle(color: Color(0xFF2563EB)),
                  ),
                ),
              ],
            );
          },
        );
      },
    );
  }

  void _openDispatchDialog(ServiceRequest req) {
    final l10n = AppLocalizations.of(context)!;
    if (req.id == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            l10n.pleaseSyncRequestFirst,
          ),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return _DispatchBottomSheet(
          request: req,
          onSuccess: () {
            _loadRequests();
          },
        );
      },
    );
  }

  Widget _buildDetailRow(String label, String value, {Widget? trailing}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8.0),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: TextStyle(fontSize: 13, color: _textMuted)),
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                value,
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                  color: _textColor,
                ),
              ),
              if (trailing != null) trailing,
            ],
          ),
        ],
      ),
    );
  }

  String _getLocalizedStatus(String? status, AppLocalizations l10n) {
    if (status == null) return l10n.statusPending;
    final s = status.toUpperCase().replaceAll('_', ' ');
    if (s == 'PENDING') return l10n.statusPending;
    if (s == 'IN PROGRESS') return l10n.statusInProgress;
    if (s == 'COMPLETED') return l10n.statusCompleted;
    if (s == 'CANCELLED' || s == 'CANCELED') return l10n.statusCancelled;
    return status;
  }

  String _getLocalizedPriority(String? priority, AppLocalizations l10n) {
    if (priority == null) return l10n.priorityMedium;
    final p = priority.toLowerCase();
    if (p == 'low') return l10n.priorityLow;
    if (p == 'medium') return l10n.priorityMedium;
    if (p == 'high') return l10n.priorityHigh;
    return priority;
  }
}

class _DispatchBottomSheet extends StatefulWidget {
  final ServiceRequest request;
  final VoidCallback onSuccess;

  const _DispatchBottomSheet({required this.request, required this.onSuccess});

  @override
  State<_DispatchBottomSheet> createState() => _DispatchBottomSheetState();
}

class _DispatchBottomSheetState extends State<_DispatchBottomSheet> {
  bool _isLoading = true;
  String? _errorMessage;
  List<dynamic> _allTechnicians = [];
  List<dynamic> _allTools = [];
  List<int> _selectedTechnicianIds = [];
  Map<int, double> _selectedToolsQuantities =
      {}; // branch_tool_id -> quantity_used
  DateTime _targetDate = DateTime.now().add(const Duration(days: 1));

  @override
  void initState() {
    super.initState();
    if (widget.request.targetDate != null) {
      _targetDate = widget.request.targetDate!;
    }
    _fetchDispatchData();
  }

  Future<void> _fetchDispatchData() async {
    try {
      final result = await ProductApiService.getServiceRequestDispatchData(
        widget.request.id!,
      );
      if (!mounted) return;
      if (result.isSuccess && result.data != null) {
        final data = result.data!;
        setState(() {
          _allTechnicians = data['technicians'] ?? [];
          _allTools = data['tools'] ?? [];

          final assignedTechs =
              data['assigned_technicians'] as List<dynamic>? ?? [];
          _selectedTechnicianIds =
              assignedTechs
                  .map((e) => int.tryParse(e.toString()) ?? 0)
                  .where((id) => id > 0)
                  .toList();

          final assignedTools = data['assigned_tools'] as List<dynamic>? ?? [];
          _selectedToolsQuantities = {};
          for (var t in assignedTools) {
            final toolId = int.tryParse(t['branch_tool_id']?.toString() ?? '');
            final qty =
                double.tryParse(t['quantity_used']?.toString() ?? '0.0') ?? 0.0;
            if (toolId != null && qty > 0) {
              _selectedToolsQuantities[toolId] = qty;
            }
          }

          if (data['target_date'] != null) {
            _targetDate =
                DateTime.tryParse(data['target_date'].toString()) ??
                _targetDate;
          }

          _isLoading = false;
        });
      } else {
        setState(() {
          _errorMessage = result.message ?? 'Failed to load dispatch data';
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Error: $e';
          _isLoading = false;
        });
      }
    }
  }

  Future<void> _selectTargetDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate:
          _targetDate.isBefore(DateTime.now()) ? DateTime.now() : _targetDate,
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 365)),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: const ColorScheme.light(
              primary: Color(0xFF2563EB),
              onPrimary: Colors.white,
              onSurface: Colors.black87,
            ),
          ),
          child: child!,
        );
      },
    );
    if (!mounted) return;
    if (picked != null) {
      setState(() {
        _targetDate = picked;
      });
    }
  }

  Future<void> _submitDispatch() async {
    final l10n = AppLocalizations.of(context)!;
    final messenger = ScaffoldMessenger.of(context);
    final navigator = Navigator.of(context);

    if (_selectedTechnicianIds.isEmpty) {
      messenger.showSnackBar(
        SnackBar(
          content: Text(l10n.selectTechnicianError),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    setState(() {
      _isLoading = true;
    });

    try {
      final List<Map<String, dynamic>> toolsPayload = [];
      _selectedToolsQuantities.forEach((toolId, qty) {
        if (qty > 0) {
          toolsPayload.add({'branch_tool_id': toolId, 'quantity_used': qty});
        }
      });

      final result = await ProductApiService.dispatchServiceRequest(
        requestId: widget.request.id!,
        targetDate: DateFormat('yyyy-MM-dd').format(_targetDate),
        technicianIds: _selectedTechnicianIds,
        tools: toolsPayload,
      );

      if (!mounted) return;

      if (result.isSuccess) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(l10n.assignmentSavedSuccess),
            backgroundColor: Colors.green,
          ),
        );
        widget.onSuccess();
        navigator.pop();
      } else {
        messenger.showSnackBar(
          SnackBar(
            content: Text(l10n.syncFailed(result.message ?? '')),
            backgroundColor: Colors.red,
          ),
        );
        setState(() {
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(l10n.syncFailed(e.toString())),
            backgroundColor: Colors.red,
          ),
        );
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return Container(
      height: MediaQuery.of(context).size.height * 0.85,
      decoration: BoxDecoration(
        color: ThemeHelper.bgColor(context),
        borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: Column(
              children: [
                Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: dividerColor,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      l10n.assignTechniciansToolsTitle,
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                        color: textColor,
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.close),
                      onPressed: () => Navigator.pop(context),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const Divider(height: 1),

          Expanded(
            child:
                _isLoading
                    ? const Center(
                      child: CircularProgressIndicator(
                        color: Color(0xFF2563EB),
                      ),
                    )
                    : _errorMessage != null
                    ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24.0),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(
                              Icons.error_outline,
                              size: 48,
                              color: Colors.red,
                            ),
                            const SizedBox(height: 16),
                            Text(
                              _errorMessage!,
                              textAlign: TextAlign.center,
                              style: TextStyle(color: textColor),
                            ),
                            const SizedBox(height: 16),
                            ElevatedButton(
                              onPressed: () {
                                setState(() {
                                  _isLoading = true;
                                  _errorMessage = null;
                                });
                                _fetchDispatchData();
                              },
                              child: Text(l10n.tryAgain),
                            ),
                          ],
                        ),
                      ),
                    )
                    : SingleChildScrollView(
                      padding: const EdgeInsets.all(16.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            l10n.targetCompletionDate,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: textColor,
                            ),
                          ),
                          const SizedBox(height: 8),
                          InkWell(
                            onTap: _selectTargetDate,
                            borderRadius: BorderRadius.circular(12),
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 16,
                                vertical: 14,
                              ),
                              decoration: BoxDecoration(
                                color: cardColor,
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(
                                  color: dividerColor.withValues(alpha: 0.15),
                                ),
                              ),
                              child: Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Row(
                                    children: [
                                      const Icon(
                                        Icons.calendar_today,
                                        size: 20,
                                        color: Color(0xFF2563EB),
                                      ),
                                      const SizedBox(width: 12),
                                      Text(
                                        DateFormat(
                                          'dd MMMM yyyy',
                                        ).format(_targetDate),
                                        style: TextStyle(
                                          fontSize: 15,
                                          fontWeight: FontWeight.w600,
                                          color: textColor,
                                        ),
                                      ),
                                    ],
                                  ),
                                  Icon(Icons.edit, size: 18, color: textMuted),
                                ],
                              ),
                            ),
                          ),
                          const SizedBox(height: 24),

                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                l10n.selectTechnicians,
                                style: TextStyle(
                                  fontSize: 14,
                                  fontWeight: FontWeight.bold,
                                  color: textColor,
                                ),
                              ),
                              Text(
                                '${_selectedTechnicianIds.length} ${l10n.chosen}',
                                style: const TextStyle(
                                  fontSize: 12,
                                  color: Color(0xFF2563EB),
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          if (_allTechnicians.isEmpty)
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.all(16),
                              decoration: BoxDecoration(
                                color: cardColor,
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(
                                  color: dividerColor.withValues(alpha: 0.15),
                                ),
                              ),
                              child: Text(
                                l10n.noTechniciansFound,
                                style: TextStyle(
                                  color: textMuted,
                                  fontSize: 13,
                                ),
                                textAlign: TextAlign.center,
                              ),
                            )
                          else
                            ListView.builder(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: _allTechnicians.length,
                              itemBuilder: (context, index) {
                                final tech = _allTechnicians[index];
                                final techId = tech['id'] as int;
                                final name = tech['name'] ?? '';
                                final email = tech['email'] ?? '';
                                final isChecked = _selectedTechnicianIds
                                    .contains(techId);

                                return Card(
                                  color: cardColor,
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                    side: BorderSide(
                                      color:
                                          isChecked
                                              ? const Color(0xFF2563EB)
                                              : dividerColor.withValues(
                                                alpha: 0.15,
                                              ),
                                      width: isChecked ? 1.5 : 1,
                                    ),
                                  ),
                                  margin: const EdgeInsets.only(bottom: 8),
                                  child: CheckboxListTile(
                                    activeColor: const Color(0xFF2563EB),
                                    checkColor: Colors.white,
                                    value: isChecked,
                                    title: Text(
                                      name,
                                      style: TextStyle(
                                        fontWeight: FontWeight.bold,
                                        fontSize: 14,
                                        color: textColor,
                                      ),
                                    ),
                                    subtitle: Text(
                                      email,
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: textMuted,
                                      ),
                                    ),
                                    onChanged: (bool? checked) {
                                      setState(() {
                                        if (checked == true) {
                                          _selectedTechnicianIds.add(techId);
                                        } else {
                                          _selectedTechnicianIds.remove(techId);
                                        }
                                      });
                                    },
                                  ),
                                );
                              },
                            ),
                          const SizedBox(height: 24),

                          Text(
                            l10n.selectToolsOptional,
                            style: TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.bold,
                              color: textColor,
                            ),
                          ),
                          const SizedBox(height: 8),
                          if (_allTools.isEmpty)
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.all(16),
                              decoration: BoxDecoration(
                                color: cardColor,
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(
                                  color: dividerColor.withValues(alpha: 0.15),
                                ),
                              ),
                              child: Text(
                                l10n.noToolsFound,
                                style: TextStyle(
                                  color: textMuted,
                                  fontSize: 13,
                                ),
                                textAlign: TextAlign.center,
                              ),
                            )
                          else
                            ListView.builder(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: _allTools.length,
                              itemBuilder: (context, index) {
                                final tool = _allTools[index];
                                final toolId = tool['id'] as int;
                                final name = tool['name'] ?? '';
                                final code = tool['code'] ?? '';
                                final type = tool['type'] ?? 'consumable';
                                final unit = tool['unit'] ?? 'pcs';
                                final stockQty =
                                    (tool['stock_quantity'] as num?)
                                        ?.toDouble() ??
                                    0.0;
                                final condition = tool['condition'] ?? 'good';

                                final isSelected = _selectedToolsQuantities
                                    .containsKey(toolId);
                                final double currentQty =
                                    _selectedToolsQuantities[toolId] ?? 1.0;

                                return Card(
                                  color: cardColor,
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                    side: BorderSide(
                                      color:
                                          isSelected
                                              ? const Color(0xFF10B981)
                                              : dividerColor.withValues(
                                                alpha: 0.15,
                                              ),
                                      width: isSelected ? 1.5 : 1,
                                    ),
                                  ),
                                  margin: const EdgeInsets.only(bottom: 8),
                                  child: Padding(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 8,
                                      vertical: 8,
                                    ),
                                    child: Column(
                                      children: [
                                        CheckboxListTile(
                                          activeColor: const Color(0xFF10B981),
                                          checkColor: Colors.white,
                                          contentPadding: EdgeInsets.zero,
                                          value: isSelected,
                                          title: Text(
                                            name,
                                            style: TextStyle(
                                              fontWeight: FontWeight.bold,
                                              fontSize: 14,
                                              color: textColor,
                                            ),
                                          ),
                                          subtitle: Text(
                                            'Code: $code | Type: $type | Cond: $condition',
                                            style: TextStyle(
                                              fontSize: 11,
                                              color: textMuted,
                                            ),
                                          ),
                                          onChanged: (bool? checked) {
                                            setState(() {
                                              if (checked == true) {
                                                _selectedToolsQuantities[toolId] =
                                                    1.0;
                                              } else {
                                                _selectedToolsQuantities.remove(
                                                  toolId,
                                                );
                                              }
                                            });
                                          },
                                        ),
                                        if (isSelected) ...[
                                          const Divider(),
                                          Padding(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 8.0,
                                              vertical: 4.0,
                                            ),
                                            child: Row(
                                              mainAxisAlignment:
                                                  MainAxisAlignment
                                                      .spaceBetween,
                                              children: [
                                                Text(
                                                  '${l10n.quantityToUse} ($unit):',
                                                  style: TextStyle(
                                                    fontSize: 12,
                                                    color: textColor,
                                                  ),
                                                ),
                                                Row(
                                                  children: [
                                                    IconButton(
                                                      icon: const Icon(
                                                        Icons
                                                            .remove_circle_outline,
                                                        color: Colors.red,
                                                        size: 22,
                                                      ),
                                                      onPressed: () {
                                                        if (currentQty > 1) {
                                                          setState(() {
                                                            _selectedToolsQuantities[toolId] =
                                                                currentQty - 1;
                                                          });
                                                        }
                                                      },
                                                    ),
                                                    Text(
                                                      currentQty
                                                          .toStringAsFixed(0),
                                                      style: TextStyle(
                                                        fontSize: 14,
                                                        fontWeight:
                                                            FontWeight.bold,
                                                        color: textColor,
                                                      ),
                                                    ),
                                                    IconButton(
                                                      icon: const Icon(
                                                        Icons
                                                            .add_circle_outline,
                                                        color: Colors.green,
                                                        size: 22,
                                                      ),
                                                      onPressed: () {
                                                        if (type ==
                                                                'consumable' &&
                                                            currentQty >=
                                                                stockQty) {
                                                          ScaffoldMessenger.of(
                                                            context,
                                                          ).showSnackBar(
                                                            SnackBar(
                                                              content: Text(
                                                                l10n.notEnoughStock(stockQty.toStringAsFixed(0), unit),
                                                              ),
                                                              backgroundColor:
                                                                  Colors.orange,
                                                            ),
                                                          );
                                                          return;
                                                        }
                                                        setState(() {
                                                          _selectedToolsQuantities[toolId] =
                                                              currentQty + 1;
                                                        });
                                                      },
                                                    ),
                                                  ],
                                                ),
                                              ],
                                            ),
                                          ),
                                          if (type == 'consumable')
                                            Padding(
                                              padding: const EdgeInsets.only(
                                                left: 8.0,
                                                bottom: 8.0,
                                              ),
                                              child: Align(
                                                alignment: Alignment.centerLeft,
                                                child: Text(
                                                  l10n.stockAvailable(stockQty.toStringAsFixed(0), unit),
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    color: textMuted,
                                                  ),
                                                ),
                                              ),
                                            ),
                                        ],
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                          const SizedBox(height: 20),
                        ],
                      ),
                    ),
          ),

          if (_errorMessage == null && !_isLoading)
            SafeArea(
              top: false,
              child: Container(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
                color: cardColor,
                child: SizedBox(
                  width: double.infinity,
                  height: 48,
                  child: ElevatedButton(
                    onPressed: _submitDispatch,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF2563EB),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      l10n.saveAssignment,
                      style: const TextStyle(
                        color: Colors.white,
                        fontWeight: FontWeight.bold,
                        fontSize: 15,
                      ),
                    ),
                  ),
                ),
              ),
            ),
        ],
      ),
    );
  }
}
