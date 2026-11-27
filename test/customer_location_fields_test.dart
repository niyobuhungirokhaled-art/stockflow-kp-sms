import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geolocator/geolocator.dart';
import 'package:stockflow_kp/superadmin/customer_location.dart';
import 'current_location_service_test.dart' show FakeLocationProvider;

void main() {
  testWidgets('captures location only on tap and fills signed coordinates', (
    tester,
  ) async {
    final original = GeolocatorPlatform.instance;
    final provider = FakeLocationProvider();
    GeolocatorPlatform.instance = provider;
    addTearDown(() => GeolocatorPlatform.instance = original);
    final lat = TextEditingController();
    final lng = TextEditingController();
    addTearDown(lat.dispose);
    addTearDown(lng.dispose);
    final busy = <bool>[];
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: CustomerLocationFields(
            latitude: lat,
            longitude: lng,
            onBusyChanged: busy.add,
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();
    expect(provider.positionRequests, 0);
    await tester.tap(find.text('Use current location'));
    await tester.pumpAndSettle();
    expect(provider.positionRequests, 1);
    expect(lat.text, '-6.1234568');
    expect(lng.text, '35.1234568');
    expect(busy, [true, false]);
  });

  testWidgets(
    'GPS failure preserves saved coordinates and explains the failure',
    (tester) async {
      final original = GeolocatorPlatform.instance;
      GeolocatorPlatform.instance = FakeLocationProvider()..enabled = false;
      addTearDown(() => GeolocatorPlatform.instance = original);
      final lat = TextEditingController(text: '-6');
      final lng = TextEditingController(text: '39');
      addTearDown(lat.dispose);
      addTearDown(lng.dispose);
      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: CustomerLocationFields(
              latitude: lat,
              longitude: lng,
              onBusyChanged: (_) {},
            ),
          ),
        ),
      );
      await tester.tap(find.text('Use current location'));
      await tester.pumpAndSettle();
      expect(
        find.text('Turn on location services, then try again.'),
        findsOneWidget,
      );
      expect(lat.text, '-6');
      expect(lng.text, '39');
    },
  );

  testWidgets(
    'validates coordinate pairs and accepts negative and zero values',
    (tester) async {
      final form = GlobalKey<FormState>();
      final lat = TextEditingController();
      final lng = TextEditingController();
      addTearDown(lat.dispose);
      addTearDown(lng.dispose);
      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: Form(
              key: form,
              child: CustomerLocationFields(
                latitude: lat,
                longitude: lng,
                onBusyChanged: (_) {},
              ),
            ),
          ),
        ),
      );
      expect(form.currentState!.validate(), isTrue);
      lat.text = '-6';
      expect(form.currentState!.validate(), isFalse);
      lng.text = '39';
      expect(form.currentState!.validate(), isTrue);
      lat.text = '91';
      expect(form.currentState!.validate(), isFalse);
      lat.text = '0';
      lng.text = '0';
      expect(form.currentState!.validate(), isTrue);
      await tester.pumpAndSettle();
      expect(tester.takeException(), isNull);
    },
  );
}
