import 'dart:io';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'barcode_scanner_page.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../main.dart'; // For AppColors
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import '../utils/product_measurement.dart';

class AddItemPage extends StatefulWidget {
  final Map<String, dynamic>? itemToEdit;

  const AddItemPage({super.key, this.itemToEdit});

  @override
  State<AddItemPage> createState() => _AddItemPageState();
}

class _AddItemPageState extends State<AddItemPage>
    with SingleTickerProviderStateMixin {
  bool _isProduct = true;
  String? _businessType;
  late TabController _tabController;

  // Shared Controllers
  final _nameController = TextEditingController();
  final _salesPriceController =
      TextEditingController(); // Maps to sell_price (Product) or cost (Service)
  final _descriptionController = TextEditingController();

  // Product Specific Controllers
  final _purchasePriceController = TextEditingController();
  final _wholesalePriceController = TextEditingController();
  final _openingStockController = TextEditingController();
  final _openingSerialsController = TextEditingController();
  final _stockAlertLevelController = TextEditingController();
  final _skuController = TextEditingController();
  final _barcodeController = TextEditingController();
  final _conversionFactorController = TextEditingController(text: '1');
  final _packagePriceController = TextEditingController();
  String? _selectedPurchaseUnit;
  bool _useConversion = false;
  bool _showAdvancedSetup = false;
  bool _allowsDecimal = false;
  bool _trackSerials = false;
  bool _isElectronicsBranch = false;
  bool _openingStockInPackage = false;
  bool _stockAlertInPackage = false;
  bool _isSyncingBarcode = false;
  bool _didAutoUpdateBarcode = false;

  String _unitText(String en, String sw) =>
      Localizations.localeOf(context).languageCode == 'sw' ? sw : en;
  double get _conversionFactor =>
      double.tryParse(_conversionFactorController.text.trim()) ?? 0;
  String? get _mainUnit =>
      _useConversion ? _selectedPurchaseUnit : _selectedUnit;
  double get _stockBuyingPrice =>
      _isProduct && _useConversion
          ? ProductMeasurement.stockBuyingPrice(
                _purchasePriceController.text,
                factor: _conversionFactor,
              ) ??
              double.nan
          : double.tryParse(_purchasePriceController.text) ?? 0;

  void _toggleConversion(bool enabled) {
    setState(() {
      if (enabled) {
        _selectedPurchaseUnit = _selectedUnit;
        _selectedUnit = null;
        _packagePriceController.text = _salesPriceController.text;
        _conversionFactorController.text = '1';
      } else {
        _selectedUnit = _selectedPurchaseUnit;
        _selectedPurchaseUnit = null;
        _salesPriceController.text = _packagePriceController.text;
        _openingStockInPackage = false;
        _stockAlertInPackage = false;
      }
      _useConversion = enabled;
    });
  }

  double get _openingStockBase =>
      ProductMeasurement.toStockQuantity(
        _openingStockController.text,
        factor:
            _useConversion && _openingStockInPackage ? _conversionFactor : 1,
        allowsDecimal: _allowsDecimal,
      ) ??
      double.nan;
  double get _stockAlertBase =>
      ProductMeasurement.toStockQuantity(
        _stockAlertLevelController.text,
        factor: _useConversion && _stockAlertInPackage ? _conversionFactor : 1,
        allowsDecimal: _allowsDecimal,
        emptyValue: 10,
      ) ??
      double.nan;

  // Service Specific Controllers
  final _durationController = TextEditingController(); // In minutes

  // Online Store (ProductDescription)

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  bool _isOnlineVisible = false;
  final _fullDescriptionController = TextEditingController();
  final _tagsController = TextEditingController();
  final _seoKeywordsController = TextEditingController();

  List<File> _imageFiles = [];
  final ImagePicker _picker = ImagePicker();

  Future<void> _pickImageFromCamera() async {
    try {
      final XFile? photo = await _picker.pickImage(
        source: ImageSource.camera,
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 75,
      );
      if (photo != null) {
        setState(() {
          _imageFiles.add(File(photo.path));
        });
      }
    } on PlatformException catch (e) {
      if (e.code == 'channel-error') {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Please STOP (🟥) and Restart (▶️) the app to enable Camera access.',
            ),
            backgroundColor: Colors.red,
            duration: Duration(seconds: 5),
          ),
        );
      }
    } catch (e) {
      debugPrint('Error capturing photo from camera: $e');
    }
  }

  Future<void> _pickImages() async {
    try {
      final List<XFile> images = await _picker.pickMultiImage(
        maxWidth: 1024,
        maxHeight: 1024,
        imageQuality: 75,
      );
      if (images.isNotEmpty) {
        setState(() {
          _imageFiles.addAll(images.map((x) => File(x.path)));
        });
      }
    } on PlatformException catch (e) {
      if (e.code == 'channel-error') {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Please STOP (🟥) and Restart (▶️) the app to enable Image Upload.',
            ),
            backgroundColor: Colors.red,
            duration: Duration(seconds: 5),
          ),
        );
      }
    } catch (e) {
      debugPrint('Error picking images: $e');
    }
  }

  void _showImageSourceDialog() {
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';
    showModalBottomSheet(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        return Container(
          decoration: BoxDecoration(
            color: ThemeHelper.cardColor(ctx),
            borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
          ),
          child: SafeArea(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const SizedBox(height: 8),
                Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: ThemeHelper.dividerColor(ctx),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  isSwahili ? 'Chagua Picha ya Bidhaa' : 'Add Product Photo',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: ThemeHelper.textColor(ctx),
                  ),
                ),
                const SizedBox(height: 12),
                ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: Color(0xFFEFF6FF),
                    child: Icon(
                      Icons.camera_alt_rounded,
                      color: Color(0xFF2563EB),
                    ),
                  ),
                  title: Text(
                    isSwahili
                        ? 'Piga Picha kwa Kamera'
                        : 'Take Photo with Camera',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      color: ThemeHelper.textColor(ctx),
                    ),
                  ),
                  subtitle: Text(
                    isSwahili
                        ? 'Piga picha mpya ya bidhaa mara moja'
                        : 'Capture a new product photo using camera',
                    style: TextStyle(
                      fontSize: 11,
                      color: ThemeHelper.textMuted(ctx),
                    ),
                  ),
                  onTap: () {
                    Navigator.pop(ctx);
                    _pickImageFromCamera();
                  },
                ),
                ListTile(
                  leading: const CircleAvatar(
                    backgroundColor: Color(0xFFF0FDF4),
                    child: Icon(
                      Icons.photo_library_rounded,
                      color: Color(0xFF16A34A),
                    ),
                  ),
                  title: Text(
                    isSwahili ? 'Chagua kutoka Galari' : 'Choose from Gallery',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      color: ThemeHelper.textColor(ctx),
                    ),
                  ),
                  subtitle: Text(
                    isSwahili
                        ? 'Chagua picha moja au zaidi kutoka galari'
                        : 'Pick one or multiple photos from gallery',
                    style: TextStyle(
                      fontSize: 11,
                      color: ThemeHelper.textMuted(ctx),
                    ),
                  ),
                  onTap: () {
                    Navigator.pop(ctx);
                    _pickImages();
                  },
                ),
                const SizedBox(height: 16),
              ],
            ),
          ),
        );
      },
    );
  }

  void _removeImage(int index) {
    setState(() {
      _imageFiles.removeAt(index);
    });
  }

  String? _selectedCategory;
  String? _selectedUnit;
  final List<String> _categories = [];
  final List<String> _units = [];

  Future<void> _loadUnits() async {
    final dbHelper = DatabaseHelper();
    final localUnits = await dbHelper.getUnits();
    final unitNames =
        localUnits
            .map((e) => e['name']?.toString() ?? '')
            .where((name) => name.isNotEmpty)
            .toList();

    if (unitNames.isEmpty) {
      unitNames.addAll(['Pcs', 'Kg', 'Liters', 'Box', 'BAG']);
    }

    if (mounted) {
      setState(() {
        _units.clear();
        _units.addAll(unitNames.toSet());
        for (final unit in localUnits) {
          if (_selectedUnit == unit['short_name']) {
            _selectedUnit = unit['name']?.toString();
          }
          if (_selectedPurchaseUnit == unit['short_name']) {
            _selectedPurchaseUnit = unit['name']?.toString();
          }
        }
        if (_selectedPurchaseUnit != null &&
            !_units.contains(_selectedPurchaseUnit)) {
          _units.add(_selectedPurchaseUnit!);
        }
        if (_selectedUnit != null && !_units.contains(_selectedUnit)) {
          _units.add(_selectedUnit!);
        } else if (_selectedUnit == null &&
            _units.isNotEmpty &&
            _settingsDefaultUnit &&
            !_useConversion) {
          _selectedUnit = _units.first;
        }
      });
    }
  }

  void _showAddUnitDialog({bool forPurchase = false}) {
    final TextEditingController nameController = TextEditingController();
    final TextEditingController shortNameController = TextEditingController();
    showDialog(
      context: context,
      builder: (dialogContext) {
        return AlertDialog(
          title: const Text('Add New Unit'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(
                controller: nameController,
                decoration: const InputDecoration(
                  hintText: 'Enter unit name (e.g. Kilogram)',
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: shortNameController,
                decoration: const InputDecoration(
                  hintText: 'Enter short name (e.g. Kg)',
                ),
              ),
            ],
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: Text('Cancel', style: TextStyle(color: _textMuted)),
            ),
            ElevatedButton(
              onPressed: () async {
                final name = nameController.text.trim();
                final shortName = shortNameController.text.trim();
                if (name.isNotEmpty && shortName.isNotEmpty) {
                  Navigator.pop(dialogContext); // Dismiss dialog

                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text('Saving unit "$name"...'),
                        backgroundColor: AppColors.orange,
                      ),
                    );
                  }

                  // 1. Send to Backend
                  final result = await ProductApiService.saveUnitToBackend(
                    name: name,
                    shortName: shortName,
                  );

                  int? remoteId;
                  if (result.isSuccess && result.data != null) {
                    final data = result.data!['data'];
                    remoteId = data != null ? (data['id'] as int?) : null;
                  }

                  // 2. Save locally
                  await DatabaseHelper().saveUnitLocally(
                    name: name,
                    shortName: shortName,
                    remoteId: remoteId,
                  );

                  // 3. Reload units
                  await _loadUnits();

                  setState(() {
                    if (forPurchase) {
                      _selectedPurchaseUnit = name;
                      if (_selectedUnit == name) _selectedUnit = null;
                    } else {
                      _selectedUnit = name;
                      if (_useConversion && _selectedPurchaseUnit == name) {
                        _selectedUnit = null;
                      }
                    }
                    _enableMeasuredDecimals();
                  });

                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(
                          result.isSuccess
                              ? 'Unit "$name" added and synced successfully!'
                              : 'Unit "$name" saved locally (offline).',
                        ),
                        backgroundColor:
                            result.isSuccess ? Colors.green : Colors.orange,
                      ),
                    );
                  }
                }
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.orange,
              ),
              child: const Text('Add', style: TextStyle(color: Colors.white)),
            ),
          ],
        );
      },
    );
  }

  Future<void> _loadCategories() async {
    final dbHelper = DatabaseHelper();
    List<Map<String, dynamic>> localCats;
    if (_isProduct) {
      localCats = await dbHelper.getProductCategories();
    } else {
      localCats = await dbHelper.getServiceCategories();
    }

    final catNames =
        localCats
            .map((e) => e['name']?.toString() ?? '')
            .where((name) => name.isNotEmpty)
            .toList();

    if (catNames.isEmpty) {
      catNames.add(_isProduct ? 'General' : 'General Service');
    }

    if (mounted) {
      setState(() {
        _categories.clear();
        _categories.addAll(catNames);
        if (_selectedCategory != null &&
            !_categories.contains(_selectedCategory)) {
          _categories.add(_selectedCategory!);
        } else if (_selectedCategory == null && _categories.isNotEmpty) {
          _selectedCategory = _categories.first;
        }
      });
    }
  }

  void _showAddCategoryDialog() {
    final TextEditingController categoryController = TextEditingController();
    showDialog(
      context: context,
      builder: (dialogContext) {
        return AlertDialog(
          title: Text('Add New ${_isProduct ? 'Product' : 'Service'} Category'),
          content: TextField(
            controller: categoryController,
            decoration: const InputDecoration(hintText: 'Enter category name'),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: Text('Cancel', style: TextStyle(color: _textMuted)),
            ),
            ElevatedButton(
              onPressed: () async {
                final newCat = categoryController.text.trim();
                if (newCat.isNotEmpty) {
                  Navigator.pop(
                    dialogContext,
                  ); // Dismiss dialog using dialogContext

                  // Show loading feedback using outer page context
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text('Saving category "$newCat"...'),
                        backgroundColor: AppColors.orange,
                      ),
                    );
                  }

                  // 1. Send to Backend
                  final result = await ProductApiService.saveCategoryToBackend(
                    name: newCat,
                    isService: !_isProduct,
                  );

                  int? remoteId;
                  if (result.isSuccess && result.data != null) {
                    final data = result.data!['data'];
                    remoteId = data != null ? (data['id'] as int?) : null;
                  }

                  // 2. Save locally
                  if (_isProduct) {
                    await DatabaseHelper().saveProductCategoryLocally(
                      name: newCat,
                      remoteId: remoteId,
                    );
                  } else {
                    await DatabaseHelper().saveServiceCategoryLocally(
                      name: newCat,
                      remoteId: remoteId,
                    );
                  }

                  // 3. Reload categories
                  await _loadCategories();

                  setState(() {
                    _selectedCategory = newCat;
                  });

                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(
                          result.isSuccess
                              ? 'Category "$newCat" added and synced successfully!'
                              : 'Category "$newCat" saved locally (offline).',
                        ),
                        backgroundColor:
                            result.isSuccess ? Colors.green : Colors.orange,
                      ),
                    );
                  }
                }
              },
              style: ElevatedButton.styleFrom(
                backgroundColor: AppColors.orange,
              ),
              child: Text('Add', style: TextStyle(color: Colors.white)),
            ),
          ],
        );
      },
    );
  }

  bool _settingsUploadImage = true;
  bool _settingsBarcodeScanner = false;
  bool _settingsWholesalePrice = false;
  bool _settingsDefaultUnit = false;
  bool _settingsPartyWiseRate = false;

  Future<void> _loadItemSettings() async {
    final prefs = await SharedPreferences.getInstance();
    final owner = await DatabaseHelper().getOwner();
    setState(() {
      _businessType = owner?.businessType;
      _settingsUploadImage = prefs.getBool('settings_upload_image') ?? true;
      _settingsBarcodeScanner =
          prefs.getBool('settings_barcode_scanner') ?? false;
      _settingsWholesalePrice =
          prefs.getBool('settings_wholesale_price') ?? false;
      _settingsDefaultUnit = prefs.getBool('settings_default_unit') ?? false;
      _settingsPartyWiseRate =
          prefs.getBool('settings_party_wise_rate') ?? false;

      if (_businessType == 'pos') {
        _isProduct = true;
      }

      if (_settingsDefaultUnit &&
          widget.itemToEdit == null &&
          !_useConversion &&
          _units.isNotEmpty) {
        _selectedUnit = _units.first;
      }
    });
  }

  Future<void> _checkBranchType() async {
    final prefs = await SharedPreferences.getInstance();
    final branchId = prefs.getInt('current_branch_id');
    final branch = branchId != null
        ? await DatabaseHelper().getBranchById(branchId)
        : await DatabaseHelper().getBranch();
    if (mounted) {
      setState(() => _isElectronicsBranch = branch?.isElectronics ?? false);
    }
  }

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _loadItemSettings();
    _checkBranchType();

    if (widget.itemToEdit != null) {
      final item = widget.itemToEdit!;
      _isProduct = !(item['is_service'] ?? false);
      _nameController.text = item['name'] ?? '';
      _salesPriceController.text =
          (item['rawSalesPrice'] ?? item['sell_price'])?.toString() ?? '';
      _purchasePriceController.text =
          (item['rawPurchasePrice'] ?? item['buy_price'])?.toString() ?? '';
      _wholesalePriceController.text =
          (item['rawWholesalePrice']?.toString()) ?? '';
      final rawDesc = (item['description'] ?? '').toString();
      _descriptionController.text =
          rawDesc == 'No description' ? '' : rawDesc;

      final String existingSku = (item['sku'] ?? '').toString();
      _skuController.text =
          (existingSku.isNotEmpty && existingSku != 'N/A')
              ? existingSku
              : 'SKU-${DateTime.now().millisecondsSinceEpoch.toString().substring(5)}';

      final String existingBarcode = (item['barcode'] ?? '').toString();
      _barcodeController.text =
          existingBarcode == 'N/A' ? '' : existingBarcode;
      _openingStockController.text = (item['stock']?.toString()) ?? '';
      _selectedCategory = item['category'];

      final rawUnit = item['unit'];
      _selectedUnit =
          rawUnit is Map
              ? (rawUnit['name'] ?? rawUnit['short_name'])?.toString()
              : rawUnit?.toString();
      final rawPurchaseUnit = item['purchase_unit'];
      _selectedPurchaseUnit =
          item['purchase_unit_name']?.toString() ??
          (rawPurchaseUnit is Map
              ? (rawPurchaseUnit['name'] ?? rawPurchaseUnit['short_name'])
                  ?.toString()
              : rawPurchaseUnit?.toString());
      _useConversion =
          _selectedPurchaseUnit != null &&
          _selectedPurchaseUnit != _selectedUnit;
      _showAdvancedSetup = _useConversion;
      _conversionFactorController.text =
          (item['purchase_unit_factor'] ?? 1).toString();
      _packagePriceController.text =
          item['purchase_unit_sell_price']?.toString() ?? '';
      if (_useConversion) {
        final baseCost = double.tryParse(_purchasePriceController.text);
        if (baseCost != null) {
          _purchasePriceController.text = (baseCost * _conversionFactor)
              .toStringAsFixed(2);
        }
        // Older products may rely on the automatic package selling price.
        if (_packagePriceController.text.isEmpty) {
          final baseSale = double.tryParse(_salesPriceController.text);
          if (baseSale != null) {
            _packagePriceController.text = (baseSale * _conversionFactor)
                .toStringAsFixed(2);
          }
        }
      }
      _allowsDecimal =
          item['allows_decimal'] == null ||
          item['allows_decimal'] == true ||
          item['allows_decimal'] == 1;
      _trackSerials =
          item['track_serials'] == true || item['track_serials'] == 1;
      _stockAlertLevelController.text =
          (item['stock_alert_level'] ?? 10).toString();
      if (_selectedUnit != null && !_units.contains(_selectedUnit)) {
        _units.add(_selectedUnit!);
      }
      if (_selectedPurchaseUnit != null &&
          !_units.contains(_selectedPurchaseUnit)) {
        _units.add(_selectedPurchaseUnit!);
      }
    } else {
      _skuController.text =
          'SKU-${DateTime.now().millisecondsSinceEpoch.toString().substring(5)}';
    }

    // Load categories and units from SQLite on init
    _loadCategories();
    _loadUnits();
  }

  @override
  void dispose() {
    _tabController.dispose();
    _nameController.dispose();
    _salesPriceController.dispose();
    _purchasePriceController.dispose();
    _wholesalePriceController.dispose();
    _openingStockController.dispose();
    _openingSerialsController.dispose();
    _stockAlertLevelController.dispose();
    _skuController.dispose();
    _barcodeController.dispose();
    _conversionFactorController.dispose();
    _packagePriceController.dispose();
    _descriptionController.dispose();
    _durationController.dispose();
    _fullDescriptionController.dispose();
    _tagsController.dispose();
    _seoKeywordsController.dispose();
    super.dispose();
  }

  void _generateAutoSku() {
    final prefix = _isProduct ? 'PRD' : 'SVC';
    final randomDigits = (1000 + math.Random().nextInt(9000)).toString();
    setState(() {
      _skuController.text = '$prefix-$randomDigits';
    });
  }

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final isDesktop = constraints.maxWidth >= 800;
        final maxWidth = isDesktop ? 940.0 : double.infinity;

        return Scaffold(
          backgroundColor: _bgColor,
          appBar: AppBar(
            backgroundColor: _bgColor,
            elevation: 0,
            centerTitle: !isDesktop,
            leading: IconButton(
              icon: Icon(Icons.arrow_back, color: _textColor),
              onPressed: () => Navigator.pop(context, _didAutoUpdateBarcode),
            ),
            title: Text(
              widget.itemToEdit == null ? 'Add New Item' : 'Edit Item',
              style: TextStyle(
                color: _textColor,
                fontWeight: FontWeight.bold,
                fontSize: 18,
              ),
            ),
            actions: [
              if (_isProduct)
                Padding(
                  padding: const EdgeInsets.only(right: 12.0),
                  child: TextButton.icon(
                    onPressed: _isSyncingBarcode ? null : _startBarcodeScanner,
                    style: TextButton.styleFrom(
                      backgroundColor: const Color(
                        0xFF10B981,
                      ).withValues(alpha: 0.12),
                      foregroundColor: const Color(0xFF10B981),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 8,
                      ),
                    ),
                    icon:
                        _isSyncingBarcode
                            ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Color(0xFF10B981),
                              ),
                            )
                            : const Icon(
                              Icons.qr_code_scanner_rounded,
                              size: 18,
                            ),
                    label: Text(
                      _unitText('Scan Barcode', 'Scan Barcode'),
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 12,
                      ),
                    ),
                  ),
                ),
            ],
          ),
          body: Center(
            child: ConstrainedBox(
              constraints: BoxConstraints(maxWidth: maxWidth),
              child: Padding(
                padding: EdgeInsets.symmetric(
                  horizontal: isDesktop ? 24.0 : 16.0,
                  vertical: isDesktop ? 16.0 : 8.0,
                ),
                child: Container(
                  decoration:
                      isDesktop
                          ? BoxDecoration(
                            color: _cardColor,
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(color: _dividerColor),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.04),
                                blurRadius: 16,
                                offset: const Offset(0, 4),
                              ),
                            ],
                          )
                          : null,
                  child: Column(
                    children: [
                      Expanded(
                        child: SingleChildScrollView(
                          padding: EdgeInsets.all(isDesktop ? 24.0 : 12.0),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              // Photo upload header tile
                              if (_settingsUploadImage) ...[
                                _buildImagePicker(),
                                const SizedBox(height: 20),
                              ],

                              // Main Item Details Row
                              if (isDesktop)
                                Row(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Expanded(
                                      flex: 2,
                                      child: _buildTextField(
                                        label: 'Item Name *',
                                        controller: _nameController,
                                        hint: 'e.g. Coca Cola 500ml',
                                      ),
                                    ),
                                    const SizedBox(width: 16),
                                    Expanded(
                                      flex: 1,
                                      child: _buildDropdownField(
                                        label:
                                            _isProduct
                                                ? 'Category'
                                                : 'Service Category',
                                        value: _selectedCategory,
                                        items: _categories,
                                        onChanged:
                                            (val) => setState(
                                              () => _selectedCategory = val,
                                            ),
                                        trailingLabel: GestureDetector(
                                          onTap: _showAddCategoryDialog,
                                          child: Text(
                                            '+ Add New',
                                            style: TextStyle(
                                              color: AppColors.orange,
                                              fontWeight: FontWeight.bold,
                                              fontSize: 12,
                                            ),
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                )
                              else
                                Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    _buildTextField(
                                      label: 'Item Name *',
                                      controller: _nameController,
                                      hint: 'e.g. Coca Cola 500ml',
                                    ),
                                    const SizedBox(height: 16),
                                    _buildDropdownField(
                                      label:
                                          _isProduct
                                              ? 'Category'
                                              : 'Service Category',
                                      value: _selectedCategory,
                                      items: _categories,
                                      onChanged:
                                          (val) => setState(
                                            () => _selectedCategory = val,
                                          ),
                                      trailingLabel: GestureDetector(
                                        onTap: _showAddCategoryDialog,
                                        child: Text(
                                          '+ Add New',
                                          style: TextStyle(
                                            color: AppColors.orange,
                                            fontWeight: FontWeight.bold,
                                            fontSize: 12,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),

                              if (_businessType != 'pos') ...[
                                const SizedBox(height: 20),
                                Text(
                                  'Item Type',
                                  style: TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.bold,
                                    color: _textColor,
                                  ),
                                ),
                                const SizedBox(height: 8),
                                _buildTypeToggle(),
                              ],

                              const SizedBox(height: 24),

                              // Form Tabs Header
                              Container(
                                decoration: BoxDecoration(
                                  border: Border(
                                    bottom: BorderSide(color: _dividerColor),
                                  ),
                                ),
                                child: TabBar(
                                  controller: _tabController,
                                  labelColor: AppColors.orange,
                                  unselectedLabelColor: _textMuted,
                                  indicatorColor: AppColors.orange,
                                  indicatorWeight: 3,
                                  labelStyle: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                    fontSize: 14,
                                  ),
                                  tabs: const [
                                    Tab(text: 'Pricing & Inventory'),
                                    Tab(text: 'Additional Details'),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 20),

                              // Tab View Content (Fluid Scrollable)
                              AnimatedBuilder(
                                animation: _tabController,
                                builder: (context, _) {
                                  return _tabController.index == 0
                                      ? _buildPricingAndStockTab(isDesktop)
                                      : _buildAdditionalDetailsTab(isDesktop);
                                },
                              ),
                            ],
                          ),
                        ),
                      ),






                     // Sticky Bottom Action Bar
                      Container(
                        decoration: BoxDecoration(
                          color: _cardColor,
                          borderRadius:
                              isDesktop
                                  ? const BorderRadius.vertical(
                                    bottom: Radius.circular(20),
                                  )
                                  : null,
                          border: Border(top: BorderSide(color: _dividerColor)),
                          boxShadow: [
                            if (!isDesktop)
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.06),
                                blurRadius: 12,
                                offset: const Offset(0, -4),
                              ),
                          ],
                        ),
                        child: SafeArea(
                          top:
                              false, // Muhimu: Inaiinua button juu ya Navigation Bar ya simu pekee
                          child: Padding(
                            padding: EdgeInsets.fromLTRB(
                              isDesktop ? 24 : 16,
                              14,
                              isDesktop ? 24 : 16,
                              isDesktop ? 16 : 12,
                            ),
                            child: Row(
                              children: [
                                // Kitufe cha Cancel (Kinaonekana Desktop na Simu kwa uwiano mzuri)
                                Expanded(
                                  flex: isDesktop ? 0 : 1,
                                  child: SizedBox(
                                    height: 50,
                                    child: OutlinedButton(
                                      onPressed: () => Navigator.pop(context),
                                      style: OutlinedButton.styleFrom(
                                        padding: EdgeInsets.symmetric(
                                          horizontal: isDesktop ? 28 : 16,
                                        ),
                                        shape: RoundedRectangleBorder(
                                          borderRadius: BorderRadius.circular(
                                            12,
                                          ),
                                        ),
                                        side: BorderSide(
                                          color: _dividerColor,
                                          width: 1.2,
                                        ),
                                      ),
                                      child: Text(
                                        'Cancel',
                                        style: TextStyle(
                                          color: _textColor,
                                          fontSize: 15,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 12),

                                // Kitufe Kikuu cha Save / Update
                                Expanded(
                                  flex:
                                      isDesktop
                                          ? 1
                                          : 2, // Kwenye simu linachukua nafasi kubwa zaidi (2/3)
                                  child: SizedBox(
                                    height: 50,
                                    child: ElevatedButton.icon(
                                      onPressed: _saveItem,
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: AppColors.orange,
                                        foregroundColor: Colors.white,
                                        elevation: 0,
                                        shape: RoundedRectangleBorder(
                                          borderRadius: BorderRadius.circular(
                                            12,
                                          ),
                                        ),
                                      ),
                                      icon: const Icon(
                                        Icons.check_circle_outline_rounded,
                                        size: 20,
                                      ),
                                      label: Text(
                                        widget.itemToEdit == null
                                            ? 'Save Item'
                                            : 'Update Item',
                                        style: const TextStyle(
                                          fontSize: 15,
                                          fontWeight: FontWeight.bold,
                                          letterSpacing: 0.2,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),







                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }

  Widget _buildTypeToggle() {
    return Row(
      children: [
        Expanded(
          child: GestureDetector(
            onTap: () {
              setState(() {
                _isProduct = true;
                _selectedCategory = null;
              });
              _loadCategories();
            },
            child: Container(
              padding: const EdgeInsets.symmetric(vertical: 12),
              decoration: BoxDecoration(
                color: _isProduct ? AppColors.orange : _cardColor,
                borderRadius: const BorderRadius.only(
                  topLeft: Radius.circular(10),
                  bottomLeft: Radius.circular(10),
                ),
                border: Border.all(
                  color: _isProduct ? AppColors.orange : _dividerColor,
                ),
              ),
              alignment: Alignment.center,
              child: Text(
                'Product',
                style: TextStyle(
                  color: _isProduct ? Colors.white : _textMuted,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ),
        ),
        Expanded(
          child: GestureDetector(
            onTap: () {
              setState(() {
                _isProduct = false;
                _selectedCategory = null;
              });
              _loadCategories();
            },
            child: Container(
              padding: const EdgeInsets.symmetric(vertical: 12),
              decoration: BoxDecoration(
                color: !_isProduct ? AppColors.orange : _cardColor,
                borderRadius: const BorderRadius.only(
                  topRight: Radius.circular(10),
                  bottomRight: Radius.circular(10),
                ),
                border: Border.all(
                  color: !_isProduct ? AppColors.orange : _dividerColor,
                ),
              ),
              alignment: Alignment.center,
              child: Text(
                'Service',
                style: TextStyle(
                  color: !_isProduct ? Colors.white : _textMuted,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildPricingAndStockTab(bool isDesktop) {
    final mainSaleController =
        _isProduct && _useConversion
            ? _packagePriceController
            : _salesPriceController;
    final sellPrice = double.tryParse(mainSaleController.text) ?? 0;
    final buyPrice = double.tryParse(_purchasePriceController.text) ?? 0;
    final profit = sellPrice - buyPrice;
    final margin = sellPrice > 0 ? profit / sellPrice * 100 : 0;
    final mainName = _mainUnit ?? _unitText('unit', 'kipimo');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (_isProduct) ...[
          _buildDropdownField(
            label:
                _useConversion
                    ? _unitText('Large unit', 'Kipimo kikubwa')
                    : _unitText('Unit', 'Kipimo'),
            value: _mainUnit,
            items: _units,
            onChanged:
                (value) => setState(() {
                  if (_useConversion) {
                    _selectedPurchaseUnit = value;
                    if (_selectedUnit == value) _selectedUnit = null;
                  } else {
                    _selectedUnit = value;
                  }
                  _enableMeasuredDecimals();
                }),
            trailingLabel: GestureDetector(
              onTap: () => _showAddUnitDialog(forPurchase: _useConversion),
              child: Text(
                _unitText('+ Add New', '+ Ongeza Mpya'),
                style: const TextStyle(
                  color: AppColors.orange,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ),
          _buildDecimalQuantitySwitch(),
          const SizedBox(height: 10),
          Align(
            alignment: Alignment.centerLeft,
            child: OutlinedButton.icon(
              onPressed: () {
                setState(() {
                  _showAdvancedSetup = !_showAdvancedSetup;
                });
              },
              icon: Icon(
                _showAdvancedSetup ? Icons.expand_less : Icons.tune_rounded,
                size: 18,
                color: AppColors.orange,
              ),
              label: Text(
                _showAdvancedSetup
                    ? _unitText('Hide Advanced Setup', 'Ficha Advanced Setup')
                    : _unitText(
                      'Advanced Setup (Unit Conversion)',
                      'Advanced Setup (Badili Vipimo)',
                    ),
                style: const TextStyle(
                  color: AppColors.orange,
                  fontWeight: FontWeight.w600,
                  fontSize: 13,
                ),
              ),
              style: OutlinedButton.styleFrom(
                side: BorderSide(
                  color: AppColors.orange.withValues(alpha: 0.5),
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                padding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 10,
                ),
              ),
            ),
          ),
          if (_showAdvancedSetup) ...[
            const SizedBox(height: 12),
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: _dividerColor.withValues(alpha: 0.15),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: _dividerColor),
              ),
              child: _buildUnitConversionSettings(),
            ),
          ],
          const SizedBox(height: 16),
          _buildTextField(
            label: _unitText('Barcode (Optional)', 'Barcode (Si lazima)'),
            controller: _barcodeController,
            hint: _unitText(
              'Tap scanner icon to scan automatically',
              'Bonyeza scanner kusoma barcode moja kwa moja',
            ),
            suffixIcon: IconButton(
              icon:
                  _isSyncingBarcode
                      ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Color(0xFF10B981),
                        ),
                      )
                      : const Icon(
                        Icons.qr_code_scanner_rounded,
                        color: Color(0xFF10B981),
                      ),
              tooltip: _unitText('Scan Barcode', 'Scan Barcode'),
              onPressed: _isSyncingBarcode ? null : _startBarcodeScanner,
            ),
          ),
          if (_isProduct && (_isElectronicsBranch || _trackSerials)) ...[
            const SizedBox(height: 8),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              secondary: const Icon(Icons.qr_code_scanner, color: Color(0xFF1264F4)),
              title: Text(
                _unitText('Track IMEI / Serial Numbers', 'Fuatilia Namba za IMEI / Serial'),
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 14,
                  color: _textColor,
                ),
              ),
              subtitle: Text(
                _unitText(
                  'Record unique IMEI or serial for each device unit.',
                  'Washa utambuzi wa IMEI au Serial kwa kila kifaa kinachoingia/kutoka.',
                ),
                style: TextStyle(color: _textMuted, fontSize: 12),
              ),
              value: _trackSerials,
              onChanged: (val) {
                setState(() {
                  _trackSerials = val;
                  if (val) _allowsDecimal = false;
                });
              },
            ),
            if (_trackSerials && widget.itemToEdit == null) ...[
              _buildTextField(
                label: _unitText('Opening stock IMEI / Serial numbers', 'IMEI / Serial za stoku ya mwanzo'),
                controller: _openingSerialsController,
                hint: _unitText('One device per line. Separate its identifiers with commas.', 'Kifaa kimoja kwa kila mstari. Tenganisha IMEI zake kwa koma.'),
                maxLines: 4,
              ),
            ],
          ],
          const SizedBox(height: 20),
          Text(
            _unitText('Stock quantities', 'Kiasi cha stoku'),
            style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 12),
          if (widget.itemToEdit == null) ...[
            _buildStockQuantityField(opening: true),
            const SizedBox(height: 16),
          ],
          _buildStockQuantityField(opening: false),
          const SizedBox(height: 20),
          Text(
            _unitText(
              'Product prices / $mainName',
              'Bei za bidhaa / $mainName',
            ),
            style: TextStyle(color: _textColor, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 12),
          _buildTextField(
            label: _unitText(
              'Buying Price / $mainName (TZS)',
              'Bei ya kununua / $mainName (TZS)',
            ),
            controller: _purchasePriceController,
            hint: '0.00',
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            onChanged: (_) => setState(() {}),
          ),
          if (_useConversion && _stockBuyingPrice.isFinite) ...[
            const SizedBox(height: 6),
            Text(
              '= TZS ${_stockBuyingPrice.toStringAsFixed(2)} / ${_selectedUnit ?? _unitText('small unit', 'kipimo kidogo')}',
              style: TextStyle(color: _textMuted),
            ),
          ],
          const SizedBox(height: 16),
        ],
        _buildTextField(
          label:
              _isProduct
                  ? _unitText(
                    'Selling Price / $mainName (TZS)',
                    'Bei ya kuuza / $mainName (TZS)',
                  )
                  : 'Service Cost (TZS)',
          controller: mainSaleController,
          hint: '0.00',
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          onChanged: (_) => setState(() {}),
        ),
        if (_isProduct && (sellPrice > 0 || buyPrice > 0)) ...[
          const SizedBox(height: 12),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: (profit >= 0 ? Colors.green : Colors.redAccent).withValues(
                alpha: 0.1,
              ),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              _unitText(
                'Profit / $mainName: TZS ${profit.toStringAsFixed(2)} (${margin.toStringAsFixed(1)}% margin)',
                'Faida / $mainName: TZS ${profit.toStringAsFixed(2)} (${margin.toStringAsFixed(1)}%)',
              ),
              style: TextStyle(
                color: profit >= 0 ? Colors.green : Colors.redAccent,
              ),
            ),
          ),
        ],
        if (_isProduct && _settingsWholesalePrice) ...[
          const SizedBox(height: 16),
          _buildTextField(
            label: _unitText(
              'Wholesale Price / ${_selectedUnit ?? mainName} (Optional)',
              'Bei ya jumla / ${_selectedUnit ?? mainName} (Si lazima)',
            ),
            controller: _wholesalePriceController,
            hint: '0.00',
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
          ),
        ],
        if (!_isProduct) ...[
          const SizedBox(height: 16),
          _buildTextField(
            label: 'Duration (Minutes)',
            controller: _durationController,
            hint: 'e.g. 60',
            keyboardType: TextInputType.number,
          ),
          const SizedBox(height: 20),
          Text(
            'Services do not require stock tracking.',
            style: TextStyle(color: _textMuted, fontStyle: FontStyle.italic),
          ),
        ],
      ],
    );
  }

  Widget _buildUnitConversionSettings() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SwitchListTile.adaptive(
          contentPadding: EdgeInsets.zero,
          title: Text(
            _unitText(
              'Convert to a smaller unit',
              'Convert kwenda kipimo kidogo',
            ),
            style: TextStyle(color: _textColor),
          ),
          subtitle: Text(
            _unitText(
              'Example: 1 Box = 12 Pieces.',
              'Mfano: Box 1 = Pieces 12.',
            ),
            style: TextStyle(color: _textMuted),
          ),
          value: _useConversion,
          onChanged: _toggleConversion,
        ),
        if (_useConversion) ...[
          _buildDropdownField(
            label: _unitText('Small unit', 'Kipimo kidogo'),
            value: _selectedUnit,
            items:
                _units.where((unit) => unit != _selectedPurchaseUnit).toList(),
            onChanged: (value) => setState(() {
              _selectedUnit = value;
              _enableMeasuredDecimals();
            }),
            trailingLabel: GestureDetector(
              onTap: () => _showAddUnitDialog(),
              child: Text(
                _unitText('+ Add New', '+ Ongeza Mpya'),
                style: const TextStyle(
                  color: AppColors.orange,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ),
          ),
          const SizedBox(height: 12),
          _buildTextField(
            label: _unitText(
              'How many ${_selectedUnit ?? 'small units'} in 1 ${_selectedPurchaseUnit ?? 'large unit'}?',
              'Kuna ${_selectedUnit ?? 'vipimo vidogo'} vingapi kwenye ${_selectedPurchaseUnit ?? 'kipimo kikubwa'} 1?',
            ),
            controller: _conversionFactorController,
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: 8),
          Text(
            '1 ${_selectedPurchaseUnit ?? _unitText('large unit', 'kipimo kikubwa')} = ${_conversionFactorController.text} ${_selectedUnit ?? _unitText('small units', 'vipimo vidogo')}',
            style: TextStyle(color: _textMuted),
          ),
          const SizedBox(height: 12),
          _buildTextField(
            label: _unitText(
              'Selling Price / ${_selectedUnit ?? 'small unit'} (TZS)',
              'Bei ya kuuza / ${_selectedUnit ?? 'kipimo kidogo'} (TZS)',
            ),
            controller: _salesPriceController,
            hint: '0.00',
            keyboardType: const TextInputType.numberWithOptions(decimal: true),
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: 6),
          Text(
            _unitText(
              'Set the small-unit selling price separately from the large-unit price.',
              'Weka bei ya kipimo kidogo tofauti na bei ya kipimo kikubwa.',
            ),
            style: TextStyle(color: _textMuted),
          ),
        ],


      ],
    );
  }

  void _enableMeasuredDecimals() {
    if (!_trackSerials && ProductMeasurement.isMeasuredUnit(_selectedUnit)) {
      _allowsDecimal = true;
    }
  }

  Widget _buildDecimalQuantitySwitch() {
    return SwitchListTile.adaptive(
      contentPadding: EdgeInsets.zero,
      title: Text(
        _unitText('Allow decimal quantities', 'Ruhusu quantity ya desimali'),
        style: TextStyle(color: _textColor),
      ),
      subtitle: Text(
        _unitText(
          'For example 4.5 m or 0.250 kg, up to 3 decimal places.',
          'Mfano mita 4.5 au kilo 0.250, desimali zisizozidi 3.',
        ),
        style: TextStyle(color: _textMuted),
      ),
      value: _allowsDecimal,
      onChanged:
          _trackSerials
              ? null
              : (value) => setState(() => _allowsDecimal = value),
    );
  }

  Widget _buildStockQuantityField({required bool opening}) {
    final inPackage = opening ? _openingStockInPackage : _stockAlertInPackage;
    final unit =
        _useConversion && inPackage ? _selectedPurchaseUnit : _selectedUnit;
    final baseQuantity = opening ? _openingStockBase : _stockAlertBase;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _buildTextField(
          label:
              opening
                  ? _unitText(
                    'Opening Stock (${unit ?? 'unit'})',
                    'Stoku ya mwanzo (${unit ?? 'kipimo'})',
                  )
                  : _unitText(
                    'Low Stock Alert (${unit ?? 'unit'})',
                    'Tahadhari ya stoku (${unit ?? 'kipimo'})',
                  ),
          controller:
              opening ? _openingStockController : _stockAlertLevelController,
          hint: opening ? '0' : '10',
          keyboardType: const TextInputType.numberWithOptions(decimal: true),
          onChanged: (_) => setState(() {}),
        ),
        if (_useConversion) ...[
          const SizedBox(height: 8),
          DropdownButtonFormField<bool>(
            value: inPackage,
            decoration: InputDecoration(
              labelText: _unitText('Quantity unit', 'Kipimo cha kiasi'),
            ),
            items: [
              DropdownMenuItem(
                value: false,
                child: Text(
                  _selectedUnit ?? _unitText('Small unit', 'Kipimo kidogo'),
                ),
              ),
              DropdownMenuItem(
                value: true,
                child: Text(
                  _selectedPurchaseUnit ??
                      _unitText('Large unit', 'Kipimo kikubwa'),
                ),
              ),
            ],
            onChanged:
                (value) => setState(() {
                  if (opening) {
                    _openingStockInPackage = value ?? false;
                  } else {
                    _stockAlertInPackage = value ?? false;
                  }
                }),
          ),
          if (baseQuantity.isFinite) ...[
            const SizedBox(height: 6),
            Text(
              '${_unitText('Stored as', 'Itahifadhiwa kama')}: $baseQuantity ${_selectedUnit ?? ''}',
              style: TextStyle(color: _textMuted),
            ),
          ],
        ],
      ],
    );
  }

  Widget _buildAdditionalDetailsTab(bool isDesktop) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (_isProduct) ...[
          if (isDesktop)
            Row(
              children: [
                Expanded(
                  child: _buildTextField(
                    label: 'SKU (Optional)',
                    controller: _skuController,
                    hint: 'e.g. ITEM-001',
                    suffixIcon: IconButton(
                      icon: const Icon(
                        Icons.autorenew_rounded,
                        color: Color(0xFF10B981),
                        size: 18,
                      ),
                      tooltip: 'Auto-generate SKU',
                      onPressed: _generateAutoSku,
                    ),
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: _buildTextField(
                    label: 'Barcode (Optional)',
                    controller: _barcodeController,
                    hint: 'Scan or type',
                    suffixIcon: IconButton(
                      icon:
                          _isSyncingBarcode
                              ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Color(0xFF10B981),
                                ),
                              )
                              : const Icon(
                                Icons.qr_code_scanner_rounded,
                                color: Color(0xFF10B981),
                              ),
                      onPressed: _isSyncingBarcode ? null : _startBarcodeScanner,
                    ),
                  ),
                ),
              ],
            )
          else
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildTextField(
                  label: 'SKU (Optional)',
                  controller: _skuController,
                  hint: 'e.g. ITEM-001',
                  suffixIcon: IconButton(
                    icon: const Icon(
                      Icons.autorenew_rounded,
                      color: Color(0xFF10B981),
                      size: 18,
                    ),
                    tooltip: 'Auto-generate SKU',
                    onPressed: _generateAutoSku,
                  ),
                ),
                const SizedBox(height: 16),
                _buildTextField(
                  label: 'Barcode (Optional)',
                  controller: _barcodeController,
                  hint: 'Scan or type',
                  suffixIcon: IconButton(
                    icon:
                        _isSyncingBarcode
                            ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Color(0xFF10B981),
                              ),
                            )
                            : const Icon(
                              Icons.qr_code_scanner_rounded,
                              color: Color(0xFF10B981),
                            ),
                    onPressed: _isSyncingBarcode ? null : _startBarcodeScanner,
                  ),
                ),
              ],
            ),
          const SizedBox(height: 16),
        ],

        _buildTextField(
          label: 'Short Description (Optional)',
          controller: _descriptionController,
          hint: 'Enter brief item details...',
          maxLines: 2,
        ),
        const SizedBox(height: 20),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Icon(Icons.language, color: AppColors.orange, size: 20),
                const SizedBox(width: 8),
                Text(
                  'Visible on Online Store?',
                  style: TextStyle(
                    fontSize: 14,
                    color: _textColor,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
            Switch(
              value: _isOnlineVisible,
              onChanged: (val) => setState(() => _isOnlineVisible = val),
              activeColor: AppColors.orange,
            ),
          ],
        ),
        if (_isOnlineVisible) ...[
          const SizedBox(height: 16),
          _buildTextField(
            label: 'Full Description',
            controller: _fullDescriptionController,
            hint: 'Enter detailed description for online shoppers...',
            maxLines: 3,
          ),
          const SizedBox(height: 16),
          if (isDesktop)
            Row(
              children: [
                Expanded(
                  child: _buildTextField(
                    label: 'Tags',
                    controller: _tagsController,
                    hint: 'e.g. fresh, drink',
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: _buildTextField(
                    label: 'SEO Keywords',
                    controller: _seoKeywordsController,
                    hint: 'e.g. buy soda, cheap drinks',
                  ),
                ),
              ],
            )
          else
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _buildTextField(
                  label: 'Tags',
                  controller: _tagsController,
                  hint: 'e.g. fresh, drink',
                ),
                const SizedBox(height: 16),
                _buildTextField(
                  label: 'SEO Keywords',
                  controller: _seoKeywordsController,
                  hint: 'e.g. buy soda, cheap drinks',
                ),
              ],
            ),
        ],
      ],
    );
  }

  Widget _buildImagePicker() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              'Item Images',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.bold,
                color: _textMuted,
              ),
            ),
            GestureDetector(
              onTap: _showImageSourceDialog,
              child: Text(
                '+ Add Image',
                style: TextStyle(
                  color: AppColors.orange,
                  fontWeight: FontWeight.bold,
                  fontSize: 12,
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        if (_imageFiles.isEmpty)
          GestureDetector(
            onTap: _showImageSourceDialog,
            child: Container(
              height: 120,
              width: double.infinity,
              decoration: BoxDecoration(
                color: _dividerColor.withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(
                  color: _dividerColor,
                  style: BorderStyle.solid,
                ),
              ),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(
                    Icons.add_a_photo_outlined,
                    color: AppColors.orange.withValues(alpha: 0.7),
                    size: 38,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Tap to take photo or select from gallery',
                    style: TextStyle(
                      color: _textMuted.withValues(alpha: 0.8),
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
            ),
          )
        else
          SizedBox(
            height: 120,
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              itemCount: _imageFiles.length + 1,
              itemBuilder: (context, index) {
                if (index == _imageFiles.length) {
                  return GestureDetector(
                    onTap: _showImageSourceDialog,
                    child: Container(
                      width: 100,
                      margin: EdgeInsets.only(right: 8),
                      decoration: BoxDecoration(
                        color: _dividerColor.withValues(alpha: 0.2),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: _dividerColor,
                          style: BorderStyle.solid,
                        ),
                      ),
                      child: Center(
                        child: Icon(
                          Icons.add,
                          color: AppColors.orange.withValues(alpha: 0.5),
                          size: 30,
                        ),
                      ),
                    ),
                  );
                }
                return Container(
                  width: 100,
                  margin: EdgeInsets.only(right: 8),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(8),
                    border: Border.all(color: _dividerColor),
                  ),
                  child: Stack(
                    fit: StackFit.expand,
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: Image.file(
                          _imageFiles[index],
                          fit: BoxFit.cover,
                        ),
                      ),
                      Positioned(
                        top: 4,
                        right: 4,
                        child: GestureDetector(
                          onTap: () => _removeImage(index),
                          child: Container(
                            padding: EdgeInsets.all(4),
                            decoration: BoxDecoration(
                              color: Colors.redAccent,
                              shape: BoxShape.circle,
                            ),
                            child: Icon(
                              Icons.close,
                              color: Colors.white,
                              size: 14,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
          ),
      ],
    );
  }

  Widget _buildTextField({
    required String label,
    required TextEditingController controller,
    String? hint,
    TextInputType? keyboardType,
    int maxLines = 1,
    Widget? suffixIcon,
    ValueChanged<String>? onChanged,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.bold,
            color: _textMuted,
          ),
        ),
        const SizedBox(height: 6),
        TextField(
          controller: controller,
          keyboardType: keyboardType,
          maxLines: maxLines,
          onChanged: onChanged,
          decoration: InputDecoration(
            hintText: hint,
            hintStyle: TextStyle(color: _textMuted.withValues(alpha: 0.5)),
            contentPadding: EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            suffixIcon: suffixIcon,
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: BorderSide(color: _dividerColor),
            ),
            enabledBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: BorderSide(color: _dividerColor),
            ),
            focusedBorder: OutlineInputBorder(
              borderRadius: BorderRadius.circular(8),
              borderSide: BorderSide(color: AppColors.orange),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildDropdownField({
    required String label,
    required String? value,
    required List<String> items,
    required ValueChanged<String?> onChanged,
    Widget? trailingLabel,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              label,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.bold,
                color: _textMuted,
              ),
            ),
            if (trailingLabel != null) trailingLabel,
          ],
        ),
        const SizedBox(height: 6),
        Container(
          padding: EdgeInsets.symmetric(horizontal: 14),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(8),
            border: Border.all(color: _dividerColor),
          ),
          child: DropdownButtonHideUnderline(
            child: DropdownButton<String>(
              dropdownColor: _cardColor,
              isExpanded: true,
              value: value,
              hint: Text(
                'Select',
                style: TextStyle(color: _textMuted.withValues(alpha: 0.5)),
              ),
              icon: Icon(Icons.keyboard_arrow_down, color: _textMuted),
              items:
                  items.map((String item) {
                    return DropdownMenuItem<String>(
                      value: item,
                      child: Text(item, style: TextStyle(color: _textColor)),
                    );
                  }).toList(),
              onChanged: onChanged,
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _saveItem() async {
    if (_nameController.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Item name is required'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    if (_isProduct) {
      String? error;
      if (_useConversion &&
          (_selectedUnit == null ||
              _selectedPurchaseUnit == null ||
              _selectedUnit == _selectedPurchaseUnit)) {
        error = _unitText(
          'Choose different stock and package units.',
          'Chagua vipimo tofauti vya stoku na kifurushi.',
        );
      } else if (_useConversion &&
          (ProductMeasurement.parseNonnegative(
                    _conversionFactorController.text,
                    decimalPlaces: 6,
                  ) ==
                  null ||
              _conversionFactor <= 0)) {
        error = _unitText(
          'Enter a positive conversion factor with at most 6 decimal places.',
          'Weka conversion factor kubwa kuliko sifuri, yenye desimali zisizozidi 6.',
        );
      } else if (_useConversion &&
          _packagePriceController.text.trim().isNotEmpty &&
          ProductMeasurement.parseNonnegative(
                _packagePriceController.text,
                decimalPlaces: 2,
              ) ==
              null) {
        error = _unitText(
          'Enter a nonnegative package selling price with at most 2 decimal places.',
          'Weka bei ya kifurushi isiyo hasi, yenye desimali zisizozidi 2.',
        );
      } else if (_useConversion &&
          (!_stockBuyingPrice.isFinite ||
              ProductMeasurement.parseNonnegative(
                    _packagePriceController.text,
                    decimalPlaces: 2,
                  ) ==
                  null ||
              ProductMeasurement.parseNonnegative(
                    _salesPriceController.text,
                    decimalPlaces: 2,
                  ) ==
                  null)) {
        error = _unitText(
          'Enter buying and selling prices for the large unit and a selling price for the small unit.',
          'Weka bei za kununua na kuuza kipimo kikubwa, pamoja na bei ya kuuza kipimo kidogo.',
        );
      } else if ((widget.itemToEdit == null && !_openingStockBase.isFinite) ||
          !_stockAlertBase.isFinite) {
        error = _unitText(
          'Stock quantities must be nonnegative and follow the decimal setting (at most 3 decimal places).',
          'Quantity ya stoku lazima isiwe hasi na ifuate ruhusa ya desimali (zisizozidi 3).',
        );
      }
      if (error == null && _trackSerials && widget.itemToEdit == null) {
        final devices = _openingSerialsController.text.trim().split(RegExp(r'\r\n|\r|\n')).where((line) => line.trim().isNotEmpty).toList();
        final identifiers = devices.expand((line) => line.split(',')).map((id) => id.trim().toUpperCase()).toList();
        if (devices.length != _openingStockBase || identifiers.any((id) => id.isEmpty) || identifiers.toSet().length != identifiers.length) {
          error = _unitText('Enter one device per stock unit, with unique IMEI / serial numbers.', 'Weka kifaa kimoja kwa kila kipimo cha stoku, chenye IMEI / serial zisizojirudia.');
        }
      }
      if (error != null) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(error), backgroundColor: Colors.red),
        );
        return;
      }
    }

    try {
      // 1. Save locally first
      int localId;
      if (widget.itemToEdit != null) {
        localId =
            widget.itemToEdit!['local_id'] ?? widget.itemToEdit!['id'] ?? 0;
        await DatabaseHelper().updateInventoryItem(
          localId: localId,
          name: _nameController.text.trim(),
          category: _selectedCategory ?? 'General',
          unit: _selectedUnit,
          purchaseUnit: _useConversion ? _selectedPurchaseUnit : null,
          purchaseUnitFactor: _useConversion ? _conversionFactor : 1,
          purchaseUnitSellPrice:
              _useConversion
                  ? double.tryParse(_packagePriceController.text)
                  : null,
          allowsDecimal: _allowsDecimal,
          trackSerials: _trackSerials,
          sellPrice: double.tryParse(_salesPriceController.text) ?? 0.0,
          buyPrice: _stockBuyingPrice,
          sku: _skuController.text.trim(),
          barcode: _barcodeController.text.trim(),
          alertLevel: _stockAlertBase,
          description: _descriptionController.text.trim(),
          isOnlineVisible: _isOnlineVisible,
          isService: _isProduct ? 0 : 1,
          wholesalePrice: double.tryParse(_wholesalePriceController.text),
        );
      } else {
        localId = await DatabaseHelper().saveInventoryItem(
          name: _nameController.text.trim(),
          category: _selectedCategory ?? 'General',
          unit: _selectedUnit,
          purchaseUnit: _useConversion ? _selectedPurchaseUnit : null,
          purchaseUnitFactor: _useConversion ? _conversionFactor : 1,
          purchaseUnitSellPrice:
              _useConversion
                  ? double.tryParse(_packagePriceController.text)
                  : null,
          allowsDecimal: _allowsDecimal,
          trackSerials: _trackSerials,
          sellPrice: double.tryParse(_salesPriceController.text) ?? 0.0,
          buyPrice: _stockBuyingPrice,
          sku: _skuController.text.trim(),
          barcode: _barcodeController.text.trim(),
          openingSerialEntries: _trackSerials ? _openingSerialsController.text.trim() : null,
          openingStock: _openingStockBase,
          alertLevel: _stockAlertBase,
          description: _descriptionController.text.trim(),
          isOnlineVisible: _isOnlineVisible,
          isService: _isProduct ? 0 : 1,
          wholesalePrice: double.tryParse(_wholesalePriceController.text),
        );
      }

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            '${_isProduct ? 'Product' : 'Service'} "${_nameController.text}" saved locally! Syncing to backend...',
          ),
          backgroundColor: AppColors.orange,
        ),
      );

      // 2. Sync to Backend
      int? remoteCategoryId;
      if (_selectedCategory != null && _selectedCategory!.isNotEmpty) {
        final db = await DatabaseHelper().database;
        final categoryTable =
            _isProduct ? 'product_categories' : 'service_categories';
        final catMaps = await db.query(
          categoryTable,
          where: 'name = ?',
          whereArgs: [_selectedCategory],
        );
        if (catMaps.isNotEmpty) {
          remoteCategoryId = catMaps.first['id'] as int?;
        }
      }

      String? syncError;
      bool isSuccess;
      int? remoteId;
      String? remoteImagePath;

      if (!_isProduct) {
        final branch = await DatabaseHelper().getBranch();
        final branchId = branch?.id ?? 1;

        final serviceData = {
          'service_category_id': remoteCategoryId,
          'branch_id': branchId,
          'name': _nameController.text.trim(),
          'price': double.tryParse(_salesPriceController.text) ?? 0.0,
          'cost': double.tryParse(_salesPriceController.text) ?? 0.0,
          'duration': 30, // Default duration
          'description': _descriptionController.text.trim(),
          'status': true,
        };

        final result = await ProductApiService.saveServiceToBackend(
          serviceData: serviceData,
          serviceId: widget.itemToEdit?['id'],
        );

        isSuccess = result.isSuccess;
        if (result.isSuccess && result.data != null) {
          remoteId = result.data!['id'] as int?;
        }
      } else {
        final localRows = await (await DatabaseHelper().database).query(
          'products',
          where: 'local_id = ?',
          whereArgs: [localId],
        );
        final productData = {
          ...await ProductApiService.productUnitPayload(localRows.first),
          'branch_id': localRows.first['branch_id'],
          'name': _nameController.text.trim(),
          'category_id': remoteCategoryId,
          'unit': _selectedUnit,
          'sell_price': double.tryParse(_salesPriceController.text) ?? 0.0,
          'buy_price': _stockBuyingPrice,
          'wholesale_price':
              double.tryParse(_wholesalePriceController.text) ?? 0.0,
          'sku': _skuController.text.trim(),
          'barcode': _barcodeController.text.trim(),
          'stock_alert_level': _stockAlertBase,
          if (widget.itemToEdit == null) 'initial_stock': _openingStockBase,
          'description': _descriptionController.text.trim(),
          'is_service': false,
          'status': 'active',
          'is_online_visible': _isOnlineVisible,
          'track_serials': _trackSerials,
          'full_description': _fullDescriptionController.text.trim(),
          'tags': _tagsController.text.trim(),
          'seo_keywords': _seoKeywordsController.text.trim(),
        };

        int? backendProductId = widget.itemToEdit?['id'];

        File? mainImage;
        List<File> additionalImages = [];
        if (_imageFiles.isNotEmpty) {
          mainImage = _imageFiles.first;
          if (_imageFiles.length > 1) {
            additionalImages = _imageFiles.sublist(1);
          }
        }

        var result = await ProductApiService.saveProductToBackend(
          productData: productData,
          productId: backendProductId,
          mainImage: mainImage,
          additionalImages: additionalImages,
        );

        if (!result.isSuccess &&
            widget.itemToEdit != null &&
            !_trackSerials &&
            widget.itemToEdit!['track_serials'] != true &&
            widget.itemToEdit!['track_serials'] != 1 &&
            _barcodeController.text.trim().isNotEmpty) {
          result = await ProductApiService.updateProductBarcode(
            productId: backendProductId,
            barcode: _barcodeController.text.trim(),
            productName: _nameController.text.trim(),
            sku: _skuController.text.trim(),
            branchId: localRows.first['branch_id'] as int?,
          );
        }

        isSuccess = result.isSuccess;
        syncError = result.message;
        if (result.isSuccess) {
          if (result.data != null && result.data['data'] != null) {
            final backendData = result.data['data'];
            remoteId =
                backendData['id'] is int
                    ? backendData['id']
                    : int.tryParse(backendData['id']?.toString() ?? '');
            remoteImagePath = backendData['image']?.toString();
          }
        }
      }

      if (!mounted) return;

      if (isSuccess) {
        if (remoteId != null) {
          if (!_isProduct) {
            await DatabaseHelper().markServiceAsSynced(localId, remoteId);
          } else {
            await DatabaseHelper().markProductAsSynced(
              localId,
              remoteId,
              imagePath: remoteImagePath,
            );
          }
        }

        if (!mounted) return;

        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Successfully synced to backend!'),
            backgroundColor: Colors.green,
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(syncError ?? 'Saved locally, but backend sync failed.'),
            backgroundColor: Colors.orange,
          ),
        );
      }

      if (!mounted) return;

      Navigator.pop(
        context,
        true,
      ); // Return true so InventoryPage knows it should refresh!
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Error saving item: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  Future<void> _startBarcodeScanner() async {
    final scannedCode = await Navigator.push<String>(
      context,
      MaterialPageRoute(builder: (context) => const BarcodeScannerPage()),
    );
    if (scannedCode == null || scannedCode.trim().isEmpty) return;

    final cleanCode = scannedCode.trim();
    if (!mounted) return;

    setState(() {
      _barcodeController.text = cleanCode;
    });

    if (widget.itemToEdit != null && _isProduct) {
      await _autoUpdateBarcodeOnEdit(cleanCode);
    } else if (mounted) {
      ScaffoldMessenger.of(context).hideCurrentSnackBar();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            _unitText(
              'Barcode "$cleanCode" captured and saved!',
              'Barcode "$cleanCode" imechukuliwa na kuhifadhiwa!',
            ),
          ),
          backgroundColor: const Color(0xFF10B981),
          duration: const Duration(seconds: 2),
        ),
      );
    }
  }

  Future<void> _autoUpdateBarcodeOnEdit(String cleanBarcode) async {
    if (_isSyncingBarcode || widget.itemToEdit == null) return;

    setState(() {
      _isSyncingBarcode = true;
    });

    try {
      final int localId =
          widget.itemToEdit!['local_id'] ?? widget.itemToEdit!['id'] ?? 0;

      // 1. Update local SQLite immediately
      await DatabaseHelper().updateInventoryItem(
        localId: localId,
        name: _nameController.text.trim(),
        category: _selectedCategory ?? 'General',
        unit: _selectedUnit,
        purchaseUnit: _useConversion ? _selectedPurchaseUnit : null,
        purchaseUnitFactor: _useConversion ? _conversionFactor : 1,
        purchaseUnitSellPrice:
            _useConversion
                ? double.tryParse(_packagePriceController.text)
                : null,
        allowsDecimal: _allowsDecimal,
        sellPrice: double.tryParse(_salesPriceController.text) ?? 0.0,
        buyPrice: _stockBuyingPrice,
        sku: _skuController.text.trim(),
        barcode: cleanBarcode,
        alertLevel: _stockAlertBase,
        description: _descriptionController.text.trim(),
        isOnlineVisible: _isOnlineVisible,
        isService: _isProduct ? 0 : 1,
        wholesalePrice: double.tryParse(_wholesalePriceController.text),
      );

      widget.itemToEdit!['barcode'] = cleanBarcode;
      _didAutoUpdateBarcode = true;

      if (mounted) {
        ScaffoldMessenger.of(context).hideCurrentSnackBar();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              _unitText(
                'Barcode "$cleanBarcode" saved locally! Updating backend...',
                'Barcode "$cleanBarcode" imehifadhiwa local! Inatuma backend...',
              ),
            ),
            backgroundColor: AppColors.orange,
            duration: const Duration(seconds: 1),
          ),
        );
      }

      // 2. Sync to backend immediately via dedicated barcode mechanism
      final db = await DatabaseHelper().database;
      final localRows = await db.query(
        'products',
        where: 'local_id = ?',
        whereArgs: [localId],
      );

      final Map<String, dynamic> row =
          localRows.isNotEmpty ? localRows.first : widget.itemToEdit!;
      final int? backendProductId =
          int.tryParse(row['id']?.toString() ?? '') ??
          int.tryParse(widget.itemToEdit?['id']?.toString() ?? '');
      final int? branchId = int.tryParse(row['branch_id']?.toString() ?? '');

      final result = await ProductApiService.updateProductBarcode(
        productId: backendProductId,
        barcode: cleanBarcode,
        productName: _nameController.text.trim(),
        sku: _skuController.text.trim(),
        branchId: branchId,
      );

      if (result.isSuccess) {
        int? remoteId = backendProductId;
        String? remoteImagePath;
        if (result.data != null && result.data['data'] != null) {
          final backendData = result.data['data'];
          remoteId =
              backendData['id'] is int
                  ? backendData['id']
                  : int.tryParse(backendData['id']?.toString() ?? '') ??
                      remoteId;
          remoteImagePath = backendData['image']?.toString();
        }
        if (remoteId != null) {
          await DatabaseHelper().markProductAsSynced(
            localId,
            remoteId,
            imagePath: remoteImagePath,
          );
        }
        if (mounted) {
          ScaffoldMessenger.of(context).hideCurrentSnackBar();
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(
                _unitText(
                  'Barcode "$cleanBarcode" updated locally & on backend!',
                  'Barcode "$cleanBarcode" imeboreshwa local na backend!',
                ),
              ),
              backgroundColor: const Color(0xFF10B981),
              duration: const Duration(seconds: 2),
            ),
          );
        }
      } else if (mounted) {
        ScaffoldMessenger.of(context).hideCurrentSnackBar();
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              _unitText(
                'Barcode saved locally (${result.message ?? 'will sync when online'}).',
                'Barcode imehifadhiwa local (${result.message ?? 'ita-sync mtandao ukirudi'}).',
              ),
            ),
            backgroundColor: Colors.orange,
            duration: const Duration(seconds: 3),
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Error updating barcode: $e'),
            backgroundColor: Colors.red,
          ),
        );
      }
    } finally {
      if (mounted) {
        setState(() {
          _isSyncingBarcode = false;
        });
      }
    }
  }
}
