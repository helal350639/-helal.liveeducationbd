<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SourceCtrl;
use App\Models\Filter;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * LEBD-04: row-wise bulk question import.
 * Every row carries its own course/department/academic hierarchy and filter selections.
 * Empty optional filter cells are ignored; populated cells are resolved against existing options.
 */
class QuestionCsvImportController extends Controller
{
    private const COLUMNS = [
        'type', 'course_names', 'department_names', 'semester_names', 'subject_names', 'chapter_names',
        'title', 'answer', 'url_type', 'video_url',
        'option_a', 'option_b', 'option_c', 'option_d', 'correct_answer', 'explanation',
        'filter_1', 'filter_2', 'filter_3', 'filter_4', 'filter_5', 'filter_6',
        'filter_7', 'filter_8', 'filter_9', 'filter_10', 'filter_11', 'labels',
    ];

    private const FILTER_STAGE_LABELS = [
        'প্রশ্ন টাইপ', 'কোর্সের নাম', 'প্রশ্ন টপিক', 'ডিপার্টমেন্ট নাম', 'বুক প্রকাশনির নাম',
        'সাবজেক্ট নাম', 'চ্যাপ্টার নাম', 'প্রশ্ন সোর্স', 'সাব-সোর্স', 'পরীক্ষার সন', 'Question Quality filter',
    ];

    private const SESSION_KEY = 'lebd04_question_csv_preview';

    private const RELATIONS = [
        'course_names' => ['courses', 'course_question', 'course_id'],
        'department_names' => ['departments', 'department_question', 'department_id'],
        'semester_names' => ['semesters', 'question_semester', 'semester_id'],
        'subject_names' => ['subjects', 'question_subject', 'subject_id'],
        'chapter_names' => ['chapters', 'chapter_question', 'chapter_id'],
    ];

    public function index()
    {
        return view('admin.question-csv.index', [
            'preview' => session(self::SESSION_KEY),
            'report' => session('lebd04_csv_import_report'),
            'filterLabels' => self::FILTER_STAGE_LABELS,
        ]);
    }

    /** Backward-compatible endpoint retained for older cached Add Question pages. */
    public function setContext(Request $request)
    {
        return redirect()->route('admin.question-csv.index');
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::COLUMNS);
            fputcsv($out, [
                'MCQ', 'BCS', 'General', '', '', '', 'বাংলাদেশের রাজধানী কোথায়?', '', '', '',
                'ঢাকা', 'খুলনা', 'রাজশাহী', 'সিলেট', 'A', 'ঢাকা বাংলাদেশের রাজধানী।',
                '', '', '', '', '', '', '', '', '', '', '', '',
            ]);
            fclose($out);
        }, 'LEBD04_Complete_Question_Import_Template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function preview(Request $request)
    {
        $request->validate(['csv' => 'required|file|mimes:csv,txt|max:5120']);
        $handle = fopen($request->file('csv')->getRealPath(), 'rb');
        if (!$handle) return back()->withErrors(['csv' => 'CSV file cannot be read.']);

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            return back()->withErrors(['csv' => 'CSV is empty.']);
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($v) => strtolower(trim((string) $v)), $header);
        if (count($header) !== count(array_unique($header)) || array_diff(self::COLUMNS, $header)) {
            fclose($handle);
            return back()->withErrors(['csv' => 'CSV header is invalid or incomplete. Download the latest template and keep every column name unchanged.']);
        }

        $filters = Filter::where('status', 'Active')->orderBy('order_number')->orderBy('id')->limit(11)->get(['id']);
        if ($filters->count() !== 11) {
            fclose($handle);
            return back()->withErrors(['csv' => 'The database must have all 11 configured Add Question filter stages before importing.']);
        }
        $filterIds = $filters->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        $rows = [];
        $line = 1;
        $seen = [];
        while (($cells = fgetcsv($handle)) !== false) {
            $line++;
            if ($cells === [null] || count(array_filter($cells, fn ($v) => trim((string) $v) !== '')) === 0) continue;
            if (count($rows) >= 500) {
                fclose($handle);
                return back()->withErrors(['csv' => 'Maximum 500 questions per upload.']);
            }
            $originalCellCount = count($cells);
            $cells = array_pad(array_slice($cells, 0, count($header)), count($header), '');
            $data = array_combine($header, array_map(fn ($v) => trim((string) $v), $cells));
            $errors = [];
            if ($originalCellCount !== count($header)) $errors[] = 'Incorrect number of CSV columns';

            $type = ucfirst(strtolower($data['type']));
            if (!in_array($type, ['Mcq', 'Written', 'Video'], true)) $errors[] = 'type must be MCQ, Written or Video';
            $data['type'] = $type === 'Mcq' ? 'MCQ' : $type;
            if (mb_strlen($data['title']) < 3 || mb_strlen($data['title']) > 60000) $errors[] = 'Question title is required (3–60000 characters)';

            $resolvedRelations = [];
            foreach (self::RELATIONS as $field => [$table, $pivot, $pivotColumn]) {
                $names = $this->splitValues($data[$field]);
                if (in_array($field, ['course_names', 'department_names'], true) && !$names) {
                    $errors[] = str_replace('_', ' ', $field) . ' is required';
                }
                $ids = $this->resolveNamedRows($table, $names, $line, $field, $errors);
                $resolvedRelations[$field] = $ids;
            }

            $resolvedFilters = [];
            $filterNames = [];
            for ($position = 1; $position <= 11; $position++) {
                $field = 'filter_' . $position;
                $names = $this->splitValues($data[$field]);
                $filterNames[$position] = $names;
                // Blank filter cell is deliberately a no-op; it does not invalidate the question.
                if (!$names) continue;
                $ids = $this->resolveFilterOptions($filterIds[$position - 1], $names, $line, $field, $errors);
                $resolvedFilters = array_merge($resolvedFilters, $ids);
            }
            $resolvedFilters = array_values(array_unique($resolvedFilters));

            if ($data['type'] === 'MCQ') {
                foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $field) {
                    if ($data[$field] === '') $errors[] = strtoupper($field) . ' is required for MCQ';
                }
                $correct = strtoupper($data['correct_answer']);
                if (!in_array($correct, ['A', 'B', 'C', 'D', '1', '2', '3', '4'], true)) $errors[] = 'correct_answer must be A/B/C/D or 1/2/3/4 for MCQ';
                $data['correct_answer'] = $correct;
            } elseif ($data['type'] === 'Written') {
                if (trim(strip_tags($data['answer'])) === '') $errors[] = 'answer is required for Written questions';
            } elseif ($data['type'] === 'Video') {
                if (!in_array($data['url_type'], ['Youtube', 'Google Drive'], true)) $errors[] = 'url_type must be Youtube or Google Drive';
                if (!filter_var($data['video_url'], FILTER_VALIDATE_URL)) $errors[] = 'A valid video_url is required for Video questions';
                if ($data['video_url'] && !$this->extractVideoId($data['video_url'])) $errors[] = 'video_url does not contain a supported YouTube or Google Drive video ID';
            }

            $titleKey = mb_strtolower(trim(strip_tags($data['title'])), 'UTF-8');
            $duplicateKey = $data['type'] . '|' . $titleKey;
            if ($titleKey !== '' && isset($seen[$duplicateKey])) $errors[] = 'Duplicate question in this CSV (row ' . $seen[$duplicateKey] . ')';
            if ($titleKey !== '') $seen[$duplicateKey] = $line;
            if ($data['title'] !== '' && Question::where('type', $data['type'])->where('title', $data['title'])->exists()) $errors[] = 'Question already exists in database';

            $labels = $this->splitValues($data['labels']);
            // Match Add Question's Create Labels behaviour: combine Sub-Source (stage 9) and Exam Year (stage 10).
            $sourceNames = $filterNames[9] ?? [];
            $examNames = $filterNames[10] ?? [];
            if ($sourceNames || $examNames) {
                foreach (($sourceNames ?: ['']) as $sourceName) {
                    foreach (($examNames ?: ['']) as $examName) {
                        $label = trim($sourceName . ' ' . $examName);
                        if ($label !== '') $labels[] = $label;
                    }
                }
            }
            $labels = array_values(array_unique(array_filter(array_map('trim', $labels))));
            foreach ($labels as $label) if (mb_strlen($label) > 255) $errors[] = 'Each label must be 255 characters or fewer';

            $data['_resolved'] = [
                'relations' => $resolvedRelations,
                'filter_ids' => $resolvedFilters,
                'labels' => $labels,
                'filter_names' => $filterNames,
            ];
            $rows[] = ['line' => $line, 'data' => $data, 'errors' => array_values(array_unique($errors))];
        }
        fclose($handle);

        if (!$rows) return back()->withErrors(['csv' => 'CSV has no question rows.']);
        $preview = [
            'token' => (string) Str::uuid(),
            'created_at' => time(),
            'rows' => $rows,
            'valid_count' => count(array_filter($rows, fn ($row) => !$row['errors'])),
            'invalid_count' => count(array_filter($rows, fn ($row) => (bool) $row['errors'])),
        ];
        session([self::SESSION_KEY => $preview]);
        session()->forget('lebd04_csv_import_report');
        return redirect()->route('admin.question-csv.index');
    }

    public function import(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $preview = session(self::SESSION_KEY);
        if (!$preview || !hash_equals($preview['token'], $request->input('token')) || time() - $preview['created_at'] > 3600) {
            return back()->withErrors(['token' => 'Preview expired. Upload the CSV again.']);
        }
        session()->forget(self::SESSION_KEY);
        $result = ['created' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($preview['rows'] as $row) {
            if ($row['errors']) {
                $result['skipped']++;
                foreach ($row['errors'] as $error) $result['errors'][] = 'CSV row ' . $row['line'] . ': ' . $error;
                continue;
            }
            $data = $row['data'];
            $resolved = $data['_resolved'];
            try {
                DB::transaction(function () use ($data, $resolved) {
                    if (Question::where('type', $data['type'])->where('title', $data['title'])->exists()) {
                        throw new \RuntimeException('Duplicate question exists');
                    }
                    $now = now();
                    $videoId = $data['type'] === 'Video' ? $this->extractVideoId($data['video_url']) : null;
                    $questionId = DB::table('questions')->insertGetId([
                        'type' => $data['type'],
                        'title' => $data['title'],
                        'answer' => $data['type'] === 'Written' ? $data['answer'] : null,
                        'url_type' => $data['type'] === 'Video' ? $data['url_type'] : null,
                        'video' => $videoId,
                        'explanation' => $data['explanation'] !== '' ? $data['explanation'] : null,
                        'status' => 'Active',
                        'created_by' => Auth::id(),
                        'created_at' => $now,
                        'updated_at' => null,
                    ]);

                    if ($data['type'] === 'MCQ') {
                        $correctIndex = in_array($data['correct_answer'], ['A', 'B', 'C', 'D'], true)
                            ? ord($data['correct_answer']) - ord('A') : ((int) $data['correct_answer'] - 1);
                        foreach (['option_a', 'option_b', 'option_c', 'option_d'] as $index => $field) {
                            DB::table('mcq_items')->insert([
                                'question_id' => $questionId,
                                'item' => $data[$field],
                                'correct_answer' => $index === $correctIndex ? '1' : null,
                                'image' => null,
                                'image_style' => null,
                                'created_at' => $now,
                                'updated_at' => null,
                            ]);
                        }
                    }

                    foreach (self::RELATIONS as $field => [$table, $pivot, $pivotColumn]) {
                        foreach ($resolved['relations'][$field] as $foreignId) {
                            DB::table($pivot)->insert(['question_id' => $questionId, $pivotColumn => $foreignId]);
                        }
                    }
                    foreach ($resolved['filter_ids'] as $subFilterId) {
                        DB::table('question_sub_filter')->insert(['question_id' => $questionId, 'sub_filter_id' => $subFilterId]);
                    }
                    foreach ($resolved['labels'] as $label) {
                        DB::table('labels')->insert(['question_id' => $questionId, 'label' => $label, 'updated_at' => null]);
                    }
                });
                $result['created']++;
            } catch (Throwable $exception) {
                $result['skipped']++;
                $result['errors'][] = 'CSV row ' . $row['line'] . ': ' . $exception->getMessage();
            }
        }

        session()->flash('lebd04_csv_import_report', $result);
        return redirect()->route('admin.question-csv.index');
    }

    private function splitValues(?string $value): array
    {
        if ($value === null || trim($value) === '') return [];
        return array_values(array_unique(array_filter(array_map('trim', explode('|', $value)), fn ($v) => $v !== '')));
    }

    private function resolveNamedRows(string $table, array $names, int $line, string $field, array &$errors): array
    {
        $ids = [];
        foreach ($names as $name) {
            $matches = DB::table($table)->where('status', 'Active')->whereRaw('LOWER(name) = ?', [mb_strtolower($name, 'UTF-8')])->pluck('id')->all();
            if (count($matches) !== 1) {
                $errors[] = count($matches) === 0
                    ? "{$field}: '{$name}' was not found in {$table}"
                    : "{$field}: '{$name}' is ambiguous in {$table}; use an exact unique name";
                continue;
            }
            $ids[] = (int) $matches[0];
        }
        return array_values(array_unique($ids));
    }

    private function resolveFilterOptions(int $filterId, array $names, int $line, string $field, array &$errors): array
    {
        $ids = [];
        foreach ($names as $name) {
            $matches = DB::table('sub_filters')
                ->where('filter_id', $filterId)
                ->where('status', 'Active')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name, 'UTF-8')])
                ->pluck('id')->all();
            if (count($matches) !== 1) {
                $errors[] = count($matches) === 0
                    ? "{$field}: option '{$name}' was not found in the corresponding active filter"
                    : "{$field}: option '{$name}' is ambiguous in the corresponding filter";
                continue;
            }
            $ids[] = (int) $matches[0];
        }
        return array_values(array_unique($ids));
    }

    private function extractVideoId(string $url): ?string
    {
        $source = new SourceCtrl();
        return $source->videoId($url);
    }
}
