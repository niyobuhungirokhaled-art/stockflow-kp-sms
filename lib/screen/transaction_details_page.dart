import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/product_api_service.dart';
import '../services/database_helper.dart';
import '../utils/theme_helper.dart';
import '../utils/image_helper.dart';
import 'add_sale_page.dart';
import 'dashboard_page.dart';
import 'invoice_preview_page.dart';
import '../models/business_owner.dart';
import '../widgets/desktop_sidebar.dart';
import '../widgets/sale_return_dialog.dart';

class TransactionDetailsPage extends StatefulWidget {
  final int saleId;

  const TransactionDetailsPage({super.key, required this.saleId});

  @override
  State<TransactionDetailsPage> createState() => _TransactionDetailsPageState();
}

class _TransactionDetailsPageState extends State<TransactionDetailsPage> {
  bool _isLoading = true;
  Map<String, dynamic>? _saleData;
  bool _isBillingItemsExpanded = true;
  BusinessOwner? _owner;
  String _ownerName = '';
  String _businessType = 'both';

  bool _isSw(BuildContext context) =>
      Localizations.localeOf(context).languageCode == 'sw';

  String _txt(BuildContext context, String en, String sw) =>
      _isSw(context) ? sw : en;

  String _saleItemUnit(Map item) {
    final product = item['product'];
    final service = item['service'];
    for (final unit in [
      item['unit'],
      product is Map ? product['unit'] : null,
      service is Map ? service['unit'] : null,
    ]) {
      final labels = unit is Map ? [unit['short_name'], unit['name']] : [unit];
      for (final label in labels) {
        if (label is String && label.trim().isNotEmpty) {
          return label.trim().toUpperCase();
        }
      }
    }
    return 'PCS';
  }

  String _paymentStatusLabel(BuildContext context, String status) {
    switch (status.toLowerCase()) {
      case 'paid':
        return _txt(context, 'PAID', 'IMELIPWA');
      case 'partial':
        return _txt(context, 'PARTIAL', 'NUSU');
      case 'proforma':
        return 'PROFORMA';
      case 'returned':
        return _txt(context, 'RETURNED', 'IMERUDISHWA');
      default:
        return _txt(context, 'UNPAID', 'HAIJALIPWA');
    }
  }

  String _paymentMethodLabel(BuildContext context, String method) {
    switch (method.toLowerCase()) {
      case 'cash':
        return _txt(context, 'CASH', 'TASLIMU');
      case 'mobile_money':
        return _txt(context, 'MOBILE MONEY', 'PESA YA SIMU');
      case 'bank':
        return _txt(context, 'BANK TRANSFER', 'HAMISHO LA BENKI');
      case 'card':
        return _txt(context, 'CARD', 'KADI');
      case 'proforma':
        return 'PROFORMA';
      default:
        return method.toUpperCase();
    }
  }

  Future<void> _loadOwner() async {
    final owner = await DatabaseHelper().getOwner();
    if (owner != null && mounted) {
      setState(() {
        _owner = owner;
        _ownerName = owner.name;
        _businessType = owner.businessType;
      });
    }
  }

  bool _hasPermission(String permission) {
    if (_owner == null) return false;
    if (_owner!.role == 'business_owner') return true;
    return _owner!.permissions.contains(permission);
  }

  void _handleSidebarTabSelected(int index) {
    if (index == 1) {
      Navigator.pop(context);
      return;
    }

    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (context) => DashboardPage(initialIndex: index),
      ),
    );
  }

  @override
  void initState() {
    super.initState();
    _loadOwner();
    _fetchDetails();
  }

  Future<void> _fetchDetails() async {
    var shouldFetchRemote = true;

    // 1. Try loading from local SQLite database first for instant (0ms) display
    try {
      final localSale = await DatabaseHelper().getSaleById(widget.saleId);
      if (localSale != null && mounted) {
        setState(() {
          _saleData = localSale;
          _isLoading = false;
        });

        final remoteId = int.tryParse(localSale['id']?.toString() ?? '');
        final isSynced =
            localSale['is_synced'] == 1 || localSale['is_synced'] == true;
        shouldFetchRemote = isSynced && remoteId == widget.saleId;
      }
    } catch (e) {
      debugPrint('Error loading local sale details: $e');
    }

    if (_saleData == null && mounted) {
      setState(() => _isLoading = true);
    }

    if (!shouldFetchRemote) {
      if (mounted) setState(() => _isLoading = false);
      return;
    }

    // 2. Fetch fresh details from backend in background to update cache
    try {
      final res = await ProductApiService.fetchSaleDetails(widget.saleId);
      if (res.isSuccess && res.data != null) {
        final remoteData = res.data!['data'];
        if (mounted) {
          setState(() {
            _saleData = remoteData;
          });
        }
        try {
          await DatabaseHelper().saveSales([remoteData], purgeMissing: false);
        } catch (e) {
          debugPrint('Error saving remote sale details to SQLite: $e');
        }
      } else if (_saleData == null && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res.message ?? 'An error occurred')),
        );
      }
    } catch (e) {
      debugPrint('Error fetching sale details from network: $e');
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _deleteSale() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            backgroundColor: ThemeHelper.cardColor(context),
            title: Text(
              _txt(context, 'Delete Sale', 'Futa Mauzo'),
              style: TextStyle(
                color: ThemeHelper.textColor(context),
                fontWeight: FontWeight.bold,
              ),
            ),
            content: Text(
              _txt(
                context,
                'Are you sure you want to delete this sale? This will reverse the stock changes.',
                'Una uhakika unataka kufuta mauzo haya? Hii itarudisha mabadiliko ya stoku.',
              ),
              style: TextStyle(color: ThemeHelper.textColor(context)),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: Text(_txt(context, 'Cancel', 'Ghairi')),
              ),
              TextButton(
                onPressed: () => Navigator.pop(context, true),
                child: Text(
                  _txt(context, 'Delete', 'Futa'),
                  style: TextStyle(color: Colors.red),
                ),
              ),
            ],
          ),
    );

    if (confirm == true) {
      if (mounted) setState(() => _isLoading = true);
      final res = await ProductApiService.deleteSale(widget.saleId);
      if (res.isSuccess) {
        await DatabaseHelper().deleteSale(widget.saleId);
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                _txt(
                  context,
                  'Sale deleted successfully.',
                  'Mauzo yamefutwa kikamilifu.',
                ),
              ),
            ),
          );
          Navigator.pop(context, true);
        }
      } else {
        if (mounted) {
          setState(() => _isLoading = false);
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(res.message ?? 'An error occurred')),
          );
        }
      }
    }
  }

  Future<void> _convertToRealSale() async {
    if (_saleData == null) return;

    final confirm = await showDialog<bool>(
      context: context,
      builder:
          (context) => AlertDialog(
            backgroundColor: ThemeHelper.cardColor(context),
            title: Text(
              _txt(context, 'Convert to Real Sale', 'Badili Kuwa Mauzo Halisi'),
              style: TextStyle(
                color: ThemeHelper.textColor(context),
                fontWeight: FontWeight.bold,
              ),
            ),
            content: Text(
              _txt(
                context,
                'Are you sure you want to convert this proforma invoice to a real sale? This will reduce product stock.',
                'Je, una uhakika unataka kubadili Proforma Invoice hii kuwa Mauzo Halisi? Hii itapunguza idadi ya bidhaa kwenye stoku.',
              ),
              style: TextStyle(color: ThemeHelper.textColor(context)),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: Text(_txt(context, 'Cancel', 'Ghairi')),
              ),
              ElevatedButton(
                onPressed: () => Navigator.pop(context, true),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF10B981),
                ),
                child: Text(
                  _txt(context, 'Convert to Sale', 'Badili Kuwa Mauzo'),
                  style: TextStyle(color: Colors.white),
                ),
              ),
            ],
          ),
    );

    if (confirm != true) return;

    setState(() => _isLoading = true);

    try {
      final dbHelper = DatabaseHelper();
      final saleId = widget.saleId;
      final branchId = _saleData!['branch_id'] as int? ?? 1;

      // 1. Deduct stock for all items
      final rawItems = _saleData!['items'] ?? _saleData!['raw_items'];
      List itemsList = [];
      if (rawItems is List) {
        itemsList = rawItems;
      } else if (rawItems is String) {
        try {
          itemsList = json.decode(rawItems);
        } catch (_) {}
      }

      for (var item in itemsList) {
        final pId =
            item['product_id'] ??
            item['product']?['id'] ??
            item['product_local_id'];
        final qty = (item['quantity'] as num?)?.toDouble() ?? 1.0;
        if (pId != null) {
          final int productId =
              pId is int ? pId : int.tryParse(pId.toString()) ?? 0;
          if (productId > 0) {
            await dbHelper.updateLocalStock(
              productId,
              qty,
              'decrease',
              branchId: branchId,
            );
          }
        }
      }

      // 2. Update local SQLite sale record
      final db = await dbHelper.database;
      await db.update(
        'sales',
        {'sale_status': 'completed', 'payment_status': 'paid', 'is_synced': 0},
        where: 'id = ? OR local_id = ?',
        whereArgs: [saleId, saleId],
      );

      // 3. Try network update if online
      try {
        await ProductApiService.updateSale(saleId, {
          'sale_status': 'completed',
          'payment_status': 'paid',
        });
      } catch (e) {
        debugPrint('Network update sale failed: $e');
      }

      // 4. Reload details
      await _fetchDetails();

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              _txt(
                context,
                'Proforma has been converted to a real sale and stock has been reduced!',
                'Proforma imebadilishwa kuwa Mauzo Halisi na stoku imepunguzwa!',
              ),
            ),
            backgroundColor: const Color(0xFF10B981),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('${_txt(context, 'Error', 'Kosa')}: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Widget _buildProformaBanner(BuildContext context) {
    if (_saleData == null || _saleData!['sale_status'] != 'proforma') {
      return const SizedBox.shrink();
    }

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 16),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFEFF6FF),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFF93C5FD)),
      ),
      child: Row(
        children: [
          const Icon(
            Icons.request_quote_outlined,
            color: Color(0xFF1E40AF),
            size: 24,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _txt(context, 'Proforma Invoice', 'Hati ya Proforma Invoice'),
                  style: const TextStyle(
                    color: Color(0xFF1E40AF),
                    fontWeight: FontWeight.bold,
                    fontSize: 14,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  _txt(
                    context,
                    'This document has not reduced stock. Convert it if the sale is complete.',
                    'Hati hii haijapunguza bidhaa kwenye stoku. Bonyeza badili ikiwa mauzo yamekamilika.',
                  ),
                  style: const TextStyle(
                    color: Color(0xFF1E3A8A),
                    fontSize: 11.5,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          ElevatedButton.icon(
            onPressed: _isLoading ? null : _convertToRealSale,
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF10B981),
              foregroundColor: Colors.white,
              elevation: 0,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(8),
              ),
            ),
            icon: const Icon(Icons.check_circle_outline, size: 16),
            label: Text(
              _txt(context, 'Convert to Sale', 'Badili Kuwa Mauzo'),
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openInvoicePreview() async {
    if (_saleData == null) return;

    try {
      final dbHelper = DatabaseHelper();
      final owner = await dbHelper.getOwner();
      final branch = await dbHelper.getBranch();

      // Get cached invoice settings instantly without blocking UI
      final settings = await ProductApiService.getInvoiceSettingsCached();

      if (mounted) {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder:
                (context) => InvoicePreviewPage(
                  saleData: _saleData!,
                  customerName:
                      _saleData!['customer'] != null
                          ? (_saleData!['customer']['name']?.toString() ??
                              _txt(context, 'Cash Sale', 'Mauzo ya Taslimu'))
                          : _txt(context, 'Cash Sale', 'Mauzo ya Taslimu'),
                  businessName: owner?.name ?? 'My Business',
                  vatNumber: owner?.vatNumber,
                  vrn: owner?.vrn,
                  branchPhone: branch?.phone,
                  invoiceSettings: settings,
                ),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              '${_txt(context, 'Error generating invoice', 'Hitilafu imetokea wakati wa kutengeneza invoice')}: $e',
            ),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Widget _buildProductThumbnail(dynamic product, dynamic item) {
    final imgVal =
        product?['image'] ??
        item?['image'] ??
        product?['photo'] ??
        item?['photo'];
    final productName =
        product?['name']?.toString() ?? _txt(context, 'Product', 'Bidhaa');
    final firstChar =
        productName.isNotEmpty ? productName[0].toUpperCase() : 'P';

    if (imgVal != null && imgVal.toString().trim().isNotEmpty) {
      return Container(
        width: 44,
        height: 44,
        decoration: BoxDecoration(
          color: ThemeHelper.bgColor(context),
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: ThemeHelper.dividerColor(context)),
        ),
        clipBehavior: Clip.antiAlias,
        child: Image(
          image: ImageHelper.getProductImage(
            imgVal,
            targetWidth: 88,
            targetHeight: 88,
          ),
          fit: BoxFit.cover,
          errorBuilder:
              (context, error, stackTrace) => Container(
                color: Theme.of(context).primaryColor.withValues(alpha: 0.15),
                alignment: Alignment.center,
                child: Text(
                  firstChar,
                  style: TextStyle(
                    color: Theme.of(context).primaryColor,
                    fontWeight: FontWeight.bold,
                    fontSize: 18,
                  ),
                ),
              ),
        ),
      );
    }

    return Container(
      width: 44,
      height: 44,
      decoration: BoxDecoration(
        color: Theme.of(context).primaryColor.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: Theme.of(context).primaryColor.withValues(alpha: 0.3),
        ),
      ),
      alignment: Alignment.center,
      child: Text(
        firstChar,
        style: TextStyle(
          color: Theme.of(context).primaryColor,
          fontWeight: FontWeight.bold,
          fontSize: 18,
        ),
      ),
    );
  }

  Widget _buildInvoiceHeaderCard(BuildContext context) {
    final saleNo =
        _saleData!['sale_no']?.toString() ?? _saleData!['id'].toString();
    String formattedDate = _txt(context, 'N/A', 'Hakuna');
    try {
      final parsed = ThemeHelper.parseDateSafely(
        _saleData!['sale_date'].toString(),
      );
      formattedDate = DateFormat(
        'dd MMM yyyy',
        Localizations.localeOf(context).languageCode,
      ).format(parsed);
    } catch (_) {
      formattedDate =
          _saleData!['sale_date']?.toString() ?? _txt(context, 'N/A', 'Hakuna');
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _txt(context, 'Invoice Number', 'Namba ya Invoice'),
                  style: TextStyle(
                    color: ThemeHelper.textMuted(context),
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 4),
                SelectableText(
                  saleNo,
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontSize: 17,
                    fontWeight: FontWeight.bold,
                    letterSpacing: 0.5,
                  ),
                ),
              ],
            ),
          ),
          Container(
            height: 36,
            width: 1,
            color: ThemeHelper.dividerColor(context),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _txt(context, 'Date', 'Tarehe'),
                  style: TextStyle(
                    color: ThemeHelper.textMuted(context),
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  formattedDate,
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCustomerCard(BuildContext context) {
    final customer = _saleData!['customer'];
    final customerName =
        customer != null
            ? (customer['name']?.toString() ??
                _txt(context, 'Cash Sale', 'Mauzo ya Taslimu'))
            : _txt(context, 'Cash Sale', 'Mauzo ya Taslimu');
    final customerPhone =
        customer != null ? customer['phone']?.toString() : null;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFF10B981).withValues(alpha: 0.15),
              shape: BoxShape.circle,
              border: Border.all(
                color: const Color(0xFF10B981).withValues(alpha: 0.3),
              ),
            ),
            child: const Icon(
              Icons.person_outline,
              color: Color(0xFF10B981),
              size: 24,
            ),
          ),
          const SizedBox(width: 16),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  _txt(context, 'Customer', 'Mteja'),
                  style: TextStyle(
                    color: ThemeHelper.textMuted(context),
                    fontSize: 11,
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  customerName,
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontSize: 17,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                if (customerPhone != null && customerPhone.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Row(
                      children: [
                        Icon(
                          Icons.phone,
                          size: 13,
                          color: ThemeHelper.textMuted(context),
                        ),
                        const SizedBox(width: 4),
                        Text(
                          customerPhone,
                          style: TextStyle(
                            color: ThemeHelper.textMuted(context),
                            fontSize: 13,
                          ),
                        ),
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

  Widget _buildBillingItemsCard(
    BuildContext context,
    NumberFormat currencyFormatter,
  ) {
    final items = (_saleData!['items'] as List?) ?? [];
    final itemsSubtotal = items.fold<double>(0.0, (sum, item) {
      if (item is! Map) return sum;
      final qty = double.tryParse(item['quantity']?.toString() ?? '') ?? 0.0;
      final price =
          double.tryParse(
            (item['price'] ?? item['unit_price'] ?? item['sell_price'])
                    ?.toString() ??
                '',
          ) ??
          0.0;
      return sum + (qty * price);
    });
    final subtotal =
        double.tryParse(_saleData!['subtotal']?.toString() ?? '') ??
        itemsSubtotal;
    final discount =
        double.tryParse(_saleData!['discount']?.toString() ?? '') ?? 0.0;
    final tax = double.tryParse(_saleData!['tax']?.toString() ?? '') ?? 0.0;
    final additionalCharges =
        double.tryParse(_saleData!['additional_charges']?.toString() ?? '') ??
        0.0;
    final roundOff =
        double.tryParse(_saleData!['round_off']?.toString() ?? '') ?? 0.0;

    return Container(
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          InkWell(
            onTap: () {
              setState(() {
                _isBillingItemsExpanded = !_isBillingItemsExpanded;
              });
            },
            borderRadius: const BorderRadius.vertical(top: Radius.circular(16)),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Row(
                    children: [
                      Text(
                        _txt(context, 'Billing Items', 'Bidhaa za Mauzo'),
                        style: TextStyle(
                          color: ThemeHelper.textColor(context),
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(width: 8),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 2,
                        ),
                        decoration: BoxDecoration(
                          color: Theme.of(
                            context,
                          ).primaryColor.withValues(alpha: 0.15),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          '${items.length}',
                          style: TextStyle(
                            color: Theme.of(context).primaryColor,
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                  Icon(
                    _isBillingItemsExpanded
                        ? Icons.keyboard_arrow_up
                        : Icons.keyboard_arrow_down,
                    color: ThemeHelper.textColor(context),
                  ),
                ],
              ),
            ),
          ),
          if (_isBillingItemsExpanded) ...[
            Divider(height: 1, color: ThemeHelper.dividerColor(context)),
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: items.length,
              separatorBuilder:
                  (context, index) => Divider(
                    height: 1,
                    color: ThemeHelper.dividerColor(
                      context,
                    ).withValues(alpha: 0.5),
                  ),
              itemBuilder: (context, index) {
                final item = items[index];
                final product = item is Map ? item['product'] : null;
                final service = item is Map ? item['service'] : null;
                final productName =
                    product?['name']?.toString() ??
                    service?['name']?.toString() ??
                    (item is Map ? item['name']?.toString() : null) ??
                    (item is Map ? item['product_name']?.toString() : null) ??
                    (item is Map ? item['service_name']?.toString() : null) ??
                    'Unknown';
                final qty =
                    double.tryParse(item['quantity']?.toString() ?? '') ?? 0.0;
                final price =
                    double.tryParse(
                      (item['price'] ??
                                  item['unit_price'] ??
                                  item['sell_price'])
                              ?.toString() ??
                          '',
                    ) ??
                    0.0;
                final unit = _saleItemUnit(item);
                final itemTotal = qty * price;

                return Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 12,
                  ),
                  child: Row(
                    children: [
                      _buildProductThumbnail(product, item),
                      const SizedBox(width: 14),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              productName,
                              style: TextStyle(
                                color: ThemeHelper.textColor(context),
                                fontSize: 15,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              '${qty % 1 == 0 ? qty.toInt() : qty} $unit × ${currencyFormatter.format(price)}',
                              style: TextStyle(
                                color: ThemeHelper.textMuted(context),
                                fontSize: 13,
                              ),
                            ),
                            if (item is Map &&
                                item['serial_numbers'] != null &&
                                item['serial_numbers']
                                    .toString()
                                    .trim()
                                    .isNotEmpty &&
                                item['serial_numbers'].toString() != '[]') ...[
                              const SizedBox(height: 4),
                              Wrap(
                                spacing: 4,
                                runSpacing: 4,
                                children:
                                    (item['serial_numbers'] is List
                                            ? (item['serial_numbers'] as List)
                                                .map((e) => e.toString())
                                            : item['serial_numbers']
                                                .toString()
                                                .split(RegExp(r'[\r\n,]+')))
                                        .map((s) => s.trim())
                                        .where((s) => s.isNotEmpty)
                                        .map(
                                          (serial) => Container(
                                            padding: const EdgeInsets.symmetric(
                                              horizontal: 6,
                                              vertical: 2,
                                            ),
                                            decoration: BoxDecoration(
                                              color: const Color(
                                                0xFF6366F1,
                                              ).withValues(alpha: 0.12),
                                              borderRadius:
                                                  BorderRadius.circular(6),
                                              border: Border.all(
                                                color: const Color(
                                                  0xFF6366F1,
                                                ).withValues(alpha: 0.3),
                                              ),
                                            ),
                                            child: Row(
                                              mainAxisSize: MainAxisSize.min,
                                              children: [
                                                const Icon(
                                                  Icons.qr_code_2_rounded,
                                                  size: 11,
                                                  color: Color(0xFF6366F1),
                                                ),
                                                const SizedBox(width: 3),
                                                Text(
                                                  serial,
                                                  style: const TextStyle(
                                                    fontSize: 10.5,
                                                    fontWeight: FontWeight.w700,
                                                    color: Color(0xFF6366F1),
                                                  ),
                                                ),
                                              ],
                                            ),
                                          ),
                                        )
                                        .toList(),
                              ),
                            ],
                            if ((double.tryParse(
                                      item['returned_quantity']?.toString() ??
                                          '',
                                    ) ??
                                    0) >
                                0)
                              Text(
                                '${_txt(context, 'Returned', 'Imerudishwa')}: ${item['returned_quantity']} ${item['return_unit'] ?? unit}',
                                style: const TextStyle(
                                  color: Colors.orangeAccent,
                                  fontSize: 12,
                                ),
                              ),
                          ],
                        ),
                      ),
                      Text(
                        currencyFormatter.format(itemTotal),
                        style: TextStyle(
                          color: ThemeHelper.textColor(context),
                          fontSize: 15,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
            Divider(height: 1, color: ThemeHelper.dividerColor(context)),
            Padding(
              padding: const EdgeInsets.all(16.0),
              child: Column(
                children: [
                  _buildSummaryRow(
                    context,
                    _txt(context, 'Subtotal', 'Jumla Ndogo'),
                    currencyFormatter.format(subtotal),
                  ),
                  if (discount > 0)
                    _buildSummaryRow(
                      context,
                      _txt(context, 'Discount', 'Punguzo'),
                      '- ${currencyFormatter.format(discount)}',
                      valueColor: Colors.redAccent,
                    ),
                  if (tax > 0)
                    _buildSummaryRow(
                      context,
                      _txt(context, 'Tax', 'Kodi'),
                      '+ ${currencyFormatter.format(tax)}',
                    ),
                  if (additionalCharges > 0)
                    _buildSummaryRow(
                      context,
                      _txt(context, 'Additional Charges', 'Gharama za Ziada'),
                      '+ ${currencyFormatter.format(additionalCharges)}',
                    ),
                  if (roundOff != 0)
                    _buildSummaryRow(
                      context,
                      _txt(context, 'Round Off', 'Marekebisho'),
                      '${roundOff > 0 ? '+' : ''} ${currencyFormatter.format(roundOff)}',
                    ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSummaryRow(
    BuildContext context,
    String label,
    String value, {
    Color? valueColor,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(
            label,
            style: TextStyle(
              color: ThemeHelper.textMuted(context),
              fontSize: 13,
              fontWeight: FontWeight.w500,
            ),
          ),
          Text(
            value,
            style: TextStyle(
              color: valueColor ?? ThemeHelper.textColor(context),
              fontSize: 14,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildPaymentSummaryCard(
    BuildContext context,
    NumberFormat currencyFormatter,
  ) {
    final totalAmt =
        double.tryParse(_saleData!['total']?.toString() ?? '') ?? 0.0;
    final paidAmt =
        double.tryParse(_saleData!['paid_amount']?.toString() ?? '') ?? 0.0;
    final dueAmt =
        double.tryParse(_saleData!['due_amount']?.toString() ?? '') ??
        (totalAmt - paidAmt);
    final String paymentStatus =
        _saleData!['payment_status']?.toString() ?? 'unpaid';

    Color statusColor;
    String statusText;
    if (paymentStatus.toLowerCase() == 'paid') {
      statusColor = const Color(0xFF10B981);
      statusText = 'PAID';
    } else if (paymentStatus.toLowerCase() == 'partial') {
      statusColor = Colors.orange;
      statusText = _paymentStatusLabel(context, paymentStatus);
    } else {
      statusColor = Colors.redAccent;
      statusText = _paymentStatusLabel(context, paymentStatus);
    }
    if (paymentStatus.toLowerCase() == 'paid') {
      statusText = _paymentStatusLabel(context, paymentStatus);
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _txt(context, 'Total Amount', 'Jumla ya Kiasi'),
                style: TextStyle(
                  color: ThemeHelper.textColor(context),
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                ),
              ),
              Text(
                currencyFormatter.format(totalAmt),
                style: TextStyle(
                  color: Theme.of(context).primaryColor,
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _txt(context, 'Received Amount', 'Kiasi Kilichopokelewa'),
                style: TextStyle(
                  color: ThemeHelper.textMuted(context),
                  fontSize: 13,
                ),
              ),
              Text(
                currencyFormatter.format(paidAmt),
                style: TextStyle(
                  color: ThemeHelper.textColor(context),
                  fontSize: 14,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _txt(context, 'Due Amount', 'Kiasi Kinachodaiwa'),
                style: TextStyle(
                  color:
                      dueAmt > 0
                          ? Colors.redAccent
                          : ThemeHelper.textMuted(context),
                  fontSize: 13,
                  fontWeight: dueAmt > 0 ? FontWeight.bold : FontWeight.normal,
                ),
              ),
              Text(
                currencyFormatter.format(dueAmt),
                style: TextStyle(
                  color:
                      dueAmt > 0
                          ? Colors.redAccent
                          : ThemeHelper.textColor(context),
                  fontSize: 14,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _txt(context, 'Payment Mode', 'Njia ya Malipo'),
                style: TextStyle(
                  color: ThemeHelper.textMuted(context),
                  fontSize: 13,
                ),
              ),
              Text(
                _paymentMethodLabel(
                  context,
                  _saleData!['payment_method']?.toString() ?? 'cash',
                ),
                style: TextStyle(
                  color: ThemeHelper.textColor(context),
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _txt(context, 'Payment Status', 'Hali ya Malipo'),
                style: TextStyle(
                  color: ThemeHelper.textMuted(context),
                  fontSize: 13,
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 10,
                  vertical: 4,
                ),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: statusColor.withValues(alpha: 0.4)),
                ),
                child: Text(
                  statusText,
                  style: TextStyle(
                    color: statusColor,
                    fontSize: 12,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ),
            ],
          ),
          if (dueAmt > 0) ...[
            const SizedBox(height: 16),
            Divider(height: 1, color: ThemeHelper.dividerColor(context)),
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton.icon(
                onPressed: () => _showRecordPaymentDialog(dueAmt),
                icon: const Icon(Icons.payment, size: 18),
                label: Text(_txt(context, 'Record Payment', 'Lipia Salio')),
                style: ElevatedButton.styleFrom(
                  backgroundColor: Theme.of(context).primaryColor,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                  elevation: 0,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildSyncAndCreatorCard(BuildContext context) {
    final creatorName =
        _saleData!['creator'] != null
            ? (_saleData!['creator']['name']?.toString() ??
                _txt(context, 'System', 'Mfumo'))
            : _txt(context, 'System', 'Mfumo');

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: ThemeHelper.cardColor(context),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: ThemeHelper.dividerColor(context)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.04),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: const Color(0xFF10B981).withValues(alpha: 0.15),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.cloud_done_outlined,
                  color: Color(0xFF10B981),
                  size: 18,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  _txt(
                    context,
                    'Entry is synced successfully!',
                    'Taarifa imesawazishwa kikamilifu!',
                  ),
                  style: TextStyle(
                    color: ThemeHelper.textColor(context),
                    fontWeight: FontWeight.w600,
                    fontSize: 13,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Divider(height: 1, color: ThemeHelper.dividerColor(context)),
          const SizedBox(height: 12),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                _txt(context, 'Recorded By', 'Imeandikwa Na'),
                style: TextStyle(
                  color: ThemeHelper.textMuted(context),
                  fontSize: 13,
                ),
              ),
              Text(
                creatorName,
                style: TextStyle(
                  color: ThemeHelper.textColor(context),
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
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
    final currencyFormatter = NumberFormat.currency(
      symbol: 'TSh ',
      decimalDigits: 0,
    );
    final useDesktopLayout = MediaQuery.sizeOf(context).width >= 900;

    final detailsScaffold = Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      appBar: AppBar(
        backgroundColor: ThemeHelper.bgColor(context),
        elevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: ThemeHelper.textColor(context)),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          _txt(context, 'Sale Details', 'Maelezo ya Mauzo'),
          style: TextStyle(
            color: ThemeHelper.textColor(context),
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          if (_hasPermission('return_sales') && _saleData != null)
            IconButton(
              icon: const Icon(
                Icons.assignment_return_outlined,
                color: Colors.orangeAccent,
              ),
              tooltip: _txt(context, 'Return Items', 'Rudisha Bidhaa'),
              onPressed: _isLoading ? null : _returnItems,
            ),
          IconButton(
            icon: Icon(
              Icons.receipt_long_outlined,
              color: ThemeHelper.textColor(context),
            ),
            tooltip: _txt(context, 'View Invoice', 'Tazama Invoice'),
            onPressed: _openInvoicePreview,
          ),
          if (_hasPermission('delete_sales'))
            IconButton(
              icon: const Icon(Icons.delete_outline, color: Colors.redAccent),
              tooltip: _txt(context, 'Delete Sale', 'Futa Mauzo'),
              onPressed: _deleteSale,
            ),
        ],
      ),
      body:
          _isLoading
              ? const Center(child: CircularProgressIndicator())
              : _saleData == null
              ? Center(
                child: Text(
                  _txt(
                    context,
                    'Failed to load sale details.',
                    'Imeshindwa kupakia maelezo ya mauzo.',
                  ),
                  style: TextStyle(color: ThemeHelper.textMuted(context)),
                ),
              )
              : Column(
                children: [
                  Expanded(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.all(16.0),
                      child: LayoutBuilder(
                        builder: (context, constraints) {
                          final isDesktop = constraints.maxWidth >= 800;

                          if (isDesktop) {
                            return Center(
                              child: ConstrainedBox(
                                constraints: const BoxConstraints(
                                  maxWidth: 960,
                                ),
                                child: Column(
                                  children: [
                                    _buildProformaBanner(context),
                                    Row(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        // Left Column (Customer & Items)
                                        Expanded(
                                          flex: 6,
                                          child: Column(
                                            children: [
                                              _buildInvoiceHeaderCard(context),
                                              const SizedBox(height: 16),
                                              _buildCustomerCard(context),
                                              const SizedBox(height: 16),
                                              _buildBillingItemsCard(
                                                context,
                                                currencyFormatter,
                                              ),
                                            ],
                                          ),
                                        ),
                                        const SizedBox(width: 16),
                                        // Right Column (Payment, Sync, Actions)
                                        Expanded(
                                          flex: 5,
                                          child: Column(
                                            children: [
                                              _buildPaymentSummaryCard(
                                                context,
                                                currencyFormatter,
                                              ),
                                              const SizedBox(height: 16),
                                              _buildSyncAndCreatorCard(context),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                            );
                          }

                          // Mobile layout
                          return Center(
                            child: ConstrainedBox(
                              constraints: const BoxConstraints(maxWidth: 600),
                              child: Column(
                                children: [
                                  _buildProformaBanner(context),
                                  _buildInvoiceHeaderCard(context),
                                  const SizedBox(height: 16),
                                  _buildCustomerCard(context),
                                  const SizedBox(height: 16),
                                  _buildBillingItemsCard(
                                    context,
                                    currencyFormatter,
                                  ),
                                  const SizedBox(height: 16),
                                  _buildPaymentSummaryCard(
                                    context,
                                    currencyFormatter,
                                  ),
                                  const SizedBox(height: 16),
                                  _buildSyncAndCreatorCard(context),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
                  ),

                  // Bottom Action Bar (Centered and constrained)
                  if (!useDesktopLayout)
                    Container(
                      width: double.infinity,
                      decoration: BoxDecoration(
                        color: ThemeHelper.cardColor(context),
                        border: Border(
                          top: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                      ),
                      child: Center(
                        child: ConstrainedBox(
                          constraints: const BoxConstraints(maxWidth: 960),
                          child: Padding(
                            padding: const EdgeInsets.symmetric(
                              vertical: 10,
                              horizontal: 16,
                            ),
                            child: SafeArea(
                              top: false,
                              child: Row(
                                mainAxisAlignment:
                                    MainAxisAlignment.spaceAround,
                                children: [
                                  _buildBottomActionItem(
                                    Icons.receipt_long_outlined,
                                    _txt(
                                      context,
                                      'View Invoice',
                                      'Tazama Invoice',
                                    ),
                                    _openInvoicePreview,
                                  ),
                                  _buildBottomActionItem(
                                    Icons.copy,
                                    _txt(context, 'Duplicate', 'Nakili'),
                                    () {
                                      if (_saleData != null) {
                                        Navigator.push(
                                          context,
                                          MaterialPageRoute(
                                            builder:
                                                (context) => AddSalePage(
                                                  duplicateSaleData: _saleData,
                                                ),
                                          ),
                                        );
                                      }
                                    },
                                  ),
                                  _buildBottomActionItem(
                                    Icons.more_horiz,
                                    _txt(context, 'More', 'Zaidi'),
                                    _showMoreActionsSheet,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      ),
                    ),
                ],
              ),
    );

    if (!useDesktopLayout) {
      return detailsScaffold;
    }

    return Scaffold(
      backgroundColor: ThemeHelper.bgColor(context),
      body: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          DesktopSidebar(
            currentIndex: 1,
            onTabSelected: _handleSidebarTabSelected,
            ownerName: _ownerName,
            businessType: _businessType,
            hasPermission: _hasPermission,
          ),
          Expanded(child: detailsScaffold),
        ],
      ),
    );
  }

  void _showMoreActionsSheet() {
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return Container(
          decoration: BoxDecoration(
            color: ThemeHelper.cardColor(context),
            borderRadius: const BorderRadius.only(
              topLeft: Radius.circular(20),
              topRight: Radius.circular(20),
            ),
          ),
          child: SafeArea(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const SizedBox(height: 8),
                Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: ThemeHelper.dividerColor(context),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                const SizedBox(height: 16),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16),
                  child: Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      _txt(context, 'More Actions', 'Vitendo Zaidi'),
                      style: TextStyle(
                        color: ThemeHelper.textColor(context),
                        fontSize: 18,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                const Divider(height: 1),
                ListTile(
                  leading: Icon(
                    Icons.copy,
                    color: ThemeHelper.textColor(context),
                  ),
                  title: Text(
                    _txt(context, 'Duplicate Transaction', 'Nakili Muamala'),
                    style: TextStyle(
                      color: ThemeHelper.textColor(context),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  subtitle: Text(
                    _txt(
                      context,
                      'Copy this transaction to create a new sale.',
                      'Nakili muamala huu ili kuunda mauzo mapya.',
                    ),
                    style: TextStyle(
                      color: ThemeHelper.textMuted(context),
                      fontSize: 12,
                    ),
                  ),
                  onTap: () {
                    Navigator.pop(context); // Close bottom sheet
                    if (_saleData != null) {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder:
                              (context) =>
                                  AddSalePage(duplicateSaleData: _saleData),
                        ),
                      );
                    }
                  },
                ),
                if (_hasPermission('return_sales'))
                  ListTile(
                    leading: const Icon(
                      Icons.assignment_return_outlined,
                      color: Colors.orangeAccent,
                    ),
                    title: Text(
                      _txt(context, 'Return Items', 'Rudisha Bidhaa'),
                      style: TextStyle(
                        color: ThemeHelper.textColor(context),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    subtitle: Text(
                      _txt(
                        context,
                        'Choose items and quantities to return.',
                        'Chagua bidhaa na quantity ya kurudisha.',
                      ),
                      style: TextStyle(
                        color: ThemeHelper.textMuted(context),
                        fontSize: 12,
                      ),
                    ),
                    onTap: () {
                      Navigator.pop(context); // Close bottom sheet
                      _returnItems();
                    },
                  ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        );
      },
    );
  }

  Future<void> _returnItems() async {
    if (!_hasPermission('return_sales') || _saleData == null || _isLoading) {
      return;
    }
    if (_saleData!['is_synced'] == 0 || _saleData!['is_synced'] == false) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _txt(
              context,
              'Sync this sale before returning items.',
              'Sawazisha sale hii kwanza kabla ya kurudisha bidhaa.',
            ),
          ),
        ),
      );
      return;
    }
    setState(() => _isLoading = true);
    final saleId =
        int.tryParse(_saleData!['id']?.toString() ?? '') ?? widget.saleId;
    // Always get fresh server quantities before opening the return form.
    final response = await ProductApiService.fetchSaleDetails(saleId);
    if (!mounted) return;
    setState(() => _isLoading = false);
    if (!response.isSuccess || response.data?['data'] is! Map) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _txt(
              context,
              'Connect to the server to return items.',
              'Unganisha na server ili kurudisha bidhaa.',
            ),
          ),
        ),
      );
      return;
    }
    final sale = Map<String, dynamic>.from(response.data!['data']);
    setState(() => _saleData = sale);
    final items =
        (sale['items'] as List? ?? [])
            .whereType<Map>()
            .map((item) => Map<String, dynamic>.from(item))
            .where(
              (item) =>
                  (double.tryParse(item['returnable_quantity'].toString()) ??
                      0) >
                  0,
            )
            .toList();
    if (items.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _txt(
              context,
              'This sale has no items available to return.',
              'Sale hii haina bidhaa zinazoweza kurudishwa.',
            ),
          ),
        ),
      );
      return;
    }
    final result = await showDialog<Map<String, dynamic>>(
      context: context,
      barrierDismissible: false,
      builder:
          (context) => SaleReturnDialog(
            items: items,
            isSw: _isSw(context),
            onSubmit:
                (quantities, method, reason, note) =>
                    ProductApiService.returnSaleItems(
                      saleId: saleId,
                      items: quantities,
                      refundMethod: method,
                      reason: reason,
                      note: note,
                    ),
          ),
    );
    if (!mounted || result == null) return;
    final updated = Map<String, dynamic>.from(result['data']);
    setState(() => _saleData = updated);
    final refund = result['return'];
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          '${_txt(context, 'Return recorded', 'Marejesho yamehifadhiwa')}: ${refund?['return_no'] ?? ''}. '
          '${_txt(context, 'Refund', 'Malipo yaliyorejeshwa')}: ${refund?['refund_amount'] ?? 0}',
        ),
      ),
    );
    try {
      await DatabaseHelper().saveSales([updated], purgeMissing: false);
    } catch (e) {
      debugPrint('Could not cache returned sale: $e');
    }
  }

  Widget _buildBottomActionItem(
    IconData icon,
    String label,
    VoidCallback onTap,
  ) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(8),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 4, horizontal: 8),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, color: ThemeHelper.textColor(context), size: 22),
            const SizedBox(height: 4),
            Text(
              label,
              style: TextStyle(
                color: ThemeHelper.textColor(context),
                fontSize: 10,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _showRecordPaymentDialog(double maxDue) {
    final amountController = TextEditingController(
      text: maxDue.toStringAsFixed(0),
    );
    final noteController = TextEditingController();
    String selectedMethod = 'cash';

    showDialog(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              backgroundColor: ThemeHelper.cardColor(context),
              title: Text(
                _txt(context, 'Record Payment', 'Sajili Malipo'),
                style: TextStyle(
                  color: ThemeHelper.textColor(context),
                  fontWeight: FontWeight.bold,
                ),
              ),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${_txt(context, 'Max Due', 'Deni Lililosalia')}: TSh ${NumberFormat('#,###').format(maxDue)}',
                      style: TextStyle(
                        color: Colors.redAccent,
                        fontWeight: FontWeight.w600,
                        fontSize: 14,
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      _txt(context, 'Amount to Pay', 'Kiasi cha Kulipa'),
                      style: TextStyle(
                        color: ThemeHelper.textColor(context),
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextFormField(
                      controller: amountController,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        hintText: _txt(context, 'Enter amount', 'Weka kiasi'),
                        hintStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      _txt(context, 'Payment Method', 'Njia ya Malipo'),
                      style: TextStyle(
                        color: ThemeHelper.textColor(context),
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 8),
                    DropdownButtonFormField<String>(
                      value: selectedMethod,
                      dropdownColor: ThemeHelper.cardColor(context),
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      decoration: InputDecoration(
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                      ),
                      items: [
                        DropdownMenuItem(
                          value: 'cash',
                          child: Text(_txt(context, 'Cash', 'Taslimu')),
                        ),
                        const DropdownMenuItem(
                          value: 'mobile_money',
                          child: Text('Mobile Money'),
                        ),
                        DropdownMenuItem(
                          value: 'bank',
                          child: Text(
                            _txt(context, 'Bank Transfer', 'Hamisho la Benki'),
                          ),
                        ),
                        DropdownMenuItem(
                          value: 'card',
                          child: Text(_txt(context, 'Card', 'Kadi')),
                        ),
                      ],
                      onChanged: (val) {
                        if (val != null) {
                          setDialogState(() {
                            selectedMethod = val;
                          });
                        }
                      },
                    ),
                    const SizedBox(height: 16),
                    Text(
                      _txt(context, 'Note (Optional)', 'Maoni (Sio lazima)'),
                      style: TextStyle(
                        color: ThemeHelper.textColor(context),
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextFormField(
                      controller: noteController,
                      style: TextStyle(color: ThemeHelper.textColor(context)),
                      maxLines: 2,
                      decoration: InputDecoration(
                        hintText: _txt(context, 'Enter note', 'Weka maoni'),
                        hintStyle: TextStyle(
                          color: ThemeHelper.textMuted(context),
                        ),
                        filled: true,
                        fillColor: ThemeHelper.bgColor(context),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(10),
                          borderSide: BorderSide(
                            color: ThemeHelper.dividerColor(context),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: Text(_txt(context, 'Cancel', 'Ghairi')),
                ),
                TextButton(
                  onPressed: () async {
                    final amtStr = amountController.text.trim();
                    if (amtStr.isEmpty) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(
                            _txt(
                              context,
                              'Please enter an amount',
                              'Tafadhali weka kiasi',
                            ),
                          ),
                        ),
                      );
                      return;
                    }
                    final amt = double.tryParse(amtStr);
                    if (amt == null || amt <= 0) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(
                            _txt(
                              context,
                              'Please enter a valid amount',
                              'Tafadhali weka kiasi sahihi',
                            ),
                          ),
                        ),
                      );
                      return;
                    }
                    if (amt > maxDue) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(
                            _txt(
                              context,
                              'Amount cannot exceed remaining due',
                              'Kiasi hakiwezi kuzidi deni lililosalia',
                            ),
                          ),
                        ),
                      );
                      return;
                    }

                    final messenger = ScaffoldMessenger.of(context);
                    final paymentRecordedText = _txt(
                      context,
                      'Payment recorded successfully!',
                      'Malipo yamesajiliwa kikamilifu!',
                    );
                    final failedToRecordPaymentText = _txt(
                      context,
                      'Failed to record payment',
                      'Imeshindwa kusajili malipo',
                    );
                    final errorOccurredText = _txt(
                      context,
                      'An error occurred',
                      'Hitilafu imetokea',
                    );

                    // Close Dialog
                    Navigator.pop(context);

                    // Start Loading
                    if (mounted) setState(() => _isLoading = true);

                    try {
                      final res = await ProductApiService.addPaymentToSale(
                        saleId: widget.saleId,
                        amount: amt,
                        method: selectedMethod,
                        note: noteController.text.trim(),
                      );

                      if (res.isSuccess) {
                        if (mounted) {
                          messenger.showSnackBar(
                            SnackBar(content: Text(paymentRecordedText)),
                          );
                        }
                        // Refresh details
                        _fetchDetails();
                      } else {
                        if (mounted) {
                          messenger.showSnackBar(
                            SnackBar(
                              content: Text(
                                res.message ?? failedToRecordPaymentText,
                              ),
                            ),
                          );
                        }
                      }
                    } catch (e) {
                      if (mounted) {
                        messenger.showSnackBar(
                          SnackBar(content: Text('$errorOccurredText: $e')),
                        );
                      }
                    } finally {
                      if (mounted) setState(() => _isLoading = false);
                    }
                  },
                  child: Text(_txt(context, 'Record', 'Sajili')),
                ),
              ],
            );
          },
        );
      },
    );
  }
}
