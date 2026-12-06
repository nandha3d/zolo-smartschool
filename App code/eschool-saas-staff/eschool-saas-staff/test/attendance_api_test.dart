import 'package:flutter_test/flutter_test.dart';
import 'package:zolo_smart_school_staff/utils/api.dart';

void main() {
  test('staff attendance and driver commands keep their distinct API paths',
      () {
    expect(Uri.parse(Api.staffAttendanceConfig).path,
        endsWith('/staff/attendance/config'));
    expect(Uri.parse(Api.staffAttendancePunch).path,
        endsWith('/staff/attendance/punch'));
    expect(Uri.parse(Api.startEndTrip).path,
        endsWith('/driver-helpr/trip/start-end'));
    expect(Uri.parse(Api.driverGpsStudentAttendance).path,
        endsWith('/driver/gps/student-attendance'));
  });
}
