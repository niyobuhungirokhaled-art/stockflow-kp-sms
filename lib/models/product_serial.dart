class ProductSerialItem {
  final int id;
  final int? productId;
  final int? purchaseItemId;
  final String status;
  final int branchId;
  final List<String> identifiers;
  final String primaryIdentifier;
  final String? secondaryIdentifier;
  final String? purchaseNo;
  final String? supplierName;
  final double? buyingPrice;
  final String? saleNo;
  final int? saleId;
  final String? customerName;
  final String? saleDate;
  final String? createdAt;

  ProductSerialItem({
    required this.id,
    this.productId,
    this.purchaseItemId,
    required this.status,
    required this.branchId,
    required this.identifiers,
    required this.primaryIdentifier,
    this.secondaryIdentifier,
    this.purchaseNo,
    this.supplierName,
    this.buyingPrice,
    this.saleNo,
    this.saleId,
    this.customerName,
    this.saleDate,
    this.createdAt,
  });

  bool get isInStock => status.toLowerCase() == 'in_stock';
  bool get isSold => status.toLowerCase() == 'sold';

  factory ProductSerialItem.fromJson(Map<String, dynamic> json) {
    List<String> idents = [];
    if (json['identifiers'] is List) {
      idents = (json['identifiers'] as List).map((e) => e.toString()).toList();
    }

    return ProductSerialItem(
      id:
          json['id'] is int
              ? json['id']
              : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      productId: int.tryParse(json['product_id']?.toString() ?? ''),
      purchaseItemId: int.tryParse(json['purchase_item_id']?.toString() ?? ''),
      status: json['status']?.toString() ?? 'in_stock',
      branchId:
          json['branch_id'] is int
              ? json['branch_id']
              : int.tryParse(json['branch_id']?.toString() ?? '0') ?? 0,
      identifiers: idents,
      primaryIdentifier:
          json['primary_identifier']?.toString() ??
          (idents.isNotEmpty ? idents.first : ''),
      secondaryIdentifier:
          json['secondary_identifier']?.toString() ??
          (idents.length > 1 ? idents[1] : null),
      purchaseNo: json['purchase_no']?.toString(),
      supplierName: json['supplier_name']?.toString(),
      buyingPrice:
          json['buying_price'] != null
              ? double.tryParse(json['buying_price'].toString())
              : null,
      saleNo: json['sale_no']?.toString(),
      saleId:
          json['sale_id'] != null
              ? int.tryParse(json['sale_id'].toString())
              : null,
      customerName: json['customer_name']?.toString(),
      saleDate: json['sale_date']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}
