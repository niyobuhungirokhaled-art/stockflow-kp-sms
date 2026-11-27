class Customer {
  final int? localId;
  final int? id; // remote server ID
  final int? businessId;
  final int? branchId;
  final String name;
  final String? phone;
  final String? email;
  final String? address;
  final String status;
  final bool isSynced;
  final String? syncAction;

  Customer({
    this.localId,
    this.id,
    this.businessId,
    this.branchId,
    required this.name,
    this.phone,
    this.email,
    this.address,
    this.status = 'active',
    this.isSynced = false,
    this.syncAction,
  });

  Map<String, dynamic> toMap() {
    return {
      'local_id': localId,
      'id': id,
      'business_id': businessId,
      'branch_id': branchId,
      'name': name,
      'phone': phone,
      'email': email,
      'address': address,
      'status': status,
      'is_synced': isSynced ? 1 : 0,
      'sync_action': syncAction,
    };
  }

  factory Customer.fromMap(Map<String, dynamic> map) {
    return Customer(
      localId: map['local_id'],
      id: map['id'],
      businessId: map['business_id'],
      branchId: map['branch_id'],
      name: map['name'] ?? '',
      phone: map['phone'],
      email: map['email'],
      address: map['address'],
      status: map['status'] ?? 'active',
      isSynced: map['is_synced'] == 1,
      syncAction: map['sync_action'],
    );
  }

  factory Customer.fromApiResponse(Map<String, dynamic> json) {
    return Customer(
      id: json['id'],
      businessId: json['business_id'],
      branchId: json['branch_id'],
      name: json['name'] ?? '',
      phone: json['phone'],
      email: json['email'],
      address: json['address'],
      status: json['status'] ?? 'active',
      isSynced: true,
      syncAction: null,
    );
  }
}
