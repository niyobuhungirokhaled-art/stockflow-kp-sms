import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart' as launcher;
import '../services/apiservice.dart';
import '../services/order_notification_service.dart';
import '../models/external_order.dart';
import '../widgets/report_bottom_nav_bar.dart';

class ExternalOrdersPage extends StatefulWidget {
  const ExternalOrdersPage({super.key});

  @override
  State<ExternalOrdersPage> createState() => _ExternalOrdersPageState();
}

class _ExternalOrdersPageState extends State<ExternalOrdersPage> {
  String _selectedStatus = 'all';
  bool _isLoading = true;
  String? _errorMessage;
  List<ExternalOrder> _orders = [];
  StorefrontSummary? _summary;
  String _searchQuery = '';
  DateTime? _selectedDate;
  final TextEditingController _searchController = TextEditingController();

  // Track expanded order cards
  final Set<int> _expandedOrderIds = {};
  
  // Track updating orders to prevent double clicks
  final Set<int> _updatingOrderIds = {};

  final List<Map<String, String>> _statusFilters = [
    {'key': 'all', 'label': 'All Orders'},
    {'key': 'pending', 'label': 'Pending'},
    {'key': 'processing', 'label': 'Processing'},
    {'key': 'completed', 'label': 'Completed'},
    {'key': 'cancelled', 'label': 'Cancelled'},
  ];

  static const Color _primaryGreen = Color(0xFF075E54); // WhatsApp Dark Green
  static const Color _whatsappAccent = Color(
    0xFF25D366,
  ); // WhatsApp Bright Green

  @override
  void initState() {
    super.initState();
    _loadOrders();
    OrderNotificationService().updateContext(context);
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadOrders() async {
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final result = await ApiService.fetchExternalOrders(
        status: _selectedStatus == 'all' ? null : _selectedStatus,
        date: _selectedDate != null ? DateFormat('yyyy-MM-dd').format(_selectedDate!) : null,
      );

      if (mounted) {
        setState(() {
          if (result.isSuccess && result.data != null) {
            _orders = result.data!.orders;
            _orders.sort((a, b) => b.createdAt.compareTo(a.createdAt)); // Sort by date descending
            _summary = result.data!.summary;
          } else {
            _errorMessage = result.message;
          }
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Unable to load orders. Check your connection.';
        });
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _updateStatus(
    int orderId,
    String? newStatus, {
    String? paymentStatus,
    String? orderNumber,
    double? totalAmount,
    bool isAlreadyPaid = false,
  }) async {
    if (_updatingOrderIds.contains(orderId)) return;

    bool refund = true;

    if (newStatus == 'cancelled') {
      final confirmCancel = await showDialog<bool>(
        context: context,
        builder: (dialogCtx) => AlertDialog(
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
          title: const Text(
            'Cancel Order',
            style: TextStyle(fontSize: 17, fontWeight: FontWeight.bold),
          ),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Are you sure you want to cancel order ${orderNumber ?? "#$orderId"}?'),
              if (isAlreadyPaid) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.orange.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: Colors.orange.withValues(alpha: 0.5)),
                  ),
                  child: const Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Icon(Icons.warning_amber_rounded, color: Colors.orange, size: 20),
                          SizedBox(width: 8),
                          Text('Payment already received.', style: TextStyle(fontWeight: FontWeight.bold, color: Colors.orange)),
                        ],
                      ),
                      SizedBox(height: 4),
                      Text('Cancelling this order will restore product stock and mark the payment as refunded.', style: TextStyle(fontSize: 12)),
                    ],
                  ),
                ),
              ],
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogCtx, false),
              child: const Text('Keep Order', style: TextStyle(color: Colors.grey)),
            ),
            ElevatedButton(
              onPressed: () => Navigator.pop(dialogCtx, true),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.red,
                foregroundColor: Colors.white,
              ),
              child: const Text('Cancel Order'),
            ),
          ],
        ),
      );

      if (confirmCancel != true || !mounted) return;
    } else if (paymentStatus == 'paid') {
      final confirm = await showDialog<bool>(
        context: context,
        builder:
            (dialogCtx) => AlertDialog(
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
              ),
              title: const Row(
                children: [
                  Icon(Icons.payments_outlined, color: Color(0xFF10B981)),
                  SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Confirm Order Payment',
                      style: TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ],
              ),
              content: Text(
                'Do you confirm that order ${orderNumber ?? "#$orderId"} has been paid a total of ${_formatMoney(totalAmount ?? 0)}?\n\n'
                'This payment will be officially recorded in the POS system and product stock will decrease.',
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(dialogCtx, false),
                  child: const Text(
                    'Cancel',
                    style: TextStyle(color: Colors.grey),
                  ),
                ),
                ElevatedButton.icon(
                  onPressed: () => Navigator.pop(dialogCtx, true),
                  icon: const Icon(Icons.check_circle_rounded, size: 18),
                  label: const Text('Confirm Payment'),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF10B981),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                  ),
                ),
              ],
            ),
      );

      if (confirm != true || !mounted) return;
    }

    setState(() {
      _updatingOrderIds.add(orderId);
    });

    final nav = ScaffoldMessenger.of(context);
    nav.showSnackBar(
      SnackBar(
        content: Row(
          children: [
            const SizedBox(
              width: 16,
              height: 16,
              child: CircularProgressIndicator(
                strokeWidth: 2,
                color: Colors.white,
              ),
            ),
            const SizedBox(width: 12),
            Text(
              paymentStatus == 'paid'
                  ? 'Recording order payment...'
                  : 'Changing order status...',
            ),
          ],
        ),
        duration: const Duration(seconds: 2),
      ),
    );

    final res = await ApiService.updateOrderStatus(
      orderId,
      newStatus,
      paymentStatus: paymentStatus,
      refund: refund,
    );

    if (mounted) {
      setState(() {
        _updatingOrderIds.remove(orderId);
      });
      
      if (res.isSuccess) {
        nav.showSnackBar(
          SnackBar(
            content: Text(
              paymentStatus == 'paid'
                  ? 'Payment for order #${orderNumber ?? orderId} successfully recorded!'
                  : 'Order #${orderNumber ?? orderId} successfully updated!',
            ),
            backgroundColor: _whatsappAccent,
          ),
        );
        _loadOrders();
      } else {
        nav.showSnackBar(
          SnackBar(
            content: Text(res.message ?? 'Failed to update order status'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  void _deleteOrder(int orderId, String? orderNumber) async {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final dialogBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final textColor = isDark ? Colors.white : const Color(0xFF0F172A);

    final confirm = await showDialog<bool>(
      context: context,
      builder:
          (dialogCtx) => AlertDialog(
            backgroundColor: dialogBg,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            title: Row(
              children: [
                const Icon(Icons.warning_amber_rounded, color: Colors.red, size: 28),
                const SizedBox(width: 8),
                Text('Delete Order', style: TextStyle(color: textColor, fontWeight: FontWeight.bold)),
              ],
            ),
            content: Text(
              'Are you sure you want to completely delete order #${orderNumber ?? orderId}? This action cannot be undone.',
              style: TextStyle(color: textColor),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogCtx, false),
                child: Text('Cancel', style: TextStyle(color: isDark ? Colors.grey[400] : Colors.grey[700])),
              ),
              ElevatedButton.icon(
                onPressed: () => Navigator.pop(dialogCtx, true),
                icon: const Icon(Icons.delete_forever_rounded, size: 18),
                label: const Text('Delete'),
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.red.shade600,
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ],
          ),
    );

    if (confirm != true || !mounted) return;

    setState(() {
      _updatingOrderIds.add(orderId);
    });

    final nav = ScaffoldMessenger.of(context);
    nav.showSnackBar(
      SnackBar(
        content: Row(
          children: const [
            SizedBox(
              width: 16, height: 16,
              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
            ),
            SizedBox(width: 12),
            Text('Deleting order...'),
          ],
        ),
        duration: const Duration(seconds: 2),
      ),
    );

    final res = await ApiService.deleteOrder(orderId);

    if (mounted) {
      setState(() {
        _updatingOrderIds.remove(orderId);
      });
      
      if (res.isSuccess) {
        nav.showSnackBar(
          SnackBar(
            content: Text('Order #${orderNumber ?? orderId} deleted successfully!'),
            backgroundColor: const Color(0xFF10B981),
          ),
        );
        _loadOrders();
      } else {
        nav.showSnackBar(
          SnackBar(
            content: Text(res.message ?? 'Failed to delete order'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  void _callCustomer(String phone) async {
    final cleanPhone = phone.replaceAll(RegExp(r'[^0-9+]'), '');
    final uri = Uri.parse('tel:$cleanPhone');
    try {
      if (!await launcher.launchUrl(uri)) {
        throw Exception('Could not launch phone app');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Could not open Phone app.'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  void _whatsappCustomer(
    String phone,
    String orderNum,
    String customerName,
  ) async {
    final cleanPhone = phone.replaceAll(RegExp(r'[^0-9]'), '');
    final formattedPhone =
        cleanPhone.startsWith('0')
            ? '255${cleanPhone.substring(1)}'
            : cleanPhone;
    final text = Uri.encodeComponent(
      'Hello $customerName! We have received your order $orderNum. Thank you for shopping with us!',
    );
    final uri = Uri.parse('https://wa.me/$formattedPhone?text=$text');
    try {
      if (!await launcher.launchUrl(
        uri,
        mode: launcher.LaunchMode.externalApplication,
      )) {
        throw Exception('Could not launch WhatsApp');
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('WhatsApp could not be opened. Ensure it is installed.'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  void _copyToClipboard(String text, String label) {
    Clipboard.setData(ClipboardData(text: text));
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('$label copied!'),
        duration: const Duration(seconds: 2),
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  Color _getStatusColor(String? status) {
    switch (status?.toLowerCase()) {
      case 'pending':
        return Colors.orange.shade700;
      case 'processing':
        return Colors.blue.shade700;
      case 'completed':
        return const Color(0xFF10B981); // Emerald Green
      case 'cancelled':
        return Colors.red.shade600;
      default:
        return Colors.grey.shade600;
    }
  }

  String _formatMoney(dynamic amount) {
    final double val = double.tryParse(amount.toString()) ?? 0.0;
    final formatter = NumberFormat('#,##0', 'en_US');
    return 'TZS ${formatter.format(val)}';
  }

  double get _totalRevenue {
    return _summary?.todaysRevenue ?? 0.0;
  }
  
  double get _totalSales {
    return _summary?.totalSales ?? 0.0;
  }
  
  double get _pendingAmount {
    return _summary?.pendingAmount ?? 0.0;
  }
  
  int get _ordersToday {
    return _summary?.ordersToday ?? 0;
  }

  List<ExternalOrder> get _filteredOrders {
    if (_searchQuery.trim().isEmpty) return _orders;
    final query = _searchQuery.toLowerCase();
    return _orders.where((order) {
      final orderNumber = order.orderNumber.toLowerCase();
      final customerName = order.customerName.toLowerCase();
      final customerPhone = order.customerPhone.toLowerCase();
      return orderNumber.contains(query) ||
          customerName.contains(query) ||
          customerPhone.contains(query);
    }).toList();
  }

  Map<String, int> get _statusCounts {
    return {
      'all': _summary?.allCount ?? 0,
      'pending': _summary?.pendingCount ?? 0,
      'processing': _summary?.processingCount ?? 0,
      'completed': _summary?.completedCount ?? 0,
      'cancelled': _summary?.cancelledCount ?? 0,
    };
  }

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final scaffoldBg =
        isDark ? const Color(0xFF0F172A) : const Color(0xFFF8FAFC);
    final surfaceBg = isDark ? const Color(0xFF1E293B) : Colors.white;
    final cardBorderColor =
        isDark ? const Color(0xFF334155) : const Color(0xFFE2E8F0);
    final textColorPrimary =
        isDark ? const Color(0xFFF8FAFC) : const Color(0xFF0F172A);
    final textColorSecondary =
        isDark ? const Color(0xFF94A3B8) : const Color(0xFF64748B);
    final innerBoxBg =
        isDark ? const Color(0xFF0F172A) : const Color(0xFFF1F5F9);
    final searchFieldBg =
        isDark ? const Color(0xFF334155) : const Color(0xFFF1F5F9);

    final displayOrders = _filteredOrders;

    return Scaffold(
      backgroundColor: scaffoldBg,
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: const [
            Text(
              'Online Storefront Orders',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            Text(
              'Online orders placed by customers',
              style: TextStyle(fontSize: 10, fontWeight: FontWeight.normal),
            ),
          ],
        ),
        backgroundColor: _primaryGreen,
        foregroundColor: Colors.white,
        elevation: 0,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _loadOrders,
            tooltip: 'Refresh Orders',
          ),
        ],
      ),
      bottomNavigationBar: const ReportBottomNavBar(
        activeIndex: 4,
        useMainTabs: true,
      ),
      body: Column(
        children: [
          // Storefront Revenue & Orders Summary Card
          if (!_isLoading && _orders.isNotEmpty)
            Container(
              margin: const EdgeInsets.fromLTRB(12, 10, 12, 4),
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors:
                      isDark
                          ? [const Color(0xFF064E3B), const Color(0xFF0F5132)]
                          : [const Color(0xFF075E54), const Color(0xFF128C7E)],
                ),
                borderRadius: BorderRadius.circular(14),
                boxShadow: [
                  BoxShadow(
                    color: const Color(0xFF075E54).withValues(alpha: 0.2),
                    blurRadius: 6,
                    offset: const Offset(0, 3),
                  ),
                ],
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'TODAY\'S ORDERS',
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color: Colors.white.withValues(alpha: 0.8),
                          letterSpacing: 1.0,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            '$_ordersToday',
                            style: const TextStyle(
                              fontSize: 28,
                              fontWeight: FontWeight.w900,
                              color: Colors.white,
                              height: 1.0,
                            ),
                          ),
                          const SizedBox(width: 6),
                          Padding(
                            padding: const EdgeInsets.only(bottom: 4.0),
                            child: Text(
                              'Orders',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                                color: Colors.white.withValues(alpha: 0.9),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.15),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.local_mall_rounded,
                      size: 28,
                      color: Color(0xFF34D399),
                    ),
                  ),
                ],
              ),
            ),

          // Search & Filter Header Container
          Container(
            color: surfaceBg,
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
            child: Column(
              children: [
                Row(
                  children: [
                    // Search Input Field
                    Expanded(
                      child: Container(
                        height: 42,
                  decoration: BoxDecoration(
                    color: searchFieldBg,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: cardBorderColor),
                  ),
                  child: TextField(
                    controller: _searchController,
                    onChanged: (val) {
                      setState(() {
                        _searchQuery = val;
                      });
                    },
                    style: TextStyle(fontSize: 12, color: textColorPrimary),
                    decoration: InputDecoration(
                      hintText: 'Search orders, name or phone number...',
                      hintStyle: TextStyle(
                        fontSize: 11,
                        color: textColorSecondary,
                      ),
                      prefixIcon: Icon(
                        Icons.search_rounded,
                        size: 20,
                        color: textColorSecondary,
                      ),
                      suffixIcon:
                          _searchQuery.isNotEmpty
                              ? IconButton(
                                icon: Icon(
                                  Icons.clear_rounded,
                                  size: 18,
                                  color: textColorSecondary,
                                ),
                                onPressed: () {
                                  _searchController.clear();
                                  setState(() {
                                    _searchQuery = '';
                                  });
                                },
                              )
                              : null,
                      border: InputBorder.none,
                      contentPadding: const EdgeInsets.symmetric(vertical: 10),
                    ),
                  ),
                ),
                ),
                const SizedBox(width: 8),
                // Date Picker Button
                InkWell(
                  onTap: () async {
                    final picked = await showDatePicker(
                      context: context,
                      initialDate: _selectedDate ?? DateTime.now(),
                      firstDate: DateTime(2020),
                      lastDate: DateTime(2100),
                    );
                    if (picked != null) {
                      setState(() {
                        _selectedDate = picked;
                      });
                      _loadOrders();
                    }
                  },
                  borderRadius: BorderRadius.circular(12),
                  child: Container(
                    height: 42,
                    padding: const EdgeInsets.symmetric(horizontal: 10),
                    decoration: BoxDecoration(
                      color: _selectedDate != null ? const Color(0xFF075E54).withValues(alpha: 0.1) : searchFieldBg,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: _selectedDate != null ? const Color(0xFF075E54) : cardBorderColor),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          Icons.calendar_month_rounded,
                          color: _selectedDate != null ? const Color(0xFF075E54) : textColorSecondary,
                          size: 20,
                        ),
                        if (_selectedDate != null) ...[
                          const SizedBox(width: 4),
                          Text(
                            DateFormat('dd MMM').format(_selectedDate!),
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF075E54),
                            ),
                          ),
                          const SizedBox(width: 4),
                          GestureDetector(
                            onTap: () {
                              setState(() {
                                _selectedDate = null;
                              });
                              _loadOrders();
                            },
                            child: const Icon(Icons.close_rounded, size: 14, color: Color(0xFF075E54)),
                          ),
                        ]
                      ],
                    ),
                  ),
                ),
              ],
            ),
                const SizedBox(height: 8),

                // Status Filter Chips
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children:
                        _statusFilters.map((filter) {
                          final key = filter['key']!;
                          final isSelected = _selectedStatus == key;
                          final count = _statusCounts[key] ?? 0;

                          return Padding(
                            padding: const EdgeInsets.only(right: 8.0),
                            child: FilterChip(
                              selected: isSelected,
                              label: Text(
                                '${filter['label']!} ($count)',
                                style: TextStyle(
                                  fontWeight:
                                      isSelected
                                          ? FontWeight.bold
                                          : FontWeight.w500,
                                  color:
                                      isSelected
                                          ? Colors.white
                                          : (isDark
                                              ? Colors.grey.shade300
                                              : const Color(0xFF475569)),
                                  fontSize: 11,
                                ),
                              ),
                              selectedColor:
                                  isDark
                                      ? const Color(0xFF059669)
                                      : _primaryGreen,
                              backgroundColor:
                                  isDark
                                      ? const Color(0xFF334155)
                                      : const Color(0xFFF1F5F9),
                              checkmarkColor: Colors.white,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(20),
                                side: BorderSide(
                                  color:
                                      isSelected
                                          ? Colors.transparent
                                          : (isDark
                                              ? const Color(0xFF475569)
                                              : const Color(0xFFCBD5E1)),
                                ),
                              ),
                              onSelected: (selected) {
                                if (selected) {
                                  setState(() {
                                    _selectedStatus = key;
                                  });
                                  _loadOrders();
                                }
                              },
                            ),
                          );
                        }).toList(),
                  ),
                ),
              ],
            ),
          ),

          // Orders List Body
          Expanded(
            child:
                _isLoading
                    ? Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          CircularProgressIndicator(
                            color:
                                isDark
                                    ? const Color(0xFF34D399)
                                    : _primaryGreen,
                          ),
                          const SizedBox(height: 12),
                          Text(
                            'Loading online orders...',
                            style: TextStyle(
                              color: textColorSecondary,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ],
                      ),
                    )
                    : _errorMessage != null
                    ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24.0),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              Icons.error_outline_rounded,
                              size: 48,
                              color: Colors.red.shade400,
                            ),
                            const SizedBox(height: 12),
                            Text(
                              _errorMessage!,
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                fontWeight: FontWeight.bold,
                                color: textColorPrimary,
                              ),
                            ),
                            const SizedBox(height: 16),
                            ElevatedButton.icon(
                              onPressed: _loadOrders,
                              icon: const Icon(Icons.refresh_rounded),
                              label: const Text('Try Again'),
                              style: ElevatedButton.styleFrom(
                                backgroundColor: _primaryGreen,
                                foregroundColor: Colors.white,
                              ),
                            ),
                          ],
                        ),
                      ),
                    )
                    : displayOrders.isEmpty
                    ? Center(
                      child: Padding(
                        padding: const EdgeInsets.all(24.0),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Container(
                              padding: const EdgeInsets.all(20),
                              decoration: BoxDecoration(
                                color:
                                    isDark
                                        ? const Color(0xFF064E3B)
                                        : Colors.green.shade50,
                                shape: BoxShape.circle,
                              ),
                              child: Icon(
                                Icons.shopping_bag_outlined,
                                size: 48,
                                color:
                                    isDark
                                        ? const Color(0xFF34D399)
                                        : _primaryGreen,
                              ),
                            ),
                            const SizedBox(height: 16),
                            Text(
                              'No Orders Found',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: textColorPrimary,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              _searchQuery.isNotEmpty
                                  ? 'No order matches "$_searchQuery".'
                                  : _selectedStatus == 'all'
                                  ? 'New online orders will appear here.'
                                  : 'No orders in "${_selectedStatus.toUpperCase()}" status.',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                fontSize: 13,
                                color: textColorSecondary,
                              ),
                            ),
                          ],
                        ),
                      ),
                    )
                    : RefreshIndicator(
                      onRefresh: _loadOrders,
                      color: isDark ? const Color(0xFF34D399) : _primaryGreen,
                      child: ListView.builder(
                        padding: const EdgeInsets.all(12),
                        itemCount: displayOrders.length,
                        itemBuilder: (context, index) {
                          final order = displayOrders[index];
                          final orderId = order.id;
                          final orderNumber = order.orderNumber;
                          final status = order.status;
                          final paymentStatus = order.paymentStatus;
                          final isPaid = order.isPaid;
                          final customerName = order.customerName;
                          final customerPhone = order.customerPhone;
                          final totalAmount = order.totalAmount;
                          final paymentMethod = order.paymentMethod;
                          final transactionId = order.transactionId;
                          final deliveryMethod = order.deliveryMethod;
                          final deliveryFee = order.deliveryFee;
                          final items = order.items;
                          final isExpanded = _expandedOrderIds.contains(orderId);
                          final displayedItems = isExpanded ? items : items.take(2).toList();
                          final createdAt = order.formattedCreatedAt;
                          final statusColor = _getStatusColor(status);
                          final bool isNewOrder = status == 'pending' && !isExpanded;

                          return Card(
                            margin: const EdgeInsets.only(bottom: 12),
                            elevation: isDark ? 0 : 2,
                            color: surfaceBg,
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(16),
                              side: BorderSide(
                                color: cardBorderColor,
                                width: 1,
                              ),
                            ),
                            child: InkWell(
                              onTap: () {
                                setState(() {
                                  if (isExpanded) {
                                    _expandedOrderIds.remove(orderId);
                                  } else {
                                    _expandedOrderIds.add(orderId);
                                  }
                                });
                              },
                              borderRadius: BorderRadius.circular(16),
                              child: Padding(
                                padding: const EdgeInsets.all(14.0),
                                child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  // Header Row: Order Number & Status Badges
                                  Row(
                                    mainAxisAlignment:
                                        MainAxisAlignment.spaceBetween,
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Row(
                                              children: [
                                                Flexible(
                                                  child: Text(
                                                    orderNumber,
                                                    style: TextStyle(
                                                      fontWeight: FontWeight.bold,
                                                      fontSize: 11,
                                                      color: textColorPrimary,
                                                    ),
                                                    overflow: TextOverflow.ellipsis,
                                                  ),
                                                ),
                                                if (isNewOrder) ...[
                                                  const SizedBox(width: 8),
                                                  Container(
                                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                                    decoration: BoxDecoration(
                                                      color: Colors.red.shade600,
                                                      borderRadius: BorderRadius.circular(4),
                                                    ),
                                                    child: const Text(
                                                      'NEW',
                                                      style: TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.bold),
                                                    ),
                                                  ),
                                                ],
                                              ],
                                            ),
                                            const SizedBox(height: 2),
                                            Text(
                                              createdAt,
                                              style: TextStyle(
                                                fontSize: 10,
                                                color: textColorSecondary,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                      Wrap(
                                        spacing: 4,
                                        runSpacing: 4,
                                        alignment: WrapAlignment.end,
                                        crossAxisAlignment:
                                            WrapCrossAlignment.center,
                                        children: [
                                          // Payment Status Badge
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 7,
                                              vertical: 3,
                                            ),
                                            decoration: BoxDecoration(
                                              color:
                                                  isPaid
                                                      ? const Color(
                                                        0xFF10B981,
                                                      ).withValues(
                                                        alpha:
                                                            isDark
                                                                ? 0.25
                                                                : 0.12,
                                                      )
                                                      : const Color(
                                                        0xFFF59E0B,
                                                      ).withValues(
                                                        alpha:
                                                            isDark
                                                                ? 0.25
                                                                : 0.12,
                                                      ),
                                              borderRadius:
                                                  BorderRadius.circular(20),
                                              border: Border.all(
                                                color:
                                                    isPaid
                                                        ? const Color(
                                                          0xFF10B981,
                                                        ).withValues(
                                                          alpha:
                                                              isDark
                                                                  ? 0.5
                                                                  : 0.3,
                                                        )
                                                        : const Color(
                                                          0xFFF59E0B,
                                                        ).withValues(
                                                          alpha:
                                                              isDark
                                                                  ? 0.5
                                                                  : 0.3,
                                                        ),
                                              ),
                                            ),
                                            child: Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                Icon(
                                                  isPaid
                                                      ? Icons
                                                          .check_circle_rounded
                                                      : Icons.pending_rounded,
                                                  size: 10,
                                                  color:
                                                      isPaid
                                                          ? const Color(
                                                            0xFF10B981,
                                                          )
                                                          : const Color(
                                                            0xFFF59E0B,
                                                          ),
                                                ),
                                                const SizedBox(width: 3),
                                                Text(
                                                  isPaid ? 'PAID' : 'UNPAID',
                                                  style: TextStyle(
                                                    color:
                                                        isPaid
                                                            ? const Color(
                                                              0xFF10B981,
                                                            )
                                                            : const Color(
                                                              0xFFF59E0B,
                                                            ),
                                                    fontWeight: FontWeight.w900,
                                                    fontSize: 9,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                          // Order Status Badge
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 7,
                                              vertical: 3,
                                            ),
                                            decoration: BoxDecoration(
                                              color: statusColor.withValues(
                                                alpha: isDark ? 0.25 : 0.12,
                                              ),
                                              borderRadius:
                                                  BorderRadius.circular(20),
                                              border: Border.all(
                                                color: statusColor.withValues(
                                                  alpha: isDark ? 0.5 : 0.3,
                                                ),
                                              ),
                                            ),
                                            child: Text(
                                              status.toUpperCase(),
                                              style: TextStyle(
                                                color:
                                                    isDark &&
                                                            status ==
                                                                'completed'
                                                        ? const Color(
                                                          0xFF34D399,
                                                        )
                                                        : statusColor,
                                                fontWeight: FontWeight.w900,
                                                fontSize: 9,
                                              ),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),

                                    if (!isExpanded) ...[
                                      const SizedBox(height: 12),
                                      Row(
                                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                        children: [
                                          Expanded(
                                            child: Text(
                                              customerName,
                                              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: textColorPrimary),
                                              overflow: TextOverflow.ellipsis,
                                            ),
                                          ),
                                          Text(
                                            _formatMoney(totalAmount),
                                            style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14, color: isDark ? const Color(0xFF34D399) : _primaryGreen),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 8),
                                      Center(
                                        child: Icon(Icons.keyboard_arrow_down_rounded, color: textColorSecondary, size: 22),
                                      ),
                                    ],

                                    if (isExpanded) ...[
                                      Divider(height: 20, color: cardBorderColor),

                                  // Customer Info & WhatsApp Chat Button
                                  Row(
                                    children: [
                                      Icon(
                                        Icons.person_outline_rounded,
                                        size: 18,
                                        color: textColorSecondary,
                                      ),
                                      const SizedBox(width: 8),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              customerName,
                                              style: TextStyle(
                                                fontWeight: FontWeight.bold,
                                                fontSize: 12,
                                                color: textColorPrimary,
                                              ),
                                              overflow: TextOverflow.ellipsis,
                                            ),
                                            if (customerPhone.isNotEmpty)
                                              Text(
                                                customerPhone,
                                                style: TextStyle(
                                                  fontSize: 10,
                                                  color: textColorSecondary,
                                                ),
                                                overflow: TextOverflow.ellipsis,
                                              ),
                                          ],
                                        ),
                                      ),
                                      if (customerPhone.isNotEmpty) ...[
                                        const SizedBox(width: 6),
                                        IconButton(
                                          icon: const Icon(
                                            Icons.phone_in_talk_rounded,
                                            size: 18,
                                          ),
                                          color:
                                              isDark
                                                  ? const Color(0xFF60A5FA)
                                                  : Colors.blue.shade700,
                                          padding: const EdgeInsets.all(6),
                                          constraints: const BoxConstraints(),
                                          onPressed:
                                              () =>
                                                  _callCustomer(customerPhone),
                                          tooltip: 'Call',
                                        ),
                                        const SizedBox(width: 8),
                                        InkWell(
                                          onTap:
                                              () => _whatsappCustomer(
                                                customerPhone,
                                                orderNumber,
                                                customerName,
                                              ),
                                          borderRadius: BorderRadius.circular(
                                            20,
                                          ),
                                          child: Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 10,
                                              vertical: 6,
                                            ),
                                            decoration: BoxDecoration(
                                              color: _whatsappAccent,
                                              borderRadius:
                                                  BorderRadius.circular(20),
                                              boxShadow: [
                                                BoxShadow(
                                                  color: _whatsappAccent
                                                      .withValues(alpha: 0.3),
                                                  blurRadius: 4,
                                                  offset: const Offset(0, 2),
                                                ),
                                              ],
                                            ),
                                            child: const Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                Icon(
                                                  Icons
                                                      .chat_bubble_outline_rounded,
                                                  size: 13,
                                                  color: Colors.white,
                                                ),
                                                SizedBox(width: 4),
                                                Text(
                                                  'WhatsApp',
                                                  style: TextStyle(
                                                    color: Colors.white,
                                                    fontWeight: FontWeight.bold,
                                                    fontSize: 10,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        ),
                                      ],
                                    ],
                                  ),

                                  const SizedBox(height: 12),
                                  
                                  // Payment & Delivery Details (Simplified)
                                  Row(
                                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                    children: [
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            children: [
                                              Icon(Icons.payment_rounded, size: 14, color: textColorSecondary),
                                              const SizedBox(width: 4),
                                              Text(
                                                paymentMethod.toUpperCase(),
                                                style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: textColorPrimary),
                                              ),
                                            ],
                                          ),
                                          if (transactionId != null && transactionId.isNotEmpty) ...[
                                            const SizedBox(height: 2),
                                            Text(
                                              'Txn: $transactionId',
                                              style: TextStyle(fontSize: 10, color: textColorSecondary),
                                            ),
                                          ],
                                        ],
                                      ),
                                      Column(
                                        crossAxisAlignment: CrossAxisAlignment.end,
                                        children: [
                                          Row(
                                            children: [
                                              Text(
                                                deliveryMethod.toUpperCase(),
                                                style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: textColorPrimary),
                                              ),
                                              const SizedBox(width: 4),
                                              Icon(Icons.local_shipping_rounded, size: 14, color: textColorSecondary),
                                            ],
                                          ),
                                          if (deliveryFee > 0) ...[
                                            const SizedBox(height: 2),
                                            Text(
                                              '+ ${_formatMoney(deliveryFee)}',
                                              style: TextStyle(fontSize: 10, color: textColorSecondary),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ],
                                  ),

                                  const SizedBox(height: 12),
                                  Divider(height: 1, color: cardBorderColor.withValues(alpha: 0.3)),
                                  const SizedBox(height: 12),

                                  // Items List Summary (Simplified)
                                  if (items.isNotEmpty) ...[
                                    Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        ...displayedItems.map((item) {
                                          final productName = item['product']?['name'] ?? item['name'] ?? 'Product';
                                          final qty = item['quantity'] ?? 1;
                                          final itemPrice = item['unit_price'] ?? item['price'] ?? 0;
                                          final subtotal = (double.tryParse(itemPrice.toString()) ?? 0.0) * (int.tryParse(qty.toString()) ?? 1);

                                          return Padding(
                                            padding: const EdgeInsets.symmetric(vertical: 2.0),
                                            child: Row(
                                              children: [
                                                Text(
                                                  '${qty}x',
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    fontWeight: FontWeight.bold,
                                                    color: isDark ? const Color(0xFF34D399) : _primaryGreen,
                                                  ),
                                                ),
                                                const SizedBox(width: 8),
                                                Expanded(
                                                  child: Text(
                                                    productName,
                                                    style: TextStyle(
                                                      fontSize: 12,
                                                      fontWeight: FontWeight.w500,
                                                      color: textColorPrimary,
                                                    ),
                                                    overflow: TextOverflow.ellipsis,
                                                  ),
                                                ),
                                                const SizedBox(width: 8),
                                                Text(
                                                  _formatMoney(subtotal > 0 ? subtotal : itemPrice),
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    fontWeight: FontWeight.w600,
                                                    color: textColorSecondary,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          );
                                        }),
                                      ],
                                    ),
                                  ],

                                  const SizedBox(height: 12),

                                  // Total Price & Actions (Using Wrap to prevent RenderFlex overflow)
                                  Wrap(
                                    alignment: WrapAlignment.spaceBetween,
                                    crossAxisAlignment:
                                        WrapCrossAlignment.center,
                                    spacing: 12,
                                    runSpacing: 10,
                                    children: [
                                      Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Text(
                                            'Total Payment',
                                            style: TextStyle(
                                              fontSize: 11,
                                              color: textColorSecondary,
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                          Text(
                                            _formatMoney(totalAmount),
                                            style: TextStyle(
                                              fontWeight: FontWeight.w900,
                                              fontSize: 17,
                                              color:
                                                  isDark
                                                      ? const Color(0xFF34D399)
                                                      : _primaryGreen,
                                            ),
                                          ),
                                        ],
                                      ),
                                      Wrap(
                                        spacing: 8,
                                        runSpacing: 8,
                                        alignment: WrapAlignment.end,
                                        children: [
                                          if (!isPaid && status != 'cancelled')
                                            ElevatedButton.icon(
                                              onPressed:
                                                  () => _updateStatus(
                                                    orderId,
                                                    null,
                                                    paymentStatus: 'paid',
                                                    orderNumber: orderNumber,
                                                    totalAmount:
                                                        double.tryParse(
                                                          totalAmount
                                                              .toString(),
                                                        ) ??
                                                        0,
                                                  ),
                                              icon: const Icon(
                                                Icons.payments_rounded,
                                                size: 16,
                                              ),
                                              label: const Text('Pay Order'),
                                              style: ElevatedButton.styleFrom(
                                                backgroundColor: const Color(
                                                  0xFF10B981,
                                                ),
                                                foregroundColor: Colors.white,
                                                elevation: 0,
                                                padding:
                                                    const EdgeInsets.symmetric(
                                                      horizontal: 14,
                                                      vertical: 10,
                                                    ),
                                                shape: RoundedRectangleBorder(
                                                  borderRadius:
                                                      BorderRadius.circular(10),
                                                ),
                                              ),
                                            ),
                                          if (status == 'pending')
                                            ElevatedButton.icon(
                                              onPressed:
                                                  () => _updateStatus(
                                                    orderId,
                                                    'processing',
                                                    orderNumber: orderNumber,
                                                  ),
                                              icon: const Icon(
                                                Icons
                                                    .check_circle_outline_rounded,
                                                size: 16,
                                              ),
                                              label: const Text('Confirm'),
                                              style: ElevatedButton.styleFrom(
                                                backgroundColor:
                                                    _whatsappAccent,
                                                foregroundColor: Colors.white,
                                                elevation: 0,
                                                padding:
                                                    const EdgeInsets.symmetric(
                                                      horizontal: 14,
                                                      vertical: 10,
                                                    ),
                                                shape: RoundedRectangleBorder(
                                                  borderRadius:
                                                      BorderRadius.circular(10),
                                                ),
                                              ),
                                            )
                                          else if (status == 'processing')
                                            ElevatedButton.icon(
                                              onPressed:
                                                  () => _updateStatus(
                                                    orderId,
                                                    'completed',
                                                    paymentStatus:
                                                        isPaid ? null : 'paid',
                                                    orderNumber: orderNumber,
                                                    totalAmount:
                                                        double.tryParse(
                                                          totalAmount
                                                              .toString(),
                                                        ) ??
                                                        0,
                                                  ),
                                              icon: const Icon(
                                                Icons.done_all_rounded,
                                                size: 16,
                                              ),
                                              label: const Text('Complete'),
                                              style: ElevatedButton.styleFrom(
                                                backgroundColor: const Color(
                                                  0xFF0284C7,
                                                ),
                                                foregroundColor: Colors.white,
                                                elevation: 0,
                                                padding:
                                                    const EdgeInsets.symmetric(
                                                      horizontal: 14,
                                                      vertical: 10,
                                                    ),
                                                shape: RoundedRectangleBorder(
                                                  borderRadius:
                                                      BorderRadius.circular(10),
                                                ),
                                              ),
                                            ),
                                          if (status != 'cancelled' &&
                                              status != 'completed')
                                            OutlinedButton.icon(
                                              onPressed:
                                                  () => _updateStatus(
                                                    orderId,
                                                    'cancelled',
                                                    orderNumber: orderNumber,
                                                  ),
                                              icon: const Icon(
                                                Icons.close_rounded,
                                                size: 16,
                                              ),
                                              label: const Text('Cancel'),
                                              style: OutlinedButton.styleFrom(
                                                foregroundColor: Colors.red.shade400,
                                                side: BorderSide(
                                                  color: Colors.red.shade400.withValues(alpha: 0.5),
                                                ),
                                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                                shape: RoundedRectangleBorder(
                                                  borderRadius: BorderRadius.circular(10),
                                                ),
                                              ),
                                            ),
                                          if (status == 'pending' || status == 'cancelled')
                                            OutlinedButton.icon(
                                              onPressed: () => _deleteOrder(orderId, orderNumber),
                                              icon: const Icon(Icons.delete_forever_rounded, size: 16),
                                              label: const Text('Delete'),
                                              style: OutlinedButton.styleFrom(
                                                foregroundColor: Colors.red.shade600,
                                                side: BorderSide(color: Colors.red.shade600.withValues(alpha: 0.5)),
                                                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                                shape: RoundedRectangleBorder(
                                                  borderRadius: BorderRadius.circular(10),
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                    ],
                                  ],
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
    );
  }
}
