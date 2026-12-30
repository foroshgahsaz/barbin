@if (filament()->auth()->check())
    <label class="barbin-outlook-search">
        <span class="sr-only">جستجو</span>
        <input type="search" placeholder="جستجو" autocomplete="off" data-barbin-outlook-search />
    </label>
@endif
