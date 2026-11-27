import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_count/screens/dashboard_page.dart';
import 'package:stockflow_count/services/api_service.dart';
import 'package:stockflow_count/services/project_models.dart';

class DashboardApi extends ApiService {
  bool loggedOut = false;
  @override
  Future<List<CountProject>> projects() async => [];
  @override
  Future<void> logout() async {
    loggedOut = true;
  }
}

void main() {
  testWidgets('Dashboard shows member and navigates to profile and logout', (
    tester,
  ) async {
    final api = DashboardApi();
    var exited = false;
    await tester.pumpWidget(
      MaterialApp(
        home: DashboardPage(
          user: const CountUser(
            name: 'John Kimaro',
            email: 'john@example.test',
            role: 'counter',
            employeeCode: 'KP001',
          ),
          api: api,
          onLogout: () => exited = true,
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Hi, John Kimaro'), findsOneWidget);
    expect(find.text('My Projects'), findsOneWidget);
    expect(find.byTooltip('Create project'), findsNothing);
    expect(find.text('Ready for your first stock take'), findsOneWidget);
    await tester.tap(find.byIcon(Icons.person_outline_rounded));
    await tester.pumpAndSettle();
    expect(find.text('john@example.test'), findsOneWidget);
    expect(find.text('KP001'), findsOneWidget);
    await tester.tap(find.text('Logout'));
    await tester.pumpAndSettle();
    expect(api.loggedOut, isTrue);
    expect(exited, isTrue);
  });
}
