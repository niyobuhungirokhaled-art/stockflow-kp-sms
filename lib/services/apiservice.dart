import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../models/api_result.dart';
import '../models/business_owner.dart';
import '../models/external_order.dart';
import 'database_helper.dart';

class FetchOrdersResult {
  final List<ExternalOrder> orders;
  final StorefrontSummary summary;

  FetchOrdersResult({required this.orders, required this.summary});
}

class ApiService {
  static const String baseUrl = 'https://www.stockflow.world/api';

  /// Broadcasts whenever the logged-in user's permissions or enterprise status are refreshed from the server.
  static final ValueNotifier<int> permissionsNotifier = ValueNotifier<int>(0);

  
  static Future<BusinessOwner?> refreshCurrentUserPermissions() async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null || token.isEmpty) return null;

      final response = await http
          .get(
            Uri.parse('$baseUrl/me'),
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
            },
          )
          .timeout(const Duration(seconds: 15));

      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        if (data is Map) {
          final prefs = await SharedPreferences.getInstance();
          if (data['is_enterprise_finance'] is bool) {
            await prefs.setBool(
              'is_enterprise_finance',
              data['is_enterprise_finance'] as bool,
            );
          }

          final rawPermissions = data['permissions'];
          if (rawPermissions is List) {
            final parsedPermissions =
                rawPermissions
                    .map<String?>((p) {
                      if (p is String) return p;
                      if (p is Map) return p['name']?.toString();
                      return null;
                    })
                    .whereType<String>()
                    .map((p) => p.trim().toLowerCase())
                    .where((p) => p.isNotEmpty)
                    .toSet()
                    .toList();

            final userMap = data['user'];
            final role =
                userMap is Map ? userMap['role']?.toString() : null;

            final updatedOwner = await DatabaseHelper().updateOwnerPermissions(
              parsedPermissions,
              role: role,
            );
            permissionsNotifier.value++;
            return updatedOwner;
          }
        }
      } else if (response.statusCode == 401) {
        await DatabaseHelper().clearOwner();
        permissionsNotifier.value++;
        return null;
      }
    } catch (_) {
      // Keep existing cached permissions when offline
    }
    return await DatabaseHelper().getOwner();
  }

  static String get storefrontBaseUrl {
    // Kama tunatumia local testing, itumie port 5173 ya React/Vite
    if (baseUrl.contains('192.168') ||
        baseUrl.contains('localhost') ||
        baseUrl.contains('127.0.0.1')) {
      return baseUrl.replaceAll('/api', '').replaceAll(':8000', ':5173');
    }

    return 'https://dukalangu.stockflow.world';
  }

  // Fetch business categories dynamically from API
  static Future<List<Map<String, dynamic>>> fetchBusinessCategories() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/business-categories'),
      );
      if (response.statusCode == 200) {
        final data = json.decode(response.body);
        final List<dynamic> categoriesData = data['categories'];
        return categoriesData.map((e) => e as Map<String, dynamic>).toList();
      } else {
        throw Exception(
          'Failed to load categories: Server returned ${response.statusCode}',
        );
      }
    } catch (e) {
      throw Exception('Error fetching categories: $e');
    }
  }

  static Future<Map<String, dynamic>?> fetchSystemInfo() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/system-info'),
      );
      if (response.statusCode == 200) {
        return json.decode(response.body) as Map<String, dynamic>;
      }
    } catch (e) {
      // return null on error
    }
    return null;
  }

  static Future<ApiResult<void>> requestAccountDeletion() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('$baseUrl/businesses/request-deletion'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return ApiResult.success(null);
      } else {
        final data = json.decode(response.body);
        return ApiResult.failure(
          data['message'] ?? 'Failed to request account deletion',
        );
      }
    } catch (e) {
      return ApiResult.failure('Connection error: $e');
    }
  }

  // Register a new business owner
  static Future<ApiResult<Map<String, dynamic>>> registerBusiness({
    required String businessName,
    required String businessCategoryId,
    required String name,
    required String email,
    required String phone,
    required String password,
    required String type,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('$baseUrl/register'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'business_name': businessName,
          'business_category_id': businessCategoryId,
          'name': name,
          'email': email,
          'phone': phone,
          'password': password,
          'type': type,
        }),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 201 || response.statusCode == 200) {
        final businessOwner = BusinessOwner.fromApiResponse(data);
        return ApiResult.success({
          'owner': businessOwner,
          'branch': data['branch'],
        }, message: 'Registration successful');
      } else {
        final String errorMessage = data['message'] ?? 'Registration failed';
        final String errorDetails =
            data['error'] ?? (data['errors']?.toString()) ?? 'Unknown error';
        return ApiResult.failure(errorMessage, errorDetails: errorDetails);
      }
    } catch (e) {
      return ApiResult.failure(
        'A network error occurred. Please check your connection.',
        errorDetails: e.toString(),
      );
    }
  }

  // Login for any user (Owner, Seller, Staff)
  static Future<ApiResult<Map<String, dynamic>>> login({
    required String email,
    required String password,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('$baseUrl/login'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({'email': email, 'password': password}),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final businessOwner = BusinessOwner.fromApiResponse(data);
        try {
          final prefs = await SharedPreferences.getInstance();
          final ctx = data['context'];
          if (ctx is Map) {
            final planName = (ctx['plan_name'] ?? '').toString().trim();
            final isEnterprise =
                ctx['is_enterprise_finance'] == true ||
                planName.toLowerCase() == 'enterprise';
            await prefs.setBool('is_enterprise_finance', isEnterprise);
            if (planName.isNotEmpty) {
              await prefs.setString('current_plan_name', planName);
            }
          }
        } catch (_) {}
        return ApiResult.success({
          'owner': businessOwner,
          'branch': data['branch'],
          'branches': data['branches'],
          'user': data['user'],
        }, message: 'Login successful');
      } else {
        final String errorMessage = data['message'] ?? 'Login failed';
        return ApiResult.failure(errorMessage);
      }
    } catch (e) {
      return ApiResult.failure(
        'A network error occurred. Please check your connection.',
        errorDetails: e.toString(),
      );
    }
  }

  // Update business profile (settings)
  static Future<ApiResult<dynamic>> updateBusinessProfile({
    required String token,
    String? businessName,
    String? businessEmail,
    String? businessPhone,
    String? businessVatNumber,
    String? businessVrn,
    String? currency,
    String? businessType,
  }) async {
    try {
      final response = await http.put(
        Uri.parse('$baseUrl/settings'),
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'Authorization': 'Bearer $token',
        },
        body: json.encode({
          if (businessName != null) 'business_name': businessName,
          if (businessEmail != null) 'business_email': businessEmail,
          if (businessPhone != null) 'business_phone': businessPhone,
          if (businessVatNumber != null)
            'business_vat_number': businessVatNumber,
          if (businessVrn != null) 'business_vrn': businessVrn,
          if (currency != null) 'currency': currency,
          if (businessType != null) 'business_type': businessType,
        }),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(
          data,
          message: 'Settings updated successfully',
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Update failed',
          errorDetails: data['errors']?.toString(),
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }
  // ==========================================
  // Staff Management
  // ==========================================

  static Future<Map<String, dynamic>> fetchStaff() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('$baseUrl/staff'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return json.decode(response.body);
      } else {
        throw Exception('Failed to fetch staff');
      }
    } catch (e) {
      throw Exception('Error fetching staff: $e');
    }
  }

  static Future<ApiResult<dynamic>> addStaff(
    Map<String, dynamic> staffData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('$baseUrl/staff'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode(staffData),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 201) {
        return ApiResult.success(data, message: 'Staff added successfully');
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to add staff',
          errorDetails: data['errors']?.toString(),
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<dynamic>> updateStaff(
    int staffId,
    Map<String, dynamic> staffData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.put(
        Uri.parse('$baseUrl/staff/$staffId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode(staffData),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data, message: 'Staff updated successfully');
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to update staff',
          errorDetails: data['errors']?.toString(),
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<dynamic>> updateStaffPermissions(
    int staffId,
    List<int> permissionIds,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.put(
        Uri.parse('$baseUrl/staff/$staffId/permissions'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({'permission_ids': permissionIds}),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(
          data,
          message: 'Permissions updated successfully',
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to update permissions',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<dynamic>> deleteStaff(int staffId) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.delete(
        Uri.parse('$baseUrl/staff/$staffId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data, message: 'Staff deleted successfully');
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to delete staff');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Branch Management
  static Future<Map<String, dynamic>> fetchBranches() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('$baseUrl/branches'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return json.decode(response.body);
      } else {
        throw Exception('Failed to load branches');
      }
    } catch (e) {
      throw Exception('Network error: $e');
    }
  }

  static Future<Map<String, dynamic>> fetchBranch(int branchId) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('$baseUrl/branches/$branchId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return json.decode(response.body);
      } else {
        throw Exception('Failed to load branch');
      }
    } catch (e) {
      throw Exception('Network error: $e');
    }
  }

  static Future<ApiResult<dynamic>> createBranch(
    Map<String, dynamic> branchData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('$baseUrl/branches'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode(branchData),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 201) {
        return ApiResult.success(data, message: 'Branch created successfully');
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to create branch',
          errorDetails: data['errors']?.toString(),
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<dynamic>> updateBranch(
    int branchId,
    Map<String, dynamic> branchData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.put(
        Uri.parse('$baseUrl/branches/$branchId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode(branchData),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data, message: 'Branch updated successfully');
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to update branch',
          errorDetails: data['errors']?.toString(),
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Subscription Management
  static Future<Map<String, dynamic>> fetchSubscription() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('$baseUrl/subscription'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        final decoded = json.decode(response.body) as Map<String, dynamic>;
        try {
          final prefs = await SharedPreferences.getInstance();
          final subData = decoded['data'];
          if (subData is Map) {
            final isActive = subData['is_active'] == true;
            final planName =
                (subData['subscription']?['plan']?['name'] ?? '')
                    .toString()
                    .trim();
            final isEnterprise =
                isActive && planName.toLowerCase() == 'enterprise';
            await prefs.setBool('is_enterprise_finance', isEnterprise);
            if (planName.isNotEmpty) {
              await prefs.setString('current_plan_name', planName);
            }
          }
        } catch (_) {}
        return decoded;
      } else {
        throw Exception('Failed to load subscription');
      }
    } catch (e) {
      throw Exception('Network error: $e');
    }
  }

  static Future<Map<String, dynamic>> fetchPlans() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('$baseUrl/plans'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return json.decode(response.body);
      } else {
        throw Exception('Failed to load plans');
      }
    } catch (e) {
      throw Exception('Network error: $e');
    }
  }

  static Future<ApiResult<dynamic>> upgradeSubscription(
    Map<String, dynamic> data,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('$baseUrl/subscription/upgrade'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode(data),
      );

      final responseData = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(
          responseData,
          message: 'Upgrade request submitted successfully',
        );
      } else {
        return ApiResult.failure(
          responseData['message'] ?? 'Failed to submit upgrade request',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch External Storefront Orders
  static Future<ApiResult<FetchOrdersResult>> fetchExternalOrders({
    String? status,
    String? date,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      
      String urlString = '$baseUrl/orders';
      List<String> queryParams = [];
      if (status != null && status.isNotEmpty) {
        queryParams.add('status=$status');
      }
      if (date != null && date.isNotEmpty) {
        queryParams.add('date=$date');
      }
      
      if (queryParams.isNotEmpty) {
        urlString += '?${queryParams.join('&')}';
      }
      
      final uri = Uri.parse(urlString);

      final response = await http.get(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final responseData = json.decode(response.body);
      if (response.statusCode == 200) {
        final List<dynamic> list =
            responseData['data']?['data'] ?? responseData['data'] ?? [];

        final orders =
            list
                .map(
                  (e) => ExternalOrder.fromJson(Map<String, dynamic>.from(e)),
                )
                .toList();
        final summary = StorefrontSummary.fromJson(responseData);

        return ApiResult.success(
          FetchOrdersResult(orders: orders, summary: summary),
        );
      } else {
        return ApiResult.failure(
          responseData['message'] ?? 'Failed to load external orders',
        );
      }
    } catch (e) {
      return ApiResult.failure('Error loading orders: $e');
    }
  }

  // Fetch Unread Orders Count for Realtime Banner & Polling
  static Future<Map<String, dynamic>> fetchUnreadOrdersCount() async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null || token.isEmpty) return {'unread_count': 0};
      final response = await http.get(
        Uri.parse('$baseUrl/orders/unread-count'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return json.decode(response.body) as Map<String, dynamic>;
      }
    } catch (_) {}
    return {'unread_count': 0};
  }

  // Update External Order Status & Payment Status (e.g. pending -> processing -> completed / cancelled, payment_status -> paid)
  static Future<ApiResult<bool>> updateOrderStatus(
    int orderId,
    String? status, {
    String? paymentStatus,
    bool? refund,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final Map<String, dynamic> body = {};
      if (status != null && status.isNotEmpty) body['status'] = status;
      if (paymentStatus != null && paymentStatus.isNotEmpty)
        body['payment_status'] = paymentStatus;
      if (refund != null) body['refund'] = refund;

      final response = await http.put(
        Uri.parse('$baseUrl/orders/$orderId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode(body),
      );

      final responseData = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(
          true,
          message: 'Order status updated successfully',
        );
      } else {
        return ApiResult.failure(
          responseData['message'] ?? 'Failed to update order status',
        );
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  // Delete Order (only for pending or cancelled)
  static Future<ApiResult<bool>> deleteOrder(int orderId) async {
    try {
      final token = await DatabaseHelper().getToken();

      final response = await http.delete(
        Uri.parse('$baseUrl/orders/$orderId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final responseData = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(
          true,
          message: 'Order deleted successfully',
        );
      } else {
        return ApiResult.failure(
          responseData['message'] ?? 'Failed to delete order',
        );
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  // E-commerce Chat APIs for Staff
  static Future<ApiResult<List<dynamic>>> getStaffEcommerceChats({int? branchId}) async {
    try {
      final token = await DatabaseHelper().getToken();
      String url = '$baseUrl/staff/ecommerce-chats';
      if (branchId != null) {
        url += '?branch_id=$branchId';
      }

      final response = await http.get(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return ApiResult.success(json.decode(response.body));
      } else {
        return ApiResult.failure('Failed to load chats');
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  static Future<ApiResult<List<dynamic>>> getStaffEcommerceChatMessages(int chatId) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('$baseUrl/staff/ecommerce-chats/$chatId/messages'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return ApiResult.success(json.decode(response.body));
      } else {
        return ApiResult.failure('Failed to load messages');
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> sendStaffEcommerceMessage(
    int chatId, {
    String? message,
    String? attachmentUrl,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('$baseUrl/staff/ecommerce-chats/$chatId/messages'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'message': message,
          'attachment_url': attachmentUrl,
        }),
      );

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(json.decode(response.body));
      } else {
        return ApiResult.failure('Failed to send message');
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  // Request a password reset OTP via SMS (or email fallback)
  static Future<ApiResult<Map<String, dynamic>>> forgotPassword({
    String? phone,
    String? email,
  }) async {
    try {
      final payload = <String, dynamic>{};
      if (phone != null && phone.trim().isNotEmpty) {
        payload['phone'] = phone.trim();
      }
      if (email != null && email.trim().isNotEmpty) {
        payload['email'] = email.trim();
      }

      final response = await http.post(
        Uri.parse('$baseUrl/forgot-password'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: json.encode(payload),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to send OTP.');
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  // Verify OTP and reset password
  static Future<ApiResult<Map<String, dynamic>>> resetPassword({
    String? phone,
    String? recoveryId,
    String? recoverySecret,
    String? email,
    required String otp,
    required String newPassword,
    int? accountId,
  }) async {
    try {
      final payload = <String, dynamic>{
        'otp': otp,
        'password': newPassword,
      };
      if (phone != null && phone.trim().isNotEmpty) {
        payload['phone'] = phone.trim();
      }
      if (recoveryId != null && recoveryId.isNotEmpty) {
        payload['recovery_id'] = recoveryId;
      }
      if (recoverySecret != null && recoverySecret.isNotEmpty) {
        payload['recovery_secret'] = recoverySecret;
      }
      if (email != null && email.trim().isNotEmpty) {
        payload['email'] = email.trim();
      }
      if (accountId != null) {
        payload['account_id'] = accountId;
      }

      final response = await http.post(
        Uri.parse('$baseUrl/reset-password'),
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: json.encode(payload),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to reset password.');
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  static Future<Map<String, String>> _getHeaders() async {
    final token = await DatabaseHelper().getToken();
    return {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }


  static Future<ApiResult<Map<String, dynamic>>> updateProductSerialIdentifier({
    required int serialId,
    required String newIdentifier,
    String? additionalIdentifiers,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse('${ApiService.baseUrl}/product-serials/$serialId');

      final response = await http.put(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'identifier': newIdentifier.trim(),
          if (additionalIdentifiers != null)
            'additional_identifiers': additionalIdentifiers.trim(),
        }),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['status'] == 'success') {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to update device identifier',
        );
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  // Change password for authenticated user
  static Future<ApiResult<Map<String, dynamic>>> changePassword({
    required String currentPassword,
    required String newPassword,
    required String newPasswordConfirmation,
  }) async {
    try {
      final headers = await _getHeaders();
      final response = await http.post(
        Uri.parse('$baseUrl/change-password'),
        headers: headers,
        body: json.encode({
          'current_password': currentPassword,
          'password': newPassword,
          'password_confirmation': newPasswordConfirmation,
        }),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to change password.');
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }
}
