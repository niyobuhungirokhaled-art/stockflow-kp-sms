import 'package:flutter/material.dart';
import '../services/apiservice.dart';
import '../services/database_helper.dart';
import '../utils/theme_helper.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../widgets/desktop_sidebar.dart';
import '../models/business_owner.dart';
import 'dashboard_page.dart';

class UsersAndRolesPage extends StatefulWidget {
  const UsersAndRolesPage({super.key});

  @override
  State<UsersAndRolesPage> createState() => _UsersAndRolesPageState();
}

class _UsersAndRolesPageState extends State<UsersAndRolesPage> {
  List<dynamic> _staff = [];
  List<dynamic> _allPermissions = [];
  bool _isLoading = true;
  int _maxStaff = 0;
  bool _limitReached = false;
  int? _currentBranchId;
  BusinessOwner? _owner;

  // UI States
  int _selectedTabIndex = 0; // 0 for Users, 1 for Roles
  String _searchQuery = '';
  String _roleFilter = 'All';
  String _statusFilter = 'All';

  @override
  void initState() {
    super.initState();
    _loadData();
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

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    try {
      final branch = await DatabaseHelper().getBranch();
      _currentBranchId = branch?.id;

      final owner = await DatabaseHelper().getOwner();
      _owner = owner;
      final data = await ApiService.fetchStaff();

      final bizType =
          (data['business_type'] ?? owner?.businessType ?? '')
              .toString()
              .toLowerCase();
      final isHotelOrLounge =
          bizType.contains('hotel') ||
          bizType.contains('lounge') ||
          bizType.contains('guest') ||
          bizType.contains('lodging') ||
          bizType == 'both';

      List<dynamic> rawPermissions = data['all_permissions'] ?? [];
      if (!isHotelOrLounge) {
        rawPermissions =
            rawPermissions.where((p) {
              final name = (p['name']?.toString() ?? '').toLowerCase();
              final label = (p['label']?.toString() ?? '').toLowerCase();
              final module = (p['module']?.toString() ?? '').toLowerCase();
              return !name.contains('hotel') &&
                  !label.contains('hotel') &&
                  !module.contains('hotel') &&
                  !name.contains('room') &&
                  !module.contains('room') &&
                  !name.contains('reservation') &&
                  !module.contains('reservation');
            }).toList();
      }

      setState(() {
        _staff = data['staff'] ?? [];
        _allPermissions = rawPermissions;
        _maxStaff = data['max_staff'] ?? 2;
        _limitReached =
            _staff
                .where(
                  (s) =>
                      s['role'] != 'business_owner' && s['status'] == 'active',
                )
                .length >=
            _maxStaff;
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              '${AppLocalizations.of(context)!.failedToLoadStaff}$e',
            ),
          ),
        );
      }
    }
  }

  Future<void> _deleteStaff(int id) async {
    final confirm = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            backgroundColor: ThemeHelper.cardColor(context),
            title: Text(
              AppLocalizations.of(context)!.deleteUser,
              style: TextStyle(
                fontWeight: FontWeight.bold,
                color: ThemeHelper.textColor(context),
              ),
            ),
            content: Text(
              AppLocalizations.of(context)!.deleteUserConfirm,
              style: TextStyle(color: ThemeHelper.textColor(context)),
            ),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: Text(
                  AppLocalizations.of(context)!.cancel,
                  style: TextStyle(color: ThemeHelper.textMuted(context)),
                ),
              ),
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.red,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(8),
                  ),
                ),
                onPressed: () => Navigator.pop(context, true),
                child: Text(
                  AppLocalizations.of(context)!.delete,
                  style: TextStyle(color: Colors.white),
                ),
              ),
            ],
          ),
    );

    if (confirm != true) return;

    setState(() => _isLoading = true);
    final result = await ApiService.deleteStaff(id);
    if (result.isSuccess) {
      _loadData();
    } else {
      setState(() => _isLoading = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              result.message ?? AppLocalizations.of(context)!.unknownError,
            ),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  void _showAddStaffModal() {
    if (_limitReached) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            '${AppLocalizations.of(context)!.planLimitReachedPrefix}$_maxStaff${AppLocalizations.of(context)!.planLimitReachedSuffix}',
          ),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    final nameController = TextEditingController();
    final emailController = TextEditingController();
    final phoneController = TextEditingController();
    final passwordController = TextEditingController();
    String selectedRole = 'seller';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            return Container(
              padding: EdgeInsets.only(
                left: 24,
                right: 24,
                top: 24,
                bottom:
                    MediaQuery.of(context).viewInsets.bottom +
                    MediaQuery.of(context).padding.bottom +
                    24,
              ),
              decoration: BoxDecoration(
                color: ThemeHelper.cardColor(context),
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(24),
                ),
              ),
              child: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Text(
                          AppLocalizations.of(context)!.addNewUser,
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                            color: ThemeHelper.textColor(context),
                          ),
                        ),
                        IconButton(
                          icon: Icon(
                            Icons.close,
                            color: ThemeHelper.textMuted(context),
                          ),
                          onPressed: () => Navigator.pop(context),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: nameController,
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context)!.fullName,
                        labelStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: emailController,
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context)!.emailAddress,
                        labelStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                      ),
                      keyboardType: TextInputType.emailAddress,
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: phoneController,
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context)!.phoneOptional,
                        labelStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                      ),
                      keyboardType: TextInputType.phone,
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: passwordController,
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context)!.passwordLabel,
                        labelStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                      ),
                      obscureText: true,
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      value: selectedRole,
                      dropdownColor: ThemeHelper.cardColor(context),
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        labelText: AppLocalizations.of(context)!.role,
                        labelStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        focusedBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: const BorderSide(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                      ),
                      items: [
                        DropdownMenuItem(
                          value: 'seller',
                          child: Text(
                            AppLocalizations.of(context)!.roleSeller,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 'manager',
                          child: Text(
                            AppLocalizations.of(context)!.roleManager,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 'accountant',
                          child: Text(
                            AppLocalizations.of(context)!.roleAccountant,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 'store_keeper',
                          child: Text(
                            AppLocalizations.of(context)!.roleStoreKeeper,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 'technician',
                          child: Text(
                            AppLocalizations.of(context)!.roleTechnician,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                        ),
                      ],
                      onChanged: (val) {
                        setModalState(() {
                          selectedRole = val!;
                        });
                      },
                    ),
                    const SizedBox(height: 24),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF2563EB),
                          padding: const EdgeInsets.symmetric(vertical: 16),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        onPressed: () async {
                          if (nameController.text.isEmpty ||
                              emailController.text.isEmpty ||
                              passwordController.text.isEmpty) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(
                                  AppLocalizations.of(
                                    context,
                                  )!.fillAllRequiredFields,
                                ),
                              ),
                            );
                            return;
                          }

                          final messenger = ScaffoldMessenger.of(context);
                          Navigator.pop(context);
                          setState(() => _isLoading = true);

                          final result = await ApiService.addStaff({
                            'name': nameController.text,
                            'email': emailController.text,
                            'phone': phoneController.text,
                            'password': passwordController.text,
                            'role': selectedRole,
                            'branch_id': _currentBranchId,
                          });

                          if (result.isSuccess) {
                            _loadData();
                          } else {
                            setState(() => _isLoading = false);
                            messenger.showSnackBar(
                              SnackBar(
                                content: Text(
                                  '${result.message} - ${result.errorDetails ?? ""}',
                                ),
                                backgroundColor: Colors.red,
                              ),
                            );
                          }
                        },
                        child: Text(
                          AppLocalizations.of(context)!.addUser,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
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

  void _showEditStaffModal(dynamic member) {
    final nameController = TextEditingController(text: member['name']);
    final emailController = TextEditingController(text: member['email']);
    final phoneController = TextEditingController(text: member['phone'] ?? '');
    final passwordController = TextEditingController();
    String selectedRole = member['role'];
    String selectedStatus = member['status'];

    // Collect current permissions
    List<int> currentPermissionIds = [];
    if (member['permissions'] != null) {
      for (var p in member['permissions']) {
        currentPermissionIds.add(p['id']);
      }
    }

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            final noPermissionRoles = [
              'technician',
              'barmade',
              'waiter',
              'bartender',
              'dj',
              'bouncer',
            ];
            bool showPermissions = !noPermissionRoles.contains(selectedRole);

            // Group permissions by module
            Map<String, List<dynamic>> groupedPermissions = {};
            for (var p in _allPermissions) {
              String module = p['module'] ?? 'General';
              if (!groupedPermissions.containsKey(module)) {
                groupedPermissions[module] = [];
              }
              groupedPermissions[module]!.add(p);
            }

            return Container(
              height: MediaQuery.of(context).size.height * 0.9,
              padding: EdgeInsets.only(
                left: 24,
                right: 24,
                top: 24,
                bottom:
                    MediaQuery.of(context).viewInsets.bottom +
                    MediaQuery.of(context).padding.bottom +
                    24,
              ),
              decoration: BoxDecoration(
                color: ThemeHelper.cardColor(context),
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(24),
                ),
              ),
              child: Column(
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        AppLocalizations.of(context)!.editUserPermissions,
                        style: TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.bold,
                          color: ThemeHelper.textColor(context),
                        ),
                      ),
                      IconButton(
                        icon: Icon(
                          Icons.close,
                          color: ThemeHelper.textMuted(context),
                        ),
                        onPressed: () => Navigator.pop(context),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Expanded(
                    child: SingleChildScrollView(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            AppLocalizations.of(context)!.personalInfo,
                            style: const TextStyle(
                              fontWeight: FontWeight.bold,
                              fontSize: 16,
                              color: Color(0xFF2563EB),
                            ),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: nameController,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                            decoration: InputDecoration(
                              labelText: AppLocalizations.of(context)!.fullName,
                              labelStyle: TextStyle(
                                color: ThemeHelper.textMuted(context),
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: const BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                              filled: true,
                              fillColor: ThemeHelper.bgColor(context),
                            ),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: emailController,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                            decoration: InputDecoration(
                              labelText:
                                  AppLocalizations.of(context)!.emailAddress,
                              labelStyle: TextStyle(
                                color: ThemeHelper.textMuted(context),
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: const BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                              filled: true,
                              fillColor: ThemeHelper.bgColor(context),
                            ),
                            keyboardType: TextInputType.emailAddress,
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: phoneController,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                            decoration: InputDecoration(
                              labelText:
                                  AppLocalizations.of(context)!.phoneOptional,
                              labelStyle: TextStyle(
                                color: ThemeHelper.textMuted(context),
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: const BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                              filled: true,
                              fillColor: ThemeHelper.bgColor(context),
                            ),
                            keyboardType: TextInputType.phone,
                          ),
                          const SizedBox(height: 12),
                          DropdownButtonFormField<String>(
                            value: selectedRole,
                            dropdownColor: ThemeHelper.cardColor(context),
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                            decoration: InputDecoration(
                              labelText: AppLocalizations.of(context)!.role,
                              labelStyle: TextStyle(
                                color: ThemeHelper.textMuted(context),
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: const BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                              filled: true,
                              fillColor: ThemeHelper.bgColor(context),
                            ),
                            items: [
                              DropdownMenuItem(
                                value: 'seller',
                                child: Text(
                                  AppLocalizations.of(context)!.roleSeller,
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                              DropdownMenuItem(
                                value: 'manager',
                                child: Text(
                                  AppLocalizations.of(context)!.roleManager,
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                              DropdownMenuItem(
                                value: 'accountant',
                                child: Text(
                                  AppLocalizations.of(context)!.roleAccountant,
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                              DropdownMenuItem(
                                value: 'store_keeper',
                                child: Text(
                                  AppLocalizations.of(context)!.roleStoreKeeper,
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                              DropdownMenuItem(
                                value: 'technician',
                                child: Text(
                                  AppLocalizations.of(context)!.roleTechnician,
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                            ],
                            onChanged: (val) {
                              setModalState(() {
                                selectedRole = val!;
                              });
                            },
                          ),
                          const SizedBox(height: 12),
                          DropdownButtonFormField<String>(
                            value: selectedStatus,
                            dropdownColor: ThemeHelper.cardColor(context),
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                            decoration: InputDecoration(
                              labelText:
                                  AppLocalizations.of(context)!.statusLabel,
                              labelStyle: TextStyle(
                                color: ThemeHelper.textMuted(context),
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: const BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                              filled: true,
                              fillColor: ThemeHelper.bgColor(context),
                            ),
                            items: [
                              DropdownMenuItem(
                                value: 'active',
                                child: Text(
                                  AppLocalizations.of(context)!.statusActive,
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                              DropdownMenuItem(
                                value: 'inactive',
                                child: Text(
                                  AppLocalizations.of(context)!.statusInactive,
                                  style: TextStyle(
                                    color: ThemeHelper.textColor(context),
                                  ),
                                ),
                              ),
                            ],
                            onChanged: (val) {
                              setModalState(() {
                                selectedStatus = val!;
                              });
                            },
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: passwordController,
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                            ),
                            decoration: InputDecoration(
                              labelText:
                                  AppLocalizations.of(
                                    context,
                                  )!.newPasswordOptional,
                              labelStyle: TextStyle(
                                color: ThemeHelper.textMuted(context),
                              ),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide(
                                  color: ThemeHelper.dividerColor(context),
                                ),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: const BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                              filled: true,
                              fillColor: ThemeHelper.bgColor(context),
                            ),
                            obscureText: true,
                          ),

                          if (showPermissions) ...[
                            const SizedBox(height: 24),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  AppLocalizations.of(
                                    context,
                                  )!.permissionsTitle,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                    fontSize: 16,
                                    color: Color(0xFF2563EB),
                                  ),
                                ),
                                TextButton(
                                  onPressed: () {
                                    setModalState(() {
                                      currentPermissionIds =
                                          _allPermissions
                                              .map((p) => p['id'] as int)
                                              .toList();
                                    });
                                  },
                                  child: Text(
                                    AppLocalizations.of(context)!.selectAll,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 8),
                            ...groupedPermissions.entries.map((entry) {
                              return Container(
                                margin: const EdgeInsets.only(bottom: 16),
                                decoration: BoxDecoration(
                                  border: Border.all(
                                    color: ThemeHelper.dividerColor(context),
                                  ),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Theme(
                                  data: Theme.of(context).copyWith(
                                    dividerColor: Colors.transparent,
                                    unselectedWidgetColor:
                                        ThemeHelper.textMuted(context),
                                  ),
                                  child: ExpansionTile(
                                    title: Text(
                                      entry.key.toUpperCase(),
                                      style: TextStyle(
                                        fontWeight: FontWeight.bold,
                                        fontSize: 14,
                                        color: ThemeHelper.textColor(context),
                                      ),
                                    ),
                                    children:
                                        entry.value.map((permission) {
                                          final isSelected =
                                              currentPermissionIds.contains(
                                                permission['id'],
                                              );
                                          return CheckboxListTile(
                                            title: Text(
                                              permission['label'],
                                              style: TextStyle(
                                                fontSize: 14,
                                                color: ThemeHelper.textColor(
                                                  context,
                                                ),
                                              ),
                                            ),
                                            value: isSelected,
                                            activeColor: const Color(
                                              0xFF2563EB,
                                            ),
                                            checkColor: Colors.white,
                                            onChanged: (val) {
                                              setModalState(() {
                                                if (val == true) {
                                                  currentPermissionIds.add(
                                                    permission['id'],
                                                  );
                                                } else {
                                                  currentPermissionIds.remove(
                                                    permission['id'],
                                                  );
                                                }
                                              });
                                            },
                                          );
                                        }).toList(),
                                  ),
                                ),
                              );
                            }),
                          ],
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF2563EB),
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                      onPressed: () async {
                        if (nameController.text.isEmpty ||
                            emailController.text.isEmpty) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(
                                AppLocalizations.of(
                                  context,
                                )!.nameAndEmailRequired,
                              ),
                            ),
                          );
                          return;
                        }

                        final messenger = ScaffoldMessenger.of(context);
                        Navigator.pop(context);
                        setState(() => _isLoading = true);

                        Map<String, dynamic> staffData = {
                          'name': nameController.text,
                          'email': emailController.text,
                          'phone': phoneController.text,
                          'role': selectedRole,
                          'status': selectedStatus,
                        };

                        if (passwordController.text.isNotEmpty) {
                          staffData['password'] = passwordController.text;
                        }

                        final result = await ApiService.updateStaff(
                          member['id'],
                          staffData,
                        );

                        if (result.isSuccess && showPermissions) {
                          await ApiService.updateStaffPermissions(
                            member['id'],
                            currentPermissionIds,
                          );
                        }

                        if (result.isSuccess) {
                          _loadData();
                        } else {
                          setState(() => _isLoading = false);
                          messenger.showSnackBar(
                            SnackBar(
                              content: Text(
                                '${result.message} - ${result.errorDetails ?? ""}',
                              ),
                              backgroundColor: Colors.red,
                            ),
                          );
                        }
                      },
                      child: Text(
                        AppLocalizations.of(context)!.saveChanges,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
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

  @override
  Widget build(BuildContext context) {
    final isDesktop = MediaQuery.of(context).size.width >= 800;

    final scaffold = Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        title: Text(
          AppLocalizations.of(context)!.usersAndRoles,
          style: TextStyle(
            color: ThemeHelper.textColor(context),
            fontWeight: FontWeight.bold,
            fontSize: 20,
          ),
        ),
        backgroundColor: Colors.transparent,
        elevation: 0,
        iconTheme: IconThemeData(color: ThemeHelper.textColor(context)),
        actions: [
          IconButton(
            icon: Icon(
              Icons.notifications_none_outlined,
              color: ThemeHelper.textColor(context),
              size: 26,
            ),
            onPressed: () {
              // TODO: Implement notifications view
            },
          ),
          const SizedBox(width: 8),
        ],
      ),
      body:
          _isLoading
              ? const Center(
                child: CircularProgressIndicator(color: Color(0xFF2563EB)),
              )
              : RefreshIndicator(
                onRefresh: _loadData,
                color: const Color(0xFF2563EB),
                child: SingleChildScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildTabsAndAddBtn(),
                      const SizedBox(height: 20),
                      if (_selectedTabIndex == 0) ...[
                        _buildSearchAndFilters(),
                        const SizedBox(height: 16),
                        _staff.isEmpty ? _buildEmptyState() : _buildStaffList(),
                      ] else ...[
                        _buildRolesOverview(),
                      ],
                    ],
                  ),
                ),
              ),
    );

    if (isDesktop) {
      return Row(
        children: [
          DesktopSidebar(
            currentIndex: -8,
            onTabSelected: _handleSidebarTabSelected,
            ownerName: _owner?.name ?? 'Business Owner',
            businessType: _owner?.businessType ?? 'Store',
            hasPermission: _hasPermission,
          ),
          Expanded(child: scaffold),
        ],
      );
    }
    return scaffold;
  }

  Widget _buildTabsAndAddBtn() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              _buildTab(AppLocalizations.of(context)!.usersTab, 0),
              const SizedBox(width: 24),
              _buildTab(AppLocalizations.of(context)!.rolesTab, 1),
            ],
          ),
          if (_selectedTabIndex == 0)
            ElevatedButton.icon(
              onPressed: _showAddStaffModal,
              icon: const Icon(Icons.add, size: 18, color: Colors.white),
              label: Text(
                AppLocalizations.of(context)!.addUser,
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  color: Colors.white,
                ),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF2563EB),
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 12,
                ),
              ),
            )
          else
            ElevatedButton.icon(
              onPressed: () {},
              icon: const Icon(Icons.add, size: 18, color: Color(0xFF2563EB)),
              label: Text(
                AppLocalizations.of(context)!.addRole,
                style: const TextStyle(
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF2563EB),
                ),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFFEFF6FF),
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(8),
                ),
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 12,
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildTab(String title, int index) {
    final isSelected = _selectedTabIndex == index;
    return GestureDetector(
      onTap: () => setState(() => _selectedTabIndex = index),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Text(
            title,
            style: TextStyle(
              fontSize: 16,
              fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
              color:
                  isSelected
                      ? const Color(0xFF2563EB)
                      : ThemeHelper.textMuted(context),
            ),
          ),
          const SizedBox(height: 8),
          Container(
            height: 3,
            width: 40,
            decoration: BoxDecoration(
              color: isSelected ? const Color(0xFF2563EB) : Colors.transparent,
              borderRadius: BorderRadius.circular(1.5),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSearchAndFilters() {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: LayoutBuilder(
        builder: (context, constraints) {
          if (constraints.maxWidth > 600) {
            return Row(
              children: [
                Expanded(flex: 2, child: _buildSearchBox()),
                const SizedBox(width: 12),
                Expanded(flex: 1, child: _buildRoleDropdown()),
                const SizedBox(width: 12),
                Expanded(flex: 1, child: _buildStatusDropdown()),
              ],
            );
          } else {
            return Column(
              children: [
                _buildSearchBox(),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(child: _buildRoleDropdown()),
                    const SizedBox(width: 12),
                    Expanded(child: _buildStatusDropdown()),
                  ],
                ),
              ],
            );
          }
        },
      ),
    );
  }

  Widget _buildSearchBox() {
    return Container(
      height: 48,
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: TextField(
        style: TextStyle(color: ThemeHelper.textColor(context)),
        decoration: InputDecoration(
          hintText: AppLocalizations.of(context)!.searchUsersHint,
          hintStyle: TextStyle(
            color: ThemeHelper.textMuted(context),
            fontSize: 14,
          ),
          prefixIcon: Icon(
            Icons.search,
            color: ThemeHelper.textMuted(context),
            size: 20,
          ),
          border: InputBorder.none,
          contentPadding: const EdgeInsets.symmetric(vertical: 14),
        ),
        onChanged: (val) {
          setState(() => _searchQuery = val.toLowerCase());
        },
      ),
    );
  }

  Widget _buildRoleDropdown() {
    return _buildFilterDropdown(
      '${AppLocalizations.of(context)!.role}: $_roleFilter',
      [
        AppLocalizations.of(context)!.filterAll,
        AppLocalizations.of(context)!.filterOwner,
        AppLocalizations.of(context)!.roleManager,
        AppLocalizations.of(context)!.roleSeller,
        AppLocalizations.of(context)!.roleStoreKeeper,
        AppLocalizations.of(context)!.roleTechnician,
      ],
      (val) {
        setState(() => _roleFilter = val!);
      },
    );
  }

  Widget _buildStatusDropdown() {
    return _buildFilterDropdown(
      '${AppLocalizations.of(context)!.statusLabel}: $_statusFilter',
      [
        AppLocalizations.of(context)!.filterAll,
        AppLocalizations.of(context)!.statusActive,
        AppLocalizations.of(context)!.statusInactive,
      ],
      (val) {
        setState(() => _statusFilter = val!);
      },
    );
  }

  Widget _buildFilterDropdown(
    String hint,
    List<String> items,
    Function(String?) onChanged,
  ) {
    return Container(
      height: 48,
      padding: const EdgeInsets.symmetric(horizontal: 12),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          dropdownColor: ThemeHelper.cardColor(context),
          isExpanded: true,
          hint: Text(
            hint,
            style: TextStyle(
              fontSize: 12,
              color: ThemeHelper.textColor(context),
              fontWeight: FontWeight.w600,
            ),
            overflow: TextOverflow.ellipsis,
          ),
          icon: Icon(
            Icons.keyboard_arrow_down,
            size: 16,
            color: ThemeHelper.textMuted(context),
          ),
          items:
              items.map((String value) {
                return DropdownMenuItem<String>(
                  value: value,
                  child: Text(
                    value,
                    style: TextStyle(
                      fontSize: 13,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                );
              }).toList(),
          onChanged: onChanged,
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(vertical: 60),
      margin: const EdgeInsets.symmetric(horizontal: 16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: ThemeHelper.bgColor(context),
              shape: BoxShape.circle,
            ),
            child: Icon(
              Icons.people_outline,
              size: 48,
              color: ThemeHelper.textMuted(context),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            AppLocalizations.of(context)!.noUsersFound,
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.bold,
              color: ThemeHelper.textColor(context),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            AppLocalizations.of(context)!.tryAdjustingSearch,
            style: TextStyle(color: ThemeHelper.textMuted(context)),
          ),
        ],
      ),
    );
  }

  Widget _buildStaffList() {
    // Apply filters
    var filteredStaff =
        _staff.where((s) {
          final name = s['name'].toString().toLowerCase();
          final role = s['role'].toString().toLowerCase();
          final status = s['status'].toString().toLowerCase();

          final loc = AppLocalizations.of(context)!;
          String filterKey = _roleFilter;
          if (_roleFilter == loc.filterOwner) {
            filterKey = 'business_owner';
          } else if (_roleFilter == loc.roleManager) {
            filterKey = 'manager';
          } else if (_roleFilter == loc.roleSeller) {
            filterKey = 'seller';
          } else if (_roleFilter == loc.roleStoreKeeper) {
            filterKey = 'store_keeper';
          } else if (_roleFilter == loc.roleTechnician) {
            filterKey = 'technician';
          }

          bool matchesSearch = name.contains(_searchQuery);
          bool matchesRole =
              _roleFilter == loc.filterAll ||
              role.toLowerCase() == filterKey.toLowerCase();
          bool matchesStatus =
              _statusFilter == loc.filterAll ||
              status == _statusFilter.toLowerCase();

          return matchesSearch && matchesRole && matchesStatus;
        }).toList();

    if (filteredStaff.isEmpty) return _buildEmptyState();

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        children: [
          ListView.separated(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: filteredStaff.length,
            separatorBuilder:
                (context, index) => Divider(
                  height: 1,
                  color: ThemeHelper.dividerColor(context),
                ),
            itemBuilder: (context, index) {
              final member = filteredStaff[index];
              return _buildUserListItem(member);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildUserListItem(dynamic member) {
    final bool isOwner = member['role'] == 'business_owner';
    final String roleText =
        isOwner
            ? AppLocalizations.of(context)!.filterOwner
            : member['role'].toString().replaceAll('_', ' ').toUpperCase();
    final bool isActive = member['status'] == 'active';

    // Determine Role Badge Colors
    Color roleBgColor =
        ThemeHelper.isDark(context)
            ? const Color(0xFF1E293B)
            : const Color(0xFFF1F5F9);
    Color roleTextColor =
        ThemeHelper.isDark(context)
            ? const Color(0xFF94A3B8)
            : const Color(0xFF475569);

    if (isOwner) {
      roleBgColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFF3B0764).withValues(alpha: 0.4)
              : const Color(0xFFFAF5FF);
      roleTextColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFFD8B4FE)
              : const Color(0xFF9333EA);
    } else if (roleText.contains('MANAGER')) {
      roleBgColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFF1E3A8A).withValues(alpha: 0.4)
              : const Color(0xFFEFF6FF);
      roleTextColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFF93C5FD)
              : const Color(0xFF2563EB);
    } else if (roleText.contains('SELLER') || roleText.contains('CLERK')) {
      roleBgColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFF064E3B).withValues(alpha: 0.4)
              : const Color(0xFFF0FDF4);
      roleTextColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFF6EE7B7)
              : const Color(0xFF16A34A);
    } else if (roleText.contains('INVENTORY') || roleText.contains('STORE')) {
      roleBgColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFF7C2D12).withValues(alpha: 0.4)
              : const Color(0xFFFFF7ED);
      roleTextColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFFFDBA74)
              : const Color(0xFFEA580C);
    } else if (roleText.contains('TECHNICIAN') || roleText.contains('FUNDI')) {
      roleBgColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFF2E1065).withValues(alpha: 0.4)
              : const Color(0xFFF5F3FF);
      roleTextColor =
          ThemeHelper.isDark(context)
              ? const Color(0xFFC084FC)
              : const Color(0xFF7C3AED);
    }

    return Padding(
      padding: const EdgeInsets.all(16),
      child: LayoutBuilder(
        builder: (context, constraints) {
          bool isSmall = constraints.maxWidth < 450;

          if (isSmall) {
            return Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Row(
                      children: [
                        CircleAvatar(
                          radius: 20,
                          backgroundColor: ThemeHelper.dividerColor(context),
                          child: Text(
                            member['name']
                                .toString()
                                .substring(0, 1)
                                .toUpperCase(),
                            style: TextStyle(
                              color: ThemeHelper.textColor(context),
                              fontWeight: FontWeight.bold,
                              fontSize: 18,
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              member['name'],
                              style: TextStyle(
                                fontWeight: FontWeight.bold,
                                fontSize: 14,
                                color: ThemeHelper.textColor(context),
                              ),
                            ),
                            SizedBox(
                              width: constraints.maxWidth - 120,
                              child: Text(
                                member['email'],
                                style: TextStyle(
                                  fontSize: 12,
                                  color: ThemeHelper.textMuted(context),
                                ),
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                    _buildPopupMenu(member, isOwner),
                  ],
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    GestureDetector(
                      onTap: () => _showUserPermissionsDialog(member),
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: roleBgColor,
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text(
                          roleText,
                          style: TextStyle(
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                            color: roleTextColor,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color:
                            isActive
                                ? const Color(0xFFF0FDF4).withValues(
                                  alpha:
                                      ThemeHelper.isDark(context) ? 0.2 : 1.0,
                                )
                                : const Color(0xFFFEF2F2).withValues(
                                  alpha:
                                      ThemeHelper.isDark(context) ? 0.2 : 1.0,
                                ),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(
                          color:
                              isActive
                                  ? const Color(0xFFBBF7D0).withValues(
                                    alpha:
                                        ThemeHelper.isDark(context) ? 0.4 : 1.0,
                                  )
                                  : const Color(0xFFFECACA).withValues(
                                    alpha:
                                        ThemeHelper.isDark(context) ? 0.4 : 1.0,
                                  ),
                        ),
                      ),
                      child: Text(
                        isActive
                            ? AppLocalizations.of(context)!.statusActive
                            : AppLocalizations.of(context)!.statusInactive,
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color:
                              isActive
                                  ? const Color(0xFF16A34A)
                                  : const Color(0xFFEF4444),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            );
          }

          return Row(
            children: [
              CircleAvatar(
                radius: 20,
                backgroundColor: ThemeHelper.dividerColor(context),
                child: Text(
                  member['name'].toString().substring(0, 1).toUpperCase(),
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.bold,
                    fontSize: 18,
                  ),
                ),
              ),
              const SizedBox(width: 16),
              Expanded(
                flex: 3,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      member['name'],
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 14,
                        color: ThemeHelper.textColor(context),
                      ),
                    ),
                    Text(
                      member['email'],
                      style: TextStyle(
                        fontSize: 12,
                        color: ThemeHelper.textMuted(context),
                      ),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ],
                ),
              ),
              Expanded(
                flex: 2,
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: GestureDetector(
                    onTap: () => _showUserPermissionsDialog(member),
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: roleBgColor,
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        roleText,
                        style: TextStyle(
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          color: roleTextColor,
                        ),
                      ),
                    ),
                  ),
                ),
              ),
              Expanded(
                flex: 2,
                child: Align(
                  alignment: Alignment.centerLeft,
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 10,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color:
                          isActive
                              ? const Color(0xFFF0FDF4).withValues(
                                alpha: ThemeHelper.isDark(context) ? 0.2 : 1.0,
                              )
                              : const Color(0xFFFEF2F2).withValues(
                                alpha: ThemeHelper.isDark(context) ? 0.2 : 1.0,
                              ),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color:
                            isActive
                                ? const Color(0xFFBBF7D0).withValues(
                                  alpha:
                                      ThemeHelper.isDark(context) ? 0.4 : 1.0,
                                )
                                : const Color(0xFFFECACA).withValues(
                                  alpha:
                                      ThemeHelper.isDark(context) ? 0.4 : 1.0,
                                ),
                      ),
                    ),
                    child: Text(
                      isActive
                          ? AppLocalizations.of(context)!.statusActive
                          : AppLocalizations.of(context)!.statusInactive,
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.bold,
                        color:
                            isActive
                                ? const Color(0xFF16A34A)
                                : const Color(0xFFEF4444),
                      ),
                    ),
                  ),
                ),
              ),
              Expanded(
                flex: 2,
                child: Text(
                  '2 hours ago',
                  style: TextStyle(
                    fontSize: 11,
                    color: ThemeHelper.textMuted(context),
                  ),
                ),
              ),
              _buildPopupMenu(member, isOwner),
            ],
          );
        },
      ),
    );
  }

  Widget _buildPopupMenu(dynamic member, bool isOwner) {
    return PopupMenuButton<String>(
      icon: Icon(
        Icons.more_vert,
        color: ThemeHelper.textMuted(context),
        size: 20,
      ),
      color: ThemeHelper.cardColor(context),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      itemBuilder:
          (context) => [
            PopupMenuItem(
              value: 'edit',
              child: ListTile(
                leading: Icon(
                  Icons.edit,
                  size: 20,
                  color: ThemeHelper.textColor(context),
                ),
                title: Text(
                  AppLocalizations.of(context)!.editUserPermissions,
                  style: TextStyle(color: ThemeHelper.textColor(context)),
                ),
                contentPadding: EdgeInsets.zero,
              ),
            ),
            if (!isOwner)
              PopupMenuItem(
                value: 'delete',
                child: ListTile(
                  leading: const Icon(
                    Icons.delete,
                    color: Colors.red,
                    size: 20,
                  ),
                  title: Text(
                    AppLocalizations.of(context)!.deleteUser,
                    style: const TextStyle(color: Colors.red),
                  ),
                  contentPadding: EdgeInsets.zero,
                ),
              ),
          ],
      onSelected: (val) {
        if (val == 'edit') {
          _showEditStaffModal(member);
        } else if (val == 'delete' && !isOwner) {
          _deleteStaff(member['id']);
        }
      },
    );
  }

  void _showUserPermissionsDialog(dynamic member) {
    List<dynamic> userPermissions = member['permissions'] ?? [];
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          backgroundColor: ThemeHelper.cardColor(context),
          title: Text(
            '${member['name']}\'s ${AppLocalizations.of(context)!.userPermissionsTitle}',
            style: TextStyle(
              fontWeight: FontWeight.bold,
              fontSize: 18,
              color: ThemeHelper.textColor(context),
            ),
          ),
          content: SizedBox(
            width: double.maxFinite,
            child:
                userPermissions.isEmpty
                    ? Text(
                      AppLocalizations.of(context)!.noPermissionsGranted,
                      style: TextStyle(color: ThemeHelper.textMuted(context)),
                    )
                    : ListView.builder(
                      shrinkWrap: true,
                      itemCount: userPermissions.length,
                      itemBuilder: (context, index) {
                        final p = userPermissions[index];
                        return ListTile(
                          leading: const Icon(
                            Icons.check_circle,
                            color: Color(0xFF10B981),
                            size: 20,
                          ),
                          title: Text(
                            p['label'] ??
                                p['name'] ??
                                AppLocalizations.of(context)!.permissionsTitle,
                            style: TextStyle(
                              fontSize: 14,
                              color: ThemeHelper.textColor(context),
                            ),
                          ),
                          contentPadding: EdgeInsets.zero,
                          dense: true,
                        );
                      },
                    ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: Text(
                AppLocalizations.of(context)!.close,
                style: const TextStyle(color: Color(0xFF2563EB)),
              ),
            ),
          ],
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
          ),
        );
      },
    );
  }

  Widget _buildRolesOverview() {
    // Group staff by role
    Map<String, List<dynamic>> staffByRole = {};
    for (var s in _staff) {
      String role = s['role'] ?? 'Unknown';
      if (!staffByRole.containsKey(role)) {
        staffByRole[role] = [];
      }
      staffByRole[role]!.add(s);
    }

    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
      ),
      child: Column(
        children:
            staffByRole.entries.map((entry) {
              String roleText = entry.key.replaceAll('_', ' ').toUpperCase();
              List<dynamic> roleStaff = entry.value;

              return Theme(
                data: Theme.of(
                  context,
                ).copyWith(dividerColor: Colors.transparent),
                child: ExpansionTile(
                  title: Text(
                    roleText,
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 16,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                  subtitle: Text(
                    '${roleStaff.length} User${roleStaff.length > 1 ? 's' : ''}',
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 12,
                    ),
                  ),
                  children:
                      roleStaff.map((member) {
                        List<dynamic> userPermissions =
                            member['permissions'] ?? [];

                        return Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(16),
                          margin: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 8,
                          ),
                          decoration: BoxDecoration(
                            color: ThemeHelper.bgColor(context),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: ThemeHelper.dividerColor(context),
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceBetween,
                                children: [
                                  Expanded(
                                    child: Row(
                                      children: [
                                        CircleAvatar(
                                          radius: 16,
                                          backgroundColor:
                                              ThemeHelper.dividerColor(context),
                                          child: Text(
                                            member['name']
                                                .toString()
                                                .substring(0, 1)
                                                .toUpperCase(),
                                            style: TextStyle(
                                              color: ThemeHelper.textColor(
                                                context,
                                              ),
                                              fontWeight: FontWeight.bold,
                                              fontSize: 14,
                                            ),
                                          ),
                                        ),
                                        const SizedBox(width: 12),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment:
                                                CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                member['name'],
                                                style: TextStyle(
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 14,
                                                  color: ThemeHelper.textColor(
                                                    context,
                                                  ),
                                                ),
                                                overflow: TextOverflow.ellipsis,
                                              ),
                                              Text(
                                                member['email'],
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  color: ThemeHelper.textMuted(
                                                    context,
                                                  ),
                                                ),
                                                overflow: TextOverflow.ellipsis,
                                              ),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  TextButton(
                                    onPressed:
                                        () =>
                                            _showUserPermissionsDialog(member),
                                    child: const Text(
                                      'View Permissions',
                                      style: TextStyle(fontSize: 12),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 12),
                              Text(
                                AppLocalizations.of(
                                  context,
                                )!.grantedPermissions,
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.bold,
                                  color: ThemeHelper.textMuted(context),
                                ),
                              ),
                              const SizedBox(height: 8),
                              userPermissions.isEmpty
                                  ? Text(
                                    AppLocalizations.of(
                                      context,
                                    )!.noPermissionsGranted,
                                    style: TextStyle(
                                      fontSize: 12,
                                      color: ThemeHelper.textMuted(context),
                                      fontStyle: FontStyle.italic,
                                    ),
                                  )
                                  : Wrap(
                                    spacing: 8,
                                    runSpacing: 8,
                                    children:
                                        userPermissions.map((p) {
                                          return Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 8,
                                              vertical: 4,
                                            ),
                                            decoration: BoxDecoration(
                                              color:
                                                  ThemeHelper.isDark(context)
                                                      ? const Color(
                                                        0xFF1E3A8A,
                                                      ).withValues(alpha: 0.4)
                                                      : const Color(0xFFEFF6FF),
                                              borderRadius:
                                                  BorderRadius.circular(6),
                                              border: Border.all(
                                                color:
                                                    ThemeHelper.isDark(context)
                                                        ? const Color(
                                                          0xFF3B82F6,
                                                        ).withValues(alpha: 0.4)
                                                        : const Color(
                                                          0xFFBFDBFE,
                                                        ),
                                              ),
                                            ),
                                            child: Text(
                                              p['label'] ??
                                                  p['name'] ??
                                                  AppLocalizations.of(
                                                    context,
                                                  )!.permissionsTitle,
                                              style: TextStyle(
                                                fontSize: 11,
                                                color:
                                                    ThemeHelper.isDark(context)
                                                        ? const Color(
                                                          0xFF93C5FD,
                                                        )
                                                        : const Color(
                                                          0xFF1D4ED8,
                                                        ),
                                              ),
                                            ),
                                          );
                                        }).toList(),
                                  ),
                            ],
                          ),
                        );
                      }).toList(),
                ),
              );
            }).toList(),
      ),
    );
  }
}
