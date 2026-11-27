import 'package:flutter/material.dart';
import '../utils/theme_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';

class ManageUnitsPage extends StatefulWidget {
  const ManageUnitsPage({super.key});

  @override
  State<ManageUnitsPage> createState() => _ManageUnitsPageState();
}

class _ManageUnitsPageState extends State<ManageUnitsPage> {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final TextEditingController _searchController = TextEditingController();
  List<Map<String, dynamic>> _units = [];
  bool _isLoading = true;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _loadUnits();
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

  Future<void> _loadUnits() async {
    setState(() => _isLoading = true);
    try {
      final dbHelper = DatabaseHelper();
      final localUnits = await dbHelper.getUnits();
      setState(() {
        _units = localUnits.map((u) {
          return {
            'id': u['id'] as int? ?? 0,
            'local_id': u['local_id'] as int? ?? 0,
            'name': u['name'] ?? '',
            'short_name': u['short_name'] ?? '',
          };
        }).toList();
        _isLoading = false;
      });
    } catch (e) {
      setState(() => _isLoading = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error loading units: $e')),
      );
    }
  }

  List<Map<String, dynamic>> get _filteredUnits {
    if (_searchQuery.isEmpty) return _units;
    return _units.where((u) {
      final name = (u['name'] as String).toLowerCase();
      final shortName = (u['short_name'] as String).toLowerCase();
      return name.contains(_searchQuery) || shortName.contains(_searchQuery);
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
          'Manage Measuring Unit',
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
                              hintText: 'Search Unit',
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

                // Units List Card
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
                      child: _filteredUnits.isEmpty
                          ? Padding(
                              padding: const EdgeInsets.all(40.0),
                              child: Center(
                                child: Text(
                                  'No units found',
                                  style: TextStyle(color: _textMuted),
                                ),
                              ),
                            )
                          : ListView.separated(
                              shrinkWrap: true,
                              physics: const NeverScrollableScrollPhysics(),
                              itemCount: _filteredUnits.length,
                              separatorBuilder: (context, index) =>
                                  Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1),
                              itemBuilder: (context, index) {
                                final unit = _filteredUnits[index];
                                final name = unit['name'] as String;
                                final shortName = unit['short_name'] as String;

                                return ListTile(
                                  contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
                                  title: Text(
                                    name.toUpperCase(),
                                    style: TextStyle(
                                      color: _textColor,
                                      fontSize: 15,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                  subtitle: Text(
                                    shortName.toUpperCase(),
                                    style: TextStyle(color: _textMuted, fontSize: 13),
                                  ),
                                  trailing: Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      IconButton(
                                        icon: Icon(Icons.edit_outlined, color: _textColor.withValues(alpha: 0.8), size: 20),
                                        onPressed: () => _editUnitDialog(unit),
                                      ),
                                      IconButton(
                                        icon: const Icon(Icons.delete_outline, color: Color(0xFFEF4444), size: 20),
                                        onPressed: () => _confirmDelete(unit),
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
              onPressed: _addNewUnitDialog,
              style: ElevatedButton.styleFrom(
                backgroundColor: const Color(0xFF10B981),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
                elevation: 0,
              ),
              icon: const Icon(Icons.add, color: Colors.white),
              label: const Text(
                'Add New Unit',
                style: TextStyle(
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
        title: Text('Measuring Units', style: TextStyle(color: _textColor)),
        content: Text(
          'Measuring units specify how quantities are represented and measured for different inventory products.',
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

  void _addNewUnitDialog() {
    final TextEditingController nameController = TextEditingController();
    final TextEditingController shortNameController = TextEditingController();

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text('Add New Unit', style: TextStyle(color: _textColor)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: nameController,
              style: TextStyle(color: _textColor),
              autofocus: true,
              decoration: InputDecoration(
                hintText: 'Unit Name (e.g. Meters)',
                hintStyle: TextStyle(color: _textMuted),
                enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF10B981))),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: shortNameController,
              style: TextStyle(color: _textColor),
              decoration: InputDecoration(
                hintText: 'Short Name (e.g. MTR)',
                hintStyle: TextStyle(color: _textMuted),
                enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF10B981))),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('Cancel', style: TextStyle(color: _textMuted)),
          ),
          ElevatedButton(
            onPressed: () async {
              final name = nameController.text.trim();
              final shortName = shortNameController.text.trim();
              if (name.isEmpty || shortName.isEmpty) return;
              Navigator.pop(context);

              setState(() => _isLoading = true);
              try {
                final response = await ProductApiService.saveUnitToBackend(
                  name: name,
                  shortName: shortName,
                );

                await DatabaseHelper().saveUnitLocally(
                  name: name,
                  shortName: shortName,
                  remoteId: response.isSuccess ? (response.data?['id'] as int?) : null,
                );
                _loadUnits();
              } catch (e) {
                await DatabaseHelper().saveUnitLocally(name: name, shortName: shortName);
                _loadUnits();
              }
            },
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF10B981)),
            child: const Text('Save', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _editUnitDialog(Map<String, dynamic> unit) {
    final TextEditingController nameController = TextEditingController(text: unit['name']);
    final TextEditingController shortNameController = TextEditingController(text: unit['short_name']);

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text('Edit Unit', style: TextStyle(color: _textColor)),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: nameController,
              style: TextStyle(color: _textColor),
              autofocus: true,
              decoration: InputDecoration(
                hintText: 'Unit Name',
                hintStyle: TextStyle(color: _textMuted),
                enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF10B981))),
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: shortNameController,
              style: TextStyle(color: _textColor),
              decoration: InputDecoration(
                hintText: 'Short Name',
                hintStyle: TextStyle(color: _textMuted),
                enabledBorder: UnderlineInputBorder(borderSide: BorderSide(color: _dividerColor)),
                focusedBorder: const UnderlineInputBorder(borderSide: BorderSide(color: Color(0xFF10B981))),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: Text('Cancel', style: TextStyle(color: _textMuted)),
          ),
          ElevatedButton(
            onPressed: () async {
              final name = nameController.text.trim();
              final shortName = shortNameController.text.trim();
              if (name.isEmpty || shortName.isEmpty) return;
              Navigator.pop(context);

              setState(() => _isLoading = true);
              try {
                final remoteId = unit['id'] as int;
                final localId = unit['local_id'] as int;

                if (remoteId > 0) {
                  await ProductApiService.updateUnitInBackend(
                    id: remoteId,
                    name: name,
                    shortName: shortName,
                  );
                }

                final db = await DatabaseHelper().database;
                await db.update(
                  'units',
                  {
                    'name': name,
                    'short_name': shortName,
                  },
                  where: 'local_id = ?',
                  whereArgs: [localId],
                );
                _loadUnits();
              } catch (e) {
                _loadUnits();
              }
            },
            style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF10B981)),
            child: const Text('Save', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    );
  }

  void _confirmDelete(Map<String, dynamic> unit) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: _cardColor,
        title: Text('Delete Unit', style: TextStyle(color: _textColor)),
        content: Text(
          'Are you sure you want to delete unit "${unit['name']}"?',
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
                final remoteId = unit['id'] as int;
                final localId = unit['local_id'] as int;

                if (remoteId > 0) {
                  await ProductApiService.deleteUnitFromBackend(remoteId);
                }

                final db = await DatabaseHelper().database;
                await db.delete(
                  'units',
                  where: 'local_id = ?',
                  whereArgs: [localId],
                );
                _loadUnits();
              } catch (e) {
                _loadUnits();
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
