<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\TableApiController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\ServiceCategoryController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\ServiceRecordController;
use App\Http\Controllers\Api\ServiceRequestController;
use App\Http\Controllers\Api\UnitController;
use App\Http\Controllers\Api\BusinessSettingController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\ExternalOrderController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\BranchToolController;
use App\Http\Controllers\Api\BranchToolTransferController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public Authentication Routes
Route::post('/login', [AuthController::class, 'login']);
Route::post('/normalcustomer/login', [AuthController::class, 'normalCustomerLogin']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/customer/register', [AuthController::class, 'customerRegister']);
Route::post('/seller/login', [AuthController::class, 'sellerLogin']);
Route::post('/staff/login', [AuthController::class, 'staffLogin']);
Route::get('/business-categories', [AuthController::class, 'fetchBusinessCategories']);
Route::get('/system-info', [AuthController::class, 'getSystemInfo']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Discovery Routes
Route::get('/shops', [\App\Http\Controllers\Api\ShopController::class, 'index']);
Route::get('/shops/{branch}', [\App\Http\Controllers\Api\ShopController::class, 'show']);
Route::get('/shop-categories', [\App\Http\Controllers\Api\ShopController::class, 'categories']);
Route::get('/explore/events', [\App\Http\Controllers\Api\ShopController::class, 'allEvents']);
Route::get('/explore/products', [\App\Http\Controllers\Api\ShopController::class, 'exploreProducts']);
Route::get('/explore/products/{product}', [\App\Http\Controllers\Api\ShopController::class, 'showProduct']);
Route::post('/explore/orders', [\App\Http\Controllers\Api\ShopController::class, 'placeOrder']);
Route::post('/explore/products/{id}/toggle-like', [\App\Http\Controllers\Api\ShopController::class, 'toggleProductLike']);
Route::get('/explore/my-orders', [\App\Http\Controllers\Api\ShopController::class, 'myOrders']);
Route::get('/explore/services', [\App\Http\Controllers\Api\ShopController::class, 'exploreServices']);
Route::post('/explore/service-requests', [\App\Http\Controllers\Api\ShopController::class, 'requestService']);
Route::post('/explore/contact', [\App\Http\Controllers\Api\ShopController::class, 'contactBranch']);
Route::get('/explore/branches/{branch}/events', [\App\Http\Controllers\Api\ShopController::class, 'branchEvents']);
Route::post('/explore/branches/{branch}/events/{event}/book', [\App\Http\Controllers\Api\ShopController::class, 'bookBranchEvent']);

Route::prefix('explore/ecommerce-chats')->group(function () {
    Route::post('/init', [\App\Http\Controllers\Api\EcommerceChatController::class, 'getOrCreateChat']);
    Route::get('/unread-count', [\App\Http\Controllers\Api\EcommerceChatController::class, 'unreadCount']);
    Route::get('/', [\App\Http\Controllers\Api\EcommerceChatController::class, 'getMyChats']);
    Route::get('/{chat}', [\App\Http\Controllers\Api\EcommerceChatController::class, 'getChat']);
    Route::post('/{chat}/customer', [\App\Http\Controllers\Api\EcommerceChatController::class, 'updateCustomer']);
    Route::get('/{chat}/products', [\App\Http\Controllers\Api\EcommerceChatController::class, 'getChatProducts']);
    Route::get('/{chat}/messages', [\App\Http\Controllers\Api\EcommerceChatController::class, 'getMessages']);
    Route::post('/{chat}/messages', [\App\Http\Controllers\Api\EcommerceChatController::class, 'sendMessage']);
    Route::delete('/{chat}/messages/{message}', [\App\Http\Controllers\Api\EcommerceChatController::class, 'deleteMessage']);
});

Route::get('/external', [ExternalOrderController::class, 'getNearbyBranches']);
Route::get('/lounge-images', [BusinessSettingController::class, 'getLoungeImages']);
Route::get('/hotel/info', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'getHotelInfo']);
Route::get('/hotel/branches', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'getHotelBranches']);
Route::get('/hotel/rooms', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'getRooms']);
Route::post('/hotel/reservations', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'makeReservation']);
Route::get('/hotel/reservations/{booking_number}', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'getReservationStatus']);
Route::post('/hotel/reservations/{booking_number}/cancel', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'cancelReservation'])->middleware('throttle:10,1');
Route::post('/hotel/reservations/{booking_number}/upload-proof', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'uploadPaymentProof']);
Route::post('/hotel/reservations/{booking_number}/verify', [\App\Http\Controllers\Api\HotelReservationApiController::class, 'verifyReservation']);

// Guest ChatBolt & Room Details Routes
Route::get('/guest/room-details/{room_id}', [\App\Http\Controllers\Api\GuestRoomServiceController::class, 'getRoomDetails']);
Route::post('/guest/room/{room_id}/request', [\App\Http\Controllers\Api\GuestRoomServiceController::class, 'createRoomRequest']);

Route::prefix('guest/chat')->group(function () {
    Route::get('/conversation', [\App\Http\Controllers\Api\GuestChatController::class, 'getOrCreateConversation']);
    Route::get('/{conversationUuid}/messages', [\App\Http\Controllers\Api\GuestChatController::class, 'getMessages']);
    Route::post('/{conversationUuid}/messages', [\App\Http\Controllers\Api\GuestChatController::class, 'sendMessage']);
    Route::post('/{conversationUuid}/read', [\App\Http\Controllers\Api\GuestChatController::class, 'markAsRead']);
    Route::post('/{conversationUuid}/typing', [\App\Http\Controllers\Api\GuestChatController::class, 'sendTyping']);
});

// Guest Voice Call API Routes
Route::prefix('guest/voice-calls')->group(function () {
    Route::post('/', [\App\Http\Controllers\Api\GuestVoiceCallController::class, 'initiateCall']);
    Route::get('/{uuid}', [\App\Http\Controllers\Api\GuestVoiceCallController::class, 'getCallStatus']);
    Route::post('/{uuid}/cancel', [\App\Http\Controllers\Api\GuestVoiceCallController::class, 'cancelCall']);
    Route::post('/{uuid}/token', [\App\Http\Controllers\Api\GuestVoiceCallController::class, 'getToken']);
    Route::post('/{uuid}/end', [\App\Http\Controllers\Api\GuestVoiceCallController::class, 'endCall']);
});


// Protected Routes
Route::middleware(['auth:sanctum', 'registration.verified'])->group(function () {
        Route::prefix('leads')->name('api.leads.')->group(function () {
            $c = \App\Http\Controllers\Tenant\SalesLeadController::class;
            Route::get('/', [$c, 'index'])->name('index');
            Route::get('/options', [$c, 'options'])->name('options');
            Route::get('/dashboard', [$c, 'dashboard'])->name('dashboard');
            Route::get('/follow-ups', [$c, 'followUps'])->name('follow-ups');
            Route::get('/create', [$c, 'create'])->name('create');
            Route::post('/', [$c, 'store'])->name('store');
            Route::get('/{lead}/edit', [$c, 'edit'])->whereNumber('lead')->name('edit');
            Route::get('/{lead}', [$c, 'show'])->whereNumber('lead')->name('show');
            Route::put('/{lead}', [$c, 'update'])->whereNumber('lead')->name('update');
            Route::delete('/{lead}', [$c, 'destroy'])->whereNumber('lead')->name('destroy');
            Route::get('/{lead}/activities', [$c, 'activities'])->whereNumber('lead')->name('activities');
            Route::post('/{lead}/activities', [$c, 'activity'])->whereNumber('lead')->name('activities.store');
            Route::post('/{lead}/follow-ups', [$c, 'schedule'])->whereNumber('lead')->name('follow-ups.store');
            Route::patch('/{lead}/follow-ups/{followUp}/complete', [$c, 'completeFollowUp'])->whereNumber('lead')->whereNumber('followUp')->name('follow-ups.complete');
            Route::patch('/{lead}/status', [$c, 'status'])->whereNumber('lead')->name('status');
            Route::post('/{lead}/convert', [$c, 'convert'])->whereNumber('lead')->name('convert');
        });

    Route::prefix('superadmin')->middleware('super_admin')->group(function () {
        $controller = \App\Http\Controllers\Api\SuperAdminDashboardController::class;
        Route::get('/dashboard', [$controller, 'dashboard']);
        Route::get('/businesses', [$controller, 'businesses']);
        Route::get('/plans', [$controller, 'plans']);
        Route::get('/payments', [$controller, 'payments']);
        Route::get('/branches', [$controller, 'branches']);
        $management = \App\Http\Controllers\Api\SuperAdminManagementController::class;
        $resources = 'customer-prospects|customer-visits|finance-transactions';
        Route::get('/{resource}', [$management, 'index'])->where('resource', $resources);
        Route::post('/{resource}', [$management, 'store'])->where('resource', $resources);
        Route::put('/{resource}/{id}', [$management, 'update'])->where('resource', $resources)->whereNumber('id');
        Route::delete('/{resource}/{id}', [$management, 'destroy'])->where('resource', $resources)->whereNumber('id');
    });
    // Staff E-commerce Chat Routes
    Route::prefix('staff/ecommerce-chats')->group(function () {
        Route::get('/', [\App\Http\Controllers\Api\EcommerceChatController::class, 'getStaffChats']);
        Route::get('/{chat}/messages', [\App\Http\Controllers\Api\EcommerceChatController::class, 'staffGetChatMessages']);
        Route::post('/{chat}/messages', [\App\Http\Controllers\Api\EcommerceChatController::class, 'staffSendMessage']);
    });


    // Staff Voice Call API Routes
    Route::prefix('voice-calls')->group(function () {
        Route::post('/{uuid}/answer', [\App\Http\Controllers\Api\VoiceCallController::class, 'answerCall']);
        Route::post('/{uuid}/decline', [\App\Http\Controllers\Api\VoiceCallController::class, 'declineCall']);
        Route::post('/{uuid}/token', [\App\Http\Controllers\Api\VoiceCallController::class, 'getToken']);
        Route::post('/{uuid}/end', [\App\Http\Controllers\Api\VoiceCallController::class, 'endCall']);
        Route::get('/active', [\App\Http\Controllers\Api\VoiceCallController::class, 'getActiveCall']);
        Route::get('/history', [\App\Http\Controllers\Api\VoiceCallController::class, 'getCallHistory']);
    });

    Route::post('/explore/orders/{id}/confirm-receipt', [\App\Http\Controllers\Api\ShopController::class, 'confirmOrderReceipt']);

    // Auth & Sync
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::post('/update-profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/seller/live-sync', [AuthController::class, 'liveSync']);
    Route::post('/businesses/request-deletion', [AuthController::class, 'requestAccountDeletion']);

    // Inventory Management
    Route::apiResource('categories', CategoryController::class);
    Route::post('/products/update-barcode', [ProductController::class, 'updateBarcode']);
    Route::match(['post', 'put', 'patch'], '/products/{product}/barcode', [ProductController::class, 'updateBarcode']);
    Route::post('/products/{product}/adjust-stock', [ProductController::class, 'adjustStock']);
    Route::post('/products/{product}/toggle-online', [ProductController::class, 'toggleOnlineStatus']);
    Route::get('/products/{product}/stock-movements', [ProductController::class, 'stockMovements']);
    Route::post('/inventory/import', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'apiImport']);
    Route::get('/inventory/template', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'downloadTemplate']);
    Route::get('/inventory/products-template', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'apiDownloadProductsForUpdate']);
    Route::get('/products/{product}/serial-setup', [\App\Http\Controllers\Api\ProductSerialApiController::class, 'setup']);
    Route::get('/products/{product}/serials', [\App\Http\Controllers\Api\ProductSerialApiController::class, 'index']);
    Route::post('/products/{product}/serials', [\App\Http\Controllers\Api\ProductSerialApiController::class, 'store']);
    Route::put('/product-serials/{serial}', [\App\Http\Controllers\Api\ProductSerialApiController::class, 'updateIdentifier']);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('units', UnitController::class);

    // Sales Management
    Route::get('/sales/create/data', [SaleController::class, 'createData']);
    Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice']);
    Route::post('/sales/{sale}/payments', [SaleController::class, 'addPayment']);
    Route::post('/sales/{sale}/returns', [SaleController::class, 'returnItems']);
    Route::post('/sales/import', [\App\Http\Controllers\Tenant\SaleImportController::class, 'apiImport']);
    Route::get('/sales/template', [\App\Http\Controllers\Tenant\SaleImportController::class, 'downloadTemplate']);
    Route::apiResource('sales', SaleController::class);

    // Purchase Management
    Route::patch('/purchase-batches/{batch}/prices', [\App\Http\Controllers\Api\BatchPriceController::class, 'update']);
    Route::get('/purchases/create-data', [PurchaseController::class, 'createData']);
    Route::get('/purchase-inventory-history', [PurchaseController::class, 'inventoryHistory']);
    Route::post('/purchases/{purchase}/payments', [PurchaseController::class, 'addPayment']);
    Route::post('/purchases/{purchase}/activate', [PurchaseController::class, 'activate']);
    Route::apiResource('purchases', PurchaseController::class);

    // Service Management
    Route::apiResource('service-categories', ServiceCategoryController::class);
    Route::apiResource('services', ServiceController::class);
    Route::apiResource('service-records', ServiceRecordController::class);
    
    // Service Request Management
    Route::apiResource('service-requests', ServiceRequestController::class);
    Route::get('/service-requests/{service_request}/dispatch-data', [ServiceRequestController::class, 'getDispatchData']);
    Route::post('/service-requests/{service_request}/dispatch', [ServiceRequestController::class, 'dispatch']);
    Route::post('/service-requests/{service_request}/payment', [ServiceRequestController::class, 'recordPayment']);

    // Branch Tool Management
    Route::apiResource('branch-tools', BranchToolController::class);
    Route::put('/branch-tools/{branch_tool}/condition', [BranchToolController::class, 'updateCondition']);

    // Branch Tool Transfer Management
    Route::apiResource('branch-tool-transfers', BranchToolTransferController::class);
    Route::post('/branch-tool-transfers/{transfer}/action', [BranchToolTransferController::class, 'updateStatus']);

    // Stock Transfer Management (Product Stock Transfers between Branches)
    Route::get('/stock-transfers/create-data', [\App\Http\Controllers\Api\StockTransferApiController::class, 'createData']);
    Route::get('/stock-transfers/{transfer}/export-pdf', [\App\Http\Controllers\Api\StockTransferApiController::class, 'downloadPdf']);
    Route::post('/stock-transfers/{transfer}/receive', [\App\Http\Controllers\Api\StockTransferApiController::class, 'receive']);
    Route::post('/stock-transfers/{transfer}/cancel', [\App\Http\Controllers\Api\StockTransferApiController::class, 'cancel']);
    Route::apiResource('stock-transfers', \App\Http\Controllers\Api\StockTransferApiController::class);

    // Branch Management
    Route::get('/branches', [AuthController::class, 'fetchBranches']);
    Route::get('/branches/{branch}', [AuthController::class, 'showBranch']);
    Route::post('/branches', [AuthController::class, 'createBranch']);
    Route::put('/branches/{branch}', [AuthController::class, 'updateBranch']);

    // Order Management
    Route::get('/orders/unread-count', [OrderController::class, 'unreadCount']);
    Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show', 'update', 'destroy']);

    // Staff Management
    Route::get('/staff', [AuthController::class, 'getStaff']);
    Route::post('/staff', [AuthController::class, 'createStaff']);
    Route::put('/staff/{staff}', [AuthController::class, 'updateStaff']);
    Route::delete('/staff/{staff}', [AuthController::class, 'deleteStaff']);
    Route::put('/staff/{staff}/permissions', [AuthController::class, 'updateStaffPermissions']);

    // Expense Management
    Route::apiResource('expenses', \App\Http\Controllers\Api\ExpenseController::class);

    // Event Management
    Route::apiResource('events', \App\Http\Controllers\Api\EventController::class);

    // Customer & Supplier Management
    Route::apiResource('customers', CustomerController::class);
    Route::apiResource('suppliers', SupplierController::class);

    // Reports
    Route::get('/reports/summary', [\App\Http\Controllers\Tenant\ReportController::class, 'apiSummary']);

    Route::get('/reports/sales', [\App\Http\Controllers\Tenant\ReportController::class, 'apiSales']);
    Route::get('/reports/sales/export-pdf', [\App\Http\Controllers\Tenant\ReportController::class, 'salesExportPdf']);
    Route::get('/reports/profit', [\App\Http\Controllers\Tenant\ReportController::class, 'apiProfit']);
    Route::get('/reports/expenses', [\App\Http\Controllers\Tenant\ReportController::class, 'apiExpenses']);
    Route::get('/reports/adjustments', [\App\Http\Controllers\Tenant\ReportController::class, 'apiAdjustments']);
    Route::get('/reports/inventory', [\App\Http\Controllers\Tenant\ReportController::class, 'apiInventory']);
    Route::get('/reports/inventory/export-pdf', [\App\Http\Controllers\Tenant\ReportController::class, 'inventoryExportPdf']);
    Route::get('/reports/products/{product}/export-pdf', [\App\Http\Controllers\Tenant\ReportController::class, 'productTracingExportPdf']);
    Route::get('/reports/executive-pulse', [\App\Http\Controllers\Tenant\ReportController::class, 'apiExecutivePulse']);
    Route::get('/reports/fast-moving-products', [\App\Http\Controllers\Tenant\ReportController::class, 'apiFastMovingProducts']);
    Route::get('/reports/consolidated', [\App\Http\Controllers\Tenant\ReportController::class, 'apiConsolidated']);
    Route::get('/reports/consolidated/export-pdf', [\App\Http\Controllers\Tenant\ReportController::class, 'consolidatedExportPdf']);

    // Business Settings & Subscriptions
    Route::get('/settings', [BusinessSettingController::class, 'getSettings']);
    Route::put('/settings', [BusinessSettingController::class, 'updateSettings']);
    Route::get('/settings/invoice', [BusinessSettingController::class, 'getInvoiceSettings']);
    Route::post('/settings/invoice', [BusinessSettingController::class, 'updateInvoiceSettings']);
    Route::post('/settings/lounge-images', [BusinessSettingController::class, 'uploadLoungeImage']);
    Route::delete('/settings/lounge-images/{loungeImage}', [BusinessSettingController::class, 'deleteLoungeImage']);
    Route::get('/subscription', [BusinessSettingController::class, 'getSubscription']);
    Route::get('/plans', [BusinessSettingController::class, 'getPlans']);
    Route::get('/payment-accounts', [BusinessSettingController::class, 'getPaymentAccounts']);
    Route::post('/subscription/upgrade', [BusinessSettingController::class, 'upgradeSubscription']);

    // Table Management
    Route::get('/tables', [TableApiController::class, 'index']);
    Route::post('/tables', [TableApiController::class, 'store']);
    Route::put('/tables/{table}', [TableApiController::class, 'update']);
    Route::delete('/tables/{table}', [TableApiController::class, 'destroy']);
    Route::post('/tables/update-layout', [TableApiController::class, 'updateLayout']);
    Route::post('/tables/{table}/generate-qr', [TableApiController::class, 'generateQr']);

    Route::post('/gettheproductnear', [ExternalOrderController::class, 'getOnlineNearbyProducts']);
});

// Internal StockFlow Count team authentication.
Route::prefix('stock-count')->group(function () {
    Route::post('login', [\App\Http\Controllers\Api\StockCountAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [\App\Http\Controllers\Api\StockCountAuthController::class, 'me']);
        Route::post('logout', [\App\Http\Controllers\Api\StockCountAuthController::class, 'logout']);
    });
});

// Project-scoped staging APIs: never post to the official inventory ledger.
Route::prefix('counting/projects')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\StockCountProjectController::class, 'index']);
    Route::post('/', [\App\Http\Controllers\Api\StockCountProjectController::class, 'store']);
    Route::get('/options', [\App\Http\Controllers\Api\StockCountProjectController::class, 'options']);
    Route::get('/{project}/summary', [\App\Http\Controllers\Api\StockCountProjectController::class, 'summary']);
    Route::get('/{project}/team-options', [\App\Http\Controllers\Api\StockCountProjectController::class, 'teamOptions']);
    Route::get('/{project}', [\App\Http\Controllers\Api\StockCountProjectController::class, 'show']);
    Route::patch('/{project}', [\App\Http\Controllers\Api\StockCountProjectController::class, 'update']);
    Route::post('/{project}/members', [\App\Http\Controllers\Api\StockCountProjectController::class, 'assign']);
    Route::post('/{project}/zones', [\App\Http\Controllers\Api\StockCountProjectController::class, 'zone']);
    Route::patch('/{project}/zones/{zone}', [\App\Http\Controllers\Api\StockCountProjectController::class, 'updateZone']);
    Route::put('/{project}/zones/{zone}/members', [\App\Http\Controllers\Api\StockCountProjectController::class, 'assignZone']);
    Route::get('/{project}/temp-products', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'index']);
    Route::post('/{project}/temp-products', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'store']);
    Route::get('/{project}/temp-products/{product}', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'show']);
    Route::patch('/{project}/temp-products/{product}', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'update']);
    Route::get('/{project}/temp-products/{product}/matches', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'matches']);
    Route::post('/{project}/temp-products/{product}/match', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'match']);
    Route::post('/{project}/temp-products/{product}/approve', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'approve']);
    Route::post('/{project}/temp-products/{product}/reject', [\App\Http\Controllers\Api\StockCountTempProductController::class, 'reject']);
    Route::get('/{project}/entries', [\App\Http\Controllers\Api\StockCountEntryController::class, 'index']);
    Route::post('/{project}/entries', [\App\Http\Controllers\Api\StockCountEntryController::class, 'store']);
    Route::get('/{project}/totals', [\App\Http\Controllers\Api\StockCountEntryController::class, 'totals']);
});
