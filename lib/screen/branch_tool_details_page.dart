import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../utils/theme_helper.dart';
import '../services/product_api_service.dart';
import 'branch_tool_movement_details_page.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:pdf/pdf.dart';
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';
import 'asset_transfer_page.dart';

class _DetailsL10n {
  final String locale;
  _DetailsL10n(this.locale);

  bool get isSw => locale == 'sw';

  String get pageTitle => isSw ? 'Maelezo ya Rasilimali' : 'Asset Details';
  String get nameLabel => isSw ? 'Jina' : 'Name';
  String get codeLabel => isSw ? 'Kodi' : 'Code';
  String get typeLabel => isSw ? 'Aina' : 'Type';
  String get unitLabel => isSw ? 'Kipimo' : 'Unit';
  String get costLabel => isSw ? 'Gharama ya Ununuzi' : 'Cost Price';
  String get stockLabel => isSw ? 'Kiasi Kilichopo' : 'Stock Quantity';
  String get conditionLabel => isSw ? 'Hali / Ubora' : 'Condition';
  String get totalValueLabel => isSw ? 'Thamani ya Jumla' : 'Total Inventory Value';

  String get conditionGood => isSw ? 'Nzuri' : 'Good';
  String get conditionDamaged => isSw ? 'Bovu' : 'Damaged';
  String get conditionLost => isSw ? 'Kimepotea' : 'Lost';

  String get statusGoodText => isSw ? 'Hali ni Nzuri. Tayari kutumika.' : 'Status is Good. Ready to use.';
  String get statusDamagedText => isSw ? 'Hali si nzuri: Imeharibika / Bovu.' : 'Status is not good: Damaged.';
  String get statusLostText => isSw ? 'Hali si nzuri: Rasilimali imepotea.' : 'Status is not good: Lost.';

  String get adjustStockBtn => isSw ? 'Marekebisho ya Stoo' : 'Adjust Stock';
  String get updateConditionBtn => isSw ? 'Sasisha Hali' : 'Update Condition';
  String get historyTitle => isSw ? 'Historia ya Stoo / Matumizi' : 'Stock & Usage History';
  String get noHistory => isSw ? 'Hakuna kumbukumbu za stoo bado.' : 'No stock history logs recorded yet.';
}

class BranchToolDetailsPage extends StatefulWidget {
  final Map<String, dynamic> tool;
  final dynamic branch;
  final VoidCallback onUpdated;

  const BranchToolDetailsPage({
    super.key,
    required this.tool,
    required this.branch,
    required this.onUpdated,
  });

  @override
  State<BranchToolDetailsPage> createState() => _BranchToolDetailsPageState();
}

class _BranchToolDetailsPageState extends State<BranchToolDetailsPage> {
  late Map<String, dynamic> _tool;
  bool _isLoading = false;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _tool = Map<String, dynamic>.from(widget.tool);
  }

  Future<void> _refreshToolDetails() async {
    setState(() => _isLoading = true);
    try {
      final result = await ProductApiService.fetchBranchTools(branchId: widget.branch['id']);
      if (result.isSuccess && result.data != null) {
        final List<dynamic> allTools = result.data!['data'] ?? [];
        final found = allTools.firstWhere(
          (t) => t['id'] == _tool['id'],
          orElse: () => null,
        );
        if (found != null) {
          setState(() {
            _tool = Map<String, dynamic>.from(found);
          });
          widget.onUpdated();
        }
      }
    } catch (e) {
      debugPrint('Error refreshing tool: $e');
    } finally {
      setState(() => _isLoading = false);
    }
  }

  Future<void> _printQRCodeLabel(String name, String code) async {
    final doc = pw.Document();
    
    doc.addPage(
      pw.Page(
        pageFormat: const PdfPageFormat(70 * PdfPageFormat.mm, 35 * PdfPageFormat.mm, marginAll: 3 * PdfPageFormat.mm),
        build: (pw.Context context) {
          return pw.Row(
            crossAxisAlignment: pw.CrossAxisAlignment.center,
            children: [
              pw.Expanded(
                child: pw.Column(
                  crossAxisAlignment: pw.CrossAxisAlignment.start,
                  mainAxisAlignment: pw.MainAxisAlignment.center,
                  children: [
                    pw.Text(
                      'STOCKFLOW KP',
                      style: pw.TextStyle(
                        fontSize: 6,
                        fontWeight: pw.FontWeight.bold,
                        color: PdfColors.grey700,
                      ),
                    ),
                    pw.SizedBox(height: 2),
                    pw.Text(
                      name,
                      maxLines: 2,
                      overflow: pw.TextOverflow.clip,
                      style: pw.TextStyle(
                        fontSize: 10,
                        fontWeight: pw.FontWeight.bold,
                      ),
                    ),
                    pw.SizedBox(height: 4),
                    pw.Container(
                      padding: const pw.EdgeInsets.symmetric(horizontal: 4, vertical: 2),
                      decoration: const pw.BoxDecoration(
                        color: PdfColors.grey200,
                      ),
                      child: pw.Text(
                        code,
                        style: pw.TextStyle(
                          fontSize: 8,
                          fontWeight: pw.FontWeight.bold,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              pw.SizedBox(width: 6),
              pw.Container(
                width: 65,
                height: 65,
                child: pw.BarcodeWidget(
                  barcode: pw.Barcode.qrCode(),
                  data: code,
                  drawText: false,
                ),
              ),
            ],
          );
        },
      ),
    );

    try {
      await Printing.layoutPdf(
        onLayout: (PdfPageFormat format) async => doc.save(),
        name: 'Label-$code',
      );
    } catch (e) {
      debugPrint('Error printing label: $e');
    }
  }

  void _showLargeQRCode(BuildContext context, String name, String code) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        backgroundColor: _cardColor,
        title: Text(
          name,
          textAlign: TextAlign.center,
          style: TextStyle(color: _textColor, fontWeight: FontWeight.bold, fontSize: 18),
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                boxShadow: [
                  BoxShadow(
                    color: Colors.black.withAlpha(20),
                    blurRadius: 10,
                  ),
                ],
              ),
              child: QrImageView(
                data: code,
                version: QrVersions.auto,
                size: 200.0,
                gapless: false,
              ),
            ),
            const SizedBox(height: 16),
            Text(
              code,
              style: TextStyle(
                color: _textColor,
                fontSize: 16,
                fontWeight: FontWeight.bold,
                letterSpacing: 2.0,
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              Navigator.pop(context);
              _printQRCodeLabel(name, code);
            },
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.print, size: 18, color: Color(0xFF2563EB)),
                const SizedBox(width: 4),
                Text(
                  Localizations.localeOf(context).languageCode == 'sw' ? 'Chapa' : 'Print',
                  style: const TextStyle(color: Color(0xFF2563EB), fontWeight: FontWeight.bold),
                ),
              ],
            ),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('OK', style: TextStyle(color: Color(0xFF2563EB), fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }

  Color _getConditionColor(String? condition) {
    final cond = (condition ?? 'good').toLowerCase();
    if (cond == 'damaged') return Colors.orange;
    if (cond == 'lost') return Colors.red;
    return Colors.green;
  }

  Widget _buildInfoStatCard({
    required String title,
    required String value,
    required IconData icon,
    required Color color,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
      decoration: BoxDecoration(
        color: _bgColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor),
      ),
      child: Row(
        children: [
          Container(
            padding: const EdgeInsets.all(6),
            decoration: BoxDecoration(
              color: color.withAlpha(26),
              shape: BoxShape.circle,
            ),
            child: Icon(icon, color: color, size: 18),
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  title,
                  style: TextStyle(fontSize: 11, color: _textMuted),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: Text(
                    value,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.bold,
                      color: _textColor,
                    ),
                    maxLines: 1,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildStatusCheckWidget(String type, String condition, _DetailsL10n l10n, bool isDark) {
    if (type == 'consumable') {
      final double qty = (double.tryParse(_tool['stock_quantity']?.toString() ?? '0.0') ?? 0.0);
      final hasStock = qty > 0;
      final Color bg = hasStock 
          ? (isDark ? const Color(0x1A4CAF50) : const Color(0xFFE8F5E9))
          : (isDark ? const Color(0x1AF44336) : const Color(0xFFFFEBEE));
      final Color border = hasStock ? Colors.green.withAlpha(50) : Colors.red.withAlpha(50);
      final Color text = hasStock ? const Color(0xFF2E7D32) : const Color(0xFFC62828);

      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: border),
        ),
        child: Row(
          children: [
            Icon(
              hasStock ? Icons.check_circle_outline : Icons.error_outline, 
              color: text, 
              size: 24,
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    hasStock 
                        ? (l10n.isSw ? 'Stoo ipo tayari' : 'In Stock')
                        : (l10n.isSw ? 'Stoo imeisha' : 'Out of Stock'),
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                      color: text,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    hasStock
                        ? (l10n.isSw ? 'Kipengee hiki kina kiasi kinachotosha kutumika.' : 'This consumable asset has stock and is ready to use.')
                        : (l10n.isSw ? 'Kiasi kimeisha. Tafadhali ongeza stoo.' : 'Stock is empty. Please replenish tools in branch.'),
                    style: TextStyle(
                      fontSize: 12,
                      color: text.withAlpha(200),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      );
    } else {
      // Non-consumable condition checks
      final cond = condition.toLowerCase();
      final isGood = cond == 'good';
      
      Color bg;
      Color text;
      IconData icon;
      String title;
      String desc;

      if (isGood) {
        bg = isDark ? const Color(0x1A4CAF50) : const Color(0xFFE8F5E9);
        text = const Color(0xFF2E7D32);
        icon = Icons.check_circle_outline;
        title = l10n.statusGoodText;
        desc = l10n.isSw 
            ? 'Rasilimali iko katika hali nzuri ya kufanyia kazi.' 
            : 'Asset is in good working condition and ready to be assigned.';
      } else if (cond == 'damaged') {
        bg = isDark ? const Color(0x1AFF9800) : const Color(0xFFFFF3E0);
        text = const Color(0xFFEF6C00);
        icon = Icons.warning_amber_outlined;
        title = l10n.statusDamagedText;
        desc = l10n.isSw 
            ? 'Kifaa hiki kimeripotiwa kuharibika. Kinahitaji matengenezo.' 
            : 'This asset is currently reported as damaged. Repair needed.';
      } else {
        bg = isDark ? const Color(0x1AF44336) : const Color(0xFFFFEBEE);
        text = const Color(0xFFC62828);
        icon = Icons.error_outline;
        title = l10n.statusLostText;
        desc = l10n.isSw 
            ? 'Kifaa kimeripotiwa kupotea. Tafadhali kagua kumbukumbu za stoo.' 
            : 'This asset is reported as lost. Please check stock audit logs.';
      }

      final Color border = text.withAlpha(50);

      return Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: border),
        ),
        child: Row(
          children: [
            Icon(icon, color: text, size: 24),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                      color: text,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    desc,
                    style: TextStyle(
                      fontSize: 12,
                      color: text.withAlpha(200),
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

  void _openAdjustStockDialog() {
    final locale = Localizations.localeOf(context).languageCode;
    final qtyController = TextEditingController();
    final noteController = TextEditingController();
    String adjustmentType = 'add';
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
                    const SizedBox(height: 20),
                    Row(
                      children: [
                        const Icon(Icons.swap_vertical_circle_outlined, color: Color(0xFF2563EB)),
                        const SizedBox(width: 8),
                        Text(
                          locale == 'sw' ? 'Marekebisho ya Stoo' : 'Adjust Stock Level',
                          style: TextStyle(color: _textColor, fontSize: 18, fontWeight: FontWeight.bold),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    if (dialogLoading)
                      const SizedBox(
                        height: 150,
                        child: Center(
                          child: CircularProgressIndicator(color: Color(0xFF2563EB)),
                        ),
                      )
                    else ...[
                      DropdownButtonFormField<String>(
                        value: adjustmentType,
                        dropdownColor: _cardColor,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: locale == 'sw' ? 'Aina ya Marekebisho' : 'Adjustment Type',
                          labelStyle: TextStyle(color: _textMuted),
                        ),
                        items: [
                          DropdownMenuItem(
                            value: 'add', 
                            child: Text(locale == 'sw' ? 'Ongeza Stoo (Restock)' : 'Add Stock (Restock)'),
                          ),
                          DropdownMenuItem(
                            value: 'subtract', 
                            child: Text(locale == 'sw' ? 'Punguza Stoo (Damage/Loss)' : 'Reduce Stock (Damage/Loss)'),
                          ),
                        ],
                        onChanged: (val) {
                          if (val != null) {
                            setDialogState(() => adjustmentType = val);
                          }
                        },
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: qtyController,
                        keyboardType: TextInputType.number,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: locale == 'sw' ? 'Kiasi *' : 'Quantity *',
                          labelStyle: TextStyle(color: _textMuted),
                          enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                          focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: noteController,
                        maxLines: 2,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: locale == 'sw' ? 'Sababu / Maelezo *' : 'Reason / Note *',
                          labelStyle: TextStyle(color: _textMuted),
                          enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                          focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF2563EB))),
                        ),
                      ),
                      const SizedBox(height: 24),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          TextButton(
                            onPressed: () => Navigator.pop(context),
                            child: Text(locale == 'sw' ? 'Ghairi' : 'Cancel', style: TextStyle(color: _textMuted)),
                          ),
                          const SizedBox(width: 8),
                          ElevatedButton(
                            onPressed: () async {
                              final amt = int.tryParse(qtyController.text.trim()) ?? 0;
                              if (amt <= 0) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(locale == 'sw' ? 'Weka kiasi kilicho sahihi.' : 'Please enter a valid quantity.'),
                                    backgroundColor: Colors.orange,
                                  ),
                                );
                                return;
                              }

                              final noteText = noteController.text.trim();
                              if (noteText.isEmpty) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(locale == 'sw' 
                                        ? 'Tafadhali weka sababu ya marekebisho.' 
                                        : 'Please enter a reason/note for this adjustment.'),
                                    backgroundColor: Colors.orange,
                                  ),
                                );
                                return;
                              }

                              setDialogState(() => dialogLoading = true);

                              final currentQty = (double.tryParse(_tool['stock_quantity']?.toString() ?? '0') ?? 0.0).toInt();
                              final newQty = adjustmentType == 'add' 
                                  ? currentQty + amt 
                                  : currentQty - amt;

                              if (newQty < 0) {
                                setDialogState(() => dialogLoading = false);
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text(locale == 'sw' 
                                        ? 'Kiasi hakiwezi kuwa chini ya sifuri.' 
                                        : 'Stock quantity cannot be less than zero.'),
                                    backgroundColor: Colors.orange,
                                  ),
                                );
                                return;
                              }

                              final navigator = Navigator.of(context);
                              final messenger = ScaffoldMessenger.of(context);

                              try {
                                final result = await ProductApiService.updateBranchTool(
                                  toolId: _tool['id'],
                                  branchId: widget.branch['id'],
                                  name: _tool['name'] ?? '',
                                  code: _tool['code'] ?? '',
                                  type: _tool['type'] ?? 'consumable',
                                  unit: _tool['unit'] ?? 'pcs',
                                  costPrice: double.tryParse(_tool['cost_price']?.toString() ?? '0') ?? 0.0,
                                  stockQuantity: newQty,
                                  condition: _tool['condition'] ?? 'good',
                                  stockMovementNote: noteText,
                                  stockMovementSource: 'manual_adjustment',
                                );

                                if (result.isSuccess) {
                                  messenger.showSnackBar(
                                    SnackBar(
                                      content: Text(locale == 'sw' 
                                          ? 'Marekebisho ya stoo yamekamilika!' 
                                          : 'Stock adjusted successfully!'),
                                      backgroundColor: Colors.green,
                                    ),
                                  );
                                  navigator.pop();
                                  _refreshToolDetails();
                                } else {
                                  setDialogState(() => dialogLoading = false);
                                  messenger.showSnackBar(
                                    SnackBar(
                                      content: Text(locale == 'sw' 
                                          ? 'Imeshindwa kufanya marekebisho: ${result.message}' 
                                          : 'Failed to adjust stock: ${result.message}'),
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
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: Text(locale == 'sw' ? 'Hifadhi' : 'Save', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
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

  void _openUpdateConditionDialog() {
    final locale = Localizations.localeOf(context).languageCode;
    final l10n = _DetailsL10n(locale);
    final conditionOptions = {
      'good': l10n.conditionGood,
      'damaged': l10n.conditionDamaged,
      'lost': l10n.conditionLost,
    };

    String selectedCondition = _tool['condition'] ?? 'good';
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
                    const SizedBox(height: 20),
                    Row(
                      children: [
                        const Icon(Icons.health_and_safety_outlined, color: Color(0xFF16A34A)),
                        const SizedBox(width: 8),
                        Text(
                          locale == 'sw' ? 'Sasisha Hali ya Rasilimali' : 'Update Asset Condition',
                          style: TextStyle(color: _textColor, fontSize: 18, fontWeight: FontWeight.bold),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    if (dialogLoading)
                      const SizedBox(
                        height: 120,
                        child: Center(
                          child: CircularProgressIndicator(color: Color(0xFF16A34A)),
                        ),
                      )
                    else ...[
                      DropdownButtonFormField<String>(
                        value: selectedCondition,
                        dropdownColor: _cardColor,
                        style: TextStyle(color: _textColor),
                        decoration: InputDecoration(
                          labelText: l10n.conditionLabel,
                          labelStyle: TextStyle(color: _textMuted),
                        ),
                        items: conditionOptions.entries.map((entry) {
                          return DropdownMenuItem(
                            value: entry.key,
                            child: Text(entry.value),
                          );
                        }).toList(),
                        onChanged: (val) {
                          if (val != null) {
                            setDialogState(() => selectedCondition = val);
                          }
                        },
                      ),
                      const SizedBox(height: 24),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          TextButton(
                            onPressed: () => Navigator.pop(context),
                            child: Text(locale == 'sw' ? 'Ghairi' : 'Cancel', style: TextStyle(color: _textMuted)),
                          ),
                          const SizedBox(width: 8),
                          ElevatedButton(
                            onPressed: () async {
                               setDialogState(() => dialogLoading = true);
                              final navigator = Navigator.of(context);
                              final messenger = ScaffoldMessenger.of(context);

                              try {
                                final result = await ProductApiService.updateBranchTool(
                                  toolId: _tool['id'],
                                  branchId: widget.branch['id'],
                                  name: _tool['name'] ?? '',
                                  code: _tool['code'] ?? '',
                                  type: _tool['type'] ?? 'non-consumable',
                                  unit: _tool['unit'] ?? 'pcs',
                                  costPrice: double.tryParse(_tool['cost_price']?.toString() ?? '0') ?? 0.0,
                                  stockQuantity: 1,
                                  condition: selectedCondition,
                                );

                                if (result.isSuccess) {
                                  messenger.showSnackBar(
                                    SnackBar(
                                      content: Text(locale == 'sw' 
                                          ? 'Hali imesasishwa kikamilifu!' 
                                          : 'Condition updated successfully!'),
                                      backgroundColor: Colors.green,
                                    ),
                                  );
                                  navigator.pop();
                                  _refreshToolDetails();
                                } else {
                                  setDialogState(() => dialogLoading = false);
                                  messenger.showSnackBar(
                                    SnackBar(
                                      content: Text(locale == 'sw' 
                                          ? 'Imeshindwa kusasisha: ${result.message}' 
                                          : 'Failed to update: ${result.message}'),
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
                              backgroundColor: const Color(0xFF16A34A),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: Text(locale == 'sw' ? 'Hifadhi' : 'Save', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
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
    final l10n = _DetailsL10n(locale);
    final currencyFormatter = NumberFormat.currency(symbol: 'TZS ', decimalDigits: 0);

    final name = _tool['name'] ?? 'Rasilimali';
    final code = _tool['code'] ?? 'TL-000';
    final type = (_tool['type'] ?? 'consumable').toString();
    final unit = _tool['unit'] ?? 'pcs';
    final cost = double.tryParse(_tool['cost_price']?.toString() ?? '0.0') ?? 0.0;
    final qty = (double.tryParse(_tool['stock_quantity']?.toString() ?? '0.0') ?? 0.0);
    final condition = _tool['condition'] ?? 'good';
    final stockMovements = _tool['stock_movements'] as List? ?? [];
    final activeServiceRequest = _tool['active_service_request'];

    final isConsumable = type == 'consumable';
    final isDark = ThemeHelper.isDark(context);

    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        title: Text(
          l10n.pageTitle,
          style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
        ),
        backgroundColor: _cardColor,
        elevation: 0,
        iconTheme: IconThemeData(color: _textColor),
        actions: [
          if (_isLoading)
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: 16),
              child: Center(
                child: SizedBox(
                  width: 20,
                  height: 20,
                  child: CircularProgressIndicator(strokeWidth: 2, color: Color(0xFF2563EB)),
                ),
              ),
            )
          else
            IconButton(
              icon: const Icon(Icons.refresh),
              onPressed: _refreshToolDetails,
            ),
        ],
      ),
      body: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Hero Asset Card
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(20),
                decoration: BoxDecoration(
                  color: _cardColor,
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(color: _dividerColor),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withAlpha(10),
                      blurRadius: 10,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: isConsumable
                                ? const Color(0xFFEFF6FF)
                                : const Color(0xFFF0FDF4),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            isConsumable
                                ? Icons.shopping_bag_outlined
                                : Icons.build_outlined,
                            color: isConsumable
                                ? const Color(0xFF2563EB)
                                : const Color(0xFF16A34A),
                            size: 28,
                          ),
                        ),
                        const SizedBox(width: 16),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                name,
                                style: TextStyle(
                                  fontSize: 20,
                                  fontWeight: FontWeight.bold,
                                  color: _textColor,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${l10n.codeLabel}: $code | ${l10n.unitLabel}: $unit',
                                style: TextStyle(fontSize: 13, color: _textMuted),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: 8),
                        GestureDetector(
                          onTap: () => _showLargeQRCode(context, name, code),
                          child: Container(
                            padding: const EdgeInsets.all(4),
                            decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(color: _dividerColor),
                            ),
                             child: QrImageView(
                               data: code,
                               version: QrVersions.auto,
                               size: 48.0,
                               gapless: false,
                             ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    const Divider(),
                    const SizedBox(height: 10),
                    
                    // Stats grid
                    Row(
                      children: [
                        Expanded(
                          child: _buildInfoStatCard(
                            title: isConsumable ? l10n.stockLabel : l10n.conditionLabel,
                            value: isConsumable 
                                ? qty.toStringAsFixed(0)
                                : (condition == 'good' 
                                    ? l10n.conditionGood 
                                    : (condition == 'damaged' ? l10n.conditionDamaged : l10n.conditionLost)),
                            icon: isConsumable ? Icons.inventory_2_outlined : Icons.health_and_safety_outlined,
                            color: isConsumable ? const Color(0xFF2563EB) : _getConditionColor(condition),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: _buildInfoStatCard(
                            title: isConsumable ? l10n.totalValueLabel : l10n.costLabel,
                            value: isConsumable 
                                ? currencyFormatter.format(cost * qty)
                                : currencyFormatter.format(cost),
                            icon: isConsumable ? Icons.calculate_outlined : Icons.payments_outlined,
                            color: const Color(0xFF16A34A),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Status Check Widget (Mandatory requirement!)
              _buildStatusCheckWidget(type, condition, l10n, isDark),
              const SizedBox(height: 16),

              // Active Assignment Details Card (For non-consumables if on-job)
              if (!isConsumable && activeServiceRequest != null) ...[
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: _cardColor,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: Colors.blue.withAlpha(60)),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Container(
                        padding: const EdgeInsets.all(8),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: const Icon(Icons.engineering, color: Color(0xFF2563EB)),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              l10n.isSw ? 'Rasilimali Ipo Kazi' : 'Asset Currently in Use',
                              style: TextStyle(
                                fontWeight: FontWeight.bold,
                                fontSize: 14,
                                color: _textColor,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              '${l10n.isSw ? 'Kazi' : 'Job'}: #${activeServiceRequest['request_number'] ?? 'N/A'}',
                              style: TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: _textColor,
                              ),
                            ),
                            Text(
                              '${l10n.isSw ? 'Mteja' : 'Customer'}: ${activeServiceRequest['customer']?['name'] ?? (l10n.isSw ? 'Mteja wa Kawaida' : 'Walk-in')}',
                              style: TextStyle(fontSize: 12, color: _textMuted),
                            ),
                            Text(
                              '${l10n.isSw ? 'Muda wa Kazi' : 'Target Date'}: ${activeServiceRequest['target_date'] != null ? DateFormat('dd MMM yyyy').format(DateTime.parse(activeServiceRequest['target_date'])) : 'N/A'}',
                              style: TextStyle(fontSize: 12, color: _textMuted),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),
              ],

              // Actions Card
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: _cardColor,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: _dividerColor),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: ElevatedButton.icon(
                        onPressed: isConsumable ? _openAdjustStockDialog : _openUpdateConditionDialog,
                        icon: Icon(
                          isConsumable ? Icons.swap_vert : Icons.edit_note, 
                          color: Colors.white,
                        ),
                        label: Text(
                          isConsumable ? l10n.adjustStockBtn : l10n.updateConditionBtn,
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: isConsumable ? const Color(0xFF2563EB) : const Color(0xFF16A34A),
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                          elevation: 0,
                        ),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => AssetTransferPage(
                                preselectedTool: _tool,
                              ),
                            ),
                          );
                        },
                        icon: const Icon(
                          Icons.compare_arrows,
                          color: Color(0xFF2563EB),
                        ),
                        label: Text(
                          locale == 'sw' ? 'Hamisha' : 'Transfer',
                          style: const TextStyle(
                            color: Color(0xFF2563EB),
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        style: OutlinedButton.styleFrom(
                          padding: const EdgeInsets.symmetric(vertical: 14),
                          side: const BorderSide(color: Color(0xFF2563EB)),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 24),

              // Stock Timeline Section
              Text(
                l10n.historyTitle,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: _textColor,
                ),
              ),
              const SizedBox(height: 12),

              stockMovements.isEmpty
                  ? Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(32),
                      decoration: BoxDecoration(
                        color: _cardColor,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: _dividerColor),
                      ),
                      child: Column(
                        children: [
                          Icon(Icons.history, size: 40, color: _textMuted),
                          const SizedBox(height: 8),
                          Text(
                            l10n.noHistory,
                            style: TextStyle(color: _textMuted, fontSize: 13),
                          ),
                        ],
                      ),
                    )
                  : ListView.builder(
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      itemCount: stockMovements.length,
                      itemBuilder: (context, index) {
                        final mov = stockMovements[index];
                        final mType = mov['type'] ?? 'in';
                        final qtyMov = double.tryParse(mov['quantity']?.toString() ?? '0') ?? 0.0;
                        final note = mov['note'] ?? '';
                        final user = mov['created_by_name'];
                        final dateStr = mov['created_at'] != null 
                            ? DateFormat('dd MMM yyyy, HH:mm').format(DateTime.parse(mov['created_at']))
                            : '';

                        final isAddition = mType == 'in';

                        return GestureDetector(
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => BranchToolMovementDetailsPage(
                                  movement: Map<String, dynamic>.from(mov),
                                  unit: unit,
                                ),
                              ),
                            );
                          },
                          child: Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: _cardColor,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: _dividerColor),
                            ),
                            child: Row(
                              children: [
                                Icon(
                                  isAddition ? Icons.add_circle_outline : Icons.remove_circle_outline,
                                  color: isAddition ? Colors.green.shade400 : Colors.red.shade400,
                                  size: 20,
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        note,
                                        style: TextStyle(
                                          fontWeight: FontWeight.bold,
                                          fontSize: 13,
                                          color: _textColor,
                                        ),
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        '${locale == 'sw' ? 'Mtumiaji' : 'User'}: ${user ?? (locale == 'sw' ? 'Mfumo' : 'System')}',
                                        style: TextStyle(fontSize: 11, color: _textMuted),
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        dateStr,
                                        style: TextStyle(fontSize: 10, color: _textMuted),
                                      ),
                                    ],
                                  ),
                                ),
                                Text(
                                  '${isAddition ? '+' : '-'}${qtyMov.toStringAsFixed(0)} $unit',
                                  style: TextStyle(
                                    fontWeight: FontWeight.bold,
                                    fontSize: 14,
                                    color: isAddition ? Colors.green : Colors.red,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
              const SizedBox(height: 32),
            ],
          ),
        ),
      ),
    );
  }
}
