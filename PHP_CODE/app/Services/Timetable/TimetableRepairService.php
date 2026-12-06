<?php

namespace App\Services\Timetable;

use App\Models\SubjectTeacher;
use App\Models\SubjectTeacherAlternate;
use App\Models\TeacherAvailability;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TimetableRepairService
{
    private TimetableValidationService $validationService;
    private TimetablePlanningService $planningService;

    public function __construct(
        TimetableValidationService $validationService,
        TimetablePlanningService $planningService
    ) {
        $this->validationService = $validationService;
        $this->planningService = $planningService;
    }

    /**
     * Suggest free teachers (prioritizing alternates & same-subject teachers) for a conflicting slot.
     */
    public function suggestReplacementTeachers(
        int $schoolId,
        string $day,
        string $startTime,
        string $endTime,
        ?int $subjectId = null,
        ?int $excludeTeacherId = null,
        ?int $periodId = null,
        $allTimetables = null
    ): array {
        $allTimetables = $allTimetables ?? Timetable::where('school_id', $schoolId)
            ->where('type', 'Lecture')
            ->with('subject_teacher')
            ->get();

        $busyTeachers = [];
        foreach ($allTimetables as $other) {
            if ($other->day !== $day) {
                continue;
            }
            $tId = $other->subject_teacher?->teacher_id;
            if ($tId && $other->start_time < $endTime && $other->end_time > $startTime) {
                $busyTeachers[$tId] = true;
            }
        }

        $unavailTeachers = [];
        if ($periodId) {
            $unavailTeachers = TeacherAvailability::where('school_id', $schoolId)
                ->where('day', $day)
                ->where('period_id', $periodId)
                ->where('status', 'unavailable')
                ->pluck('teacher_id')
                ->flip()
                ->toArray();
        }

        $sameSubjectTeachers = $subjectId
            ? SubjectTeacher::where('school_id', $schoolId)
                ->where('subject_id', $subjectId)
                ->pluck('teacher_id')
                ->flip()
                ->toArray()
            : [];

        $teachers = User::role('Teacher')
            ->where('school_id', $schoolId)
            ->where('status', 1)
            ->get(['id', 'first_name', 'last_name']);

        $candidates = [];
        foreach ($teachers as $teacher) {
            if ($excludeTeacherId && (int) $teacher->id === $excludeTeacherId) {
                continue;
            }
            if (isset($busyTeachers[$teacher->id]) || isset($unavailTeachers[$teacher->id])) {
                continue;
            }

            $teachesSubject = isset($sameSubjectTeachers[$teacher->id]);
            $candidates[] = [
                'teacher_id' => $teacher->id,
                'name' => trim($teacher->first_name . ' ' . $teacher->last_name),
                'teaches_same_subject' => $teachesSubject,
                'reason' => $teachesSubject ? 'Free & teaches this subject' : 'Free at this period',
                'score' => $teachesSubject ? 100 : 50,
            ];
        }

        usort($candidates, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($candidates, 0, 5);
    }

    /**
     * Detect and repair conflicts using:
     * Tier 1: Move to an empty valid slot
     * Tier 2: Pairwise swap with another slot in the same class (works on 100% full grids!)
     * Tier 3: Return ranked replacement teacher suggestions for any slot that cannot be swapped
     */
    public function repair(int $schoolId, array $options = []): array
    {
        $classSectionId = $options['class_section_id'] ?? null;
        $teacherId = $options['teacher_id'] ?? null;
        $dayFilter = $options['day'] ?? null;
        $dryRun = !empty($options['dry_run']);

        $template = $this->planningService->getDefaultTemplate($schoolId);
        $instructionalPeriods = $template->instructional_periods;
        $workingDays = $template->working_days ?? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        $allTimetables = Timetable::where('school_id', $schoolId)
            ->where('type', 'Lecture')
            ->with(['subject_teacher.teacher', 'class_section', 'subject'])
            ->get();

        $teacherAvailabilities = TeacherAvailability::where('school_id', $schoolId)
            ->where('status', 'unavailable')
            ->get()
            ->groupBy('teacher_id')
            ->map(fn ($g) => $g->groupBy('day')->map(fn ($dg) => $dg->pluck('period_id')->flip()->toArray())->toArray())
            ->toArray();

        $conflictingEntries = [];
        $unaffectedEntries = [];

        foreach ($allTimetables as $t) {
            $tTeacherId = $t->subject_teacher?->teacher_id;
            if ($classSectionId && $t->class_section_id != $classSectionId) {
                $unaffectedEntries[] = $t;
                continue;
            }
            if ($teacherId && $tTeacherId != $teacherId) {
                $unaffectedEntries[] = $t;
                continue;
            }
            if ($dayFilter && $t->day != $dayFilter) {
                $unaffectedEntries[] = $t;
                continue;
            }
            if ($t->is_locked) {
                $unaffectedEntries[] = $t;
                continue;
            }

            $hasConflict = false;
            $reason = '';
            if ($tTeacherId && $t->period_id && isset($teacherAvailabilities[$tTeacherId][$t->day][$t->period_id])) {
                $hasConflict = true;
                $reason = "Teacher is marked unavailable on {$t->day}.";
            }

            if (!$hasConflict && $tTeacherId) {
                $collision = $allTimetables->first(function ($other) use ($t, $tTeacherId) {
                    if ($other->id === $t->id || $other->day !== $t->day) {
                        return false;
                    }
                    $otherTId = $other->subject_teacher?->teacher_id;
                    if ($otherTId != $tTeacherId) {
                        return false;
                    }
                    return ($other->start_time < $t->end_time && $other->end_time > $t->start_time);
                });
                if ($collision) {
                    $hasConflict = true;
                    $otherClassName = $collision->class_section?->full_name ?? "Class #{$collision->class_section_id}";
                    $reason = "Teacher clash with {$otherClassName}.";
                }
            }

            if ($hasConflict) {
                $conflictingEntries[] = ['model' => $t, 'reason' => $reason];
            } else {
                $unaffectedEntries[] = $t;
            }
        }

        if (empty($conflictingEntries)) {
            return [
                'success' => true,
                'message' => 'No conflicts detected in the selected timetable scope.',
                'moved' => [],
                'suggestions' => [],
                'unchanged_count' => count($allTimetables),
                'conflicts_remaining' => 0,
            ];
        }

        // Build occupancy map across the whole school
        $occupancy = [];
        $classSlots = [];
        foreach ($allTimetables as $u) {
            $uTeacherId = $u->subject_teacher?->teacher_id;
            if (!isset($conflictingIds[$u->id])) {
                $classSlots[$u->class_section_id][] = $u;
            }
            $occupancy[$u->day][$u->start_time]['classes'][$u->class_section_id] = true;
            if ($uTeacherId) {
                $occupancy[$u->day][$u->start_time]['teachers'][$uTeacherId][$u->id] = true;
            }
            if ($u->resource_id) {
                $occupancy[$u->day][$u->start_time]['resources'][$u->resource_id][$u->id] = true;
            }
        }

        $isTeacherFree = function (?int $tId, string $day, string $start, ?int $periodId, int $ignoreSlotId = 0) use (&$occupancy, $teacherAvailabilities): bool {
            if (!$tId) {
                return true;
            }
            if ($periodId && isset($teacherAvailabilities[$tId][$day][$periodId])) {
                return false;
            }
            $holders = $occupancy[$day][$start]['teachers'][$tId] ?? [];
            unset($holders[$ignoreSlotId]);
            return empty($holders);
        };

        $isResourceFree = function (?int $rId, string $day, string $start, int $ignoreSlotId = 0) use (&$occupancy): bool {
            if (!$rId) {
                return true;
            }
            $holders = $occupancy[$day][$start]['resources'][$rId] ?? [];
            unset($holders[$ignoreSlotId]);
            return empty($holders);
        };

        $moved = [];
        $unresolved = [];
        $suggestions = [];

        DB::beginTransaction();
        try {
            foreach ($conflictingEntries as $item) {
                /** @var Timetable $t */
                $t = $item['model'];
                $tTeacherId = $t->subject_teacher?->teacher_id;
                $cId = $t->class_section_id;

                // If earlier moves/swaps in this pass already eliminated $t's clash, skip
                if ($isTeacherFree($tTeacherId, $t->day, $t->start_time, $t->period_id, $t->id)) {
                    continue;
                }

                $placed = false;

                // Tier 1: Try moving to an empty slot in the class
                foreach ($workingDays as $candDay) {
                    foreach ($instructionalPeriods as $candPeriod) {
                        $cStart = $candPeriod->start_time;
                        $cPId = $candPeriod->id;

                        if (isset($occupancy[$candDay][$cStart]['classes'][$cId])) {
                            continue;
                        }
                        if (!$isTeacherFree($tTeacherId, $candDay, $cStart, $cPId, $t->id)) {
                            continue;
                        }
                        if (!$isResourceFree($t->resource_id, $candDay, $cStart, $t->id)) {
                            continue;
                        }

                        $oldDay = $t->day;
                        $oldTime = "{$t->start_time} - {$t->end_time}";
                        $newTime = "{$candPeriod->start_time} - {$candPeriod->end_time}";

                        unset($occupancy[$t->day][$t->start_time]['classes'][$cId]);
                        if ($tTeacherId) {
                            unset($occupancy[$t->day][$t->start_time]['teachers'][$tTeacherId][$t->id]);
                        }
                        if ($t->resource_id) {
                            unset($occupancy[$t->day][$t->start_time]['resources'][$t->resource_id][$t->id]);
                        }

                        if (!$dryRun) {
                            $t->update([
                                'day' => $candDay,
                                'period_id' => $cPId,
                                'start_time' => $candPeriod->start_time,
                                'end_time' => $candPeriod->end_time,
                            ]);
                        } else {
                            $t->day = $candDay;
                            $t->period_id = $cPId;
                            $t->start_time = $candPeriod->start_time;
                            $t->end_time = $candPeriod->end_time;
                        }

                        $occupancy[$candDay][$cStart]['classes'][$cId] = true;
                        if ($tTeacherId) {
                            $occupancy[$candDay][$cStart]['teachers'][$tTeacherId][$t->id] = true;
                        }
                        if ($t->resource_id) {
                            $occupancy[$candDay][$cStart]['resources'][$t->resource_id][$t->id] = true;
                        }

                        $moved[] = [
                            'type' => 'move',
                            'timetable_id' => $t->id,
                            'subject_name' => $t->subject?->name ?? 'Subject',
                            'teacher_name' => $t->subject_teacher?->teacher?->full_name ?? 'Teacher',
                            'from' => "{$oldDay} {$oldTime}",
                            'to' => "{$candDay} {$newTime}",
                            'reason' => $item['reason'],
                        ];

                        $placed = true;
                        break 2;
                    }
                }

                // Tier 2: Pairwise swap with another unlocked slot in the same class (handles 100% full grids!)
                if (!$placed) {
                    foreach (($classSlots[$cId] ?? []) as $other) {
                        if ($other->id === $t->id || $other->is_locked) {
                            continue;
                        }
                        $oTeacherId = $other->subject_teacher?->teacher_id;

                        $tFitsInOther = $isTeacherFree($tTeacherId, $other->day, $other->start_time, $other->period_id, $t->id)
                            && $isResourceFree($t->resource_id, $other->day, $other->start_time, $t->id);
                        $oFitsInT = $isTeacherFree($oTeacherId, $t->day, $t->start_time, $t->period_id, $other->id)
                            && $isResourceFree($other->resource_id, $t->day, $t->start_time, $other->id);

                        if (!$tFitsInOther || !$oFitsInT) {
                            continue;
                        }

                        $tDay = $t->day;
                        $tStart = $t->start_time;
                        $tEnd = $t->end_time;
                        $tPid = $t->period_id;

                        $oDay = $other->day;
                        $oStart = $other->start_time;
                        $oEnd = $other->end_time;
                        $oPid = $other->period_id;

                        if ($tTeacherId) {
                            unset($occupancy[$tDay][$tStart]['teachers'][$tTeacherId][$t->id]);
                            $occupancy[$oDay][$oStart]['teachers'][$tTeacherId][$t->id] = true;
                        }
                        if ($oTeacherId) {
                            unset($occupancy[$oDay][$oStart]['teachers'][$oTeacherId][$other->id]);
                            $occupancy[$tDay][$tStart]['teachers'][$oTeacherId][$other->id] = true;
                        }
                        if ($t->resource_id) {
                            unset($occupancy[$tDay][$tStart]['resources'][$t->resource_id][$t->id]);
                            $occupancy[$oDay][$oStart]['resources'][$t->resource_id][$t->id] = true;
                        }
                        if ($other->resource_id) {
                            unset($occupancy[$oDay][$oStart]['resources'][$other->resource_id][$other->id]);
                            $occupancy[$tDay][$tStart]['resources'][$other->resource_id][$other->id] = true;
                        }

                        if (!$dryRun) {
                            $t->update(['day' => $oDay, 'period_id' => $oPid, 'start_time' => $oStart, 'end_time' => $oEnd]);
                            $other->update(['day' => $tDay, 'period_id' => $tPid, 'start_time' => $tStart, 'end_time' => $tEnd]);
                        } else {
                            $t->day = $oDay; $t->start_time = $oStart; $t->end_time = $oEnd; $t->period_id = $oPid;
                            $other->day = $tDay; $other->start_time = $tStart; $other->end_time = $tEnd; $other->period_id = $tPid;
                        }

                        $moved[] = [
                            'type' => 'swap',
                            'timetable_id' => $t->id,
                            'swapped_with_id' => $other->id,
                            'subject_name' => ($t->subject?->name ?? 'Subject') . ' <-> ' . ($other->subject?->name ?? 'Subject'),
                            'from' => "{$tDay} {$tStart}",
                            'to' => "{$oDay} {$oStart}",
                            'reason' => $item['reason'],
                        ];

                        $placed = true;
                        break;
                    }
                }

                // Tier 3: Smart replacement teacher suggestions for any remaining conflict
                if (!$placed) {
                    $replacementSuggestions = $this->suggestReplacementTeachers(
                        $schoolId,
                        $t->day,
                        $t->start_time,
                        $t->end_time,
                        $t->subject_id,
                        $tTeacherId,
                        $t->period_id,
                        $allTimetables
                    );

                    $unresolved[] = [
                        'timetable_id' => $t->id,
                        'day' => $t->day,
                        'time' => substr($t->start_time, 0, 5) . '-' . substr($t->end_time, 0, 5),
                        'subject_name' => $t->subject?->name ?? 'Subject',
                        'current_teacher' => $t->subject_teacher?->teacher?->full_name ?? 'Teacher',
                        'reason' => $item['reason'],
                        'suggested_teachers' => $replacementSuggestions,
                    ];

                    $suggestions[] = end($unresolved);
                }
            }

            if (!$dryRun) {
                DB::commit();
            } else {
                DB::rollBack();
            }

            $movedCount = count($moved);
            $remCount = count($unresolved);

            $msg = $remCount === 0
                ? "Auto-resolved {$movedCount} conflict(s) cleanly via smart slot swaps/moves!"
                : "Auto-resolved {$movedCount} conflict(s); {$remCount} require teacher replacement (smart suggestions ready).";

            return [
                'success' => $remCount === 0,
                'message' => $msg,
                'moved' => $moved,
                'unchanged_count' => count($unaffectedEntries),
                'conflicts_remaining' => $remCount,
                'unresolved' => $unresolved,
                'suggestions' => $suggestions,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            return [
                'success' => false,
                'message' => 'Repair failed: ' . $e->getMessage(),
                'moved' => [],
                'suggestions' => [],
            ];
        }
    }
}
