<?php

namespace App\Services;

use App\Models\Click;
use App\Models\Link;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    public function __construct(protected AnalyticsService $analyticsService)
    {
    }

    /**
     * Sanitize a cell to prevent CSV / Spreadsheet formula injection (DDE attacks).
     * Prefixes sensitive leading characters (=, +, -, @, tabs) with a single quote.
     */
    public function sanitizeCsvCell(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $firstChar = substr($value, 0, 1);
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Stream all matching click records as a sanitized CSV file.
     *
     * @param  array{period?: string, start_date?: string, end_date?: string, link_id?: int, include_bots?: bool}  $filters
     */
    public function streamClicksCsv(array $filters = []): StreamedResponse
    {
        $filename = 'clicks-report-' . now()->format('Y-m-d-His') . '.csv';

        $query = $this->analyticsService->buildQuery($filters)
            ->with(['link', 'utmParameter'])
            ->orderByDesc('clicked_at');

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Microsoft Excel compatibility
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // CSV Header Row
            fputcsv($handle, [
                'Click ID',
                'Timestamp (UTC)',
                'Link Title',
                'Short Slug',
                'Original URL',
                'Visitor Hash (HMAC)',
                'IP Hash (HMAC)',
                'Country Code',
                'Country Name',
                'Region',
                'City',
                'Device Type',
                'Browser',
                'Browser Version',
                'Operating System',
                'Referrer Domain',
                'Referrer URL',
                'Is Bot',
                'UTM Source',
                'UTM Medium',
                'UTM Campaign',
                'UTM Term',
                'UTM Content',
            ]);

            foreach ($query->cursor() as $click) {
                fputcsv($handle, [
                    $click->id,
                    $click->clicked_at ? $click->clicked_at->toIso8601String() : '',
                    $this->sanitizeCsvCell($click->link?->title ?? '[Deleted]'),
                    $this->sanitizeCsvCell($click->link?->slug ?? ''),
                    $this->sanitizeCsvCell($click->link?->original_url ?? ''),
                    $click->visitor_hash,
                    $click->ip_hash,
                    $click->country_code ?? '',
                    $this->sanitizeCsvCell($click->country_name ?? ''),
                    $this->sanitizeCsvCell($click->region ?? ''),
                    $this->sanitizeCsvCell($click->city ?? ''),
                    $click->device_type ?? 'unknown',
                    $this->sanitizeCsvCell($click->browser ?? 'unknown'),
                    $click->browser_version ?? '',
                    $this->sanitizeCsvCell($click->operating_system ?? 'unknown'),
                    $this->sanitizeCsvCell($click->referrer_domain ?? 'Direct'),
                    $this->sanitizeCsvCell($click->referrer_url ?? ''),
                    $click->is_bot ? '1' : '0',
                    $this->sanitizeCsvCell($click->utmParameter?->utm_source ?? ''),
                    $this->sanitizeCsvCell($click->utmParameter?->utm_medium ?? ''),
                    $this->sanitizeCsvCell($click->utmParameter?->utm_campaign ?? ''),
                    $this->sanitizeCsvCell($click->utmParameter?->utm_term ?? ''),
                    $this->sanitizeCsvCell($click->utmParameter?->utm_content ?? ''),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Stream links performance summary as a sanitized CSV file.
     */
    public function streamLinksCsv(): StreamedResponse
    {
        $filename = 'links-summary-' . now()->format('Y-m-d-His') . '.csv';

        $links = Link::with(['tags'])->withCount('clicks')->orderByDesc('id');

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($links) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'Link ID',
                'Title',
                'Slug',
                'Short URL',
                'Original Destination URL',
                'Status',
                'Total Clicks',
                'Tags',
                'Password Protected',
                'Created At',
                'Expires At',
            ]);

            foreach ($links->cursor() as $link) {
                fputcsv($handle, [
                    $link->id,
                    $this->sanitizeCsvCell($link->title),
                    $this->sanitizeCsvCell($link->slug),
                    url('/' . $link->slug),
                    $this->sanitizeCsvCell($link->original_url),
                    $link->status,
                    $link->total_clicks,
                    $this->sanitizeCsvCell($link->tags->pluck('name')->implode(', ')),
                    $link->isPasswordProtected() ? 'Yes' : 'No',
                    $link->created_at ? $link->created_at->toIso8601String() : '',
                    $link->expires_at ? $link->expires_at->toIso8601String() : 'Never',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
