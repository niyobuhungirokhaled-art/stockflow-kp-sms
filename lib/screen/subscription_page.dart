import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/apiservice.dart';
import '../utils/theme_helper.dart';
import '../widgets/desktop_sidebar.dart';
import '../models/business_owner.dart';
import '../services/database_helper.dart';
import 'dashboard_page.dart';

class SubscriptionPage extends StatefulWidget {
  const SubscriptionPage({super.key});

  @override
  State<SubscriptionPage> createState() => _SubscriptionPageState();
}

class _SubscriptionPageState extends State<SubscriptionPage> {
  bool _isLoading = true;
  dynamic _subscriptionData;
  List<dynamic> _plans = [];
  BusinessOwner? _owner;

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

  bool _isHotelPlan(dynamic plan) {
    if (plan == null) return false;

    final name = (plan['name'] ?? '').toString().toLowerCase();
    final description = (plan['description'] ?? '').toString().toLowerCase();
    final type = (plan['type'] ?? '').toString().toLowerCase();
    final category = (plan['category'] ?? '').toString().toLowerCase();
    final bool isHotel =
        plan['is_hotel'] == true ||
        plan['is_hotel'] == 1 ||
        plan['is_hotel'] == '1';
    final int maxRooms = int.tryParse((plan['max_rooms'] ?? 0).toString()) ?? 0;

    if (isHotel) return true;
    if (maxRooms > 0 && (plan['max_dukas'] == null || plan['max_dukas'] == 0))
      return true;
    if (type.contains('hotel') || category.contains('hotel')) return true;
    if (name.contains('hotel') ||
        name.contains('hospitality') ||
        name.contains('resort') ||
        name.contains('lodge')) {
      return true;
    }
    if (description.contains('hotel') || description.contains('hospitality')) {
      return true;
    }

    if (plan['features'] != null && plan['features'] is List) {
      for (var feature in (plan['features'] as List)) {
        final featureName = (feature['name'] ?? '').toString().toLowerCase();
        if (featureName.contains('hotel') ||
            featureName.contains('room management') ||
            featureName.contains('room service') ||
            featureName.contains('housekeeping') ||
            featureName.contains('guest checkin')) {
          return true;
        }
      }
    }

    return false;
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    try {
      final subResponse = await ApiService.fetchSubscription();
      final plansResponse = await ApiService.fetchPlans();

      final List rawPlans = plansResponse['data'] ?? [];
      final filteredPlans =
          rawPlans.where((plan) => !_isHotelPlan(plan)).toList();

      setState(() {
        _subscriptionData = subResponse['data'];
        _plans = filteredPlans;
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load subscription data: $e')),
        );
      }
    }
  }

  void _showUpgradeModal(dynamic plan) {
    int durationMonths = 1;
    final referenceController = TextEditingController();

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            double subtotal =
                double.parse(plan['price'].toString()) * durationMonths;
            double discount = durationMonths >= 12 ? (subtotal * 0.05) : 0;
            double total = subtotal - discount;

            return Container(
              padding: EdgeInsets.only(
                left: 24,
                right: 24,
                top: 24,
                bottom:
                    MediaQuery.of(context).viewInsets.bottom +
                    MediaQuery.of(context).padding.bottom +
                    24,
              ),
              decoration: BoxDecoration(
                color: ThemeHelper.cardColor(context),
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(24),
                ),
              ),
              child: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Upgrade to ${plan['name']}',
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                            color: ThemeHelper.textColor(context),
                          ),
                        ),
                        IconButton(
                          icon: Icon(
                            Icons.close,
                            color: ThemeHelper.textMuted(context),
                          ),
                          onPressed: () => Navigator.pop(context),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    DropdownButtonFormField<int>(
                      value: durationMonths,
                      dropdownColor: ThemeHelper.cardColor(context),
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        labelText: 'Duration',
                        labelStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                      ),
                      items: [
                        DropdownMenuItem(
                          value: 1,
                          child: Text(
                            '1 Month',
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 3,
                          child: Text(
                            '3 Months',
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 6,
                          child: Text(
                            '6 Months',
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 12,
                          child: Text(
                            '12 Months (5% Off)',
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                      ],
                      onChanged: (val) {
                        setModalState(() {
                          durationMonths = val!;
                        });
                      },
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: referenceController,
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        labelText: 'Payment Reference (Transaction ID)',
                        labelStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: ThemeHelper.bgColor(context),
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(
                          color: ThemeHelper.dividerColor(context),
                        ),
                      ),
                      child: Column(
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Subtotal:',
                                style: TextStyle(
                                  color: ThemeHelper.textMuted(context),
                                ),
                              ),
                              Text(
                                'Tsh ${NumberFormat('#,##0').format(subtotal)}',
                                style: TextStyle(
                                  color: ThemeHelper.textColor(context),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                          if (discount > 0) ...[
                            const SizedBox(height: 8),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                const Text(
                                  'Discount (5%):',
                                  style: TextStyle(color: Color(0xFF10B981)),
                                ),
                                Text(
                                  '- Tsh ${NumberFormat('#,##0').format(discount)}',
                                  style: const TextStyle(
                                    color: Color(0xFF10B981),
                                  ),
                                ),
                              ],
                            ),
                          ],
                          Divider(
                            height: 24,
                            color: ThemeHelper.dividerColor(context),
                          ),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Total:',
                                style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                  color: ThemeHelper.textColor(context),
                                ),
                              ),
                              Text(
                                'Tsh ${NumberFormat('#,##0').format(total)}',
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 24),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        onPressed: () async {
                          if (referenceController.text.isEmpty) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                content: Text('Payment Reference is required'),
                              ),
                            );
                            return;
                          }

                          final scaffoldMessenger = ScaffoldMessenger.of(
                            context,
                          );

                          Navigator.pop(context);
                          setState(() => _isLoading = true);

                          final result = await ApiService.upgradeSubscription({
                            'plan_id': plan['id'],
                            'duration_months': durationMonths,
                            'reference': referenceController.text,
                          });

                          if (result.isSuccess) {
                            scaffoldMessenger.showSnackBar(
                              const SnackBar(
                                content: Text(
                                  'Upgrade request submitted successfully!',
                                ),
                                backgroundColor: Colors.green,
                              ),
                            );
                            _loadData();
                          } else {
                            setState(() => _isLoading = false);
                            if (mounted) {
                              scaffoldMessenger.showSnackBar(
                                SnackBar(
                                  content: Text(
                                    '${result.message} - ${result.errorDetails ?? ""}',
                                  ),
                                  backgroundColor: Colors.red,
                                ),
                              );
                            }
                          }
                        },
                        child: const Text(
                          'Submit Upgrade Request',
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final isDesktop = MediaQuery.of(context).size.width >= 800;

    final scaffold = Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        title: Text(
          'Subscription Plan',
          style: TextStyle(
            color: ThemeHelper.textColor(context),
            fontWeight: FontWeight.bold,
            fontSize: 20,
          ),
        ),
        backgroundColor: Colors.transparent,
        elevation: 0,
        iconTheme: IconThemeData(color: ThemeHelper.textColor(context)),
      ),
      body:
          _isLoading
              ? const Center(
                child: CircularProgressIndicator(color: Color(0xFF2563EB)),
              )
              : RefreshIndicator(
                onRefresh: _loadData,
                color: const Color(0xFF2563EB),
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: EdgeInsets.fromLTRB(
                    16,
                    16,
                    16,
                    MediaQuery.of(context).padding.bottom + 16,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildCurrentSubscription(context),
                      const SizedBox(height: 24),
                      Text(
                        'Available Plans',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                          color: ThemeHelper.textColor(context),
                        ),
                      ),
                      const SizedBox(height: 16),
                      ..._plans.map((plan) => _buildPlanCard(context, plan)),
                    ],
                  ),
                ),
              ),
    );

    if (isDesktop) {
      return Row(
        children: [
          DesktopSidebar(
            currentIndex: -9,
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

  Widget _buildCurrentSubscription(BuildContext context) {
    if (_subscriptionData == null) return const SizedBox.shrink();

    final subscription = _subscriptionData['subscription'];
    if (subscription != null &&
        subscription['plan'] != null &&
        _isHotelPlan(subscription['plan'])) {
      return const SizedBox.shrink();
    }
    final pendingPayment = _subscriptionData['pending_payment'];
    final bool isActive = _subscriptionData['is_active'] ?? false;
    final bool isTrial = _subscriptionData['is_trial'] ?? false;
    final int daysRemaining = _subscriptionData['days_remaining'] ?? 0;

    String planName =
        subscription != null && subscription['plan'] != null
            ? subscription['plan']['name']
            : 'Free Trial';

    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Current Plan',
                style: TextStyle(
                  fontSize: 14,
                  color: ThemeHelper.textMuted(context),
                  fontWeight: FontWeight.w600,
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
                          ? const Color(0xFFF0FDF4)
                          : const Color(0xFFFEF2F2),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                    color:
                        isActive
                            ? const Color(0xFFBBF7D0)
                            : const Color(0xFFFECACA),
                  ),
                ),
                child: Text(
                  isActive ? 'Active' : 'Expired',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color:
                        isActive
                            ? const Color(0xFF16A34A)
                            : const Color(0xFFEF4444),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            planName.toUpperCase(),
            style: const TextStyle(
              fontSize: 24,
              fontWeight: FontWeight.bold,
              color: Color(0xFF7E22CE),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            isTrial
                ? 'Trial ends in $daysRemaining days'
                : 'Subscription expires in $daysRemaining days',
            style: TextStyle(
              fontSize: 14,
              color: ThemeHelper.textColor(context),
            ),
          ),
          if (pendingPayment != null) ...[
            const SizedBox(height: 16),
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color:
                    ThemeHelper.isDark(context)
                        ? const Color(0xFF2C1F03)
                        : const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color:
                      ThemeHelper.isDark(context)
                          ? const Color(0xFF6B4B02)
                          : const Color(0xFFFDE68A),
                ),
              ),
              child: Row(
                children: [
                  Icon(
                    Icons.info_outline,
                    color:
                        ThemeHelper.isDark(context)
                            ? const Color(0xFFFBBF24)
                            : const Color(0xFFD97706),
                    size: 20,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'You have a pending upgrade request for Tsh ${NumberFormat('#,##0').format(double.tryParse(pendingPayment['amount'].toString()) ?? 0)} awaiting verification.',
                      style: TextStyle(
                        fontSize: 13,
                        color:
                            ThemeHelper.isDark(context)
                                ? const Color(0xFFFDE68A)
                                : const Color(0xFFB45309),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildPlanCard(BuildContext context, dynamic plan) {
    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                plan['name'].toString().toUpperCase(),
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                  color: ThemeHelper.textColor(context),
                ),
              ),
              Text(
                'Tsh ${NumberFormat('#,##0').format(double.tryParse(plan['price'].toString()) ?? 0)} /mo',
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF2563EB),
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Text(
            'Includes:',
            style: TextStyle(
              fontWeight: FontWeight.w600,
              color: ThemeHelper.textMuted(context),
            ),
          ),
          const SizedBox(height: 8),
          if (plan['features'] != null && plan['features'] is List)
            ...((plan['features'] as List).map(
              (f) => _buildFeatureRow(context, f['name'].toString()),
            )),
          const SizedBox(height: 16),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton(
              onPressed: () => _showUpgradeModal(plan),
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFF2563EB),
                side: const BorderSide(color: Color(0xFF2563EB)),
                padding: const EdgeInsets.symmetric(vertical: 12),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
              child: const Text(
                'Upgrade to this Plan',
                style: TextStyle(fontWeight: FontWeight.bold),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFeatureRow(BuildContext context, String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        children: [
          const Icon(Icons.check_circle, size: 16, color: Color(0xFF10B981)),
          const SizedBox(width: 8),
          Text(
            text,
            style: TextStyle(
              fontSize: 14,
              color: ThemeHelper.textColor(context),
            ),
          ),
        ],
      ),
    );
  }
}
