import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../services/api_service.dart';
import '../services/project_models.dart';

class ProjectSummaryPage extends StatefulWidget {
  const ProjectSummaryPage({
    super.key,
    required this.api,
    required this.project,
    required this.canComplete,
  });
  final ApiService api;
  final CountProject project;
  final bool canComplete;
  @override
  State<ProjectSummaryPage> createState() => _ProjectSummaryPageState();
}

class _ProjectSummaryPageState extends State<ProjectSummaryPage> {
  Map<String, dynamic>? _data;
  String? _error;
  bool _busy = false;
  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _error = null);
    try {
      final data = await widget.api.projectSummary(widget.project.id);
      if (mounted) setState(() => _data = data);
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    }
  }

  Future<void> _complete() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            title: const Text('Complete project?'),
            content: const Text(
              'This closes counting and product entry. Official stock will not change.',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Cancel'),
              ),
              FilledButton(
                onPressed: () => Navigator.pop(context, true),
                child: const Text('Complete'),
              ),
            ],
          ),
    );
    if (confirm != true || !mounted) return;
    setState(() => _busy = true);
    try {
      await widget.api.closeProject(widget.project.id);
      if (mounted) Navigator.pop(context, true);
    } catch (e) {
      if (mounted) setState(() => _error = '$e');
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _copy() async {
    String cell(dynamic v) => '"${v.toString().replaceAll('"', '""')}"';
    final lines = [
      'Product,Quantity,Count events',
      for (final p in (_data!['products'] as List))
        [p['name'], p['quantity'], p['events']].map(cell).join(','),
    ];
    await Clipboard.setData(ClipboardData(text: lines.join('\n')));
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Product summary copied as CSV.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final d = _data;
    return DefaultTabController(
      length: 3,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Project Summary'),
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
          bottom: const PreferredSize(
            preferredSize: Size.fromHeight(48),
            child: Material(
              color: Colors.white,
              child: TabBar(
                labelColor: Color(0xFF4923D7),
                unselectedLabelColor: Color(0xFF25304B),
                indicatorColor: Color(0xFF4923D7),
                tabs: [
                  Tab(text: 'Summary'),
                  Tab(text: 'By Product'),
                  Tab(text: 'By Member'),
                ],
              ),
            ),
          ),
        ),
        body:
            d == null
                ? Center(
                  child:
                      _error == null
                          ? const CircularProgressIndicator()
                          : Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(_error!),
                              TextButton(
                                onPressed: _load,
                                child: const Text('Retry'),
                              ),
                            ],
                          ),
                )
                : TabBarView(
                  children: [
                    ListView(
                      padding: const EdgeInsets.all(14),
                      children: [
                        if (_error != null)
                          Text(
                            _error!,
                            style: TextStyle(
                              color: Theme.of(context).colorScheme.error,
                            ),
                          ),
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 16,
                              vertical: 24,
                            ),
                            child: Row(
                              children: [
                                SizedBox(
                                  width: 120,
                                  height: 120,
                                  child: Stack(
                                    alignment: Alignment.center,
                                    children: [
                                      SizedBox.expand(
                                        child: CircularProgressIndicator(
                                          value: ((d['progress'] as num)
                                                      .toDouble() /
                                                  100)
                                              .clamp(0, 1),
                                          strokeWidth: 11,
                                          strokeCap: StrokeCap.round,
                                          color: const Color(0xFF1DA844),
                                          backgroundColor: const Color(
                                            0xFFE4E6ED,
                                          ),
                                        ),
                                      ),
                                      Column(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Text(
                                            '${d['progress']}%',
                                            style: const TextStyle(
                                              fontSize: 28,
                                              fontWeight: FontWeight.w800,
                                            ),
                                          ),
                                          const Text(
                                            'Progress',
                                            style: TextStyle(fontSize: 12),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                                const SizedBox(width: 20),
                                Expanded(
                                  child: Column(
                                    children: [
                                      _metric(
                                        'Total Products',
                                        '${d['total_products']}',
                                        Icons.inventory_2_outlined,
                                      ),
                                      const Divider(height: 12),
                                      _metric(
                                        'Counted Products',
                                        '${d['counted_products']}',
                                        Icons.check_rounded,
                                      ),
                                      const Divider(height: 12),
                                      _metric(
                                        'Total Quantity',
                                        '${d['total_quantity']}',
                                        Icons.layers_outlined,
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 18),
                        Row(
                          children: [
                            const Expanded(
                              child: Text(
                                'Team Progress',
                                style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                            Builder(
                              builder:
                                  (context) => TextButton(
                                    onPressed:
                                        () => DefaultTabController.of(
                                          context,
                                        ).animateTo(2),
                                    child: const Text('See All'),
                                  ),
                            ),
                          ],
                        ),
                        ..._members(d),
                      ],
                    ),
                    ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        for (final p in d['products'] as List)
                          Card(
                            child: ListTile(
                              title: Text(p['name'] as String? ?? 'Product'),
                              subtitle: Text('${p['events']} count events'),
                              trailing: Text(
                                '${p['quantity']}',
                                style: const TextStyle(
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ),
                        if ((d['products'] as List).isEmpty)
                          const ListTile(
                            title: Text('No counted products yet.'),
                          ),
                      ],
                    ),
                    ListView(
                      padding: const EdgeInsets.all(16),
                      children: _members(d),
                    ),
                  ],
                ),
        bottomNavigationBar:
            d == null
                ? null
                : SafeArea(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _copy,
                            icon: const Icon(Icons.file_download_outlined),
                            label: const Text('Export CSV'),
                          ),
                        ),
                        if (widget.canComplete &&
                            widget.project.status == 'active') ...[
                          const SizedBox(width: 12),
                          Expanded(
                            child: FilledButton.icon(
                              onPressed: _busy ? null : _complete,
                              style: FilledButton.styleFrom(
                                backgroundColor: const Color(0xFF199B43),
                              ),
                              icon: const Icon(Icons.check),
                              label: Text(
                                _busy ? 'Closing…' : 'Complete project',
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
      ),
    );
  }

  List<Widget> _members(Map<String, dynamic> data) => [
    for (final m in data['members'] as List) _member(m, data),
    if ((data['members'] as List).isEmpty)
      const ListTile(title: Text('No member counts yet.')),
  ];

  Widget _member(dynamic m, Map<String, dynamic> data) {
    final name = m['name'] as String;
    final initials =
        name
            .trim()
            .split(RegExp(r'\s+'))
            .where((p) => p.isNotEmpty)
            .take(2)
            .map((p) => p[0])
            .join();
    final events = (m['events'] as num).toDouble();
    final total = (data['events'] as num?)?.toDouble() ?? 0;
    final share = total > 0 ? (events / total).clamp(0.0, 1.0) : 0.0;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Row(
          children: [
            CircleAvatar(
              backgroundColor: const Color(0xFFDEDAFF),
              foregroundColor: const Color(0xFF35219D),
              child: Text(
                initials,
                style: const TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          name,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 14,
                          ),
                        ),
                      ),
                      Text(
                        '${(share * 100).round()}%',
                        style: const TextStyle(fontWeight: FontWeight.w600),
                      ),
                    ],
                  ),
                  const SizedBox(height: 3),
                  Text(
                    '${m['events']} counts',
                    style: const TextStyle(
                      fontSize: 12,
                      color: Color(0xFF44506D),
                    ),
                  ),
                  const SizedBox(height: 6),
                  LinearProgressIndicator(
                    value: share,
                    minHeight: 7,
                    borderRadius: BorderRadius.circular(6),
                    color: const Color(0xFF1DA844),
                    backgroundColor: const Color(0xFFDFE3EC),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _metric(String title, String value, IconData icon) => Row(
    children: [
      Icon(
        icon,
        size: 25,
        color:
            title == 'Counted Products'
                ? const Color(0xFF1DA844)
                : const Color(0xFF535D7C),
      ),
      const SizedBox(width: 10),
      Expanded(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: const TextStyle(fontSize: 11, color: Color(0xFF364362)),
            ),
            Text(
              value,
              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800),
            ),
          ],
        ),
      ),
    ],
  );
}
