<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Print Sheet - {{ $qrCode->title ?: $qrCode->public_id }}</title>
    <style>
        @page {
            size: {{ $paperSize }} {{ $orientation }};
            margin: {{ $margin === 'compact' ? '6mm' : ($margin === 'relaxed' ? '16mm' : '10mm') }};
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #0f172a;
        }
        .page {
            width: 100%;
            height: 100%;
            page-break-after: always;
        }
        .page:last-child {
            page-break-after: avoid;
        }
        .sheet-table {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .sheet-cell {
            text-align: {{ $alignment }};
            vertical-align: middle;
            padding: 6px;
            {{ $cutLines ? 'border: 1px dashed #94a3b8;' : 'border: none;' }}
        }
        .cell-content {
            display: block;
            margin: 0 auto;
            text-align: {{ $alignment }};
        }
        .qr-svg-wrap {
            display: inline-block;
            margin: 0 auto;
        }
        .qr-svg-wrap svg {
            display: block;
            margin: 0 auto;
            width: 100%;
            max-width: {{ $grid['cols'] === 1 ? '380px' : ($grid['cols'] === 2 ? '220px' : ($grid['cols'] === 3 ? '140px' : '90px')) }};
            height: auto;
        }
        .cell-label {
            margin-top: 4px;
            font-size: {{ $grid['cols'] >= 4 ? '7px' : ($grid['cols'] === 3 ? '9px' : '11px') }};
            line-height: 1.2;
            color: #334155;
            word-break: break-all;
        }
        .cell-title {
            font-weight: 700;
            color: #0f172a;
        }
        .cell-sub {
            color: #64748b;
        }
    </style>
</head>
<body>
    @php
        $cols = $grid['cols'];
        $rows = $grid['rows'];
        $perPage = $grid['per_page'];
        $totalPages = (int) ceil($copies / $perPage);
        $renderedCount = 0;
    @endphp

    @for ($p = 0; $p < $totalPages; $p++)
        <div class="page">
            <table class="sheet-table">
                @for ($r = 0; $r < $rows; $r++)
                    <tr>
                        @for ($c = 0; $c < $cols; $c++)
                            <td class="sheet-cell">
                                @if ($renderedCount < $copies)
                                    <div class="cell-content">
                                        <div class="qr-svg-wrap">
                                            {!! $svg !!}
                                        </div>
                                        @if ($showLabel)
                                            <div class="cell-label">
                                                <div class="cell-title">{{ Str::limit($qrCode->title ?: 'QRMASTER', 28) }}</div>
                                                @if ($qrCode->is_dynamic)
                                                    <div class="cell-sub">{{ $qrCode->short_url }}</div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                    @php $renderedCount++; @endphp
                                @else
                                    <div style="visibility: hidden;">&nbsp;</div>
                                @endif
                            </td>
                        @endfor
                    </tr>
                @endfor
            </table>
        </div>
    @endfor
</body>
</html>
