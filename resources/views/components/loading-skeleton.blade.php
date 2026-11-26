@props([
    'type' => 'card',
    'lines' => 3,
])

<div {{ $attributes->merge(['class' => 'placeholder-glow']) }} aria-hidden="true">
    @if ($type === 'card')
        <div class="card p-4 border shadow-sm bg-white mb-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="placeholder col-4 bg-secondary rounded py-2"></span>
                <span class="placeholder col-2 bg-secondary rounded-pill py-2"></span>
            </div>
            @for ($i = 0; $i < $lines; $i++)
                <span class="placeholder col-{{ 12 - ($i * 2) }} bg-secondary opacity-50 rounded py-1 mb-2 d-block"></span>
            @endfor
        </div>
    @elseif ($type === 'table')
        <div class="table-responsive">
            <table class="table mb-0">
                <tbody>
                    @for ($r = 0; $r < $lines; $r++)
                        <tr>
                            <td><span class="placeholder col-3 bg-secondary rounded py-2 d-inline-block"></span></td>
                            <td><span class="placeholder col-6 bg-secondary opacity-75 rounded py-2 d-inline-block"></span></td>
                            <td><span class="placeholder col-2 bg-secondary opacity-50 rounded py-2 d-inline-block"></span></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    @else
        @for ($i = 0; $i < $lines; $i++)
            <span class="placeholder col-{{ 10 - ($i * 2) }} bg-secondary opacity-50 rounded py-1 mb-2 d-block"></span>
        @endfor
    @endif
</div>
