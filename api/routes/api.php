<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\JawwalController;
use App\Http\Controllers\Api\BackupController;
use App\Http\Controllers\Api\StoreController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BroadbandController;
use App\Http\Controllers\Api\CardCategoryController;
use App\Http\Controllers\Api\CardSaleController;
use App\Http\Controllers\Api\CardStockController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DistributorController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\FundController;
use App\Http\Controllers\Api\HotspotController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\IspCardController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\MoneyController;
use App\Http\Controllers\Api\NetworkDeviceController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OvertimeController;
use App\Http\Controllers\Api\PaymentAccountController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\SalaryController;
use App\Http\Controllers\Api\SetupController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SmsController;
use App\Http\Controllers\Api\StateController;
use App\Http\Controllers\Api\SubscriberController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/state', [StateController::class, 'index']);
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:25,10');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:25,10');

// Hotspot (public)
Route::post('/hotspot/login', [HotspotController::class, 'login'])->middleware('throttle:25,10');

// Public store
Route::get('/store/catalog',                    [StoreController::class, 'catalog']);
Route::get('/store/palpay/catalog',              [StoreController::class, 'palPayCatalog']);
Route::post('/store/palpay/orders',              [StoreController::class, 'palPayCreateOrder'])->middleware('throttle:10,10');
Route::post('/store/palpay/orders/{token}/verify',[StoreController::class, 'palPayVerifyOtp'])->middleware('throttle:15,5');
Route::post('/store/palpay/orders/{token}/resend',[StoreController::class, 'palPayResendOtp'])->middleware('throttle:5,10');
Route::post('/store/palpay/lookup',              [StoreController::class, 'palPayLookup'])->middleware('throttle:10,5');
Route::post('/store/orders',                    [StoreController::class, 'createOrder'])->middleware('throttle:10,10');
Route::post('/store/orders/{token}/verify',     [StoreController::class, 'verifyOtp'])->middleware('throttle:15,5');
Route::post('/store/orders/{token}/resend',     [StoreController::class, 'resendOtp'])->middleware('throttle:5,10');
Route::get('/store/orders/{token}',             [StoreController::class, 'getOrder']);

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);
    Route::post('/me/password', [AuthController::class, 'changePassword']);
    Route::post('/me/avatar',   [AuthController::class, 'updateAvatar']);
    Route::put('/me/profile',   [AuthController::class, 'updateProfile']);

    // Attendance (employee)
    Route::get('/me/home',         [AttendanceController::class, 'home']);
    Route::get('/me/attendance',   [AttendanceController::class, 'myAttendance']);
    Route::post('/attendance/in',  [AttendanceController::class, 'checkIn']);
    Route::post('/attendance/out', [AttendanceController::class, 'checkOut']);
    Route::post('/exits/out',      [AttendanceController::class, 'exitOut']);
    Route::post('/exits/back',     [AttendanceController::class, 'exitBack']);

    // Overtime (employee)
    Route::post('/overtime',       [OvertimeController::class, 'store']);
    Route::delete('/overtime/{id}',[OvertimeController::class, 'destroy']);

    // Notifications
    Route::get('/me/notifications',           [NotificationController::class, 'index']);
    Route::get('/me/notifications/count',     [NotificationController::class, 'count']);
    Route::post('/me/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/me/notifications/{id}/read',[NotificationController::class, 'readOne']);

    // Tasks (employee)
    Route::get('/me/tasks',               [TaskController::class, 'myTasks']);
    Route::post('/tasks/extra',           [TaskController::class, 'storeExtra']);
    Route::post('/tasks/{id}/submit',     [TaskController::class, 'submit']);
    Route::post('/tasks/{id}/unsubmit',   [TaskController::class, 'unsubmit']);
    Route::get('/tasks/{id}/comments',    [TaskController::class, 'comments']);
    Route::post('/tasks/{id}/comments',   [TaskController::class, 'addComment']);

    // Money (employee)
    Route::get('/me/money',               [MoneyController::class, 'myMoney']);
    Route::post('/money',                 [MoneyController::class, 'store']);
    Route::put('/money/{id}',             [MoneyController::class, 'update']);
    Route::delete('/money/{id}',          [MoneyController::class, 'destroy']);
    Route::post('/salaries/{id}/received',[MoneyController::class, 'markReceived']);

    // Inventory (employee)
    Route::get('/inventory/items',         [InventoryController::class, 'items']);
    Route::post('/inventory/withdraw',     [InventoryController::class, 'withdraw']);
    Route::get('/me/withdrawals',          [InventoryController::class, 'myWithdrawals']);
    Route::delete('/inventory/withdrawals/{id}', [InventoryController::class, 'cancelWithdrawal']);
    Route::get('/tasks/{id}/withdrawals',                [InventoryController::class, 'taskWithdrawals']);
    Route::delete('/tasks/{id}/withdrawals/{wid}',       [InventoryController::class, 'cancelTaskWithdrawal']);

    // Leaves (employee)
    Route::get('/me/leaves',      [LeaveController::class, 'myLeaves']);
    Route::post('/leaves',        [LeaveController::class, 'store']);
    Route::delete('/leaves/{id}', [LeaveController::class, 'destroy']);

    // SMS
    Route::post('/sms/send',         [SmsController::class, 'send']);
    Route::get('/sms/balance',       [SmsController::class, 'balance']);
    Route::get('/sms/history',       [SmsController::class, 'history']);
    Route::get('/sms/group-count',   [SmsController::class, 'groupCount']);
    Route::get('/sms/group-members',    [SmsController::class, 'groupMembers']);
    Route::post('/sms/parse-variable',  [SmsController::class, 'parseVariable']);
    Route::post('/sms/send-variable',   [SmsController::class, 'sendVariable']);
    Route::post('/sms/schedule',         [SmsController::class, 'schedule']);
    Route::get('/sms/scheduled',         [SmsController::class, 'scheduledList']);
    Route::delete('/sms/scheduled/{id}', [SmsController::class, 'cancelScheduled']);

    // Admin routes
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Employees & departments
        Route::get('/employees',              [EmployeeController::class, 'index']);
        Route::post('/employees',             [EmployeeController::class, 'store']);
        Route::get('/employees/{id}',         [EmployeeController::class, 'show']);
        Route::put('/employees/{id}',         [EmployeeController::class, 'update']);
        Route::post('/employees/{id}/active', [EmployeeController::class, 'setActive']);
        Route::post('/employees/{id}/avatar', [EmployeeController::class, 'updateAvatar']);
        Route::get('/employees/{id}/shifts',  [EmployeeController::class, 'getShifts']);
        Route::post('/employees/{id}/shifts', [EmployeeController::class, 'saveShifts']);
        Route::get('/departments',            [EmployeeController::class, 'departments']);
        Route::post('/departments',           [EmployeeController::class, 'storeDept']);
        Route::put('/departments/{id}',       [EmployeeController::class, 'updateDept']);
        Route::delete('/departments/{id}',    [EmployeeController::class, 'destroyDept']);

        // Attendance (admin)
        Route::get('/attendance',          [AttendanceController::class, 'index']);
        Route::post('/attendance',         [AttendanceController::class, 'storeAdmin']);
        Route::put('/attendance/{id}',     [AttendanceController::class, 'updateAdmin']);
        Route::delete('/attendance/{id}',  [AttendanceController::class, 'destroyAdmin']);
        Route::post('/exits',              [AttendanceController::class, 'storeExitAdmin']);
        Route::post('/exits/{id}/decide',  [AttendanceController::class, 'decideExit']);
        Route::post('/exits/{id}/back',    [AttendanceController::class, 'exitBackAdmin']);
        Route::delete('/exits/{id}',       [AttendanceController::class, 'destroyExit']);

        // Overtime (admin)
        Route::get('/overtime',              [OvertimeController::class, 'index']);
        Route::post('/overtime/{id}/decide', [OvertimeController::class, 'decide']);

        // Tasks (admin)
        Route::get('/tasks',                [TaskController::class, 'index']);
        Route::get('/tasks/{id}',           [TaskController::class, 'show']);
        Route::get('/tasks/{id}/withdrawals', [InventoryController::class, 'taskWithdrawals']);
        Route::post('/tasks',               [TaskController::class, 'store']);
        Route::put('/tasks/{id}',           [TaskController::class, 'update']);
        Route::post('/tasks/close-all',     [TaskController::class, 'closeAll']);
        Route::post('/tasks/{id}/close',    [TaskController::class, 'close']);
        Route::post('/tasks/{id}/reopen',   [TaskController::class, 'reopen']);
        Route::delete('/tasks/{id}',        [TaskController::class, 'destroy']);

        // Money & salaries (admin)
        Route::get('/money',                 [MoneyController::class, 'index']);
        Route::post('/money',                [MoneyController::class, 'storeAdmin']);
        Route::put('/money/{id}',            [MoneyController::class, 'updateAdmin']);
        Route::post('/money/{id}/decide',    [MoneyController::class, 'decide']);
        Route::delete('/money/{id}',         [MoneyController::class, 'destroyAdmin']);
        Route::get('/salaries',              [SalaryController::class, 'index']);
        Route::get('/salaries/suggest',      [SalaryController::class, 'suggest']);
        Route::post('/salaries',             [SalaryController::class, 'store']);
        Route::delete('/salaries/{id}',      [SalaryController::class, 'destroy']);

        // Cards
        Route::get('/cards',      [CardSaleController::class, 'index']);
        Route::post('/cards',     [CardSaleController::class, 'store']);
        Route::delete('/cards/{id}', [CardSaleController::class, 'destroy']);

        // Distributors
        Route::get('/distributors',                   [DistributorController::class, 'index']);
        Route::post('/distributors',                  [DistributorController::class, 'store']);
        Route::put('/distributors/{id}',              [DistributorController::class, 'update']);
        Route::get('/distributors/{id}',              [DistributorController::class, 'show']);
        Route::post('/distributors/{id}/entries',     [DistributorController::class, 'storeEntry']);
        Route::delete('/distributor-entries/{id}',    [DistributorController::class, 'destroyEntry']);
        Route::post('/distributors/{id}/payments',    [DistributorController::class, 'storePayment']);
        Route::put('/distributor-payments/{id}',      [DistributorController::class, 'updatePayment']);
        Route::delete('/distributor-payments/{id}',   [DistributorController::class, 'destroyPayment']);
        Route::get('/sheets',                         [DistributorController::class, 'sheets']);

        // Inventory (admin)
        Route::get('/inventory',                      [InventoryController::class, 'index']);
        Route::post('/inventory',                     [InventoryController::class, 'store']);
        Route::put('/inventory/{id}',                 [InventoryController::class, 'update']);
        Route::post('/inventory/{id}/restock',        [InventoryController::class, 'restock']);
        Route::delete('/inventory/{id}',              [InventoryController::class, 'destroy']);
        Route::get('/inventory/withdrawals',          [InventoryController::class, 'withdrawals']);
        Route::delete('/inventory/withdrawals/{id}',  [InventoryController::class, 'destroyWithdrawal']);
        Route::post('/inventory-categories',          [InventoryController::class, 'storeCategory']);
        Route::put('/inventory-categories/{id}',      [InventoryController::class, 'updateCategory']);
        Route::delete('/inventory-categories/{id}',   [InventoryController::class, 'destroyCategory']);

        // Card categories & stock
        Route::get('/card-categories',         [CardCategoryController::class, 'index']);
        Route::post('/card-categories',        [CardCategoryController::class, 'store']);
        Route::put('/card-categories/{id}',    [CardCategoryController::class, 'update']);
        Route::delete('/card-categories/{id}', [CardCategoryController::class, 'destroy']);
        Route::get('/card-stock',                     [CardStockController::class, 'index']);
        Route::get('/card-stock/available',           [CardStockController::class, 'available']);
        Route::post('/card-stock/restock',            [CardStockController::class, 'restock']);
        Route::delete('/card-stock/movements/{id}',   [CardStockController::class, 'destroyMovement']);
        Route::get('/card-purchases',                 [CardStockController::class, 'purchases']);
        Route::post('/card-purchases',                [CardStockController::class, 'storePurchase']);
        Route::delete('/card-purchases/{id}',         [CardStockController::class, 'destroyPurchase']);

        // Payment accounts
        Route::get('/pay-accounts',                   [PaymentAccountController::class, 'index']);
        Route::get('/pay-accounts/{id}/transactions', [PaymentAccountController::class, 'transactions']);
        Route::post('/pay-accounts',                  [PaymentAccountController::class, 'store']);
        Route::put('/pay-accounts/{id}',              [PaymentAccountController::class, 'update']);
        Route::delete('/pay-accounts/{id}',           [PaymentAccountController::class, 'destroy']);

        // Hotspot subscribers
        Route::get('/subscribers',                 [SubscriberController::class, 'index']);
        Route::post('/subscribers',                [SubscriberController::class, 'store']);
        Route::get('/subscribers/{id}',            [SubscriberController::class, 'show']);
        Route::put('/subscribers/{id}',            [SubscriberController::class, 'update']);
        Route::delete('/subscribers/{id}',         [SubscriberController::class, 'destroy']);
        Route::post('/subscribers/{id}/payments',  [SubscriberController::class, 'storePayment']);
        Route::delete('/subscriber-payments/{id}', [SubscriberController::class, 'destroyPayment']);
        Route::post('/subscribers/{id}/charges',   [SubscriberController::class, 'storeCharge']);
        Route::delete('/subscriber-charges/{id}',  [SubscriberController::class, 'destroyCharge']);

        // Broadband
        Route::get('/broadband/packages',          [BroadbandController::class, 'packages']);
        Route::get('/broadband/monthly-report',    [BroadbandController::class, 'monthlyReport']);
        Route::get('/broadband',                   [BroadbandController::class, 'index']);
        Route::post('/broadband',                  [BroadbandController::class, 'store']);
        Route::get('/broadband/{id}',              [BroadbandController::class, 'show']);
        Route::put('/broadband/{id}',              [BroadbandController::class, 'update']);
        Route::delete('/broadband/{id}',           [BroadbandController::class, 'destroy']);
        Route::post('/broadband/{id}/payments',    [BroadbandController::class, 'storePayment']);
        Route::post('/broadband/{id}/extend',      [BroadbandController::class, 'extend']);
        Route::put('/broadband/{id}/balance',      [BroadbandController::class, 'adjustBalance']);
        Route::put('/broadband-payments/{id}',     [BroadbandController::class, 'updatePayment']);
        Route::delete('/broadband-payments/{id}',  [BroadbandController::class, 'destroyPayment']);
        Route::post('/broadband/{id}/credits',     [BroadbandController::class, 'storeCredit']);
        Route::delete('/broadband-credits/{id}',   [BroadbandController::class, 'destroyCredit']);
        Route::post('/broadband/{id}/charges',     [BroadbandController::class, 'storeCharge']);
        Route::delete('/broadband-charges/{id}',   [BroadbandController::class, 'destroyCharge']);
        Route::get('/router-credentials',          [BroadbandController::class, 'credentials']);
        Route::post('/router-credentials',         [BroadbandController::class, 'storeCredential']);
        Route::put('/router-credentials/{id}',     [BroadbandController::class, 'updateCredential']);
        Route::delete('/router-credentials/{id}',  [BroadbandController::class, 'destroyCredential']);

        // Network devices
        Route::get('/network-devices',           [NetworkDeviceController::class, 'index']);
        Route::post('/network-devices',          [NetworkDeviceController::class, 'store']);
        Route::put('/network-devices/{id}',      [NetworkDeviceController::class, 'update']);
        Route::delete('/network-devices/{id}',   [NetworkDeviceController::class, 'destroy']);
        Route::post('/subscriber-devices',       [NetworkDeviceController::class, 'storeSubDev']);
        Route::put('/subscriber-devices/{id}',   [NetworkDeviceController::class, 'updateSubDev']);
        Route::delete('/subscriber-devices/{id}',[NetworkDeviceController::class, 'destroySubDev']);
        Route::get('/network-topology',          [NetworkDeviceController::class, 'topology']);
        Route::post('/network-devices/ping',     [NetworkDeviceController::class, 'ping']);

        // Funds (صناديق)
        Route::get('/funds',                              [FundController::class, 'index']);
        Route::get('/funds/{id}/transactions',            [FundController::class, 'transactions']);
        Route::post('/funds/{id}/transactions',           [FundController::class, 'storeTransaction']);
        Route::delete('/fund-transactions/{id}',          [FundController::class, 'destroyTransaction']);

        // Expenses
        Route::get('/expenses',                [ExpenseController::class, 'index']);
        Route::post('/expenses',               [ExpenseController::class, 'store']);
        Route::put('/expenses/{id}',           [ExpenseController::class, 'update']);
        Route::post('/expenses/{id}',          [ExpenseController::class, 'update']); // _method=PUT spoofing for file uploads
        Route::post('/expenses/{id}/reverse',  [ExpenseController::class, 'reverse']);
        Route::delete('/expenses/{id}',        [ExpenseController::class, 'destroy']);

        // Leaves (admin)
        Route::get('/leaves',               [LeaveController::class, 'index']);
        Route::post('/leaves',              [LeaveController::class, 'storeAdmin']);
        Route::post('/leaves/{id}/decide',  [LeaveController::class, 'decide']);
        Route::delete('/leaves/{id}',       [LeaveController::class, 'destroyAdmin']);

        // Roles
        Route::get('/roles',      [RoleController::class, 'index']);
        Route::post('/roles',     [RoleController::class, 'store']);
        Route::put('/roles/{id}', [RoleController::class, 'update']);
        Route::delete('/roles/{id}', [RoleController::class, 'destroy']);

        // ISP cards
        Route::get('/isp-cards',                            [IspCardController::class, 'index']);
        Route::post('/isp-cards',                           [IspCardController::class, 'store']);
        Route::get('/isp-cards/export',                     [IspCardController::class, 'export']);
        Route::get('/isp-cards/printdata',                  [IspCardController::class, 'printData']);
        Route::post('/isp-cards/template',                  [IspCardController::class, 'uploadTemplate']);
        Route::post('/isp-cards/import',                    [IspCardController::class, 'import']);
        Route::put('/isp-cards/{id}',                       [IspCardController::class, 'update']);
        Route::delete('/isp-cards/{id}',                    [IspCardController::class, 'destroy']);
        // Card batches
        Route::get('/card-batches',                         [IspCardController::class, 'batches']);
        Route::post('/card-batches/{id}/apply-template',    [IspCardController::class, 'applyBatchTemplate']);
        Route::delete('/card-batches/{id}',                 [IspCardController::class, 'destroyBatch']);
        // Card templates
        Route::get('/card-templates',                       [IspCardController::class, 'templates']);
        Route::post('/card-templates',                      [IspCardController::class, 'storeTemplate']);
        Route::put('/card-templates/{id}',                  [IspCardController::class, 'updateTemplate']);
        Route::delete('/card-templates/{id}',               [IspCardController::class, 'destroyTemplate']);

        // Jawwal portal
        Route::get('/jawwal/status',          [JawwalController::class, 'authStatus']);
        Route::post('/jawwal/auth/start',     [JawwalController::class, 'authStart']);
        Route::post('/jawwal/auth/send-sms',  [JawwalController::class, 'authSendSms']);
        Route::post('/jawwal/auth/verify',    [JawwalController::class, 'authVerify']);
        Route::post('/jawwal/auth/logout',    [JawwalController::class, 'authLogout']);
        Route::get('/jawwal/orders',          [JawwalController::class, 'orders']);

        // Settings
        Route::get('/settings', [SettingsController::class, 'index']);
        Route::put('/settings', [SettingsController::class, 'update']);
        Route::post('/settings/telegram/verify',  [SettingsController::class, 'telegramVerify']);
        Route::post('/settings/telegram/chat-id', [SettingsController::class, 'telegramChatId']);
        Route::post('/settings/telegram/test',    [SettingsController::class, 'telegramTest']);

        // Backup
        Route::get('/backup/export',  [BackupController::class, 'export']);
        Route::post('/backup/import', [BackupController::class, 'import']);

        // Store orders (admin)
        Route::get('/store-orders',       [StoreController::class, 'adminOrders']);
        Route::get('/palpay-orders',                  [StoreController::class, 'palPayAdminOrders']);
        Route::get('/palpay-catalog',                 [StoreController::class, 'palPayAdminCatalog']);
        Route::patch('/palpay-catalog/{id}/toggle',   [StoreController::class, 'palPayToggleCategory']);
    });
});
