import 'package:flutter/material.dart';
import '../services/apiservice.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';

class ForgotPasswordPage extends StatefulWidget {
  const ForgotPasswordPage({super.key});

  @override
  State<ForgotPasswordPage> createState() => _ForgotPasswordPageState();
}

class _ForgotPasswordPageState extends State<ForgotPasswordPage> {
  final _phoneController = TextEditingController();
  final _otpController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _isLoading = false;
  bool _otpSent = false;
  bool _obscurePassword = true;
  String? _recoveryId;
  String? _recoverySecret;
  List<Map<String, dynamic>> _accounts = [];
  int? _selectedAccountId;

  @override
  void dispose() {
    _phoneController.dispose();
    _otpController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _sendOtp() async {
    final phone = _phoneController.text.trim();
    if (phone.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter your registered phone number')),
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final result = await ApiService.forgotPassword(phone: phone);
      if (!mounted) return;

      if (result.isSuccess) {
        setState(() {
          _otpSent = true;
          _recoveryId = result.data?['recovery_id']?.toString();
          _recoverySecret = result.data?['recovery_secret']?.toString();
          _accounts = [];
          _selectedAccountId = null;
        });
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result.data?['message'] ?? 'Verification code sent via SMS')),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result.message ?? 'Failed to send SMS OTP')),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error: $e')),
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _resetPassword() async {
    final phone = _phoneController.text.trim();
    final otp = _otpController.text.trim();
    final password = _passwordController.text;

    if (otp.length != 6 || password.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter the 6-digit SMS code and new password')),
      );
      return;
    }

    if (password.length < 6) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Password must be at least 6 characters')),
      );
      return;
    }

    if (_accounts.isNotEmpty && _selectedAccountId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please choose which account to reset')),
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final result = await ApiService.resetPassword(
        phone: phone,
        recoveryId: _recoveryId,
        recoverySecret: _recoverySecret,
        otp: otp,
        newPassword: password,
        accountId: _selectedAccountId,
      );

      if (!mounted) return;

      if (result.isSuccess) {
        if (result.data?['requires_account_selection'] == true) {
          final rawAccounts = result.data?['accounts'];
          setState(() {
            _accounts = rawAccounts is List
                ? rawAccounts.map((e) => Map<String, dynamic>.from(e as Map)).toList()
                : [];
          });
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(result.data?['message'] ?? 'Please select your account')),
          );
          return;
        }

        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(result.data?['message'] ?? 'Password changed successfully.'),
            backgroundColor: Colors.green,
          ),
        );
        Navigator.pop(context); // Go back to login page
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result.message ?? 'Failed to reset password')),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error: $e')),
      );
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    // Determine translation or fallback
    final t = AppLocalizations.of(context);
    
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back, color: Color(0xFF0F172A)),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 450),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  _otpSent ? 'Enter OTP & New Password' : 'Forgot Password?',
                  style: const TextStyle(
                    fontSize: 32,
                    fontWeight: FontWeight.w900,
                    color: Color(0xFF0F172A),
                    letterSpacing: -0.5,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  _otpSent 
                    ? 'Please enter the 6-digit SMS code sent to your phone, then create a new password.'
                    : 'Enter your registered phone number. We will send you a 6-digit verification code by SMS.',
                  style: const TextStyle(fontSize: 16, color: Color(0xFF64748B), height: 1.5),
                ),
                const SizedBox(height: 32),

                // PHONE FIELD
                const Text(
                  'Phone Number',
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0F172A),
                  ),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  height: 56,
                  child: TextField(
                    controller: _phoneController,
                    readOnly: _otpSent,
                    decoration: InputDecoration(
                      filled: true,
                      fillColor: _otpSent ? const Color(0xFFF1F5F9) : const Color(0xFFF8FAFC),
                      hintText: '0712345678 or +255712345678',
                      hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 14),
                      prefixIcon: const Icon(Icons.phone_outlined, color: Color(0xFF94A3B8)),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(14),
                        borderSide: BorderSide.none,
                      ),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(14),
                        borderSide: BorderSide.none,
                      ),
                      focusedBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(14),
                        borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                      ),
                      contentPadding: const EdgeInsets.symmetric(vertical: 0),
                    ),
                    keyboardType: TextInputType.phone,
                    style: TextStyle(fontSize: 15, color: _otpSent ? const Color(0xFF64748B) : const Color(0xFF0F172A)),
                  ),
                ),

                if (_otpSent) ...[
                  if (_accounts.isNotEmpty) ...[
                    const SizedBox(height: 20),
                    const Text(
                      'Select Account',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0F172A),
                      ),
                    ),
                    const SizedBox(height: 8),
                    DropdownButtonFormField<int>(
                      value: _selectedAccountId,
                      decoration: InputDecoration(
                        filled: true,
                        fillColor: const Color(0xFFF8FAFC),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: BorderSide.none,
                        ),
                      ),
                      hint: const Text('Choose your account'),
                      items: _accounts.map((acc) {
                        final label = [
                          acc['name']?.toString() ?? 'User',
                          if (acc['email'] != null) acc['email'].toString(),
                          if (acc['role'] != null) acc['role'].toString(),
                        ].join(' · ');
                        return DropdownMenuItem<int>(
                          value: acc['id'] as int,
                          child: Text(label, overflow: TextOverflow.ellipsis),
                        );
                      }).toList(),
                      onChanged: (val) => setState(() => _selectedAccountId = val),
                    ),
                  ],
                  const SizedBox(height: 20),

                  // OTP FIELD
                  const Text(
                    'OTP Code',
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A),
                    ),
                  ),
                  const SizedBox(height: 8),
                  SizedBox(
                    height: 56,
                    child: TextField(
                      controller: _otpController,
                      decoration: InputDecoration(
                        filled: true,
                        fillColor: const Color(0xFFF8FAFC),
                        hintText: '6 Digits',
                        hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 14),
                        prefixIcon: const Icon(Icons.lock_clock_outlined, color: Color(0xFF94A3B8)),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: BorderSide.none,
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: BorderSide.none,
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                        ),
                        contentPadding: const EdgeInsets.symmetric(vertical: 0),
                      ),
                      keyboardType: TextInputType.number,
                      maxLength: 6,
                      buildCounter: (context, {required currentLength, required isFocused, maxLength}) => null,
                      style: const TextStyle(fontSize: 15, color: Color(0xFF0F172A), letterSpacing: 4, fontWeight: FontWeight.bold),
                    ),
                  ),

                  const SizedBox(height: 20),

                  // NEW PASSWORD FIELD
                  Text(
                    t?.passwordLabel ?? 'New Password',
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF0F172A),
                    ),
                  ),
                  const SizedBox(height: 8),
                  SizedBox(
                    height: 56,
                    child: TextField(
                      controller: _passwordController,
                      obscureText: _obscurePassword,
                      decoration: InputDecoration(
                        filled: true,
                        fillColor: const Color(0xFFF8FAFC),
                        hintText: 'Enter new password',
                        hintStyle: const TextStyle(color: Color(0xFF94A3B8), fontSize: 14),
                        prefixIcon: const Icon(Icons.lock_outline, color: Color(0xFF94A3B8)),
                        suffixIcon: IconButton(
                          icon: Icon(
                            _obscurePassword ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                            color: const Color(0xFF94A3B8),
                          ),
                          onPressed: () {
                            setState(() => _obscurePassword = !_obscurePassword);
                          },
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: BorderSide.none,
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: BorderSide.none,
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: const BorderSide(color: Color(0xFF2563EB), width: 1.5),
                        ),
                        contentPadding: const EdgeInsets.symmetric(vertical: 0),
                      ),
                      style: const TextStyle(fontSize: 15, color: Color(0xFF0F172A)),
                    ),
                  ),
                ],

                const SizedBox(height: 40),

                // ACTION BUTTON
                SizedBox(
                  width: double.infinity,
                  height: 58,
                  child: ElevatedButton(
                    onPressed: _isLoading ? null : (_otpSent ? _resetPassword : _sendOtp),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF2563EB),
                      disabledBackgroundColor: const Color(0xFF94A3B8),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(16),
                      ),
                      elevation: 4,
                      shadowColor: const Color(0xFF2563EB).withOpacity(0.3),
                    ),
                    child: _isLoading
                        ? const Center(child: CircularProgressIndicator(color: Colors.white))
                        : Text(
                            _otpSent ? 'Reset Password' : 'Send SMS Code',
                            style: const TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.bold,
                              color: Colors.white,
                            ),
                          ),
                  ),
                ),
                
                if (_otpSent) ...[
                  const SizedBox(height: 24),
                  Center(
                    child: TextButton(
                      onPressed: _isLoading ? null : () {
                        setState(() {
                          _otpSent = false;
                          _recoveryId = null;
                          _recoverySecret = null;
                          _accounts = [];
                          _selectedAccountId = null;
                          _otpController.clear();
                          _passwordController.clear();
                        });
                      },
                      child: const Text(
                        'Use a different phone number?',
                        style: TextStyle(color: Color(0xFF64748B), fontWeight: FontWeight.w600),
                      ),
                    ),
                  )
                ]
              ],
            ),
          ),
        ),
      ),
    );
  }
}
