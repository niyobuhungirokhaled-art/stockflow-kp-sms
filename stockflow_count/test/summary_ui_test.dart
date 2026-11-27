import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_count/screens/project_summary_page.dart';
import 'package:stockflow_count/services/api_service.dart';
import 'package:stockflow_count/services/project_models.dart';

class SummaryApi extends ApiService {
  @override
  Future<Map<String, dynamic>> projectSummary(int id) async => {
    'progress': 43,
    'total_products': 9800,
    'counted_products': 4250,
    'total_quantity': '65430',
    'events': 2000,
    'products': [
      {'name': 'Coca-Cola 500ml', 'quantity': '12', 'events': 1},
    ],
    'members': [
      {'name': 'John Kimaro', 'events': 1240, 'quantity': '2400'},
      {'name': 'Asha Mbilinyi', 'events': 760, 'quantity': '1800'},
    ],
  };
}

void main() {
  for (final width in [320.0, 390.0]) {
    testWidgets('Summary fits a $width wide phone and opens member tab', (
      tester,
    ) async {
      tester.view.physicalSize = Size(width, 800);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      await tester.pumpWidget(
        MaterialApp(
          theme: ThemeData(useMaterial3: true),
          home: ProjectSummaryPage(
            api: SummaryApi(),
            project: CountProject({
              'id': 1,
              'name': 'GIGATECH Stock Take',
              'status': 'active',
            }),
            canComplete: true,
          ),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('43%'), findsOneWidget);
      expect(find.text('62%'), findsOneWidget);
      expect(tester.takeException(), isNull);
      await tester.tap(find.text('See All'));
      await tester.pumpAndSettle();
      expect(find.text('John Kimaro').hitTestable(), findsOneWidget);
      expect(tester.takeException(), isNull);
    });
  }
}
