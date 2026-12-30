@if (filament()->auth()->check())
    <div class="barbin-outlook-search-wrap">
        <span class="barbin-outlook-search-icon" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="none">
                <circle cx="8.5" cy="8.5" r="5.2" stroke="currentColor" stroke-width="1.4"/>
                <path d="M12.4 12.4 17 17" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
            </svg>
        </span>
        <label class="barbin-outlook-search">
            <span class="sr-only">جستجو</span>
            <input type="search" placeholder="جستجو" autocomplete="off" data-barbin-outlook-search />
        </label>
    </div>
@endif
