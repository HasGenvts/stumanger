<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicWarning;
use App\Models\ApiToken;
use App\Models\ChangeRequest;
use App\Models\CourseOffering;
use App\Models\EnrollmentRound;
use App\Models\Evaluation;
use App\Models\GradeAppeal;
use App\Models\Major;
use App\Models\Message;
use App\Models\Program;
use App\Models\Room;
use App\Models\Semester;
use App\Models\StudentStatusLog;
use App\Models\Waitlist;
use Illuminate\View\View;

/** 教学运营中枢：把新模块收进一张看板，避免顶栏堆十几个入口 */
class OpsController extends Controller
{
    public function index(): View
    {
        $semester = Semester::current();

        $modules = [
            ['key' => 'org', 'title' => '组织与培养方案', 'desc' => '学校 / 院系 / 专业 / 年级培养方案与毕业学分要求', 'route' => 'admin.org.index', 'metric' => Program::count() . ' 套方案', 'group' => '学籍与培养'],
            ['key' => 'status', 'title' => '学籍异动', 'desc' => '休学、复学、退学、转专业、留级的申请与审批', 'route' => 'admin.status.index', 'metric' => StudentStatusLog::where('status', 'pending')->count() . ' 待审批', 'group' => '学籍与培养'],
            ['key' => 'rounds', 'title' => '选课轮次与抽签', 'desc' => '预选 / 正选 / 补退选、学分上限、志愿抽签、候补队列', 'route' => 'admin.rounds.index', 'metric' => EnrollmentRound::where('is_active', true)->count() . ' 个开放轮次', 'group' => '选课与排课'],
            ['key' => 'rooms', 'title' => '教室与排课冲突', 'desc' => '教室档案、三重冲突检查（教室 / 教师 / 班级）', 'route' => 'admin.rooms.index', 'metric' => Room::count() . ' 间教室', 'group' => '选课与排课'],
            ['key' => 'approvals', 'title' => '开课审批流', 'desc' => '教师提交开课申请，教务审批通过后才可开课', 'route' => 'admin.approvals.index', 'metric' => CourseOffering::where('approval_status', CourseOffering::APPROVAL_SUBMITTED)->count() . ' 待审批', 'group' => '选课与排课'],
            ['key' => 'changes', 'title' => '调课停课申请', 'desc' => '教师提交调课，审批通过后自动改排课', 'route' => 'admin.changes.index', 'metric' => ChangeRequest::where('status', 'pending')->count() . ' 待审批', 'group' => '选课与排课'],
            ['key' => 'exams', 'title' => '考试安排', 'desc' => '考试时间、考场、监考，自动查考场与监考冲突', 'route' => 'admin.exams.index', 'metric' => '冲突自动检测', 'group' => '选课与排课'],
            ['key' => 'appeals', 'title' => '成绩复核 / 缓考免修', 'desc' => '学生申请复核，教务裁定；缓考与免修单独走流程', 'route' => 'admin.appeals.index', 'metric' => GradeAppeal::where('status', 'pending')->count() . ' 待复核', 'group' => '成绩与合规'],
            ['key' => 'gpa', 'title' => '绩点规则版本', 'desc' => '按年级挂不同换算表，历史成绩按当年规则计算', 'route' => 'admin.gpa.index', 'metric' => '版本化管理', 'group' => '成绩与合规'],
            ['key' => 'transcript', 'title' => '成绩单验真', 'desc' => '成绩单带验真码，第三方扫码/输码即可核验', 'route' => 'admin.scores.index', 'metric' => '公开验真页', 'group' => '成绩与合规'],
            ['key' => 'evaluations', 'title' => '学生评教', 'desc' => '评教窗口、四维打分、匿名聚合结果', 'route' => 'admin.evaluations.index', 'metric' => Evaluation::count() . ' 份评教', 'group' => '教学质量'],
            ['key' => 'warnings', 'title' => '学业预警', 'desc' => '挂科学分 / GPA / 毕业学分缺口三类扫描', 'route' => 'admin.warnings.index', 'metric' => AcademicWarning::whereNull('resolved_at')->count() . ' 条未解除', 'group' => '教学质量'],
            ['key' => 'workload', 'title' => '工作量核算', 'desc' => '周学时 × 16 周 × 系数 × 合班系数', 'route' => 'admin.workload.index', 'metric' => '按学期核算', 'group' => '教学质量'],
            ['key' => 'messages', 'title' => '消息中心', 'desc' => '站内信必发，邮件短信按订阅落记录，支持群发', 'route' => 'admin.messages.index', 'metric' => Message::count() . ' 条消息', 'group' => '平台'],
            ['key' => 'tokens', 'title' => 'API Token', 'desc' => '给小程序 / 自助终端签发只读 Token，明文只显示一次', 'route' => 'admin.tokens.index', 'metric' => ApiToken::count() . ' 个有效 Token', 'group' => '平台'],
            ['key' => 'waitlists', 'title' => '候补队列', 'desc' => '满员自动进候补，退选后一键递补', 'route' => 'admin.rounds.index', 'metric' => Waitlist::where('status', Waitlist::STATUS_WAITING)->count() . ' 人候补', 'group' => '选课与排课'],
        ];

        return view('admin.ops.index', [
            'semester' => $semester,
            'modules' => collect($modules)->groupBy('group'),
            'stats' => [
                'majors' => Major::count(),
                'programs' => Program::count(),
                'pending' => StudentStatusLog::where('status', 'pending')->count()
                    + ChangeRequest::where('status', 'pending')->count()
                    + GradeAppeal::where('status', 'pending')->count(),
                'warnings' => AcademicWarning::whereNull('resolved_at')->count(),
            ],
        ]);
    }
}
