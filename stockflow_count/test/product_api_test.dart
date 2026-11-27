import 'dart:convert';
import 'dart:typed_data';
import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_count/services/api_service.dart';

class ProductAdapter implements HttpClientAdapter {
  final requests = <RequestOptions>[];
  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    return ResponseBody.fromString(
      jsonEncode({
        'data': [
          {'id': 1, 'name': 'Tea', 'unit': 'pcs'},
        ],
        'last_page': 999,
      }),
      200,
      headers: {
        Headers.contentTypeHeader: ['application/json'],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  test(
    'Product browsing fetches one page and search sends bearer token and term',
    () async {
      FlutterSecureStorage.setMockInitialValues({
        'stockflow_count_token': 'test-token',
      });
      final adapter = ProductAdapter();
      final dio = Dio(BaseOptions(baseUrl: 'http://test.invalid/api/'))
        ..httpClientAdapter = adapter;
      final api = ApiService(dio: dio);
      expect((await api.tempProducts(3)).single.name, 'Tea');
      expect(adapter.requests.length, 1);
      await api.findTempProducts(3, search: '12345');
      expect(adapter.requests.last.path, 'counting/projects/3/temp-products');
      expect(adapter.requests.last.queryParameters['search'], '12345');
      expect(
        adapter.requests.last.headers['Authorization'],
        'Bearer test-token',
      );
    },
  );
}
