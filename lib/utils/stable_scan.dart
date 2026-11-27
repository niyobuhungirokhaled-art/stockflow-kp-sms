/// Accepts a single code only after repeated, consistent camera detections.
class StableScan {
  StableScan({
    this.requiredReadings = 3,
    this.maxGap = const Duration(seconds: 1),
  });

  final int requiredReadings;
  final Duration maxGap;
  String? candidate;
  int readings = 0;
  DateTime? _lastRead;

  void reset() {
    candidate = null;
    readings = 0;
    _lastRead = null;
  }

  String? observe(Iterable<String> values, {required DateTime now}) {
    final codes =
        values
            .map((value) => value.trim())
            .where((value) => value.isNotEmpty)
            .toSet();
    if (codes.length != 1) {
      reset();
      return null;
    }
    final value = codes.single;
    if (candidate != value ||
        _lastRead == null ||
        now.difference(_lastRead!) > maxGap) {
      candidate = value;
      readings = 1;
    } else {
      readings++;
    }
    _lastRead = now;
    return readings >= requiredReadings ? value : null;
  }
}
