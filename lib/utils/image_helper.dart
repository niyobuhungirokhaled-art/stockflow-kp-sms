import 'dart:io';
import 'dart:convert';
import 'package:flutter/material.dart';
import '../services/apiservice.dart';

class ImageHelper {
  static String? cleanImagePath(dynamic input) {
    if (input == null) return null;

    if (input is Map) {
      final val =
          input['url'] ?? input['path'] ?? input['image'] ?? input['src'];
      if (val != null) return cleanImagePath(val);
    }

    String str = input.toString().trim();
    if (str.isEmpty) return null;

    // Try parsing as JSON if it starts with { or [
    if (str.startsWith('{') || str.startsWith('[')) {
      try {
        final decoded = json.decode(str);
        if (decoded is Map) {
          final val =
              decoded['url'] ??
              decoded['path'] ??
              decoded['image'] ??
              decoded['src'];
          if (val != null) return cleanImagePath(val);
        } else if (decoded is List && decoded.isNotEmpty) {
          return cleanImagePath(decoded.first);
        }
      } catch (_) {}
    }

    // Try regex extraction for unquoted map string like {url: products/abc.jpg, caption: }
    final urlMatch = RegExp(
      r'url:\s*([^\s,}]+)',
      caseSensitive: false,
    ).firstMatch(str);
    if (urlMatch != null && urlMatch.group(1) != null) {
      str = urlMatch.group(1)!.trim();
    } else {
      final imgMatch = RegExp(
        r'(products/[^\s,}]+\.(?:jpg|jpeg|png|webp|gif))',
        caseSensitive: false,
      ).firstMatch(str);
      if (imgMatch != null && imgMatch.group(1) != null) {
        str = imgMatch.group(1)!.trim();
      }
    }

    // Remove surrounding quotes or braces if any
    str = str.replaceAll(RegExp(r'^[\{\}"\x27]+|[\{\}"\x27]+$'), '').trim();

    if (str.isEmpty) return null;

    // Remove duplicate leading "storage/" if present
    if (str.startsWith('storage/')) {
      str = str.substring(8);
    }

    return str;
  }

  static ImageProvider getProductImage(dynamic rawImagePath, {int targetWidth = 120, int targetHeight = 120}) {
    final cleaned = cleanImagePath(rawImagePath);
    if (cleaned == null || cleaned.isEmpty) {
      return const AssetImage('assets/images/placeholder.png');
    }

    ImageProvider rawProvider;

    if (cleaned.startsWith('http://') || cleaned.startsWith('https://')) {
      rawProvider = NetworkImage(cleaned);
    } else if (cleaned.startsWith('/') || cleaned.startsWith('file://') || cleaned.contains(':\\')) {
      final localFile = File(cleaned);
      if (localFile.existsSync()) {
        rawProvider = FileImage(localFile);
      } else {
        final cleanBase = ApiService.baseUrl.replaceAll('/api', '');
        rawProvider = NetworkImage('$cleanBase/storage/$cleaned');
      }
    } else {
      final cleanBase = ApiService.baseUrl.replaceAll('/api', '');
      rawProvider = NetworkImage('$cleanBase/storage/$cleaned');
    }

    if (targetWidth > 0 && targetHeight > 0) {
      return ResizeImage.resizeIfNeeded(targetWidth, targetHeight, rawProvider);
    }

    return rawProvider;
  }
}
