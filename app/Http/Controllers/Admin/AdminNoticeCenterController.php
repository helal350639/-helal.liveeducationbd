<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AdminNoticeCenterController extends Controller
{
    private array $items = [];

    private function add(string $category, string $title, string $description, string $status, $createdAt, string $url, string $icon = 'bell', string $priority = 'normal', string $noticeKey = ''): void
    {
        $date = $createdAt ? Carbon::parse($createdAt, 'Asia/Dhaka') : now('Asia/Dhaka');
        $this->items[] = [
            'key' => $noticeKey,
            'category' => $category,
            'title' => $title,
            'description' => Str::limit(trim(strip_tags($description)), 180),
            'status' => $status ?: 'Notice',
            'created_at' => $date->toIso8601String(),
            'time' => $date->diffForHumans(),
            'url' => $url,
            'icon' => $icon,
            'priority' => $priority,
        ];
    }

    private function loadBalanceApprovals(): void
    {
        if (!Schema::hasTable('admin_balance_approval_requests')) return;

        $query = DB::table('admin_balance_approval_requests as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.submitted_by')
            ->whereRaw('LOWER(TRIM(r.status)) = ?', ['pending'])
            ->orderByDesc('r.id');

        $rows = (clone $query)->get(['r.*', 'u.name as submitter_name']);
        foreach ($rows as $row) {
            $type = strtolower((string) ($row->request_type ?? 'balance'));
            $category = in_array($type, ['income', 'cost'], true) ? 'balance' : 'balance';
            $title = match ($type) {
                'income' => 'Income Approval Request',
                'cost' => 'Cost Approval Request',
                'invest' => 'Balance / Investment Approval',
                default => 'Balance Approval Request',
            };
            $payload = json_decode((string) ($row->payload ?? ''), true) ?: [];
            $amount = $payload['amount'] ?? ($payload['entries'][0]['amount'] ?? null);
            $detail = 'Submitted by ' . ($row->submitter_name ?: 'Admin')
                . ' · ' . ucfirst((string) ($row->action_type ?? 'request'));
            if ($amount !== null && is_numeric($amount)) $detail .= ' · ৳' . number_format((float) $amount, 2);
            $this->add($category, $title, $detail, 'Pending', $row->created_at ?? null,
                route('admin.balance.approvals.show', $row->id), 'wallet', 'high', 'balance:' . $row->id);
        }
    }

    private function loadWithdrawals(): void
    {
        if (!Schema::hasTable('withdraw_requests')) return;
        $rows = DB::table('withdraw_requests as w')
            ->leftJoin('students as s', 's.id', '=', 'w.student_id')
            ->whereRaw('LOWER(TRIM(w.status)) = ?', ['pending'])
            ->orderByDesc('w.id')
            ->get(['w.*', 's.name as student_name']);
        foreach ($rows as $row) {
            $this->add('withdraw', 'Withdrawal Request',
                ($row->student_name ?: 'Student #' . $row->student_id) . ' requested ৳' . number_format((float) $row->amount, 2) . ' via ' . ($row->method ?: 'payment method'),
                'Pending', $row->created_at ?? null, route('admin.withdraw.index'), 'withdraw', 'high', 'withdraw:' . $row->id);
        }
    }

    private function loadReferrals(): void
    {
        if (Schema::hasTable('referral_transactions')) {
            $rows = DB::table('referral_transactions as r')
                ->leftJoin('students as s', 's.id', '=', 'r.student_id')
                ->leftJoin('students as rs', 'rs.id', '=', 'r.referred_student_id')
                ->whereRaw('LOWER(TRIM(r.status)) = ?', ['pending'])
                ->orderByDesc('r.id')
                ->get(['r.*', 's.name as referrer_name', 'rs.name as referred_name']);
            foreach ($rows as $row) {
                $this->add('referral', 'Referral Bonus Pending',
                    ($row->referrer_name ?: 'Referrer') . ' · referred ' . ($row->referred_name ?: 'student') . ' · ৳' . number_format((float) $row->amount, 2),
                    'Pending', $row->created_at ?? null, route('order.index'), 'users', 'normal', 'referral-transaction:' . $row->id);
            }
        }

        // Newly registered referred students are also useful admin notices.
        if (Schema::hasTable('students') && Schema::hasColumn('students', 'referred_by')) {
            $q = DB::table('students as s')
                ->leftJoin('students as r', 'r.id', '=', 's.referred_by')
                ->whereNotNull('s.referred_by')->orderByDesc('s.id');
            if (Schema::hasColumn('students', 'created_at')) {
                $q->where('s.created_at', '>=', now('Asia/Dhaka')->subDays(30));
            }
            foreach ($q->get(['s.id', 's.name', 's.created_at', 'r.name as referrer_name']) as $row) {
                $this->add('referral', 'New Referral Registration',
                    ($row->name ?: 'New student') . ' joined through ' . ($row->referrer_name ?: 'a referral link'),
                    'New', $row->created_at ?? null, route('order.index'), 'users', 'normal', 'referral-student:' . $row->id);
            }
        }
    }

    private function loadPayments(): void
    {
        $tables = [
            'lebd_ebook_payment_orders' => 'E-Book payment',
            'lebd_exam_section_package_orders' => 'Exam package payment',
            'lebd_mcq_payment_orders' => 'MCQ package payment',
            'lebd_premium_class_orders' => 'Premium class payment',
        ];
        foreach ($tables as $table => $label) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'status')) continue;
            $rows = DB::table($table)->whereIn(DB::raw('LOWER(TRIM(status))'), ['pending', 'initiated', 'processing'])
                ->orderByDesc('id')->get();
            foreach ($rows as $row) {
                $amount = isset($row->amount) ? ' · ৳' . number_format((float) $row->amount, 2) : '';
                $student = isset($row->student_id) ? ' · Student #' . $row->student_id : '';
                $this->add('payment', $label . ' awaiting confirmation',
                    'Transaction ' . ($row->transaction_id ?? $row->tran_id ?? ('#' . $row->id)) . $amount . $student,
                    ucfirst((string) $row->status), $row->created_at ?? null, route('order.index'), 'credit-card', 'normal', 'payment:' . $table . ':' . $row->id);
            }
        }
    }

    private function loadOrders(): void
    {
        if (!Schema::hasTable('orders')) return;
        $rows = DB::table('orders')->whereIn(DB::raw('LOWER(TRIM(status))'), ['pending', 'processing', 'new'])
            ->orderByDesc('id')->get();
        foreach ($rows as $row) {
            $this->add('order', 'New Order #' . $row->id,
                ($row->name ?: 'Customer') . ' · ' . (isset($row->amount) ? '৳' . number_format((float) $row->amount, 2) : 'Order received'),
                ucfirst((string) ($row->status ?? 'New')), $row->created_at ?? null,
                route('order.index'), 'shopping-cart', 'normal', 'order:' . $row->id);
        }
    }

    private function loadSupport(): void
    {
        if (!Schema::hasTable('complains')) return;
        $rows = DB::table('complains')->whereIn(DB::raw('LOWER(TRIM(status))'), ['new', 'replied'])->orderByDesc('id')->limit(200)->get();
        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row->status ?? 'new')));
            $isNew = in_array($status, ['new', 'pending', 'open'], true);
            $category = $isNew ? 'complain' : 'support';
            $name = $row->name ?? ('User #' . ($row->id ?? ''));
            $details = $row->details ?? $row->message ?? 'A complaint/support ticket needs admin attention';
            $this->add($category, ($isNew ? 'New Complaint #' : 'Support Ticket #') . $row->id,
                $name . ' · ' . $details,
                $row->status ?? 'New', $row->created_at ?? null, route('complain.index'), 'headset',
                $isNew ? 'high' : 'normal', $category . ':' . $row->id);
        }
    }

    private function loadExams(): void
    {
        if (!Schema::hasTable('papers') || !Schema::hasColumn('papers', 'status')) return;
        $rows = DB::table('papers')->orderByDesc('id')->limit(300)->get();
        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row->status ?? '')));
            if (in_array($status, ['live', 'running', 'ongoing', 'started', 'in progress'], true)) {
                $category = 'live_exam';
                $label = 'Live Exam';
                $url = route('exam.live');
            } elseif (in_array($status, ['completed', 'finished', 'result published', 'result_published', 'published_result'], true)) {
                $category = 'exam_result';
                $label = 'Exam Result';
                $url = route('admin.exam.activity');
            } elseif (in_array($status, ['scheduled', 'published', 'upcoming'], true)) {
                $category = 'exam_alert';
                $label = 'Exam Alert';
                $url = route('admin.daily-exam.index');
            } else {
                continue;
            }

            $name = $row->name ?? $row->title ?? ('Exam #' . $row->id);
            $open = $row->open ?? $row->start_at ?? null;
            $detail = 'Status: ' . ($row->status ?? 'Notice');
            if ($open) {
                try { $detail .= ' · Schedule: ' . Carbon::parse($open)->format('d M Y, h:i A'); } catch (\Throwable $e) {}
            }
            $this->add($category, $label . ': ' . $name, $detail,
                $row->status ?? 'Info', $row->created_at ?? $open ?? null, $url,
                'graduation-cap', in_array($category, ['live_exam', 'exam_alert'], true) ? 'high' : 'normal',
                $category . ':' . $row->id);
        }
    }

    private function loadNewStudents(): void
    {
        if (!Schema::hasTable('students')) return;
        $query = DB::table('students')->orderByDesc('id');
        if (Schema::hasColumn('students', 'created_at')) {
            $query->where('created_at', '>=', now('Asia/Dhaka')->subDays(30));
        }
        foreach ($query->limit(200)->get() as $row) {
            $name = $row->name ?? ('Student #' . $row->id);
            $this->add('new_student', 'New Student Registration',
                $name . ' · A new student account was registered',
                'New', $row->created_at ?? null, route('student.index'),
                'user-plus', 'normal', 'new-student:' . $row->id);
        }
    }

    private function loadQuestionPapers(): void
    {
        foreach (['questions' => 'Question', 'papers' => 'Question Paper'] as $table => $label) {
            if (!Schema::hasTable($table)) continue;
            $query = DB::table($table)->orderByDesc('id');
            if (Schema::hasColumn($table, 'created_at')) {
                $query->where('created_at', '>=', now('Asia/Dhaka')->subDays(30));
            }
            foreach ($query->limit(150)->get() as $row) {
                $name = $row->title ?? $row->name ?? $row->question ?? ($label . ' #' . $row->id);
                $this->add('question_paper', 'New ' . $label,
                    (string) $name . ' · Added to the question and paper module',
                    'New', $row->created_at ?? null,
                    $table === 'questions' ? route('question.index') : route('paper.index'),
                    'file-text', 'normal', 'question-paper:' . $table . ':' . $row->id);
            }
        }
    }

    private function loadGeneral(): void
    {
        if (!Schema::hasTable('notices')) return;
        $now = now('Asia/Dhaka');
        $rows = DB::table('notices')->whereRaw('LOWER(TRIM(status)) = ?', ['published'])
            ->where(function ($q) use ($now) { $q->whereNull('start_at')->orWhere('start_at', '<=', $now); })
            ->where(function ($q) use ($now) { $q->whereNull('end_at')->orWhere('end_at', '>=', $now); })
            ->orderByDesc('id')->get();
        foreach ($rows as $row) {
            $this->add('system_notice', $row->title ?: 'General Notice',
                $row->details ?: 'A published website notice is active.',
                'Notice', $row->created_at ?? null,
                route('notice.create'), 'bullhorn', 'normal', 'system-notice:' . $row->id);
        }
    }

    private function build(): array
    {
        $this->items = [];
        $this->loadBalanceApprovals();
        $this->loadReferrals();
        $this->loadWithdrawals();
        $this->loadPayments();
        $this->loadOrders();
        $this->loadSupport();
        $this->loadExams();
        $this->loadNewStudents();
        $this->loadQuestionPapers();
        $this->loadGeneral();

        usort($this->items, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));
        return $this->items;
    }

    private function unreadItems()
    {
        $items = collect($this->build());
        $readKeys = Schema::hasTable('admin_notice_reads')
            ? DB::table('admin_notice_reads')->where('user_id', auth()->id())->pluck('notice_key')->all()
            : [];
        $readLookup = array_fill_keys($readKeys, true);
        return $items->filter(fn ($item) => !isset($readLookup[$item['key']]))->values();
    }

    /**
     * Small live counters for the admin header module shortcuts.
     * Each counter is read from its existing module table; absent tables are ignored.
     */
    public function headerCounts(): array
    {
        $count = function (string $table, ?callable $callback = null): int {
            if (!Schema::hasTable($table)) return 0;
            try {
                $query = DB::table($table);
                return (int) ($callback ? $callback($query) : $query->count());
            } catch (\Throwable $e) {
                return 0;
            }
        };

        $statusCount = function (string $table, array $statuses) use ($count): int {
            return $count($table, function ($query) use ($table, $statuses) {
                if (!Schema::hasColumn($table, 'status')) return 0;
                return $query->whereIn(DB::raw('LOWER(TRIM(status))'), $statuses)->count();
            });
        };

        $recentCount = function (string $table, int $days = 7) use ($count): int {
            return $count($table, function ($query) use ($table, $days) {
                if (!Schema::hasColumn($table, 'created_at')) return $query->count();
                return $query->where('created_at', '>=', now('Asia/Dhaka')->subDays($days))->count();
            });
        };

        return [
            'complain' => $statusCount('complains', ['new']),
            'support' => $statusCount('complains', ['new', 'replied']),
            'exam_alert' => $statusCount('papers', ['scheduled', 'published']),
            'live_exam' => $statusCount('papers', ['live', 'running', 'ongoing', 'started']),
            'exam_result' => $statusCount('papers', ['completed', 'finished', 'result published', 'result_published']),
            'new_student' => $recentCount('students'),
            'question_paper' => $recentCount('questions') + $recentCount('papers'),
            'system_notice' => $statusCount('notices', ['published']),
        ];
    }

    public function totalCount(): int
    {
        return $this->unreadItems()->count();
    }

    /** Count notices created today in the Dhaka timezone, grouped by dashboard tile. */
    private function todayCounts($items): array
    {
        $today = now('Asia/Dhaka');
        $todayItems = collect($items)->filter(function ($item) use ($today) {
            try {
                return Carbon::parse($item['created_at'])->timezone('Asia/Dhaka')->isSameDay($today);
            } catch (\Throwable $e) {
                return false;
            }
        });

        $counts = ['all' => $todayItems->count()];
        foreach (['balance', 'referral', 'withdraw', 'payment', 'order', 'complain', 'support', 'exam_alert', 'live_exam', 'exam_result', 'new_student', 'question_paper', 'system_notice'] as $key) {
            $counts[$key] = $todayItems->where('category', $key)->count();
        }
        return $counts;
    }

    public function page()
    {
        $allItems = collect($this->build());
        $unreadItems = $this->unreadItems();
        $counts = ['all' => $unreadItems->count()];
        foreach (['balance', 'referral', 'withdraw', 'payment', 'order', 'complain', 'support', 'exam_alert', 'live_exam', 'exam_result', 'new_student', 'question_paper', 'system_notice'] as $key) {
            $counts[$key] = $unreadItems->where('category', $key)->count();
        }

        return view('admin.notice-center.index', [
            'noticeCounts' => $counts,
            'todayCounts' => $this->todayCounts($allItems),
            'noticeTotal' => $allItems->count(),
            'noticeStats' => [
                'total' => $allItems->count(),
                'pending' => $allItems->where('status', 'Pending')->count(),
                'unread' => $unreadItems->count(),
                'high' => $allItems->where('priority', 'high')->count(),
            ],
        ]);
    }

    public function categoryPage(Request $request, string $category)
    {
        $category = strtolower($category);
        abort_unless(in_array($category, ['all', 'balance', 'referral', 'withdraw', 'payment', 'order', 'complain', 'support', 'exam_alert', 'live_exam', 'exam_result', 'new_student', 'question_paper', 'system_notice'], true), 404);

        $labels = [
            'all' => 'All Notices',
            'balance' => 'Balance Approval',
            'referral' => 'Referral',
            'withdraw' => 'Withdraw',
            'payment' => 'Payment',
            'order' => 'Orders',
            'complain' => 'Complain / অভিযোগ',
            'support' => 'Help Line / Support',
            'exam_alert' => 'Exam Alert',
            'live_exam' => 'Live Exam',
            'exam_result' => 'Exam Result',
            'new_student' => 'New Student',
            'question_paper' => 'Question & Paper',
            'system_notice' => 'System Notice',
        ];

        $noticeFilter = strtolower((string) $request->query('filter', 'all'));
        abort_unless(in_array($noticeFilter, ['all', 'pending', 'unread', 'high'], true), 422);
        $readStatusFilter = strtolower((string) $request->query('read_status', 'all'));
        abort_unless(in_array($readStatusFilter, ['all', 'read', 'unread'], true), 422);

        // Supply the same live counters used by the main Notice Center.
        // The category view also renders the summary cards, so these values
        // must be present on every category route.
        $allItems = collect($this->build());
        $unreadItems = $this->unreadItems();
        $noticeCounts = ['all' => $unreadItems->count()];
        foreach (['balance', 'referral', 'withdraw', 'payment', 'order', 'complain', 'support', 'exam_alert', 'live_exam', 'exam_result', 'new_student', 'question_paper', 'system_notice'] as $key) {
            $noticeCounts[$key] = $unreadItems->where('category', $key)->count();
        }

        return view('admin.notice-center.category', [
            'category' => $category,
            'categoryTitle' => $labels[$category],
            'noticeFilter' => $noticeFilter,
            'readStatusFilter' => $readStatusFilter,
            'noticeTotal' => $allItems->count(),
            'noticeCounts' => $noticeCounts,
            'noticeStats' => [
                'total' => $allItems->count(),
                'pending' => $allItems->where('status', 'Pending')->count(),
                'unread' => $unreadItems->count(),
                'high' => $allItems->where('priority', 'high')->count(),
            ],
        ]);
    }

    public function markRead(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:255']]);
        abort_unless(Schema::hasTable('admin_notice_reads'), 500, 'Notice read tracking table is missing. Run the supplied SQL first.');

        DB::table('admin_notice_reads')->insertOrIgnore([
            'user_id' => auth()->id(),
            'notice_key' => $data['key'],
            'read_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\Cache::forget('lebd_admin_notice_center_count');
        return response()->json(['success' => true]);
    }

    public function index(Request $request)
    {
        $category = strtolower((string) $request->query('category', 'all'));
        $search = trim((string) $request->query('search', ''));
        $period = (string) $request->query('period', 'all');
        $filter = strtolower((string) $request->query('filter', 'all'));
        $readStatus = strtolower((string) $request->query('read_status', 'all'));
        abort_unless(in_array($filter, ['all', 'pending', 'unread', 'high'], true), 422);
        abort_unless(in_array($readStatus, ['all', 'read', 'unread'], true), 422);
        abort_unless(in_array($category, ['all', 'balance', 'referral', 'withdraw', 'payment', 'order', 'complain', 'support', 'exam_alert', 'live_exam', 'exam_result', 'new_student', 'question_paper', 'system_notice'], true), 422);

        $items = collect($this->build());
        $readKeys = [];
        if (Schema::hasTable('admin_notice_reads')) {
            $readKeys = DB::table('admin_notice_reads')
                ->where('user_id', auth()->id())
                ->pluck('notice_key')->all();
        }
        $readLookup = array_fill_keys($readKeys, true);
        $items = $items->map(function ($item) use ($readLookup) {
            $item['is_read'] = isset($readLookup[$item['key']]);
            return $item;
        });
        $unread = $items->where('is_read', false);
        $todayCounts = $this->todayCounts($items);
        $counts = ['all' => $unread->count()];
        foreach (['balance', 'referral', 'withdraw', 'payment', 'order', 'complain', 'support', 'exam_alert', 'live_exam', 'exam_result', 'new_student', 'question_paper', 'system_notice'] as $key) {
            $counts[$key] = $unread->where('category', $key)->count();
        }
        $filterCounts = [
            'all' => $items->count(),
            'pending' => $items->where('status', 'Pending')->count(),
            'unread' => $unread->count(),
            'high' => $items->where('priority', 'high')->count(),
        ];

        if ($category !== 'all') $items = $items->where('category', $category);
        if ($filter === 'pending') $items = $items->where('status', 'Pending');
        elseif ($filter === 'unread') $items = $items->where('is_read', false);
        elseif ($filter === 'high') $items = $items->where('priority', 'high');

        // Separate Read / Unread filter for every category page.
        if ($readStatus === 'read') $items = $items->where('is_read', true);
        elseif ($readStatus === 'unread') $items = $items->where('is_read', false);
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $items = $items->filter(fn ($item) =>
                str_contains(mb_strtolower($item['title']), $needle) ||
                str_contains(mb_strtolower($item['description']), $needle) ||
                str_contains(mb_strtolower($item['status']), $needle)
            );
        }
        if ($period !== 'all') {
            $days = match ($period) { 'today' => 1, '7days' => 7, '30days' => 30, default => null };
            if ($days) $items = $items->filter(fn ($item) => Carbon::parse($item['created_at'])->greaterThanOrEqualTo(now('Asia/Dhaka')->subDays($days)));
        }

        $total = $items->count();
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 10;
        $pageItems = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return response()->json([
            'success' => true,
            'counts' => $counts,
            'today_counts' => $todayCounts,
            'filter_counts' => $filterCounts,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'items' => $pageItems,
        ]);
    }
}
