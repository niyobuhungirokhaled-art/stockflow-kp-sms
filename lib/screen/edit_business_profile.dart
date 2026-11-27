import 'package:flutter/material.dart';
import '../models/business_owner.dart';
import '../services/apiservice.dart';
import '../services/database_helper.dart';
import '../utils/theme_helper.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';

class EditBusinessProfilePage extends StatefulWidget {
  final BusinessOwner owner;

  const EditBusinessProfilePage({super.key, required this.owner});

  @override
  State<EditBusinessProfilePage> createState() =>
      _EditBusinessProfilePageState();
}

class _EditBusinessProfilePageState extends State<EditBusinessProfilePage> {
  late TextEditingController _nameController;
  late TextEditingController _emailController;
  late TextEditingController _currencyController;
  late TextEditingController _vatNumberController;
  late TextEditingController _vrnController;
  late String _selectedBusinessType;
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _nameController = TextEditingController(text: widget.owner.name);
    _emailController = TextEditingController(text: widget.owner.email);
    _currencyController = TextEditingController(text: widget.owner.currency);
    _vatNumberController = TextEditingController(text: widget.owner.vatNumber ?? '');
    _vrnController = TextEditingController(text: widget.owner.vrn ?? '');
    _selectedBusinessType = widget.owner.businessType;
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _currencyController.dispose();
    _vatNumberController.dispose();
    _vrnController.dispose();
    super.dispose();
  }

  Future<void> _saveBusinessProfile() async {
    setState(() => _isLoading = true);

    final result = await ApiService.updateBusinessProfile(
      token: widget.owner.token,
      businessName: _nameController.text.trim(),
      businessEmail: _emailController.text.trim(),
      currency: _currencyController.text.trim(),
      businessType: _selectedBusinessType,
      businessVatNumber: _vatNumberController.text.trim(),
      businessVrn: _vrnController.text.trim(),
    );

    if (!mounted) return;

    setState(() => _isLoading = false);

    if (result.isSuccess) {
      // Update local db
      final updatedOwner = BusinessOwner(
        id: widget.owner.id,
        userId: widget.owner.userId,
        name: _nameController.text.trim(),
        email: _emailController.text.trim(),
        role: widget.owner.role,
        businessId: widget.owner.businessId,
        branchId: widget.owner.branchId,
        token: widget.owner.token,
        currency: _currencyController.text.trim(),
        businessType: _selectedBusinessType,
        vatNumber: _vatNumberController.text.trim(),
        vrn: _vrnController.text.trim(),
      );
      await DatabaseHelper().saveOwner(updatedOwner);

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(AppLocalizations.of(context)!.profileUpdatedSuccess),
          backgroundColor: Colors.green,
        ),
      );
      Navigator.pop(context, true); // true indicates a refresh is needed
    } else {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            result.message ?? AppLocalizations.of(context)!.profileUpdateFailed,
          ),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        title: Text(
          l10n.editBusinessProfileTitle,
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.bold,
            color: ThemeHelper.textColor(context),
          ),
        ),
        backgroundColor: ThemeHelper.cardColor(context),
        elevation: 0,
        iconTheme: IconThemeData(color: ThemeHelper.textColor(context)),
      ),
      bottomNavigationBar: Container(
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          border: Border(
            top: BorderSide(color: ThemeHelper.dividerColor(context)),
          ),
        ),
        child: SafeArea(
          child: SizedBox(
            width: double.infinity,
            child: ElevatedButton(
              onPressed: _isLoading ? null : _saveBusinessProfile,
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF2563EB),
                padding: const EdgeInsets.symmetric(vertical: 16),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
                elevation: 0,
              ),
              child:
                  _isLoading
                      ? const SizedBox(
                        width: 24,
                        height: 24,
                        child: CircularProgressIndicator(
                          color: Colors.white,
                          strokeWidth: 2,
                        ),
                      )
                      : Text(
                        l10n.saveChanges,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
            ),
          ),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.editBusinessName,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: ThemeHelper.textMuted(context),
              ),
            ),
            const SizedBox(height: 8),
            _buildTextField(_nameController, Icons.business),
            const SizedBox(height: 20),

            Text(
              l10n.editBusinessEmail,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: ThemeHelper.textMuted(context),
              ),
            ),
            const SizedBox(height: 8),
            _buildTextField(_emailController, Icons.email_outlined),
            const SizedBox(height: 20),

            Text(
              'Namba ya VAT / VAT Number',
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: ThemeHelper.textMuted(context),
              ),
            ),
            const SizedBox(height: 8),
            _buildTextField(_vatNumberController, Icons.numbers),
            const SizedBox(height: 20),

            Text(
              'VRN',
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: ThemeHelper.textMuted(context),
              ),
            ),
            const SizedBox(height: 8),
            _buildTextField(_vrnController, Icons.numbers),
            const SizedBox(height: 20),

            Text(
              l10n.editCurrency,
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.bold,
                color: ThemeHelper.textMuted(context),
              ),
            ),
            const SizedBox(height: 8),
            _buildTextField(_currencyController, Icons.payments_outlined),
            const SizedBox(height: 20),

            const SizedBox(height: 20),
          ],
        ),
      ),
    );
  }

  Widget _buildBusinessTypeSelection() {
    return Row(
      children: [
        Expanded(
          child: _buildTypeCard(
            'pos',
            'POS',
            'Retail store,\nshop or outlet',
            Icons.point_of_sale,
            const Color(0xFF2563EB),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _buildTypeCard(
            'service',
            'SERVICE',
            'Service based\nbusiness',
            Icons.construction,
            const Color(0xFF10B981),
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _buildTypeCard(
            'both',
            'BOTH',
            'Retail & service\nbusiness',
            Icons.all_inclusive,
            const Color(0xFF6366F1),
          ),
        ),
      ],
    );
  }

  Widget _buildTypeCard(
    String value,
    String label,
    String desc,
    IconData icon,
    Color color,
  ) {
    bool isSelected = _selectedBusinessType == value;
    return GestureDetector(
      onTap: () {
        setState(() {
          _selectedBusinessType = value;
        });
      },
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 4),
            decoration: BoxDecoration(
              color:
                  isSelected ? const Color(0xFFEFF6FF) : Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color:
                    isSelected
                        ? const Color(0xFF2563EB)
                        : const Color(0xFFE2E8F0),
                width: isSelected ? 1.5 : 1,
              ),
            ),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(icon, color: isSelected ? color : const Color(0xFF94A3B8), size: 28),
                const SizedBox(height: 12),
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color:
                        isSelected
                            ? const Color(0xFF2563EB)
                            : const Color(0xFF0F172A),
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  desc,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 9,
                    color: Color(0xFF64748B),
                    height: 1.2,
                  ),
                ),
              ],
            ),
          ),
          if (isSelected)
            const Positioned(
              top: 6,
              right: 6,
              child: Icon(Icons.check_circle, color: Color(0xFF2563EB), size: 16),
            ),
        ],
      ),
    );
  }

  Widget _buildTextField(TextEditingController controller, IconData icon) {
    return TextField(
      controller: controller,
      style: TextStyle(color: ThemeHelper.textColor(context)),
      decoration: InputDecoration(
        prefixIcon: Icon(icon, color: ThemeHelper.textMuted(context)),
        filled: true,
        fillColor: ThemeHelper.cardColor(context),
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
          borderSide: const BorderSide(color: Color(0xFF2563EB)),
        ),
      ),
    );
  }
}
