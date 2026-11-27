import 'package:flutter/material.dart';
import '../models/api_result.dart';
import '../l10n/app_localizations.dart';
import '../main.dart';
import '../services/payment_settings_service.dart';
import '../utils/theme_helper.dart';

class PaymentSettingsPage extends StatefulWidget {
  final Future<ApiResult<Map<String, dynamic>>> Function()? loadSettings;
  final Future<ApiResult<Map<String, dynamic>>> Function(Map<String, String>)?
  saveSettings;
  const PaymentSettingsPage({super.key, this.loadSettings, this.saveSettings});

  @override
  State<PaymentSettingsPage> createState() => _PaymentSettingsPageState();
}

class _PaymentSettingsPageState extends State<PaymentSettingsPage> {
  static const limits = {
    'lipa_namba': 100,
    'lipa_name': 255,
    'lipa_operator': 255,
    'bank_name': 255,
    'bank_account_number': 100,
    'bank_account_name': 255,
    'payment_instructions': 1000,
  };
  final _formKey = GlobalKey<FormState>();
  final _controllers = {
    for (final key in limits.keys) key: TextEditingController(),
  };
  bool _loading = true;
  bool _saving = false;
  String? _error;
  AppLocalizations get _l10n => AppLocalizations.of(context)!;

  String _failure(
    ApiResult<Map<String, dynamic>> result, {
    required bool loading,
  }) {
    if (result.errorDetails == 'unauthenticated') {
      return _l10n.paymentSettingsSignInAgain;
    }
    if (result.errorDetails == 'connection') {
      return _l10n.paymentSettingsConnectionFailed;
    }
    return loading
        ? _l10n.paymentSettingsLoadFailed
        : _l10n.paymentSettingsSaveFailed;
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final controller in _controllers.values) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final result = await (widget.loadSettings ?? PaymentSettingsService.load)();
    if (!mounted) return;
    setState(() {
      _loading = false;
      if (result.isSuccess && result.data != null) {
        for (final entry in _controllers.entries) {
          entry.value.text = result.data![entry.key]?.toString() ?? '';
        }
      } else {
        _error = _failure(result, loading: true);
      }
    });
  }

  Future<void> _save() async {
    if (_saving || !_formKey.currentState!.validate()) return;
    setState(() => _saving = true);
    final result = await (widget.saveSettings ?? PaymentSettingsService.save)({
      for (final entry in _controllers.entries)
        entry.key: entry.value.text.trim(),
    });
    if (!mounted) return;
    setState(() => _saving = false);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          result.isSuccess
              ? _l10n.paymentSettingsSaved
              : _failure(result, loading: false),
        ),
        backgroundColor:
            result.isSuccess ? const Color(0xFF059669) : Colors.redAccent,
      ),
    );
  }

  Widget _field(
    String key,
    String label, {
    String? hint,
    bool multiline = false,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 16),
    child: TextFormField(
      key: ValueKey(key),
      controller: _controllers[key],
      enabled: !_saving,
      maxLength: limits[key],
      maxLines: multiline ? 3 : 1,
      keyboardType: multiline ? TextInputType.multiline : TextInputType.text,
      style: TextStyle(color: ThemeHelper.textColor(context), fontSize: 14),
      decoration: InputDecoration(
        labelText: label,
        hintText: hint,
        counterText: '',
        labelStyle: TextStyle(
          color: ThemeHelper.textMuted(context),
          fontSize: 13,
        ),
        hintStyle: TextStyle(
          color: ThemeHelper.textMuted(context).withValues(alpha: 0.6),
        ),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: 16,
        ),
        filled: true,
        fillColor: ThemeHelper.bgColor(context),
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
        ),
        disabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(8),
          borderSide: const BorderSide(color: AppColors.orange, width: 1.5),
        ),
      ),
    ),
  );

  Widget _section(IconData icon, String title, List<Widget> fields) =>
      Container(
        margin: const EdgeInsets.only(bottom: 16),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: ThemeHelper.cardColor(context),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: AppColors.primaryBlue.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Icon(icon, color: AppColors.primaryBlue, size: 20),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    title,
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 20),
            ...fields,
          ],
        ),
      );

  @override
  Widget build(BuildContext context) => Scaffold(
    backgroundColor: ThemeHelper.bgColor(context),
    appBar: AppBar(
      backgroundColor: ThemeHelper.cardColor(context),
      foregroundColor: ThemeHelper.textColor(context),
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: true,
      title: Text(
        _l10n.paymentSettingsTitle,
        style: TextStyle(
          color: ThemeHelper.textColor(context),
          fontSize: 18,
          fontWeight: FontWeight.bold,
        ),
      ),
    ),
    bottomNavigationBar:
        _loading || _error != null
            ? null
            : Container(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              decoration: BoxDecoration(
                color: ThemeHelper.cardColor(context),
                border: Border(
                  top: BorderSide(color: ThemeHelper.dividerColor(context)),
                ),
              ),
              child: SafeArea(
                top: false,
                child: Align(
                  heightFactor: 1,
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 680),
                    child: SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: _saving ? null : _save,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.orange,
                          foregroundColor: Colors.white,
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        icon:
                            _saving
                                ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    color: Colors.white,
                                    strokeWidth: 2,
                                  ),
                                )
                                : const Icon(Icons.check_rounded, size: 20),
                        label: Text(
                          _saving ? _l10n.savingMsg : _l10n.saveChanges,
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            ),
    body:
        _loading
            ? const Center(
              child: CircularProgressIndicator(color: AppColors.orange),
            )
            : _error != null
            ? Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(_error!, textAlign: TextAlign.center),
                    const SizedBox(height: 16),
                    OutlinedButton.icon(
                      onPressed: _load,
                      icon: const Icon(Icons.refresh),
                      label: Text(_l10n.paymentSettingsRetry),
                    ),
                  ],
                ),
              ),
            )
            : SingleChildScrollView(
              padding: const EdgeInsets.all(16),
              child: Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 680),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Container(
                          width: double.infinity,
                          margin: const EdgeInsets.only(bottom: 20),
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                              colors: [
                                AppColors.primaryBlue,
                                AppColors.darkBlue,
                              ],
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                            ),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                _l10n.paymentSettingsAccounts,
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 18,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                _l10n.paymentSettingsIntro,
                                style: TextStyle(
                                  color: Colors.white.withValues(alpha: 0.8),
                                  fontSize: 13,
                                  height: 1.5,
                                ),
                              ),
                            ],
                          ),
                        ),
                        _section(
                          Icons.qr_code_rounded,
                          _l10n.paymentSettingsMobileMoney,
                          [
                            _field(
                              'lipa_namba',
                              _l10n.paymentSettingsTillNumber,
                              hint: '5544332',
                            ),
                            _field('lipa_name', _l10n.paymentSettingsTillName),
                            _field(
                              'lipa_operator',
                              _l10n.paymentSettingsOperators,
                              hint:
                                  'M-Pesa / Tigo Pesa / Airtel Money / HaloPesa',
                            ),
                          ],
                        ),
                        _section(
                          Icons.account_balance_outlined,
                          _l10n.paymentSettingsBank,
                          [
                            _field(
                              'bank_name',
                              _l10n.paymentSettingsBankName,
                              hint: 'CRDB / NMB',
                            ),
                            _field(
                              'bank_account_number',
                              _l10n.paymentSettingsAccountNumber,
                            ),
                            _field(
                              'bank_account_name',
                              _l10n.paymentSettingsAccountName,
                            ),
                          ],
                        ),
                        _section(
                          Icons.notes_rounded,
                          _l10n.paymentSettingsInstructions,
                          [
                            _field(
                              'payment_instructions',
                              _l10n.paymentSettingsInstructionsLabel,
                              multiline: true,
                            ),
                          ],
                        ),
                        const SizedBox(height: 20),
                      ],
                    ),
                  ),
                ),
              ),
            ),
  );
}
