import 'package:zolo_smart_school/data/models/guardian.dart';
import 'package:zolo_smart_school/data/models/sessionYear.dart';
import 'package:zolo_smart_school/data/models/attendanceDay.dart';
import 'package:zolo_smart_school/data/models/coreSubject.dart';
import 'package:zolo_smart_school/data/models/electiveSubject.dart';
import 'package:zolo_smart_school/data/models/exam.dart';
import 'package:zolo_smart_school/data/models/result.dart';
import 'package:zolo_smart_school/data/models/student.dart';
import 'package:zolo_smart_school/data/models/timeTableSlot.dart';
import 'package:zolo_smart_school/utils/api.dart';
import 'package:zolo_smart_school/utils/hiveBoxKeys.dart';
import 'package:flutter/foundation.dart';
import 'package:hive_flutter/hive_flutter.dart';

class StudentRepository {
  //LocalDataSource
  Future<void> setLocalCoreSubjects(List<CoreSubject> subjects) async {
    final box = Hive.box(studentSubjectsBoxKey);
    List<Map<String, dynamic>> jsonSubjects =
        subjects.map((e) => e.toJson()).toList();

    box.put(coreSubjectsHiveKey, jsonSubjects);
  }

  Future<void> setLocalElectiveSubjects(List<ElectiveSubject> subjects) async {
    final box = Hive.box(studentSubjectsBoxKey);
    List<Map<String, dynamic>> jsonSubjects =
        subjects.map((e) => e.toJson()).toList();

    box.put(electiveSubjectsHiveKey, jsonSubjects);
  }

  List<CoreSubject> getLocalCoreSubjects() {
    final coreSubjects =
        (Hive.box(studentSubjectsBoxKey).get(coreSubjectsHiveKey) ?? [])
            as List;

    return coreSubjects
        .map((e) => CoreSubject.fromJson(json: Map.from(e)))
        .toList();
  }

  List<ElectiveSubject> getLocalElectiveSubjects() {
    final electiveSubjects =
        (Hive.box(studentSubjectsBoxKey).get(electiveSubjectsHiveKey) ?? [])
            as List;

    return electiveSubjects
        .map(
          (e) => ElectiveSubject.fromJson(
            electiveSubjectGroupId: 0,
            json: Map.from(e),
          ),
        )
        .toList();
  }

  Future<Map<String, dynamic>> fetchSubjects() async {
    try {
      final result =
          await Api.get(url: Api.studentSubjects, useAuthToken: true);

      final coreSubjects = (result['data']['core_subject'] as List).map((e) {
        return CoreSubject.fromJson(json: Map.from(e ?? {}));
      }).toList();

      // if (kDebugMode) {
      //   print("Result of student subjects api : $result");
      // }

      //If class have any elective subjects then of key of elective subject will be there
      //if elective subject key has empty list means student has not slected any
      //elective subjctes

      //If there is not electvie subjects key in result means no elective subjects
      //in given class

      final electiveSubjects =
          ((result['data']['elective_subject'] ?? []) as List).map(
        (e) {
          Map<String, dynamic> subjectDetails =
              Map.from(e['class_subject']['subject']);
          subjectDetails['class_subject_id'] = e['class_subject_id'];

          return ElectiveSubject.fromJson(
            electiveSubjectGroupId: 0,
            json: subjectDetails,
          );
        },
      ).toList();

      return {
        "coreSubjects": coreSubjects,
        "electiveSubjects": electiveSubjects,
        "doesClassHaveElectiveSubjects":
            result['data']?['elective_subject'] != null
      };
    } catch (e) {
      throw ApiException(e.toString());
    }
  }

  Future<void> selectElectiveSubjects({
    required Map<int, List<int>> electedSubjectGroups,
  }) async {
    try {
      final electedSubjectGroupIds = electedSubjectGroups.keys
          .map((key) =>
              {"id": key, "class_subject_id": electedSubjectGroups[key]})
          .toList();

      final body = {"subject_group": electedSubjectGroupIds};

      await Api.post(
        url: Api.selectStudentElectiveSubjects,
        useAuthToken: true,
        body: body,
      );
    } catch (e) {
      throw ApiException(e.toString());
    }
  }

  Future<Guardian> fetchGuardianDetails() async {
    try {
      final result = await Api.get(
        url: Api.guardianDetailsOfStudent,
        useAuthToken: true,
      );
      return Guardian.fromJson(Map.from(result['data']['guardian'] ?? {}));
    } catch (e) {
      throw ApiException(e.toString());
    }
  }

  Future<List<TimeTableSlot>> fetchTimeTable({
    required bool useParentApi,
    required int childId,
  }) async {
    try {
      final result = await Api.get(
        url:
            useParentApi ? Api.getStudentTimetableParent : Api.studentTimeTable,
        useAuthToken: true,
        queryParameters: useParentApi ? {"child_id": childId} : null,
      );

      return (result['data'] as List)
          .map((e) => TimeTableSlot.fromJson(Map.from(e)))
          .toList();
    } catch (e) {
      throw ApiException(e.toString());
    }
  }

  Future<Map<String, dynamic>> fetchExamResults({
    int? page,
    required bool useParentApi,
    required int childId,
  }) async {
    try {
      Map<String, dynamic> queryParameters = {"page": page ?? 0};
      if (queryParameters['page'] == 0) {
        queryParameters.remove('page');
      }
      if (useParentApi) {
        queryParameters.addAll({"child_id": childId});
      }
      final result = await Api.get(
        url: useParentApi ? Api.getStudentResultsParent : Api.studentResults,
        useAuthToken: true,
        queryParameters: queryParameters,
      );

      return {
        "results": ((result['data'] ?? []) as List)
            .map((result) => Result.fromJson(Map.from(result)))
            .toList()
      };
    } catch (e, stc) {
      if (kDebugMode) {
        print(stc.toString());
      }
      throw ApiException(e.toString());
    }
  }

  Future<Map<String, dynamic>> fetchAttendance({
    required int month,
    required int year,
    required bool useParentApi,
    required int childId,
  }) async {
    try {
      Map<String, dynamic> queryParameters = {
        "month": month,
        "year": year,
      };

      if (useParentApi) {
        queryParameters.addAll({"child_id": childId});
      }

      final result = await Api.get(
        url: useParentApi
            ? Api.getStudentAttendanceParent
            : Api.getStudentAttendance,
        queryParameters: queryParameters,
        useAuthToken: true,
      );

      return {
        "attendanceDays": (result['data']['attendance'] as List)
            .map((attendance) => AttendanceDay.fromJson(Map.from(attendance)))
            .toList(),
        "sessionYear":
            SessionYear.fromJson(Map.from(result['data']['session_year'] ?? {}))
      };
    } catch (e, st) {
      print("This is the st : ${st}");
      throw ApiException(e.toString());
    }
  }

  //
  //This method is used to fetch exams list
  Future<List<Exam>> fetchExamsList({
    required bool useParentApi,
    required int childId,
    required int examStatus,
  }) async {
    try {
      final result = await Api.get(
        url: useParentApi ? Api.getStudentExamListParent : Api.studentExamList,
        useAuthToken: true,
        queryParameters: useParentApi
            ? {"child_id": childId, 'status': examStatus}
            : {'status': examStatus},
      );

      return (result['data'] as List)
          .map((e) => Exam.fromExamJson(Map.from(e)))
          .toList();
    } catch (e, st) {
      if (kDebugMode) {
        print("This is the st : ${st}");
      }
      throw ApiException(e.toString());
    }
  }

  //
  //This method is used to fetch time-table of particular exam
  Future<List<ExamTimeTable>> fetchExamTimeTable({
    required bool useParentApi,
    required int childId,
    required int examId,
  }) async {
    try {
      final result = await Api.get(
        url: useParentApi
            ? Api.getStudentExamDetailsParent
            : Api.studentExamDetails,
        useAuthToken: true,
        queryParameters: useParentApi
            ? {"child_id": childId, "exam_id": examId}
            : {"exam_id": examId},
      );

      return (result['data'] as List)
          .map((e) => ExamTimeTable.fromJson(Map.from(e)))
          .toList();
    } catch (e) {
      throw ApiException(e.toString());
    }
  }

  Future<Student> fetchStudentFullProfileDetails(
      {required bool useParentApi, int? childId}) async {
    try {
      Map<String, dynamic> body = {};
      if (useParentApi) {
        body['child_id'] = childId;
      }
      return Student.fromJson(
        await Api.get(
                url:
                    useParentApi ? Api.childProfileDetails : Api.studentProfile,
                queryParameters: body,
                useAuthToken: true)
            .then((value) => value['data']),
      );
    } catch (e) {
      throw ApiException(e.toString());
    }
  }
}
