import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../models/customer.dart';
import '../models/service_request.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';

class AddServiceRequestPage extends StatefulWidget {
  final List<Map<String, dynamic>> services;
  final List<Customer> customers;
  final int? branchId;
  final int nextRequestNumberSuffix;

  const AddServiceRequestPage({
    super.key,
    required this.services,
    required this.customers,
    this.branchId,
    required this.nextRequestNumberSuffix,
  });

  @override
  State<AddServiceRequestPage> createState() => _AddServiceRequestPageState();
}

class _AddServiceRequestPageState extends State<AddServiceRequestPage> {
  final _formKey = GlobalKey<FormState>();
  
  late final TextEditingController _problemController;
  late final TextEditingController _clientController;
  late final TextEditingController _costController;
  late final TextEditingController _multiplierController;
  
  double _baseCost = 0.0;
  String _selectedPriority = 'Medium';
  int? _selectedServiceId;
  
  // Customer selection state
  List<Customer> _localCustomers = [];
  String? _selectedCustomerKey;
  
  bool _isSaving = false;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  String _getCustomerKey(Customer c) {
    if (c.id != null) return 'remote_${c.id}';
    return 'local_${c.localId}';
  }

  Customer? getSelectedCustomer() {
    if (_selectedCustomerKey == null) return null;
    try {
      return _localCustomers.firstWhere((c) => _getCustomerKey(c) == _selectedCustomerKey);
    } catch (_) {
      return null;
    }
  }

  @override
  void initState() {
    super.initState();
    _problemController = TextEditingController();
    _clientController = TextEditingController();
    _costController = TextEditingController();
    _multiplierController = TextEditingController(text: '1.0');

    _localCustomers = List.from(widget.customers);

    if (_localCustomers.isNotEmpty) {
      final firstCustomer = _localCustomers.first;
      _selectedCustomerKey = _getCustomerKey(firstCustomer);
      _clientController.text = firstCustomer.name;
    } else {
      _selectedCustomerKey = null;
      _clientController.text = 'Walk-in Customer';
    }
  }

  @override
  void dispose() {
    _problemController.dispose();
    _clientController.dispose();
    _costController.dispose();
    _multiplierController.dispose();
    super.dispose();
  }

  Future<void> _submitForm() async {
    if (!_formKey.currentState!.validate()) return;
    if (_selectedServiceId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Tafadhali chagua huduma kwanza!'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    final enteredCost = double.tryParse(_costController.text.trim()) ?? _baseCost;
    final complexityMultiplier = double.tryParse(_multiplierController.text.trim()) ?? 1.0;

    if (enteredCost < 0 || complexityMultiplier < 0.1) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Tafadhali weka bei halali na complexity angalau 0.1!'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    setState(() => _isSaving = true);
    final messenger = ScaffoldMessenger.of(context);

    try {
      final reqNumber = 'SRV-000${widget.nextRequestNumberSuffix}';
      final selectedCustomer = getSelectedCustomer();
      final newReq = ServiceRequest(
        serviceId: _selectedServiceId,
        customerId: selectedCustomer?.id,
        branchId: widget.branchId,
        problem: _problemController.text.trim(),
        customerNotes: _clientController.text.trim(),
        priority: _selectedPriority,
        status: 'Pending',
        requestedDate: DateTime.now(),
        requestNumber: reqNumber,
        requestNo: reqNumber,
        complexityMultiplier: complexityMultiplier,
        totalSalesAmount: enteredCost,
        totalServiceLaborCost: enteredCost,
        isSynced: false,
      );

      // 1. Save locally to SQLite first
      final localId = await DatabaseHelper().saveServiceRequestLocally(newReq);

      // 2. Try uploading to backend
      final reqMap = {
        'service_id': _selectedServiceId,
        'branch_id': widget.branchId,
        'customer_id': selectedCustomer?.id,
        'priority': _selectedPriority.toLowerCase(),
        'problem': _problemController.text.trim(),
        'status': 'pending',
        'requested_date': DateTime.now().toIso8601String(),
        'complexity_multiplier': complexityMultiplier,
      };

      try {
        final result = await ProductApiService.saveServiceRequestToBackend(
          requestData: reqMap,
        );
        if (result.isSuccess && result.data != null) {
          final remoteId = result.data!['id'] as int?;
          final requestNo = result.data!['request_number']?.toString() ??
              result.data!['request_no']?.toString() ??
              '';
          if (remoteId != null) {
            await DatabaseHelper().markServiceRequestAsSynced(
              localId,
              remoteId,
              requestNo,
            );
          }
        }
      } catch (e) {
        debugPrint('Offline mode or error saving to server: $e');
      }

      messenger.showSnackBar(
        const SnackBar(
          content: Text('Service request imehifadhiwa!'),
          backgroundColor: Colors.green,
          behavior: SnackBarBehavior.floating,
        ),
      );
      if (mounted) {
        Navigator.pop(context, true);
      }
    } catch (e) {
      messenger.showSnackBar(
        SnackBar(
          content: Text('Error: $e'),
          backgroundColor: Colors.red,
          behavior: SnackBarBehavior.floating,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _bgColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'New Service Request',
          style: TextStyle(
            color: _textColor,
            fontSize: 20,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
      body: _isSaving
          ? const Center(
              child: CircularProgressIndicator(color: Color(0xFF2563EB)),
            )
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16.0),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Ombi Jipya la Huduma',
                      style: TextStyle(
                        fontSize: 24,
                        fontWeight: FontWeight.w900,
                        color: _textColor,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Jaza fomu hapa chini kuunda ombi jipya',
                      style: TextStyle(
                        fontSize: 13,
                        color: _textMuted,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    const SizedBox(height: 24),

                    // Service Details Card
                    _buildSectionCard(
                      title: 'Taarifa za Huduma',
                      icon: Icons.design_services_outlined,
                      children: [
                        if (widget.services.isNotEmpty) ...[
                          DropdownButtonFormField<int>(
                            isExpanded: true,
                            value: _selectedServiceId,
                            dropdownColor: _cardColor,
                            style: TextStyle(color: _textColor),
                            decoration: InputDecoration(
                              labelText: 'Chagua Huduma *',
                              labelStyle: TextStyle(color: _textMuted),
                              enabledBorder: OutlineInputBorder(
                                borderSide: BorderSide(color: _dividerColor),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                            ),
                            items: widget.services
                                .map(
                                  (s) => DropdownMenuItem<int>(
                                    value: s['id'] as int?,
                                    child: Text(
                                      s['name'] ?? '',
                                      style: TextStyle(color: _textColor),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ),
                                )
                                .toList(),
                            onChanged: (val) {
                              setState(() {
                                _selectedServiceId = val;
                                if (val != null) {
                                  final s = widget.services.firstWhere(
                                    (element) => element['id'] == val,
                                  );
                                  _problemController.text = s['name'] ?? '';
                                  _baseCost = ((s['cost'] as num?)?.toDouble() ?? 0.0);
                                  _costController.text = _baseCost.toStringAsFixed(0);
                                  _multiplierController.text = '1.0';
                                }
                              });
                            },
                            validator: (val) => val == null ? 'Tafadhali chagua huduma' : null,
                          ),
                          const SizedBox(height: 16),
                        ] else ...[
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.red.withValues(alpha: 0.1),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: Colors.red.withValues(alpha: 0.3)),
                            ),
                            child: Row(
                              children: [
                                const Icon(Icons.error_outline, color: Colors.red),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Hakuna huduma zilizopatikana kwenye mfumo. Tafadhali ongeza huduma kwanza.',
                                    style: TextStyle(
                                      color: Colors.red,
                                      fontSize: 13,
                                      fontWeight: FontWeight.w500,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 16),
                        ],

                        if (_selectedServiceId == null)
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: Colors.amber.withValues(alpha: 0.08),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: Colors.amber.withValues(alpha: 0.3)),
                            ),
                            child: Row(
                              children: [
                                const Icon(Icons.warning_amber_rounded, color: Colors.amber),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Tafadhali chagua huduma kuona na kuhariri bei',
                                    style: TextStyle(
                                      color: _textColor.withValues(alpha: 0.8),
                                      fontSize: 13,
                                      fontWeight: FontWeight.w500,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          )
                        else ...[
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                'Base Cost:',
                                style: TextStyle(color: _textMuted, fontSize: 13),
                              ),
                              Text(
                                'TZS ${NumberFormat('#,##0').format(_baseCost)}',
                                style: TextStyle(
                                  color: _textColor,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 13,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 16),
                          TextFormField(
                            controller: _multiplierController,
                            keyboardType: const TextInputType.numberWithOptions(decimal: true),
                            style: TextStyle(color: _textColor),
                            decoration: InputDecoration(
                              labelText: 'Complexity (Multiplier) *',
                              labelStyle: TextStyle(color: _textMuted),
                              enabledBorder: OutlineInputBorder(
                                borderSide: BorderSide(color: _dividerColor),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                            ),
                            onChanged: (val) {
                              final mult = double.tryParse(val) ?? 1.0;
                              if (_baseCost > 0) {
                                final finalPrice = _baseCost * mult;
                                _costController.text = finalPrice.toStringAsFixed(0);
                              }
                            },
                          ),
                          const SizedBox(height: 16),
                          TextFormField(
                            controller: _costController,
                            keyboardType: const TextInputType.numberWithOptions(decimal: true),
                            style: TextStyle(color: _textColor),
                            decoration: InputDecoration(
                              labelText: 'Bei ya Huduma (TZS) *',
                              labelStyle: TextStyle(color: _textMuted),
                              enabledBorder: OutlineInputBorder(
                                borderSide: BorderSide(color: _dividerColor),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                            ),
                            onChanged: (val) {
                              final enteredCost = double.tryParse(val) ?? 0.0;
                              if (_baseCost > 0) {
                                final mult = enteredCost / _baseCost;
                                _multiplierController.text = mult.toStringAsFixed(2);
                              }
                            },
                            validator: (val) =>
                                (val == null || val.trim().isEmpty) ? 'Tafadhali weka bei ya huduma' : null,
                          ),
                        ],
                        const SizedBox(height: 16),
                        TextFormField(
                          controller: _problemController,
                          style: TextStyle(color: _textColor),
                          decoration: InputDecoration(
                            labelText: 'Problem / Service Title *',
                            labelStyle: TextStyle(color: _textMuted),
                            enabledBorder: OutlineInputBorder(
                              borderSide: BorderSide(color: _dividerColor),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                          ),
                          validator: (val) =>
                              (val == null || val.trim().isEmpty) ? 'Tafadhali weka kichwa cha huduma/tatizo' : null,
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),

                    // Customer Details Card
                    _buildSectionCard(
                      title: 'Taarifa za Mteja',
                      icon: Icons.person_outline_rounded,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: DropdownButtonFormField<String?>(
                                isExpanded: true,
                                value: _selectedCustomerKey,
                                dropdownColor: _cardColor,
                                style: TextStyle(color: _textColor),
                                decoration: InputDecoration(
                                  labelText: 'Chagua Mteja Aliyesajiliwa',
                                  labelStyle: TextStyle(color: _textMuted),
                                  enabledBorder: OutlineInputBorder(
                                    borderSide: BorderSide(color: _dividerColor),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  focusedBorder: OutlineInputBorder(
                                    borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                                ),
                                 items: [
                                  DropdownMenuItem<String?>(
                                    value: null,
                                    child: Text(
                                      'Mteja wa Kawaida (Walk-in)',
                                      style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ),
                                  ..._localCustomers.map(
                                    (c) => DropdownMenuItem<String?>(
                                      value: _getCustomerKey(c),
                                      child: Text(
                                        '${c.name} (${c.phone ?? "No phone"})',
                                        style: TextStyle(color: _textColor),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ),
                                  ),
                                ],
                                onChanged: (val) {
                                  setState(() {
                                    _selectedCustomerKey = val;
                                    final c = getSelectedCustomer();
                                    if (c == null) {
                                      _clientController.text = 'Walk-in Customer';
                                    } else {
                                      _clientController.text = c.name;
                                    }
                                  });
                                },
                              ),
                            ),
                            const SizedBox(width: 8),
                            ElevatedButton(
                              onPressed: _showQuickAddCustomerSheet,
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF10B981),
                                foregroundColor: Colors.white,
                                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                elevation: 0,
                              ),
                              child: const Icon(Icons.add, size: 20),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),
                        TextFormField(
                          controller: _clientController,
                          style: TextStyle(color: _textColor),
                          decoration: InputDecoration(
                            labelText: 'Jina la Mteja *',
                            labelStyle: TextStyle(color: _textMuted),
                            enabledBorder: OutlineInputBorder(
                              borderSide: BorderSide(color: _dividerColor),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                          ),
                          validator: (val) =>
                              (val == null || val.trim().isEmpty) ? 'Tafadhali weka jina la mteja' : null,
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),

                    // Additional Options Card
                    _buildSectionCard(
                      title: 'Vipaumbele & Mipangilio',
                      icon: Icons.tune_rounded,
                      children: [
                        DropdownButtonFormField<String>(
                          isExpanded: true,
                          value: _selectedPriority,
                          dropdownColor: _cardColor,
                          style: TextStyle(color: _textColor),
                          decoration: InputDecoration(
                            labelText: 'Priority *',
                            labelStyle: TextStyle(color: _textMuted),
                            enabledBorder: OutlineInputBorder(
                              borderSide: BorderSide(color: _dividerColor),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                          ),
                          items: ['High', 'Medium', 'Low']
                              .map(
                                (p) => DropdownMenuItem(
                                  value: p,
                                  child: Text(
                                    p,
                                    style: TextStyle(color: _textColor),
                                  ),
                                ),
                              )
                              .toList(),
                          onChanged: (val) => setState(() => _selectedPriority = val!),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
      bottomNavigationBar: _isSaving
          ? null
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 16),
                child: SizedBox(
                  width: double.infinity,
                  height: 52,
                  child: ElevatedButton(
                    onPressed: _submitForm,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF2563EB),
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                      ),
                      elevation: 0,
                    ),
                    child: const Text(
                      'Submit Request',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ),
              ),
            ),
    );
  }

  Widget _buildSectionCard({
    required String title,
    required IconData icon,
    required List<Widget> children,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: const Color(0xFF2563EB), size: 20),
              const SizedBox(width: 8),
              Text(
                title,
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: _textColor,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Divider(color: _dividerColor),
          const SizedBox(height: 12),
          ...children,
        ],
      ),
    );
  }

  Future<Customer> _quickAddCustomer(
    String name,
    String phone,
    String email,
    String address,
  ) async {
    final newCustomer = Customer(
      name: name,
      phone: phone.isNotEmpty ? phone : null,
      email: email.isNotEmpty ? email : null,
      address: address.isNotEmpty ? address : null,
      isSynced: false,
    );

    final localId = await DatabaseHelper().insertCustomer(newCustomer);
    
    int? remoteId;
    bool isSynced = false;
    try {
      final customerData = {
        'name': name,
        'phone': phone.isNotEmpty ? phone : null,
        'email': email.isNotEmpty ? email : null,
        'address': address.isNotEmpty ? address : null,
        'status': 'active',
        if (widget.branchId != null) 'branch_id': widget.branchId,
      };

      final result = await ProductApiService.saveCustomerToBackend(
        customerData: customerData,
      );

      if (result.isSuccess && result.data != null) {
        final resData = result.data as Map<String, dynamic>;
        if (resData['data'] != null) {
          final backendData = resData['data'];
          remoteId = backendData['id'] is int
              ? backendData['id']
              : int.tryParse(backendData['id']?.toString() ?? '');
        }
        if (remoteId != null) {
          isSynced = true;
          await DatabaseHelper().markCustomerAsSynced(localId, remoteId);
        }
      }
    } catch (e) {
      debugPrint('Offline or error saving customer to backend: $e');
    }

    return Customer(
      localId: localId,
      id: remoteId,
      name: name,
      phone: phone.isNotEmpty ? phone : null,
      email: email.isNotEmpty ? email : null,
      address: address.isNotEmpty ? address : null,
      isSynced: isSynced,
    );
  }

  void _showQuickAddCustomerSheet() {
    final nameController = TextEditingController();
    final phoneController = TextEditingController();
    final emailController = TextEditingController();
    final addressController = TextEditingController();
    final formKey = GlobalKey<FormState>();
    bool isAdding = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setSheetState) {
            return Container(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(context).viewInsets.bottom + 24,
                left: 24,
                right: 24,
                top: 24,
              ),
              decoration: BoxDecoration(
                color: _cardColor,
                borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
              ),
              child: Form(
                key: formKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          'Sajili Mteja Mpya',
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                            color: _textColor,
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.close),
                          onPressed: () => Navigator.pop(context),
                        ),
                      ],
                    ),
                    const Divider(),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: nameController,
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: 'Jina la Mteja *',
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: OutlineInputBorder(
                          borderSide: BorderSide(color: _dividerColor),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        focusedBorder: const OutlineInputBorder(
                          borderSide: BorderSide(color: Color(0xFF2563EB), width: 1.5),
                          borderRadius: BorderRadius.all(Radius.circular(12)),
                        ),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                      ),
                      validator: (val) =>
                          (val == null || val.trim().isEmpty) ? 'Tafadhali weka jina' : null,
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: phoneController,
                      keyboardType: TextInputType.phone,
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: 'Namba ya Simu',
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: OutlineInputBorder(
                          borderSide: BorderSide(color: _dividerColor),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        focusedBorder: const OutlineInputBorder(
                          borderSide: BorderSide(color: Color(0xFF2563EB), width: 1.5),
                          borderRadius: BorderRadius.all(Radius.circular(12)),
                        ),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: emailController,
                      keyboardType: TextInputType.emailAddress,
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: 'Barua Pepe (Email)',
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: OutlineInputBorder(
                          borderSide: BorderSide(color: _dividerColor),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        focusedBorder: const OutlineInputBorder(
                          borderSide: BorderSide(color: Color(0xFF2563EB), width: 1.5),
                          borderRadius: BorderRadius.all(Radius.circular(12)),
                        ),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextFormField(
                      controller: addressController,
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: 'Makazi / Anwani',
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: OutlineInputBorder(
                          borderSide: BorderSide(color: _dividerColor),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        focusedBorder: const OutlineInputBorder(
                          borderSide: BorderSide(color: Color(0xFF2563EB), width: 1.5),
                          borderRadius: BorderRadius.all(Radius.circular(12)),
                        ),
                        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                      ),
                    ),
                    const SizedBox(height: 24),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: ElevatedButton(
                        onPressed: isAdding
                            ? null
                            : () async {
                                if (!formKey.currentState!.validate()) return;
                                setSheetState(() => isAdding = true);
                                final customer = await _quickAddCustomer(
                                  nameController.text.trim(),
                                  phoneController.text.trim(),
                                  emailController.text.trim(),
                                  addressController.text.trim(),
                                );
                                setState(() {
                                  _localCustomers.add(customer);
                                  _selectedCustomerKey = _getCustomerKey(customer);
                                  _clientController.text = customer.name;
                                });
                                if (mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    SnackBar(
                                      content: Text('Mteja ${customer.name} amesajiliwa!'),
                                      backgroundColor: Colors.green,
                                      behavior: SnackBarBehavior.floating,
                                    ),
                                  );
                                  Navigator.pop(context);
                                }
                              },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: isAdding
                            ? const CircularProgressIndicator(color: Colors.white)
                            : const Text(
                                'Hifadhi Mteja',
                                style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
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
}
