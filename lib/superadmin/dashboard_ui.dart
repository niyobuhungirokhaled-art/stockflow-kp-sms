import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../utils/theme_helper.dart';

const adminGreen = Color(0xFF10B981);

class AdminDashboardShell extends StatelessWidget {
  final int selected;
  final List<String> titles;
  final List<IconData> icons;
  final String name;
  final ValueChanged<int> onSelect;
  final VoidCallback? onRefresh;
  final VoidCallback? onLogout;
  final Widget child;

  const AdminDashboardShell({
    super.key,
    required this.selected,
    required this.titles,
    required this.icons,
    required this.name,
    required this.onSelect,
    this.onRefresh,
    this.onLogout,
    required this.child,
  });

  @override
  Widget build(BuildContext context) {
    final dark = ThemeHelper.isDark(context);
    final base = Theme.of(context);
    final theme = base.copyWith(
      scaffoldBackgroundColor: ThemeHelper.bgColor(context),
      colorScheme: base.colorScheme.copyWith(
        primary: adminGreen,
        onPrimary: Colors.white,
        surface: ThemeHelper.cardColor(context),
      ),
      cardTheme: CardTheme(
        color: ThemeHelper.cardColor(context),
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: BorderSide(
            color: ThemeHelper.dividerColor(context).withValues(alpha: .65),
          ),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: ThemeHelper.cardColor(context),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 16,
          vertical: 14,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: adminGreen),
        ),
      ),
      chipTheme: base.chipTheme.copyWith(
        selectedColor: adminGreen.withValues(alpha: .12),
        side: BorderSide(color: ThemeHelper.dividerColor(context)),
      ),
      progressIndicatorTheme: const ProgressIndicatorThemeData(
        color: adminGreen,
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: adminGreen,
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
        ),
      ),
    );
    return Theme(
      data: theme,
      child: LayoutBuilder(
        builder: (context, constraints) {
          final desktop = constraints.maxWidth >= 850;
          return Scaffold(
            bottomNavigationBar:
                desktop
                    ? null
                    : NavigationBar(
                      selectedIndex: selected,
                      onDestinationSelected: onSelect,
                      height: 72,
                      elevation: 0,
                      backgroundColor: ThemeHelper.cardColor(context),
                      indicatorColor: adminGreen.withValues(alpha: .14),
                      labelBehavior:
                          NavigationDestinationLabelBehavior.onlyShowSelected,
                      destinations: List.generate(
                        titles.length,
                        (index) => NavigationDestination(
                          icon: Icon(
                            icons[index],
                            color: ThemeHelper.textMuted(context),
                          ),
                          selectedIcon: Icon(icons[index], color: adminGreen),
                          label:
                              const [
                                'Home',
                                'Business',
                                'Plans',
                                'Payments',
                                'Visits',
                                'Finance',
                              ][index],
                        ),
                      ),
                    ),
            drawer:
                desktop
                    ? null
                    : Drawer(
                      backgroundColor: ThemeHelper.cardColor(context),
                      child: SafeArea(child: _sidebar(context, drawer: true)),
                    ),
            body: SafeArea(
              child: Row(
                children: [
                  if (desktop) SizedBox(width: 230, child: _sidebar(context)),
                  Expanded(
                    child: Column(
                      children: [
                        Container(
                          height: 76,
                          padding: EdgeInsets.symmetric(
                            horizontal: desktop ? 28 : 12,
                          ),
                          decoration: BoxDecoration(
                            color: ThemeHelper.cardColor(context),
                            border: Border(
                              bottom: BorderSide(
                                color: ThemeHelper.dividerColor(context),
                              ),
                            ),
                          ),
                          child: Row(
                            children: [
                              if (!desktop)
                                Builder(
                                  builder:
                                      (context) => IconButton(
                                        tooltip: 'Open menu',
                                        onPressed:
                                            () =>
                                                Scaffold.of(
                                                  context,
                                                ).openDrawer(),
                                        icon: const Icon(Icons.menu_rounded),
                                      ),
                                ),
                              if (desktop) ...[
                                Icon(
                                  Icons.admin_panel_settings_outlined,
                                  color: ThemeHelper.textMuted(context),
                                  size: 21,
                                ),
                                const SizedBox(width: 10),
                              ],
                              Expanded(
                                child: Text(
                                  desktop ? 'Administration' : 'StockFlow KP',
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                    fontWeight: FontWeight.w700,
                                    fontSize: desktop ? 17 : 16,
                                  ),
                                ),
                              ),
                              IconButton(
                                tooltip: 'Refresh',
                                onPressed: onRefresh,
                                icon: Icon(
                                  Icons.refresh_rounded,
                                  color: ThemeHelper.textMuted(context),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color:
                                      dark
                                          ? const Color(0xFF1E293B)
                                          : const Color(0xFFF8FAFC),
                                  borderRadius: BorderRadius.circular(30),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    CircleAvatar(
                                      radius: 17,
                                      backgroundColor: adminGreen,
                                      child: Text(
                                        name.trim().isEmpty
                                            ? 'SA'
                                            : name
                                                .trim()
                                                .split(RegExp(r'\s+'))
                                                .take(2)
                                                .map(
                                                  (part) =>
                                                      part.substring(0, 1),
                                                )
                                                .join()
                                                .toUpperCase(),
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 12,
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                    ),
                                    if (desktop)
                                      Padding(
                                        padding: const EdgeInsets.fromLTRB(
                                          10,
                                          0,
                                          12,
                                          0,
                                        ),
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          mainAxisAlignment:
                                              MainAxisAlignment.center,
                                          children: [
                                            SizedBox(
                                              width: 145,
                                              child: Text(
                                                name.isEmpty
                                                    ? 'Administrator'
                                                    : name,
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w700,
                                                ),
                                              ),
                                            ),
                                            Text(
                                              'Super Admin',
                                              style: TextStyle(
                                                fontSize: 11,
                                                color: ThemeHelper.textMuted(
                                                  context,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        Expanded(child: child),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _brand(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 24),
    child: Row(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(10),
          child: Image.asset(
            'assets/favicon.png',
            width: 36,
            height: 36,
            errorBuilder:
                (_, _, _) =>
                    const Icon(Icons.storefront, color: adminGreen, size: 36),
          ),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            'StockFlow',
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: 19,
              fontWeight: FontWeight.w800,
              letterSpacing: -.5,
              color: ThemeHelper.textColor(context),
            ),
          ),
        ),
        const SizedBox(width: 4),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 3),
          decoration: BoxDecoration(
            color: adminGreen,
            borderRadius: BorderRadius.circular(4),
          ),
          child: const Text(
            'KP',
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w900,
              color: Colors.white,
            ),
          ),
        ),
      ],
    ),
  );

  Widget _sidebar(BuildContext context, {bool drawer = false}) => Container(
    decoration: BoxDecoration(
      color: ThemeHelper.cardColor(context),
      border: Border(
        right: BorderSide(color: ThemeHelper.dividerColor(context)),
      ),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        _brand(context),
        Padding(
          padding: const EdgeInsets.fromLTRB(22, 8, 16, 16),
          child: Text(
            'PLATFORM MANAGEMENT',
            style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w700,
              letterSpacing: 1.2,
              color: ThemeHelper.textMuted(context),
            ),
          ),
        ),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.symmetric(horizontal: 12),
            children: List.generate(
              titles.length,
              (index) => Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: Material(
                  color: selected == index ? adminGreen : Colors.transparent,
                  borderRadius: BorderRadius.circular(12),
                  child: InkWell(
                    borderRadius: BorderRadius.circular(12),
                    onTap: () {
                      if (drawer) Navigator.pop(context);
                      onSelect(index);
                    },
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 14,
                        vertical: 14,
                      ),
                      child: Row(
                        children: [
                          Icon(
                            icons[index],
                            size: 20,
                            color:
                                selected == index
                                    ? Colors.white
                                    : ThemeHelper.textMuted(context),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Text(
                              index == 0 ? 'Dashboard' : titles[index],
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight:
                                    selected == index
                                        ? FontWeight.w700
                                        : FontWeight.w500,
                                color:
                                    selected == index
                                        ? Colors.white
                                        : ThemeHelper.textColor(context),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
        Divider(height: 1, color: ThemeHelper.dividerColor(context)),
        Padding(
          padding: const EdgeInsets.all(12),
          child: TextButton.icon(
            onPressed: onLogout,
            icon: const Icon(Icons.logout_rounded, size: 18),
            label: const Text('Sign out'),
            style: TextButton.styleFrom(
              foregroundColor: ThemeHelper.textMuted(context),
              alignment: Alignment.centerLeft,
              padding: const EdgeInsets.all(14),
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(22, 0, 16, 18),
          child: Text(
            'StockFlow KP\nSuper Admin workspace',
            style: TextStyle(
              fontSize: 11,
              height: 1.6,
              color: ThemeHelper.textMuted(context),
            ),
          ),
        ),
      ],
    ),
  );
}

class AdminOverview extends StatelessWidget {
  final Map<String, dynamic> stats;
  final ValueChanged<int> onSelect;
  const AdminOverview({super.key, required this.stats, required this.onSelect});

  num _value(String key) => num.tryParse('${stats[key]}') ?? 0;

  @override
  Widget build(BuildContext context) {
    final numbers = NumberFormat('#,##0.##');
    final metrics = [
      (
        'Total businesses',
        'total_businesses',
        Icons.storefront_outlined,
        const Color(0xFF3B82F6),
        1,
      ),
      (
        'Active businesses',
        'active_businesses',
        Icons.check_circle_outline,
        adminGreen,
        1,
      ),
      (
        'Suspended businesses',
        'suspended_businesses',
        Icons.pause_circle_outline,
        const Color(0xFFEF4444),
        1,
      ),
      (
        'Platform users',
        'total_users',
        Icons.people_outline,
        const Color(0xFFA855F7),
        1,
      ),
      (
        'Active plans',
        'active_plans',
        Icons.workspace_premium_outlined,
        const Color(0xFFF97316),
        2,
      ),
      (
        'Pending payments',
        'pending_payments',
        Icons.hourglass_empty_rounded,
        const Color(0xFFF59E0B),
        3,
      ),
    ];
    final total = _value('total_businesses');
    return LayoutBuilder(
      builder: (context, constraints) {
        final padding = constraints.maxWidth < 600 ? 16.0 : 28.0;
        final available = constraints.maxWidth - padding * 2;
        final columns =
            available >= 900
                ? 3
                : available >= 460
                ? 2
                : 1;
        final width = (available - (columns - 1) * 16) / columns;
        final revenue = _revenue(context, numbers);
        final status = _status(context, total);
        return ListView(
          padding: EdgeInsets.fromLTRB(padding, 0, padding, 28),
          physics: const AlwaysScrollableScrollPhysics(),
          children: [
            Wrap(
              spacing: 16,
              runSpacing: 16,
              children:
                  metrics
                      .map(
                        (metric) => SizedBox(
                          width: width,
                          child: Card(
                            child: InkWell(
                              borderRadius: BorderRadius.circular(16),
                              onTap: () => onSelect(metric.$5),
                              child: Padding(
                                padding: const EdgeInsets.all(20),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Container(
                                          padding: const EdgeInsets.all(10),
                                          decoration: BoxDecoration(
                                            color: metric.$4.withValues(
                                              alpha: .1,
                                            ),
                                            borderRadius: BorderRadius.circular(
                                              12,
                                            ),
                                          ),
                                          child: Icon(
                                            metric.$3,
                                            size: 21,
                                            color: metric.$4,
                                          ),
                                        ),
                                        const Spacer(),
                                        Icon(
                                          Icons.arrow_outward_rounded,
                                          size: 17,
                                          color: ThemeHelper.textMuted(context),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 18),
                                    Text(
                                      numbers.format(_value(metric.$2)),
                                      style: TextStyle(
                                        fontSize: 29,
                                        fontWeight: FontWeight.w800,
                                        letterSpacing: -.8,
                                        color: ThemeHelper.textColor(context),
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      metric.$1,
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: ThemeHelper.textMuted(context),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),
                      )
                      .toList(),
            ),
            const SizedBox(height: 22),
            if (available >= 720)
              IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Expanded(flex: 6, child: revenue),
                    const SizedBox(width: 20),
                    Expanded(flex: 5, child: status),
                  ],
                ),
              )
            else ...[
              revenue,
              const SizedBox(height: 16),
              status,
            ],
            const SizedBox(height: 22),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(22),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Quick actions',
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        fontSize: 16,
                        color: ThemeHelper.textColor(context),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'Keep your platform moving',
                      style: TextStyle(
                        fontSize: 12,
                        color: ThemeHelper.textMuted(context),
                      ),
                    ),
                    const SizedBox(height: 18),
                    Wrap(
                      spacing: 10,
                      runSpacing: 10,
                      children: [
                        _action(
                          'View businesses',
                          Icons.storefront_outlined,
                          1,
                        ),
                        _action(
                          'Review payments',
                          Icons.receipt_long_outlined,
                          3,
                        ),
                        _action('Customers & visits', Icons.people_outline, 4),
                        _action(
                          'Income & expenses',
                          Icons.account_balance_wallet_outlined,
                          5,
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ],
        );
      },
    );
  }

  Widget _action(String label, IconData icon, int index) => OutlinedButton.icon(
    onPressed: () => onSelect(index),
    icon: Icon(icon, size: 18),
    label: Text(label),
    style: OutlinedButton.styleFrom(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
    ),
  );

  Widget _revenue(BuildContext context, NumberFormat numbers) => Container(
    padding: const EdgeInsets.all(26),
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(18),
      gradient: const LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFF0F172A), Color(0xFF133C3A)],
      ),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: .08),
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Icon(
                Icons.account_balance_wallet_outlined,
                color: Color(0xFF6EE7B7),
                size: 22,
              ),
            ),
            const SizedBox(width: 12),
            const Expanded(
              child: Text(
                'Subscription revenue',
                style: TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.w600,
                  fontSize: 14,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 26),
        const Text(
          'TOTAL APPROVED',
          style: TextStyle(
            color: Color(0xFF94A3B8),
            fontSize: 10,
            fontWeight: FontWeight.w600,
            letterSpacing: 1.3,
          ),
        ),
        const SizedBox(height: 8),
        Text(
          'TSh ${numbers.format(_value('approved_revenue'))}',
          style: const TextStyle(
            color: Colors.white,
            fontSize: 30,
            fontWeight: FontWeight.w800,
            letterSpacing: -.7,
          ),
        ),
        const SizedBox(height: 8),
        const Text(
          'All approved plan payments',
          style: TextStyle(color: Color(0xFF94A3B8), fontSize: 12),
        ),
        const SizedBox(height: 22),
        TextButton.icon(
          onPressed: () => onSelect(3),
          icon: const Icon(Icons.arrow_forward_rounded, size: 17),
          label: const Text('View payments'),
          style: TextButton.styleFrom(
            foregroundColor: const Color(0xFF6EE7B7),
            padding: EdgeInsets.zero,
          ),
        ),
      ],
    ),
  );

  Widget _status(BuildContext context, num total) => Card(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Business status',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w700,
              color: ThemeHelper.textColor(context),
            ),
          ),
          const SizedBox(height: 6),
          Text(
            'A snapshot of your platform',
            style: TextStyle(
              fontSize: 12,
              color: ThemeHelper.textMuted(context),
            ),
          ),
          const SizedBox(height: 28),
          ...[
            ('Active', 'active_businesses', adminGreen),
            ('Suspended', 'suspended_businesses', const Color(0xFFEF4444)),
          ].map(
            (item) => Padding(
              padding: const EdgeInsets.only(bottom: 20),
              child: Column(
                children: [
                  Row(
                    children: [
                      Container(
                        width: 7,
                        height: 7,
                        decoration: BoxDecoration(
                          color: item.$3,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        item.$1,
                        style: TextStyle(
                          fontSize: 12,
                          color: ThemeHelper.textMuted(context),
                        ),
                      ),
                      const Spacer(),
                      Text(
                        '${_value(item.$2)}',
                        style: const TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(4),
                    child: LinearProgressIndicator(
                      minHeight: 7,
                      value:
                          total > 0
                              ? (_value(item.$2) / total).clamp(0.0, 1.0)
                              : 0,
                      color: item.$3,
                      backgroundColor: ThemeHelper.dividerColor(
                        context,
                      ).withValues(alpha: .5),
                    ),
                  ),
                ],
              ),
            ),
          ),
          Text(
            total == 0
                ? 'No businesses registered yet.'
                : '${NumberFormat('#,##0').format(total)} businesses registered',
            style: TextStyle(
              fontSize: 11,
              color: ThemeHelper.textMuted(context),
            ),
          ),
        ],
      ),
    ),
  );
}
