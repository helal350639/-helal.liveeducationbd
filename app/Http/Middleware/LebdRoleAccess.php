<?php

namespace App\Http\Middleware;

use App\Models\ApprovalRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Closure;

/**
 * Central role gate for the LEBD admin area.
 * Editor and Sales share the same 14 module areas; their write requests are
 * routed through the approval queue. Destructive actions are always denied.
 */
class LebdRoleAccess
{
    protected $allowedPrefixes = [
        'home', 'admin.exam.activity', 'admin.exam-activity.', 'admin.dashboard.old', 'admin.recent.activity',
        'admin.live-chat.',
        'course.', 'batch.', 'department.', 'semester.', 'subject.', 'chapter.',
        'filter.', 'sub-filter.',
        'admin.exam-mcq.', 'admin.question-csv.', 'question.',
        'email.', 'schedule.send-email',
        'sms.', 'batch.sms',
        'paper.', 'admin.routine-auto-question.',
        'student.', 'students.add', 'teacher.',
        'admin.daily-exam.', 'admin.daily-update.',
        'complain.', 'admin.student-advice.',
        'profile', 'profile.', 'user.password.change', 'user.change.password', 'logout',
        'admin.approvals.',
    ];

    protected $allowedUriPrefixes = [
        'home', 'exam-activity-dashboard', 'admin/exam-activity', 'admin/recent-activity', 'admin/live-chat',
        'course', 'batch', 'department', 'semester', 'subject', 'chapter',
        'filter', 'sub-filter', 'admin/mcq-for-exam', 'admin/question-csv',
        'email', 'schedule/send-email', 'sms', 'paper', 'admin/routine-auto-question',
        'student', 'add-students', 'teacher', 'daily-exam', 'admin/daily-update',
        'complain', 'admin/student-advice', 'profile', 'change_password', 'logout',
        'admin/approvals',
    ];

    public function handle($request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return $next($request);
        }

        $role = $this->roleName($user);
        if ($role === 'SuperAdmin' || $role === 'Admin') {
            $this->enforceAdminLimits($request, $role);
            return $next($request);
        }

        if (!in_array($role, ['Editor', 'Sales'], true)) {
            abort(403, 'Your account does not have an authorized admin role.');
        }

        if ($request->attributes->get('lebd_approval_replay')) {
            if ($role === 'Sales' && strtoupper($request->method()) === 'POST') {
                return $this->tagCreatedRecords($request, $next, $user->id);
            }
            return $next($request);
        }

        if (!$this->isAllowedModule($request)) {
            abort(403, 'This module is not available for your role.');
        }

        $routeName = optional($request->route())->getName() ?: '';
        $method = strtoupper($request->method());
        $path = strtolower($request->path());

        // Legacy GET/POST endpoints sometimes perform destructive actions. Block by intent too.
        if ($routeName === 'paper.addtopaper' && strtolower((string) $request->input('action', 'add')) !== 'add') {
            abort(403, 'Editor and Sales roles cannot remove questions from a paper.');
        }
        if (in_array($method, ['DELETE'], true) || preg_match('~(^|[/._-])(delete|destroy|remove|detach)([/._-]|$)~i', $routeName . '/' . $path)) {
            abort(403, 'Editor and Sales roles cannot delete or remove any data.');
        }

        // Approval actions are workflow controls, not content mutations.
        if (strpos($routeName, 'admin.approvals.') === 0) {
            return $next($request);
        }

        // Profile and password changes are personal account settings, not module edits.
        if (in_array($routeName, ['profile.update', 'user.change.password', 'logout'], true)) {
            return $next($request);
        }

        // Live-chat communication is handled directly; it does not change site content records.
        if ($role === 'Editor' && in_array($routeName, ['admin.live-chat.reply', 'admin.live-chat.status'], true)) {
            return $next($request);
        }

        if ($method === 'GET' || $method === 'HEAD' || $method === 'OPTIONS') {
            return $next($request);
        }

        // Editor may edit existing content but may not create new content.
        if ($role === 'Editor' && !in_array($method, ['PUT', 'PATCH'], true)) {
            abort(403, 'Editor can view and edit existing content only.');
        }

        // Sales can create/add content, but changes to an existing parent/record
        // must remain inside work created by their own account.
        if ($role === 'Sales' && in_array($method, ['PUT', 'PATCH'], true) && !$this->isOwnRecord($request, $user->id)) {
            abort(403, 'Sales can edit only records created by their own account.');
        }
        if ($role === 'Sales' && in_array($routeName, ['admin.daily-update.publish-month', 'students.add.object'], true)) {
            abort(403, 'This bulk action is not available to Sales.');
        }
        if ($role === 'Sales' && $method === 'POST' && !$this->isOwnParentForCreate($request, $user->id)) {
            abort(403, 'Sales can add items only to their own records.');
        }

        // Approval replay must be possible without allowing file uploads to be serialized.
        if ($request->allFiles()) {
            abort(422, 'File uploads are not yet supported in the approval workflow. Please ask an Admin to handle this upload.');
        }

        $stage = $role === 'Sales' ? 'pending_editor' : 'pending_admin';
        $payload = $request->except(['_token', '_method', 'created_by', 'updated_by', 'created_by_id', 'author_id']);
        ApprovalRequest::create([
            'submitted_by' => $user->id,
            'role_name' => $role,
            'route_name' => $routeName,
            'http_method' => $method,
            'request_uri' => '/' . ltrim($request->path(), '/'),
            'payload' => encrypt($payload),
            'stage' => $stage,
            'status' => $stage,
            'summary' => $this->makeSummary($routeName, $method),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $role === 'Sales'
                    ? 'Your change has been submitted to Editor for review.'
                    : 'Your change has been submitted to Admin for approval.',
                'approval_required' => true,
            ], 202);
        }

        return redirect()->back()->with('success', $role === 'Sales'
            ? 'আপনার পরিবর্তন Editor-এর অনুমোদনের জন্য পাঠানো হয়েছে।'
            : 'আপনার পরিবর্তন Admin-এর অনুমোদনের জন্য পাঠানো হয়েছে।');
    }

    protected function roleName($user)
    {
        $role = $user->roles()->orderBy('roles.id')->first();
        return $role ? $role->name : '';
    }

    protected function isAllowedModule($request)
    {
        $routeName = optional($request->route())->getName() ?: '';
        foreach (['course.recruitment-logos.', 'student.withdraw', 'student.referral', 'student.addto.batch'] as $blockedPrefix) {
            if (strpos($routeName, $blockedPrefix) === 0) { return false; }
        }
        if (strpos($routeName, 'student.') === 0) {
            $studentAction = substr($routeName, strlen('student.'));
            if (!in_array($studentAction, ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy', 'search', 'view'], true)) {
                return false;
            }
        }
        foreach ($this->allowedPrefixes as $prefix) {
            if ($routeName === $prefix || strpos($routeName, $prefix) === 0) {
                return true;
            }
        }
        $path = trim($request->path(), '/');
        foreach ($this->allowedUriPrefixes as $prefix) {
            if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
                return true;
            }
        }
        return false;
    }

    protected function isOwnRecord($request, $userId)
    {
        $route = $request->route();
        if (!$route) {
            return false;
        }
        $action = $route->getActionName();
        $params = $route->parameters();
        if (strpos($action, 'ExamMcqController@updateEntity') !== false || strpos($action, 'ExamMcqManagementController@update') !== false) {
            $level = isset($params['level']) ? $params['level'] : null;
            $levelTables = ['category' => 'exam_mcq_categories', 'subject' => 'exam_mcq_subjects', 'chapter' => 'exam_mcq_chapters'];
            if (isset($levelTables[$level])) {
                $table = $levelTables[$level];
                $recordId = isset($params['id']) ? $params['id'] : null;
                return $this->ownedRow($table, $recordId, $userId);
            }
            return false;
        }
        $map = [
            'CourseCtrl' => 'courses', 'BatchCtrl' => 'batches',
            'DepartmentCtrl' => 'departments', 'SemesterCtrl' => 'semesters',
            'SubjectCtrl' => 'subjects', 'ChapterCtrl' => 'chapters',
            'FilterCtrl' => 'filters', 'SubFilterCtrl' => 'sub_filters',
            'QuestionCtrl' => 'questions', 'PaperCtrl' => 'papers',
            'StudentCtrl' => 'students', 'TeacherCtrl' => 'teachers',
            'ComplainCtrl' => 'complains', 'ExamCtrl' => 'exams',
            'DailyExamController' => 'daily_exams',
            'DailyUpdateController' => 'lebd_daily_updates',
            'DailyUpdateCategoryController' => 'lebd_daily_update_categories',
            'DailyExamQuestionController' => 'daily_exam_questions',
            'DailyExamPaperController' => 'daily_exam_papers',
            'StudentAdviceController' => 'lebd_student_advices',
        ];
        $table = null;
        foreach ($map as $class => $candidate) {
            if (strpos($action, $class . '@') !== false) {
                $table = $candidate;
                break;
            }
        }
        if (!$table || !\Illuminate\Support\Facades\Schema::hasTable($table)) {
            return false;
        }
        $recordId = null;
        foreach (['id', 'update', 'category', 'advice', 'paper', 'exam', 'categoryId', 'subjectId', 'questionId', 'course', 'batch', 'department', 'semester', 'subject', 'chapter', 'filter', 'sub_filter', 'student', 'teacher', 'complain', 'question', 'dailyExam'] as $key) {
            if (isset($params[$key])) {
                $value = $params[$key];
                $recordId = is_object($value) && isset($value->id) ? $value->id : (is_scalar($value) ? $value : null);
                if ($recordId) { break; }
            }
        }
        if (!$recordId) {
            foreach (['id', 'update_id', 'paper_id', 'question_id', 'advice_id'] as $key) {
                if ($request->filled($key)) { $recordId = $request->input($key); break; }
            }
        }
        if (!$recordId) {
            return false;
        }
        return $this->ownedRow($table, $recordId, $userId);
    }

    protected function isOwnParentForCreate($request, $userId)
    {
        $routeName = optional($request->route())->getName() ?: '';
        if ($routeName === 'paper.addtopaper') {
            $paper = $request->session()->get('_paper');
            $paperId = is_object($paper) && isset($paper->id) ? $paper->id : $request->input('paper_id', $request->input('id'));
            return $this->ownedRow('papers', $paperId, $userId);
        }
        if ($routeName === 'paper.copy.store') {
            return $this->ownedRow('papers', $request->input('paper_id'), $userId);
        }
        if ($routeName === 'admin.exam-mcq.attach') {
            return $this->ownedRow('exam_mcq_categories', $request->route('categoryId'), $userId);
        }
        if (in_array($routeName, ['admin.daily-exam.question.store', 'admin.daily-exam.paper.store'], true)) {
            return $this->ownedRow('daily_exams', $request->input('daily_exam_id'), $userId);
        }
        return true;
    }

    protected function ownedRow($table, $recordId, $userId)
    {
        if (!$recordId || !\Illuminate\Support\Facades\Schema::hasTable($table)) {
            return false;
        }
        foreach (['created_by', 'created_by_id', 'user_id', 'author_id'] as $column) {
            if (\Illuminate\Support\Facades\Schema::hasColumn($table, $column)) {
                return DB::table($table)->where('id', $recordId)->where($column, $userId)->exists();
            }
        }
        return false;
    }

    protected function tagCreatedRecords($request, Closure $next, $userId)
    {
        $routeName = optional($request->route())->getName() ?: '';
        $tables = [
            'course.store' => 'courses', 'batch.store' => 'batches',
            'department.store' => 'departments', 'semester.store' => 'semesters',
            'subject.store' => 'subjects', 'chapter.store' => 'chapters',
            'filter.store' => 'filters', 'sub-filter.store' => 'sub_filters',
            'question.store' => 'questions', 'paper.store' => 'papers', 'paper.copy.store' => 'papers',
            'student.store' => 'students', 'teacher.store' => 'teachers',
            'complain.store' => 'complains', 'exam.store' => 'exams',
            'admin.daily-exam.store' => 'daily_exams',
            'admin.daily-exam.question.store' => 'daily_exam_questions',
            'admin.daily-exam.paper.store' => 'daily_exam_papers',
            'admin.daily-update.store' => 'lebd_daily_updates',
            'admin.daily-update.bulk.store' => 'lebd_daily_updates',
            'admin.daily-update.categories.store' => 'lebd_daily_update_categories',
            'admin.student-advice.store' => 'lebd_student_advices',
            'admin.exam-mcq.categories.store' => 'exam_mcq_categories',
            'admin.exam-mcq.subjects.store' => 'exam_mcq_subjects',
            'admin.exam-mcq.chapters.store' => 'exam_mcq_chapters',
            'admin.exam-mcq.attach' => 'exam_mcq_question_links',
        ];
        $table = isset($tables[$routeName]) ? $tables[$routeName] : null;
        if (!$table || !\Illuminate\Support\Facades\Schema::hasTable($table)) {
            return $next($request);
        }
        $before = DB::table($table)->max('id');
        $response = $next($request);
        if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'created_by')) {
            $query = DB::table($table)->where('id', '>', (int) $before);
            $values = ['created_by' => $userId];
            if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'updated_by')) {
                $values['updated_by'] = $userId;
            }
            $query->update($values);
        }
        return $response;
    }

    protected function makeSummary($routeName, $method)
    {
        return trim($method . ' ' . ($routeName ?: 'unnamed admin action'));
    }

    protected function enforceAdminLimits($request, $role)
    {
        if ($role !== 'Admin') {
            return;
        }
        $routeName = optional($request->route())->getName() ?: '';
        if ($routeName === 'user.store') {
            $roleId = (int) $request->input('user_role', 0);
            if (in_array($roleId, [1, 2], true)) {
                abort(403, 'Admin cannot create a SuperAdmin or another Admin account.');
            }
        }
        if (in_array($routeName, ['user.edit', 'user.update', 'user.destroy', 'edit-user-role', 'update-user-role'], true)) {
            $id = $request->route('user') ?: $request->route('id') ?: $request->input('id', $request->input('user_id')); 
            if ($id) {
                $hasProtectedRole = DB::table('role_user')->where('user_id', $id)->whereIn('role_id', [1, 2])->exists();
                if ($hasProtectedRole) {
                    abort(403, 'Admin cannot edit or change permissions for SuperAdmin/Admin accounts.');
                }
            }
            if (in_array((int) $request->input('user_role', 0), [1, 2], true)) {
                abort(403, 'Admin cannot assign SuperAdmin or Admin permissions.');
            }
        }
    }
}
