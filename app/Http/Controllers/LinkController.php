<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLinkRequest;
use App\Http\Requests\UpdateLinkRequest;
use App\Models\Link;
use App\Models\LinkTag;
use App\Services\LinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LinkController extends Controller
{
    public function __construct(
        protected LinkService $linkService,
        protected \App\Services\AnalyticsService $analyticsService
    ) {
    }

    /**
     * Display a listing of short links with search, filters, and pagination.
     */
    public function index(Request $request): View
    {
        $links = $this->linkService->getFilteredLinks($request->all(), 15);
        $allTags = LinkTag::orderBy('name')->pluck('name');

        return view('links.index', compact('links', 'allTags'));
    }

    /**
     * Show the form for creating a new short link.
     */
    public function create(): View
    {
        $suggestedSlug = $this->linkService->generateUniqueSlug();

        return view('links.create', compact('suggestedSlug'));
    }

    /**
     * Store a newly created short link in storage.
     */
    public function store(StoreLinkRequest $request): RedirectResponse
    {
        $link = $this->linkService->createLink($request->validated(), $request->user());

        return redirect()->route('links.show', $link)
            ->with('success', "Short link '{$link->title}' created successfully.");
    }

    /**
     * Display the specified short link details and metrics overview.
     */
    public function show(Link $link): View
    {
        $link->load(['tags', 'user'])->loadCount('clicks');

        $summary = $this->analyticsService->getSummary([
            'link_id' => $link->id,
            'period' => '30d',
        ]);

        $timeseries = $this->analyticsService->getTimeSeries([
            'link_id' => $link->id,
            'period' => '30d',
        ]);

        $devices = $this->analyticsService->getDeviceBreakdown([
            'link_id' => $link->id,
            'period' => '30d',
        ]);

        $recentClicks = $this->analyticsService->getRecentClicks([
            'link_id' => $link->id,
            'include_bots' => true,
        ], 10);

        return view('links.show', compact('link', 'summary', 'timeseries', 'devices', 'recentClicks'));
    }

    /**
     * Show the form for editing the specified short link.
     */
    public function edit(Link $link): View
    {
        $link->load('tags');
        $tagsString = $link->tags->pluck('name')->implode(', ');

        return view('links.edit', compact('link', 'tagsString'));
    }

    /**
     * Update the specified short link in storage.
     */
    public function update(UpdateLinkRequest $request, Link $link): RedirectResponse
    {
        $this->linkService->updateLink($link, $request->validated());

        return redirect()->route('links.show', $link)
            ->with('success', "Short link '{$link->title}' updated successfully.");
    }

    /**
     * Remove the specified short link from storage.
     */
    public function destroy(Link $link): RedirectResponse
    {
        $title = $link->title;
        $this->linkService->deleteLink($link);

        return redirect()->route('links.index')
            ->with('success', "Short link '{$title}' has been deleted.");
    }
}
