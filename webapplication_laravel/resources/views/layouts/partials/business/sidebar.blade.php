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
    $activeBranchName = session('branch_name', $activeBranch?->name ?? 'Main Branch');
    $roomServiceUnreadCount = 0;
    $roomServiceNotifications = collect();
    $notificationCount = ($notificationCount ?? 0);

    $biz = $user->business;
    $isHotel = $biz && $biz->isHotel();
    $unreadChatCount = 0;
    if ($isHotel) {
        $unreadChatCount = \App\Models\Message::whereHas('conversation', function($q) use ($biz) {
            $q->where('business_id', $biz->id)->where('status', 'active');
        })
        ->where('sender_type', \App\Models\Message::SENDER_GUEST)
        ->whereDoesntHave('statuses', function($q) use ($user) {
            $q->where('user_id', $user->id)->where('status', 'read');
        })
        ->count();
    }

    $isOwner = $user->isBusinessOwner();
    $accountingAccess = app(\App\Services\Tenant\Accounting\AccountingAccess::class);
    $expensesInAccounting = $accountingAccess->availableTo($user);
    $dashboardRoute = 'tenant.dashboard';
    $dashboardPattern = 'tenant.dashboard*';
    $hasMultipleBranches = $allBranches->where('status', 'active')->count() > 1;

    $menuGroups = [];
    
    if ($isHotel) {
        $manageItems = [];
        if ($isOwner || $user->hasPermission('view_dashboard')) {
            $manageItems[] = ['label' => __('messages.dashboard'), 'icon' => 'bi-grid-1x2', 'route' => $dashboardRoute, 'pattern' => $dashboardPattern];
        }
        if (!empty($manageItems)) {
            $menuGroups[__('messages.nav_manage')] = $manageItems;
        }

        $hotelItems = [];
        
        // Reservations Submenu Group
        $resSubItems = [];
        if ($isOwner || $user->hasPermission('view_reservations') || $user->hasPermission('create_reservations') || $user->hasPermission('edit_reservations') || $user->hasPermission('delete_reservations') || $user->hasPermission('manage_reservations')) {
            $resSubItems[] = ['label' => __('messages.reservations'), 'icon' => 'bi-calendar-event', 'route' => 'tenant.reservations-hotel.index', 'pattern' => 'tenant.reservations-hotel.*'];
        }
        if ($isOwner || $user->hasPermission('view_checkins') || $user->hasPermission('create_checkins') || $user->hasPermission('edit_checkins') || $user->hasPermission('delete_checkins') || $user->hasPermission('manage_checkins')) {
            $resSubItems[] = ['label' => __('messages.check_ins'), 'icon' => 'bi-box-arrow-in-right', 'route' => 'tenant.check-ins.index', 'pattern' => 'tenant.check-ins.*'];
        }
        if ($isOwner || $user->hasPermission('view_checkouts') || $user->hasPermission('create_checkouts') || $user->hasPermission('edit_checkouts') || $user->hasPermission('delete_checkouts') || $user->hasPermission('manage_checkouts')) {
            $resSubItems[] = ['label' => __('messages.check_outs'), 'icon' => 'bi-box-arrow-left', 'route' => 'tenant.check-outs.index', 'pattern' => 'tenant.check-outs.*'];
        }
        if ($isOwner || $user->hasPermission('view_guests') || $user->hasPermission('create_guests') || $user->hasPermission('edit_guests') || $user->hasPermission('delete_guests') || $user->hasPermission('manage_guests')) {
            $resSubItems[] = ['label' => __('messages.guests'), 'icon' => 'bi-people-fill', 'route' => 'tenant.guests.index', 'pattern' => 'tenant.guests.*'];
        }
        if ($isOwner || $user->hasPermission('view_guest_folios') || $user->hasPermission('create_guest_folios') || $user->hasPermission('edit_guest_folios') || $user->hasPermission('manage_guest_folios') || $user->hasPermission('view_checkins') || $user->hasPermission('manage_checkins')) {
            $resSubItems[] = ['label' => 'Guest Folios', 'icon' => 'bi-receipt', 'route' => 'tenant.guest-folios.index', 'pattern' => 'tenant.guest-folios.*'];
        }
        if (!empty($resSubItems)) {
            $hotelItems[] = [
                'label' => __('messages.reservations'),
                'icon' => 'bi-calendar-check',
                'id' => 'reservations-submenu',
                'items' => $resSubItems
            ];
        }

        // Products & Stock Submenu Group
        if ($user->hasPermission('view_products') || $user->hasPermission('manage_products') || $user->hasPermission('create_product') || $user->hasPermission('manage_categories')) {
            $productsStockSubItems = [];
            if ($user->hasPermission('view_products') || $user->hasPermission('manage_products')) {
                $productsStockSubItems[] = ['label' => 'All Products & Stock', 'icon' => 'bi-boxes', 'route' => 'tenant.inventory.index', 'pattern' => 'tenant.inventory.*'];
            }
            if ($user->hasPermission('create_product') || $user->hasPermission('manage_products')) {
                $productsStockSubItems[] = ['label' => 'Register POS Product', 'icon' => 'bi-plus-circle', 'route' => 'tenant.products.create', 'pattern' => 'tenant.products.create'];
            }
            if ($user->hasPermission('manage_categories') || $user->hasPermission('manage_products')) {
                $productsStockSubItems[] = ['label' => __('messages.categories_units'), 'icon' => 'bi-tags', 'route' => 'tenant.categories_units.index', 'pattern' => 'tenant.categories_units.*'];
            }
            if ($hasMultipleBranches && ($isOwner || $user->hasPermission('view_stock_transfers') || $user->hasPermission('create_stock_transfer') || $user->hasPermission('receive_stock_transfer'))) {
                $productsStockSubItems[] = ['label' => __('messages.stock_transfers'), 'icon' => 'bi-arrow-left-right', 'route' => 'tenant.stock-transfers.index', 'pattern' => 'tenant.stock-transfers.*'];
            }
            $hotelItems[] = [
                'label' => 'Products & Stock',
                'icon' => 'bi-box-seam-fill',
                'id' => 'products-stock-submenu',
                'items' => $productsStockSubItems
            ];
        }

        // Minibar Submenu Group (Conditional on hotel_minibar_enabled)
        $minibarEnabled = $user?->business ? app(\App\Services\MinibarService::class)->isMinibarEnabled($user->business) : false;
        if ($minibarEnabled && ($isOwner || $user->hasPermission('view_minibar') || $user->hasPermission('create_minibar') || $user->hasPermission('edit_minibar') || $user->hasPermission('delete_minibar') || $user->hasPermission('manage_minibar') || $user->hasPermission('view_rooms'))) {
            $minibarSubItems = [
                ['label' => 'Minibar Catalog', 'icon' => 'bi-gear', 'route' => 'tenant.minibar.index', 'pattern' => 'tenant.minibar.index'],
                ['label' => 'Room Stocking', 'icon' => 'bi-box-seam', 'route' => 'tenant.minibar.rooms', 'pattern' => 'tenant.minibar.rooms'],
                ['label' => 'Inspections & Checks', 'icon' => 'bi-clipboard-check', 'route' => 'tenant.minibar.inspections', 'pattern' => 'tenant.minibar.inspections'],
            ];
            $hotelItems[] = [
                'label' => 'Minibar',
                'icon' => 'bi-cup-straw',
                'id' => 'minibar-submenu',
                'items' => $minibarSubItems
            ];
        }

        // Rooms Submenu Group
        $roomSubItems = [];
        if ($isOwner || $user->hasPermission('view_rooms') || $user->hasPermission('create_rooms') || $user->hasPermission('edit_rooms') || $user->hasPermission('delete_rooms') || $user->hasPermission('manage_rooms')) {
            $roomSubItems[] = ['label' => __('messages.rooms'), 'icon' => 'bi-door-closed', 'route' => 'tenant.rooms.index', 'pattern' => 'tenant.rooms.*'];
        }
        if ($isOwner || $user->hasPermission('view_room_types') || $user->hasPermission('create_room_types') || $user->hasPermission('edit_room_types') || $user->hasPermission('delete_room_types') || $user->hasPermission('manage_room_types')) {
            $roomSubItems[] = ['label' => __('messages.room_types'), 'icon' => 'bi-tags', 'route' => 'tenant.room-types.index', 'pattern' => 'tenant.room-types.*'];
        }
        if ($isOwner || $user->hasPermission('view_floors') || $user->hasPermission('create_floors') || $user->hasPermission('edit_floors') || $user->hasPermission('delete_floors') || $user->hasPermission('manage_floors') || $user->hasPermission('view_rooms')) {
            $roomSubItems[] = ['label' => __('messages.floors'), 'icon' => 'bi-layers', 'route' => 'tenant.floors.index', 'pattern' => 'tenant.floors.*'];
        }
        if (!empty($roomSubItems)) {
            $hotelItems[] = [
                'label' => __('messages.rooms'),
                'icon' => 'bi-door-closed',
                'id' => 'rooms-submenu',
                'items' => $roomSubItems
            ];
        }

        // Combined Housekeeping, Laundry & Maintenance Submenu Group
        $enableHousekeeping = $biz->enable_housekeeping ?? true;
        $enableLaundry = ($biz->enable_laundry ?? true) && ($biz->settings?->hotel_laundry_enabled ?? true);
        $hkMaintItems = [];

        if ($enableHousekeeping && ($isOwner || $user->hasPermission('view_housekeeping') || $user->hasPermission('create_housekeeping') || $user->hasPermission('edit_housekeeping') || $user->hasPermission('delete_housekeeping') || $user->hasPermission('manage_housekeeping'))) {
            $hkMaintItems[] = ['label' => __('messages.housekeeping'), 'icon' => 'bi-brush', 'route' => 'tenant.housekeeping.index', 'pattern' => 'tenant.housekeeping.*'];
        }
        if ($enableLaundry && ($isOwner || $user->hasPermission('view_laundry') || $user->hasPermission('create_laundry') || $user->hasPermission('edit_laundry') || $user->hasPermission('delete_laundry') || $user->hasPermission('manage_laundry'))) {
            $hkMaintItems[] = ['label' => 'Laundry Orders', 'icon' => 'bi-receipt', 'route' => 'tenant.laundry.orders.index', 'pattern' => 'tenant.laundry.orders.*'];
            $hkMaintItems[] = ['label' => 'Laundry Services', 'icon' => 'bi-gear', 'route' => 'tenant.laundry.services.index', 'pattern' => 'tenant.laundry.services.*'];
        }
        if ($enableHousekeeping && ($isOwner || $user->hasPermission('view_maintenance') || $user->hasPermission('create_maintenance') || $user->hasPermission('edit_maintenance') || $user->hasPermission('delete_maintenance') || $user->hasPermission('manage_maintenance'))) {
            $hkMaintItems[] = ['label' => __('messages.maintenance'), 'icon' => 'bi-tools', 'route' => 'tenant.maintenance.index', 'pattern' => 'tenant.maintenance.*'];
        }

        if (!empty($hkMaintItems)) {
            $hotelItems[] = [
                'label' => __('messages.housekeeping'),
                'icon' => 'bi-brush-fill',
                'id' => 'hk-laundry-maintenance-submenu',
                'items' => $hkMaintItems
            ];
        }

        // Combined Food Recipes, Kitchen Ingredients & Stock Locations Submenu Group
        if ($isOwner || $user->hasPermission('view_inventory') || $user->hasPermission('manage_settings') || $user->hasPermission('view_food_orders') || $user->hasPermission('view_kitchen_production') || $user->hasPermission('view_food_recipes')) {
            $kitchenSubItems = [];
            if ($isOwner || $user->hasPermission('view_food_orders') || $user->hasPermission('create_food_orders') || $user->hasPermission('edit_food_orders') || $user->hasPermission('delete_food_orders') || $user->hasPermission('manage_food_orders') || $user->hasPermission('view_inventory')) {
                $kitchenSubItems[] = ['label' => 'Food Orders', 'icon' => 'bi-cart-check', 'route' => 'tenant.hotel.food-orders.index', 'pattern' => 'tenant.hotel.food-orders.*'];
            }
            if ($isOwner || $user->hasPermission('view_kitchen_production') || $user->hasPermission('create_kitchen_production') || $user->hasPermission('edit_kitchen_production') || $user->hasPermission('delete_kitchen_production') || $user->hasPermission('manage_kitchen_production') || $user->hasPermission('view_inventory')) {
                $kitchenSubItems[] = ['label' => 'Kitchen Production', 'icon' => 'bi-fire', 'route' => 'tenant.hotel.production.index', 'pattern' => 'tenant.hotel.production.*'];
            }
            if ($isOwner || $user->hasPermission('view_food_recipes') || $user->hasPermission('create_food_recipes') || $user->hasPermission('edit_food_recipes') || $user->hasPermission('delete_food_recipes') || $user->hasPermission('manage_food_recipes') || $user->hasPermission('view_inventory')) {
                $kitchenSubItems[] = ['label' => 'Food Recipes', 'icon' => 'bi-journal-richtext', 'route' => 'tenant.hotel.recipes.index', 'pattern' => 'tenant.hotel.recipes.*'];
            }
            if ($isOwner || $user->hasPermission('view_unit_conversions') || $user->hasPermission('create_unit_conversions') || $user->hasPermission('edit_unit_conversions') || $user->hasPermission('delete_unit_conversions') || $user->hasPermission('manage_unit_conversions') || $user->hasPermission('view_inventory')) {
                $kitchenSubItems[] = ['label' => 'Unit Conversions', 'icon' => 'bi-arrow-left-right', 'route' => 'tenant.hotel.conversions.index', 'pattern' => 'tenant.hotel.conversions.*'];
            }
            if ($isOwner || $user->hasPermission('view_ingredients') || $user->hasPermission('create_ingredients') || $user->hasPermission('edit_ingredients') || $user->hasPermission('delete_ingredients') || $user->hasPermission('manage_ingredients') || $user->hasPermission('view_inventory')) {
                $kitchenSubItems[] = ['label' => 'Kitchen Ingredients', 'icon' => 'bi-egg-fried', 'route' => 'tenant.hotel.ingredients.index', 'pattern' => 'tenant.hotel.ingredients.index'];
            }
            if ($isOwner || $user->hasPermission('view_inventory_locations') || $user->hasPermission('create_inventory_locations') || $user->hasPermission('edit_inventory_locations') || $user->hasPermission('delete_inventory_locations') || $user->hasPermission('manage_inventory_locations') || $user->hasPermission('view_inventory')) {
                $kitchenSubItems[] = ['label' => 'Stock Locations', 'icon' => 'bi-boxes', 'route' => 'tenant.hotel.inventory-locations.index', 'pattern' => 'tenant.hotel.inventory-locations.*'];
            }

            if (!empty($kitchenSubItems)) {
                $hotelItems[] = [
                    'label' => 'Kitchen & Costing',
                    'icon' => 'bi-egg-fried',
                    'id' => 'kitchen-costing-submenu',
                    'items' => $kitchenSubItems
                ];
            }
        }


        // ChatBolt Room Service Center
        if ($isOwner || $user->hasPermission('view_reservations') || $user->hasPermission('manage_reservations') || $user->hasPermission('manage_housekeeping') || $user->hasPermission('manage_maintenance') || $user->hasPermission('view_rooms') || $user->hasPermission('view_guests')) {
            $hotelItems[] = [
                'label' => 'Chats',
                'icon' => 'bi-chat-dots-fill',
                'route' => 'tenant.chat-center.index',
                'pattern' => 'tenant.chat-center.*',
                'badge' => $unreadChatCount > 0 ? (string)$unreadChatCount : null,
                'badge_id' => 'sf-chat-sidebar-badge'
            ];
        }

        if (!empty($hotelItems)) {
            // Put front-desk and room tasks before stock and supporting tools.
            $hotelMenuOrder = [
                'reservations-submenu' => 0,
                'rooms-submenu' => 1,
                'hk-laundry-maintenance-submenu' => 2,
                'kitchen-costing-submenu' => 3,
                'products-stock-submenu' => 4,
                'minibar-submenu' => 5,
                'tenant.chat-center.index' => 6,
            ];
            usort($hotelItems, fn ($a, $b) =>
                ($hotelMenuOrder[$a['id'] ?? $a['route'] ?? ''] ?? 99)
                <=> ($hotelMenuOrder[$b['id'] ?? $b['route'] ?? ''] ?? 99));
            $menuGroups[__('messages.hotel')] = $hotelItems;
        }

        $systemItems = [];
        if ($isOwner || $user->hasPermission('manage_users')) {
            $systemItems[] = ['label' => __('messages.users_and_roles'), 'icon' => 'bi-person-gear', 'route' => 'tenant.staff.index', 'pattern' => 'tenant.staff.*'];
        }
        if ($isOwner || $user->hasPermission('manage_settings')) {
            $systemItems[] = ['label' => __('messages.settings'), 'icon' => 'bi-gear', 'route' => 'tenant.settings.index', 'pattern' => 'tenant.settings.*'];
        }
        if ($isOwner) {
            $systemItems[] = ['label' => __('messages.branches'), 'icon' => 'bi-buildings', 'route' => 'tenant.branches.index', 'pattern' => 'tenant.branches.*'];
        }
        $systemItems[] = ['label' => 'AI BG Remover', 'icon' => 'bi-magic', 'route' => 'tenant.bg-remover.index', 'pattern' => 'tenant.bg-remover.*', 'badge' => 'PRO'];
        if (!empty($systemItems)) {
            $menuGroups[__('messages.system')] = $systemItems;
        }
    } else {
        $supportsPos = !$biz || $biz->supportsPos();
        $supportsService = $biz && $biz->supportsService();

        $manageItems = [];
        if ($isOwner || $user->hasPermission('view_dashboard')) {
            $manageItems[] = ['label' => __('messages.dashboard'), 'icon' => 'bi-grid-1x2', 'route' => $dashboardRoute, 'pattern' => $dashboardPattern];
        }
        if ($supportsPos) {
            if ($isOwner || $user->hasPermission('create_sales') || $user->hasPermission('manage_sales')) {
                $posRoute = 'tenant.sales.create';
                $manageItems[] = [
                    'label' => 'POS - New Sale',
                    'icon' => 'bi-upc-scan',
                    'route' => $posRoute,
                    'pattern' => $posRoute,
                    'route_params' => $activeBranchId ? ['branch_id' => $activeBranchId] : [],
                ];
            }
            if ($user->hasPermission('view_sales') || $user->hasPermission('manage_sales')) {
                $manageItems[] = ['label' => __('messages.sales'), 'icon' => 'bi-receipt', 'route' => 'tenant.sales.index', 'pattern' => 'tenant.sales.*', 'exclude_pattern' => 'tenant.sales.create'];
            }

            if ($user->hasPermission('view_sales') || $user->hasPermission('manage_sales')) {
            $pendingExternalOrdersCount = \App\Models\Order::where('business_id', $user->business_id ?? 0)
                ->when($user && $user->isSeller(), function($q) use ($user) {
                    return $q->where('branch_id', $user->branch_id);
                })
                ->where('status', 'pending')
                ->count();

            $manageItems[] = [
                'label' => 'External Orders',
                'icon' => 'bi-bag-check',
                'route' => 'tenant.orders.index',
                'pattern' => 'tenant.orders.*',
                'badge' => $pendingExternalOrdersCount > 0 ? $pendingExternalOrdersCount : null,
                'badge_id' => 'externalOrdersBadgeCount'
            ];
            }
            if ($accountingAccess->canAccessPurchases($user)) {
                $manageItems[] = ['label' => __('messages.purchases'), 'icon' => 'bi-cart3', 'route' => 'tenant.purchases.index', 'pattern' => 'tenant.purchases.*'];
            }
        }
        if (!$expensesInAccounting && ($isOwner || collect(['manage_expenses', 'view_expenses', 'create_expenses', 'edit_expenses', 'delete_expenses'])->contains(fn ($permission) => $user->hasPermission($permission)))) {
            $manageItems[] = ['label' => __('messages.expenses'), 'icon' => 'bi-wallet2', 'route' => 'tenant.expenses.index', 'pattern' => 'tenant.expenses.*'];
        }
        if ($supportsPos) {
            if ($user->hasPermission('view_products') || $user->hasPermission('manage_products')) {
                $manageItems[] = ['label' => __('messages.inventory_menu'), 'icon' => 'bi-box-seam', 'route' => 'tenant.inventory.index', 'pattern' => 'tenant.inventory.*'];
            }
            if ($user->hasPermission('manage_categories') || $user->hasPermission('manage_products')) {
                $manageItems[] = ['label' => __('messages.categories_units'), 'icon' => 'bi-tags', 'route' => 'tenant.categories_units.index', 'pattern' => 'tenant.categories_units.*'];
            }
            if ($hasMultipleBranches && ($isOwner || $user->hasPermission('view_stock_transfers') || $user->hasPermission('create_stock_transfer') || $user->hasPermission('receive_stock_transfer'))) {
                $manageItems[] = ['label' => __('messages.stock_transfers'), 'icon' => 'bi-arrow-left-right', 'route' => 'tenant.stock-transfers.index', 'pattern' => 'tenant.stock-transfers.*'];
            }
        }
        $contactItems = [];
        if ($isOwner || $user->hasPermission('view_customers') || $user->hasPermission('create_customers') || $user->hasPermission('manage_customers')) {
            $customerRoute = 'tenant.customers.index';
            $customerPattern = 'tenant.customers.*';
            $contactItems[] = ['label' => __('messages.customers'), 'icon' => 'bi-people', 'route' => $customerRoute, 'pattern' => $customerPattern];
        }
        if ($supportsPos && ($isOwner || $user->hasPermission('manage_suppliers'))) {
            $contactItems[] = ['label' => __('messages.suppliers'), 'icon' => 'bi-person-lines-fill', 'route' => 'tenant.suppliers.index', 'pattern' => 'tenant.suppliers.*'];
        }
        if (!empty($contactItems)) {
            $manageItems[] = [
                'label' => __('messages.contacts'),
                'icon' => 'bi-person-lines-fill',
                'id' => 'contacts-submenu',
                'items' => $contactItems,
            ];
        }
        if (!empty($manageItems)) {
            $menuGroups[__('messages.nav_manage')] = $manageItems;
        }

        $opItems = [];
        if ($supportsService && ($isOwner || $user->hasPermission('view_service_records') || $user->hasPermission('create_service_records') || $user->hasPermission('manage_services'))) {
            $serviceSubItems = [
                ['label' => 'Requests', 'icon' => 'bi-inbox', 'route' => 'tenant.service-requests.index', 'pattern' => 'tenant.service-requests.*', 'badge' => __('messages.new')],
            ];
            if ($isOwner || $user->hasPermission('manage_services')) {
                $serviceSubItems[] = ['label' => 'All Services', 'icon' => 'bi-sliders', 'route' => 'tenant.services.index', 'pattern' => 'tenant.services.*'];
                $serviceSubItems[] = ['label' => 'Categories', 'icon' => 'bi-collection', 'route' => 'tenant.service-categories.index', 'pattern' => 'tenant.service-categories.*'];
                $serviceSubItems[] = ['label' => 'Tools', 'icon' => 'bi-wrench-adjustable', 'route' => 'tenant.branch-tools.index', 'pattern' => 'tenant.branch-tools.index'];
            }
            $opItems[] = [
                'label' => __('messages.services'),
                'icon' => 'bi-tools',
                'id' => 'services-submenu',
                'default_open' => !$supportsPos,
                'items' => $serviceSubItems,
            ];
        }
        if (!empty($opItems)) {
            $menuGroups[__('messages.operations')] = $opItems;
        }

        $reportItems = [];
        $canReport = fn ($permission) => $user->hasPermission('view_reports') || $user->hasPermission($permission);
        if ($allBranches->count() > 1 && $canReport('view_consolidated_reports')) {
            $reportItems[] = ['label' => __('messages.consolidated_report'), 'icon' => 'bi-buildings-fill', 'route' => 'tenant.reports.consolidated', 'pattern' => 'tenant.reports.consolidated*'];
        }
        if ($supportsPos && $canReport('view_sales_reports')) {
            $reportItems[] = ['label' => __('messages.sales_reports'), 'icon' => 'bi-bar-chart', 'route' => 'tenant.reports.sales', 'pattern' => 'tenant.reports.sales*'];
        }
        if ($supportsPos && $canReport('view_inventory_reports')) {
            $reportItems[] = ['label' => __('messages.inventory_reports'), 'icon' => 'bi-clipboard-data', 'route' => 'tenant.reports.inventory', 'pattern' => 'tenant.reports.inventory*'];
        }
        if ($supportsPos && $canReport('view_purchase_reports')) {
            $reportItems[] = ['label' => __('messages.purchase_reports'), 'icon' => 'bi-file-earmark-bar-graph', 'route' => 'tenant.reports.purchases', 'pattern' => 'tenant.reports.purchases*'];
        }
        if ($canReport('view_expense_reports')) {
            $reportItems[] = ['label' => __('messages.expense_reports'), 'icon' => 'bi-file-earmark-ruled', 'route' => 'tenant.reports.expenses', 'pattern' => 'tenant.reports.expenses*'];
        }
        if (!$expensesInAccounting && $canReport('view_profit_loss')) {
            $reportItems[] = ['label' => __('messages.profit_and_loss'), 'icon' => 'bi-gear-wide-connected', 'route' => 'tenant.reports.profit-loss', 'pattern' => 'tenant.reports.profit*'];
        }
        if ($accountingAccess->canViewLedger($user)) {
            $reportItems[] = ['label' => __('accounting.bank_statement'), 'icon' => 'bi-bank', 'route' => 'tenant.accounting.ledger.bank-statement', 'pattern' => 'tenant.accounting.ledger.bank-statement'];
        }
        $financeReports = [];
        if ($accountingAccess->canViewLedger($user)) {
            $financeReports[] = ['label' => __('accounting.general_ledger'), 'icon' => 'bi-book', 'route' => 'tenant.accounting.ledger.index', 'pattern' => ['tenant.accounting.ledger.index', 'tenant.accounting.ledger.excel']];
        }
        if ($accountingAccess->canViewStatements($user)) {
            $financeReports[] = ['label' => __('accounting.trial_balance'), 'icon' => 'bi-list-columns', 'route' => 'tenant.accounting.statements.trial-balance', 'pattern' => 'tenant.accounting.statements.trial-balance*'];
            $financeReports[] = ['label' => __('accounting.financial_statements'), 'icon' => 'bi-file-earmark-bar-graph', 'route' => 'tenant.accounting.statements.index', 'pattern' => ['tenant.accounting.statements.index', 'tenant.accounting.statements.pdf']];
        }
        if ($financeReports) {
            $reportItems[] = ['label' => __('accounting.finance_reports'), 'icon' => 'bi-graph-up', 'id' => 'finance-reports-submenu', 'items' => $financeReports];
        }
        $hrReports = [];
        if (app(\App\Services\Tenant\Hr\EmployeeSalaryAccess::class)->canView($user)) {
            $hrReports[] = ['label' => __('hr.salary_report'), 'icon' => 'bi-cash-stack', 'route' => 'tenant.hr.salaries.index', 'pattern' => 'tenant.hr.salaries.index'];
        }
        if (app(\App\Services\Tenant\Hr\PayrollAccess::class)->canView($user)) {
            $hrReports[] = ['label' => __('hr.payroll_report'), 'icon' => 'bi-wallet2', 'route' => 'tenant.hr.payroll.summary', 'pattern' => 'tenant.hr.payroll.summary'];
        }
        if (app(\App\Services\Tenant\Hr\PayrollAccess::class)->canView($user)) {
            $hrReports[] = ['label' => __('hr.payroll_balances_title'), 'icon' => 'bi-wallet', 'route' => 'tenant.hr.payroll.balances', 'pattern' => 'tenant.hr.payroll.balances'];
        }
        if (app(\App\Services\Tenant\Hr\EmployeeLoanAccess::class)->canView($user)) {
            $hrReports[] = ['label' => __('hr.employee_loans_report'), 'icon' => 'bi-cash-coin', 'route' => 'tenant.hr.loans.index', 'pattern' => 'tenant.hr.loans.index'];
        }
        if ($hrReports) {
            $reportItems[] = ['label' => __('hr.reports'), 'icon' => 'bi-people', 'id' => 'hr-reports-submenu', 'items' => $hrReports];
        }
        if ($supportsService && ($isOwner || $user->hasPermission('view_reports'))) {
            $reportItems[] = [
                'label' => 'Service Reports',
                'icon' => 'bi-clipboard2-data',
                'id' => 'service-reports-submenu',
                'items' => [
                    ['label' => 'Tool Costs', 'icon' => 'bi-graph-up-arrow', 'route' => 'tenant.branch-tools.cost-analysis', 'pattern' => 'tenant.branch-tools.cost-analysis'],
                    ['label' => 'Tool Status', 'icon' => 'bi-shield-check', 'route' => 'tenant.branch-tools.conditions', 'pattern' => 'tenant.branch-tools.conditions'],
                ],
            ];
        }
        if (!empty($reportItems)) {
            $menuGroups[__('messages.reports_menu')] = $reportItems;
        }

        $systemItems = [];
        if ($isOwner || $user->hasPermission('manage_users')) {
            $systemItems[] = ['label' => __('messages.users_and_roles'), 'icon' => 'bi-person-gear', 'route' => 'tenant.staff.index', 'pattern' => 'tenant.staff.*'];
        }
        if ($isOwner || $user->hasPermission('manage_settings')) {
            $systemItems[] = ['label' => __('messages.settings'), 'icon' => 'bi-gear', 'route' => 'tenant.settings.index', 'pattern' => 'tenant.settings.*'];
        }
        if ($isOwner) {
            $systemItems[] = ['label' => __('messages.branches'), 'icon' => 'bi-buildings', 'route' => 'tenant.branches.index', 'pattern' => 'tenant.branches.*'];
            if ($supportsPos || $supportsService) {
                $systemItems[] = ['label' => __('messages.subscription_plan'), 'icon' => 'bi-credit-card', 'route' => 'billing.plans', 'route_params' => ['module' => $supportsPos ? 'pos' : 'service'], 'pattern' => 'billing.*'];
            }
        }
        if ($supportsPos) {
            $systemItems[] = ['label' => 'AI BG Remover', 'icon' => 'bi-magic', 'route' => 'tenant.bg-remover.index', 'pattern' => 'tenant.bg-remover.*', 'badge' => 'PRO'];
        }
        if (!empty($systemItems)) {
            $menuGroups[__('messages.system')] = $systemItems;
        }
    }

    $workspaceItems = [];
    if (app(\App\Services\Tenant\Workspace\WorkspaceTaskAccess::class)->availableTo($user)) {
        $workspaceItems[] = [
            'label' => __('tasks.title'), 'icon' => 'bi-check2-square',
            'route' => 'tenant.workspace-tasks.index', 'pattern' => 'tenant.workspace-tasks.*',
        ];
    }
    if (app(\App\Services\Tenant\Leads\LeadAccess::class)->allows($user)) {
        $workspaceItems[] = [
            'label' => __('leads.title'), 'icon' => 'bi-funnel',
            'route' => 'tenant.leads.index', 'pattern' => 'tenant.leads.*',
        ];
    }
    if (!empty($workspaceItems)) {
        $menuGroups[__('tasks.workspace')] = $workspaceItems;
    }

    $hrItems = [];
    if (app(\App\Services\Tenant\Hr\HrAccess::class)->canViewUsers($user)) {
        $hrItems[] = ['label' => __('hr.users'), 'icon' => 'bi-people', 'route' => 'tenant.hr.users.index', 'pattern' => 'tenant.hr.users.*'];
    }
    if (app(\App\Services\Tenant\Hr\EmployeeSalaryAccess::class)->canView($user)) {
        $salaryItems = [
            [
                'label' => __('hr.salary_directory'),
                'icon' => 'bi-list-ul',
                'route' => 'tenant.hr.salaries.index',
                'pattern' => [
                    'tenant.hr.salaries.index',
                    'tenant.hr.salaries.create',
                    'tenant.hr.salaries.store',
                    'tenant.hr.salaries.show',
                    'tenant.hr.salaries.edit',
                    'tenant.hr.salaries.update',
                    'tenant.hr.salaries.history',
                ],
            ],
        ];
        if (app(\App\Services\Tenant\Hr\EmployeeSalaryAccess::class)->canManage($user)) {
            $salaryItems[] = [
                'label' => __('hr.salary_types'),
                'icon' => 'bi-tags',
                'route' => 'tenant.hr.salaries.types.index',
                'pattern' => 'tenant.hr.salaries.types.*',
            ];
        }
        $hrItems[] = [
            'label' => __('hr.salary_menu'),
            'icon' => 'bi-cash-stack',
            'id' => 'salary-submenu',
            'items' => $salaryItems,
        ];
    }
    $payrollAccess = app(\App\Services\Tenant\Hr\PayrollAccess::class);
    if ($payrollAccess->canView($user)) {
        $hrItems[] = [
            'label' => __('hr.payroll_menu'),
            'icon' => 'bi-wallet2',
            'route' => 'tenant.hr.payroll.index',
            'pattern' => ['tenant.hr.payroll.index', 'tenant.hr.payroll.create', 'tenant.hr.payroll.show'],
        ];
    }
    $employeeLoanAccess = app(\App\Services\Tenant\Hr\EmployeeLoanAccess::class);
    if ($hrItems) {
        $menuGroups[__('hr.module')] = $hrItems;
    }

    if ($employeeLoanAccess->canView($user) || $employeeLoanAccess->canViewOwn($user)) {
        $menuGroups[__('hr.employee_loans')] = [[
            'label' => $employeeLoanAccess->canView($user) ? __('hr.loan_requests') : __('hr.my_loan_requests'), 'icon' => 'bi-cash-coin',
            'route' => 'tenant.hr.loans.index', 'pattern' => 'tenant.hr.loans.*',
        ]];
    }

    $operationsItems = [];
    if ($employeeLoanAccess->canDisburse($user) || $employeeLoanAccess->canRepay($user)) {
        $pendingEmployeeLoans = \Illuminate\Support\Facades\Schema::hasTable('employee_loans')
            ? \App\Models\EmployeeLoan::where('business_id', $user->business_id)
                ->where('status', 'pending_approval')
                ->when(!$isOwner, fn ($query) => $query->whereIn('branch_id', $user->assignedBranchIds()))
                ->count()
            : 0;
        $operationsItems[] = [
            'label' => __('hr.loan_finance_menu'), 'icon' => 'bi-cash-coin',
            'route' => 'tenant.accounting.employee-loans.index', 'pattern' => 'tenant.accounting.employee-loans.*',
            'badge' => $employeeLoanAccess->canDisburse($user) && $pendingEmployeeLoans > 0 ? (string) $pendingEmployeeLoans : null,
            'badge_class' => 'sf-badge-danger',
        ];
    }
    if ($accountingAccess->canViewCashBank($user)) {
        $operationsItems[] = [
            'label' => __('accounting.cash_bank'),
            'icon' => 'bi-bank',
            'route' => 'tenant.accounting.cash-bank.index',
            'pattern' => 'tenant.accounting.cash-bank.*',
        ];
    }
    if ($accountingAccess->canViewReceivables($user)) {
        $operationsItems[] = [
            'label' => __('accounting.debtors_title'),
            'icon' => 'bi-person-lines-fill',
            'route' => 'tenant.accounting.receivables.index',
            'pattern' => 'tenant.accounting.receivables.*',
        ];
    }
    if ($accountingAccess->canViewPayables($user)) {
        $assignedBranchIds = $user->assignedBranchIds();
        $supplierPayablesDueCount = \App\Models\Purchase::where('business_id', $user->business_id ?? 0)
            ->when(!$isOwner, fn ($q) => $q->whereIn('branch_id', $assignedBranchIds))
            ->where(function ($q) {
                $q->whereNull('purchase_no')->orWhere('purchase_no', 'not like', 'OPEN-%');
            })
            ->where(function ($q) {
                $q->where('store_status', 'draft')
                  ->orWhereRaw('ROUND(total - paid_amount, 2) > 0.005');
            })
            ->count();

        $operationsItems[] = [
            'label' => __('accounting.payables_nav'),
            'icon' => 'bi-wallet2',
            'route' => 'tenant.accounting.payables.index',
            'pattern' => 'tenant.accounting.payables.*',
            'badge' => $supplierPayablesDueCount > 0 ? (string) $supplierPayablesDueCount : null,
            'badge_id' => 'sf-supplier-payables-badge',
            'badge_class' => 'sf-badge-danger',
        ];
    }
    if (!$isHotel && $expensesInAccounting && ($isOwner || collect(['manage_expenses', 'view_expenses', 'create_expenses', 'edit_expenses', 'delete_expenses'])->contains(fn ($permission) => $user->hasPermission($permission)))) {
        $operationsItems[] = [
            'label' => __('messages.expenses'),
            'icon' => 'bi-receipt',
            'route' => 'tenant.expenses.index',
            'pattern' => 'tenant.expenses.*',
        ];
    }
    if ($accountingAccess->canViewLiabilities($user)) {
        $operationsItems[] = [
            'label' => __('accounting.liabilities_title'),
            'icon' => 'bi-building',
            'route' => 'tenant.accounting.liabilities.index',
            'pattern' => 'tenant.accounting.liabilities.*',
        ];
    }
    if ($payrollAccess->canView($user) || $payrollAccess->canApprove($user) || $payrollAccess->canPay($user)) {
        $payrollActionCount = \Illuminate\Support\Facades\Schema::hasTable('payroll_runs')
            ? \App\Models\PayrollRun::where('business_id', $user->business_id ?? 0)
                ->when(!$isOwner, fn ($q) => $q->whereIn('branch_id', $user->assignedBranchIds()))
                ->whereIn('status', [
                    \App\Models\PayrollRun::PENDING_APPROVAL,
                    \App\Models\PayrollRun::APPROVED,
                    \App\Models\PayrollRun::PARTIALLY_PAID,
                ])
                ->count()
            : 0;

        $operationsItems[] = [
            'label' => __('hr.payroll_finance_nav'),
            'icon' => 'bi-cash-coin',
            'route' => 'tenant.accounting.payroll.index',
            'pattern' => 'tenant.accounting.payroll.*',
            'badge' => $payrollActionCount > 0 ? (string) $payrollActionCount : null,
            'badge_class' => 'sf-badge-danger',
        ];
    }
    if (!empty($operationsItems)) {
        $operationsItems[0]['section_header'] = __('accounting.nav_section_operations');
    }

    $booksItems = [];
    if ($accountingAccess->canViewJournals($user)) {
        $booksItems[] = [
            'label' => __('accounting.journals'),
            'icon' => 'bi-journal-bookmark',
            'route' => 'tenant.accounting.journals.index',
            'pattern' => 'tenant.accounting.journals.*',
        ];
    }
    if (!empty($booksItems)) {
        $booksItems[0]['section_header'] = __('accounting.nav_section_books');
    }

    $setupItems = [];
    if ($accountingAccess->canView($user)) {
        $setupItems[] = [
            'label' => __('accounting.chart'),
            'icon' => 'bi-diagram-3',
            'route' => 'tenant.accounting.accounts.index',
            'pattern' => 'tenant.accounting.accounts.*',
        ];
    }
    if ($accountingAccess->canViewOpeningBalances($user)) {
        $setupItems[] = [
            'label' => __('accounting.opening_balances'),
            'icon' => 'bi-sliders2',
            'route' => 'tenant.accounting.opening-balances.index',
            'pattern' => 'tenant.accounting.opening-balances.*',
        ];
    }
    if ($accountingAccess->canViewMappings($user)) {
        $setupItems[] = [
            'label' => __('accounting.account_mappings'),
            'icon' => 'bi-diagram-2',
            'route' => 'tenant.accounting.mappings.index',
            'pattern' => 'tenant.accounting.mappings.*',
        ];
    }
    if ($accountingAccess->canViewCalendar($user)) {
        $setupItems[] = [
            'label' => __('accounting.financial_years'),
            'icon' => 'bi-calendar3',
            'route' => 'tenant.accounting.years.index',
            'pattern' => 'tenant.accounting.years.*',
        ];
    }
    if (!empty($setupItems)) {
        $setupItems[0]['section_header'] = __('accounting.nav_section_setup');
    }

    $accountingItems = array_merge($operationsItems, $booksItems, $setupItems);
    if ($accountingItems) {
        if (isset($menuGroups[__('messages.system')])) {
            $systemGroup = $menuGroups[__('messages.system')];
            unset($menuGroups[__('messages.system')]);
            $menuGroups[__('accounting.module')] = $accountingItems;
            $menuGroups[__('messages.system')] = $systemGroup;
        } else {
            $menuGroups[__('accounting.module')] = $accountingItems;
        }
    }

    $business = $user ? $user->business : null;
    $businessName = $business ? ($business->company_name ?? $business->name ?? 'Hotel & Business') : business_setting('business_name', config('app.name', 'Hotel Management'));
    
    $allBranches = $business ? $business->branches : collect([]);
    $assignedBranch = $user->branch_id ? ($user->branch ?? $allBranches->firstWhere('id', (int) $user->branch_id)) : null;
    $userBranches = !$user->isBusinessOwner() && !$user->canAccessMultipleBranches() && $assignedBranch ? collect([$assignedBranch]) : $allBranches;
    $activeBranch = !$user->isBusinessOwner() && !$user->canAccessMultipleBranches() && $assignedBranch
        ? $assignedBranch
        : ($userBranches->firstWhere('id', (int) session('branch_id'))
            ?? $userBranches->where('is_main', true)->first()
            ?? $userBranches->first());
    $activeBranchName = $activeBranch?->name ?? session('branch_name');
    if (!$activeBranchName && $userBranches->count() > 0) {
        $mainBranch = $userBranches->where('is_main', true)->first();
        $activeBranchName = $mainBranch ? $mainBranch->name : $userBranches->first()->name;
    }
    if (request()->routeIs('tenant.dashboard.consolidated')) {
        $activeBranchName = __('consolidated_dashboard.title');
    }
    if (!$activeBranchName) {
        $activeBranchName = $businessName;
    }

    $brandLogo = $activeBranch?->logo_url ?: $business?->logo_url;
@endphp

<aside class="sf-sidebar" id="sellerSidebar">
    <a class="sf-brand py-2" href="{{ Route::has($dashboardRoute) ? route($dashboardRoute) : url('/') }}" title="{{ $activeBranchName }} — {{ $businessName }}">
        @if(!empty($brandLogo))
            <span class="sf-brand-mark p-0 overflow-hidden" style="background: #ffffff; border: 1px solid var(--sf-line, #e2e8f0); display: grid; place-items: center; border-radius: 10px;">
                <img src="{{ $brandLogo }}" alt="{{ $businessName }}" style="width: 36px; height: 36px; object-fit: contain; padding: 2px; border-radius: 9px;">
            </span>
        @else
            <span class="sf-brand-mark" style="background: rgba(37, 99, 235, 0.12); color: #2563eb;">
                <i class="bi bi-building"></i>
            </span>
        @endif
        <div class="sf-brand-name d-flex flex-column min-w-0" style="line-height: 1.25;">
            <span class="fw-extrabold text-truncate" style="font-size: 15px; color: var(--bs-heading-color, inherit);">
                {{ $activeBranchName }}
            </span>
            <small class="font-micro text-truncate text-muted" style="font-size: 10px; font-weight: 600;">
                {{ $businessName }}
            </small>
        </div>
    </a>

    <nav class="sf-nav" aria-label="Seller navigation">
        @php
            $routeMatches = function ($patterns) {
                return request()->routeIs(...(array) $patterns);
            };
        @endphp
        @foreach($menuGroups as $group => $items)
            @php
                $collapsibleGroup = in_array($group, [__('messages.reports_menu'), __('messages.system'), __('accounting.module'), __('hr.module')], true);
                $groupExpanded = false;
                $groupBadgeCount = 0;
                if ($collapsibleGroup) {
                    $groupId = match ($group) {
                        __('messages.reports_menu') => 'sidebar-reports-group',
                        __('accounting.module') => 'sidebar-accounting-group',
                        __('hr.module') => 'sidebar-hr-group',
                        default => 'sidebar-system-group',
                    };
                    $groupIcon = match ($group) {
                        __('messages.reports_menu') => 'bi-bar-chart',
                        __('accounting.module') => 'bi-calculator',
                        __('hr.module') => 'bi-people',
                        default => 'bi-gear',
                    };
                    foreach ($items as $groupItem) {
                        foreach ($groupItem['items'] ?? [$groupItem] as $groupLink) {
                            if (isset($groupLink['pattern']) && $routeMatches($groupLink['pattern'])) {
                                $groupExpanded = true;
                            }
                            if (!empty($groupLink['badge']) && is_numeric($groupLink['badge'])) {
                                $groupBadgeCount += (int) $groupLink['badge'];
                            }
                        }
                    }
                }
            @endphp
            @if($collapsibleGroup)
                <a class="sf-nav-link {{ $groupExpanded ? 'active' : '' }}"
                   href="#{{ $groupId }}" data-bs-toggle="collapse" role="button"
                   aria-expanded="{{ $groupExpanded ? 'true' : 'false' }}" aria-controls="{{ $groupId }}"
                   title="{{ $group }}">
                    <i class="bi {{ $groupIcon }}"></i>
                    <span>{{ $group }}</span>
                    @if($groupBadgeCount > 0)
                        <small class="sf-nav-badge sf-badge-danger me-1">{{ $groupBadgeCount }}</small>
                    @endif
                    <i class="bi bi-chevron-right chevron-icon"></i>
                </a>
                <div class="collapse {{ $groupExpanded ? 'show' : '' }}" id="{{ $groupId }}">
                    <div class="sf-nav-submenu">
            @else
                <div class="sf-nav-label">{{ $group }}</div>
            @endif
            @foreach($items as $item)
                @if(isset($item['items']))
                    @php
                        $anyChildActive = false;
                        foreach ($item['items'] as $subItem) {
                            if ($routeMatches($subItem['pattern'])) {
                                $anyChildActive = true;
                                break;
                            }
                        }
                        $isExpanded = $anyChildActive || !empty($item['default_open']);
                    @endphp
                    <a class="sf-nav-link {{ $anyChildActive ? 'active' : '' }}"
                       href="#{{ $item['id'] }}"
                       data-bs-toggle="collapse"
                       role="button"
                       aria-expanded="{{ $isExpanded ? 'true' : 'false' }}"
                       aria-controls="{{ $item['id'] }}"
                       title="{{ $item['label'] }}">
                        <i class="bi {{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                        <i class="bi bi-chevron-right chevron-icon"></i>
                    </a>
                    <div class="collapse {{ $isExpanded ? 'show' : '' }}" id="{{ $item['id'] }}">
                        <div class="sf-nav-submenu">
                            @foreach($item['items'] as $subItem)
                                @php
                                    $hasSubRoute = Route::has($subItem['route']);
                                    $isSubActive = $routeMatches($subItem['pattern']);
                                    $subRouteParams = in_array($subItem['route'], ['tenant.inventory.index', 'tenant.products.create'], true) && $activeBranchId
                                        ? ['branch_id' => $activeBranchId]
                                        : [];
                                @endphp
                                <a class="sf-nav-link {{ $isSubActive ? 'active' : '' }}"
                                   href="{{ $hasSubRoute ? route($subItem['route'], $subRouteParams) : '#' }}"
                                   title="{{ $subItem['label'] }}">
                                    <i class="bi {{ $subItem['icon'] }}"></i>
                                    <span>{{ $subItem['label'] }}</span>
                                    @isset($subItem['badge'])<small class="sf-nav-badge">{{ $subItem['badge'] }}</small>@endisset
                                </a>
                            @endforeach
                        </div>
                    </div>
                @else
                    @if(!empty($item['section_header']))
                        <div class="sf-nav-section-header">
                            <span>{{ $item['section_header'] }}</span>
                        </div>
                    @endif
                    @php
                        $hasRoute = isset($item['route']) && Route::has($item['route']);
                        $isActive = isset($item['pattern']) && $routeMatches($item['pattern'])
                            && (!isset($item['exclude_pattern']) || !request()->routeIs($item['exclude_pattern']));
                        $routeParams = $item['route_params'] ?? [];
                        $routeParams = isset($item['route']) && in_array($item['route'], ['tenant.inventory.index', 'tenant.products.create'], true) && $activeBranchId
                            ? ['branch_id' => $activeBranchId]
                            : $routeParams;
                    @endphp
                    <a class="sf-nav-link {{ $isActive ? 'active' : '' }}"
                       href="{{ $hasRoute ? route($item['route'], $routeParams) : '#' }}"
                       title="{{ $item['label'] ?? '' }}">
                        <i class="bi {{ $item['icon'] ?? '' }}"></i>
                        <span>{{ $item['label'] ?? '' }}</span>
                        <small class="sf-nav-badge {{ $item['badge_class'] ?? '' }}" @isset($item['badge_id']) id="{{ $item['badge_id'] }}" @endisset style="{{ (isset($item['badge']) && $item['badge'] !== null) ? '' : 'display:none' }}">{{ $item['badge'] ?? '' }}</small>
                    </a>
                @endif
            @endforeach
            @if($collapsibleGroup)
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="sf-sidebar-footer">
        @include('layouts.partials.support-widget')
    </div>
</aside>

<div class="sf-overlay" id="sellerOverlay"></div>
