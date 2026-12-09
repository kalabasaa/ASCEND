@props(['title' => 'Sales overview', 'subtitle' => null, 'data' => [], 'prefix' => '₱'])

@php
    $max = count($data) ? max(max($data), 1) : 1;
    $total = collect($data)->sum();
    $description = collect($data)
        ->map(fn ($value, $label) => $label.': '.$prefix.number_format($value, 2))
        ->implode(', ');
@endphp

<div class="info-card">
    <div class="bar-chart__header">
        <div>
            <div class="info-card__title">{{ $title }}</div>
            @if ($subtitle)
                <p class="bar-chart__subtitle">{{ $subtitle }}</p>
            @endif
        </div>
        @if ($total > 0)
            <div class="bar-chart__total">{{ $prefix }}{{ number_format($total, 2) }}</div>
        @endif
    </div>

    @if (count($data))
        <div class="bar-chart" role="img" aria-label="{{ $title }}: {{ $description }}">
            @foreach ($data as $label => $value)
                @php
                    $height = $value > 0 ? max(round($value / $max * 100), 2) : 0;
                @endphp
                <div class="bar-chart__col" title="{{ $label }}: {{ $prefix }}{{ number_format($value, 2) }}">
                    <span class="bar-chart__value">{{ $prefix }}{{ number_format($value) }}</span>
                    <div class="bar-chart__track">
                        <div class="bar-chart__bar" style="height: {{ $height }}%"></div>
                    </div>
                    <span class="bar-chart__label">{{ $label }}</span>
                </div>
            @endforeach
        </div>
        @if ($total <= 0)
            <p class="bar-chart__note">{{ __('No completed sales in this period.') }}</p>
        @endif
    @else
        <p class="bar-chart__note">{{ __('No sales data is available.') }}</p>
    @endif
</div>