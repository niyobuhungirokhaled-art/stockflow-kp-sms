import 'package:flutter/material.dart';
import '../main.dart';
import '../services/apiservice.dart';
import '../services/database_helper.dart';
import '../models/business_owner.dart';
import '../models/branch.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'dashboard_page.dart';

class RegisterPage extends StatefulWidget {
  const RegisterPage({super.key});

  @override
  State<RegisterPage> createState() => _RegisterPageState();
}

class _RegisterPageState extends State<RegisterPage> {
  int _currentStep = 0;

  // Form Controllers
  final TextEditingController _businessNameController = TextEditingController();
  final TextEditingController _phoneController = TextEditingController();
  final TextEditingController _locationController = TextEditingController();
  final TextEditingController _fullNameController = TextEditingController();
  final TextEditingController _emailController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();
  final TextEditingController _confirmPasswordController =
      TextEditingController();

  String? _selectedCategoryId;
  String? _selectedType = 'pos';

  List<Map<String, dynamic>> _apiCategories = [];
  bool _isLoadingCategories = true;
  bool _isRegistering = false;

  @override
  void initState() {
    super.initState();
    _loadCategories();
  }

  Future<void> _loadCategories() async {
    try {
      final categories = await ApiService.fetchBusinessCategories();
      // Filter out 'guest lounge' and similar categories
      final filteredCategories = categories.where((cat) {
        final name = cat['name'].toString().toLowerCase();
        return !name.contains('guest lounge') && 
               !name.contains('hotel') && 
               !name.contains('guest house') && 
               !name.contains('bars and lounge');
      }).toList();

      setState(() {
        _apiCategories = filteredCategories;
        if (_apiCategories.isNotEmpty && _selectedCategoryId == null) {
          _selectedCategoryId = _apiCategories.first['id'].toString();
        }
        _isLoadingCategories = false;
      });
    } catch (e) {
      setState(() {
        _isLoadingCategories = false;
      });
    }
  }

  @override
  void dispose() {
    _businessNameController.dispose();
    _phoneController.dispose();
    _locationController.dispose();
    _fullNameController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  bool _validateCurrentStep() {
    final l10n = AppLocalizations.of(context)!;
    if (_currentStep == 0) {
      if (_businessNameController.text.trim().isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please enter your business name.')),
        );
        return false;
      }
      if (_selectedCategoryId == null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(l10n.selectCategoryError)),
        );
        return false;
      }
    } else if (_currentStep == 1) {
      if (_phoneController.text.trim().isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please enter your phone number.')),
        );
        return false;
      }
      if (_locationController.text.trim().isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please enter your business location.')),
        );
        return false;
      }
    } else if (_currentStep == 2) {
      if (_fullNameController.text.trim().isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please enter your full name.')),
        );
        return false;
      }
      if (_emailController.text.trim().isEmpty ||
          !_emailController.text.contains('@')) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Please enter a valid email address.')),
        );
        return false;
      }
      if (_passwordController.text.length < 8) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Password must be at least 8 characters long.'),
          ),
        );
        return false;
      }
      if (_passwordController.text != _confirmPasswordController.text) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(l10n.passwordsDoNotMatch)),
        );
        return false;
      }
    }
    return true;
  }

  void _nextStep() {
    FocusScope.of(context).unfocus();
    if (_validateCurrentStep()) {
      if (_currentStep < 2) {
        setState(() {
          _currentStep++;
        });
      } else {
        _handleRegister();
      }
    }
  }

  void _prevStep() {
    FocusScope.of(context).unfocus();
    if (_currentStep > 0) {
      setState(() {
        _currentStep--;
      });
    } else {
      Navigator.pop(context);
    }
  }

  Future<void> _handleRegister() async {
    final l10n = AppLocalizations.of(context)!;
    if (_selectedCategoryId == null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(l10n.selectCategoryError)));
      return;
    }
    if (_passwordController.text != _confirmPasswordController.text) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(l10n.passwordsDoNotMatch)));
      return;
    }

    setState(() {
      _isRegistering = true;
    });

    final result = await ApiService.registerBusiness(
      businessName: _businessNameController.text,
      businessCategoryId: _selectedCategoryId!,
      name: _fullNameController.text,
      email: _emailController.text,
      phone: _phoneController.text,
      password: _passwordController.text,
      type: _selectedType ?? 'both',
    );

    setState(() {
      _isRegistering = false;
    });

    if (!mounted) return;

    if (result.isSuccess && result.data != null) {
      // Store business owner details in SQLite
      final owner = result.data!['owner'] as BusinessOwner;
      await DatabaseHelper().saveOwner(owner);

      // Store branch in SQLite
      if (result.data!['branch'] != null) {
        final branch = Branch.fromApiResponse(result.data!['branch']);
        await DatabaseHelper().saveBranch(branch);
      }

      if (!mounted) return;

      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(l10n.registrationSuccessful)));
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (context) => const DashboardPage()),
        (route) => false,
      );
    } else {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('${result.message} - ${result.errorDetails ?? ""}'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    double progressPercent = (_currentStep + 1) / 3;
    String progressText = "${((_currentStep + 1) * 33.33).toInt()}% Completed";
    if (_currentStep == 2) progressText = "100% Completed";

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: SafeArea(
        child: Column(
          children: [
            // Top Navigation & Back Button + Progress
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 8, 20, 4),
              child: Row(
                children: [
                  GestureDetector(
                    onTap: _prevStep,
                    child: Container(
                      padding: const EdgeInsets.all(10),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(12),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.03),
                            blurRadius: 8,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: const Icon(
                        Icons.arrow_back,
                        color: Color(0xFF0F172A),
                        size: 20,
                      ),
                    ),
                  ),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              'Step ${_currentStep + 1} of 3',
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: Color(0xFF64748B),
                              ),
                            ),
                            Text(
                              progressText,
                              style: const TextStyle(
                                color: Color(0xFF2563EB),
                                fontWeight: FontWeight.bold,
                                fontSize: 12,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(4),
                          child: LinearProgressIndicator(
                            value: progressPercent,
                            backgroundColor: const Color(0xFFE2E8F0),
                            valueColor: const AlwaysStoppedAnimation<Color>(
                              Color(0xFF2563EB),
                            ),
                            minHeight: 6,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),

            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(
                  horizontal: 20,
                  vertical: 12,
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: [
                    // Title & Subtitle
                    const Text(
                      'Register Your Business',
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.w900,
                        color: Color(0xFF0F172A),
                        letterSpacing: -0.5,
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      "Let's set up your business in less than 2 minutes.",
                      textAlign: TextAlign.center,
                      style: TextStyle(
                        fontSize: 13,
                        color: Color(0xFF64748B),
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Step Indicators
                    _buildStepperIndicator(),
                    const SizedBox(height: 16),

                    // Form White Card Container
                    Container(
                      width: double.infinity,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color: const Color(0xFFE2E8F0).withValues(alpha: 0.9),
                        ),
                        boxShadow: [
                          BoxShadow(
                            color: const Color(
                              0xFF0F172A,
                            ).withValues(alpha: 0.04),
                            blurRadius: 24,
                            offset: const Offset(0, 8),
                          ),
                        ],
                      ),
                      padding: const EdgeInsets.all(20),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          // Active Step Card Header
                          _buildActiveStepHeader(),
                          const Divider(height: 28, color: Color(0xFFF1F5F9)),

                          // Dynamic Step Content (fits content height naturally)
                          AnimatedSwitcher(
                            duration: const Duration(milliseconds: 220),
                            child: KeyedSubtree(
                              key: ValueKey<int>(_currentStep),
                              child:
                                  _currentStep == 0
                                      ? _buildStep1Business()
                                      : (_currentStep == 1
                                          ? _buildStep2Contact()
                                          : _buildStep3AccountCombined()),
                            ),
                          ),
                          const Divider(height: 28, color: Color(0xFFF1F5F9)),

                          // Encrypted Banner
                          _buildEncryptedBanner(),
                        ],
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Safe/Private footer text
                    const Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.lock_outline,
                          size: 14,
                          color: Color(0xFF94A3B8),
                        ),
                        SizedBox(width: 6),
                        Text(
                          'We keep your data safe and private.',
                          style: TextStyle(
                            fontSize: 12,
                            color: Color(0xFF94A3B8),
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                  ],
                ),
              ),
            ),

            // Pinned Bottom Action Button
            Container(
              padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                border: Border(
                  top: BorderSide(
                    color: const Color(0xFFE2E8F0).withValues(alpha: 0.7),
                  ),
                ),
              ),
              child: SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton(
                  onPressed: _isRegistering ? null : _nextStep,
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF2563EB),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                    elevation: 0,
                  ),
                  child:
                      _isRegistering
                          ? const SizedBox(
                            width: 22,
                            height: 22,
                            child: CircularProgressIndicator(
                              strokeWidth: 2.5,
                              valueColor: AlwaysStoppedAnimation<Color>(
                                Colors.white,
                              ),
                            ),
                          )
                          : Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Text(
                                _currentStep == 2
                                    ? 'Create Account'
                                    : 'Continue',
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              const SizedBox(width: 8),
                              const Icon(Icons.arrow_forward, size: 18),
                            ],
                          ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStoreIllustration() {
    return Container(
      width: 120,
      height: 100,
      child: Stack(
        alignment: Alignment.bottomCenter,
        children: [
          // Shadows & Ground line
          Positioned(
            bottom: 5,
            child: Container(
              width: 100,
              height: 4,
              decoration: BoxDecoration(
                color: Colors.blue.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
          // Main Building Wall
          Positioned(
            bottom: 8,
            child: Container(
              width: 70,
              height: 45,
              decoration: BoxDecoration(
                color: const Color(0xFFEFF6FF), // light blue wall
                border: Border.all(color: const Color(0xFFBFDBFE), width: 2),
                borderRadius: const BorderRadius.only(
                  bottomLeft: Radius.circular(8),
                  bottomRight: Radius.circular(8),
                ),
              ),
            ),
          ),
          // Door
          Positioned(
            bottom: 8,
            child: Container(
              width: 20,
              height: 30,
              decoration: const BoxDecoration(
                color: Color(0xFF3B82F6), // blue door
                borderRadius: BorderRadius.only(
                  topLeft: Radius.circular(4),
                  topRight: Radius.circular(4),
                ),
              ),
            ),
          ),
          // Awning / Roof
          Positioned(
            bottom: 45,
            child: Container(
              width: 86,
              height: 25,
              decoration: BoxDecoration(
                color: const Color(0xFF2563EB), // dark blue awning
                borderRadius: BorderRadius.circular(8),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.08),
                    blurRadius: 4,
                    offset: const Offset(0, 2),
                  ),
                ],
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceEvenly,
                children: List.generate(
                  4,
                  (index) => Container(
                    width: 14,
                    height: 25,
                    decoration: BoxDecoration(
                      color:
                          index % 2 == 0
                              ? const Color(0xFF2563EB)
                              : const Color(0xFF3B82F6),
                      borderRadius: const BorderRadius.vertical(
                        bottom: Radius.circular(6),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
          // Plant / Pot next to store
          Positioned(
            bottom: 8,
            left: 12,
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Container(
                  width: 6,
                  height: 8,
                  decoration: const BoxDecoration(
                    color: Colors.brown,
                    borderRadius: BorderRadius.vertical(
                      top: Radius.circular(2),
                    ),
                  ),
                ),
                const SizedBox(width: 1),
                Container(
                  width: 8,
                  height: 14,
                  decoration: const BoxDecoration(
                    color: Colors.green,
                    shape: BoxShape.circle,
                  ),
                ),
              ],
            ),
          ),
          // Floating Blue plus (+) badge
          Positioned(
            right: 12,
            top: 25,
            child: Container(
              padding: const EdgeInsets.all(4),
              decoration: const BoxDecoration(
                color: Color(0xFF2563EB),
                shape: BoxShape.circle,
              ),
              child: const Icon(Icons.add, size: 16, color: Colors.white),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStepperIndicator() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        _buildStepCircle(1, 'Business', _currentStep >= 0),
        _buildStepDottedLine(_currentStep >= 1),
        _buildStepCircle(2, 'Contact', _currentStep >= 1),
        _buildStepDottedLine(_currentStep >= 2),
        _buildStepCircle(3, 'Account', _currentStep >= 2),
      ],
    );
  }

  Widget _buildStepCircle(int stepNum, String label, bool isActive) {
    bool isCurrent = (_currentStep + 1) == stepNum;
    bool isCompleted = (_currentStep + 1) > stepNum;
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color:
                isCurrent || isCompleted
                    ? const Color(0xFF2563EB)
                    : Colors.white,
            border: Border.all(
              color:
                  isCurrent || isCompleted
                      ? const Color(0xFF2563EB)
                      : (isActive
                          ? const Color(0xFF2563EB).withValues(alpha: 0.5)
                          : const Color(0xFFE2E8F0)),
              width: 2,
            ),
          ),
          child: Center(
            child:
                isCompleted
                    ? const Icon(Icons.check, color: Colors.white, size: 16)
                    : Text(
                      '$stepNum',
                      style: TextStyle(
                        color:
                            isCurrent
                                ? Colors.white
                                : (isActive
                                    ? const Color(0xFF2563EB)
                                    : const Color(0xFF94A3B8)),
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                      ),
                    ),
          ),
        ),
        const SizedBox(height: 6),
        Text(
          label,
          style: TextStyle(
            color:
                isCurrent || isCompleted
                    ? const Color(0xFF2563EB)
                    : const Color(0xFF94A3B8),
            fontSize: 11,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }

  Widget _buildStepDottedLine(bool isActive) {
    return Container(
      width: 40,
      margin: const EdgeInsets.only(bottom: 18, left: 6, right: 6),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceEvenly,
        children: List.generate(
          5,
          (index) => Container(
            width: 4,
            height: 4,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color:
                  isActive ? const Color(0xFF2563EB) : const Color(0xFFE2E8F0),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildActiveStepHeader() {
    IconData headerIcon;
    String title;
    String subtitle;

    if (_currentStep == 0) {
      headerIcon = Icons.storefront_rounded;
      title = "Business Details";
      subtitle = "Tell us about your business";
    } else if (_currentStep == 1) {
      headerIcon = Icons.contact_mail_outlined;
      title = "Contact Info";
      subtitle = "How can we reach you?";
    } else {
      headerIcon = Icons.lock_person_outlined;
      title = "Account Details";
      subtitle = "Create your secure credentials";
    }

    return Row(
      children: [
        Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: const Color(0xFFEFF6FF),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Icon(headerIcon, color: const Color(0xFF2563EB), size: 24),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: const TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF0F172A),
                ),
              ),
              const SizedBox(height: 2),
              Text(
                subtitle,
                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildEncryptedBanner() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          const Icon(
            Icons.verified_user_outlined,
            color: Color(0xFF2563EB),
            size: 20,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: RichText(
              text: const TextSpan(
                style: TextStyle(
                  color: Color(0xFF64748B),
                  fontSize: 12,
                  fontWeight: FontWeight.w500,
                ),
                children: [
                  TextSpan(text: 'Your information is '),
                  TextSpan(
                    text: 'encrypted',
                    style: TextStyle(
                      color: Color(0xFF2563EB),
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  TextSpan(text: ' and '),
                  TextSpan(
                    text: 'secure',
                    style: TextStyle(
                      color: Color(0xFF2563EB),
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  TextSpan(text: '.'),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStep1Business() {
    final l10n = AppLocalizations.of(context)!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        _buildInputLabel(l10n.businessNameLabel),
        _buildTextField(
          controller: _businessNameController,
          hint: l10n.businessNameHint,
          icon: Icons.storefront_outlined,
        ),
        const SizedBox(height: 16),
        _buildInputLabel(l10n.businessCategoryLabel),
        _buildDropdown(),
        const SizedBox(height: 6),
        const Text(
          'Choose the category that best describes your business.',
          style: TextStyle(
            fontSize: 11,
            color: Color(0xFF64748B),
            fontWeight: FontWeight.w500,
          ),
        ),
      ],
    );
  }

  Widget _buildStep2Contact() {
    final l10n = AppLocalizations.of(context)!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        _buildInputLabel(l10n.phoneNumberLabel),
        _buildTextField(
          controller: _phoneController,
          hint: '712 345 678',
          prefixText: '🇹🇿 +255  ',
          keyboardType: TextInputType.phone,
        ),
        const SizedBox(height: 16),
        _buildInputLabel(l10n.businessLocationLabel),
        _buildTextField(
          controller: _locationController,
          hint: l10n.businessLocationHint,
          icon: Icons.location_on_outlined,
        ),
      ],
    );
  }

  Widget _buildStep3AccountCombined() {
    final l10n = AppLocalizations.of(context)!;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        _buildInputLabel(l10n.fullNameLabel),
        _buildTextField(
          controller: _fullNameController,
          hint: l10n.fullNameHint,
          icon: Icons.person_outline,
        ),
        const SizedBox(height: 16),
        _buildInputLabel(l10n.emailAddressLabel),
        _buildTextField(
          controller: _emailController,
          hint: l10n.emailAddressHint,
          icon: Icons.email_outlined,
          keyboardType: TextInputType.emailAddress,
        ),
        const SizedBox(height: 16),
        _buildInputLabel(l10n.passwordLabel),
        _buildTextField(
          controller: _passwordController,
          hint: '••••••••',
          icon: Icons.lock_outline,
          obscureText: true,
        ),
        const SizedBox(height: 16),
        _buildInputLabel(l10n.confirmPasswordLabel),
        _buildTextField(
          controller: _confirmPasswordController,
          hint: '••••••••',
          icon: Icons.shield_outlined,
          obscureText: true,
        ),
      ],
    );
  }

  Widget _buildInputLabel(String label) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Text(
        label,
        style: const TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: Color(0xFF0F172A),
        ),
      ),
    );
  }

  Widget _buildTextField({
    required TextEditingController controller,
    required String hint,
    IconData? icon,
    String? prefixText,
    bool obscureText = false,
    TextInputType keyboardType = TextInputType.text,
  }) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: TextField(
        controller: controller,
        obscureText: obscureText,
        keyboardType: keyboardType,
        style: const TextStyle(fontSize: 14, color: Color(0xFF0F172A)),
        decoration: InputDecoration(
          hintText: hint,
          hintStyle: const TextStyle(color: Color(0xFF94A3B8)),
          prefixIcon:
              icon != null
                  ? Icon(icon, color: const Color(0xFF94A3B8), size: 20)
                  : (prefixText != null
                      ? Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 14,
                        ),
                        child: Text(
                          prefixText,
                          style: const TextStyle(
                            fontSize: 14,
                            color: Color(0xFF64748B),
                          ),
                        ),
                      )
                      : null),
          border: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(
            horizontal: 16,
            vertical: 14,
          ),
        ),
      ),
    );
  }

  Widget _buildDropdown() {
    final l10n = AppLocalizations.of(context)!;
    String selectedName = 'Search category';
    if (_selectedCategoryId != null) {
      final selectedCat = _apiCategories.firstWhere(
        (cat) => cat['id'].toString() == _selectedCategoryId,
        orElse: () => {'name': 'Search category'},
      );
      selectedName = selectedCat['name'].toString();
    }

    return GestureDetector(
      onTap: () {
        if (!_isLoadingCategories) {
          _showCategoryBottomSheet();
        }
      },
      child: Container(
        width: double.infinity,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                const Icon(Icons.search, color: Color(0xFF94A3B8), size: 20),
                const SizedBox(width: 16),
                Text(
                  _isLoadingCategories ? l10n.loadingCategories : selectedName,
                  style: TextStyle(
                    color:
                        _isLoadingCategories || _selectedCategoryId == null
                            ? const Color(0xFF94A3B8)
                            : const Color(0xFF0F172A),
                    fontSize: 14,
                  ),
                ),
              ],
            ),
            const Icon(Icons.keyboard_arrow_down, color: Color(0xFF94A3B8)),
          ],
        ),
      ),
    );
  }

  void _showCategoryBottomSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            final l10n = AppLocalizations.of(context)!;
            return Container(
              height: MediaQuery.of(context).size.height * 0.85,
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.only(
                  topLeft: Radius.circular(24),
                  topRight: Radius.circular(24),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SizedBox(height: 12),
                  Center(
                    child: Container(
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: const Color(0xFFE2E8F0),
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                  ),
                  const SizedBox(height: 24),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 24),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          l10n.selectBusinessCategoryTitle,
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                            color: Color(0xFF0F172A),
                          ),
                        ),
                        const SizedBox(height: 6),
                        Text(
                          l10n.selectBusinessCategorySubtitle,
                          style: const TextStyle(
                            fontSize: 13,
                            color: Color(0xFF64748B),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),
                  Expanded(
                    child: ListView.separated(
                      padding: EdgeInsets.only(
                        left: 24,
                        right: 24,
                        top: 8,
                        bottom: 8 + MediaQuery.of(context).padding.bottom,
                      ),
                      itemCount: _apiCategories.length,
                      separatorBuilder:
                          (context, index) => const SizedBox(height: 12),
                      itemBuilder: (context, index) {
                        final category = _apiCategories[index];
                        final isSelected =
                            _selectedCategoryId == category['id'].toString();

                        return GestureDetector(
                          onTap: () {
                            setState(() {
                              _selectedCategoryId = category['id'].toString();
                            });
                            Navigator.pop(context);
                          },
                          child: Container(
                            padding: const EdgeInsets.all(16),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(
                                color:
                                    isSelected
                                        ? const Color(0xFF2563EB)
                                        : const Color(0xFFE2E8F0),
                                width: isSelected ? 1.5 : 1,
                              ),
                              boxShadow:
                                  isSelected
                                      ? [
                                        BoxShadow(
                                          color: const Color(
                                            0xFF2563EB,
                                          ).withValues(alpha: 0.05),
                                          blurRadius: 10,
                                          offset: const Offset(0, 4),
                                        ),
                                      ]
                                      : [],
                            ),
                            child: Row(
                              children: [
                                Container(
                                  width: 40,
                                  height: 40,
                                  decoration: BoxDecoration(
                                    color:
                                        isSelected
                                            ? const Color(0xFFEFF6FF)
                                            : const Color(0xFFF8FAFC),
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: Icon(
                                    Icons.category_outlined,
                                    color:
                                        isSelected
                                            ? const Color(0xFF2563EB)
                                            : const Color(0xFF64748B),
                                    size: 20,
                                  ),
                                ),
                                const SizedBox(width: 16),
                                Expanded(
                                  child: Text(
                                    category['name'].toString(),
                                    style: TextStyle(
                                      fontSize: 15,
                                      fontWeight:
                                          isSelected
                                              ? FontWeight.bold
                                              : FontWeight.w600,
                                      color:
                                          isSelected
                                              ? const Color(0xFF2563EB)
                                              : const Color(0xFF0F172A),
                                    ),
                                  ),
                                ),
                                if (isSelected)
                                  const Icon(
                                    Icons.check_circle,
                                    color: Color(0xFF2563EB),
                                    size: 22,
                                  )
                                else
                                  const Icon(
                                    Icons.chevron_right,
                                    color: Color(0xFF94A3B8),
                                    size: 20,
                                  ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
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
    bool isSelected = _selectedType == value;
    return GestureDetector(
      onTap: () {
        setState(() {
          _selectedType = value;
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
                  isSelected ? const Color(0xFFEFF6FF) : const Color(0xFFF8FAFC),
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
}
