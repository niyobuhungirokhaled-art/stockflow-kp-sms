import 'package:flutter/material.dart';
import '../l10n/app_localizations.dart';
import '../utils/theme_helper.dart';

enum SalesCategory {
  sales,
  quotations,
  returns;

  String label(AppLocalizations l10n) {
    if (l10n.localeName.startsWith('en')) {
      return switch (this) {
        sales => 'All Sales',
        quotations => 'Quotations',
        returns => 'Sales Returns',
      };
    }
    return switch (this) {
      sales => l10n.saleType,
      quotations => l10n.quotationType,
      returns => l10n.salesReturnType,
    };
  }
}

/// Equal-width categories stay together; large text uses full-width rows.
class SalesCategoryTabs extends StatelessWidget {
  const SalesCategoryTabs({
    super.key,
    required this.selected,
    required this.counts,
    required this.onChanged,
  });

  final SalesCategory selected;
  final Map<SalesCategory, int> counts;
  final ValueChanged<SalesCategory> onChanged;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final muted = ThemeHelper.textMuted(context);
    return LayoutBuilder(
      builder: (context, constraints) {
        final stacked =
            constraints.maxWidth < 270 ||
            MediaQuery.textScalerOf(context).scale(14) > 20;
        final compact = constraints.maxWidth < 680 && !stacked;
        Widget tab(SalesCategory category) {
          final active = selected == category;
          final accent = switch (category) {
            SalesCategory.sales => const Color(0xFF2563EB),
            SalesCategory.quotations => const Color(0xFF7C3AED),
            SalesCategory.returns => const Color(0xFFEA580C),
          };
          final icon = switch (category) {
            SalesCategory.sales => Icons.receipt_long_outlined,
            SalesCategory.quotations => Icons.description_outlined,
            SalesCategory.returns => Icons.assignment_return_outlined,
          };
          final label = Text(
            category.label(l10n),
            textAlign: compact ? TextAlign.center : TextAlign.start,
            style: TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.w700,
              color: active ? accent : ThemeHelper.textColor(context),
            ),
          );
          final count = Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
            decoration: BoxDecoration(
              color:
                  active
                      ? accent.withValues(alpha: 0.12)
                      : muted.withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(6),
            ),
            child: Text(
              '${counts[category] ?? 0}',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: active ? accent : muted,
              ),
            ),
          );
          return Semantics(
            selected: active,
            button: true,
            child: Material(
              color:
                  active ? ThemeHelper.cardColor(context) : Colors.transparent,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
                side: BorderSide(
                  color:
                      active
                          ? accent.withValues(alpha: 0.4)
                          : Colors.transparent,
                ),
              ),
              clipBehavior: Clip.antiAlias,
              child: InkWell(
                key: ValueKey('sales-category-${category.name}'),
                onTap: () => onChanged(category),
                child: Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 12,
                  ),
                  child:
                      compact
                          ? Column(
                            mainAxisSize: MainAxisSize.min,
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Icon(
                                    icon,
                                    size: 18,
                                    color: active ? accent : muted,
                                  ),
                                  const SizedBox(width: 6),
                                  Flexible(child: count),
                                ],
                              ),
                              const SizedBox(height: 8),
                              label,
                            ],
                          )
                          : Row(
                            children: [
                              Icon(
                                icon,
                                size: 20,
                                color: active ? accent : muted,
                              ),
                              const SizedBox(width: 10),
                              Expanded(child: label),
                              const SizedBox(width: 8),
                              count,
                            ],
                          ),
                ),
              ),
            ),
          );
        }

        return Container(
          padding: const EdgeInsets.all(5),
          decoration: BoxDecoration(
            color: muted.withValues(alpha: 0.07),
            borderRadius: BorderRadius.circular(15),
            border: Border.all(color: ThemeHelper.dividerColor(context)),
          ),
          child:
              stacked
                  ? Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      for (final category in SalesCategory.values)
                        tab(category),
                    ],
                  )
                  : IntrinsicHeight(
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        for (final category in SalesCategory.values)
                          Expanded(child: tab(category)),
                      ],
                    ),
                  ),
        );
      },
    );
  }
}
