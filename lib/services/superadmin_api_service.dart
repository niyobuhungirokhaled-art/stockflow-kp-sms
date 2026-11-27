import 'dart:convert';
import 'package:http/http.dart' as http;
import 'apiservice.dart';

class SuperAdminApiService {
  final String token;
  final http.Client _client;

  SuperAdminApiService(this.token, {http.Client? client})
    : _client = client ?? http.Client();

  Future<Map<String, dynamic>> fetch(
    String section, {
    int page = 1,
    String search = '',
    Map<String, String> filters = const {},
  }) async {
    final uri = Uri.parse('${ApiService.baseUrl}/superadmin/$section').replace(
      queryParameters: {
        'page': '$page',
        if (search.isNotEmpty) 'search': search,
        ...filters,
      },
    );
    final response = await _client
        .get(
          uri,
          headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer $token',
          },
        )
        .timeout(const Duration(seconds: 30));
    if (response.statusCode == 401 || response.statusCode == 403) {
      throw Exception('Super admin access denied. Please sign in again.');
    }
    if (response.statusCode != 200) {
      throw Exception(
        'Unable to load the dashboard (${response.statusCode}). Please retry.',
      );
    }
    final body = jsonDecode(response.body);
    if (body is! Map<String, dynamic>) {
      throw const FormatException('Invalid dashboard response.');
    }
    return body;
  }

  Future<void> save(
    String resource,
    Map<String, dynamic> data, {
    int? id,
  }) async {
    final uri = Uri.parse(
      '${ApiService.baseUrl}/superadmin/$resource${id == null ? '' : '/$id'}',
    );
    final headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'Authorization': 'Bearer $token',
    };
    final response = await (id == null
            ? _client.post(uri, headers: headers, body: jsonEncode(data))
            : _client.put(uri, headers: headers, body: jsonEncode(data)))
        .timeout(const Duration(seconds: 30));
    _checkMutation(response);
  }

  Future<void> delete(String resource, int id) async {
    final response = await _client
        .delete(
          Uri.parse('${ApiService.baseUrl}/superadmin/$resource/$id'),
          headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer $token',
          },
        )
        .timeout(const Duration(seconds: 30));
    _checkMutation(response);
  }

  void _checkMutation(http.Response response) {
    if (response.statusCode >= 200 && response.statusCode < 300) return;
    if (response.statusCode == 401 || response.statusCode == 403) {
      throw Exception('Super admin access denied. Please sign in again.');
    }
    try {
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      final errors = body['errors'];
      if (errors is Map) {
        throw Exception(
          errors.values
              .expand((value) => value is List ? value : [value])
              .join('\n'),
        );
      }
      throw Exception(body['message'] ?? 'Unable to save changes.');
    } on FormatException {
      throw Exception('Unable to save changes (${response.statusCode}).');
    }
  }

  Future<void> logout() async {
    await _client
        .post(
          Uri.parse('${ApiService.baseUrl}/logout'),
          headers: {
            'Accept': 'application/json',
            'Authorization': 'Bearer $token',
          },
        )
        .timeout(const Duration(seconds: 15));
  }

  void dispose() => _client.close();
}
