import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:zolo_smart_school_staff/utils/api.dart';

class StaffGeofenceCheckInScreen extends StatefulWidget {
  const StaffGeofenceCheckInScreen({super.key});

  @override
  State<StaffGeofenceCheckInScreen> createState() => _StaffGeofenceCheckInScreenState();
}

class _StaffGeofenceCheckInScreenState extends State<StaffGeofenceCheckInScreen> {
  bool _loading = false;
  bool _checkedIn = false;
  String? _statusMessage;
  double? _lastAccuracy;

  @override
  void initState() {
    super.initState();
    _loadConfig();
  }

  Future<void> _loadConfig() async {
    setState(() => _loading = true);
    try {
      final res = await Api.get(url: Api.staffAttendanceConfig);
      final today = res['data']?['today_status'];
      setState(() {
        _checkedIn = today?['checked_in'] == true && today?['checked_out'] != true;
      });
    } catch (e) {
      setState(() => _statusMessage = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _submitGeoPunch(String punchType) async {
    setState(() {
      _loading = true;
      _statusMessage = null;
    });

    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        setState(() => _statusMessage = 'Please enable GPS/Location services.');
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
        setState(() => _statusMessage = 'Foreground location permission is required for check-in.');
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.best,
          timeLimit: Duration(seconds: 8),
        ),
      );

      _lastAccuracy = pos.accuracy;

      final idempotencyKey =
          '${DateTime.now().millisecondsSinceEpoch.toRadixString(16).padLeft(12, '0')}-0000-4000-8000-000000000001';

      final res = await Api.post(
        url: Api.staffAttendancePunch,
        body: {
          'idempotency_key': idempotencyKey,
          'punch_type': punchType,
          'method': 'geofence',
          'latitude': pos.latitude,
          'longitude': pos.longitude,
          'accuracy': pos.accuracy,
          'is_mock': pos.isMocked ? 1 : 0,
          'punched_at_client': DateTime.now().toUtc().toIso8601String(),
        },
      );

      setState(() {
        _statusMessage = res['message']?.toString() ?? 'Attendance recorded.';
        if (punchType == 'check_in') _checkedIn = true;
        if (punchType == 'check_out') _checkedIn = false;
      });
    } catch (e) {
      setState(() => _statusMessage = e.toString());
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Staff Geo-Fence Attendance')),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (_lastAccuracy != null)
              Text('Last GPS Accuracy: ${_lastAccuracy!.toStringAsFixed(1)} m'),
            const SizedBox(height: 16),
            ElevatedButton(
              onPressed: _loading ? null : () => _submitGeoPunch(_checkedIn ? 'check_out' : 'check_in'),
              child: Text(_checkedIn ? 'Check Out (Geo-Fence)' : 'Check In (Geo-Fence)'),
            ),
            if (_statusMessage != null) ...[
              const SizedBox(height: 16),
              Text(_statusMessage!),
            ],
          ],
        ),
      ),
    );
  }
}
