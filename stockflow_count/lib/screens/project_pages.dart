import 'package:flutter/material.dart';
import '../services/api_service.dart';
import '../services/project_models.dart';
import 'product_form_page.dart';
import 'counting_page.dart';
import 'project_summary_page.dart';

class CreateProjectPage extends StatefulWidget {
  const CreateProjectPage({super.key, required this.api});
  final ApiService api;
  @override
  State<CreateProjectPage> createState() => _CreateProjectPageState();
}

class _CreateProjectPageState extends State<CreateProjectPage> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _search = TextEditingController();
  List<ClientOption> _clients = [];
  ClientOption? _client;
  int? _branch;
  bool _loading = true;
  bool _saving = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _name.dispose();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final clients = await widget.api.projectClients(
        search: _search.text.trim(),
      );
      if (mounted) {
        setState(() {
          _clients = clients;
          _client = null;
          _branch = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _save() async {
    if (_saving || !_form.currentState!.validate()) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      final project = await widget.api.createProject(
        name: _name.text,
        businessId: _client!.id,
        branchId: _branch!,
      );
      if (mounted) Navigator.pop(context, project.id);
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Create project')),
    body: Form(
      key: _form,
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const Text(
            'New stock take',
            style: TextStyle(fontSize: 24, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 8),
          const Text(
            'Select the client and branch. You will become the project supervisor and can assign your team next.',
          ),
          const SizedBox(height: 24),
          TextFormField(
            controller: _name,
            maxLength: 255,
            decoration: const InputDecoration(labelText: 'Project name'),
            validator:
                (v) =>
                    v == null || v.trim().isEmpty
                        ? 'Enter a project name'
                        : null,
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _search,
            maxLength: 100,
            decoration: InputDecoration(
              labelText: 'Search client businesses',
              suffixIcon: IconButton(
                tooltip: 'Search clients',
                onPressed: _loading || _saving ? null : _load,
                icon: const Icon(Icons.search),
              ),
            ),
            onSubmitted: (_) {
              if (!_loading && !_saving) _load();
            },
          ),
          if (_loading)
            const Padding(
              padding: EdgeInsets.all(20),
              child: Center(child: CircularProgressIndicator()),
            ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 12),
              child: Text(
                _error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ),
          if (!_loading) ...[
            DropdownButtonFormField<int>(
              key: ValueKey(_clients),
              value: _client?.id,
              isExpanded: true,
              decoration: const InputDecoration(labelText: 'Client business'),
              items:
                  _clients
                      .map(
                        (c) => DropdownMenuItem(
                          value: c.id,
                          child: Text(c.name, overflow: TextOverflow.ellipsis),
                        ),
                      )
                      .toList(),
              onChanged:
                  _saving
                      ? null
                      : (id) => setState(() {
                        _client = _clients.firstWhere((c) => c.id == id);
                        _branch = null;
                      }),
              validator: (v) => v == null ? 'Select a client business' : null,
            ),
            if (_clients.isEmpty)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 12),
                child: Text('No client businesses found. Try another search.'),
              ),
            const SizedBox(height: 18),
            DropdownButtonFormField<int>(
              key: ValueKey(_client?.id),
              value: _branch,
              isExpanded: true,
              decoration: const InputDecoration(labelText: 'Branch'),
              items:
                  (_client?.branches ?? [])
                      .map(
                        (b) => DropdownMenuItem(
                          value: (b['id'] as num).toInt(),
                          child: Text(
                            b['name'] as String,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                      )
                      .toList(),
              onChanged:
                  _saving || _client == null
                      ? null
                      : (id) => setState(() => _branch = id),
              validator: (v) => v == null ? 'Select a branch' : null,
            ),
            if (_client != null && _client!.branches.isEmpty)
              const Padding(
                padding: EdgeInsets.only(top: 12),
                child: Text(
                  'This client has no branches. Add a branch in StockFlowKP first.',
                ),
              ),
          ],
          const SizedBox(height: 28),
          FilledButton.icon(
            onPressed: _saving || _loading ? null : _save,
            icon:
                _saving
                    ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                    : const Icon(Icons.add),
            label: const Text('Create project'),
          ),
        ],
      ),
    ),
  );
}

class ProjectDetailPage extends StatefulWidget {
  const ProjectDetailPage({
    super.key,
    required this.api,
    required this.projectId,
    required this.canSupervise,
    this.userId = 0,
  });
  final ApiService api;
  final int projectId;
  final bool canSupervise;
  final int userId;
  @override
  State<ProjectDetailPage> createState() => _ProjectDetailPageState();
}

class _ProjectDetailPageState extends State<ProjectDetailPage> {
  CountProject? _project;
  String? _error;
  bool _loading = true;
  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final p = await widget.api.project(widget.projectId);
      if (mounted) {
        setState(() => _project = p);
        await _loadData();
      }
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _assign() async {
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) => AssignMemberPage(api: widget.api, project: _project!),
      ),
    );
    if (saved == true && mounted) await _load();
  }

  List<TempProduct> _products = [];
  Map<String, dynamic>? _summary;
  String? _dataError;
  final _search = TextEditingController();

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    try {
      final products = await widget.api.tempProducts(widget.projectId);
      if (mounted) setState(() => _products = products);
      final summary = await widget.api.projectSummary(widget.projectId);
      if (mounted) {
        setState(() {
          _products = products;
          _summary = summary;
          _dataError = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _dataError = '$e');
    }
  }

  Future<void> _searchProducts() async {
    try {
      final products = await widget.api.findTempProducts(
        widget.projectId,
        search: _search.text.trim(),
      );
      if (mounted) {
        setState(() {
          _products = products;
          _dataError = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _dataError = '$e');
    }
  }

  Future<void> _productForm([TempProduct? product]) async {
    final saved = await Navigator.push<TempProduct>(
      context,
      MaterialPageRoute(
        builder:
            (_) => ProductFormPage(
              api: widget.api,
              projectId: widget.projectId,
              product: product,
            ),
      ),
    );
    if (saved != null && mounted) await _load();
  }

  Future<void> _count() async {
    await Navigator.push<void>(
      context,
      MaterialPageRoute(
        builder: (_) => CountingPage(api: widget.api, project: _project!),
      ),
    );
    if (mounted) await _load();
  }

  Future<void> _showSummary() async {
    await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder:
            (_) => ProjectSummaryPage(
              api: widget.api,
              project: _project!,
              canComplete:
                  widget.canSupervise && _project!.myRole == 'supervisor',
            ),
      ),
    );
    if (mounted) await _load();
  }

  Future<void> _myCounts() async {
    await Navigator.push<void>(
      context,
      MaterialPageRoute(
        builder:
            (_) => MyCountsPage(api: widget.api, projectId: widget.projectId),
      ),
    );
  }

  Future<void> _shelves() async {
    await Navigator.push<void>(
      context,
      MaterialPageRoute(
        builder:
            (_) => ShelvesPage(api: widget.api, projectId: widget.projectId),
      ),
    );
    if (mounted) await _load();
  }

  @override
  Widget build(BuildContext context) {
    final p = _project;
    return DefaultTabController(
      length: 3,
      child: Scaffold(
        backgroundColor: const Color(0xFFF3F5FA),
        appBar: AppBar(
          title: Text(p?.name ?? 'Project'),
          backgroundColor: const Color(0xFF3E279C),
          flexibleSpace: const DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [Color(0xFF4826B4), Color(0xFF38268D)],
              ),
            ),
          ),
          foregroundColor: Colors.white,
          actions: [
            IconButton(
              tooltip: 'Refresh project',
              onPressed: _loading ? null : _load,
              icon: const Icon(Icons.refresh),
            ),
          ],
        ),
        body:
            _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!),
                        TextButton(
                          onPressed: _load,
                          child: const Text('Retry'),
                        ),
                      ],
                    ),
                  ),
                )
                : Column(
                  children: [
                    Container(
                      color: Colors.white,
                      padding: const EdgeInsets.all(14),
                      child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: const Color(0xFFECE6FF),
                              borderRadius: BorderRadius.circular(13),
                            ),
                            child: const Icon(
                              Icons.storefront_rounded,
                              color: Color(0xFF4923D7),
                              size: 32,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  p!.name,
                                  style: const TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '${p.branchName} • CNT-${p.id.toString().padLeft(5, '0')}',
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  '${p.status} • Team: ${p.members.length} members',
                                  style: const TextStyle(
                                    color: Color(0xFF168549),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    const Material(
                      color: Colors.white,
                      child: TabBar(
                        tabs: [
                          Tab(text: 'Overview'),
                          Tab(text: 'Team'),
                          Tab(text: 'Products'),
                        ],
                      ),
                    ),
                    Expanded(
                      child: TabBarView(
                        children: [
                          ListView(
                            padding: const EdgeInsets.all(14),
                            children: [
                              if (_dataError != null)
                                Card(
                                  child: Padding(
                                    padding: const EdgeInsets.all(16),
                                    child: Column(
                                      children: [
                                        Text(_dataError!),
                                        TextButton(
                                          onPressed: _loadData,
                                          child: const Text(
                                            'Retry product data',
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              Row(
                                children: [
                                  Expanded(
                                    child: _statCard(
                                      'Products',
                                      _summary?['total_products']?.toString() ??
                                          '—',
                                      Icons.inventory_2_outlined,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: _statCard(
                                      'Counted',
                                      _summary?['counted_products']
                                              ?.toString() ??
                                          '—',
                                      Icons.task_alt,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 14),
                              Card(
                                child: Padding(
                                  padding: const EdgeInsets.all(14),
                                  child: Column(
                                    children: [
                                      Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.spaceBetween,
                                        children: [
                                          const Text('Progress'),
                                          Text(
                                            '${_summary?['progress'] ?? 0}%',
                                            style: const TextStyle(
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 12),
                                      LinearProgressIndicator(
                                        value:
                                            ((_summary?['progress'] as num?)
                                                    ?.toDouble() ??
                                                0) /
                                            100,
                                        minHeight: 10,
                                        borderRadius: BorderRadius.circular(8),
                                        color: Colors.green,
                                        backgroundColor: const Color(
                                          0xFFE2E5EE,
                                        ),
                                      ),
                                      const SizedBox(height: 10),
                                      const Text(
                                        'Based on products registered in this project.',
                                        style: TextStyle(
                                          fontSize: 12,
                                          color: Colors.grey,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                              const SizedBox(height: 20),
                              OutlinedButton.icon(
                                onPressed: _shelves,
                                icon: const Icon(Icons.shelves),
                                label: Text(
                                  'Shelf configuration (${p.zones.length})',
                                ),
                              ),
                              if (p.allows('can_create_products'))
                                FilledButton.icon(
                                  onPressed: () => _productForm(),
                                  icon: const Icon(Icons.add_box_outlined),
                                  label: const Text('Add product'),
                                ),
                              const SizedBox(height: 12),
                              if (p.allows('can_count'))
                                FilledButton.icon(
                                  onPressed: _count,
                                  icon: const Icon(Icons.qr_code_scanner),
                                  label: const Text('Start Counting'),
                                ),
                              const SizedBox(height: 12),
                              Card(
                                child: ListTile(
                                  leading: const Icon(
                                    Icons.receipt_long,
                                    color: Color(0xFF4923D7),
                                  ),
                                  title: const Text('My Counts'),
                                  subtitle: Text(
                                    '${p.entriesCount} entries in project',
                                  ),
                                  trailing: const Icon(Icons.chevron_right),
                                  onTap: _myCounts,
                                ),
                              ),
                              Card(
                                child: ListTile(
                                  leading: const Icon(
                                    Icons.bar_chart,
                                    color: Color(0xFF4923D7),
                                  ),
                                  title: const Text('Project Summary'),
                                  trailing: const Icon(Icons.chevron_right),
                                  onTap: _showSummary,
                                ),
                              ),
                              Card(
                                child: ListTile(
                                  leading: const Icon(
                                    Icons.refresh,
                                    color: Color(0xFF4923D7),
                                  ),
                                  title: const Text('Refresh project'),
                                  subtitle: const Text(
                                    'Get latest data from backend',
                                  ),
                                  onTap: _load,
                                ),
                              ),
                            ],
                          ),
                          ListView(
                            padding: const EdgeInsets.all(14),
                            children: [
                              Row(
                                children: [
                                  const Expanded(
                                    child: Text(
                                      'Assigned team',
                                      style: TextStyle(
                                        fontSize: 20,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                  ),
                                  if (widget.canSupervise &&
                                      p.myRole == 'supervisor' &&
                                      p.status == 'active')
                                    FilledButton.icon(
                                      onPressed: _assign,
                                      icon: const Icon(Icons.person_add_alt_1),
                                      label: const Text('Assign'),
                                    ),
                                ],
                              ),
                              const SizedBox(height: 12),
                              for (final m in p.members)
                                Card(
                                  child: ListTile(
                                    leading: const CircleAvatar(
                                      child: Icon(Icons.person_outline),
                                    ),
                                    title: Text(m['name'] as String),
                                    subtitle: Text(
                                      '${m['employee_code']} • ${m['role']}\nCreate: ${_yes(m['can_create_products'])} · Edit: ${_yes(m['can_edit_products'])} · Count: ${_yes(m['can_count'])}',
                                    ),
                                    isThreeLine: true,
                                    trailing: Text(
                                      m['status'] as String? ?? 'active',
                                    ),
                                  ),
                                ),
                              if (p.members.isEmpty)
                                const Text('No team members assigned.'),
                            ],
                          ),
                          ListView(
                            padding: const EdgeInsets.all(14),
                            children: [
                              if (p.allows('can_create_products'))
                                FilledButton.icon(
                                  onPressed: () => _productForm(),
                                  icon: const Icon(Icons.add),
                                  label: const Text('Add product'),
                                ),
                              const SizedBox(height: 16),
                              TextField(
                                controller: _search,
                                decoration: InputDecoration(
                                  labelText: 'Search name, barcode or SKU',
                                  prefixIcon: const Icon(Icons.search),
                                  suffixIcon: IconButton(
                                    tooltip: 'Search products',
                                    onPressed: _searchProducts,
                                    icon: const Icon(Icons.arrow_forward),
                                  ),
                                ),
                                onSubmitted: (_) => _searchProducts(),
                                onChanged: (_) => setState(() {}),
                              ),
                              const SizedBox(height: 16),
                              const Text(
                                'Showing up to 30 results. Submit a search to find other products.',
                              ),
                              if (_dataError != null)
                                Text(
                                  _dataError!,
                                  style: TextStyle(
                                    color: Theme.of(context).colorScheme.error,
                                  ),
                                ),
                              for (final product in _products.where(
                                (p) =>
                                    [p.name, p.barcode ?? '', p.sku ?? ''].any(
                                      (v) => v.toLowerCase().contains(
                                        _search.text.trim().toLowerCase(),
                                      ),
                                    ),
                              ))
                                Card(
                                  child: ListTile(
                                    leading: const Icon(
                                      Icons.inventory_2_outlined,
                                      color: Color(0xFF4923D7),
                                    ),
                                    title: Text(product.name),
                                    subtitle: Text(
                                      'SKU: ${product.sku ?? '—'} • ${product.unit}\n${product.status}',
                                    ),
                                    isThreeLine: true,
                                    trailing:
                                        product.status == 'pending' &&
                                                p.allows('can_edit_products') &&
                                                ((widget.canSupervise &&
                                                        p.myRole ==
                                                            'supervisor') ||
                                                    product.creatorId ==
                                                        widget.userId)
                                            ? IconButton(
                                              tooltip: 'Edit product',
                                              icon: const Icon(
                                                Icons.edit_outlined,
                                              ),
                                              onPressed:
                                                  () => _productForm(product),
                                            )
                                            : null,
                                  ),
                                ),
                              if (_products.isEmpty && _dataError == null)
                                const Padding(
                                  padding: EdgeInsets.all(24),
                                  child: Text(
                                    'No temporary products yet. Add your first product.',
                                  ),
                                ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
      ),
    );
  }

  Widget _statCard(String label, String value, IconData icon) => Card(
    child: Padding(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: [
          Icon(icon, color: const Color(0xFF4923D7)),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              children: [
                Text(label),
                Text(
                  value,
                  style: const TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    ),
  );
  String _yes(dynamic value) => value == true || value == 1 ? 'Yes' : 'No';
}

String _countTime(dynamic value) {
  final date = DateTime.tryParse(value?.toString() ?? '')?.toLocal();
  if (date == null) return 'Not recorded';
  String two(int n) => n.toString().padLeft(2, '0');
  return '${date.year}-${two(date.month)}-${two(date.day)} ${two(date.hour)}:${two(date.minute)} (local)';
}

class ShelvesPage extends StatefulWidget {
  const ShelvesPage({super.key, required this.api, required this.projectId});
  final ApiService api;
  final int projectId;
  @override
  State<ShelvesPage> createState() => _ShelvesPageState();
}

class _ShelvesPageState extends State<ShelvesPage> {
  final _name = TextEditingController();
  List<Map<String, dynamic>>? _shelves;
  String? _error;
  bool _busy = false;
  bool _canManage = false;
  int? _editingShelf;
  List<Map<String, dynamic>> _members = [];
  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _name.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    try {
      final project = await widget.api.project(widget.projectId);
      if (mounted)
        setState(() {
          _shelves = project.zones;
          _canManage = project.data['can_manage_shelves'] == true;
          _members =
              (project.data['members'] as List? ?? [])
                  .map((m) => Map<String, dynamic>.from(m as Map))
                  .toList();
          _error = null;
        });
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    }
  }

  Future<void> _add() async {
    if (_busy || _name.text.trim().isEmpty) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      if (_editingShelf == null) {
        await widget.api.createShelf(widget.projectId, _name.text);
      } else {
        await widget.api.renameShelf(
          widget.projectId,
          _editingShelf!,
          _name.text,
        );
      }
      if (!mounted) return;
      _name.clear();
      _editingShelf = null;
      await _load();
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _assign(Map<String, dynamic> shelf) async {
    final selected =
        (shelf['assigned_team_member_ids'] as List? ?? [])
            .map((id) => (id as num).toInt())
            .toSet();
    final saved = await showDialog<bool>(
      context: context,
      builder:
          (context) => StatefulBuilder(
            builder:
                (context, update) => AlertDialog(
                  title: Text('Assign users: ${shelf['name']}'),
                  content: SizedBox(
                    width: double.maxFinite,
                    child: SingleChildScrollView(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          for (final member in _members.where(
                            (m) => m['status'] == 'active',
                          ))
                            CheckboxListTile(
                              title: Text(member['name'] as String),
                              subtitle: Text(
                                member['employee_code'] as String? ?? '',
                              ),
                              value: selected.contains(
                                (member['team_member_id'] as num).toInt(),
                              ),
                              onChanged:
                                  (checked) => update(() {
                                    final id =
                                        (member['team_member_id'] as num)
                                            .toInt();
                                    checked == true
                                        ? selected.add(id)
                                        : selected.remove(id);
                                  }),
                            ),
                        ],
                      ),
                    ),
                  ),
                  actions: [
                    TextButton(
                      onPressed: () => Navigator.pop(context, false),
                      child: const Text('Cancel'),
                    ),
                    FilledButton(
                      onPressed: () => Navigator.pop(context, true),
                      child: const Text('Save assignments'),
                    ),
                  ],
                ),
          ),
    );
    if (saved != true || !mounted) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.api.assignShelf(
        widget.projectId,
        (shelf['id'] as num).toInt(),
        selected.toList(),
      );
      await _load();
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String _assignedNames(Map<String, dynamic> shelf) {
    final ids = shelf['assigned_team_member_ids'] as List? ?? [];
    final names = _members
        .where((m) => ids.contains(m['team_member_id']))
        .map((m) => m['name'])
        .join(', ');
    return names.isEmpty ? 'No users assigned' : 'Assigned: $names';
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Shelf configuration')),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        const Text(
          'Register shelves, for example A1, A2 or B1. Tap a shelf to assign users. Once assignments are configured, counters can count only their assigned shelves.',
        ),
        const SizedBox(height: 16),
        if (!_canManage && _shelves != null)
          const Text('Your project supervisor can add or rename shelves.'),
        if (_canManage)
          TextField(
            controller: _name,
            enabled: !_busy,
            maxLength: 255,
            decoration: const InputDecoration(labelText: 'Shelf name'),
            onSubmitted: (_) => _add(),
          ),
        if (_canManage)
          FilledButton(
            onPressed: _busy ? null : _add,
            child: Text(
              _busy
                  ? 'Saving…'
                  : _editingShelf == null
                  ? 'Add shelf'
                  : 'Save shelf name',
            ),
          ),
        if (_editingShelf != null)
          TextButton(
            onPressed:
                _busy
                    ? null
                    : () => setState(() {
                      _editingShelf = null;
                      _name.clear();
                    }),
            child: const Text('Cancel rename'),
          ),
        if (_error != null)
          Text(
            _error!,
            style: TextStyle(color: Theme.of(context).colorScheme.error),
          ),
        if (_shelves == null && _error == null)
          const Center(child: CircularProgressIndicator()),
        if (_shelves?.isEmpty == true)
          const ListTile(title: Text('No shelves configured yet.')),
        for (final shelf in _shelves ?? <Map<String, dynamic>>[])
          ListTile(
            leading: const Icon(Icons.shelves),
            title: Text(shelf['name'] as String),
            subtitle: Text(_assignedNames(shelf)),
            onTap: _canManage && !_busy ? () => _assign(shelf) : null,
            trailing:
                _canManage
                    ? IconButton(
                      tooltip: 'Rename shelf',
                      icon: const Icon(Icons.edit_outlined),
                      onPressed:
                          _busy
                              ? null
                              : () => setState(() {
                                _editingShelf = (shelf['id'] as num).toInt();
                                _name.text = shelf['name'] as String;
                              }),
                    )
                    : null,
          ),
      ],
    ),
  );
}

class MyCountsPage extends StatelessWidget {
  MyCountsPage({
    super.key,
    required ApiService api,
    required int projectId,
    this.all = false,
  }) : _entries = all ? api.countEntries(projectId) : api.myCounts(projectId);
  final bool all;
  final Future<List<Map<String, dynamic>>> _entries;
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(all ? 'Counted products' : 'My Counts')),
    body: FutureBuilder<List<Map<String, dynamic>>>(
      future: _entries,
      builder: (context, snapshot) {
        if (snapshot.hasError) {
          return Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Text('${snapshot.error}'),
            ),
          );
        }
        if (!snapshot.hasData) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.data!.isEmpty) {
          return const Center(child: Text('No counts submitted yet.'));
        }
        return ListView(
          children: [
            for (final entry in snapshot.data!)
              ListTile(
                leading: const Icon(Icons.receipt_long),
                title: Text(
                  entry['product_name'] as String? ??
                      'Product #${entry['temp_product_id'] ?? entry['official_product_id']}',
                ),
                subtitle: Text(
                  'Barcode: ${entry['product_barcode'] ?? '—'}\nCounted by: ${entry['counter_name'] ?? 'Unknown'}\nShelf: ${entry['shelf_name'] ?? 'Not recorded'}\nTime: ${_countTime(entry['counted_at'])}',
                ),
                trailing: Text(
                  '${entry['quantity']} ${entry['product_unit'] ?? ''}',
                ),
              ),
          ],
        );
      },
    ),
  );
}

class AssignMemberPage extends StatefulWidget {
  const AssignMemberPage({super.key, required this.api, required this.project});
  final ApiService api;
  final CountProject project;
  @override
  State<AssignMemberPage> createState() => _AssignMemberPageState();
}

class _AssignMemberPageState extends State<AssignMemberPage> {
  final _search = TextEditingController();
  List<TeamOption> _team = [];
  TeamOption? _selected;
  String _role = 'counter';
  bool _create = true,
      _edit = true,
      _count = true,
      _loading = true,
      _saving = false;
  String? _error;
  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final team = await widget.api.projectTeamOptions(
        widget.project.id,
        search: _search.text.trim(),
      );
      if (mounted) {
        setState(() {
          _team = team;
          _selected = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _choose(int? id) {
    if (id == null) return;
    final team = _team.firstWhere((m) => m.id == id);
    final assigned =
        widget.project.members
            .where((m) => m['team_member_id'] == id)
            .firstOrNull;
    bool allowed(String key) =>
        assigned == null || assigned[key] == true || assigned[key] == 1;
    setState(() {
      _selected = team;
      _role =
          team.canSupervise
              ? (assigned?['role'] as String? ?? 'counter')
              : 'counter';
      _create = allowed('can_create_products');
      _edit = allowed('can_edit_products');
      _count = allowed('can_count');
    });
  }

  Future<void> _save() async {
    if (_selected == null || _saving) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      await widget.api.assignProjectMember(
        widget.project.id,
        teamMemberId: _selected!.id,
        role: _role,
        canCreate: _create,
        canEdit: _edit,
        canCount: _count,
      );
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Assign team member')),
    body: ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Text(
          widget.project.name,
          style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 8),
        const Text(
          'Select a member to assign or update their existing project permissions.',
        ),
        const SizedBox(height: 20),
        TextField(
          controller: _search,
          maxLength: 100,
          decoration: InputDecoration(
            labelText: 'Search name or employee code',
            suffixIcon: IconButton(
              tooltip: 'Search members',
              onPressed: _loading || _saving ? null : _load,
              icon: const Icon(Icons.search),
            ),
          ),
          onSubmitted: (_) {
            if (!_loading && !_saving) _load();
          },
        ),
        if (_loading) const Center(child: CircularProgressIndicator()),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 12),
            child: Text(
              _error!,
              style: TextStyle(color: Theme.of(context).colorScheme.error),
            ),
          ),
        if (!_loading) ...[
          DropdownButtonFormField<int>(
            key: ValueKey(_team),
            value: _selected?.id,
            isExpanded: true,
            decoration: const InputDecoration(labelText: 'Team member'),
            items:
                _team
                    .map(
                      (m) => DropdownMenuItem(
                        value: m.id,
                        child: Text(
                          '${m.name} (${m.code})',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    )
                    .toList(),
            onChanged: _saving ? null : _choose,
          ),
          if (_team.isEmpty)
            const Padding(
              padding: EdgeInsets.all(12),
              child: Text('No active team members found.'),
            ),
          const SizedBox(height: 20),
          DropdownButtonFormField<String>(
            key: ValueKey('${_selected?.id}-$_role'),
            value: _role,
            decoration: const InputDecoration(labelText: 'Project role'),
            items: [
              const DropdownMenuItem(value: 'counter', child: Text('Counter')),
              if (_selected?.canSupervise == true)
                const DropdownMenuItem(
                  value: 'supervisor',
                  child: Text('Supervisor'),
                ),
            ],
            onChanged:
                _selected == null || _saving
                    ? null
                    : (v) => setState(() => _role = v!),
          ),
          const SizedBox(height: 16),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('Create temporary products'),
            value: _create,
            onChanged: _saving ? null : (v) => setState(() => _create = v),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('Edit own pending products'),
            value: _edit,
            onChanged: _saving ? null : (v) => setState(() => _edit = v),
          ),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('Submit counts'),
            value: _count,
            onChanged: _saving ? null : (v) => setState(() => _count = v),
          ),
          const SizedBox(height: 20),
          FilledButton(
            onPressed: _selected == null || _saving ? null : _save,
            child: Text(_saving ? 'Saving…' : 'Save assignment'),
          ),
        ],
      ],
    ),
  );
}
