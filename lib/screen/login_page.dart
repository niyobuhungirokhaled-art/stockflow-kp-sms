import 'package:flutter/material.dart';
import 'package:flutter/gestures.dart';
import 'package:url_launcher/url_launcher.dart';
import '../main.dart'; // For AppColors and potentially DashboardPreview
import 'register_page.dart';
import 'dashboard_page.dart';
import '../superadmin/home.dart';
import 'forgot_password_page.dart';

import '../services/apiservice.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../models/business_owner.dart';
import '../models/branch.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({super.key});

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _obscurePassword = true;
  bool _rememberMe = false;

  bool _isLoading = false;

  late TapGestureRecognizer _termsRecognizer;
  late TapGestureRecognizer _privacyRecognizer;

  @override
  void initState() {
    super.initState();
    _termsRecognizer =
        TapGestureRecognizer()
          ..onTap = () async {
            final url = Uri.parse('https://stockflow.world/terms');
            if (await canLaunchUrl(url)) {
              await launchUrl(url);
            } else {
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Could not open Terms of Service'),
                  ),
                );
              }
            }
          };

    _privacyRecognizer =
        TapGestureRecognizer()
          ..onTap = () async {
            final url = Uri.parse('https://stockflow.world/privacy');
            if (await canLaunchUrl(url)) {
              await launchUrl(url);
            } else {
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Could not open Privacy Policy'),
                  ),
                );
              }
            }
          };
  }

  @override
  void dispose() {
    _termsRecognizer.dispose();
    _privacyRecognizer.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _login() async {
    if (_isLoading) return;
    if (_emailController.text.trim().isEmpty ||
        _passwordController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter your email and password')),
      );
      return;
    }

    setState(() => _isLoading = true);

    try {
      final result = await ApiService.login(
        email: _emailController.text.trim(),
        password: _passwordController.text,
      );

      if (!mounted) return;

      if (!result.isSuccess) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result.message ?? 'Login failed')),
        );
        return;
      }

      final ownerData = result.data?['owner'];

      if (ownerData is! BusinessOwner) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Login error: Invalid response from server.'),
          ),
        );
        return;
      }

      await DatabaseHelper().saveOwner(ownerData);

      if (ownerData.role == 'super_admin') {
        if (!mounted) return;
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => const SuperAdminHome()),
          (route) => false,
        );
        return;
      }

      try {
        dynamic rawBranches = result.data?['branches'];

        if (rawBranches == null ||
            (rawBranches is List && rawBranches.isEmpty)) {
          debugPrint('Branches not in login response, fetching via API...');
          final Map<String, dynamic> branchesResponse =
              await ApiService.fetchBranches();
          rawBranches =
              branchesResponse['data'] ?? branchesResponse['branches'];
        }

        if (rawBranches is List) {
          for (final item in rawBranches) {
            if (item is Map<String, dynamic>) {
              final branch = Branch.fromApiResponse(item);
              await DatabaseHelper().saveBranch(branch);
            } else if (item is Map) {
              final branchMap = Map<String, dynamic>.from(item);
              final branch = Branch.fromApiResponse(branchMap);
              await DatabaseHelper().saveBranch(branch);
            }
          }
          debugPrint(
            'Successfully saved ${rawBranches.length} branches to SQLite.',
          );
        } else {
          debugPrint(
            'Branches response does not contain a valid list: $rawBranches',
          );
        }
      } catch (e, stackTrace) {
        debugPrint('Failed to fetch/save branches during login: $e');
        debugPrintStack(stackTrace: stackTrace);
      }

      if (!mounted) return;

      // Show pulling / syncing animation dialog and wait for it to complete
      await showDialog(
        context: context,
        barrierDismissible: false,
        builder:
            (context) => const Dialog(
              backgroundColor: Colors.transparent,
              elevation: 0,
              child: SyncingOverlay(),
            ),
      );

      if (!mounted) return;

      final Widget destination = const DashboardPage();

      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (context) => destination),
        (route) => false,
      );
    } catch (e, stackTrace) {
      debugPrint('Login error: $e');
      debugPrintStack(stackTrace: stackTrace);

      if (!mounted) return;

      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text('Error: $e')));
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      body: LayoutBuilder(
        builder: (context, constraints) {
          if (constraints.maxWidth > 800) {
            // Desktop/Tablet split view
            return Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Expanded(flex: 1, child: _buildLeftPanel()),
                Expanded(
                  flex: 1,
                  child: Center(
                    child: SingleChildScrollView(
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 450),
                        child: _buildRightPanel(),
                      ),
                    ),
                  ),
                ),
              ],
            );
          } else {
            // Mobile view
            return Center(
              child: SingleChildScrollView(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 450),
                  child: _buildRightPanel(),
                ),
              ),
            );
          }
        },
      ),
    );
  }

  Widget _buildLeftPanel() {
    return Container(
      color: const Color(0xFF0D1B42), // Dark blue from the design
      child: Column(
        children: [
          const SizedBox(height: 60),
          // Logo & Branding
          const StockFlowLogo(size: 80),
          const SizedBox(height: 16),
          RichText(
            textAlign: TextAlign.center,
            text: const TextSpan(
              children: [
                TextSpan(
                  text: 'STOCKFLOW ',
                  style: TextStyle(
                    color: Colors.white,
                    fontSize: 28,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                TextSpan(
                  text: 'KP',
                  style: TextStyle(
                    color: Color(0xFFFF6B22),
                    fontSize: 28,
                    fontWeight: FontWeight.w900,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Text(
            AppLocalizations.of(context)!.manageYourBusinessSmarterFasterBetter,
            textAlign: TextAlign.center,
            style: TextStyle(
              color: Color(0xFFA5B4FC),
              fontSize: 16,
              height: 1.5,
            ),
          ),
          const SizedBox(height: 40),

          // Use the DashboardPreview we already have!
          const Expanded(
            child: Padding(
              padding: EdgeInsets.symmetric(horizontal: 40),
              child: DashboardPreview(),
            ),
          ),

          const SizedBox(height: 40),

          // Features List
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 40),
            child: Column(
              children: [
                _buildFeatureItem(
                  Icons.bar_chart_rounded,
                  const Color(0xFFE0E7FF),
                  const Color(0xFF4F46E5),
                  AppLocalizations.of(context)!.realTimeInsightsTitle,
                  AppLocalizations.of(context)!.realTimeInsightsDesc,
                ),
                const SizedBox(height: 24),
                _buildFeatureItem(
                  Icons.inventory_2_outlined,
                  const Color(0xFFDCFCE7),
                  const Color(0xFF16A34A),
                  AppLocalizations.of(context)!.inventoryManagementTitle,
                  AppLocalizations.of(context)!.inventoryManagementDesc,
                ),
                const SizedBox(height: 24),
                _buildFeatureItem(
                  Icons.shield_outlined,
                  const Color(0xFFFFEDD5),
                  const Color(0xFFEA580C),
                  AppLocalizations.of(context)!.secureReliableTitle,
                  AppLocalizations.of(context)!.secureReliableDesc,
                ),
              ],
            ),
          ),
          const SizedBox(height: 60),
        ],
      ),
    );
  }

  Widget _buildFeatureItem(
    IconData icon,
    Color bgColor,
    Color iconColor,
    String title,
    String subtitle,
  ) {
    return Row(
      children: [
        Container(
          width: 48,
          height: 48,
          decoration: BoxDecoration(
            color: bgColor,
            borderRadius: BorderRadius.circular(12),
          ),
          child: Icon(icon, color: iconColor, size: 24),
        ),
        const SizedBox(width: 16),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: const TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 15,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                subtitle,
                style: const TextStyle(color: Color(0xFFA5B4FC), fontSize: 13),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildRightPanel() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 24),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          // Language selector
          Align(
            alignment: Alignment.center,
            child: Container(
              height: 44,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              decoration: BoxDecoration(
                border: Border.all(color: const Color(0xFFE2E8F0)),
                borderRadius: BorderRadius.circular(22),
                color: Colors.white,
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    Icons.language,
                    size: 18,
                    color: Color(0xFF0F172A),
                  ),
                  const SizedBox(width: 6),
                  Text(
                    AppLocalizations.of(context)!.languageEnglish,
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF0F172A),
                    ),
                  ),
                  const SizedBox(width: 4),
                  const Icon(
                    Icons.keyboard_arrow_down,
                    size: 18,
                    color: Color(0xFF0F172A),
                  ),
                ],
              ),
            ),
          ),

          const SizedBox(height: 40),

          Text(
            AppLocalizations.of(context)!.welcomeBack,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 32,
              fontWeight: FontWeight.w900,
              color: Color(0xFF0F172A),
              letterSpacing: -0.5,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            AppLocalizations.of(context)!.signInToContinue,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 16, color: Color(0xFF64748B)),
          ),

          const SizedBox(height: 32),

          Text(
            AppLocalizations.of(context)!.emailAddressLabel,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.bold,
              color: Color(0xFF0F172A),
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            height: 56,
            child: TextField(
              controller: _emailController,
              decoration: InputDecoration(
                filled: true,
                fillColor: const Color(0xFFF8FAFC),
                hintText: AppLocalizations.of(context)!.enterEmailHint,
                hintStyle: const TextStyle(
                  color: Color(0xFF94A3B8),
                  fontSize: 14,
                ),
                prefixIcon: const Icon(
                  Icons.mail_outline,
                  color: Color(0xFF94A3B8),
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
                  borderSide: const BorderSide(
                    color: Color(0xFF2563EB),
                    width: 1.5,
                  ),
                ),
                contentPadding: const EdgeInsets.symmetric(vertical: 0),
              ),
              keyboardType: TextInputType.emailAddress,
              style: const TextStyle(fontSize: 15, color: Color(0xFF0F172A)),
            ),
          ),

          const SizedBox(height: 20),

          Text(
            AppLocalizations.of(context)!.passwordLabel,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.bold,
              color: Color(0xFF0F172A),
            ),
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            height: 56,
            child: TextField(
              controller: _passwordController,
              obscureText: _obscurePassword,
              decoration: InputDecoration(
                filled: true,
                fillColor: const Color(0xFFF8FAFC),
                hintText: AppLocalizations.of(context)!.enterPasswordHint,
                hintStyle: const TextStyle(
                  color: Color(0xFF94A3B8),
                  fontSize: 14,
                ),
                prefixIcon: const Icon(
                  Icons.lock_outline,
                  color: Color(0xFF94A3B8),
                ),
                suffixIcon: IconButton(
                  icon: Icon(
                    _obscurePassword
                        ? Icons.visibility_off_outlined
                        : Icons.visibility_outlined,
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
                  borderSide: const BorderSide(
                    color: Color(0xFF2563EB),
                    width: 1.5,
                  ),
                ),
                contentPadding: const EdgeInsets.symmetric(vertical: 0),
              ),
              style: const TextStyle(fontSize: 15, color: Color(0xFF0F172A)),
            ),
          ),

          const SizedBox(height: 16),

          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  SizedBox(
                    height: 24,
                    width: 24,
                    child: Checkbox(
                      value: _rememberMe,
                      onChanged: (val) {
                        setState(() => _rememberMe = val!);
                      },
                      activeColor: const Color(0xFF2563EB),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(6),
                      ),
                      side: const BorderSide(
                        color: Color(0xFFCBD5E1),
                        width: 1.5,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    AppLocalizations.of(context)!.rememberMe,
                    style: const TextStyle(
                      fontSize: 14,
                      color: Color(0xFF64748B),
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
              TextButton(
                onPressed: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const ForgotPasswordPage(),
                    ),
                  );
                },
                style: TextButton.styleFrom(
                  padding: EdgeInsets.zero,
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                child: Text(
                  AppLocalizations.of(context)!.forgotPassword,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF2563EB),
                  ),
                ),
              ),
            ],
          ),

          const SizedBox(height: 32),

          SizedBox(
            width: double.infinity,
            height: 58,
            child: ElevatedButton(
              onPressed: _login,
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF2563EB),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(16),
                ),
                elevation: 4,
                shadowColor: const Color(0xFF2563EB).withValues(alpha: 0.3),
              ),
              child:
                  _isLoading
                      ? const Center(
                        child: CircularProgressIndicator(color: Colors.white),
                      )
                      : const Text(
                        'Sign in',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
                      ),
            ),
          ),

          const SizedBox(height: 28),

          Center(
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  AppLocalizations.of(context)!.dontHaveAccount,
                  style: const TextStyle(
                    color: Color(0xFF64748B),
                    fontSize: 14,
                  ),
                ),
                const SizedBox(width: 6),
                GestureDetector(
                  onTap: () {
                    Navigator.pushReplacement(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const RegisterPage(),
                      ),
                    );
                  },
                  child: Text(
                    AppLocalizations.of(context)!.registerNow,
                    style: const TextStyle(
                      color: Color(0xFF2563EB),
                      fontSize: 14,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 48),

          // Legal Text as simple text at the bottom
          Center(
            child: RichText(
              textAlign: TextAlign.center,
              text: TextSpan(
                style: const TextStyle(
                  color: Color(0xFF94A3B8),
                  fontSize: 12,
                  height: 1.5,
                ),
                children: [
                  TextSpan(
                    text:
                        '${AppLocalizations.of(context)!.bySigningInYouAgreeToOur}\n',
                  ),
                  TextSpan(
                    text: AppLocalizations.of(context)!.termsOfService,
                    style: const TextStyle(
                      color: Color(
                        0xFF2563EB,
                      ), // Changed to blue to look clickable
                      fontWeight: FontWeight.bold,
                      decoration: TextDecoration.underline,
                    ),
                    recognizer: _termsRecognizer,
                  ),
                  TextSpan(text: ' ${AppLocalizations.of(context)!.andText} '),
                  TextSpan(
                    text: AppLocalizations.of(context)!.privacyPolicy,
                    style: const TextStyle(
                      color: Color(
                        0xFF2563EB,
                      ), // Changed to blue to look clickable
                      fontWeight: FontWeight.bold,
                      decoration: TextDecoration.underline,
                    ),
                    recognizer: _privacyRecognizer,
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class CustomPullingAnimation extends StatefulWidget {
  const CustomPullingAnimation({super.key});

  @override
  State<CustomPullingAnimation> createState() => _CustomPullingAnimationState();
}

class _CustomPullingAnimationState extends State<CustomPullingAnimation>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 2),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
      alignment: Alignment.center,
      children: [
        // Soft animated background
        Container(
          width: 80,
          height: 80,
          decoration: BoxDecoration(
            color: const Color(0xFF3B82F6).withValues(alpha: 0.1),
            shape: BoxShape.circle,
          ),
        ),
        // Smooth Circular Progress
        const SizedBox(
          width: 80,
          height: 80,
          child: CircularProgressIndicator(
            valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF2563EB)),
            strokeWidth: 3,
            backgroundColor: Color(0xFFE2E8F0),
          ),
        ),
        // Center Icon
        Container(
          width: 48,
          height: 48,
          decoration: const BoxDecoration(
            color: Colors.white,
            shape: BoxShape.circle,
            boxShadow: [
              BoxShadow(
                color: Color(0x1A000000),
                blurRadius: 8,
                offset: Offset(0, 2),
              ),
            ],
          ),
          child: const Center(
            child: Icon(
              Icons.cloud_sync_outlined,
              size: 24,
              color: Color(0xFF2563EB),
            ),
          ),
        ),
      ],
    );
  }
}

class SyncingOverlay extends StatefulWidget {
  const SyncingOverlay({super.key});

  @override
  State<SyncingOverlay> createState() => _SyncingOverlayState();
}

class _SyncingOverlayState extends State<SyncingOverlay> {
  String _statusText = 'Inapakua Mauzo Yako...';
  bool _isError = false;

  @override
  void initState() {
    super.initState();
    _startSyncing();
  }

  Future<void> _startSyncing() async {
    if (mounted) {
      setState(() {
        _statusText = 'Fetching business data...';
      });
    }

    try {
      // Run API requests in parallel for faster login
      final results = await Future.wait([
        ProductApiService.fetchSalesFromBackend(),
        ProductApiService.fetchServiceCategoriesFromBackend(),
        ProductApiService.fetchServicesFromBackend(),
        ProductApiService.fetchServiceRequestsFromBackend(),
        ProductApiService.fetchServiceRecordsFromBackend(),
      ]);

      if (mounted) {
        setState(() {
          _statusText = 'Saving data to device...';
        });
      }

      // 1. Sales
      final dynamic apiResult = results[0];
      if (apiResult.isSuccess == true && apiResult.data != null) {
        final dynamic salesData = apiResult.data['data'];
        List<dynamic> salesList = [];
        if (salesData is List) {
          salesList = salesData;
        } else if (salesData is Map && salesData['data'] is List) {
          salesList = salesData['data'];
        }
        await DatabaseHelper().saveSales(salesList);
      }

      // 2. Categories
      final dynamic serviceCatResult = results[1];
      if (serviceCatResult.isSuccess == true && serviceCatResult.data != null) {
        await DatabaseHelper().syncServiceCategoriesFromBackend(
          serviceCatResult.data as List<dynamic>,
        );
      }

      // 3. Services
      final dynamic servicesResult = results[2];
      if (servicesResult.isSuccess == true && servicesResult.data != null) {
        await DatabaseHelper().syncServicesFromBackend(
          servicesResult.data as List<dynamic>,
        );
      }

      // 4. Requests
      final dynamic requestsResult = results[3];
      if (requestsResult.isSuccess == true && requestsResult.data != null) {
        await DatabaseHelper().syncServiceRequestsFromBackend(
          requestsResult.data as List<dynamic>,
        );
      }

      // 5. Records
      final dynamic recordsResult = results[4];
      if (recordsResult.isSuccess == true && recordsResult.data != null) {
        await DatabaseHelper().syncServiceRecordsFromBackend(
          recordsResult.data as List<dynamic>,
        );
      }
    } catch (e) {
      debugPrint('Syncing error: $e');
      if (mounted) {
        setState(() {
          _isError = true;
          _statusText = 'An error occurred during sync.';
        });
      }
    }

    // Wait a short moment to let animation finish smoothly
    await Future.delayed(const Duration(milliseconds: 600));

    if (mounted) {
      if (Navigator.canPop(context)) {
        Navigator.pop(context); // Close the dialog
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 32, vertical: 32),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.08),
            blurRadius: 20,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (_isError)
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.red.withValues(alpha: 0.1),
                shape: BoxShape.circle,
              ),
              child: const Icon(
                Icons.error_outline,
                color: Colors.red,
                size: 40,
              ),
            )
          else
            const CustomPullingAnimation(),
          const SizedBox(height: 24),
          Text(
            _isError ? 'Sync Failed' : 'Syncing Data...',
            style: TextStyle(
              fontWeight: FontWeight.w800,
              fontSize: 18,
              color: _isError ? Colors.red : const Color(0xFF0F172A),
              letterSpacing: -0.5,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            _statusText,
            style: const TextStyle(
              fontSize: 14,
              color: Color(0xFF64748B),
              fontWeight: FontWeight.w500,
            ),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}
