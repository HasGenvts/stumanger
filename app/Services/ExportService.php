<?php

namespace App\Services;

use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Semester;
use App\Models\User;
use App\Support\GradePoint;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Excel 导出（PhpSpreadsheet）。返回临时文件路径，控制器直接下载后删除。
 */
class ExportService
{
    /** 单门开课的成绩册 */
    public function scores(CourseOffering $offering): string
    {
        $rows = [['学号', '姓名', '班级', '平时', '期中', '实验', '期末', '总评', '绩点', '等级', '状态', '修读', '标记']];

        $enrollments = $offering->activeEnrollments()
            ->with('student')
            ->get()
            ->sortBy(fn (Enrollment $e) => $e->student?->student_no)
            ->values();

        foreach ($enrollments as $enrollment) {
            $rows[] = [
                $enrollment->student?->student_no,
                $enrollment->student?->name,
                $enrollment->student?->class_name,
                $enrollment->usual_score,
                $enrollment->midterm_score,
                $enrollment->lab_score,
                $enrollment->final_score,
                $enrollment->total_score,
                GradePoint::point($enrollment->total_score),
                GradePoint::label($enrollment->total_score),
                $enrollment->scoreStatusLabel(),
                $enrollment->attemptLabel(),
                $enrollment->score_note ? (Enrollment::scoreNotes()[$enrollment->score_note] ?? '') : '',
            ];
        }

        return $this->write($rows, '成绩册', $offering->course->name . '-成绩册-' . $offering->semester->name);
    }

    /** 考试名单（不含成绩） */
    public function roster(CourseOffering $offering): string
    {
        $rows = [['序号', '学号', '姓名', '班级', '选课状态', '修读类型']];

        $enrollments = $offering->enrollments()->with('student')->orderBy('student_id')->get();
        $i = 0;

        foreach ($enrollments as $enrollment) {
            $rows[] = [
                ++$i,
                $enrollment->student?->student_no,
                $enrollment->student?->name,
                $enrollment->student?->class_name,
                $enrollment->isWithdrawn() ? '已退选' : '正常',
                $enrollment->attemptLabel(),
            ];
        }

        return $this->write($rows, '名单', $offering->course->name . '-名单-' . $offering->semester->name);
    }

    /** 学生成绩单（一个学期，或全部学期） */
    public function transcriptRows(User $student, ?Semester $semester = null): array
    {
        $rows = [['学期', '课程', '学分', '平时', '期中', '实验', '期末', '总评', '绩点', '等级']];

        $enrollments = $student->enrollments()
            ->where('score_status', Enrollment::SCORE_PUBLISHED)
            ->with(['course', 'offering.semester'])
            ->when($semester, fn ($q) => $q->whereHas('offering', fn ($o) => $o->where('semester_id', $semester->id)))
            ->get()
            ->sortBy(fn (Enrollment $e) => [$e->offering?->semester_id, $e->course?->name]);

        foreach ($enrollments as $enrollment) {
            $rows[] = [
                $enrollment->offering?->semester?->name,
                $enrollment->course?->name,
                $enrollment->course?->credit,
                $enrollment->usual_score,
                $enrollment->midterm_score,
                $enrollment->lab_score,
                $enrollment->final_score,
                $enrollment->total_score,
                GradePoint::point($enrollment->total_score),
                GradePoint::label($enrollment->total_score),
            ];
        }

        return $rows;
    }

    public function write(array $rows, string $sheetTitle, string $fileBase): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 30));
        $sheet->fromArray($rows, null, 'A1', true);

        $highestColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $highestColumn . '1')->getFont()->setBold(true);
        $sheet->getStyle('A1:' . $highestColumn . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (range('A', $highestColumn) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $sheet->freezePane('A2');

        $path = tempnam(sys_get_temp_dir(), 'xlsx_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    public function downloadName(string $fileBase, string $extension): string
    {
        return preg_replace('/[\\\\\\/]+/u', '-', $fileBase) . '.' . $extension;
    }
}
