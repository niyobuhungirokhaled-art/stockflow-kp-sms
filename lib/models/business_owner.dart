import 'dart:convert';

class BusinessOwner {
  final int? id;
  final int userId;
  final String name;
  final String email;
  final String role;
  final int businessId;
  final int? branchId;
  final String token;
  final String currency;
  final String businessType;
  final String? vatNumber;
  final String? vrn;
  final List<String> permissions;

  BusinessOwner({
    this.id,
    required this.userId,
    required this.name,
    required this.email,
    required this.role,
    required this.businessId,
    this.branchId,
    required this.token,
    required this.currency,
    required this.businessType,
    this.vatNumber,
    this.vrn,
    this.permissions = const [],
  });

  Map<String, dynamic> toMap() {
    return {
      if (id != null) 'id': id,
      'user_id': userId,
      'name': name,
      'email': email,
      'role': role,
      'business_id': businessId,
      'branch_id': branchId,
      'token': token,
      'currency': currency,
      'business_type': businessType,
      if (vatNumber != null) 'vat_number': vatNumber,
      if (vrn != null) 'vrn': vrn,
      'permissions': jsonEncode(permissions),
    };
  }

  factory BusinessOwner.fromMap(Map<String, dynamic> map) {
    return BusinessOwner(
      id: map['id'],
      userId: map['user_id'] ?? 0,
      name: map['name'] ?? '',
      email: map['email'] ?? '',
      role: (map['role'] ?? '').toString().trim().toLowerCase(),
      businessId: map['business_id'] ?? 0,
      branchId: map['branch_id'],
      token: map['token'] ?? '',
      currency: map['currency'] ?? 'Tsh',
      businessType: map['business_type'] ?? 'both',
      vatNumber: map['vat_number'],
      vrn: map['vrn'],
      permissions: _parsePermissions(map['permissions']),
    );
  }

  factory BusinessOwner.fromApiResponse(Map<String, dynamic> responseData) {
    final user = responseData['user'] ?? {};
    final context = responseData['context'] ?? {};
    final token = responseData['token'] ?? '';
    final business = responseData['business'] ?? {};

    return BusinessOwner(
      userId: user['id'] ?? 0,
      name: user['name'] ?? '',
      email: user['email'] ?? '',
      role: (user['role'] ?? '').toString().trim().toLowerCase(),
      businessId: user['business_id'] ?? 0,
      branchId: user['branch_id'] ?? context['branch_id'],
      token: token,
      currency: business['settings']?['currency'] ?? 'Tsh',
      businessType: business['type'] ?? 'both',
      vatNumber: business['vat_number'],
      vrn: business['vrn'],
      permissions: _parsePermissions(responseData['permissions']),
    );
  }

  bool hasPermission(String permission) {
    if (role == 'business_owner') return true;
    return permissions.contains(permission.trim().toLowerCase());
  }

  static List<String> _parsePermissions(dynamic rawPermissions) {
    if (rawPermissions == null) return [];

    dynamic decoded = rawPermissions;
    if (rawPermissions is String) {
      try {
        decoded = jsonDecode(rawPermissions);
      } catch (_) {
        return [];
      }
    }

    if (decoded is! List) return [];

    return decoded
        .map<String?>((permission) {
          if (permission is String) {
            return permission;
          }
          if (permission is Map) {
            return permission['name']?.toString();
          }
          return null;
        })
        .whereType<String>()
        .map((permission) => permission.trim().toLowerCase())
        .where((permission) => permission.isNotEmpty)
        .toSet()
        .toList();
  }
}
