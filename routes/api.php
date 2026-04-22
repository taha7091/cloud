<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Http\Controllers\API\AuthController as APIAuthController;
use App\Http\Controllers\API\CustomerController as APICustomerController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\POSDeviceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\EndOfDayController;
use App\Http\Controllers\SyncLogController;
use App\Http\Controllers\POSLayoutController;
use App\Http\Controllers\POSLimitController;
use App\Http\Controllers\MacActivationController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentTypeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PosActivationController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\RestaurantTableController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ServerClientController;
use App\Http\Controllers\API\CloudSyncController as APICloudSyncController;

// CORS Preflight requests
Route::options('{any}', function() {
    return response('', 200)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, Accept, X-Requested-With');
})->where('any', '.*');

// =====================================================================================
// PUBLIC API ENDPOINTS (No Authentication Required)
// =====================================================================================

Route::get('/ping', function() {
    return response()->json(['status' => 'ok', 'message' => 'Server is running']);
});

Route::get('/companies/{id}', [CompanyController::class, 'show']);
Route::get('/companies/{id}/device-info', [CompanyController::class, 'getDeviceInfo']);
Route::post('/companies/verify', [CompanyController::class, 'verifyLicense']);
Route::get('/companies/{id}/users', [UserController::class, 'getUsersForCompany']);
Route::get('/companies/{id}/devices', [PosActivationController::class, 'getCompanyDevices']);

// Branch endpoints for POS activation
Route::get('/branches/{id}', [BranchController::class, 'show']);
Route::get('/branches/{id}/device-info', [BranchController::class, 'getDeviceInfo']);
Route::get('/branches/{id}/devices', [PosActivationController::class, 'getBranchDevices']);

// POS Device Activation & Management Routes
Route::prefix('pos')->group(function () {
    Route::get('/activate-with-branch', function () {
        return response()->json([
            'success' => false,
            'message' => 'Use POST for this endpoint.',
            'endpoint' => '/api/pos/activate-with-branch',
            'required_method' => 'POST',
            'required_fields' => [
                'branch_id',
                'activation_key',
                'workstation_name',
                'device_fingerprint',
                'mac_address'
            ]
        ], 405);
    });

    Route::post('/activate', [PosActivationController::class, 'activate']);
    Route::post('/activate-with-branch', [PosActivationController::class, 'activateWithBranch']);
    Route::post('/deactivate', [PosActivationController::class, 'deactivate']);
    Route::post('/status', [PosActivationController::class, 'status']);
    Route::post('/heartbeat', [PosActivationController::class, 'heartbeat']);
    Route::get('/device-info', [PosActivationController::class, 'getDeviceInfo']);
    Route::post('/transfer', [PosActivationController::class, 'transfer']);
    Route::post('/check-fingerprint', [PosActivationController::class, 'checkFingerprint']);
    Route::post('/check-mac', [PosActivationController::class, 'checkMac']);
    Route::post('/reset-mac', [PosActivationController::class, 'resetMacAddress']);
});

// MAC Address Activation Endpoints
Route::prefix('mac-activation')->group(function() {
    Route::post('/activate-device', [MacActivationController::class, 'activateDevice']);
    Route::post('/check-activation', [MacActivationController::class, 'checkMacActivation']);
});

// Authentication Endpoints
Route::post('/auth/login', [APIAuthController::class, 'login']);
Route::post('/auth/pin-login', [APIAuthController::class, 'pinLogin']);
Route::post('/auth/forgot-password/request-code', [APIAuthController::class, 'requestPasswordResetCode']);
Route::post('/auth/forgot-password/reset', [APIAuthController::class, 'resetPasswordWithCode']);

// =====================================================================================
// PROTECTED API ENDPOINTS (Authentication Required - use Sanctum token)
// =====================================================================================
Route::middleware('auth:sanctum')->group(function () {
    // Auth-related Routes
    Route::post('/auth/logout', [APIAuthController::class, 'logout']);
    Route::get('/auth/me', [APIAuthController::class, 'user']);
    Route::get('/auth/check', [APIAuthController::class, 'check']);
    Route::get('/user/privileges', [\App\Http\Controllers\CashierPrivilegeController::class, 'getUserPrivileges']);

    // General Resource API Endpoints
    Route::get('/products', [ProductController::class, 'getInventory']);
    Route::post('/branches/{branchId}/regenerate-stock', [ProductController::class, 'regenerateBranchStock']);
    Route::post('/sync/products', [ProductController::class, 'syncProducts']);
Route::post('/sales', [SaleController::class, 'storePOSSale']);
// Route::post('/pos/sales', [SaleController::class, 'sync']); // dataSyncService endpoint - REMOVED to restore sync
    Route::post('/sales/batch', [SaleController::class, 'batchSyncSales']);
    Route::get('/sales', [SaleController::class, 'index']);
    Route::post('/pos/check-limits', [SaleController::class, 'checkLimits']);
    Route::apiResource('payment-types', PaymentTypeController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/screens', [POSLayoutController::class, 'getScreens']);
    Route::get('/end-of-day/sales', [EndOfDayController::class, 'getTodaysSales']);
    Route::get('/end-of-day/low-stock', [EndOfDayController::class, 'getLowStockItems']);
    Route::post('/end-of-day/sync', [EndOfDayController::class, 'syncToCloud']);
    Route::get('/end-of-day/report', [EndOfDayController::class, 'generateReport']);
    Route::get('/end-of-day/historical-sales', [EndOfDayController::class, 'getHistoricalSales']);
    Route::delete('/admin/companies/{company_id}/reset-sales', [SaleController::class, 'resetCompanySales']);

    // POS Departments API
    Route::prefix('pos')->group(function() {
        Route::get('/customers/search', [APICustomerController::class, 'searchCustomers']);
        // SYNC endpoints for POS offline mode
        Route::post('/sync/all', [APICloudSyncController::class, 'syncAll']);
        Route::post('/sync/departments', [DepartmentController::class, 'syncDepartments']);
        
        // POS regular fetch endpoints
        Route::get('/departments', [DepartmentController::class, 'getForPOS']);
        Route::get('/branch/{id}/receipt-config', [BranchController::class, 'getReceiptConfig']);
        Route::get('/tables', [RestaurantTableController::class, 'getForPOS']);
        Route::put('/tables/{restaurantTable}/status', [RestaurantTableController::class, 'updateStatus']);
        Route::get('/customers', [APICustomerController::class, 'getForPOS']);
        Route::post('/customers/quick-create', [APICustomerController::class, 'quickCreate']);
        Route::get('/customers/groups', [APICustomerController::class, 'getGroups']);
        Route::get('/customers/{customer}', [APICustomerController::class, 'show']);
        Route::put('/customers/{customer}', [APICustomerController::class, 'update']);
        Route::delete('/customers/{customer}', [APICustomerController::class, 'destroy']);
        Route::get('/payment-types', [PaymentTypeController::class, 'indexForPOS']);
    });

    // Department CRUD for Admin Panel
    Route::apiResource('departments', DepartmentController::class);

    // Restaurant Tables CRUD for Admin
    Route::apiResource('restaurant-tables', RestaurantTableController::class);

    // Master Admin MAC Management endpoints
    Route::prefix('admin/mac-management')->group(function() {
        Route::post('/reset-mac', [MacActivationController::class, 'resetMacAddress']);
        Route::get('/company/{companyId}/macs', [MacActivationController::class, 'getCompanyMacAddresses']);
        Route::get('/all-companies-macs', [MacActivationController::class, 'getAllCompaniesWithMacs']);
    });

    // Screen Setup Sync API for Desktop App
    Route::prefix('screens')->group(function() {
        Route::get('/', [\App\Http\Controllers\API\ScreenSyncController::class, 'getScreens']);
        Route::get('/default', [\App\Http\Controllers\API\ScreenSyncController::class, 'getDefaultScreen']);
        Route::get('/groups', [\App\Http\Controllers\API\ScreenSyncController::class, 'getScreenGroups']);
        Route::get('/items-by-group/{groupId}', [\App\Http\Controllers\API\ScreenSyncController::class, 'getItemsByGroup']);

        Route::get('/{screenId}', [\App\Http\Controllers\API\ScreenSyncController::class, 'getScreen']);
        Route::get('/sync/check-updates', [\App\Http\Controllers\API\ScreenSyncController::class, 'checkUpdates']);
        Route::post('/{screenId}/sync', [\App\Http\Controllers\API\ScreenSyncController::class, 'syncScreen']);
    });

    // Server Client Monitoring API (Admin)
    Route::prefix('admin/server-clients')->group(function() {
        Route::get('/', [ServerClientController::class, 'index']);
        Route::get('/summary', [ServerClientController::class, 'summary']);
        Route::get('/heartbeat-status', [ServerClientController::class, 'heartbeatStatus']);
        Route::get('/{id}', [ServerClientController::class, 'show']);
        Route::post('/{id}/force-sync', [ServerClientController::class, 'forceSync']);
        Route::post('/{id}/disable', [ServerClientController::class, 'disable']);
        Route::post('/{id}/enable', [ServerClientController::class, 'enable']);
    });
});
