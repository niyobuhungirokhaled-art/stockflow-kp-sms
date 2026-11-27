import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/superadmin_api_service.dart';
import 'customer_location.dart';

class AdminManagementPanel extends StatefulWidget {
  final SuperAdminApiService api;
  final bool finance;
  const AdminManagementPanel({
    super.key,
    required this.api,
    this.finance = false,
  });

  @override
  State<AdminManagementPanel> createState() => _AdminManagementPanelState();
}

class _AdminManagementPanelState extends State<AdminManagementPanel> {
  Future<void> _callCustomer(String phone) async {
    final number = phone.replaceAll(RegExp(r'[\s().-]'), '');
    if (!RegExp(r'^\+?[0-9]{3,15}$').hasMatch(number)) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Please edit the customer and enter a valid phone number.',
          ),
        ),
      );
      return;
    }
    try {
      if (!await launchUrl(
        Uri(scheme: 'tel', path: number),
        mode: LaunchMode.externalApplication,
      )) {
        throw Exception('Dialer unavailable');
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Unable to open the dialer. Call $phone manually.'),
          ),
        );
      }
    }
  }

  final _search = TextEditingController();
  final _money = NumberFormat('#,##0.00');
  Map<String, dynamic> _result = {};
  bool _loading = true;
  String? _error;
  int _page = 1;
  int _version = 0;
  bool _visits = false;
  String _type = '';
  String _status = '';
  String _query = '';
  String? _from;
  String? _to;
  String get _resource =>
      widget.finance
          ? 'finance-transactions'
          : _visits
          ? 'customer-visits'
          : 'customer-prospects';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _version++;
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final version = ++_version;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await widget.api.fetch(
        _resource,
        page: _page,
        search: _query,
        filters: {
          if (_type.isNotEmpty) 'type': _type,
          if (_status.isNotEmpty) 'status': _status,
          if (_from != null) 'from': _from!,
          if (_to != null) 'to': _to!,
        },
      );
      if (mounted && version == _version) setState(() => _result = result);
    } catch (error) {
      if (mounted && version == _version) {
        setState(() => _error = _message(error));
      }
    } finally {
      if (mounted && version == _version) setState(() => _loading = false);
    }
  }

  Future<void> _edit([Map<String, dynamic>? row]) async {
    final resource = _resource;
    final saved = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder:
          (_) => _RecordEditor(api: widget.api, resource: resource, row: row),
    );
    if (mounted && saved == true) {
      _page = 1;
      await _load();
    }
  }

  Future<void> _delete(Map<String, dynamic> row) async {
    final resource = _resource;
    final confirmed = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            title: const Text('Delete record?'),
            content: Text(
              resource == 'customer-prospects'
                  ? 'This will also delete all visits recorded for this customer.'
                  : 'This record will be permanently deleted.',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Cancel'),
              ),
              FilledButton(
                onPressed: () => Navigator.pop(context, true),
                child: const Text('Delete'),
              ),
            ],
          ),
    );
    if (confirmed != true || !mounted) return;
    setState(() => _loading = true);
    try {
      await widget.api.delete(resource, (row['id'] as num).toInt());
      if (mounted) {
        _page = 1;
        await _load();
      }
    } catch (error) {
      if (mounted) {
        setState(() => _loading = false);
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(_message(error))));
      }
    }
  }

  Future<void> _date(bool from) async {
    final selected = await showDatePicker(
      context: context,
      initialDate:
          DateTime.tryParse((from ? _from : _to) ?? '') ?? DateTime.now(),
      firstDate: DateTime(2000),
      lastDate: DateTime(2100),
    );
    if (!mounted || selected == null) return;
    final value = DateFormat('yyyy-MM-dd').format(selected);
    if (from) {
      _from = value;
    } else {
      _to = value;
    }
    if (_from != null && _to != null && _from!.compareTo(_to!) > 0) {
      if (from) {
        _to = _from;
      } else {
        _from = _to;
      }
    }
    _page = 1;
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    final rows =
        (_result['data'] as List? ?? [])
            .map((row) => Map<String, dynamic>.from(row as Map))
            .toList();
    final summary = _result['summary'] as Map?;
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 20),
          child: Column(
            children: [
              if (!widget.finance)
                Row(
                  children: [
                    ChoiceChip(
                      label: const Text('Customers'),
                      selected: !_visits,
                      onSelected:
                          _loading
                              ? null
                              : (_) {
                                _visits = false;
                                _status = '';
                                _page = 1;
                                _load();
                              },
                    ),
                    const SizedBox(width: 8),
                    ChoiceChip(
                      label: const Text('Visits'),
                      selected: _visits,
                      onSelected:
                          _loading
                              ? null
                              : (_) {
                                _visits = true;
                                _status = '';
                                _page = 1;
                                _load();
                              },
                    ),
                  ],
                ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _search,
                      maxLength: 100,
                      decoration: InputDecoration(
                        counterText: '',
                        hintText:
                            widget.finance
                                ? 'Search category'
                                : 'Search customers',
                        prefixIcon: const Icon(Icons.search),
                        border: const OutlineInputBorder(),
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
                  const SizedBox(width: 8),
                  IconButton.filled(
                    tooltip: 'Add record',
                    onPressed: _loading ? null : () => _edit(),
                    icon: const Icon(Icons.add),
                  ),
                ],
              ),
              Wrap(
                spacing: 8,
                runSpacing: 4,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  if (widget.finance)
                    DropdownButton<String>(
                      value: _type,
                      items: const [
                        DropdownMenuItem(
                          value: '',
                          child: Text('Income & expenses'),
                        ),
                        DropdownMenuItem(
                          value: 'income',
                          child: Text('Income'),
                        ),
                        DropdownMenuItem(
                          value: 'expense',
                          child: Text('Expenses'),
                        ),
                      ],
                      onChanged: (value) {
                        _type = value ?? '';
                        _page = 1;
                        _load();
                      },
                    ),
                  if (!_visits)
                    DropdownButton<String>(
                      value: _status,
                      items: [
                        const DropdownMenuItem(
                          value: '',
                          child: Text('All statuses'),
                        ),
                        ...(widget.finance
                                ? ['paid', 'pending']
                                : [
                                  'new',
                                  'follow_up',
                                  'converted',
                                  'not_interested',
                                ])
                            .map(
                              (value) => DropdownMenuItem(
                                value: value,
                                child: Text(_label(value)),
                              ),
                            ),
                      ],
                      onChanged: (value) {
                        _status = value ?? '';
                        _page = 1;
                        _load();
                      },
                    ),
                  TextButton.icon(
                    onPressed: () => _date(true),
                    icon: const Icon(Icons.date_range),
                    label: Text(_from ?? 'From date'),
                  ),
                  TextButton.icon(
                    onPressed: () => _date(false),
                    icon: const Icon(Icons.date_range),
                    label: Text(_to ?? 'To date'),
                  ),
                  if (_from != null || _to != null)
                    IconButton(
                      tooltip: 'Clear dates',
                      onPressed: () {
                        _from = null;
                        _to = null;
                        _page = 1;
                        _load();
                      },
                      icon: const Icon(Icons.clear),
                    ),
                ],
              ),
            ],
          ),
        ),
        Expanded(
          child:
              _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                  ? Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Padding(
                          padding: const EdgeInsets.all(20),
                          child: Text(_error!),
                        ),
                        FilledButton(
                          onPressed: _load,
                          child: const Text('Retry'),
                        ),
                      ],
                    ),
                  )
                  : RefreshIndicator(
                    onRefresh: _load,
                    child: ListView(
                      padding: const EdgeInsets.all(20),
                      physics: const AlwaysScrollableScrollPhysics(),
                      children: [
                        if (widget.finance && summary != null)
                          Card(
                            margin: const EdgeInsets.only(bottom: 16),
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Income: TSh ${_money.format(num.tryParse('${summary['income']}') ?? 0)}',
                                  ),
                                  Text(
                                    'Expenses: TSh ${_money.format(num.tryParse('${summary['expense']}') ?? 0)}',
                                  ),
                                  Text(
                                    'Balance: TSh ${_money.format(num.tryParse('${summary['balance']}') ?? 0)}',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                  const SizedBox(height: 6),
                                  const Text(
                                    'Totals follow search, date and status filters. Pending entries are included unless filtered to Paid.',
                                  ),
                                ],
                              ),
                            ),
                          ),
                        if (rows.isEmpty)
                          const Padding(
                            padding: EdgeInsets.all(32),
                            child: Center(
                              child: Text(
                                'No records found. Use + to add one.',
                              ),
                            ),
                          ),
                        ...rows.map(
                          (row) => Card(
                            margin: const EdgeInsets.only(bottom: 12),
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          widget.finance
                                              ? '${_label('${row['type']}')} · ${row['category']}'
                                              : _visits
                                              ? '${row['prospect']?['shop_name'] ?? 'Customer'}'
                                              : '${row['shop_name']}',
                                          style: const TextStyle(
                                            fontWeight: FontWeight.bold,
                                            fontSize: 16,
                                          ),
                                        ),
                                        const SizedBox(height: 6),
                                        Text(
                                          widget.finance
                                              ? 'TSh ${_money.format(num.tryParse('${row['amount']}') ?? 0)} · ${_label('${row['status']}')}\n${_day(row['transaction_date'])}\n${row['description'] ?? ''}'
                                              : _visits
                                              ? '${_day(row['visit_date'])} · ${_label('${row['outcome']}')}\n${row['feedback'] ?? ''}\nFollow up: ${_day(row['follow_up_date'])}\n${row['next_action'] ?? ''}'
                                              : '${row['customer_name']} · ${_label('${row['status']}')}\n${row['owner_phone'] ?? ''} ${row['area_address'] ?? ''}\n${row['visits_count'] ?? 0} visits',
                                        ),
                                        if (!widget.finance)
                                          if ((row['owner_phone'] ??
                                                  row['prospect']?['owner_phone'] ??
                                                  '')
                                              .toString()
                                              .trim()
                                              .isNotEmpty)
                                            TextButton.icon(
                                              onPressed:
                                                  () => _callCustomer(
                                                    (row['owner_phone'] ??
                                                            row['prospect']?['owner_phone'])
                                                        .toString()
                                                        .trim(),
                                                  ),
                                              icon: const Icon(
                                                Icons.call_outlined,
                                                size: 18,
                                              ),
                                              label: Text(
                                                'Call ${row['owner_phone'] ?? row['prospect']?['owner_phone']}',
                                              ),
                                            ),
                                        if (!widget.finance)
                                          CustomerMapButton(
                                            key: ValueKey(
                                              '$_resource:${row['id']}',
                                            ),
                                            latitude:
                                                row['prospect']?['latitude'] ??
                                                row['latitude'],
                                            longitude:
                                                row['prospect']?['longitude'] ??
                                                row['longitude'],
                                          ),
                                      ],
                                    ),
                                  ),
                                  PopupMenuButton<String>(
                                    onSelected: (action) {
                                      if (action == 'edit') {
                                        _edit(row);
                                      } else {
                                        _delete(row);
                                      }
                                    },
                                    itemBuilder:
                                        (_) => const [
                                          PopupMenuItem(
                                            value: 'edit',
                                            child: Text('Edit / details'),
                                          ),
                                          PopupMenuItem(
                                            value: 'delete',
                                            child: Text('Delete'),
                                          ),
                                        ],
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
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
                            Text('Page $_page of ${_result['last_page'] ?? 1}'),
                            IconButton(
                              tooltip: 'Next page',
                              onPressed:
                                  _page < ((_result['last_page'] as num?) ?? 1)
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
                    ),
                  ),
        ),
      ],
    );
  }
}

String _message(Object error) =>
    error.toString().replaceFirst('Exception: ', '');
String _label(String value) => value.replaceAll('_', ' ');
String _day(dynamic value) =>
    value == null ? '—' : value.toString().split('T').first;

class _Field {
  final String keyName;
  final String label;
  final bool requiredValue;
  final bool date;
  final bool number;
  final int lines;
  final List<String>? options;
  const _Field(
    this.keyName,
    this.label, {
    this.requiredValue = false,
    this.date = false,
    this.number = false,
    this.lines = 1,
    this.options,
  });
}

class _RecordEditor extends StatefulWidget {
  final SuperAdminApiService api;
  final String resource;
  final Map<String, dynamic>? row;
  const _RecordEditor({required this.api, required this.resource, this.row});
  @override
  State<_RecordEditor> createState() => _RecordEditorState();
}

class _RecordEditorState extends State<_RecordEditor> {
  final _form = GlobalKey<FormState>();
  final Map<String, TextEditingController> _controllers = {};
  late final List<_Field> _fields;
  Map<String, dynamic>? _selection;
  bool _saving = false;
  bool _capturingLocation = false;
  String? _error;
  bool get _visit => widget.resource == 'customer-visits';
  bool get _finance => widget.resource == 'finance-transactions';

  @override
  void initState() {
    super.initState();
    _fields =
        _finance
            ? const [
              _Field(
                'type',
                'Type',
                requiredValue: true,
                options: ['income', 'expense'],
              ),
              _Field('category', 'Category', requiredValue: true),
              _Field(
                'amount',
                'Amount (TSh)',
                requiredValue: true,
                number: true,
              ),
              _Field(
                'transaction_date',
                'Transaction date',
                requiredValue: true,
                date: true,
              ),
              _Field(
                'status',
                'Payment status',
                requiredValue: true,
                options: ['paid', 'pending'],
              ),
              _Field('payment_method', 'Payment method'),
              _Field('description', 'Description', lines: 3),
            ]
            : _visit
            ? const [
              _Field(
                'visit_date',
                'Visit date',
                requiredValue: true,
                date: true,
              ),
              _Field(
                'feedback_sentiment',
                'Feedback sentiment',
                requiredValue: true,
                options: ['positive', 'neutral', 'negative'],
              ),
              _Field(
                'interest_level',
                'Interest level',
                requiredValue: true,
                options: ['high', 'medium', 'low'],
              ),
              _Field(
                'outcome',
                'Outcome',
                requiredValue: true,
                options: [
                  'interested',
                  'demo_requested',
                  'follow_up',
                  'converted',
                  'not_interested',
                ],
              ),
              _Field('feedback', 'Customer feedback', lines: 3),
              _Field('next_action', 'Next action', lines: 2),
              _Field('follow_up_date', 'Follow-up date', date: true),
            ]
            : const [
              _Field('customer_name', 'Customer name', requiredValue: true),
              _Field('shop_name', 'Shop / business name', requiredValue: true),
              _Field('owner_name', 'Contact name'),
              _Field('owner_phone', 'Contact phone'),
              _Field('owner_email', 'Contact email'),
              _Field(
                'owner_role',
                'Contact role',
                requiredValue: true,
                options: ['owner', 'manager', 'supervisor', 'other'],
              ),
              _Field('area_address', 'Area / address', lines: 2),
              _Field('business_type', 'Business type'),
              _Field('products_services', 'Products / services', lines: 2),
              _Field(
                'status',
                'Status',
                requiredValue: true,
                options: ['new', 'follow_up', 'converted', 'not_interested'],
              ),
            ];
    for (final field in _fields) {
      final value = widget.row?[field.keyName];
      _controllers[field.keyName] = TextEditingController(
        text:
            value == null
                ? field.date && field.requiredValue
                    ? DateFormat('yyyy-MM-dd').format(DateTime.now())
                    : field.options?.first ?? ''
                : field.date
                ? _day(value)
                : '$value',
      );
    }
    if (!_finance) {
      for (final key in ['latitude', 'longitude']) {
        _controllers[key] = TextEditingController(
          text: widget.row?[key]?.toString() ?? '',
        );
      }
    }
    if (_visit && widget.row?['customer_prospect_id'] != null) {
      _selection = {
        'id': widget.row!['customer_prospect_id'],
        'name': widget.row!['prospect']?['shop_name'] ?? 'Selected customer',
      };
    }
    if (_finance && widget.row?['branch_id'] != null) {
      _selection = {'id': widget.row!['branch_id'], 'name': 'Selected branch'};
    }
  }

  @override
  void dispose() {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _pick() async {
    final result = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (_) => _LookupPicker(api: widget.api, prospects: _visit),
    );
    if (mounted && result != null) setState(() => _selection = result);
  }

  Future<void> _save() async {
    if (_saving || _capturingLocation) return;
    if (!_form.currentState!.validate()) return;
    if (_visit && _selection == null) {
      setState(() => _error = 'Select a customer first.');
      return;
    }
    final values = <String, dynamic>{
      for (final field in _fields)
        field.keyName:
            _controllers[field.keyName]!.text.trim().isEmpty
                ? null
                : _controllers[field.keyName]!.text.trim(),
    };
    if (_visit) values['customer_prospect_id'] = _selection!['id'];
    if (_finance) values['branch_id'] = _selection?['id'];
    if (!_finance) {
      for (final key in ['latitude', 'longitude']) {
        final text = _controllers[key]!.text.trim();
        values[key] = text.isEmpty ? null : text;
      }
    }
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      await widget.api.save(
        widget.resource,
        values,
        id: (widget.row?['id'] as num?)?.toInt(),
      );
      if (mounted) Navigator.pop(context, true);
    } catch (error) {
      if (mounted) {
        setState(() {
          _error = _message(error);
          _saving = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => PopScope(
    canPop: !_saving && !_capturingLocation,
    child: AlertDialog(
      title: Text(
        '${widget.row == null ? 'Add' : 'Edit'} ${_finance
            ? 'income / expense'
            : _visit
            ? 'customer visit'
            : 'customer'}',
      ),
      content: SizedBox(
        width: 520,
        child: SingleChildScrollView(
          child: Form(
            key: _form,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (_visit || _finance)
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _saving ? null : _pick,
                          icon: const Icon(Icons.search),
                          label: Text(
                            '${_selection?['name'] ?? (_visit ? 'Select customer *' : 'Select branch (optional)')}',
                          ),
                        ),
                      ),
                      if (_finance && _selection != null)
                        IconButton(
                          tooltip: 'Clear branch',
                          onPressed:
                              _saving
                                  ? null
                                  : () => setState(() => _selection = null),
                          icon: const Icon(Icons.clear),
                        ),
                    ],
                  ),
                ..._fields.map(
                  (field) => Padding(
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    child:
                        field.options != null
                            ? DropdownButtonFormField<String>(
                              value: _controllers[field.keyName]!.text,
                              decoration: InputDecoration(
                                labelText: field.label,
                                border: const OutlineInputBorder(),
                              ),
                              items:
                                  field.options!
                                      .map(
                                        (value) => DropdownMenuItem(
                                          value: value,
                                          child: Text(_label(value)),
                                        ),
                                      )
                                      .toList(),
                              onChanged:
                                  _saving
                                      ? null
                                      : (value) =>
                                          _controllers[field.keyName]!.text =
                                              value ?? '',
                            )
                            : TextFormField(
                              controller: _controllers[field.keyName],
                              enabled: !_saving,
                              maxLines: field.lines,
                              readOnly: field.date,
                              keyboardType:
                                  field.number
                                      ? const TextInputType.numberWithOptions(
                                        decimal: true,
                                      )
                                      : TextInputType.text,
                              decoration: InputDecoration(
                                labelText:
                                    '${field.label}${field.requiredValue ? ' *' : ''}',
                                border: const OutlineInputBorder(),
                                suffixIcon:
                                    field.date
                                        ? IconButton(
                                          tooltip: 'Clear date',
                                          onPressed:
                                              _saving
                                                  ? null
                                                  : () =>
                                                      _controllers[field
                                                              .keyName]!
                                                          .clear(),
                                          icon: const Icon(Icons.clear),
                                        )
                                        : null,
                              ),
                              onTap:
                                  !field.date
                                      ? null
                                      : () async {
                                        final date = await showDatePicker(
                                          context: context,
                                          initialDate:
                                              DateTime.tryParse(
                                                _controllers[field.keyName]!
                                                    .text,
                                              ) ??
                                              DateTime.now(),
                                          firstDate: DateTime(2000),
                                          lastDate: DateTime(2100),
                                        );
                                        if (mounted && date != null) {
                                          _controllers[field.keyName]!
                                              .text = DateFormat(
                                            'yyyy-MM-dd',
                                          ).format(date);
                                        }
                                      },
                              validator: (value) {
                                if (field.requiredValue &&
                                    (value == null || value.trim().isEmpty)) {
                                  return '${field.label} is required';
                                }
                                if (field.number &&
                                    ((num.tryParse(value ?? '') ?? -1) < 0 ||
                                        !(num.tryParse(value ?? '')?.isFinite ??
                                            false))) {
                                  return 'Enter a valid non-negative amount';
                                }
                                return null;
                              },
                            ),
                  ),
                ),
                if (!_finance)
                  CustomerLocationFields(
                    latitude: _controllers['latitude']!,
                    longitude: _controllers['longitude']!,
                    disabled: _saving,
                    onBusyChanged: (busy) {
                      if (mounted) setState(() => _capturingLocation = busy);
                    },
                  ),
                if (_error != null)
                  Text(
                    _error!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
      actions: [
        TextButton(
          onPressed:
              _saving || _capturingLocation
                  ? null
                  : () => Navigator.pop(context, false),
          child: const Text('Cancel'),
        ),
        FilledButton(
          onPressed: _saving || _capturingLocation ? null : _save,
          child: Text(_saving ? 'Saving…' : 'Save'),
        ),
      ],
    ),
  );
}

class _LookupPicker extends StatefulWidget {
  final SuperAdminApiService api;
  final bool prospects;
  const _LookupPicker({required this.api, required this.prospects});
  @override
  State<_LookupPicker> createState() => _LookupPickerState();
}

class _LookupPickerState extends State<_LookupPicker> {
  final _search = TextEditingController();
  Map<String, dynamic> _data = {};
  String? _error;
  bool _loading = true;
  int _page = 1;
  int _version = 0;
  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _version++;
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final version = ++_version;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final data = await widget.api.fetch(
        widget.prospects ? 'customer-prospects' : 'branches',
        page: _page,
        search: _search.text.trim(),
      );
      if (mounted && version == _version) setState(() => _data = data);
    } catch (error) {
      if (mounted && version == _version) {
        setState(() => _error = _message(error));
      }
    } finally {
      if (mounted && version == _version) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
    title: Text(widget.prospects ? 'Select customer' : 'Select branch'),
    content: SizedBox(
      width: 450,
      height: 400,
      child: Column(
        children: [
          TextField(
            controller: _search,
            maxLength: 100,
            decoration: InputDecoration(
              hintText: 'Search',
              suffixIcon: IconButton(
                tooltip: 'Search',
                icon: const Icon(Icons.search),
                onPressed: () {
                  _page = 1;
                  _load();
                },
              ),
            ),
            onSubmitted: (_) {
              _page = 1;
              _load();
            },
          ),
          Expanded(
            child:
                _loading
                    ? const Center(child: CircularProgressIndicator())
                    : _error != null
                    ? Center(
                      child: TextButton(
                        onPressed: _load,
                        child: Text('$_error\nRetry'),
                      ),
                    )
                    : ListView(
                      children: [
                        if ((_data['data'] as List? ?? []).isEmpty)
                          const ListTile(title: Text('No records found.')),
                        ...(_data['data'] as List? ?? []).map(
                          (row) => ListTile(
                            title: Text(
                              '${row[widget.prospects ? 'shop_name' : 'name']}',
                            ),
                            subtitle:
                                widget.prospects
                                    ? Text('${row['customer_name']}')
                                    : null,
                            onTap:
                                () => Navigator.pop(context, <String, dynamic>{
                                  'id': row['id'],
                                  'name':
                                      row[widget.prospects
                                          ? 'shop_name'
                                          : 'name'],
                                }),
                          ),
                        ),
                      ],
                    ),
          ),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              IconButton(
                onPressed:
                    !_loading && _page > 1
                        ? () {
                          _page--;
                          _load();
                        }
                        : null,
                icon: const Icon(Icons.chevron_left),
              ),
              Text('$_page / ${_data['last_page'] ?? 1}'),
              IconButton(
                onPressed:
                    !_loading && _page < ((_data['last_page'] as num?) ?? 1)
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
      ),
    ),
    actions: [
      TextButton(
        onPressed: () => Navigator.pop(context),
        child: const Text('Cancel'),
      ),
    ],
  );
}
