class CountProject {
  CountProject(this.data);
  final Map<String, dynamic> data;
  int get id => (data['id'] as num).toInt();
  String get name => data['name'] as String;
  String get businessName => data['business_name'] as String? ?? '';
  String get branchName => data['branch_name'] as String? ?? '';
  String get status => data['status'] as String? ?? 'active';
  int get entriesCount => (data['entries_count'] as num?)?.toInt() ?? 0;
  String get myRole =>
      (data['my_assignment'] as Map?)?['role'] as String? ?? 'counter';
  bool allows(String permission) {
    final value = (data['my_assignment'] as Map?)?[permission];
    return status == 'active' && (value == true || value == 1);
  }

  List<Map<String, dynamic>> get zones =>
      (data['zones'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
  List<Map<String, dynamic>> get members =>
      (data['members'] as List? ?? [])
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
}

class ClientOption {
  ClientOption(this.data);
  final Map<String, dynamic> data;
  int get id => (data['id'] as num).toInt();
  String get name => data['name'] as String;
  List<Map<String, dynamic>> get branches =>
      (data['branches'] as List)
          .map((e) => Map<String, dynamic>.from(e as Map))
          .toList();
}

class TeamOption {
  TeamOption(this.data);
  final Map<String, dynamic> data;
  int get id => (data['id'] as num).toInt();
  String get name => data['name'] as String;
  String get code => data['employee_code'] as String;
  String get role => data['role'] as String;
  bool get canSupervise => ['admin', 'supervisor'].contains(role);
}

class TempProduct {
  TempProduct(this.data);
  final Map<String, dynamic> data;
  int get id => (data['id'] as num).toInt();
  String get name => data['name'] as String;
  String get unit => data['unit'] as String;
  String get status => data['status'] as String? ?? 'pending';
  String? get barcode => data['barcode'] as String?;
  String? get sku => data['sku'] as String?;
  int get creatorId => (data['created_by'] as num?)?.toInt() ?? 0;
}
