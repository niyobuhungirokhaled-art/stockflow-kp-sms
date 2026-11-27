import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../utils/theme_helper.dart';

class _MovementDetailsL10n {
  final String locale;
  _MovementDetailsL10n(this.locale);

  bool get isSw => locale == 'sw';

  String get pageTitle => isSw ? 'Maelezo ya Kumbukumbu ya Stoo' : 'Movement Details';
  String get auditSection => isSw ? 'Kagua Kiasi cha Stoo' : 'Stock Quantity Audit';
  String get beforeQty => isSw ? 'Kiasi Kabla' : 'Quantity Before';
  String get afterQty => isSw ? 'Kiasi Baada' : 'Quantity After';
  String get difference => isSw ? 'Mabadiliko' : 'Difference';
  
  String get infoSection => isSw ? 'Taarifa za Ziada' : 'Adjustment Information';
  String get typeLabel => isSw ? 'Aina ya Muamala' : 'Movement Type';
  String get sourceLabel => isSw ? 'Chanzo cha Muamala' : 'Transaction Source';
  String get userLabel => isSw ? 'Mratibu (Mtumiaji)' : 'Coordinator (User)';
  String get dateLabel => isSw ? 'Tarehe na Muda' : 'Date & Time';
  String get noteLabel => isSw ? 'Maelezo ya Muamala' : 'Transaction Note';

  String get typeIn => isSw ? 'Ongezeko la Stoo (Restock / Addition)' : 'Stock Addition (Restock)';
  String get typeOut => isSw ? 'Punguzo la Stoo (Usage / Loss)' : 'Stock Reduction (Usage/Loss)';

  String get sourceInitial => isSw ? 'Sajili ya Kwanza (Registration)' : 'Initial Setup';
  String get sourceManual => isSw ? 'Marekebisho ya Mwongozo (Manual Adjustment)' : 'Manual Adjustment';
  String get sourceService => isSw ? 'Matumizi ya Kazi (Service Request)' : 'Service Request Allocation';
}

class BranchToolMovementDetailsPage extends StatelessWidget {
  final Map<String, dynamic> movement;
  final String unit;

  const BranchToolMovementDetailsPage({
    super.key,
    required this.movement,
    required this.unit,
  });

  @override
  Widget build(BuildContext context) {
    final locale = Localizations.localeOf(context).languageCode;
    final l10n = _MovementDetailsL10n(locale);

    final String mType = movement['type'] ?? 'in';
    final String source = movement['source'] ?? 'manual_adjustment';
    final double qty = double.tryParse(movement['quantity']?.toString() ?? '0') ?? 0.0;
    final double before = double.tryParse(movement['before_quantity']?.toString() ?? '0') ?? 0.0;
    final double after = double.tryParse(movement['after_quantity']?.toString() ?? '0') ?? 0.0;
    final String note = movement['note'] ?? '';
    final String? user = movement['created_by_name'];
    final String dateStr = movement['created_at'] != null 
        ? DateFormat('dd MMMM yyyy, HH:mm:ss').format(DateTime.parse(movement['created_at']))
        : 'N/A';

    final bool isAddition = mType == 'in';
    final bool isDark = ThemeHelper.isDark(context);

    final Color bgColor = ThemeHelper.bgColor(context);
    final Color cardColor = ThemeHelper.cardColor(context);
    final Color textColor = ThemeHelper.textColor(context);
    final Color textMuted = ThemeHelper.textMuted(context);
    final Color dividerColor = ThemeHelper.dividerColor(context);

    // Accent colors based on type
    final Color accentColor = isAddition ? Colors.green : Colors.red;
    final Color badgeBg = isAddition 
        ? (isDark ? const Color(0x1A4CAF50) : const Color(0xFFE8F5E9))
        : (isDark ? const Color(0x1AF44336) : const Color(0xFFFFEBEE));

    return Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        title: Text(
          l10n.pageTitle,
          style: TextStyle(color: textColor, fontWeight: FontWeight.bold),
        ),
        backgroundColor: cardColor,
        elevation: 0,
        iconTheme: IconThemeData(color: textColor),
      ),
      body: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.all(16.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Hero Balance Card
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: cardColor,
                  borderRadius: BorderRadius.circular(24),
                  border: Border.all(color: dividerColor),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withAlpha(10),
                      blurRadius: 10,
                      offset: const Offset(0, 4),
                    ),
                  ],
                ),
                child: Column(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        color: badgeBg,
                        shape: BoxShape.circle,
                      ),
                      child: Icon(
                        isAddition ? Icons.add_circle_outline : Icons.remove_circle_outline,
                        color: accentColor,
                        size: 40,
                      ),
                    ),
                    const SizedBox(height: 16),
                    Text(
                      '${isAddition ? '+' : '-'}${qty.toStringAsFixed(0)} $unit',
                      style: TextStyle(
                        fontSize: 32,
                        fontWeight: FontWeight.bold,
                        color: accentColor,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      isAddition ? l10n.typeIn : l10n.typeOut,
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: textColor,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      dateStr,
                      style: TextStyle(
                        fontSize: 12,
                        color: textMuted,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Stock Quantity Audit Card
              Text(
                l10n.auditSection,
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: textColor,
                ),
              ),
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: cardColor,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: dividerColor),
                ),
                child: Column(
                  children: [
                    _buildAuditRow(l10n.beforeQty, '${before.toStringAsFixed(0)} $unit', textColor),
                    Divider(color: dividerColor, height: 20),
                    _buildAuditRow(l10n.difference, '${isAddition ? '+' : '-'}${qty.toStringAsFixed(0)} $unit', accentColor, isBold: true),
                    Divider(color: dividerColor, height: 20),
                    _buildAuditRow(l10n.afterQty, '${after.toStringAsFixed(0)} $unit', textColor, isBold: true),
                  ],
                ),
              ),
              const SizedBox(height: 16),

              // Information details
              Text(
                l10n.infoSection,
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                  color: textColor,
                ),
              ),
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: cardColor,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: dividerColor),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _buildInfoRow(l10n.sourceLabel, _getSourceText(source, l10n), textColor, textMuted),
                    Divider(color: dividerColor, height: 20),
                    _buildInfoRow(l10n.userLabel, user ?? (locale == 'sw' ? 'Mfumo' : 'System'), textColor, textMuted),
                    Divider(color: dividerColor, height: 20),
                    Text(
                      l10n.noteLabel,
                      style: TextStyle(fontSize: 12, color: textMuted),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      note.isNotEmpty ? note : (locale == 'sw' ? 'Hakuna maelezo ya ziada.' : 'No additional details provided.'),
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: textColor,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildAuditRow(String label, String value, Color valColor, {bool isBold = false}) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 13, fontWeight: isBold ? FontWeight.w600 : FontWeight.normal),
        ),
        Text(
          value,
          style: TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.bold,
            color: valColor,
          ),
        ),
      ],
    );
  }

  Widget _buildInfoRow(String label, String value, Color textColor, Color labelColor) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          label,
          style: TextStyle(fontSize: 12, color: labelColor),
        ),
        Text(
          value,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: textColor,
          ),
        ),
      ],
    );
  }

  String _getSourceText(String src, _MovementDetailsL10n l10n) {
    switch (src) {
      case 'initial':
        return l10n.sourceInitial;
      case 'service_request':
        return l10n.sourceService;
      case 'manual_adjustment':
      default:
        return l10n.sourceManual;
    }
  }
}
