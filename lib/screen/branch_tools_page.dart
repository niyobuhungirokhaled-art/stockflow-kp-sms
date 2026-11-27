import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../models/branch.dart';
import 'branch_tool_details_page.dart';
import 'barcode_scanner_page.dart';
import 'asset_transfer_page.dart';

class _BranchToolsL10n {
  final String locale;
  _BranchToolsL10n(this.locale);

  bool get isSw => locale == 'sw';

  String get pageTitle => isSw ? 'Rasilimali za Tawi' : 'Branch Assets';
  String get searchHint =>
      isSw
          ? 'Tafuta kwa jina au kodi ya rasilimali...'
          : 'Search by name or code...';

  String get filterAll => isSw ? 'Zote' : 'All';
  String get filterConsumable => isSw ? 'Vinaisha' : 'Consumables';
  String get filterNonConsumable => isSw ? 'Havishi' : 'Non-Consumables';

  String get noToolsFound =>
      isSw ? 'Hakuna rasilimali zilizopatikana.' : 'No assets found.';
  String get registerNewTool =>
      isSw ? 'Sajili Rasilimali Mpya' : 'Register New Asset';

  String get toolNameLabel => isSw ? 'Jina la Rasilimali *' : 'Asset Name *';
  String get toolCodeLabel => isSw ? 'Kodi ya Rasilimali *' : 'Asset Code *';
  String get toolTypeLabel => isSw ? 'Aina *' : 'Type *';
  String get typeConsumable => isSw ? 'Vinaisha (Consumable)' : 'Consumable';
  String get typeNonConsumable =>
      isSw ? 'Havishi (Non-Consumable)' : 'Non-Consumable';
  String get toolUnitLabel => isSw ? 'Kipimo *' : 'Unit *';
  String get costLabel => isSw ? 'Gharama ya Ununuzi *' : 'Cost Price *';
  String get stockQtyLabel => isSw ? 'Kiasi Kilichopo *' : 'Stock Quantity *';
  String get conditionLabel => isSw ? 'Hali ya Rasilimali *' : 'Condition *';

  String get conditionGood => isSw ? 'Nzuri' : 'Good';
  String get conditionDamaged => isSw ? 'Bovu' : 'Damaged';
  String get conditionLost => isSw ? 'Kimepotea' : 'Lost';

  String get buttonCancel => isSw ? 'Ghairi' : 'Cancel';
  String get buttonSave => isSw ? 'Hifadhi' : 'Save';

  String get fillRequiredFields =>
      isSw
          ? 'Tafadhali jaza sehemu zote yenye * kwa usahihi.'
          : 'Please fill in all required fields (*) correctly.';
  String get registerSuccess =>
      isSw
          ? 'Rasilimali imesajiliwa kikamilifu!'
          : 'Asset registered successfully!';
  String get registerFailed =>
      isSw ? 'Imefeli kusajili: ' : 'Failed to register: ';
  String get selectBranchError =>
      isSw
          ? 'Tafadhali kwanza chagua/sajili tawi kwenye mfumo.'
          : 'Please select/register a branch in the system first.';

  String get codeText => isSw ? 'Kodi' : 'Code';
  String get unitText => isSw ? 'Kipimo' : 'Unit';
  String get costText => isSw ? 'Gharama' : 'Cost';
  String get stockText => isSw ? 'Stoo' : 'Stock';
  String get failedToLoadTools =>
      isSw ? 'Imefeli kupakia rasilimali: ' : 'Failed to load assets: ';
}

class BranchToolsPage extends StatefulWidget {
  const BranchToolsPage({super.key});

  @override
  State<BranchToolsPage> createState() => _BranchToolsPageState();
}

class _BranchToolsPageState extends State<BranchToolsPage> {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';
  String _selectedFilterType = 'All'; // All, Consumable, Non-Consumable
  List<dynamic> _tools = [];
  List<Map<String, dynamic>> _localUnits = [];
  bool _isLoading = true;
  Branch? _currentBranch;

  @override
  void initState() {
    super.initState();
    _loadBranchAndTools();
    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.trim().toLowerCase();
      });
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadBranchAndTools() async {
    setState(() => _isLoading = true);
    final prefs = await SharedPreferences.getInstance();
    final branchId = prefs.getInt('current_branch_id');
    final branchName = prefs.getString('current_branch_name');
    if (branchId != null && branchName != null) {
      _currentBranch = await DatabaseHelper().getBranchById(branchId);
      if (_currentBranch == null) {
        final owner = await DatabaseHelper().getOwner();
        _currentBranch = Branch(
          id: branchId,
          businessId: owner?.businessId ?? 0,
          name: branchName,
          isMain: false,
          address: '',
          phone: '',
        );
      }
    } else {
      _currentBranch = await DatabaseHelper().getBranch();
    }
    _localUnits = await DatabaseHelper().getUnits();
    await _fetchTools();
  }

  Future<void> _fetchTools() async {
    final locale = Localizations.localeOf(context).languageCode;
    final l10n = _BranchToolsL10n(locale);
    try {
      final result = await ProductApiService.fetchBranchTools(branchId: _currentBranch?.id);
      if (!mounted) return;
      if (result.isSuccess && result.data != null) {
        setState(() {
          _tools = result.data!['data'] ?? [];
          _isLoading = false;
        });
      } else {
        setState(() => _isLoading = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('${l10n.failedToLoadTools}${result.message}'),
            backgroundColor: Colors.orange,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _isLoading = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error: $e'), backgroundColor: Colors.red),
      );
    }
  }

  List<dynamic> get _filteredTools {
    return _tools.where((tool) {
      final type = (tool['type'] ?? 'consumable').toString().toLowerCase();
      if (_selectedFilterType == 'Consumable' && type != 'consumable') {
        return false;
      }
      if (_selectedFilterType == 'Non-Consumable' && type != 'non-consumable') {
        return false;
      }

      if (_searchQuery.isNotEmpty) {
        final name = (tool['name'] ?? '').toString().toLowerCase();
        final code = (tool['code'] ?? '').toString().toLowerCase();
        if (!name.contains(_searchQuery) && !code.contains(_searchQuery)) {
          return false;
        }
      }
      return true;
    }).toList();
  }

  Future<void> _scanAssetCode() async {
    final scannedCode = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (context) => const BarcodeScannerPage()),
    );

    if (scannedCode != null && scannedCode.isNotEmpty) {
      final foundToolIndex = _tools.indexWhere(
        (t) => (t['code'] ?? '').toString().toLowerCase() == scannedCode.toLowerCase(),
      );

      if (foundToolIndex != -1) {
        final tool = _tools[foundToolIndex];
        if (mounted) {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (context) => BranchToolDetailsPage(
                tool: tool,
                branch: {
                  'id': _currentBranch!.id,
                  'name': _currentBranch!.name,
                },
                onUpdated: _fetchTools,
              ),
            ),
          );
        }
      } else {
        if (mounted) {
          final isSw = Localizations.localeOf(context).languageCode == 'sw';
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                isSw
                    ? 'Rasilimali yenye kodi "$scannedCode" haikupatikana!'
                    : 'Asset with code "$scannedCode" not found!',
              ),
              backgroundColor: Colors.red,
            ),
          );
        }
      }
    }
  }

  Color _getConditionColor(String? condition) {
    final cond = (condition ?? 'good').toLowerCase();
    if (cond == 'damaged') return Colors.orange;
    if (cond == 'lost') return Colors.red;
    return Colors.green; // good
  }

  void _openRegisterToolDialog() {
    final locale = Localizations.localeOf(context).languageCode;
    final l10n = _BranchToolsL10n(locale);

    if (_currentBranch == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(l10n.selectBranchError),
          backgroundColor: Colors.orange,
        ),
      );
      return;
    }

    final nameController = TextEditingController();
    final codeController = TextEditingController();
    final costController = TextEditingController();
    final stockController = TextEditingController(text: '0');

    final allowedShortNames = {'pcs', 'liters', 'meters', 'kg', 'box'};
    final List<Map<String, dynamic>> displayUnits = [];
    final Set<String> seenShortNames = {};

    for (var u in _localUnits) {
      final sName = (u['short_name'] ?? '').toString().trim().toLowerCase();
      if (allowedShortNames.contains(sName) &&
          !seenShortNames.contains(sName)) {
        seenShortNames.add(sName);
        displayUnits.add({'short_name': sName, 'name': u['name'] ?? sName});
      }
    }

    if (displayUnits.isEmpty) {
      displayUnits.addAll([
        {'short_name': 'pcs', 'name': 'Pcs'},
        {'short_name': 'liters', 'name': 'Liters'},
        {'short_name': 'meters', 'name': 'Meters'},
        {'short_name': 'kg', 'name': 'Kg'},
        {'short_name': 'box', 'name': 'Box'},
      ]);
    }

    String selectedType = 'consumable';
    String selectedUnit = displayUnits.first['short_name'];
    String selectedCondition = 'good';
    bool dialogLoading = false;

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return Container(
              padding: EdgeInsets.only(
                left: 20,
                right: 20,
                top: 20,
                bottom:
                    MediaQuery.of(context).viewInsets.bottom +
                    MediaQuery.of(context).padding.bottom +
                    24,
              ),
              decoration: BoxDecoration(
                color: _cardColor,
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(24),
                ),
              ),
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
                    Row(
                      children: [
                        const Icon(
                          Icons.handyman_outlined,
                          color: Color(0xFF2563EB),
                        ),
                        const SizedBox(width: 8),
                        Text(
                          l10n.registerNewTool,
                          style: TextStyle(
                            color: _textColor,
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    if (dialogLoading)
                      const SizedBox(
                        height: 200,
                        child: Center(
                          child: CircularProgressIndicator(
                            color: Color(0xFF2563EB),
                          ),
                        ),
                      )
                    else ...[
                      TextField(
                        controller: nameController,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: l10n.toolNameLabel,
                          labelStyle: TextStyle(color: _textMuted),
                          enabledBorder: UnderlineInputBorder(
                            borderSide: BorderSide(color: _dividerColor),
                          ),
                          focusedBorder: const UnderlineInputBorder(
                            borderSide: BorderSide(color: Color(0xFF2563EB)),
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: codeController,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: l10n.toolCodeLabel,
                          labelStyle: TextStyle(color: _textMuted),
                          enabledBorder: UnderlineInputBorder(
                            borderSide: BorderSide(color: _dividerColor),
                          ),
                          focusedBorder: const UnderlineInputBorder(
                            borderSide: BorderSide(color: Color(0xFF2563EB)),
                          ),
                          suffixIcon: IconButton(
                            icon: const Icon(
                              Icons.autorenew,
                              color: Color(0xFF2563EB),
                            ),
                            onPressed: () {
                              final generated =
                                  'TL-${DateTime.now().millisecondsSinceEpoch.toString().substring(7)}';
                              setDialogState(() {
                                codeController.text = generated;
                              });
                            },
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      DropdownButtonFormField<String>(
                        value: selectedType,
                        dropdownColor: _cardColor,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: l10n.toolTypeLabel,
                          labelStyle: TextStyle(color: _textMuted),
                        ),
                        items: [
                          DropdownMenuItem(
                            value: 'consumable',
                            child: Text(l10n.typeConsumable),
                          ),
                          DropdownMenuItem(
                            value: 'non-consumable',
                            child: Text(l10n.typeNonConsumable),
                          ),
                        ],
                        onChanged: (val) {
                          if (val != null) {
                            setDialogState(() {
                              selectedType = val;
                              if (selectedType == 'non-consumable') {
                                stockController.text = '1';
                              } else {
                                stockController.text = '0';
                              }
                            });
                          }
                        },
                      ),
                      const SizedBox(height: 12),
                      DropdownButtonFormField<String>(
                        value: selectedUnit,
                        dropdownColor: _cardColor,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: l10n.toolUnitLabel,
                          labelStyle: TextStyle(color: _textMuted),
                        ),
                        items:
                            displayUnits.map((u) {
                              final name =
                                  u['name'] ?? u['short_name'] ?? 'pcs';
                              final val =
                                  (u['short_name'] ?? 'pcs')
                                      .toString()
                                      .toLowerCase();
                              return DropdownMenuItem<String>(
                                value: val,
                                child: Text('$name ($val)'),
                              );
                            }).toList(),
                        onChanged: (val) {
                          if (val != null) {
                            setDialogState(() => selectedUnit = val);
                          }
                        },
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: costController,
                        keyboardType: const TextInputType.numberWithOptions(
                          decimal: true,
                        ),
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: l10n.costLabel,
                          labelStyle: TextStyle(color: _textMuted),
                          enabledBorder: UnderlineInputBorder(
                            borderSide: BorderSide(color: _dividerColor),
                          ),
                          focusedBorder: const UnderlineInputBorder(
                            borderSide: BorderSide(color: Color(0xFF2563EB)),
                          ),
                        ),
                      ),
                      if (selectedType == 'consumable') ...[
                        const SizedBox(height: 12),
                        TextField(
                          controller: stockController,
                          keyboardType: TextInputType.number,
                          style: TextStyle(color: _textColor),
                          decoration: InputDecoration(
                            labelText: l10n.stockQtyLabel,
                            labelStyle: TextStyle(color: _textMuted),
                            enabledBorder: UnderlineInputBorder(
                              borderSide: BorderSide(color: _dividerColor),
                            ),
                            focusedBorder: const UnderlineInputBorder(
                              borderSide: BorderSide(color: Color(0xFF2563EB)),
                            ),
                          ),
                        ),
                      ],
                      if (selectedType == 'non-consumable') ...[
                        const SizedBox(height: 16),
                        DropdownButtonFormField<String>(
                          value: selectedCondition,
                          dropdownColor: _cardColor,
                          style: TextStyle(color: _textColor),
                          decoration: InputDecoration(
                            labelText: l10n.conditionLabel,
                            labelStyle: TextStyle(color: _textMuted),
                          ),
                          items: [
                            DropdownMenuItem(
                              value: 'good',
                              child: Text(l10n.conditionGood),
                            ),
                            DropdownMenuItem(
                              value: 'damaged',
                              child: Text(l10n.conditionDamaged),
                            ),
                            DropdownMenuItem(
                              value: 'lost',
                              child: Text(l10n.conditionLost),
                            ),
                          ],
                          onChanged: (val) {
                            if (val != null) {
                              setDialogState(() => selectedCondition = val);
                            }
                          },
                        ),
                      ],
                      const SizedBox(height: 24),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          TextButton(
                            onPressed: () => Navigator.pop(context),
                            child: Text(
                              l10n.buttonCancel,
                              style: TextStyle(color: _textMuted),
                            ),
                          ),
                          const SizedBox(width: 8),
                          ElevatedButton(
                            onPressed: () async {
                              final name = nameController.text.trim();
                              final code = codeController.text.trim();
                              final cost =
                                  double.tryParse(costController.text.trim()) ??
                                  -1.0;
                              final stock =
                                  int.tryParse(stockController.text.trim()) ??
                                  0;

                              if (name.isEmpty || code.isEmpty || cost < 0) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(l10n.fillRequiredFields),
                                    backgroundColor: Colors.orange,
                                  ),
                                );
                                return;
                              }

                              setDialogState(() => dialogLoading = true);

                              final navigator = Navigator.of(context);
                              final messenger = ScaffoldMessenger.of(context);

                              try {
                                final result =
                                    await ProductApiService.registerBranchTool(
                                      branchId: _currentBranch!.id,
                                      name: name,
                                      code: code,
                                      type: selectedType,
                                      unit: selectedUnit,
                                      costPrice: cost,
                                      stockQuantity:
                                          selectedType == 'consumable'
                                              ? stock
                                              : 1,
                                      condition:
                                          selectedType == 'non-consumable'
                                              ? selectedCondition
                                              : 'good',
                                    );

                                if (result.isSuccess) {
                                  messenger.showSnackBar(
                                    SnackBar(
                                      content: Text(l10n.registerSuccess),
                                      backgroundColor: Colors.green,
                                    ),
                                  );
                                  navigator.pop();
                                  _fetchTools();
                                } else {
                                  setDialogState(() => dialogLoading = false);
                                  messenger.showSnackBar(
                                    SnackBar(
                                      content: Text(
                                        '${l10n.registerFailed}${result.message}',
                                      ),
                                      backgroundColor: Colors.red,
                                    ),
                                  );
                                }
                              } catch (e) {
                                setDialogState(() => dialogLoading = false);
                                messenger.showSnackBar(
                                  SnackBar(
                                    content: Text('Error: $e'),
                                    backgroundColor: Colors.red,
                                  ),
                                );
                              }
                            },
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF2563EB),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                            ),
                            child: Text(
                              l10n.buttonSave,
                              style: const TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final locale = Localizations.localeOf(context).languageCode;
    final l10n = _BranchToolsL10n(locale);
    final currencyFormatter = NumberFormat.currency(
      symbol: 'TZS ',
      decimalDigits: 0,
    );

    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _bgColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          l10n.pageTitle,
          style: TextStyle(
            color: _textColor,
            fontSize: 18,
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          IconButton(
            icon: Icon(Icons.compare_arrows, color: _textColor),
            tooltip: locale == 'sw' ? 'Uhamisho' : 'Transfers',
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => const AssetTransferPage(),
                ),
              );
            },
          ),
          IconButton(
            icon: const Icon(Icons.sync, color: Color(0xFF2563EB)),
            onPressed: _fetchTools,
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
                onRefresh: _fetchTools,
                color: const Color(0xFF2563EB),
                child: Column(
                  children: [
                    // Search and Filters
                    Padding(
                      padding: const EdgeInsets.all(16.0),
                      child: Column(
                        children: [
                          Container(
                            height: 48,
                            decoration: BoxDecoration(
                              color: _cardColor,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: _dividerColor),
                            ),
                            child: TextField(
                              controller: _searchController,
                              style: TextStyle(color: _textColor),
                              decoration: InputDecoration(
                                hintText: l10n.searchHint,
                                hintStyle: TextStyle(
                                  color: _textMuted,
                                  fontSize: 14,
                                ),
                                prefixIcon: Icon(
                                  Icons.search,
                                  color: _textMuted,
                                  size: 20,
                                ),
                                suffixIcon: IconButton(
                                  icon: const Icon(
                                    Icons.qr_code_scanner,
                                    color: Color(0xFF2563EB),
                                  ),
                                  onPressed: _scanAssetCode,
                                ),
                                border: InputBorder.none,
                                contentPadding: const EdgeInsets.symmetric(
                                  vertical: 12,
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(height: 12),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceAround,
                            children:
                                ['All', 'Consumable', 'Non-Consumable'].map((
                                  filter,
                                ) {
                                  final isSelected =
                                      _selectedFilterType == filter;
                                  final labelText =
                                      filter == 'All'
                                          ? l10n.filterAll
                                          : (filter == 'Consumable'
                                              ? l10n.filterConsumable
                                              : l10n.filterNonConsumable);
                                  return ChoiceChip(
                                    label: Text(
                                      labelText,
                                      style: TextStyle(
                                        color:
                                            isSelected
                                                ? Colors.white
                                                : _textColor,
                                        fontWeight: FontWeight.bold,
                                        fontSize: 12,
                                      ),
                                    ),
                                    selected: isSelected,
                                    selectedColor: const Color(0xFF2563EB),
                                    backgroundColor: _cardColor,
                                    checkmarkColor: Colors.white,
                                    onSelected: (bool selected) {
                                      if (selected) {
                                        setState(
                                          () => _selectedFilterType = filter,
                                        );
                                      }
                                    },
                                  );
                                }).toList(),
                          ),
                        ],
                      ),
                    ),

                    // Tools List
                    Expanded(
                      child:
                          _filteredTools.isEmpty
                              ? Center(
                                child: SingleChildScrollView(
                                  physics:
                                      const AlwaysScrollableScrollPhysics(),
                                  child: Column(
                                    mainAxisAlignment: MainAxisAlignment.center,
                                    children: [
                                      Icon(
                                        Icons.handyman_outlined,
                                        size: 48,
                                        color: _textMuted,
                                      ),
                                      const SizedBox(height: 12),
                                      Text(
                                        l10n.noToolsFound,
                                        style: TextStyle(
                                          color: _textMuted,
                                          fontSize: 14,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              )
                              : ListView.builder(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 16,
                                ),
                                itemCount: _filteredTools.length,
                                itemBuilder: (context, index) {
                                  final tool = _filteredTools[index];
                                  final name = tool['name'] ?? 'Rasilimali';
                                  final code = tool['code'] ?? 'TL-000';
                                  final type =
                                      (tool['type'] ?? 'consumable').toString();
                                  final unit = tool['unit'] ?? 'pcs';
                                  final cost =
                                      double.tryParse(
                                        tool['cost_price']?.toString() ?? '0.0',
                                      ) ??
                                      0.0;
                                  final qty =
                                      (tool['stock_quantity'] as num?)
                                          ?.toDouble() ??
                                      0.0;
                                  final condition = tool['condition'] ?? 'good';

                                  final condColor = _getConditionColor(
                                    condition,
                                  );

                                  String displayCondition =
                                      condition.toUpperCase();
                                  if (condition.toLowerCase() == 'good') {
                                    displayCondition =
                                        l10n.conditionGood.toUpperCase();
                                  }
                                  if (condition.toLowerCase() == 'damaged') {
                                    displayCondition =
                                        l10n.conditionDamaged.toUpperCase();
                                  }
                                  if (condition.toLowerCase() == 'lost') {
                                    displayCondition =
                                        l10n.conditionLost.toUpperCase();
                                  }

                                  return GestureDetector(
                                    onTap: () {
                                      Navigator.push(
                                        context,
                                        MaterialPageRoute(
                                          builder:
                                              (context) =>
                                                  BranchToolDetailsPage(
                                                    tool: tool,
                                                    branch: {
                                                      'id': _currentBranch!.id,
                                                      'name':
                                                          _currentBranch!.name,
                                                    },
                                                    onUpdated: _fetchTools,
                                                  ),
                                        ),
                                      );
                                    },
                                    child: Container(
                                      margin: const EdgeInsets.only(bottom: 12),
                                      decoration: BoxDecoration(
                                        color: _cardColor,
                                        borderRadius: BorderRadius.circular(16),
                                        border: Border.all(
                                          color: _dividerColor,
                                        ),
                                      ),
                                      child: Padding(
                                        padding: const EdgeInsets.all(16.0),
                                        child: Row(
                                          children: [
                                            Container(
                                              padding: const EdgeInsets.all(12),
                                              decoration: BoxDecoration(
                                                color:
                                                    type == 'consumable'
                                                        ? const Color(
                                                          0xFFEFF6FF,
                                                        )
                                                        : const Color(
                                                          0xFFF0FDF4,
                                                        ),
                                                shape: BoxShape.circle,
                                              ),
                                              child: Icon(
                                                type == 'consumable'
                                                    ? Icons
                                                        .shopping_bag_outlined
                                                    : Icons.build_outlined,
                                                color:
                                                    type == 'consumable'
                                                        ? const Color(
                                                          0xFF2563EB,
                                                        )
                                                        : const Color(
                                                          0xFF16A34A,
                                                        ),
                                                size: 24,
                                              ),
                                            ),
                                            const SizedBox(width: 16),
                                            Expanded(
                                              child: Column(
                                                crossAxisAlignment:
                                                    CrossAxisAlignment.start,
                                                children: [
                                                  Text(
                                                    name,
                                                    style: TextStyle(
                                                      fontSize: 15,
                                                      fontWeight:
                                                          FontWeight.bold,
                                                      color: _textColor,
                                                    ),
                                                  ),
                                                  const SizedBox(height: 4),
                                                  Text(
                                                    '${l10n.codeText}: $code | ${l10n.unitText}: $unit',
                                                    style: TextStyle(
                                                      fontSize: 12,
                                                      color: _textMuted,
                                                    ),
                                                  ),
                                                  const SizedBox(height: 4),
                                                  Text(
                                                    '${l10n.costText}: ${currencyFormatter.format(cost)}',
                                                    style: TextStyle(
                                                      fontSize: 12,
                                                      fontWeight:
                                                          FontWeight.w600,
                                                      color: _textColor,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                            Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.end,
                                              children: [
                                                if (type == 'consumable')
                                                  Container(
                                                    padding:
                                                        const EdgeInsets.symmetric(
                                                          horizontal: 8,
                                                          vertical: 4,
                                                        ),
                                                    decoration: BoxDecoration(
                                                      color: const Color(
                                                        0xFFF1F5F9,
                                                      ),
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            8,
                                                          ),
                                                    ),
                                                    child: Text(
                                                      '${l10n.stockText}: ${qty.toStringAsFixed(0)}',
                                                      style: const TextStyle(
                                                        fontSize: 11,
                                                        fontWeight:
                                                            FontWeight.bold,
                                                        color: Colors.black87,
                                                      ),
                                                    ),
                                                  ),
                                                if (type == 'non-consumable')
                                                  Container(
                                                    padding:
                                                        const EdgeInsets.symmetric(
                                                          horizontal: 8,
                                                          vertical: 4,
                                                        ),
                                                    decoration: BoxDecoration(
                                                      color: condColor
                                                          .withValues(alpha: 0.1),
                                                      borderRadius:
                                                          BorderRadius.circular(
                                                            8,
                                                          ),
                                                    ),
                                                    child: Text(
                                                      displayCondition,
                                                      style: TextStyle(
                                                        fontSize: 11,
                                                        fontWeight:
                                                            FontWeight.bold,
                                                        color: condColor,
                                                      ),
                                                    ),
                                                  ),
                                              ],
                                            ),
                                          ],
                                        ),
                                      ),
                                    ),
                                  );
                                },
                              ),
                    ),
                  ],
                ),
              ),
      floatingActionButton: FloatingActionButton(heroTag: null, 
        backgroundColor: const Color(0xFF2563EB),
        foregroundColor: Colors.white,
        shape: const CircleBorder(),
        onPressed: _openRegisterToolDialog,
        child: const Icon(Icons.add, size: 28),
      ),
    );
  }
}
