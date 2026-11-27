import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/l10n/app_localizations.dart';
import 'package:stockflow_kp/widgets/sale_unit_dialog.dart';
import 'sale_units_test.dart' show packagedProduct;

void main() {
  testWidgets('accepts 4.5 metres and rejects excess stock and precision', (
    tester,
  ) async {
    Map<String, dynamic>? selected;
    final cable = {
      ...packagedProduct,
      'name': 'Cable',
      'unit': 'Metres',
      'purchase_unit_id': null,
      'allows_decimal': true,
      'price': 1000,
    };
    await tester.pumpWidget(
      MaterialApp(
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        home: Builder(
          builder:
              (context) => Scaffold(
                body: ElevatedButton(
                  onPressed:
                      () async =>
                          selected = await selectSaleUnit(
                            context,
                            cable,
                            availableStock: 5.8,
                          ),
                  child: const Text('Choose cable'),
                ),
              ),
        ),
      ),
    );
    await tester.tap(find.text('Choose cable'));
    await tester.pumpAndSettle();
    final quantity = find.byKey(const ValueKey('sale-unit-quantity'));
    expect(
      tester.widget<TextField>(quantity).keyboardType,
      const TextInputType.numberWithOptions(decimal: true),
    );
    for (final invalid in ['6', '4.5001']) {
      await tester.enterText(quantity, invalid);
      await tester.tap(find.text('Add'));
      await tester.pumpAndSettle();
      expect(selected, isNull);
      expect(quantity, findsOneWidget);
    }
    await tester.enterText(quantity, '4.5');
    await tester.tap(find.text('Add'));
    await tester.pumpAndSettle();
    expect(selected!['quantity'], 4.5);
    expect(selected!['price'], 1000);
    expect(selected!['conversion_factor'], 1);
  });

  testWidgets(
    'uses large-unit price, rejects overselling, and switches to small-unit price',
    (tester) async {
      Map<String, dynamic>? selected;
      await tester.pumpWidget(
        MaterialApp(
          localizationsDelegates: AppLocalizations.localizationsDelegates,
          supportedLocales: AppLocalizations.supportedLocales,
          home: Builder(
            builder:
                (context) => Scaffold(
                  body: ElevatedButton(
                    onPressed: () async {
                      selected = await selectSaleUnit(
                        context,
                        packagedProduct,
                        availableStock: 20,
                      );
                    },
                    child: const Text('Choose product'),
                  ),
                ),
          ),
        ),
      );
      await tester.tap(find.text('Choose product'));
      await tester.pumpAndSettle();
      expect(
        tester
            .widget<TextField>(find.byKey(const ValueKey('sale-unit-price')))
            .controller!
            .text,
        '30000.0',
      );
      await tester.enterText(
        find.byKey(const ValueKey('sale-unit-quantity')),
        '2',
      );
      await tester.tap(find.text('Add'));
      await tester.pump();
      expect(
        find.text('Insufficient stock for this quantity and unit.'),
        findsOneWidget,
      );
      expect(selected, isNull);
      await tester.tap(find.byKey(const ValueKey('sale-unit')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Pieces').last);
      await tester.pumpAndSettle();
      expect(
        tester
            .widget<TextField>(find.byKey(const ValueKey('sale-unit-price')))
            .controller!
            .text,
        '3000.0',
      );
      await tester.tap(find.text('Add'));
      await tester.pumpAndSettle();
      expect(selected!['unit_id'], 11);
      expect(selected!['quantity'], 2);
      expect(selected!['conversion_factor'], 1);
    },
  );
}
