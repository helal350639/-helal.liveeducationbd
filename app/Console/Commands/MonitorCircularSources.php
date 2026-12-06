<?php

namespace App\Console\Commands;

use App\Models\CircularSource;
use App\Models\CircularMonitorItem;
use App\Models\CircularMonitorSetting;
use App\Models\Circular;
use App\Models\CircularUpdate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MonitorCircularSources extends Command
{
    protected $signature = 'circulars:monitor {--source= : Check one source ID}';
    protected $description = 'Check configured government RSS/Atom feeds and HTML notice tables';

    public function handle()
    {
        $query = CircularSource::where('is_active', true);
        if ($this->option('source')) {
            $query->whereKey((int) $this->option('source'));
        } else {
            $query->where(function ($q) {
                $q->whereNull('last_checked_at')
                  ->orWhereRaw('last_checked_at <= DATE_SUB(NOW(), INTERVAL check_interval_minutes MINUTE)');
            });
        }

        $sources = $query->get();
        foreach ($sources as $source) {
            $this->checkSource($source);
        }

        $this->info('Checked '.$sources->count().' source(s).');
        return self::SUCCESS;
    }

    private function checkSource(CircularSource $source): void
    {
        try {
            $url = in_array($source->parser_type, ['html_table', 'teletalk_directory', 'alljobs_cards'], true)
                ? $source->website_url
                : $source->feed_url;
            $this->assertPublicHttpUrl($url);

            $httpClient = Http::timeout(25)->withHeaders([
                'User-Agent' => 'LiveEducationBD-CircularMonitor/1.1 (+official-notice-monitor)',
                'Accept' => in_array($source->parser_type, ['html_table', 'teletalk_directory', 'alljobs_cards'], true)
                    ? 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'
                    : 'application/rss+xml, application/atom+xml, application/xml, text/xml, */*',
            ]);

            // Use a dedicated CA bundle only for Teletalk-owned hosts.
            // TLS verification remains enabled; never set verify=false here.
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $isTeletalkHost = $host === 'teletalk.com.bd'
                || str_ends_with($host, '.teletalk.com.bd');

            if ($isTeletalkHost) {
                $teletalkCaBundle = config('services.teletalk_ca_bundle');
                if (!$teletalkCaBundle || !is_file($teletalkCaBundle) || !is_readable($teletalkCaBundle)) {
                    throw new \RuntimeException(
                        'Teletalk CA bundle is missing or unreadable. Configure TELETALK_CA_BUNDLE in .env.'
                    );
                }
                $httpClient = $httpClient->withOptions(['verify' => $teletalkCaBundle]);
            }

            $response = $httpClient->get($url);

            if (!$response->successful()) {
                throw new \RuntimeException('Source returned HTTP '.$response->status());
            }

            $body = $response->body();
            if (strlen($body) > 5 * 1024 * 1024) {
                throw new \RuntimeException('Source response exceeded 5 MB limit.');
            }

            $entries = $source->parser_type === 'alljobs_cards'
                ? $this->parseAlljobsCards($body, $url)
                : ($source->parser_type === 'teletalk_directory'
                    ? $this->parseTeletalkDirectory($body, $url)
                    : ($source->parser_type === 'html_table'
                    ? $this->parseHtmlTable($source, $body, $url)
                        : $this->parseFeed($body)));

            $newCount = 0;
            foreach ($entries as $entry) {
                $title = trim(strip_tags($entry['title'] ?? ''));
                $itemUrl = trim($entry['url'] ?? '');
                if ($title === '' || !$this->isHttpUrl($itemUrl)) {
                    continue;
                }

                $guid = trim($entry['guid'] ?? '') ?: $itemUrl;
                $published = null;
                if (!empty($entry['date'])) {
                    try {
                        $published = \Carbon\Carbon::parse($entry['date']);
                    } catch (\Throwable $ignored) {
                        $published = null;
                    }
                }

                $item = CircularMonitorItem::firstOrCreate(
                    ['source_id' => $source->id, 'guid' => mb_substr($guid, 0, 190)],
                    [
                        'title' => mb_substr($title, 0, 255),
                        'item_url' => $itemUrl,
                        'summary' => mb_substr(trim(strip_tags($entry['summary'] ?? '')), 0, 10000),
                        'published_at' => $published,
                        'review_status' => 'Pending',
                        'checked_at' => now(),
                    ]
                );
                if ($item->wasRecentlyCreated) {
                    $newCount++;
                    $this->attemptAutomaticPublish($item, $source);
                }
            }

            $source->last_checked_at = now();
            $source->last_status = 'Success';
            $source->last_error = $entries
                ? null
                : 'The page was fetched, but no matching notice rows were found. Check the XPath settings.';
            $source->save();

            $this->line($source->institution_name.': '.$newCount.' new item(s) detected from '.$source->parser_type.'.');
        } catch (\Throwable $e) {
            $source->last_checked_at = now();
            $source->last_status = 'Error';
            $source->last_error = mb_substr($e->getMessage(), 0, 1000);
            $source->save();

            Log::warning('Circular source monitor failed', [
                'source_id' => $source->id,
                'error' => $e->getMessage(),
            ]);
            $this->error($source->institution_name.': '.$e->getMessage());
        }
    }

    private function attemptAutomaticPublish(CircularMonitorItem $item, CircularSource $source): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('circular_monitor_settings')) return;
            $settings = CircularMonitorSetting::current();
            if ($settings->mode !== 'verified') return; // manual is the safe default; 
            $summary = (string) $item->summary;
            $title = (string) $item->title;
            $url = (string) $item->item_url;
            if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) return;

            // Auto-link an update only when the existing recruitment is a clear institution match.
            $institution = null;
            if (preg_match('/Organization:\\s*(.*?)\\s*\\|/', $summary, $m)) $institution = trim($m[1]);
            $existing = null;
            if ($institution) {
                $existing = Circular::where('admit_to', $institution)->orderByDesc('id')->first();
            }
            $lower = mb_strtolower($title.' '.$summary);
            $updateType = null;
            if (preg_match('/admit.?card|প্রবেশপত্র/u', $lower)) $updateType = 'admit_card';
            elseif (preg_match('/viva|oral|practical|মৌখিক/u', $lower)) $updateType = 'viva_date';
            elseif (preg_match('/final result|চূড়ান্ত ফল|চূড়ান্ত ফল/u', $lower)) $updateType = 'final_result';
            elseif (preg_match('/exam result|written result|ফলাফল/u', $lower)) $updateType = 'exam_result';
            elseif (preg_match('/exam date|exam schedule|পরীক্ষার তারিখ/u', $lower)) $updateType = 'exam_date';

            if ($existing && $updateType) {
                $isExam = in_array($updateType, ['exam_date', 'admit_card', 'exam_result'], true);
                $isVivaResult = in_array($updateType, ['viva_date', 'final_result'], true);
                if (($isExam && !$settings->auto_exam_admit) || ($isVivaResult && !$settings->auto_viva_result)) return;
                DB::transaction(function () use ($item, $existing, $updateType, $summary) {
                    $locked = CircularMonitorItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
                    if ($locked->review_status !== 'Pending') return;
                    $update = CircularUpdate::create([
                        'circular_id' => $existing->id,
                        'update_type' => $updateType,
                        'title' => $item->title,
                        'description' => $summary,
                        'event_date' => null,
                        'published_at' => optional($item->published_at)->toDateString() ?: now()->toDateString(),
                        'source_url' => $item->item_url,
                        'pdf_url' => null,
                        'status' => 'Published',
                        'created_by' => null,
                    ]);
                    $locked->linked_circular_id = $existing->id;
                    $locked->circular_update_id = $update->id;
                    $locked->review_status = 'Published';
                    $locked->reviewed_at = now();
                    $locked->review_note = 'Automatically published: verified official source and exact institution match.';
                    $locked->save();
                });
                if ($settings->notify_admin) $this->notifyAdmins($title, $url, 'Existing recruitment update');
                return;
            }

            // New recruitment notices must go to Admin Preview so an Admin can
            // select the correct existing Bengali Recruitment Category before publishing.
            // Do not guess a category or auto-publish a new circular.
            if ($source->parser_type === 'teletalk_directory') {
                Log::info('New Teletalk recruitment notice requires Admin category selection', [
                    'item_id' => $item->id,
                    'source_id' => $source->id,
                ]);
            }
            return;
        } catch (\Throwable $e) {
            Log::warning('Circular auto-publish skipped; item remains available for Admin Review', [
                'item_id' => $item->id,
                'source_id' => $source->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function notifyAdmins(string $title, string $url, string $kind): void
    {
        try {
            $admins = User::whereHas('roles', function ($q) { $q->whereIn('name', ['SuperAdmin', 'Admin']); })
                ->whereNotNull('email')->pluck('email')->filter()->unique();
            foreach ($admins as $email) {
                Mail::raw("A government circular notice was automatically published in LiveEducationBD.\\n\\nType: {$kind}\\nTitle: {$title}\\nOfficial source: {$url}", function ($message) use ($email) {
                    $message->to($email)->subject('LiveEducationBD – Circular automatically published');
                });
            }
        } catch (\Throwable $e) {
            Log::warning('Automatic circular publication email notification failed', ['error' => $e->getMessage()]);
        }
    }

    private function parseFeed(string $xmlText): array
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlText, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if (!$xml) {
            throw new \RuntimeException('The URL did not return a valid RSS/Atom XML feed.');
        }

        $entries = [];
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                $entries[] = [
                    'guid' => (string) ($item->guid ?: $item->link),
                    'title' => (string) $item->title,
                    'url' => (string) $item->link,
                    'summary' => (string) ($item->description ?? ''),
                    'date' => (string) ($item->pubDate ?? ''),
                ];
            }
        } elseif (isset($xml->entry)) {
            foreach ($xml->entry as $item) {
                $link = '';
                foreach ($item->link as $linkNode) {
                    $attrs = $linkNode->attributes();
                    if ((string) ($attrs['rel'] ?? 'alternate') === 'alternate') {
                        $link = (string) ($attrs['href'] ?? '');
                        break;
                    }
                }
                $entries[] = [
                    'guid' => (string) ($item->id ?: $link),
                    'title' => (string) $item->title,
                    'url' => $link,
                    'summary' => (string) ($item->summary ?? $item->content ?? ''),
                    'date' => (string) ($item->published ?? $item->updated ?? ''),
                ];
            }
        }

        return $entries;
    }



    private function parseAlljobsCards(string $html, string $baseUrl): array
    {
        if (!class_exists(\DOMDocument::class)) {
            throw new \RuntimeException('PHP DOM extension is required for Alljobs monitoring.');
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        // Alljobs renders the action as a button-like control on some pages,
        // not consistently as an <a>. Inspect anchors, buttons and JS-backed
        // clickable elements instead of assuming the element type.
        $controls = $xpath->query('//*[self::a or self::button or @role="button" or @onclick or @data-href or @href]');
        if (!$controls) {
            throw new \RuntimeException('Could not inspect clickable notice controls on the Alljobs page.');
        }

        $entries = [];
        $seen = [];
        foreach ($controls as $control) {
            $label = trim(preg_replace('/\\s+/u', ' ', $control->textContent));
            if (stripos($label, 'view notice') === false) {
                continue;
            }

            $href = trim((string) $control->getAttribute('href'));
            if ($href === '') {
                $href = trim((string) $control->getAttribute('data-href'));
            }
            if ($href === '' && $control->hasAttribute('onclick')) {
                $onclick = $control->getAttribute('onclick');
                if (preg_match('/(?:window\\.open|location(?:\\.href)?|window\\.location(?:\\.href)?)\\s*\\(?\\s*[\'\\"]([^\'\\"]+)[\'\\"]/i', $onclick, $match)) {
                    $href = $match[1];
                }
            }
            if ($href === '' && $control->parentNode instanceof \DOMElement && strtolower($control->parentNode->tagName) === 'a') {
                $href = trim($control->parentNode->getAttribute('href'));
            }

            // Find the smallest ancestor that looks like one notice card.
            $card = $control;
            $cardText = '';
            $title = '';
            $institution = '';
            for ($level = 0; $level < 8 && $card->parentNode; $level++) {
                $card = $card->parentNode;
                if (!$card instanceof \DOMElement) {
                    continue;
                }
                $candidateText = trim(preg_replace('/\\s+/u', ' ', $card->textContent));
                $headings = $xpath->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6', $card);
                $candidateTitle = ($headings && $headings->length)
                    ? trim($headings->item(0)->textContent)
                    : '';
                if ($candidateTitle !== '' && (stripos($candidateText, 'Published Date') !== false || mb_strlen($candidateText) < 1800)) {
                    $cardText = $candidateText;
                    $title = $candidateTitle;
                    if ($headings->length > 1) {
                        $institution = trim($headings->item(1)->textContent);
                    }
                    if (stripos($candidateText, 'Published Date') !== false) {
                        break;
                    }
                }
            }

            if ($href === '') {
                continue;
            }
            $itemUrl = $this->absoluteUrl($baseUrl, $href);
            if (!$itemUrl || isset($seen[$itemUrl])) {
                continue;
            }
            $seen[$itemUrl] = true;

            if ($title === '') {
                // Some card layouts use a title link rather than heading tags.
                $title = $label;
                if ($control->parentNode instanceof \DOMElement) {
                    $parentText = trim(preg_replace('/\\s+/u', ' ', $control->parentNode->textContent));
                    if ($parentText !== '' && stripos($parentText, 'Published Date') === false) {
                        $title = $parentText;
                    }
                }
            }
            if ($title === '' || stripos($title, 'view notice') !== false) {
                continue;
            }

            $date = '';
            if (preg_match('/Published Date\\s*:\\s*(\\d{4}-\\d{2}-\\d{2})/i', $cardText, $match)) {
                $date = $match[1];
            }

            $entries[] = [
                'guid' => $itemUrl,
                'title' => $title,
                'url' => $itemUrl,
                'summary' => ($institution !== '' ? 'Institution: '.$institution.' | ' : '')
                    .'Source page: '.$baseUrl.' | '.$cardText,
                'date' => $date,
            ];
        }

        return $entries;
    }

    private function parseTeletalkDirectory(string $html, string $baseUrl): array
    {
        if (!class_exists(\DOMDocument::class)) {
            throw new \RuntimeException('PHP DOM extension is required for Teletalk directory monitoring.');
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);

        // Current Teletalk live-jobs directory columns:
        // Logo | Organization Name | Short Name | Start Date | End Date | Status | Weblink
        $rows = $xpath->query('//table//tr[td]');
        if (!$rows) {
            throw new \RuntimeException('Could not read the Teletalk jobs directory table.');
        }

        $entries = [];
        foreach ($rows as $row) {
            $cells = $xpath->query('./td', $row);
            if (!$cells || $cells->length < 7) {
                continue;
            }

            $organization = trim($cells->item(1)->textContent);
            $shortName = trim($cells->item(2)->textContent);
            $startDate = trim($cells->item(3)->textContent);
            $endDate = trim($cells->item(4)->textContent);
            $status = trim($cells->item(5)->textContent);
            $links = $xpath->query('./a/@href | ./td[7]//a/@href', $row);

            if (!$links || !$links->length || $organization === '') {
                continue;
            }

            $itemUrl = $this->absoluteUrl($baseUrl, $links->item(0)->value);
            if (!$itemUrl) {
                continue;
            }

            $entries[] = [
                'guid' => $itemUrl,
                'title' => $organization.' — Government Recruitment',
                'url' => $itemUrl,
                'summary' => 'Organization: '.$organization
                    .' | Short Name: '.$shortName
                    .' | Application Start: '.$startDate
                    .' | Application End: '.$endDate
                    .' | Current Status: '.$status,
                'date' => $startDate,
            ];
        }

        return $entries;
    }

    private function parseHtmlTable(CircularSource $source, string $html, string $baseUrl): array
    {
        if (!class_exists(\DOMDocument::class)) {
            throw new \RuntimeException('PHP DOM extension is required for HTML table monitoring.');
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($dom);
        $rowQuery = trim((string) $source->item_xpath) ?: '//table//tr[td]';
        $titleQuery = trim((string) $source->title_xpath) ?: './td[2]';
        $linkQuery = trim((string) $source->link_xpath) ?: './td[last()]//a/@href';
        $dateQuery = trim((string) $source->date_xpath) ?: './td[6]';
        $summaryQuery = trim((string) $source->summary_xpath);

        $rows = $xpath->query($rowQuery);
        if ($rows === false) {
            throw new \RuntimeException('Invalid Notice Row XPath.');
        }

        $entries = [];
        foreach ($rows as $row) {
            $titleNodes = $xpath->query($titleQuery, $row);
            $linkNodes = $xpath->query($linkQuery, $row);
            if (!$titleNodes || !$titleNodes->length || !$linkNodes || !$linkNodes->length) {
                continue;
            }

            $title = trim($titleNodes->item(0)->textContent);
            $linkNode = $linkNodes->item(0);
            $href = $linkNode instanceof \DOMAttr ? $linkNode->value : trim($linkNode->textContent);
            $itemUrl = $this->absoluteUrl($baseUrl, $href);
            if ($title === '' || !$itemUrl) {
                continue;
            }

            $date = '';
            if ($dateQuery !== '') {
                $dateNodes = $xpath->query($dateQuery, $row);
                if ($dateNodes && $dateNodes->length) {
                    $date = trim($dateNodes->item(0)->textContent);
                }
            }

            $summary = '';
            if ($summaryQuery !== '') {
                $summaryNodes = $xpath->query($summaryQuery, $row);
                if ($summaryNodes && $summaryNodes->length) {
                    $summary = trim($summaryNodes->item(0)->textContent);
                }
            }

            $entries[] = [
                'guid' => $itemUrl,
                'title' => $title,
                'url' => $itemUrl,
                'summary' => $summary,
                'date' => $date,
            ];
        }

        return $entries;
    }

    private function absoluteUrl(string $baseUrl, string $href): ?string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($href === '' || str_starts_with($href, 'javascript:') || str_starts_with($href, '#')) {
            return null;
        }
        if (preg_match('#^https?://#i', $href)) {
            return $this->isHttpUrl($href) ? $href : null;
        }

        $base = parse_url($baseUrl);
        if (!$base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }
        $origin = $base['scheme'].'://'.$base['host'].(isset($base['port']) ? ':'.$base['port'] : '');
        if (str_starts_with($href, '//')) {
            return $base['scheme'].':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $origin.$href;
        }

        $path = $base['path'] ?? '/';
        $directory = rtrim(substr($path, 0, strrpos($path, '/') !== false ? strrpos($path, '/') + 1 : 0), '/');
        return $origin.$directory.'/'.$href;
    }

    private function isHttpUrl(string $url): bool
    {
        $parts = parse_url($url);
        return $parts
            && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            && !empty($parts['host']);
    }

    private function assertPublicHttpUrl(?string $url): void
    {
        if (!$url || !$this->isHttpUrl($url)) {
            throw new \RuntimeException('A valid HTTP/HTTPS monitoring URL is required.');
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === 'localhost' || str_ends_with($host, '.local')) {
            throw new \RuntimeException('Local or private monitoring hosts are not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)
            && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new \RuntimeException('Private IP monitoring hosts are not allowed.');
        }
    }
}
