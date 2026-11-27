<style>
    .mb-nav-wrapper {
        background: #131b2e;
        border: 1px solid #1e293b;
        border-radius: 12px;
        padding: 6px;
    }
    .mb-nav-link {
        font-weight: 700;
        padding: 10px 16px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        color: #94a3b8 !important;
        background: transparent;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .mb-nav-link i {
        color: #64748b;
        transition: color 0.2s ease;
    }
    .mb-nav-link:hover {
        color: #f8fafc !important;
        background: rgba(255, 255, 255, 0.05);
    }
    .mb-nav-link.active {
        background: #2563eb !important;
        color: #ffffff !important;
        box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
    }
    .mb-nav-link.active i {
        color: #ffffff !important;
    }

    /* Light Theme Adaptive Overrides */
    html[data-bs-theme="light"] .mb-nav-wrapper {
        background: #ffffff !important;
        border-color: #cbd5e1 !important;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }
    html[data-bs-theme="light"] .mb-nav-link {
        color: #475569 !important;
    }
    html[data-bs-theme="light"] .mb-nav-link i {
        color: #64748b;
    }
    html[data-bs-theme="light"] .mb-nav-link:hover {
        color: #0f172a !important;
        background: #f1f5f9;
    }
    html[data-bs-theme="light"] .mb-nav-link.active {
        background: #2563eb !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="light"] .mb-nav-link.active i {
        color: #ffffff !important;
    }
</style>

<div class="mb-nav-wrapper mb-4">
    <ul class="nav nav-pills nav-fill gap-2 border-0">
        <li class="nav-item">
            <a class="mb-nav-link {{ request()->routeIs('tenant.minibar.index') ? 'active' : '' }}"
               href="{{ route('tenant.minibar.index') }}">
                <i class="bi bi-gear-fill fs-5"></i>
                <span>{{ __('messages.minibar_management') }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="mb-nav-link {{ request()->routeIs('tenant.minibar.rooms') ? 'active' : '' }}"
               href="{{ route('tenant.minibar.rooms') }}">
                <i class="bi bi-door-open-fill fs-5"></i>
                <span>{{ __('messages.minibar_rooms') }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="mb-nav-link {{ request()->routeIs('tenant.minibar.inspections') ? 'active' : '' }}"
               href="{{ route('tenant.minibar.inspections') }}">
                <i class="bi bi-clipboard-check-fill fs-5"></i>
                <span>{{ __('messages.minibar_inspections') }}</span>
            </a>
        </li>
    </ul>
</div>
