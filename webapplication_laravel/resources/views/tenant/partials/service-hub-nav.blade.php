@php
    $user = auth()->user();
    $isOwner = $user && $user->isBusinessOwner();
    $canManageServices = $isOwner || ($user && $user->hasPermission('manage_services'));
    $navTabs = [
        [
            'label' => 'Requests',
            'icon' => 'bi-inbox',
            'route' => 'tenant.service-requests.index',
            'active' => request()->routeIs('tenant.service-requests.*'),
        ],
    ];
    if ($canManageServices) {
        $navTabs[] = [
            'label' => 'All Services',
            'icon' => 'bi-sliders',
            'route' => 'tenant.services.index',
            'active' => request()->routeIs('tenant.services.*'),
        ];
        $navTabs[] = [
            'label' => 'Categories',
            'icon' => 'bi-collection',
            'route' => 'tenant.service-categories.index',
            'active' => request()->routeIs('tenant.service-categories.*'),
        ];
        $navTabs[] = [
            'label' => 'Tools',
            'icon' => 'bi-wrench-adjustable',
            'route' => 'tenant.branch-tools.index',
            'active' => request()->routeIs('tenant.branch-tools.index') || request()->routeIs('tenant.branch-tools.create') || request()->routeIs('tenant.branch-tools.edit'),
        ];
    }
@endphp

<style>
    .sf-service-hub-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 6px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.03);
    }
    .sf-service-hub-tab {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        transition: all 0.18s ease;
    }
    .sf-service-hub-tab i {
        font-size: 14px;
    }
    .sf-service-hub-tab:hover {
        color: #1264f4;
        background: #f5f8ff;
    }
    .sf-service-hub-tab.active {
        color: #ffffff;
        background: #1264f4;
        box-shadow: 0 2px 6px rgba(18, 100, 244, 0.25);
    }
    html[data-bs-theme="dark"] .sf-service-hub-tabs {
        background: #0b1329 !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-service-hub-tab {
        color: #94a3b8;
    }
    html[data-bs-theme="dark"] .sf-service-hub-tab:hover {
        color: #ffffff;
        background: #1e293b;
    }
    html[data-bs-theme="dark"] .sf-service-hub-tab.active {
        color: #ffffff;
        background: #1264f4;
    }
</style>

<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
    <div class="sf-service-hub-tabs">
        @foreach($navTabs as $tab)
            <a href="{{ route($tab['route']) }}" class="sf-service-hub-tab {{ $tab['active'] ? 'active' : '' }}">
                <i class="bi {{ $tab['icon'] }}"></i>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>

