<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApprovalRequestController extends Controller
{
    private $categories = [
        'create' => ['title' => 'New Create Requests', 'description' => 'Requests to create new content'],
        'edit' => ['title' => 'Edit Requests', 'description' => 'Requests to edit existing content'],
        'question-add' => ['title' => 'Question Add Requests', 'description' => 'Requests to add new questions'],
        'question-edit' => ['title' => 'Question Edit Requests', 'description' => 'Requests to edit existing questions'],
    ];

    private function currentRole()
    {
        $user = Auth::user();
        abort_unless($user, 401);
        $role = $user->roles()->orderBy('roles.id')->first();
        abort_unless($role, 403, 'No role assigned.');
        return $role->name;
    }

    private function visibleQuery()
    {
        $role = $this->currentRole();
        abort_unless(in_array($role, ['Editor', 'Admin', 'SuperAdmin'], true), 403);
        $query = ApprovalRequest::with(['submitter', 'reviewer'])->orderByDesc('created_at');
        if ($role === 'Editor') {
            $query->where('status', 'pending_editor')->where('stage', 'pending_editor');
        } else {
            $query->where('status', 'pending_admin')->where('stage', 'pending_admin');
        }
        return $query;
    }

    private function categoryFor(ApprovalRequest $item)
    {
        $route = strtolower((string) $item->route_name);
        $summary = strtolower((string) $item->summary);
        $isQuestion = (strpos($route, 'question') !== false || strpos($route, 'mcq') !== false || strpos($summary, 'question') !== false);
        $isEdit = in_array(strtoupper((string) $item->http_method), ['PUT', 'PATCH'], true) || strpos($route, '.update') !== false || strpos($route, '.edit') !== false;
        if ($isQuestion) return $isEdit ? 'question-edit' : 'question-add';
        return $isEdit ? 'edit' : 'create';
    }

    private function decorate($items)
    {
        return $items->map(function ($item) {
            $item->approval_category = $this->categoryFor($item);
            try { $item->submitted_values = decrypt($item->payload); }
            catch (\Throwable $e) { $item->submitted_values = ['error' => 'Payload could not be decrypted']; }
            return $item;
        });
    }

    public function index()
    {
        $pending = $this->decorate($this->visibleQuery()->get());
        $counts = [];
        foreach ($this->categories as $key => $meta) {
            $counts[$key] = $pending->where('approval_category', $key)->count();
        }
        $recent = $pending->take(8);
        $isEditor = $this->currentRole() === 'Editor';
        return view('admin.approvals.index', [
            'categories' => $this->categories,
            'counts' => $counts,
            'recent' => $recent,
            'isEditor' => $isEditor,
            'totalPending' => $pending->count(),
        ]);
    }

    public function category($category)
    {
        abort_unless(isset($this->categories[$category]), 404);
        $items = $this->decorate($this->visibleQuery()->get())
            ->where('approval_category', $category)->values();
        $approvals = new \Illuminate\Pagination\LengthAwarePaginator(
            $items->forPage(\Illuminate\Pagination\Paginator::resolveCurrentPage(), 20),
            $items->count(), 20, \Illuminate\Pagination\Paginator::resolveCurrentPage(),
            ['path' => request()->url(), 'query' => request()->query()]
        );
        $isEditor = $this->currentRole() === 'Editor';
        return view('admin.approvals.category', [
            'category' => $category, 'meta' => $this->categories[$category],
            'approvals' => $approvals, 'isEditor' => $isEditor,
        ]);
    }

    public function show($id)
    {
        $approval = $this->visibleQuery()->findOrFail($id);
        try { $approval->submitted_values = decrypt($approval->payload); }
        catch (\Throwable $e) { $approval->submitted_values = ['error' => 'Payload could not be decrypted']; }
        $approval->approval_category = $this->categoryFor($approval);
        return view('admin.approvals.show', [
            'approval' => $approval, 'isEditor' => $this->currentRole() === 'Editor',
        ]);
    }

    public function editorApprove($id)
    {
        abort_unless($this->currentRole() === 'Editor', 403);
        $approval = ApprovalRequest::findOrFail($id);
        abort_unless($approval->status === 'pending_editor' && $approval->stage === 'pending_editor', 404);
        $approval->status = 'pending_admin';
        $approval->stage = 'pending_admin';
        $approval->reviewed_by = Auth::id();
        $approval->editor_approved_by = Auth::id();
        $approval->review_note = 'Approved by Editor; awaiting Admin final approval.';
        $approval->save();
        return redirect()->route('admin.approvals.index')->with('success', 'Editor approval completed. Sent to Admin for final approval.');
    }

    public function adminApprove($id, Request $request)
    {
        abort_unless(in_array($this->currentRole(), ['Admin', 'SuperAdmin'], true), 403);
        $approval = ApprovalRequest::findOrFail($id);
        abort_unless($approval->status === 'pending_admin' && $approval->stage === 'pending_admin', 404);
        try {
            $payload = decrypt($approval->payload);
            if (!is_array($payload)) throw new \RuntimeException('Invalid approval payload.');
            $actor = User::findOrFail($approval->submitted_by);
            $currentUser = Auth::user();
            $payload['_token'] = $request->session()->token();
            $replay = Request::create($approval->request_uri, $approval->http_method, $payload, [], [], [
                'HTTP_HOST' => $request->getHost(), 'HTTPS' => $request->isSecure() ? 'on' : 'off',
                'SERVER_PORT' => $request->getPort(),
            ]);
            $replay->setLaravelSession($request->session());
            $replay->setUserResolver(function () use ($actor) { return $actor; });
            $replay->attributes->set('lebd_approval_replay', true);
            Auth::setUser($actor);
            try { $response = app('router')->dispatch($replay); }
            finally { Auth::setUser($currentUser); }
            if (method_exists($response, 'getStatusCode') && $response->getStatusCode() >= 400) {
                throw new \RuntimeException('Original action returned HTTP ' . $response->getStatusCode());
            }
            $approval->status = 'approved';
            $approval->applied_at = now();
            $approval->reviewed_by = Auth::id();
            $approval->admin_approved_by = Auth::id();
            $approval->review_note = 'Approved and applied by Admin.';
            $approval->save();
            return redirect()->route('admin.approvals.index')->with('success', 'Approved change has been applied.');
        } catch (\Throwable $e) {
            $approval->status = 'failed';
            $approval->reviewed_by = Auth::id();
            $approval->review_note = 'Could not apply automatically: ' . $e->getMessage();
            $approval->save();
            return redirect()->route('admin.approvals.index')->with('error', 'Approval could not be applied. Request marked Failed: ' . $e->getMessage());
        }
    }

    public function reject($id, Request $request)
    {
        $role = $this->currentRole();
        abort_unless(in_array($role, ['Editor', 'Admin', 'SuperAdmin'], true), 403);
        $approval = ApprovalRequest::findOrFail($id);
        if ($role === 'Editor') abort_unless($approval->status === 'pending_editor', 403);
        else abort_unless($approval->status === 'pending_admin', 403);
        $approval->status = 'rejected';
        $approval->reviewed_by = Auth::id();
        $approval->rejected_by = Auth::id();
        $approval->review_note = trim((string) $request->input('note', 'Rejected'));
        $approval->save();
        return redirect()->route('admin.approvals.index')->with('success', 'Request rejected.');
    }
}
