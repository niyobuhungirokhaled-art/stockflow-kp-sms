import '../utils/pending_purchase.dart';
import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import '../models/api_result.dart';
import '../models/customer.dart';
import '../models/product_serial.dart';
import 'database_helper.dart';
import 'apiservice.dart';
import 'package:printing/printing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';

class ProductApiService {
  static Future<ApiResult<dynamic>> saveProductToBackend({
    required Map<String, dynamic> productData,
    int? productId,
    File? mainImage,
    List<File>? additionalImages,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();

      final uri =
          productId != null
              ? Uri.parse('${ApiService.baseUrl}/products/$productId')
              : Uri.parse('${ApiService.baseUrl}/products');

      final request = http.MultipartRequest(
        productId != null
            ? 'POST'
            : 'POST', // Use POST with _method=PUT for update
        uri,
      );

      request.headers.addAll({
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      });

      if (productId != null) {
        request.fields['_method'] = 'PUT';
      }

      // Add text fields
      productData.forEach((key, value) {
        if (value != null) {
          if (value is bool) {
            request.fields[key] = value ? '1' : '0';
          } else {
            request.fields[key] = value.toString();
          }
        }
      });

      // Add main image
      if (mainImage != null && await mainImage.exists()) {
        request.files.add(
          await http.MultipartFile.fromPath('image', mainImage.path),
        );
      }

      // Add additional images
      if (additionalImages != null && additionalImages.isNotEmpty) {
        for (var i = 0; i < additionalImages.length; i++) {
          if (await additionalImages[i].exists()) {
            request.files.add(
              await http.MultipartFile.fromPath(
                'images[$i]',
                additionalImages[i].path,
              ),
            );
          }
        }
      }

      final streamedResponse = await request.send();
      final response = await http.Response.fromStream(streamedResponse);
      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(
          data,
          message: data['message'] ?? 'Product saved successfully to backend',
        );
      } else {
        return ApiResult.failure(
          _serialError(Map<String, dynamic>.from(data)),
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

  static Future<ApiResult<void>> deleteProductFromBackend(dynamic id) async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null) return ApiResult.failure('Not authenticated');

      final parsedId = int.tryParse(id.toString());
      if (parsedId == null) return ApiResult.failure('Invalid product ID');

      final url = '${ApiService.baseUrl}/products/$parsedId';

      final response = await http.delete(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200 ||
          response.statusCode == 204 ||
          response.statusCode == 404) {
        return ApiResult.success(null);
      } else {
        try {
          final data = json.decode(response.body);
          return ApiResult.failure(
            data['message'] ?? 'Failed to delete product',
          );
        } catch (_) {
          return ApiResult.failure('Failed to delete product');
        }
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<List<dynamic>>> fetchProductsFromBackend({
    int? branchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null) return ApiResult.failure('Not authenticated');

      List<dynamic> allProducts = [];
      int currentPage = 1;
      int lastPage = 1;

      do {
        final queryParams = {
          'status': 'active',
          'per_page': '100',
          'page': currentPage.toString(),
          if (branchId != null) 'branch_id': branchId.toString(),
        };

        final response = await http.get(
          Uri.parse(
            '${ApiService.baseUrl}/products',
          ).replace(queryParameters: queryParams),
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
          },
        ).timeout(const Duration(seconds: 15));

        if (response.statusCode != 200) {
          final data = json.decode(response.body);
          return ApiResult.failure(
            data['message'] ?? 'Failed to fetch products',
          );
        }

        final data = json.decode(response.body);
        List<dynamic> pageProducts = [];

        if (data is Map<String, dynamic>) {
          if (data['data'] is List) {
            pageProducts = data['data'] as List<dynamic>;
          } else if (data['products'] is List) {
            pageProducts = data['products'] as List<dynamic>;
          } else {
            return ApiResult.failure('Invalid product catalog response');
          }

          if (data['last_page'] != null) {
            lastPage =
                int.tryParse(data['last_page'].toString()) ?? currentPage;
          } else if (data['meta'] is Map && data['meta']['last_page'] != null) {
            lastPage =
                int.tryParse(data['meta']['last_page'].toString()) ??
                currentPage;
          } else {
            lastPage = currentPage;
          }
        } else if (data is List) {
          pageProducts = data;
          lastPage = currentPage;
        } else {
          return ApiResult.failure('Invalid product catalog response');
        }

        if (pageProducts.isEmpty) {
          if (currentPage > 1 || lastPage > 1) return ApiResult.failure('Incomplete product catalog');
          break;
        }

        allProducts.addAll(pageProducts);
        currentPage++;
      } while (currentPage <= lastPage);

      return ApiResult.success(allProducts);
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch a single product with full description & storefront details from backend
  static Future<ApiResult<Map<String, dynamic>>> fetchSingleProductFromBackend(
    int productId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/products/$productId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200 && data['data'] != null) {
        return ApiResult.success(data['data'] as Map<String, dynamic>);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch product details',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<dynamic>> toggleOnlineStatus(
    int productId,
    bool isOnlineVisible,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse(
        '${ApiService.baseUrl}/products/$productId/toggle-online',
      );

      final response = await http.post(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({'is_online_visible': isOnlineVisible ? '1' : '0'}),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(
          data,
          message: data['message'] ?? 'Online status updated successfully',
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to update online status',
        );
      }
    } catch (e) {
      return ApiResult.failure('Network error occurred: $e');
    }
  }

  static Future<ApiResult<dynamic>> saveProductDescription({
    required int productId,
    required String title,
    String? shortDescription,
    String? fullDescription,
    String? seoKeywords,
    bool isOnlineVisible = false,
    List<Map<String, String>>? specifications,
    List<String>? tags,
    List<File>? newImages,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse('${ApiService.baseUrl}/products/$productId');

      if (newImages != null && newImages.isNotEmpty) {
        final request = http.MultipartRequest('POST', uri);
        request.headers['Authorization'] = 'Bearer $token';
        request.headers['Accept'] = 'application/json';

        request.fields['_method'] = 'PUT';
        request.fields['title'] = title;
        request.fields['short_description'] = shortDescription ?? '';
        request.fields['full_description'] = fullDescription ?? '';
        request.fields['seo_keywords'] = seoKeywords ?? '';
        request.fields['is_online_visible'] = isOnlineVisible ? '1' : '0';

        if (specifications != null) {
          request.fields['specifications'] = json.encode(specifications);
        }
        if (tags != null) {
          request.fields['tags'] = json.encode(tags);
        }

        for (var i = 0; i < newImages.length; i++) {
          if (await newImages[i].exists()) {
            request.files.add(
              await http.MultipartFile.fromPath(
                'images[$i]',
                newImages[i].path,
              ),
            );
          }
        }

        final streamedResponse = await request.send();
        final response = await http.Response.fromStream(streamedResponse);
        final data = json.decode(response.body);

        if (response.statusCode == 200 || response.statusCode == 201) {
          return ApiResult.success(
            data,
            message:
                data['message'] ?? 'Online storefront info saved successfully',
          );
        } else {
          return ApiResult.failure(
            data['message'] ?? 'Failed to save storefront info',
          );
        }
      } else {
        final Map<String, dynamic> bodyData = {
          '_method': 'PUT',
          'title': title,
          'short_description': shortDescription ?? '',
          'full_description': fullDescription ?? '',
          'seo_keywords': seoKeywords ?? '',
          'is_online_visible': isOnlineVisible ? '1' : '0',
        };

        if (specifications != null) {
          bodyData['specifications'] = specifications;
        }
        if (tags != null) {
          bodyData['tags'] = tags;
        }

        final response = await http.post(
          uri,
          headers: {
            'Authorization': 'Bearer $token',
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
          body: json.encode(bodyData),
        );

        final data = json.decode(response.body);

        if (response.statusCode == 200 || response.statusCode == 201) {
          return ApiResult.success(
            data,
            message:
                data['message'] ?? 'Online storefront info saved successfully',
          );
        } else {
          return ApiResult.failure(
            data['message'] ?? 'Failed to save storefront info',
          );
        }
      }
    } catch (e) {
      return ApiResult.failure('Network error occurred: $e');
    }
  }

  static Future<ApiResult<dynamic>> updateProductBarcode({
    int? productId,
    required String barcode,
    String? productName,
    String? sku,
    int? branchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri =
          productId != null && productId > 0
              ? Uri.parse('${ApiService.baseUrl}/products/$productId/barcode')
              : Uri.parse('${ApiService.baseUrl}/products/update-barcode');

      final response = await http.post(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'barcode': barcode.trim(),
          if (productId != null && productId > 0) 'product_id': productId,
          if (branchId != null) 'branch_id': branchId,
          if (sku != null && sku.isNotEmpty && sku != 'N/A') 'sku': sku,
          if (productName != null && productName.isNotEmpty)
            'name': productName,
        }),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(
          data,
          message: data['message'] ?? 'Barcode updated successfully',
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to update barcode on server',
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

  static Future<Map<String, dynamic>> productUnitPayload(
    Map<String, dynamic> item,
  ) async {
    final db = await DatabaseHelper().database;
    Future<int?> remoteUnit(dynamic localId) async {
      if (localId == null) return null;
      var rows = await db.query(
        'units',
        where: 'local_id = ?',
        whereArgs: [localId],
      );
      if (rows.isEmpty) {
        rows = await db.query('units', where: 'id = ?', whereArgs: [localId]);
      }
      if (rows.isEmpty) return null;
      final unit = rows.first;
      final existing = int.tryParse(unit['id']?.toString() ?? '');
      if (existing != null) return existing;
      final result = await saveUnitToBackend(
        name: unit['name'].toString(),
        shortName: unit['short_name']?.toString() ?? unit['name'].toString(),
      );
      final remoteId = int.tryParse(
        result.data?['data']?['id']?.toString() ?? '',
      );
      if (!result.isSuccess || remoteId == null) {
        return null;
      }
      await db.update(
        'units',
        {'id': remoteId, 'is_synced': 1, 'sync_action': null},
        where: 'local_id = ?',
        whereArgs: [localId],
      );
      return remoteId;
    }

    final resolvedUnitId = await remoteUnit(item['unit_id']);
    final resolvedPurchaseUnitId = await remoteUnit(item['purchase_unit_id']);

    return {
      'track_serials':
          item['track_serials'] == true || item['track_serials'] == 1,
      if (item['opening_serial_entries'] != null)
        'serial_entries': item['opening_serial_entries'],
      if (resolvedUnitId != null) 'unit_id': resolvedUnitId,
      if (resolvedPurchaseUnitId != null)
        'purchase_unit_id': resolvedPurchaseUnitId,
      'purchase_unit_factor': item['purchase_unit_factor'] ?? 1,
      if (item['purchase_unit_sell_price'] != null)
        'purchase_unit_sell_price': item['purchase_unit_sell_price'],
      'allows_decimal':
          item['allows_decimal'] == 1 || item['allows_decimal'] == true,
    };
  }

  // Upload products that were saved locally while offline or not synced
  static Future<void> uploadUnsyncedProducts() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedProducts();
      if (unsynced.isEmpty) return;

      for (var item in unsynced) {
        final localId = item['local_id'] as int;
        final backendId = item['id'] as int?;

        // Prepare product data for API
        final productData = {
          ...await productUnitPayload(item),
          'branch_id': item['branch_id'],
          'name': item['name']?.toString() ?? '',
          'sell_price': item['sell_price'] ?? 0.0,
          'buy_price': item['buy_price'] ?? 0.0,
          'sku': item['sku']?.toString() ?? '',
          'barcode': item['barcode']?.toString() ?? '',
          'stock_alert_level': item['stock_alert_level'] ?? 10.0,
          'initial_stock': item['stock'] ?? 0.0,
          'description': item['description']?.toString() ?? '',
          'is_service': item['is_service'] == 1,
          'status': 'active',
        };

        // Main Image (if path exists locally)
        File? mainImage;
        final localImagePath = item['image']?.toString();
        if (localImagePath != null && localImagePath.isNotEmpty) {
          final file = File(localImagePath);
          if (await file.exists()) {
            mainImage = file;
          }
        }

        final result = await saveProductToBackend(
          productData: productData,
          productId: backendId,
          mainImage: mainImage,
        );

        if (result.isSuccess) {
          int? remoteId;
          String? remoteImagePath;
          if (result.data != null && result.data['data'] != null) {
            final backendData = result.data['data'];
            remoteId =
                backendData['id'] is int
                    ? backendData['id']
                    : int.tryParse(backendData['id']?.toString() ?? '');
            remoteImagePath = backendData['image']?.toString();
          }

          if (remoteId != null) {
            await DatabaseHelper().markProductAsSynced(
              localId,
              remoteId,
              imagePath: remoteImagePath,
            );
          }
        }
      }
    } catch (e) {
      // Fail silently
    }
  }

  // Fetch product categories from Laravel API
  static Future<ApiResult<List<dynamic>>> fetchCategoriesFromBackend() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/categories'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final List<dynamic> categories = data['data'] ?? [];
        return ApiResult.success(categories);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch categories',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch service categories from Laravel API
  static Future<ApiResult<List<dynamic>>>
  fetchServiceCategoriesFromBackend() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/service-categories'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final List<dynamic> categories = data['data'] ?? [];
        return ApiResult.success(categories);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch service categories',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Save a category (product category or service category) to the backend
  static Future<ApiResult<Map<String, dynamic>>> saveCategoryToBackend({
    required String name,
    required bool isService,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final endpoint = isService ? 'service-categories' : 'categories';
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/$endpoint'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'name': name,
          'status': isService ? true : 'active',
        }),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to save category');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch all units from backend
  static Future<ApiResult<List<dynamic>>> fetchUnitsFromBackend() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/units'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final List<dynamic> units = data['data'] ?? [];
        return ApiResult.success(units);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to fetch units');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Save a unit to backend
  static Future<ApiResult<Map<String, dynamic>>> saveUnitToBackend({
    required String name,
    required String shortName,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/units'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({'name': name, 'short_name': shortName}),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to save unit');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Delete a category from backend
  static Future<ApiResult<void>> deleteCategoryFromBackend(
    int id,
    bool isService,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final endpoint = isService ? 'service-categories' : 'categories';
      final response = await http.delete(
        Uri.parse('${ApiService.baseUrl}/$endpoint/$id'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200 || response.statusCode == 204) {
        return ApiResult.success(null);
      } else {
        final data = json.decode(response.body);
        return ApiResult.failure(
          data['message'] ?? 'Failed to delete category',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Update category on backend
  static Future<ApiResult<void>> updateCategoryInBackend({
    required int id,
    required String name,
    required bool isService,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final endpoint = isService ? 'service-categories' : 'categories';
      final response = await http.put(
        Uri.parse('${ApiService.baseUrl}/$endpoint/$id'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'name': name,
          'status': isService ? true : 'active',
        }),
      );

      if (response.statusCode == 200) {
        return ApiResult.success(null);
      } else {
        final data = json.decode(response.body);
        return ApiResult.failure(
          data['message'] ?? 'Failed to update category',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Delete a unit from backend
  static Future<ApiResult<void>> deleteUnitFromBackend(int id) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.delete(
        Uri.parse('${ApiService.baseUrl}/units/$id'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200 || response.statusCode == 204) {
        return ApiResult.success(null);
      } else {
        final data = json.decode(response.body);
        return ApiResult.failure(data['message'] ?? 'Failed to delete unit');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Update a unit on backend
  static Future<ApiResult<void>> updateUnitInBackend({
    required int id,
    required String name,
    required String shortName,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.put(
        Uri.parse('${ApiService.baseUrl}/units/$id'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({'name': name, 'short_name': shortName}),
      );

      if (response.statusCode == 200) {
        return ApiResult.success(null);
      } else {
        final data = json.decode(response.body);
        return ApiResult.failure(data['message'] ?? 'Failed to update unit');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch stock movements / history for a product from the backend
  static Future<ApiResult<Map<String, dynamic>>> fetchProductStockMovements(
    int productId, {
    int? branchId,
    String? startDate,
    String? endDate,
    String? type,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final Map<String, String> queryParams = {};
      if (branchId != null) {
        queryParams['branch_id'] = branchId.toString();
      }
      if (startDate != null && startDate.isNotEmpty) {
        queryParams['start_date'] = startDate;
      }
      if (endDate != null && endDate.isNotEmpty) {
        queryParams['end_date'] = endDate;
      }
      if (type != null && type.isNotEmpty) {
        queryParams['type'] = type;
      }

      final Uri uri = Uri.parse(
        '${ApiService.baseUrl}/products/$productId/stock-movements',
      ).replace(queryParameters: queryParams.isNotEmpty ? queryParams : null);

      final response = await http.get(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data['data']);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch stock movements',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Adjust stock for a product
  static Future<ApiResult<Map<String, dynamic>>> adjustProductStock({
    required int productId,
    required int branchId,
    required String type,
    required double quantity,
    String? note,
    String? serialEntries,
    double? buyPrice,
    int? purchaseId,
    int? purchaseItemId,
    int? batchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http
          .post(
            Uri.parse('${ApiService.baseUrl}/products/$productId/adjust-stock'),
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: json.encode({
              'branch_id': branchId,
              'type': type,
              'quantity': quantity,
              'note': note,
              if (serialEntries != null) 'serial_entries': serialEntries,
              if (buyPrice != null) 'buy_price': buyPrice,
              if (purchaseId != null) 'purchase_id': purchaseId,
              if (purchaseId != null) 'batch_purchase_id': purchaseId,
              if (purchaseItemId != null) 'purchase_item_id': purchaseItemId,
              if (purchaseItemId != null) 'purchase_detail_id': purchaseItemId,
              if (batchId != null) 'batch_id': batchId,
            }),
          )
          .timeout(const Duration(seconds: 30));

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(_serialError(Map<String, dynamic>.from(data)));
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch all customers from backend
  static Future<ApiResult<List<dynamic>>> fetchCustomersFromBackend() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/customers'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final List<dynamic> customers = data['data'] ?? [];
        return ApiResult.success(customers);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch customers',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Save/Update customer to backend
  static Future<ApiResult<Map<String, dynamic>>> saveCustomerToBackend({
    required Map<String, dynamic> customerData,
    int? customerId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final url =
          customerId != null
              ? '${ApiService.baseUrl}/customers/$customerId'
              : '${ApiService.baseUrl}/customers';

      final response = await http.post(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          ...customerData,
          if (customerId != null) '_method': 'PUT',
        }),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to save customer');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Sync unsynced customers
  static Future<void> uploadUnsyncedCustomers() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedCustomers();
      if (unsynced.isEmpty) return;

      for (Customer customer in unsynced) {
        final localId = customer.localId;
        if (localId == null) continue;
        final backendId = customer.id;

        final customerData = {
          'name': customer.name,
          'phone': customer.phone,
          'email': customer.email,
          'address': customer.address,
          'status': customer.status,
          if (customer.branchId != null) 'branch_id': customer.branchId,
        };

        final result = await saveCustomerToBackend(
          customerData: customerData,
          customerId: backendId,
        );

        if (result.isSuccess && result.data != null) {
          final resData = result.data as Map<String, dynamic>;
          int? remoteId;
          if (resData['data'] != null) {
            final backendData = resData['data'];
            remoteId =
                backendData['id'] is int
                    ? backendData['id']
                    : int.tryParse(backendData['id']?.toString() ?? '');
          }

          if (remoteId != null) {
            await DatabaseHelper().markCustomerAsSynced(localId, remoteId);
          }
        }
      }
    } catch (e) {
      // Fail silently
    }
  }

  // Save new sale to backend
  static Future<ApiResult<Map<String, dynamic>>> saveSaleToBackend({
    required Map<String, dynamic> saleData,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final url = '${ApiService.baseUrl}/sales';

      final response = await http.post(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode(saleData),
      ).timeout(const Duration(seconds: 6));

      Map<String, dynamic> data;
      try {
        final decoded = json.decode(response.body);
        data = decoded is Map<String, dynamic> ? decoded : {};
      } catch (_) {
        data = {};
      }

      if (response.statusCode == 200 || response.statusCode == 201) {
        if (data.isEmpty) return ApiResult.failure('Invalid sale response', errorDetails: 'http_${response.statusCode}');
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          [data['message'] ?? 'Failed to save sale', if (data['errors'] != null) data['errors'].toString()].join(' — '),
          errorDetails: 'http_${response.statusCode}',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // One worker per process; durable request IDs protect retries across restarts.
  static Future<void>? _saleSyncInFlight;

  static Future<void> uploadUnsyncedSales() {
    final existing = _saleSyncInFlight;
    if (existing != null) return existing;
    final sync = _uploadUnsyncedSales();
    _saleSyncInFlight = sync;
    return sync.whenComplete(() {
      if (identical(_saleSyncInFlight, sync)) _saleSyncInFlight = null;
    });
  }

  // Upload unsynced sales stored locally offline
  static Future<void> _uploadUnsyncedSales() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedSales();
      if (unsynced.isEmpty) return;

      for (var sale in unsynced) {
        final localId = sale['local_id'] as int? ?? sale['id'] as int?;
        if (localId == null) continue;
        try {
        final saleStatus = sale['sale_status']?.toString() ?? 'completed';
        final isProforma =
            saleStatus == 'proforma' ||
            sale['payment_status']?.toString() == 'proforma';
        final totalAmount =
            double.tryParse(sale['total']?.toString() ?? '') ?? 0.0;

        final rawItems = sale['items'] as List<dynamic>? ?? [];
        final apiItems = await Future.wait(
          rawItems.map((item) async {
            final isService =
                item['is_service'] == 1 || item['is_service'] == true;
            final unitPayload =
                !isService && item['sale_unit_local_id'] != null
                    ? await productUnitPayload({
                      'unit_id': item['sale_unit_local_id'],
                    })
                    : <String, dynamic>{};
            dynamic productId = item['product_id'];
            if (!isService && item['product_local_id'] != null) {
              final rows = await (await DatabaseHelper().database).query(
                'products',
                where: 'local_id = ?',
                whereArgs: [item['product_local_id']],
              );
              if (rows.isNotEmpty) productId = rows.first['id'] ?? productId;
            }
            return {
              if (isService)
                'service_id': item['service_id'] ?? item['product_id']
              else
                'product_id': productId,
              'quantity': item['input_quantity'] ?? item['quantity'],
              'price': item['input_price'] ?? item['price'],
              if (!isService &&
                  (unitPayload['unit_id'] ?? item['unit_id']) != null)
                'unit_id': unitPayload['unit_id'] ?? item['unit_id'],
              if (item['serial_numbers'] != null)
                'serial_numbers': item['serial_numbers'] is List
                    ? (item['serial_numbers'] as List).join('\n')
                    : item['serial_numbers'].toString(),
            };
          }),
        );

        final saleData = {
          'branch_id': sale['branch_id'],
          if (sale['customer_id'] != null) 'customer_id': sale['customer_id'],
          'sale_no': isProforma ? sale['sale_no'] : null,
          'sale_date': sale['sale_date'],
          'discount': sale['discount'] ?? 0.0,
          'tax': sale['tax'] ?? 0.0,
          'additional_charges': sale['additional_charges'] ?? 0.0,
          'round_off': sale['round_off'] ?? 0.0,
          'total_amount': totalAmount,
          'grand_total': totalAmount,
          'paid_amount': isProforma ? 0.0 : (sale['paid_amount'] ?? 0.0),
          'payment_method':
              isProforma ? 'proforma' : (sale['payment_method'] ?? 'cash'),
          'sale_status': saleStatus,
          'payment_status':
              isProforma ? 'proforma' : (sale['payment_status'] ?? 'paid'),
          'is_proforma': isProforma,
          'note': sale['note'] ?? 'Offline sale synced via mobile client',
          'items': apiItems,
        };

        final replay = await DatabaseHelper().prepareSaleSyncPayload(
          localId,
          saleData,
        );
        final result = await saveSaleToBackend(saleData: replay);
        if (result.isSuccess && result.data != null) {
          final remoteData = result.data!['data'];
          final remoteId = remoteData?['id'] as int?;
          final remoteSaleNo = remoteData?['sale_no']?.toString() ?? '';
          if (remoteId != null) {
            await DatabaseHelper().markSaleAsSynced(
              localId,
              remoteId,
              remoteSaleNo,
              remoteSale: Map<String, dynamic>.from(remoteData as Map),
            );
          }
        } else {
          final code = result.errorDetails ?? '';
          final review = code == 'http_422' || code == 'http_401' || code == 'http_403';
          await DatabaseHelper().recordSaleSyncFailure(localId, review: review,
              error: '${result.message ?? 'Sync failed'} ($code)');
          if (code == 'http_401' || code == 'http_403') break;
        }
        } catch (e) {
          await DatabaseHelper().recordSaleSyncFailure(localId, review: false, error: e.toString());
        }
      }
    } catch (e) {
      debugPrint('Error uploading unsynced sales: $e');
    }
  }

  // Fetch sales from backend
  static Future<ApiResult<Map<String, dynamic>>> fetchSalesFromBackend({
    int? branchId,
    String? dateRange,
    String? startDate,
    String? endDate,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String url = '${ApiService.baseUrl}/sales';
      List<String> queryParams = [];

      queryParams.add('per_page=500');
      queryParams.add('limit=500');
      if (branchId != null) {
        queryParams.add('branch_id=$branchId');
      }
      if (dateRange != null) {
        queryParams.add('date_range=$dateRange');
      }
      if (startDate != null && endDate != null) {
        queryParams.add('start_date=$startDate');
        queryParams.add('end_date=$endDate');
        queryParams.add('from_date=$startDate');
        queryParams.add('to_date=$endDate');
      }

      if (queryParams.isNotEmpty) {
        url += '?${queryParams.join('&')}';
      }

      final response = await http.get(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to fetch sales');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Record a payment for a sale
  static Future<ApiResult<Map<String, dynamic>>> addPaymentToSale({
    required int saleId,
    required double amount,
    required String method,
    String? note,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/sales/$saleId/payments'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'amount': amount,
          'method': method,
          'paid_at': DateTime.now().toIso8601String(),
          'note': note ?? '',
        }),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to record payment');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Record a payment for a purchase (Strictly Online Only)
  static Future<ApiResult<Map<String, dynamic>>> addPaymentToPurchase({
    required int purchaseId,
    required double amount,
    required String method,
    int? creditAccountId,
    String? paidAt,
    String? reference,
    String? note,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null || token.isEmpty) {
        return ApiResult.failure(
          'Authentication required. Please log in with an active internet connection.',
        );
      }

      final response = await http
          .post(
            Uri.parse('${ApiService.baseUrl}/purchases/$purchaseId/payments'),
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: json.encode({
              'amount': amount,
              'method': method,
              if (creditAccountId != null && creditAccountId > 0)
                'credit_account_id': creditAccountId,
              'paid_at':
                  paidAt ?? DateTime.now().toIso8601String().split('T')[0],
              if (reference != null && reference.isNotEmpty)
                'reference': reference,
              'note': note ?? '',
            }),
          )
          .timeout(const Duration(seconds: 25));

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        if (response.statusCode == 403) {
          await ApiService.refreshCurrentUserPermissions();
        }
        String errorMessage =
            data['message']?.toString() ?? 'Failed to record purchase payment';
        if (data['errors'] is Map) {
          final errors = data['errors'] as Map;
          for (final entry in errors.entries) {
            final value = entry.value;
            if (value is List && value.isNotEmpty) {
              errorMessage = value.first.toString();
              break;
            }
          }
        }
        return ApiResult.failure(errorMessage);
      }
    } catch (e) {
      return ApiResult.failure(
        'Supplier payment requires an active internet connection (Online only). Please check your connection and try again.',
        errorDetails: 'network:$e',
      );
    }
  }

  // Fetch sale details
  static Future<ApiResult<Map<String, dynamic>>> fetchSaleDetails(
    int saleId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/sales/$saleId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch sale details',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> returnSaleItems({
    required int saleId,
    required Map<String, double> items,
    required String refundMethod,
    required String reason,
    String? note,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http
          .post(
            Uri.parse('${ApiService.baseUrl}/sales/$saleId/returns'),
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: json.encode({
              'items': items,
              'refund_method': refundMethod,
              'reason': reason,
              'note': note,
            }),
          )
          .timeout(const Duration(seconds: 30));
      final data = json.decode(response.body) as Map<String, dynamic>;
      if (response.statusCode == 201) {
        unawaited(_syncProductsSilently());
        return ApiResult.success(data);
      }
      final errors = data['errors'];
      final messages =
          errors is Map
              ? errors.values
                  .expand((value) => value is List ? value : [value])
                  .join('\n')
              : null;
      return ApiResult.failure(
        messages ?? data['message'] ?? 'Failed to return items.',
      );
    } catch (e) {
      return ApiResult.failure(
        'Could not confirm the return. Check the sale online before trying again.',
        errorDetails: e.toString(),
      );
    }
  }

  // Delete sale
  static Future<ApiResult<Map<String, dynamic>>> deleteSale(int saleId) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.delete(
        Uri.parse('${ApiService.baseUrl}/sales/$saleId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to delete sale');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Update sale (e.g. convert proforma to sale)
  static Future<ApiResult<Map<String, dynamic>>> updateSale(
    int saleId,
    Map<String, dynamic> updateData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.put(
        Uri.parse('${ApiService.baseUrl}/sales/$saleId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode(updateData),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to update sale');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchExpenses({
    int? branchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String urlStr = '${ApiService.baseUrl}/expenses';
      if (branchId != null) {
        urlStr += '?branch_id=$branchId';
      }
      final response = await http.get(
        Uri.parse(urlStr),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to fetch expenses');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Create expense
  static Future<ApiResult<Map<String, dynamic>>> createExpense(
    Map<String, dynamic> expenseData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/expenses'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode(expenseData),
      );

      final data = json.decode(response.body);

      if (response.statusCode == 201 || response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to create expense');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Delete expense
  static Future<ApiResult<Map<String, dynamic>>> deleteExpense(
    int expenseId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.delete(
        Uri.parse('${ApiService.baseUrl}/expenses/$expenseId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to delete expense');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch profit report
  static Future<ApiResult<Map<String, dynamic>>> fetchProfitReport({
    String? dateRange,
    int? branchId,
    String? fromDate,
    String? toDate,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String urlStr = '${ApiService.baseUrl}/reports/profit';
      final List<String> params = [];
      if (dateRange != null) params.add('date_range=$dateRange');
      if (branchId != null) params.add('branch_id=$branchId');
      if (fromDate != null) params.add('from_date=$fromDate');
      if (toDate != null) params.add('to_date=$toDate');

      if (params.isNotEmpty) {
        urlStr += '?${params.join('&')}';
      }

      final response = await http.get(
        Uri.parse(urlStr),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch profit report',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch report summary (KPIs for reports hub)
  static Future<ApiResult<Map<String, dynamic>>> fetchReportSummary({
    int? branchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String urlStr = '${ApiService.baseUrl}/reports/summary';
      if (branchId != null) {
        urlStr += '?branch_id=$branchId';
      }

      final response = await http.get(
        Uri.parse(urlStr),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final Map<String, dynamic> resultData =
            data is Map<String, dynamic>
                ? (data['data'] != null && data['data'] is Map<String, dynamic>
                    ? data['data']
                    : data)
                : {};
        return ApiResult.success(resultData);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch report summary',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch consolidated multi-branch report
  static Future<ApiResult<Map<String, dynamic>>> fetchConsolidatedReport({
    String? dateRange,
    String? startDate,
    String? endDate,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String urlStr = '${ApiService.baseUrl}/reports/consolidated';
      List<String> queryParams = [];
      if (dateRange != null && dateRange.isNotEmpty) {
        queryParams.add('date_range=$dateRange');
      }
      if (startDate != null && startDate.isNotEmpty) {
        queryParams.add('start_date=$startDate');
      }
      if (endDate != null && endDate.isNotEmpty) {
        queryParams.add('end_date=$endDate');
      }
      if (queryParams.isNotEmpty) {
        urlStr += '?${queryParams.join('&')}';
      }

      final response = await http.get(
        Uri.parse(urlStr),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch consolidated report',
          errorDetails:
              data['has_multiple_branches'] == false ? 'single_branch' : null,
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<void> downloadConsolidatedPdf(
    BuildContext context, {
    String? dateRange,
    String? startDate,
    String? endDate,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null) {
        throw 'Unauthenticated';
      }

      String url =
          '${ApiService.baseUrl}/reports/consolidated/export-pdf?token=$token';

      if (dateRange != null && dateRange.isNotEmpty) {
        url += '&date_range=$dateRange';
      }
      if (startDate != null &&
          startDate.isNotEmpty &&
          endDate != null &&
          endDate.isNotEmpty) {
        url += '&start_date=$startDate&end_date=$endDate';
      }

      final response = await http.get(
        Uri.parse(url),
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        await Printing.layoutPdf(
          onLayout: (_) async => response.bodyBytes,
          name: 'Consolidated_Report_${DateTime.now().millisecondsSinceEpoch}',
        );
      } else {
        throw 'Failed to generate PDF. Status: ${response.statusCode}';
      }
    } catch (e) {
      debugPrint('Error downloading Consolidated PDF: $e');
      if (context.mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Failed to download PDF: $e')));
      }
    }
  }

  // ---------------------------------------------------------
  // SERVICES API & SYNC
  // ---------------------------------------------------------

  static Future<void> downloadSalesPdf(
    BuildContext context, {
    int? branchId,
    String? dateRange,
    String? startDate,
    String? endDate,
    bool share = false,
    Rect? shareBounds,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null) {
        throw 'Unauthenticated';
      }

      String url =
          '${ApiService.baseUrl}/reports/sales/export-pdf?token=$token';

      if (branchId != null) {
        url += '&branch_id=$branchId';
      }
      if (dateRange != null) {
        url += '&date_range=$dateRange';
      }
      if (startDate != null && endDate != null) {
        url += '&start_date=$startDate&end_date=$endDate';
        url += '&from_date=$startDate&to_date=$endDate';
      }

      final response = await http.get(
        Uri.parse(url),
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        if (!context.mounted) return;
        final filename =
            'Sales_Report_${DateTime.now().millisecondsSinceEpoch}';
        if (share) {
          await Printing.sharePdf(
            bytes: response.bodyBytes,
            filename: '$filename.pdf',
            bounds: shareBounds,
            subject: 'Sales report',
          );
        } else {
          await Printing.layoutPdf(
            onLayout: (_) async => response.bodyBytes,
            name: filename,
          );
        }
      } else {
        throw 'Failed to generate PDF. Status: ${response.statusCode}';
      }
    } catch (e) {
      debugPrint('Error downloading PDF: $e');
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              share
                  ? 'Could not share the sales report. Check your connection and try again.'
                  : 'Failed to download PDF: $e',
            ),
          ),
        );
      }
    }
  }

  static Future<void> downloadInventoryPdf(
    BuildContext context, {
    int? branchId,
    String? search,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      if (token == null) {
        throw 'Unauthenticated';
      }

      String url =
          '${ApiService.baseUrl}/reports/inventory/export-pdf?token=$token';

      if (branchId != null) {
        url += '&branch_id=$branchId';
      }
      if (search != null && search.isNotEmpty) {
        url += '&search=$search';
      }

      final response = await http.get(
        Uri.parse(url),
        headers: {'Authorization': 'Bearer $token'},
      );

      if (response.statusCode == 200) {
        await Printing.layoutPdf(
          onLayout: (_) async => response.bodyBytes,
          name: 'Inventory_Report_${DateTime.now().millisecondsSinceEpoch}',
        );
      } else {
        throw 'Failed to generate PDF. Status: ${response.statusCode}';
      }
    } catch (e) {
      debugPrint('Error downloading PDF: $e');
      if (context.mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Failed to download PDF: $e')));
      }
    }
  }

  static Future<ApiResult<List<dynamic>>> fetchServicesFromBackend() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/services'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final List<dynamic> services = data['data'] ?? [];
        return ApiResult.success(services);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to fetch services');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> saveServiceToBackend({
    required Map<String, dynamic> serviceData,
    int? serviceId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri =
          serviceId != null
              ? Uri.parse('${ApiService.baseUrl}/services/$serviceId')
              : Uri.parse('${ApiService.baseUrl}/services');

      final response =
          await (serviceId != null
              ? http.put(
                uri,
                headers: {
                  'Authorization': 'Bearer $token',
                  'Accept': 'application/json',
                  'Content-Type': 'application/json',
                },
                body: json.encode(serviceData),
              )
              : http.post(
                uri,
                headers: {
                  'Authorization': 'Bearer $token',
                  'Accept': 'application/json',
                  'Content-Type': 'application/json',
                },
                body: json.encode(serviceData),
              ));

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(
          Map<String, dynamic>.from(data['data'] ?? data),
        );
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to save service');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<void>> deleteServiceFromBackend(int serviceId) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.delete(
        Uri.parse('${ApiService.baseUrl}/services/$serviceId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      if (response.statusCode == 200) {
        return ApiResult.success(null);
      } else {
        final data = json.decode(response.body);
        return ApiResult.failure(data['message'] ?? 'Failed to delete service');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<void> uploadUnsyncedServices() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedServices();
      if (unsynced.isEmpty) return;

      for (var item in unsynced) {
        final localId = item['local_id'] as int;
        final backendId = item['id'] as int?;

        final serviceData = {
          'service_category_id': item['service_category_id'],
          'branch_id': item['branch_id'],
          'name': item['name']?.toString() ?? '',
          'price': item['cost'] ?? 0.0,
          'cost': item['cost'] ?? 0.0,
          'duration': item['duration'] ?? 0,
          'description': item['description']?.toString() ?? '',
          'status': item['status'] == 1,
        };

        final result = await saveServiceToBackend(
          serviceData: serviceData,
          serviceId: backendId,
        );

        if (result.isSuccess && result.data != null) {
          final remoteId = result.data!['id'] as int?;
          if (remoteId != null) {
            await DatabaseHelper().markServiceAsSynced(localId, remoteId);
          }
        }
      }
    } catch (e) {
      // Fail silently
    }
  }

  // ---------------------------------------------------------
  // SERVICE RECORDS API & SYNC
  // ---------------------------------------------------------

  static Future<ApiResult<List<dynamic>>>
  fetchServiceRecordsFromBackend() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/service-records'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        // service-records index endpoint returns paginated results under 'data' -> 'data'
        final List<dynamic> records =
            data['data'] != null && data['data']['data'] != null
                ? data['data']['data']
                : (data['data'] ?? []);
        return ApiResult.success(records);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch service records',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> saveServiceRecordToBackend({
    required Map<String, dynamic> recordData,
    int? recordId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri =
          recordId != null
              ? Uri.parse('${ApiService.baseUrl}/service-records/$recordId')
              : Uri.parse('${ApiService.baseUrl}/service-records');

      final response =
          await (recordId != null
              ? http.put(
                uri,
                headers: {
                  'Authorization': 'Bearer $token',
                  'Accept': 'application/json',
                  'Content-Type': 'application/json',
                },
                body: json.encode(recordData),
              )
              : http.post(
                uri,
                headers: {
                  'Authorization': 'Bearer $token',
                  'Accept': 'application/json',
                  'Content-Type': 'application/json',
                },
                body: json.encode(recordData),
              ));

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(
          Map<String, dynamic>.from(data['data'] ?? data),
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to save service record',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<void>> deleteServiceRecordFromBackend(
    int recordId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.delete(
        Uri.parse('${ApiService.baseUrl}/service-records/$recordId'),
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
          data['message'] ?? 'Failed to delete service record',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<void> uploadUnsyncedServiceRecords() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedServiceRecords();
      if (unsynced.isEmpty) return;

      for (var item in unsynced) {
        final localId = item['local_id'] as int;
        final backendId = item['id'] as int?;

        final recordData = {
          'service_request_id': item['service_request_id'],
          'service_id': item['service_id'],
          'branch_id': item['branch_id'],
          'customer_id': item['customer_id'],
          'started_at': item['started_at'],
          'completed_at': item['completed_at'],
          'before_condition': item['before_condition'],
          'work_done': item['work_done'],
          'findings': item['findings'],
          'recommendations': item['recommendations'],
          'after_condition': item['after_condition'],
          'next_service_date': item['next_service_date'],
          'note': item['note'],
        };

        final result = await saveServiceRecordToBackend(
          recordData: recordData,
          recordId: backendId,
        );

        if (result.isSuccess && result.data != null) {
          final remoteId = result.data!['id'] as int?;
          final recordNo = result.data!['record_no']?.toString() ?? '';
          if (remoteId != null) {
            await DatabaseHelper().markServiceRecordAsSynced(
              localId,
              remoteId,
              recordNo,
            );
          }
        }
      }
    } catch (e) {
      // Fail silently
    }
  }

  static Future<void> uploadUnsyncedServiceRequests() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedServiceRequests();
      if (unsynced.isEmpty) return;

      for (var item in unsynced) {
        final localId = item['local_id'] as int;
        final backendId = item['id'] as int?;

        final requestData = {
          'service_id': item['service_id'],
          'branch_id': item['branch_id'],
          'customer_id': item['customer_id'],
          'priority': item['priority']?.toString().toLowerCase() ?? 'medium',
          'problem': item['problem'] ?? '',
          'problem_description': item['problem_description'],
          'diagnosis': item['diagnosis'],
          'customer_notes': item['customer_notes'],
          'internal_notes': item['internal_notes'],
          'technician_notes': item['technician_notes'],
          'status': item['status']?.toString().toLowerCase() ?? 'pending',
          'requested_date':
              item['requested_date'] ?? DateTime.now().toIso8601String(),
          'complexity_multiplier': item['complexity_multiplier'] ?? 1.0,
          'paid_amount': item['paid_amount'],
          'payment_method': item['payment_method'],
        };

        final result = await saveServiceRequestToBackend(
          requestData: requestData,
          requestId: backendId,
        );

        if (result.isSuccess && result.data != null) {
          final remoteId = result.data!['id'] as int?;
          final requestNo =
              result.data!['request_number']?.toString() ??
              result.data!['request_no']?.toString() ??
              '';
          if (remoteId != null) {
            await DatabaseHelper().markServiceRequestAsSynced(
              localId,
              remoteId,
              requestNo,
            );
          }
        }
      }
    } catch (e) {
      // Fail silently
    }
  }

  // ---------------------------------------------------------
  // SERVICE REQUESTS API
  // ---------------------------------------------------------

  static Future<ApiResult<List<dynamic>>>
  fetchServiceRequestsFromBackend() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/service-requests'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        final List<dynamic> requests =
            data['data'] != null && data['data']['data'] != null
                ? data['data']['data']
                : (data['data'] ?? []);
        return ApiResult.success(requests);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch service requests',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> saveServiceRequestToBackend({
    required Map<String, dynamic> requestData,
    int? requestId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final url =
          requestId != null
              ? '${ApiService.baseUrl}/service-requests/$requestId'
              : '${ApiService.baseUrl}/service-requests';

      final headers = {
        'Authorization': 'Bearer $token',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      };

      final response =
          requestId != null
              ? await http.put(
                Uri.parse(url),
                headers: headers,
                body: json.encode(requestData),
              )
              : await http.post(
                Uri.parse(url),
                headers: headers,
                body: json.encode(requestData),
              );

      final data = json.decode(response.body);

      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(
          Map<String, dynamic>.from(data['data'] ?? data),
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to save service request',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> getServiceRequestDispatchData(
    int requestId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse(
          '${ApiService.baseUrl}/service-requests/$requestId/dispatch-data',
        ),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );
      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to load dispatch data',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> dispatchServiceRequest({
    required int requestId,
    required String targetDate,
    required List<int> technicianIds,
    required List<Map<String, dynamic>> tools,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/service-requests/$requestId/dispatch'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'target_date': targetDate,
          'technicians': technicianIds,
          'tools': tools,
        }),
      );
      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to dispatch service request',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> recordServiceRequestPayment({
    required int requestId,
    required double amount,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/service-requests/$requestId/payment'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({'amount': amount}),
      );
      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to record payment');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchBranchTools({
    int? branchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String urlStr = '${ApiService.baseUrl}/branch-tools';
      if (branchId != null) {
        urlStr += '?branch_id=$branchId';
      }
      final response = await http.get(
        Uri.parse(urlStr),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );
      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to load branch tools',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> registerBranchTool({
    required int branchId,
    required String name,
    required String code,
    required String type,
    required String unit,
    required double costPrice,
    int? stockQuantity,
    String? condition,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/branch-tools'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'branch_id': branchId,
          'name': name,
          'code': code,
          'type': type,
          'unit': unit,
          'cost_price': costPrice,
          'stock_quantity': stockQuantity,
          'condition': condition,
        }),
      );
      final data = json.decode(response.body);
      if (response.statusCode == 201 || response.statusCode == 200) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        if (data is Map) {
          if (data['errors'] != null && data['errors'] is Map) {
            final errorsMap = data['errors'] as Map;
            final errorMsgs = [];
            errorsMap.forEach((key, val) {
              if (val is List) {
                errorMsgs.add("$key: ${val.join(', ')}");
              } else {
                errorMsgs.add("$key: $val");
              }
            });
            return ApiResult.failure(errorMsgs.join('\n'));
          }
          if (data['message'] != null) {
            return ApiResult.failure(data['message'].toString());
          }
        }
        return ApiResult.failure('Failed to register branch tool');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> updateBranchTool({
    required int toolId,
    required int branchId,
    required String name,
    required String code,
    required String type,
    required String unit,
    required double costPrice,
    int? stockQuantity,
    String? condition,
    String? stockMovementNote,
    String? stockMovementSource,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.put(
        Uri.parse('${ApiService.baseUrl}/branch-tools/$toolId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'branch_id': branchId,
          'name': name,
          'code': code,
          'type': type,
          'unit': unit,
          'cost_price': costPrice,
          'stock_quantity': stockQuantity,
          'condition': condition,
          'stock_movement_note': stockMovementNote,
          'stock_movement_source': stockMovementSource,
        }),
      );
      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        if (data is Map) {
          if (data['errors'] != null && data['errors'] is Map) {
            final errorsMap = data['errors'] as Map;
            final errorMsgs = [];
            errorsMap.forEach((key, val) {
              if (val is List) {
                errorMsgs.add("$key: ${val.join(', ')}");
              } else {
                errorMsgs.add("$key: $val");
              }
            });
            return ApiResult.failure(errorMsgs.join('\n'));
          }
          if (data['message'] != null) {
            return ApiResult.failure(data['message'].toString());
          }
        }
        return ApiResult.failure('Failed to update branch asset');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchBranchToolTransfers({
    String? status,
    int? fromBranchId,
    int? toBranchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      var urlStr = '${ApiService.baseUrl}/branch-tool-transfers';
      final queryParams = <String>[];
      if (status != null) queryParams.add('status=$status');
      if (fromBranchId != null) queryParams.add('from_branch_id=$fromBranchId');
      if (toBranchId != null) queryParams.add('to_branch_id=$toBranchId');
      if (queryParams.isNotEmpty) {
        urlStr += '?${queryParams.join('&')}';
      }
      final response = await http.get(
        Uri.parse(urlStr),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );
      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to load asset transfers',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> createBranchToolTransfer({
    required int branchToolId,
    required int fromBranchId,
    required int toBranchId,
    required double quantity,
    String? notes,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/branch-tool-transfers'),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'branch_tool_id': branchToolId,
          'from_branch_id': fromBranchId,
          'to_branch_id': toBranchId,
          'quantity': quantity,
          'notes': notes,
        }),
      );
      final data = json.decode(response.body);
      if (response.statusCode == 201 || response.statusCode == 200) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to submit transfer request',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> actionBranchToolTransfer({
    required int transferId,
    required String status,
    String? rejectionReason,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse(
          '${ApiService.baseUrl}/branch-tool-transfers/$transferId/action',
        ),
        headers: {
          'Authorization': 'Bearer $token',
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: json.encode({
          'status': status,
          'rejection_reason': rejectionReason,
        }),
      );
      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to process transfer request',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<Map<String, dynamic>> getInvoiceSettingsCached() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final jsonStr = prefs.getString('cached_invoice_settings');
      Map<String, dynamic>? localSettings;
      if (jsonStr != null && jsonStr.isNotEmpty) {
        try {
          localSettings = Map<String, dynamic>.from(json.decode(jsonStr));
        } catch (_) {}
      }

      // Refresh in background if online
      fetchInvoiceSettings().catchError((e) {
        debugPrint('Error refreshing cached invoice settings: $e');
        return ApiResult<Map<String, dynamic>>.failure('Error');
      });

      if (localSettings != null) {
        return localSettings;
      }
    } catch (e) {
      debugPrint('Error reading cached invoice settings: $e');
    }
    return {};
  }

  static Future<Map<String, dynamic>> getCachedInvoiceSettings() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString('cached_invoice_settings');
      if (raw != null && raw.isNotEmpty) {
        return Map<String, dynamic>.from(json.decode(raw) as Map);
      }
    } catch (_) {}
    return {};
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchInvoiceSettings() async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/settings/invoice'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 4));
      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        final settingsData = Map<String, dynamic>.from(data['data']);
        try {
          final prefs = await SharedPreferences.getInstance();
          await prefs.setString(
            'cached_invoice_settings',
            json.encode(settingsData),
          );
        } catch (_) {}
        return ApiResult.success(settingsData);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch invoice settings',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> updateInvoiceSettings({
    required String prefix,
    required String terms,
    required bool showSignature,
    required bool showStamp,
    File? signatureFile,
    File? stampFile,
    bool deleteSignature = false,
    bool deleteStamp = false,
    String? invoiceLayout,
    String? invoiceColor,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse('${ApiService.baseUrl}/settings/invoice');

      final request = http.MultipartRequest('POST', uri);
      request.headers.addAll({
        'Authorization': 'Bearer $token',
        'Accept': 'application/json',
      });

      request.fields['invoice_prefix'] = prefix;
      request.fields['invoice_terms'] = terms;
      request.fields['show_signature'] = showSignature ? 'true' : 'false';
      request.fields['show_stamp'] = showStamp ? 'true' : 'false';
      request.fields['delete_signature'] = deleteSignature ? 'true' : 'false';
      request.fields['delete_stamp'] = deleteStamp ? 'true' : 'false';

      if (invoiceLayout != null) {
        request.fields['invoice_layout'] = invoiceLayout;
      }
      if (invoiceColor != null) {
        request.fields['invoice_color'] = invoiceColor;
      }

      if (signatureFile != null && await signatureFile.exists()) {
        request.files.add(
          await http.MultipartFile.fromPath(
            'digital_signature',
            signatureFile.path,
          ),
        );
      }

      if (stampFile != null && await stampFile.exists()) {
        request.files.add(
          await http.MultipartFile.fromPath('stamp', stampFile.path),
        );
      }

      final streamedResponse = await request.send();
      final response = await http.Response.fromStream(streamedResponse);
      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(
          Map<String, dynamic>.from(data['data']),
          message: data['message'],
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to update invoice settings',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> updateBatchPrices({
    required int batchId,
    required String buyPrice,
    required String expectedBuyPrice,
    required String sellPrice,
    required String expectedSellPrice,
    required String reason,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.patch(
        Uri.parse('${ApiService.baseUrl}/purchase-batches/$batchId/prices'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'buy_price': buyPrice,
          'expected_buy_price': expectedBuyPrice,
          'sell_price': sellPrice,
          'expected_sell_price': expectedSellPrice,
          'reason': reason,
        }),
      );
      final data = json.decode(response.body) as Map<String, dynamic>;
      if (response.statusCode == 200) return ApiResult.success(data);
      return ApiResult.failure(
        _serialError({
          ...data,
          'message': data['message'] ?? 'Could not update prices.',
        }),
      );
    } catch (error) {
      return ApiResult.failure(
        'Could not update prices. Check your connection and try again.',
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchPurchasesFromBackend({
    int? branchId,
    int page = 1,
    int perPage = 100,
    String? status,
    String? search,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final queryParams = <String, String>{
        'page': page.toString(),
        'per_page': perPage.toString(),
      };
      if (branchId != null) {
        queryParams['branch_id'] = branchId.toString();
      }
      if (status != null && status.isNotEmpty) {
        queryParams['status'] = status;
      }
      if (search != null && search.isNotEmpty) {
        queryParams['search'] = search;
      }
      final uri = Uri.parse(
        '${ApiService.baseUrl}/purchases',
      ).replace(queryParameters: queryParams);
      final response = await http.get(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch purchases',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchSuppliersFromBackend({
    int? branchId,
    int page = 1,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String url = '${ApiService.baseUrl}/suppliers?page=$page';
      if (branchId != null) {
        url += '&branch_id=$branchId';
      }
      final response = await http.get(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch suppliers',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<dynamic>> saveSupplierToBackend({
    required Map<String, dynamic> supplierData,
    int? supplierId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      String url = '${ApiService.baseUrl}/suppliers';

      if (supplierId != null) {
        url += '/$supplierId';
        supplierData['_method'] = 'PUT';
      }

      final response = await http.post(
        Uri.parse(url),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode(supplierData),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(data['message'] ?? 'Failed to save supplier');
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<void> uploadUnsyncedSuppliers() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedSuppliers();
      if (unsynced.isEmpty) return;

      for (var s in unsynced) {
        final supplierData = {
          'name': s.name,
          if (s.phone != null) 'phone': s.phone,
          if (s.email != null) 'email': s.email,
          if (s.address != null) 'address': s.address,
          'status': s.status,
          if (s.branchId != null) 'branch_id': s.branchId,
        };

        final res = await saveSupplierToBackend(
          supplierData: supplierData,
          supplierId: s.id,
        );

        if (res.isSuccess && res.data != null) {
          int? remoteId;
          final backendData = (res.data as Map<String, dynamic>)['data'];
          if (backendData != null) {
            remoteId =
                backendData['id'] is int
                    ? backendData['id']
                    : int.tryParse(backendData['id']?.toString() ?? '');
          }

          if (remoteId != null && s.localId != null) {
            await DatabaseHelper().markSupplierAsSynced(s.localId!, remoteId);
          }
        }
      }
    } catch (e) {
      // Fail silently
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> savePurchaseToBackend(
    Map<String, dynamic> purchaseData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http
          .post(
            Uri.parse('${ApiService.baseUrl}/purchases'),
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: json.encode(purchaseData),
          )
          .timeout(const Duration(seconds: 30));

      final data = json.decode(response.body);
      if (response.statusCode == 200 || response.statusCode == 201) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          _serialError({
            ...Map<String, dynamic>.from(data),
            'message': data['message'] ?? 'Failed to save purchase',
          }),
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: 'network:$e',
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> updatePurchaseToBackend(
    int purchaseId,
    Map<String, dynamic> purchaseData,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http
          .put(
            Uri.parse('${ApiService.baseUrl}/purchases/$purchaseId'),
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
            body: json.encode(purchaseData),
          )
          .timeout(const Duration(seconds: 30));

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(_serialError(Map<String, dynamic>.from(data)));
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> activatePurchaseInBackend(
    int purchaseId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/purchases/$purchaseId/activate'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to activate purchase',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> deletePurchaseFromBackend(
    int purchaseId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.delete(
        Uri.parse('${ApiService.baseUrl}/purchases/$purchaseId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to delete purchase',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<void> uploadUnsyncedPurchases() async {
    try {
      final unsynced = await DatabaseHelper().getUnsyncedPurchases();
      if (unsynced.isEmpty) return;

      for (var item in unsynced) {
        final localId = item['local_id'] as int;

        final purchaseData = pendingPurchasePayload(item);

        final res = await savePurchaseToBackend(purchaseData);
        if (res.isSuccess && res.data != null) {
          int? remoteId;
          final d = res.data!;
          if (d['id'] != null) {
            remoteId = int.tryParse(d['id'].toString());
          } else if (d['data'] is Map && d['data']['id'] != null) {
            remoteId = int.tryParse(d['data']['id'].toString());
          }
          if (remoteId != null && remoteId > 0) {
            await DatabaseHelper().markPurchaseAsSynced(localId, remoteId);
          }
        }
      }
    } catch (e) {
      // Fail silently for background sync
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchAdjustmentsReport({
    String dateRange = 'this_month',
    int? branchId,
    String? fromDate,
    String? toDate,
    String? type,
    int page = 1,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();

      final queryParams = <String, String>{
        'date_range': dateRange,
        'page': page.toString(),
      };
      if (branchId != null) queryParams['branch_id'] = branchId.toString();
      if (fromDate != null) queryParams['from_date'] = fromDate;
      if (toDate != null) queryParams['to_date'] = toDate;
      if (type != null && type.isNotEmpty) queryParams['type'] = type;

      final uri = Uri.parse(
        '${ApiService.baseUrl}/reports/adjustments',
      ).replace(queryParameters: queryParams);

      final response = await http.get(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200) {
        return ApiResult.success(data['data'] ?? data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to load adjustments report',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch purchase details
  static Future<ApiResult<Map<String, dynamic>>> fetchPurchaseDetails(
    int purchaseId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/purchases/$purchaseId'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);

      if (response.statusCode == 200) {
        return ApiResult.success(data);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch purchase details',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  // Fetch Fast Moving Products Report (Offline-First Fallback)
  static Future<ApiResult<Map<String, dynamic>>> fetchFastMovingProducts({
    String period = 'last_30_days',
    DateTime? fromDate,
    DateTime? toDate,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final queryParams = <String, String>{'period': period};
      if (fromDate != null) {
        queryParams['from_date'] = fromDate.toIso8601String().split('T')[0];
      }
      if (toDate != null) {
        queryParams['to_date'] = toDate.toIso8601String().split('T')[0];
      }

      final uri = Uri.parse(
        '${ApiService.baseUrl}/reports/fast-moving-products',
      ).replace(queryParameters: queryParams);

      final response = await http
          .get(
            uri,
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
            },
          )
          .timeout(const Duration(seconds: 8));

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(Map<String, dynamic>.from(data));
      } else {
        // Fallback to local SQLite
        final localData = await DatabaseHelper().getFastMovingProductsLocal(
          period: period,
          customFrom: fromDate,
          customTo: toDate,
        );
        return ApiResult.success(localData);
      }
    } catch (_) {
      // Offline fallback to local SQLite
      final localData = await DatabaseHelper().getFastMovingProductsLocal(
        period: period,
        customFrom: fromDate,
        customTo: toDate,
      );
      return ApiResult.success(localData);
    }
  }

  // -------------------------------------------------------------
  // Stock Transfers (Multi-Branch Product Stock Transfers)
  // -------------------------------------------------------------
  static Future<ApiResult<Map<String, dynamic>>> fetchStockTransfers({
    String? status,
    int? fromBranchId,
    int? toBranchId,
    String? search,
    int page = 1,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final queryParams = <String, String>{'page': page.toString()};
      if (status != null && status != 'all') {
        queryParams['status'] = status;
      }
      if (fromBranchId != null) {
        queryParams['from_branch_id'] = fromBranchId.toString();
      }
      if (toBranchId != null) {
        queryParams['to_branch_id'] = toBranchId.toString();
      }
      if (search != null && search.isNotEmpty) {
        queryParams['search'] = search;
      }

      final uri = Uri.parse(
        '${ApiService.baseUrl}/stock-transfers',
      ).replace(queryParameters: queryParams);

      final response = await http.get(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(Map<String, dynamic>.from(data['data'] ?? {}));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch stock transfers',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchStockTransferCreateData({
    int? fromBranchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final queryParams = <String, String>{};
      if (fromBranchId != null) {
        queryParams['from_branch_id'] = fromBranchId.toString();
      }

      final uri = Uri.parse(
        '${ApiService.baseUrl}/stock-transfers/create-data',
      ).replace(queryParameters: queryParams);

      final response = await http.get(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(Map<String, dynamic>.from(data['data'] ?? {}));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch transfer creation data',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> createStockTransfer({
    required int fromBranchId,
    required int toBranchId,
    double shippingCost = 0.0,
    String? notes,
    required List<Map<String, dynamic>> items,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse('${ApiService.baseUrl}/stock-transfers');

      final response = await http.post(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'from_branch_id': fromBranchId,
          'to_branch_id': toBranchId,
          'shipping_cost': shippingCost,
          'notes': notes,
          'items': items,
        }),
      );

      final data = json.decode(response.body);
      if ((response.statusCode == 200 || response.statusCode == 201) &&
          data['success'] == true) {
        await _syncProductsSilently();
        return ApiResult.success(
          Map<String, dynamic>.from(data['data'] ?? {}),
          message: data['message'],
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to create stock transfer',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<void> _syncProductsSilently() async {
    try {
      final res = await fetchProductsFromBackend();
      if (res.isSuccess && res.data != null) {
        await DatabaseHelper().syncProductsFromBackend(res.data!);
      }
    } catch (e) {
      debugPrint('Silent sync error after transfer: $e');
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> fetchStockTransferDetails(
    int transferId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse(
        '${ApiService.baseUrl}/stock-transfers/$transferId',
      );

      final response = await http.get(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        return ApiResult.success(Map<String, dynamic>.from(data['data'] ?? {}));
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to fetch transfer details',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> receiveStockTransfer(
    int transferId, {
    Map<int, double>? itemReceivedQuantities,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse(
        '${ApiService.baseUrl}/stock-transfers/$transferId/receive',
      );

      final Map<String, dynamic> body = {};
      if (itemReceivedQuantities != null) {
        body['items'] = itemReceivedQuantities.map(
          (key, value) => MapEntry(key.toString(), value),
        );
      }

      final response = await http.post(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode(body),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        await _syncProductsSilently();
        return ApiResult.success(
          Map<String, dynamic>.from(data['data'] ?? {}),
          message: data['message'],
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to receive stock transfer',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<ApiResult<Map<String, dynamic>>> cancelStockTransfer(
    int transferId, {
    String? rejectionReason,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse(
        '${ApiService.baseUrl}/stock-transfers/$transferId/cancel',
      );

      final response = await http.post(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'rejection_reason': rejectionReason ?? 'Cancelled by supervisor',
        }),
      );

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['success'] == true) {
        await _syncProductsSilently();
        return ApiResult.success(
          Map<String, dynamic>.from(data['data'] ?? {}),
          message: data['message'],
        );
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to cancel stock transfer',
        );
      }
    } catch (e) {
      return ApiResult.failure(
        'Network error occurred.',
        errorDetails: e.toString(),
      );
    }
  }

  static Future<void> downloadStockTransferPdf(
    BuildContext context,
    int transferId,
  ) async {
    try {
      final token = await DatabaseHelper().getToken();
      final url =
          '${ApiService.baseUrl}/stock-transfers/$transferId/export-pdf?token=$token';
      final uri = Uri.parse(url);

      if (await canLaunchUrl(uri)) {
        await launchUrl(uri, mode: LaunchMode.externalApplication);
      } else {
        if (!context.mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Could not launch PDF download URL')),
        );
      }
    } catch (e) {
      if (!context.mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text('Error downloading PDF: $e')));
    }
  }

  // Fetch serial numbers / IMEIs for a product
  static Future<ApiResult<Map<String, dynamic>>> fetchProductSerials(
    int productId, {
    int? branchId,
    String? status,
    String? search,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final queryParams = <String, String>{};
      if (branchId != null) queryParams['branch_id'] = branchId.toString();
      if (status != null && status.isNotEmpty) queryParams['status'] = status;
      if (search != null && search.isNotEmpty) queryParams['search'] = search;

      final uri = Uri.parse(
        '${ApiService.baseUrl}/products/$productId/serials',
      ).replace(queryParameters: queryParams);

      final response = await http
          .get(
            uri,
            headers: {
              'Authorization': 'Bearer $token',
              'Accept': 'application/json',
            },
          )
          .timeout(const Duration(seconds: 10));

      final data = json.decode(response.body);
      if (response.statusCode == 200 && data['status'] == 'success') {
        final List<ProductSerialItem> items = [];
        if (data['data'] is List) {
          for (var item in data['data']) {
            items.add(ProductSerialItem.fromJson(item as Map<String, dynamic>));
          }
        }
        return ApiResult.success({
          'serials': items,
          'total_count': data['total_count'] ?? items.length,
          'in_stock_count': data['in_stock_count'] ?? 0,
          'sold_count': data['sold_count'] ?? 0,
          'product': data['product'] ?? {},
        });
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to load IMEIs/serials',
        );
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  // Record a new IMEI / Serial for a product
  static Future<ApiResult<Map<String, dynamic>>> recordProductSerial({
    required int productId,
    required int branchId,
    required String identifier,
    String? additionalIdentifiers,
    List<Map<String, String>>? devices,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final uri = Uri.parse(
        '${ApiService.baseUrl}/products/$productId/serials',
      );

      final body = <String, dynamic>{'branch_id': branchId};

      if (devices != null && devices.isNotEmpty) {
        body['devices'] = devices;
      } else {
        body['identifier'] = identifier;
        if (additionalIdentifiers != null &&
            additionalIdentifiers.trim().isNotEmpty) {
          body['additional_identifiers'] = additionalIdentifiers.trim();
        }
      }

      final response = await http.post(
        uri,
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode(body),
      );

      final data = json.decode(response.body);
      if ((response.statusCode == 200 || response.statusCode == 201) &&
          data['status'] == 'success') {
        return ApiResult.success(data as Map<String, dynamic>);
      } else {
        return ApiResult.failure(
          data['message'] ?? 'Failed to record IMEI/serial',
        );
      }
    } catch (e) {
      return ApiResult.failure('Network error: $e');
    }
  }

  static Future<ApiResult<List<Map<String, dynamic>>>> fetchProductSerialSetup(
    int productId, {
    int? branchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.get(
        Uri.parse(
          '${ApiService.baseUrl}/products/$productId/serial-setup',
        ).replace(
          queryParameters:
              branchId == null ? null : {'branch_id': branchId.toString()},
        ),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
        },
      );
      final data = json.decode(response.body) as Map<String, dynamic>;
      if (response.statusCode == 200 && data['status'] == 'success') {
        return ApiResult.success(
          (data['batches'] as List)
              .map((value) => Map<String, dynamic>.from(value))
              .toList(),
        );
      }
      return ApiResult.failure(_serialError(data));
    } catch (error) {
      return ApiResult.failure('Could not load device batches: $error');
    }
  }

  static Future<ApiResult<bool>> setupExistingProductSerials(
    int productId,
    Map<String, dynamic> batches, {
    int? branchId,
  }) async {
    try {
      final token = await DatabaseHelper().getToken();
      final response = await http.post(
        Uri.parse('${ApiService.baseUrl}/products/$productId/serials'),
        headers: {
          'Authorization': 'Bearer $token',
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        body: json.encode({
          'batches': batches,
          if (branchId != null) 'branch_id': branchId,
        }),
      );
      final data = json.decode(response.body) as Map<String, dynamic>;
      if (response.statusCode == 201 && data['status'] == 'success') {
        return ApiResult.success(true);
      }
      return ApiResult.failure(_serialError(data));
    } catch (error) {
      return ApiResult.failure('Could not save device identifiers: $error');
    }
  }

  static String _serialError(Map<String, dynamic> data) {
    final errors = data['errors'];
    if (errors is Map) {
      final messages =
          errors.values
              .expand((value) => value is List ? value : [value])
              .map((value) => value.toString())
              .toList();
      if (messages.isNotEmpty) return messages.join('\n');
    }
    return data['message']?.toString() ??
        'Unable to complete device tracking. Please try again.';
  }

  // Ku-update au kubadilisha IMEI / Serial Number ya kifaa kilichosajiliwa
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
}
