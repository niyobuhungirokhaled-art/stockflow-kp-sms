import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../utils/theme_helper.dart';
import '../main.dart';
import '../services/database_helper.dart';
import '../models/business_owner.dart';
import '../models/branch.dart';
import 'edit_business_profile.dart';
import 'users_and_roles_page.dart';
import 'branches_page.dart';
import 'subscription_page.dart';
import 'customers_page.dart';
import 'suppliers_page.dart';
import 'expenses_page.dart';
import 'services_page.dart';
import 'service_requests_page.dart';
import 'branch_tools_page.dart';
import 'invoice_settings_page.dart';
import 'payment_settings_page.dart';
import 'printer_settings_page.dart';
import 'verify_invoice_page.dart';
import 'external_orders_page.dart';
import '../services/order_notification_service.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'package:share_plus/share_plus.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:url_launcher/url_launcher.dart';
import 'storefront_qr_page.dart';
import '../services/apiservice.dart';
import 'ecommerce_chats_page.dart';

class MorePage extends StatefulWidget {
  final VoidCallback? onProfileUpdated;
  const MorePage({super.key, this.onProfileUpdated});

  @override
  State<MorePage> createState() => _MorePageState();
}

class _MorePageState extends State<MorePage> {
  BusinessOwner? _owner;
  Branch? _branch;

  @override
  void initState() {
    super.initState();
    _loadOwner();
  }

  Future<void> _loadOwner() async {
    final owner = await DatabaseHelper().getOwner();
    final prefs = await SharedPreferences.getInstance();
    final branchId = prefs.getInt('current_branch_id');
    final branchName = prefs.getString('current_branch_name');
    Branch? branch;
    if (branchId != null && branchName != null) {
      branch =
          await DatabaseHelper().getBranchById(branchId) ??
          Branch(
            id: branchId,
            businessId: owner?.businessId ?? 0,
            name: branchName,
            isMain: false,
            address: '',
            phone: '',
          );
    } else {
      branch = await DatabaseHelper().getBranch();
    }
    if (mounted) {
      setState(() {
        _owner = owner;
        _branch = branch;
      });
    }
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  void _showStorefrontDialog(BuildContext context) {
    if (_owner == null || _branch == null) return;

    final String storeUrl = '${ApiService.storefrontBaseUrl}/store/${_branch!.id}?b=${_branch!.id}';

    Navigator.push(
      context,
      MaterialPageRoute(
        builder:
            (context) => StorefrontQrPage(branch: _branch!, storeUrl: storeUrl),
      ),
    );
  }

  Future<void> _logout(BuildContext context) async {
    final l10n = AppLocalizations.of(context)!;
    bool? confirm = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            title: Text(l10n.logout),
            content: Text(l10n.logoutConfirmMsg),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: Text(l10n.cancel),
              ),
              TextButton(
                onPressed: () => Navigator.pop(context, true),
                child: Text(l10n.logout, style: TextStyle(color: Colors.red)),
              ),
            ],
          ),
    );

    if (confirm == true) {
      await DatabaseHelper().clearOwner();
      if (!context.mounted) return;
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (context) => const WelcomePage()),
        (route) => false,
      );
    }
  }

  Future<void> _requestAccountDeletion(BuildContext context) async {
    final l10n = AppLocalizations.of(context)!;
    bool? confirm = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            title: const Text('Delete Account'),
            content: const Text(
                'Are you sure you want to delete your account? This action will schedule your account and all associated business data for permanent deletion in 7 days. You will be logged out immediately.'),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: Text(l10n.cancel),
              ),
              TextButton(
                onPressed: () => Navigator.pop(context, true),
                child: const Text('Delete Account', style: TextStyle(color: Colors.red)),
              ),
            ],
          ),
    );

    if (confirm == true) {
      if (!context.mounted) return;
      
      showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => const Center(child: CircularProgressIndicator()),
      );

      final result = await ApiService.requestAccountDeletion();
      
      if (!context.mounted) return;
      Navigator.pop(context); // Hide loading dialog

      if (result.isSuccess) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Account scheduled for deletion. Logging out...')),
        );
        await DatabaseHelper().clearOwner();
        if (!context.mounted) return;
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (context) => const WelcomePage()),
          (route) => false,
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(result.message ?? 'Failed to delete account')),
        );
      }
    }
  }

  void _showThemeModal(BuildContext context) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return Padding(
          padding: const EdgeInsets.all(24.0),
          child: ValueListenableBuilder<ThemeMode>(
            valueListenable: themeNotifier,
            builder: (context, currentMode, _) {
              return Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'App Theme',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 16),
                  RadioListTile<ThemeMode>(
                    title: const Text('Light Mode'),
                    value: ThemeMode.light,
                    groupValue: currentMode,
                    onChanged: (mode) async {
                      if (mode != null) {
                        themeNotifier.value = mode;
                        final prefs = await SharedPreferences.getInstance();
                        await prefs.setString('app_theme_mode', 'light');
                      }
                      if (context.mounted) Navigator.pop(context);
                    },
                  ),
                  RadioListTile<ThemeMode>(
                    title: const Text('Dark Mode'),
                    value: ThemeMode.dark,
                    groupValue: currentMode,
                    onChanged: (mode) async {
                      if (mode != null) {
                        themeNotifier.value = mode;
                        final prefs = await SharedPreferences.getInstance();
                        await prefs.setString('app_theme_mode', 'dark');
                      }
                      if (context.mounted) Navigator.pop(context);
                    },
                  ),
                ],
              );
            },
          ),
        );
      },
    );
  }

  void _showChangePasswordModal(BuildContext context) {
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';
    final currentPasswordController = TextEditingController();
    final newPasswordController = TextEditingController();
    final confirmPasswordController = TextEditingController();

    bool obscureCurrent = true;
    bool obscureNew = true;
    bool obscureConfirm = true;
    bool isLoading = false;
    String? errorMsg;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(context).viewInsets.bottom,
              ),
              child: Container(
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: ThemeHelper.cardColor(context),
                  borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
                ),
                child: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFEEF2FF),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: const Icon(
                                  Icons.lock_reset,
                                  color: Color(0xFF6366F1),
                                  size: 24,
                                ),
                              ),
                              const SizedBox(width: 12),
                              Text(
                                isSwahili ? 'Badilisha Nenosiri' : 'Change Password',
                                style: TextStyle(
                                  fontSize: 18,
                                  fontWeight: FontWeight.bold,
                                  color: ThemeHelper.textColor(context),
                                ),
                              ),
                            ],
                          ),
                          IconButton(
                            icon: const Icon(Icons.close),
                            onPressed: () => Navigator.pop(context),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),
                      if (errorMsg != null) ...[
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFEF2F2),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: const Color(0xFFFCA5A5)),
                          ),
                          child: Text(
                            errorMsg!,
                            style: const TextStyle(
                              color: Color(0xFFDC2626),
                              fontSize: 13,
                            ),
                          ),
                        ),
                        const SizedBox(height: 16),
                      ],
                      // Current Password Field
                      Text(
                        isSwahili ? 'Nenosiri la Sasa' : 'Current Password',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: ThemeHelper.textColor(context),
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextField(
                        controller: currentPasswordController,
                        obscureText: obscureCurrent,
                        decoration: InputDecoration(
                          hintText: isSwahili ? 'Weka nenosiri la sasa' : 'Enter current password',
                          prefixIcon: const Icon(Icons.lock_outline, size: 20),
                          suffixIcon: IconButton(
                            icon: Icon(
                              obscureCurrent ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                              size: 20,
                            ),
                            onPressed: () => setModalState(() => obscureCurrent = !obscureCurrent),
                          ),
                          filled: true,
                          fillColor: ThemeHelper.bgColor(context),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      // New Password Field
                      Text(
                        isSwahili ? 'Nenosiri Jipya' : 'New Password',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: ThemeHelper.textColor(context),
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextField(
                        controller: newPasswordController,
                        obscureText: obscureNew,
                        decoration: InputDecoration(
                          hintText: isSwahili ? 'Kamwe lisipungue herufi 6' : 'At least 6 characters',
                          prefixIcon: const Icon(Icons.lock_clock_outlined, size: 20),
                          suffixIcon: IconButton(
                            icon: Icon(
                              obscureNew ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                              size: 20,
                            ),
                            onPressed: () => setModalState(() => obscureNew = !obscureNew),
                          ),
                          filled: true,
                          fillColor: ThemeHelper.bgColor(context),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      // Confirm New Password Field
                      Text(
                        isSwahili ? 'Thibitisha Nenosiri Jipya' : 'Confirm New Password',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: ThemeHelper.textColor(context),
                        ),
                      ),
                      const SizedBox(height: 6),
                      TextField(
                        controller: confirmPasswordController,
                        obscureText: obscureConfirm,
                        decoration: InputDecoration(
                          hintText: isSwahili ? 'Rudia nenosiri jipya' : 'Repeat new password',
                          prefixIcon: const Icon(Icons.check_circle_outline, size: 20),
                          suffixIcon: IconButton(
                            icon: Icon(
                              obscureConfirm ? Icons.visibility_off_outlined : Icons.visibility_outlined,
                              size: 20,
                            ),
                            onPressed: () => setModalState(() => obscureConfirm = !obscureConfirm),
                          ),
                          filled: true,
                          fillColor: ThemeHelper.bgColor(context),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                            borderSide: BorderSide(color: ThemeHelper.dividerColor(context)),
                          ),
                        ),
                      ),
                      const SizedBox(height: 24),
                      SizedBox(
                        width: double.infinity,
                        height: 50,
                        child: ElevatedButton(
                          onPressed: isLoading
                              ? null
                              : () async {
                                  final currentPass = currentPasswordController.text.trim();
                                  final newPass = newPasswordController.text.trim();
                                  final confirmPass = confirmPasswordController.text.trim();

                                  if (currentPass.isEmpty) {
                                    setModalState(() {
                                      errorMsg = isSwahili
                                          ? 'Tafadhali ingiza nenosiri la sasa.'
                                          : 'Please enter your current password.';
                                    });
                                    return;
                                  }

                                  if (newPass.length < 6) {
                                    setModalState(() {
                                      errorMsg = isSwahili
                                          ? 'Nenosiri jipya linapaswa kuwa na angalau herufi 6.'
                                          : 'New password must be at least 6 characters.';
                                    });
                                    return;
                                  }

                                  if (newPass != confirmPass) {
                                    setModalState(() {
                                      errorMsg = isSwahili
                                          ? 'Nenosiri jipya na uthibitisho havifanani.'
                                          : 'New password and confirmation do not match.';
                                    });
                                    return;
                                  }

                                  setModalState(() {
                                    isLoading = true;
                                    errorMsg = null;
                                  });

                                  final result = await ApiService.changePassword(
                                    currentPassword: currentPass,
                                    newPassword: newPass,
                                    newPasswordConfirmation: confirmPass,
                                  );

                                  if (!context.mounted) return;

                                  if (result.isSuccess) {
                                    Navigator.pop(context);
                                    ScaffoldMessenger.of(context).showSnackBar(
                                      SnackBar(
                                        backgroundColor: const Color(0xFF16A34A),
                                        content: Text(
                                          isSwahili
                                              ? 'Nenosiri limebadilishwa kikamilifu.'
                                              : 'Password changed successfully.',
                                        ),
                                      ),
                                    );
                                  } else {
                                    setModalState(() {
                                      isLoading = false;
                                      errorMsg = result.message ??
                                          (isSwahili
                                              ? 'Imeshindwa kubadilisha nenosiri.'
                                              : 'Failed to change password.');
                                    });
                                  }
                                },
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2563EB),
                            shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12),
                            ),
                          ),
                          child: isLoading
                              ? const SizedBox(
                                  width: 20,
                                  height: 20,
                                  child: CircularProgressIndicator(
                                    color: Colors.white,
                                    strokeWidth: 2,
                                  ),
                                )
                              : Text(
                                  isSwahili ? 'Hifadhi Nenosiri' : 'Save Password',
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.bold,
                                    color: Colors.white,
                                  ),
                                ),
                        ),
                      ),
                      const SizedBox(height: 12),
                    ],
                  ),
                ),
              ),
            );
          },
        );
      },
    );
  }

  void _showSupportModal(BuildContext context) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return Container(
          padding: const EdgeInsets.only(
            left: 24,
            right: 24,
            top: 24,
            bottom: 48,
          ),
          decoration: BoxDecoration(
            color: ThemeHelper.cardColor(context),
            borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: const BoxDecoration(
                    color: Color(0xFFEFF6FF),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.headset_mic,
                    size: 40,
                    color: Color(0xFF2563EB),
                  ),
                ),
                const SizedBox(height: 16),
                const Text(
                  'How can we help you?',
                  style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 8),
                Text(
                  'Our support team is available 24/7 to assist you with any issues.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: ThemeHelper.textMuted(context)),
                ),
                const SizedBox(height: 24),
                _buildSupportOption(
                  Icons.email_outlined,
                  'Email Support',
                  'info@stockflowkp.online',
                ),
                const SizedBox(height: 12),
                _buildSupportOption(
                  Icons.phone_outlined,
                  'Call Us',
                  '0622080947',
                ),
                const SizedBox(height: 12),
                _buildSupportOption(
                  Icons.chat_outlined,
                  'WhatsApp',
                  '0622080947',
                ),
                const SizedBox(height: 24),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _buildSupportOption(IconData icon, String title, String subtitle) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ThemeHelper.bgColor(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Row(
        children: [
          Icon(icon, color: const Color(0xFF2563EB)),
          const SizedBox(width: 16),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  color: ThemeHelper.textColor(context),
                ),
              ),
              Text(
                subtitle,
                style: TextStyle(
                  color: ThemeHelper.textMuted(context),
                  fontSize: 12,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';

    final String displayName = _owner?.name ?? 'Loading...';
    final String displayInitials =
        _owner?.name != null && _owner!.name.isNotEmpty
            ? _owner!.name.substring(0, 1).toUpperCase()
            : '...';
    final String displayRole =
        _owner?.role == 'business_owner'
            ? 'Superadmin'
            : (_owner?.role ?? 'Unknown');

    return Column(
      children: [
        // App Bar for More
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              // Branch Dropdown in App Bar
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 6,
                ),
                decoration: BoxDecoration(
                  color: ThemeHelper.cardColor(context),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: ThemeHelper.dividerColor(context)),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.storefront,
                      size: 16,
                      color: Color(0xFF2563EB),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      _branch?.name ?? l10n.mainBranch,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.bold,
                        color: ThemeHelper.textColor(context),
                      ),
                    ),
                    const SizedBox(width: 4),
                    Icon(
                      Icons.keyboard_arrow_down,
                      size: 16,
                      color: ThemeHelper.textMuted(context),
                    ),
                  ],
                ),
              ),
              Row(
                children: [
                  Icon(
                    Icons.search,
                    color: ThemeHelper.textColor(context),
                    size: 24,
                  ),
                  const SizedBox(width: 16),
                  ValueListenableBuilder<int>(
                    valueListenable:
                        OrderNotificationService().unreadCountNotifier,
                    builder: (context, unreadCount, child) {
                      return IconButton(
                        icon: Stack(
                          clipBehavior: Clip.none,
                          children: [
                            Icon(
                              Icons.notifications_none_outlined,
                              color: ThemeHelper.textColor(context),
                              size: 24,
                            ),
                            if (unreadCount > 0)
                              Positioned(
                                right: -2,
                                top: -2,
                                child: Container(
                                  padding: const EdgeInsets.all(4),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFEF4444),
                                    shape: BoxShape.circle,
                                    border: Border.all(
                                      color: ThemeHelper.cardColor(context),
                                      width: 1.5,
                                    ),
                                  ),
                                  child: Text(
                                    '$unreadCount',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 8,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                ),
                              ),
                          ],
                        ),
                        onPressed: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => const ExternalOrdersPage(),
                            ),
                          );
                        },
                      );
                    },
                  ),
                ],
              ),
            ],
          ),
        ),

        Expanded(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const SizedBox(height: 10),
                // Profile Card
                InkWell(
                  onTap: () => _showBusinessProfile(context),
                  borderRadius: BorderRadius.circular(16),
                  child: Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: ThemeHelper.cardColor(context),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: ThemeHelper.dividerColor(context),
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          width: 60,
                          height: 60,
                          decoration: const BoxDecoration(
                            color: Color(0xFFDBEAFE),
                            shape: BoxShape.circle,
                          ),
                          child: Center(
                            child: Text(
                              displayInitials,
                              style: const TextStyle(
                                fontSize: 22,
                                fontWeight: FontWeight.w800,
                                color: Color(0xFF94A3B8),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                displayName,
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: ThemeHelper.textColor(context),
                                ),
                              ),
                              Text(
                                displayRole,
                                style: TextStyle(
                                  fontSize: 12,
                                  color: ThemeHelper.textMuted(context),
                                ),
                              ),
                              const SizedBox(height: 6),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 8,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  border: Border.all(
                                    color: ThemeHelper.dividerColor(context),
                                  ),
                                  borderRadius: BorderRadius.circular(100),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Icon(
                                      Icons.storefront,
                                      size: 12,
                                      color: ThemeHelper.textMuted(context),
                                    ),
                                    const SizedBox(width: 4),
                                    Text(
                                      _branch?.name ?? l10n.mainBranch,
                                      style: TextStyle(
                                        fontSize: 10,
                                        color: ThemeHelper.textColor(context),
                                      ),
                                    ),
                                    Icon(
                                      Icons.keyboard_arrow_down,
                                      size: 12,
                                      color: ThemeHelper.textMuted(context),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        const Icon(Icons.chevron_right, color: Color(0xFF94A3B8)),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),

                // Current Plan Card
                if (_hasPermission('manage_business')) ...[
                  Container(
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: ThemeHelper.cardColor(context),
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(
                        color: ThemeHelper.dividerColor(context),
                      ),
                    ),
                    child: Row(
                      children: [
                        Container(
                          width: 48,
                          height: 48,
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                              colors: [Color(0xFFC084FC), Color(0xFF9333EA)],
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                            ),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Center(
                            child: Icon(
                              Icons.workspace_premium,
                              color: Colors.white,
                              size: 28,
                            ),
                          ),
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                l10n.currentPlan,
                                style: TextStyle(
                                  fontSize: 10,
                                  color: ThemeHelper.textMuted(context),
                                ),
                              ),
                              Text(
                                l10n.premiumPlan,
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF7E22CE),
                                ),
                              ),
                              Text(
                                l10n.planActiveStatus,
                                style: TextStyle(
                                  fontSize: 10,
                                  color: ThemeHelper.textMuted(context),
                                ),
                              ),
                            ],
                          ),
                        ),
                        GestureDetector(
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const SubscriptionPage(),
                              ),
                            );
                          },
                          child: Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 8,
                            ),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF3E8FF),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(
                              l10n.viewPlan,
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF7E22CE),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),
                ],

                // Sections
                _buildMoreSectionTitle(l10n.businessManagement),
                _buildMoreMenuContainer(
                  (() {
                    final List<Widget> items = [
                      if (_hasPermission('manage_business'))
                        _buildMoreMenuItem(
                          context,
                          Icons.store_mall_directory_outlined,
                          const Color(0xFF2563EB),
                          const Color(0xFFEFF6FF),
                          l10n.businessProfile,
                          l10n.businessProfileDesc,
                          onTap: () => _showBusinessProfile(context),
                        ),
                      _buildMoreMenuItem(
                        context,
                        Icons.lock_outline,
                        const Color(0xFF6366F1),
                        const Color(0xFFEEF2FF),
                        isSwahili ? 'Badilisha Nenosiri' : 'Change Password',
                        isSwahili ? 'Badilisha password yako ya kuingia' : 'Update your account password',
                        onTap: () => _showChangePasswordModal(context),
                      ),
                      if (_hasPermission('manage_users'))
                        _buildMoreMenuItem(
                          context,
                          Icons.people_outline,
                          const Color(0xFF16A34A),
                          const Color(0xFFF0FDF4),
                          l10n.usersAndRoles,
                          l10n.usersAndRolesDesc,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const UsersAndRolesPage(),
                              ),
                            );
                          },
                        ),
                      if (_hasPermission('manage_sales'))
                        ValueListenableBuilder<int>(
                          valueListenable:
                              OrderNotificationService().unreadCountNotifier,
                          builder: (context, unreadCount, child) {
                            return _buildMoreMenuItem(
                              context,
                              Icons.shopping_bag_outlined,
                              const Color(0xFF10B981),
                              const Color(0xFFECFDF5),
                              l10n.externalOrders,
                              l10n.externalOrdersDesc,
                              badgeCount: unreadCount,
                              onTap: () {
                                Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                    builder:
                                        (context) => const ExternalOrdersPage(),
                                  ),
                                );
                              },
                            );
                          },
                        ),
                      if (_hasPermission('manage_customers'))
                        _buildMoreMenuItem(
                          context,
                          Icons.assignment_ind_outlined,
                          const Color(0xFFEA580C),
                          const Color(0xFFFFF7ED),
                          l10n.customers,
                          l10n.customersDesc,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const CustomersPage(),
                              ),
                            );
                          },
                        ),
                      if (_hasPermission('manage_customers'))
                        _buildMoreMenuItem(
                          context,
                          Icons.chat_bubble_outline,
                          const Color(0xFF6366F1),
                          const Color(0xFFEEF2FF),
                          "Customer Chats",
                          "View and reply to inquiries",
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const EcommerceChatsPage(),
                              ),
                            );
                          },
                        ),
                      if (_hasPermission('manage_suppliers'))
                        _buildMoreMenuItem(
                          context,
                          Icons.local_shipping_outlined,
                          const Color(0xFF0EA5E9),
                          const Color(0xFFE0F2FE),
                          l10n.suppliers,
                          l10n.suppliersDesc,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const SuppliersPage(),
                              ),
                            );
                          },
                        ),
                      if (_hasPermission('manage_expenses'))
                        _buildMoreMenuItem(
                          context,
                          Icons.payments_outlined,
                          const Color(0xFFEF4444),
                          const Color(0xFFFEF2F2),
                          l10n.expenses,
                          l10n.expensesDesc,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const ExpensesPage(),
                              ),
                            );
                          },
                        ),
                      if (_hasPermission('manage_branches'))
                        _buildMoreMenuItem(
                          context,
                          Icons.account_balance_outlined,
                          const Color(0xFF9333EA),
                          const Color(0xFFFAF5FF),
                          l10n.branches,
                          l10n.branchesDesc,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => const BranchesPage(),
                              ),
                            );
                          },
                        ),
                      if (_hasPermission('manage_sales'))
                        _buildMoreMenuItem(
                          context,
                          Icons.qr_code_scanner_outlined,
                          const Color(0xFF10B981),
                          const Color(0xFFECFDF5),
                          'Storefront QR Code',
                          'View and share your online store link',
                          onTap: () => _showStorefrontDialog(context),
                        ),
                    ];

                    if (_owner?.businessType != 'pos') {
                      if (_hasPermission('manage_services')) {
                        items.add(
                          _buildMoreMenuItem(
                            context,
                            Icons.design_services_outlined,
                            const Color(0xFF2563EB),
                            const Color(0xFFEFF6FF),
                            l10n.services,
                            l10n.servicesDesc,
                            onTap: () {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (context) => const ServicesPage(),
                                ),
                              );
                            },
                          ),
                        );
                        items.add(
                          _buildMoreMenuItem(
                            context,
                            Icons.assignment_turned_in_outlined,
                            const Color(0xFF2563EB),
                            const Color(0xFFEFF6FF),
                            l10n.serviceRequests,
                            l10n.serviceRequestsDesc,
                            onTap: () {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder:
                                      (context) => const ServiceRequestsPage(),
                                ),
                              );
                            },
                          ),
                        );
                      }

                      if (_hasPermission('manage_tools')) {
                        items.add(
                          _buildMoreMenuItem(
                            context,
                            Icons.handyman_outlined,
                            const Color(0xFFEA580C),
                            const Color(0xFFFFF7ED),
                            l10n.branchAssets,
                            l10n.branchAssetsDesc,
                            onTap: () {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (context) => const BranchToolsPage(),
                                ),
                              );
                            },
                          ),
                        );
                      }
                    }

                    if (_hasPermission('manage_business')) {
                      items.add(
                        _buildMoreMenuItem(
                          context,
                          Icons.account_balance_wallet_outlined,
                          const Color(0xFF059669),
                          const Color(0xFFECFDF5),
                          l10n.paymentSettingsAccounts,
                          l10n.paymentSettingsDescription,
                          onTap: () => Navigator.push(context, MaterialPageRoute(
                            builder: (context) => const PaymentSettingsPage(),
                          )),
                        ),
                      );
                      items.add(
                        _buildMoreMenuItem(
                          context,
                          Icons.receipt_long_outlined,
                          const Color(0xFF10B981),
                          const Color(0xFFECFDF5),
                          l10n.invoiceSettings,
                          l10n.invoiceSettingsDesc,
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => const InvoiceSettingsPage(),
                              ),
                            );
                          },
                        ),
                      );
                    }

                    // Any user can manage bluetooth printers
                    items.add(
                      _buildMoreMenuItem(
                        context,
                        Icons.print_outlined,
                        const Color(0xFF6366F1),
                        const Color(0xFFEEF2FF),
                        l10n.bluetoothPrinters,
                        l10n.bluetoothPrintersDesc,
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => const PrinterSettingsPage(),
                            ),
                          );
                        },
                      ),
                    );

                    // Any user can verify invoices
                    items.add(
                      _buildMoreMenuItem(
                        context,
                        Icons.qr_code_scanner_outlined,
                        const Color(0xFF0284C7),
                        const Color(0xFFF0F9FF),
                        l10n.verifyInvoice,
                        l10n.verifyInvoiceDesc,
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => const VerifyInvoicePage(),
                            ),
                          );
                        },
                      ),
                    );

                    items.addAll([
                      _buildMoreMenuItem(
                        context,
                        Icons.settings_outlined,
                        ThemeHelper.textMuted(context),
                        ThemeHelper.bgColor(context),
                        l10n.settings,
                        l10n.settingsDesc,
                        isLast: true,
                        onTap: () => _showThemeModal(context),
                      ),
                    ]);

                    return items;
                  })(),
                ),
                const SizedBox(height: 24),

                if (_hasPermission('manage_business')) ...[
                  _buildMoreSectionTitle(l10n.subscriptionAndBilling),
                  _buildMoreMenuContainer([
                    _buildMoreMenuItem(
                      context,
                      Icons.workspace_premium_outlined,
                      const Color(0xFF9333EA),
                      const Color(0xFFFAF5FF),
                      l10n.subscriptionPlan,
                      l10n.subscriptionPlanDesc,
                      onTap: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (context) => const SubscriptionPage(),
                          ),
                        );
                      },
                    ),
                    _buildMoreMenuItem(
                      context,
                      Icons.receipt_long_outlined,
                      const Color(0xFF16A34A),
                      const Color(0xFFF0FDF4),
                      l10n.billingAndInvoices,
                      l10n.billingAndInvoicesDesc,
                      isLast: true,
                      onTap: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (context) => const SubscriptionPage(),
                          ),
                        );
                      },
                    ),
                  ]),
                  const SizedBox(height: 24),
                ],

                _buildMoreSectionTitle(l10n.supportAndOthers),
                _buildMoreMenuContainer([
                  _buildMoreMenuItem(
                    context,
                    Icons.headset_mic_outlined,
                    const Color(0xFF2563EB),
                    const Color(0xFFEFF6FF),
                    l10n.helpAndSupport,
                    l10n.helpAndSupportDesc,
                    onTap: () => _showSupportModal(context),
                  ),
                  _buildMoreMenuItem(
                    context,
                    Icons.share_outlined,
                    const Color(0xFFEA580C),
                    const Color(0xFFFFF7ED),
                    l10n.shareApp,
                    l10n.shareAppDesc,
                    onTap: () {
                      SharePlus.instance.share(
                        ShareParams(
                          text:
                              'Check out StockFlow KP! The best app for managing your business inventory and sales. Download now: https://stockflowkp.online',
                        ),
                      );
                    },
                  ),
                  _buildMoreMenuItem(
                    context,
                    Icons.logout,
                    const Color(0xFFEF4444),
                    const Color(0xFFFEF2F2),
                    l10n.logout,
                    l10n.logoutDesc,
                    isLogout: true,
                    isLast: !(_owner?.role == 'business_owner'),
                  ),
                  if (_owner?.role == 'business_owner')
                    _buildMoreMenuItem(
                      context,
                      Icons.delete_forever_outlined,
                      const Color(0xFFEF4444),
                      const Color(0xFFFEF2F2),
                      'Delete Account',
                      'Request permanent deletion of your account and data',
                      isLast: true,
                      onTap: () => _requestAccountDeletion(context),
                    ),
                ]),

                const SizedBox(height: 24),
                const Center(
                  child: Text(
                    'StockFlow KP  v1.0.0',
                    style: TextStyle(fontSize: 10, color: Color(0xFF94A3B8)),
                  ),
                ),
                const SizedBox(height: 30),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildMoreSectionTitle(String title) {
    return Padding(
      padding: const EdgeInsets.only(left: 4, bottom: 8),
      child: Text(
        title,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.bold,
          color: ThemeHelper.textMuted(context),
        ),
      ),
    );
  }

  Widget _buildMoreMenuContainer(List<Widget> children) {
    return Container(
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(children: children),
    );
  }

  Widget _buildMoreMenuItem(
    BuildContext context,
    IconData icon,
    Color iconColor,
    Color bgColor,
    String title,
    String subtitle, {
    VoidCallback? onTap,
    bool isLogout = false,
    bool isLast = false,
    int badgeCount = 0,
  }) {
    return InkWell(
      onTap: onTap ?? (isLogout ? () => _logout(context) : null),
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        decoration: BoxDecoration(
          border:
              isLast
                  ? null
                  : Border(
                    bottom: BorderSide(
                      color: ThemeHelper.dividerColor(context),
                    ),
                  ),
        ),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.all(8),
              decoration: BoxDecoration(
                color: bgColor,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: iconColor, size: 20),
            ),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color:
                          isLogout
                              ? const Color(0xFFEF4444)
                              : ThemeHelper.textColor(context),
                    ),
                  ),
                  Text(
                    subtitle,
                    style: TextStyle(
                      fontSize: 10,
                      color: ThemeHelper.textMuted(context),
                    ),
                  ),
                ],
              ),
            ),
            if (badgeCount > 0) ...[
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                decoration: BoxDecoration(
                  color: Colors.red.shade600,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Text(
                  '$badgeCount',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
              const SizedBox(width: 8),
            ],
            Icon(
              Icons.chevron_right,
              color:
                  isLogout
                      ? const Color(0xFFEF4444).withValues(alpha: 0.5)
                      : const Color(0xFF94A3B8),
              size: 20,
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _showBusinessProfile(BuildContext context) async {
    final l10n = AppLocalizations.of(context)!;
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';
    final owner = await DatabaseHelper().getOwner();
    if (!context.mounted) return;

    if (owner == null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(l10n.businessInfoNotFound)));
      return;
    }

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder:
          (context) => Container(
            padding: const EdgeInsets.only(
              left: 24,
              right: 24,
              top: 24,
              bottom: 40,
            ),
            decoration: BoxDecoration(
              color: ThemeHelper.cardColor(context),
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      l10n.businessProfile,
                      style: TextStyle(
                        fontSize: 20,
                        fontWeight: FontWeight.bold,
                        color: ThemeHelper.textColor(context),
                      ),
                    ),
                    Row(
                      children: [
                        TextButton.icon(
                          onPressed: () async {
                            Navigator.pop(context); // Close bottom sheet
                            final result = await Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) =>
                                        EditBusinessProfilePage(owner: owner),
                              ),
                            );
                            if (result == true && context.mounted) {
                              await _loadOwner();
                              widget.onProfileUpdated?.call();
                              if (context.mounted) {
                                _showBusinessProfile(context);
                              }
                            }
                          },
                          icon: const Icon(Icons.edit, size: 16),
                          label: const Text('Edit'),
                        ),
                        IconButton(
                          icon: const Icon(Icons.close),
                          onPressed: () => Navigator.pop(context),
                        ),
                      ],
                    ),
                  ],
                ),
                const SizedBox(height: 24),
                _buildProfileDetailItem(
                  Icons.person_outline,
                  l10n.name,
                  owner.name,
                ),
                _buildProfileDetailItem(
                  Icons.email_outlined,
                  l10n.email,
                  owner.email,
                ),
                _buildProfileDetailItem(
                  Icons.work_outline,
                  l10n.role,
                  owner.role == 'business_owner' ? 'Superadmin' : owner.role,
                ),
                _buildProfileDetailItem(
                  Icons.payments_outlined,
                  l10n.editCurrency,
                  owner.currency,
                ),
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  onPressed: () {
                    Navigator.pop(context);
                    _showChangePasswordModal(context);
                  },
                  icon: const Icon(Icons.lock_reset, size: 18),
                  label: Text(
                    isSwahili ? 'Badilisha Nenosiri' : 'Change Password',
                    style: const TextStyle(fontWeight: FontWeight.w600),
                  ),
                  style: OutlinedButton.styleFrom(
                    minimumSize: const Size(double.infinity, 48),
                    side: const BorderSide(color: Color(0xFF6366F1)),
                    foregroundColor: const Color(0xFF6366F1),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: () => Navigator.pop(context),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF2563EB),
                      padding: const EdgeInsets.symmetric(vertical: 16),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                      elevation: 0,
                    ),
                    child: Text(
                      l10n.close,
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        color: Colors.white,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
    );
  }

  Widget _buildProfileDetailItem(IconData icon, String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: const Color(0xFFEFF6FF),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, color: const Color(0xFF2563EB), size: 20),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: TextStyle(
                    fontSize: 12,
                    color: ThemeHelper.textMuted(context),
                  ),
                ),
                Text(
                  value,
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: ThemeHelper.textColor(context),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
