import '../models/api_result.dart';
import 'database_helper.dart';
import 'product_api_service.dart';

/// Refreshes the POS cache without overwriting queued offline stock movements.
class SalesCatalogSync {
  SalesCatalogSync({
    Future<ApiResult<List<dynamic>>> Function(int? branchId)? fetch,
    Future<void> Function(List<dynamic> products, int? branchId)? apply,
    Future<bool> Function()? hasPendingStockChanges,
  }) : _fetch = fetch ?? _fetchProducts,
       _apply = apply ?? _applyProducts,
       _hasPendingStockChanges = hasPendingStockChanges ?? _hasPendingChanges;

  final Future<ApiResult<List<dynamic>>> Function(int?) _fetch;
  final Future<void> Function(List<dynamic>, int?) _apply;
  final Future<bool> Function() _hasPendingStockChanges;
  final Map<int?, Future<ApiResult<void>>> _pending = {};

  Future<ApiResult<void>> refresh({int? branchId}) {
    return _pending[branchId] ??= _refresh(branchId).whenComplete(() {
      _pending.remove(branchId);
    });
  }

  Future<ApiResult<void>> _refresh(int? branchId) async {
    try {
      if (await _hasPendingStockChanges()) {
        return ApiResult.failure('pending_stock_changes');
      }
      final result = await _fetch(branchId);
      if (!result.isSuccess || result.data == null) {
        return ApiResult.failure(result.message);
      }
      // A sale may have been saved offline while the request was in flight.
      if (await _hasPendingStockChanges()) {
        return ApiResult.failure('pending_stock_changes');
      }
      await _apply(result.data!, branchId);
      return ApiResult.success(null);
    } catch (error) {
      return ApiResult.failure('catalog_refresh_failed');
    }
  }

  static Future<ApiResult<List<dynamic>>> _fetchProducts(int? branchId) =>
      ProductApiService.fetchProductsFromBackend(branchId: branchId);

  static Future<void> _applyProducts(List<dynamic> products, int? branchId) =>
      DatabaseHelper().syncProductsFromBackend(
        products,
        branchId: branchId,
        purgeMissing: false,
      );

  static Future<bool> _hasPendingChanges() async {
    final db = await DatabaseHelper().database;
    for (final table in ['products', 'purchases', 'sales']) {
      final where = table == 'sales'
          ? "is_synced = 0 AND (sync_action IS NULL OR sync_action != 'conflict')"
          : 'is_synced = 0';
      if ((await db.query(
        table,
        columns: ['local_id'],
        where: where,
        limit: 1,
      )).isNotEmpty) {
        return true;
      }
    }
    return false;
  }
}
