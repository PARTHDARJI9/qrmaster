@extends('layouts.app')

@section('title', 'Export & Print Center - ' . ($qrCode->title ?: 'QR Code'))

@section('content')
<div class="space-y-6" x-data="{
    activeTab: 'single',
    format: 'png',
    size: 'medium',
    customSize: 600,
    transparent: false,
    withLogo: true,
    withFrame: true,
    paperSize: 'a4',
    orientation: 'portrait',
    grid: '2x3',
    copies: 6,
    cutLines: true,
    showLabel: true,
    margin: 'standard',
    get downloadUrl() {
        let sz = this.size === 'custom' ? this.customSize : this.size;
        return `{{ route('qr.export.download', $qrCode) }}?format=${this.format}&size=${sz}&transparent=${this.transparent ? 1 : 0}&with_logo=${this.withLogo ? 1 : 0}&with_frame=${this.withFrame ? 1 : 0}`;
    },
    get printSheetUrl() {
        return `{{ route('qr.export.print-sheet', $qrCode) }}?paper_size=${this.paperSize}&orientation=${this.orientation}&grid=${this.grid}&copies=${this.copies}&cut_lines=${this.cutLines ? 1 : 0}&show_label=${this.showLabel ? 1 : 0}&margin=${this.margin}`;
    }
}">
    <!-- Header with Breadcrumbs & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-slate-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 transition">Dashboard</a>
                <span>&bull;</span>
                <a href="{{ route('qr.library') }}" class="hover:text-slate-800 transition">QR Library</a>
                <span>&bull;</span>
                <span class="text-slate-800 font-semibold">{{ Str::limit($qrCode->title ?: $qrCode->public_id, 30) }}</span>
            </div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Export & Print Center</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $qrCode->is_dynamic ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                    {{ $qrCode->is_dynamic ? 'Dynamic QR' : 'Static QR' }}
                </span>
            </div>
            <p class="text-sm text-slate-500 mt-0.5">Generate high-resolution image exports (PNG, SVG, JPG) and print-ready multi-QR sticker sheets.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('qr.analytics.show', $qrCode) }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                <svg class="w-4 h-4 mr-1 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                View Analytics
            </a>
            <a href="{{ route('qr.library') }}" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-lg text-slate-700 bg-white border border-slate-300 hover:bg-slate-50 shadow-sm transition">
                &larr; Back to Library
            </a>
        </div>
    </div>

    <!-- Mode Selector Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200">
        <button type="button" @click="activeTab = 'single'" :class="activeTab === 'single' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-3 px-4 border-b-2 text-sm flex items-center gap-2 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Single File Export (PNG, SVG, JPG, PDF)
        </button>
        <button type="button" @click="activeTab = 'sheet'" :class="activeTab === 'sheet' ? 'border-indigo-600 text-indigo-600 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-700'" class="py-3 px-4 border-b-2 text-sm flex items-center gap-2 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Multi-QR Print Sheet Studio (Stickers / Badges)
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Left Column: Live QR Preview & Specs (5 Cols) -->
        <div class="lg:col-span-5 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col items-center">
                <div class="w-full flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Live Preview</span>
                    <span class="text-xs font-medium text-slate-500">Design Preserved</span>
                </div>

                <div class="p-6 bg-slate-50/70 border border-slate-100 rounded-xl flex items-center justify-center max-w-full overflow-hidden shadow-inner">
                    <div class="w-64 h-64 flex items-center justify-center">
                        {!! $svgPreview !!}
                    </div>
                </div>

                <!-- Info Table -->
                <div class="w-full mt-6 space-y-2 text-xs">
                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500">Title</span>
                        <span class="font-medium text-slate-800">{{ $qrCode->title ?: 'Untitled' }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500">Public Identifier</span>
                        <span class="font-mono font-medium text-slate-800">{{ $qrCode->public_id }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500">Type</span>
                        <span class="font-medium text-slate-800 uppercase">{{ $qrCode->type }}</span>
                    </div>
                    @if($qrCode->is_dynamic)
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Short Redirect</span>
                            <a href="{{ $qrCode->short_url }}" target="_blank" class="font-mono text-indigo-600 hover:underline truncate max-w-[200px]">{{ $qrCode->short_url }}</a>
                        </div>
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Target Destination</span>
                            <span class="text-slate-700 truncate max-w-[200px]" title="{{ $qrCode->destination_url }}">{{ $qrCode->destination_url }}</span>
                        </div>
                    @else
                        <div class="flex justify-between py-1.5 border-b border-slate-100">
                            <span class="text-slate-500">Payload</span>
                            <span class="text-slate-700 truncate max-w-[200px]" title="{{ $qrCode->static_payload }}">{{ $qrCode->static_payload }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between py-1.5">
                        <span class="text-slate-500">Error Correction</span>
                        <span class="font-semibold text-slate-800">{{ $qrCode->design?->error_correction ?? 'M' }} {{ $qrCode->design?->logo_path ? '(Upgraded to H for Logo)' : '' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Settings & Download Controls (7 Cols) -->
        <div class="lg:col-span-7">
            <!-- TAB 1: Single File Export -->
            <div x-show="activeTab === 'single'" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
                <!-- Step 1: Format Selector -->
                <div>
                    <label class="block text-sm font-semibold text-slate-800 mb-2">Select Export Format</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <button type="button" @click="format = 'png'" :class="format === 'png' ? 'border-indigo-600 ring-2 ring-indigo-100 bg-indigo-50/40' : 'border-slate-200 hover:border-slate-300 bg-white'" class="p-3 text-left border rounded-xl transition flex flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">PNG</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">Raster</span>
                            </div>
                            <span class="text-[11px] text-slate-500 mt-1">High-Res, Alpha transparency</span>
                        </button>

                        <button type="button" @click="format = 'svg'" :class="format === 'svg' ? 'border-indigo-600 ring-2 ring-indigo-100 bg-indigo-50/40' : 'border-slate-200 hover:border-slate-300 bg-white'" class="p-3 text-left border rounded-xl transition flex flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">SVG</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold">Vector</span>
                            </div>
                            <span class="text-[11px] text-slate-500 mt-1">Infinitely scalable, print & web</span>
                        </button>

                        <button type="button" @click="format = 'jpg'" :class="format === 'jpg' ? 'border-indigo-600 ring-2 ring-indigo-100 bg-indigo-50/40' : 'border-slate-200 hover:border-slate-300 bg-white'" class="p-3 text-left border rounded-xl transition flex flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">JPG</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold">Raster</span>
                            </div>
                            <span class="text-[11px] text-slate-500 mt-1">Universal image, solid bg</span>
                        </button>

                        <button type="button" @click="format = 'pdf'" :class="format === 'pdf' ? 'border-indigo-600 ring-2 ring-indigo-100 bg-indigo-50/40' : 'border-slate-200 hover:border-slate-300 bg-white'" class="p-3 text-left border rounded-xl transition flex flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800">PDF</span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold">Document</span>
                            </div>
                            <span class="text-[11px] text-slate-500 mt-1">Single-page printable card</span>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Dimensions / Resolution (for PNG/JPG) -->
                <div x-show="format === 'png' || format === 'jpg'" class="space-y-3">
                    <label class="block text-sm font-semibold text-slate-800">Dimension & Resolution Preset</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="size" value="small" x-model="size" class="sr-only">
                            <div :class="size === 'small' ? 'border-indigo-600 bg-indigo-50/40 font-semibold text-indigo-900' : 'border-slate-200 text-slate-700 hover:bg-slate-50'" class="p-2.5 text-center border rounded-lg text-xs transition">
                                <div>Small</div>
                                <div class="text-[10px] text-slate-500 font-normal">300 × 300 px</div>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="size" value="medium" x-model="size" class="sr-only">
                            <div :class="size === 'medium' ? 'border-indigo-600 bg-indigo-50/40 font-semibold text-indigo-900' : 'border-slate-200 text-slate-700 hover:bg-slate-50'" class="p-2.5 text-center border rounded-lg text-xs transition">
                                <div>Medium</div>
                                <div class="text-[10px] text-slate-500 font-normal">600 × 600 px</div>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="size" value="large" x-model="size" class="sr-only">
                            <div :class="size === 'large' ? 'border-indigo-600 bg-indigo-50/40 font-semibold text-indigo-900' : 'border-slate-200 text-slate-700 hover:bg-slate-50'" class="p-2.5 text-center border rounded-lg text-xs transition">
                                <div>Large</div>
                                <div class="text-[10px] text-slate-500 font-normal">1200 × 1200 px</div>
                            </div>
                        </label>

                        <label class="cursor-pointer">
                            <input type="radio" name="size" value="print" x-model="size" class="sr-only">
                            <div :class="size === 'print' ? 'border-indigo-600 bg-indigo-50/40 font-semibold text-indigo-900' : 'border-slate-200 text-slate-700 hover:bg-slate-50'" class="p-2.5 text-center border rounded-lg text-xs transition">
                                <div>Print Ultra</div>
                                <div class="text-[10px] text-slate-500 font-normal">2400 px (300 DPI)</div>
                            </div>
                        </label>
                    </div>

                    <!-- Custom Dimension Slider -->
                    <div class="pt-2 flex items-center gap-3">
                        <label class="text-xs font-medium text-slate-600">Custom Size:</label>
                        <input type="range" min="100" max="3000" step="50" x-model="customSize" @input="size = 'custom'" class="w-48 h-2 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-indigo-600">
                        <span class="text-xs font-mono font-medium text-slate-800" x-text="`${customSize}px`"></span>
                    </div>
                </div>

                <!-- Step 3: Design Inclusions -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <label class="block text-sm font-semibold text-slate-800">Export Modifiers</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <label class="flex items-center gap-2.5 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs" :class="{'opacity-50 pointer-events-none': format !== 'png'}">
                            <input type="checkbox" x-model="transparent" :disabled="format !== 'png'" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="font-medium text-slate-800">Transparent BG</span>
                                <p class="text-[10px] text-slate-500">PNG only, removes background</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs">
                            <input type="checkbox" x-model="withLogo" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="font-medium text-slate-800">Include Logo</span>
                                <p class="text-[10px] text-slate-500">If center logo is configured</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-2.5 p-3 rounded-lg border border-slate-200 hover:bg-slate-50 cursor-pointer text-xs">
                            <input type="checkbox" x-model="withFrame" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <span class="font-medium text-slate-800">Include Frame</span>
                                <p class="text-[10px] text-slate-500">Preserve call-to-action banner</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Download Action Button -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <div class="text-xs text-slate-500">
                        Ready to download: <span class="font-semibold uppercase text-slate-800" x-text="format"></span>
                        <span x-show="format === 'png' || format === 'jpg'" x-text="` (${size === 'custom' ? customSize : size}px)`"></span>
                    </div>

                    <a :href="downloadUrl" class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm rounded-xl shadow-sm hover:shadow transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Download <span class="uppercase" x-text="format"></span> File</span>
                    </a>
                </div>
            </div>

            <!-- TAB 2: Multi-QR Print Sheet Studio -->
            <div x-show="activeTab === 'sheet'" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Multi-QR Print Sheet Builder</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Generate print-ready PDF sticker sheets, product labels, or table tent cards with customizable cut lines.</p>
                </div>

                <!-- Step 1: Paper Format & Orientation -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Paper Size</label>
                        <select x-model="paperSize" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="a4">A4 (210 × 297 mm)</option>
                            <option value="letter">US Letter (8.5 × 11 in)</option>
                            <option value="a5">A5 (148 × 210 mm)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Orientation</label>
                        <select x-model="orientation" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="portrait">Portrait</option>
                            <option value="landscape">Landscape</option>
                        </select>
                    </div>
                </div>

                <!-- Step 2: Grid Layout Presets -->
                <div class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Grid Layout & Sticker Density</label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        <button type="button" @click="grid = '1x1'; copies = 1;" :class="grid === '1x1' ? 'border-indigo-600 bg-indigo-50/50 font-semibold text-indigo-900' : 'border-slate-200 hover:bg-slate-50 text-slate-700'" class="p-2.5 text-center border rounded-lg text-xs transition">
                            <div class="font-bold">1 × 1</div>
                            <div class="text-[10px] text-slate-500">Poster / Stand</div>
                        </button>

                        <button type="button" @click="grid = '2x2'; copies = 4;" :class="grid === '2x2' ? 'border-indigo-600 bg-indigo-50/50 font-semibold text-indigo-900' : 'border-slate-200 hover:bg-slate-50 text-slate-700'" class="p-2.5 text-center border rounded-lg text-xs transition">
                            <div class="font-bold">2 × 2 (4/pg)</div>
                            <div class="text-[10px] text-slate-500">Table Tents</div>
                        </button>

                        <button type="button" @click="grid = '2x3'; copies = 6;" :class="grid === '2x3' ? 'border-indigo-600 bg-indigo-50/50 font-semibold text-indigo-900' : 'border-slate-200 hover:bg-slate-50 text-slate-700'" class="p-2.5 text-center border rounded-lg text-xs transition">
                            <div class="font-bold">2 × 3 (6/pg)</div>
                            <div class="text-[10px] text-slate-500">Badges / Inserts</div>
                        </button>

                        <button type="button" @click="grid = '3x4'; copies = 12;" :class="grid === '3x4' ? 'border-indigo-600 bg-indigo-50/50 font-semibold text-indigo-900' : 'border-slate-200 hover:bg-slate-50 text-slate-700'" class="p-2.5 text-center border rounded-lg text-xs transition">
                            <div class="font-bold">3 × 4 (12/pg)</div>
                            <div class="text-[10px] text-slate-500">Medium Stickers</div>
                        </button>

                        <button type="button" @click="grid = '4x6'; copies = 24;" :class="grid === '4x6' ? 'border-indigo-600 bg-indigo-50/50 font-semibold text-indigo-900' : 'border-slate-200 hover:bg-slate-50 text-slate-700'" class="p-2.5 text-center border rounded-lg text-xs transition">
                            <div class="font-bold">4 × 6 (24/pg)</div>
                            <div class="text-[10px] text-slate-500">Compact Stickers</div>
                        </button>
                    </div>
                </div>

                <!-- Step 3: Copies & Layout Options -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Total Copies</label>
                        <input type="number" min="1" max="96" x-model.number="copies" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <span class="text-[11px] text-slate-400 mt-1 block">Fills multiple pages if copies exceed single-page grid.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Page Margins</label>
                        <select x-model="margin" class="w-full text-xs rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="compact">Compact (6 mm)</option>
                            <option value="standard">Standard (10 mm)</option>
                            <option value="relaxed">Relaxed (16 mm)</option>
                        </select>
                    </div>
                </div>

                <!-- Step 4: Cut Lines & Labels Checkboxes -->
                <div class="flex flex-wrap items-center gap-6 pt-2">
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="cutLines" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Show Dashed Cut Lines</span>
                    </label>

                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="showLabel" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Show Title & URL Below QR</span>
                    </label>
                </div>

                <!-- Print Sheet Actions -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" @click="window.open(printSheetUrl, '_blank')" class="inline-flex items-center gap-2 px-4 py-2 border border-slate-300 rounded-xl text-xs font-medium text-slate-700 bg-white hover:bg-slate-50 transition shadow-sm">
                        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Preview PDF Sheet</span>
                    </button>

                    <a :href="printSheetUrl" class="inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-medium text-sm rounded-xl shadow-sm hover:shadow transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Download Print Sheet (PDF)</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
