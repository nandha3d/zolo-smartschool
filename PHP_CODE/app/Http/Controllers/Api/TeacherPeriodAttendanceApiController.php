<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PeriodAttendance;
use App\Models\ProxyTeacherAssignment;
use App\Models\Students;
use App\Models\Timetable;
use App\Services\Timetable\TeacherScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TeacherPeriodAttendanceApiController extends Controller
{
    public function __construct(private readonly TeacherScheduleService $schedule) {}

    public function slots(Request $request)
    {
        $date = Carbon::parse($request->input('date', now()->toDateString()))->toDateString();
        $dayName = Carbon::parse($date)->format('l');
        $teacherId = Auth::id();

        $regular = Timetable::with(['period', 'resource', 'subject', 'class_section.class', 'class_section.section'])
            ->whereHas('subject_teacher', fn ($q) => $q->where('teacher_id', $teacherId))
            ->where('day', $dayName)
            ->where('type', 'Lecture')
            ->orderBy('start_time')
            ->get()
            ->map(fn ($t) => [
                'timetable_id' => $t->id,
                'is_proxy' => false,
                'proxy_assignment_id' => null,
                'day' => $t->day,
                'start_time' => $t->start_time,
                'end_time' => $t->end_time,
                'period_number' => $t->period?->period_number,
                'period_label' => $t->period?->label,
                'room_name' => $t->resource?->name,
                'block' => $t->resource?->block,
                'subject_name' => $t->subject?->name,
                'class_section_id' => $t->class_section_id,
                'class_name' => $t->class_section?->full_name,
            ]);

        $proxies = ProxyTeacherAssignment::with(['timetable.period', 'timetable.resource', 'subject', 'classSection.class', 'classSection.section'])
            ->where('proxy_teacher_id', $teacherId)
            ->where('date', $date)
            ->get()
            ->map(fn ($p) => [
                'timetable_id' => $p->timetable_id,
                'is_proxy' => true,
                'proxy_assignment_id' => $p->id,
                'day' => $p->timetable?->day,
                'start_time' => $p->timetable?->start_time,
                'end_time' => $p->timetable?->end_time,
                'period_number' => $p->timetable?->period?->period_number,
                'period_label' => $p->timetable?->period?->label,
                'room_name' => $p->timetable?->resource?->name,
                'block' => $p->timetable?->resource?->block,
                'subject_name' => $p->subject?->name,
                'class_section_id' => $p->class_section_id,
                'class_name' => $p->classSection?->full_name,
                'notes' => $p->notes,
            ]);

        return response()->json([
            'error' => false,
            'date' => $date,
            'data' => $regular->concat($proxies)->sortBy('start_time')->values(),
        ]);
    }

    public function students(Request $request)
    {
        $data = $request->validate([
            'timetable_id' => ['required', 'integer'],
            'date' => ['nullable', 'date'],
        ]);

        $date = Carbon::parse($data['date'] ?? now()->toDateString())->toDateString();
        $timetable = Timetable::findOrFail($data['timetable_id']);

        if (!$this->schedule->canHandleSlot(Auth::id(), $timetable->id, $date)) {
            return response()->json(['error' => true, 'message' => 'Not authorized for this timetable slot'], 403);
        }

        $students = Students::with('user')
            ->where('class_section_id', $timetable->class_section_id)
            ->orderBy('roll_number')
            ->get();

        $marked = PeriodAttendance::where('timetable_id', $timetable->id)
            ->where('date', $date)
            ->get()
            ->keyBy('student_id');

        $rows = $students->map(function ($s) use ($marked) {
            $m = $marked->get($s->user_id);
            return [
                'student_id' => $s->user_id,
                'roll_number' => $s->roll_number,
                'full_name' => $s->user?->full_name,
                'status' => $m?->status ?? 'present',
                'minutes_late' => $m?->minutes_late ?? 0,
                'remarks' => $m?->remarks,
                'already_marked' => $m !== null,
            ];
        });

        return response()->json(['error' => false, 'date' => $date, 'data' => $rows]);
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'timetable_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'records' => ['required', 'array', 'min:1'],
            'records.*.student_id' => ['required', 'integer'],
            'records.*.status' => ['required', 'in:present,absent,late,left_early,excused,infirmary,school_activity'],
            'records.*.minutes_late' => ['nullable', 'integer', 'min:0', 'max:180'],
            'records.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $date = Carbon::parse($data['date'])->toDateString();
        $timetable = Timetable::findOrFail($data['timetable_id']);
        $teacherId = Auth::id();

        if (!$this->schedule->canHandleSlot($teacherId, $timetable->id, $date)) {
            return response()->json(['error' => true, 'message' => 'Not authorized for this timetable slot'], 403);
        }

        DB::connection('school')->transaction(function () use ($data, $date, $timetable, $teacherId) {
            foreach ($data['records'] as $rec) {
                PeriodAttendance::updateOrCreate(
                    [
                        'timetable_id' => $timetable->id,
                        'student_id' => $rec['student_id'],
                        'date' => $date,
                    ],
                    [
                        'school_id' => $timetable->school_id,
                        'class_section_id' => $timetable->class_section_id,
                        'subject_id' => $timetable->subject_id,
                        'marked_by' => $teacherId,
                        'status' => $rec['status'],
                        'minutes_late' => $rec['minutes_late'] ?? 0,
                        'remarks' => $rec['remarks'] ?? null,
                    ]
                );
            }
        });

        return response()->json(['error' => false, 'message' => 'Period attendance saved']);
    }

    public function proxies(Request $request)
    {
        $from = Carbon::parse($request->input('from', now()->toDateString()))->toDateString();
        $proxies = ProxyTeacherAssignment::with(['timetable.period', 'timetable.resource', 'subject', 'classSection.class', 'classSection.section'])
            ->where('proxy_teacher_id', Auth::id())
            ->where('date', '>=', $from)
            ->orderBy('date')
            ->get();

        return response()->json(['error' => false, 'data' => $proxies]);
    }
}
