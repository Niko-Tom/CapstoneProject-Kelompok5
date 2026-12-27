@php
    $pickerId = $pickerId ?? 'pmCalendarPicker';
    $formId = $formId ?? '';
    $inputId = $inputId ?? '';
    $selectedDate = $selectedDate ?? '';
    $displayLabel = $displayLabel ?? 'Pilih Tanggal';
    $prevUrl = $prevUrl ?? '#';
    $nextUrl = $nextUrl ?? '#';
    $allDatesUrl = $allDatesUrl ?? null;
    $activeDates = $activeDates ?? [];
    $sizeClass = ($size ?? 'md') === 'sm' ? 'pm-cal-pill--sm' : '';
    $todayStr = now()->toDateString();
    $yesterdayStr = now()->subDay()->toDateString();
@endphp

<div
    class="pm-cal-wrap"
    id="{{ $pickerId }}"
    data-pm-calendar
    data-form-id="{{ $formId }}"
    data-input-id="{{ $inputId }}"
    data-selected-date="{{ $selectedDate }}"
    data-today-date="{{ $todayStr }}"
    data-yesterday-date="{{ $yesterdayStr }}"
    data-active-dates='@json(array_values($activeDates))'
>
    <div class="pm-cal-pill {{ $sizeClass }}" aria-label="Navigasi tanggal kalender">
        <a
            href="{{ $prevUrl }}"
            class="pm-cal-step-btn"
            title="Mundur 1 hari"
            aria-label="Mundur 1 hari"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </a>

        <button
            type="button"
            class="pm-cal-trigger"
            aria-expanded="false"
            aria-haspopup="dialog"
            title="Buka kalender untuk memilih tanggal"
            data-cal-trigger
        >
            <svg class="pm-cal-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span class="pm-cal-trigger-text">{{ $displayLabel }}</span>
            <svg class="pm-cal-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <a
            href="{{ $nextUrl }}"
            class="pm-cal-step-btn"
            title="Maju 1 hari"
            aria-label="Maju 1 hari"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </a>
    </div>

    <div class="pm-cal-popover" role="dialog" aria-label="Pilih tanggal di kalender" data-cal-popover>
        <div class="pm-cal-head">
            <button type="button" class="pm-cal-nav-btn" title="Bulan sebelumnya" aria-label="Bulan sebelumnya" data-cal-prev-month>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </button>

            <div class="pm-cal-selects">
                <select class="pm-cal-select" aria-label="Pilih bulan" data-cal-month-select></select>
                <select class="pm-cal-select pm-cal-select--year" aria-label="Pilih tahun" data-cal-year-select></select>
            </div>

            <button type="button" class="pm-cal-nav-btn" title="Bulan berikutnya" aria-label="Bulan berikutnya" data-cal-next-month>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>

        <div class="pm-cal-weekdays" aria-hidden="true">
            <span>Sen</span>
            <span>Sel</span>
            <span>Rab</span>
            <span>Kam</span>
            <span>Jum</span>
            <span>Sab</span>
            <span>Min</span>
        </div>

        <div class="pm-cal-grid" data-cal-grid></div>

        <div class="pm-cal-foot">
            <span class="pm-cal-legend">
                <span class="pm-cal-legend-dot"></span>
                <span>Ada produksi</span>
            </span>

            <div class="pm-cal-quick-actions">
                <button type="button" class="pm-cal-quick-btn" data-cal-quick-date="{{ $yesterdayStr }}">Kemarin</button>
                <button type="button" class="pm-cal-quick-btn pm-cal-quick-btn--primary" data-cal-quick-date="{{ $todayStr }}">Hari Ini</button>
                @if(! empty($allDatesUrl))
                    <a href="{{ $allDatesUrl }}" class="pm-cal-quick-btn">Semua</a>
                @endif
            </div>
        </div>
    </div>
</div>
