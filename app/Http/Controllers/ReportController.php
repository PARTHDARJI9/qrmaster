<?php

namespace App\Http\Controllers;

use App\Models\Click;
use App\Models\Link;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reportService)
    {
    }

    /**
     * Display the reports export center.
     */
    public function index(Request $request): View
    {
        $links = Link::orderBy('title')->get(['id', 'title', 'slug']);
        $totalClicks = Click::count();
        $totalLinks = Link::count();

        return view('reports.index', compact('links', 'totalClicks', 'totalLinks'));
    }

    /**
     * Export raw clicks log as a streaming CSV.
     */
    public function exportClicks(Request $request): StreamedResponse
    {
        $filters = [
            'period' => $request->query('period', 'all'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
            'link_id' => $request->query('link_id') ? (int) $request->query('link_id') : null,
            'include_bots' => $request->boolean('include_bots', true),
        ];

        return $this->reportService->streamClicksCsv($filters);
    }

    /**
     * Export links summary as a streaming CSV.
     */
    public function exportLinks(): StreamedResponse
    {
        return $this->reportService->streamLinksCsv();
    }
}
