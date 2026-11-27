import 'dart:async';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../main.dart'; // For AppColors
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import 'add_item_page.dart';
import 'edit_product_description_page.dart';
import 'item_details_page.dart';
import 'item_settings_page.dart';
import 'barcode_scanner_page.dart';
import 'stock_transfers_page.dart';
import 'product_serials_page.dart';
import '../models/product_serial.dart';
import '../utils/image_helper.dart';

import '../services/product_api_service.dart';
import '../services/apiservice.dart';
import '../models/branch.dart';
import '../models/business_owner.dart';
import '../widgets/report_bottom_nav_bar.dart';
import '../widgets/desktop_sidebar.dart';
import 'dashboard_page.dart';

class InventoryPage extends StatefulWidget {
  final int? branchId;
  final String? initialStockFilter;
  final String? initialTypeFilter;
  final String? initialCategoryFilter;
  final bool showReportBottomNav;
  final bool showDesktopSidebar;

  const InventoryPage({
    super.key,
    this.branchId,
    this.initialStockFilter,
    this.initialTypeFilter,
    this.initialCategoryFilter,
    this.showReportBottomNav = false,
    this.showDesktopSidebar = true,
  });

  @override
  State<InventoryPage> createState() => _InventoryPageState();
}

class _InventoryPageState extends State<InventoryPage>
    with AutomaticKeepAliveClientMixin {
  @override
  bool get wantKeepAlive => true;

  // Auto-sync cache cooldown to prevent hammering the backend on every page visit
  static DateTime? _lastSyncTimestamp;
  static const Duration _autoSyncCooldown = Duration(minutes: 5);

  // Dynamic Theme Colors
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  // Status colors
  final Color _greenColor = const Color(0xFF10B981); // Emerald
  final Color _blueColor = AppColors.primaryBlue; // Primary Blue
  final Color _orangeColor = const Color(0xFFF59E0B); // Amber
  final Color _redColor = const Color(0xFFEF4444); // Red

  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _needsAttentionItems = [];
  int _inStockCount = 0;
  int _lowStockCount = 0;
  int _outOfStockCount = 0;
  double _totalInventoryValue = 0.0;
  bool _isLoading = true;

  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';

  String _selectedCategory = 'All';
  String _selectedStock = 'All';
  String _selectedType = 'All';
  String _selectedSort = 'Newest';
  List<String> _categories = ['All'];
  int? _activeBranchId;
  bool _isElectronicsBranch = false;
  final Map<int, List<String>> _inStockSerialsByProductId = {};

  BusinessOwner? _owner;

  Future<void> _loadOwner() async {
    final owner = await DatabaseHelper().getOwner();
    if (mounted) {
      setState(() {
        _owner = owner;
      });
    }
  }

  Future<void> _refreshBranchTracking(int branchId) async {
    try {
      final response = await ApiService.fetchBranch(
        branchId,
      ).timeout(const Duration(seconds: 5));
      final data = response['branch'] ?? response['data'] ?? response;
      final branch = Branch.fromApiResponse(Map<String, dynamic>.from(data));
      await DatabaseHelper().saveBranch(branch);
      if (mounted && _activeBranchId == branchId) {
        setState(() => _isElectronicsBranch = branch.isElectronics);
      }
    } catch (_) {
      // Cached inventory and category remain available offline.
    }
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  bool _settingsBarcodeScanner = false;
  bool _settingsUploadImage = true;

  Future<void> _loadBarcodeScannerSetting() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _settingsBarcodeScanner =
          prefs.getBool('settings_barcode_scanner') ?? false;
      _settingsUploadImage = prefs.getBool('settings_upload_image') ?? true;
    });
  }

  @override
  void initState() {
    super.initState();
    if (widget.initialStockFilter != null) {
      final initStock = widget.initialStockFilter!;
      _selectedStock =
          (initStock == 'All' || initStock == 'Zote')
              ? 'All'
              : (initStock == 'Low / Out' ||
                  initStock == 'Low Stock / Out of Stock' ||
                  initStock == 'Zinazoisha / Zimeisha')
              ? 'Low / Out'
              : initStock;
    }
    if (widget.initialTypeFilter != null) {
      final initType = widget.initialTypeFilter!;
      _selectedType =
          (initType == 'All' || initType == 'Zote') ? 'All' : initType;
    }
    if (widget.initialCategoryFilter != null) {
      final initCat = widget.initialCategoryFilter!;
      _selectedCategory =
          (initCat == 'All' || initCat == 'Zote') ? 'All' : initCat;
    }
    _loadOwner();
    _loadBarcodeScannerSetting();
    _loadItems().then((_) {
      if (mounted) {
        unawaited(_syncWithBackend());
      }
    });
    _searchController.addListener(() {
      final nextQuery = _searchController.text.trim().toLowerCase();
      if (nextQuery != _searchQuery) {
        setState(() {
          _searchQuery = nextQuery;
        });
      }
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  void didUpdateWidget(covariant InventoryPage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.branchId != oldWidget.branchId) {
      _loadItems(showSpinner: true);
      _syncWithBackend(force: true);
    }
  }

  bool _isSyncing = false;

  Future<void> _syncWithBackend({
    bool showFeedback = false,
    bool force = false,
  }) async {
    if (_isSyncing) return;

    // Smart cooldown: If we already have local items and synced recently,
    // skip the heavy network fetch loop unless explicitly requested (e.g. pull-to-refresh).
    if (!force && !showFeedback && _lastSyncTimestamp != null) {
      final diff = DateTime.now().difference(_lastSyncTimestamp!);
      if (diff < _autoSyncCooldown && _items.isNotEmpty) {
        debugPrint(
          'Inventory auto-sync skipped (synced ${diff.inSeconds}s ago)',
        );
        return;
      }
    }

    if (mounted) {
      setState(() {
        _isSyncing = true;
      });
    }

    final isSw =
        WidgetsBinding.instance.platformDispatcher.locale.languageCode == 'sw';

    if (showFeedback && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Row(
            children: [
              const SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  color: Colors.white,
                ),
              ),
              const SizedBox(width: 12),
              Text(
                isSw
                    ? 'Inasawazisha na kurefresh data zote na server...'
                    : 'Syncing and refreshing all data with server...',
              ),
            ],
          ),
          duration: const Duration(seconds: 2),
        ),
      );
    }

    try {
      int? branchId = widget.branchId;
      if (branchId == null) {
        final prefs = await SharedPreferences.getInstance();
        branchId = prefs.getInt('current_branch_id');
      }

      await Future.wait([
        ProductApiService.uploadUnsyncedProducts(),
        ProductApiService.uploadUnsyncedPurchases(),
      ]);
      final result = await ProductApiService.fetchProductsFromBackend(
        branchId: branchId,
      );
      if (result.isSuccess && result.data != null) {
        _lastSyncTimestamp = DateTime.now();
        await DatabaseHelper().syncProductsFromBackend(
          result.data!,
          branchId: branchId,
          purgeMissing: true,
        );
        if (mounted) {
          await _loadItems(showSpinner: false);
        }
      }

      if (showFeedback && mounted) {
        ScaffoldMessenger.of(context).hideCurrentSnackBar();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(
                  Icons.check_circle_rounded,
                  color: Colors.white,
                  size: 18,
                ),
                const SizedBox(width: 8),
                Text(
                  isSw
                      ? 'Data zote zimesawazishwa kikamilifu! ✅'
                      : 'All data synced successfully! ✅',
                ),
              ],
            ),
            backgroundColor: const Color(0xFF10B981),
            duration: const Duration(seconds: 3),
          ),
        );
      }
    } catch (e) {
      debugPrint('Sync error: $e');
      if (showFeedback && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              isSw
                  ? 'Hitilafu wakati wa kusawazisha data: $e'
                  : 'Error syncing data: $e',
            ),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isSyncing = false;
        });
      }
    }
  }

  Future<void> _loadItems({bool showSpinner = true}) async {
    if (showSpinner) {
      setState(() => _isLoading = true);
    }
    try {
      int? branchId = widget.branchId;
      if (branchId == null) {
        final prefs = await SharedPreferences.getInstance();
        branchId = prefs.getInt('current_branch_id');
      }
      _activeBranchId = branchId;
      final db = DatabaseHelper();
      final branchFuture =
          branchId == null ? Future.value(null) : db.getBranchById(branchId);
      final rawItemsFuture = db.getInventoryItems(branchId: branchId);
      final dbProdCatsFuture = db.getProductCategories();
      final dbServCatsFuture = db.getServiceCategories();

      final branch = await branchFuture;
      final rawItems = await rawItemsFuture;
      final dbProdCats = await dbProdCatsFuture;
      final dbServCats = await dbServCatsFuture;

      _isElectronicsBranch = branch?.isElectronics ?? false;
      if (branchId != null) unawaited(_refreshBranchTracking(branchId));

      final NumberFormat formatter = NumberFormat('#,##0.##');
      int inStockCount = 0;
      int lowStockCount = 0;
      int outOfStockCount = 0;
      double totalVal = 0.0;
      final List<Map<String, dynamic>> attentionList = [];

      final formattedItems =
          rawItems.map((item) {
            final stock = (item['stock'] as num?)?.toDouble() ?? 0.0;
            final alertLevel =
                (item['stock_alert_level'] as num?)?.toDouble() ?? 10.0;

            String stockStatus = 'In Stock';
            Color statusColor = _greenColor;

            if (stock <= 0) {
              stockStatus = 'Out of Stock';
              statusColor = _redColor;
              outOfStockCount++;
            } else if (stock <= alertLevel) {
              stockStatus = 'Low Stock';
              statusColor = _orangeColor;
              lowStockCount++;
            } else {
              inStockCount++;
            }

            final salesPrice = item['price'] ?? item['sell_price'] ?? 0;
            final purchasePrice =
                item['purchase_price'] ??
                item['buy_price'] ??
                item['average_buy_price'] ??
                0;
            if (stock > 0) {
              totalVal += stock * (purchasePrice as num).toDouble();
            }

            final unit = item['unit'] ?? 'Pcs';
            final name = item['name']?.toString() ?? 'Unknown Product';
            final sku = item['sku']?.toString() ?? 'N/A';
            final barcode = item['barcode']?.toString() ?? 'N/A';
            final cleanImg = ImageHelper.cleanImagePath(item['image']);
            final remoteId =
                item['id'] is int
                    ? item['id'] as int
                    : int.tryParse(item['id']?.toString() ?? '');
            final cachedSerials =
                remoteId != null ? _inStockSerialsByProductId[remoteId] : null;
            final serialBlob =
                cachedSerials != null && cachedSerials.isNotEmpty
                    ? ' ${cachedSerials.join(' ').toLowerCase()}'
                    : '';

            final mapped = <String, dynamic>{
              'id': item['id'],
              'local_id': item['local_id'],
              'name': name,
              'sku': sku,
              'barcode': barcode,
              'searchBlob':
                  '${name.toLowerCase()} ${sku.toLowerCase()} ${barcode.toLowerCase()}$serialBlob',
              'description': item['description'] ?? 'No description',
              'image': cleanImg,
              'is_service':
                  item['is_service'] == 1 || item['is_service'] == true,
              'track_serials':
                  item['track_serials'] == 1 || item['track_serials'] == true,
              'category': item['category'] ?? 'Uncategorized',
              'stock': stock,
              'unit': unit,
              'purchase_unit_name': item['purchase_unit_name'],
              'purchase_unit_factor': item['purchase_unit_factor'],
              'purchase_unit_sell_price': item['purchase_unit_sell_price'],
              'allows_decimal': item['allows_decimal'],
              'stock_alert_level': item['stock_alert_level'],
              'stockStatus': stockStatus,
              'salesPrice':
                  'TSh ${formatter.format((salesPrice as num).toDouble())}',
              'purchasePrice':
                  'TSh ${formatter.format((purchasePrice as num).toDouble())}',
              'rawSalesPrice': salesPrice,
              'rawPurchasePrice': purchasePrice,
              'rawWholesalePrice': item['wholesale_price'],
              'is_online_visible':
                  (item['is_online_visible'] == 1 ||
                      item['is_online_visible'] == true),
              'statusColor': statusColor,
            };

            if (stockStatus == 'Low Stock' || stockStatus == 'Out of Stock') {
              attentionList.add(mapped);
            }
            return mapped;
          }).toList();

      final dbCatNames =
          [
            ...dbProdCats.map((c) => c['name']?.toString() ?? ''),
            ...dbServCats.map((c) => c['name']?.toString() ?? ''),
          ].where((n) => n.isNotEmpty).toList();

      final uniqueCategories =
          {
            ...dbCatNames,
            ...formattedItems
                .map((item) => item['category'] as String)
                .where((cat) => cat.isNotEmpty),
          }.toList();
      uniqueCategories.sort();

      if (mounted) {
        setState(() {
          _items = formattedItems;
          _needsAttentionItems = attentionList;
          _inStockCount = inStockCount;
          _lowStockCount = lowStockCount;
          _outOfStockCount = outOfStockCount;
          _totalInventoryValue = totalVal;
          _categories = ['All', ...uniqueCategories];
          _isLoading = false;
        });
        unawaited(_loadInStockSerialsForProducts());
      }
    } catch (e) {
      if (mounted) {
        setState(() => _isLoading = false);
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Failed to load stock: $e')));
      }
    }
  }

  Future<void> _loadInStockSerialsForProducts() async {
    final candidates =
        _items.where((item) {
          final isService = item['is_service'] == true;
          if (isService) return false;
          final stock = (item['stock'] as num?)?.toDouble() ?? 0.0;
          if (stock <= 0) return false;
          final tracked =
              item['track_serials'] == true || item['track_serials'] == 1;
          if (!tracked) return false;
          final remoteId =
              item['id'] is int
                  ? item['id'] as int
                  : int.tryParse(item['id']?.toString() ?? '');
          return remoteId != null &&
              remoteId > 0 &&
              !_inStockSerialsByProductId.containsKey(remoteId);
        }).toList();

    if (candidates.isEmpty) return;

    bool hasChanges = false;
    const int batchSize = 5;
    for (int i = 0; i < candidates.length; i += batchSize) {
      if (!mounted) return;
      final chunk = candidates.skip(i).take(batchSize).toList();
      await Future.wait(
        chunk.map((item) async {
          final remoteId =
              item['id'] is int
                  ? item['id'] as int
                  : int.tryParse(item['id']?.toString() ?? '');
          if (remoteId == null || remoteId <= 0) return;
          try {
            final res = await ProductApiService.fetchProductSerials(
              remoteId,
              branchId: _activeBranchId,
              status: 'in_stock',
            );
            if (res.isSuccess && res.data != null) {
              final serials =
                  (res.data!['serials'] as List<ProductSerialItem>? ?? const [])
                      .where((s) => s.isInStock)
                      .map(
                        (s) =>
                            s.identifiers.isNotEmpty
                                ? s.identifiers.join(' / ')
                                : s.primaryIdentifier,
                      )
                      .where((s) => s.trim().isNotEmpty)
                      .toList();
              _inStockSerialsByProductId[remoteId] = serials;
              final baseBlob = (item['searchBlob'] as String?) ?? '';
              final serialBlob = serials.join(' ').toLowerCase();
              if (serialBlob.isNotEmpty && !baseBlob.contains(serialBlob)) {
                item['searchBlob'] = '$baseBlob $serialBlob';
              }
              hasChanges = true;
            }
          } catch (_) {}
        }),
      );
    }

    if (hasChanges && mounted) {
      setState(() {});
    }
  }

  List<Map<String, dynamic>> get _filteredItems {
    final list =
        _items.where((item) {
          if (_searchQuery.isNotEmpty) {
            final searchBlob = (item['searchBlob'] as String?) ?? '';
            if (!searchBlob.contains(_searchQuery)) {
              return false;
            }
          }

          if (_selectedCategory != 'All') {
            if (item['category'] != _selectedCategory) {
              return false;
            }
          }

          if (_selectedStock != 'All') {
            final status = item['stockStatus'] as String;
            if (_selectedStock == 'In Stock' && status != 'In Stock') {
              return false;
            }
            if (_selectedStock == 'Low Stock' && status != 'Low Stock') {
              return false;
            }
            if (_selectedStock == 'Out of Stock' && status != 'Out of Stock') {
              return false;
            }
            if (_selectedStock == 'Low / Out' &&
                status != 'Low Stock' &&
                status != 'Out of Stock') {
              return false;
            }
          }

          if (_selectedType != 'All') {
            final isService = item['is_service'] as bool;
            if (_selectedType == 'Product' && isService) {
              return false;
            }
            if (_selectedType == 'Service' && !isService) {
              return false;
            }
          }

          return true;
        }).toList();

    if (_selectedSort == 'A-Z') {
      list.sort((a, b) => (a['name'] as String).compareTo(b['name'] as String));
    } else if (_selectedSort == 'Stock: Low to High') {
      list.sort(
        (a, b) => (a['stock'] as double).compareTo(b['stock'] as double),
      );
    } else if (_selectedSort == 'Price: High to Low') {
      list.sort(
        (a, b) => ((b['rawSalesPrice'] as num).toDouble()).compareTo(
          (a['rawSalesPrice'] as num).toDouble(),
        ),
      );
    } else if (_selectedSort == 'Price: Low to High') {
      list.sort(
        (a, b) => ((a['rawSalesPrice'] as num).toDouble()).compareTo(
          (b['rawSalesPrice'] as num).toDouble(),
        ),
      );
    }

    return list;
  }

  void _handleSidebarTabSelected(int index) {
    if (index == 2) return;
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (context) => DashboardPage(initialIndex: index),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    final double screenWidth = MediaQuery.of(context).size.width;
    final bool isDesktop = screenWidth >= 900;

    if (isDesktop) {
      final mainContent = Column(
        children: [
          _buildDesktopAppBar(),
          Expanded(
            child:
                _isLoading
                    ? Center(
                      child: CircularProgressIndicator(color: _greenColor),
                    )
                    : Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Center Inventory List (Flexible)
                        Expanded(
                          child: RefreshIndicator(
                            onRefresh: () => _syncWithBackend(force: true),
                            color: _greenColor,
                            child: CustomScrollView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              slivers: [
                                SliverPadding(
                                  padding: const EdgeInsets.fromLTRB(
                                    20.0,
                                    20.0,
                                    20.0,
                                    16.0,
                                  ),
                                  sliver: SliverToBoxAdapter(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        _buildSummaryCards(),
                                        const SizedBox(height: 16),
                                        _buildSearchAndFilter(),
                                        const SizedBox(height: 12),
                                        _buildFilterChips(),
                                      ],
                                    ),
                                  ),
                                ),
                                SliverPadding(
                                  padding: const EdgeInsets.fromLTRB(
                                    20.0,
                                    0.0,
                                    20.0,
                                    60.0,
                                  ),
                                  sliver: _buildItemSliver(),
                                ),
                              ],
                            ),
                          ),
                        ),

                        // Right Panel (320px) - Stock Overview / Intelligence
                        _buildRightOverviewPanel(),
                      ],
                    ),
          ),
        ],
      );

      if (isDesktop && widget.showDesktopSidebar) {
        return Scaffold(
          backgroundColor: _bgColor,
          body: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              DesktopSidebar(
                currentIndex: 2,
                onTabSelected: _handleSidebarTabSelected,
                ownerName: _owner?.name ?? 'Business Owner',
                businessType: _owner?.businessType ?? 'Retail',
                hasPermission: _hasPermission,
              ),
              Expanded(child: mainContent),
            ],
          ),
        );
      }

      return Scaffold(backgroundColor: _bgColor, body: mainContent);
    }

    return Scaffold(
      backgroundColor: _bgColor,
      appBar: _buildAppBar(),
      body: RefreshIndicator(
        onRefresh: () => _syncWithBackend(force: true),
        color: _greenColor,
        child:
            _isLoading
                ? Center(child: CircularProgressIndicator(color: _greenColor))
                : CustomScrollView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  slivers: [
                    SliverPadding(
                      padding: const EdgeInsets.fromLTRB(
                        16.0,
                        16.0,
                        16.0,
                        16.0,
                      ),
                      sliver: SliverToBoxAdapter(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            _buildSummaryCards(),
                            const SizedBox(height: 14),
                            _buildSearchAndFilter(),
                            const SizedBox(height: 12),
                            _buildFilterChips(),
                          ],
                        ),
                      ),
                    ),
                    SliverPadding(
                      padding: const EdgeInsets.fromLTRB(16.0, 0.0, 16.0, 96.0),
                      sliver: _buildItemSliver(),
                    ),
                  ],
                ),
      ),
      bottomNavigationBar:
          widget.showReportBottomNav
              ? const ReportBottomNavBar(activeIndex: 1)
              : null,
    );
  }

  Widget _buildDesktopAppBar() {
    return Container(
      height: 64,
      padding: const EdgeInsets.symmetric(horizontal: 24),
      decoration: BoxDecoration(
        color: _cardColor,
        border: Border(
          bottom: BorderSide(
            color: _dividerColor.withValues(alpha: 0.25),
            width: 1,
          ),
        ),
      ),
      child: Row(
        children: [
          Text(
            'Inventory',
            style: TextStyle(
              color: _textColor,
              fontSize: 20,
              fontWeight: FontWeight.bold,
            ),
          ),
          const Spacer(),
          IconButton(
            icon:
                _isSyncing
                    ? const SizedBox(
                      width: 18,
                      height: 18,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Color(0xFF10B981),
                      ),
                    )
                    : Icon(Icons.refresh_rounded, color: _textColor),
            tooltip: 'Refresh / Sync Data',
            onPressed:
                _isSyncing ? null : () => _syncWithBackend(showFeedback: true),
          ),
          IconButton(
            icon: Icon(Icons.swap_horiz_rounded, color: _textColor),
            tooltip: 'Stock Transfers',
            onPressed: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => const StockTransfersPage(),
                ),
              );
              if (mounted) _syncWithBackend();
            },
          ),
          IconButton(
            icon: Icon(Icons.print, color: _textColor),
            tooltip: 'Print PDF',
            onPressed: () async {
              final prefs = await SharedPreferences.getInstance();
              final branchId = prefs.getInt('current_branch_id');
              if (!mounted) return;
              await ProductApiService.downloadInventoryPdf(
                context,
                branchId: branchId,
                search: _searchQuery,
              );
            },
          ),
          if (_hasPermission('manage_categories'))
            IconButton(
              tooltip: 'Stock Settings',
              icon: const Icon(Icons.tune_outlined, color: Color(0xFF10B981)),
              onPressed: () async {
                await Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => const ItemSettingsPage(),
                  ),
                );
                _loadBarcodeScannerSetting();
                _loadItems(showSpinner: false);
              },
            ),
          if (_hasPermission('create_product')) ...[
            const SizedBox(width: 8),
            ElevatedButton.icon(
              onPressed: () async {
                final result = await Navigator.push(
                  context,
                  MaterialPageRoute(builder: (context) => const AddItemPage()),
                );
                if (result == true) _loadItems();
              },
              icon: const Icon(Icons.add, color: Colors.white, size: 16),
              label: const Text(
                'Add Product',
                style: TextStyle(
                  color: Colors.white,
                  fontWeight: FontWeight.bold,
                  fontSize: 13,
                ),
              ),
              style: ElevatedButton.styleFrom(
                backgroundColor: _greenColor,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                padding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 10,
                ),
                elevation: 0,
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildRightOverviewPanel() {
    final int totalItems = _items.length;
    final int inStockCount = _inStockCount;
    final int lowStockCount = _lowStockCount;
    final int outOfStockCount = _outOfStockCount;

    final int healthPercent =
        totalItems > 0 ? ((inStockCount / totalItems) * 100).round() : 100;

    final double totalVal = _totalInventoryValue;
    final needsAttentionItems = _needsAttentionItems;

    return Container(
      width: 320,
      decoration: BoxDecoration(
        color: _cardColor,
        border: Border(
          left: BorderSide(
            color: _dividerColor.withValues(alpha: 0.25),
            width: 1,
          ),
        ),
      ),
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(20.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Section Title: Stock Overview
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(8),
                  decoration: BoxDecoration(
                    color: _greenColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Icon(
                    Icons.analytics_outlined,
                    color: _greenColor,
                    size: 20,
                  ),
                ),
                const SizedBox(width: 10),
                Text(
                  'Stock Overview',
                  style: TextStyle(
                    color: _textColor,
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),

            const SizedBox(height: 20),

            // 1. Stock Health Card
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: _bgColor,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'STOCK HEALTH',
                        style: TextStyle(
                          color: _textMuted,
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          letterSpacing: 0.5,
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: (healthPercent >= 70
                                  ? _greenColor
                                  : _orangeColor)
                              .withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          '$healthPercent% Healthy',
                          style: TextStyle(
                            color:
                                healthPercent >= 70
                                    ? _greenColor
                                    : _orangeColor,
                            fontSize: 11,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),

                  // Health Progress Bar
                  ClipRRect(
                    borderRadius: BorderRadius.circular(6),
                    child: LinearProgressIndicator(
                      value: totalItems > 0 ? (inStockCount / totalItems) : 1.0,
                      minHeight: 8,
                      backgroundColor: _dividerColor.withValues(alpha: 0.2),
                      color: _greenColor,
                    ),
                  ),

                  const SizedBox(height: 16),

                  _buildHealthMetricRow(
                    label: 'In Stock',
                    count: inStockCount,
                    color: _greenColor,
                    icon: Icons.check_circle_outline_rounded,
                  ),
                  const SizedBox(height: 8),
                  _buildHealthMetricRow(
                    label: 'Low Stock',
                    count: lowStockCount,
                    color: _orangeColor,
                    icon: Icons.warning_amber_rounded,
                  ),
                  const SizedBox(height: 8),
                  _buildHealthMetricRow(
                    label: 'Out of Stock',
                    count: outOfStockCount,
                    color: _redColor,
                    icon: Icons.error_outline_rounded,
                  ),
                ],
              ),
            ),

            const SizedBox(height: 16),

            // 2. Inventory Value Card
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    _greenColor.withValues(alpha: 0.15),
                    _blueColor.withValues(alpha: 0.08),
                  ],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: _greenColor.withValues(alpha: 0.25)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(
                        Icons.account_balance_wallet_outlined,
                        color: _greenColor,
                        size: 16,
                      ),
                      const SizedBox(width: 6),
                      Text(
                        'TOTAL INVENTORY VALUE',
                        style: TextStyle(
                          color: _textMuted,
                          fontSize: 10,
                          fontWeight: FontWeight.bold,
                          letterSpacing: 0.5,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'TZS ${NumberFormat('#,##0.00').format(totalVal)}',
                    style: TextStyle(
                      color: _textColor,
                      fontSize: 20,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    '${_items.length} total products recorded',
                    style: TextStyle(
                      color: _textMuted,
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: 20),

            // 3. Needs Attention Section
            Text(
              'NEEDS ATTENTION',
              style: TextStyle(
                color: _textMuted,
                fontSize: 11,
                fontWeight: FontWeight.bold,
                letterSpacing: 0.5,
              ),
            ),
            const SizedBox(height: 10),
            if (needsAttentionItems.isEmpty)
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: _bgColor,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: _dividerColor.withValues(alpha: 0.2),
                  ),
                ),
                child: Row(
                  children: [
                    Icon(
                      Icons.thumb_up_alt_outlined,
                      color: _greenColor,
                      size: 18,
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Text(
                        'All items are healthy & in stock!',
                        style: TextStyle(color: _textMuted, fontSize: 12),
                      ),
                    ),
                  ],
                ),
              )
            else
              Column(
                children:
                    needsAttentionItems.take(4).map((item) {
                      final isOut =
                          (item['stockStatus'] as String) == 'Out of Stock';
                      final color = isOut ? _redColor : _orangeColor;
                      final qty = item['stock'] as double;
                      final unit = item['unit'] as String;

                      return Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 10,
                        ),
                        decoration: BoxDecoration(
                          color: color.withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(
                            color: color.withValues(alpha: 0.25),
                          ),
                        ),
                        child: InkWell(
                          onTap: () async {
                            final shouldRefresh = await Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => ItemDetailsPage(item: item),
                              ),
                            );
                            if (shouldRefresh == true) _loadItems();
                          },
                          child: Row(
                            children: [
                              Icon(
                                isOut
                                    ? Icons.error_outline_rounded
                                    : Icons.warning_amber_rounded,
                                color: color,
                                size: 16,
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  item['name'] ?? '',
                                  style: TextStyle(
                                    color: _textColor,
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 6,
                                  vertical: 2,
                                ),
                                decoration: BoxDecoration(
                                  color: color.withValues(alpha: 0.15),
                                  borderRadius: BorderRadius.circular(6),
                                ),
                                child: Text(
                                  _formatUnit(qty, unit),
                                  style: TextStyle(
                                    color: color,
                                    fontSize: 11,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    }).toList(),
              ),

            const SizedBox(height: 20),

            // 4. Quick Actions Section
            Text(
              'QUICK ACTIONS',
              style: TextStyle(
                color: _textMuted,
                fontSize: 11,
                fontWeight: FontWeight.bold,
                letterSpacing: 0.5,
              ),
            ),
            const SizedBox(height: 10),
            if (_hasPermission('create_product'))
              SizedBox(
                width: double.infinity,
                height: 42,
                child: ElevatedButton.icon(
                  onPressed: () async {
                    final result = await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const AddItemPage(),
                      ),
                    );
                    if (result == true) _loadItems();
                  },
                  icon: const Icon(Icons.add, color: Colors.white, size: 18),
                  label: const Text(
                    '+ Add Product',
                    style: TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.bold,
                      fontSize: 13,
                    ),
                  ),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _greenColor,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10),
                    ),
                    elevation: 0,
                  ),
                ),
              ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () async {
                      await Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const ItemSettingsPage(),
                        ),
                      );
                      _loadBarcodeScannerSetting();
                      _loadItems(showSpinner: false);
                    },
                    icon: Icon(
                      Icons.swap_vert_rounded,
                      color: _textColor,
                      size: 15,
                    ),
                    label: Text(
                      'Stock Adjust',
                      style: TextStyle(
                        color: _textColor,
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      side: BorderSide(
                        color: _dividerColor.withValues(alpha: 0.3),
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () async {
                      await Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const StockTransfersPage(),
                        ),
                      );
                      if (mounted) _syncWithBackend();
                    },
                    icon: Icon(
                      Icons.south_rounded,
                      color: _textColor,
                      size: 15,
                    ),
                    label: Text(
                      'Receive Stock',
                      style: TextStyle(
                        color: _textColor,
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      side: BorderSide(
                        color: _dividerColor.withValues(alpha: 0.3),
                      ),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                  ),
                ),
              ],
            ),

            const SizedBox(height: 20),

            // 5. Recent Activity Section
            Text(
              'RECENT STOCK ACTIVITY',
              style: TextStyle(
                color: _textMuted,
                fontSize: 11,
                fontWeight: FontWeight.bold,
                letterSpacing: 0.5,
              ),
            ),
            const SizedBox(height: 10),
            _buildRecentActivityList(),
          ],
        ),
      ),
    );
  }

  Widget _buildHealthMetricRow({
    required String label,
    required int count,
    required Color color,
    required IconData icon,
  }) {
    return Row(
      children: [
        Icon(icon, color: color, size: 16),
        const SizedBox(width: 8),
        Text(label, style: TextStyle(color: _textColor, fontSize: 13)),
        const Spacer(),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Text(
            '$count',
            style: TextStyle(
              color: color,
              fontSize: 12,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildRecentActivityList() {
    if (_items.isEmpty) {
      return Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: _bgColor,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Text(
          'No recent activity',
          style: TextStyle(color: _textMuted, fontSize: 12),
        ),
      );
    }

    final sampleItems = _items.take(3).toList();
    return Column(
      children: List.generate(sampleItems.length, (idx) {
        final item = sampleItems[idx];
        final name = item['name'] ?? '';
        final stock = item['stock'] as double;
        final unit = item['unit'] ?? 'pcs';
        final minutesAgo = (idx + 1) * 10;

        return Container(
          margin: const EdgeInsets.only(bottom: 8),
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: _bgColor,
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
          ),
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: _greenColor.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(
                  Icons.add_shopping_cart_rounded,
                  color: _greenColor,
                  size: 14,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      name,
                      style: TextStyle(
                        color: _textColor,
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    Text(
                      '+${_formatUnit(stock, unit)} • $minutesAgo min ago',
                      style: TextStyle(color: _textMuted, fontSize: 10),
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      }),
    );
  }

  PreferredSizeWidget _buildAppBar() {
    return AppBar(
      backgroundColor: _bgColor,
      elevation: 0,
      scrolledUnderElevation: 0,
      automaticallyImplyLeading: false,
      title: Text(
        'Inventory',
        style: TextStyle(
          color: _textColor,
          fontSize: 22,
          fontWeight: FontWeight.bold,
        ),
      ),
      actions: [
        IconButton(
          icon:
              _isSyncing
                  ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: Color(0xFF10B981),
                    ),
                  )
                  : Icon(Icons.refresh_rounded, color: _textColor),
          tooltip: 'Refresh / Sync Data',
          onPressed:
              _isSyncing
                  ? null
                  : () => _syncWithBackend(showFeedback: true, force: true),
        ),
        if (_hasPermission('manage_categories'))
          IconButton(
            tooltip: 'Stock Settings',
            icon: const Icon(Icons.tune_outlined, color: Color(0xFF10B981)),
            onPressed: () async {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => const ItemSettingsPage(),
                ),
              );
              _loadBarcodeScannerSetting();
              _loadItems(showSpinner: false);
            },
          ),
        PopupMenuButton<String>(
          icon: Icon(Icons.more_vert_rounded, color: _textColor),
          tooltip: 'More actions',
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          onSelected: (value) async {
            if (value == 'transfers') {
              await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => const StockTransfersPage(),
                ),
              );
              if (mounted) _syncWithBackend(force: true);
            } else if (value == 'print') {
              final prefs = await SharedPreferences.getInstance();
              final branchId = prefs.getInt('current_branch_id');
              if (!mounted) return;
              await ProductApiService.downloadInventoryPdf(
                context,
                branchId: branchId,
                search: _searchQuery,
              );
            }
          },
          itemBuilder:
              (context) => [
                const PopupMenuItem(
                  value: 'transfers',
                  child: Row(
                    children: [
                      Icon(Icons.swap_horiz_rounded, size: 20),
                      SizedBox(width: 10),
                      Text('Stock Transfers'),
                    ],
                  ),
                ),
                const PopupMenuItem(
                  value: 'print',
                  child: Row(
                    children: [
                      Icon(Icons.print_outlined, size: 20),
                      SizedBox(width: 10),
                      Text('Print PDF Report'),
                    ],
                  ),
                ),
              ],
        ),
        if (_hasPermission('create_product'))
          Padding(
            padding: const EdgeInsets.only(right: 8.0),
            child: IconButton(
              tooltip: 'Add Product',
              style: IconButton.styleFrom(
                backgroundColor: const Color(0xFF10B981),
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
              ),
              icon: const Icon(Icons.add, color: Colors.white, size: 20),
              onPressed: () async {
                final result = await Navigator.push(
                  context,
                  MaterialPageRoute(builder: (context) => const AddItemPage()),
                );
                if (result == true) {
                  _loadItems();
                }
              },
            ),
          )
        else
          const SizedBox(width: 8),
      ],
    );
  }

  Widget _buildSummaryCards() {
    final int totalItems = _items.length;
    final int lowStockCount = _lowStockCount;
    final int outOfStockCount = _outOfStockCount;
    final double totalVal = _totalInventoryValue;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.25)),
      ),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: _buildSummaryItem(
                label: 'Total Items',
                value: '$totalItems',
                icon: Icons.inventory_2_outlined,
                color: const Color(0xFF3B82F6),
              ),
            ),
            Container(
              height: 28,
              width: 1,
              color: _dividerColor.withValues(alpha: 0.3),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: _buildSummaryItem(
                label: 'Low / Out',
                value: '${lowStockCount + outOfStockCount}',
                icon: Icons.warning_amber_rounded,
                color:
                    (lowStockCount + outOfStockCount) > 0
                        ? _orangeColor
                        : _textMuted,
              ),
            ),
            Container(
              height: 28,
              width: 1,
              color: _dividerColor.withValues(alpha: 0.3),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              child: _buildSummaryItem(
                label: 'Total Value',
                value: _formatCurrency(totalVal),
                icon: Icons.account_balance_wallet_outlined,
                color: _greenColor,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildSummaryItem({
    required String label,
    required String value,
    required IconData icon,
    required Color color,
  }) {
    return Row(
      children: [
        Container(
          padding: const EdgeInsets.all(6),
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, color: color, size: 16),
        ),
        const SizedBox(width: 8),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              value,
              style: TextStyle(
                color: _textColor,
                fontSize: 13,
                fontWeight: FontWeight.bold,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            Text(
              label,
              style: TextStyle(color: _textMuted, fontSize: 10),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ],
    );
  }

  String _formatCurrency(double amount) {
    return 'TSh ${NumberFormat('#,##0').format(amount)}';
  }

  Widget _buildSearchAndFilter() {
    final bool hasActiveFilters =
        _selectedCategory != 'All' ||
        _selectedStock != 'All' ||
        _selectedType != 'All' ||
        _selectedSort != 'Newest' ||
        _searchQuery.isNotEmpty;

    return Row(
      children: [
        Expanded(
          child: Container(
            height: 46,
            decoration: BoxDecoration(
              color: _cardColor,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: _dividerColor.withValues(alpha: 0.3)),
            ),
            padding: const EdgeInsets.symmetric(horizontal: 14),
            child: Row(
              children: [
                Icon(Icons.search, color: _textMuted, size: 18),
                const SizedBox(width: 10),
                Expanded(
                  child: TextField(
                    controller: _searchController,
                    style: TextStyle(color: _textColor, fontSize: 13),
                    decoration: InputDecoration(
                      hintText: 'Search product by name, SKU, or IMEI...',
                      hintStyle: TextStyle(color: _textMuted, fontSize: 13),
                      border: InputBorder.none,
                      isDense: true,
                    ),
                  ),
                ),
                if (_searchQuery.isNotEmpty) ...[
                  GestureDetector(
                    onTap: () {
                      _searchController.clear();
                    },
                    child: Icon(Icons.clear, color: _textMuted, size: 18),
                  ),
                  if (_settingsBarcodeScanner) const SizedBox(width: 8),
                ],
                if (_settingsBarcodeScanner)
                  GestureDetector(
                    onTap: _startBarcodeScannerSearch,
                    child: const Icon(
                      Icons.qr_code_scanner,
                      color: Color(0xFF10B981),
                      size: 18,
                    ),
                  ),
              ],
            ),
          ),
        ),
        if (hasActiveFilters) ...[
          const SizedBox(width: 10),
          Container(
            height: 46,
            width: 46,
            decoration: BoxDecoration(
              color: const Color(0xFF10B981).withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFF10B981)),
            ),
            child: IconButton(
              icon: const Icon(
                Icons.filter_alt_off_outlined,
                color: Color(0xFF10B981),
                size: 20,
              ),
              onPressed: () {
                setState(() {
                  _searchController.clear();
                  _selectedCategory = 'All';
                  _selectedStock = 'All';
                  _selectedType = 'All';
                  _selectedSort = 'Newest';
                });
              },
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildFilterChips() {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          _buildDropdownChip(
            label: 'Category',
            selectedValue: _selectedCategory,
            options: _categories.isEmpty ? ['All'] : _categories,
            onSelected: (val) {
              setState(() => _selectedCategory = val);
            },
          ),
          const SizedBox(width: 8),
          _buildDropdownChip(
            label: 'Stock',
            selectedValue: _selectedStock,
            options: const [
              'All',
              'In Stock',
              'Low / Out',
              'Low Stock',
              'Out of Stock',
            ],
            onSelected: (val) {
              setState(() => _selectedStock = val);
            },
          ),
          const SizedBox(width: 8),
          _buildDropdownChip(
            label: 'Type',
            selectedValue: _selectedType,
            options: const ['All', 'Product', 'Service'],
            onSelected: (val) {
              setState(() => _selectedType = val);
            },
          ),
          const SizedBox(width: 8),
          _buildDropdownChip(
            label: 'Sort',
            selectedValue: _selectedSort,
            options: const [
              'Newest',
              'A-Z',
              'Stock: Low to High',
              'Price: High to Low',
              'Price: Low to High',
            ],
            onSelected: (val) {
              setState(() => _selectedSort = val);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildDropdownChip({
    required String label,
    required String selectedValue,
    required List<String> options,
    required ValueChanged<String> onSelected,
  }) {
    final bool isFiltered = selectedValue != 'All' && selectedValue != 'Newest';

    return PopupMenuButton<String>(
      onSelected: onSelected,
      color: _cardColor,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      itemBuilder: (BuildContext context) {
        return options.map((String option) {
          final isSelected = option == selectedValue;
          return PopupMenuItem<String>(
            value: option,
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  option,
                  style: TextStyle(
                    color: isSelected ? const Color(0xFF10B981) : _textColor,
                    fontWeight:
                        isSelected ? FontWeight.bold : FontWeight.normal,
                    fontSize: 13,
                  ),
                ),
                if (isSelected)
                  const Icon(Icons.check, color: Color(0xFF10B981), size: 16),
              ],
            ),
          );
        }).toList();
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color:
              isFiltered
                  ? const Color(0xFF10B981).withValues(alpha: 0.12)
                  : _cardColor,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(
            color:
                isFiltered
                    ? const Color(0xFF10B981)
                    : _dividerColor.withValues(alpha: 0.25),
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              (selectedValue == 'All' || selectedValue == 'Newest')
                  ? label
                  : '$label: $selectedValue',
              style: TextStyle(
                color: isFiltered ? const Color(0xFF10B981) : _textMuted,
                fontSize: 12,
                fontWeight: isFiltered ? FontWeight.w600 : FontWeight.normal,
              ),
            ),
            const SizedBox(width: 4),
            Icon(
              Icons.keyboard_arrow_down,
              color: isFiltered ? const Color(0xFF10B981) : _textMuted,
              size: 14,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildItemSliver() {
    final filtered = _filteredItems;
    if (filtered.isEmpty) {
      return SliverToBoxAdapter(
        child: Padding(
          padding: const EdgeInsets.all(40.0),
          child: Center(
            child: Column(
              children: [
                Icon(
                  Icons.inventory_2_outlined,
                  size: 48,
                  color: _textMuted.withValues(alpha: 0.5),
                ),
                const SizedBox(height: 12),
                Text(
                  'No products found',
                  style: TextStyle(
                    color: _textMuted,
                    fontSize: 15,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        ),
      );
    }

    return SliverList.separated(
      itemCount: filtered.length,
      separatorBuilder: (context, index) => const SizedBox(height: 10),
      itemBuilder: (context, index) {
        final item = filtered[index];
        final String name = item['name'] ?? '';
        final String initial = name.isNotEmpty ? name[0].toUpperCase() : '?';

        return Container(
          decoration: BoxDecoration(
            color: _cardColor,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: _dividerColor.withValues(alpha: 0.25)),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.02),
                blurRadius: 6,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: () async {
              final bool? shouldRefresh = await Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (context) => ItemDetailsPage(item: item),
                ),
              );
              if (shouldRefresh == true) {
                _loadItems();
              }
            },
            child: Padding(
              padding: const EdgeInsets.all(12.0),
              child: Column(
                children: [
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Product Image Container
                      Container(
                        width: 54,
                        height: 54,
                        decoration: BoxDecoration(
                          color: _bgColor,
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(
                            color: _dividerColor.withValues(alpha: 0.2),
                          ),
                          image:
                              _settingsUploadImage &&
                                      (item['image']?.toString().isNotEmpty ??
                                          false)
                                  ? DecorationImage(
                                    image: ImageHelper.getProductImage(
                                      item['image']?.toString(),
                                    ),
                                    fit: BoxFit.cover,
                                    onError: (exception, stackTrace) {},
                                  )
                                  : null,
                        ),
                        child:
                            !_settingsUploadImage ||
                                    (item['image']?.toString().isEmpty ?? true)
                                ? Center(
                                  child: Text(
                                    initial,
                                    style: const TextStyle(
                                      color: Color(0xFF10B981),
                                      fontSize: 18,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                )
                                : null,
                      ),
                      const SizedBox(width: 12),
                      // Product Details Header
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              name,
                              style: TextStyle(
                                color: _textColor,
                                fontSize: 15,
                                fontWeight: FontWeight.bold,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            const SizedBox(height: 4),
                            Wrap(
                              spacing: 5,
                              runSpacing: 4,
                              children: [
                                // Category Badge
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 7,
                                    vertical: 2,
                                  ),
                                  decoration: BoxDecoration(
                                    color: _blueColor.withValues(alpha: 0.1),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: Text(
                                    item['category'],
                                    style: TextStyle(
                                      color: _blueColor,
                                      fontSize: 10,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ),
                                // Stock Status Badge
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 7,
                                    vertical: 2,
                                  ),
                                  decoration: BoxDecoration(
                                    color: (item['statusColor'] as Color)
                                        .withValues(alpha: 0.12),
                                    borderRadius: BorderRadius.circular(4),
                                  ),
                                  child: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Container(
                                        width: 5,
                                        height: 5,
                                        decoration: BoxDecoration(
                                          shape: BoxShape.circle,
                                          color: item['statusColor'] as Color,
                                        ),
                                      ),
                                      const SizedBox(width: 4),
                                      Text(
                                        item['stockStatus'] as String,
                                        style: TextStyle(
                                          color: item['statusColor'] as Color,
                                          fontSize: 10,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                // Online Storefront Status Badge (Tap to toggle)
                                InkWell(
                                  onTap: () => _toggleItemOnlineStatus(item),
                                  borderRadius: BorderRadius.circular(4),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 6,
                                      vertical: 2,
                                    ),
                                    decoration: BoxDecoration(
                                      color:
                                          (item['is_online_visible'] == true)
                                              ? _greenColor.withValues(
                                                alpha: 0.12,
                                              )
                                              : _orangeColor.withValues(
                                                alpha: 0.12,
                                              ),
                                      borderRadius: BorderRadius.circular(4),
                                      border: Border.all(
                                        color:
                                            (item['is_online_visible'] == true)
                                                ? _greenColor.withValues(
                                                  alpha: 0.3,
                                                )
                                                : _orangeColor.withValues(
                                                  alpha: 0.3,
                                                ),
                                      ),
                                    ),
                                    child: Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(
                                          (item['is_online_visible'] == true)
                                              ? Icons.language_rounded
                                              : Icons.lock_outline_rounded,
                                          size: 10,
                                          color:
                                              (item['is_online_visible'] ==
                                                      true)
                                                  ? _greenColor
                                                  : _orangeColor,
                                        ),
                                        const SizedBox(width: 3),
                                        Text(
                                          (item['is_online_visible'] == true)
                                              ? 'Online'
                                              : 'In-Store Only',
                                          style: TextStyle(
                                            color:
                                                (item['is_online_visible'] ==
                                                        true)
                                                    ? _greenColor
                                                    : _orangeColor,
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                                // IMEI / Serial Tracking Badge
                                if ((_isElectronicsBranch ||
                                        item['track_serials'] == 1 ||
                                        item['track_serials'] == true) &&
                                    item['is_service'] != true)
                                  InkWell(
                                    onTap: () {
                                      final remoteId =
                                          item['id'] is int
                                              ? item['id'] as int
                                              : int.tryParse(
                                                item['id']?.toString() ?? '',
                                              );
                                      if (remoteId != null && remoteId > 0) {
                                        Navigator.push(
                                          context,
                                          MaterialPageRoute(
                                            builder:
                                                (context) => ProductSerialsPage(
                                                  productId: remoteId,
                                                  productName:
                                                      item['name']
                                                          ?.toString() ??
                                                      '',
                                                  productSku:
                                                      item['sku']?.toString(),
                                                  branchId: _activeBranchId,
                                                ),
                                          ),
                                        );
                                      }
                                    },
                                    borderRadius: BorderRadius.circular(4),
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 6,
                                        vertical: 2,
                                      ),
                                      decoration: BoxDecoration(
                                        color: const Color(
                                          0xFF1264F4,
                                        ).withValues(alpha: 0.12),
                                        borderRadius: BorderRadius.circular(4),
                                        border: Border.all(
                                          color: const Color(
                                            0xFF1264F4,
                                          ).withValues(alpha: 0.3),
                                        ),
                                      ),
                                      child: const Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Icon(
                                            Icons.qr_code_scanner,
                                            size: 10,
                                            color: Color(0xFF1264F4),
                                          ),
                                          SizedBox(width: 3),
                                          Text(
                                            'Device IDs',
                                            style: TextStyle(
                                              color: Color(0xFF1264F4),
                                              fontSize: 10,
                                              fontWeight: FontWeight.bold,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      // Quick Actions Menu (⋮)
                      PopupMenuButton<String>(
                        icon: Icon(
                          Icons.more_vert,
                          color: _textMuted,
                          size: 20,
                        ),
                        color: _cardColor,
                        padding: EdgeInsets.zero,
                        constraints: const BoxConstraints(),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                        onSelected: (value) async {
                          if (value == 'details') {
                            final shouldRefresh = await Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => ItemDetailsPage(item: item),
                              ),
                            );
                            if (shouldRefresh == true) _loadItems();
                          } else if (value == 'serials') {
                            final remoteId =
                                item['id'] is int
                                    ? item['id'] as int
                                    : int.tryParse(
                                      item['id']?.toString() ?? '',
                                    );
                            if (remoteId != null && remoteId > 0) {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder:
                                      (context) => ProductSerialsPage(
                                        productId: remoteId,
                                        productName:
                                            item['name']?.toString() ?? '',
                                        productSku: item['sku']?.toString(),
                                        branchId: _activeBranchId,
                                      ),
                                ),
                              );
                            }
                          } else if (value == 'edit') {
                            final shouldRefresh = await Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => AddItemPage(itemToEdit: item),
                              ),
                            );
                            if (shouldRefresh == true) _loadItems();
                          } else if (value == 'edit_description') {
                            final shouldRefresh = await Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) =>
                                        EditProductDescriptionPage(item: item),
                              ),
                            );
                            if (shouldRefresh == true) _loadItems();
                          } else if (value == 'toggle_online') {
                            _toggleItemOnlineStatus(item);
                          } else if (value == 'online_settings') {
                            _showOnlineSettingsDialog(item);
                          } else if (value == 'delete') {
                            _showDeleteConfirmation(item);
                          }
                        },
                        itemBuilder: (context) {
                          final isOnline = item['is_online_visible'] == true;
                          return [
                            const PopupMenuItem(
                              value: 'details',
                              child: Row(
                                children: [
                                  Icon(Icons.visibility_outlined, size: 16),
                                  SizedBox(width: 8),
                                  Text(
                                    'View Details',
                                    style: TextStyle(fontSize: 13),
                                  ),
                                ],
                              ),
                            ),
                            if ((_isElectronicsBranch ||
                                    item['track_serials'] == 1 ||
                                    item['track_serials'] == true) &&
                                item['is_service'] != true)
                              const PopupMenuItem(
                                value: 'serials',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.qr_code_scanner,
                                      color: Color(0xFF1264F4),
                                      size: 16,
                                    ),
                                    SizedBox(width: 8),
                                    Text(
                                      'Device identifiers',
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w600,
                                        color: Color(0xFF1264F4),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            if (_hasPermission('edit_product')) ...[
                              const PopupMenuItem(
                                value: 'edit',
                                child: Row(
                                  children: [
                                    Icon(Icons.edit_outlined, size: 16),
                                    SizedBox(width: 8),
                                    Text(
                                      'Edit Product',
                                      style: TextStyle(fontSize: 13),
                                    ),
                                  ],
                                ),
                              ),
                              const PopupMenuItem(
                                value: 'edit_description',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.storefront_rounded,
                                      color: Color(0xFF10B981),
                                      size: 16,
                                    ),
                                    SizedBox(width: 8),
                                    Text(
                                      'Edit Store Info',
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const PopupMenuItem(
                                value: 'online_settings',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.tune_rounded,
                                      color: Color(0xFF10B981),
                                      size: 16,
                                    ),
                                    SizedBox(width: 8),
                                    Text(
                                      'Quick Online Toggle',
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              PopupMenuItem(
                                value: 'toggle_online',
                                child: Row(
                                  children: [
                                    Icon(
                                      isOnline
                                          ? Icons.lock_outline_rounded
                                          : Icons.language_rounded,
                                      color:
                                          isOnline ? _orangeColor : _greenColor,
                                      size: 16,
                                    ),
                                    const SizedBox(width: 8),
                                    Text(
                                      isOnline
                                          ? 'Remove from Online'
                                          : 'Publish Online',
                                      style: TextStyle(
                                        color:
                                            isOnline
                                                ? _orangeColor
                                                : _greenColor,
                                        fontSize: 13,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const PopupMenuItem(
                                value: 'delete',
                                child: Row(
                                  children: [
                                    Icon(
                                      Icons.delete_outline,
                                      color: Color(0xFFEF4444),
                                      size: 16,
                                    ),
                                    SizedBox(width: 8),
                                    Text(
                                      'Delete Product',
                                      style: TextStyle(
                                        color: Color(0xFFEF4444),
                                        fontSize: 13,
                                        fontWeight: FontWeight.w600,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ];
                        },
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Divider(
                    height: 1,
                    color: _dividerColor.withValues(alpha: 0.15),
                  ),
                  const SizedBox(height: 8),
                  // Balanced Price & Quantity Grid
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Selling Price',
                              style: TextStyle(color: _textMuted, fontSize: 11),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              item['salesPrice'],
                              style: TextStyle(
                                color: const Color(0xFF10B981),
                                fontSize: 13,
                                fontWeight: FontWeight.bold,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ],
                        ),
                      ),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Buying Price',
                              style: TextStyle(color: _textMuted, fontSize: 11),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              item['purchasePrice'],
                              style: TextStyle(
                                color: _textColor,
                                fontSize: 13,
                                fontWeight: FontWeight.w500,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ],
                        ),
                      ),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.end,
                          children: [
                            Text(
                              'Stock Level',
                              style: TextStyle(color: _textMuted, fontSize: 11),
                            ),
                            const SizedBox(height: 2),
                              Text(
                                _formatUnit(
                                  (item['stock'] as double),
                                  item['unit'] as String,
                                ),
                                style: TextStyle(
                                  color: _textColor,
                                  fontSize: 13,
                                  fontWeight: FontWeight.bold,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  Builder(
                    builder: (context) {
                      final remoteId =
                          item['id'] is int
                              ? item['id'] as int
                              : int.tryParse(item['id']?.toString() ?? '');
                      final remainingSerials =
                          remoteId != null
                              ? (_inStockSerialsByProductId[remoteId] ??
                                  const <String>[])
                              : const <String>[];
                      if (remainingSerials.isEmpty) {
                        return const SizedBox.shrink();
                      }
                      return Padding(
                        padding: const EdgeInsets.only(top: 10),
                        child: InkWell(
                          onTap: () {
                            if (remoteId != null && remoteId > 0) {
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder:
                                      (context) => ProductSerialsPage(
                                        productId: remoteId,
                                        productName:
                                            item['name']?.toString() ?? '',
                                        productSku: item['sku']?.toString(),
                                        branchId: _activeBranchId,
                                      ),
                                ),
                              );
                            }
                          },
                          borderRadius: BorderRadius.circular(8),
                          child: Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: _greenColor.withValues(alpha: 0.06),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(
                                color: _greenColor.withValues(alpha: 0.25),
                              ),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Icon(
                                      Icons.phone_iphone_rounded,
                                      size: 13,
                                      color: _greenColor,
                                    ),
                                    const SizedBox(width: 4),
                                    Text(
                                      'IMEI / Serial Zilizobaki (${remainingSerials.length}):',
                                      style: TextStyle(
                                        fontSize: 10.5,
                                        fontWeight: FontWeight.w700,
                                        color: _greenColor,
                                      ),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 5),
                                Wrap(
                                  spacing: 5,
                                  runSpacing: 5,
                                  children:
                                      remainingSerials.map((serialText) {
                                        return Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 7,
                                            vertical: 3,
                                          ),
                                          decoration: BoxDecoration(
                                            color: _cardColor,
                                            borderRadius: BorderRadius.circular(
                                              5,
                                            ),
                                            border: Border.all(
                                              color: _greenColor.withValues(
                                                alpha: 0.35,
                                              ),
                                            ),
                                          ),
                                          child: Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              Icon(
                                                Icons.qr_code_2_rounded,
                                                size: 11,
                                                color: _greenColor,
                                              ),
                                              const SizedBox(width: 3),
                                              Text(
                                                serialText,
                                                style: TextStyle(
                                                  fontSize: 10,
                                                  fontWeight: FontWeight.w700,
                                                  color: _textColor,
                                                  fontFamily: 'monospace',
                                                ),
                                              ),
                                            ],
                                          ),
                                        );
                                      }).toList(),
                                ),
                              ],
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }

  String _formatUnit(double qty, String unit) {
    String qtyStr =
        (qty == qty.roundToDouble()) ? qty.toInt().toString() : qty.toString();
    String cleanUnit = unit.trim().toLowerCase();
    if (cleanUnit == 'bag' || cleanUnit == 'bags') {
      return '$qtyStr ${qty == 1 ? 'Bag' : 'Bags'}';
    } else if (cleanUnit == 'pc' ||
        cleanUnit == 'pcs' ||
        cleanUnit == 'piece' ||
        cleanUnit == 'pieces') {
      return '$qtyStr ${qty == 1 ? 'pc' : 'pcs'}';
    } else if (cleanUnit == 'box' || cleanUnit == 'boxes') {
      return '$qtyStr ${qty == 1 ? 'Box' : 'Boxes'}';
    } else if (cleanUnit == 'kg' || cleanUnit == 'kgs') {
      return '$qtyStr kg';
    } else if (cleanUnit == 'ltr' ||
        cleanUnit == 'liter' ||
        cleanUnit == 'liters') {
      return '$qtyStr Ltr';
    }
    return '$qtyStr ${unit.toUpperCase()}';
  }

  Future<void> _startBarcodeScannerSearch() async {
    final scannedCode = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (context) => const BarcodeScannerPage()),
    );
    if (scannedCode != null && scannedCode.isNotEmpty) {
      String cleanCode = scannedCode.trim();

      // Parse QR code URLs (e.g., https://stockflow.world/product/123 or stockflow://product/123)
      if (cleanCode.contains('/product/')) {
        final Uri? uri = Uri.tryParse(cleanCode);
        if (uri != null && uri.pathSegments.isNotEmpty) {
          final String lastSeg = uri.pathSegments.last;
          if (int.tryParse(lastSeg) != null) {
            cleanCode = lastSeg;
          }
        }
      }

      // Find matching item in inventory list by ID, Local ID, SKU, or Barcode
      final matchedItem = _items.firstWhere((item) {
        final idStr = item['id']?.toString() ?? '';
        final localIdStr = item['local_id']?.toString() ?? '';
        final skuStr = item['sku']?.toString() ?? '';
        final barcodeStr = item['barcode']?.toString() ?? '';
        return idStr == cleanCode ||
            localIdStr == cleanCode ||
            skuStr.toLowerCase() == cleanCode.toLowerCase() ||
            barcodeStr.toLowerCase() == cleanCode.toLowerCase();
      }, orElse: () => {});

      if (matchedItem.isNotEmpty) {
        if (mounted) {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (context) => ItemDetailsPage(item: matchedItem),
            ),
          );
        }
      } else {
        setState(() {
          _searchController.text = cleanCode;
        });
      }
    }
  }

  Future<void> _toggleItemOnlineStatus(Map<String, dynamic> item) async {
    final bool currentStatus = item['is_online_visible'] == true;
    final bool newStatus = !currentStatus;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          newStatus
              ? 'Publishing "${item['name']}" online...'
              : 'Restricting "${item['name']}" to in-store only...',
        ),
        duration: const Duration(seconds: 1),
      ),
    );

    await DatabaseHelper().updateProductOnlineStatus(
      localId: item['local_id'],
      remoteId: item['id'],
      isOnlineVisible: newStatus,
      isService: item['is_service'] == true,
    );

    await _loadItems(showSpinner: false);

    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          backgroundColor: newStatus ? _greenColor : _orangeColor,
          behavior: SnackBarBehavior.floating,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          content: Row(
            children: [
              Icon(
                newStatus ? Icons.language_rounded : Icons.lock_outline_rounded,
                color: Colors.white,
                size: 18,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  newStatus
                      ? '🌐 "${item['name']}" is now LIVE online'
                      : '🔒 "${item['name']}" is now In-store only',
                  style: const TextStyle(fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
        ),
      );
    }
  }

  Future<void> _showDeleteConfirmation(Map<String, dynamic> item) async {
    final bool hasSales = await DatabaseHelper().hasProductSales(
      item['id'],
      item['local_id'],
    );

    if (mounted) {
      if (hasSales) {
        showDialog(
          context: context,
          builder:
              (context) => AlertDialog(
                title: const Text('Cannot Delete'),
                content: Text(
                  'The product "${item['name']}" cannot be deleted because it has past sales.',
                ),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.pop(context),
                    child: const Text('OK'),
                  ),
                ],
              ),
        );
      } else {
        showDialog(
          context: context,
          builder:
              (context) => AlertDialog(
                title: const Text('Delete Product'),
                content: Text(
                  'Are you sure you want to delete "${item['name']}"? This action cannot be undone.',
                ),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.pop(context),
                    child: Text('Cancel', style: TextStyle(color: _textMuted)),
                  ),
                  TextButton(
                    onPressed: () async {
                      Navigator.pop(context);
                      await _deleteItem(item);
                    },
                    child: const Text(
                      'Delete',
                      style: TextStyle(color: Color(0xFFEF4444)),
                    ),
                  ),
                ],
              ),
        );
      }
    }
  }

  Future<void> _deleteItem(Map<String, dynamic> item) async {
    try {
      final remoteId =
          item['id'] != null ? int.tryParse(item['id'].toString()) : null;
      final localId =
          (item['local_id'] != null
              ? int.tryParse(item['local_id'].toString())
              : null) ??
          remoteId;

      bool backendDeleted = true;
      String? backendError;

      if (remoteId != null) {
        final result = await ProductApiService.deleteProductFromBackend(
          remoteId,
        );
        if (!result.isSuccess) {
          backendDeleted = false;
          backendError = result.message;
        }
      }

      if (localId != null) {
        await DatabaseHelper().deleteInventoryItem(localId);
      }

      if (mounted) {
        setState(() {
          if (localId != null) {
            _items.removeWhere(
              (i) => i['local_id'] == localId || i['id'] == localId,
            );
          }
        });
        final String msg =
            backendDeleted
                ? 'Product "${item['name']}" deleted successfully'
                : 'Deleted locally. Backend sync failed: ${backendError ?? "Unknown error"}';
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text(msg)));
      }
      await _loadItems(showSpinner: false);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Error deleting product: $e')));
      }
    }
  }

  Future<void> _showOnlineSettingsDialog(Map<String, dynamic> item) async {
    bool isOnline = item['is_online_visible'] == true;

    await showDialog(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setModalState) {
            return Dialog(
              backgroundColor: _cardColor,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(20),
              ),
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: _greenColor.withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Icon(
                            Icons.tune_rounded,
                            color: _greenColor,
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Online Settings',
                                style: TextStyle(
                                  color: _textColor,
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              Text(
                                item['name'] ?? '',
                                style: TextStyle(
                                  color: _textMuted,
                                  fontSize: 12,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: Icon(Icons.close, color: _textMuted, size: 20),
                          onPressed: () => Navigator.pop(context),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: _bgColor,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: _dividerColor.withValues(alpha: 0.2),
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            isOnline
                                ? Icons.language_rounded
                                : Icons.lock_outline_rounded,
                            color: isOnline ? _greenColor : _orangeColor,
                            size: 22,
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Online Visibility',
                                  style: TextStyle(
                                    color: _textColor,
                                    fontSize: 14,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  isOnline
                                      ? 'This product is visible on the online store'
                                      : 'Visible in-store only (hidden online)',
                                  style: TextStyle(
                                    color: _textMuted,
                                    fontSize: 11,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Switch(
                            value: isOnline,
                            activeColor: _greenColor,
                            onChanged: (val) {
                              setModalState(() {
                                isOnline = val;
                              });
                            },
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.infinity,
                      height: 46,
                      child: ElevatedButton(
                        onPressed: () async {
                          final messenger = ScaffoldMessenger.of(context);
                          Navigator.pop(context);
                          if (isOnline != (item['is_online_visible'] == true)) {
                            await DatabaseHelper().updateProductOnlineStatus(
                              localId: item['local_id'],
                              remoteId: item['id'],
                              isOnlineVisible: isOnline,
                              isService: item['is_service'] == true,
                            );
                            await _loadItems(showSpinner: false);
                            messenger.showSnackBar(
                              SnackBar(
                                backgroundColor:
                                    isOnline ? _greenColor : _orangeColor,
                                behavior: SnackBarBehavior.floating,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                content: Text(
                                  isOnline
                                      ? '🌐 Settings saved: Product is now visible online'
                                      : '🔒 Settings saved: Product is now visible in-store only',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ),
                            );
                          }
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _greenColor,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: const Text(
                          'Save Settings',
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 14,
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
}
