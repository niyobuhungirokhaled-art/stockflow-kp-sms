@php
    $user = auth()->user();
    $userName = $user->name ?? 'Seller';
    $initials = collect(explode(' ', trim($userName)))->filter()->take(2)->map(fn ($name) => strtoupper(substr($name, 0, 1)))->implode('');
    $avatar = $user?->profile_image ? $user->avatar_url : ($user?->avatar ?? $user?->profile_photo_url ?? null);
    
    $allBranches = $user->business ? $user->business->branches : collect([]);
    $assignedBranch = $user->branch_id ? ($user->branch ?? $allBranches->firstWhere('id', (int) $user->branch_id)) : null;
    $userBranches = !$user->isBusinessOwner() && !$user->canAccessMultipleBranches() && $assignedBranch ? collect([$assignedBranch]) : $allBranches;
    $activeBranch = !$user->isBusinessOwner() && !$user->canAccessMultipleBranches() && $assignedBranch
        ? $assignedBranch
        : ($userBranches->firstWhere('id', (int) session('branch_id'))
            ?? $userBranches->where('is_main', true)->first()
            ?? $userBranches->first());
    $activeBranchId = $activeBranch?->id;
    $activeBranchName = request()->routeIs('tenant.dashboard.consolidated')
        ? __('consolidated_dashboard.title') : ($activeBranch?->name ?? 'Main Branch');
    $roomServiceNotifications = $roomServiceNotifications ?? collect();
    $notificationCount = $notificationCount ?? 0;
    $workflowNotificationQuery = $user->unreadNotifications()->whereIn('type', [\App\Notifications\PurchaseCorrectionRequested::class, \App\Notifications\PurchaseCorrectionSubmitted::class, \App\Notifications\LeadFollowUpDue::class]);
    $workflowNotificationCount = (clone $workflowNotificationQuery)->count();
    $workflowNotifications = $workflowNotificationQuery->latest()->limit(5)->get();
    $notificationCount += $workflowNotificationCount;
    $lowStockProducts = collect();
    $lowStockNotificationCount = 0;
    $isPosTerminal = request()->routeIs('tenant.sales.create');

    if (!$isPosTerminal && $user?->business_id && ($user->hasPermission('view_products') || $user->hasPermission('manage_products')) && business_setting('low_stock_notification', true)) {
        $stockTotals = \Illuminate\Support\Facades\DB::table('product_stocks')
            ->where('business_id', $user->business_id)
            ->when($activeBranchId, fn ($query) => $query->where('branch_id', $activeBranchId))
            ->select('product_id', \Illuminate\Support\Facades\DB::raw('SUM(quantity) as total_quantity'))
            ->groupBy('product_id');

        $lowStockQuery = \App\Models\Product::query()
            ->leftJoinSub($stockTotals, 'stock_totals', function ($join) {
                $join->on('products.id', '=', 'stock_totals.product_id');
            })
            ->where('products.business_id', $user->business_id)
            ->where('products.status', 'active')
            ->where('products.product_type', '!=', \App\Models\Product::TYPE_INGREDIENT)
            ->whereRaw('COALESCE(stock_totals.total_quantity, 0) <= products.stock_alert_level');

        if ($activeBranchId) {
            $lowStockQuery->where(function ($query) use ($activeBranchId) {
                $query->where('products.branch_id', $activeBranchId)
                    ->orWhereExists(function ($sub) use ($activeBranchId) {
                        $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                            ->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $activeBranchId)
                            ->where('product_stocks.quantity', '>', 0);
                    });
            });
        }

        $lowStockNotificationCount = (clone $lowStockQuery)->count('products.id');

        $lowStockProducts = $lowStockQuery
            ->orderByRaw('COALESCE(stock_totals.total_quantity, 0) asc')
            ->limit(5)
            ->get([
                'products.id',
                'products.name',
                'products.sku',
                'products.stock_alert_level',
                \Illuminate\Support\Facades\DB::raw('COALESCE(stock_totals.total_quantity, 0) as current_stock'),
            ]);
    }

    $totalNotificationCount = $notificationCount + $lowStockNotificationCount;
@endphp

<header class="sf-topbar">
    <button class="sf-icon-btn" id="sidebarToggle" type="button" aria-label="{{ __('messages.toggle_menu') }}">
        <i class="bi bi-list"></i>
    </button>

    <form class="sf-search" action="{{ Route::has('tenant.search') ? route('tenant.search') : url()->current() }}" method="GET" role="search">
        <i class="bi bi-search"></i>
        <input id="globalSearch" type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('messages.search_placeholder_global') }}" autocomplete="off">
        <kbd>Ctrl /</kbd>
    </form>

    <div class="sf-top-actions">
        <button class="sf-icon-btn d-none d-sm-grid" id="themeToggle" type="button" aria-label="Change appearance"><i class="bi bi-sun"></i></button>

        <div class="dropdown">
            <button class="sf-icon-btn sf-notification" data-bs-toggle="dropdown" type="button" aria-label="{{ __('messages.notifications') }}">
                <i class="bi bi-bell"></i>
                <span class="sf-notification-count" id="reverb-bell-badge" data-static-count="{{ $lowStockNotificationCount + $workflowNotificationCount }}">{{ $totalNotificationCount }}</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 sf-notification-menu">
                <div class="sf-notification-head d-flex justify-content-between align-items-start gap-3">
                    <div>
                        <div class="sf-notification-title"><i class="bi bi-bell me-1 text-primary"></i> {{ __('messages.notifications') }}</div>
                        <div class="sf-notification-subtitle">{{ $activeBranchName }} • {{ $totalNotificationCount }} alert{{ $totalNotificationCount === 1 ? '' : 's' }}</div>
                    </div>
                    @if($workflowNotificationCount > 0)
                        <a href="{{ route('tenant.notifications.index') }}" class="btn btn-sm btn-outline-primary">{{ __('accounting.purchase_correction_notifications') }}</a>
                    @endif
                    @if($lowStockNotificationCount > 0)
                        <a href="{{ route('tenant.inventory.index', array_filter(['status' => 'low_stock', 'branch_id' => $activeBranchId])) }}" class="btn btn-sm btn-warning rounded-pill fw-bold px-3" style="font-size: 11px;">
                            View Stock
                        </a>
                    @endif
                </div>
                <div id="reverb-notif-list" class="list-group list-group-flush sf-notification-list">
                    @if($lowStockNotificationCount > 0)
                        <div class="sf-notification-section">Low Stock Alerts</div>
                    @endif
                    @foreach($lowStockProducts as $product)
                        @php
                            $currentStock = (float) $product->current_stock;
                            $alertLevel = max((float) $product->stock_alert_level, 1);
                            $stockPercent = min(100, max(0, ($currentStock / $alertLevel) * 100));
                        @endphp
                        <a href="{{ route('tenant.inventory.history', array_filter([$product->id, 'branch_id' => $activeBranchId])) }}" class="list-group-item list-group-item-action border-0 d-flex align-items-start gap-3 text-decoration-none sf-low-stock-card">
                            <div class="sf-low-stock-icon">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                            </div>
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex align-items-start justify-content-between gap-2">
                                    <div class="sf-low-stock-name text-truncate">{{ $product->name }}</div>
                                    <span class="sf-stock-pill">{{ number_format($currentStock, 0) }} left</span>
                                </div>
                                <div class="sf-low-stock-meta mt-1">
                                    Alert level {{ number_format((float) $product->stock_alert_level, 0) }} • {{ $product->sku ?: 'SKU N/A' }}
                                </div>
                                <div class="progress mt-2" style="height: 5px; background: rgba(251, 146, 60, .22);">
                                    <div class="progress-bar bg-warning" style="width: {{ $stockPercent }}%;"></div>
                                </div>
                            </div>
                        </a>
                    @endforeach
                    @if($lowStockNotificationCount > 0 && $roomServiceNotifications->isNotEmpty())
                        <div class="sf-notification-section">Service Notifications</div>
                    @endif
                    @foreach($workflowNotifications as $notification)
                        <a href="{{ $notification->data['url'] }}" class="list-group-item list-group-item-action sf-notification-item">
                            <div class="small fw-bold">{{ $notification->data['title'] }}</div>
                            <div class="small">{{ $notification->data['message'] }}</div>
                        </a>
                    @endforeach
                    @forelse($roomServiceNotifications as $notification)
                        @php
                            $data = $notification->data ?? [];
                            $priority = $data['priority'] ?? 'normal';
                            $priorityClass = match($priority) {
                                'urgent' => 'danger',
                                'high' => 'warning',
                                default => 'primary',
                            };
                        @endphp
                        <a href="{{ $data['url'] ?? route('tenant.room-service-requests.index') }}" class="list-group-item list-group-item-action border-0 d-flex align-items-start gap-2 text-decoration-none sf-notification-item">
                            <div class="bg-{{ $priorityClass }} bg-opacity-20 text-{{ $priorityClass }} p-2 rounded-circle flex-shrink-0 mt-1">
                                <i class="bi bi-concierge-bell font-micro"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="small fw-bold d-flex align-items-center gap-1 flex-wrap">
                                    <span>Room {{ $data['room_number'] ?? 'N/A' }}</span>
                                    <span class="badge rounded-pill bg-{{ $priorityClass }} bg-opacity-25 text-{{ $priorityClass }} font-micro text-uppercase">{{ $priority }}</span>
                                </div>
                                <div class="font-micro text-secondary text-truncate">{{ $data['service_title'] ?? 'Room Service Request' }}</div>
                                <small class="font-micro text-warning">{{ $data['request_number'] ?? 'New request' }}</small>
                            </div>
                        </a>
                    @empty
                        @if($lowStockNotificationCount === 0 && $workflowNotificationCount === 0)
                        <div class="text-center text-muted small py-4" id="reverb-no-notif-msg">{{ __('messages.no_new_notifications') }}</div>
                        @endif
                    @endforelse
                </div>
            </div>
        </div>

        @if(!$user->isBusinessOwner() && !$user->canAccessMultipleBranches())
            <div class="btn btn-sm border-0 text-secondary pe-none">
                <i class="bi bi-buildings"></i> {{ $activeBranchName }}
            </div>
        @else
            <div class="dropdown">
                <button class="btn btn-sm border-0 dropdown-toggle text-secondary" data-bs-toggle="dropdown" type="button">
                    <i class="bi bi-buildings"></i> {{ $activeBranchName }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    @if($userBranches->where('status', 'active')->count() > 1 && ($user->isBusinessOwner() || ($user->isManager() && $user->hasPermission('view_dashboard'))))
                        <li><a class="dropdown-item {{ request()->routeIs('tenant.dashboard.consolidated') ? 'fw-bold text-primary bg-light' : '' }}" href="{{ route('tenant.dashboard.consolidated') }}"><i class="bi bi-buildings me-2"></i>{{ __('consolidated_dashboard.title') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                    @endif
                    @forelse($userBranches as $branch)
                        <li><a class="dropdown-item {{ $branch->name == $activeBranchName ? 'fw-bold text-primary bg-light' : '' }}" href="{{ route('tenant.branches.switch', $branch->id) }}">{{ $branch->name }}</a></li>
                    @empty
                        <li><a class="dropdown-item fw-medium" href="#">{{ __('messages.main_branch') }}</a></li>
                    @endforelse
                    @if(auth()->user()->isBusinessOwner())
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-primary" href="{{ Route::has('tenant.branches.index') ? route('tenant.branches.index') : '#' }}"><i class="bi bi-gear me-2"></i>{{ __('messages.manage_branches') }}</a></li>
                    @endif
                </ul>
            </div>
        @endif

        <div class="dropdown sf-language">
            <button class="btn btn-sm border-0 dropdown-toggle text-secondary" data-bs-toggle="dropdown" type="button">
                🌐 {{ strtoupper(app()->getLocale()) }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ url('/language/en') }}">{{ __('messages.english') }}</a></li>
                <li><a class="dropdown-item" href="{{ url('/language/sw') }}">{{ __('messages.swahili') }}</a></li>
            </ul>
        </div>

        <div class="dropdown">
            <button class="sf-user-btn dropdown-toggle" data-bs-toggle="dropdown" type="button">
                <span class="sf-avatar">
                    @if($avatar)<img src="{{ $avatar }}" alt="{{ $userName }}">@else {{ $initials ?: 'S' }} @endif
                </span>
                <span class="sf-user-meta"><strong>{{ $userName }}</strong><small>{{ $user->display_role ?? __('messages.seller') }}</small></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="{{ route('tenant.profile.edit') }}"><i class="bi bi-person me-2"></i>{{ __('messages.profile') }}</a></li>
                @if($user->isBusinessOwner() || $user->hasPermission('manage_settings'))
                    <li><a class="dropdown-item" href="{{ Route::has('tenant.settings.index') ? route('tenant.settings.index') : '#' }}"><i class="bi bi-gear me-2"></i>{{ __('messages.settings') }}</a></li>
                @endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ Route::has('logout') ? route('logout') : url('/logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>{{ __('messages.logout') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
