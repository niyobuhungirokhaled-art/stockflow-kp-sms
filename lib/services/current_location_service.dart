import 'dart:async';
import 'package:flutter/services.dart';
import 'package:geolocator/geolocator.dart';

enum LocationCaptureFailure {
  disabled,
  denied,
  deniedForever,
  timeout,
  unsupported,
  unavailable,
}

class LocationCaptureException implements Exception {
  final LocationCaptureFailure reason;
  const LocationCaptureException(this.reason);
}

class CurrentLocationService {
  static Future<Position> capture({GeolocatorPlatform? platform}) async {
    final provider = platform ?? GeolocatorPlatform.instance;
    try {
      if (!await provider.isLocationServiceEnabled()) {
        throw const LocationCaptureException(LocationCaptureFailure.disabled);
      }
      var permission = await provider.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await provider.requestPermission();
      }
      if (permission == LocationPermission.denied) {
        throw const LocationCaptureException(LocationCaptureFailure.denied);
      }
      if (permission == LocationPermission.deniedForever) {
        throw const LocationCaptureException(
          LocationCaptureFailure.deniedForever,
        );
      }
      // Request a fresh position; saved coordinates may be from another place.
      return await provider
          .getCurrentPosition(
            locationSettings: const LocationSettings(
              accuracy: LocationAccuracy.high,
              timeLimit: Duration(seconds: 30),
            ),
          )
          .timeout(const Duration(seconds: 30));
    } on LocationCaptureException {
      rethrow;
    } on TimeoutException {
      throw const LocationCaptureException(LocationCaptureFailure.timeout);
    } on MissingPluginException {
      throw const LocationCaptureException(LocationCaptureFailure.unsupported);
    } on UnsupportedError {
      throw const LocationCaptureException(LocationCaptureFailure.unsupported);
    } on PermissionDeniedException {
      throw const LocationCaptureException(LocationCaptureFailure.denied);
    } on LocationServiceDisabledException {
      throw const LocationCaptureException(LocationCaptureFailure.disabled);
    } catch (_) {
      throw const LocationCaptureException(LocationCaptureFailure.unavailable);
    }
  }
}
