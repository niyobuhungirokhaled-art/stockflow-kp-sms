import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../models/business_owner.dart';
import '../screen/login_page.dart';
import '../services/database_helper.dart';
import '../services/superadmin_api_service.dart';
import 'management_panel.dart';
import 'dashboard_ui.dart';
import '../utils/theme_helper.dart';

class SuperAdminHome extends StatefulWidget {
  const SuperAdminHome({super.key});

  @override
  State<SuperAdminHome> createState() => _SuperAdminHomeState();
}

class _SuperAdminHomeState extends State<SuperAdminHome> {
  static const _blue = adminGreen;
  static const _sections = [
    'dashboard',
    'businesses',
    'plans',
    'payments',
    'customer-prospects',
    'finance-transactions',
  ];
  static const _titles = [
    'Overview',
    'Businesses',
    'Plans',
    'Payments',
    'Customers & Visits',
    'Income & Expenses',
  ];
  static const _icons = [
    Icons.dashboard_outlined,
    Icons.storefront_outlined,
    Icons.workspace_premium_outlined,
    Icons.receipt_long_outlined,
    Icons.people_outline,
    Icons.account_balance_wallet_outlined,
  ];
  final _search = TextEditingController();
  final _numbers = NumberFormat('#,##0.##');
  SuperAdminApiService? _api;
  BusinessOwner? _owner;
  Map<String, dynamic> _data = {};
  String? _error;
  bool _loading = true;
  bool _loggingOut = false;
  int _section = 0;
  int _page = 1;
  int _request = 0;
  int _managementRevision = 0;
  String _query = '';

  @override
  void initState() {
    super.initState();
    _initialize();
  }

  Future<void> _initialize() async {
    try {
      final owner = await DatabaseHelper().getOwner();
      if (!mounted) return;
      if (owner == null || owner.role != 'super_admin' || owner.token.isEmpty) {
        setState(() {
          _error = 'Please sign in with a super admin account.';
          _loading = false;
        });
        return;
      }
      _owner = owner;
      _api = SuperAdminApiService(owner.token);
      await _load();
    } catch (_) {
      if (mounted) {
        setState(() {
          _error = 'Unable to read your session. Please sign in again.';
          _loading = false;
        });
      }
    }
  }

  Future<void> _load() async {
    if (_api == null) return;
    if (_section >= 4) {
      _request++;
      setState(() {
        _loading = false;
        _error = null;
        _managementRevision++;
      });
      return;
    }
    final request = ++_request;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await _api!.fetch(
        _sections[_section],
        page: _page,
        search: _query,
      );
      if (mounted && request == _request) setState(() => _data = result);
    } catch (error) {
      if (mounted && request == _request) {
        setState(
          () => _error = error.toString().replaceFirst('Exception: ', ''),
        );
      }
    } finally {
      if (mounted && request == _request) setState(() => _loading = false);
    }
  }

  void _select(int section) {
    if (_section == section) return;
    setState(() {
      _section = section;
      _page = 1;
      _query = '';
      _search.clear();
      _data = {};
    });
    _load();
  }

  Future<void> _logout() async {
    if (_loggingOut) return;
    setState(() => _loggingOut = true);
    try {
      await _api?.logout();
    } catch (_) {
      // Allow local sign-out when the server cannot be reached.
    }
    try {
      await DatabaseHelper().clearOwner();
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (_) => const LoginPage()),
        (_) => false,
      );
    } catch (_) {
      if (mounted) {
        setState(() => _loggingOut = false);
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Unable to sign out. Please retry.')),
        );
      }
    }
  }

  @override
  void dispose() {
    _request++;
    _api?.dispose();
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AdminDashboardShell(
    selected: _section,
    titles: _titles,
    icons: _icons,
    name: _owner?.name ?? '',
    onSelect: _select,
    onRefresh: _loading ? null : _load,
    onLogout: _loggingOut ? null : _logout,
    child: Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 1440),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: EdgeInsets.fromLTRB(
                MediaQuery.sizeOf(context).width < 600 ? 16 : 28,
                26,
                24,
                24,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    _section == 0 ? 'Dashboard' : _titles[_section],
                    style: TextStyle(
                      fontSize: 25,
                      fontWeight: FontWeight.w800,
                      letterSpacing: -.6,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    _section == 0
                        ? 'Welcome back${_owner == null ? '' : ', ${_owner!.name}'}. Here’s your platform overview.'
                        : _section == 4
                        ? 'Build customer relationships and keep track of every visit.'
                        : _section == 5
                        ? 'Track your income, expenses and cash balance.'
                        : 'Manage your platform ${_titles[_section].toLowerCase()} in one place.',
                    style: TextStyle(
                      fontSize: 12,
                      height: 1.5,
                      color: ThemeHelper.textMuted(context),
                    ),
                  ),
                ],
              ),
            ),
            if (_section == 1)
              Padding(
                padding: const EdgeInsets.fromLTRB(28, 0, 28, 20),
                child: TextField(
                  controller: _search,
                  maxLength: 100,
                  textInputAction: TextInputAction.search,
                  decoration: InputDecoration(
                    hintText: 'Search businesses by name or email',
                    counterText: '',
                    prefixIcon: const Icon(Icons.search_rounded, size: 20),
                    suffixIcon: IconButton(
                      tooltip: 'Search',
                      icon: const Icon(Icons.arrow_forward),
                      onPressed: () {
                        _query = _search.text.trim();
                        _page = 1;
                        _load();
                      },
                    ),
                  ),
                  onSubmitted: (value) {
                    _query = value.trim();
                    _page = 1;
                    _load();
                  },
                ),
              ),
            Expanded(
              child:
                  _loading
                      ? const Center(child: CircularProgressIndicator())
                      : _error != null
                      ? _errorView()
                      : _section >= 4
                      ? AdminManagementPanel(
                        key: ValueKey('$_section:$_managementRevision'),
                        api: _api!,
                        finance: _section == 5,
                      )
                      : RefreshIndicator(onRefresh: _load, child: _content()),
            ),
          ],
        ),
      ),
    ),
  );

  Widget _errorView() => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.cloud_off_outlined, size: 48),
          const SizedBox(height: 16),
          Text(_error!, textAlign: TextAlign.center),
          const SizedBox(height: 16),
          FilledButton.icon(
            onPressed: _api == null ? _initialize : _load,
            icon: const Icon(Icons.refresh),
            label: const Text('Retry'),
          ),
        ],
      ),
    ),
  );

  Widget _content() {
    if (_section == 0) return _overview();
    final rows = (_data['data'] as List? ?? []).whereType<Map>().toList();
    final lastPage = (_data['last_page'] as num?)?.toInt() ?? 1;
    return ListView(
      padding: const EdgeInsets.fromLTRB(24, 0, 24, 24),
      physics: const AlwaysScrollableScrollPhysics(),
      children: [
        if (rows.isEmpty)
          const Padding(
            padding: EdgeInsets.all(48),
            child: Center(child: Text('No records found.')),
          ),
        ...rows.map(_record),
        const SizedBox(height: 16),
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            IconButton(
              tooltip: 'Previous page',
              onPressed:
                  _page > 1
                      ? () {
                        _page--;
                        _load();
                      }
                      : null,
              icon: const Icon(Icons.chevron_left),
            ),
            Text('Page $_page of $lastPage'),
            IconButton(
              tooltip: 'Next page',
              onPressed:
                  _page < lastPage
                      ? () {
                        _page++;
                        _load();
                      }
                      : null,
              icon: const Icon(Icons.chevron_right),
            ),
          ],
        ),
      ],
    );
  }

  Widget _overview() => AdminOverview(
    stats: Map<String, dynamic>.from(_data['data'] as Map? ?? {}),
    onSelect: _select,
  );

  Widget _record(Map row) {
    final String title;
    final String details;
    final String status;
    if (_section == 1) {
      title = '${row['name'] ?? 'Business'}';
      details =
          '${row['email'] ?? ''}\n${row['plan']?['name'] ?? 'No plan'} · ${row['branches_count'] ?? 0} branches · ${row['users_count'] ?? 0} users';
      status = '${row['status'] ?? ''}';
    } else if (_section == 2) {
      title = '${row['name'] ?? 'Plan'}';
      details =
          'TSh ${_numbers.format(num.tryParse('${row['price']}') ?? 0)} · ${row['businesses_count'] ?? 0} businesses\nBranches: ${_limit(row['max_dukas'])} · Staff: ${_limit(row['max_staff'])}';
      status = row['is_active'] == true ? 'active' : 'inactive';
    } else {
      title =
          '${row['business']?['name'] ?? 'Business #${row['business_id']}'}';
      details =
          '${row['plan']?['name'] ?? 'Plan'} · TSh ${_numbers.format(num.tryParse('${row['amount']}') ?? 0)}\n${row['reference'] ?? 'No reference'}';
      status = '${row['status'] ?? ''}';
    }
    final color =
        ['active', 'approved'].contains(status)
            ? Colors.green
            : status == 'pending'
            ? Colors.orange
            : Colors.grey;
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(20),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Icon(_icons[_section], color: _blue),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Text(details),
                  const SizedBox(height: 8),
                  Text(
                    status.toUpperCase(),
                    style: TextStyle(color: color, fontWeight: FontWeight.w600),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  String _limit(dynamic value) {
    final count = num.tryParse('$value') ?? 0;
    return count <= 0 ? 'Unlimited' : _numbers.format(count);
  }
}
