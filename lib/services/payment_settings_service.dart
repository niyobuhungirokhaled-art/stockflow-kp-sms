import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/api_result.dart';
import 'apiservice.dart';
import 'database_helper.dart';

class PaymentSettingsService {
  static Future<ApiResult<Map<String, dynamic>>> load() => _request();

  static Future<ApiResult<Map<String, dynamic>>> save(
    Map<String, String> fields,
  ) => _request(fields);

  static Future<ApiResult<Map<String, dynamic>>> _request([
    Map<String, String>? fields,
  ]) async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null) {
        return ApiResult.failure(
          'Please sign in again.',
          errorDetails: 'unauthenticated',
        );
      }
      final uri = Uri.parse('${ApiService.baseUrl}/settings');
      final headers = {
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
      };
      final response =
          fields == null
              ? await http.get(uri, headers: headers)
              : await http.put(uri, headers: headers, body: jsonEncode(fields));
      final body = jsonDecode(response.body) as Map<String, dynamic>;
      if (response.statusCode == 200 && body['data'] is Map) {
        return ApiResult.success(
          Map<String, dynamic>.from(body['data']),
          message: body['message']?.toString(),
        );
      }
      return ApiResult.failure(
        body['message']?.toString() ?? 'Could not update payment settings.',
        errorDetails: body['errors']?.toString(),
      );
    } catch (_) {
      return ApiResult.failure(
        'Could not connect. Check your connection and try again.',
        errorDetails: 'connection',
      );
    }
  }
}
