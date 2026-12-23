@php($logo=\App\Models\Setting\Setting::value('company_logo'))
@php($companyName=\App\Models\Setting\Setting::value('company_name','Sales Portal'))
<aside class="portal-sidebar">
    <a class="portal-brand" href="{{ route('admin.dashboard') }}">@if($logo)<img src="{{ asset($logo) }}" alt="{{ $companyName }}">@else{{ \Illuminate\Support\Str::limit($companyName,24) }}@endif</a>
    <nav class="sidebar-menu">
        <div class="sidebar-group" data-group="overview">
            <button type="button" class="sidebar-label">Overview<i class="ri-arrow-down-s-line chevron"></i></button>
            <div class="sidebar-group-body"><a class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}"><i class="ri-dashboard-line"></i>Dashboard</a></div>
        </div>
        @foreach(\App\Support\AdminMenu::sidebar(auth()->user()) as $group => $blocks)
        <div class="sidebar-group" data-group="{{ $group }}">
            <button type="button" class="sidebar-label">{{ \App\Support\AdminMenu::GROUPS[$group] }}<i class="ri-arrow-down-s-line chevron"></i></button>
            <div class="sidebar-group-body">
                @foreach($blocks as $block)
                    @if($sub = \App\Support\AdminMenu::SUBMENUS[$block['sub']] ?? null)<details class="sidebar-sub" open><summary><i class="{{ $sub['icon'] }}"></i>{{ $sub['label'] }}<i class="ri-arrow-down-s-line chevron"></i></summary>@endif
                    @foreach($block['items'] as $item)
                        <a class="{{ request()->routeIs(...($item['active'] ?? $item['routes']))?'active':'' }}" href="{{ route($item['route']) }}"><i class="{{ $item['icon'] }}"></i>{{ $item['label'] }}</a>
                    @endforeach
                    @if($sub)</details>@endif
                @endforeach
            </div>
        </div>
        @endforeach
    </nav>
</aside>
