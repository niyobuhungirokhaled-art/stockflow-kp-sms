import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../widgets/desktop_sidebar.dart';
import '../models/business_owner.dart';
import 'dashboard_page.dart';

class ServicesPage extends StatefulWidget {
  final bool showDesktopSidebar;

  const ServicesPage({super.key, this.showDesktopSidebar = true});

  @override
  State<ServicesPage> createState() => _ServicesPageState();
}

class _ServicesPageState extends State<ServicesPage> {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';
  List<Map<String, dynamic>> _services = [];
  List<Map<String, dynamic>> _categories = [];
  int? _selectedCategoryId;
  bool _isLoading = true;
  BusinessOwner? _owner;

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _loadData();
    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.trim().toLowerCase();
      });
    });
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

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    try {
      final dbHelper = DatabaseHelper();
      final cats = await dbHelper.getServiceCategories();
      final svcs = await dbHelper.getServices();

      setState(() {
        _categories = cats;
        _services = svcs;
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text('Error loading services: $e')));
    }
  }

  Future<void> _syncServices() async {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Syncing services...'),
        backgroundColor: Color(0xFF2563EB),
      ),
    );
    try {
      await ProductApiService.uploadUnsyncedServices();
      final result = await ProductApiService.fetchServicesFromBackend();
      if (result.isSuccess && result.data != null) {
        await DatabaseHelper().syncServicesFromBackend(result.data!);
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Services synced successfully!'),
            backgroundColor: Colors.green,
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Sync failed: ${result.message}'),
            backgroundColor: Colors.orange,
          ),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Network error during sync: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
    _loadData();
  }

  List<Map<String, dynamic>> get _filteredServices {
    return _services.where((s) {
      if (_selectedCategoryId != null &&
          s['service_category_id'] != _selectedCategoryId) {
        return false;
      }
      if (_searchQuery.isNotEmpty) {
        final name = (s['name'] ?? '').toString().toLowerCase();
        final desc = (s['description'] ?? '').toString().toLowerCase();
        if (!name.contains(_searchQuery) && !desc.contains(_searchQuery)) {
          return false;
        }
      }
      return true;
    }).toList();
  }

  String _getCategoryName(BuildContext context, int? categoryId) {
    if (categoryId == null) return AppLocalizations.of(context)!.general;
    final cat = _categories.firstWhere(
      (c) => c['id'] == categoryId || c['local_id'] == categoryId,
      orElse: () => {},
    );
    return cat['name'] ?? AppLocalizations.of(context)!.general;
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final currencyFormatter = NumberFormat.currency(
      symbol: 'TZS ',
      decimalDigits: 0,
    );
    final isDesktop = MediaQuery.of(context).size.width >= 800;

    final scaffold = Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _bgColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading:
            isDesktop
                ? null
                : IconButton(
                  icon: Icon(Icons.arrow_back, color: _textColor),
                  onPressed: () => Navigator.pop(context),
                ),
        title: Text(
          l10n.services,
          style: TextStyle(
            color: _textColor,
            fontSize: 20,
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.sync, color: Color(0xFF2563EB)),
            onPressed: _syncServices,
          ),
          const SizedBox(width: 8),
        ],
      ),
      body:
          _isLoading
              ? const Center(
                child: CircularProgressIndicator(color: Color(0xFF2563EB)),
              )
              : Column(
                children: [
                  // Search & Category Filters
                  Padding(
                    padding: const EdgeInsets.all(16.0),
                    child: Column(
                      children: [
                        Container(
                          height: 48,
                          decoration: BoxDecoration(
                            color: _cardColor,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: _dividerColor.withValues(alpha: 0.15),
                            ),
                          ),
                          padding: const EdgeInsets.symmetric(horizontal: 16),
                          child: Row(
                            children: [
                              Icon(Icons.search, color: _textMuted, size: 20),
                              const SizedBox(width: 12),
                              Expanded(
                                child: TextField(
                                  controller: _searchController,
                                  style: TextStyle(
                                    color: _textColor,
                                    fontSize: 14,
                                  ),
                                  decoration: InputDecoration(
                                    hintText: l10n.searchServices,
                                    hintStyle: TextStyle(
                                      color: _textMuted,
                                      fontSize: 14,
                                    ),
                                    border: InputBorder.none,
                                    isDense: true,
                                  ),
                                ),
                              ),
                              if (_searchQuery.isNotEmpty)
                                GestureDetector(
                                  onTap: () => _searchController.clear(),
                                  child: Icon(
                                    Icons.clear,
                                    color: _textMuted,
                                    size: 20,
                                  ),
                                ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 12),
                        // Horizontal Category Filter Chips
                        SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: [
                              FilterChip(
                                label: Text(l10n.filterAll),
                                selected: _selectedCategoryId == null,
                                onSelected: (selected) {
                                  setState(() => _selectedCategoryId = null);
                                },
                                selectedColor: const Color(
                                  0xFF2563EB,
                                ).withValues(alpha: 0.15),
                                checkmarkColor: const Color(0xFF2563EB),
                                labelStyle: TextStyle(
                                  color:
                                      _selectedCategoryId == null
                                          ? const Color(0xFF2563EB)
                                          : _textColor,
                                  fontWeight:
                                      _selectedCategoryId == null
                                          ? FontWeight.bold
                                          : FontWeight.normal,
                                ),
                              ),
                              const SizedBox(width: 8),
                              ..._categories.map((cat) {
                                final catId = cat['id'] ?? cat['local_id'];
                                final isSelected = _selectedCategoryId == catId;
                                return Padding(
                                  padding: const EdgeInsets.only(right: 8.0),
                                  child: FilterChip(
                                    label: Text(cat['name'] ?? ''),
                                    selected: isSelected,
                                    onSelected: (selected) {
                                      setState(() {
                                        _selectedCategoryId =
                                            selected ? catId : null;
                                      });
                                    },
                                    selectedColor: const Color(
                                      0xFF2563EB,
                                    ).withValues(alpha: 0.15),
                                    checkmarkColor: const Color(0xFF2563EB),
                                    labelStyle: TextStyle(
                                      color:
                                          isSelected
                                              ? const Color(0xFF2563EB)
                                              : _textColor,
                                      fontWeight:
                                          isSelected
                                              ? FontWeight.bold
                                              : FontWeight.normal,
                                    ),
                                  ),
                                );
                              }),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),

                  Expanded(
                    child:
                        _services.isEmpty
                            ? Center(
                              child: SingleChildScrollView(
                                child: Padding(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 32,
                                    vertical: 16,
                                  ),
                                  child: Column(
                                    mainAxisAlignment: MainAxisAlignment.center,
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.all(24),
                                        decoration: const BoxDecoration(
                                          color: Color(0xFFEFF6FF),
                                          shape: BoxShape.circle,
                                        ),
                                        child: const Icon(
                                          Icons.construction,
                                          size: 64,
                                          color: Color(0xFF2563EB),
                                        ),
                                      ),
                                      const SizedBox(height: 24),
                                      Text(
                                        l10n.registerFirstServiceTitle,
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          color: _textColor,
                                          fontSize: 18,
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                      const SizedBox(height: 12),
                                      Text(
                                        l10n.registerFirstServiceDesc,
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          color: _textMuted,
                                          fontSize: 13,
                                          height: 1.5,
                                        ),
                                      ),

                                      const SizedBox(height: 32),
                                      Text(
                                        l10n.startHere,
                                        style: TextStyle(
                                          color: Color(0xFF2563EB),
                                          fontWeight: FontWeight.w800,
                                          fontSize: 12,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      const Icon(
                                        Icons.arrow_downward,
                                        color: Color(0xFF2563EB),
                                        size: 24,
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            )
                            : _filteredServices.isEmpty
                            ? Center(
                              child: Column(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Icon(
                                    Icons.design_services_outlined,
                                    size: 64,
                                    color: _textMuted.withValues(alpha: 0.5),
                                  ),
                                  const SizedBox(height: 16),
                                  Text(
                                    l10n.noServicesFound,
                                    style: TextStyle(
                                      color: _textMuted,
                                      fontSize: 16,
                                    ),
                                  ),
                                ],
                              ),
                            )
                            : ListView.builder(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 16,
                              ),
                              itemCount: _filteredServices.length,
                              itemBuilder: (context, index) {
                                final svc = _filteredServices[index];
                                final cost = svc['cost'] as double? ?? 0.0;
                                final duration = svc['duration'] as int? ?? 0;
                                final categoryName = _getCategoryName(
                                  context,
                                  svc['service_category_id'],
                                );
                                final isSynced = svc['is_synced'] == 1;

                                return Card(
                                  color: _cardColor,
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(16),
                                    side: BorderSide(
                                      color: _dividerColor.withValues(
                                        alpha: 0.15,
                                      ),
                                    ),
                                  ),
                                  margin: const EdgeInsets.only(bottom: 12),
                                  child: Padding(
                                    padding: const EdgeInsets.all(16),
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          mainAxisAlignment:
                                              MainAxisAlignment.spaceBetween,
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Expanded(
                                              child: Text(
                                                svc['name'] ?? '',
                                                style: TextStyle(
                                                  color: _textColor,
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 16,
                                                ),
                                              ),
                                            ),
                                            const SizedBox(width: 8),
                                            Container(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    horizontal: 8,
                                                    vertical: 4,
                                                  ),
                                              decoration: BoxDecoration(
                                                color:
                                                    isSynced
                                                        ? Colors.green
                                                            .withValues(
                                                              alpha: 0.1,
                                                            )
                                                        : Colors.orange
                                                            .withValues(
                                                              alpha: 0.1,
                                                            ),
                                                borderRadius:
                                                    BorderRadius.circular(6),
                                              ),
                                              child: Row(
                                                mainAxisSize: MainAxisSize.min,
                                                children: [
                                                  Icon(
                                                    isSynced
                                                        ? Icons.cloud_done
                                                        : Icons.cloud_off,
                                                    size: 12,
                                                    color:
                                                        isSynced
                                                            ? Colors.green
                                                            : Colors.orange,
                                                  ),
                                                  const SizedBox(width: 4),
                                                  Text(
                                                    isSynced
                                                        ? l10n.synced
                                                        : l10n.pending,
                                                    style: TextStyle(
                                                      color:
                                                          isSynced
                                                              ? Colors.green
                                                              : Colors.orange,
                                                      fontSize: 10,
                                                      fontWeight:
                                                          FontWeight.bold,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 8),
                                        if (svc['description'] != null &&
                                            svc['description']
                                                .toString()
                                                .isNotEmpty) ...[
                                          Text(
                                            svc['description'],
                                            style: TextStyle(
                                              color: _textMuted,
                                              fontSize: 13,
                                            ),
                                            maxLines: 2,
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                          const SizedBox(height: 8),
                                        ],
                                        Row(
                                          children: [
                                            Container(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    horizontal: 8,
                                                    vertical: 4,
                                                  ),
                                              decoration: BoxDecoration(
                                                color: _dividerColor.withValues(
                                                  alpha: 0.1,
                                                ),
                                                borderRadius:
                                                    BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                categoryName,
                                                style: TextStyle(
                                                  color: _textColor.withValues(
                                                    alpha: 0.8,
                                                  ),
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.bold,
                                                ),
                                              ),
                                            ),
                                            const SizedBox(width: 12),
                                            Icon(
                                              Icons.access_time,
                                              size: 14,
                                              color: _textMuted,
                                            ),
                                            const SizedBox(width: 4),
                                            Text(
                                              '$duration min',
                                              style: TextStyle(
                                                color: _textMuted,
                                                fontSize: 12,
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 12),
                                        Divider(
                                          color: _dividerColor.withValues(
                                            alpha: 0.1,
                                          ),
                                          height: 1,
                                        ),
                                        const SizedBox(height: 12),
                                        Row(
                                          mainAxisAlignment:
                                              MainAxisAlignment.spaceBetween,
                                          children: [
                                            Text(
                                              currencyFormatter.format(cost),
                                              style: const TextStyle(
                                                color: Color(0xFF2563EB),
                                                fontWeight: FontWeight.bold,
                                                fontSize: 18,
                                              ),
                                            ),
                                            Row(
                                              children: [
                                                IconButton(
                                                  icon: Icon(
                                                    Icons.edit_outlined,
                                                    color: _textColor
                                                        .withValues(alpha: 0.7),
                                                    size: 20,
                                                  ),
                                                  onPressed:
                                                      () => _openServiceForm(
                                                        service: svc,
                                                      ),
                                                  constraints:
                                                      const BoxConstraints(),
                                                  padding: const EdgeInsets.all(
                                                    8,
                                                  ),
                                                ),
                                                const SizedBox(width: 8),
                                                IconButton(
                                                  icon: const Icon(
                                                    Icons.delete_outline,
                                                    color: Color(0xFFEF4444),
                                                    size: 20,
                                                  ),
                                                  onPressed:
                                                      () => _confirmDelete(svc),
                                                  constraints:
                                                      const BoxConstraints(),
                                                  padding: const EdgeInsets.all(
                                                    8,
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ],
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
      bottomNavigationBar: Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: _cardColor,
          border: Border(
            top: BorderSide(color: _dividerColor.withValues(alpha: 0.1)),
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.05),
              blurRadius: 10,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: SafeArea(
          child: ElevatedButton.icon(
            onPressed: () => _openServiceForm(),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF2563EB),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 16),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
              elevation: 0,
            ),
            icon: const Icon(Icons.add),
            label: Text(
              l10n.addService,
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
          ),
        ),
      ),
    );

    if (isDesktop && widget.showDesktopSidebar) {
      return Row(
        children: [
          DesktopSidebar(
            currentIndex: 2,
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

  void _openServiceForm({Map<String, dynamic>? service}) {
    final l10n = AppLocalizations.of(context)!;
    final isEdit = service != null;
    final nameController = TextEditingController(text: service?['name']);
    final descController = TextEditingController(text: service?['description']);
    final costController = TextEditingController(
      text: service?['cost']?.toString(),
    );
    final durationController = TextEditingController(
      text: service?['duration']?.toString() ?? '30',
    );
    int? selectedCatId = service?['service_category_id'];

    if (selectedCatId == null && _categories.isNotEmpty) {
      selectedCatId = _categories.first['id'] ?? _categories.first['local_id'];
    }

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder:
          (context) => StatefulBuilder(
            builder:
                (context, setModalState) => Container(
                  padding: EdgeInsets.only(
                    left: 20,
                    right: 20,
                    top: 20,
                    bottom: MediaQuery.of(context).viewInsets.bottom + 16,
                  ),
                  decoration: BoxDecoration(
                    color: _cardColor,
                    borderRadius: const BorderRadius.vertical(
                      top: Radius.circular(24),
                    ),
                  ),
                  child: SafeArea(
                    top: false,
                    child: SingleChildScrollView(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Center(
                            child: Container(
                              width: 40,
                              height: 4,
                              decoration: BoxDecoration(
                                color: _dividerColor,
                                borderRadius: BorderRadius.circular(2),
                              ),
                            ),
                          ),
                          const SizedBox(height: 20),
                          Text(
                            isEdit ? l10n.editService : l10n.addNewService,
                            style: TextStyle(
                              color: _textColor,
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          const SizedBox(height: 16),
                          TextField(
                            controller: nameController,
                            style: TextStyle(color: _textColor),
                            decoration: InputDecoration(
                              labelText: l10n.serviceName,
                              labelStyle: TextStyle(color: _textMuted),
                              enabledBorder: OutlineInputBorder(
                                borderSide: BorderSide(color: _dividerColor),
                              ),
                              focusedBorder: const OutlineInputBorder(
                                borderSide: BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: descController,
                            style: TextStyle(color: _textColor),
                            maxLines: 2,
                            decoration: InputDecoration(
                              labelText: l10n.descriptionOptional,
                              labelStyle: TextStyle(color: _textMuted),
                              enabledBorder: OutlineInputBorder(
                                borderSide: BorderSide(color: _dividerColor),
                              ),
                              focusedBorder: const OutlineInputBorder(
                                borderSide: BorderSide(
                                  color: Color(0xFF2563EB),
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          Row(
                            children: [
                              Expanded(
                                child: TextField(
                                  controller: costController,
                                  style: TextStyle(color: _textColor),
                                  keyboardType: TextInputType.number,
                                  decoration: InputDecoration(
                                    labelText: l10n.costPrice,
                                    labelStyle: TextStyle(color: _textMuted),
                                    enabledBorder: OutlineInputBorder(
                                      borderSide: BorderSide(
                                        color: _dividerColor,
                                      ),
                                    ),
                                    focusedBorder: const OutlineInputBorder(
                                      borderSide: BorderSide(
                                        color: Color(0xFF2563EB),
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: TextField(
                                  controller: durationController,
                                  style: TextStyle(color: _textColor),
                                  keyboardType: TextInputType.number,
                                  decoration: InputDecoration(
                                    labelText: l10n.durationMins,
                                    labelStyle: TextStyle(color: _textMuted),
                                    enabledBorder: OutlineInputBorder(
                                      borderSide: BorderSide(
                                        color: _dividerColor,
                                      ),
                                    ),
                                    focusedBorder: const OutlineInputBorder(
                                      borderSide: BorderSide(
                                        color: Color(0xFF2563EB),
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 16),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              Text(
                                l10n.category,
                                style: TextStyle(
                                  color: _textColor,
                                  fontWeight: FontWeight.bold,
                                  fontSize: 14,
                                ),
                              ),
                              TextButton.icon(
                                onPressed: () async {
                                  final catNameController =
                                      TextEditingController();
                                  final newCat = await showDialog<
                                    Map<String, dynamic>
                                  >(
                                    context: context,
                                    builder:
                                        (context) => AlertDialog(
                                          backgroundColor: _cardColor,
                                          title: Text(
                                            l10n.addServiceCategory,
                                            style: TextStyle(color: _textColor),
                                          ),
                                          content: TextField(
                                            controller: catNameController,
                                            style: TextStyle(color: _textColor),
                                            decoration: InputDecoration(
                                              labelText: l10n.categoryName,
                                              labelStyle: TextStyle(
                                                color: _textMuted,
                                              ),
                                              enabledBorder: OutlineInputBorder(
                                                borderSide: BorderSide(
                                                  color: _dividerColor,
                                                ),
                                              ),
                                              focusedBorder:
                                                  const OutlineInputBorder(
                                                    borderSide: BorderSide(
                                                      color: Color(0xFF2563EB),
                                                    ),
                                                  ),
                                            ),
                                          ),
                                          actions: [
                                            TextButton(
                                              onPressed:
                                                  () => Navigator.pop(context),
                                              child: Text(
                                                l10n.cancel,
                                                style: TextStyle(
                                                  color: _textMuted,
                                                ),
                                              ),
                                            ),
                                            ElevatedButton(
                                              onPressed: () async {
                                                final name =
                                                    catNameController.text
                                                        .trim();
                                                if (name.isEmpty) return;
                                                Navigator.pop(context, {
                                                  'name': name,
                                                });
                                              },
                                              style: ElevatedButton.styleFrom(
                                                backgroundColor: const Color(
                                                  0xFF2563EB,
                                                ),
                                              ),
                                              child: Text(
                                                l10n.add,
                                                style: TextStyle(
                                                  color: Colors.white,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                  );

                                  if (newCat != null &&
                                      newCat['name'] != null) {
                                    final name = newCat['name'] as String;
                                    final localId = await DatabaseHelper()
                                        .saveServiceCategoryLocally(name: name);
                                    int? remoteId;
                                    try {
                                      final result =
                                          await ProductApiService.saveCategoryToBackend(
                                            name: name,
                                            isService: true,
                                          );
                                      if (result.isSuccess &&
                                          result.data != null) {
                                        final catData = result.data!['data'];
                                        remoteId =
                                            catData != null
                                                ? (catData['id'] as int?)
                                                : null;
                                        if (remoteId != null) {
                                          await DatabaseHelper()
                                              .saveServiceCategoryLocally(
                                                name: name,
                                                remoteId: remoteId,
                                              );
                                        }
                                      }
                                    } catch (e) {
                                      // ignore
                                    }

                                    // Reload categories in ServicesPage state
                                    final cats =
                                        await DatabaseHelper()
                                            .getServiceCategories();
                                    setState(() {
                                      _categories = cats;
                                    });

                                    // Update selectedCatId and trigger modal state rebuild
                                    setModalState(() {
                                      selectedCatId = remoteId ?? localId;
                                    });
                                  }
                                },
                                icon: const Icon(
                                  Icons.add,
                                  size: 16,
                                  color: Color(0xFF2563EB),
                                ),
                                label: Text(
                                  l10n.addCategory,
                                  style: TextStyle(
                                    color: Color(0xFF2563EB),
                                    fontSize: 13,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: _dividerColor),
                            ),
                            child: DropdownButtonHideUnderline(
                              child: DropdownButton<int>(
                                dropdownColor: _cardColor,
                                isExpanded: true,
                                value:
                                    _categories.any(
                                          (c) =>
                                              (c['id'] ?? c['local_id']) ==
                                              selectedCatId,
                                        )
                                        ? selectedCatId
                                        : null,
                                hint: Text(
                                  l10n.selectCategory,
                                  style: TextStyle(color: _textMuted),
                                ),
                                items:
                                    _categories.map((c) {
                                      final id =
                                          c['id'] ?? c['local_id'] as int;
                                      return DropdownMenuItem<int>(
                                        value: id,
                                        child: Text(
                                          c['name'] ?? '',
                                          style: TextStyle(color: _textColor),
                                        ),
                                      );
                                    }).toList(),
                                onChanged: (val) {
                                  setModalState(() {
                                    selectedCatId = val;
                                  });
                                },
                              ),
                            ),
                          ),
                          const SizedBox(height: 24),
                          SizedBox(
                            width: double.infinity,
                            height: 48,
                            child: ElevatedButton(
                              onPressed: () async {
                                final name = nameController.text.trim();
                                final cost =
                                    double.tryParse(
                                      costController.text.trim(),
                                    ) ??
                                    0.0;
                                final duration =
                                    int.tryParse(
                                      durationController.text.trim(),
                                    ) ??
                                    30;
                                final desc = descController.text.trim();

                                if (name.isEmpty) {
                                  ScaffoldMessenger.of(context).showSnackBar(
                                    const SnackBar(
                                      content: Text('Service name is required'),
                                      backgroundColor: Colors.red,
                                    ),
                                  );
                                  return;
                                }

                                Navigator.pop(context);
                                setState(() => _isLoading = true);

                                final branch =
                                    await DatabaseHelper().getBranch();
                                final branchId = branch?.id ?? 1;

                                final serviceData = {
                                  if (isEdit) 'local_id': service['local_id'],
                                  if (isEdit) 'id': service['id'],
                                  'service_category_id': selectedCatId,
                                  'branch_id': branchId,
                                  'name': name,
                                  'description': desc,
                                  'cost': cost,
                                  'duration': duration,
                                  'status': 1,
                                };

                                // 1. Save locally
                                final localId = await DatabaseHelper()
                                    .saveServiceLocally(serviceData);

                                // 2. Upload to Backend asynchronously
                                try {
                                  final uploadData = {
                                    'service_category_id': selectedCatId,
                                    'branch_id': branchId,
                                    'name': name,
                                    'price': cost,
                                    'cost': cost,
                                    'duration': duration,
                                    'description': desc,
                                    'status': true,
                                  };

                                  final result =
                                      await ProductApiService.saveServiceToBackend(
                                        serviceData: uploadData,
                                        serviceId: service?['id'],
                                      );

                                  if (result.isSuccess && result.data != null) {
                                    final remoteId = result.data!['id'] as int?;
                                    if (remoteId != null) {
                                      await DatabaseHelper()
                                          .markServiceAsSynced(
                                            localId,
                                            remoteId,
                                          );
                                    }
                                  }
                                } catch (e) {
                                  // Fail silently (remains unsynced)
                                }

                                _loadData();
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: const Color(0xFF2563EB),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(12),
                                ),
                              ),
                              child: const Text(
                                'Save Service',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
          ),
    );
  }

  void _confirmDelete(Map<String, dynamic> service) {
    final l10n = AppLocalizations.of(context)!;
    showDialog(
      context: context,
      builder:
          (context) => AlertDialog(
            backgroundColor: _cardColor,
            title: Text(
              l10n.deleteService,
              style: TextStyle(color: _textColor),
            ),
            content: Text(
              'Are you sure you want to delete service "${service['name']}"?',
              style: TextStyle(color: _textMuted),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context),
                child: Text(l10n.cancel, style: TextStyle(color: _textMuted)),
              ),
              ElevatedButton(
                onPressed: () async {
                  Navigator.pop(context);
                  setState(() => _isLoading = true);

                  try {
                    final remoteId = service['id'] as int?;
                    final localId = service['local_id'] as int;

                    if (remoteId != null && remoteId > 0) {
                      await ProductApiService.deleteServiceFromBackend(
                        remoteId,
                      );
                    }

                    final db = await DatabaseHelper().database;
                    await db.delete(
                      'services',
                      where: 'local_id = ?',
                      whereArgs: [localId],
                    );
                  } catch (e) {
                    // Fail silently
                  }
                  _loadData();
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFFEF4444),
                ),
                child: Text(l10n.delete, style: TextStyle(color: Colors.white)),
              ),
            ],
          ),
    );
  }
}
