import 'dart:async';
import 'package:flutter_test/flutter_test.dart';
import 'package:geolocator/geolocator.dart';
import 'package:stockflow_kp/services/current_location_service.dart';

class FakeLocationProvider extends GeolocatorPlatform {
  bool enabled = true;
  LocationPermission permission = LocationPermission.whileInUse;
  LocationPermission requestedPermission = LocationPermission.whileInUse;
  int requests = 0;
  int positionRequests = 0;
  LocationSettings? settings;
  Object? failure;

  @override
  Future<bool> isLocationServiceEnabled() async => enabled;
  @override
  Future<LocationPermission> checkPermission() async => permission;
  @override
  Future<LocationPermission> requestPermission() async {
    requests++;
    return requestedPermission;
  }

  @override
  Future<Position> getCurrentPosition({
    LocationSettings? locationSettings,
  }) async {
    positionRequests++;
    settings = locationSettings;
    if (failure != null) throw failure!;
    return Position(
      latitude: -6.12345678,
      longitude: 35.12345678,
      timestamp: DateTime.now(),
      accuracy: 5,
      altitude: 0,
      altitudeAccuracy: 0,
      heading: 0,
      headingAccuracy: 0,
      speed: 0,
      speedAccuracy: 0,
    );
  }
}

void main() {
  Matcher captureFailure(LocationCaptureFailure reason) =>
      isA<LocationCaptureException>().having(
        (error) => error.reason,
        'reason',
        reason,
      );

  test(
    'requests permission and captures fresh high accuracy coordinates',
    () async {
      final provider =
          FakeLocationProvider()..permission = LocationPermission.denied;
      final position = await CurrentLocationService.capture(platform: provider);
      expect(provider.requests, 1);
      expect(provider.positionRequests, 1);
      expect(provider.settings!.accuracy, LocationAccuracy.high);
      expect(provider.settings!.timeLimit, const Duration(seconds: 30));
      expect(position.latitude, -6.12345678);
      expect(position.longitude, 35.12345678);
    },
  );

  test('GPS off does not request a position', () async {
    final provider = FakeLocationProvider()..enabled = false;
    await expectLater(
      CurrentLocationService.capture(platform: provider),
      throwsA(captureFailure(LocationCaptureFailure.disabled)),
    );
    expect(provider.positionRequests, 0);
  });

  test(
    'denied and permanently denied permission do not request a position',
    () async {
      final denied =
          FakeLocationProvider()
            ..permission = LocationPermission.denied
            ..requestedPermission = LocationPermission.denied;
      await expectLater(
        CurrentLocationService.capture(platform: denied),
        throwsA(captureFailure(LocationCaptureFailure.denied)),
      );
      expect(denied.positionRequests, 0);
      final blocked =
          FakeLocationProvider()..permission = LocationPermission.deniedForever;
      await expectLater(
        CurrentLocationService.capture(platform: blocked),
        throwsA(captureFailure(LocationCaptureFailure.deniedForever)),
      );
      expect(blocked.requests, 0);
    },
  );

  test('reports timeout and unsupported location providers', () async {
    final provider =
        FakeLocationProvider()..failure = TimeoutException('No GPS fix');
    await expectLater(
      CurrentLocationService.capture(platform: provider),
      throwsA(captureFailure(LocationCaptureFailure.timeout)),
    );
    provider.failure = UnsupportedError('No device location');
    await expectLater(
      CurrentLocationService.capture(platform: provider),
      throwsA(captureFailure(LocationCaptureFailure.unsupported)),
    );
  });
}
