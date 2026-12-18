<?php

namespace App\Models;

use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    use HasFactory;

    public const STATUS_ENROLLED = 'enrolled';
    public const STATUS_WITHDRAWN = 'withdrawn';

    public const SCORE_DRAFT = 'draft';
    public const SCORE_SUBMITTED = 'submitted';
    public const SCORE_PUBLISHED = 'published';

    public const NOTE_ABSENT = 'absent';     // 缺考
    public const NOTE_DEFERRED = 'deferred'; // 缓考
    public const NOTE_EXEMPT = 'exempt';     // 免修

    public const ATTEMPT_NORMAL = 'normal';
    public const ATTEMPT_RETAKE = 'retake';
    public const ATTEMPT_MAKEUP = 'makeup';

    protected $fillable = [
        'course_id', 'offering_id', 'round_id', 'source', 'student_id', 'status', 'withdrawn_at', 'withdraw_reason', 'withdrawn_by',
        'score_status', 'published_at', 'published_by', 'attempt', 'attempt_type', 'score_note',
        'usual_score', 'midterm_score', 'lab_score', 'final_score', 'total_score',
    ];

    public function appeals(): HasMany
    {
        return $this->hasMany(GradeAppeal::class);
    }

    public function scoreRequests(): HasMany
    {
        return $this->hasMany(ScoreRequest::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(EnrollmentRound::class, 'round_id');
    }

    protected function casts(): array
    {
        return [
            'usual_score' => 'float',
            'midterm_score' => 'float',
            'lab_score' => 'float',
            'final_score' => 'float',
            'total_score' => 'float',
            'withdrawn_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public static function scoreNotes(): array
    {
        return [
            self::NOTE_ABSENT => '缺考',
            self::NOTE_DEFERRED => '缓考',
            self::NOTE_EXEMPT => '免修',
        ];
    }

    public static function attemptTypes(): array
    {
        return [
            self::ATTEMPT_NORMAL => '正考',
            self::ATTEMPT_RETAKE => '重修',
            self::ATTEMPT_MAKEUP => '补考',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ScoreLog::class);
    }

    /** 只看有效的选课记录 */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ENROLLED);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('score_status', self::SCORE_PUBLISHED);
    }

    public function isWithdrawn(): bool
    {
        return $this->status === self::STATUS_WITHDRAWN;
    }

    public function isPublished(): bool
    {
        return $this->score_status === self::SCORE_PUBLISHED;
    }

    public function isSubmitted(): bool
    {
        return $this->score_status === self::SCORE_SUBMITTED;
    }

    public function scoreStatusLabel(): string
    {
        return match ($this->score_status) {
            self::SCORE_SUBMITTED => '待发布',
            self::SCORE_PUBLISHED => '已发布',
            default => '未提交',
        };
    }

    public function attemptLabel(): string
    {
        $label = self::attemptTypes()[$this->attempt_type] ?? '正考';

        return $this->attempt > 1 ? $label . '（第' . $this->attempt . '次）' : $label;
    }

    /** 软退选：保留记录与已录成绩痕迹，只改状态 */
    public function withdraw(?User $by = null, ?string $reason = null): void
    {
        $this->forceFill([
            'status' => self::STATUS_WITHDRAWN,
            'withdrawn_at' => now(),
            'withdrawn_by' => $by?->id,
            'withdraw_reason' => $reason,
        ])->save();
    }

    /** 复选：把之前的退选记录恢复成有效状态 */
    public function restoreEnrollment(): void
    {
        $this->forceFill([
            'status' => self::STATUS_ENROLLED,
            'withdrawn_at' => null,
            'withdraw_reason' => null,
            'withdrawn_by' => null,
        ])->save();
    }

    /** 按开课权重重算总评并保存 */
    public function recalculate(): void
    {
        $weights = $this->offering?->weightConfig() ?? $this->course->weightConfig();

        $this->total_score = $weights->total(
            $this->usual_score, $this->midterm_score, $this->lab_score, $this->final_score
        );

        $this->save();
    }

    /**
     * 写入成绩并逐字段留痕，返回是否有改动。
     * $reason 用于“已发布成绩被改动”时必须填写的原因。
     */
    public function applyScores(array $data, ?User $by = null, ?string $reason = null): bool
    {
        $fields = ['usual_score', 'midterm_score', 'lab_score', 'final_score', 'score_note', 'attempt_type'];
        $changed = [];

        foreach ($fields as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $old = $this->getAttribute($field);

            if ((string) $old !== (string) $data[$field]) {
                $changed[$field] = [$old, $data[$field]];
                $this->setAttribute($field, $data[$field]);
            }
        }

        if ($changed === []) {
            $this->recalculate();

            return false;
        }

        $this->recalculate();

        foreach ($changed as $field => [$old, $new]) {
            ScoreLog::create([
                'enrollment_id' => $this->id,
                'user_id' => $by?->id,
                'field' => $field,
                'old_value' => $old === null ? null : (string) $old,
                'new_value' => $new === null ? null : (string) $new,
                'reason' => $reason,
            ]);
        }

        Audit::record('score.updated', $this, '修改成绩：' . $this->student?->name . ' / ' . $this->course?->name, [
            'changed' => array_keys($changed),
            'reason' => $reason,
        ], $by);

        return true;
    }

    /** 教师提交本行成绩 */
    public function submit(): void
    {
        if ($this->score_status === self::SCORE_DRAFT) {
            $this->forceFill(['score_status' => self::SCORE_SUBMITTED])->save();
        }
    }

    /** 教务发布本行成绩 */
    public function publish(?User $by = null): void
    {
        $this->forceFill([
            'score_status' => self::SCORE_PUBLISHED,
            'published_at' => now(),
            'published_by' => $by?->id,
        ])->save();
    }

    /** 已发布成绩是否还能改（学期归档或已发布即锁） */
    public function isLocked(): bool
    {
        return $this->isPublished() || (bool) $this->offering?->semester?->isArchived();
    }

    protected static function booted(): void
    {
        // 冗余字段 course_id 与 offering_id 双向同步，兼容按课程聚合的旧查询
        static::creating(function (self $enrollment) {
            if (! $enrollment->offering_id && $enrollment->course_id) {
                $course = Course::find($enrollment->course_id);
                $enrollment->offering_id = $course?->currentOffering()->id;
            }

            if ($enrollment->offering_id && ! $enrollment->course_id) {
                $enrollment->course_id = CourseOffering::find($enrollment->offering_id)?->course_id;
            }

            $enrollment->status ??= self::STATUS_ENROLLED;
            $enrollment->score_status ??= self::SCORE_DRAFT;
        });
    }
}
