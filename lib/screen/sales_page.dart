import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'package:intl/intl.dart';
import '../services/product_api_service.dart';
import '../services/database_helper.dart';
import '../utils/theme_helper.dart';
import 'add_sale_page.dart';
import 'transaction_details_page.dart';
import 'item_settings_page.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'record_payment_form_page.dart';
import '../models/business_owner.dart';
import '../widgets/report_bottom_nav_bar.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/sales_transaction_card.dart';
import '../widgets/sales_category_tabs.dart';
import 'dashboard_page.dart';

class SalesPage extends StatefulWidget {
  final bool showReportBottomNav;
  final bool showDesktopSidebar;
  const SalesPage({
    super.key,
    this.showReportBottomNav = false,
    this.showDesktopSidebar = true,
  });

  @override
  State<SalesPage> createState() => _SalesPageState();
}

class _SalesPageState extends State<SalesPage> {
  bool _isLoading = true;
  List<Map<String, dynamic>> _allTransactions = [];
  List<Map<String, dynamic>> _filteredTransactions = [];
  String _searchQuery = '';
  final _searchController = TextEditingController();
  String _sortOrder = 'Newest first';
  bool _isFetching = false;
  bool _reloadRequested = false;
  String _selectedDateRange = 'All Time';
  DateTime? _customStartDate;
  DateTime? _customEndDate;
  SalesCategory _selectedCategory = SalesCategory.sales;
  Map<SalesCategory, int> _categoryCounts = {};
  bool _isDownloadingPdf = false;
  bool _isSharingPdf = false;

  BusinessOwner? _owner;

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

  int _saleDetailsId(Map<String, dynamic> tx) {
    final rawSale = tx['raw_tx'];
    if (rawSale is Map) {
      final remoteId = int.tryParse(rawSale['id']?.toString() ?? '');
      if (remoteId != null && remoteId > 0) return remoteId;

      final localId = int.tryParse(rawSale['local_id']?.toString() ?? '');
      if (localId != null && localId > 0) return localId;
    }

    return int.tryParse(tx['id']?.toString() ?? '') ?? 0;
  }

  bool _isProformaSale(dynamic sale) {
    if (sale is! Map) return false;
    final saleStatus = sale['sale_status']?.toString().toLowerCase();
    final paymentStatus = sale['payment_status']?.toString().toLowerCase();
    final paymentMethod = sale['payment_method']?.toString().toLowerCase();
    final saleNo = sale['sale_no']?.toString().toLowerCase() ?? '';
    final note = sale['note']?.toString().toLowerCase() ?? '';
    return saleStatus == 'proforma' ||
        paymentStatus == 'proforma' ||
        paymentMethod == 'proforma' ||
        saleNo.startsWith('prf') ||
        saleNo.startsWith('offline-prf') ||
        note.contains('proforma') ||
        sale['is_proforma'] == true ||
        sale['is_proforma'] == 1;
  }

  bool _isReturnedSale(dynamic sale) {
    if (sale is! Map) return false;
    final saleStatus = sale['sale_status']?.toString().toLowerCase();
    final paymentStatus = sale['payment_status']?.toString().toLowerCase();
    final returnsCount =
        int.tryParse(sale['returns_count']?.toString() ?? '0') ?? 0;
    final returnsList = sale['returns'];
    final hasReturns =
        returnsCount > 0 || (returnsList is List && returnsList.isNotEmpty);
    return saleStatus == 'returned' ||
        paymentStatus == 'returned' ||
        hasReturns ||
        sale['is_returned'] == true ||
        sale['is_returned'] == 1;
  }

  @override
  void initState() {
    super.initState();
    _loadOwner();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _fetchTransactions();
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  String _getBackendDateRange(String uiRange) {
    if (_customStartDate != null &&
        _customEndDate != null &&
        uiRange.contains(' - ')) {
      return 'custom';
    }
    switch (uiRange) {
      case 'Today':
        return 'today';
      case 'Yesterday':
        return 'yesterday';
      case 'Last 7 Days':
        return 'last_7_days';
      case 'Custom Range':
        return 'custom';
      case 'All Time':
      default:
        return 'all';
    }
  }

  Future<void> _shareSalesReport(BuildContext buttonContext) async {
    if (_isSharingPdf || _isDownloadingPdf) return;
    final box = buttonContext.findRenderObject() as RenderBox?;
    final bounds =
        box == null ? null : box.localToGlobal(Offset.zero) & box.size;
    final range = _getBackendDateRange(_selectedDateRange);
    final start =
        range == 'custom' && _customStartDate != null
            ? DateFormat('yyyy-MM-dd').format(_customStartDate!)
            : null;
    final end =
        range == 'custom' && _customEndDate != null
            ? DateFormat('yyyy-MM-dd').format(_customEndDate!)
            : null;
    setState(() => _isSharingPdf = true);
    try {
      final prefs = await SharedPreferences.getInstance();
      if (!mounted) return;
      await ProductApiService.downloadSalesPdf(
        context,
        branchId: prefs.getInt('current_branch_id'),
        dateRange: range,
        startDate: start,
        endDate: end,
        share: true,
        shareBounds: bounds,
      );
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Could not share the sales report. Please try again.',
            ),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isSharingPdf = false);
    }
  }

  // 100% Offline-First Data Loading Strategy
  Future<void> _fetchTransactions() async {
    if (_isFetching) {
      _reloadRequested = true;
      return;
    }
    _isFetching = true;
    if (mounted) setState(() => _isLoading = true);

    try {
      final prefs = await SharedPreferences.getInstance();
      final branchId = prefs.getInt('current_branch_id');
      if (!mounted) return;
      final l10n = AppLocalizations.of(context)!;

      // 1. INSTANT SQLITE CACHE LOAD (0ms Delay, 100% Offline-First)
      try {
        final cachedSales = await DatabaseHelper().getSales(branchId: branchId);
        if (cachedSales.isNotEmpty && mounted) {
          _processAndUpdateList(cachedSales, l10n);
          setState(() => _isLoading = false);
        }
      } catch (e) {
        debugPrint('Error loading cached sales: $e');
      }

      // 2. Upload any unsynced sales first so they are not duplicated during merge
      try {
        await ProductApiService.uploadUnsyncedSales().timeout(
          const Duration(seconds: 3),
        );
      } catch (e) {
        debugPrint('Error uploading unsynced sales: $e');
      }

      // Refresh the cache after sync so reviewable failures are visible even offline.
      final afterSync = await DatabaseHelper().getSales(branchId: branchId);
      if (mounted) _processAndUpdateList(afterSync, l10n);

      String backendDateRange = _getBackendDateRange(_selectedDateRange);
      String? startDateStr;
      String? endDateStr;
      if (backendDateRange == 'custom' &&
          _customStartDate != null &&
          _customEndDate != null) {
        startDateStr = DateFormat('yyyy-MM-dd').format(_customStartDate!);
        endDateStr = DateFormat('yyyy-MM-dd').format(_customEndDate!);
      }

      // 3. Fetch latest from backend with low timeout
      try {
        final res = await ProductApiService.fetchSalesFromBackend(
          branchId: branchId,
          dateRange: backendDateRange,
          startDate: startDateStr,
          endDate: endDateStr,
        ).timeout(const Duration(seconds: 4));

        if (res.isSuccess && res.data != null) {
          final dynamic salesData = res.data!['data'];
          List<dynamic> salesList = [];
          if (salesData is List) {
            salesList = salesData;
          } else if (salesData is Map && salesData['data'] is List) {
            salesList = salesData['data'];
          }

          // Cache to SQLite (only purge missing when fetching 'all' dates)
          try {
            await DatabaseHelper().saveSales(
              salesList,
              branchId: branchId,
              purgeMissing: backendDateRange == 'all',
            );
          } catch (e) {
            debugPrint('Error saving sales to SQLite: $e');
          }

          if (mounted) {
            final localSales = await DatabaseHelper().getSales(
              branchId: branchId,
            );
            final mergedSales = _mergeBackendAndLocalSales(
              backendSales: salesList,
              localSales: localSales,
            );
            _processAndUpdateList(mergedSales, l10n);
          }
        }
      } catch (e) {
        debugPrint('Backend fetch sales timeout or offline: $e');
      }
    } catch (e) {
      debugPrint('Error fetching transactions: $e');
    } finally {
      _isFetching = false;
      if (mounted) setState(() => _isLoading = false);
      if (_reloadRequested && mounted) {
        _reloadRequested = false;
        _fetchTransactions();
      }
    }
  }

  List<dynamic> _mergeBackendAndLocalSales({
    required List<dynamic> backendSales,
    required List<Map<String, dynamic>> localSales,
  }) {
    final merged = <dynamic>[...backendSales];
    final seenIds = <String>{};
    final seenSaleNos = <String>{};

    for (final sale in backendSales) {
      if (sale is! Map) continue;
      final id = sale['id']?.toString();
      final saleNo = sale['sale_no']?.toString();
      if (id != null && id.isNotEmpty) seenIds.add(id);
      if (saleNo != null && saleNo.isNotEmpty) seenSaleNos.add(saleNo);
    }

    for (final sale in localSales) {
      final isProforma = _isProformaSale(sale);
      final isUnsynced = sale['is_synced'] == 0 || sale['is_synced'] == false;
      if (!isProforma && !isUnsynced) continue;

      final id = sale['id']?.toString();
      final saleNo = sale['sale_no']?.toString();
      final alreadyInBackend =
          (id != null && id.isNotEmpty && seenIds.contains(id)) ||
          (saleNo != null && saleNo.isNotEmpty && seenSaleNos.contains(saleNo));
      if (!alreadyInBackend) {
        merged.add(sale);
      }
    }

    return merged;
  }

  void _processAndUpdateList(List<dynamic> salesList, AppLocalizations l10n) {
    List<Map<String, dynamic>> txList = [];

    for (var sale in salesList) {
      final createdAtStr = sale['created_at']?.toString() ?? '';
      final saleDateStr = sale['sale_date']?.toString() ?? '';
      final dateToParse = saleDateStr.isNotEmpty ? saleDateStr : createdAtStr;
      DateTime? saleDate;
      if (dateToParse.isNotEmpty) {
        try {
          saleDate = ThemeHelper.parseDateSafely(dateToParse);
        } catch (_) {}
      }
      saleDate ??= DateTime.now();

      final customerName =
          sale['customer'] != null
              ? (sale['customer']['name']?.toString() ?? l10n.cashSale)
              : l10n.cashSale;

      final creatorName =
          sale['creator'] != null
              ? (sale['creator']['name']?.toString() ?? l10n.systemCreator)
              : l10n.systemCreator;
      final isProforma = _isProformaSale(sale);
      final isReturned = !isProforma && _isReturnedSale(sale);
      final status =
          isProforma
              ? 'proforma'
              : (isReturned ? 'returned' : (sale['payment_status'] ?? 'due'));
      final saleDisplayNo = sale['sale_no'] ?? sale['id'] ?? sale['local_id'];
      final serialNumbers = _extractSaleSerials(sale);
      final items = SalesTransactionCard.itemSummary(sale);
      final searchText =
          '$saleDisplayNo $customerName $creatorName $items '
                  '${serialNumbers.join(' ')} ${SalesTransactionCard.itemSkus(sale)}'
              .toLowerCase();

      txList.add({
        'type': 'sale',
        'id': sale['id'] ?? sale['local_id'],
        'sale_no': sale['sale_no'] ?? 'N/A',
        'title':
            isProforma ? 'Proforma #$saleDisplayNo' : 'Sale #$saleDisplayNo',
        'subtitle': customerName,
        'amount': double.tryParse(sale['total']?.toString() ?? '') ?? 0.0,
        'date': saleDate,
        'status': status,
        'is_proforma': isProforma,
        'is_returned': isReturned,
        'creator': creatorName,
        'serial_numbers': serialNumbers,
        'item_summary': items,
        'search_text': searchText,
        'raw_sale': sale,
        'raw_tx': sale,
      });
    }

    // Sort by date descending
    txList.sort(
      (a, b) => (b['date'] as DateTime).compareTo(a['date'] as DateTime),
    );

    if (mounted) {
      setState(() {
        _allTransactions = txList;
        _filterTransactions(l10n);
      });
    }
  }

  List<String> _extractSaleSerials(dynamic sale) {
    if (sale is! Map) return const [];
    final items = sale['items'] ?? sale['raw_items'];
    List<dynamic> itemsList = const [];
    if (items is List) {
      itemsList = items;
    } else if (items is String && items.trim().isNotEmpty) {
      try {
        final decoded = json.decode(items);
        if (decoded is List) itemsList = decoded;
      } catch (_) {}
    }

    final result = <String>[];
    for (final item in itemsList) {
      if (item is! Map) continue;
      final rawSerials = item['serial_numbers'];
      if (rawSerials is List) {
        for (final s in rawSerials) {
          final text = s?.toString().trim() ?? '';
          if (text.isNotEmpty) result.add(text);
        }
      } else if (rawSerials is String && rawSerials.trim().isNotEmpty) {
        try {
          final decoded = json.decode(rawSerials);
          if (decoded is List) {
            for (final s in decoded) {
              final text = s?.toString().trim() ?? '';
              if (text.isNotEmpty) result.add(text);
            }
            continue;
          }
        } catch (_) {}
        for (final line in rawSerials.split(RegExp(r'[\r\n,]+'))) {
          final text = line.trim();
          if (text.isNotEmpty) result.add(text);
        }
      }
    }
    return result;
  }

  void _filterTransactions(AppLocalizations l10n) {
    List<Map<String, dynamic>> temp = List.from(_allTransactions);

    final terms = _searchQuery.toLowerCase().trim().split(RegExp(r'\s+'));
    if (_searchQuery.trim().isNotEmpty) {
      temp =
          temp.where((tx) {
            final text = tx['search_text'] as String;
            return terms.every(text.contains);
          }).toList();
    }

    // Filter by date range
    final now = DateTime.now();
    if (_selectedDateRange == 'Today') {
      temp =
          temp.where((tx) {
            final d = tx['date'] as DateTime;
            return d.year == now.year &&
                d.month == now.month &&
                d.day == now.day;
          }).toList();
    } else if (_selectedDateRange == 'Yesterday') {
      final yest = now.subtract(const Duration(days: 1));
      temp =
          temp.where((tx) {
            final d = tx['date'] as DateTime;
            return d.year == yest.year &&
                d.month == yest.month &&
                d.day == yest.day;
          }).toList();
    } else if (_selectedDateRange == 'Last 7 Days') {
      final limitDay = DateTime(
        now.year,
        now.month,
        now.day,
      ).subtract(const Duration(days: 6));
      temp =
          temp
              .where((tx) => !(tx['date'] as DateTime).isBefore(limitDay))
              .toList();
    } else if (_customStartDate != null &&
        _customEndDate != null &&
        _selectedDateRange.contains('-')) {
      final start = DateTime(
        _customStartDate!.year,
        _customStartDate!.month,
        _customStartDate!.day,
      );
      final end = DateTime(
        _customEndDate!.year,
        _customEndDate!.month,
        _customEndDate!.day,
        23,
        59,
        59,
        999,
        999,
      );
      temp =
          temp.where((tx) {
            final d = tx['date'] as DateTime;
            return !d.isBefore(start) && !d.isAfter(end);
          }).toList();
    }

    SalesCategory categoryOf(Map<String, dynamic> tx) =>
        tx['is_proforma'] == true
            ? SalesCategory.quotations
            : tx['is_returned'] == true
            ? SalesCategory.returns
            : SalesCategory.sales;
    final counts = {for (final category in SalesCategory.values) category: 0};
    for (final tx in temp) {
      final category = categoryOf(tx);
      counts[category] = counts[category]! + 1;
    }
    temp = temp.where((tx) => categoryOf(tx) == _selectedCategory).toList();

    temp.sort((a, b) {
      final byDate = (b['date'] as DateTime).compareTo(a['date'] as DateTime);
      switch (_sortOrder) {
        case 'Oldest first':
          return -byDate;
        case 'Highest amount':
          final result = (b['amount'] as num).compareTo(a['amount'] as num);
          return result == 0 ? byDate : result;
        case 'Lowest amount':
          final result = (a['amount'] as num).compareTo(b['amount'] as num);
          return result == 0 ? byDate : result;
        default:
          return byDate;
      }
    });
    setState(() {
      _filteredTransactions = temp;
      _categoryCounts = counts;
    });
  }

  // Summary Metrics Computations
  double get _totalSalesVolume {
    double total = 0.0;
    for (var tx in _filteredTransactions) {
      total += (tx['amount'] as num).toDouble();
    }
    return total;
  }

  double get _totalCostBP {
    double total = 0.0;
    for (var tx in _filteredTransactions) {
      final raw = tx['raw_tx'];
      if (raw != null) {
        final costStr = raw['items_sum_total_cost']?.toString() ?? '0';
        total += double.tryParse(costStr) ?? 0.0;
      }
    }
    return total;
  }

  int get _paidSalesCount {
    return _filteredTransactions.where((tx) => tx['status'] == 'paid').length;
  }

  double get _todaySalesTotal {
    final now = DateTime.now();
    double total = 0.0;
    for (final tx in _allTransactions) {
      if (tx['is_proforma'] == true || tx['is_returned'] == true) continue;
      final d = tx['date'] as DateTime?;
      if (d != null &&
          d.year == now.year &&
          d.month == now.month &&
          d.day == now.day) {
        total += (tx['amount'] as num?)?.toDouble() ?? 0.0;
      }
    }
    return total;
  }

  int get _todaySalesCount {
    final now = DateTime.now();
    int count = 0;
    for (final tx in _allTransactions) {
      if (tx['is_proforma'] == true || tx['is_returned'] == true) continue;
      final d = tx['date'] as DateTime?;
      if (d != null &&
          d.year == now.year &&
          d.month == now.month &&
          d.day == now.day) {
        count++;
      }
    }
    return count;
  }

  Future<void> _changeDateRange() async {
    final l10n = AppLocalizations.of(context)!;
    final ranges = [
      'All Time',
      'Today',
      'Yesterday',
      'Last 7 Days',
      'Custom Range',
    ];
    final selected = await showModalBottomSheet<String>(
      context: context,
      backgroundColor: ThemeHelper.bgColor(context),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return SafeArea(
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  margin: const EdgeInsets.only(top: 12, bottom: 8),
                  height: 4,
                  width: 40,
                  decoration: BoxDecoration(
                    color: ThemeHelper.dividerColor(context),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Text(
                    'Filter by Date Range',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: ThemeHelper.textColor(context),
                    ),
                  ),
                ),
                Divider(color: ThemeHelper.dividerColor(context)),
                ...ranges.map((r) {
                  String label = r == 'All Time' ? l10n.filterAllTime : r;

                  return ListTile(
                    title: Text(
                      label,
                      style: TextStyle(
                        color: ThemeHelper.textColor(context),
                        fontWeight:
                            _selectedDateRange == r
                                ? FontWeight.bold
                                : FontWeight.normal,
                      ),
                    ),
                    trailing: Radio<String>(
                      value: r,
                      groupValue: _selectedDateRange,
                      activeColor: const Color(0xFF10B981),
                      onChanged: (val) => Navigator.pop(context, val),
                    ),
                    onTap: () => Navigator.pop(context, r),
                  );
                }),
              ],
            ),
          ),
        );
      },
    );

    if (!mounted) return;
    if (selected != null) {
      if (selected == 'Custom Range') {
        final DateTimeRange? picked = await showDateRangePicker(
          context: context,
          firstDate: DateTime(2020),
          lastDate: DateTime(2030),
          initialDateRange:
              _customStartDate != null && _customEndDate != null
                  ? DateTimeRange(
                    start: _customStartDate!,
                    end: _customEndDate!,
                  )
                  : null,
        );
        if (!mounted) return;
        if (picked != null) {
          setState(() {
            _customStartDate = picked.start;
            _customEndDate = picked.end;
            _selectedDateRange =
                '${DateFormat('dd MMM').format(picked.start)} - ${DateFormat('dd MMM').format(picked.end)}';
          });
          _filterTransactions(l10n);
          _fetchTransactions();
        }
      } else {
        setState(() {
          _selectedDateRange = selected;
        });
        _filterTransactions(l10n);
        _fetchTransactions();
      }
    }
  }

  void _recordPayment() {
    final l10n = AppLocalizations.of(context)!;
    final pendingTx =
        _allTransactions
            .where((tx) => (tx['type'] == 'sale') && tx['status'] != 'paid')
            .toList();

    if (pendingTx.isEmpty) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(l10n.noPendingSalesFound)));
      return;
    }

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: ThemeHelper.bgColor(context),
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) {
        return DraggableScrollableSheet(
          initialChildSize: 0.6,
          maxChildSize: 0.9,
          minChildSize: 0.4,
          expand: false,
          builder: (context, scrollController) {
            return SafeArea(
              child: Column(
                children: [
                  Container(
                    margin: const EdgeInsets.only(top: 12, bottom: 8),
                    height: 4,
                    width: 40,
                    decoration: BoxDecoration(
                      color: ThemeHelper.dividerColor(context),
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.all(16.0),
                    child: Text(
                      l10n.recordPaymentTitle,
                      style: TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                        color: ThemeHelper.textColor(context),
                      ),
                    ),
                  ),
                  Divider(color: ThemeHelper.dividerColor(context)),
                  Expanded(
                    child: ListView.builder(
                      controller: scrollController,
                      itemCount: pendingTx.length,
                      itemBuilder: (context, index) {
                        final tx = pendingTx[index];
                        final isSale = tx['type'] == 'sale';
                        final rawData = tx['raw_tx'];
                        double due = 0.0;
                        if (rawData['due_amount'] != null) {
                          due =
                              double.tryParse(
                                rawData['due_amount'].toString(),
                              ) ??
                              0.0;
                        } else {
                          double total =
                              double.tryParse(
                                rawData['total']?.toString() ?? '0',
                              ) ??
                              0.0;
                          double paid =
                              double.tryParse(
                                rawData['paid_amount']?.toString() ??
                                    rawData['amount_paid']?.toString() ??
                                    rawData['paid']?.toString() ??
                                    '0',
                              ) ??
                              0.0;
                          due = total - paid;
                        }
                        if (due < 0) due = 0;

                        return ListTile(
                          title: Text(
                            tx['title'],
                            style: TextStyle(
                              color: isSale ? Colors.blue : Colors.orange,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          subtitle: Text(
                            '${isSale ? "Customer" : "Supplier"}: ${tx['subtitle']}\nDue: TSh ${NumberFormat('#,###').format(due)}',
                            style: TextStyle(
                              color: ThemeHelper.textMuted(context),
                            ),
                          ),
                          trailing: const Icon(Icons.chevron_right),
                          onTap: () async {
                            Navigator.pop(context);
                            final bool? paid = await Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder:
                                    (context) => RecordPaymentFormPage(
                                      txId: rawData['id'],
                                      dueAmount: due,
                                      isSale: isSale,
                                      title: tx['title'],
                                      subtitle: tx['subtitle'],
                                    ),
                              ),
                            );
                            if (paid == true) {
                              _fetchTransactions();
                            }
                          },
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

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final currencyFormatter = NumberFormat.currency(
      symbol: 'TSh ',
      decimalDigits: 0,
    );

    final cardColor = ThemeHelper.cardColor(context);
    final bgColor = ThemeHelper.bgColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return LayoutBuilder(
      builder: (context, constraints) {
        final isDesktop = constraints.maxWidth >= 900;

        final pageScaffold = Scaffold(
          backgroundColor: bgColor,
          appBar: AppBar(
            backgroundColor: bgColor,
            elevation: 0,
            title: Text(
              'Sales Report',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: textColor,
                fontWeight: FontWeight.bold,
                fontSize: isDesktop ? 20 : 18,
              ),
            ),
            actions: [
              // Offline-First Ready Status Chip
              if (constraints.maxWidth >= 1100)
                Container(
                  margin: const EdgeInsets.symmetric(
                    vertical: 10,
                    horizontal: 4,
                  ),
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 4,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFF10B981).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: const Color(0xFF10B981).withValues(alpha: 0.3),
                    ),
                  ),
                  child: Row(
                    children: const [
                      Icon(
                        Icons.offline_pin_outlined,
                        size: 14,
                        color: Color(0xFF10B981),
                      ),
                      SizedBox(width: 4),
                      Text(
                        'Offline First',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF10B981),
                        ),
                      ),
                    ],
                  ),
                ),
              Builder(
                builder:
                    (buttonContext) => IconButton(
                      tooltip: 'Share PDF / WhatsApp',
                      icon:
                          _isSharingPdf
                              ? SizedBox(
                                width: 20,
                                height: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: textColor,
                                ),
                              )
                              : Icon(Icons.share_outlined, color: textColor),
                      onPressed:
                          _isSharingPdf || _isDownloadingPdf
                              ? null
                              : () => _shareSalesReport(buttonContext),
                    ),
              ),
              IconButton(
                icon:
                    _isDownloadingPdf
                        ? SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            valueColor: AlwaysStoppedAnimation<Color>(
                              textColor,
                            ),
                          ),
                        )
                        : Icon(Icons.print, color: textColor),
                tooltip: 'Print PDF',
                onPressed:
                    _isDownloadingPdf || _isSharingPdf
                        ? null
                        : () async {
                          setState(() => _isDownloadingPdf = true);
                          try {
                            final prefs = await SharedPreferences.getInstance();
                            if (!context.mounted) return;
                            final branchId = prefs.getInt('current_branch_id');

                            String backendDateRange = _getBackendDateRange(
                              _selectedDateRange,
                            );
                            String? startDateStr;
                            String? endDateStr;
                            if (backendDateRange == 'custom' &&
                                _customStartDate != null &&
                                _customEndDate != null) {
                              startDateStr = DateFormat(
                                'yyyy-MM-dd',
                              ).format(_customStartDate!);
                              endDateStr = DateFormat(
                                'yyyy-MM-dd',
                              ).format(_customEndDate!);
                            }

                            await ProductApiService.downloadSalesPdf(
                              context,
                              branchId: branchId,
                              dateRange: backendDateRange,
                              startDate: startDateStr,
                              endDate: endDateStr,
                            );
                          } finally {
                            if (mounted) {
                              setState(() => _isDownloadingPdf = false);
                            }
                          }
                        },
              ),
              IconButton(
                icon: Icon(Icons.settings_outlined, color: textColor),
                onPressed: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (context) => const ItemSettingsPage(),
                    ),
                  );
                },
              ),
            ],
          ),
          body: LayoutBuilder(
            builder: (context, bodyConstraints) {
              final wide =
                  bodyConstraints.maxWidth >= 800 &&
                  MediaQuery.textScalerOf(context).scale(14) <= 20;
              return Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 1280),
                  child: Column(
                    children: [
                      Expanded(
                        child: RefreshIndicator(
                          onRefresh: _fetchTransactions,
                          child: CustomScrollView(
                            keyboardDismissBehavior:
                                ScrollViewKeyboardDismissBehavior.onDrag,
                            physics: const AlwaysScrollableScrollPhysics(),
                            slivers: [
                              SliverToBoxAdapter(
                                child: Padding(
                                  padding: const EdgeInsets.all(16),
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      _buildSummaryDashboard(
                                        wide,
                                        currencyFormatter,
                                        cardColor,
                                        textColor,
                                        textMuted,
                                        dividerColor,
                                      ),
                                      const SizedBox(height: 16),
                                      TextField(
                                        controller: _searchController,
                                        onChanged: (value) {
                                          _searchQuery = value;
                                          _filterTransactions(l10n);
                                        },
                                        style: TextStyle(color: textColor),
                                        decoration: InputDecoration(
                                          hintText: l10n.searchTransactionsHint,
                                          prefixIcon: const Icon(Icons.search),
                                          suffixIcon:
                                              _searchQuery.isEmpty
                                                  ? null
                                                  : IconButton(
                                                    tooltip: 'Clear search',
                                                    icon: const Icon(
                                                      Icons.close,
                                                    ),
                                                    onPressed: () {
                                                      _searchController.clear();
                                                      _searchQuery = '';
                                                      _filterTransactions(l10n);
                                                    },
                                                  ),
                                          filled: true,
                                          fillColor: cardColor,
                                          border: OutlineInputBorder(
                                            borderRadius: BorderRadius.circular(
                                              12,
                                            ),
                                            borderSide: BorderSide(
                                              color: dividerColor,
                                            ),
                                          ),
                                        ),
                                      ),
                                      const SizedBox(height: 12),
                                      SalesCategoryTabs(
                                        selected: _selectedCategory,
                                        counts: _categoryCounts,
                                        onChanged: (category) {
                                          _selectedCategory = category;
                                          _filterTransactions(l10n);
                                        },
                                      ),
                                      const SizedBox(height: 8),
                                      Wrap(
                                        spacing: 12,
                                        runSpacing: 4,
                                        crossAxisAlignment:
                                            WrapCrossAlignment.center,
                                        children: [
                                          OutlinedButton.icon(
                                            onPressed: _changeDateRange,
                                            icon: const Icon(
                                              Icons.date_range_outlined,
                                              size: 18,
                                            ),
                                            label: Text(
                                              _selectedDateRange == 'All Time'
                                                  ? l10n.filterAllTime
                                                  : _selectedDateRange,
                                            ),
                                          ),
                                          PopupMenuButton<String>(
                                            tooltip: 'Sort sales',
                                            initialValue: _sortOrder,
                                            onSelected: (value) {
                                              _sortOrder = value;
                                              _filterTransactions(l10n);
                                            },
                                            itemBuilder:
                                                (_) => [
                                                  for (final order in [
                                                    'Newest first',
                                                    'Oldest first',
                                                    'Highest amount',
                                                    'Lowest amount',
                                                  ])
                                                    PopupMenuItem(
                                                      value: order,
                                                      child: Text(order),
                                                    ),
                                                ],
                                            child: Padding(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                    vertical: 12,
                                                  ),
                                              child: Row(
                                                mainAxisSize: MainAxisSize.min,
                                                children: [
                                                  const Icon(
                                                    Icons.sort,
                                                    size: 18,
                                                  ),
                                                  const SizedBox(width: 6),
                                                  Flexible(
                                                    child: Text(
                                                      _sortOrder,
                                                      maxLines: 2,
                                                      overflow:
                                                          TextOverflow.ellipsis,
                                                    ),
                                                  ),
                                                  const Icon(
                                                    Icons.arrow_drop_down,
                                                    size: 18,
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ),
                                          Text(
                                            '${_filteredTransactions.length} / ${_allTransactions.length} sales',
                                            style: TextStyle(color: textMuted),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                              if (_isLoading)
                                const SliverToBoxAdapter(
                                  child: LinearProgressIndicator(minHeight: 2),
                                ),
                              if (wide && _filteredTransactions.isNotEmpty)
                                SliverToBoxAdapter(
                                  child: Padding(
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 32,
                                      vertical: 12,
                                    ),
                                    child: Row(
                                      children: [
                                        Expanded(
                                          flex: 4,
                                          child: Text(
                                            'Sale / Customer',
                                            style: TextStyle(color: textMuted),
                                          ),
                                        ),
                                        Expanded(
                                          flex: 2,
                                          child: Text(
                                            'Date / Created by',
                                            style: TextStyle(color: textMuted),
                                          ),
                                        ),
                                        Expanded(
                                          flex: 2,
                                          child: Text(
                                            'Status',
                                            style: TextStyle(color: textMuted),
                                          ),
                                        ),
                                        Expanded(
                                          flex: 2,
                                          child: Text(
                                            'Amount',
                                            textAlign: TextAlign.end,
                                            style: TextStyle(color: textMuted),
                                          ),
                                        ),
                                        const SizedBox(width: 24),
                                      ],
                                    ),
                                  ),
                                ),
                              if (_filteredTransactions.isEmpty)
                                SliverFillRemaining(
                                  hasScrollBody: false,
                                  child: Padding(
                                    padding: const EdgeInsets.all(24),
                                    child: Column(
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
                                      children: [
                                        Icon(
                                          Icons.receipt_long_outlined,
                                          size: 48,
                                          color: textMuted,
                                        ),
                                        const SizedBox(height: 12),
                                        Text(
                                          _isLoading
                                              ? 'Loading sales…'
                                              : 'No ${_selectedCategory.label(l10n).toLowerCase()} found',
                                          textAlign: TextAlign.center,
                                          style: TextStyle(
                                            color: textColor,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                        if (!_isLoading) ...[
                                          const SizedBox(height: 8),
                                          Text(
                                            _allTransactions.isEmpty
                                                ? l10n.tapToAddFirstSale
                                                : 'Try another search or date range.',
                                            textAlign: TextAlign.center,
                                            style: TextStyle(color: textMuted),
                                          ),
                                        ],
                                      ],
                                    ),
                                  ),
                                )
                              else
                                SliverPadding(
                                  padding: const EdgeInsets.fromLTRB(
                                    16,
                                    0,
                                    16,
                                    16,
                                  ),
                                  sliver: SliverList.builder(
                                    itemCount: _filteredTransactions.length,
                                    itemBuilder: (context, index) {
                                      final tx = _filteredTransactions[index];
                                      final raw = tx['raw_tx'] as Map? ?? const {};
                                      return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
                                      SalesTransactionCard(
                                        transaction: tx,
                                        wide: wide,
                                        onTap: () async {
                                          final changed = await Navigator.push<
                                            bool
                                          >(
                                            context,
                                            MaterialPageRoute(
                                              builder:
                                                  (_) => TransactionDetailsPage(
                                                    saleId: _saleDetailsId(tx),
                                                  ),
                                            ),
                                          );
                                          if (changed == true && mounted) {
                                            _fetchTransactions();
                                          }
                                        },
                                      ),
                                      if (raw['sync_state'] == 'requires_review')
                                        Padding(
                                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
                                          child: Row(children: [
                                            Expanded(child: Text(raw['sync_error']?.toString() ?? 'Sync needs review', style: const TextStyle(color: Colors.red))),
                                            TextButton(onPressed: () async {
                                              final id = raw['local_id'];
                                              if (id is int) {
                                                await DatabaseHelper().retrySaleSync(id);
                                                await _fetchTransactions();
                                              }
                                            }, child: const Text('Retry sync')),
                                          ]),
                                        ),
                                      ]);
                                    },
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                      SafeArea(
                        top: false,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 16,
                            vertical: 10,
                          ),
                          decoration: BoxDecoration(
                            color: bgColor,
                            border: Border(
                              top: BorderSide(color: dividerColor),
                            ),
                          ),
                          child: Row(
                            children: [
                              Expanded(
                                child: Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 12,
                                    vertical: 8,
                                  ),
                                  decoration: BoxDecoration(
                                    color: const Color(
                                      0xFF10B981,
                                    ).withValues(alpha: 0.1),
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(
                                      color: const Color(
                                        0xFF10B981,
                                      ).withValues(alpha: 0.3),
                                    ),
                                  ),
                                  child: Row(
                                    children: [
                                      const Icon(
                                        Icons.today_rounded,
                                        size: 18,
                                        color: Color(0xFF10B981),
                                      ),
                                      const SizedBox(width: 8),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Text(
                                              Localizations.localeOf(
                                                        context,
                                                      ).languageCode ==
                                                      'sw'
                                                  ? 'Mauzo ya Leo ($_todaySalesCount)'
                                                  : "Today's Sales ($_todaySalesCount)",
                                              style: TextStyle(
                                                fontSize: 10.5,
                                                fontWeight: FontWeight.w700,
                                                color: textMuted,
                                              ),
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                            ),
                                            Text(
                                              currencyFormatter.format(
                                                _todaySalesTotal,
                                              ),
                                              style: const TextStyle(
                                                fontSize: 13.5,
                                                fontWeight: FontWeight.w900,
                                                color: Color(0xFF10B981),
                                              ),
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
                              if (_hasPermission('create_sales')) ...[
                                const SizedBox(width: 12),
                                Expanded(
                                  child: FilledButton.icon(
                                    onPressed: () async {
                                      final added = await Navigator.push<bool>(
                                        context,
                                        MaterialPageRoute(
                                          builder: (_) => const AddSalePage(),
                                        ),
                                      );
                                      if (added == true && mounted) {
                                        _fetchTransactions();
                                      }
                                    },
                                    icon: const Icon(Icons.add),
                                    label: Text(
                                      l10n.newSale,
                                      textAlign: TextAlign.center,
                                    ),
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
          bottomNavigationBar:
              widget.showReportBottomNav
                  ? const ReportBottomNavBar(activeIndex: 0)
                  : null,
        );

        if (isDesktop && widget.showDesktopSidebar) {
          return Scaffold(
            backgroundColor: bgColor,
            body: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                DesktopSidebar(
                  currentIndex: 5,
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

        return pageScaffold;
      },
    );
  }

  // Dashboard KPI Summary Row Header
  Widget _buildSummaryDashboard(
    bool isDesktop,
    NumberFormat currencyFormatter,
    Color cardColor,
    Color textColor,
    Color textMuted,
    Color dividerColor,
  ) {
    final cards = [
      _buildKpiCard(
        title: 'Total Sales Volume',
        value: currencyFormatter.format(_totalSalesVolume),
        subtitle: '${_filteredTransactions.length} Transactions',
        icon: Icons.payments_outlined,
        accentColor: const Color(0xFF3B82F6),
        cardColor: cardColor,
        textColor: textColor,
        textMuted: textMuted,
        dividerColor: dividerColor,
      ),
      _buildKpiCard(
        title: 'Total Items Cost (BP)',
        value: currencyFormatter.format(_totalCostBP),
        subtitle: 'Inventory Cost',
        icon: Icons.inventory_2_outlined,
        accentColor: Colors.orangeAccent,
        cardColor: cardColor,
        textColor: textColor,
        textMuted: textMuted,
        dividerColor: dividerColor,
      ),
      _buildKpiCard(
        title: 'Paid Transactions',
        value: '$_paidSalesCount Paid',
        subtitle:
            'Status: ${_filteredTransactions.isNotEmpty ? ((_paidSalesCount / _filteredTransactions.length) * 100).toStringAsFixed(0) : 0}% Paid',
        icon: Icons.check_circle_outline,
        accentColor: const Color(0xFF059669),
        cardColor: cardColor,
        textColor: textColor,
        textMuted: textMuted,
        dividerColor: dividerColor,
      ),
    ];

    if (isDesktop) {
      return Row(
        children:
            cards
                .map(
                  (c) => Expanded(
                    child: Padding(
                      padding: const EdgeInsets.only(right: 12.0),
                      child: c,
                    ),
                  ),
                )
                .toList(),
      );
    } else {
      return SizedBox(
        height: MediaQuery.textScalerOf(context).scale(60) + 40,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          itemCount: cards.length,
          separatorBuilder: (_, __) => const SizedBox(width: 10),
          itemBuilder:
              (context, index) => SizedBox(width: 240, child: cards[index]),
        ),
      );
    }
  }

  Widget _buildKpiCard({
    required String title,
    required String value,
    required String subtitle,
    required IconData icon,
    required Color accentColor,
    required Color cardColor,
    required Color textColor,
    required Color textMuted,
    required Color dividerColor,
  }) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: cardColor,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: dividerColor),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: accentColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(icon, size: 20, color: accentColor),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  title,
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: textMuted,
                  ),
                  maxLines: 1,
                ),
                const SizedBox(height: 2),
                Text(
                  value,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w900,
                    color: textColor,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: TextStyle(
                    fontSize: 9,
                    color: accentColor,
                    fontWeight: FontWeight.w600,
                  ),
                  maxLines: 1,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
