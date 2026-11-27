import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import '../main.dart'; // AppColors
import '../utils/theme_helper.dart';
import '../utils/image_helper.dart';
import '../services/product_api_service.dart';
import '../services/database_helper.dart';
import '../widgets/report_bottom_nav_bar.dart';

class FastMovingProductsPage extends StatefulWidget {
  final bool showReportBottomNav;

  const FastMovingProductsPage({super.key, this.showReportBottomNav = true});

  @override
  State<FastMovingProductsPage> createState() => _FastMovingProductsPageState();
}

class _FastMovingProductsPageState extends State<FastMovingProductsPage> {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final Color _blueColor = AppColors.primaryBlue;
  final Color _greenColor = const Color(0xFF10B981);
  final Color _orangeColor = const Color(0xFFF59E0B);
  final Color _redColor = const Color(0xFFEF4444);
  final Color _purpleColor = const Color(0xFF8B5CF6);

  bool _isLoading = true;
  String _selectedPeriod = 'last_30_days';
  DateTime? _customFromDate;
  DateTime? _customToDate;

  String _searchQuery = '';
  String _filterCategory = 'all'; // all, fast, reorder, discount, slow, no_sales
  String _sortBy = 'fastest'; // fastest, most_sold, highest_profit, lowest_stock

  Map<String, dynamic> _summary = {};
  List<Map<String, dynamic>> _allProducts = [];
  final TextEditingController _searchController = TextEditingController();

  final currencyFormatter = NumberFormat.currency(
    symbol: 'TZS ',
    decimalDigits: 0,
  );

  @override
  void initState() {
    super.initState();
    _fetchReport();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _fetchReport({bool isSilent = false}) async {
    if (!isSilent) {
      try {
        final localData = await DatabaseHelper().getFastMovingProductsLocal(
          period: _selectedPeriod,
          customFrom: _customFromDate,
          customTo: _customToDate,
        );
        if (mounted) {
          setState(() {
            _summary = Map<String, dynamic>.from(localData['summary'] ?? {});
            final rawList = localData['data'] as List<dynamic>? ?? [];
            _allProducts = rawList.map((e) => Map<String, dynamic>.from(e)).toList();
            _isLoading = false;
          });
        }
      } catch (e) {
        debugPrint('Error loading local fast moving products report: $e');
      }
    }

    try {
      final res = await ProductApiService.fetchFastMovingProducts(
        period: _selectedPeriod,
        fromDate: _customFromDate,
        toDate: _customToDate,
      );

      if (mounted && res.isSuccess && res.data != null) {
        final dataMap = res.data!;
        setState(() {
          _summary = Map<String, dynamic>.from(dataMap['summary'] ?? {});
          final rawList = dataMap['data'] as List<dynamic>? ?? [];
          _allProducts = rawList.map((e) => Map<String, dynamic>.from(e)).toList();
          _isLoading = false;
        });
      }
    } catch (e) {
      debugPrint('Error syncing fast moving products from remote API: $e');
      if (mounted && _isLoading) {
        setState(() => _isLoading = false);
      }
    }
  }

  List<Map<String, dynamic>> get _filteredAndSortedProducts {
    List<Map<String, dynamic>> list = List.from(_allProducts);

    // Search filter
    if (_searchQuery.trim().isNotEmpty) {
      final q = _searchQuery.trim().toLowerCase();
      list = list.where((p) {
        final name = (p['name'] ?? '').toString().toLowerCase();
        final sku = (p['sku'] ?? '').toString().toLowerCase();
        return name.contains(q) || sku.contains(q);
      }).toList();
    }

    // Category / Status Filter
    if (_filterCategory == 'fast') {
      list = list.where((p) {
        final st = p['status']?.toString();
        return st == 'Very Fast' || st == 'Fast';
      }).toList();
    } else if (_filterCategory == 'reorder') {
      list = list.where((p) {
        final stock = (p['current_stock'] as num?) ?? 0;
        final cover = p['stock_cover_days'] as num?;
        return stock <= 0 || (cover != null && cover < 7);
      }).toList();
    } else if (_filterCategory == 'discount') {
      list = list.where((p) => p['recommend_discount'] == true).toList();
    } else if (_filterCategory == 'slow') {
      list = list.where((p) => p['status']?.toString() == 'Slow').toList();
    } else if (_filterCategory == 'no_sales') {
      list = list.where((p) => (p['qty_sold'] as num?) == 0).toList();
    }

    // Sorting
    if (_sortBy == 'fastest') {
      list.sort((a, b) => (b['velocity'] as num).compareTo(a['velocity'] as num));
    } else if (_sortBy == 'most_sold') {
      list.sort((a, b) => (b['qty_sold'] as num).compareTo(a['qty_sold'] as num));
    } else if (_sortBy == 'highest_profit') {
      list.sort((a, b) => (b['total_profit'] as num).compareTo(a['total_profit'] as num));
    } else if (_sortBy == 'lowest_stock') {
      list.sort((a, b) => (a['current_stock'] as num).compareTo(b['current_stock'] as num));
    }

    return list;
  }

  List<Map<String, dynamic>> get _reorderProducts {
    return _allProducts.where((p) {
      final stock = (p['current_stock'] as num?) ?? 0;
      final cover = (p['stock_cover_days'] as num?);
      return stock <= 0 || (cover != null && cover < 7);
    }).toList();
  }

  Future<void> _selectCustomDateRange() async {
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(2020),
      lastDate: DateTime.now(),
      initialDateRange: _customFromDate != null && _customToDate != null
          ? DateTimeRange(start: _customFromDate!, end: _customToDate!)
          : DateTimeRange(
              start: DateTime.now().subtract(const Duration(days: 29)),
              end: DateTime.now(),
            ),
    );

    if (picked != null) {
      setState(() {
        _selectedPeriod = 'custom';
        _customFromDate = picked.start;
        _customToDate = picked.end;
      });
      _fetchReport();
    }
  }

  void _showProductDetailModal(Map<String, dynamic> item) {
    final l10n = AppLocalizations.of(context);
    final locale = Localizations.localeOf(context);
    final isSwahili = locale.languageCode == 'sw';

    final name = item['name']?.toString() ?? 'Product Detail';
    final qtySold = (item['qty_sold'] as num?)?.toDouble() ?? 0.0;
    final currentStock = (item['current_stock'] as num?)?.toDouble() ?? 0.0;
    final totalProfit = (item['total_profit'] as num?)?.toDouble() ?? 0.0;
    final coverDays = item['stock_cover_days'] as num?;
    final daysInStock = (item['days_in_stock'] as num?)?.toInt() ?? 30;
    final isNew = item['is_new_product'] == true;
    final recommendDiscount = item['recommend_discount'] == true;

    DateTime? estimatedRunOutDate;
    if (coverDays != null && coverDays > 0 && coverDays < 365) {
      estimatedRunOutDate = DateTime.now().add(Duration(days: coverDays.ceil()));
    }

    showModalBottomSheet(
      context: context,
      backgroundColor: _cardColor,
      isScrollControlled: true,
      useSafeArea: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (context) {
        final bottomInset = MediaQuery.of(context).padding.bottom;
        return Padding(
          padding: EdgeInsets.fromLTRB(20.0, 20.0, 20.0, 20.0 + bottomInset),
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
                  ClipRRect(
                    borderRadius: BorderRadius.circular(10),
                    child: Container(
                      width: 54,
                      height: 54,
                      color: _blueColor.withValues(alpha: 0.1),
                      child: Image(
                        image: ImageHelper.getProductImage(item['image']),
                        fit: BoxFit.cover,
                        errorBuilder: (_, __, ___) => Icon(Icons.inventory_2, color: _blueColor, size: 28),
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name,
                          style: TextStyle(color: _textColor, fontSize: 16, fontWeight: FontWeight.bold),
                        ),
                        Text(
                          'SKU: ${item['sku'] ?? "N/A"} • ${isSwahili ? "Dukani siku $daysInStock" : "In stock $daysInStock days"}',
                          style: TextStyle(color: _textMuted, fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: _bgColor,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: _dividerColor),
                ),
                child: Column(
                  children: [
                    _buildModalRow(l10n?.quantity ?? (isSwahili ? 'Idadi Iliyouzwa' : 'Sold Quantity'), '${qtySold.toStringAsFixed(0)} Pcs'),
                    const SizedBox(height: 8),
                    _buildModalRow(l10n?.earnedProfit ?? (isSwahili ? 'Faida Iliyopatikana' : 'Profit Earned'), currencyFormatter.format(totalProfit), isHighlight: true),
                    const SizedBox(height: 8),
                    _buildModalRow(l10n?.currentStockLabel ?? (isSwahili ? 'Stock Iliyopo' : 'Current Stock'), '${currentStock.toStringAsFixed(0)} Pcs'),
                    const SizedBox(height: 8),
                    _buildModalRow(isSwahili ? 'Muda Tangu Kuingizwa' : 'Days Since Registered', '$daysInStock ${isSwahili ? "Siku" : "Days"}'),
                    if (recommendDiscount) ...[
                      const SizedBox(height: 8),
                      _buildModalRow(
                        isSwahili ? 'Ushauri wa Bei' : 'Price Action Advice',
                        isSwahili ? '🏷️ Punguza bei ukomboe mtaji' : '🏷️ Discount to recover capital',
                        isHighlight: true,
                      ),
                    ],
                    if (isNew) ...[
                      const SizedBox(height: 8),
                      _buildModalRow(
                        isSwahili ? 'Hali ya Bidhaa' : 'Item Registration Status',
                        isSwahili ? '🆕 Imesajiliwa Karibuni' : '🆕 Recently Registered',
                      ),
                    ],
                    if (estimatedRunOutDate != null) ...[
                      const SizedBox(height: 8),
                      _buildModalRow(
                        l10n?.estimatedStockoutDate ?? (isSwahili ? 'Tarehe Stock Inaisha' : 'Estimated Stockout Date'),
                        DateFormat('d MMMM, yyyy').format(estimatedRunOutDate),
                        isHighlight: true,
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: 20),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: _blueColor,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  icon: const Icon(Icons.check_circle_outline, color: Colors.white),
                  label: Text(l10n?.closeButton ?? (isSwahili ? 'Funga' : 'Close'), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
                  onPressed: () => Navigator.pop(context),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  Widget _buildModalRow(String label, String value, {bool isHighlight = false}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: TextStyle(color: _textMuted, fontSize: 12)),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: TextStyle(
              color: isHighlight ? _greenColor : _textColor,
              fontSize: 12,
              fontWeight: FontWeight.bold,
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final locale = Localizations.localeOf(context);
    final isSwahili = locale.languageCode == 'sw';

    final filtered = _filteredAndSortedProducts;
    final reorderItems = _reorderProducts;

    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _cardColor,
        elevation: 0.5,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Text('📊 ', style: TextStyle(fontSize: 18)),
                Text(
                  l10n?.fastMovingProductsTitle ?? 'Fast Moving Products',
                  style: TextStyle(
                    color: _textColor,
                    fontWeight: FontWeight.bold,
                    fontSize: 17,
                  ),
                ),
              ],
            ),
            Text(
              l10n?.fastMovingProductsSubtitle ?? (isSwahili ? 'Uchambuzi wa Bidhaa Zinazouza kwa Kasi' : 'Fast-selling products analysis & reorder alerts'),
              style: TextStyle(color: _textMuted, fontSize: 11),
            ),
          ],
        ),
        actions: [
          IconButton(
            icon: Icon(Icons.refresh_rounded, color: _textColor),
            onPressed: _fetchReport,
            tooltip: 'Refresh Report',
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _fetchReport,
              child: SingleChildScrollView(
                physics: const AlwaysScrollableScrollPhysics(),
                padding: const EdgeInsets.all(16.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Smart Business Executive Insight Banner
                    _buildExecutiveSmartInsightBanner(reorderItems.length, l10n),
                    const SizedBox(height: 14),

                    // Horizontal Metric Summary Cards
                    _buildSummaryCards(l10n),
                    const SizedBox(height: 16),

                    // Unified Compact Filter & Search Control Panel
                    _buildUnifiedFilterControlPanel(l10n),
                    const SizedBox(height: 16),

                    // List Header Title
                    Text(
                      '${(l10n?.itemsLabel ?? (isSwahili ? "ORODHA YA BIDHAA" : "PRODUCTS LIST")).toUpperCase()} (${filtered.length})',
                      style: TextStyle(
                        color: _textMuted,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 1.1,
                      ),
                    ),
                    const SizedBox(height: 12),

                    // Products List / Cards or Empty State
                    if (filtered.isEmpty)
                      _buildEmptyState(l10n)
                    else
                      ListView.builder(
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        itemCount: filtered.length,
                        itemBuilder: (context, index) {
                          return _buildSmartProductCard(filtered[index], l10n);
                        },
                      ),
                  ],
                ),
              ),
            ),
      bottomNavigationBar: widget.showReportBottomNav
          ? const ReportBottomNavBar(activeIndex: 0)
          : null,
    );
  }

  Widget _buildExecutiveSmartInsightBanner(int reorderCount, AppLocalizations? l10n) {
    final fastCount = _summary['fast_moving_count'] ?? 0;
    final discountCount = _summary['discount_count'] ?? 0;
    final mostProfitable = _summary['most_profitable'];
    final topProfitName = mostProfitable != null ? mostProfitable['name'] ?? 'N/A' : 'N/A';
    final locale = Localizations.localeOf(context);
    final isSwahili = locale.languageCode == 'sw';

    final String insightTitle = isSwahili ? '💡 Ushauri wa StockFlow' : '💡 StockFlow Business Insight';
    final String fastText = isSwahili 
        ? 'Biashara yako ina $fastCount bidhaa zinazotoka kwa kasi ' 
        : 'Your business has $fastCount fast-moving items ';
    final String topProfitText = isSwahili 
        ? '(bidhaa yenye faida zaidi ni $topProfitName). ' 
        : '(most profitable item is $topProfitName). ';
    final String reorderWarnText = isSwahili 
        ? 'Tafadhali kagua bidhaa $reorderCount zilizobaki chache ili uweze kuagiza tena mapema! ' 
        : 'Please review $reorderCount low-stock items to restock early! ';
    final String discountAlertText = isSwahili
        ? 'Pia kuna bidhaa $discountCount zilizolala muda mrefu bila kuuzwa zikihitaji kupunguzwa bei.'
        : 'Also $discountCount unsold items sit over 30 days and recommend a price discount.';
    final String stockOkText = isSwahili 
        ? 'Stock yako iko vizuri na inajitosheleza!' 
        : 'Your stock levels are healthy and sufficient!';

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: [
            _blueColor.withValues(alpha: 0.12),
            _purpleColor.withValues(alpha: 0.08),
          ],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: _blueColor.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: _blueColor.withValues(alpha: 0.15),
              shape: BoxShape.circle,
            ),
            child: Icon(Icons.auto_awesome_rounded, color: _blueColor, size: 20),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  insightTitle,
                  style: TextStyle(
                    color: _blueColor,
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 2),
                RichText(
                  text: TextSpan(
                    style: TextStyle(color: _textColor, fontSize: 11, height: 1.3),
                    children: [
                      TextSpan(text: fastText),
                      if (topProfitName != 'N/A')
                        TextSpan(
                          text: topProfitText,
                          style: TextStyle(color: _greenColor, fontWeight: FontWeight.bold),
                        ),
                      if (reorderCount > 0) ...[
                        TextSpan(
                          text: reorderWarnText,
                          style: TextStyle(color: _redColor, fontWeight: FontWeight.bold),
                        ),
                      ],
                      if (discountCount > 0) ...[
                        TextSpan(
                          text: discountAlertText,
                          style: TextStyle(color: _orangeColor, fontWeight: FontWeight.bold),
                        ),
                      ] else if (reorderCount == 0 && discountCount == 0) ...[
                        TextSpan(text: stockOkText),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSummaryCards(AppLocalizations? l10n) {
    final fastCount = _summary['fast_moving_count'] ?? 0;
    final lowCount = _summary['low_stock_count'] ?? 0;
    final reorderCount = _summary['reorder_count'] ?? 0;
    final discountCount = _summary['discount_count'] ?? 0;
    final mostProfitable = _summary['most_profitable'];
    final topProfitName = mostProfitable != null ? mostProfitable['name'] ?? 'N/A' : 'N/A';

    final locale = Localizations.localeOf(context);
    final isSwahili = locale.languageCode == 'sw';
    final unitText = l10n?.itemsUnit ?? (isSwahili ? 'Bidhaa' : 'Items');

    return SizedBox(
      height: 72,
      child: ListView(
        scrollDirection: Axis.horizontal,
        children: [
          _buildMetricCardHorizontal(
            title: '🔥 ${l10n?.fastMovingItems ?? (isSwahili ? "Zinazouza Kasi" : "Fast Selling")}',
            value: '$fastCount $unitText',
            color: _orangeColor,
          ),
          const SizedBox(width: 8),
          _buildMetricCardHorizontal(
            title: '⚠️ ${l10n?.lowStockItems ?? (isSwahili ? "Stock Ndogo" : "Low Stock")}',
            value: '$lowCount $unitText',
            color: _redColor,
          ),
          const SizedBox(width: 8),
          _buildMetricCardHorizontal(
            title: '📦 ${l10n?.reorderSoon ?? (isSwahili ? "Inahitaji Restock" : "Reorder Soon")}',
            value: '$reorderCount $unitText',
            color: _blueColor,
          ),
          const SizedBox(width: 8),
          _buildMetricCardHorizontal(
            title: '🏷️ ${isSwahili ? "Punguza Bei" : "Price Discount"}',
            value: '$discountCount $unitText',
            color: _purpleColor,
          ),
          const SizedBox(width: 8),
          _buildMetricCardHorizontal(
            title: '💎 ${l10n?.mostProfitableLabel ?? (isSwahili ? "Faida Zaidi" : "Most Profitable")}',
            value: topProfitName,
            color: _greenColor,
            isTextSmall: true,
          ),
        ],
      ),
    );
  }

  Widget _buildMetricCardHorizontal({
    required String title,
    required String value,
    required Color color,
    bool isTextSmall = false,
  }) {
    return Container(
      width: 145,
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.3)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 4,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(
            title,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              color: _textMuted,
              fontSize: 10,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 3),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: Alignment.centerLeft,
            child: Text(
              value,
              style: TextStyle(
                color: color,
                fontSize: isTextSmall ? 12 : 15,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildUnifiedFilterControlPanel(AppLocalizations? l10n) {
    final locale = Localizations.localeOf(context);
    final isSwahili = locale.languageCode == 'sw';

    final Map<String, String> periodOptions = {
      'last_30_days': isSwahili ? '📅 Siku 30 Zilizopita' : '📅 Last 30 Days',
      'today': isSwahili ? '📅 Leo' : '📅 Today',
      'yesterday': isSwahili ? '📅 Jana' : '📅 Yesterday',
      'last_7_days': isSwahili ? '📅 Siku 7 Zilizopita' : '📅 Last 7 Days',
      'this_month': isSwahili ? '📅 Mwezi Huu' : '📅 This Month',
      'custom': _selectedPeriod == 'custom' && _customFromDate != null && _customToDate != null
          ? '📅 ${DateFormat('MMM d').format(_customFromDate!)} - ${DateFormat('MMM d').format(_customToDate!)}'
          : (isSwahili ? '📅 Chagua Tarehe' : '📅 Custom Date'),
    };

    final Map<String, String> filterCategoryOptions = {
      'all': isSwahili ? '🏷️ Zote (All)' : '🏷️ All Products',
      'fast': isSwahili ? '🔥 Zinazotoka Kasi' : '🔥 Fast Selling',
      'reorder': isSwahili ? '🔴 Inahitaji Restock' : '🔴 Reorder Alert',
      'discount': isSwahili ? '🏷️ Inahitaji Kupunguzwa Bei' : '🏷️ Discount Recommended',
      'slow': isSwahili ? '🐢 Polepole' : '🐢 Slow Moving',
      'no_sales': isSwahili ? '⚪ Hakuna Mauzo' : '⚪ No Sales',
    };

    final Map<String, String> sortOptions = {
      'fastest': isSwahili ? '🔥 Zinazotoka Kasi Zaidi' : '🔥 Fastest Selling',
      'most_sold': isSwahili ? '📊 Idadi Kubwa Iliyouzwa' : '📊 Most Sold Quantity',
      'highest_profit': isSwahili ? '💎 Faida Kubwa Zaidi' : '💎 Highest Profit',
      'lowest_stock': isSwahili ? '📦 Stock Chache Zaidi' : '📦 Lowest Stock',
    };

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: _dividerColor),
      ),
      child: Column(
        children: [
          // Search Input
          TextField(
            controller: _searchController,
            style: TextStyle(color: _textColor, fontSize: 13),
            decoration: InputDecoration(
              hintText: l10n?.searchProductHint ?? (isSwahili ? 'Tafuta bidhaa kwa jina au SKU...' : 'Search product by name or SKU...'),
              hintStyle: TextStyle(color: _textMuted, fontSize: 12),
              prefixIcon: Icon(Icons.search_rounded, color: _textMuted, size: 18),
              suffixIcon: _searchQuery.isNotEmpty
                  ? IconButton(
                      icon: Icon(Icons.clear, color: _textMuted, size: 16),
                      onPressed: () {
                        _searchController.clear();
                        setState(() => _searchQuery = '');
                      },
                    )
                  : null,
              contentPadding: const EdgeInsets.symmetric(vertical: 0, horizontal: 12),
              filled: true,
              fillColor: _bgColor,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
                borderSide: BorderSide(color: _dividerColor),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(10),
                borderSide: BorderSide(color: _dividerColor),
              ),
            ),
            onChanged: (val) {
              setState(() => _searchQuery = val);
            },
          ),
          const SizedBox(height: 10),

          // Unified Dropdowns Row
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                // 1. Period Dropdown
                _buildDropdownChip<String>(
                  value: _selectedPeriod,
                  items: periodOptions.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))).toList(),
                  onChanged: (val) {
                    if (val == 'custom') {
                      _selectCustomDateRange();
                    } else if (val != null) {
                      setState(() => _selectedPeriod = val);
                      _fetchReport();
                    }
                  },
                ),
                const SizedBox(width: 8),

                // 2. Category Filter Dropdown
                _buildDropdownChip<String>(
                  value: _filterCategory,
                  items: filterCategoryOptions.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))).toList(),
                  onChanged: (val) {
                    if (val != null) {
                      setState(() => _filterCategory = val);
                    }
                  },
                ),
                const SizedBox(width: 8),

                // 3. Sort Dropdown
                _buildDropdownChip<String>(
                  value: _sortBy,
                  items: sortOptions.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))).toList(),
                  onChanged: (val) {
                    if (val != null) {
                      setState(() => _sortBy = val);
                    }
                  },
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDropdownChip<T>({
    required T value,
    required List<DropdownMenuItem<T>> items,
    required ValueChanged<T?> onChanged,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: _dividerColor),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<T>(
          value: value,
          dropdownColor: _cardColor,
          style: TextStyle(color: _blueColor, fontSize: 11, fontWeight: FontWeight.bold),
          icon: Icon(Icons.arrow_drop_down, color: _blueColor, size: 18),
          items: items,
          onChanged: onChanged,
        ),
      ),
    );
  }

  Widget _buildSmartProductCard(Map<String, dynamic> item, AppLocalizations? l10n) {
    final name = item['name']?.toString() ?? 'Unknown';
    final qtySold = (item['qty_sold'] as num?)?.toDouble() ?? 0.0;
    final currentStock = (item['current_stock'] as num?)?.toDouble() ?? 0.0;
    final totalProfit = (item['total_profit'] as num?)?.toDouble() ?? 0.0;
    final coverDays = item['stock_cover_days'] as num?;
    final daysInStock = (item['days_in_stock'] as num?)?.toInt() ?? 30;
    final isNew = item['is_new_product'] == true;
    final recommendDiscount = item['recommend_discount'] == true;

    final locale = Localizations.localeOf(context);
    final isSwahili = locale.languageCode == 'sw';

    final status = item['status']?.toString() ?? 'Normal';
    final statusIcon = item['status_icon']?.toString() ?? '🟡';

    Color badgeColor;
    String statusText;

    if (recommendDiscount) {
      badgeColor = _purpleColor;
      statusText = isSwahili ? 'Punguza Bei' : 'Discount Rec.';
    } else if (status == 'Very Fast') {
      badgeColor = _greenColor;
      statusText = isSwahili ? 'Kasi Mno' : 'Very Fast';
    } else if (status == 'Fast') {
      badgeColor = _greenColor;
      statusText = isSwahili ? 'Inatoka Kasi' : 'Fast Selling';
    } else if (status == 'Normal') {
      badgeColor = _orangeColor;
      statusText = isSwahili ? 'Kawaida' : 'Normal';
    } else if (status == 'Slow') {
      badgeColor = Colors.grey;
      statusText = isSwahili ? 'Inachelewa' : 'Slow Moving';
    } else {
      badgeColor = Colors.grey.shade400;
      statusText = isSwahili ? 'Hakuna Mauzo' : 'No Sales';
    }

    final imgProvider = ImageHelper.getProductImage(item['image']);
    final isLowStock = currentStock <= 0 || (coverDays != null && coverDays < 7);

    return InkWell(
      onTap: () => _showProductDetailModal(item),
      borderRadius: BorderRadius.circular(12),
      child: Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: _cardColor,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: recommendDiscount ? _purpleColor.withValues(alpha: 0.5) : (isLowStock ? _redColor.withValues(alpha: 0.4) : _dividerColor)),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.015),
              blurRadius: 4,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                // Product Image
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: Container(
                    width: 44,
                    height: 44,
                    color: _blueColor.withValues(alpha: 0.1),
                    child: Image(
                      image: imgProvider,
                      fit: BoxFit.cover,
                      errorBuilder: (_, __, ___) => Icon(
                        Icons.inventory_2_outlined,
                        color: _blueColor,
                        size: 22,
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 10),

                // Title & SKU
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        name,
                        style: TextStyle(
                          color: _textColor,
                          fontSize: 13,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      Text(
                        'SKU: ${item['sku'] != null && item['sku'].toString().isNotEmpty ? item['sku'] : "N/A"} • ${isNew ? (isSwahili ? "🆕 Mpya (${daysInStock}d)" : "🆕 New (${daysInStock}d)") : (isSwahili ? "Siku $daysInStock dukani" : "$daysInStock days in stock")}',
                        style: TextStyle(color: _textMuted, fontSize: 10),
                      ),
                    ],
                  ),
                ),

                // Status Badge
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: badgeColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: badgeColor.withValues(alpha: 0.4)),
                  ),
                  child: Text(
                    recommendDiscount ? '🏷️ $statusText' : '$statusIcon $statusText',
                    style: TextStyle(
                      color: badgeColor,
                      fontSize: 10,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),

            // Metrics Row (Sold Qty, Stock Left, Profit)
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                _buildDetailColumn(l10n?.quantity ?? (isSwahili ? 'Iliyouzwa' : 'Sold Qty'), '${qtySold.toStringAsFixed(0)} Pcs'),
                _buildDetailColumn(l10n?.currentStockLabel ?? (isSwahili ? 'Stock Iliyopo' : 'Current Stock'), '${currentStock.toStringAsFixed(0)} Pcs'),
                _buildDetailColumn(l10n?.earnedProfit ?? (isSwahili ? 'Faida Iliyopatikana' : 'Profit Earned'), currencyFormatter.format(totalProfit), isColorGreen: true),
              ],
            ),

            const SizedBox(height: 8),
            Divider(color: _dividerColor, height: 1),
            const SizedBox(height: 6),

            // Stock Cover & Discount Recommendation Footer Line
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Row(
                    children: [
                      Icon(
                        recommendDiscount ? Icons.local_offer_rounded : (isLowStock ? Icons.warning_amber_rounded : Icons.check_circle_rounded),
                        size: 14,
                        color: recommendDiscount ? _purpleColor : (isLowStock ? _redColor : _greenColor),
                      ),
                      const SizedBox(width: 4),
                      Expanded(
                        child: Text(
                          recommendDiscount
                              ? '🏷️ ${isSwahili ? "Inakaa siku $daysInStock bila kuuzwa. Punguza bei!" : "In stock $daysInStock days. Discount recommended!"}'
                              : isNew
                                  ? '🆕 ${isSwahili ? "Bidhaa Mpya ($daysInStock d)" : "New Product ($daysInStock d)"}'
                                  : currentStock <= 0
                                      ? '🔴 ${l10n?.outOfStock ?? (isSwahili ? "Stock imeisha kabisa" : "Out of stock")}'
                                      : coverDays != null
                                          ? '⚠️ ${isSwahili ? "Stock itatosha siku ${coverDays.toStringAsFixed(1)} tu" : "Stock will cover ${coverDays.toStringAsFixed(1)} days"}'
                                          : '🟢 ${l10n?.stockOK ?? (isSwahili ? "Stock iko salama" : "Stock OK")}',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            color: recommendDiscount ? _purpleColor : (isLowStock ? _redColor : _greenColor),
                            fontSize: 10,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                Icon(Icons.chevron_right_rounded, color: _textMuted, size: 16),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildDetailColumn(String label, String value, {bool isBold = false, bool isColorGreen = false}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(color: _textMuted, fontSize: 9),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: TextStyle(
            color: isColorGreen ? _greenColor : _textColor,
            fontSize: 10,
            fontWeight: (isBold || isColorGreen) ? FontWeight.bold : FontWeight.w600,
          ),
        ),
      ],
    );
  }

  Widget _buildEmptyState(AppLocalizations? l10n) {
    final locale = Localizations.localeOf(context);
    final isSwahili = locale.languageCode == 'sw';

    return Container(
      padding: const EdgeInsets.all(24.0),
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: _dividerColor),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.query_stats_rounded, size: 48, color: _textMuted),
          const SizedBox(height: 12),
          Text(
            l10n?.noProductsOrServicesFound ?? (isSwahili ? 'Hakuna bidhaa kwenye kundi hili' : 'No products found in this filter'),
            style: TextStyle(
              color: _textColor,
              fontSize: 14,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            isSwahili ? 'Jaribu kubadili kichungi au kufanya utafutaji mwingine.' : 'Try changing filters or searching for another product.',
            textAlign: TextAlign.center,
            style: TextStyle(color: _textMuted, fontSize: 11),
          ),
        ],
      ),
    );
  }
}
