<?php

namespace App\Models;

use App\Support\ScheduleParser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * 开课实例：某一学期里的一次开课。
 * 选课、成绩、权重都挂在开课实例上，同一门课换学期重开互不影响。
 */
class CourseOffering extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';
    public const STATUS_GRADING = 'grading';
    public const STATUS_GRADED = 'graded';
    public const STATUS_ARCHIVED = 'archived';

    public const STATUS_LABELS = [
        self::STATUS_DRAFT => '未开放',
        self::STATUS_PUBLISHED => '选课中',
        self::STATUS_CLOSED => '选课结束',
        self::STATUS_GRADING => '录入成绩',
        self::STATUS_GRADED => '成绩已发布',
        self::STATUS_ARCHIVED => '已归档',
    ];

    protected $fillable = [
        'course_id', 'semester_id', 'teacher_id', 'capacity', 'schedule', 'room_id', 'coefficient',
        'approval_status', 'approved_by', 'approved_at', 'reject_reason',
        'enroll_start', 'enroll_end', 'withdraw_end', 'status',
        'grades_submitted_at', 'grades_published_at',
    ];

    public const APPROVAL_DRAFT = 'draft';
    public const APPROVAL_SUBMITTED = 'submitted';
    public const APPROVAL_APPROVED = 'approved';
    public const APPROVAL_REJECTED = 'rejected';

    public const APPROVAL_LABELS = [
        self::APPROVAL_DRAFT => '草稿',
        self::APPROVAL_SUBMITTED => '待教务处审批',
        self::APPROVAL_APPROVED => '已批准',
        self::APPROVAL_REJECTED => '已驳回',
    ];

    protected function casts(): array
    {
        return [
            'enroll_start' => 'datetime',
            'enroll_end' => 'datetime',
            'withdraw_end' => 'datetime',
            'grades_submitted_at' => 'datetime',
            'grades_published_at' => 'datetime',
            'approved_at' => 'datetime',
            'coefficient' => 'float',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(ExamSchedule::class);
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class);
    }

    public function isApproved(): bool
    {
        return $this->approval_status === self::APPROVAL_APPROVED;
    }

    public function approvalLabel(): string
    {
        return self::APPROVAL_LABELS[$this->approval_status] ?? $this->approval_status;
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function weights(): HasOne
    {
        return $this->hasOne(ScoreWeight::class, 'offering_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'offering_id');
    }

    /** 只有状态正常（未退选）的选课记录 */
    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'offering_id')
            ->where('status', Enrollment::STATUS_ENROLLED);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments', 'offering_id', 'student_id')
            ->withPivot(['usual_score', 'midterm_score', 'lab_score', 'final_score', 'total_score', 'status'])
            ->withTimestamps();
    }

    /** 该次开课的权重配置，缺失时按 20/20/20/40 处理 */
    public function weightConfig(): ScoreWeight
    {
        return $this->weights ?? new ScoreWeight([
            'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
        ]);
    }

    public function remainingSeats(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->activeEnrollments()->count());
    }

    /** 选课窗口是否开放（未设置窗口视为开放） */
    public function isEnrollable(): bool
    {
        if ($this->status !== self::STATUS_PUBLISHED) {
            return false;
        }

        $now = now();

        if ($this->enroll_start && $now->lt($this->enroll_start)) {
            return false;
        }

        if ($this->enroll_end && $now->gt($this->enroll_end)) {
            return false;
        }

        return $this->remainingSeats() !== 0;
    }

    /** 为什么不能选：给前端提示 */
    public function enrollBlockReason(): ?string
    {
        if ($this->semester?->isArchived()) {
            return '学期已归档';
        }

        if ($this->status !== self::STATUS_PUBLISHED) {
            return self::STATUS_LABELS[$this->status] ?? '未开放选课';
        }

        if ($this->enroll_start && now()->lt($this->enroll_start)) {
            return '选课未开始（' . $this->enroll_start->format('m-d H:i') . ' 开放）';
        }

        if ($this->enroll_end && now()->gt($this->enroll_end)) {
            return '选课已截止';
        }

        if ($this->remainingSeats() === 0) {
            return '名额已满';
        }

        return null;
    }

    /** 退选截止：默认跟随选课截止时间 */
    public function isWithdrawable(): bool
    {
        $deadline = $this->withdraw_end ?? $this->enroll_end;

        return ! $deadline || now()->lte($deadline);
    }

    // ---------------- 成绩流程 ----------------

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED || (bool) $this->semester?->isArchived();
    }

    /** 教师能否继续录入 */
    public function canEnterGrades(): bool
    {
        return ! $this->isArchived()
            && in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_CLOSED, self::STATUS_GRADING], true);
    }

    /** 统计：录入进度 */
    public function gradeProgress(): array
    {
        $rows = $this->activeEnrollments()->get(['total_score', 'score_status']);
        $total = $rows->count();

        return [
            'total' => $total,
            'filled' => $rows->whereNotNull('total_score')->count(),
            'submitted' => $rows->where('score_status', Enrollment::SCORE_SUBMITTED)->count(),
            'published' => $rows->where('score_status', Enrollment::SCORE_PUBLISHED)->count(),
            'percent' => $total > 0 ? (int) round($rows->whereNotNull('total_score')->count() / $total * 100) : 0,
        ];
    }

    /** 整班提交：所有已录总评的行转为待发布 */
    public function submitGrades(): int
    {
        $count = $this->activeEnrollments()
            ->whereNotNull('total_score')
            ->where('score_status', Enrollment::SCORE_DRAFT)
            ->update(['score_status' => Enrollment::SCORE_SUBMITTED]);

        $this->forceFill([
            'grades_submitted_at' => now(),
            'status' => $this->isArchived() ? $this->status : self::STATUS_GRADING,
        ])->save();

        return $count;
    }

    /** 教务发布：待发布的行全部对学生可见 */
    public function publishGrades(?User $by = null): int
    {
        $count = $this->activeEnrollments()
            ->where('score_status', Enrollment::SCORE_SUBMITTED)
            ->update([
                'score_status' => Enrollment::SCORE_PUBLISHED,
                'published_at' => now(),
                'published_by' => $by?->id,
            ]);

        $this->forceFill([
            'grades_published_at' => now(),
            'status' => self::STATUS_GRADED,
        ])->save();

        return $count;
    }

    /** 撤回发布：发布状态退回待发布，用于改分 */
    public function unpublishGrades(): int
    {
        $count = $this->activeEnrollments()
            ->where('score_status', Enrollment::SCORE_PUBLISHED)
            ->update(['score_status' => Enrollment::SCORE_SUBMITTED, 'published_at' => null]);

        $this->forceFill([
            'grades_published_at' => null,
            'status' => self::STATUS_GRADING,
        ])->save();

        return $count;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    // ---------------- 排课 / 课表 ----------------

    /** @return array<int, array{day:int, start:int, end:int}> */
    public function slots(): array
    {
        return ScheduleParser::slots($this->schedule);
    }

    public function conflictsWith(?string $otherSchedule): bool
    {
        return ScheduleParser::conflicts($this->schedule, $otherSchedule);
    }

    /** 复制到新学期（带权重配置，默认不开选课窗口） */
    public function copyTo(Semester $semester): self
    {
        $copy = self::firstOrCreate(
            ['course_id' => $this->course_id, 'semester_id' => $semester->id],
            [
                'teacher_id' => $this->teacher_id,
                'capacity' => $this->capacity,
                'schedule' => $this->schedule,
                'room_id' => $this->room_id,
                'coefficient' => $this->coefficient,
                'status' => self::STATUS_DRAFT,
                'approval_status' => self::APPROVAL_DRAFT,
            ],
        );

        if ($this->weights && ! $copy->weights) {
            $copy->weights()->create([
                'course_id' => $this->course_id,
                'usual' => $this->weights->usual,
                'midterm' => $this->weights->midterm,
                'lab' => $this->weights->lab,
                'final' => $this->weights->final,
            ]);
        }

        return $copy;
    }

    protected static function booted(): void
    {
        // 删除开课时一并清理选课与权重（SQLite 下没有外键，手动兜底）
        static::deleting(function (self $offering) {
            $offering->enrollments()->delete();
            $offering->weights()->delete();
        });
    }
}
