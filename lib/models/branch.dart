class Branch {
  final int id;
  final int businessId;
  final String name;
  final String? code;
  final String? type;
  final String? phone;
  final String? email;
  final String? address;
  final bool isMain;
  final String? status;
  final bool supportsSerialTracking;

  Branch({
    required this.id,
    required this.businessId,
    required this.name,
    this.code,
    this.type,
    this.phone,
    this.email,
    this.address,
    required this.isMain,
    this.status,
    this.supportsSerialTracking = false,
  });

  Map<String, dynamic> toMap() {
    return {
      'id': id,
      'business_id': businessId,
      'name': name,
      'code': code,
      'type': type,
      'phone': phone,
      'email': email,
      'address': address,
      'is_main': isMain ? 1 : 0,
      'status': status,
      'supports_serial_tracking': supportsSerialTracking ? 1 : 0,
    };
  }

  factory Branch.fromMap(Map<String, dynamic> map) {
    return Branch(
      id: map['id'],
      businessId: map['business_id'],
      name: map['name'],
      code: map['code'],
      type: map['type'],
      phone: map['phone'],
      email: map['email'],
      address: map['address'],
      isMain: map['is_main'] == 1,
      status: map['status'],
      supportsSerialTracking:
          map['supports_serial_tracking'] == 1 ||
          map['supports_serial_tracking'] == true,
    );
  }

  factory Branch.fromApiResponse(Map<String, dynamic> json) {
    return Branch(
      id: json['id'],
      businessId: json['business_id'],
      name: json['name'],
      code: json['code'],
      type: json['type'],
      phone: json['phone'],
      email: json['email'],
      address: json['address'],
      isMain: json['is_main'] == 1 || json['is_main'] == true,
      status: json['status'],
      supportsSerialTracking:
          json['supports_serial_tracking'] == 1 ||
          json['supports_serial_tracking'] == true,
    );
  }

  bool get isElectronics =>
      supportsSerialTracking ||
      (type ?? '').trim().toLowerCase() == 'electronics';
}
