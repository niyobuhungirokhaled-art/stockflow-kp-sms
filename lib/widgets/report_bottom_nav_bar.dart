import 'package:flutter/material.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../main.dart';
import '../utils/theme_helper.dart';
import '../screen/dashboard_page.dart';
import '../services/order_notification_service.dart';

class ReportBottomNavBar extends StatelessWidget {
  final int activeIndex;
  final Function(int)? onTabSelected;
  final bool useMainTabs;

  const ReportBottomNavBar({
    super.key,
    required this.activeIndex,
    this.onTabSelected,
    this.useMainTabs = false,
  });

  int _resolveMainActiveIndex() {
    if (useMainTabs) return activeIndex;
    // Map legacy report activeIndex (0=Sales, 1=Inventory, 2=Purchases, 3=Expenses, 4=Profit/Loss)
    // to main dashboard tabs (0=Home, 1=Sales, 2=Inventory, 3=Reports, 4=More)
    switch (activeIndex) {
      case 0:
        return 1; // Sales
      case 1:
        return 2; // Inventory
      case 2: // Purchases
      case 3: // Expenses
      case 4: // Profit/Loss
        return 3; // Reports / Finance
      default:
        return -1;
    }
  }

  void _navigateToMainTab(BuildContext context, int mainTabIndex) {
    if (onTabSelected != null) {
      onTabSelected!(mainTabIndex);
      return;
    }
    Navigator.pushAndRemoveUntil(
      context,
      PageRouteBuilder(
        pageBuilder:
            (context, anim1, anim2) =>
                DashboardPage(initialIndex: mainTabIndex),
        transitionDuration: Duration.zero,
      ),
      (route) => false,
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final isDark = ThemeHelper.isDark(context);
    final bgColor = ThemeHelper.cardColor(context);
    final borderColor = ThemeHelper.dividerColor(context);
    final bottomInset = MediaQuery.of(context).padding.bottom;
    final currentMainTab = _resolveMainActiveIndex();

    final activeColor = AppColors.orange;
    final inactiveColor =
        isDark ? const Color(0xFF64748B) : const Color(0xFF94A3B8);
    final activeBg = AppColors.orange.withValues(alpha: 0.10);

    Widget buildItem({
      required int index,
      required IconData icon,
      required String label,
      int badgeCount = 0,
    }) {
      final isActive = currentMainTab == index;
      return GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () => _navigateToMainTab(context, index),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeInOut,
          padding: EdgeInsets.symmetric(
            horizontal: isActive ? 16 : 8,
            vertical: 6,
          ),
          decoration: BoxDecoration(
            color: isActive ? activeBg : Colors.transparent,
            borderRadius: BorderRadius.circular(20),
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
                      right: -5,
                      top: -5,
                      child: Container(
                        padding: const EdgeInsets.all(2),
                        decoration: const BoxDecoration(
                          color: Color(0xFFEF4444),
                          shape: BoxShape.circle,
                        ),
                        constraints: const BoxConstraints(
                          minWidth: 15,
                          minHeight: 15,
                        ),
                        child: Text(
                          '$badgeCount',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            color: bgColor,
                            fontSize: 8,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 3),
              Text(
                label,
                style: TextStyle(
                  color: isActive ? activeColor : inactiveColor,
                  fontSize: 10,
                  fontWeight: isActive ? FontWeight.w700 : FontWeight.w400,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
      );
    }

    return Container(
      decoration: BoxDecoration(
        color: bgColor,
        border: Border(top: BorderSide(color: borderColor, width: 0.5)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: isDark ? 0.3 : 0.08),
            blurRadius: 16,
            offset: const Offset(0, -4),
          ),
        ],
      ),
      padding: EdgeInsets.only(
        top: 10,
        bottom: bottomInset > 0 ? bottomInset : 12,
        left: 8,
        right: 8,
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: [
          buildItem(
            index: 0,
            icon: Icons.home_filled,
            label: l10n?.navDashboard ?? 'Home',
          ),
          buildItem(
            index: 1,
            icon: Icons.payments_outlined,
            label: l10n?.navTransactions ?? 'Sales',
          ),
          buildItem(
            index: 2,
            icon: Icons.inventory_2_outlined,
            label: l10n?.navInventory ?? 'Inventory',
          ),
          buildItem(
            index: 3,
            icon: Icons.assignment_outlined,
            label: l10n?.navReports ?? 'Reports',
          ),
          ValueListenableBuilder<int>(
            valueListenable: OrderNotificationService().unreadCountNotifier,
            builder: (context, unreadCount, child) {
              return buildItem(
                index: 4,
                icon: Icons.grid_view_outlined,
                label: l10n?.navMore ?? 'More',
                badgeCount: unreadCount,
              );
            },
          ),
        ],
      ),
    );
  }
}
