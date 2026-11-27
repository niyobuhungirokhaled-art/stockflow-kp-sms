import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../services/project_models.dart';
import 'project_pages.dart';

const _purple = Color(0xFF4923D7);
const _muted = Color(0xFF66718A);

class DashboardPage extends StatefulWidget {
  const DashboardPage({
    super.key,
    required this.user,
    required this.api,
    required this.onLogout,
  });
  final CountUser user;
  final ApiService api;
  final VoidCallback onLogout;

  @override
  State<DashboardPage> createState() => _DashboardPageState();
}

class _DashboardPageState extends State<DashboardPage> {
  bool _busy = false;
  int _tab = 0;
  late CountUser _user = widget.user;
  DateTime? _lastChecked;
  List<CountProject> _projectList = [];
  bool _projectsLoading = true;
  String? _projectsError;
  bool get _canSupervise => ['admin', 'supervisor'].contains(_user.role);

  @override
  void initState() {
    super.initState();
    _loadProjects();
  }

  Future<void> _loadProjects() async {
    setState(() {
      _projectsLoading = true;
      _projectsError = null;
    });
    try {
      final projects = await widget.api.projects();
      if (mounted) {
        setState(() {
          _projectList = projects;
          _projectsLoading = false;
        });
      }
      await Future.wait(
        projects.map((project) async {
          try {
            final summary = await widget.api.projectSummary(project.id);
            if (!mounted || !identical(_projectList, projects)) return;
            setState(() {
              project.data['total_products'] = summary['total_products'];
              project.data['counted_products'] = summary['counted_products'];
              project.data['progress'] = summary['progress'];
            });
          } catch (_) {
            // Keep the project accessible when its summary is unavailable.
          }
        }),
      );
    } catch (e) {
      if (mounted) setState(() => _projectsError = '$e');
    } finally {
      if (mounted) setState(() => _projectsLoading = false);
    }
  }

  Future<void> _openProject(int id) async {
    await Navigator.push<void>(
      context,
      MaterialPageRoute(
        builder:
            (_) => ProjectDetailPage(
              api: widget.api,
              projectId: id,
              canSupervise: _canSupervise,
              userId: _user.id,
            ),
      ),
    );
    if (mounted) await _loadProjects();
  }

  Future<void> _createProject() async {
    final id = await Navigator.push<int>(
      context,
      MaterialPageRoute(builder: (_) => CreateProjectPage(api: widget.api)),
    );
    if (!mounted || id == null) return;
    await _loadProjects();
    if (mounted) await _openProject(id);
  }

  String get _role =>
      _user.role.isEmpty
          ? ''
          : '${_user.role[0].toUpperCase()}${_user.role.substring(1)}';
  String get _initials =>
      _user.name
          .trim()
          .split(RegExp(r'\s+'))
          .where((part) => part.isNotEmpty)
          .take(2)
          .map((part) => part[0])
          .join()
          .toUpperCase();

  Future<void> _logout() async {
    setState(() => _busy = true);
    try {
      await widget.api.logout();
      if (mounted) widget.onLogout();
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('$error')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _checkConnection() async {
    setState(() => _busy = true);
    try {
      final user = await widget.api.restoreSession();
      if (!mounted) return;
      if (user == null) {
        widget.onLogout();
        return;
      }
      setState(() {
        _user = user;
        _lastChecked = DateTime.now();
      });
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Backend connection verified.')),
      );
    } catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('$error')));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _showInfo(String title, String message) {
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder:
          (context) => SafeArea(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(24, 8, 24, 32),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: Theme.of(context).textTheme.titleLarge),
                  const SizedBox(height: 12),
                  Text(
                    message,
                    style: const TextStyle(color: _muted, height: 1.5),
                  ),
                  const SizedBox(height: 20),
                  FilledButton(
                    onPressed: () => Navigator.pop(context),
                    child: const Text('Got it'),
                  ),
                ],
              ),
            ),
          ),
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: const Color(0xFFF3F5FA),
    appBar: AppBar(
      backgroundColor: Colors.transparent,
      foregroundColor: Colors.white,
      elevation: 0,
      title: const Text(
        'StockFlow Count',
        style: TextStyle(fontSize: 19, fontWeight: FontWeight.w700),
      ),
      flexibleSpace: Container(
        decoration: const BoxDecoration(
          gradient: LinearGradient(
            colors: [Color(0xFF4822BE), Color(0xFF352087)],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
        ),
      ),
      actions: [
        IconButton(
          tooltip: 'Notifications',
          onPressed:
              () => _showInfo('Notifications', 'You have no notifications.'),
          icon: const Icon(Icons.notifications_none_rounded),
        ),
        const SizedBox(width: 6),
      ],
    ),
    drawer: Drawer(
      child: SafeArea(
        child: Column(
          children: [
            Padding(padding: const EdgeInsets.all(24), child: _greeting()),
            const Divider(),
            for (final entry in [
              (Icons.folder_outlined, 'Projects', 0),
              (Icons.sync_rounded, 'Sync', 1),
              (Icons.person_outline, 'Profile', 2),
            ])
              ListTile(
                leading: Icon(entry.$1),
                title: Text(entry.$2),
                selected: _tab == entry.$3,
                onTap: () {
                  Navigator.pop(context);
                  setState(() => _tab = entry.$3);
                },
              ),
            const Spacer(),
            ListTile(
              leading: const Icon(Icons.logout),
              title: const Text('Logout'),
              enabled: !_busy,
              onTap: _logout,
            ),
            const SizedBox(height: 16),
          ],
        ),
      ),
    ),
    body: SafeArea(
      top: false,
      child: IndexedStack(
        index: _tab,
        children: [_projects(), _sync(), _profile()],
      ),
    ),
    floatingActionButton:
        _tab == 0 && _canSupervise
            ? FloatingActionButton(
              backgroundColor: _purple,
              foregroundColor: Colors.white,
              shape: const CircleBorder(),
              tooltip: 'Create project',
              onPressed: _createProject,
              child: const Icon(Icons.add, size: 30),
            )
            : null,
    bottomNavigationBar: NavigationBar(
      height: 62,
      backgroundColor: Colors.white,
      indicatorColor: Colors.transparent,
      selectedIndex: _tab,
      onDestinationSelected: (value) => setState(() => _tab = value),
      destinations: const [
        NavigationDestination(
          icon: Icon(Icons.home_outlined),
          selectedIcon: Icon(Icons.home_rounded, color: _purple),
          label: 'Projects',
        ),
        NavigationDestination(
          icon: Icon(Icons.sync_rounded),
          selectedIcon: Icon(Icons.sync_rounded, color: _purple),
          label: 'Sync',
        ),
        NavigationDestination(
          icon: Icon(Icons.person_outline_rounded),
          selectedIcon: Icon(Icons.person_rounded, color: _purple),
          label: 'Profile',
        ),
      ],
    ),
  );

  Widget _greeting() => Row(
    children: [
      Container(
        width: 48,
        height: 48,
        alignment: Alignment.center,
        decoration: const BoxDecoration(
          shape: BoxShape.circle,
          gradient: LinearGradient(
            colors: [Color(0xFF2985BF), Color(0xFF14477F)],
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
          ),
        ),
        child: Text(
          _initials,
          style: const TextStyle(
            color: Colors.white,
            fontWeight: FontWeight.w700,
            fontSize: 17,
          ),
        ),
      ),
      const SizedBox(width: 12),
      Expanded(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Hi, ${_user.name}',
              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 3),
            Text(_role, style: const TextStyle(color: _muted, fontSize: 14)),
          ],
        ),
      ),
    ],
  );

  Widget _projects() => RefreshIndicator(
    onRefresh: _loadProjects,
    child: ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(14, 20, 14, 80),
      children: [
        _greeting(),
        const SizedBox(height: 20),
        Row(
          children: [
            Expanded(
              child: _stat(
                Icons.folder_open_rounded,
                '${_projectList.length}',
                'Projects',
                _purple,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _stat(
                Icons.qr_code_scanner_rounded,
                '${_projectList.fold<int>(0, (total, p) => total + p.entriesCount)}',
                'Counts',
                _purple,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _stat(
                Icons.cloud_outlined,
                'No data',
                'To sync',
                const Color(0xFF17A65A),
              ),
            ),
          ],
        ),
        const SizedBox(height: 16),
        Row(
          children: [
            const Expanded(
              child: Text(
                'My Projects',
                style: TextStyle(
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF161927),
                ),
              ),
            ),
            IconButton(
              tooltip: 'Refresh projects',
              onPressed: _projectsLoading ? null : _loadProjects,
              icon: const Icon(Icons.refresh),
            ),
          ],
        ),
        const SizedBox(height: 14),
        if (_projectsLoading) const Center(child: CircularProgressIndicator()),
        if (_projectsError != null)
          _panel(
            child: Column(
              children: [
                Text(
                  _projectsError!,
                  style: TextStyle(color: Theme.of(context).colorScheme.error),
                ),
                TextButton(
                  onPressed: _loadProjects,
                  child: const Text('Retry loading projects'),
                ),
              ],
            ),
          ),
        if (!_projectsLoading && _projectsError == null && _projectList.isEmpty)
          _panel(
            child: Column(
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEFEBFF),
                    borderRadius: BorderRadius.circular(18),
                  ),
                  child: const Icon(
                    Icons.storefront_rounded,
                    color: _purple,
                    size: 34,
                  ),
                ),
                const SizedBox(height: 18),
                const Text(
                  'Ready for your first stock take',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
                ),
                const SizedBox(height: 10),
                Text(
                  _canSupervise
                      ? 'Create a project, select its client branch and assign your counting team.'
                      : 'Your supervisor will assign you to a counting project.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: _muted, height: 1.5),
                ),
                if (_canSupervise) ...[
                  const SizedBox(height: 18),
                  FilledButton.icon(
                    onPressed: _createProject,
                    icon: const Icon(Icons.add),
                    label: const Text('Create project'),
                  ),
                ],
              ],
            ),
          ),
        for (final project in _projectList)
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: _projectCard(project),
          ),
      ],
    ),
  );

  Widget _projectCard(CountProject project) {
    final total = (project.data['total_products'] as num?)?.toInt();
    final counted = (project.data['counted_products'] as num?)?.toInt();
    final progress = (project.data['progress'] as num?)?.toDouble();
    final active = project.status == 'active';
    return Card(
      child: InkWell(
        borderRadius: BorderRadius.circular(13),
        onTap: () => _openProject(project.id),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: const Color(0xFFEEEBFF),
                      borderRadius: BorderRadius.circular(11),
                    ),
                    child: const Icon(
                      Icons.storefront_rounded,
                      color: _purple,
                      size: 25,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          project.name,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 15,
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          project.branchName,
                          style: const TextStyle(
                            color: Color(0xFF44506D),
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 6),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 8,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color:
                          active
                              ? const Color(0xFFC6F1CE)
                              : const Color(0xFFFBECCD),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      active ? 'Active' : project.status,
                      style: const TextStyle(fontSize: 11),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 13),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    progress == null
                        ? 'Count events'
                        : 'Progress: ${progress.round()}%',
                    style: const TextStyle(fontSize: 12),
                  ),
                  Text(
                    total == null
                        ? '${project.entriesCount}'
                        : '${counted ?? 0} / $total',
                    style: const TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
              if (progress != null) ...[
                const SizedBox(height: 7),
                LinearProgressIndicator(
                  value: (progress / 100).clamp(0, 1),
                  minHeight: 8,
                  borderRadius: BorderRadius.circular(8),
                  color: const Color(0xFF1DA844),
                  backgroundColor: const Color(0xFFDFE3EC),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _stat(IconData icon, String value, String label, Color color) =>
      Container(
        padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 6),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(13),
          boxShadow: const [
            BoxShadow(
              color: Color(0x08606C95),
              blurRadius: 12,
              offset: Offset(0, 4),
            ),
          ],
        ),
        child: Column(
          children: [
            Icon(icon, color: color, size: 27),
            const SizedBox(height: 10),
            Text(
              value,
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 3),
            Text(label, style: const TextStyle(fontSize: 13, color: _muted)),
          ],
        ),
      );

  Widget _panel({required Widget child}) => Container(
    width: double.infinity,
    padding: const EdgeInsets.all(24),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      border: Border.all(color: const Color(0xFFE8ECF5)),
      boxShadow: const [
        BoxShadow(
          color: Color(0x06606C95),
          blurRadius: 14,
          offset: Offset(0, 4),
        ),
      ],
    ),
    child: child,
  );

  Widget _sync() => ListView(
    padding: const EdgeInsets.all(20),
    children: [
      const Text(
        'Sync',
        style: TextStyle(fontSize: 24, fontWeight: FontWeight.w800),
      ),
      const SizedBox(height: 20),
      _panel(
        child: Column(
          children: [
            const Icon(Icons.cloud_outlined, size: 52, color: _purple),
            const SizedBox(height: 18),
            const Text(
              'No counts waiting to sync',
              style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 10),
            const Text(
              'Count synchronization will be available with counting projects.',
              textAlign: TextAlign.center,
              style: TextStyle(color: _muted, height: 1.5),
            ),
            if (_lastChecked != null) ...[
              const SizedBox(height: 16),
              Text(
                'Connection checked at ${TimeOfDay.fromDateTime(_lastChecked!).format(context)}',
                style: const TextStyle(color: _muted),
              ),
            ],
            const SizedBox(height: 20),
            FilledButton.icon(
              onPressed: _busy ? null : _checkConnection,
              icon:
                  _busy
                      ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                      : const Icon(Icons.wifi_tethering),
              label: const Text('Check connection'),
            ),
          ],
        ),
      ),
    ],
  );

  Widget _profile() => ListView(
    padding: const EdgeInsets.all(20),
    children: [
      const Text(
        'Profile',
        style: TextStyle(fontSize: 24, fontWeight: FontWeight.w800),
      ),
      const SizedBox(height: 20),
      _panel(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _greeting(),
            const SizedBox(height: 24),
            const Divider(),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.mail_outline),
              title: const Text('Email'),
              subtitle: Text(_user.email),
            ),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.badge_outlined),
              title: const Text('Employee code'),
              subtitle: Text(_user.employeeCode),
            ),
            const SizedBox(height: 20),
            OutlinedButton.icon(
              onPressed: _busy ? null : _logout,
              icon: const Icon(Icons.logout),
              label: const Text('Logout'),
            ),
          ],
        ),
      ),
    ],
  );
}
