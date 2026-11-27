import 'package:dio/dio.dart';
import 'project_models.dart';
import 'package:uuid/uuid.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class ApiException implements Exception {
  const ApiException(this.message, {this.statusCode});
  final int? statusCode;
  final String message;
  @override
  String toString() => message;
}

class CountUser {
  const CountUser({
    required this.name,
    required this.email,
    required this.role,
    required this.employeeCode,
    this.id = 0,
  });
  final int id;
  final String name;
  final String email;
  final String role;
  final String employeeCode;

  factory CountUser.fromJson(Map<String, dynamic> json) => CountUser(
    id: (json['id'] as num?)?.toInt() ?? 0,
    name: json['name'] as String,
    email: json['email'] as String,
    role: json['role'] as String,
    employeeCode: json['employee_code'] as String,
  );
}

class ApiService {
  ApiService({Dio? dio, FlutterSecureStorage? storage})
    : _dio =
          dio ??
          Dio(
            BaseOptions(
              baseUrl: '${baseUrl.replaceFirst(RegExp(r'/+$'), '')}/',
              connectTimeout: const Duration(seconds: 15),
              receiveTimeout: const Duration(seconds: 20),
              headers: {'Accept': 'application/json'},
            ),
          ),
      _storage = storage ?? const FlutterSecureStorage();

  // Override for another backend with --dart-define=API_BASE_URL=https://host/api
  static const baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://www.stockflow.world/api',
  );
  static const _tokenKey = 'stockflow_count_token';
  final Dio _dio;
  final FlutterSecureStorage _storage;

  Future<CountUser> login(String email, String password) async {
    try {
      final response = await _dio.post<Map<String, dynamic>>(
        'stock-count/login',
        data: {'email': email.trim(), 'password': password},
      );
      final data = response.data!;
      final user = CountUser.fromJson(data['user'] as Map<String, dynamic>);
      await _storage.write(key: _tokenKey, value: data['token'] as String);
      return user;
    } on DioException catch (error) {
      throw _error(error);
    }
  }

  Future<CountUser?> restoreSession() async {
    final token = await _storage.read(key: _tokenKey);
    if (token == null) return null;
    try {
      final response = await _dio.get<Map<String, dynamic>>(
        'stock-count/me',
        options: Options(headers: {'Authorization': 'Bearer $token'}),
      );
      return CountUser.fromJson(response.data!['user'] as Map<String, dynamic>);
    } on DioException catch (error) {
      if ([401, 403].contains(error.response?.statusCode)) {
        await _storage.delete(key: _tokenKey);
        return null;
      }
      throw _error(error);
    }
  }

  Future<void> logout() async {
    final token = await _storage.read(key: _tokenKey);
    try {
      if (token != null) {
        await _dio.post<void>(
          'stock-count/logout',
          options: Options(headers: {'Authorization': 'Bearer $token'}),
        );
      }
    } on DioException catch (error) {
      // An expired token already represents a logged-out session.
      if (error.response?.statusCode != 401) throw _error(error);
    }
    await _storage.delete(key: _tokenKey);
  }

  Future<Map<String, dynamic>> _request(
    String path, {
    String method = 'GET',
    Map<String, dynamic>? data,
    Map<String, dynamic>? query,
  }) async {
    final token = await _storage.read(key: _tokenKey);
    if (token == null) throw const ApiException('Session imeisha. Ingia tena.');
    try {
      final response = await _dio.request<Map<String, dynamic>>(
        path,
        data: data,
        queryParameters: query,
        options: Options(
          method: method,
          headers: {'Authorization': 'Bearer $token'},
        ),
      );
      return response.data!;
    } on DioException catch (error) {
      throw _error(error);
    }
  }

  Future<List<Map<String, dynamic>>> _pages(
    String path, {
    String search = '',
  }) async {
    final result = <Map<String, dynamic>>[];
    var page = 1;
    while (true) {
      final response = await _request(
        path,
        query: {'page': page, if (search.isNotEmpty) 'search': search},
      );
      result.addAll(
        (response['data'] as List).map(
          (e) => Map<String, dynamic>.from(e as Map),
        ),
      );
      if (page >= (response['last_page'] as num).toInt()) break;
      page++;
    }
    return result;
  }

  Future<List<CountProject>> projects() async =>
      (await _pages('counting/projects')).map(CountProject.new).toList();
  Future<List<ClientOption>> projectClients({String search = ''}) async =>
      (await _pages(
        'counting/projects/options',
        search: search,
      )).map(ClientOption.new).toList();
  Future<CountProject> createProject({
    required String name,
    required int businessId,
    required int branchId,
  }) async {
    final response = await _request(
      'counting/projects',
      method: 'POST',
      data: {
        'name': name.trim(),
        'business_id': businessId,
        'branch_id': branchId,
      },
    );
    return CountProject(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<CountProject> project(int id) async {
    final response = await _request('counting/projects/$id');
    return CountProject(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<List<TeamOption>> projectTeamOptions(
    int id, {
    String search = '',
  }) async =>
      (await _pages(
        'counting/projects/$id/team-options',
        search: search,
      )).map(TeamOption.new).toList();
  Future<void> assignProjectMember(
    int projectId, {
    required int teamMemberId,
    required String role,
    required bool canCreate,
    required bool canEdit,
    required bool canCount,
  }) async {
    await _request(
      'counting/projects/$projectId/members',
      method: 'POST',
      data: {
        'team_member_id': teamMemberId,
        'role': role,
        'can_create_products': canCreate,
        'can_edit_products': canEdit,
        'can_count': canCount,
      },
    );
  }

  Future<List<TempProduct>> tempProducts(int projectId) =>
      findTempProducts(projectId);
  Future<List<TempProduct>> findTempProducts(
    int projectId, {
    String search = '',
  }) async {
    final response = await _request(
      'counting/projects/$projectId/temp-products',
      query: {'search': search},
    );
    return (response['data'] as List)
        .map((e) => TempProduct(Map<String, dynamic>.from(e as Map)))
        .toList();
  }

  Future<TempProduct> saveTempProduct(
    int projectId,
    Map<String, dynamic> payload, {
    int? productId,
  }) async {
    final response = await _request(
      'counting/projects/$projectId/temp-products${productId == null ? '' : '/$productId'}',
      method: productId == null ? 'POST' : 'PATCH',
      data: payload,
    );
    return TempProduct(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<Map<String, dynamic>> projectSummary(int projectId) async =>
      Map<String, dynamic>.from(
        (await _request('counting/projects/$projectId/summary'))['data'] as Map,
      );
  Future<void> closeProject(int projectId) async {
    await _request(
      'counting/projects/$projectId',
      method: 'PATCH',
      data: {'status': 'closed'},
    );
  }

  Future<void> renameShelf(int projectId, int shelfId, String name) async {
    await _request(
      'counting/projects/$projectId/zones/$shelfId',
      method: 'PATCH',
      data: {'name': name.trim()},
    );
  }

  Future<void> assignShelf(
    int projectId,
    int shelfId,
    List<int> memberIds,
  ) async {
    await _request(
      'counting/projects/$projectId/zones/$shelfId/members',
      method: 'PUT',
      data: {'team_member_ids': memberIds},
    );
  }

  Future<void> createShelf(int projectId, String name) async {
    await _request(
      'counting/projects/$projectId/zones',
      method: 'POST',
      data: {'name': name.trim()},
    );
  }

  Future<void> saveCount(int projectId, Map<String, dynamic> payload) async {
    await _request(
      'counting/projects/$projectId/entries',
      method: 'POST',
      data: payload,
    );
  }

  Future<String> deviceId() async {
    var id = await _storage.read(key: 'stockflow_count_device_id');
    if (id == null) {
      id = const Uuid().v4();
      await _storage.write(key: 'stockflow_count_device_id', value: id);
    }
    return id;
  }

  Future<List<Map<String, dynamic>>> myCounts(int projectId) =>
      countEntries(projectId, mine: true);

  Future<List<Map<String, dynamic>>> countEntries(
    int projectId, {
    bool mine = false,
  }) async {
    final result = <Map<String, dynamic>>[];
    var page = 1;
    while (true) {
      final response = await _request(
        'counting/projects/$projectId/entries',
        query: {if (mine) 'mine': 1, 'page': page},
      );
      result.addAll(
        (response['data'] as List).map(
          (e) => Map<String, dynamic>.from(e as Map),
        ),
      );
      if (page >= (response['last_page'] as num).toInt()) return result;
      page++;
    }
  }

  ApiException _error(DioException error) {
    final status = error.response?.statusCode;
    if (status == 429) {
      return const ApiException(
        'Umejaribu mara nyingi. Subiri dakika moja ujaribu tena.',
      );
    }
    if (status != null && status >= 500) {
      return const ApiException('Backend ina hitilafu. Jaribu tena baadaye.');
    }
    final data = error.response?.data;
    if (data is Map && data['errors'] is Map) {
      final errors = (data['errors'] as Map).values;
      if (errors.isNotEmpty &&
          errors.first is List &&
          (errors.first as List).isNotEmpty) {
        return ApiException(
          (errors.first as List).first.toString(),
          statusCode: status,
        );
      }
    }
    if (data is Map && data['message'] is String) {
      return ApiException(data['message'] as String, statusCode: status);
    }
    return const ApiException(
      'Imeshindwa kuwasiliana na backend. Hakikisha mtandao na server vipo tayari.',
    );
  }
}
