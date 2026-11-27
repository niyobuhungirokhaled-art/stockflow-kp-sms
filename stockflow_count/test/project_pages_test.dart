import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_count/screens/project_pages.dart';
import 'package:stockflow_count/services/api_service.dart';
import 'package:stockflow_count/services/project_models.dart';

class ProjectApi extends ApiService {
  Map<String, dynamic>? created;
  Map<String, dynamic>? assignment;
  bool failCreate = false;
  @override
  Future<List<TempProduct>> tempProducts(int projectId) async => [];
  @override
  Future<Map<String, dynamic>> projectSummary(int projectId) async => {
    'total_products': 0,
    'counted_products': 0,
    'progress': 0,
    'total_quantity': '0',
    'events': 0,
    'products': [],
    'members': [],
  };

  @override
  Future<List<ClientOption>> projectClients({String search = ''}) async => [
    ClientOption({
      'id': 1,
      'name': 'Client A',
      'branches': [
        {'id': 10, 'name': 'Main branch'},
      ],
    }),
  ];
  @override
  Future<CountProject> createProject({
    required String name,
    required int businessId,
    required int branchId,
  }) async {
    if (failCreate) throw const ApiException('Branch unavailable.');
    created = {'name': name, 'business_id': businessId, 'branch_id': branchId};
    return CountProject({'id': 42, 'name': name});
  }

  @override
  Future<CountProject> project(int id) async => CountProject({
    'id': id,
    'name': 'Main stock take',
    'business_name': 'Client A',
    'branch_name': 'Main branch',
    'status': 'active',
    'my_assignment': {
      'role': 'supervisor',
      'can_create_products': true,
      'can_edit_products': true,
      'can_count': true,
    },
    'members': [
      {
        'team_member_id': 1,
        'name': 'Supervisor',
        'employee_code': 'KP001',
        'role': 'supervisor',
        'can_create_products': true,
        'can_edit_products': true,
        'can_count': true,
      },
      if (assignment != null)
        {
          'team_member_id': 2,
          'name': 'Asha Counter',
          'employee_code': 'KP002',
          'role': 'counter',
          'can_create_products': true,
          'can_edit_products': true,
          'can_count': false,
        },
    ],
  });
  @override
  Future<List<TeamOption>> projectTeamOptions(
    int id, {
    String search = '',
  }) async => [
    TeamOption({
      'id': 2,
      'name': 'Asha Counter',
      'employee_code': 'KP002',
      'role': 'counter',
    }),
  ];
  @override
  Future<void> assignProjectMember(
    int projectId, {
    required int teamMemberId,
    required String role,
    required bool canCreate,
    required bool canEdit,
    required bool canCount,
  }) async {
    assignment = {
      'project_id': projectId,
      'team_member_id': teamMemberId,
      'role': role,
      'can_create': canCreate,
      'can_edit': canEdit,
      'can_count': canCount,
    };
  }
}

Future<void> selectClientAndBranch(WidgetTester tester) async {
  await tester.tap(find.byType(DropdownButtonFormField<int>).first);
  await tester.pumpAndSettle();
  await tester.tap(find.text('Client A').last);
  await tester.pumpAndSettle();
  await tester.ensureVisible(find.byType(DropdownButtonFormField<int>).last);
  await tester.tap(find.byType(DropdownButtonFormField<int>).last);
  await tester.pumpAndSettle();
  await tester.tap(find.text('Main branch').last);
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'Create project submits selected business and branch and returns its ID',
    (tester) async {
      final api = ProjectApi();
      int? result;
      await tester.pumpWidget(
        MaterialApp(
          home: Builder(
            builder:
                (context) => Scaffold(
                  body: TextButton(
                    onPressed: () async {
                      result = await Navigator.push<int>(
                        context,
                        MaterialPageRoute(
                          builder: (_) => CreateProjectPage(api: api),
                        ),
                      );
                    },
                    child: const Text('Open'),
                  ),
                ),
          ),
        ),
      );
      await tester.tap(find.text('Open'));
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byType(TextFormField).first,
        'November stock take',
      );
      await selectClientAndBranch(tester);
      await tester.ensureVisible(
        find.byWidgetPredicate((w) => w is FilledButton),
      );
      await tester.tap(find.byWidgetPredicate((w) => w is FilledButton));
      await tester.pumpAndSettle();
      expect(result, 42);
      expect(api.created, {
        'name': 'November stock take',
        'business_id': 1,
        'branch_id': 10,
      });
    },
  );

  testWidgets('Failed creation keeps form and shows the backend error', (
    tester,
  ) async {
    final api = ProjectApi()..failCreate = true;
    await tester.pumpWidget(MaterialApp(home: CreateProjectPage(api: api)));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.byType(TextFormField).first,
      'November stock take',
    );
    await selectClientAndBranch(tester);
    await tester.ensureVisible(
      find.byWidgetPredicate((w) => w is FilledButton),
    );
    await tester.tap(find.byWidgetPredicate((w) => w is FilledButton));
    await tester.pumpAndSettle();
    expect(find.text('Branch unavailable.'), findsOneWidget);
    expect(find.byType(CreateProjectPage), findsOneWidget);
  });

  testWidgets(
    'Supervisor assigns a counter with permissions and sees refreshed team',
    (tester) async {
      final api = ProjectApi();
      await tester.pumpWidget(
        MaterialApp(
          home: ProjectDetailPage(api: api, projectId: 42, canSupervise: true),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('Team'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Assign'));
      await tester.pumpAndSettle();
      await tester.tap(find.byType(DropdownButtonFormField<int>));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Asha Counter (KP002)').last);
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Submit counts'));
      await tester.tap(find.text('Submit counts'));
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Save assignment'));
      await tester.tap(find.text('Save assignment'));
      await tester.pumpAndSettle();
      expect(api.assignment, {
        'project_id': 42,
        'team_member_id': 2,
        'role': 'counter',
        'can_create': true,
        'can_edit': true,
        'can_count': false,
      });
      expect(find.text('Asha Counter'), findsOneWidget);
    },
  );

  testWidgets(
    'Supervisor sees Add product in overview and opens registration',
    (tester) async {
      await tester.pumpWidget(
        MaterialApp(
          home: ProjectDetailPage(
            api: ProjectApi(),
            projectId: 42,
            canSupervise: true,
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.ensureVisible(find.text('Add product').first);
      await tester.tap(find.text('Add product').first);
      await tester.pumpAndSettle();
      expect(find.text('Temporary product'), findsOneWidget);
      expect(find.text('Product name *'), findsOneWidget);
    },
  );
}
