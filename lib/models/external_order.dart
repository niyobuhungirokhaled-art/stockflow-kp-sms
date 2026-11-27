import 'package:intl/intl.dart';

class StorefrontSummary {
  final int allCount;
  final int pendingCount;
  final int processingCount;
  final int completedCount;
  final int cancelledCount;
  final double totalSales;
  final double pendingAmount;
  final double todaysRevenue;
  final int ordersToday;

  StorefrontSummary({
    this.allCount = 0,
    this.pendingCount = 0,
    this.processingCount = 0,
    this.completedCount = 0,
    this.cancelledCount = 0,
    this.totalSales = 0.0,
    this.pendingAmount = 0.0,
    this.todaysRevenue = 0.0,
    this.ordersToday = 0,
  });

  factory StorefrontSummary.fromJson(Map<String, dynamic> json) {
    final counts = json['counts'] ?? {};
    final revenue = json['revenue'] ?? {};

    return StorefrontSummary(
      allCount: counts['all'] ?? 0,
      pendingCount: counts['pending'] ?? 0,
      processingCount: counts['processing'] ?? 0,
      completedCount: counts['completed'] ?? 0,
      cancelledCount: counts['cancelled'] ?? 0,
      totalSales: double.tryParse(revenue['total_sales']?.toString() ?? '0') ?? 0.0,
      pendingAmount: double.tryParse(revenue['pending_amount']?.toString() ?? '0') ?? 0.0,
      todaysRevenue: double.tryParse(revenue['todays_revenue']?.toString() ?? '0') ?? 0.0,
      ordersToday: revenue['orders_today'] ?? 0,
    );
  }
}

class ExternalOrder {
  final int id;
  final String orderNumber;
  final String status;
  final String paymentStatus;
  final String customerName;
  final String customerPhone;
  final double totalAmount;
  final DateTime createdAt;
  final List<dynamic> items;
  final String paymentMethod;
  final String? transactionId;
  final String deliveryMethod;
  final double deliveryFee;

  ExternalOrder({
    required this.id,
    required this.orderNumber,
    required this.status,
    required this.paymentStatus,
    required this.customerName,
    required this.customerPhone,
    required this.totalAmount,
    required this.createdAt,
    required this.items,
    required this.paymentMethod,
    this.transactionId,
    required this.deliveryMethod,
    required this.deliveryFee,
  });

  factory ExternalOrder.fromJson(Map<String, dynamic> json) {
    return ExternalOrder(
      id: (json['id'] is int) ? json['id'] as int : int.tryParse(json['id'].toString()) ?? 0,
      orderNumber: (json['order_number'] ?? '#${json['id']}').toString(),
      status: (json['status'] ?? 'pending').toString(),
      paymentStatus: (json['payment_status'] ?? 'unpaid').toString().toLowerCase(),
      customerName: (json['customer_name'] ?? (json['user'] != null ? json['user']['name'] : 'Mteja')).toString(),
      customerPhone: (json['customer_phone'] ?? (json['user'] != null ? json['user']['phone'] : '')).toString(),
      totalAmount: double.tryParse(json['total_amount']?.toString() ?? '0') ?? 0.0,
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? '') ?? DateTime.now(),
      items: (json['items'] as List?) ?? [],
      paymentMethod: (json['payment_method'] ?? 'cash').toString(),
      transactionId: json['transaction_id']?.toString(),
      deliveryMethod: (json['delivery_method'] ?? 'pickup').toString(),
      deliveryFee: double.tryParse(json['delivery_fee']?.toString() ?? '0') ?? 0.0,
    );
  }

  bool get isPaid => paymentStatus == 'paid';
  
  String get formattedCreatedAt {
    return DateFormat('dd MMM, yyyy • HH:mm').format(createdAt);
  }
}
