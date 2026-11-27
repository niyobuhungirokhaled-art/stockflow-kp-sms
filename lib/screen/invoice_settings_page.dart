import 'dart:io';
import 'dart:ui' as ui;
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:image_picker/image_picker.dart';
import '../main.dart';
import '../services/product_api_service.dart';
import '../utils/theme_helper.dart';
import 'stamp_generator_page.dart';

class InvoiceSettingsPage extends StatefulWidget {
  const InvoiceSettingsPage({super.key});

  @override
  State<InvoiceSettingsPage> createState() => _InvoiceSettingsPageState();
}

class _InvoiceSettingsPageState extends State<InvoiceSettingsPage> {
  final _formKey = GlobalKey<FormState>();
  final _prefixController = TextEditingController();
  final _termsController = TextEditingController();
  
  bool _showSignature = false;
  bool _showStamp = false;
  bool _isLoading = false;
  bool _isSaving = false;
  bool _deleteSignature = false;
  bool _deleteStamp = false;

  String _invoiceColor = '#B91C1C';

  File? _signatureFile;
  File? _stampFile;
  String? _currentSignatureUrl;
  String? _currentStampUrl;

  final ImagePicker _picker = ImagePicker();

  @override
  void initState() {
    super.initState();
    _loadSettings();
  }

  @override
  void dispose() {
    _prefixController.dispose();
    _termsController.dispose();
    super.dispose();
  }

  Future<void> _loadSettings() async {
    setState(() {
      _isLoading = true;
      _deleteSignature = false;
      _deleteStamp = false;
    });

    final result = await ProductApiService.fetchInvoiceSettings();
    if (result.isSuccess && result.data != null) {
      final data = result.data!;
      setState(() {
        _prefixController.text = data['invoice_prefix']?.toString() ?? 'INV';
        _termsController.text = data['invoice_terms']?.toString() ?? '';
        _showSignature = data['show_signature'] == true || data['show_signature'] == 1 || data['show_signature']?.toString() == 'true';
        _showStamp = data['show_stamp'] == true || data['show_stamp'] == 1 || data['show_stamp']?.toString() == 'true';
        _invoiceColor = data['invoice_color']?.toString() ?? '#B91C1C';
        _currentSignatureUrl = data['digital_signature_url']?.toString();
        _currentStampUrl = data['stamp_url']?.toString();
      });
    } else {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(result.message ?? 'Failed to load settings'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }

    setState(() {
      _isLoading = false;
    });
  }

  Future<void> _pickImage(bool isSignature) async {
    try {
      final XFile? image = await _picker.pickImage(
        source: ImageSource.gallery,
        maxWidth: isSignature ? 600 : 500,
        maxHeight: isSignature ? 300 : 500,
        imageQuality: 85,
      );
      if (image != null) {
        setState(() {
          if (isSignature) {
            _signatureFile = File(image.path);
            _deleteSignature = false;
          } else {
            _stampFile = File(image.path);
            _deleteStamp = false;
          }
        });
      }
    } catch (e) {
      debugPrint('Error picking image: $e');
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Failed to select image.'),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  void _showImageOptionsBottomSheet(bool isSignature, bool isSwahili) {
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final cardColor = ThemeHelper.cardColor(context);

    showModalBottomSheet(
      context: context,
      backgroundColor: cardColor,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
      ),
      builder: (sheetContext) {
        final hasImage = isSignature 
            ? (_signatureFile != null || _currentSignatureUrl != null)
            : (_stampFile != null || _currentStampUrl != null);

        return SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(height: 8),
              Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: textMuted.withValues(alpha: 0.3),
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
              const SizedBox(height: 16),
              Text(
                isSignature 
                    ? (isSwahili ? 'Sahihi ya Ankara' : 'Invoice Signature')
                    : (isSwahili ? 'Muhuri wa Ankara' : 'Invoice Stamp'),
                style: TextStyle(
                  color: textColor,
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 8),
              ListTile(
                leading: Icon(isSignature ? Icons.gesture : Icons.auto_awesome, color: AppColors.orange),
                title: Text(
                  isSignature 
                      ? (isSwahili ? 'Chora Sahihi' : 'Draw Signature')
                      : (isSwahili ? 'Tengeneza Muhuri' : 'Generate Stamp'),
                ),
                onTap: () {
                  Navigator.pop(sheetContext);
                  if (isSignature) {
                    _openSignatureDrawingDialog(isSwahili);
                  } else {
                    _openStampGeneratorPage(isSwahili);
                  }
                },
              ),
              ListTile(
                leading: const Icon(Icons.photo_library_outlined, color: AppColors.primaryBlue),
                title: Text(isSwahili ? 'Pakia kutoka Kwenye Maktaba' : 'Upload from Gallery'),
                onTap: () {
                  Navigator.pop(sheetContext);
                  _pickImage(isSignature);
                },
              ),
              if (hasImage)
                ListTile(
                  leading: const Icon(Icons.delete_outline, color: Colors.red),
                  title: Text(isSwahili ? 'Ondoa' : 'Remove'),
                  onTap: () {
                    Navigator.pop(sheetContext);
                    setState(() {
                      if (isSignature) {
                        _signatureFile = null;
                        _currentSignatureUrl = null;
                        _deleteSignature = true;
                      } else {
                        _stampFile = null;
                        _currentStampUrl = null;
                        _deleteStamp = true;
                      }
                    });
                  },
                ),
              const SizedBox(height: 8),
            ],
          ),
        );
      },
    );
  }

  void _openSignatureDrawingDialog(bool isSwahili) {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (dialogContext) {
        return SignatureDrawingDialog(
          isSwahili: isSwahili,
          onSave: (File signatureFile) {
            setState(() {
              _signatureFile = signatureFile;
              _deleteSignature = false;
            });
          },
        );
      },
    );
  }

  Future<void> _openStampGeneratorPage(bool isSwahili) async {
    final File? stampFile = await Navigator.push<File?>(
      context,
      MaterialPageRoute(
        builder: (context) => StampGeneratorPage(isSwahili: isSwahili),
      ),
    );
    if (stampFile != null) {
      setState(() {
        _stampFile = stampFile;
        _deleteStamp = false;
      });
    }
  }

  Future<void> _saveSettings(bool isSwahili) async {
    if (!_formKey.currentState!.validate()) return;

    setState(() {
      _isSaving = true;
    });

    final result = await ProductApiService.updateInvoiceSettings(
      prefix: _prefixController.text.trim(),
      terms: _termsController.text.trim(),
      showSignature: _showSignature,
      showStamp: _showStamp,
      signatureFile: _signatureFile,
      stampFile: _stampFile,
      deleteSignature: _deleteSignature,
      deleteStamp: _deleteStamp,
      invoiceColor: _invoiceColor,
    );

    setState(() {
      _isSaving = false;
    });

    if (mounted) {
      if (result.isSuccess) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(isSwahili ? 'Mipangilio imehifadhiwa kikamilifu!' : 'Invoice settings saved successfully!'),
            backgroundColor: Colors.green,
          ),
        );
        _loadSettings(); // Reload to refresh URLs and clear local files
        setState(() {
          _signatureFile = null;
          _stampFile = null;
        });
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(result.message ?? (isSwahili ? 'Hakuweza kuhifadhi mipangilio' : 'Failed to save settings')),
            backgroundColor: Colors.red,
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final bgColor = ThemeHelper.bgColor(context);
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final textMuted = ThemeHelper.textMuted(context);
    final dividerColor = ThemeHelper.dividerColor(context);
    final isSwahili = Localizations.localeOf(context).languageCode == 'sw';

    return Scaffold(
      backgroundColor: bgColor,
      appBar: AppBar(
        backgroundColor: cardColor,
        elevation: 0,
        leading: IconButton(
          icon: Icon(Icons.arrow_back, color: textColor),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          isSwahili ? 'Mipangilio ya Ankara' : 'Invoice Settings',
          style: TextStyle(color: textColor, fontWeight: FontWeight.bold),
        ),
        centerTitle: true,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: AppColors.orange))
          : SingleChildScrollView(
              padding: const EdgeInsets.all(16.0),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    // Heading card
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(16),
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [AppColors.primaryBlue, AppColors.darkBlue],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            isSwahili ? 'Mipangilio ya Ankara' : 'Invoice Configuration',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            isSwahili
                                ? 'Sanidi mapendeleo ya ankara, saini na muhuri rasmi'
                                : 'Configure invoice preferences, signature & stamp',
                            style: TextStyle(
                              color: Colors.white.withValues(alpha: 0.8),
                              fontSize: 13,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),

                    // Prefix & Toggle Section
                    Card(
                      color: cardColor,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(color: dividerColor),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(16.0),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              isSwahili ? 'Utambulisho wa Ankara' : 'Invoice Identification',
                              style: TextStyle(
                                color: textColor,
                                fontSize: 15,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(height: 16),
                            TextFormField(
                              controller: _prefixController,
                              style: TextStyle(color: textColor),
                              decoration: InputDecoration(
                                labelText: isSwahili ? 'Kiwango cha Ankara (Prefix)' : 'Invoice Prefix',
                                labelStyle: TextStyle(color: textMuted),
                                hintText: isSwahili ? 'mfano. INV' : 'e.g. INV',
                                hintStyle: TextStyle(color: textMuted.withValues(alpha: 0.5)),
                                border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(8),
                                  borderSide: BorderSide(color: dividerColor),
                                ),
                                enabledBorder: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(8),
                                  borderSide: BorderSide(color: dividerColor),
                                ),
                                focusedBorder: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(8),
                                  borderSide: const BorderSide(color: AppColors.orange),
                                ),
                              ),
                              validator: (val) {
                                if (val == null || val.trim().isEmpty) {
                                  return isSwahili ? 'Tafadhali weka kiwango cha ankara' : 'Please enter invoice prefix';
                                }
                                return null;
                              },
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),


                    // Theme Color Selector
                    Card(
                      color: cardColor,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(color: dividerColor),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(16.0),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              isSwahili ? 'Rangi ya Ankara (Theme Color)' : 'Invoice Theme Color',
                              style: TextStyle(
                                color: textColor,
                                fontSize: 15,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(height: 8),
                            Text(
                              isSwahili
                                  ? 'Chagua rangi itakayotumika kwenye mada na mistari ya ankara'
                                  : 'Select the primary color for headings and lines',
                              style: TextStyle(color: textMuted, fontSize: 12),
                            ),
                            const SizedBox(height: 16),
                            Wrap(
                              spacing: 12,
                              runSpacing: 12,
                              children: [
                                _buildColorOption('#B91C1C', const Color(0xFFB91C1C)), // Red
                                _buildColorOption('#1E3A8A', const Color(0xFF1E3A8A)), // Blue
                                _buildColorOption('#047857', const Color(0xFF047857)), // Green
                                _buildColorOption('#6B21A8', const Color(0xFF6B21A8)), // Purple
                                _buildColorOption('#0F172A', const Color(0xFF0F172A)), // Black/Slate
                                _buildColorOption('#EA580C', const Color(0xFFEA580C)), // Orange
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Signature Switch & Image Picker
                    Card(
                      color: cardColor,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(color: dividerColor),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(16.0),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            SwitchListTile(
                              contentPadding: EdgeInsets.zero,
                              title: Text(
                                isSwahili ? 'Onyesha Sahihi ya Kidijitali' : 'Show Digital Signature',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 15),
                              ),
                              subtitle: Text(
                                isSwahili
                                    ? 'Sahihi itaongezwa chini ya kila ankara'
                                    : 'Signature will be appended to the bottom of generated invoices',
                                style: TextStyle(color: textMuted, fontSize: 12),
                              ),
                              activeColor: AppColors.orange,
                              value: _showSignature,
                              onChanged: (val) {
                                setState(() {
                                  _showSignature = val;
                                });
                              },
                            ),
                            if (_showSignature) ...[
                              const Divider(height: 24),
                              Text(
                                isSwahili ? 'Sahihi ya Kidijitali' : 'Digital Signature Image',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.w600),
                              ),
                              const SizedBox(height: 12),
                              _buildImageSelector(
                                file: _signatureFile,
                                currentUrl: _currentSignatureUrl,
                                isSignature: true,
                                isSwahili: isSwahili,
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Stamp Switch & Image Picker
                    Card(
                      color: cardColor,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(color: dividerColor),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(16.0),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            SwitchListTile(
                              contentPadding: EdgeInsets.zero,
                              title: Text(
                                isSwahili ? 'Onyesha Muhuri Rasmi' : 'Show Official Stamp',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.bold, fontSize: 15),
                              ),
                              subtitle: Text(
                                isSwahili
                                    ? 'Muhuri wa biashara utaonekana kwenye ankara'
                                    : 'Official business stamp will render on invoices',
                                style: TextStyle(color: textMuted, fontSize: 12),
                              ),
                              activeColor: AppColors.orange,
                              value: _showStamp,
                              onChanged: (val) {
                                setState(() {
                                  _showStamp = val;
                                });
                              },
                            ),
                            if (_showStamp) ...[
                              const Divider(height: 24),
                              Text(
                                isSwahili ? 'Muhuri Rasmi' : 'Official Stamp Image',
                                style: TextStyle(color: textColor, fontWeight: FontWeight.w600),
                              ),
                              const SizedBox(height: 12),
                              _buildImageSelector(
                                file: _stampFile,
                                currentUrl: _currentStampUrl,
                                isSignature: false,
                                isSwahili: isSwahili,
                              ),
                            ],
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Invoice Terms & Conditions
                    Card(
                      color: cardColor,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                        side: BorderSide(color: dividerColor),
                      ),
                      child: Padding(
                        padding: const EdgeInsets.all(16.0),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              isSwahili ? 'Masharti na Maelezo ya Ankara' : 'Invoice Terms & Conditions',
                              style: TextStyle(
                                color: textColor,
                                fontSize: 15,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(height: 16),
                            TextFormField(
                              controller: _termsController,
                              style: TextStyle(color: textColor),
                              maxLines: 4,
                              maxLength: 1000,
                              decoration: InputDecoration(
                                hintText: isSwahili
                                    ? 'Mh. Malipo yafanyike ndani ya siku 30...'
                                    : 'e.g. Please send payment to bank account...',
                                hintStyle: TextStyle(color: textMuted.withValues(alpha: 0.5)),
                                border: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(8),
                                  borderSide: BorderSide(color: dividerColor),
                                ),
                                enabledBorder: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(8),
                                  borderSide: BorderSide(color: dividerColor),
                                ),
                                focusedBorder: OutlineInputBorder(
                                  borderRadius: BorderRadius.circular(8),
                                  borderSide: const BorderSide(color: AppColors.orange),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 24),

                    // Save Button
                    SizedBox(
                      width: double.infinity,
                      height: 52,
                      child: ElevatedButton(
                        onPressed: _isSaving ? null : () => _saveSettings(isSwahili),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.orange,
                          foregroundColor: Colors.white,
                          disabledBackgroundColor: AppColors.orange.withValues(alpha: 0.5),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        child: _isSaving
                            ? const CircularProgressIndicator(color: Colors.white)
                            : Text(
                                isSwahili ? 'Hifadhi Mipangilio' : 'Save Settings',
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                      ),
                    ),
                    const SizedBox(height: 40),
                  ],
                ),
              ),
            ),
    );
  }

  Widget _buildImageSelector({
    required File? file,
    required String? currentUrl,
    required bool isSignature,
    required bool isSwahili,
  }) {
    final dividerColor = ThemeHelper.dividerColor(context);
    final textMuted = ThemeHelper.textMuted(context);

    return InkWell(
      onTap: () => _showImageOptionsBottomSheet(isSignature, isSwahili),
      borderRadius: BorderRadius.circular(8),
      child: Container(
        width: double.infinity,
        height: isSignature ? 120 : 160,
        decoration: BoxDecoration(
          color: ThemeHelper.bgColor(context),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: dividerColor),
        ),
        child: file != null
            ? Stack(
                children: [
                  Center(
                    child: Image.file(
                      file,
                      fit: BoxFit.contain,
                      width: double.infinity,
                      height: double.infinity,
                    ),
                  ),
                  Positioned(
                    right: 8,
                    top: 8,
                    child: CircleAvatar(
                      backgroundColor: Colors.black.withValues(alpha: 0.6),
                      child: IconButton(
                        icon: const Icon(Icons.edit, color: Colors.white),
                        onPressed: () => _showImageOptionsBottomSheet(isSignature, isSwahili),
                      ),
                    ),
                  ),
                ],
              )
            : currentUrl != null
                ? Stack(
                    children: [
                      Center(
                        child: Image.network(
                          currentUrl,
                          fit: BoxFit.contain,
                          width: double.infinity,
                          height: double.infinity,
                          errorBuilder: (context, error, stackTrace) {
                            return Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Icon(Icons.broken_image_outlined, color: textMuted, size: 40),
                                const SizedBox(height: 8),
                                Text(
                                  isSwahili ? 'Imeshindwa kupakia picha' : 'Could not load preview',
                                  style: TextStyle(color: textMuted, fontSize: 12),
                                ),
                              ],
                            );
                          },
                          loadingBuilder: (context, child, loadingProgress) {
                            if (loadingProgress == null) return child;
                            return const Center(child: CircularProgressIndicator(color: AppColors.orange));
                          },
                        ),
                      ),
                      Positioned(
                        right: 8,
                        top: 8,
                        child: CircleAvatar(
                          backgroundColor: Colors.black.withValues(alpha: 0.6),
                          child: IconButton(
                            icon: const Icon(Icons.edit, color: Colors.white),
                            onPressed: () => _showImageOptionsBottomSheet(isSignature, isSwahili),
                          ),
                        ),
                      ),
                    ],
                  )
                : Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        isSignature ? Icons.gesture : Icons.filter_frames,
                        color: textMuted.withValues(alpha: 0.6),
                        size: 40,
                      ),
                      const SizedBox(height: 8),
                      Text(
                        isSwahili ? 'Gonga ili kuchagua picha' : 'Tap to select image',
                        style: TextStyle(color: textMuted, fontSize: 13),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        isSignature
                            ? (isSwahili ? 'Transparant PNG/SVG (Max: 600x300)' : 'Transparent PNG/SVG (Max: 600x300)')
                            : (isSwahili ? 'Circular stamp (Max: 500x500)' : 'Circular stamp (Max: 500x500)'),
                        style: TextStyle(color: textMuted.withValues(alpha: 0.5), fontSize: 11),
                      ),
                    ],
                  ),
      ),
    );
  }



  Widget _buildColorOption(String hexCode, Color color) {
    final isSelected = _invoiceColor == hexCode;
    return GestureDetector(
      onTap: () => setState(() => _invoiceColor = hexCode),
      child: Container(
        width: 48,
        height: 48,
        decoration: BoxDecoration(
          color: color,
          shape: BoxShape.circle,
          border: Border.all(
            color: isSelected ? AppColors.orange : Colors.transparent,
            width: 3.0,
          ),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.15),
              blurRadius: 4,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: isSelected ? const Icon(Icons.check, color: Colors.white) : null,
      ),
    );
  }
}

// ----------------------------------------------------
// Signature Painter & Dialog
// ----------------------------------------------------
class SignaturePainter extends CustomPainter {
  final List<Offset?> points;
  final Color strokeColor;
  final double strokeWidth;

  SignaturePainter({
    required this.points,
    required this.strokeColor,
    this.strokeWidth = 3.0,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = strokeColor
      ..strokeCap = StrokeCap.round
      ..strokeWidth = strokeWidth;

    for (int i = 0; i < points.length - 1; i++) {
      if (points[i] != null && points[i + 1] != null) {
        canvas.drawLine(points[i]!, points[i + 1]!, paint);
      }
    }
  }

  @override
  bool shouldRepaint(SignaturePainter oldDelegate) => true;
}

class SignatureDrawingDialog extends StatefulWidget {
  final bool isSwahili;
  final Function(File) onSave;

  const SignatureDrawingDialog({
    super.key,
    required this.isSwahili,
    required this.onSave,
  });

  @override
  State<SignatureDrawingDialog> createState() => _SignatureDrawingDialogState();
}

class _SignatureDrawingDialogState extends State<SignatureDrawingDialog> {
  final GlobalKey _repaintKey = GlobalKey();
  final List<Offset?> _points = [];
  Color _strokeColor = Colors.black;
  bool _isCapturing = false;

  Future<void> _saveSignature() async {
    if (_points.isEmpty) return;

    setState(() {
      _isCapturing = true;
    });

    try {
      final boundary = _repaintKey.currentContext?.findRenderObject() as RenderRepaintBoundary?;
      if (boundary != null) {
        final image = await boundary.toImage(pixelRatio: 3.0);
        final byteData = await image.toByteData(format: ui.ImageByteFormat.png);
        if (byteData != null) {
          final buffer = byteData.buffer.asUint8List();
          final tempDir = Directory.systemTemp;
          final file = File('${tempDir.path}/drawn_signature_${DateTime.now().millisecondsSinceEpoch}.png');
          await file.writeAsBytes(buffer);
          widget.onSave(file);
          if (mounted) Navigator.pop(context);
        }
      }
    } catch (e) {
      debugPrint('Error saving signature: $e');
    }

    setState(() {
      _isCapturing = false;
    });
  }

  @override
  Widget build(BuildContext context) {
    final cardColor = ThemeHelper.cardColor(context);
    final textColor = ThemeHelper.textColor(context);
    final dividerColor = ThemeHelper.dividerColor(context);

    return AlertDialog(
      backgroundColor: cardColor,
      title: Text(
        widget.isSwahili ? 'Chora Sahihi Yako' : 'Draw Your Signature',
        style: TextStyle(color: textColor, fontSize: 16, fontWeight: FontWeight.bold),
      ),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            widget.isSwahili 
                ? 'Tumia kidole chako kuchora sahihi kwenye eneo nyeupe hapa chini'
                : 'Use your finger to sign inside the canvas below',
            style: TextStyle(color: ThemeHelper.textMuted(context), fontSize: 12),
          ),
          const SizedBox(height: 16),
          Container(
            width: double.maxFinite,
            height: 200,
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: dividerColor),
            ),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: RepaintBoundary(
                key: _repaintKey,
                child: GestureDetector(
                  onPanStart: (details) {
                    setState(() {
                      _points.add(details.localPosition);
                    });
                  },
                  onPanUpdate: (details) {
                    setState(() {
                      _points.add(details.localPosition);
                    });
                  },
                  onPanEnd: (details) {
                    setState(() {
                      _points.add(null);
                    });
                  },
                  child: CustomPaint(
                    painter: SignaturePainter(
                      points: _points,
                      strokeColor: _strokeColor,
                    ),
                    child: Container(),
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                children: [
                  _buildColorDot(Colors.black),
                  const SizedBox(width: 8),
                  _buildColorDot(const Color(0xFF1E3A8A)),
                  const SizedBox(width: 8),
                  _buildColorDot(const Color(0xFFB91C1C)),
                ],
              ),
              TextButton.icon(
                onPressed: () {
                  setState(() {
                    _points.clear();
                  });
                },
                icon: const Icon(Icons.clear, color: AppColors.orange, size: 18),
                label: Text(
                  widget.isSwahili ? 'Futa' : 'Clear',
                  style: const TextStyle(color: AppColors.orange, fontWeight: FontWeight.bold),
                ),
              ),
            ],
          ),
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context),
          child: Text(
            widget.isSwahili ? 'Ghairi' : 'Cancel',
            style: TextStyle(color: ThemeHelper.textMuted(context)),
          ),
        ),
        ElevatedButton(
          onPressed: _isCapturing || _points.isEmpty ? null : _saveSignature,
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.orange,
            foregroundColor: Colors.white,
          ),
          child: _isCapturing
              ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
              : Text(widget.isSwahili ? 'Hifadhi' : 'Save'),
        ),
      ],
    );
  }

  Widget _buildColorDot(Color color) {
    final isSelected = _strokeColor == color;
    return GestureDetector(
      onTap: () {
        setState(() {
          _strokeColor = color;
        });
      },
      child: Container(
        width: 28,
        height: 28,
        decoration: BoxDecoration(
          color: color,
          shape: BoxShape.circle,
          border: Border.all(
            color: isSelected ? AppColors.orange : Colors.transparent,
            width: 2.5,
          ),
        ),
      ),
    );
  }
}
