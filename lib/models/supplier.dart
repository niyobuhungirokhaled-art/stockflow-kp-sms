class Supplier {
  int? localId;
  int? id;
  int? businessId;
  int? branchId;
  String name;
  String? phone;
  String? email;
  String? address;
  String status;
  bool isSynced;
  String? syncAction;

  Supplier({
    this.localId,
    this.id,
    this.businessId,
    this.branchId,
    required this.name,
    this.phone,
    this.email,
    this.address,
    this.status = 'active',
    this.isSynced = true,
    this.syncAction,
  });

  Map<String, dynamic> toMap() {
    return {
      if (localId != null) 'local_id': localId,
      if (id != null) 'id': id,
      if (businessId != null) 'business_id': businessId,
      if (branchId != null) 'branch_id': branchId,
      'name': name,
      'phone': phone,
      'email': email,
      'address': address,
      'status': status,
      'is_synced': isSynced ? 1 : 0,
      'sync_action': syncAction,
    };
  }

  factory Supplier.fromMap(Map<String, dynamic> map) {
    return Supplier(
      localId: map['local_id'],
      id: map['id'],
      businessId: map['business_id'],
      branchId: map['branch_id'],
      name: map['name'],
      phone: map['phone'],
      email: map['email'],
      address: map['address'],
      status: map['status'] ?? 'active',
      isSynced: map['is_synced'] == 1,
      syncAction: map['sync_action'],
    );
  }
}
