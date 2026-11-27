import 'package:flutter_test/flutter_test.dart';
import 'package:stockflow_kp/utils/stable_scan.dart';

void main() {
  final start = DateTime.utc(2026, 10, 20);
  test('one noisy camera reading is never accepted', () {
    final scan = StableScan();
    expect(scan.observe(['WRONG'], now: start), isNull);
    expect(
      scan.observe([
        'RIGHT',
      ], now: start.add(const Duration(milliseconds: 150))),
      isNull,
    );
    expect(
      scan.observe([
        'RIGHT',
      ], now: start.add(const Duration(milliseconds: 300))),
      isNull,
    );
    expect(
      scan.observe([
        'RIGHT',
      ], now: start.add(const Duration(milliseconds: 450))),
      'RIGHT',
    );
  });
  test(
    'leading zeros and QR payloads are preserved without numeric conversion',
    () {
      for (final code in [
        '001234567890',
        'https://example.com/item?id=00123',
      ]) {
        final scan = StableScan();
        expect(scan.observe([' $code '], now: start), isNull);
        expect(
          scan.observe([
            code,
          ], now: start.add(const Duration(milliseconds: 150))),
          isNull,
        );
        expect(
          scan.observe([
            code,
          ], now: start.add(const Duration(milliseconds: 300))),
          code,
        );
      }
    },
  );
  test(
    'multiple codes in view reset confirmation instead of taking the first',
    () {
      final scan = StableScan();
      scan.observe(['A'], now: start);
      scan.observe(['A'], now: start.add(const Duration(milliseconds: 150)));
      expect(
        scan.observe([
          'A',
          'B',
        ], now: start.add(const Duration(milliseconds: 300))),
        isNull,
      );
      expect(scan.readings, 0);
      expect(
        scan.observe(['A'], now: start.add(const Duration(milliseconds: 450))),
        isNull,
      );
    },
  );
  test('duplicate detections in one frame count as a single reading', () {
    final scan = StableScan();
    expect(scan.observe(['A', 'A', ' '], now: start), isNull);
    expect(scan.readings, 1);
  });
  test('empty or alternating detections cannot confirm a code', () {
    final scan = StableScan();
    for (var i = 0; i < 8; i++) {
      expect(
        scan.observe([
          i.isEven ? 'A' : 'B',
        ], now: start.add(Duration(milliseconds: i * 150))),
        isNull,
      );
    }
    expect(
      scan.observe([], now: start.add(const Duration(milliseconds: 1300))),
      isNull,
    );
    expect(scan.candidate, isNull);
  });
  test('a long gap or a change of scan mode starts fresh confirmation', () {
    final scan = StableScan();
    scan.observe(['A'], now: start);
    scan.observe(['A'], now: start.add(const Duration(milliseconds: 150)));
    expect(
      scan.observe(['A'], now: start.add(const Duration(seconds: 2))),
      isNull,
    );
    expect(scan.readings, 1);
    scan.reset();
    expect(scan.candidate, isNull);
    expect(
      scan.observe(['A'], now: start.add(const Duration(milliseconds: 2200))),
      isNull,
    );
  });
}
