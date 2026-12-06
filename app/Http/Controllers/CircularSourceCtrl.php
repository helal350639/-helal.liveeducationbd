<?php

namespace App\Http\Controllers;

use App\Models\CircularSource;
use App\Models\CircularMonitorItem;
use App\Models\Circular;
use App\Models\CircularUpdate;
use App\Models\CircularType;
use App\Models\CircularMonitorSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class CircularSourceCtrl extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $sources = CircularSource::withCount('monitorItems')->orderBy('institution_name')->paginate(25);
        return view('layouts.circular-sources.index', compact('sources'));
    }

    public function settings()
    {
        $settings = CircularMonitorSetting::current();
        return view('layouts.circular-sources.settings', compact('settings'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:manual,verified,all'],
        ]);
        $settings = CircularMonitorSetting::current();
        $settings->update([
            'mode' => $data['mode'],
            'auto_exam_admit' => $request->boolean('auto_exam_admit'),
            'auto_viva_result' => $request->boolean('auto_viva_result'),
            'notify_admin' => $request->boolean('notify_admin'),
        ]);
        return redirect()->route('circular.sources.settings')->with('success', 'Automatic publishing settings saved.');
    }

    public function create()
    {
        return view('layouts.circular-sources.form');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        CircularSource::create($data);
        return redirect()->route('circular.sources.index')->with('success', 'Institution source added.');
    }

    public function edit($id)
    {
        $source = CircularSource::findOrFail($id);
        return view('layouts.circular-sources.form', compact('source'));
    }

    public function update(Request $request, $id)
    {
        $source = CircularSource::findOrFail($id);
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        $source->update($data);
        return redirect()->route('circular.sources.index')->with('success', 'Institution source updated.');
    }

    public function destroy($id)
    {
        $source = CircularSource::findOrFail($id);
        $source->monitorItems()->delete();
        $source->delete();
        return redirect()->route('circular.sources.index')->with('success', 'Institution source deleted.');
    }

    public function check($id)
    {
        $source = CircularSource::findOrFail($id);
        Artisan::call('circulars:monitor', ['--source' => $source->id]);
        return redirect()->route('circular.sources.index')->with('success', 'Monitoring check completed. Review the latest status below.');
    }

    public function items()
    {
        $items = CircularMonitorItem::with(['source', 'linkedCircular'])
            ->orderByRaw("CASE WHEN review_status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('published_at')->orderByDesc('id')->paginate(30);
        return view('layouts.circular-sources.items', compact('items'));
    }

    public function review($id)
    {
        $item = CircularMonitorItem::with('source')->findOrFail($id);
        abort_unless($item->review_status === 'Pending', 404);
        $circulars = Circular::orderByDesc('id')->get(['id', 'title', 'admit_to', 'position']);
        $circularTypes = CircularType::where('status', 'Active')->orderBy('name')->get();
        // Teletalk directory records are normally new recruitment notices;
        // open Admin Preview with category selection visible by default.
        $defaultPublishMode = ($item->source && $item->source->parser_type === 'teletalk_directory')
            ? 'new'
            : 'existing';
        $institutionName = null;
        if (preg_match('/Organization:\s*(.*?)\s*\|/', (string) $item->summary, $match)) {
            $institutionName = trim($match[1]);
        }
        return view('layouts.circular-sources.review', compact('item', 'circulars', 'circularTypes', 'institutionName', 'defaultPublishMode'));
    }

    public function publish(Request $request, $id)
    {
        $data = $request->validate([
            'publish_mode' => ['required', 'in:existing,new'],
            'circular_id' => ['nullable', 'required_if:publish_mode,existing', 'integer', 'exists:circulars,id'],
            'circular_type_id' => ['nullable', 'required_if:publish_mode,new', 'integer', 'exists:circular_types,id'],
            'institution_name' => ['nullable', 'required_if:publish_mode,new', 'string', 'max:255'],
            'position' => ['nullable', 'required_if:publish_mode,new', 'string', 'max:255'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
            'fee' => ['nullable', 'string', 'max:100'],
            'update_type' => ['required_if:publish_mode,existing', 'nullable', 'in:exam_date,admit_card,exam_result,viva_date,final_result,correction,other'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_date' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
            'pdf_url' => ['nullable', 'url', 'max:2048'],
        ]);

        DB::transaction(function () use ($id, $data) {
            $item = CircularMonitorItem::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($item->review_status !== 'Pending') {
                throw new \RuntimeException('This detected notice has already been reviewed.');
            }

            if ($data['publish_mode'] === 'new') {
                $circular = Circular::create([
                    'title' => $data['title'],
                    'published_at' => $data['published_at'] ?? optional($item->published_at)->toDateString() ?? now()->toDateString(),
                    'start_at' => $data['start_at'] ?? null,
                    'end_at' => $data['end_at'] ?? null,
                    'admit_to' => $data['institution_name'],
                    'position' => $data['position'],
                    'fee' => $data['fee'] ?? null,
                    'url' => $item->item_url,
                    'details' => $data['description'] ?? $item->summary,
                    'status' => 'Published',
                ]);
                $circular->circularType()->attach([$data['circular_type_id']]);

                $item->linked_circular_id = $circular->id;
                $item->circular_update_id = null;
            } else {
                $circular = Circular::findOrFail($data['circular_id']);
                $update = CircularUpdate::create([
                    'circular_id' => $circular->id,
                    'update_type' => $data['update_type'],
                    'title' => $data['title'],
                    'description' => $data['description'] ?? $item->summary,
                    'event_date' => $data['event_date'] ?? null,
                    'published_at' => $data['published_at'] ?? optional($item->published_at)->toDateString(),
                    'source_url' => $item->item_url,
                    'pdf_url' => $data['pdf_url'] ?? null,
                    'status' => 'Published',
                    'created_by' => Auth::id(),
                ]);
                $item->linked_circular_id = $circular->id;
                $item->circular_update_id = $update->id;
            }

            $item->review_status = 'Published';
            $item->reviewed_by = Auth::id();
            $item->reviewed_at = now();
            $item->review_note = null;
            $item->save();
        });

        return redirect()->route('circular.sources.items')->with('success', 'Notice approved and published successfully.');
    }

    public function reject(Request $request, $id)
    {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:1000']]);
        $item = CircularMonitorItem::whereKey($id)->firstOrFail();
        if ($item->review_status !== 'Pending') {
            return redirect()->route('circular.sources.items')->with('error', 'This detected notice has already been reviewed.');
        }
        $item->review_status = 'Rejected';
        $item->reviewed_by = Auth::id();
        $item->reviewed_at = now();
        $item->review_note = $data['review_note'] ?? null;
        $item->save();

        return redirect()->route('circular.sources.items')->with('success', 'Detected notice rejected.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'institution_name' => ['required', 'string', 'max:190'],
            'website_url' => ['required', 'url', 'max:2048'],
            'feed_url' => ['nullable', 'url', 'max:2048'],
            'parser_type' => ['required', 'in:rss,html_table,teletalk_directory,alljobs_cards'],
            'item_xpath' => ['nullable', 'string', 'max:500'],
            'title_xpath' => ['nullable', 'string', 'max:500'],
            'link_xpath' => ['nullable', 'string', 'max:500'],
            'date_xpath' => ['nullable', 'string', 'max:500'],
            'summary_xpath' => ['nullable', 'string', 'max:500'],
            'category' => ['nullable', 'string', 'max:100'],
            'check_interval_minutes' => ['required', 'integer', 'min:15', 'max:10080'],
        ]);
    }
}
