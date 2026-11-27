import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../utils/theme_helper.dart';
import 'manage_categories_page.dart';
import 'manage_units_page.dart';

class ItemSettingsPage extends StatefulWidget {
  const ItemSettingsPage({super.key});

  @override
  State<ItemSettingsPage> createState() => _ItemSettingsPageState();
}

class _ItemSettingsPageState extends State<ItemSettingsPage> {
  // SharedPreferences keys
  static const String keyUploadImage = 'settings_upload_image';
  static const String keyBarcodeScanner = 'settings_barcode_scanner';
  static const String keyWholesalePrice = 'settings_wholesale_price';
  static const String keyDefaultUnit = 'settings_default_unit';
  static const String keyPartyWiseRate = 'settings_party_wise_rate';

  // Toggle values
  bool _uploadImage = true;
  bool _barcodeScanner = false;
  bool _wholesalePrice = false;
  bool _defaultUnit = false;
  bool _partyWiseRate = false;

  Color get _bgColor => ThemeHelper.bgColor(context);
  Color get _cardColor => ThemeHelper.cardColor(context);
  Color get _textColor => ThemeHelper.textColor(context);
  Color get _textMuted => ThemeHelper.textMuted(context);
  Color get _dividerColor => ThemeHelper.dividerColor(context);

  @override
  void initState() {
    super.initState();
    _loadSettings();
  }

  Future<void> _loadSettings() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _uploadImage = prefs.getBool(keyUploadImage) ?? true;
      _barcodeScanner = prefs.getBool(keyBarcodeScanner) ?? false;
      _wholesalePrice = prefs.getBool(keyWholesalePrice) ?? false;
      _defaultUnit = prefs.getBool(keyDefaultUnit) ?? false;
      _partyWiseRate = prefs.getBool(keyPartyWiseRate) ?? false;
    });
  }

  Future<void> _saveSetting(String key, bool value) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(key, value);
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
          'Item Settings',
          style: TextStyle(
            color: _textColor,
            fontSize: 20,
            fontWeight: FontWeight.w600,
          ),
        ),
      ),
      body: SingleChildScrollView(
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16.0, vertical: 12.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _buildSectionHeader('General'),
              const SizedBox(height: 8),
              _buildGeneralCard(),
              const SizedBox(height: 24),
              _buildSectionHeader('Pricing & Inventory Management'),
              const SizedBox(height: 8),
              _buildPricingCard(),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSectionHeader(String title) {
    return Text(
      title,
      style: TextStyle(
        color: _textMuted,
        fontSize: 14,
        fontWeight: FontWeight.bold,
        letterSpacing: 0.5,
      ),
    );
  }

  Widget _buildGeneralCard() {
    return Container(
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
      ),
      child: Column(
        children: [
          _buildClickableRow(
            icon: Icons.category_outlined,
            title: 'Manage Item Category',
            subtitle: 'Item Category helps to manage Items in inventory effectively.',
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const ManageCategoriesPage()),
              );
            },
          ),
          Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1, indent: 56),
          _buildClickableRow(
            icon: Icons.balance_outlined,
            title: 'Manage Measuring Unit',
            subtitle: 'Manage Measuring Unit',
            onTap: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const ManageUnitsPage()),
              );
            },
          ),
          Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1, indent: 56),
          _buildSwitchRow(
            icon: Icons.image_outlined,
            title: 'Upload Item Image',
            value: _uploadImage,
            onChanged: (val) {
              setState(() => _uploadImage = val);
              _saveSetting(keyUploadImage, val);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildPricingCard() {
    return Container(
      decoration: BoxDecoration(
        color: _cardColor,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: _dividerColor.withValues(alpha: 0.15)),
      ),
      child: Column(
        children: [
          _buildSwitchRow(
            icon: Icons.qr_code_scanner_outlined,
            title: 'Barcode Scanner',
            value: _barcodeScanner,
            showInfo: true,
            infoMessage: 'Enable barcode scanning functionality to add and search items quickly.',
            onChanged: (val) {
              setState(() => _barcodeScanner = val);
              _saveSetting(keyBarcodeScanner, val);
            },
          ),
          Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1, indent: 56),
          _buildSwitchRow(
            icon: Icons.receipt_long_outlined,
            title: 'Wholesale Price',
            value: _wholesalePrice,
            showInfo: true,
            infoMessage: 'Allow setting separate wholesale prices for products in inventory.',
            onChanged: (val) {
              setState(() => _wholesalePrice = val);
              _saveSetting(keyWholesalePrice, val);
            },
          ),
          Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1, indent: 56),
          _buildSwitchRow(
            icon: Icons.unfold_more_outlined,
            title: 'Default Unit',
            value: _defaultUnit,
            showInfo: true,
            infoMessage: 'Configure a default unit of measure for automated quantity conversions.',
            onChanged: (val) {
              setState(() => _defaultUnit = val);
              _saveSetting(keyDefaultUnit, val);
            },
          ),
          Divider(color: _dividerColor.withValues(alpha: 0.15), height: 1, indent: 56),
          _buildSwitchRow(
            icon: Icons.people_alt_outlined,
            title: 'Party Wise Item Rate',
            value: _partyWiseRate,
            showInfo: true,
            infoMessage: 'Assign specific pricing rates to individual customers or user classes.',
            onChanged: (val) {
              setState(() => _partyWiseRate = val);
              _saveSetting(keyPartyWiseRate, val);
            },
          ),
        ],
      ),
    );
  }

  Widget _buildClickableRow({
    required IconData icon,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
  }) {
    return ListTile(
      leading: Icon(icon, color: _textMuted),
      title: Text(
        title,
        style: TextStyle(
          color: _textColor,
          fontSize: 15,
          fontWeight: FontWeight.w600,
        ),
      ),
      subtitle: Text(
        subtitle,
        style: TextStyle(
          color: _textMuted,
          fontSize: 12,
        ),
      ),
      trailing: Icon(Icons.chevron_right, color: _textMuted),
      onTap: onTap,
    );
  }

  Widget _buildSwitchRow({
    required IconData icon,
    required String title,
    required bool value,
    required ValueChanged<bool> onChanged,
    bool showInfo = false,
    String? infoMessage,
  }) {
    return ListTile(
      leading: Icon(icon, color: _textMuted),
      title: Row(
        children: [
          Flexible(
            child: Text(
              title,
              style: TextStyle(
                color: _textColor,
                fontSize: 15,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
          if (showInfo) ...[
            const SizedBox(width: 8),
            GestureDetector(
              onTap: () {
                _showInfoDialog(title, infoMessage ?? '');
              },
              child: Icon(
                Icons.info_outline,
                size: 16,
                color: _textMuted.withValues(alpha: 0.7),
              ),
            ),
          ]
        ],
      ),
      trailing: Switch(
        value: value,
        onChanged: onChanged,
        activeColor: const Color(0xFF34D399),
        activeTrackColor: const Color(0xFF34D399).withValues(alpha: 0.3),
      ),
    );
  }

  void _showInfoDialog(String title, String message) {
    showDialog(
      context: context,
      builder: (context) {
        return AlertDialog(
          backgroundColor: _cardColor,
          title: Text(title, style: TextStyle(color: _textColor)),
          content: Text(message, style: TextStyle(color: _textMuted)),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('Close', style: TextStyle(color: Color(0xFF34D399))),
            ),
          ],
        );
      },
    );
  }

}
