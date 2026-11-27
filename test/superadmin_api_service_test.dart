import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:stockflow_kp/services/superadmin_api_service.dart';

void main() {
  test('loads authenticated and paginated business search', () async {
    final service = SuperAdminApiService(
      'admin-token',
      client: MockClient((request) async {
        expect(request.headers['Authorization'], 'Bearer admin-token');
        expect(request.url.path, '/api/superadmin/businesses');
        expect(request.url.queryParameters['search'], 'shop & store');
        expect(request.url.queryParameters['page'], '2');
        return http.Response(jsonEncode({'data': [], 'last_page': 2}), 200);
      }),
    );
    addTearDown(service.dispose);
    final result = await service.fetch(
      'businesses',
      page: 2,
      search: 'shop & store',
    );
    expect(result['last_page'], 2);
  });

  test(
    'denied access and server errors do not become empty dashboards',
    () async {
      for (final status in [401, 403, 500]) {
        final service = SuperAdminApiService(
          'token',
          client: MockClient((_) async => http.Response('{}', status)),
        );
        addTearDown(service.dispose);
        await expectLater(service.fetch('dashboard'), throwsException);
      }
    },
  );
}
