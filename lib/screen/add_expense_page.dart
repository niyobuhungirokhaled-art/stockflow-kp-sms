import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../models/branch.dart';
import '../models/business_owner.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../widgets/desktop_sidebar.dart';
import 'dashboard_page.dart';

class AddExpensePage extends StatefulWidget {
  const AddExpensePage({super.key});

  @override
  State<AddExpensePage> createState() => _AddExpensePageState();
}

class _AddExpensePageState extends State<AddExpensePage> {
  final _formKey = GlobalKey<FormState>();

  final _titleController = TextEditingController();
  final _amountController = TextEditingController();
  final _noteController = TextEditingController();

  DateTime _selectedDate = DateTime.now();
  String? _selectedCategory = 'Other';
  Branch? _selectedBranch;
  BusinessOwner? _owner;
  List<Branch> _branches = [];
  bool _isLoading = false;
  bool _isSaving = false;

  final List<String> _categories = [
    'Rent',
    'Salary',
    'Utilities',
    'Marketing',
    'Stock Purchase',
    'Logistics / Transport',
    'Repairs / Maintenance',
    'Tax / License',
    'Other',
  ];

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _loadBranches();
  }

  Future<void> _loadOwner() async {
    final owner = await DatabaseHelper().getOwner();
    if (mounted) {
      setState(() {
        _owner = owner;
      });
    }
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  void _handleSidebarTabSelected(int index) {
    Navigator.pushReplacement(
      context,
      PageRouteBuilder(
        pageBuilder:
            (context, anim1, anim2) => DashboardPage(initialIndex: index),
        transitionDuration: Duration.zero,
      ),
    );
  }

  Future<void> _loadBranches() async {
    setState(() => _isLoading = true);
    try {
      final dbBranches = await DatabaseHelper().getAllBranches();
      setState(() {
        _branches = dbBranches;
        if (_branches.isNotEmpty) {
          // Default to the main branch or first branch
          _selectedBranch = _branches.firstWhere(
            (b) => b.isMain,
            orElse: () => _branches.first,
          );
        }
      });
    } catch (e) {
      debugPrint('Error loading branches: $e');
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _selectDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate,
      firstDate: DateTime(2020),
      lastDate: DateTime.now().add(const Duration(days: 365)),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: ColorScheme.dark(
              primary: const Color(0xFF10B981),
              onPrimary: Colors.white,
              surface: _cardColor,
              onSurface: _textColor,
            ),
          ),
          child: child!,
        );
      },
    );

    if (picked != null) {
      setState(() {
        _selectedDate = picked;
      });
    }
  }

  Future<void> _saveExpense() async {
    if (!_formKey.currentState!.validate()) return;
    if (_selectedBranch == null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Please select a branch')));
      return;
    }

    setState(() => _isSaving = true);

    final expenseData = {
      'branch_id': _selectedBranch!.id,
      'title': _titleController.text.trim(),
      'amount': double.tryParse(_amountController.text.trim()) ?? 0.0,
      'expense_date': DateFormat('yyyy-MM-dd').format(_selectedDate),
      'category': _selectedCategory,
      'note': _noteController.text.trim(),
    };

    try {
      final result = await ProductApiService.createExpense(expenseData);
      if (result.isSuccess) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text('Expense recorded successfully'),
              backgroundColor: Colors.green,
            ),
          );
          Navigator.pop(context, true);
        }
      } else {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(result.message ?? 'Failed to record expense'),
              backgroundColor: Colors.red,
            ),
          );
        }
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Error: $e'), backgroundColor: Colors.red),
        );
      }
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.sizeOf(context).width;
    final isDesktop = screenWidth >= 900;
    final maxContentWidth = isDesktop ? 980.0 : double.infinity;

    final pageScaffold = Scaffold(
      backgroundColor: _bgColor,
      appBar:
          isDesktop
              ? null
              : AppBar(
                backgroundColor: _bgColor,
                elevation: 0,
                scrolledUnderElevation: 0,
                leading: IconButton(
                  icon: Icon(Icons.arrow_back, color: _textColor),
                  onPressed: () => Navigator.pop(context),
                ),
                title: Text(
                  'Record Expense',
                  style: TextStyle(
                    color: _textColor,
                    fontSize: 20,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
      body:
          _isLoading
              ? const Center(child: CircularProgressIndicator())
              : Column(
                children: [
                  if (isDesktop) _buildDesktopHeader(),
                  Expanded(
                    child: SingleChildScrollView(
                      padding: EdgeInsets.symmetric(
                        horizontal: isDesktop ? 24 : 16,
                        vertical: 16,
                      ),
                      child: Align(
                        alignment: Alignment.topCenter,
                        child: ConstrainedBox(
                          constraints: BoxConstraints(
                            maxWidth: maxContentWidth,
                          ),
                          child: _buildExpenseForm(isDesktop),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
    );

    if (!isDesktop) return pageScaffold;

    return Scaffold(
      backgroundColor: _bgColor,
      body: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          DesktopSidebar(
            currentIndex: -6,
            onTabSelected: _handleSidebarTabSelected,
            ownerName: _owner?.name ?? 'Business Owner',
            businessType: _owner?.businessType ?? 'Retail',
            hasPermission: _hasPermission,
          ),
          Expanded(child: pageScaffold),
        ],
      ),
    );
  }

  Widget _buildDesktopHeader() {
    final amount = double.tryParse(_amountController.text.trim()) ?? 0.0;

    return Container(
      padding: const EdgeInsets.fromLTRB(24, 16, 24, 16),
      decoration: BoxDecoration(
        color: _cardColor,
        border: Border(
          bottom: BorderSide(color: _dividerColor.withValues(alpha: 0.65)),
        ),
      ),
      child: Row(
        children: [
          IconButton(
            tooltip: 'Back to Expenses',
            onPressed: () => Navigator.pop(context),
            icon: const Icon(Icons.arrow_back_rounded),
            color: _textColor,
          ),
          const SizedBox(width: 10),
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: const Color(0xFFEF4444).withValues(alpha: 0.1),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Icon(
              Icons.account_balance_wallet_outlined,
              color: Color(0xFFEF4444),
              size: 22,
            ),
          ),
          const SizedBox(width: 14),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Record Expense',
                  style: TextStyle(
                    color: _textColor,
                    fontSize: 20,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                const SizedBox(height: 3),
                Text(
                  '${_selectedCategory ?? 'Other'} | ${_selectedBranch?.name ?? 'No branch selected'} | ${DateFormat('dd MMM yyyy').format(_selectedDate)}',
                  style: TextStyle(
                    color: _textMuted,
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          _buildHeaderChip(
            label: 'Amount',
            value: 'TZS ${NumberFormat('#,##0').format(amount)}',
            icon: Icons.payments_outlined,
          ),
        ],
      ),
    );
  }

  Widget _buildHeaderChip({
    required String label,
    required String value,
    required IconData icon,
  }) {
    return Container(
      constraints: const BoxConstraints(minWidth: 170),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      decoration: BoxDecoration(
        color: const Color(0xFFEF4444).withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: const Color(0xFFEF4444).withValues(alpha: 0.16),
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: const Color(0xFFEF4444), size: 20),
          const SizedBox(width: 10),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                label,
                style: TextStyle(
                  color: _textMuted,
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                value,
                style: TextStyle(
                  color: _textColor,
                  fontSize: 13,
                  fontWeight: FontWeight.w900,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildExpenseForm(bool isDesktop) {
    return Form(
      key: _formKey,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: const Color(0xFFFEF2F2),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(
                color: const Color(0xFFFCA5A5).withValues(alpha: 0.5),
              ),
            ),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: const BoxDecoration(
                    color: Color(0xFFFEE2E2),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.payments_outlined,
                    color: Color(0xFFEF4444),
                    size: 24,
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Record New Expense',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF991B1B),
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        'Record outflows here. They will immediately reflect in today\'s profit calculations.',
                        style: TextStyle(
                          fontSize: 11,
                          color: const Color(0xFF991B1B).withValues(alpha: 0.8),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          LayoutBuilder(
            builder: (context, constraints) {
              final useTwoColumns = constraints.maxWidth >= 720;
              final fieldWidth =
                  useTwoColumns
                      ? (constraints.maxWidth - 18) / 2
                      : constraints.maxWidth;

              return Wrap(
                spacing: 18,
                runSpacing: 18,
                children: [
                  SizedBox(width: fieldWidth, child: _buildTitleField()),
                  SizedBox(width: fieldWidth, child: _buildAmountField()),
                  SizedBox(width: fieldWidth, child: _buildCategoryField()),
                  SizedBox(width: fieldWidth, child: _buildDateField()),
                  if (_branches.isNotEmpty)
                    SizedBox(
                      width: useTwoColumns ? constraints.maxWidth : fieldWidth,
                      child: _buildBranchField(),
                    ),
                ],
              );
            },
          ),
          const SizedBox(height: 18),
          _buildLabel('Note / Description (Optional)'),
          TextFormField(
            controller: _noteController,
            maxLines: 3,
            style: TextStyle(color: _textColor),
            decoration: _buildInputDecoration(
              hint: 'Add additional details...',
              prefixIcon: Icons.description_outlined,
            ),
          ),
          const SizedBox(height: 32),
          Align(
            alignment: isDesktop ? Alignment.centerRight : Alignment.center,
            child: SizedBox(
              width: isDesktop ? 260 : double.infinity,
              height: 52,
              child: ElevatedButton(
                onPressed: _isSaving ? null : _saveExpense,
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFFEF4444),
                  foregroundColor: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                  elevation: 0,
                ),
                child:
                    _isSaving
                        ? const CircularProgressIndicator(color: Colors.white)
                        : const Text(
                          'Record Expense',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
              ),
            ),
          ),
          const SizedBox(height: 40),
        ],
      ),
    );
  }

  Widget _buildTitleField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildLabel('Expense Title / Reason'),
        TextFormField(
          controller: _titleController,
          style: TextStyle(color: _textColor),
          decoration: _buildInputDecoration(
            hint: 'e.g. Office Internet Rent',
            prefixIcon: Icons.edit_note,
          ),
          validator: (value) {
            if (value == null || value.trim().isEmpty) {
              return 'Please enter a title';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildAmountField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildLabel('Amount (TZS)'),
        TextFormField(
          controller: _amountController,
          style: TextStyle(color: _textColor),
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          decoration: _buildInputDecoration(hint: '0', prefixIcon: Icons.money),
          validator: (value) {
            if (value == null || value.trim().isEmpty) {
              return 'Please enter amount';
            }
            final amount = double.tryParse(value);
            if (amount == null || amount <= 0) {
              return 'Please enter a valid amount';
            }
            return null;
          },
        ),
      ],
    );
  }

  Widget _buildCategoryField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildLabel('Category'),
        DropdownButtonFormField<String>(
          value: _selectedCategory,
          dropdownColor: _cardColor,
          style: TextStyle(color: _textColor),
          decoration: _buildInputDecoration(
            hint: 'Select Category',
            prefixIcon: Icons.category_outlined,
          ),
          items:
              _categories.map((cat) {
                return DropdownMenuItem<String>(value: cat, child: Text(cat));
              }).toList(),
          onChanged: (val) {
            setState(() {
              _selectedCategory = val;
            });
          },
        ),
      ],
    );
  }

  Widget _buildDateField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildLabel('Date'),
        InkWell(
          onTap: _selectDate,
          borderRadius: BorderRadius.circular(12),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            decoration: BoxDecoration(
              color: _cardColor,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    Icon(
                      Icons.calendar_today_outlined,
                      color: _textMuted,
                      size: 20,
                    ),
                    const SizedBox(width: 12),
                    Text(
                      DateFormat('dd MMM yyyy').format(_selectedDate),
                      style: TextStyle(color: _textColor, fontSize: 15),
                    ),
                  ],
                ),
                Icon(Icons.keyboard_arrow_down, color: _textMuted),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildBranchField() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildLabel('Branch'),
        DropdownButtonFormField<Branch>(
          value: _selectedBranch,
          dropdownColor: _cardColor,
          style: TextStyle(color: _textColor),
          decoration: _buildInputDecoration(
            hint: 'Select Branch',
            prefixIcon: Icons.storefront_outlined,
          ),
          items:
              _branches.map((b) {
                return DropdownMenuItem<Branch>(value: b, child: Text(b.name));
              }).toList(),
          onChanged: (val) {
            setState(() {
              _selectedBranch = val;
            });
          },
        ),
      ],
    );
  }

  Widget _buildLabel(String text) {
    return Padding(
      padding: const EdgeInsets.only(left: 4, bottom: 6),
      child: Text(
        text,
        style: TextStyle(
          color: _textColor,
          fontSize: 14,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  InputDecoration _buildInputDecoration({
    required String hint,
    required IconData prefixIcon,
  }) {
    return InputDecoration(
      hintText: hint,
      hintStyle: TextStyle(color: _textMuted, fontSize: 14),
      prefixIcon: Icon(prefixIcon, color: _textMuted, size: 20),
      filled: true,
      fillColor: _cardColor,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: BorderSide(color: _dividerColor.withValues(alpha: 0.15)),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFEF4444), width: 1.5),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Colors.red),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Colors.red, width: 1.5),
      ),
    );
  }
}
