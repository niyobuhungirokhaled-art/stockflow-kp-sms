import 'package:flutter/material.dart';
import '../screen/add_sale_page.dart';
import '../screen/purchases_page.dart';
import '../screen/customers_page.dart';
import '../screen/expenses_page.dart';
import '../screen/suppliers_page.dart';
import '../screen/stock_transfers_page.dart';
import '../screen/branches_page.dart';
import '../screen/users_and_roles_page.dart';
import '../screen/subscription_page.dart';
import '../utils/theme_helper.dart';

class DesktopSidebar extends StatelessWidget {
  final int currentIndex;
  final ValueChanged<int> onTabSelected;
  final String ownerName;
  final String businessType;
  final bool Function(String) hasPermission;
  final int unreadCount;

  const DesktopSidebar({
    super.key,
    required this.currentIndex,
    required this.onTabSelected,
    required this.ownerName,
    required this.businessType,
    required this.hasPermission,
    this.unreadCount = 0,
  });

  bool _hasAnyPermission(List<String> permissions) {
    return permissions.any(hasPermission);
  }

  bool get _canViewDashboard => hasPermission('view_dashboard');
  bool get _canUsePos => _hasAnyPermission(['manage_sales', 'create_sales']);
  bool get _canViewSales => _hasAnyPermission(['manage_sales', 'view_sales']);
  bool get _canViewPurchases =>
      _hasAnyPermission(['manage_purchases', 'view_purchases']);
  bool get _canViewInventory => _hasAnyPermission([
    'manage_products',
    'view_products',
    'create_product',
    'edit_product',
    'delete_product',
    'manage_categories',
    'view_inventory',
    'adjust_stock',
  ]);
  bool get _canViewStockTransfers => _hasAnyPermission([
    'view_stock_transfers',
    'create_stock_transfer',
    'receive_stock_transfer',
    'cancel_stock_transfer',
  ]);
  bool get _canViewCustomers =>
      _hasAnyPermission(['manage_customers', 'view_customers']);
  bool get _canViewSuppliers =>
      _hasAnyPermission(['manage_suppliers', 'view_suppliers']);
  bool get _canViewExpenses =>
      _hasAnyPermission(['manage_expenses', 'view_expenses']);
  bool get _canViewReports => _hasAnyPermission([
    'view_reports',
    'view_sales_reports',
    'view_inventory_reports',
    'view_purchase_reports',
    'view_expense_reports',
    'view_profit_loss',
    'view_occupancy_reports',
  ]);
  bool get _canViewBranches =>
      _hasAnyPermission(['manage_branches', 'view_branches']);
  bool get _canViewUsers => _hasAnyPermission(['manage_users', 'view_users']);
  bool get _canViewSubscriptions => hasPermission('manage_settings');
  bool get _canViewSettings => _hasAnyPermission([
    'manage_settings',
    'view_audit_logs',
    'manage_whatsapp_sms',
  ]);

  @override
  Widget build(BuildContext context) {
    final isDark = ThemeHelper.isDark(context);
    final cardColor = isDark ? const Color(0xFF0F172A) : Colors.white;
    final dividerColor = ThemeHelper.dividerColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return Container(
      width: 210,
      decoration: BoxDecoration(
        color: cardColor,
        border: Border(
          right: BorderSide(
            color: dividerColor.withValues(alpha: 0.8),
            width: 1,
          ),
        ),
      ),
      child: Column(
        children: [
          // Brand Header
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 20),
            child: Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: Image.asset(
                    'assets/favicon.png',
                    width: 36,
                    height: 36,
                    fit: BoxFit.contain,
                    errorBuilder:
                        (context, error, stackTrace) => Container(
                          width: 36,
                          height: 36,
                          decoration: BoxDecoration(
                            color: const Color(0xFF10B981),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: const Center(
                            child: Icon(
                              Icons.insert_chart_outlined_rounded,
                              color: Colors.white,
                              size: 22,
                            ),
                          ),
                        ),
                  ),
                ),
                const SizedBox(width: 10),
                Row(
                  children: [
                    Text(
                      'StockFlow',
                      style: TextStyle(
                        fontWeight: FontWeight.w800,
                        fontSize: 18,
                        letterSpacing: -0.3,
                        color: textColor,
                      ),
                    ),
                    const SizedBox(width: 4),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 6,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFF10B981),
                        borderRadius: BorderRadius.circular(4),
                      ),
                      child: const Text(
                        'KP',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w900,
                          fontSize: 11,
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          const SizedBox(height: 8),

          // Sidebar Navigation Items List
          Expanded(
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 14),
              children: [
                if (_canViewDashboard)
                  _buildNavItem(
                    context,
                    index: 0,
                    icon: Icons.dashboard_rounded,
                    label: 'Dashboard',
                    isSelected: currentIndex == 0,
                    onTap: () => onTabSelected(0),
                  ),
                if (_canUsePos)
                  _buildNavItem(
                    context,
                    index: -1,
                    icon: Icons.point_of_sale_rounded,
                    label: 'POS Counter',
                    isSelected: false,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const AddSalePage(),
                        ),
                      );
                    },
                  ),
                if (_canViewSales)
                  _buildNavItem(
                    context,
                    index: 1,
                    icon: Icons.receipt_long_rounded,
                    label: 'Sales',
                    isSelected: currentIndex == 1,
                    onTap: () => onTabSelected(1),
                  ),
                if (_canViewPurchases)
                  _buildNavItem(
                    context,
                    index: -2,
                    icon: Icons.shopping_cart_outlined,
                    label: 'Purchases',
                    isSelected: currentIndex == -2,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const PurchasesPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewInventory)
                  _buildNavItem(
                    context,
                    index: 2,
                    icon: Icons.inventory_2_outlined,
                    label: 'Inventory',
                    isSelected: currentIndex == 2,
                    onTap: () => onTabSelected(2),
                  ),
                if (_canViewStockTransfers)
                  _buildNavItem(
                    context,
                    index: -10,
                    icon: Icons.swap_horiz_rounded,
                    label: 'Stock Transfers',
                    isSelected: currentIndex == -10,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const StockTransfersPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewCustomers)
                  _buildNavItem(
                    context,
                    index: -4,
                    icon: Icons.people_outline_rounded,
                    label: 'Customers',
                    isSelected: false,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const CustomersPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewSuppliers)
                  _buildNavItem(
                    context,
                    index: -5,
                    icon: Icons.local_shipping_outlined,
                    label: 'Suppliers',
                    isSelected: false,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const SuppliersPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewExpenses)
                  _buildNavItem(
                    context,
                    index: -6,
                    icon: Icons.account_balance_wallet_outlined,
                    label: 'Expenses',
                    isSelected: false,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const ExpensesPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewReports)
                  _buildNavItem(
                    context,
                    index: 3,
                    icon: Icons.insert_chart_outlined_rounded,
                    label: 'Reports',
                    isSelected: currentIndex == 3,
                    onTap: () => onTabSelected(3),
                  ),
                if (_canViewBranches)
                  _buildNavItem(
                    context,
                    index: -7,
                    icon: Icons.storefront_rounded,
                    label: 'Branches',
                    isSelected: currentIndex == -7,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const BranchesPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewUsers)
                  _buildNavItem(
                    context,
                    index: -8,
                    icon: Icons.group_outlined,
                    label: 'Users',
                    isSelected: currentIndex == -8,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const UsersAndRolesPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewSubscriptions)
                  _buildNavItem(
                    context,
                    index: -9,
                    icon: Icons.card_membership_rounded,
                    label: 'Subscriptions',
                    isSelected: currentIndex == -9,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const SubscriptionPage(),
                        ),
                      );
                    },
                  ),
                if (_canViewSettings)
                  _buildNavItem(
                    context,
                    index: 4,
                    icon: Icons.settings_outlined,
                    label: 'Settings',
                    isSelected: currentIndex == 4,
                    onTap: () => onTabSelected(4),
                  ),
              ],
            ),
          ),

          // Sidebar Footer
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              border: Border(
                top: BorderSide(
                  color: dividerColor.withValues(alpha: 0.6),
                  width: 1,
                ),
              ),
            ),
            child: Row(
              children: [
                ClipRRect(
                  borderRadius: BorderRadius.circular(6),
                  child: Image.asset(
                    'assets/favicon.png',
                    width: 28,
                    height: 28,
                    fit: BoxFit.contain,
                    errorBuilder:
                        (context, error, stackTrace) => Container(
                          width: 28,
                          height: 28,
                          decoration: BoxDecoration(
                            color: const Color(0xFF10B981).withValues(alpha: 0.15),
                            shape: BoxShape.circle,
                          ),
                          child: const Center(
                            child: Icon(
                              Icons.trending_up,
                              color: Color(0xFF10B981),
                              size: 16,
                            ),
                          ),
                        ),
                  ),
                ),
                const SizedBox(width: 10),
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      'StockFlow KP',
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 12,
                        color: textColor,
                      ),
                    ),
                    Text(
                      'Version 1.0.0',
                      style: TextStyle(fontSize: 11, color: textMuted),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildNavItem(
    BuildContext context, {
    required int index,
    required IconData icon,
    required String label,
    required bool isSelected,
    required VoidCallback onTap,
  }) {
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(10),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          hoverColor:
              isSelected
                  ? null
                  : const Color(0xFF10B981).withValues(alpha: 0.08),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 150),
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: isSelected ? const Color(0xFF10B981) : Colors.transparent,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Row(
              children: [
                Icon(
                  icon,
                  size: 20,
                  color: isSelected ? Colors.white : textMuted,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    label,
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight:
                          isSelected ? FontWeight.w700 : FontWeight.w500,
                      color:
                          isSelected
                              ? Colors.white
                              : textColor.withValues(alpha: 0.85),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
