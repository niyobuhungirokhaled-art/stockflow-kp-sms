import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geolocator/geolocator.dart';
import 'package:stockflow_kp/utils/customer_arrival.dart';
import 'package:stockflow_kp/superadmin/customer_location.dart';
import 'current_location_service_test.dart' show FakeLocationProvider;

void main() {
  Position position({double accuracy = 5}) => Position(
    latitude: -6.12345678,
    longitude: 35.12345678,
    timestamp: DateTime.now(),
    accuracy: accuracy,
    altitude: 0,
    altitudeAccuracy: 0,
    heading: 0,
    headingAccuracy: 0,
    speed: 0,
    speedAccuracy: 0,
  );

  test('arrival requires being within 100 metres including GPS accuracy', () {
    final here = position();
    expect(
      CustomerArrival.check(here, here.latitude, here.longitude).status,
      CustomerArrivalStatus.arrived,
    );
    final far = CustomerArrival.check(
      here,
      here.latitude + .01,
      here.longitude,
    );
    expect(far.status, CustomerArrivalStatus.notArrived);
    expect(far.distanceMetres, greaterThan(1000));
    // About 100 metres away: the accuracy band crosses the arrival boundary.
    expect(
      CustomerArrival.check(
        position(accuracy: 20),
        here.latitude + .0009,
        here.longitude,
      ).status,
      CustomerArrivalStatus.uncertain,
    );
    expect(
      CustomerArrival.check(
        position(accuracy: 200),
        here.latitude,
        here.longitude,
      ).status,
      CustomerArrivalStatus.uncertain,
    );
  });

  testWidgets('checks arrival on demand and resets when customer changes', (
    tester,
  ) async {
    final original = GeolocatorPlatform.instance;
    final provider = FakeLocationProvider();
    GeolocatorPlatform.instance = provider;
    addTearDown(() => GeolocatorPlatform.instance = original);
    Future<void> show(double latitude) async {
      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: CustomerMapButton(latitude: latitude, longitude: 35.12345678),
          ),
        ),
      );
      await tester.pumpAndSettle();
    }

    await show(-6.12345678);
    expect(provider.positionRequests, 0);
    expect(find.text('Directions'), findsOneWidget);
    await tester.tap(find.text('Check arrival'));
    await tester.pumpAndSettle();
    expect(find.text('Umefika — Arrived'), findsOneWidget);
    await show(-7);
    expect(find.text('Umefika — Arrived'), findsNothing);
    await tester.tap(find.text('Check arrival'));
    await tester.pumpAndSettle();
    expect(find.text('Bado hujafika — Not arrived'), findsOneWidget);
    expect(provider.positionRequests, 2);
    expect(tester.takeException(), isNull);
  });

  testWidgets('GPS failure does not claim arrival', (tester) async {
    final original = GeolocatorPlatform.instance;
    GeolocatorPlatform.instance = FakeLocationProvider()..enabled = false;
    addTearDown(() => GeolocatorPlatform.instance = original);
    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: CustomerMapButton(latitude: -6.12, longitude: 35.12),
        ),
      ),
    );
    await tester.tap(find.text('Check arrival'));
    await tester.pumpAndSettle();
    expect(find.text('Turn on GPS to check arrival.'), findsOneWidget);
    expect(find.text('Umefika — Arrived'), findsNothing);
  });
}
