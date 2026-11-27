import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/current_location_service.dart';
import '../utils/customer_arrival.dart';

class CustomerLocationFields extends StatefulWidget {
  final TextEditingController latitude;
  final TextEditingController longitude;
  final bool disabled;
  final ValueChanged<bool> onBusyChanged;
  const CustomerLocationFields({
    super.key,
    required this.latitude,
    required this.longitude,
    required this.onBusyChanged,
    this.disabled = false,
  });

  @override
  State<CustomerLocationFields> createState() => _CustomerLocationFieldsState();
}

class _CustomerLocationFieldsState extends State<CustomerLocationFields> {
  bool _capturing = false;
  String? _error;
  LocationCaptureFailure? _failure;

  Future<void> _capture() async {
    if (_capturing || widget.disabled) return;
    setState(() {
      _capturing = true;
      _error = null;
      _failure = null;
    });
    widget.onBusyChanged(true);
    try {
      final position = await CurrentLocationService.capture();
      if (!mounted) return;
      widget.latitude.text = position.latitude.toStringAsFixed(7);
      widget.longitude.text = position.longitude.toStringAsFixed(7);
    } on LocationCaptureException catch (error) {
      if (!mounted) return;
      setState(() {
        _failure = error.reason;
        _error = switch (error.reason) {
          LocationCaptureFailure.disabled =>
            'Turn on location services, then try again.',
          LocationCaptureFailure.denied =>
            'Location permission was denied. Allow it or enter coordinates manually.',
          LocationCaptureFailure.deniedForever =>
            'Allow location access in app settings or enter coordinates manually.',
          LocationCaptureFailure.timeout =>
            'Location timed out. Move to an open area and retry.',
          LocationCaptureFailure.unsupported =>
            'GPS is unavailable on this device. Enter coordinates manually.',
          LocationCaptureFailure.unavailable =>
            'Could not get your location. Retry or enter coordinates manually.',
        };
      });
    } finally {
      if (mounted) {
        setState(() => _capturing = false);
        widget.onBusyChanged(false);
      }
    }
  }

  String? _validate(String? value, bool latitude) {
    final text = value?.trim() ?? '';
    final other = (latitude ? widget.longitude : widget.latitude).text.trim();
    if (text.isEmpty) return other.isEmpty ? null : 'Enter both coordinates';
    final number = double.tryParse(text);
    final limit = latitude ? 90 : 180;
    if (number == null ||
        !number.isFinite ||
        number < -limit ||
        number > limit) {
      return 'Enter a value between -$limit and $limit';
    }
    return null;
  }

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 12),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Text(
          'Customer location',
          style: TextStyle(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        const Text(
          'Use your current location when you are at the customer’s premises, or enter their coordinates manually.',
          style: TextStyle(fontSize: 12),
        ),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: widget.disabled || _capturing ? null : _capture,
          icon:
              _capturing
                  ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                  : const Icon(Icons.my_location),
          label: Text(
            _capturing ? 'Getting location…' : 'Use current location',
          ),
        ),
        const SizedBox(height: 12),
        TextFormField(
          controller: widget.latitude,
          enabled: !widget.disabled && !_capturing,
          keyboardType: const TextInputType.numberWithOptions(
            decimal: true,
            signed: true,
          ),
          decoration: const InputDecoration(
            labelText: 'Latitude',
            hintText: '-6.7924000',
            border: OutlineInputBorder(),
          ),
          validator: (value) => _validate(value, true),
        ),
        const SizedBox(height: 12),
        TextFormField(
          controller: widget.longitude,
          enabled: !widget.disabled && !_capturing,
          keyboardType: const TextInputType.numberWithOptions(
            decimal: true,
            signed: true,
          ),
          decoration: const InputDecoration(
            labelText: 'Longitude',
            hintText: '39.2083000',
            border: OutlineInputBorder(),
          ),
          validator: (value) => _validate(value, false),
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(top: 10),
            child: Text(
              _error!,
              style: TextStyle(color: Theme.of(context).colorScheme.error),
            ),
          ),
        if (_failure == LocationCaptureFailure.disabled ||
            _failure == LocationCaptureFailure.deniedForever)
          TextButton(
            onPressed: () async {
              try {
                if (_failure == LocationCaptureFailure.disabled) {
                  await Geolocator.openLocationSettings();
                } else {
                  await Geolocator.openAppSettings();
                }
              } catch (_) {
                if (mounted) {
                  setState(
                    () =>
                        _error =
                            'Open your device settings to enable location access.',
                  );
                }
              }
            },
            child: const Text('Open location settings'),
          ),
      ],
    ),
  );
}

class CustomerMapButton extends StatefulWidget {
  final dynamic latitude;
  final dynamic longitude;
  const CustomerMapButton({
    super.key,
    required this.latitude,
    required this.longitude,
  });

  @override
  State<CustomerMapButton> createState() => _CustomerMapButtonState();
}

class _CustomerMapButtonState extends State<CustomerMapButton> {
  bool _checking = false;
  CustomerArrival? _arrival;
  DateTime? _checkedAt;
  String? _error;
  int _version = 0;

  @override
  void didUpdateWidget(covariant CustomerMapButton oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.latitude != widget.latitude ||
        oldWidget.longitude != widget.longitude) {
      _version++;
      _checking = false;
      _arrival = null;
      _checkedAt = null;
      _error = null;
    }
  }

  Future<void> _check(double lat, double lng) async {
    if (_checking) return;
    final version = ++_version;
    setState(() {
      _checking = true;
      _error = null;
      _arrival = null;
      _checkedAt = null;
    });
    try {
      final position = await CurrentLocationService.capture();
      if (!mounted || version != _version) return;
      setState(() {
        _arrival = CustomerArrival.check(position, lat, lng);
        _checkedAt = DateTime.now();
      });
    } on LocationCaptureException catch (error) {
      if (!mounted || version != _version) return;
      setState(
        () =>
            _error = switch (error.reason) {
              LocationCaptureFailure.disabled =>
                'Turn on GPS to check arrival.',
              LocationCaptureFailure.denied =>
                'Allow location permission to check arrival.',
              LocationCaptureFailure.deniedForever =>
                'Enable location access in app settings to check arrival.',
              LocationCaptureFailure.timeout =>
                'GPS timed out. Move to an open area and check again.',
              LocationCaptureFailure.unsupported =>
                'Arrival checks require a device with location support.',
              LocationCaptureFailure.unavailable =>
                'Could not get your location. Please check again.',
            },
      );
    } finally {
      if (mounted && version == _version) setState(() => _checking = false);
    }
  }

  Future<void> _openMap(
    double lat,
    double lng, {
    bool directions = false,
  }) async {
    try {
      final uri = Uri.https(
        'www.google.com',
        directions ? '/maps/dir/' : '/maps/search/',
        {
          'api': '1',
          if (directions) ...{
            'destination': '$lat,$lng',
            'dir_action': 'navigate',
          } else
            'query': '$lat,$lng',
        },
      );
      if (!await launchUrl(uri, mode: LaunchMode.externalApplication)) {
        throw Exception('Unable to open map');
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Unable to open maps. You can copy the coordinates instead.',
            ),
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final lat = double.tryParse('${widget.latitude}');
    final lng = double.tryParse('${widget.longitude}');
    if (lat == null ||
        lng == null ||
        !lat.isFinite ||
        !lng.isFinite ||
        lat.abs() > 90 ||
        lng.abs() > 180) {
      return const SizedBox.shrink();
    }
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SizedBox(height: 8),
        SelectableText(
          '${lat.toStringAsFixed(7)}, ${lng.toStringAsFixed(7)}',
          style: const TextStyle(fontSize: 12),
        ),
        Wrap(
          spacing: 8,
          children: [
            TextButton.icon(
              onPressed: () => _openMap(lat, lng),
              icon: const Icon(Icons.map_outlined, size: 18),
              label: const Text('Open map'),
            ),
            TextButton.icon(
              onPressed: () => _openMap(lat, lng, directions: true),
              icon: const Icon(Icons.directions_outlined, size: 18),
              label: const Text('Directions'),
            ),
            TextButton.icon(
              onPressed: _checking ? null : () => _check(lat, lng),
              icon: const Icon(Icons.where_to_vote_outlined, size: 18),
              label: Text(_checking ? 'Checking GPS…' : 'Check arrival'),
            ),
          ],
        ),
        if (_arrival != null)
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: (_arrival!.status == CustomerArrivalStatus.arrived
                      ? Colors.green
                      : Colors.orange)
                  .withValues(alpha: .1),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(switch (_arrival!.status) {
                  CustomerArrivalStatus.arrived => 'Umefika — Arrived',
                  CustomerArrivalStatus.notArrived =>
                    'Bado hujafika — Not arrived',
                  CustomerArrivalStatus.uncertain =>
                    'GPS uncertain — Check again in an open area',
                }, style: const TextStyle(fontWeight: FontWeight.w700)),
                Text(
                  '${_arrival!.distanceMetres >= 1000 ? '${(_arrival!.distanceMetres / 1000).toStringAsFixed(2)} km' : '${_arrival!.distanceMetres.round()} m'} from saved customer location',
                ),
                Text(
                  'Arrival area: within 100 m. Last checked ${TimeOfDay.fromDateTime(_checkedAt!).format(context)}.',
                  style: const TextStyle(fontSize: 11),
                ),
              ],
            ),
          ),
        if (_error != null)
          Text(
            _error!,
            style: TextStyle(color: Theme.of(context).colorScheme.error),
          ),
      ],
    );
  }
}
