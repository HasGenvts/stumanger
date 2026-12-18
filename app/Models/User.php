<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    /** 连续失败几次锁定 */
    public const MAX_FAILED_ATTEMPTS = 5;

    /** 锁定时长（分钟） */
    public const LOCK_MINUTES = 15;

    protected $fillable = [
        'username', 'name', 'email', 'role_id', 'student_no', 'class_name',
        'school_id', 'department_id', 'major_id', 'program_id', 'grade_year', 'enrollment_status',
        'is_active', 'must_change_password', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'locked_until' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    public function coursesTaught(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    /** 我开的课（按学期开课实例） */
    public function offeringsTaught(): HasMany
    {
        return $this->hasMany(CourseOffering::class, 'teacher_id');
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === Role::ADMIN;
    }

    public function isTeacher(): bool
    {
        return $this->role?->slug === Role::TEACHER;
    }

    public function isStudent(): bool
    {
        return $this->role?->slug === Role::STUDENT;
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active && ! $this->trashed();
    }

    // ---------------- 组织 / 学籍 ----------------

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_GRADUATED = 'graduated';

    public const STATUS_LABELS = [
        self::STATUS_ACTIVE => '在读',
        self::STATUS_SUSPENDED => '休学',
        self::STATUS_WITHDRAWN => '退学',
        self::STATUS_GRADUATED => '已毕业',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(StudentStatusLog::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(AcademicWarning::class);
    }

    public function enrollmentStatusLabel(): string
    {
        return self::STATUS_LABELS[$this->enrollment_status] ?? ($this->enrollment_status ?: '在读');
    }

    /** 休学 / 退学状态下不能再选课、查成绩以外的操作 */
    public function canStudy(): bool
    {
        return ($this->enrollment_status ?? self::STATUS_ACTIVE) === self::STATUS_ACTIVE;
    }

    public function unreadMessageCount(): int
    {
        return $this->messages()->whereNull('read_at')->count();
    }

    /** 成绩单验真码：一人一码，长期有效，重新签发会覆盖 */
    public function transcriptCode(): string
    {
        if ($this->transcript_code) {
            return $this->transcript_code;
        }

        $code = strtoupper(\Illuminate\Support\Str::random(6)) . '-' . $this->id;
        $this->forceFill(['transcript_code' => $code])->save();

        return $code;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** 登录后按角色进入的首页 */
    public function homeRoute(): string
    {
        return match ($this->role?->slug) {
            Role::ADMIN => route('admin.dashboard'),
            Role::TEACHER => route('teacher.dashboard'),
            default => route('student.dashboard'),
        };
    }

    // ---------------- 权限 ----------------

    /** 当前角色的权限点：库里配了就用库里的，没配就用内置默认值 */
    public function permissions(): array
    {
        $slug = $this->role?->slug;

        if ($slug === Role::ADMIN) {
            return array_keys(Permissions::ALL);
        }

        $fromDb = $this->role?->permissionKeys();

        return $fromDb ?: Permissions::defaults()[$slug] ?? [];
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    // ---------------- 登录安全 ----------------

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function lockRemainingMinutes(): int
    {
        return $this->isLocked() ? (int) ceil(now()->diffInMinutes($this->locked_until, false)) : 0;
    }

    /** 登录失败：累计到阈值就锁一段时间 */
    public function registerFailedLogin(): void
    {
        $attempts = (int) $this->failed_attempts + 1;

        $this->forceFill([
            'failed_attempts' => $attempts,
            'locked_until' => $attempts >= self::MAX_FAILED_ATTEMPTS ? now()->addMinutes(self::LOCK_MINUTES) : $this->locked_until,
        ])->save();

        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            \App\Support\Audit::record('login.locked', $this, '连续登录失败，账号锁定 ' . self::LOCK_MINUTES . ' 分钟', [
                'attempts' => $attempts,
            ]);
        }
    }

    public function resetLoginSecurity(): void
    {
        $this->forceFill([
            'failed_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();
    }
}
