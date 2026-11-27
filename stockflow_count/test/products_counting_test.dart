import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_count/screens/product_form_page.dart';
import 'package:stockflow_count/screens/counting_page.dart';
import 'package:stockflow_count/services/api_service.dart';
import 'package:stockflow_count/services/project_models.dart';

class ProductApi extends ApiService {
  final products = <Map<String, dynamic>>[];
  final counts = <Map<String, dynamic>>[];
  bool failNext = false;
  @override
  Future<List<TempProduct>> findTempProducts(
    int projectId, {
    String search = '',
  }) => tempProducts(projectId);
  @override
  Future<TempProduct> saveTempProduct(
    int projectId,
    Map<String, dynamic> payload, {
    int? productId,
  }) async {
    products.add(Map.of(payload));
    if (failNext) {
      failNext = false;
      throw const ApiException('Network unavailable');
    }
    return TempProduct({'id': 5, ...payload});
  }

  @override
  Future<List<TempProduct>> tempProducts(int projectId) async => [
    TempProduct({
      'id': 5,
      'name': 'Coca-Cola 500ml',
      'unit': 'bottle',
      'sku': 'CC-500',
      'barcode': '12345',
      'status': 'pending',
    }),
  ];
  @override
  Future<String> deviceId() async => 'phone-test';
  @override
  Future<void> saveCount(int projectId, Map<String, dynamic> payload) async {
    counts.add(Map.of(payload));
    if (failNext) {
      failNext = false;
      throw const ApiException('Network unavailable');
    }
  }
}

void main() {
  testWidgets('Barcode lookup fills name and reuses the registered product', (
    tester,
  ) async {
    final api = ProductApi();
    await tester.pumpWidget(
      MaterialApp(home: ProductFormPage(api: api, projectId: 1)),
    );
    await tester.enterText(
      find.widgetWithText(TextFormField, 'Barcode'),
      '12345',
    );
    await tester.testTextInput.receiveAction(TextInputAction.done);
    await tester.pumpAndSettle();
    expect(find.text('Product found: Coca-Cola 500ml'), findsOneWidget);
    expect(
      tester
          .widget<TextFormField>(
            find.widgetWithText(TextFormField, 'Product name *'),
          )
          .controller!
          .text,
      'Coca-Cola 500ml',
    );
    await tester.ensureVisible(find.text('Use existing product'));
    await tester.tap(find.text('Use existing product'));
    await tester.pumpAndSettle();
    expect(api.products, isEmpty);
  });

  testWidgets(
    'Product creation validates fields and retries identical UUID payload after network failure',
    (tester) async {
      final api = ProductApi()..failNext = true;
      await tester.pumpWidget(
        MaterialApp(home: ProductFormPage(api: api, projectId: 1)),
      );
      tester.testTextInput.hide();
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Save product'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Save product'));
      await tester.pumpAndSettle();
      expect(api.products, isEmpty);
      final name = find.widgetWithText(TextFormField, 'Product name *');
      await tester.ensureVisible(name);
      await tester.enterText(name, 'New Tea');
      final unit = find.widgetWithText(
        TextFormField,
        'Unit (e.g. pcs, bottle, kg) *',
      );
      await tester.ensureVisible(unit);
      await tester.enterText(unit, 'pcs');
      tester.testTextInput.hide();
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Save product'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Save product'));
      await tester.pumpAndSettle();
      expect(api.products.length, 1);
      await tester.ensureVisible(find.text('Save product'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Save product'));
      await tester.pumpAndSettle();
      expect(api.products.length, 2);
      expect(api.products[1], api.products[0]);
      expect(api.products[0]['uuid'], isNotEmpty);
    },
  );

  testWidgets(
    'Counting saves separate event and uses stable event UUID on retry',
    (tester) async {
      final api = ProductApi()..failNext = true;
      final project = CountProject({
        'id': 1,
        'name': 'Stock Take',
        'status': 'active',
        'zones': [
          {'id': 1, 'name': 'Shelf A'},
        ],
        'my_assignment': {'can_count': true},
      });
      await tester.pumpWidget(
        MaterialApp(home: CountingPage(api: api, project: project)),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('Coca-Cola 500ml'));
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.byType(DropdownButtonFormField<int>));
      await tester.pumpAndSettle();
      await tester.tap(find.byType(DropdownButtonFormField<int>));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Shelf A').last);
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.widgetWithText(TextField, 'Quantity'));
      await tester.enterText(find.widgetWithText(TextField, 'Quantity'), '12');
      await tester.tap(find.byTooltip('Increase quantity'));
      await tester.pump();
      expect(
        tester
            .widget<TextField>(find.widgetWithText(TextField, 'Quantity'))
            .controller!
            .text,
        '13',
      );
      await tester.tap(find.byTooltip('Decrease quantity'));
      await tester.pump();
      expect(
        tester
            .widget<TextField>(find.widgetWithText(TextField, 'Quantity'))
            .controller!
            .text,
        '12',
      );
      await tester.ensureVisible(find.text('Save Count'));
      await tester.tap(find.text('Save Count'));
      await tester.pumpAndSettle();
      expect(api.counts.length, 1);
      await tester.tap(find.text('Save Count'));
      await tester.pumpAndSettle();
      expect(api.counts.length, 2);
      expect(api.counts[0], api.counts[1]);
      expect(api.counts[0]['temp_product_id'], 5);
      expect(api.counts[0]['quantity'], '12');
      expect(api.counts[0]['zone_id'], 1);
      expect(api.products, isEmpty);
      expect(find.text('Count saved to backend.'), findsOneWidget);
    },
  );
}
