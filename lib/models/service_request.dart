class ServiceRequest {
  final int? localId;
  final int? id;
  final int? businessId;
  final int? branchId;
  final int? serviceId;
  final int? customerId;
  final String? requestNo;
  final String? requestNumber;
  final DateTime? requestedDate;
  final DateTime? targetDate;
  final String? status;
  final String? priority;
  final double? complexityMultiplier;
  final String? problem;
  final String? problemDescription;
  final String? diagnosis;
  final String? customerNotes;
  final String? internalNotes;
  final String? technicianNotes;
  final int? createdBy;

  // Calculated/Appended/Status Fields from API Response:
  final double? totalMaterialCost;
  final double? totalServiceLaborCost;
  final double? totalActualCost;
  final double? totalSalesAmount;
  final double? totalPaidAmount;
  final double? totalDueAmount;
  final String? paymentStatus;
  
  // Payment completion parameters (for sending to backend / local sync)
  final double? paidAmount;
  final String? paymentMethod;

  // Sync state fields
  final bool isSynced;
  final String? syncAction;

  ServiceRequest({
    this.localId,
    this.id,
    this.businessId,
    this.branchId,
    this.serviceId,
    this.customerId,
    this.requestNo,
    this.requestNumber,
    this.requestedDate,
    this.targetDate,
    this.status,
    this.priority,
    this.complexityMultiplier,
    this.problem,
    this.problemDescription,
    this.diagnosis,
    this.customerNotes,
    this.internalNotes,
    this.technicianNotes,
    this.createdBy,
    this.totalMaterialCost,
    this.totalServiceLaborCost,
    this.totalActualCost,
    this.totalSalesAmount,
    this.totalPaidAmount,
    this.totalDueAmount,
    this.paymentStatus,
    this.paidAmount,
    this.paymentMethod,
    this.isSynced = false,
    this.syncAction,
  });

  Map<String, dynamic> toMap() {
    return {
      'local_id': localId,
      'id': id,
      'business_id': businessId,
      'branch_id': branchId,
      'service_id': serviceId,
      'customer_id': customerId,
      'request_no': requestNo ?? requestNumber,
      'request_number': requestNumber ?? requestNo,
      'requested_date': requestedDate?.toIso8601String(),
      'target_date': targetDate?.toIso8601String(),
      'status': status,
      'priority': priority,
      'complexity_multiplier': complexityMultiplier,
      'problem': problem ?? problemDescription,
      'problem_description': problemDescription ?? problem,
      'diagnosis': diagnosis,
      'customer_notes': customerNotes,
      'internal_notes': internalNotes,
      'technician_notes': technicianNotes,
      'created_by': createdBy,
      'total_material_cost': totalMaterialCost,
      'total_service_labor_cost': totalServiceLaborCost,
      'total_actual_cost': totalActualCost,
      'total_sales_amount': totalSalesAmount,
      'total_paid_amount': totalPaidAmount,
      'total_due_amount': totalDueAmount,
      'payment_status': paymentStatus,
      'paid_amount': paidAmount,
      'payment_method': paymentMethod,
      'is_synced': isSynced ? 1 : 0,
      'sync_action': syncAction,
    };
  }

  factory ServiceRequest.fromMap(Map<String, dynamic> map) {
    return ServiceRequest(
      localId: map['local_id'],
      id: map['id'],
      businessId: map['business_id'],
      branchId: map['branch_id'],
      serviceId: map['service_id'],
      customerId: map['customer_id'],
      requestNo: map['request_no'] ?? map['request_number'],
      requestNumber: map['request_number'] ?? map['request_no'],
      requestedDate: map['requested_date'] != null ? DateTime.tryParse(map['requested_date']) : null,
      targetDate: map['target_date'] != null ? DateTime.tryParse(map['target_date']) : null,
      status: map['status'],
      priority: map['priority'],
      complexityMultiplier: map['complexity_multiplier'] != null ? double.tryParse(map['complexity_multiplier'].toString()) : null,
      problem: map['problem'] ?? map['problem_description'],
      problemDescription: map['problem_description'] ?? map['problem'],
      diagnosis: map['diagnosis'],
      customerNotes: map['customer_notes'],
      internalNotes: map['internal_notes'],
      technicianNotes: map['technician_notes'],
      createdBy: map['created_by'],
      totalMaterialCost: map['total_material_cost'] != null ? double.tryParse(map['total_material_cost'].toString()) : null,
      totalServiceLaborCost: map['total_service_labor_cost'] != null ? double.tryParse(map['total_service_labor_cost'].toString()) : null,
      totalActualCost: map['total_actual_cost'] != null ? double.tryParse(map['total_actual_cost'].toString()) : null,
      totalSalesAmount: map['total_sales_amount'] != null ? double.tryParse(map['total_sales_amount'].toString()) : null,
      totalPaidAmount: map['total_paid_amount'] != null ? double.tryParse(map['total_paid_amount'].toString()) : null,
      totalDueAmount: map['total_due_amount'] != null ? double.tryParse(map['total_due_amount'].toString()) : null,
      paymentStatus: map['payment_status'],
      paidAmount: map['paid_amount'] != null ? double.tryParse(map['paid_amount'].toString()) : null,
      paymentMethod: map['payment_method'],
      isSynced: map['is_synced'] == 1,
      syncAction: map['sync_action'],
    );
  }

  factory ServiceRequest.fromApiResponse(Map<String, dynamic> json) {
    return ServiceRequest(
      id: json['id'],
      businessId: json['business_id'],
      branchId: json['branch_id'],
      serviceId: json['service_id'],
      customerId: json['customer_id'],
      requestNo: json['request_no'] ?? json['request_number'],
      requestNumber: json['request_number'] ?? json['request_no'],
      requestedDate: json['requested_date'] != null ? DateTime.tryParse(json['requested_date']) : null,
      targetDate: json['target_date'] != null ? DateTime.tryParse(json['target_date']) : null,
      status: json['status'],
      priority: json['priority'],
      complexityMultiplier: json['complexity_multiplier'] != null ? double.tryParse(json['complexity_multiplier'].toString()) : null,
      problem: json['problem'] ?? json['problem_description'],
      problemDescription: json['problem_description'] ?? json['problem'],
      diagnosis: json['diagnosis'],
      customerNotes: json['customer_notes'],
      internalNotes: json['internal_notes'],
      technicianNotes: json['technician_notes'],
      createdBy: json['created_by'],
      totalMaterialCost: json['total_material_cost'] != null ? double.tryParse(json['total_material_cost'].toString()) : null,
      totalServiceLaborCost: json['total_service_labor_cost'] != null ? double.tryParse(json['total_service_labor_cost'].toString()) : null,
      totalActualCost: json['total_actual_cost'] != null ? double.tryParse(json['total_actual_cost'].toString()) : null,
      totalSalesAmount: json['total_sales_amount'] != null ? double.tryParse(json['total_sales_amount'].toString()) : null,
      totalPaidAmount: json['total_paid_amount'] != null ? double.tryParse(json['total_paid_amount'].toString()) : null,
      totalDueAmount: json['total_due_amount'] != null ? double.tryParse(json['total_due_amount'].toString()) : null,
      paymentStatus: json['payment_status'],
      paidAmount: json['paid_amount'] != null ? double.tryParse(json['paid_amount'].toString()) : null,
      paymentMethod: json['payment_method'],
      isSynced: true,
      syncAction: null,
    );
  }

  double get price => (totalSalesAmount != null && totalSalesAmount! > 0)
      ? totalSalesAmount!
      : (totalServiceLaborCost ?? 0.0);
}
