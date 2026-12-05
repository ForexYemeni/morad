<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use App\Services\RecordExportService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * تصدير السجلات الرسمية — محمي بالصلاحيات.
 */
class RecordExportController extends Controller
{
    public function __construct(private RecordExportService $exporter)
    {
    }

    /**
     * سجل طالب — PDF (للإدارة).
     */
    public function studentPdf(User $student): BinaryFileResponse
    {
        $this->authorizeStudentAccess();

        $path = $this->exporter->studentRecordPdf($student);

        return response()->download($path, "student-record-{$student->id}.pdf", [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * سجل طالب — CSV (للإدارة).
     */
    public function studentCsv(User $student): BinaryFileResponse
    {
        $this->authorizeStudentAccess();

        $path = $this->exporter->studentRecordCsv($student);

        return response()->download($path, "student-record-{$student->id}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * درجات دورة — CSV (للمدرب مالك الدورة أو الإدارة).
     */
    public function courseGrades(Course $course): BinaryFileResponse
    {
        $user = auth()->user();
        $allowed = $user->isAdmin() || $course->instructor_id === $user->id;
        abort_unless($allowed, 403, 'غير مصرح.');

        $path = $this->exporter->courseGradesCsv($course);

        return response()->download($path, "course-{$course->id}-grades.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function authorizeStudentAccess(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || $user->isInstructor()), 403, 'غير مصرح.');
    }
}
