import 'package:flutter/material.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../services/database_helper.dart';
import '../utils/invoice_bluetooth_printer.dart';

class PrinterSettingsPage extends StatefulWidget {
  const PrinterSettingsPage({super.key});

  @override
  State<PrinterSettingsPage> createState() => _PrinterSettingsPageState();
}

class _PrinterSettingsPageState extends State<PrinterSettingsPage> {
  List<BluetoothInfo> items = [];
  bool _connected = false;
  bool _isScanning = false;
  bool _isTesting = false;
  String _selectedMac = '';
  String _selectedName = '';
  String _paperSize = '80mm';
  bool _autoPrintAfterSale = false;

  @override
  void initState() {
    super.initState();
    _loadSettings();
    _checkPermissionsAndInit();
  }

  Future<void> _loadSettings() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() {
      _selectedMac =
          prefs.getString(InvoiceBluetoothPrinter.selectedPrinterMacKey) ?? '';
      _selectedName =
          prefs.getString(InvoiceBluetoothPrinter.selectedPrinterNameKey) ?? '';
      _paperSize =
          prefs.getString(InvoiceBluetoothPrinter.paperSizeKey) ?? '80mm';
      _autoPrintAfterSale =
          prefs.getBool(InvoiceBluetoothPrinter.autoPrintAfterSaleKey) ?? false;
    });
  }

  Future<void> _saveSettings() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(
      InvoiceBluetoothPrinter.selectedPrinterMacKey,
      _selectedMac,
    );
    await prefs.setString(
      InvoiceBluetoothPrinter.selectedPrinterNameKey,
      _selectedName,
    );
    await prefs.setString(InvoiceBluetoothPrinter.paperSizeKey, _paperSize);
    await prefs.setBool(
      InvoiceBluetoothPrinter.autoPrintAfterSaleKey,
      _autoPrintAfterSale,
    );
  }

  Future<void> _checkPermissionsAndInit() async {
    final statuses =
        await [
          Permission.bluetooth,
          Permission.bluetoothConnect,
          Permission.bluetoothScan,
          Permission.location,
        ].request();

    if (statuses[Permission.bluetoothConnect]?.isGranted != true ||
        statuses[Permission.bluetoothScan]?.isGranted != true ||
        statuses[Permission.location]?.isGranted != true) {
      if (mounted) {
        showDialog(
          context: context,
          builder:
              (context) => AlertDialog(
                title: const Text('Ruhusa Inahitajika'),
                content: const Text(
                  'App inahitaji ruhusa ya Nearby Devices na Location ili kupata printer. Tafadhali fungua Settings na uruhusu.',
                ),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.pop(context),
                    child: const Text('Ghairi'),
                  ),
                  TextButton(
                    onPressed: () {
                      openAppSettings();
                      Navigator.pop(context);
                    },
                    child: const Text('Fungua Settings'),
                  ),
                ],
              ),
        );
      }
      return;
    }

    _initBluetooth();
  }

  Future<void> _initBluetooth() async {
    final isOn = await PrintBluetoothThermal.bluetoothEnabled;
    if (isOn) {
      _connected = await PrintBluetoothThermal.connectionStatus;
      await _getDevices();
      if (_selectedMac.isNotEmpty && !_connected) {
        await _connect(_selectedMac, name: _selectedName, quiet: true);
      }
    } else if (mounted) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Washa Bluetooth kwanza')));
    }
  }

  Future<void> _getDevices() async {
    setState(() => _isScanning = true);
    try {
      final listResult = await PrintBluetoothThermal.pairedBluetooths;
      setState(() => items = listResult);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Error finding devices: $e')));
      }
    } finally {
      if (mounted) setState(() => _isScanning = false);
    }
  }

  Future<void> _connect(
    String mac, {
    required String name,
    bool quiet = false,
  }) async {
    setState(() => _isScanning = true);
    try {
      final result = await PrintBluetoothThermal.connect(
        macPrinterAddress: mac,
      );
      setState(() {
        _connected = result;
        if (result) {
          _selectedMac = mac;
          _selectedName = name;
        }
      });
      if (result) await _saveSettings();

      if (mounted && !quiet) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(result ? 'Printer imeunganishwa' : 'Imeshindikana'),
            backgroundColor:
                result ? const Color(0xFF10B981) : Colors.redAccent,
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } catch (e) {
      if (mounted && !quiet) {
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(SnackBar(content: Text('Connection error: $e')));
      }
    } finally {
      if (mounted) setState(() => _isScanning = false);
    }
  }

  Future<void> _disconnect() async {
    final result = await PrintBluetoothThermal.disconnect;
    setState(() {
      _connected = !result;
      if (result) {
        _selectedMac = '';
        _selectedName = '';
      }
    });
    await _saveSettings();
  }

  Future<void> _testPrint() async {
    setState(() => _isTesting = true);
    try {
      final owner = await DatabaseHelper().getOwner();
      final printed = await InvoiceBluetoothPrinter.testPrint(
        businessName: owner?.name ?? 'StockFlowKP',
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            printed
                ? 'Test print imetumwa kikamilifu'
                : 'Printer haijaunganishwa. Chagua printer kwanza.',
          ),
          backgroundColor:
              printed ? const Color(0xFF10B981) : Colors.orange.shade800,
          behavior: SnackBarBehavior.floating,
        ),
      );
    } finally {
      if (mounted) setState(() => _isTesting = false);
    }
  }

  Future<void> _updatePaperSize(String value) async {
    setState(() => _paperSize = value);
    await _saveSettings();
  }

  Future<void> _updateAutoPrint(bool value) async {
    setState(() => _autoPrintAfterSale = value);
    await _saveSettings();
  }

  @override
  Widget build(BuildContext context) {
    final selectedLabel =
        _selectedName.isNotEmpty
            ? _selectedName
            : (_selectedMac.isNotEmpty ? _selectedMac : 'No printer selected');

    return Scaffold(
      appBar: AppBar(
        title: const Text('Printer Settings'),
        actions: [
          IconButton(icon: const Icon(Icons.refresh), onPressed: _getDevices),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: _connected ? Colors.green.shade50 : Colors.orange.shade50,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color:
                    _connected ? Colors.green.shade200 : Colors.orange.shade200,
              ),
            ),
            child: Row(
              children: [
                Icon(
                  _connected
                      ? Icons.bluetooth_connected
                      : Icons.bluetooth_disabled,
                  color: _connected ? Colors.green : Colors.orange.shade800,
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        _connected ? 'Connected' : 'Not connected',
                        style: const TextStyle(fontWeight: FontWeight.bold),
                      ),
                      const SizedBox(height: 2),
                      Text(selectedLabel, overflow: TextOverflow.ellipsis),
                    ],
                  ),
                ),
                if (_connected)
                  TextButton(
                    onPressed: _disconnect,
                    child: const Text('Disconnect'),
                  ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          SegmentedButton<String>(
            segments: const [
              ButtonSegment(value: '58mm', label: Text('58mm')),
              ButtonSegment(value: '80mm', label: Text('80mm')),
            ],
            selected: {_paperSize},
            onSelectionChanged: (value) => _updatePaperSize(value.first),
          ),
          const SizedBox(height: 8),
          SwitchListTile(
            contentPadding: EdgeInsets.zero,
            title: const Text('Auto print after sale'),
            subtitle: const Text('Risiti itachapishwa mara mauzo yakikamilika'),
            value: _autoPrintAfterSale,
            onChanged: _updateAutoPrint,
          ),
          const SizedBox(height: 8),
          SizedBox(
            height: 48,
            child: FilledButton.icon(
              onPressed: _isTesting ? null : _testPrint,
              icon:
                  _isTesting
                      ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                      : const Icon(Icons.print_rounded),
              label: const Text('Test Print'),
            ),
          ),
          const SizedBox(height: 20),
          Text(
            'Paired Printers',
            style: Theme.of(
              context,
            ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 8),
          if (_isScanning) const LinearProgressIndicator(),
          if (!_isScanning && items.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 32),
              child: Center(
                child: Text(
                  'No paired bluetooth printers found. Pair printer kwenye OS settings kwanza.',
                  textAlign: TextAlign.center,
                ),
              ),
            )
          else
            ...items.map((item) {
              final isSelected = item.macAdress == _selectedMac;
              return Card(
                child: ListTile(
                  leading: Icon(
                    isSelected ? Icons.print_rounded : Icons.print_outlined,
                  ),
                  title: Text(item.name),
                  subtitle: Text(item.macAdress),
                  trailing: FilledButton.tonal(
                    onPressed:
                        isSelected && _connected
                            ? null
                            : () => _connect(item.macAdress, name: item.name),
                    child: Text(
                      isSelected && _connected ? 'Selected' : 'Connect',
                    ),
                  ),
                ),
              );
            }),
        ],
      ),
    );
  }
}
