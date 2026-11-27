import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart' as launcher;
import '../screen/external_orders_page.dart';
import '../services/apiservice.dart';

class OrderNotificationService with WidgetsBindingObserver {
  static final OrderNotificationService _instance =
      OrderNotificationService._internal();
  factory OrderNotificationService() => _instance;
  OrderNotificationService._internal();

  Timer? _timer;
  int _lastSeenOrderId = 0;
  bool _isDialogOpen = false;
  BuildContext? _currentContext;
  final ValueNotifier<int> unreadCountNotifier = ValueNotifier<int>(0);
  final ValueNotifier<int> unreadChatCountNotifier = ValueNotifier<int>(0);

  void startListening(BuildContext context) async {
    _currentContext = context;
    WidgetsBinding.instance.removeObserver(this);
    WidgetsBinding.instance.addObserver(this);

    // Load last seen order id from SharedPreferences
    try {
      final prefs = await SharedPreferences.getInstance();
      _lastSeenOrderId = prefs.getInt('last_seen_storefront_order_id') ?? 0;
    } catch (_) {}

    _timer?.cancel();
    if (context.mounted) {
      _checkUnreadOrders(context);
    }

    _timer = Timer.periodic(const Duration(seconds: 4), (_) {
      final ctx = _currentContext ?? context;
      if (ctx.mounted) {
        _checkUnreadOrders(ctx);
      }
    });
  }

  void updateContext(BuildContext context) {
    _currentContext = context;
  }

  void stopListening() {
    WidgetsBinding.instance.removeObserver(this);
    _timer?.cancel();
    _timer = null;
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      // App resumed from background or reopened
      final ctx = _currentContext;
      if (ctx != null && ctx.mounted) {
        _checkUnreadOrders(ctx);
      }
    }
  }

  Future<void> _checkUnreadOrders(BuildContext context) async {
    try {
      final res = await ApiService.fetchUnreadOrdersCount();
      final count =
          res['unread_count'] is int
              ? res['unread_count'] as int
              : int.tryParse(res['unread_count'].toString()) ?? 0;

      unreadCountNotifier.value = count;

      final latestOrder = res['latest_order'];
      if (latestOrder != null && latestOrder is Map<String, dynamic>) {
        final orderId =
            latestOrder['id'] is int
                ? latestOrder['id'] as int
                : int.tryParse(latestOrder['id'].toString()) ?? 0;

        // Trigger popup if unread orders exist and order has not been acknowledged yet
        if (count > 0 && _lastSeenOrderId != orderId) {
          _lastSeenOrderId = orderId;
          try {
            final prefs = await SharedPreferences.getInstance();
            await prefs.setInt('last_seen_storefront_order_id', orderId);
          } catch (_) {}

          if (context.mounted) {
            _triggerOrderAlert(context, latestOrder);
          }
        } else if (_lastSeenOrderId == 0 && count > 0) {
          _lastSeenOrderId = orderId;
          try {
            final prefs = await SharedPreferences.getInstance();
            await prefs.setInt('last_seen_storefront_order_id', orderId);
          } catch (_) {}

          if (context.mounted) {
            _triggerOrderAlert(context, latestOrder);
          }
        }
      }
    } catch (_) {}
  }

  void _callCustomer(String phone) async {
    final cleanPhone = phone.replaceAll(RegExp(r'[^0-9+]'), '');
    final uri = Uri.parse('tel:$cleanPhone');
    try {
      await launcher.launchUrl(uri);
    } catch (_) {}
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
      'Habari $customerName! Tumepokea oda yako #$orderNum. Asante kwa kuagiza kupitia duka letu!',
    );
    final uri = Uri.parse('https://wa.me/$formattedPhone?text=$text');
    try {
      await launcher.launchUrl(
        uri,
        mode: launcher.LaunchMode.externalApplication,
      );
    } catch (_) {}
  }

  Future<void> _quickConfirmOrder(BuildContext context, int orderId) async {
    final res = await ApiService.updateOrderStatus(orderId, 'processing');
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            res.isSuccess
                ? 'Oda #$orderId imethibitishwa kikamilifu!'
                : (res.message ?? 'Imeshindwa kuthibitisha oda'),
          ),
          backgroundColor: res.isSuccess ? const Color(0xFF25D366) : Colors.red,
        ),
      );
    }
  }

  void _triggerOrderAlert(
    BuildContext context,
    Map<String, dynamic> orderData,
  ) {
    // 1. Audio and Haptic Feedback for incoming order
    HapticFeedback.heavyImpact();
    SystemSound.play(SystemSoundType.click);

    if (!context.mounted) return;

    final orderId =
        (orderData['id'] is int)
            ? orderData['id'] as int
            : int.tryParse(orderData['id'].toString()) ?? 0;
    final customerName = (orderData['customer_name'] ?? 'Mteja').toString();
    final customerPhone = (orderData['customer_phone'] ?? '').toString();
    final orderNum = (orderData['order_number'] ?? orderData['id']).toString();
    final amount =
        (orderData['formatted_amount'] ?? 'TZS ${orderData['total_amount']}')
            .toString();

    final isDark = Theme.of(context).brightness == Brightness.dark;

    final messenger = ScaffoldMessenger.of(context);
    messenger.hideCurrentSnackBar();
    messenger.showSnackBar(
      SnackBar(
        behavior: SnackBarBehavior.floating,
        margin: const EdgeInsets.fromLTRB(16, 0, 16, 24),
        elevation: 10,
        backgroundColor: isDark ? const Color(0xFF1E293B) : Colors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(
            color: isDark ? Colors.white12 : Colors.grey.shade200,
          ),
        ),
        duration: const Duration(seconds: 8),
        padding: const EdgeInsets.all(12),
        content: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: const BoxDecoration(
                color: Color(0xFF25D366), // WhatsApp Green
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.shopping_bag_rounded,
                color: Colors.white,
                size: 22,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'New Order Received!',
                    style: TextStyle(
                      color: Color(0xFF25D366),
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                      letterSpacing: 0.5,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    customerName,
                    style: TextStyle(
                      fontWeight: FontWeight.w900,
                      color: isDark ? Colors.white : Colors.black87,
                      fontSize: 15,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    'Order #$orderNum • Total: $amount',
                    style: TextStyle(
                      color: isDark ? Colors.white70 : Colors.black54,
                      fontSize: 13,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        action: SnackBarAction(
          label: 'VIEW',
          textColor: const Color(0xFF25D366),
          onPressed: () {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (context) => const ExternalOrdersPage(),
              ),
            );
          },
        ),
      ),
    );
  }
}
