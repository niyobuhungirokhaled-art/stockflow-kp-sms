import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../services/apiservice.dart';
import '../models/branch.dart';
import '../models/business_owner.dart';

class _TransferL10n {
  final String locale;
  _TransferL10n(this.locale);

  bool get isSw => locale == 'sw';

  String get pageTitle => isSw ? 'Uhamisho wa Rasilimali' : 'Asset Transfers';
  String get tabAll => isSw ? 'Zote' : 'All';
  String get tabPending => isSw ? 'Inayosubiri' : 'Pending';
  String get tabCompleted => isSw ? 'Zilizokamilika' : 'Completed';
  String get tabRejected => isSw ? 'Zilizokataliwa' : 'Rejected';

  String get noTransfers => isSw ? 'Hakuna uhamisho uliopatikana.' : 'No transfers found.';
  String get newRequestTitle => isSw ? 'Omba Uhamisho wa Rasilimali' : 'Request Asset Transfer';
  String get selectAsset => isSw ? 'Chagua Rasilimali *' : 'Select Asset *';
  String get originBranch => isSw ? 'Kutoka Tawi *' : 'From Branch *';
  String get destinationBranch => isSw ? 'Kwenda Tawi *' : 'To Branch *';
  String get quantity => isSw ? 'Kiasi *' : 'Quantity *';
  String get notes => isSw ? 'Maelezo ya Ziada' : 'Additional Notes';
  String get notesHint => isSw ? 'Mfano: Kwa ajili ya matumizi ya dharura...' : 'E.g., For emergency use...';
  
  String get buttonCancel => isSw ? 'Ghairi' : 'Cancel';
  String get buttonSubmit => isSw ? 'Tuma Ombi' : 'Submit Request';
  String get buttonApprove => isSw ? 'Kubali' : 'Approve';
  String get buttonReject => isSw ? 'Kataa' : 'Reject';
  
  String get fillRequired => isSw ? 'Tafadhali jaza sehemu zote za lazima.' : 'Please fill in all required fields.';
  String get sameBranchError => isSw ? 'Tawi la asili na la marudio haliwezi kufanana.' : 'Origin and destination branches must be different.';
  String get submitSuccess => isSw ? 'Ombi la kuhamisha limetumwa kikamilifu!' : 'Transfer request submitted successfully!';
  String get approveSuccess => isSw ? 'Uhamisho umekubaliwa kikamilifu!' : 'Transfer approved successfully!';
  String get rejectSuccess => isSw ? 'Uhamisho umekataliwa kikamilifu!' : 'Transfer rejected successfully!';
  String get rejectReasonTitle => isSw ? 'Sababu ya Kukataa' : 'Rejection Reason';
  String get rejectReasonHint => isSw ? 'Andika sababu ya kukataa ombi hili...' : 'Enter the reason for rejection...';
  String get rejectReasonRequired => isSw ? 'Sababu ya kukataa inahitajika.' : 'Rejection reason is required.';
}

class AssetTransferPage extends StatefulWidget {
  final Map<String, dynamic>? preselectedTool;
  const AssetTransferPage({super.key, this.preselectedTool});

  @override
  State<AssetTransferPage> createState() => _AssetTransferPageState();
}

class _AssetTransferPageState extends State<AssetTransferPage> {
  bool _isLoading = true;
  List<dynamic> _transfers = [];
  List<dynamic> _branches = [];
  List<dynamic> _tools = [];
  
  BusinessOwner? _currentOwner;
  Branch? _currentBranch;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _loadInitialData();
  }

  Future<void> _loadInitialData() async {
    setState(() => _isLoading = true);
    try {
      _currentOwner = await DatabaseHelper().getOwner();
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      final branchName = prefs.getString('current_branch_name');
      if (branchId != null && branchName != null) {
        _currentBranch = await DatabaseHelper().getBranchById(branchId) ??
            Branch(
              id: branchId,
              businessId: _currentOwner?.businessId ?? 0,
              name: branchName,
              isMain: false,
              address: '',
              phone: '',
            );
      } else {
        _currentBranch = await DatabaseHelper().getBranch();
      }

      // Fetch transfers
      final transfersRes = await ProductApiService.fetchBranchToolTransfers();
      if (transfersRes.isSuccess && transfersRes.data != null) {
        final rawTransfers = transfersRes.data!['data'];
        List<dynamic> list = [];
        if (rawTransfers is List) {
          list = rawTransfers;
        } else if (rawTransfers is Map && rawTransfers['data'] is List) {
          list = rawTransfers['data'];
        }
        if (_currentBranch != null) {
          _transfers = list.where((t) =>
            t['from_branch_id'] == _currentBranch!.id ||
            t['to_branch_id'] == _currentBranch!.id
          ).toList();
        } else {
          _transfers = list;
        }
      }

      // Fetch branches
      final branchesRes = await ApiService.fetchBranches();
      _branches = branchesRes['branches'] ?? [];

      // Fetch tools for current branch
      final toolsRes = await ProductApiService.fetchBranchTools(branchId: _currentBranch?.id);
      if (toolsRes.isSuccess && toolsRes.data != null) {
        final rawTools = toolsRes.data!['data'];
        if (rawTools is List) {
          _tools = rawTools;
        } else if (rawTools is Map && rawTools['data'] is List) {
          _tools = rawTools['data'];
        } else {
          _tools = [];
        }
      }

      setState(() => _isLoading = false);

      // If preselected tool is supplied, launch sheet automatically
      if (widget.preselectedTool != null) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          _showRequestTransferBottomSheet(preselected: widget.preselectedTool);
        });
      }
    } catch (e) {
      setState(() => _isLoading = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Failed to load data: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  Future<void> _refreshTransfers() async {
    try {
      final transfersRes = await ProductApiService.fetchBranchToolTransfers();
      if (transfersRes.isSuccess && transfersRes.data != null) {
        setState(() {
          final rawTransfers = transfersRes.data!['data'];
          if (rawTransfers is List) {
            _transfers = rawTransfers;
          } else if (rawTransfers is Map && rawTransfers['data'] is List) {
            _transfers = rawTransfers['data'];
          } else {
            _transfers = [];
          }
        });
      }
    } catch (e) {
      debugPrint('Error refreshing transfers: $e');
    }
  }

  bool _canApproveOrReject(Map<String, dynamic> transfer) {
    if (_currentOwner == null) return false;
    // Business owner can do anything
    if (_currentOwner!.role == 'business_owner') return true;
    
    // Otherwise, check if destination branch matches user's current branch
    final destinationBranchId = transfer['to_branch']?['id'];
    if (destinationBranchId != null && _currentBranch != null) {
      return destinationBranchId == _currentBranch!.id;
    }
    return false;
  }

  Future<void> _handleApprove(Map<String, dynamic> transfer, _TransferL10n l10n) async {
    final messenger = ScaffoldMessenger.of(context);
    final bool? confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          l10n.buttonApprove,
          style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
        ),
        content: Text(
          l10n.isSw 
              ? 'Je, una uhakika unataka kukubali ombi hili la uhamisho?' 
              : 'Are you sure you want to approve this transfer request?',
          style: TextStyle(color: _textColor),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(l10n.buttonCancel, style: TextStyle(color: _textMuted)),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF16A34A),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            onPressed: () => Navigator.pop(context, true),
            child: Text(l10n.buttonApprove, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );

    if (confirm != true) return;

    setState(() => _isLoading = true);
    
    try {
      final res = await ProductApiService.actionBranchToolTransfer(
        transferId: transfer['id'],
        status: 'approved',
      );

      if (!mounted) return;

      if (res.isSuccess) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(l10n.approveSuccess),
            backgroundColor: Colors.green,
          ),
        );
        _loadInitialData();
      } else {
        setState(() => _isLoading = false);
        messenger.showSnackBar(
          SnackBar(
            content: Text(res.message ?? 'An error occurred'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _isLoading = false);
      messenger.showSnackBar(
        SnackBar(
          content: Text('Error: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  Future<void> _handleReject(Map<String, dynamic> transfer, _TransferL10n l10n) async {
    final reasonController = TextEditingController();
    final formKey = GlobalKey<FormState>();
    final messenger = ScaffoldMessenger.of(context);

    final bool? confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Text(
          l10n.buttonReject,
          style: TextStyle(color: Colors.red, fontWeight: FontWeight.bold),
        ),
        content: Form(
          key: formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                l10n.isSw 
                    ? 'Je, una uhakika unataka kukataa ombi hili la uhamisho?' 
                    : 'Are you sure you want to reject this transfer request?',
                style: TextStyle(color: _textColor),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: reasonController,
                style: TextStyle(color: _textColor),
                decoration: InputDecoration(
                  labelText: l10n.rejectReasonTitle,
                  labelStyle: TextStyle(color: _textMuted),
                  hintText: l10n.rejectReasonHint,
                  hintStyle: TextStyle(color: _textMuted.withAlpha(120)),
                  enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                  focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Colors.red)),
                ),
                validator: (val) {
                  if (val == null || val.trim().isEmpty) {
                    return l10n.rejectReasonRequired;
                  }
                  return null;
                },
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(l10n.buttonCancel, style: TextStyle(color: _textMuted)),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
            ),
            onPressed: () {
              if (formKey.currentState?.validate() ?? false) {
                Navigator.pop(context, true);
              }
            },
            child: Text(l10n.buttonReject, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );

    if (confirm != true) return;

    setState(() => _isLoading = true);
    
    try {
      final res = await ProductApiService.actionBranchToolTransfer(
        transferId: transfer['id'],
        status: 'rejected',
        rejectionReason: reasonController.text.trim(),
      );

      if (!mounted) return;

      if (res.isSuccess) {
        messenger.showSnackBar(
          SnackBar(
            content: Text(l10n.rejectSuccess),
            backgroundColor: Colors.green,
          ),
        );
        _loadInitialData();
      } else {
        setState(() => _isLoading = false);
        messenger.showSnackBar(
          SnackBar(
            content: Text(res.message ?? 'An error occurred'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _isLoading = false);
      messenger.showSnackBar(
        SnackBar(
          content: Text('Error: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  void _showRequestTransferBottomSheet({Map<String, dynamic>? preselected}) {
    final l10n = _TransferL10n(Localizations.localeOf(context).languageCode);
    final qtyController = TextEditingController(text: '1');
    final notesController = TextEditingController();

    int? selectedFromBranchId = _currentBranch?.id;
    int? selectedToBranchId;
    int? selectedToolId;

    // If preselected is provided, pre-fill
    if (preselected != null) {
      selectedFromBranchId = preselected['branch_id'];
      selectedToolId = preselected['id'];
    }

    // Determine active tools filtered by origin branch
    List<dynamic> filteredTools = _tools.where((t) => t['branch_id'] == selectedFromBranchId).toList();

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            final selectedTool = filteredTools.firstWhere(
              (t) => t['id'] == selectedToolId,
              orElse: () => null,
            );

            return Container(
              padding: EdgeInsets.only(
                left: 20,
                right: 20,
                top: 20,
                bottom: MediaQuery.of(context).viewInsets.bottom + MediaQuery.of(context).padding.bottom + 24,
              ),
              decoration: BoxDecoration(
                color: _cardColor,
                borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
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
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        const Icon(Icons.compare_arrows_rounded, color: Color(0xFF2563EB), size: 24),
                        const SizedBox(width: 8),
                        Text(
                          l10n.newRequestTitle,
                          style: TextStyle(color: _textColor, fontSize: 18, fontWeight: FontWeight.bold),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),

                    // From Branch Dropdown
                    DropdownButtonFormField<int>(
                      value: selectedFromBranchId,
                      dropdownColor: _cardColor,
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: l10n.originBranch,
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                      ),
                      // Disable selection if user is not superadmin/owner
                      items: _currentOwner?.role == 'business_owner'
                          ? _branches.map<DropdownMenuItem<int>>((branch) {
                              return DropdownMenuItem<int>(
                                value: branch['id'],
                                child: Text(branch['name'] ?? ''),
                              );
                            }).toList()
                          : [
                              DropdownMenuItem<int>(
                                value: _currentBranch?.id,
                                child: Text(_currentBranch?.name ?? ''),
                              )
                            ],
                      onChanged: _currentOwner?.role == 'business_owner'
                          ? (val) {
                              if (val != null) {
                                setModalState(() {
                                  selectedFromBranchId = val;
                                  // Reset selected tool since branch changed
                                  selectedToolId = null;
                                  filteredTools = _tools.where((t) => t['branch_id'] == val).toList();
                                  // Reset destination if same
                                  if (selectedToBranchId == val) {
                                    selectedToBranchId = null;
                                  }
                                });
                              }
                            }
                          : null,
                    ),
                    const SizedBox(height: 16),

                    // Asset Dropdown
                    DropdownButtonFormField<int>(
                      value: selectedToolId,
                      dropdownColor: _cardColor,
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: l10n.selectAsset,
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                      ),
                      items: filteredTools.map<DropdownMenuItem<int>>((tool) {
                        final type = tool['type'] == 'consumable' 
                            ? (l10n.isSw ? 'Stoo' : 'Consumable') 
                            : (l10n.isSw ? 'Kifaa' : 'Non-Consumable');
                        return DropdownMenuItem<int>(
                          value: tool['id'],
                          child: Text('${tool['name']} (${tool['code']}) - $type'),
                        );
                      }).toList(),
                      onChanged: (val) {
                        setModalState(() {
                          selectedToolId = val;
                          final tool = filteredTools.firstWhere((t) => t['id'] == val, orElse: () => null);
                          if (tool != null) {
                            if (tool['type'] == 'non-consumable') {
                              qtyController.text = '1';
                            }
                          }
                        });
                      },
                    ),
                    const SizedBox(height: 8),

                    // Stock Info Text
                    if (selectedTool != null) ...[
                      Padding(
                        padding: const EdgeInsets.only(left: 4),
                        child: Text(
                          selectedTool!['type'] == 'consumable'
                              ? '${l10n.isSw ? 'Kiasi Kilichopo' : 'Available Stock'}: ${(double.tryParse(selectedTool!['stock_quantity']?.toString() ?? '0') ?? 0.0).toStringAsFixed(0)} ${selectedTool!['unit'] ?? 'pcs'}'
                              : '${l10n.isSw ? 'Hali / Ubora' : 'Condition'}: ${selectedTool!['condition']?.toString().toUpperCase()}',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                            color: selectedTool!['type'] == 'consumable' && (double.tryParse(selectedTool!['stock_quantity']?.toString() ?? '0') ?? 0.0) <= 0
                                ? Colors.red
                                : Colors.green,
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                    ],

                    // To Branch Dropdown
                    DropdownButtonFormField<int>(
                      value: selectedToBranchId,
                      dropdownColor: _cardColor,
                      style: TextStyle(color: _textColor),
                      decoration: InputDecoration(
                        labelText: l10n.destinationBranch,
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                      ),
                      items: _branches
                          .where((b) => b['id'] != selectedFromBranchId)
                          .map<DropdownMenuItem<int>>((branch) {
                        return DropdownMenuItem<int>(
                          value: branch['id'],
                          child: Text(branch['name'] ?? ''),
                        );
                      }).toList(),
                      onChanged: (val) {
                        setModalState(() {
                          selectedToBranchId = val;
                        });
                      },
                    ),
                    const SizedBox(height: 16),

                    // Quantity Field (Disabled/fixed to 1 for non-consumables)
                    TextField(
                      controller: qtyController,
                      style: TextStyle(color: _textColor),
                      keyboardType: TextInputType.number,
                      enabled: selectedTool == null || selectedTool!['type'] == 'consumable',
                      decoration: InputDecoration(
                        labelText: l10n.quantity,
                        labelStyle: TextStyle(color: _textMuted),
                        enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                        focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Notes Field
                    TextField(
                      controller: notesController,
                      style: TextStyle(color: _textColor),
                      maxLines: 2,
                      decoration: InputDecoration(
                        labelText: l10n.notes,
                        labelStyle: TextStyle(color: _textMuted),
                        hintText: l10n.notesHint,
                        hintStyle: TextStyle(color: _textMuted.withAlpha(100)),
                        enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                        focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                      ),
                    ),
                    const SizedBox(height: 24),

                    // Buttons
                    Row(
                      mainAxisAlignment: MainAxisAlignment.end,
                      children: [
                        TextButton(
                          onPressed: () => Navigator.pop(context),
                          child: Text(l10n.buttonCancel, style: TextStyle(color: _textMuted)),
                        ),
                        const SizedBox(width: 12),
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF2563EB),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
                          ),
                          onPressed: () async {
                            // Validation
                            if (selectedFromBranchId == null ||
                                selectedToBranchId == null ||
                                selectedTool == null ||
                                qtyController.text.trim().isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(l10n.fillRequired),
                                  backgroundColor: Colors.orange,
                                ),
                              );
                              return;
                            }

                            final double qty = double.tryParse(qtyController.text.trim()) ?? 0.0;
                            if (qty <= 0) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(l10n.isSw ? 'Kiasi lazima kiwe kikubwa kuliko sifuri.' : 'Quantity must be greater than zero.'),
                                  backgroundColor: Colors.orange,
                                ),
                              );
                              return;
                            }

                            // Check source stock for consumables
                            if (selectedTool!['type'] == 'consumable') {
                              final double available = double.tryParse(selectedTool!['stock_quantity']?.toString() ?? '0') ?? 0.0;
                              if (qty > available) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(l10n.isSw 
                                        ? 'Hauna stoo ya kutosha. Inayopatikana: ${available.toStringAsFixed(0)}' 
                                        : 'Insufficient stock. Available: ${available.toStringAsFixed(0)}'),
                                    backgroundColor: Colors.orange,
                                  ),
                                );
                                return;
                              }
                            }

                            final navigator = Navigator.of(context);
                            final messenger = ScaffoldMessenger.of(context);

                            navigator.pop(); // Close bottom sheet
                            setState(() => _isLoading = true);

                            try {
                              final res = await ProductApiService.createBranchToolTransfer(
                                branchToolId: selectedTool!['id'],
                                fromBranchId: selectedFromBranchId!,
                                toBranchId: selectedToBranchId!,
                                quantity: qty,
                                notes: notesController.text.trim(),
                              );

                              if (!mounted) return;

                              if (res.isSuccess) {
                                messenger.showSnackBar(
                                  SnackBar(
                                    content: Text(l10n.submitSuccess),
                                    backgroundColor: Colors.green,
                                  ),
                                );
                                _loadInitialData();
                              } else {
                                setState(() => _isLoading = false);
                                messenger.showSnackBar(
                                  SnackBar(
                                    content: Text(res.message ?? 'An error occurred'),
                                    backgroundColor: Colors.red,
                                  ),
                                );
                              }
                            } catch (e) {
                              if (!mounted) return;
                              setState(() => _isLoading = false);
                              messenger.showSnackBar(
                                SnackBar(
                                  content: Text('Error: $e'),
                                  backgroundColor: Colors.red,
                                ),
                              );
                            }
                          },
                          child: Text(
                            l10n.buttonSubmit,
                            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold),
                          ),
                        ),
                      ],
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

  @override
  Widget build(BuildContext context) {
    final l10n = _TransferL10n(Localizations.localeOf(context).languageCode);

    return DefaultTabController(
      length: 4,
      child: Scaffold(
        backgroundColor: _bgColor,
        appBar: AppBar(
          title: Text(
            l10n.pageTitle,
            style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
          ),
          backgroundColor: _cardColor,
          elevation: 0,
          iconTheme: IconThemeData(color: _textColor),
          bottom: TabBar(
            labelColor: const Color(0xFF2563EB),
            unselectedLabelColor: _textMuted,
            indicatorColor: const Color(0xFF2563EB),
            indicatorWeight: 3,
            labelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
            tabs: [
              Tab(text: l10n.tabAll),
              Tab(text: l10n.tabPending),
              Tab(text: l10n.tabCompleted),
              Tab(text: l10n.tabRejected),
            ],
          ),
        ),
        body: _isLoading
            ? const Center(child: CircularProgressIndicator(color: Color(0xFF2563EB)))
            : TabBarView(
                children: [
                  _buildTransfersList(null, l10n),
                  _buildTransfersList('pending', l10n),
                  _buildTransfersList('approved', l10n),
                  _buildTransfersList('rejected', l10n),
                ],
              ),
        floatingActionButton: FloatingActionButton.extended(heroTag: null, 
          onPressed: () => _showRequestTransferBottomSheet(),
          backgroundColor: const Color(0xFF2563EB),
          foregroundColor: Colors.white,
          icon: const Icon(Icons.add),
          label: Text(
            l10n.isSw ? 'Omba Uhamisho' : 'Request Transfer',
            style: const TextStyle(fontWeight: FontWeight.bold),
          ),
        ),
      ),
    );
  }

  Widget _buildTransfersList(String? filterStatus, _TransferL10n l10n) {
    final filtered = _transfers.where((t) {
      if (filterStatus == null) return true;
      return t['status'] == filterStatus;
    }).toList();

    if (filtered.isEmpty) {
      return RefreshIndicator(
        onRefresh: _refreshTransfers,
        color: const Color(0xFF2563EB),
        child: SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: Container(
            alignment: Alignment.center,
            padding: const EdgeInsets.symmetric(vertical: 80, horizontal: 20),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.compare_arrows_rounded, size: 64, color: _textMuted.withAlpha(100)),
                const SizedBox(height: 16),
                Text(
                  l10n.noTransfers,
                  style: TextStyle(color: _textColor, fontSize: 16, fontWeight: FontWeight.bold),
                ),
              ],
            ),
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _refreshTransfers,
      color: const Color(0xFF2563EB),
      child: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: filtered.length,
        itemBuilder: (context, index) {
          final transfer = Map<String, dynamic>.from(filtered[index]);
          return _buildTransferCard(transfer, l10n);
        },
      ),
    );
  }

  Widget _buildTransferCard(Map<String, dynamic> transfer, _TransferL10n l10n) {
    final tool = transfer['branch_tool'] ?? {};
    final fromBranch = transfer['from_branch'] ?? {};
    final toBranch = transfer['to_branch'] ?? {};
    final creator = transfer['creator'] ?? {};
    
    final status = transfer['status'] ?? 'pending';
    final qty = double.tryParse(transfer['quantity']?.toString() ?? '0') ?? 0.0;
    
    final notes = transfer['notes'] ?? '';
    final reason = transfer['rejection_reason'] ?? '';
    final dateStr = transfer['created_at'] != null 
        ? DateFormat('dd MMM yyyy, HH:mm').format(DateTime.parse(transfer['created_at']))
        : '';

    Color statusColor;
    String displayStatus;
    if (status == 'approved') {
      statusColor = Colors.green;
      displayStatus = l10n.isSw ? 'ZILIZOKUBALIWA' : 'APPROVED';
    } else if (status == 'rejected') {
      statusColor = Colors.red;
      displayStatus = l10n.isSw ? 'ZILIZOKATALIWA' : 'REJECTED';
    } else {
      statusColor = Colors.orange;
      displayStatus = l10n.isSw ? 'ZINASUBIRI' : 'PENDING';
    }

    final isConsumable = tool['type'] == 'consumable';
    final canManage = status == 'pending' && _canApproveOrReject(transfer);

    return Container(
      margin: const EdgeInsets.only(bottom: 16),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withAlpha(5),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header row with Icon, Asset, and Status Badge
          Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: isConsumable 
                        ? const Color(0xFFEFF6FF)
                        : const Color(0xFFF0FDF4),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    isConsumable ? Icons.shopping_bag_outlined : Icons.build_outlined,
                    color: isConsumable ? const Color(0xFF2563EB) : const Color(0xFF16A34A),
                    size: 20,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        tool['name'] ?? 'Asset',
                        style: TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                          color: _textColor,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${tool['code'] ?? ''} | Qty: ${qty.toStringAsFixed(0)} ${tool['unit'] ?? 'pcs'}',
                        style: TextStyle(fontSize: 12, color: _textMuted),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor.withAlpha(20),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: statusColor.withAlpha(40)),
                  ),
                  child: Text(
                    displayStatus,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                      color: statusColor,
                    ),
                  ),
                ),
              ],
            ),
          ),

          // Transfer Path (From Branch -> To Branch)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: _bgColor,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: _dividerColor),
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          l10n.isSw ? 'Kutoka' : 'From',
                          style: TextStyle(fontSize: 10, color: _textMuted),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          fromBranch['name'] ?? 'N/A',
                          style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: _textColor),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                  Icon(Icons.arrow_forward_rounded, color: _textMuted.withAlpha(120), size: 20),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          l10n.isSw ? 'Kwenda' : 'To',
                          style: TextStyle(fontSize: 10, color: _textMuted),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          toBranch['name'] ?? 'N/A',
                          style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: _textColor),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),

          // Footer meta info (Requester, Notes, rejection reasons)
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (notes.isNotEmpty) ...[
                  Text(
                    '${l10n.notes}: $notes',
                    style: TextStyle(fontSize: 12, fontStyle: FontStyle.italic, color: _textColor),
                  ),
                  const SizedBox(height: 6),
                ],
                if (status == 'rejected' && reason.isNotEmpty) ...[
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: Colors.red.withAlpha(15),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: Colors.red.withAlpha(30)),
                    ),
                    child: Text(
                      '${l10n.rejectReasonTitle}: $reason',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w500, color: Colors.red),
                    ),
                  ),
                  const SizedBox(height: 6),
                ],
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      '${l10n.isSw ? 'Imeombwa na' : 'By'}: ${creator['name'] ?? 'System'}',
                      style: TextStyle(fontSize: 11, color: _textMuted),
                    ),
                    Text(
                      dateStr,
                      style: TextStyle(fontSize: 11, color: _textMuted),
                    ),
                  ],
                ),
              ],
            ),
          ),

          // Action buttons if pending & user has rights
          if (canManage) ...[
            const Divider(height: 1),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  OutlinedButton.icon(
                    onPressed: () => _handleReject(transfer, l10n),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.red,
                      side: const BorderSide(color: Colors.red),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                    ),
                    icon: const Icon(Icons.close, size: 16),
                    label: Text(l10n.buttonReject, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                  ),
                  const SizedBox(width: 12),
                  ElevatedButton.icon(
                    onPressed: () => _handleApprove(transfer, l10n),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFF16A34A),
                      foregroundColor: Colors.white,
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                      elevation: 0,
                    ),
                    icon: const Icon(Icons.check, size: 16),
                    label: Text(l10n.buttonApprove, style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }
}
