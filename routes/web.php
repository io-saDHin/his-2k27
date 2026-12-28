<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BedLayoutController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CafeteriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorAuthController;
use App\Http\Controllers\DoctorPortalController;
use App\Http\Controllers\EmergencyController;
use App\Http\Controllers\EmrController;
use App\Http\Controllers\FacilitiesController;
use App\Http\Controllers\HealthCardController;
use App\Http\Controllers\HrmDashboardController;
use App\Http\Controllers\LabReportController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LisDashboardController;
use App\Http\Controllers\MedicalServiceStatusController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OtController;
use App\Http\Controllers\PacsController;
use App\Http\Controllers\PatientDashboardController;
use App\Http\Controllers\PharmacyDashboardController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\QuickGoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RosterController;
use App\Http\Controllers\SalarySlipController;
use App\Http\Controllers\ServiceTrackingController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\StaffNotificationController;
use App\Http\Controllers\SysAdminController;
use App\Http\Controllers\TelehealthController;
use App\Http\Controllers\ZktecoController;
use App\Http\Middleware\ForcePasswordReset;
use App\Http\Middleware\SessionTimeout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/login/otp', [AuthController::class, 'showOtp'])->name('login.otp');
    Route::post('/login/otp', [AuthController::class, 'verifyOtp'])->name('login.otp.verify');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Patient Self-Service Portal (separate guard/session from staff)
// Public Medical Services Status portal — rate limited against enumeration
Route::prefix('status')->name('status.')->middleware('throttle:15,1')->group(function () {
    Route::get('/', [MedicalServiceStatusController::class, 'index'])->name('index');
    Route::post('/search', [MedicalServiceStatusController::class, 'search'])->name('search');
    Route::get('/report/otp', [MedicalServiceStatusController::class, 'otpForm'])->name('report.otp');
    Route::post('/report/request-otp', [MedicalServiceStatusController::class, 'requestOtp'])->name('report.request-otp');
    Route::post('/report/verify-otp', [MedicalServiceStatusController::class, 'verifyOtp'])->name('report.verify-otp')->middleware('throttle:10,1');
    Route::get('/report/{token}', [MedicalServiceStatusController::class, 'report'])->name('report');
});

// `/` is registered once: guests get the public landing page, authenticated
// staff get the dashboard through the same session/force-reset pipeline.
Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return app(LandingController::class)->home($request);
    }

    return app(SessionTimeout::class)->handle($request, fn ($req) => app(ForcePasswordReset::class)->handle($req, fn ($req2) => response(app(DashboardController::class)($req2))));
})->name('dashboard');

Route::get('/welcome', [LandingController::class, 'home'])->name('landing.home');
Route::post('/welcome/book', [LandingController::class, 'book'])->name('landing.book')->middleware('throttle:10,1');

// Public hospital website (dynamic pages/posts managed in CMS modules)
Route::prefix('site')->name('site.')->group(function () {
    Route::get('/', [SiteController::class, 'home'])->name('home');
    Route::get('/page/{slug}', [SiteController::class, 'page'])->name('page');
    Route::get('/post/{slug}', [SiteController::class, 'post'])->name('post');
});

Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('guest:portal')->group(function () {
        Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [PortalAuthController::class, 'login'])->name('login.post');
        Route::get('/register', [PortalAuthController::class, 'showRegister'])->name('register');
        Route::post('/register', [PortalAuthController::class, 'register'])->name('register.post');
        Route::get('/otp/{patient_no}', [PortalAuthController::class, 'showOtpVerify'])->name('otp.verify');
        Route::post('/otp', [PortalAuthController::class, 'verifyOtp'])->name('otp.post');
        Route::post('/otp/resend', [PortalAuthController::class, 'resendOtp'])->name('otp.resend');
    });
    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');

    Route::middleware('portal')->group(function () {
        Route::get('/', [PortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/member', [PortalController::class, 'switchMember'])->name('member');
        Route::get('/appointments', [PortalController::class, 'appointments'])->name('appointments');
        Route::get('/appointments/book', [PortalController::class, 'bookForm'])->name('appointments.book');
        Route::post('/appointments', [PortalController::class, 'book'])->name('appointments.store');
        Route::post('/appointments/{appointment}/cancel', [PortalController::class, 'cancelAppointment'])->name('appointments.cancel');
        Route::get('/reports', [PortalController::class, 'reports'])->name('reports');
        Route::get('/reports/{labOrder}', [PortalController::class, 'report'])->name('reports.show');
        Route::get('/prescriptions', [PortalController::class, 'prescriptions'])->name('prescriptions');
        Route::get('/bills', [PortalController::class, 'bills'])->name('bills');
        Route::get('/bills/{invoice}/pay', [PortalController::class, 'payForm'])->name('bills.pay');
        Route::post('/bills/{invoice}/pay', [PortalController::class, 'pay'])->name('bills.pay.post');
        Route::get('/bills/{invoice}/receipt', [PortalController::class, 'receipt'])->name('bills.receipt');
        Route::put('/device-token', [PortalController::class, 'deviceToken'])->name('device-token');
        Route::get('/ipd', [PortalController::class, 'ipd'])->name('ipd');
        Route::get('/requests', [PortalController::class, 'requests'])->name('requests');
        Route::post('/requests', [PortalController::class, 'storeRequest'])->name('requests.store');
        Route::get('/notifications', [PortalController::class, 'notifications'])->name('notifications');
        Route::get('/notifications/{notification}/read', [PortalController::class, 'readNotification'])->name('notifications.read');
        Route::post('/notifications/read-all', [PortalController::class, 'readAllNotifications'])->name('notifications.readall');
        Route::get('/profile', [PortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [PortalController::class, 'updateProfile'])->name('profile.update');
        Route::post('/family', [PortalController::class, 'addFamily'])->name('family.add');
        Route::delete('/family/{patient}', [PortalController::class, 'removeFamily'])->name('family.remove');
        Route::get('/qr', [PortalController::class, 'qr'])->name('qr');
    });

    // Payment gateway return URLs (public — verified server-side against pending txn)
    Route::get('/pay/callback/{gateway}/{result?}', [PortalController::class, 'payCallback'])->name('pay.callback');
});

// Public QR check-in landing (scanned at reception)
Route::get('/checkin/{patient_no}', [PortalController::class, 'checkinForm'])->name('portal.checkin.form');
Route::post('/checkin/{patient_no}', [PortalController::class, 'checkin'])->name('portal.checkin');

// Doctor Self-Service Portal (separate guard/session)
Route::prefix('doctor')->name('doctor.')->group(function () {
    Route::middleware('guest:doctor')->group(function () {
        Route::get('/login', [DoctorAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [DoctorAuthController::class, 'login'])->name('login.post');
        Route::get('/otp/{license_no}', [DoctorAuthController::class, 'showOtpVerify'])->name('otp.verify');
        Route::post('/otp', [DoctorAuthController::class, 'verifyOtp'])->name('otp.post');
        Route::post('/otp/resend', [DoctorAuthController::class, 'resendOtp'])->name('otp.resend');
    });
    Route::post('/logout', [DoctorAuthController::class, 'logout'])->name('logout');

    Route::middleware('doctor.portal')->group(function () {
        Route::get('/', [DoctorPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/schedule', [DoctorPortalController::class, 'schedule'])->name('schedule');
        Route::get('/leave', [DoctorPortalController::class, 'leaveForm'])->name('leave.form');
        Route::post('/leave', [DoctorPortalController::class, 'storeLeave'])->name('leave.store');
        Route::get('/leaves', [DoctorPortalController::class, 'leaves'])->name('leaves');
        Route::get('/notifications', [DoctorPortalController::class, 'notifications'])->name('notifications');
        Route::get('/notifications/{notification}/read', [DoctorPortalController::class, 'readNotification'])->name('notifications.read');
        Route::post('/notifications/read-all', [DoctorPortalController::class, 'readAll'])->name('notifications.readall');
        Route::put('/device-token', [DoctorPortalController::class, 'deviceToken'])->name('device-token');
        Route::get('/profile', [DoctorPortalController::class, 'profile'])->name('profile');
        Route::put('/profile', [DoctorPortalController::class, 'updateProfile'])->name('profile.update');
    });
});

Route::middleware(['auth', 'session.timeout', 'force.reset'])->group(function () {
    Route::get('/notifications', [StaffNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}/read', [StaffNotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/read-all', [StaffNotificationController::class, 'readAll'])->name('notifications.readall');
    Route::get('/quick', [QuickGoController::class, 'go'])->name('quick.go');
    Route::get('/password/change', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/password/change', [AuthController::class, 'changePassword'])->name('password.change.post');

    // System Administration
    Route::prefix('admin')->name('admin.')->middleware('ip.whitelist')->group(function () {
        Route::get('/', [SysAdminController::class, 'index'])->name('dashboard');
        Route::get('/users', [SysAdminController::class, 'users'])->name('users');
        Route::post('/users', [SysAdminController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [SysAdminController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/toggle', [SysAdminController::class, 'toggleUser'])->name('users.toggle');
        Route::post('/users/{user}/force-reset', [SysAdminController::class, 'forceReset'])->name('users.reset');
        Route::get('/roles', [SysAdminController::class, 'roles'])->name('roles');
        Route::post('/roles', [SysAdminController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{role}', [SysAdminController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [SysAdminController::class, 'destroyRole'])->name('roles.destroy');
        Route::get('/security', [SysAdminController::class, 'security'])->name('security');
        Route::post('/security', [SysAdminController::class, 'saveSecurity'])->name('security.save');
        Route::get('/audit', [SysAdminController::class, 'audit'])->name('audit');
        Route::get('/backups', [SysAdminController::class, 'backups'])->name('backups');
        Route::post('/backups', [SysAdminController::class, 'runBackup'])->name('backups.run');
        Route::post('/backups/{backup}/restore', [SysAdminController::class, 'restoreBackup'])->name('backups.restore');
        Route::get('/backups/{backup}/download', [SysAdminController::class, 'downloadBackup'])->name('backups.download');
        Route::get('/settings', [SysAdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [SysAdminController::class, 'saveSettings'])->name('settings.save');
        Route::post('/branches', [SysAdminController::class, 'storeBranch'])->name('branches.store');
        Route::put('/branches/{branch}', [SysAdminController::class, 'updateBranch'])->name('branches.update');
        Route::delete('/branches/{branch}', [SysAdminController::class, 'destroyBranch'])->name('branches.destroy');
        Route::post('/templates', [SysAdminController::class, 'saveTemplate'])->name('templates.save');
        Route::delete('/templates/{template}', [SysAdminController::class, 'destroyTemplate'])->name('templates.destroy');
        Route::get('/health', [SysAdminController::class, 'health'])->name('health');
    });

    // Custom pages
    Route::get('/patients/{id}/dashboard', [PatientDashboardController::class, 'show'])->name('patient.dashboard');
    Route::get('/patients/{id}/health-card', [HealthCardController::class, 'show'])->name('patient.health-card');
    Route::get('/ipd/beds', [BedLayoutController::class, 'index'])->name('ipd.beds');
    Route::get('/hrm/dashboard', [HrmDashboardController::class, 'index'])->name('hrm.dashboard');
    Route::post('/hrm/payroll/generate', [HrmDashboardController::class, 'generatePayroll'])->name('hrm.payroll.generate');
    Route::post('/hrm/leaves/approve-all', [HrmDashboardController::class, 'approveLeaves'])->name('hrm.leaves.approve');
    Route::get('/hrm/payroll/export', [HrmDashboardController::class, 'exportPayroll'])->name('hrm.payroll.export');
    Route::get('/lis/dashboard', [LisDashboardController::class, 'index'])->name('lis.dashboard');
    Route::post('/lis/machines/{id}/sync', [LisDashboardController::class, 'syncMachine'])->name('lis.machine.sync');
    Route::get('/pharmacy/dashboard', [PharmacyDashboardController::class, 'index'])->name('pharmacy.dashboard');
    Route::get('/roster', [RosterController::class, 'index'])->name('roster.index');

    // Billing & Accounts
    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [BillingController::class, 'dashboard'])->name('dashboard');
        Route::get('/create', [BillingController::class, 'create'])->name('create');
        Route::post('/', [BillingController::class, 'store'])->name('store');
        Route::get('/due', [BillingController::class, 'due'])->name('due');
        Route::get('/aging', [BillingController::class, 'aging'])->name('aging');
        Route::post('/patients/{patient}/sms-due', [BillingController::class, 'smsDue'])->name('smsDue');
        Route::get('/discounts', [BillingController::class, 'discounts'])->name('discounts');
        Route::post('/discounts', [BillingController::class, 'storeDiscountType'])->name('discounts.store');
        Route::get('/discount-report', [BillingController::class, 'discountReport'])->name('discount-report');
        Route::get('/refunds', [BillingController::class, 'refunds'])->name('refunds');
        Route::post('/refunds', [BillingController::class, 'storeRefund'])->name('refunds.store');
        Route::post('/refunds/{refund}/{action}', [BillingController::class, 'refundAction'])->name('refunds.action');
        Route::get('/refund-report', [BillingController::class, 'refundReport'])->name('refund-report');
        Route::get('/cash', [BillingController::class, 'cash'])->name('cash');
        Route::post('/cash/open', [BillingController::class, 'openRegister'])->name('cash.open');
        Route::post('/cash/{register}/close', [BillingController::class, 'closeRegister'])->name('cash.close');
        Route::get('/handover', [BillingController::class, 'handover'])->name('handover');
        Route::get('/reports', [BillingController::class, 'reports'])->name('reports');
        Route::get('/payments/{payment}/receipt', [BillingController::class, 'receipt'])->name('receipt');
        Route::get('/payments/{payment}/receipt.pdf', [BillingController::class, 'receiptPdf'])->name('receipt.pdf');
        Route::get('/{invoice}', [BillingController::class, 'show'])->name('show');
        Route::get('/{invoice}/print', [BillingController::class, 'print'])->name('print');
        Route::get('/{invoice}/print.pdf', [BillingController::class, 'printPdf'])->name('print.pdf');
        Route::post('/{invoice}/payments', [BillingController::class, 'storePayment'])->name('payments.store');
        Route::post('/invoices/{invoice}/discount/{decision}', [BillingController::class, 'approveDiscount'])->name('discount.decide');
    });

    // Medical Services Status Tracking — staff side
    Route::prefix('tracking')->name('tracking.')->group(function () {
        Route::get('/', [ServiceTrackingController::class, 'dashboard'])->name('dashboard');
        Route::get('/orders', [ServiceTrackingController::class, 'orders'])->name('orders');
        Route::post('/orders/{order}/status', [ServiceTrackingController::class, 'updateStatus'])->name('orders.status');
        Route::get('/orders/{order}/history', [ServiceTrackingController::class, 'history'])->name('orders.history');
        Route::get('/statuses', [ServiceTrackingController::class, 'statuses'])->name('statuses');
        Route::post('/statuses', [ServiceTrackingController::class, 'storeStatus'])->name('statuses.store');
        Route::put('/statuses/{definition}', [ServiceTrackingController::class, 'updateStatusDef'])->name('statuses.update');
        Route::get('/lookup', [ServiceTrackingController::class, 'lookup'])->name('lookup');
        Route::post('/lookup', [ServiceTrackingController::class, 'lookup'])->name('lookup.post');
    });

    // PACS / imaging + health card labels
    Route::prefix('pacs')->name('pacs.')->group(function () {
        Route::get('/', [PacsController::class, 'index'])->name('index');
        Route::get('/create', [PacsController::class, 'create'])->name('create');
        Route::post('/', [PacsController::class, 'store'])->name('store');
        Route::get('/{study}', [PacsController::class, 'show'])->name('show');
        Route::get('/images/{image}/download', [PacsController::class, 'image'])->name('image');
    });
    Route::get('/health-cards', [HealthCardController::class, 'index'])->name('healthcards.index');
    Route::get('/health-cards/{healthCard}/label', [HealthCardController::class, 'label'])->name('healthcards.label');

    // Operating Theater module — scheduling, pre-op checklist, anesthesia & intra-op vitals
    Route::prefix('ot')->name('ot.')->group(function () {
        Route::get('/', [OtController::class, 'index'])->name('index');
        Route::get('/schedule', [OtController::class, 'schedule'])->name('schedule');
        Route::post('/surgeries', [OtController::class, 'store'])->name('surgeries.store');
        Route::get('/surgeries/{surgery}', [OtController::class, 'show'])->name('surgeries.show');
        Route::put('/surgeries/{surgery}', [OtController::class, 'update'])->name('surgeries.update');
        Route::post('/surgeries/{surgery}/status', [OtController::class, 'updateStatus'])->name('surgeries.status');
        Route::post('/surgeries/{surgery}/checklist', [OtController::class, 'storeChecklistItem'])->name('checklist.store');
        Route::post('/checklist/{item}/toggle', [OtController::class, 'toggleChecklist'])->name('checklist.toggle');
        Route::post('/surgeries/{surgery}/anesthesia', [OtController::class, 'storeAnesthesia'])->name('anesthesia.store');
        Route::delete('/anesthesia/{record}', [OtController::class, 'destroyAnesthesia'])->name('anesthesia.destroy');
        Route::post('/surgeries/{surgery}/vitals', [OtController::class, 'storeVital'])->name('vitals.store');
        Route::delete('/vitals/{record}', [OtController::class, 'destroyVital'])->name('vitals.destroy');
        Route::post('/rooms', [OtController::class, 'storeRoom'])->name('rooms.store');
        Route::get('/report', [OtController::class, 'report'])->name('report');
    });

    // Telehealth / virtual consult sessions
    Route::prefix('telehealth')->name('telehealth.')->group(function () {
        Route::get('/', [TelehealthController::class, 'index'])->name('index');
        Route::get('/schedule', [TelehealthController::class, 'schedule'])->name('schedule');
        Route::post('/sessions', [TelehealthController::class, 'store'])->name('sessions.store');
        Route::get('/sessions/{session}', [TelehealthController::class, 'show'])->name('show');
        Route::put('/sessions/{session}', [TelehealthController::class, 'update'])->name('update');
        Route::post('/sessions/{session}/status', [TelehealthController::class, 'updateStatus'])->name('status');
    });

    // Cafeteria & logistics — POS, menu, inventory
    Route::prefix('cafeteria')->name('cafeteria.')->group(function () {
        Route::get('/', [CafeteriaController::class, 'index'])->name('index');
        Route::get('/pos', [CafeteriaController::class, 'pos'])->name('pos');
        Route::post('/orders', [CafeteriaController::class, 'storeOrder'])->name('orders.store');
        Route::post('/orders/{order}/status', [CafeteriaController::class, 'updateOrderStatus'])->name('orders.status');
        Route::post('/items', [CafeteriaController::class, 'storeItem'])->name('items.store');
    });

    // Facilities — maintenance schedules, sanitation logs, work orders
    Route::prefix('facilities')->name('facilities.')->group(function () {
        Route::get('/', [FacilitiesController::class, 'index'])->name('index');
        Route::post('/schedules', [FacilitiesController::class, 'storeSchedule'])->name('schedules.store');
        Route::post('/schedules/{schedule}/complete', [FacilitiesController::class, 'completeSchedule'])->name('schedules.complete');
        Route::delete('/schedules/{schedule}', [FacilitiesController::class, 'destroySchedule'])->name('schedules.destroy');
        Route::post('/sanitation', [FacilitiesController::class, 'storeSanitation'])->name('sanitation.store');
        Route::post('/sanitation/{log}', [FacilitiesController::class, 'updateSanitation'])->name('sanitation.update');
        Route::delete('/sanitation/{log}', [FacilitiesController::class, 'destroySanitation'])->name('sanitation.destroy');
        Route::post('/tickets', [FacilitiesController::class, 'storeTicket'])->name('tickets.store');
    });

    // Emergency module — quick registration + today's emergency board
    Route::prefix('emergency')->name('emergency.')->group(function () {
        Route::get('/', [EmergencyController::class, 'index'])->name('index');
        Route::post('/', [EmergencyController::class, 'quickStore'])->name('store');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/daybook', [ReportController::class, 'daybook'])->name('daybook');
        Route::get('/appointments', [ReportController::class, 'appointments'])->name('appointments');
        Route::get('/attendance-sheet', [ReportController::class, 'attendanceSheet'])->name('attendance-sheet');
        Route::get('/audit', [ReportController::class, 'auditLog'])->name('audit');
    });

    Route::get('/lab-orders/{id}/report', [LabReportController::class, 'report'])->name('lab.report');
    Route::post('/lab-orders/{id}/collect', [LabReportController::class, 'collect'])->name('lab.collect');
    Route::post('/lab-orders/{id}/verify', [LabReportController::class, 'verify'])->name('lab.verify');
    Route::post('/lab-orders/{id}/deliver', [LabReportController::class, 'deliver'])->name('lab.deliver');
    Route::get('/payrolls/{id}/slip', [SalarySlipController::class, 'slip'])->name('payroll.slip');

    // Doctor EMR + Prescription (P13)
    Route::prefix('emr')->name('emr.')->group(function () {
        Route::get('/', [EmrController::class, 'dashboard'])->name('dashboard');
        Route::get('/templates', [EmrController::class, 'templates'])->name('templates');
        Route::post('/templates', [EmrController::class, 'storeTemplate'])->name('templates.store');
        Route::delete('/templates/{template}', [EmrController::class, 'destroyTemplate'])->name('templates.destroy');
        Route::get('/templates/{template}/json', [EmrController::class, 'templateJson'])->name('templates.json');
        Route::get('/medicines/search', [EmrController::class, 'medicinesSearch'])->name('medicines.search');
        Route::post('/tokens/{token}/start', [EmrController::class, 'startConsultation'])->name('start');
        Route::get('/patients/{patient}/new', [EmrController::class, 'newVisit'])->name('new');
    });
    Route::get('/visits/{visit}/emr', [EmrController::class, 'form'])->name('emr.form');
    Route::put('/visits/{visit}/emr', [EmrController::class, 'update'])->name('emr.update');
    Route::post('/visits/{visit}/complete', [EmrController::class, 'complete'])->name('emr.complete');
    Route::get('/visits/{visit}/print', [EmrController::class, 'print'])->name('emr.print');
    Route::post('/visits/{visit}/sms', [EmrController::class, 'sendSms'])->name('emr.sms');
    Route::get('/patients/{patient}/emr-history', [EmrController::class, 'history'])->name('emr.history');

    // ZKTeco biometric integration (P15)
    Route::prefix('zkeco')->name('zkeco.')->group(function () {
        Route::get('/', [ZktecoController::class, 'dashboard'])->name('dashboard');
        Route::post('/devices/{id}/test', [ZktecoController::class, 'testConnection'])->name('test');
        Route::post('/devices/{id}/sync', [ZktecoController::class, 'sync'])->name('sync');
        Route::post('/devices/{id}/push-names', [ZktecoController::class, 'pushNames'])->name('push-names');
        Route::post('/devices/{deviceId}/unenroll/{employeeId}', [ZktecoController::class, 'unenroll'])->name('unenroll');
        Route::post('/sync-all', [ZktecoController::class, 'syncAll'])->name('sync-all');
        Route::post('/process-attendance', [ZktecoController::class, 'processAttendance'])->name('process');
    });

    Route::prefix('his/{module}')->name('his.')->middleware('permission')->group(function () {
        Route::get('/', [ModuleController::class, 'index'])->name('index');
        Route::get('/create', [ModuleController::class, 'create'])->name('create');
        Route::post('/', [ModuleController::class, 'store'])->name('store');
        Route::get('/{id}', [ModuleController::class, 'show'])->name('show')->whereNumber('id');
        Route::get('/{id}/edit', [ModuleController::class, 'edit'])->name('edit')->whereNumber('id');
        Route::put('/{id}', [ModuleController::class, 'update'])->name('update')->whereNumber('id');
        Route::delete('/{id}', [ModuleController::class, 'destroy'])->name('destroy')->whereNumber('id');
        Route::get('/{id}/print', [ModuleController::class, 'print'])->name('print')->whereNumber('id');
    });
});
