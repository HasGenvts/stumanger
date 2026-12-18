# 学生成绩管理系统（Laravel 重构版）

[![CI](https://github.com/HasGenvts/stumanger/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/HasGenvts/stumanger/actions/workflows/ci.yml) [![PHP](https://img.shields.io/badge/PHP-8.4-777bb4)](https://www.php.net/) [![Laravel](https://img.shields.io/badge/Laravel-13-ff2d20)](https://laravel.com/)

原项目是一个 PHP 5 时代的原生项目（`master` 分支），页面与业务逻辑混写、SQL 手工拼接、密码用 `md5(明文+盐)` 存储、没有 CSRF 与权限校验。本分支在**不改变业务语义**的前提下，用现代框架重写，并补齐测试。

## 技术栈

| 项目 | 选型 |
| --- | --- |
| 框架 | Laravel 13.46（PHP >= 8.3） |
| 数据库 | SQLite（默认，开箱即用）；改 `.env` 可切换 MySQL/PostgreSQL |
| 视图 | Blade + 手写玻璃拟态 CSS（无前端构建依赖） |
| 测试 | PHPUnit 12（内存 SQLite） |

## 功能

**三种角色，各自独立的入口与权限边界**

- 管理员：课程增删改查、课程成绩权重配置、全量成绩录入、教务概览
- 教师：只能看到并录入**自己所授课程**的成绩，越权访问返回 403
- 学生：查看本人成绩（含掌握度条）、选课 / 退课、平均总评统计

**成绩总评自动计算**

每门课可配置「平时 / 期中 / 实验 / 期末」四项权重，四项之和必须等于 1（校验不通过拒绝保存）。总评 = 加权和并用 `round(..., 2)` 保留两位；四项中任意一项为空则总评留空。修改权重后，该课程全部选课记录的总评会自动重算。

## 安装

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

浏览器打开 `http://127.0.0.1:8000`。

演示账号（密码统一为 `admin`，仅用于本地体验，生产环境请立即修改）：

| 角色 | 账号 |
| --- | --- |
| 教务管理员 | `admin` |
| 教师 | `tea1` / `tea2` / `tea3` / `tea4` / `tea10` |
| 学生 | `stu1` / `stu2` / `stu3` |

## 测试

```bash
php artisan test
```

覆盖认证与会话、三角色越权、课程 CRUD 与级联删除、权重校验、总评计算、选课幂等与退课、学生数据隔离等场景，共 66 个用例。

```
tests/Unit/ScoreWeightTest.php          成绩加权与边界（纯单元测试）
tests/Feature/AuthTest.php              登录、注册、登出、密码存储
tests/Feature/AuthorizationTest.php     三角色越权拦截
tests/Feature/CourseManagementTest.php  课程增删改与默认权重
tests/Feature/ScoreManagementTest.php   成绩录入、权重重算、范围校验
tests/Feature/StudentEnrollmentTest.php 选课、退课、数据隔离
```

## 安全加固对照

| 原实现的问题 | 现在的做法 |
| --- | --- |
| `md5(密码 + 明文盐)`，盐与密码同表存储 | Laravel Hash（bcrypt）单向哈希，盐由算法内置管理 |
| SQL 字符串拼接 + `_addslashes` 手工转义 | Eloquent / Query Builder 参数绑定 |
| 表单无 CSRF 校验 | 全站 CSRF Token 中间件（测试已验证不带 token 返回 419） |
| 只要登录就能访问所有页面 | `role` 中间件按路由分组拦截 + FormRequest 二次鉴权 + 控制器资源归属校验 |
| 页面直接 `include`，XSS 靠手写转义 | Blade 默认 `{{ }}` 转义输出 |
| 注册接口可伪造身份 | 自助注册强制落为学生角色，教师/管理员只能由管理员后台创建 |
| 成绩可任意填 | 0–100 范围校验、数值类型校验、权重和必须为 1 |

## 目录结构

```
app/Http/Controllers/        控制器（Admin / Teacher / Student 三个命名空间）
app/Http/Middleware/         EnsureRole 角色网关
app/Http/Requests/           CourseRequest / ScoreRequest / WeightRequest
app/Models/                  User / Role / Course / ScoreWeight / Enrollment
database/migrations/         5 张业务表 + 框架表
database/seeders/            演示数据（9 用户 / 7 课程 / 8 条选课）
resources/views/             Blade 模板（layouts / auth / dashboards / admin / teacher / student）
public/css/glass.css         玻璃拟态样式
tests/                       单元测试与功能测试
```

## 从 master 分支迁移

`master` 分支保留原始代码，仅作对照。数据库变更：

- `users` 表合并了原来的 `admin` / `teacher` / `student` 三张表，用 `role_id` 区分角色
- 新增 `score_weights` 表存放每门课的权重配置
- 原来手工填写的 `scoresum`（总评）改由系统计算，不再接受人工写入
## 2026-12-19 · 一期：把系统拉回“学期”主线

原来课程是永久存在的，选课记录直接挂在课程上，退选等于删数据，所以成绩、学期、绩点都没法正确表达。这一期先把数据骨架和三条高危问题修掉。

**数据模型**

- 新增 `semesters`（学期：起止日期 + 当前学期标记）
- 新增 `course_offerings`（开课实例）：一门课每学期开一次，教师、容量、上课时间、选课窗口、状态都挂在开课实例上
- `courses` 增加 `code`（课程代码）与 `credit`（学分）
- `enrollments` 增加 `offering_id`、`status`、`withdrawn_at`；唯一约束从 `(course_id, student_id)` 改为 `(offering_id, student_id)`
- `score_weights` 增加 `offering_id`，权重按每次开课独立配置
- `users.student_no` 改为唯一
- 迁移自带回填：历史 7 门课自动挂到「2026-2027 秋季学期」的一份开课实例上，旧选课与权重全部平移到对应实例，`course_id` 作为冗余字段继续同步，旧查询不受影响

**流程约束**

- 退选改为软退选：记录保留、只置 `withdrawn`，已录入成绩的课程禁止自助退选，退选有截止时间
- 选课受开课状态、选课窗口、容量限制，名额满了按钮直接置灰
- 登录加节流（同一 IP 每分钟 5 次），注册加节流并强制学号唯一
- 新增个人中心：任何角色都能自己改密码（校验当前密码、禁止与原密码相同）

**页面**

- 课程管理：表头显示当前学期，新增“学分”列，人数只统计未退选
- 新增/编辑课程：增加课程代码、学分字段，创建时自动在本学期开课并带上默认权重
- 选课中心：按学期展示，卡片显示学分、余量，按钮状态跟随选课窗口/容量
- 教师工作台：按学期展示自己的开课实例，显示学分与本次开课的权重
- 右上角用户区改为“个人中心”入口

**测试**

- 71 个既有用例保留（3 个断言随行为变化更新：软退选、筛选条件保留、注册学号必填）
- 新增 `SemesterFlowTest` 11 个用例：开课实例自动创建、选课绑定、软退选、复选、容量、退选截止、开课状态、登录节流、学号唯一、改密码
- 合计 84 passed / 239 assertions

## 2026-12-19 · 二期 / 三期 / 四期：成绩流程、教务运营与工程化

把「教师录分 → 教务发布 → 学生可见」这条主链路做完整，再补齐教务日常运营（学期、开课、账号、公告、审计、报表）与工程化（Vite、Docker、CI、备份）。

**成绩主流程（二期）**

- 两步发布：教师整班录入 → `提交整班`（`score_status=submitted`）→ 教务 `发布`（`published` + 发布时间/发布人）→ 学生才可见；已发布的成绩对教师锁定，需教务 `撤回发布` 才能改
- 教师成绩页改成**整班一张表单**（`rows[id][field]`），一次保存全班，另加「批量粘贴导入」（从 Excel 直接粘 `学号 平时 期中 实验 期末`）
- 每次改分写 `score_logs`（字段级 旧值 → 新值、操作人、原因），同时进审计日志
- 学生成绩单按学期分页签：学分绩点 GPA、已获学分、及格学分、平均总评，逐门给绩点与等级；`pending` 成绩只提示数量
- 重修 / 补考：`attempt` + `attempt_type(normal|retake|makeup)`；缺考 / 缓考 / 免修：`score_note`，免修不计入 GPA
- 选课冲突检测：排课字符串解析成「周几 × 第几节」，时间重叠直接拒绝并提示冲突课程
- 教务代退：可替学生退选并填写原因，退选记录保留

**教务运营（三期）**

- 学期管理：建学期、设当前、归档 / 重开；归档后该学期成绩与开课全部只读
- 开课管理：每学期为课程建开课实例，配教师、容量、上课时间地点、选课 / 退选窗口、状态；支持「复制上学期开课」一键铺到新学期
- 看板：本学期开课数、选课人数、平均总评、通过率、分数段柱状图、待发布成绩、最近操作
- 统计报表：分数段分布、课程表现（均分 / 通过率 / 最高最低 / 课程 GPA）、教师工作量（门数 / 人次 / 周学时）
- 账号管理：关闭学生自助注册，改为教务建号 + 批量导入（CSV/粘贴，默认密码 `Stu@2026`，首登强制改密）；账号可停用；连续 5 次密码错误锁定 15 分钟
- 公告：按角色可见、置顶、已读标记，导航显示未读角标
- 课表：按排课自动生成周课表，可导出 `.ics`（Asia/Shanghai，16 周循环）到手机日历
- 导出：成绩册 / 名单为 `.xlsx`（PhpSpreadsheet），成绩单为 PDF（无头 Chromium 打印，解决 CJK 字体问题）
- 审计日志：登录、改分、退选、发布、建号、权限调整等写操作全留痕，可按动作 / 人 / 时间筛选
- 回收站：课程、账号软删除后可恢复或彻底删除
- 角色权限：13 个权限点 + 角色矩阵，管理员固定全权限，教师 / 学生默认按内置策略授权

**前端与工程化（四期）**

- 接入 Vite 8 + Tailwind 4：`resources/css/app.css` 只加载 theme/utilities 两层、不加载 preflight，保留既有玻璃拟态样式，同时可用原子类；`npm run build` 产物由 Blade 条件加载
- 列表统一分页 + 搜索（课程、账号、成绩、审计、公告）
- 抽出 Action 层（`EnrollStudent` / `WithdrawEnrollment` / `ManageOfferingGrades` / `CopySemesterOfferings` / `ImportUsers`）与 Service 层（导出、PDF、课表、统计），控制器只做参数与响应
- 安全：安全响应头（CSP、X-Frame-Options、Referrer-Policy、空闲 120 分钟超时）、权限中间件、首登改密中间件、注册入口下线、密码策略 `min(8)+字母+数字`
- 缓存：未读公告角标 30 秒内按用户复用（统计类聚合涉及模型集合，未做序列化缓存，避免反序列化丢类）
- 健康检查：`GET /health` 返回 JSON（数据库连通性 + 版本）
- 部署：`Dockerfile`（多阶段，Node 构建前端 → PHP 8.4 CLI 运行）+ `docker-compose.yml`（SQLite 卷 + healthcheck）、`scripts/backup-db.sh`（SQLite 热备份 + 保留 N 份）、`.github/workflows/ci.yml`（PHP 8.4 + SQLite + 前端构建 + 全量测试）

**测试**

- 新增 `GradeWorkflowTest` 15 个用例：整班保存、提交→发布、未提交不能发布、已发布不可改、改分留痕、选课冲突、GPA、归档滚动、回收站恢复、批量导入、首登改密、教师越权发布 403、健康检查、Excel 导出、ics 导出
- 注册相关用例改写为「注册已下线 + 教务建号校验」，登录用例改为账号锁定 / 停用拦截
- 合计 **97 passed / 272 assertions**（`php artisan test`）

## 2026-12-19 · 五期：25 项教学运营能力全量落地

按“真实大学教务流程”补齐的 25 项，全部带迁移、服务层、后台页面、学生/教师入口与测试。整体思路：**规则收口到 Service，控制器只做参数与响应**。

**A. 选课体系（1-5）**

- 选课轮次：预选 / 正选 / 补退选三阶段，`enrollment_rounds` 配时间窗与学分上限，学生页面顶部实时显示「当前轮次 + 已选学分 / 上限」
- 学分上限：`EnrollmentService::creditCap` 按轮次取（默认 25），超限直接拒绝并提示已选/上限
- 志愿抽签：`runLottery` 高年级优先（入学年份小的先）、同年级按进入候补先后，用固定种子保证可复现；落选留在候补
- 候补队列：满员自动进 `waitlists`，退选后 `promoteNext` 自动递补并给递补学生发站内信；后台可手动递补 / 取消
- 先修课：`course_prerequisites`（支持最低分），未修或分数不够在课程卡片上直接标红说明

**B. 学籍与培养（6-9）**

- 组织维度：学校 / 院系 / 专业三级树，用户挂 `school_id/department_id/major_id/grade_year`
- 学籍异动：休学 / 复学 / 退学 / 转专业 / 留级，学生提交 → 教务审批 → 学籍状态自动同步 + 站内信
- 培养方案：按「专业 × 年级 × 版本」建方案，四类课程（必修/选修/通识/实践）分别设最低学分
- 毕业审核：`GraduationService::progress` 按类别汇总已获学分，输出缺口清单与 GPA；成绩单验真页直接展示分类进度条

**C. 教学运行（10-14）**

- 开课审批：`approval_status = draft/submitted/approved/rejected`，驳回必须写理由并推送给教师
- 教室与排课冲突：教室档案 + `SchedulingService::conflicts` 三重检查（教室 / 教师 / 班级共同学生），只提示不自动排
- 调课停课：教师申请 → 教务审批 → 通过后自动改 `schedule` 或把课程置为停开，学生课表随之更新
- 考试安排：日期 + 时段 + 考场 + 监考，`examConflicts` 自动检出「同考场同时段」「同监考同时段」
- 工作量核算：周学时 × 16 周 × 课程系数，班级超 60 人按每 20 人 +0.1 上浮（上限 +0.5）；教师端可看自己的明细

**D. 成绩合规（15-19）**

- 成绩复核：学生申请 → 教务裁定（更正 / 维持 + 说明），结果推站内信
- 缓考 / 免修：单独流程，缓考通过成绩单标 `deferred`，免修通过按合格记入且不计 GPA
- 绩点规则版本化：`gpa_rules` 按年级挂换算表，历史成绩按入学当年规则算，新增版本自动把旧版本置为历史
- 成绩单验真：公开页 `/verify?code=XXXX`，验真码绑定学生、3 年有效、记录核验次数，无需登录
- 评教：窗口期 + 四维打分（讲授清晰 / 课堂互动 / 评分公平 / 作业量合理）+ 匿名文字建议；可设「不评教不能查成绩」；教务只看聚合

**E. 技术现代化（20-25）**

- 抢课并发：选课逻辑全部进事务，事务内二次校验 + 候补兜底，重复提交不会产生两条有效选课
- 异步队列：`jobs` 表已就绪，导出 / 通知可切队列（`Notifier` 单点改造）
- REST API：`/api/v1/{me,semester,courses,scores,timetable,graduation,students/{no}/scores}`，`X-Api-Token` 鉴权，abilities 控制读范围，Token 只存 SHA-256、明文只显示一次
- 多租户：`school_id` 已入库并在组织页维护，业务层可按学校过滤（当前单校演示）
- 可观测：审计日志升级为**哈希链**（每条带 `prev_hash` + `hash`，事后删改会断链）；`/health` 保留
- 消息中心：站内信必发，邮件 / 短信按用户订阅落 `channel` 记录；后台可按全体 / 角色 / 指定用户群发

**测试**

- 新增 `AcademicOpsTest` 15 个用例：学分上限、先修课、候补递补、抽签优先级、毕业学分缺口、复核通知、评教窗口、预警扫描、开课审批、考场冲突、成绩单验真、API Token 鉴权与越权、审计哈希链、学籍异动生效、15 个新页面渲染
- 合计 **112 passed / 329 assertions**（`php artisan test`）

**排版修正（2026-12-19 补丁）**

- 表单：`.toolbar` 内输入框由 `width:100%` 改为 `flex:1 1 170px`，窄卡片里的「名称 / 编码 / 保存」恢复同一行；多字段统一用 `.field-grid` + 标签
- 竖排文字：新增块级 `.panel` 组件，替换被 flex 压扁的 `banner`（评教结果、培养方案、评教窗口、消息记录、Token 列表）
- 徽章与按钮：`chip / badge / btn` 统一 `white-space:nowrap`，`已关闭`、`待审批` 不再断行
- 表格：单元格默认 nowrap，长文本列加 `.wrap`；操作按钮 `.table .toolbar` 不换行
- 窄栏：学生复核 / 学籍记录、教师调课申请、消息发送记录、Token 列表改为 `.row-list` 清单卡，去掉横向滚动条
- 子导航：15 个页签改 `auto-fit` 网格三行对齐；`.hero .stat` 统一加玻璃底
- 学生评教：四维打分从下拉改为 1–5 分段按钮（`.seg`）
- 修 bug：培养方案学分回填误读 `ruleMap()[$cat]['min_credits']`（实际是数字），导致输入框全 0、提交会把学分清零

**CI 恢复（2026-12-19 补丁 2）**

- `.github/workflows/ci.yml` 重新回到仓库：push / PR 到 `master` 自动跑 PHP 8.4 + `composer install` + `php artisan test`
- 之前因 gh CLI token 只有 `repo/read:org/gist`、缺 `workflow` scope 被 GitHub 拒收，已通过 `gh auth refresh -s workflow` 补授权后恢复

**CI 徽章（2026-12-19 补丁 3）**

- 标题下加三个徽章：`CI`（GitHub Actions 实时状态，指向 ci.yml 运行记录）、`PHP 8.4`、`Laravel 13`
- 徽章图片走 GitHub 的 `badge.svg` 与 shields.io，会随每次 master 的构建结果自动变色（绿 = 通过，红 = 失败）

**迁移命名统一（2026-12-19 补丁 4）**

- 12 个迁移文件统一为 `2026_12_19_0000NN_` 连续编号，执行顺序与原来完全一致（cache → jobs → roles → users → courses → score_weights → enrollments → semesters → course_offerings → add_offering → grading → academic_operations）
- 此前 7 个用骨架默认占位前缀 `0001_01_01_0000xx`、5 个用真实日期，风格不一致，现统一
- 改名后已 `migrate:fresh --seed` 重建演示库，`migrate:status` 12 条全部 Ran，测试 112 passed / 329 assertions
