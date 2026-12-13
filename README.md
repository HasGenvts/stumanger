# 学生成绩管理系统（Laravel 重构版）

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