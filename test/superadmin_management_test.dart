import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:stockflow_kp/services/superadmin_api_service.dart';
import 'package:stockflow_kp/superadmin/management_panel.dart';

void main() {
  testWidgets('management filters fit a phone screen', (tester) async {
    tester.view.physicalSize = const Size(390, 844);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    final api = SuperAdminApiService('token', client: MockClient((_) async => http.Response('{"data":[],"last_page":1}', 200)));
    addTearDown(api.dispose);
    for (final finance in [false, true]) {
      await tester.pumpWidget(MaterialApp(home: Scaffold(body: AdminManagementPanel(key: ValueKey(finance), api: api, finance: finance))));
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
      expect(find.byTooltip('Add record'), findsOneWidget);
    }
  });

  testWidgets('finance form validates amount then submits a paid income', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1200, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    Map<String, dynamic>? saved;
    final api = SuperAdminApiService(
      'token',
      client: MockClient((request) async {
        if (request.method == 'POST') {
          saved = jsonDecode(request.body) as Map<String, dynamic>;
          return http.Response('{"data":{"id":1}}', 201);
        }
        return http.Response(
          '{"data":[],"last_page":1,"summary":{"income":0,"expense":0,"balance":0}}',
          200,
        );
      }),
    );
    addTearDown(api.dispose);
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(body: AdminManagementPanel(api: api, finance: true)),
      ),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Add record'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextFormField, 'Category *'),
      'Consulting',
    );
    await tester.enterText(
      find.widgetWithText(TextFormField, 'Amount (TSh) *'),
      '-1',
    );
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(find.text('Enter a valid non-negative amount'), findsOneWidget);
    expect(saved, isNull);
    await tester.enterText(
      find.widgetWithText(TextFormField, 'Amount (TSh) *'),
      '15000.50',
    );
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(saved?['amount'], '15000.50');
    expect(saved?['type'], 'income');
    expect(saved?['status'], 'paid');
    expect(saved?['branch_id'], isNull);
    expect(tester.takeException(), isNull);
  });

  testWidgets('visit form selects an existing customer before saving', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(1200, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    Map<String, dynamic>? saved;
    final api = SuperAdminApiService(
      'token',
      client: MockClient((request) async {
        if (request.method == 'POST') {
          expect(request.url.path, '/api/superadmin/customer-visits');
          saved = jsonDecode(request.body) as Map<String, dynamic>;
          return http.Response('{"data":{"id":2}}', 201);
        }
        final rows =
            request.url.path.endsWith('customer-prospects')
                ? [
                  {'id': 7, 'shop_name': 'Asha Shop', 'customer_name': 'Asha'},
                ]
                : [];
        return http.Response(jsonEncode({'data': rows, 'last_page': 1}), 200);
      }),
    );
    addTearDown(api.dispose);
    await tester.pumpWidget(
      MaterialApp(home: Scaffold(body: AdminManagementPanel(api: api))),
    );
    await tester.pumpAndSettle();
    await tester.tap(find.text('Visits'));
    await tester.pumpAndSettle();
    await tester.tap(find.byTooltip('Add record'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(find.text('Select a customer first.'), findsOneWidget);
    await tester.tap(find.text('Select customer *'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Asha Shop'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Save'));
    await tester.pumpAndSettle();
    expect(saved?['customer_prospect_id'], 7);
    expect(saved?['outcome'], 'interested');
    expect(tester.takeException(), isNull);
  });
}
