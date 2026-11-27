import 'dart:io';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../main.dart'; // AppColors
import '../utils/theme_helper.dart';
import '../utils/image_helper.dart';
import '../services/database_helper.dart';
import '../services/product_api_service.dart';
import '../widgets/report_bottom_nav_bar.dart';

class EditProductDescriptionPage extends StatefulWidget {
  final Map<String, dynamic> item;

  const EditProductDescriptionPage({super.key, required this.item});

  @override
  State<EditProductDescriptionPage> createState() =>
      _EditProductDescriptionPageState();
}

class _EditProductDescriptionPageState
    extends State<EditProductDescriptionPage> {
  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  final Color _greenColor = const Color(0xFF10B981);
  final Color _blueColor = AppColors.primaryBlue;
  final Color _orangeColor = const Color(0xFFF59E0B);

  late TextEditingController _titleController;
  late TextEditingController _shortDescController;
  late TextEditingController _fullDescController;
  late TextEditingController _seoKeywordsController;
  late TextEditingController _tagInputController;

  bool _isOnlineVisible = false;
  bool _isLoading = true;
  bool _isSaving = false;

  final List<Map<String, String>> _specifications = [];
  final List<String> _tags = [];
  List<String> _existingImageUrls = [];
  final List<File> _newPickedImages = [];

  @override
  void initState() {
    super.initState();
    final String initialName = widget.item['name'] ?? '';
    _titleController = TextEditingController(text: initialName);
    _shortDescController = TextEditingController(
      text: widget.item['description'] ?? '',
    );
    _fullDescController = TextEditingController();
    _seoKeywordsController = TextEditingController();
    _tagInputController = TextEditingController();
    _isOnlineVisible = widget.item['is_online_visible'] == true;
    _extractImages(widget.item, null);

    _loadExistingDescription();
  }

  void _extractImages(Map<String, dynamic> itemMap, Map<String, dynamic>? remoteData) {
    final Set<String> imagesSet = {};

    void addClean(dynamic raw) {
      final cleaned = ImageHelper.cleanImagePath(raw);
      if (cleaned != null && cleaned.isNotEmpty) {
        imagesSet.add(cleaned);
      }
    }

    addClean(remoteData?['image'] ?? itemMap['image']);

    final descriptions = remoteData?['descriptions'] as List<dynamic>?;
    if (descriptions != null) {
      for (var desc in descriptions) {
        if (desc is Map && desc['images'] != null) {
          dynamic rawImgs = desc['images'];
          if (rawImgs is String && (rawImgs.startsWith('[') || rawImgs.startsWith('{'))) {
            try {
              rawImgs = json.decode(rawImgs);
            } catch (_) {}
          }
          if (rawImgs is List) {
            for (var img in rawImgs) {
              addClean(img);
            }
          } else {
            addClean(rawImgs);
          }
        }
      }
    }

    dynamic addImgs = remoteData?['additional_images'] ?? itemMap['additional_images'];
    if (addImgs is String && (addImgs.startsWith('[') || addImgs.startsWith('{'))) {
      try {
        addImgs = json.decode(addImgs);
      } catch (_) {}
    }
    if (addImgs is List) {
      for (var img in addImgs) {
        addClean(img);
      }
    } else if (addImgs != null) {
      addClean(addImgs);
    }

    _existingImageUrls = imagesSet.toList();
  }

  Future<void> _pickImage() async {
    final picker = ImagePicker();
    final XFile? image = await picker.pickImage(
      source: ImageSource.gallery,
      maxWidth: 1024,
      maxHeight: 1024,
      imageQuality: 75,
    );

    if (image != null) {
      setState(() {
        _newPickedImages.add(File(image.path));
      });
    }
  }

  void _showImagePreview(ImageProvider imageProvider) {
    showDialog(
      context: context,
      builder: (context) => Dialog(
        backgroundColor: Colors.transparent,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Align(
              alignment: Alignment.topRight,
              child: IconButton(
                icon: const Icon(Icons.close_rounded, color: Colors.white, size: 28),
                onPressed: () => Navigator.pop(context),
              ),
            ),
            ClipRRect(
              borderRadius: BorderRadius.circular(16),
              child: Image(
                image: imageProvider,
                fit: BoxFit.contain,
              ),
            ),
          ],
        ),
      ),
    );
  }

  @override
  void dispose() {
    _titleController.dispose();
    _shortDescController.dispose();
    _fullDescController.dispose();
    _seoKeywordsController.dispose();
    _tagInputController.dispose();
    super.dispose();
  }

  void _populateFieldsFromMap(Map<String, dynamic> descMap) {
    if (descMap['title']?.toString().isNotEmpty == true) {
      _titleController.text = descMap['title'].toString();
    }
    if (descMap['short_description']?.toString().isNotEmpty == true) {
      _shortDescController.text = descMap['short_description'].toString();
    }
    if (descMap['full_description']?.toString().isNotEmpty == true) {
      _fullDescController.text = descMap['full_description'].toString();
    }
    if (descMap['seo_keywords']?.toString().isNotEmpty == true) {
      _seoKeywordsController.text = descMap['seo_keywords'].toString();
    }
    if (descMap['is_online_visible'] != null) {
      _isOnlineVisible =
          descMap['is_online_visible'] == 1 ||
          descMap['is_online_visible'] == true;
    }

    // Parse Specs
    if (descMap['specifications'] != null) {
      try {
        final rawSpecs = descMap['specifications'];
        final parsed = rawSpecs is String ? json.decode(rawSpecs) : rawSpecs;
        if (parsed is List) {
          _specifications.clear();
          for (var row in parsed) {
            if (row is Map) {
              _specifications.add({
                'key': row['key']?.toString() ?? '',
                'value': row['value']?.toString() ?? '',
              });
            }
          }
        }
      } catch (_) {}
    }

    // Parse Tags
    if (descMap['tags'] != null) {
      try {
        final rawTags = descMap['tags'];
        final parsed = rawTags is String ? json.decode(rawTags) : rawTags;
        if (parsed is List) {
          _tags.clear();
          for (var t in parsed) {
            if (t != null && t.toString().isNotEmpty) {
              _tags.add(t.toString());
            }
          }
        }
      } catch (_) {}
    }
  }

  Future<void> _loadExistingDescription() async {
    setState(() => _isLoading = true);
    try {
      final int localId = widget.item['local_id'] as int;
      final int? remoteId = widget.item['id'] as int?;

      // 1. Load from local SQLite first
      final descMap = await DatabaseHelper().getProductDescription(
        localId,
        remoteId,
      );

      if (descMap != null) {
        _populateFieldsFromMap(descMap);
      }

      // 2. Fetch fresh storefront data from backend API if remoteId exists
      if (remoteId != null && remoteId > 0) {
        try {
          final result =
              await ProductApiService.fetchSingleProductFromBackend(remoteId);
          if (result.isSuccess && result.data != null) {
            final productData = result.data!;
            final descriptionsList =
                productData['descriptions'] as List<dynamic>?;
            Map<String, dynamic>? remoteDesc;
            if (descriptionsList != null && descriptionsList.isNotEmpty) {
              remoteDesc = Map<String, dynamic>.from(descriptionsList.first);
            }

            final title =
                remoteDesc?['title']?.toString() ??
                productData['name']?.toString() ??
                '';
            final shortDesc =
                remoteDesc?['short_description']?.toString() ??
                productData['description']?.toString() ??
                '';
            final fullDesc =
                remoteDesc?['full_description']?.toString() ??
                productData['description']?.toString() ??
                '';
            final seoKeywords = remoteDesc?['seo_keywords']?.toString() ?? '';
            final isOnlineVisible =
                remoteDesc?['is_online_visible'] == 1 ||
                remoteDesc?['is_online_visible'] == true ||
                productData['is_online_visible'] == 1 ||
                productData['is_online_visible'] == true;

            String? specsJson;
            if (remoteDesc?['specifications'] != null) {
              specsJson = json.encode(remoteDesc!['specifications']);
            }
            String? tagsJson;
            if (remoteDesc?['tags'] != null) {
              tagsJson = json.encode(remoteDesc!['tags']);
            }

            // Save backend description to local SQLite
            await DatabaseHelper().saveProductDescriptionLocal(
              localId: localId,
              productId: remoteId,
              title: title,
              shortDescription: shortDesc,
              fullDescription: fullDesc,
              seoKeywords: seoKeywords,
              isOnlineVisible: isOnlineVisible,
              specificationsJson: specsJson,
              tagsJson: tagsJson,
            );

            if (mounted) {
              setState(() {
                _extractImages(widget.item, productData);
                _populateFieldsFromMap({
                  'title': title,
                  'short_description': shortDesc,
                  'full_description': fullDesc,
                  'seo_keywords': seoKeywords,
                  'is_online_visible': isOnlineVisible,
                  'specifications': specsJson,
                  'tags': tagsJson,
                });
              });
            }
          }
        } catch (e) {
          debugPrint(
            'Could not fetch product description from backend, using local: $e',
          );
        }
      }
    } catch (e) {
      debugPrint('Error in _loadExistingDescription: $e');
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> _saveDescription() async {
    final title = _titleController.text.trim();
    if (title.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Tafadhali ingiza Title ya Mtandaoni'),
          backgroundColor: Colors.red,
        ),
      );
      return;
    }

    setState(() => _isSaving = true);
    final messenger = ScaffoldMessenger.of(context);

    try {
      final int localId = widget.item['local_id'] as int;
      final int? remoteId = widget.item['id'] as int?;

      final String shortDesc = _shortDescController.text.trim();
      final String fullDesc = _fullDescController.text.trim();
      final String seoKeywords = _seoKeywordsController.text.trim();
      final specsJson = json.encode(_specifications);
      final tagsJson = json.encode(_tags);

      // 1. Save Locally
      await DatabaseHelper().saveProductDescriptionLocal(
        localId: localId,
        productId: remoteId,
        title: title,
        shortDescription: shortDesc,
        fullDescription: fullDesc,
        seoKeywords: seoKeywords,
        isOnlineVisible: _isOnlineVisible,
        specificationsJson: specsJson,
        tagsJson: tagsJson,
      );

      // 2. Save to Backend API if synced remoteId exists
      if (remoteId != null && remoteId > 0) {
        final res = await ProductApiService.saveProductDescription(
          productId: remoteId,
          title: title,
          shortDescription: shortDesc,
          fullDescription: fullDesc,
          seoKeywords: seoKeywords,
          isOnlineVisible: _isOnlineVisible,
          specifications: _specifications,
          tags: _tags,
          newImages: _newPickedImages,
        );

        if (res.isSuccess) {
          await DatabaseHelper().markProductAsSynced(localId, remoteId);
          _newPickedImages.clear();
          await _loadExistingDescription();
        }
      }

      messenger.showSnackBar(
        SnackBar(
          backgroundColor: _greenColor,
          behavior: SnackBarBehavior.floating,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
          content: const Row(
            children: [
              Icon(Icons.check_circle_rounded, color: Colors.white),
              SizedBox(width: 8),
              Expanded(
                child: Text(
                  '🌐 Online storefront information saved successfully!',
                  style: TextStyle(fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
        ),
      );

      if (mounted) {
        Navigator.pop(context, true);
      }
    } catch (e) {
      messenger.showSnackBar(
        SnackBar(
          content: Text('Error saving information: $e'),
          backgroundColor: Colors.red,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _isSaving = false);
      }
    }
  }

  void _addSpecification() {
    setState(() {
      _specifications.add({'key': '', 'value': ''});
    });
  }

  void _removeSpecification(int index) {
    setState(() {
      _specifications.removeAt(index);
    });
  }

  void _addTag() {
    final text = _tagInputController.text.trim();
    if (text.isNotEmpty && !_tags.contains(text)) {
      setState(() {
        _tags.add(text);
        _tagInputController.clear();
      });
    }
  }

  void _removeTag(String tag) {
    setState(() {
      _tags.remove(tag);
    });
  }

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.sizeOf(context).width;
    final useLargeScreenLayout = screenWidth >= 900;

    return Scaffold(
      backgroundColor: _bgColor,
      appBar: AppBar(
        backgroundColor: _cardColor,
        elevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: _textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'Edit Storefront Info',
          style: TextStyle(
            color: _textColor,
            fontSize: 16,
            fontWeight: FontWeight.bold,
          ),
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 12),
            child: ElevatedButton.icon(
              onPressed: _isSaving ? null : _saveDescription,
              icon:
                  _isSaving
                      ? const SizedBox(
                        width: 14,
                        height: 14,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                      : const Icon(Icons.save_rounded, size: 16),
              label: Text(_isSaving ? 'Saving...' : 'Save'),
              style: ElevatedButton.styleFrom(
                backgroundColor: _greenColor,
                foregroundColor: Colors.white,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(10),
                ),
                padding: const EdgeInsets.symmetric(
                  horizontal: 14,
                  vertical: 8,
                ),
              ),
            ),
          ),
        ],
      ),
      body: LayoutBuilder(
        builder: (context, constraints) {
          final useWideContent = constraints.maxWidth >= 900;
          final horizontalPadding = useWideContent ? 32.0 : 16.0;
          final bottomPadding = useWideContent ? 32.0 : 96.0;
          final maxContentWidth =
              constraints.maxWidth >= 1440
                  ? 1280.0
                  : constraints.maxWidth >= 1100
                      ? 1120.0
                      : double.infinity;

          if (_isLoading) {
            return Center(child: CircularProgressIndicator(color: _greenColor));
          }

          return SingleChildScrollView(
            padding: EdgeInsets.fromLTRB(
              horizontalPadding,
              16,
              horizontalPadding,
              bottomPadding,
            ),
            child: Align(
              alignment: Alignment.topCenter,
              child: ConstrainedBox(
                constraints: BoxConstraints(maxWidth: maxContentWidth),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Subtitle Banner Card
                    Container(
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: _greenColor.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(
                          color: _greenColor.withValues(alpha: 0.2),
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            Icons.storefront_rounded,
                            color: _greenColor,
                            size: 24,
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  widget.item['name'] ?? 'Product',
                                  style: TextStyle(
                                    color: _textColor,
                                    fontSize: 15,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  'Configure detailed descriptions and online storefront features for customers.',
                                  style: TextStyle(
                                    color: _textMuted,
                                    fontSize: 11,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 16),

                    // SECTION 1: Online Visibility Switch Card
                    _buildCard(
                      title: '1. Storefront Visibility & Status',
                      icon: Icons.visibility_rounded,
                      child: Row(
                        children: [
                          Icon(
                            _isOnlineVisible
                                ? Icons.language_rounded
                                : Icons.lock_outline_rounded,
                            color:
                                _isOnlineVisible ? _greenColor : _orangeColor,
                            size: 24,
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Show Online (Storefront)',
                                  style: TextStyle(
                                    color: _textColor,
                                    fontSize: 14,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                Text(
                                  _isOnlineVisible
                                      ? 'This item is LIVE on the online storefront'
                                      : 'In-store only (hidden from online storefront)',
                                  style: TextStyle(
                                    color: _textMuted,
                                    fontSize: 11,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Switch(
                            value: _isOnlineVisible,
                            activeColor: _greenColor,
                            onChanged: (val) {
                              setState(() => _isOnlineVisible = val);
                            },
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 16),

                    // SECTION: Product & Storefront Gallery Images Card
                    _buildCard(
                      title: 'Storefront Images & Gallery (${_existingImageUrls.length + _newPickedImages.length})',
                      icon: Icons.photo_library_rounded,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Bonyeza picha yoyote kuiona vizuri (Full View) au ongeza picha mpya ya bidhaa.',
                            style: TextStyle(color: _textMuted, fontSize: 11),
                          ),
                          const SizedBox(height: 12),
                          SizedBox(
                            height: 110,
                            child: ListView(
                              scrollDirection: Axis.horizontal,
                              children: [
                                // Pick image button
                                GestureDetector(
                                  onTap: _pickImage,
                                  child: Container(
                                    width: 90,
                                    margin: const EdgeInsets.only(right: 10),
                                    decoration: BoxDecoration(
                                      color: _greenColor.withValues(alpha: 0.08),
                                      borderRadius: BorderRadius.circular(12),
                                      border: Border.all(
                                        color: _greenColor.withValues(alpha: 0.4),
                                        style: BorderStyle.solid,
                                        width: 1.5,
                                      ),
                                    ),
                                    child: Column(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Icon(Icons.add_a_photo_rounded, color: _greenColor, size: 28),
                                        const SizedBox(height: 4),
                                        Text(
                                          'Ongeza Picha',
                                          style: TextStyle(
                                            color: _greenColor,
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),

                                // Existing Remote/Local Image Cards
                                for (int i = 0; i < _existingImageUrls.length; i++) ...[
                                  Builder(
                                    builder: (context) {
                                      final imgProvider = ImageHelper.getProductImage(_existingImageUrls[i]);
                                      final isMain = i == 0;
                                      return GestureDetector(
                                        onTap: () => _showImagePreview(imgProvider),
                                        child: Container(
                                          width: 90,
                                          margin: const EdgeInsets.only(right: 10),
                                          decoration: BoxDecoration(
                                            borderRadius: BorderRadius.circular(12),
                                            border: Border.all(color: _dividerColor),
                                            image: DecorationImage(
                                              image: imgProvider,
                                              fit: BoxFit.cover,
                                            ),
                                          ),
                                          child: Stack(
                                            children: [
                                              Positioned(
                                                bottom: 4,
                                                left: 4,
                                                right: 4,
                                                child: Container(
                                                  padding: const EdgeInsets.symmetric(vertical: 2, horizontal: 4),
                                                  decoration: BoxDecoration(
                                                    color: isMain ? _greenColor : Colors.black.withValues(alpha: 0.7),
                                                    borderRadius: BorderRadius.circular(6),
                                                  ),
                                                  child: Text(
                                                    isMain ? 'Main Image' : 'Gallery #$i',
                                                    textAlign: TextAlign.center,
                                                    style: const TextStyle(
                                                      color: Colors.white,
                                                      fontSize: 8,
                                                      fontWeight: FontWeight.bold,
                                                    ),
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      );
                                    },
                                  ),
                                ],

                                // Newly Picked Local Files
                                for (int i = 0; i < _newPickedImages.length; i++) ...[
                                  Builder(
                                    builder: (context) {
                                      final file = _newPickedImages[i];
                                      final imgProvider = FileImage(file);
                                      return GestureDetector(
                                        onTap: () => _showImagePreview(imgProvider),
                                        child: Container(
                                          width: 90,
                                          margin: const EdgeInsets.only(right: 10),
                                          decoration: BoxDecoration(
                                            borderRadius: BorderRadius.circular(12),
                                            border: Border.all(color: _greenColor, width: 1.5),
                                            image: DecorationImage(
                                              image: imgProvider,
                                              fit: BoxFit.cover,
                                            ),
                                          ),
                                          child: Stack(
                                            children: [
                                              Positioned(
                                                top: 4,
                                                right: 4,
                                                child: GestureDetector(
                                                  onTap: () {
                                                    setState(() {
                                                      _newPickedImages.removeAt(i);
                                                    });
                                                  },
                                                  child: Container(
                                                    padding: const EdgeInsets.all(2),
                                                    decoration: const BoxDecoration(
                                                      color: Colors.red,
                                                      shape: BoxShape.circle,
                                                    ),
                                                    child: const Icon(Icons.close, color: Colors.white, size: 12),
                                                  ),
                                                ),
                                              ),
                                              Positioned(
                                                bottom: 4,
                                                left: 4,
                                                right: 4,
                                                child: Container(
                                                  padding: const EdgeInsets.symmetric(vertical: 2, horizontal: 4),
                                                  decoration: BoxDecoration(
                                                    color: _blueColor,
                                                    borderRadius: BorderRadius.circular(6),
                                                  ),
                                                  child: const Text(
                                                    'New Upload',
                                                    textAlign: TextAlign.center,
                                                    style: TextStyle(
                                                      color: Colors.white,
                                                      fontSize: 8,
                                                      fontWeight: FontWeight.bold,
                                                    ),
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      );
                                    },
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 16),

                    const SizedBox(height: 16),

                    // SECTION 2: Basic Info Card
                    _buildCard(
                      title: '2. Product Information',
                      icon: Icons.article_rounded,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _buildLabel('Online Title *'),
                          _buildTextField(
                            controller: _titleController,
                            hint: 'Product title as shown online',
                          ),
                          const SizedBox(height: 12),
                          _buildLabel('Short Description'),
                          _buildTextField(
                            controller: _shortDescController,
                            hint: 'Brief product summary',
                            maxLines: 2,
                          ),
                          const SizedBox(height: 12),
                          _buildLabel('Full Detailed Description'),
                          _buildTextField(
                            controller: _fullDescController,
                            hint: 'Detailed product features and usage instructions...',
                            maxLines: 5,
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 16),

                    // SECTION 3: Specifications / Features Card
                    _buildCard(
                      title: '3. Specifications & Features',
                      icon: Icons.tune_rounded,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Add key-value specifications such as Color, Storage, RAM, Size, etc.',
                            style: TextStyle(color: _textMuted, fontSize: 11),
                          ),
                          const SizedBox(height: 12),
                          if (_specifications.isEmpty)
                            Padding(
                              padding: const EdgeInsets.symmetric(vertical: 8),
                              child: Text(
                                'No specifications added yet.',
                                style: TextStyle(
                                  color: _textMuted,
                                  fontSize: 12,
                                  fontStyle: FontStyle.italic,
                                ),
                              ),
                            ),
                          ..._specifications.asMap().entries.map((entry) {
                            final idx = entry.key;
                            final spec = entry.value;
                            return Padding(
                              padding: const EdgeInsets.only(bottom: 8.0),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: _buildTextField(
                                      hint: 'Key (e.g. Color)',
                                      initialValue: spec['key'],
                                      onChanged:
                                          (val) => _specifications[idx]['key'] =
                                              val,
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: _buildTextField(
                                      hint: 'Value (e.g. Black)',
                                      initialValue: spec['value'],
                                      onChanged:
                                          (val) =>
                                              _specifications[idx]['value'] =
                                                  val,
                                    ),
                                  ),
                                  IconButton(
                                    icon: const Icon(
                                      Icons.delete_outline,
                                      color: Colors.red,
                                      size: 20,
                                    ),
                                    onPressed: () => _removeSpecification(idx),
                                  ),
                                ],
                              ),
                            );
                          }),
                          const SizedBox(height: 8),
                          OutlinedButton.icon(
                            onPressed: _addSpecification,
                            icon: const Icon(Icons.add, size: 16),
                            label: const Text('Add Specification'),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: _greenColor,
                              side: BorderSide(color: _greenColor),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 16),

                    // SECTION 4: Product Tags & SEO Card
                    _buildCard(
                      title: '4. Tags & SEO Keywords',
                      icon: Icons.sell_rounded,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _buildLabel('SEO Keywords'),
                          _buildTextField(
                            controller: _seoKeywordsController,
                            hint: 'e.g. iphone 15, apple, smartphone, dodoma',
                          ),
                          const SizedBox(height: 14),
                          _buildLabel('Product Tags'),
                          Row(
                            children: [
                              Expanded(
                                child: _buildTextField(
                                  controller: _tagInputController,
                                  hint: 'Enter tag (e.g. Phones)',
                                ),
                              ),
                              const SizedBox(width: 8),
                              ElevatedButton(
                                onPressed: _addTag,
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: _blueColor,
                                  foregroundColor: Colors.white,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                ),
                                child: const Text('Add Tag'),
                              ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          Wrap(
                            spacing: 6,
                            runSpacing: 6,
                            children:
                                _tags.map((tag) {
                                  return Chip(
                                    label: Text(
                                      tag,
                                      style: const TextStyle(
                                        fontSize: 11,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                    backgroundColor: _blueColor.withValues(
                                      alpha: 0.1,
                                    ),
                                    side: BorderSide(
                                      color: _blueColor.withValues(alpha: 0.3),
                                    ),
                                    deleteIcon: const Icon(
                                      Icons.close,
                                      size: 14,
                                    ),
                                    onDeleted: () => _removeTag(tag),
                                  );
                                }).toList(),
                          ),
                        ],
                      ),
                    ),

                    const SizedBox(height: 24),

                    // Big Bottom Save Button
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: ElevatedButton.icon(
                        onPressed: _isSaving ? null : _saveDescription,
                        icon:
                            _isSaving
                                ? const SizedBox(
                                  width: 18,
                                  height: 18,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                                : const Icon(Icons.check_circle_rounded),
                        label: Text(
                          _isSaving
                              ? 'Saving Storefront Info...'
                              : 'Save Storefront Info',
                          style: const TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: _greenColor,
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(height: 30),
                  ],
                ),
              ),
            ),
          );
        },
      ),
      bottomNavigationBar:
          useLargeScreenLayout ? null : const ReportBottomNavBar(activeIndex: 1),
    );
  }

  Widget _buildCard({
    required String title,
    required IconData icon,
    required Widget child,
  }) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.2)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: _greenColor),
              const SizedBox(width: 8),
              Text(
                title,
                style: TextStyle(
                  color: _textColor,
                  fontSize: 14,
                  fontWeight: FontWeight.bold,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          child,
        ],
      ),
    );
  }

  Widget _buildLabel(String label) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Text(
        label,
        style: TextStyle(
          color: _textColor,
          fontSize: 12,
          fontWeight: FontWeight.w600,
        ),
      ),
    );
  }

  Widget _buildTextField({
    TextEditingController? controller,
    String? hint,
    String? initialValue,
    int maxLines = 1,
    ValueChanged<String>? onChanged,
  }) {
    return TextFormField(
      controller: controller,
      initialValue: initialValue,
      maxLines: maxLines,
      onChanged: onChanged,
      style: TextStyle(color: _textColor, fontSize: 13),
      decoration: InputDecoration(
        hintText: hint,
        hintStyle: TextStyle(color: _textMuted.withValues(alpha: 0.6), fontSize: 12),
        filled: true,
        fillColor: _bgColor,
        contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: _dividerColor.withValues(alpha: 0.2)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: _dividerColor.withValues(alpha: 0.2)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: _greenColor),
        ),
      ),
    );
  }
}
