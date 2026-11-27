import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import '../l10n/app_localizations.dart';
import '../services/current_location_service.dart';
import '../services/apiservice.dart';
import '../models/api_result.dart';
import '../utils/theme_helper.dart';
import '../main.dart';
import 'map_picker_page.dart';
import '../widgets/desktop_sidebar.dart';
import '../models/business_owner.dart';
import '../services/database_helper.dart';
import 'dashboard_page.dart';

class BranchFormPage extends StatefulWidget {
  final Map<String, dynamic>? branch;

  const BranchFormPage({super.key, this.branch});

  @override
  State<BranchFormPage> createState() => _BranchFormPageState();
}

class _BranchFormPageState extends State<BranchFormPage> {
  final _formKey = GlobalKey<FormState>();
  bool _isLoading = false;
  bool _isCapturingLocation = false;
  bool _locationCaptured = false;
  AppLocalizations get _l10n => AppLocalizations.of(context)!;
  BusinessOwner? _owner;

  // Controllers
  final _nameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _addressController = TextEditingController();
  final _websiteController = TextEditingController();
  final _whatsappController = TextEditingController();
  final _cityController = TextEditingController();
  final _countryController = TextEditingController();
  final _descriptionController = TextEditingController();
  final _minOrderAmountController = TextEditingController();
  final _shippingFeeController = TextEditingController();
  final _shippingNotesController = TextEditingController();
  final _latitudeController = TextEditingController();
  final _longitudeController = TextEditingController();

  // Dropdowns & Toggles
  String _type = 'pos';
  String _status = 'active';
  bool _isMain = false;
  bool _offersShipping = false;

  // Payment Methods
  List<Map<String, dynamic>> _paymentMethods = [];

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _loadOwner();
    if (widget.branch != null) {
      final b = widget.branch!;
      _populateFields(b);
      _fetchFullBranchDetails(b['id']);
    }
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

  void _populateFields(Map<String, dynamic> b) {
    _nameController.text = b['name']?.toString() ?? '';
    _phoneController.text = b['phone']?.toString() ?? '';
    _emailController.text = b['email']?.toString() ?? '';
    _addressController.text = b['address']?.toString() ?? '';
    _websiteController.text = b['website']?.toString() ?? '';
    _whatsappController.text = b['whatsapp_number']?.toString() ?? '';
    _cityController.text = b['city']?.toString() ?? '';
    _countryController.text = b['country']?.toString() ?? '';
    _descriptionController.text = b['description']?.toString() ?? '';
    _minOrderAmountController.text = b['min_order_amount']?.toString() ?? '0';
    _shippingFeeController.text = b['shipping_fee_estimate']?.toString() ?? '';
    _shippingNotesController.text =
        b['shipping_carrier_notes']?.toString() ?? '';
    if (!_locationCaptured && !_isCapturingLocation) {
      _latitudeController.text = b['latitude']?.toString() ?? '';
      _longitudeController.text = b['longitude']?.toString() ?? '';
    }

    _type = b['type'] ?? 'pos';
    _status = b['status'] ?? 'active';
    _isMain = b['is_main'] == 1 || b['is_main'] == true;
    _offersShipping =
        b['offers_nationwide_shipping'] == 1 ||
        b['offers_nationwide_shipping'] == true;

    if (b['payment_methods'] != null && b['payment_methods'] is List) {
      _paymentMethods = List<Map<String, dynamic>>.from(
        b['payment_methods'].map((pm) => Map<String, dynamic>.from(pm)),
      );
    }
  }

  Future<void> _fetchFullBranchDetails(int branchId) async {
    setState(() => _isLoading = true);
    try {
      final details = await ApiService.fetchBranch(branchId);
      if (mounted) {
        setState(() {
          _populateFields(details);
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isLoading = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load full branch details: $e')),
        );
      }
    }
  }

  @override
  void dispose() {
    _nameController.dispose();
    _phoneController.dispose();
    _emailController.dispose();
    _addressController.dispose();
    _websiteController.dispose();
    _whatsappController.dispose();
    _cityController.dispose();
    _countryController.dispose();
    _descriptionController.dispose();
    _minOrderAmountController.dispose();
    _shippingFeeController.dispose();
    _shippingNotesController.dispose();
    _latitudeController.dispose();
    _longitudeController.dispose();
    super.dispose();
  }

  InputDecoration _buildInputDecoration({required String label}) {
    return InputDecoration(
      labelText: label,
      labelStyle: TextStyle(color: _textMuted),
      filled: true,
      fillColor: _bgColor,
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: _dividerColor),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppColors.orange, width: 1.5),
      ),
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    );
  }

  Future<void> _captureCurrentLocation() async {
    if (_isCapturingLocation || _isLoading) return;
    setState(() => _isCapturingLocation = true);
    try {
      final position = await CurrentLocationService.capture();
      if (!mounted) return;
      setState(() {
        _latitudeController.text = position.latitude.toStringAsFixed(8);
        _longitudeController.text = position.longitude.toStringAsFixed(8);
        _locationCaptured = true;
      });
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(_l10n.branchLocationCaptured)));
    } on LocationCaptureException catch (error) {
      if (!mounted) return;
      final message = switch (error.reason) {
        LocationCaptureFailure.disabled => _l10n.branchGpsDisabled,
        LocationCaptureFailure.denied => _l10n.branchGpsDenied,
        LocationCaptureFailure.deniedForever => _l10n.branchGpsDeniedForever,
        LocationCaptureFailure.timeout => _l10n.branchGpsTimeout,
        LocationCaptureFailure.unsupported => _l10n.branchGpsUnsupported,
        LocationCaptureFailure.unavailable => _l10n.branchGpsUnavailable,
      };
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(message),
          action:
              error.reason == LocationCaptureFailure.disabled
                  ? SnackBarAction(
                    label: _l10n.branchLocationSettings,
                    onPressed: () {
                      Geolocator.openLocationSettings();
                    },
                  )
                  : error.reason == LocationCaptureFailure.deniedForever
                  ? SnackBarAction(
                    label: _l10n.branchAppSettings,
                    onPressed: () {
                      Geolocator.openAppSettings();
                    },
                  )
                  : null,
        ),
      );
    } finally {
      if (mounted) setState(() => _isCapturingLocation = false);
    }
  }

  void _saveBranch() async {
    if (_isCapturingLocation || !_formKey.currentState!.validate()) return;

    setState(() => _isLoading = true);

    final payload = {
      'name': _nameController.text,
      'phone': _phoneController.text,
      'email': _emailController.text,
      'address': _addressController.text,
      'website': _websiteController.text,
      'whatsapp_number': _whatsappController.text,
      'city': _cityController.text,
      'country': _countryController.text,
      'description': _descriptionController.text,
      'min_order_amount':
          _minOrderAmountController.text.isNotEmpty
              ? _minOrderAmountController.text
              : '0',
      'shipping_fee_estimate': _shippingFeeController.text,
      'shipping_carrier_notes': _shippingNotesController.text,
      'latitude': _latitudeController.text,
      'longitude': _longitudeController.text,
      'type': _type,
      'status': _status,
      'is_main': _isMain ? 1 : 0,
      'offers_nationwide_shipping': _offersShipping ? 1 : 0,
      'payment_methods': _paymentMethods,
    };

    ApiResult<dynamic> result;
    if (widget.branch != null) {
      result = await ApiService.updateBranch(widget.branch!['id'], payload);
    } else {
      result = await ApiService.createBranch(payload);
    }

    setState(() => _isLoading = false);

    if (result.isSuccess) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(result.message ?? 'Branch saved successfully!'),
            backgroundColor: Colors.green,
          ),
        );
        Navigator.pop(context, true);
      }
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('${result.message} - ${result.errorDetails ?? ""}'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  void _addPaymentMethod() {
    setState(() {
      _paymentMethods.add({
        'type': 'Mobile Money',
        'provider': '',
        'account_name': '',
        'account_number': '',
      });
    });
  }

  @override
  Widget build(BuildContext context) {
    final isDesktop = MediaQuery.of(context).size.width >= 800;

    final scaffold = Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          widget.branch != null ? 'Edit Branch' : 'Add New Branch',
          style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
        ),
        backgroundColor: Colors.transparent,
        elevation: 0,
        iconTheme: IconThemeData(color: _textColor),
        actions:
            isDesktop
                ? [
                  Padding(
                    padding: const EdgeInsets.only(
                      right: 20.0,
                      top: 8.0,
                      bottom: 8.0,
                    ),
                    child: ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.orange,
                        padding: const EdgeInsets.symmetric(
                          horizontal: 20,
                          vertical: 12,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(10),
                        ),
                      ),
                      onPressed:
                          _isLoading || _isCapturingLocation
                              ? null
                              : _saveBranch,
                      icon: const Icon(
                        Icons.save,
                        size: 18,
                        color: Colors.white,
                      ),
                      label: Text(
                        widget.branch != null
                            ? 'Save Changes'
                            : 'Create Branch',
                        style: const TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                  ),
                ]
                : null,
      ),
      body:
          _isLoading
              ? const Center(
                child: CircularProgressIndicator(color: AppColors.orange),
              )
              : Center(
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: isDesktop ? 950 : double.infinity,
                  ),
                  child: Form(
                    key: _formKey,
                    child: ListView(
                      padding: EdgeInsets.symmetric(
                        horizontal: isDesktop ? 32 : 20,
                        vertical: 20,
                      ),
                      children: [
                        _buildSectionCard(
                          title: 'Basic Information',
                          children: [
                            TextFormField(
                              controller: _nameController,
                              style: TextStyle(color: _textColor),
                              decoration: _buildInputDecoration(
                                label: 'Branch Name *',
                              ),
                              validator:
                                  (val) =>
                                      val == null || val.isEmpty
                                          ? 'Required'
                                          : null,
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: TextFormField(
                                    controller: _phoneController,
                                    style: TextStyle(color: _textColor),
                                    decoration: _buildInputDecoration(
                                      label: 'Phone',
                                    ),
                                    keyboardType: TextInputType.phone,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: TextFormField(
                                    controller: _whatsappController,
                                    style: TextStyle(color: _textColor),
                                    decoration: _buildInputDecoration(
                                      label: 'WhatsApp',
                                    ),
                                    keyboardType: TextInputType.phone,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            TextFormField(
                              controller: _emailController,
                              style: TextStyle(color: _textColor),
                              decoration: _buildInputDecoration(label: 'Email'),
                              keyboardType: TextInputType.emailAddress,
                            ),
                          ],
                        ),
                        const SizedBox(height: 20),
                        _buildSectionCard(
                          title: _l10n.branchLocationDetails,
                          children: [
                            SizedBox(
                              width: double.infinity,
                              child: OutlinedButton.icon(
                                key: const ValueKey('capture-branch-gps'),
                                onPressed:
                                    _isCapturingLocation || _isLoading
                                        ? null
                                        : _captureCurrentLocation,
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: AppColors.orange,
                                  side: const BorderSide(
                                    color: AppColors.orange,
                                  ),
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                    vertical: 14,
                                  ),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                ),
                                icon:
                                    _isCapturingLocation
                                        ? const SizedBox(
                                          width: 18,
                                          height: 18,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2,
                                            color: AppColors.orange,
                                          ),
                                        )
                                        : const Icon(
                                          Icons.my_location_rounded,
                                          size: 20,
                                        ),
                                label: Text(
                                  _isCapturingLocation
                                      ? _l10n.branchGettingLocation
                                      : _l10n.branchUseCurrentLocation,
                                ),
                              ),
                            ),
                            if (_locationCaptured) ...[
                              const SizedBox(height: 8),
                              Text(
                                _l10n.branchLocationCaptured,
                                style: TextStyle(
                                  color: _textMuted,
                                  fontSize: 12,
                                ),
                              ),
                            ],
                            const SizedBox(height: 16),
                            TextFormField(
                              controller: _addressController,
                              style: TextStyle(color: _textColor),
                              decoration: _buildInputDecoration(
                                label: 'Physical Address',
                              ),
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: TextFormField(
                                    controller: _cityController,
                                    style: TextStyle(color: _textColor),
                                    decoration: _buildInputDecoration(
                                      label: 'City',
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: TextFormField(
                                    controller: _countryController,
                                    style: TextStyle(color: _textColor),
                                    decoration: _buildInputDecoration(
                                      label: 'Country',
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            Row(
                              children: [
                                Expanded(
                                  child: TextFormField(
                                    controller: _latitudeController,
                                    enabled: !_isCapturingLocation,
                                    style: TextStyle(color: _textColor),
                                    decoration: _buildInputDecoration(
                                      label: _l10n.branchLatitude,
                                    ),
                                    keyboardType:
                                        const TextInputType.numberWithOptions(
                                          decimal: true,
                                          signed: true,
                                        ),
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: TextFormField(
                                    controller: _longitudeController,
                                    enabled: !_isCapturingLocation,
                                    style: TextStyle(color: _textColor),
                                    decoration: _buildInputDecoration(
                                      label: _l10n.branchLongitude,
                                    ),
                                    keyboardType:
                                        const TextInputType.numberWithOptions(
                                          decimal: true,
                                          signed: true,
                                        ),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                IconButton(
                                  icon: const Icon(
                                    Icons.map,
                                    color: AppColors.orange,
                                  ),
                                  tooltip: _l10n.branchPickOnMap,
                                  onPressed:
                                      _isCapturingLocation || _isLoading
                                          ? null
                                          : () async {
                                            final double? initialLat =
                                                double.tryParse(
                                                  _latitudeController.text,
                                                );
                                            final double? initialLng =
                                                double.tryParse(
                                                  _longitudeController.text,
                                                );

                                            final result = await Navigator.push(
                                              context,
                                              MaterialPageRoute(
                                                builder:
                                                    (context) => MapPickerPage(
                                                      initialLatitude:
                                                          initialLat,
                                                      initialLongitude:
                                                          initialLng,
                                                    ),
                                              ),
                                            );

                                            if (!mounted) return;
                                            if (result != null &&
                                                result
                                                    is Map<String, dynamic>) {
                                              setState(() {
                                                _latitudeController.text =
                                                    result['latitude']
                                                        .toString();
                                                _longitudeController.text =
                                                    result['longitude']
                                                        .toString();
                                              });
                                            }
                                          },
                                ),
                              ],
                            ),
                          ],
                        ),
                        const SizedBox(height: 20),
                        _buildSectionCard(
                          title: 'Settings & Status',
                          children: [
                            DropdownButtonFormField<String>(
                              value: _status,
                              dropdownColor: _cardColor,
                              style: TextStyle(color: _textColor),
                              decoration: _buildInputDecoration(
                                label: 'Status',
                              ),
                              items: const [
                                DropdownMenuItem(
                                  value: 'active',
                                  child: Text('Active'),
                                ),
                                DropdownMenuItem(
                                  value: 'inactive',
                                  child: Text('Inactive'),
                                ),
                              ],
                              onChanged:
                                  (val) => setState(() => _status = val!),
                            ),
                            const SizedBox(height: 12),
                            SwitchListTile(
                              title: Text(
                                'Main Location',
                                style: TextStyle(color: _textColor),
                              ),
                              subtitle: Text(
                                'Is this your primary branch?',
                                style: TextStyle(
                                  color: _textMuted,
                                  fontSize: 12,
                                ),
                              ),
                              value: _isMain,
                              onChanged: (val) => setState(() => _isMain = val),
                              contentPadding: EdgeInsets.zero,
                              activeColor: AppColors.orange,
                            ),
                          ],
                        ),
                        const SizedBox(height: 20),
                        _buildSectionCard(
                          title: 'Online Store & Shipping',
                          children: [
                            TextFormField(
                              controller: _minOrderAmountController,
                              style: TextStyle(color: _textColor),
                              decoration: _buildInputDecoration(
                                label: 'Minimum Order Amount (TZS)',
                              ),
                              keyboardType: TextInputType.number,
                            ),
                            const SizedBox(height: 12),
                            SwitchListTile(
                              title: Text(
                                'Offers Nationwide Shipping',
                                style: TextStyle(color: _textColor),
                              ),
                              value: _offersShipping,
                              onChanged:
                                  (val) =>
                                      setState(() => _offersShipping = val),
                              contentPadding: EdgeInsets.zero,
                              activeColor: AppColors.orange,
                            ),
                            if (_offersShipping) ...[
                              const SizedBox(height: 12),
                              TextFormField(
                                controller: _shippingFeeController,
                                style: TextStyle(color: _textColor),
                                decoration: _buildInputDecoration(
                                  label: 'Shipping Fee Estimate (TZS)',
                                ),
                                keyboardType: TextInputType.number,
                              ),
                              const SizedBox(height: 12),
                              TextFormField(
                                controller: _shippingNotesController,
                                style: TextStyle(color: _textColor),
                                decoration: _buildInputDecoration(
                                  label: 'Shipping Carrier Notes',
                                ),
                              ),
                            ],
                          ],
                        ),
                        const SizedBox(height: 20),
                        _buildPaymentMethodsSection(),
                        const SizedBox(height: 24),
                        if (isDesktop)
                          SizedBox(
                            height: 50,
                            child: ElevatedButton(
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppColors.orange,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              onPressed:
                                  _isLoading || _isCapturingLocation
                                      ? null
                                      : _saveBranch,
                              child: Text(
                                widget.branch != null
                                    ? 'Save Changes'
                                    : 'Create Branch',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ),
                          ),
                        const SizedBox(height: 40),
                      ],
                    ),
                  ),
                ),
              ),
      bottomNavigationBar: isDesktop ? null : _buildBottomNavBar(),
    );

    if (isDesktop) {
      return Scaffold(
        backgroundColor: _bgColor,
        body: Row(
          children: [
            DesktopSidebar(
              currentIndex: -7,
              onTabSelected: _handleSidebarTabSelected,
              ownerName: _owner?.name ?? 'Business Owner',
              businessType: _owner?.businessType ?? 'Store',
              hasPermission: _hasPermission,
            ),
            Expanded(child: scaffold),
          ],
        ),
      );
    }

    return scaffold;
  }

  Widget _buildSectionCard({
    required String title,
    required List<Widget> children,
    Widget? trailing,
  }) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.5)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                title,
                style: TextStyle(
                  color: _textColor,
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                ),
              ),
              if (trailing != null) trailing,
            ],
          ),
          const SizedBox(height: 16),
          ...children,
        ],
      ),
    );
  }

  Widget _buildPaymentMethodsSection() {
    return _buildSectionCard(
      title: 'Payment Methods',
      trailing: TextButton.icon(
        onPressed: _addPaymentMethod,
        icon: const Icon(Icons.add, size: 18, color: AppColors.orange),
        label: const Text(
          'Add Account',
          style: TextStyle(
            color: AppColors.orange,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
      children: [
        if (_paymentMethods.isEmpty)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Center(
              child: Text(
                'No payment methods added.',
                style: TextStyle(color: _textMuted),
              ),
            ),
          )
        else
          ..._paymentMethods.asMap().entries.map((entry) {
            final index = entry.key;
            final pm = entry.value;
            return Container(
              margin: const EdgeInsets.only(bottom: 12),
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: _bgColor,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: _dividerColor),
              ),
              child: Column(
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          value: pm['type'],
                          dropdownColor: _cardColor,
                          style: TextStyle(color: _textColor),
                          decoration: _buildInputDecoration(label: 'Type'),
                          items: const [
                            DropdownMenuItem(
                              value: 'Mobile Money',
                              child: Text('Mobile Money'),
                            ),
                            DropdownMenuItem(
                              value: 'Bank',
                              child: Text('Bank Account'),
                            ),
                          ],
                          onChanged: (val) => setState(() => pm['type'] = val!),
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.delete, color: Colors.red),
                        onPressed:
                            () =>
                                setState(() => _paymentMethods.removeAt(index)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    initialValue: pm['provider'],
                    style: TextStyle(color: _textColor),
                    decoration: _buildInputDecoration(
                      label: 'Provider (e.g. M-Pesa, CRDB)',
                    ),
                    onChanged: (val) => pm['provider'] = val,
                    validator:
                        (val) => val == null || val.isEmpty ? 'Required' : null,
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: TextFormField(
                          initialValue: pm['account_name'],
                          style: TextStyle(color: _textColor),
                          decoration: _buildInputDecoration(
                            label: 'Account Name',
                          ),
                          onChanged: (val) => pm['account_name'] = val,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: TextFormField(
                          initialValue: pm['account_number'],
                          style: TextStyle(color: _textColor),
                          decoration: _buildInputDecoration(
                            label: 'Account Number',
                          ),
                          onChanged: (val) => pm['account_number'] = val,
                          validator:
                              (val) =>
                                  val == null || val.isEmpty
                                      ? 'Required'
                                      : null,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            );
          }),
      ],
    );
  }

  Widget _buildBottomNavBar() {
    return Container(
      padding: EdgeInsets.only(
        left: 20,
        right: 20,
        bottom: MediaQuery.of(context).padding.bottom + 16,
        top: 16,
      ),
      decoration: BoxDecoration(
        color: _bgColor,
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.05),
            blurRadius: 10,
            offset: const Offset(0, -5),
          ),
        ],
      ),
      child: ElevatedButton(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.orange,
          padding: const EdgeInsets.symmetric(vertical: 16),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
        ),
        onPressed: _isLoading || _isCapturingLocation ? null : _saveBranch,
        child: Text(
          widget.branch != null ? 'Save Changes' : 'Create Branch',
          style: const TextStyle(
            color: Colors.white,
            fontSize: 16,
            fontWeight: FontWeight.bold,
          ),
        ),
      ),
    );
  }
}
