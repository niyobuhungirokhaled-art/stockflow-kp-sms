import 'package:intl/intl.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:shared_preferences/shared_preferences.dart';

class InvoiceBluetoothPrinter {
  static final _currencyFormatter = NumberFormat('#,##0.##');
  static const selectedPrinterMacKey = 'pos_printer_mac';
  static const selectedPrinterNameKey = 'pos_printer_name';
  static const paperSizeKey = 'pos_printer_paper_size';
  static const autoPrintAfterSaleKey = 'pos_auto_print_after_sale';

  static Future<bool> connectSavedPrinter() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final mac = prefs.getString(selectedPrinterMacKey);
      if (mac == null || mac.isEmpty) return false;

      if (await PrintBluetoothThermal.connectionStatus) return true;
      return PrintBluetoothThermal.connect(macPrinterAddress: mac);
    } catch (_) {
      return false;
    }
  }

  static Future<bool> testPrint({
    required String businessName,
    String? branchPhone,
  }) async {
    try {
      final connected = await connectSavedPrinter();
      if (!connected) return false;

      final prefs = await SharedPreferences.getInstance();
      final paperSize = prefs.getString(paperSizeKey) ?? '80mm';
      final lineWidth = paperSize == '58mm' ? 32 : 48;

      String center(String text) {
        if (text.length >= lineWidth) return text.substring(0, lineWidth);
        final left = (lineWidth - text.length) ~/ 2;
        return text.padLeft(left + text.length).padRight(lineWidth);
      }

      final sb =
          StringBuffer()
            ..writeln(center(businessName.toUpperCase()))
            ..writeln(center('PRINTER TEST'))
            ..writeln('-' * lineWidth)
            ..writeln('Status: Connected')
            ..writeln('Paper: $paperSize')
            ..writeln(
              'Time: ${DateFormat('dd MMM yyyy HH:mm').format(DateTime.now())}',
            );

      if (branchPhone != null && branchPhone.isNotEmpty) {
        sb.writeln('Phone: $branchPhone');
      }

      sb
        ..writeln('-' * lineWidth)
        ..writeln(center('StockFlowKP POS'))
        ..writeln('\n\n\n');

      await PrintBluetoothThermal.writeString(
        printText: PrintTextSize(size: 2, text: sb.toString()),
      );
      return true;
    } catch (_) {
      return false;
    }
  }

  static Future<bool> printReceipt({
    required Map<String, dynamic> saleData,
    required String customerName,
    required String businessName,
    String? vatNumber,
    String? vrn,
    String? branchPhone,
  }) async {
    bool isConnected;
    try {
      isConnected = await PrintBluetoothThermal.connectionStatus;
      if (!isConnected) {
        isConnected = await connectSavedPrinter();
      }
    } catch (_) {
      isConnected = false;
    }
    if (!isConnected) {
      return false;
    }

    final prefs = await SharedPreferences.getInstance();
    final paperSize = prefs.getString(paperSizeKey) ?? '80mm';

    final String invoiceNo = saleData['sale_no']?.toString() ?? 'N/A';
    final String invoiceDate =
        saleData['sale_date']?.toString() ??
        DateFormat('dd MMM yyyy HH:mm').format(DateTime.now());
    final List<dynamic> items = saleData['items'] ?? [];

    double parseDouble(dynamic value) {
      if (value == null) return 0.0;
      if (value is num) return value.toDouble();
      if (value is String) return double.tryParse(value) ?? 0.0;
      return 0.0;
    }

    final bool isProforma =
        saleData['sale_status'] == 'proforma' ||
        saleData['payment_status'] == 'proforma' ||
        saleData['is_proforma'] == true;
    final double subtotal = parseDouble(
      saleData['subtotal'] ??
          saleData['total_amount'] ??
          saleData['grand_total'] ??
          saleData['total'] ??
          saleData['paid_amount'],
    );
    final double discount = parseDouble(saleData['discount']);
    final double tax = parseDouble(saleData['tax_amount'] ?? saleData['tax']);
    final double totalAmount = parseDouble(
      saleData['total_amount'] ??
          saleData['grand_total'] ??
          saleData['total'] ??
          saleData['paid_amount'],
    );
    final String paymentMode =
        isProforma
            ? 'PROFORMA / QUOTE'
            : (saleData['payment_method']?.toString() ?? 'Cash');

    final int lineWidth = paperSize == '58mm' ? 32 : 48;

    String padLeft(String text, int width) {
      if (text.length >= width) return text.substring(0, width);
      return text.padLeft(width);
    }

    String center(String text, int width) {
      if (text.length >= width) return text.substring(0, width);
      int left = (width - text.length) ~/ 2;
      return text.padLeft(left + text.length).padRight(width);
    }

    // Build the string
    StringBuffer sb = StringBuffer();
    sb.writeln(center(businessName.toUpperCase(), lineWidth));
    if (vatNumber != null && vatNumber.isNotEmpty) {
      sb.writeln(center('TIN: $vatNumber', lineWidth));
    }
    if (vrn != null && vrn.isNotEmpty) {
      sb.writeln(center('VRN: $vrn', lineWidth));
    }
    if (branchPhone != null && branchPhone.isNotEmpty) {
      sb.writeln(center(branchPhone, lineWidth));
    }
    sb.writeln(center('Tanzania', lineWidth));
    sb.writeln('-' * lineWidth);
    if (isProforma) {
      sb.writeln(center('PROFORMA INVOICE', lineWidth));
    }
    sb.writeln('${isProforma ? 'PRF' : 'RCPT'}: $invoiceNo');
    sb.writeln('Date: $invoiceDate');
    sb.writeln(
      '${isProforma ? 'Status' : 'Mode'}: ${paymentMode.toUpperCase()}',
    );
    sb.writeln('Cust: $customerName');
    sb.writeln('-' * lineWidth);

    sb.writeln(
      lineWidth == 32
          ? 'Item           Qty    Total'
          : 'Item                         Qty        Total',
    );
    sb.writeln('-' * lineWidth);

    for (var item in items) {
      final itemPrice = parseDouble(item['price']);
      final itemQty = parseDouble(item['quantity']);
      final total = itemPrice * itemQty;
      final nameWidth = lineWidth == 32 ? 14 : 28;
      final qtyWidth = lineWidth == 32 ? 5 : 7;
      final totalWidth = lineWidth - nameWidth - qtyWidth - 2;

      String name = item['name'] ?? item['product']?['name'] ?? 'Item';
      if (name.length > nameWidth) {
        name = name.substring(0, nameWidth);
      } else {
        name = name.padRight(nameWidth);
      }

      String qty = itemQty.toStringAsFixed(1);
      if (qty.length > qtyWidth) {
        qty = qty.substring(0, qtyWidth);
      } else {
        qty = qty.padLeft(qtyWidth);
      }

      String tot = _currencyFormatter.format(total);
      if (tot.length > totalWidth) {
        tot = tot.substring(0, totalWidth);
      } else {
        tot = tot.padLeft(totalWidth);
      }

      sb.writeln('$name $qty $tot');
    }

    sb.writeln('-' * lineWidth);

    if (discount > 0) {
      String label = 'Subtotal:';
      String val = _currencyFormatter.format(subtotal);
      sb.writeln(label + padLeft(val, lineWidth - label.length));

      label = 'Discount:';
      val = _currencyFormatter.format(discount);
      sb.writeln(label + padLeft(val, lineWidth - label.length));
    }

    if (tax > 0) {
      String label = 'Tax:';
      String val = _currencyFormatter.format(tax);
      sb.writeln(label + padLeft(val, lineWidth - label.length));
    }

    sb.writeln();
    String totalLabel = 'TOTAL:';
    String totalVal = _currencyFormatter.format(totalAmount);
    sb.writeln(totalLabel + padLeft(totalVal, lineWidth - totalLabel.length));

    sb.writeln('-' * lineWidth);
    sb.writeln(center('Thank you for your business!', lineWidth));
    sb.writeln(center('Powered by StockFlowKP', lineWidth));
    sb.writeln('\n\n\n'); // Feed paper

    // Send to printer
    await PrintBluetoothThermal.writeString(
      printText: PrintTextSize(size: 2, text: sb.toString()),
    );

    return true;
  }
}
