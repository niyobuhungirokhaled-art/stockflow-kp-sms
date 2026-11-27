import 'package:geolocator/geolocator.dart';

enum CustomerArrivalStatus { arrived, notArrived, uncertain }

class CustomerArrival {
  static const radiusMetres = 100.0;
  final double distanceMetres;
  final double accuracyMetres;
  final CustomerArrivalStatus status;
  const CustomerArrival(this.distanceMetres, this.accuracyMetres, this.status);

  factory CustomerArrival.check(
    Position position,
    double latitude,
    double longitude,
  ) {
    final distance = Geolocator.distanceBetween(
      position.latitude,
      position.longitude,
      latitude,
      longitude,
    );
    final accuracy = position.accuracy;
    final CustomerArrivalStatus status;
    if (!accuracy.isFinite || accuracy < 0 || accuracy > radiusMetres) {
      status = CustomerArrivalStatus.uncertain;
    } else if (distance + accuracy <= radiusMetres) {
      status = CustomerArrivalStatus.arrived;
    } else if (distance - accuracy > radiusMetres) {
      status = CustomerArrivalStatus.notArrived;
    } else {
      status = CustomerArrivalStatus.uncertain;
    }
    return CustomerArrival(distance, accuracy, status);
  }
}
