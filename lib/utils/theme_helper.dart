import 'package:flutter/material.dart';

class ThemeHelper {
  static bool isDark(BuildContext context) {
    return Theme.of(context).brightness == Brightness.dark;
  }

  static Color bgColor(BuildContext context) {
    return isDark(context) ? const Color(0xFF090D1A) : const Color(0xFFF8FAFC);
  }

  static Color cardColor(BuildContext context) {
    return isDark(context) ? const Color(0xFF10172D) : Colors.white;
  }

  static Color textColor(BuildContext context) {
    return isDark(context) ? Colors.white : const Color(0xFF0F172A);
  }

  static Color textMuted(BuildContext context) {
    return isDark(context) ? const Color(0xFF94A3B8) : const Color(0xFF64748B);
  }

  static Color dividerColor(BuildContext context) {
    return isDark(context) ? const Color(0xFF1E293B) : const Color(0xFFE2E8F0);
  }

  static DateTime parseDateSafely(String dateStr) {
    try {
      final trimmed = dateStr.trim();
      if (trimmed.length >= 10 && trimmed[4] == '-' && trimmed[7] == '-') {
        if (trimmed.length == 10 || trimmed.contains('T00:00:00') || trimmed.endsWith(' 00:00:00')) {
          final datePart = trimmed.substring(0, 10);
          final parts = datePart.split('-');
          if (parts.length == 3) {
            final y = int.tryParse(parts[0]);
            final m = int.tryParse(parts[1]);
            final d = int.tryParse(parts[2]);
            if (y != null && m != null && d != null) {
              return DateTime(y, m, d);
            }
          }
        }
      }
      final parsed = DateTime.parse(trimmed);
      if (trimmed.contains('Z') || trimmed.contains('+') || (trimmed.contains('-') && trimmed.split('-').length > 3)) {
        return parsed.toLocal();
      }
      return parsed;
    } catch (_) {
      return DateTime.now();
    }
  }
}
