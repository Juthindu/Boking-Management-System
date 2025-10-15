<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\Result;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Submission;
use Illuminate\Http\Request;
use App\Models\CourseSchedule;
use Illuminate\Support\Facades\DB;

class ExcelExportController extends Controller
{
    public function getStudentsAssignments($id)
    {

        $submissions = Submission::join('students', 'submissions.student_id', '=', 'students.id')
            ->join('assignments', 'submissions.assignment_id', 'assignments.id')
            ->join('batches', 'students.batch_id', '=', 'batches.id')
            ->select(
                'students.register_number as register_number',
                'batches.name as batch_name',
                'assignments.title as assignment_name',
                'assignments.end_time as assignment_deadline',
                'submissions.submit_time as submit_time',
                'submissions.mark as marks'
            )->where('assignments.id', $id)
            ->get();
        return view('lecturer-assignment-report', compact('submissions'));
    }

    public function getStudentForResult($schedule_id, $module_id, $subject_id)
    {

        $courseData = CourseSchedule::join('courses', 'courses.id', '=', 'course_schedules.course_id')
            ->where('course_schedules.id', $schedule_id)
            ->select(
                'courses.code as course_code',
                'courses.name as course_name'
            )
            ->first();

        $subjectData = Subject::where('id', $subject_id)
            ->select(
                'subjects.code as subject_code',
                'subjects.name as subject_name'
            )
            ->first();

        $students = Student::join('student_courses', 'student_courses.student_id', '=', 'students.id')
            ->join('course_schedules', 'student_courses.course_schedule_id', '=', 'course_schedules.id')
            ->join('courses', 'course_schedules.course_id', '=', 'courses.id')
            ->join('course_modules', 'course_modules.course_id', '=', 'courses.id')
            ->join('modules', 'course_modules.module_id', '=', 'modules.id')
            ->join('module_subjects', 'module_subjects.module_id', '=', 'modules.id')
            ->join('subjects', 'module_subjects.subject_id', '=', 'subjects.id')
            ->join('batches', 'students.batch_id', '=', 'batches.id')
            ->join('exams', function ($join) use ($module_id) {
                $join->on('exams.course_schedule_id', '=', 'course_schedules.id')
                    ->where('exams.module_id', '=', $module_id);
            })
            ->leftJoin('results', function ($join) use ($subject_id) {
                $join->on('results.student_id', '=', 'students.id')
                    ->on('results.course_schedule_id', '=', 'course_schedules.id')
                    ->where('results.subject_id', '=', $subject_id);
            })
            ->where('course_schedules.id', $schedule_id)
            ->where('modules.id', $module_id)
            ->where('subjects.id', $subject_id)
            ->select(
                'students.id',
                'subjects.code',
                'students.register_number',
                'exams.name as exam_name',
                'exams.id as exam_id',
                'modules.id as module_id',
                'batches.name as batch_name',
                'results.first_attempt as marks',
                DB::raw("'{$subject_id}' as subject_id"),
                'student_courses.course_schedule_id as schedule_id'
            )
            ->distinct()
            ->get();

        $examData = [
            'course_code' => $courseData->course_code ?? null,
            'course_name' => $courseData->course_name ?? null,
            'subject_code' => $subjectData->subject_code ?? null,
            'subject_name' => $subjectData->subject_name ?? null,
        ];

        return view('student-subject-mark-report', compact('students', 'examData'));
    }

    public function getResult($course_id, $module_id, $exam_id,)
    {
        $courseSchedule = CourseSchedule::join('courses', 'course_schedules.course_id', '=', 'courses.id')
            ->join('batches', 'course_schedules.batch_id', '=', 'batches.id')
            ->where('course_schedules.id', $course_id)
            ->select(
                'courses.name as course_name',
                'courses.code as course_code',
                'batches.name as batch_name'
            )
            ->first();

        $module = Module::where('id', $module_id)
            ->select('name as module_name')
            ->first();

        $subjects = Result::where('exam_id', $exam_id)
            ->join('subjects', 'results.subject_id', '=', 'subjects.id')
            ->select('subjects.id', 'subjects.name', 'subjects.code')
            ->distinct()
            ->get();

        $results = Result::where('exam_id', $exam_id)
            ->join('subjects', 'results.subject_id', '=', 'subjects.id')
            ->join('students', 'results.student_id', '=', 'students.id')
            ->select(
                'students.register_number',
                'subjects.id as subject_id',
                'subjects.code as subject_code',
                'results.first_attempt as marks'
            )
            ->get()
            ->groupBy('register_number');

        $formattedResults = [];

        foreach ($results as $registerNumber => $marks) {
            $studentMarks = [];
            foreach ($subjects as $subject) {
                $studentMarks[$subject->code] = ['mark' => null, 'grade' => null];
            }

            foreach ($marks as $mark) {
                $subjectCode = $mark->subject_code;
                $grade = $this->getGrade($mark->marks);
                $studentMarks[$subjectCode] = [
                    'mark' => $mark->marks,
                    'grade' => $grade
                ];
            }

            $formattedResults[] = [
                'register_number' => $registerNumber,
                'marks' => $studentMarks
            ];
        }

        $subjectList = $subjects->map(function ($subject) {
            return ['subject' => $subject->code];
        });

        $response = [
            'subjects' => $subjectList,
            'students' => $formattedResults
        ];

        return view('module-exam-report', compact('courseSchedule', 'module', 'response'));
    }


    private function getGrade($mark)
    {
        if ($mark === null) return null;
        if ($mark >= 90) return 'A+';
        else if ($mark >= 85) return 'A';
        else if ($mark >= 80) return 'A-';
        else if ($mark >= 75) return 'B+';
        else if ($mark >= 70) return 'B';
        else if ($mark >= 65) return 'B-';
        else if ($mark >= 60) return 'C+';
        else if ($mark >= 55) return 'C';
        else if ($mark >= 50) return 'C-';
        else if ($mark >= 45) return 'D+';
        else return 'ESA';
    }
}
