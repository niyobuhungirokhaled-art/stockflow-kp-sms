import '../utils/stock_request_id.dart';
import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:math' as math;
import 'package:flutter/foundation.dart';
import 'package:path/path.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../models/business_owner.dart';
import '../models/branch.dart';
import '../models/customer.dart';
import '../models/supplier.dart';
import '../models/service_request.dart';
import '../utils/theme_helper.dart';
import 'package:intl/intl.dart';
import 'product_api_service.dart';
import '../utils/sale_units.dart';

class DatabaseHelper {
  static final DatabaseHelper _instance = DatabaseHelper._internal();
  factory DatabaseHelper() => _instance;
  DatabaseHelper._internal();

  static Database? _database;
  Future<void> _productSyncTail = Future<void>.value();

  bool _isProformaSale(Map<String, dynamic> sale) {
    final saleStatus = sale['sale_status']?.toString().toLowerCase();
    final paymentStatus = sale['payment_status']?.toString().toLowerCase();
    final paymentMethod = sale['payment_method']?.toString().toLowerCase();
    final saleNo = sale['sale_no']?.toString().toLowerCase() ?? '';
    final note = sale['note']?.toString().toLowerCase() ?? '';
    return saleStatus == 'proforma' ||
        paymentStatus == 'proforma' ||
        paymentMethod == 'proforma' ||
        saleNo.startsWith('prf') ||
        saleNo.startsWith('offline-prf') ||
        note.contains('proforma') ||
        sale['is_proforma'] == true ||
        sale['is_proforma'] == 1;
  }

  bool _isReturnedSale(Map<String, dynamic> sale) {
    final saleStatus = sale['sale_status']?.toString().toLowerCase();
    final paymentStatus = sale['payment_status']?.toString().toLowerCase();
    final returnsCount = int.tryParse(sale['returns_count']?.toString() ?? '0') ?? 0;
    final returnsList = sale['returns'];
    final hasReturns = returnsCount > 0 || (returnsList is List && returnsList.isNotEmpty);
    return saleStatus == 'returned' ||
        paymentStatus == 'returned' ||
        hasReturns ||
        sale['is_returned'] == true ||
        sale['is_returned'] == 1;
  }

  Future<Database> get database async {
    if (_database != null) return _database!;
    _database = await _initDatabase();
    return _database!;
  }

  Future<Database> _initDatabase() async {
    if (!kIsWeb &&
        (Platform.isLinux || Platform.isWindows || Platform.isMacOS)) {
      sqfliteFfiInit();
      databaseFactory = databaseFactoryFfi;
    }
    final dbPath = await getDatabasesPath();
    final path = join(dbPath, 'stockflow.db');

    return await openDatabase(
      path,
      version: 19,
      onCreate: _onCreate,
      onUpgrade: _onUpgrade,
      onOpen: (db) async {
        await _ensureProductMeasurementColumns(db);
        final saleColumns = await db.rawQuery('PRAGMA table_info(sales)');
        if (!saleColumns.any((column) => column['name'] == 'raw_payload')) {
          await db.execute('ALTER TABLE sales ADD COLUMN raw_payload TEXT');
        }
        final purchaseColumns = await db.rawQuery('PRAGMA table_info(purchases)');
        if (!purchaseColumns.any((column) => column['name'] == 'raw_payload')) {
          await db.execute('ALTER TABLE purchases ADD COLUMN raw_payload TEXT');
        }
        final branchColumns = await db.rawQuery('PRAGMA table_info(branches)');
        if (!branchColumns.any((column) => column['name'] == 'supports_serial_tracking')) {
          await db.execute('ALTER TABLE branches ADD COLUMN supports_serial_tracking INTEGER NOT NULL DEFAULT 0');
        }
        // Safely add missing columns by checking PRAGMA table_info first
        try {
          final productCols = await db.rawQuery('PRAGMA table_info(products)');
          if (!productCols.any((col) => col['name'] == 'is_online_visible')) {
            await db.execute(
              'ALTER TABLE products ADD COLUMN is_online_visible INTEGER DEFAULT 0',
            );
          }
        } catch (_) {}

        try {
          final ownerCols = await db.rawQuery(
            'PRAGMA table_info(business_owner)',
          );
          if (!ownerCols.any((col) => col['name'] == 'vat_number')) {
            await db.execute(
              'ALTER TABLE business_owner ADD COLUMN vat_number TEXT',
            );
          }
          if (!ownerCols.any((col) => col['name'] == 'vrn')) {
            await db.execute('ALTER TABLE business_owner ADD COLUMN vrn TEXT');
          }
        } catch (_) {}

        try {
          // Normalize any NULL branch_id in product_stocks to default branch 1
          await db.execute('''
            UPDATE product_stocks 
            SET branch_id = 1 
            WHERE branch_id IS NULL;
          ''');

          // Migration: Map any historical remote product IDs in product_stocks to local_id
          await db.execute('''
            UPDATE product_stocks 
            SET product_id = (SELECT local_id FROM products WHERE products.id = product_stocks.product_id LIMIT 1)
            WHERE EXISTS (SELECT 1 FROM products WHERE products.id = product_stocks.product_id)
              AND NOT EXISTS (SELECT 1 FROM products WHERE products.local_id = product_stocks.product_id);
          ''');

          // Migration: Delete duplicate stock rows per product_id and branch_id
          await db.execute('''
            DELETE FROM product_stocks 
            WHERE local_id NOT IN (
              SELECT MAX(local_id) 
              FROM product_stocks 
              GROUP BY product_id, branch_id
            );
          ''');

          // Mark existing historical purchases in SQLite as synced to prevent repeated re-upload
          await db.execute('''
            UPDATE purchases SET is_synced = 1 WHERE is_synced = 0;
          ''');

          // Migration: Ensure every non-service product has at least one base stock entry
          await db.execute('''
            INSERT INTO product_stocks (product_id, branch_id, quantity, average_cost, is_synced)
            SELECT p.local_id, COALESCE(p.branch_id, 1), 0.0, COALESCE(p.buy_price, 0.0), 1
            FROM products p
            WHERE p.is_service = 0
              AND NOT EXISTS (
                SELECT 1 FROM product_stocks s WHERE s.product_id = p.local_id
              );
          ''');

          // Create UNIQUE index on (product_id, branch_id)
          await db.execute('''
            CREATE UNIQUE INDEX IF NOT EXISTS idx_product_stocks_product_branch 
            ON product_stocks(product_id, branch_id);
          ''');
          await db.execute('''
            CREATE INDEX IF NOT EXISTS idx_products_remote_id
            ON products(id);
          ''');
          await db.execute('''
            CREATE INDEX IF NOT EXISTS idx_products_branch_status
            ON products(branch_id, status);
          ''');
        } catch (_) {}
      },
    );
  }

  Future<void> _ensureProductMeasurementColumns(DatabaseExecutor db) async {
    final columns = await db.rawQuery('PRAGMA table_info(products)');
    const definitions = {
      'purchase_unit_id': 'INTEGER',
      'purchase_unit_factor': 'REAL NOT NULL DEFAULT 1',
      'purchase_unit_sell_price': 'REAL',
      'allows_decimal': 'INTEGER NOT NULL DEFAULT 1',
      'track_serials': 'INTEGER NOT NULL DEFAULT 0',
      'opening_serial_entries': 'TEXT',
    };
    for (final entry in definitions.entries) {
      if (!columns.any((column) => column['name'] == entry.key)) {
        await db.execute(
          'ALTER TABLE products ADD COLUMN ${entry.key} ${entry.value}',
        );
      }
    }
  }

  Future<int?> _localUnitId(DatabaseExecutor db, String? name) async {
    if (name == null || name.trim().isEmpty) return null;
    final rows = await db.query(
      'units',
      where: 'name = ? OR short_name = ?',
      whereArgs: [name.trim(), name.trim()],
    );
    if (rows.isNotEmpty) return rows.first['local_id'] as int;
    return db.insert('units', {
      'name': name.trim(),
      'short_name': name.trim(),
      'is_synced': 0,
      'sync_action': 'create',
    });
  }

  Future<int?> _cachePurchaseUnit(DatabaseExecutor db, Map product) async {
    final raw = product['purchase_unit'];
    final remoteId = int.tryParse(
      (raw is Map ? raw['id'] : product['purchase_unit_id'])?.toString() ?? '',
    );
    if (remoteId == null) return null;
    final rows = await db.query(
      'units',
      where: 'id = ?',
      whereArgs: [remoteId],
    );
    if (rows.isNotEmpty) return rows.first['local_id'] as int;
    if (raw is! Map || raw['name'] == null) return null;
    final name = raw['name'].toString();
    final localId = await _localUnitId(db, name);
    await db.update(
      'units',
      {
        'id': remoteId,
        'short_name': raw['short_name'] ?? name,
        'is_synced': 1,
        'sync_action': null,
      },
      where: 'local_id = ?',
      whereArgs: [localId],
    );
    return localId;
  }

  Future<void> _onUpgrade(Database db, int oldVersion, int newVersion) async {
    // Create missing tables only; never discard existing offline transactions.
    await _onCreate(db, newVersion);
    final columns = await db.rawQuery('PRAGMA table_info(sales)');
    for (final definition in <String, String>{
      'raw_payload': 'TEXT',
      'sync_state': "TEXT NOT NULL DEFAULT 'pending'",
      'sync_error': 'TEXT',
      'sync_attempts': 'INTEGER NOT NULL DEFAULT 0',
      'sync_retry_after': 'TEXT',
    }.entries) {
      if (!columns.any((column) => column['name'] == definition.key)) {
        await db.execute('ALTER TABLE sales ADD COLUMN ${definition.key} ${definition.value}');
      }
    }
    await db.execute("UPDATE sales SET sync_state = 'synced' WHERE is_synced = 1");
  }

  Future<void> _onCreate(Database db, int version) async {
    // 1. Auth & Branches
    await db.execute('''
      CREATE TABLE IF NOT EXISTS business_owner (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        name TEXT,
        email TEXT,
        role TEXT,
        business_id INTEGER,
        branch_id INTEGER,
        token TEXT,
        currency TEXT,
        business_type TEXT,
        vat_number TEXT,
        vrn TEXT,
        permissions TEXT
      )
    ''');

    await db.execute('''
      CREATE TABLE IF NOT EXISTS branches (
        id INTEGER PRIMARY KEY,
        business_id INTEGER,
        name TEXT,
        code TEXT,
        type TEXT,
        phone TEXT,
        email TEXT,
        address TEXT,
        is_main INTEGER,
        status TEXT
      )
    ''');

    // 2. Categories & Units
    await db.execute('''
      CREATE TABLE IF NOT EXISTS product_categories (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        name TEXT,
        description TEXT,
        status TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    await db.execute('''
      CREATE TABLE IF NOT EXISTS service_categories (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        name TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    await db.execute('''
      CREATE TABLE IF NOT EXISTS units (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        name TEXT,
        short_name TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    // 3. Products & Stock
    await db.execute('''
      CREATE TABLE IF NOT EXISTS products (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        branch_id INTEGER,
        category_id INTEGER,
        unit_id INTEGER,
        purchase_unit_id INTEGER,
        purchase_unit_factor REAL NOT NULL DEFAULT 1,
        purchase_unit_sell_price REAL,
        allows_decimal INTEGER NOT NULL DEFAULT 1,
        name TEXT,
        slug TEXT,
        sku TEXT,
        barcode TEXT,
        buy_price REAL,
        sell_price REAL,
        wholesale_price REAL,
        stock_alert_level REAL,
        image TEXT,
        description TEXT,
        is_service INTEGER DEFAULT 0,
        is_online_visible INTEGER DEFAULT 0,
        status TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    await db.execute('''
      CREATE TABLE IF NOT EXISTS product_stocks (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        branch_id INTEGER,
        product_id INTEGER,
        quantity REAL,
        average_cost REAL,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    await db.execute('''
      CREATE TABLE IF NOT EXISTS product_descriptions (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        product_id INTEGER,
        branch_id INTEGER,
        business_id INTEGER,
        title TEXT,
        short_description TEXT,
        full_description TEXT,
        specifications TEXT,
        tags TEXT,
        seo_keywords TEXT,
        is_active INTEGER DEFAULT 1,
        is_online_visible INTEGER DEFAULT 0,
        created_by INTEGER,
        images TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    // 4. Services
    await db.execute('''
      CREATE TABLE IF NOT EXISTS services (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        branch_id INTEGER,
        service_category_id INTEGER,
        name TEXT,
        description TEXT,
        cost REAL,
        duration INTEGER,
        is_online_visible INTEGER DEFAULT 0,
        status INTEGER DEFAULT 1,
        created_by INTEGER,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    // 5. Customers
    await db.execute('''
      CREATE TABLE IF NOT EXISTS customers (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        branch_id INTEGER,
        name TEXT,
        phone TEXT,
        email TEXT,
        address TEXT,
        status TEXT DEFAULT 'active',
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    // 6. Service Records
    await db.execute('''
      CREATE TABLE IF NOT EXISTS service_records (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        branch_id INTEGER,
        service_request_id INTEGER,
        service_id INTEGER,
        customer_id INTEGER,
        technician_id INTEGER,
        record_no TEXT,
        started_at TEXT,
        completed_at TEXT,
        actual_duration INTEGER,
        before_condition TEXT,
        work_done TEXT,
        findings TEXT,
        recommendations TEXT,
        after_condition TEXT,
        next_service_date TEXT,
        status TEXT,
        note TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    // 7. Service Requests
    await db.execute('''
      CREATE TABLE IF NOT EXISTS service_requests (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER,
        business_id INTEGER,
        branch_id INTEGER,
        service_id INTEGER,
        customer_id INTEGER,
        request_no TEXT,
        request_number TEXT,
        requested_date TEXT,
        target_date TEXT,
        status TEXT,
        priority TEXT,
        complexity_multiplier REAL,
        problem TEXT,
        problem_description TEXT,
        diagnosis TEXT,
        customer_notes TEXT,
        internal_notes TEXT,
        technician_notes TEXT,
        created_by INTEGER,
        total_material_cost REAL,
        total_service_labor_cost REAL,
        total_actual_cost REAL,
        total_sales_amount REAL,
        total_paid_amount REAL,
        total_due_amount REAL,
        payment_status TEXT,
        paid_amount REAL,
        payment_method TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    // 8. Sales
    await db.execute('''
      CREATE TABLE IF NOT EXISTS sales (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER UNIQUE,
        branch_id INTEGER,
        customer_id INTEGER,
        service_request_id INTEGER,
        sale_no TEXT,
        sale_date TEXT,
        created_at TEXT,
        discount REAL,
        tax REAL,
        additional_charges REAL DEFAULT 0.0,
        round_off REAL DEFAULT 0.0,
        total REAL,
        paid_amount REAL,
        due_amount REAL,
        payment_status TEXT,
        payment_method TEXT,
        sale_status TEXT,
        note TEXT,
        customer_name TEXT,
        creator_name TEXT,
        raw_items TEXT,
        raw_payload TEXT,
        sync_state TEXT NOT NULL DEFAULT 'pending',
        sync_error TEXT,
        sync_attempts INTEGER NOT NULL DEFAULT 0,
        sync_retry_after TEXT,
        is_synced INTEGER DEFAULT 1,
        sync_action TEXT
      )
    ''');

    // 9. Purchases
    await db.execute('''
      CREATE TABLE IF NOT EXISTS purchases (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER UNIQUE,
        branch_id INTEGER,
        supplier_id INTEGER,
        purchase_no TEXT,
        purchase_date TEXT,
        created_at TEXT,
        discount REAL,
        tax REAL,
        additional_charges REAL DEFAULT 0.0,
        total REAL,
        paid_amount REAL,
        due_amount REAL,
        payment_status TEXT,
        payment_method TEXT,
        purchase_status TEXT,
        note TEXT,
        supplier_name TEXT,
        creator_name TEXT,
        raw_items TEXT,
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');

    // 10. Suppliers
    await db.execute('''
      CREATE TABLE IF NOT EXISTS suppliers (
        local_id INTEGER PRIMARY KEY AUTOINCREMENT,
        id INTEGER UNIQUE,
        business_id INTEGER,
        branch_id INTEGER,
        name TEXT NOT NULL,
        phone TEXT,
        email TEXT,
        address TEXT,
        status TEXT DEFAULT 'active',
        is_synced INTEGER DEFAULT 0,
        sync_action TEXT
      )
    ''');
  }

  // Save or Update business owner session
  Future<int> saveOwner(BusinessOwner owner) async {
    final db = await database;
    await db.delete('business_owner');
    return await db.insert(
      'business_owner',
      owner.toMap(),
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  // Get current business owner session
  Future<BusinessOwner?> getOwner() async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query('business_owner');
    if (maps.isNotEmpty) {
      return BusinessOwner.fromMap(maps.first);
    }
    return null;
  }

  // Update cached permissions (and optional role) for the current logged-in user
  Future<BusinessOwner?> updateOwnerPermissions(
    List<String> permissions, {
    String? role,
  }) async {
    final current = await getOwner();
    if (current == null) return null;

    final normalized =
        permissions
            .map((p) => p.trim().toLowerCase())
            .where((p) => p.isNotEmpty)
            .toSet()
            .toList();

    final updated = BusinessOwner(
      id: current.id,
      userId: current.userId,
      name: current.name,
      email: current.email,
      role:
          (role != null && role.trim().isNotEmpty)
              ? role.trim().toLowerCase()
              : current.role,
      businessId: current.businessId,
      branchId: current.branchId,
      token: current.token,
      currency: current.currency,
      businessType: current.businessType,
      vatNumber: current.vatNumber,
      vrn: current.vrn,
      permissions: normalized,
    );

    await saveOwner(updated);
    return updated;
  }

  // Get auth token
  Future<String?> getToken() async {
    final owner = await getOwner();
    return owner?.token;
  }

  // Clear owner data (logout)
  Future<int> clearOwner() async {
    final db = await database;
    await db.delete('branches');
    await db.delete('product_categories');
    await db.delete('service_categories');
    await db.delete('units');
    await db.delete('products');
    await db.delete('product_stocks');
    await db.delete('product_descriptions');
    await db.delete('services');
    await db.delete('customers');
    await db.delete('service_records');

    // Also clear branch preferences
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('current_branch_name');
    await prefs.remove('current_branch_id');

    return await db.delete('business_owner');
  }

  // Save or Update a branch
  Future<int> saveBranch(Branch branch) async {
    final db = await database;
    return await db.insert(
      'branches',
      branch.toMap(),
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  // Get current main branch (or the branch user is assigned to)
  Future<Branch?> getBranch() async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'branches',
      limit: 1,
    );
    if (maps.isNotEmpty) {
      return Branch.fromMap(maps.first);
    }
    return null;
  }

  Future<Branch?> getBranchById(int id) async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'branches',
      where: 'id = ?',
      whereArgs: [id],
    );
    if (maps.isNotEmpty) {
      return Branch.fromMap(maps.first);
    }
    return null;
  }

  // Get all branches
  Future<List<Branch>> getAllBranches() async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query('branches');
    return List.generate(maps.length, (i) {
      return Branch.fromMap(maps[i]);
    });
  }

  // Get Inventory Items with Stock and Category
  Future<List<Map<String, dynamic>>> getInventoryItems({int? branchId}) async {
    final db = await database;

    final query =
        branchId != null
            ? '''
      SELECT 
        p.local_id,
        p.id,
        p.name,
        p.sku,
        p.barcode,
        p.sell_price as price,
        p.buy_price as purchase_price,
        p.wholesale_price as wholesale_price,
        p.description,
        p.image,
        p.is_service,
        p.is_online_visible as is_online_visible,
        COALESCE(p.track_serials, 0) as track_serials,
        COALESCE(CASE WHEN p.is_service = 1 THEN sc.name ELSE c.name END, 'Uncategorized') as category,
        COALESCE(u.short_name, u.name, 'Pcs') as unit,
        COALESCE(SUM(s.quantity), 0) as stock,
        p.stock_alert_level,
        p.unit_id, u.id as unit_remote_id, pu.id as purchase_unit_remote_id,
        p.purchase_unit_id, p.purchase_unit_factor, p.purchase_unit_sell_price, p.allows_decimal,
        COALESCE(pu.name, pu.short_name) as purchase_unit_name
      FROM products p
      LEFT JOIN product_categories c ON p.is_service = 0 AND p.category_id = c.local_id
      LEFT JOIN service_categories sc ON p.is_service = 1 AND p.category_id = sc.local_id
      LEFT JOIN units u ON p.unit_id = u.local_id
      LEFT JOIN units pu ON p.purchase_unit_id = pu.local_id
      LEFT JOIN product_stocks s ON p.is_service = 0 AND s.product_id = p.local_id AND s.branch_id = ?
      WHERE (p.status IS NULL OR p.status = 'active')
        AND (
          p.branch_id = ?
          OR COALESCE(s.quantity, 0) > 0
        )
      GROUP BY p.local_id
      ORDER BY p.local_id DESC
    '''
            : '''
      SELECT 
        p.local_id,
        p.id,
        p.name,
        p.sku,
        p.barcode,
        p.sell_price as price,
        p.buy_price as purchase_price,
        p.wholesale_price as wholesale_price,
        p.description,
        p.image,
        p.is_service,
        p.is_online_visible as is_online_visible,
        COALESCE(p.track_serials, 0) as track_serials,
        COALESCE(CASE WHEN p.is_service = 1 THEN sc.name ELSE c.name END, 'Uncategorized') as category,
        COALESCE(u.short_name, u.name, 'Pcs') as unit,
        COALESCE(SUM(s.quantity), 0) as stock,
        p.stock_alert_level,
        p.unit_id, u.id as unit_remote_id, pu.id as purchase_unit_remote_id,
        p.purchase_unit_id, p.purchase_unit_factor, p.purchase_unit_sell_price, p.allows_decimal,
        COALESCE(pu.name, pu.short_name) as purchase_unit_name
      FROM products p
      LEFT JOIN product_categories c ON p.is_service = 0 AND p.category_id = c.local_id
      LEFT JOIN service_categories sc ON p.is_service = 1 AND p.category_id = sc.local_id
      LEFT JOIN units u ON p.unit_id = u.local_id
      LEFT JOIN units pu ON p.purchase_unit_id = pu.local_id
      LEFT JOIN product_stocks s ON p.is_service = 0 AND s.product_id = p.local_id
      WHERE (p.status IS NULL OR p.status = 'active')
      GROUP BY p.local_id
      ORDER BY p.local_id DESC
    ''';

    final List<Map<String, dynamic>> result = await db.rawQuery(
      query,
      branchId != null ? [branchId, branchId] : null,
    );

    return result;
  }

  // Save new inventory item (Product or Service)
  Future<int> saveInventoryItem({
    required String name,
    required String category,
    required double sellPrice,
    required double buyPrice,
    required String sku,
    required String barcode,
    required double openingStock,
    required double alertLevel,
    required String description,
    required bool isOnlineVisible,
    required int isService,
    double? wholesalePrice,
    String? unit,
    String? purchaseUnit,
    double purchaseUnitFactor = 1,
    double? purchaseUnitSellPrice,
    bool allowsDecimal = true,
    bool trackSerials = false,
    String? openingSerialEntries,
  }) async {
    final db = await database;

    // 1. Get or Create Category
    int categoryId = 0;
    if (category.isNotEmpty) {
      final categoryTable =
          (isService == 1) ? 'service_categories' : 'product_categories';
      final catMaps = await db.query(
        categoryTable,
        where: 'name = ?',
        whereArgs: [category],
      );
      if (catMaps.isNotEmpty) {
        categoryId =
            (catMaps.first['local_id'] as int?) ??
            (catMaps.first['id'] as int?) ??
            0;
      } else {
        categoryId = await db.insert(categoryTable, {
          'name': category,
          'is_synced': 0,
          'sync_action': 'create',
        });
      }
    }

    // Get or Create Unit
    int? unitId;
    if (unit != null && unit.trim().isNotEmpty) {
      final uClean = unit.trim();
      final unitMaps = await db.query(
        'units',
        where: 'name = ? OR short_name = ?',
        whereArgs: [uClean, uClean],
      );
      if (unitMaps.isNotEmpty) {
        unitId =
            (unitMaps.first['local_id'] as int?) ??
            (unitMaps.first['id'] as int?);
      } else {
        unitId = await db.insert('units', {
          'name': uClean,
          'short_name': uClean,
          'is_synced': 0,
          'sync_action': 'create',
        });
      }
    }

    if (isService == 1) {
      final branch = await getBranch();
      final branchId = branch?.id ?? 1;
      return await db.insert('services', {
        'name': name,
        'service_category_id': categoryId,
        'cost': sellPrice,
        'description': description,
        'duration': 30, // Default duration
        'is_online_visible': isOnlineVisible ? 1 : 0,
        'status': 1,
        'branch_id': branchId,
        'is_synced': 0,
        'sync_action': 'create',
      });
    } else {
      final prefs = await SharedPreferences.getInstance();
      final mainBranch =
          prefs.getInt('current_branch_id') ?? (await getBranch())?.id ?? 1;

      // 2. Insert Product
      int productId = await db.insert('products', {
        'branch_id': mainBranch,
        'name': name,
        'category_id': categoryId,
        'unit_id': unitId,
        'purchase_unit_id': await _localUnitId(db, purchaseUnit),
        'purchase_unit_factor': purchaseUnit == null ? 1 : purchaseUnitFactor,
        'purchase_unit_sell_price':
            purchaseUnit == null ? null : purchaseUnitSellPrice,
        'allows_decimal': allowsDecimal ? 1 : 0,
        'track_serials': trackSerials ? 1 : 0,
        'opening_serial_entries': openingSerialEntries,
        'sell_price': sellPrice,
        'buy_price': buyPrice,
        'sku': sku,
        'barcode': barcode,
        'stock_alert_level': alertLevel,
        'description': description,
        'is_service': 0,
        'status': 'active',
        'is_synced': 0,
        'sync_action': 'create',
        'wholesale_price': wholesalePrice,
      });

      // 3. Insert Stock
      await db.insert('product_stocks', {
        'product_id': productId,
        'quantity': openingStock,
        'branch_id': mainBranch,
        'is_synced': 0,
        'sync_action': 'create',
      });
      return productId;
    }
  }

  // Update single product stock quantity in SQLite
  Future<void> updateSingleProductStock({
    required int localId,
    required double stock,
    int? branchId,
  }) async {
    final db = await database;
    final prefs = await SharedPreferences.getInstance();
    final targetBranch = branchId ?? prefs.getInt('current_branch_id') ?? 1;

    final existing = await db.query(
      'product_stocks',
      where: 'product_id = ? AND branch_id = ?',
      whereArgs: [localId, targetBranch],
    );

    if (existing.isNotEmpty) {
      await db.update(
        'product_stocks',
        {'quantity': stock, 'is_synced': 1},
        where: 'product_id = ? AND branch_id = ?',
        whereArgs: [localId, targetBranch],
      );
    } else {
      await db.insert('product_stocks', {
        'product_id': localId,
        'branch_id': targetBranch,
        'quantity': stock,
        'is_synced': 1,
      }, conflictAlgorithm: ConflictAlgorithm.replace);
    }
  }

  // Update existing inventory item
  Future<void> updateInventoryItem({
    required int localId,
    required String name,
    required String category,
    required double sellPrice,
    required double buyPrice,
    required String sku,
    required String barcode,
    required double alertLevel,
    required String description,
    required bool isOnlineVisible,
    required int isService,
    double? wholesalePrice,
    String? unit,
    String? purchaseUnit,
    double purchaseUnitFactor = 1,
    double? purchaseUnitSellPrice,
    bool allowsDecimal = true,
    bool? trackSerials,
  }) async {
    final db = await database;

    // 1. Get or Create Category
    int categoryId = 0;
    if (category.isNotEmpty) {
      final categoryTable =
          (isService == 1) ? 'service_categories' : 'product_categories';
      final catMaps = await db.query(
        categoryTable,
        where: 'name = ?',
        whereArgs: [category],
      );
      if (catMaps.isNotEmpty) {
        categoryId =
            (catMaps.first['local_id'] as int?) ??
            (catMaps.first['id'] as int?) ??
            0;
      } else {
        categoryId = await db.insert(categoryTable, {
          'name': category,
          'is_synced': 0,
          'sync_action': 'create',
        });
      }
    }

    // Get or Create Unit
    int? unitId;
    if (unit != null && unit.trim().isNotEmpty) {
      final uClean = unit.trim();
      final unitMaps = await db.query(
        'units',
        where: 'name = ? OR short_name = ?',
        whereArgs: [uClean, uClean],
      );
      if (unitMaps.isNotEmpty) {
        unitId =
            (unitMaps.first['local_id'] as int?) ??
            (unitMaps.first['id'] as int?);
      } else {
        unitId = await db.insert('units', {
          'name': uClean,
          'short_name': uClean,
          'is_synced': 0,
          'sync_action': 'create',
        });
      }
    }

    if (isService == 1) {
      await db.update(
        'services',
        {
          'name': name,
          'service_category_id': categoryId,
          'cost': sellPrice,
          'description': description,
          'is_online_visible': isOnlineVisible ? 1 : 0,
          'sync_action': 'update',
          'is_synced': 0,
        },
        where: 'local_id = ?',
        whereArgs: [localId],
      );
    } else {
      final updateData = <String, dynamic>{
        'purchase_unit_id': await _localUnitId(db, purchaseUnit),
        'purchase_unit_factor': purchaseUnit == null ? 1 : purchaseUnitFactor,
        'purchase_unit_sell_price':
            purchaseUnit == null ? null : purchaseUnitSellPrice,
        'allows_decimal': allowsDecimal ? 1 : 0,
        if (trackSerials != null) 'track_serials': trackSerials ? 1 : 0,
        'name': name,
        'category_id': categoryId,
        'sell_price': sellPrice,
        'buy_price': buyPrice,
        'sku': sku,
        'barcode': barcode,
        'stock_alert_level': alertLevel,
        'description': description,
        'is_service': 0,
        'sync_action': 'update',
        'is_synced': 0,
        'wholesale_price': wholesalePrice,
      };
      if (unitId != null) {
        updateData['unit_id'] = unitId;
      }
      await db.update(
        'products',
        updateData,
        where: 'local_id = ?',
        whereArgs: [localId],
      );
    }
  }

  // Delete inventory item
  Future<void> deleteInventoryItem(int localId) async {
    final db = await database;

    // First delete associated stock
    await db.delete(
      'product_stocks',
      where: 'product_id = ?',
      whereArgs: [localId],
    );

    // Then delete the product itself
    await db.delete('products', where: 'local_id = ?', whereArgs: [localId]);
  }

  // Check if a product has associated sales
  Future<bool> hasProductSales(int? remoteId, int? localId) async {
    if (remoteId == null && localId == null) return false;
    final db = await database;
    final List<Map<String, dynamic>> sales = await db.query('sales');
    for (var sale in sales) {
      if (sale['raw_items'] != null) {
        try {
          final List<dynamic> items = json.decode(sale['raw_items'] as String);
          for (var item in items) {
            final pId = item['product_id'];
            final lId = item['local_id'];
            final productId =
                item['productId']; // Sometimes used in AddSalePage
            if (pId != null && (pId == remoteId || pId == localId)) return true;
            if (lId != null && (lId == localId || lId == remoteId)) return true;
            if (productId != null &&
                (productId == remoteId || productId == localId))
              return true;
          }
        } catch (_) {}
      }
    }
    return false;
  }

  // Mark product as successfully synced with the backend
  Future<void> markProductAsSynced(
    int localId,
    int remoteId, {
    String? imagePath,
  }) async {
    final db = await database;
    final Map<String, dynamic> updates = {
      'id': remoteId,
      'is_synced': 1,
      'sync_action': null,
    };
    if (imagePath != null) {
      updates['image'] = imagePath;
    }
    await db.update(
      'products',
      updates,
      where: 'local_id = ?',
      whereArgs: [localId],
    );

    // Also mark the stock as synced if it exists
    await db.update(
      'product_stocks',
      {'is_synced': 1, 'sync_action': null},
      where: 'product_id = ?',
      whereArgs: [localId],
    );
  }

  // Update product online storefront visibility (is_online_visible)
  Future<void> updateProductOnlineStatus({
    required int localId,
    int? remoteId,
    required bool isOnlineVisible,
    bool isService = false,
  }) async {
    final db = await database;
    final val = isOnlineVisible ? 1 : 0;
    final table = isService ? 'services' : 'products';

    await db.update(
      table,
      {'is_online_visible': val, 'sync_action': 'update', 'is_synced': 0},
      where: 'local_id = ?',
      whereArgs: [localId],
    );

    if (remoteId != null && remoteId > 0 && !isService) {
      try {
        final res = await ProductApiService.toggleOnlineStatus(
          remoteId,
          isOnlineVisible,
        );
        if (res.isSuccess) {
          await db.update(
            table,
            {'is_synced': 1, 'sync_action': null},
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        }
      } catch (_) {}
    }
  }

  // Get product description for online storefront
  Future<Map<String, dynamic>?> getProductDescription(
    int localId,
    int? remoteId,
  ) async {
    final db = await database;
    List<Map<String, dynamic>> res = [];
    if (remoteId != null && remoteId > 0) {
      res = await db.query(
        'product_descriptions',
        where: 'product_id = ?',
        whereArgs: [remoteId],
      );
    }
    if (res.isEmpty) {
      res = await db.query(
        'product_descriptions',
        where: 'local_id = ?',
        whereArgs: [localId],
      );
    }
    if (res.isNotEmpty) {
      return res.first;
    }
    return null;
  }

  // Save product description locally and update product table
  Future<void> saveProductDescriptionLocal({
    required int localId,
    int? productId,
    required String title,
    String? shortDescription,
    String? fullDescription,
    String? seoKeywords,
    required bool isOnlineVisible,
    String? specificationsJson,
    String? tagsJson,
  }) async {
    final db = await database;

    final existing = await db.query(
      'product_descriptions',
      where: 'local_id = ? OR (product_id IS NOT NULL AND product_id = ?)',
      whereArgs: [localId, productId ?? -1],
    );

    if (existing.isNotEmpty) {
      await db.update(
        'product_descriptions',
        {
          'title': title,
          'short_description': shortDescription,
          'full_description': fullDescription,
          'seo_keywords': seoKeywords,
          'specifications': specificationsJson,
          'tags': tagsJson,
          'is_online_visible': isOnlineVisible ? 1 : 0,
          'is_synced': 0,
          'sync_action': 'update',
        },
        where: 'local_id = ?',
        whereArgs: [existing.first['local_id']],
      );
    } else {
      await db.insert('product_descriptions', {
        'product_id': productId,
        'title': title,
        'short_description': shortDescription,
        'full_description': fullDescription,
        'seo_keywords': seoKeywords,
        'specifications': specificationsJson,
        'tags': tagsJson,
        'is_online_visible': isOnlineVisible ? 1 : 0,
        'is_active': 1,
        'is_synced': 0,
        'sync_action': 'create',
      });
    }

    await db.update(
      'products',
      {
        'is_online_visible': isOnlineVisible ? 1 : 0,
        'description':
            (shortDescription?.isNotEmpty == true) ? shortDescription : title,
      },
      where: 'local_id = ?',
      whereArgs: [localId],
    );
  }

  // Synchronize a list of products retrieved from the backend into SQLite
  Future<void> syncProductsFromBackend(
    List<dynamic> backendProducts, {
    int? branchId,
    bool purgeMissing = true,
  }) {
    // Keep snapshots in order while allowing other database operations between batches.
    final operation = _productSyncTail.then(
      (_) => _syncProductsFromBackend(
        backendProducts,
        branchId: branchId,
        purgeMissing: purgeMissing,
      ),
    );
    // A failed snapshot must not prevent subsequent sync attempts.
    _productSyncTail = operation.then<void>(
      (_) {},
      onError: (Object error, StackTrace stack) {},
    );
    return operation;
  }

  Future<void> _syncProductsFromBackend(
    List<dynamic> backendProducts, {
    int? branchId,
    required bool purgeMissing,
  }) async {
    final db = await database;

    await db.transaction((txn) async {
      // 0. Clean up any historical orphan/duplicate stock rows in product_stocks table
      await txn.execute('''
        DELETE FROM product_stocks 
        WHERE local_id NOT IN (
          SELECT MAX(local_id) 
          FROM product_stocks 
          GROUP BY product_id, COALESCE(branch_id, 1)
        )
      ''');

      // 0b. Deduplicate existing local products by ID to fix historical duplicates
      final idDuplicates = await txn.rawQuery('''
        SELECT id, COUNT(*) as cnt FROM products WHERE id IS NOT NULL AND id > 0 GROUP BY id HAVING cnt > 1
      ''');
      for (var dup in idDuplicates) {
        final remoteId = dup['id'] as int;
        final list = await txn.query(
          'products',
          where: 'id = ?',
          orderBy: 'local_id DESC',
          whereArgs: [remoteId],
        );
        if (list.length > 1) {
          for (var i = 1; i < list.length; i++) {
            final dropLocalId = list[i]['local_id'] as int;
            await txn.delete(
              'product_stocks',
              where: 'product_id = ?',
              whereArgs: [dropLocalId],
            );
            await txn.delete(
              'products',
              where: 'local_id = ?',
              whereArgs: [dropLocalId],
            );
          }
        }
      }

      final Set<int> remoteIds = {};
      for (var product in backendProducts) {
        if (product is Map && product['id'] != null) {
          final intId = int.tryParse(product['id'].toString());
          if (intId != null) remoteIds.add(intId);
        }
      }

      if (purgeMissing) {
        final localSyncedProducts = await txn.query(
          'products',
          where:
              branchId != null
                  ? 'is_synced = 1 AND id IS NOT NULL AND branch_id = ?'
                  : 'is_synced = 1 AND id IS NOT NULL',
          whereArgs: branchId != null ? [branchId] : null,
        );
        for (var localProd in localSyncedProducts) {
          final remoteId = int.tryParse(localProd['id']?.toString() ?? '');
          final localId = int.tryParse(localProd['local_id']?.toString() ?? '');
          if (remoteId != null && !remoteIds.contains(remoteId)) {
            if (localId != null) {
              if (branchId != null) {
                await txn.delete(
                  'product_stocks',
                  where: 'product_id = ? AND branch_id = ?',
                  whereArgs: [localId, branchId],
                );
                final remainingStocks = await txn.query(
                  'product_stocks',
                  where: 'product_id = ?',
                  whereArgs: [localId],
                );
                if (remainingStocks.isEmpty) {
                  await txn.delete(
                    'products',
                    where: 'local_id = ?',
                    whereArgs: [localId],
                  );
                }
              } else {
                await txn.delete(
                  'product_stocks',
                  where: 'product_id = ?',
                  whereArgs: [localId],
                );
                await txn.delete(
                  'products',
                  where: 'local_id = ?',
                  whereArgs: [localId],
                );
              }
            }
          }
        }
      }
    });

    const batchSize = 50;
    for (var offset = 0; offset < backendProducts.length; offset += batchSize) {
      final products = backendProducts.sublist(
        offset,
        math.min(offset + batchSize, backendProducts.length),
      );
      await db.transaction((txn) async {
        for (var product in products) {
          if (product is! Map) continue;
          final remoteProductId = int.tryParse(product['id']?.toString() ?? '');
          final status = product['status']?.toString() ?? 'active';

          if (status == 'inactive' || status == 'deleted') {
            if (remoteProductId != null) {
              final localProds = await txn.query(
                'products',
                where: 'id = ?',
                whereArgs: [remoteProductId],
              );
              for (var lp in localProds) {
                final lId = int.tryParse(lp['local_id']?.toString() ?? '');
                if (lId != null) {
                  await txn.delete(
                    'product_stocks',
                    where: 'product_id = ?',
                    whereArgs: [lId],
                  );
                  await txn.delete(
                    'products',
                    where: 'local_id = ?',
                    whereArgs: [lId],
                  );
                }
              }
            }
            continue;
          }

          final name = product['name']?.toString() ?? '';
          final sku = product['sku']?.toString() ?? '';
          final barcode = product['barcode']?.toString() ?? '';
          final buyPrice =
              double.tryParse(
                product['active_batch_buy_price']?.toString() ??
                    product['buy_price']?.toString() ??
                    product['average_buy_price']?.toString() ??
                    '',
              ) ??
              0.0;
          final sellPrice =
              double.tryParse(product['sell_price']?.toString() ?? '') ?? 0.0;
          final stockAlertLevel =
              double.tryParse(product['stock_alert_level']?.toString() ?? '') ??
              10.0;
          final imagePath = product['image']?.toString();
          final description = product['description']?.toString() ?? '';
          final isService =
              (product['is_service'] == 1 || product['is_service'] == true)
                  ? 1
                  : 0;
          final productBranchId =
              int.tryParse(product['branch_id']?.toString() ?? '') ?? branchId;
          final bool isOnlineVis =
              product['is_online_visible'] == 1 ||
              product['is_online_visible'] == true ||
              (product['descriptions'] is List &&
                  (product['descriptions'] as List).isNotEmpty &&
                  ((product['descriptions'][0]['is_online_visible'] == 1 ||
                      product['descriptions'][0]['is_online_visible'] ==
                          true)));
          final int isOnlineVisibleVal = isOnlineVis ? 1 : 0;

          // 1. Handle Category Mapping (Returns local_id of Category)
          int categoryId = 0;
          final categoryData = product['category'];
          final rawCatId =
              product['category_id'] != null
                  ? int.tryParse(product['category_id'].toString())
                  : null;
          String catName = '';
          int? remoteCatId = rawCatId;

          if (categoryData is Map) {
            catName = categoryData['name']?.toString() ?? '';
            remoteCatId =
                int.tryParse(categoryData['id']?.toString() ?? '') ?? rawCatId;
          } else if (categoryData != null) {
            catName = categoryData.toString();
          } else if (product['category_name'] != null) {
            catName = product['category_name'].toString();
          }

          if (remoteCatId != null || catName.isNotEmpty) {
            List<Map<String, dynamic>> catMaps = [];
            if (remoteCatId != null) {
              catMaps = await txn.query(
                'product_categories',
                where: 'id = ?',
                whereArgs: [remoteCatId],
              );
            }
            if (catMaps.isEmpty && catName.isNotEmpty) {
              catMaps = await txn.query(
                'product_categories',
                where: 'name = ?',
                whereArgs: [catName],
              );
            }

            if (catMaps.isNotEmpty) {
              categoryId =
                  int.tryParse(catMaps.first['local_id']?.toString() ?? '') ?? 0;
              if (remoteCatId != null && categoryId > 0) {
                await txn.update(
                  'product_categories',
                  {'id': remoteCatId, 'is_synced': 1, 'sync_action': null},
                  where: 'local_id = ?',
                  whereArgs: [categoryId],
                );
              }
            } else if (catName.isNotEmpty) {
              categoryId = await txn.insert('product_categories', {
                'id': remoteCatId,
                'name': catName,
                'is_synced': 1,
                'sync_action': null,
              });
            }
          }

          // 2. Handle Unit Mapping (Returns local_id of Unit)
          int? unitId;
          final unitData = product['unit'];
          String unitName = '';
          String unitShort = '';
          int? remoteUnitId;

          if (unitData is Map) {
            unitName =
                unitData['name']?.toString() ??
                unitData['short_name']?.toString() ??
                '';
            unitShort = unitData['short_name']?.toString() ?? unitName;
            remoteUnitId = int.tryParse(unitData['id']?.toString() ?? '');
          } else if (unitData != null) {
            unitName = unitData.toString();
            unitShort = unitName;
          } else if (product['unit_name'] != null) {
            unitName = product['unit_name'].toString();
            unitShort = unitName;
          }

          if (remoteUnitId != null || unitName.isNotEmpty) {
            List<Map<String, dynamic>> unitMaps = [];
            if (remoteUnitId != null) {
              unitMaps = await txn.query(
                'units',
                where: 'id = ?',
                whereArgs: [remoteUnitId],
              );
            }
            if (unitMaps.isEmpty && unitName.isNotEmpty) {
              unitMaps = await txn.query(
                'units',
                where: 'name = ? OR short_name = ?',
                whereArgs: [unitName, unitShort],
              );
            }

            if (unitMaps.isNotEmpty) {
              unitId = int.tryParse(
                unitMaps.first['local_id']?.toString() ?? '',
              );
              if (remoteUnitId != null && unitId != null) {
                await txn.update(
                  'units',
                  {'id': remoteUnitId, 'is_synced': 1},
                  where: 'local_id = ?',
                  whereArgs: [unitId],
                );
              }
            } else if (unitName.isNotEmpty) {
              unitId = await txn.insert('units', {
                'id': remoteUnitId,
                'name': unitName,
                'short_name': unitShort,
                'is_synced': 1,
              });
            }
          }

          // 3. Match Product strictly by backend id = ?, fallback to SKU/barcode/Name for unsynced local products
          List<Map<String, dynamic>> productMaps = [];
          if (remoteProductId != null) {
            productMaps = await txn.query(
              'products',
              where: 'id = ?',
              whereArgs: [remoteProductId],
            );
          }
          if (productMaps.isEmpty && sku.isNotEmpty && sku != 'N/A') {
            productMaps = await txn.query(
              'products',
              where: 'LOWER(sku) = ? AND (id IS NULL OR id = 0)',
              whereArgs: [sku.toLowerCase()],
            );
          }
          if (productMaps.isEmpty && barcode.isNotEmpty && barcode != 'N/A') {
            productMaps = await txn.query(
              'products',
              where: 'barcode = ? AND (id IS NULL OR id = 0)',
              whereArgs: [barcode],
            );
          }
          if (productMaps.isEmpty && name.isNotEmpty) {
            productMaps = await txn.query(
              'products',
              where: 'LOWER(name) = ? AND (id IS NULL OR id = 0)',
              whereArgs: [name.toLowerCase()],
            );
          }

          int localId;
          if (productMaps.isNotEmpty) {
            localId = int.parse(productMaps.first['local_id'].toString());
            final isLocalUnsyncedEdit =
                productMaps.first['is_synced'] == 0 &&
                productMaps.first['id'] != null &&
                productMaps.first['sync_action'] == 'update';

            // Delete extra duplicate fallback matches if any
            if (productMaps.length > 1) {
              for (var i = 1; i < productMaps.length; i++) {
                final dupLocalId = int.parse(
                  productMaps[i]['local_id'].toString(),
                );
                await txn.delete(
                  'product_stocks',
                  where: 'product_id = ?',
                  whereArgs: [dupLocalId],
                );
                await txn.delete(
                  'products',
                  where: 'local_id = ?',
                  whereArgs: [dupLocalId],
                );
              }
            }

            final updateData = <String, dynamic>{
              'id': remoteProductId,
              'category_id': categoryId,
              'unit_id': unitId,
              'status': status,
            };

            if (!isLocalUnsyncedEdit) {
              updateData['name'] = name;
              updateData['sku'] = sku;
              updateData['barcode'] = barcode;
              updateData['buy_price'] = buyPrice;
              updateData['sell_price'] = sellPrice;
              updateData['stock_alert_level'] = stockAlertLevel;
              updateData['image'] = imagePath;
              updateData['description'] = description;
              updateData['is_service'] = isService;
              updateData['branch_id'] = productBranchId;
              updateData['is_online_visible'] = isOnlineVisibleVal;
              updateData['track_serials'] = (product['track_serials'] == true || product['track_serials'] == 1) ? 1 : 0;
              updateData['is_synced'] = 1;
              updateData['sync_action'] = null;
            }

            await txn.update(
              'products',
              updateData,
              where: 'local_id = ?',
              whereArgs: [localId],
            );
          } else {
            localId = await txn.insert('products', {
              'id': remoteProductId,
              'branch_id': productBranchId,
              'category_id': categoryId,
              'unit_id': unitId,
              'name': name,
              'sku': sku,
              'barcode': barcode,
              'buy_price': buyPrice,
              'sell_price': sellPrice,
              'stock_alert_level': stockAlertLevel,
              'image': imagePath,
              'description': description,
              'is_service': isService,
              'is_online_visible': isOnlineVisibleVal,
              'track_serials': (product['track_serials'] == true || product['track_serials'] == 1) ? 1 : 0,
              'status': status,
              'is_synced': 1,
              'sync_action': null,
            });
          }

          final savedProduct = await txn.query(
            'products',
            where: 'local_id = ?',
            whereArgs: [localId],
          );
          if (savedProduct.first['is_synced'] == 1) {
            await txn.update(
              'products',
              {
                'purchase_unit_id': await _cachePurchaseUnit(txn, product),
                'purchase_unit_factor':
                    double.tryParse(
                      product['purchase_unit_factor']?.toString() ?? '',
                    ) ??
                    1,
                'purchase_unit_sell_price': double.tryParse(
                  product['purchase_unit_sell_price']?.toString() ?? '',
                ),
                'allows_decimal':
                    product['allows_decimal'] == false ||
                            product['allows_decimal'] == 0
                        ? 0
                        : 1,
              },
              where: 'local_id = ?',
              whereArgs: [localId],
            );
          }

          // 4. Handle Stock Synchronization strictly for localId
          if (isService == 0) {
            final stocksList = product['stocks'] ?? product['product_stocks'];
            final singleStock = double.tryParse(
              product['stock']?.toString() ??
                  product['quantity']?.toString() ??
                  product['available_stock']?.toString() ??
                  product['current_stock']?.toString() ??
                  '',
            );

            // Wipe ONLY stock rows for THIS product_id = localId
            await txn.delete(
              'product_stocks',
              where: 'product_id = ?',
              whereArgs: [localId],
            );

            // Insert fresh backend stock data (aggregating multiple rows per branch to match Web SUM(quantity))
            if (stocksList is List && stocksList.isNotEmpty) {
              final Map<int, Map<String, dynamic>> aggregatedByBranch = {};
              for (var stockItem in stocksList) {
                if (stockItem is! Map) continue;
                final stockBranchId =
                    int.tryParse(stockItem['branch_id']?.toString() ?? '') ??
                    productBranchId ??
                    branchId ??
                    1;
                final stockQty =
                    double.tryParse(
                      stockItem['quantity']?.toString() ??
                          stockItem['stock']?.toString() ??
                          stockItem['available_stock']?.toString() ??
                          '',
                    ) ??
                    0.0;
                final averageCost =
                    double.tryParse(
                      stockItem['average_cost']?.toString() ?? '',
                    ) ??
                    buyPrice;
                final stockRemoteId = int.tryParse(
                  stockItem['id']?.toString() ?? '',
                );

                if (aggregatedByBranch.containsKey(stockBranchId)) {
                  final existing = aggregatedByBranch[stockBranchId]!;
                  existing['quantity'] =
                      (existing['quantity'] as double) + stockQty;
                  if (stockRemoteId != null && existing['id'] == null) {
                    existing['id'] = stockRemoteId;
                  }
                  if (averageCost > 0) {
                    existing['average_cost'] = averageCost;
                  }
                } else {
                  aggregatedByBranch[stockBranchId] = {
                    'id': stockRemoteId,
                    'product_id': localId,
                    'branch_id': stockBranchId,
                    'quantity': stockQty,
                    'average_cost': averageCost,
                    'is_synced': 1,
                    'sync_action': null,
                  };
                }
              }

              for (final entry in aggregatedByBranch.values) {
                await txn.insert(
                  'product_stocks',
                  entry,
                  conflictAlgorithm: ConflictAlgorithm.replace,
                );
              }
            } else if (singleStock != null) {
              await txn.insert('product_stocks', {
                'product_id': localId,
                'branch_id': branchId ?? productBranchId ?? 1,
                'quantity': singleStock,
                'average_cost': buyPrice,
                'is_synced': 1,
                'sync_action': null,
              }, conflictAlgorithm: ConflictAlgorithm.replace);
            } else {
              await txn.insert('product_stocks', {
                'product_id': localId,
                'branch_id': productBranchId ?? branchId ?? 1,
                'quantity': 0.0,
                'average_cost': buyPrice,
                'is_synced': 1,
                'sync_action': null,
              }, conflictAlgorithm: ConflictAlgorithm.replace);
            }
          }
        }
      });
      // Yield to UI reads and other queued operations before taking the next lock.
      await Future<void>.delayed(Duration.zero);
    }
  }

  // Fetch products from local SQLite that are not yet synced (is_synced = 0)
  Future<List<Map<String, dynamic>>> getUnsyncedProducts() async {
    final db = await database;
    final List<Map<String, dynamic>> result = await db.rawQuery('''
      SELECT 
        p.local_id,
        p.id, p.branch_id, p.unit_id, p.purchase_unit_id, p.purchase_unit_factor, p.purchase_unit_sell_price, p.allows_decimal,
        p.track_serials, p.opening_serial_entries,
        p.name,
        p.sku,
        p.barcode,
        p.sell_price,
        p.buy_price,
        p.stock_alert_level,
        p.description,
        p.image,
        p.is_service,
        p.sync_action,
        CASE WHEN p.is_service = 1 THEN sc.name ELSE c.name END as category,
        COALESCE(s.quantity, 0) as stock
      FROM products p
      LEFT JOIN product_categories c ON p.is_service = 0 AND (p.category_id = c.id OR p.category_id = c.local_id)
      LEFT JOIN service_categories sc ON p.is_service = 1 AND (p.category_id = sc.id OR p.category_id = sc.local_id)
      LEFT JOIN product_stocks s ON p.id = s.product_id OR p.local_id = s.product_id
      WHERE p.is_synced = 0
    ''');
    return result;
  }

  // Synchronize product categories retrieved from the backend
  Future<void> syncProductCategoriesFromBackend(
    List<dynamic> backendCategories,
  ) async {
    final db = await database;
    await db.transaction((txn) async {
      for (var cat in backendCategories) {
        final remoteId = cat['id'] as int?;
        final name = cat['name']?.toString() ?? '';
        final description = cat['description']?.toString() ?? '';
        final status = cat['status']?.toString() ?? 'active';
        final businessId = cat['business_id'] as int?;

        final maps = await txn.query(
          'product_categories',
          where: 'id = ? OR name = ?',
          whereArgs: [remoteId, name],
        );
        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'product_categories',
            {
              'id': remoteId,
              'business_id': businessId,
              'name': name,
              'description': description,
              'status': status,
              'is_synced': 1,
              'sync_action': null,
            },
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert('product_categories', {
            'id': remoteId,
            'business_id': businessId,
            'name': name,
            'description': description,
            'status': status,
            'is_synced': 1,
            'sync_action': null,
          });
        }
      }
    });
  }

  // Synchronize service categories retrieved from the backend
  Future<void> syncServiceCategoriesFromBackend(
    List<dynamic> backendServiceCategories,
  ) async {
    final db = await database;
    await db.transaction((txn) async {
      for (var cat in backendServiceCategories) {
        final remoteId = cat['id'] as int?;
        final name = cat['name']?.toString() ?? '';
        final businessId = cat['business_id'] as int?;

        final maps = await txn.query(
          'service_categories',
          where: 'id = ? OR name = ?',
          whereArgs: [remoteId, name],
        );
        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'service_categories',
            {
              'id': remoteId,
              'business_id': businessId,
              'name': name,
              'is_synced': 1,
              'sync_action': null,
            },
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert('service_categories', {
            'id': remoteId,
            'business_id': businessId,
            'name': name,
            'is_synced': 1,
            'sync_action': null,
          });
        }
      }
    });
  }

  // Query SQLite to calculate actual dashboard statistics
  Future<Map<String, dynamic>> getDashboardStats({
    int? branchId,
    String? topSellingPeriod = 'This Month',
  }) async {
    final db = await database;

    // Total stock items (directly using getInventoryItems so Dashboard and Inventory Page are 100% in sync)
    final inventoryItems = await getInventoryItems(branchId: branchId);
    final totalProducts = inventoryItems.length;

    int lowStockCount = 0;
    int outOfStockCount = 0;
    final List<Map<String, dynamic>> lowStockCandidates = [];

    for (final item in inventoryItems) {
      final stock = (item['stock'] as num?)?.toDouble() ?? 0.0;
      final alertLevel =
          (item['stock_alert_level'] as num?)?.toDouble() ?? 10.0;
      if (stock <= 0) {
        outOfStockCount++;
        lowStockCount++;
        lowStockCandidates.add({
          'name': item['name']?.toString() ?? 'Item',
          'current_stock': stock.toInt(),
          'min_stock': alertLevel.toInt(),
          'status': 'Out of Stock',
        });
      } else if (stock <= alertLevel) {
        lowStockCount++;
        lowStockCandidates.add({
          'name': item['name']?.toString() ?? 'Item',
          'current_stock': stock.toInt(),
          'min_stock': alertLevel.toInt(),
          'status': 'Low Stock',
        });
      }
    }

    lowStockCandidates.sort((a, b) =>
        (a['current_stock'] as num).compareTo(b['current_stock'] as num));
    final List<Map<String, dynamic>> lowStockItemsList =
        lowStockCandidates.take(5).toList();

    // Branches
    final branchesResult = await db.rawQuery(
      'SELECT COUNT(*) as count FROM branches',
    );
    final branchCount = branchesResult.first['count'] as int? ?? 0;

    // Product Categories
    final categoriesResult = await db.rawQuery(
      'SELECT COUNT(*) as count FROM product_categories',
    );
    final categoryCount = categoriesResult.first['count'] as int? ?? 0;

    // Service Categories
    final serviceCatResult = await db.rawQuery(
      'SELECT COUNT(*) as count FROM service_categories',
    );
    final serviceCategoryCount = serviceCatResult.first['count'] as int? ?? 0;

    // Total Services
    final totalServicesResult = await db.rawQuery(
      'SELECT COUNT(*) as count FROM services',
    );
    final totalServices = totalServicesResult.first['count'] as int? ?? 0;

    // Total Service Records
    final totalServiceRecordsResult = await db.rawQuery(
      'SELECT COUNT(*) as count FROM service_records',
    );
    final totalServiceRecords =
        totalServiceRecordsResult.first['count'] as int? ?? 0;

    // Calculate Today's, Yesterday's, and Weekly Sales from SQLite
    double todayRevenue = 0.0;
    int todayOrdersCount = 0;
    double yesterdayRevenue = 0.0;
    List<double> weeklySales = List.filled(7, 0.0);
    List<Map<String, dynamic>> localActivities = [];

    final salesTableExistsResult = await db.rawQuery(
      "SELECT name FROM sqlite_master WHERE type='table' AND name='sales'",
    );

    List<Map<String, dynamic>> salesList = [];
    if (salesTableExistsResult.isNotEmpty) {
      final rawSalesList =
          branchId != null
              ? await db.query(
                'sales',
                where: 'branch_id = ?',
                whereArgs: [branchId],
              )
              : await db.query('sales');
      salesList =
          rawSalesList
              .where((sale) => !_isProformaSale(sale) && !_isReturnedSale(sale))
              .toList();
      final now = DateTime.now();
      final todayStr =
          "${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}";
      final yesterday = now.subtract(const Duration(days: 1));
      final yesterdayStr =
          "${yesterday.year}-${yesterday.month.toString().padLeft(2, '0')}-${yesterday.day.toString().padLeft(2, '0')}";

      final startOfWeek = DateTime(
        now.year,
        now.month,
        now.day,
      ).subtract(Duration(days: now.weekday - 1));

      for (var sale in salesList) {
        final saleDateStr =
            (sale['sale_date']?.toString().isNotEmpty == true
                ? sale['sale_date']?.toString()
                : sale['created_at']?.toString()) ??
            '';
        if (saleDateStr.isNotEmpty) {
          double saleTotal =
              double.tryParse(sale['total']?.toString() ?? '') ?? 0.0;

          try {
            final parsedDate = ThemeHelper.parseDateSafely(saleDateStr);

            // Today
            if (parsedDate.year == now.year &&
                parsedDate.month == now.month &&
                parsedDate.day == now.day) {
              todayRevenue += saleTotal;
              todayOrdersCount++;
            }
            // Yesterday
            else if (parsedDate.year == yesterday.year &&
                parsedDate.month == yesterday.month &&
                parsedDate.day == yesterday.day) {
              yesterdayRevenue += saleTotal;
            }

            // Weekly
            final parsedDayOnly = DateTime(
              parsedDate.year,
              parsedDate.month,
              parsedDate.day,
            );
            final difference = parsedDayOnly.difference(startOfWeek).inDays;
            if (difference >= 0 && difference < 7) {
              weeklySales[difference] += saleTotal;
            }
          } catch (_) {
            if (saleDateStr.startsWith(todayStr)) {
              todayRevenue += saleTotal;
              todayOrdersCount++;
            } else if (saleDateStr.startsWith(yesterdayStr)) {
              yesterdayRevenue += saleTotal;
            }
          }
        }
      }

      // Map local recent sales activities
      var sortedSales = List<Map<String, dynamic>>.from(salesList);
      sortedSales.sort((a, b) {
        final aDate =
            a['created_at']?.toString() ?? a['sale_date']?.toString() ?? '';
        final bDate =
            b['created_at']?.toString() ?? b['sale_date']?.toString() ?? '';
        return bDate.compareTo(aDate);
      });

      final NumberFormat formatter = NumberFormat('#,###');
      for (var sale in sortedSales.take(5)) {
        final createdAtStr = sale['created_at']?.toString() ?? '';
        final saleDateStr = sale['sale_date']?.toString() ?? '';
        final dateToParse =
            createdAtStr.isNotEmpty ? createdAtStr : saleDateStr;
        DateTime? parsedDate;
        if (dateToParse.isNotEmpty) {
          try {
            parsedDate = ThemeHelper.parseDateSafely(dateToParse);
          } catch (_) {}
        }
        localActivities.add({
          'type': 'sale',
          'dateTime': parsedDate ?? DateTime.now(),
          'title': 'Sale completed',
          'subtitle':
              'Order #${sale['id'] ?? sale['local_id'] ?? ''} • ${sale['customer_name'] ?? 'Walk-in'}',
          'amountText':
              'TZS ${formatter.format(double.tryParse(sale['total']?.toString() ?? '') ?? 0.0)}',
        });
      }
    }

    // Customers Count
    int totalCustomers = 0;
    final customersTableResult = await db.rawQuery(
      "SELECT name FROM sqlite_master WHERE type='table' AND name='customers'",
    );
    if (customersTableResult.isNotEmpty) {
      final custRes = await db.rawQuery(
        'SELECT COUNT(*) as count FROM customers',
      );
      totalCustomers = custRes.first['count'] as int? ?? 0;
    }

    // Top selling products list (top 5) from sales raw_items JSON
    Map<String, Map<String, dynamic>> topProductsMap = {};

    // 1. Build product ID -> Name map from in-memory inventoryItems
    Map<String, String> productIdToNameMap = {};
    for (final p in inventoryItems) {
      final pName = p['name']?.toString() ?? '';
      if (pName.isNotEmpty) {
        if (p['id'] != null) productIdToNameMap[p['id'].toString()] = pName;
        if (p['local_id'] != null) {
          productIdToNameMap[p['local_id'].toString()] = pName;
        }
      }
    }

    if (salesList.isNotEmpty) {
      for (var saleRow in salesList) {
        if (topSellingPeriod != null && topSellingPeriod != 'All Time') {
          final saleDateStr =
              (saleRow['sale_date']?.toString().isNotEmpty == true
                  ? saleRow['sale_date']?.toString()
                  : saleRow['created_at']?.toString()) ??
              '';
          if (saleDateStr.isNotEmpty) {
            try {
              final parsedDate = ThemeHelper.parseDateSafely(saleDateStr);
              final now = DateTime.now();
              if (topSellingPeriod == 'This Month') {
                if (parsedDate.year != now.year ||
                    parsedDate.month != now.month)
                  continue;
              } else if (topSellingPeriod == 'This Week') {
                final startOfWeek = DateTime(
                  now.year,
                  now.month,
                  now.day,
                ).subtract(Duration(days: now.weekday - 1));
                if (parsedDate.isBefore(startOfWeek)) continue;
              } else if (topSellingPeriod == 'This Year') {
                if (parsedDate.year != now.year) continue;
              }
            } catch (_) {}
          }
        }

        final rawItemsStr = saleRow['raw_items']?.toString() ?? '';
        if (rawItemsStr.isNotEmpty) {
          try {
            final List<dynamic> decodedItems = jsonDecode(rawItemsStr);
            for (var item in decodedItems) {
              if (item is Map) {
                final prodId =
                    item['product_id']?.toString() ??
                    item['id']?.toString() ??
                    item['service_id']?.toString();
                String name = 'Item';

                if (item['product'] != null &&
                    item['product'] is Map &&
                    item['product']['name'] != null) {
                  name = item['product']['name'].toString();
                } else if (item['name'] != null &&
                    item['name'].toString().trim().isNotEmpty &&
                    item['name'].toString() != 'Item') {
                  name = item['name'].toString();
                } else if (item['product_name'] != null &&
                    item['product_name'].toString().trim().isNotEmpty) {
                  name = item['product_name'].toString();
                } else if (item['title'] != null &&
                    item['title'].toString().trim().isNotEmpty) {
                  name = item['title'].toString();
                } else if (item['item_name'] != null &&
                    item['item_name'].toString().trim().isNotEmpty) {
                  name = item['item_name'].toString();
                } else if (prodId != null &&
                    productIdToNameMap.containsKey(prodId)) {
                  name = productIdToNameMap[prodId]!;
                }

                final qty =
                    (item['quantity'] as num?)?.toInt() ??
                    (item['qty'] as num?)?.toInt() ??
                    1;
                final price =
                    (item['price'] as num?)?.toDouble() ??
                    (item['unit_price'] as num?)?.toDouble() ??
                    (item['selling_price'] as num?)?.toDouble() ??
                    0.0;
                final subtotal =
                    (item['total'] as num?)?.toDouble() ??
                    (item['subtotal'] as num?)?.toDouble() ??
                    (qty * price);

                if (!topProductsMap.containsKey(name)) {
                  topProductsMap[name] = {
                    'name': name,
                    'sold': 0,
                    'revenue': 0.0,
                  };
                }
                topProductsMap[name]!['sold'] =
                    (topProductsMap[name]!['sold'] as int) + qty;
                topProductsMap[name]!['revenue'] =
                    (topProductsMap[name]!['revenue'] as double) + subtotal;
              }
            }
          } catch (_) {}
        }
      }
    }

    List<Map<String, dynamic>> topSellingProductsList =
        topProductsMap.values.toList();
    topSellingProductsList.sort(
      (a, b) => (b['sold'] as int).compareTo(a['sold'] as int),
    );

    // Fallback: If no top selling products mapped from raw sales items, list top active products from products table
    if (topSellingProductsList.isEmpty) {
      try {
        final fallbackProducts = await db.rawQuery('''
          SELECT p.name, COALESCE(p.sell_price, 0) as price FROM products p
          WHERE p.is_service = 0
          ORDER BY p.local_id DESC
          LIMIT 5
        ''');
        topSellingProductsList =
            fallbackProducts.map((p) {
              final pName = p['name']?.toString() ?? 'Product';
              final pPrice = (p['price'] as num?)?.toDouble() ?? 0.0;
              return {'name': pName, 'sold': 1, 'revenue': pPrice};
            }).toList();
      } catch (_) {}
    }

    if (topSellingProductsList.length > 5) {
      topSellingProductsList = topSellingProductsList.sublist(0, 5);
    }

    return {
      'totalProducts': totalProducts,
      'lowStockCount': lowStockCount,
      'outOfStockCount': outOfStockCount,
      'branchCount': branchCount,
      'categoryCount': categoryCount,
      'serviceCategoryCount': serviceCategoryCount,
      'totalServices': totalServices,
      'totalServiceRecords': totalServiceRecords,
      'todayRevenue': todayRevenue,
      'todayOrdersCount': todayOrdersCount,
      'yesterdayRevenue': yesterdayRevenue,
      'weeklySales': weeklySales,
      'recentActivity': localActivities,
      'totalCustomers': totalCustomers,
      'lowStockItemsList': lowStockItemsList,
      'topSellingProductsList': topSellingProductsList,
    };
  }

  // Get product categories
  Future<List<Map<String, dynamic>>> getProductCategories() async {
    final db = await database;
    return await db.query(
      'product_categories',
      columns: ['id', 'local_id', 'name'],
    );
  }

  // Get service categories
  Future<List<Map<String, dynamic>>> getServiceCategories() async {
    final db = await database;
    return await db.query(
      'service_categories',
      columns: ['id', 'local_id', 'name'],
    );
  }

  // Save product category locally
  Future<int> saveProductCategoryLocally({
    required String name,
    int? remoteId,
  }) async {
    final db = await database;
    final maps = await db.query(
      'product_categories',
      where: 'name = ?',
      whereArgs: [name],
    );
    if (maps.isNotEmpty) {
      final localId = maps.first['local_id'] as int;
      if (remoteId != null) {
        await db.update(
          'product_categories',
          {'id': remoteId, 'is_synced': 1, 'sync_action': null},
          where: 'local_id = ?',
          whereArgs: [localId],
        );
      }
      return localId;
    } else {
      return await db.insert('product_categories', {
        'id': remoteId,
        'name': name,
        'is_synced': remoteId != null ? 1 : 0,
        'sync_action': remoteId != null ? null : 'create',
      });
    }
  }

  // Save service category locally
  Future<int> saveServiceCategoryLocally({
    required String name,
    int? remoteId,
  }) async {
    final db = await database;
    final maps = await db.query(
      'service_categories',
      where: 'name = ?',
      whereArgs: [name],
    );
    if (maps.isNotEmpty) {
      final localId = maps.first['local_id'] as int;
      if (remoteId != null) {
        await db.update(
          'service_categories',
          {'id': remoteId, 'is_synced': 1, 'sync_action': null},
          where: 'local_id = ?',
          whereArgs: [localId],
        );
      }
      return localId;
    } else {
      return await db.insert('service_categories', {
        'id': remoteId,
        'name': name,
        'is_synced': remoteId != null ? 1 : 0,
        'sync_action': remoteId != null ? null : 'create',
      });
    }
  }

  // Get all units
  Future<List<Map<String, dynamic>>> getUnits() async {
    final db = await database;
    return await db.query(
      'units',
      columns: ['id', 'local_id', 'name', 'short_name'],
    );
  }

  // Save a unit locally
  Future<int> saveUnitLocally({
    required String name,
    required String shortName,
    int? remoteId,
  }) async {
    final db = await database;
    final maps = await db.query('units', where: 'name = ?', whereArgs: [name]);
    if (maps.isNotEmpty) {
      final localId = maps.first['local_id'] as int;
      if (remoteId != null) {
        await db.update(
          'units',
          {
            'id': remoteId,
            'name': name,
            'short_name': shortName,
            'is_synced': 1,
            'sync_action': null,
          },
          where: 'local_id = ?',
          whereArgs: [localId],
        );
      }
      return localId;
    } else {
      return await db.insert('units', {
        'id': remoteId,
        'name': name,
        'short_name': shortName,
        'is_synced': remoteId != null ? 1 : 0,
        'sync_action': remoteId != null ? null : 'create',
      });
    }
  }

  // Synchronize units retrieved from the backend
  Future<void> syncUnitsFromBackend(List<dynamic> backendUnits) async {
    final db = await database;
    await db.transaction((txn) async {
      for (var unit in backendUnits) {
        final remoteId = unit['id'] as int?;
        final name = unit['name']?.toString() ?? '';
        final shortName = unit['short_name']?.toString() ?? '';

        final maps = await txn.query(
          'units',
          where: 'id = ? OR name = ?',
          whereArgs: [remoteId, name],
        );
        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'units',
            {
              'id': remoteId,
              'name': name,
              'short_name': shortName,
              'is_synced': 1,
              'sync_action': null,
            },
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert('units', {
            'id': remoteId,
            'name': name,
            'short_name': shortName,
            'is_synced': 1,
            'sync_action': null,
          });
        }
      }
    });
  }

  // Update local stock quantity
  Future<void> updateLocalStock(
    int productLocalId,
    double quantity,
    String type, {
    int? branchId,
    DatabaseExecutor? executor,
    bool serverConfirmed = false,
  }) async {
    final db = executor ?? await database;
    int activeBranchId = branchId ?? 1;
    if (branchId == null) {
      final prefs = await SharedPreferences.getInstance();
      activeBranchId =
          prefs.getInt('current_branch_id') ?? (await getBranch())?.id ?? 1;
    }

    final pCheck = await db.query(
      'products',
      where: 'local_id = ?',
      whereArgs: [productLocalId],
      limit: 1,
    );

    if (pCheck.isEmpty) {
      return;
    }

    final pLocalId = pCheck.first['local_id'] as int;

    final maps = await db.query(
      'product_stocks',
      where: 'product_id = ? AND branch_id = ?',
      whereArgs: [pLocalId, activeBranchId],
    );

    if (maps.isNotEmpty) {
      final double currentQty = (maps.first['quantity'] as num).toDouble();
      final double newQty =
          type == 'add' ? currentQty + quantity : currentQty - quantity;
      await db.update(
        'product_stocks',
        {'quantity': newQty, if (!serverConfirmed) ...{'is_synced': 0, 'sync_action': 'update'}},
        where: 'local_id = ?',
        whereArgs: [maps.first['local_id']],
      );
    } else {
      await db.insert('product_stocks', {
        'product_id': pLocalId,
        'quantity': type == 'add' ? quantity : -quantity,
        'branch_id': activeBranchId,
        'is_synced': serverConfirmed ? 1 : 0,
        'sync_action': serverConfirmed ? null : 'create',
      }, conflictAlgorithm: ConflictAlgorithm.replace);
    }
  }

  // Insert a customer locally
  Future<int> insertCustomer(Customer customer) async {
    final db = await database;
    return await db.insert(
      'customers',
      customer.toMap(),
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  // Get all customers locally
  Future<List<Customer>> getCustomers() async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'customers',
      orderBy: 'local_id DESC',
    );
    return List.generate(maps.length, (i) => Customer.fromMap(maps[i]));
  }

  // Get unsynced customers
  Future<List<Customer>> getUnsyncedCustomers() async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'customers',
      where: 'is_synced = 0',
    );
    return List.generate(maps.length, (i) => Customer.fromMap(maps[i]));
  }

  // Mark customer as synced
  Future<void> markCustomerAsSynced(int localId, int remoteId) async {
    final db = await database;
    await db.transaction((txn) async {
      final existing = await txn.query(
        'customers',
        where: 'id = ? AND local_id != ?',
        whereArgs: [remoteId, localId],
      );
      for (var dup in existing) {
        final dupLocalId = dup['local_id'] as int?;
        if (dupLocalId != null) {
          await txn.delete(
            'customers',
            where: 'local_id = ?',
            whereArgs: [dupLocalId],
          );
        }
      }
      await txn.update(
        'customers',
        {'id': remoteId, 'is_synced': 1, 'sync_action': null},
        where: 'local_id = ?',
        whereArgs: [localId],
      );
    });
  }

  // Sync customers list retrieved from remote server
  Future<void> syncCustomersFromBackend(List<dynamic> backendCustomers) async {
    final db = await database;
    await db.transaction((txn) async {
      for (var c in backendCustomers) {
        final remoteId = c['id'] as int?;
        final name = c['name']?.toString() ?? '';
        final phone = c['phone']?.toString();
        final email = c['email']?.toString();
        final address = c['address']?.toString();
        final status = c['status']?.toString() ?? 'active';
        final businessId = c['business_id'] as int?;
        final branchId = c['branch_id'] as int?;

        final maps = await txn.query(
          'customers',
          where: 'id = ? OR name = ?',
          whereArgs: [remoteId, name],
        );
        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'customers',
            {
              'id': remoteId,
              'business_id': businessId,
              'branch_id': branchId,
              'name': name,
              'phone': phone,
              'email': email,
              'address': address,
              'status': status,
              'is_synced': 1,
              'sync_action': null,
            },
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert('customers', {
            'id': remoteId,
            'business_id': businessId,
            'branch_id': branchId,
            'name': name,
            'phone': phone,
            'email': email,
            'address': address,
            'status': status,
            'is_synced': 1,
            'sync_action': null,
          });
        }
      }
    });
  }

  // ---------------------------------------------------------
  // SUPPLIERS
  // ---------------------------------------------------------
  Future<int> insertSupplier(Supplier supplier) async {
    final db = await database;
    if (supplier.localId != null) {
      await db.update(
        'suppliers',
        supplier.toMap(),
        where: 'local_id = ?',
        whereArgs: [supplier.localId],
      );
      return supplier.localId!;
    } else {
      return await db.insert('suppliers', supplier.toMap());
    }
  }

  Future<List<Supplier>> getSuppliers() async {
    final db = await database;
    final prefs = await SharedPreferences.getInstance();
    final branchId = prefs.getInt('current_branch_id');

    final maps =
        branchId != null
            ? await db.query(
              'suppliers',
              where: 'branch_id = ? OR branch_id IS NULL',
              whereArgs: [branchId],
              orderBy: 'name ASC',
            )
            : await db.query('suppliers', orderBy: 'name ASC');

    return maps.map((map) => Supplier.fromMap(map)).toList();
  }

  Future<List<Supplier>> getUnsyncedSuppliers() async {
    final db = await database;
    final maps = await db.query('suppliers', where: 'is_synced = 0');
    return maps.map((map) => Supplier.fromMap(map)).toList();
  }

  Future<void> markSupplierAsSynced(int localId, int remoteId) async {
    final db = await database;
    await db.transaction((txn) async {
      final existing = await txn.query(
        'suppliers',
        where: 'id = ? AND local_id != ?',
        whereArgs: [remoteId, localId],
      );
      for (var dup in existing) {
        final dupLocalId = dup['local_id'] as int?;
        if (dupLocalId != null) {
          await txn.delete(
            'suppliers',
            where: 'local_id = ?',
            whereArgs: [dupLocalId],
          );
        }
      }
      await txn.update(
        'suppliers',
        {'id': remoteId, 'is_synced': 1, 'sync_action': null},
        where: 'local_id = ?',
        whereArgs: [localId],
      );
    });
  }

  Future<void> syncSuppliersFromBackend(List<dynamic> backendSuppliers) async {
    final db = await database;
    await db.transaction((txn) async {
      for (var s in backendSuppliers) {
        final remoteId = s['id'] as int?;
        final name = s['name']?.toString() ?? '';
        final phone = s['phone']?.toString();
        final email = s['email']?.toString();
        final address = s['address']?.toString();
        final status = s['status']?.toString() ?? 'active';
        final businessId = s['business_id'] as int?;
        final branchId = s['branch_id'] as int?;

        final maps = await txn.query(
          'suppliers',
          where: 'id = ? OR name = ?',
          whereArgs: [remoteId, name],
        );
        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'suppliers',
            {
              'id': remoteId,
              'business_id': businessId,
              'branch_id': branchId,
              'name': name,
              'phone': phone,
              'email': email,
              'address': address,
              'status': status,
              'is_synced': 1,
              'sync_action': null,
            },
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert('suppliers', {
            'id': remoteId,
            'business_id': businessId,
            'branch_id': branchId,
            'name': name,
            'phone': phone,
            'email': email,
            'address': address,
            'status': status,
            'is_synced': 1,
            'sync_action': null,
          });
        }
      }
    });
  }

  // ---------------------------------------------------------
  // SERVICES (Dedicated Local Table)
  // ---------------------------------------------------------

  Future<List<Map<String, dynamic>>> getServices() async {
    final db = await database;
    return await db.query('services', orderBy: 'local_id DESC');
  }

  Future<List<Map<String, dynamic>>> getUnsyncedServices() async {
    final db = await database;
    return await db.query('services', where: 'is_synced = 0');
  }

  Future<int> saveServiceLocally(Map<String, dynamic> service) async {
    final db = await database;
    final localId = service['local_id'];
    if (localId != null) {
      await db.update(
        'services',
        {...service, 'is_synced': 0, 'sync_action': 'update'},
        where: 'local_id = ?',
        whereArgs: [localId],
      );
      return localId;
    } else {
      return await db.insert('services', {
        ...service,
        'is_synced': 0,
        'sync_action': 'create',
      });
    }
  }

  Future<void> markServiceAsSynced(int localId, int remoteId) async {
    final db = await database;
    await db.update(
      'services',
      {'id': remoteId, 'is_synced': 1, 'sync_action': null},
      where: 'local_id = ?',
      whereArgs: [localId],
    );
  }

  Future<void> syncServicesFromBackend(
    List<dynamic> backendServices, {
    bool purgeMissing = true,
  }) async {
    final db = await database;
    await db.transaction((txn) async {
      if (purgeMissing) {
        final Set<int> remoteIds = {};
        for (var s in backendServices) {
          if (s is Map && s['id'] != null) {
            final intId = int.tryParse(s['id'].toString());
            if (intId != null) remoteIds.add(intId);
          }
        }
        final localSyncedServices = await txn.query(
          'services',
          where: 'is_synced = 1 AND id IS NOT NULL',
        );
        for (var localServ in localSyncedServices) {
          final remoteId = localServ['id'] as int?;
          final localId = localServ['local_id'] as int?;
          if (remoteId != null && !remoteIds.contains(remoteId)) {
            if (localId != null) {
              await txn.delete(
                'services',
                where: 'local_id = ?',
                whereArgs: [localId],
              );
            }
          }
        }
      }

      for (var s in backendServices) {
        final remoteId = s['id'] as int?;
        final name = s['name']?.toString() ?? '';
        final cost =
            s['cost'] is num
                ? (s['cost'] as num).toDouble()
                : (double.tryParse(s['cost']?.toString() ?? '') ?? 0.0);
        final duration = s['duration'] as int? ?? 0;
        final serviceCategoryId = s['service_category_id'] as int?;
        final branchId = s['branch_id'] as int?;
        final businessId = s['business_id'] as int?;
        final status = s['status'] == true || s['status'] == 1 ? 1 : 0;
        final description = s['description']?.toString();

        final maps = await txn.query(
          'services',
          where: 'id = ? OR name = ?',
          whereArgs: [remoteId, name],
        );
        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'services',
            {
              'id': remoteId,
              'business_id': businessId,
              'branch_id': branchId,
              'service_category_id': serviceCategoryId,
              'name': name,
              'description': description,
              'cost': cost,
              'duration': duration,
              'status': status,
              'is_synced': 1,
              'sync_action': null,
            },
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert('services', {
            'id': remoteId,
            'business_id': businessId,
            'branch_id': branchId,
            'service_category_id': serviceCategoryId,
            'name': name,
            'description': description,
            'cost': cost,
            'duration': duration,
            'status': status,
            'is_synced': 1,
            'sync_action': null,
          });
        }
      }
    });
  }

  // ---------------------------------------------------------
  // SERVICE RECORDS
  // ---------------------------------------------------------

  Future<List<Map<String, dynamic>>> getServiceRecords() async {
    final db = await database;
    return await db.query('service_records', orderBy: 'local_id DESC');
  }

  Future<List<Map<String, dynamic>>> getUnsyncedServiceRecords() async {
    final db = await database;
    return await db.query('service_records', where: 'is_synced = 0');
  }

  Future<int> saveServiceRecordLocally(Map<String, dynamic> record) async {
    final db = await database;
    final localId = record['local_id'];
    if (localId != null) {
      await db.update(
        'service_records',
        {...record, 'is_synced': 0, 'sync_action': 'update'},
        where: 'local_id = ?',
        whereArgs: [localId],
      );
      return localId;
    } else {
      return await db.insert('service_records', {
        ...record,
        'is_synced': 0,
        'sync_action': 'create',
      });
    }
  }

  Future<void> markServiceRecordAsSynced(
    int localId,
    int remoteId,
    String recordNo,
  ) async {
    final db = await database;
    await db.update(
      'service_records',
      {
        'id': remoteId,
        'record_no': recordNo,
        'is_synced': 1,
        'sync_action': null,
      },
      where: 'local_id = ?',
      whereArgs: [localId],
    );
  }

  Future<void> syncServiceRecordsFromBackend(
    List<dynamic> backendRecords,
  ) async {
    final db = await database;
    await db.transaction((txn) async {
      for (var r in backendRecords) {
        final remoteId = r['id'] as int?;
        final recordNo = r['record_no']?.toString() ?? '';
        final serviceRequestId = r['service_request_id'] as int?;
        final serviceId = r['service_id'] as int?;
        final customerId = r['customer_id'] as int?;
        final technicianId = r['technician_id'] as int?;
        final businessId = r['business_id'] as int?;
        final branchId = r['branch_id'] as int?;
        final startedAt = r['started_at']?.toString();
        final completedAt = r['completed_at']?.toString();
        final duration =
            r['actual_duration'] is int
                ? r['actual_duration'] as int
                : (int.tryParse(r['actual_duration']?.toString() ?? '') ?? 0);
        final beforeCondition = r['before_condition']?.toString();
        final workDone = r['work_done']?.toString() ?? '';
        final findings = r['findings']?.toString();
        final recommendations = r['recommendations']?.toString();
        final afterCondition = r['after_condition']?.toString();
        final nextServiceDate = r['next_service_date']?.toString();
        final status = r['status']?.toString();
        final note = r['note']?.toString();

        final maps = await txn.query(
          'service_records',
          where: 'id = ? OR record_no = ?',
          whereArgs: [remoteId, recordNo],
        );
        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'service_records',
            {
              'id': remoteId,
              'record_no': recordNo,
              'business_id': businessId,
              'branch_id': branchId,
              'service_request_id': serviceRequestId,
              'service_id': serviceId,
              'customer_id': customerId,
              'technician_id': technicianId,
              'started_at': startedAt,
              'completed_at': completedAt,
              'actual_duration': duration,
              'before_condition': beforeCondition,
              'work_done': workDone,
              'findings': findings,
              'recommendations': recommendations,
              'after_condition': afterCondition,
              'next_service_date': nextServiceDate,
              'status': status,
              'note': note,
              'is_synced': 1,
              'sync_action': null,
            },
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert('service_records', {
            'id': remoteId,
            'record_no': recordNo,
            'business_id': businessId,
            'branch_id': branchId,
            'service_request_id': serviceRequestId,
            'service_id': serviceId,
            'customer_id': customerId,
            'technician_id': technicianId,
            'started_at': startedAt,
            'completed_at': completedAt,
            'actual_duration': duration,
            'before_condition': beforeCondition,
            'work_done': workDone,
            'findings': findings,
            'recommendations': recommendations,
            'after_condition': afterCondition,
            'next_service_date': nextServiceDate,
            'status': status,
            'note': note,
            'is_synced': 1,
            'sync_action': null,
          });
        }
      }
    });
  }

  // ---------------------------------------------------------
  // PURCHASES
  // ---------------------------------------------------------
  Future<int> insertPurchase(
    Map<String, dynamic> purchaseData, {
    int isSynced = 0,
  }) async {
    final db = await database;
    final data = {
      'branch_id': purchaseData['branch_id'],
      if (purchaseData['supplier_id'] != null)
        'supplier_id': purchaseData['supplier_id'],
      'supplier_name': purchaseData['supplier_name'],
      'purchase_date': purchaseData['purchase_date'],
      'total': purchaseData['total'],
      'paid_amount': purchaseData['paid_amount'],
      'payment_status': purchaseData['payment_status'],
      'payment_method': purchaseData['payment_method'],
      'is_synced': isSynced,
      'raw_items': json.encode(purchaseData['items']),
      'raw_payload': json.encode(purchaseData),
      'note': purchaseData['note'],
    };
    return await db.insert('purchases', data);
  }

  Future<void> markPurchaseAsSynced(int localId, int remoteId) async {
    final db = await database;
    await db.transaction((txn) async {
      final existing = await txn.query(
        'purchases',
        where: 'id = ? AND local_id != ?',
        whereArgs: [remoteId, localId],
      );
      for (var dup in existing) {
        final dupLocalId = dup['local_id'] as int?;
        if (dupLocalId != null) {
          await txn.delete(
            'purchases',
            where: 'local_id = ?',
            whereArgs: [dupLocalId],
          );
        }
      }
      await txn.update(
        'purchases',
        {'id': remoteId, 'is_synced': 1},
        where: 'local_id = ?',
        whereArgs: [localId],
      );
    });
  }

  Future<List<Map<String, dynamic>>> getUnsyncedPurchases() async {
    final db = await database;
    return await db.query('purchases', where: 'is_synced = 0');
  }

  Future<int> deleteSale(int saleId) async {
    final db = await database;
    return await db.delete('sales', where: 'id = ?', whereArgs: [saleId]);
  }

  Future<void> saveSales(
    List<dynamic> salesList, {
    int? branchId,
    bool purgeMissing = false,
  }) async {
    final db = await database;
    await db.transaction((txn) async {
      final Set<int> remoteIds = {};
      for (var sale in salesList) {
        if (sale is Map && sale['id'] != null) {
          final intId = int.tryParse(sale['id'].toString());
          if (intId != null) remoteIds.add(intId);
        }
      }

      if (purgeMissing) {
        final String whereClause =
            branchId != null
                ? 'is_synced = 1 AND branch_id = ? AND (sale_status IS NULL OR sale_status != ?)'
                : 'is_synced = 1 AND (sale_status IS NULL OR sale_status != ?)';
        final List<dynamic> whereArgs =
            branchId != null ? [branchId, 'proforma'] : ['proforma'];
        final localSyncedSales = await txn.query(
          'sales',
          where: whereClause,
          whereArgs: whereArgs,
        );

        for (var localSale in localSyncedSales) {
          final localId = localSale['id'] as int?;
          final localRowId = localSale['local_id'] as int?;
          if (localId == null || !remoteIds.contains(localId)) {
            if (localRowId != null) {
              await txn.delete('sales', where: 'local_id = ?', whereArgs: [localRowId]);
            } else if (localId != null) {
              await txn.delete('sales', where: 'id = ?', whereArgs: [localId]);
            }
          }
        }
      }

      final batch = txn.batch();
      for (var sale in salesList) {
        if (sale is! Map) continue;
        final saleMap = Map<String, dynamic>.from(sale);

        final int? id = saleMap['id'] as int?;
        final int? saleBranchId = saleMap['branch_id'] as int?;
        final int? customerId = saleMap['customer_id'] as int?;
        final int? serviceRequestId = saleMap['service_request_id'] as int?;
        final String? saleNo = saleMap['sale_no']?.toString();
        final String? saleDate = saleMap['sale_date']?.toString();
        final String? createdAt = saleMap['created_at']?.toString();
        final double discount =
            double.tryParse(saleMap['discount']?.toString() ?? '0') ?? 0.0;
        final double tax =
            double.tryParse(saleMap['tax']?.toString() ?? '0') ?? 0.0;
        final double additionalCharges =
            double.tryParse(saleMap['additional_charges']?.toString() ?? '0') ??
            0.0;
        final double roundOff =
            double.tryParse(saleMap['round_off']?.toString() ?? '0') ?? 0.0;
        final double total =
            double.tryParse(
              (saleMap['total'] ??
                      saleMap['total_amount'] ??
                      saleMap['grand_total'] ??
                      '0')
                  .toString(),
            ) ??
            0.0;
        final double paidAmount =
            double.tryParse(saleMap['paid_amount']?.toString() ?? '0') ?? 0.0;
        final double dueAmount =
            double.tryParse(saleMap['due_amount']?.toString() ?? '0') ?? 0.0;
        final String? paymentStatus = saleMap['payment_status']?.toString();
        final String? paymentMethod = saleMap['payment_method']?.toString();
        final bool hasReturns =
            (int.tryParse(saleMap['returns_count']?.toString() ?? '0') ?? 0) > 0 ||
            (saleMap['returns'] is List && (saleMap['returns'] as List).isNotEmpty);
        final String? saleStatus =
            hasReturns ? 'returned' : saleMap['sale_status']?.toString();
        final String? note = saleMap['note']?.toString();

        final String customerName =
            saleMap['customer'] != null
                ? (saleMap['customer']['name']?.toString() ?? 'Cash Sale')
                : 'Cash Sale';

        final String creatorName =
            saleMap['creator'] != null
                ? (saleMap['creator']['name']?.toString() ?? 'System')
                : 'System';

        final dynamic itemsList =
            saleMap['items'] ??
            saleMap['sale_details'] ??
            saleMap['details'] ??
            saleMap['sale_items'] ??
            [];
        final String rawItems = json.encode(itemsList);

        batch.insert('sales', {
          'id': id,
          'branch_id': saleBranchId,
          'customer_id': customerId,
          'service_request_id': serviceRequestId,
          'sale_no': saleNo,
          'sale_date': saleDate,
          'created_at': createdAt,
          'discount': discount,
          'tax': tax,
          'additional_charges': additionalCharges,
          'round_off': roundOff,
          'total': total,
          'paid_amount': paidAmount,
          'due_amount': dueAmount,
          'payment_status': paymentStatus,
          'payment_method': paymentMethod,
          'sale_status': saleStatus,
          'note': note,
          'customer_name': customerName,
          'creator_name': creatorName,
          'raw_items': rawItems,
          'is_synced': 1,
          'sync_action': null,
        }, conflictAlgorithm: ConflictAlgorithm.replace);
      }
      await batch.commit(noResult: true);
    });
  }

  Future<List<Map<String, dynamic>>> getSales({int? branchId}) async {
    final db = await database;
    final List<Map<String, dynamic>> maps =
        branchId != null
            ? await db.query(
              'sales',
              where: 'branch_id = ?',
              whereArgs: [branchId],
              orderBy: 'id DESC',
            )
            : await db.query('sales', orderBy: 'id DESC');
    return maps.map((map) {
      final sale = Map<String, dynamic>.from(map);
      // Repair the displayed balance for legacy pending rows without rewriting them.
      if (sale['is_synced'] == 0 && !_isProformaSale(sale)) {
        final total = (sale['total'] as num?)?.toDouble() ?? 0;
        final paid = (sale['paid_amount'] as num?)?.toDouble() ?? 0;
        sale['due_amount'] = math.max(0.0, total - paid);
      }
      sale['customer'] = {
        'id': sale['customer_id'],
        'name': sale['customer_name'] ?? 'Cash Sale',
      };
      sale['creator'] = {'name': sale['creator_name'] ?? 'System'};
      try {
        if (sale['raw_items'] != null) {
          sale['items'] = json.decode(sale['raw_items'] as String);
        } else {
          sale['items'] = [];
        }
      } catch (_) {
        sale['items'] = [];
      }
      return sale;
    }).toList();
  }

  Future<Map<String, dynamic>?> getSaleById(int saleId) async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'sales',
      where: 'id = ? OR local_id = ?',
      whereArgs: [saleId, saleId],
      limit: 1,
    );

    if (maps.isEmpty) return null;

    final sale = Map<String, dynamic>.from(maps.first);
    sale['customer'] = {
      'id': sale['customer_id'],
      'name': sale['customer_name'] ?? 'Cash Sale',
    };
    sale['creator'] = {'name': sale['creator_name'] ?? 'System'};
    try {
      if (sale['raw_items'] != null) {
        sale['items'] = json.decode(sale['raw_items'] as String);
      } else {
        sale['items'] = [];
      }
    } catch (_) {
      sale['items'] = [];
    }
    return sale;
  }

  Future<Map<String, dynamic>> saveOfflineSale({
    required Map<String, dynamic> saleData,
    required List<Map<String, dynamic>> billingItems,
    String? customerName,
    String? creatorName,
  }) async {
    final db = await database;
    final timestamp = DateTime.now().millisecondsSinceEpoch;
    final isProforma =
        saleData['sale_status'] == 'proforma' ||
        saleData['payment_status'] == 'proforma' ||
        saleData['is_proforma'] == true;
    final offlineSaleNo =
        '${isProforma ? 'OFFLINE-PRF' : 'OFFLINE-SAL'}-${timestamp.toString().substring(timestamp.toString().length - 6)}';

    final itemsForDb =
        billingItems.map((item) {
          final isService =
              item['isService'] == 1 ||
              item['isService'] == true ||
              item['is_service'] == 1;
          return {
            if (isService)
              'service_id': item['productId']
            else
              'product_id': item['productId'],
            'quantity': SaleUnits.stockQuantity(item),
            'input_quantity': item['quantity'],
            'input_price': item['price'],
            'input_unit_name': item['unit'],
            'conversion_factor': SaleUnits.factor(item),
            'sale_unit_local_id': item['sale_unit_local_id'],
            'unit_id': item['unit_id'],
            'product_local_id': item['productLocalId'],
            'price': SaleUnits.number(item['price']) / SaleUnits.factor(item),
            'name': item['name'],
            'unit': item['stock_unit'] ?? item['unit'] ?? 'Pcs',
            'is_service': isService ? 1 : 0,
          };
        }).toList();

    final totalAmount = (saleData['total_amount'] as num?)?.toDouble() ??
        (saleData['grand_total'] as num?)?.toDouble() ??
        (saleData['paid_amount'] as num?)?.toDouble() ?? 0.0;
    final paidAmount = (saleData['paid_amount'] as num?)?.toDouble() ?? 0.0;

    final saleMap = {
      'branch_id': saleData['branch_id'],
      'customer_id': saleData['customer_id'],
      'sale_no': offlineSaleNo,
      'raw_payload': json.encode(saleData),
      'sale_date': saleData['sale_date'],
      'created_at': DateTime.now().toIso8601String(),
      'discount': saleData['discount'] ?? 0.0,
      'tax': saleData['tax'] ?? 0.0,
      'additional_charges': saleData['additional_charges'] ?? 0.0,
      'round_off': saleData['round_off'] ?? 0.0,
      'total': totalAmount,
      'paid_amount': paidAmount,
      'due_amount': (totalAmount - (isProforma ? 0.0 : paidAmount)).clamp(0.0, double.infinity),
      'payment_status': saleData['payment_status'] ?? 'paid',
      'payment_method': saleData['payment_method'] ?? 'cash',
      'sale_status': saleData['sale_status'] ?? 'completed',
      'note': saleData['note'] ?? 'Offline sale created via mobile client',
      'customer_name': customerName ?? 'Cash Sale',
      'creator_name': creatorName ?? 'Offline User',
      'raw_items': json.encode(itemsForDb),
      'is_synced': 0,
      'sync_action': 'create',
    };

    final localId = await db.transaction((txn) async {
      final localId = await txn.insert('sales', saleMap);

      // Update stock locally for products after real sales only.
      if (!isProforma) {
        for (var item in billingItems) {
          final isService =
              item['isService'] == 1 ||
              item['isService'] == true ||
              item['is_service'] == 1;
          if (isService) continue;

          final prodLocalId = item['productLocalId'] as int?;
          if (prodLocalId != null) {
            final qty = SaleUnits.stockQuantity(item);
            await updateLocalStock(
              prodLocalId,
              qty,
              'decrease',
              branchId: saleData['branch_id'] as int?,
              executor: txn,
            );
          }
        }
      }

      return localId;
    });

    final savedSale = Map<String, dynamic>.from(saleMap);
    savedSale['local_id'] = localId;
    savedSale['id'] = localId;
    savedSale['customer'] = {
      'id': saleData['customer_id'],
      'name': customerName ?? 'Cash Sale',
    };
    savedSale['creator'] = {'name': creatorName ?? 'Offline User'};
    savedSale['items'] = itemsForDb;

    return savedSale;
  }

  Future<List<Map<String, dynamic>>> getUnsyncedSales() async {
    final db = await database;
    final List<Map<String, dynamic>> maps = await db.query(
      'sales',
      where: "is_synced = 0 AND sync_state = 'pending' AND (sync_retry_after IS NULL OR sync_retry_after <= ?)",
      whereArgs: [DateTime.now().toUtc().toIso8601String()],
    );
    return maps.map((map) {
      final sale = Map<String, dynamic>.from(map);
      try {
        if (sale['raw_items'] != null) {
          sale['items'] = json.decode(sale['raw_items'] as String);
        } else {
          sale['items'] = [];
        }
      } catch (_) {
        sale['items'] = [];
      }
      return sale;
    }).toList();
  }

  Future<void> recordSaleSyncFailure(int localId, {required bool review, required String error}) async {
    final db = await database;
    final rows = await db.query('sales', where: 'local_id = ?', whereArgs: [localId], limit: 1);
    if (rows.isEmpty) return;
    final attempts = ((rows.first['sync_attempts'] as int?) ?? 0) + 1;
    final seconds = math.min(300, 5 * (1 << math.min(attempts - 1, 6)));
    await db.update('sales', {
      'sync_state': review ? 'requires_review' : 'pending',
      'sync_error': error,
      'sync_attempts': attempts,
      'sync_retry_after': review ? null : DateTime.now().toUtc().add(Duration(seconds: seconds)).toIso8601String(),
    }, where: 'local_id = ? AND is_synced = 0', whereArgs: [localId]);
  }

  Future<void> retrySaleSync(int localId) async {
    final db = await database;
    await db.update('sales', {'sync_state': 'pending', 'sync_error': null, 'sync_retry_after': null},
        where: 'local_id = ? AND is_synced = 0', whereArgs: [localId]);
  }

  // Persist the retry identity before any upload, including legacy queued sales.
  Future<Map<String, dynamic>> prepareSaleSyncPayload(
    int localId,
    Map<String, dynamic> fallback,
  ) async {
    final db = await database;
    return db.transaction((txn) async {
      final rows = await txn.query(
        'sales', where: 'local_id = ?', whereArgs: [localId], limit: 1,
      );
      if (rows.isEmpty) throw StateError('Pending sale no longer exists');
      final raw = rows.first['raw_payload'];
      final original = raw is String && raw.isNotEmpty
          ? Map<String, dynamic>.from(json.decode(raw) as Map)
          : <String, dynamic>{};
      final payload = original['items'] is List &&
              (original['items'] as List).isNotEmpty
          ? original
          : Map<String, dynamic>.from(fallback);
      payload['client_request_id'] ??=
          original['client_request_id'] ?? StockRequestId.create();
      await txn.update(
        'sales', {'raw_payload': json.encode(payload)},
        where: 'local_id = ?', whereArgs: [localId],
      );
      return payload;
    });
  }

  Future<void> markSaleAsConflict(int localId, String reason) async {
    final db = await database;
    await db.update(
      'sales',
      {'sync_action': 'conflict'},
      where: 'local_id = ?',
      whereArgs: [localId],
    );
  }

  Future<void> markSaleAsSynced(
    int localId,
    int remoteId,
    String remoteSaleNo, {
    Map<String, dynamic>? remoteSale,
  }) async {
    final db = await database;
    await db.transaction((txn) async {
      final existingWithRemoteId = await txn.query(
        'sales',
        where: 'id = ? AND local_id != ?',
        whereArgs: [remoteId, localId],
      );

      for (var dup in existingWithRemoteId) {
        final dupLocalId = dup['local_id'] as int?;
        if (dupLocalId != null) {
          await txn.delete(
            'sales',
            where: 'local_id = ?',
            whereArgs: [dupLocalId],
          );
        }
      }

      await txn.update(
        'sales',
        {
          'id': remoteId,
          if (remoteSaleNo.isNotEmpty) 'sale_no': remoteSaleNo,
          'is_synced': 1,
          'sync_action': null,
          'sync_state': 'synced',
          if (remoteSale?['total'] != null) 'total': remoteSale!['total'],
          if (remoteSale?['paid_amount'] != null) 'paid_amount': remoteSale!['paid_amount'],
          if (remoteSale?['due_amount'] != null) 'due_amount': remoteSale!['due_amount'],
          if (remoteSale?['payment_status'] != null) 'payment_status': remoteSale!['payment_status'],
          'sync_error': null,
          'sync_retry_after': null,
        },
        where: 'local_id = ?',
        whereArgs: [localId],
      );
    });
  }

  // ---------------------------------------------------------
  // SERVICE REQUESTS DATABASE HELPERS
  // ---------------------------------------------------------

  Future<List<ServiceRequest>> getServiceRequests({int? branchId}) async {
    final db = await database;
    final List<Map<String, dynamic>> maps =
        branchId != null
            ? await db.query(
              'service_requests',
              where: 'branch_id = ?',
              whereArgs: [branchId],
              orderBy: 'requested_date DESC',
            )
            : await db.query(
              'service_requests',
              orderBy: 'requested_date DESC',
            );
    return List.generate(maps.length, (i) {
      return ServiceRequest.fromMap(maps[i]);
    });
  }

  Future<List<Map<String, dynamic>>> getUnsyncedServiceRequests() async {
    final db = await database;
    return await db.query('service_requests', where: 'is_synced = 0');
  }

  Future<int> saveServiceRequestLocally(ServiceRequest request) async {
    final db = await database;
    final map = request.toMap();
    if (request.localId != null) {
      return await db.update(
        'service_requests',
        map,
        where: 'local_id = ?',
        whereArgs: [request.localId],
      );
    } else {
      return await db.insert(
        'service_requests',
        map,
        conflictAlgorithm: ConflictAlgorithm.replace,
      );
    }
  }

  Future<void> markServiceRequestAsSynced(
    int localId,
    int remoteId,
    String requestNo,
  ) async {
    final db = await database;
    await db.update(
      'service_requests',
      {
        'id': remoteId,
        'request_no': requestNo,
        'request_number': requestNo,
        'is_synced': 1,
        'sync_action': null,
      },
      where: 'local_id = ?',
      whereArgs: [localId],
    );
  }

  Future<void> syncServiceRequestsFromBackend(
    List<dynamic> backendRequests,
  ) async {
    final db = await database;
    await db.transaction((txn) async {
      // Keep track of remote IDs
      final List<int> remoteIds = [];
      for (var r in backendRequests) {
        if (r['id'] != null) {
          remoteIds.add(r['id'] as int);
        }
      }

      // Delete local ones that are synced but no longer on backend
      if (remoteIds.isNotEmpty) {
        await txn.delete(
          'service_requests',
          where: 'id IS NOT NULL AND id NOT IN (${remoteIds.join(',')})',
        );
      } else {
        await txn.delete('service_requests', where: 'id IS NOT NULL');
      }

      // Insert/update local database
      for (var r in backendRequests) {
        final map = Map<String, dynamic>.from(r);
        final req = ServiceRequest.fromApiResponse(map);

        final maps = await txn.query(
          'service_requests',
          where: 'id = ?',
          whereArgs: [req.id],
        );
        final toSave = {
          'id': req.id,
          'business_id': req.businessId,
          'branch_id': req.branchId,
          'service_id': req.serviceId,
          'customer_id': req.customerId,
          'request_no': req.requestNo ?? req.requestNumber,
          'request_number': req.requestNumber ?? req.requestNo,
          'requested_date': req.requestedDate?.toIso8601String(),
          'target_date': req.targetDate?.toIso8601String(),
          'status': req.status,
          'priority': req.priority,
          'complexity_multiplier': req.complexityMultiplier,
          'problem': req.problem ?? req.problemDescription,
          'problem_description': req.problemDescription ?? req.problem,
          'diagnosis': req.diagnosis,
          'customer_notes': req.customerNotes,
          'internal_notes': req.internalNotes,
          'technician_notes': req.technicianNotes,
          'created_by': req.createdBy,
          'total_material_cost': req.totalMaterialCost,
          'total_service_labor_cost': req.totalServiceLaborCost,
          'total_actual_cost': req.totalActualCost,
          'total_sales_amount': req.totalSalesAmount,
          'total_paid_amount': req.totalPaidAmount,
          'total_due_amount': req.totalDueAmount,
          'payment_status': req.paymentStatus,
          'is_synced': 1,
          'sync_action': null,
        };

        if (maps.isNotEmpty) {
          final localId = maps.first['local_id'] as int;
          await txn.update(
            'service_requests',
            toSave,
            where: 'local_id = ?',
            whereArgs: [localId],
          );
        } else {
          await txn.insert(
            'service_requests',
            toSave,
            conflictAlgorithm: ConflictAlgorithm.replace,
          );
        }
      }
    });
  }

  // ---------------------------------------------------------
  // FAST MOVING PRODUCTS REPORT (OFFLINE-FIRST)
  // ---------------------------------------------------------
  Future<Map<String, dynamic>> getFastMovingProductsLocal({
    String period = 'last_30_days',
    DateTime? customFrom,
    DateTime? customTo,
  }) async {
    final db = await database;
    final products = await db.rawQuery('''
      SELECT 
        p.*, 
        c.name as category_name,
        COALESCE(s.stock_qty, 0) as stock
      FROM products p
      LEFT JOIN product_categories c ON p.category_id = c.local_id OR p.category_id = c.id
      LEFT JOIN (
        SELECT product_id, SUM(quantity) as stock_qty 
        FROM product_stocks 
        GROUP BY product_id
      ) s ON s.product_id = p.local_id OR s.product_id = p.id
      WHERE p.status IS NULL OR p.status = 'active'
    ''');
    final now = DateTime.now();
    DateTime startDate;
    DateTime endDate = DateTime(now.year, now.month, now.day, 23, 59, 59);

    if (period == 'today') {
      startDate = DateTime(now.year, now.month, now.day);
    } else if (period == 'yesterday') {
      final y = now.subtract(const Duration(days: 1));
      startDate = DateTime(y.year, y.month, y.day);
      endDate = DateTime(y.year, y.month, y.day, 23, 59, 59);
    } else if (period == 'last_7_days') {
      startDate = DateTime(
        now.year,
        now.month,
        now.day,
      ).subtract(const Duration(days: 6));
    } else if (period == 'this_month') {
      startDate = DateTime(now.year, now.month, 1);
    } else if (period == 'custom' && customFrom != null && customTo != null) {
      startDate = DateTime(customFrom.year, customFrom.month, customFrom.day);
      endDate = DateTime(
        customTo.year,
        customTo.month,
        customTo.day,
        23,
        59,
        59,
      );
    } else {
      // last_30_days default
      startDate = DateTime(
        now.year,
        now.month,
        now.day,
      ).subtract(const Duration(days: 29));
    }

    final int daysCount = math.max(1, endDate.difference(startDate).inDays + 1);

    final startIso = startDate.toIso8601String().split('T')[0];
    final endIso = endDate.toIso8601String().split('T')[0] + ' 23:59:59';

    // Query ONLY relevant sales in date range directly from SQLite
    final salesList = await db.query(
      'sales',
      where:
          'sale_status != ? AND (COALESCE(sale_date, created_at) >= ? AND COALESCE(sale_date, created_at) <= ?)',
      whereArgs: ['cancelled', startIso, endIso],
    );

    final Map<dynamic, double> qtyMap = {};
    final Map<dynamic, double> salesMap = {};
    final Map<dynamic, double> profitMap = {};

    for (var sale in salesList) {
      final dateStr =
          sale['sale_date']?.toString() ?? sale['created_at']?.toString();
      if (dateStr != null) {
        final sDate = DateTime.tryParse(dateStr);
        if (sDate != null) {
          if (sDate.isBefore(startDate) || sDate.isAfter(endDate)) {
            continue;
          }
        }
      }

      final saleDiscount =
          double.tryParse(sale['discount']?.toString() ?? '0') ?? 0.0;
      final saleCharges =
          double.tryParse(sale['additional_charges']?.toString() ?? '0') ?? 0.0;
      final saleSubtotal =
          double.tryParse(sale['subtotal']?.toString() ?? '0') ?? 0.0;

      final rawItems = sale['raw_items']?.toString();
      if (rawItems != null && rawItems.isNotEmpty) {
        try {
          final items = json.decode(rawItems);
          if (items is List) {
            final itemCount = math.max(1, items.length);
            for (var item in items) {
              if (item is Map) {
                final pId =
                    item['product_id'] ??
                    item['id'] ??
                    item['local_id'] ??
                    item['name'];
                final qty =
                    double.tryParse(item['quantity']?.toString() ?? '0') ?? 0.0;
                final itemSubtotal =
                    double.tryParse(
                      item['subtotal']?.toString() ??
                          item['total']?.toString() ??
                          '0',
                    ) ??
                    (qty *
                        (double.tryParse(
                              item['unit_price']?.toString() ?? '0',
                            ) ??
                            0.0));

                final ratio =
                    saleSubtotal > 0
                        ? (itemSubtotal / saleSubtotal)
                        : (1.0 / itemCount);
                final itemDiscount = ratio * saleDiscount;
                final itemCharges = ratio * saleCharges;
                final itemNetSales = itemSubtotal - itemDiscount + itemCharges;

                final costPrice =
                    double.tryParse(
                      item['cost_price']?.toString() ??
                          item['buy_price']?.toString() ??
                          '0',
                    ) ??
                    0.0;
                final itemCost =
                    item['total_cost'] != null
                        ? (double.tryParse(item['total_cost'].toString()) ??
                            (qty * costPrice))
                        : (qty * costPrice);
                final itemProfit = itemNetSales - itemCost;

                qtyMap[pId] = (qtyMap[pId] ?? 0.0) + qty;
                salesMap[pId] = (salesMap[pId] ?? 0.0) + itemNetSales;
                profitMap[pId] = (profitMap[pId] ?? 0.0) + itemProfit;
              }
            }
          }
        } catch (_) {}
      }
    }

    final List<Map<String, dynamic>> resultList = [];
    int fastMovingCount = 0;
    int lowStockCount = 0;
    int reorderCount = 0;
    int discountCount = 0;
    Map<String, dynamic>? mostProfitable;
    double topProfitAmount = -1;

    for (var prod in products) {
      final pId = prod['id'] ?? prod['local_id'];
      final pLocalId = prod['local_id'];
      final pName = prod['name']?.toString() ?? 'Unknown';

      final qtySold = qtyMap[pId] ?? qtyMap[pLocalId] ?? qtyMap[pName] ?? 0.0;
      final totalSales = double.parse(
        ((salesMap[pId] ?? salesMap[pLocalId] ?? salesMap[pName]) ?? 0.0)
            .toStringAsFixed(2),
      );
      final totalProfit = double.parse(
        ((profitMap[pId] ?? profitMap[pLocalId] ?? profitMap[pName]) ?? 0.0)
            .toStringAsFixed(2),
      );

      final buyPrice =
          double.tryParse(
            prod['purchase_price']?.toString() ??
                prod['buy_price']?.toString() ??
                '0',
          ) ??
          0.0;
      final sellPrice =
          double.tryParse(
            prod['price']?.toString() ?? prod['sell_price']?.toString() ?? '0',
          ) ??
          0.0;
      final profitPerUnit =
          qtySold > 0
              ? double.parse((totalProfit / qtySold).toStringAsFixed(2))
              : math.max(0.0, sellPrice - buyPrice);

      final double velocity = double.parse(
        (qtySold / daysCount).toStringAsFixed(2),
      );
      final double currentStock =
          double.tryParse(
            prod['stock']?.toString() ??
                prod['quantity']?.toString() ??
                prod['stock_quantity']?.toString() ??
                '0',
          ) ??
          0.0;

      final String? createdAtStr = prod['created_at']?.toString();
      final DateTime? createdAt =
          createdAtStr != null ? DateTime.tryParse(createdAtStr) : null;
      final int daysInStock =
          createdAt != null
              ? math.max(1, now.difference(createdAt).inDays)
              : daysCount;

      final bool isNewProduct = daysInStock <= 7;
      final bool recommendDiscount =
          daysInStock >= 30 && qtySold == 0 && currentStock > 0;

      if (recommendDiscount) {
        discountCount++;
      }

      final double? stockCoverDays =
          velocity > 0
              ? double.parse((currentStock / velocity).toStringAsFixed(1))
              : null;

      String status;
      String statusIcon;
      if (velocity >= 1.0) {
        status = 'Very Fast';
        statusIcon = '🔥';
        fastMovingCount++;
      } else if (velocity >= 0.3) {
        status = 'Fast';
        statusIcon = '🟢';
        fastMovingCount++;
      } else if (velocity >= 0.1) {
        status = 'Normal';
        statusIcon = '🟡';
      } else if (velocity > 0) {
        status = 'Slow';
        statusIcon = '🐢';
      } else {
        status = 'No Sales';
        statusIcon = '⚪';
      }

      String reorderStatus;
      String reorderIcon;
      if (currentStock <= 0) {
        reorderStatus = 'Out of Stock';
        reorderIcon = '🔴';
        reorderCount++;
        lowStockCount++;
      } else if (stockCoverDays != null && stockCoverDays < 7) {
        reorderStatus = 'Reorder Soon';
        reorderIcon = '🔴';
        reorderCount++;
        lowStockCount++;
      } else {
        reorderStatus = 'Stock OK';
        reorderIcon = '🟢';
      }

      if (totalProfit > topProfitAmount && qtySold > 0) {
        topProfitAmount = totalProfit;
        mostProfitable = {
          'name': pName,
          'total_profit': totalProfit,
          'qty_sold': qtySold,
        };
      }

      resultList.add({
        'id': pId,
        'local_id': pLocalId,
        'name': pName,
        'category':
            prod['category']?.toString() ??
            prod['category_name']?.toString() ??
            '',
        'sku': prod['sku']?.toString() ?? '',
        'image': prod['image']?.toString() ?? '',
        'buy_price': buyPrice,
        'sell_price': sellPrice,
        'profit_per_unit': profitPerUnit,
        'total_profit': totalProfit,
        'qty_sold': qtySold,
        'total_sales': totalSales,
        'current_stock': currentStock,
        'velocity': velocity,
        'days_count': daysCount,
        'stock_cover_days': stockCoverDays,
        'days_in_stock': daysInStock,
        'is_new_product': isNewProduct,
        'recommend_discount': recommendDiscount,
        'status': status,
        'status_icon': statusIcon,
        'reorder_status': reorderStatus,
        'reorder_icon': reorderIcon,
      });
    }

    resultList.sort(
      (a, b) => (b['velocity'] as double).compareTo(a['velocity'] as double),
    );

    return {
      'success': true,
      'summary': {
        'period': period,
        'days_count': daysCount,
        'fast_moving_count': fastMovingCount,
        'low_stock_count': lowStockCount,
        'reorder_count': reorderCount,
        'discount_count': discountCount,
        'most_profitable': mostProfitable,
      },
      'data': resultList,
    };
  }
}
