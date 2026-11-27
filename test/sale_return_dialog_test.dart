import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/models/api_result.dart';
import 'package:stockflow_kp/widgets/sale_return_dialog.dart';

void main() {
  final items = [
    <String, dynamic>{
      'id': 42,
      'product': {'name': 'Wire'},
      'returnable_quantity': 1.5,
      'return_unit': 'm',
      'return_allows_decimal': true,
    },
  ];

  testWidgets(
    'requires a reason and rejects quantities above remaining stock',
    (tester) async {
      var submitted = false;
      await tester.pumpWidget(
        MaterialApp(
          home: SaleReturnDialog(
            items: items,
            isSw: false,
            onSubmit: (quantities, method, reason, note) async {
              submitted = true;
              return ApiResult.failure('Should not submit');
            },
          ),
        ),
      );
      await tester.enterText(
        find.byKey(const ValueKey('return-quantity-42')),
        '2',
      );
      await tester.tap(find.text('Confirm Return'));
      await tester.pump();
      expect(find.text('Enter a quantity between 0 and 1.5.'), findsOneWidget);
      expect(find.text('Choose a reason.'), findsOneWidget);
      expect(submitted, false);
    },
  );

  testWidgets(
    'submits fractional quantities using sale item IDs and displays server errors',
    (tester) async {
      Map<String, double>? submitted;
      await tester.pumpWidget(
        MaterialApp(
          home: SaleReturnDialog(
            items: items,
            isSw: false,
            onSubmit: (quantities, method, reason, note) async {
              submitted = quantities;
              expect(method, 'cash');
              expect(reason, 'wrong_item');
              return ApiResult.failure('Return quantity changed. Reload sale.');
            },
          ),
        ),
      );
      await tester.enterText(
        find.byKey(const ValueKey('return-quantity-42')),
        '0.5',
      );
      await tester.ensureVisible(
        find.byType(DropdownButtonFormField<String>).last,
      );
      await tester.tap(find.byType(DropdownButtonFormField<String>).last);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Wrong item').last);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Confirm Return'));
      await tester.pumpAndSettle();
      expect(submitted, {'42': 0.5});
      expect(
        find.text('Return quantity changed. Reload sale.'),
        findsOneWidget,
      );
    },
  );
}
