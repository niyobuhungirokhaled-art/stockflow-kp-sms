import 'dart:async';

import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/models/api_result.dart';
import 'package:stockflow_kp/services/sales_catalog_sync.dart';

void main() {
  test(
    'overlapping refreshes share a request and keep the selected branch',
    () async {
      final response = Completer<ApiResult<List<dynamic>>>();
      var requests = 0;
      var writes = 0;
      final sync = SalesCatalogSync(
        hasPendingStockChanges: () async => false,
        fetch: (branch) {
          expect(branch, 12);
          requests++;
          return response.future;
        },
        apply: (products, branch) async {
          expect(branch, 12);
          expect(products.single['name'], 'New product');
          writes++;
        },
      );
      final first = sync.refresh(branchId: 12);
      final second = sync.refresh(branchId: 12);
      expect(identical(first, second), isTrue);
      response.complete(
        ApiResult.success([
          {'id': 1, 'name': 'New product'},
        ]),
      );
      expect((await first).isSuccess, isTrue);
      expect((await second).isSuccess, isTrue);
      expect(requests, 1);
      expect(writes, 1);
    },
  );

  test(
    'offline failures keep the saved catalog and allow the next refresh',
    () async {
      var requests = 0;
      var writes = 0;
      final sync = SalesCatalogSync(
        hasPendingStockChanges: () async => false,
        fetch:
            (_) async =>
                ++requests == 1
                    ? ApiResult.failure('Offline')
                    : ApiResult.success([
                      {'id': 2},
                    ]),
        apply: (_, _) async {
          writes++;
        },
      );
      expect((await sync.refresh(branchId: 1)).isSuccess, isFalse);
      expect(writes, 0);
      expect((await sync.refresh(branchId: 1)).isSuccess, isTrue);
      expect(writes, 1);
    },
  );

  test(
    'queued offline movements cannot be overwritten with server stock',
    () async {
      final sync = SalesCatalogSync(
        hasPendingStockChanges: () async => true,
        fetch: (_) async {
          fail('Pending stock must be preserved');
        },
        apply: (_, _) async {
          fail('Pending stock must not be overwritten');
        },
      );
      final result = await sync.refresh(branchId: 1);
      expect(result.isSuccess, isFalse);
      expect(result.message, 'pending_stock_changes');
    },
  );

  test(
    'offline sale created during a request also preserves local stock',
    () async {
      var pending = false;
      final sync = SalesCatalogSync(
        hasPendingStockChanges: () async => pending,
        fetch: (_) async {
          pending = true;
          return ApiResult.success([
            {'id': 1, 'stock': 100},
          ]);
        },
        apply: (_, _) async {
          fail('The newly saved offline sale must be preserved');
        },
      );
      expect(
        (await sync.refresh(branchId: 1)).message,
        'pending_stock_changes',
      );
    },
  );

  test('a cache write failure releases the refresh lock', () async {
    var writes = 0;
    final sync = SalesCatalogSync(
      hasPendingStockChanges: () async => false,
      fetch: (_) async => ApiResult.success([]),
      apply: (_, _) async {
        if (++writes == 1) throw StateError('Cache unavailable');
      },
    );
    expect((await sync.refresh(branchId: 1)).isSuccess, isFalse);
    expect((await sync.refresh(branchId: 1)).isSuccess, isTrue);
    expect(writes, 2);
  });
}
