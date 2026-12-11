<?php

use App\Http\Controllers\Api\V1\Admin\ActivityLogController;
use App\Http\Controllers\Api\V1\Admin\BranchController;
use App\Http\Controllers\Api\V1\Admin\JobTypeController;
use App\Http\Controllers\Api\V1\Admin\MachineController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\SettingController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Billing\InvoiceController;
use App\Http\Controllers\Api\V1\Billing\PaymentController;
use App\Http\Controllers\Api\V1\Delivery\DeliveryController;
use App\Http\Controllers\Api\V1\Design\DesignRequestController;
use App\Http\Controllers\Api\V1\Design\DesignVersionController;
use App\Http\Controllers\Api\V1\Design\RevisionCommentController;
use App\Http\Controllers\Api\V1\Production\ProductionBoardController;
use App\Http\Controllers\Api\V1\Production\ProductionJobController;
use App\Http\Controllers\Api\V1\Production\ProductionStageController;
use App\Http\Controllers\Api\V1\Reports\ReportController;
use App\Http\Controllers\Api\V1\Sales\CustomerController;
use App\Http\Controllers\Api\V1\Sales\OrderController;
use App\Http\Controllers\Api\V1\Sales\QuotationController;
use App\Http\Controllers\Api\V1\Shared\AttachmentController;
use App\Http\Controllers\Api\V1\Shared\DashboardController;
use App\Http\Controllers\Api\V1\Shared\LookupController;
use App\Http\Controllers\Api\V1\Shared\NotificationController;
use App\Http\Controllers\Api\V1\Shared\SearchController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', LoginController::class)->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'active', 'branch'])->group(function () {
        Route::post('auth/logout', LogoutController::class);
        Route::get('auth/me', MeController::class);

        Route::get('dashboard', [DashboardController::class, 'index']);
        Route::get('lookups', [LookupController::class, 'index']);
        Route::get('search', [SearchController::class, 'index']);

        Route::get('notifications', [NotificationController::class, 'index']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);

        Route::apiResource('branches', BranchController::class);
        Route::apiResource('users', UserController::class);
        Route::put('users/{user}/roles', [UserController::class, 'syncRoles']);
        Route::put('users/{user}/status', [UserController::class, 'updateStatus']);
        Route::get('settings', [SettingController::class, 'index']);
        Route::put('settings', [SettingController::class, 'bulkUpdate']);
        Route::put('settings/{setting}', [SettingController::class, 'update']);
        Route::apiResource('products', ProductController::class);
        Route::apiResource('job-types', JobTypeController::class);
        Route::apiResource('machines', MachineController::class);
        Route::put('machines/{machine}/status', [MachineController::class, 'updateStatus']);
        Route::get('activity-logs', [ActivityLogController::class, 'index']);

        Route::apiResource('customers', CustomerController::class);
        Route::get('customers/{customer}/orders', [CustomerController::class, 'orders']);

        Route::apiResource('quotations', QuotationController::class);
        Route::post('quotations/{quotation}/send', [QuotationController::class, 'send']);
        Route::post('quotations/{quotation}/accept', [QuotationController::class, 'accept']);
        Route::post('quotations/{quotation}/reject', [QuotationController::class, 'reject']);
        Route::post('quotations/{quotation}/convert', [QuotationController::class, 'convert']);

        Route::apiResource('orders', OrderController::class);
        Route::post('orders/{order}/submit', [OrderController::class, 'submit']);
        Route::post('orders/{order}/start', [OrderController::class, 'start']);
        Route::post('orders/{order}/confirm', [OrderController::class, 'confirm']);
        Route::post('orders/{order}/status', [OrderController::class, 'transition']);
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
        Route::post('orders/{order}/advance-payment', [OrderController::class, 'recordAdvance']);
        Route::get('orders/{order}/history', [OrderController::class, 'history']);
        Route::get('orders/{order}/timeline', [OrderController::class, 'timeline']);

        Route::get('design-requests', [DesignRequestController::class, 'index']);
        Route::get('design-requests/{designRequest}', [DesignRequestController::class, 'show']);
        Route::post('design-requests/{designRequest}/assign', [DesignRequestController::class, 'assign']);
        Route::post('design-requests/{designRequest}/start', [DesignRequestController::class, 'start']);
        Route::get('design/my-queue', [DesignRequestController::class, 'myQueue']);

        Route::get('design-requests/{designRequest}/versions', [DesignVersionController::class, 'index']);
        Route::post('design-requests/{designRequest}/versions', [DesignVersionController::class, 'store']);
        Route::get('design-versions/{designVersion}', [DesignVersionController::class, 'show']);
        Route::get('design-versions/{designVersion}/download', [DesignVersionController::class, 'download']);
        Route::post('design-versions/{designVersion}/submit', [DesignVersionController::class, 'submit']);
        Route::post('design-versions/{designVersion}/approve', [DesignVersionController::class, 'approve']);
        Route::post('design-versions/{designVersion}/request-revision', [DesignVersionController::class, 'requestRevision']);

        Route::get('design-versions/{designVersion}/comments', [RevisionCommentController::class, 'index']);
        Route::post('design-versions/{designVersion}/comments', [RevisionCommentController::class, 'store']);
        Route::post('revision-comments/{revisionComment}/resolve', [RevisionCommentController::class, 'resolve']);

        Route::get('production/board', [ProductionBoardController::class, 'index']);
        Route::get('production/jobs', [ProductionJobController::class, 'index']);
        Route::get('production/jobs/{productionJob}', [ProductionJobController::class, 'show']);
        Route::post('production/jobs/{productionJob}/schedule', [ProductionJobController::class, 'schedule']);
        Route::post('production/jobs/{productionJob}/assign', [ProductionJobController::class, 'assign']);
        Route::post('production/jobs/{productionJob}/advance', [ProductionStageController::class, 'advance']);
        Route::post('production/jobs/{productionJob}/rework', [ProductionStageController::class, 'rework']);
        Route::get('production/jobs/{productionJob}/events', [ProductionStageController::class, 'events']);

        Route::apiResource('deliveries', DeliveryController::class)->only(['index', 'store', 'show']);
        Route::post('deliveries/{delivery}/dispatch', [DeliveryController::class, 'dispatch']);
        Route::post('deliveries/{delivery}/receive', [DeliveryController::class, 'receive']);
        Route::post('deliveries/{delivery}/deliver', [DeliveryController::class, 'deliver']);
        Route::post('deliveries/{delivery}/fail', [DeliveryController::class, 'fail']);

        Route::apiResource('invoices', InvoiceController::class)->only(['index', 'store', 'show']);
        Route::post('invoices/{invoice}/issue', [InvoiceController::class, 'issue']);
        Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void']);
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf']);
        Route::get('payments', [PaymentController::class, 'index']);
        Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store']);
        Route::post('payments/{payment}/refund', [PaymentController::class, 'refund']);

        Route::post('attachments', [AttachmentController::class, 'store']);
        Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download']);
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy']);

        Route::get('reports/sales', [ReportController::class, 'sales']);
        Route::get('reports/production', [ReportController::class, 'production']);
        Route::get('reports/designer-workload', [ReportController::class, 'designerWorkload']);
        Route::get('reports/branch-comparison', [ReportController::class, 'branchComparison']);
        Route::get('reports/export/{type}', [ReportController::class, 'export']);
    });
});
