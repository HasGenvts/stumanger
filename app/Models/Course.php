<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['code', 'name', 'credit', 'category', 'teacher_id', 'description'];

    public const CATEGORIES = ['必修', '选修', '通识', '实践'];

    protected function casts(): array
    {
        return [
            'credit' => 'float',
        ];
    }

    public function prerequisites(): HasMany
    {
        return $this->hasMany(CoursePrerequisite::class);
    }

    /** 这门课要求的先修课程（课程名 => 最低分） */
    public function prerequisiteMap(): array
    {
        return $this->prerequisites()->with('prerequisite')->get()
            ->mapWithKeys(fn (CoursePrerequisite $p) => [$p->prerequisite_id => [
                'name' => $p->prerequisite?->name,
                'min_score' => $p->min_score,
            ]])->all();
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** 历次开课实例（每学期一条） */
    public function offerings(): HasMany
    {
        return $this->hasMany(CourseOffering::class);
    }

    /** 当前学期的开课实例；不存在时按课程上的教师信息补一条 */
    public function currentOffering(): CourseOffering
    {
        $semester = Semester::current();

        return $this->offerings()->firstOrCreate(
            ['semester_id' => $semester->id],
            ['teacher_id' => $this->teacher_id, 'status' => CourseOffering::STATUS_PUBLISHED],
        );
    }

    // 下面三个为兼容旧代码保留：数据行上仍同步冗余 course_id，
    // 因此按课程聚合仍然成立；需要学期维度时走 currentOffering()。
    public function weights(): HasOne
    {
        return $this->hasOne(ScoreWeight::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** 未退选的选课记录（统计人数、容量判断都用它） */
    public function activeEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)->where('status', Enrollment::STATUS_ENROLLED);
    }

    public function students()
    {
        return $this->belongsToMany(User::class, 'enrollments', 'course_id', 'student_id')
            ->withPivot(['usual_score', 'midterm_score', 'lab_score', 'final_score', 'total_score', 'status'])
            ->withTimestamps();
    }

    /** 该课程的权重配置，缺失时按 20/20/20/40 处理 */
    public function weightConfig(): ScoreWeight
    {
        return $this->weights ?? new ScoreWeight([
            'usual' => 0.2, 'midterm' => 0.2, 'lab' => 0.2, 'final' => 0.4,
        ]);
    }

    protected static function booted(): void
    {
        // 课程上的教师变了，同步到开课实例（否则教师权限判断会对不上）
        static::updated(function (self $course) {
            if ($course->wasChanged('teacher_id')) {
                $course->offerings()->update(['teacher_id' => $course->teacher_id]);
            }
        });
    }
}
