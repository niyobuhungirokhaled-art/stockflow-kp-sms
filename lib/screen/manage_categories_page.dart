import 'package:flutter/material.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';

class ManageCategoriesPage extends StatefulWidget {
  final bool isService;
  const ManageCategoriesPage({super.key, this.isService = false});

  @override
  State<ManageCategoriesPage> createState() => _ManageCategoriesPageState();
}

class _ManageCategoriesPageState extends State<ManageCategoriesPage> {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final TextEditingController _searchController = TextEditingController();
  List<Map<String, dynamic>> _categories = [];
  Map<int, int> _itemCounts = {};
  bool _isLoading = true;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _loadData();
    _searchController.addListener(() {
      setState(() {
        _searchQuery = _searchController.text.trim().toLowerCase();
      });
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() => _isLoading = true);
    try {
      final dbHelper = DatabaseHelper();
      final db = await dbHelper.database;

      // 1. Fetch categories
      final cats = widget.isService
          ? await dbHelper.getServiceCategories()
          : await dbHelper.getProductCategories();

      // 2. Fetch counts grouped by category_id or service_category_id
      final table = widget.isService ? 'services' : 'products';
      final foreignKey = widget.isService ? 'service_category_id' : 'category_id';
      final countMaps = await db.rawQuery(
        'SELECT $foreignKey, COUNT(*) as cnt FROM $table GROUP BY $foreignKey'
      );

      final counts = <int, int>{};
      for (var row in countMaps) {
        final catId = row[foreignKey] as int?;
        final count = row['cnt'] as int? ?? 0;
        if (catId != null) {
          counts[catId] = count;
        }
      }

      setState(() {
        _categories = cats.map((c) {
          final localId = c['local_id'] as int? ?? 0;
          final remoteId = c['id'] as int? ?? 0;
          return {
            'id': remoteId,
            'local_id': localId,
            'name': c['name'] ?? '',
          };
        }).toList();
        _itemCounts = counts;
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error loading categories: $e')),
      );
    }
  }

  List<Map<String, dynamic>> get _filteredCategories {
    if (_searchQuery.isEmpty) return _categories;
    return _categories.where((c) {
      final name = (c['name'] as String).toLowerCase();
      return name.contains(_searchQuery);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _bgColor,
        elevation: 0,
        scrolledUnderElevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          widget.isService ? 'Manage Service Categories' : 'Manage Item Categories',
          style: TextStyle(
            color: _textColor,
            fontSize: 20,
            fontWeight: FontWeight.w600,
          ),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.info_outline, color: Color(0xFF10B981)),
            onPressed: _showInfoDialog,
          ),
          const SizedBox(width: 8),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Color(0xFF10B981)))
          : Column(
              children: [
                // Search Bar
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
                  child: Container(
                    height: 48,
                    decoration: BoxDecoration(
                      color: _cardColor,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
                    ),
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: Row(
                      children: [
                        Icon(Icons.search, color: _textMuted, size: 20),
                        const SizedBox(width: 12),
                        Expanded(
                          child: TextField(
                            controller: _searchController,
                            style: TextStyle(color: _textColor, fontSize: 14),
                            decoration: InputDecoration(
                              hintText: widget.isService ? 'Search Service Categories' : 'Search Item Categories',
                              hintStyle: TextStyle(color: _textMuted, fontSize: 14),
                              border: InputBorder.none,
                              isDense: true,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),

                // Category List Card
                Expanded(
                  child: SingleChildScrollView(
                    physics: const AlwaysScrollableScrollPhysics(),
                    padding: const EdgeInsets.symmetric(horizontal: 16.0),
                    child: Container(
                      decoration: BoxDecoration(
                        color: _cardColor,
                        borderRadius: BorderRadius.circular(16),
                        border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
                      ),
                      child: _filteredCategories.isEmpty
                          ? Padding(
                              padding: const EdgeInsets.all(40.0),
                              child: Center(
                                child: Text(
                                  'No categories found',
                                  style: TextStyle(color: _textMuted),
                                ),
                              ),
                            )
                          : ListView.separated(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: _filteredCategories.length,
                              separatorBuilder: (context, index) =>
                                  Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1),
                              itemBuilder: (context, index) {
                                final cat = _filteredCategories[index];
                                final name = cat['name'] as String;
                                final localId = cat['local_id'] as int;
                                final remoteId = cat['id'] as int;
                                final count = _itemCounts[localId] ?? _itemCounts[remoteId] ?? 0;
                                final isGeneral = name.toLowerCase() == 'general';

                                return ListTile(
                                  contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                                  title: Text(
                                    name,
                                    style: TextStyle(
                                      color: _textColor,
                                      fontSize: 15,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                  subtitle: Text(
                                    widget.isService ? '$count Services' : '$count Items',
                                    style: TextStyle(color: _textMuted, fontSize: 13),
                                  ),
                                  trailing: isGeneral
                                      ? Icon(Icons.lock_outline, color: _textMuted.withValues(alpha: 0.5))
                                      : Row(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            IconButton(
                                              icon: Icon(Icons.edit_outlined, color: _textColor.withValues(alpha: 0.8), size: 20),
                                              onPressed: () => _editCategoryDialog(cat),
                                            ),
                                            IconButton(
                                              icon: const Icon(Icons.delete_outline, color: Color(0xFFEF4444), size: 20),
                                              onPressed: () => _confirmDelete(cat),
                                            ),
                                          ],
                                        ),
                                );
                              },
                            ),
                    ),
                  ),
                ),

              ],
            ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 8.0),
          child: SizedBox(
            width: double.infinity,
            height: 48,
            child: ElevatedButton.icon(
              onPressed: _addNewCategoryDialog,
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF10B981),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
                elevation: 0,
              ),
              icon: const Icon(Icons.add, color: Colors.white),
              label: Text(
                widget.isService ? 'Add Service Category' : 'Add New Category',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 15,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  void _showInfoDialog() {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text(widget.isService ? 'Service Categories' : 'Item Categories', style: TextStyle(color: _textColor)),
        content: Text(
          widget.isService
              ? 'Service categories help group your services for quick filtering and reporting.'
              : 'Categories help group your inventory items for quick filtering and sales reporting.',
          style: TextStyle(color: _textMuted),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('OK', style: TextStyle(color: Color(0xFF10B981))),
          ),
        ],
      ),
    );
  }

  void _addNewCategoryDialog() {
    final TextEditingController nameController = TextEditingController();
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text(widget.isService ? 'Add Service Category' : 'Add New Category', style: TextStyle(color: _textColor)),
        content: TextField(
          controller: nameController,
          style: TextStyle(color: _textColor),
          autofocus: true,
          decoration: InputDecoration(
            hintText: 'Category Name',
            hintStyle: TextStyle(color: _textMuted),
            enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
            focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF10B981))),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('Cancel', style: TextStyle(color: _textMuted)),
          ),
          ElevatedButton(
            onPressed: () async {
              final name = nameController.text.trim();
              if (name.isEmpty) return;
              Navigator.pop(context);

              setState(() => _isLoading = true);
              try {
                final response = await ProductApiService.saveCategoryToBackend(
                  name: name,
                  isService: widget.isService,
                );

                if (widget.isService) {
                  await DatabaseHelper().saveServiceCategoryLocally(
                    name: name,
                    remoteId: response.isSuccess ? (response.data?['id'] as int?) : null,
                  );
                } else {
                  await DatabaseHelper().saveProductCategoryLocally(
                    name: name,
                    remoteId: response.isSuccess ? (response.data?['id'] as int?) : null,
                  );
                }
                _loadData();
              } catch (e) {
                if (widget.isService) {
                  await DatabaseHelper().saveServiceCategoryLocally(name: name);
                } else {
                  await DatabaseHelper().saveProductCategoryLocally(name: name);
                }
                _loadData();
              }
            },
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF10B981)),
            child: const Text('Save', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _editCategoryDialog(Map<String, dynamic> category) {
    final TextEditingController nameController = TextEditingController(text: category['name']);
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text('Edit Category', style: TextStyle(color: _textColor)),
        content: TextField(
          controller: nameController,
          style: TextStyle(color: _textColor),
          autofocus: true,
          decoration: InputDecoration(
            hintText: 'Category Name',
            hintStyle: TextStyle(color: _textMuted),
            enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
            focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF10B981))),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('Cancel', style: TextStyle(color: _textMuted)),
          ),
          ElevatedButton(
            onPressed: () async {
              final name = nameController.text.trim();
              if (name.isEmpty) return;
              Navigator.pop(context);

              setState(() => _isLoading = true);
              try {
                final remoteId = category['id'] as int;
                final localId = category['local_id'] as int;

                if (remoteId > 0) {
                  await ProductApiService.updateCategoryInBackend(
                    id: remoteId,
                    name: name,
                    isService: widget.isService,
                  );
                }

                final db = await DatabaseHelper().database;
                final tableName = widget.isService ? 'service_categories' : 'product_categories';
                await db.update(
                  tableName,
                  {'name': name},
                  where: 'local_id = ?',
                  whereArgs: [localId],
                );
                _loadData();
              } catch (e) {
                _loadData();
              }
            },
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF10B981)),
            child: const Text('Save', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _confirmDelete(Map<String, dynamic> category) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text('Delete Category', style: TextStyle(color: _textColor)),
        content: Text(
          widget.isService
              ? 'Are you sure you want to delete category "${category['name']}"? Services in this category will remain, but their category will be set to General.'
              : 'Are you sure you want to delete category "${category['name']}"? Products in this category will remain, but their category will be set to General.',
          style: TextStyle(color: _textMuted),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('Cancel', style: TextStyle(color: _textMuted)),
          ),
          ElevatedButton(
            onPressed: () async {
              Navigator.pop(context);
              setState(() => _isLoading = true);

              try {
                final remoteId = category['id'] as int;
                final localId = category['local_id'] as int;

                if (remoteId > 0) {
                  await ProductApiService.deleteCategoryFromBackend(remoteId, widget.isService);
                }

                final db = await DatabaseHelper().database;
                final tableName = widget.isService ? 'service_categories' : 'product_categories';
                // Delete category
                await db.delete(
                  tableName,
                  where: 'local_id = ?',
                  whereArgs: [localId],
                );
                _loadData();
              } catch (e) {
                _loadData();
              }
            },
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFFEF4444)),
            child: const Text('Delete', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }
}
