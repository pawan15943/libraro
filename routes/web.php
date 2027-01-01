<?php

use App\Http\Controllers\AccountController;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\BookManagementController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\DemoUserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IdCardController;
use App\Http\Controllers\LeadContactController;
use App\Http\Controllers\LearnerController;
use App\Http\Controllers\LearnerDeleteController;
use App\Http\Controllers\LibraryAdminController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LibraryReferralController;
use App\Http\Controllers\LibraryUserController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\NotificationSentController;
use App\Http\Controllers\QrEntryController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\RenewDeleteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;
use SebastianBergmann\CodeCoverage\Report\Html\Dashboard;




Route::prefix('leads')->name('leads.')->middleware(['auth:web', 'admin.active', "can:has-permission,'crm-view-leads'", "can:has-permission,'view-full-mobile'"])->group(function () {
    Route::get('/', [LeadContactController::class, 'index'])->name('index');
    

    Route::post('/store', [LeadContactController::class, 'store'])->name('store');
    Route::post('/{lead}/comment', [LeadContactController::class, 'addComment'])->name('comment');
    Route::post('/{lead}/call-status', [LeadContactController::class, 'updateCallStatus'])->name('call');
    Route::get('/{lead}/save-contact', [LeadContactController::class, 'saveContact'])->name('saveContact');
});

// Calling CRM — leads, calls with dispositions, follow-ups, WhatsApp / SMS, dashboard (docs/CALLING_CRM.md)
Route::middleware(['auth:web', 'admin.active'])->prefix('administrator/crm')->name('crm.')->group(function () {
  $can = fn (string $permission) => "can:has-permission,'{$permission}'"; // quoted: a bare word would be read as a route parameter

  Route::get('dashboard', [\App\Http\Controllers\Crm\CrmDashboardController::class, 'index'])->middleware($can('crm-view-dashboard'))->name('dashboard');

  Route::middleware($can('crm-view-leads'))->group(function () use ($can) {
    Route::get('queue', [\App\Http\Controllers\Crm\CrmLeadController::class, 'queue'])->name('queue');
    Route::get('leads', [\App\Http\Controllers\Crm\CrmLeadController::class, 'index'])->middleware($can('crm-view-lead-list'))->name('leads.index');
    Route::get('leads/create', [\App\Http\Controllers\Crm\CrmLeadController::class, 'create'])->middleware($can('crm-create-leads'))->name('leads.create');
    Route::post('leads', [\App\Http\Controllers\Crm\CrmLeadController::class, 'store'])->middleware($can('crm-create-leads'))->name('leads.store');
    Route::get('leads/export', [\App\Http\Controllers\Crm\CrmLeadController::class, 'export'])->middleware($can('crm-export-leads'))->name('leads.export');
    Route::post('leads/assign', [\App\Http\Controllers\Crm\CrmLeadController::class, 'assign'])->middleware($can('crm-assign-leads'))->name('leads.assign');
    Route::post('leads/sync', [\App\Http\Controllers\Crm\CrmLeadController::class, 'sync'])->middleware($can('crm-import-leads'))->name('leads.sync');
    Route::get('leads/{id}', [\App\Http\Controllers\Crm\CrmLeadController::class, 'show'])->whereNumber('id')->name('leads.show');
    Route::get('leads/{id}/edit', [\App\Http\Controllers\Crm\CrmLeadController::class, 'edit'])->whereNumber('id')->middleware($can('crm-edit-leads'))->name('leads.edit');
    Route::put('leads/{id}', [\App\Http\Controllers\Crm\CrmLeadController::class, 'update'])->whereNumber('id')->middleware($can('crm-edit-leads'))->name('leads.update');
    Route::post('leads/{id}/stage', [\App\Http\Controllers\Crm\CrmLeadController::class, 'stage'])->whereNumber('id')->middleware($can('crm-edit-leads'))->name('leads.stage');
    Route::post('leads/{id}/note', [\App\Http\Controllers\Crm\CrmLeadController::class, 'note'])->whereNumber('id')->name('leads.note');
    Route::delete('leads/{id}', [\App\Http\Controllers\Crm\CrmLeadController::class, 'destroy'])->whereNumber('id')->middleware($can('crm-delete-leads'))->name('leads.destroy');

    Route::post('leads/{id}/calls', [\App\Http\Controllers\Crm\CrmCallController::class, 'store'])->whereNumber('id')->middleware($can('crm-log-calls'))->name('calls.store');
    Route::get('calls', [\App\Http\Controllers\Crm\CrmCallController::class, 'index'])->middleware($can('crm-view-call-log'))->name('calls.index');
    Route::get('leads/{id}/history', [\App\Http\Controllers\Crm\CrmCallController::class, 'history'])->whereNumber('id')->name('calls.history');
    Route::post('leads/{id}/dial', [\App\Http\Controllers\Crm\CrmCallController::class, 'dial'])->whereNumber('id')->name('calls.dial');

    Route::post('leads/{id}/messages', [\App\Http\Controllers\Crm\CrmMessageController::class, 'store'])->whereNumber('id')->middleware($can('crm-send-messages'))->name('messages.store');

    Route::get('follow-ups', [\App\Http\Controllers\Crm\CrmReminderController::class, 'index'])->middleware($can('crm-view-follow-ups'))->name('reminders.index');
    Route::get('follow-ups/due', [\App\Http\Controllers\Crm\CrmReminderController::class, 'due'])->name('reminders.due');
    Route::post('leads/{id}/follow-ups', [\App\Http\Controllers\Crm\CrmReminderController::class, 'store'])->whereNumber('id')->middleware($can('crm-manage-reminders'))->name('reminders.store');
    Route::post('follow-ups/{id}/{action}', [\App\Http\Controllers\Crm\CrmReminderController::class, 'update'])->whereNumber('id')->whereIn('action', ['done', 'cancel'])->middleware($can('crm-manage-reminders'))->name('reminders.update');
  });

  Route::middleware($can('crm-import-leads'))->group(function () {
    Route::get('import', [\App\Http\Controllers\Crm\CrmImportController::class, 'create'])->name('import');
    Route::post('import', [\App\Http\Controllers\Crm\CrmImportController::class, 'store'])->name('import.store');
    Route::get('import/template', [\App\Http\Controllers\Crm\CrmImportController::class, 'template'])->name('import.template');
  });

  Route::middleware($can('crm-manage-settings'))->prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'index'])->name('index');
    Route::post('stages', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'storeStage'])->name('stages.store');
    Route::put('stages/{id}', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'updateStage'])->whereNumber('id')->name('stages.update');
    Route::post('dispositions', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'storeDisposition'])->name('dispositions.store');
    Route::put('dispositions/{id}', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'updateDisposition'])->whereNumber('id')->name('dispositions.update');
    Route::post('templates', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'storeTemplate'])->name('templates.store');
    Route::put('templates/{id}', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'updateTemplate'])->whereNumber('id')->name('templates.update');
    Route::delete('templates/{id}', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'destroyTemplate'])->whereNumber('id')->name('templates.destroy');
    // district-wise auto assignment
    Route::post('districts', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'storeDistrictRule'])->name('districts.store');
    Route::put('districts/{id}', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'updateDistrictRule'])->whereNumber('id')->name('districts.update');
    Route::delete('districts/{id}', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'destroyDistrictRule'])->whereNumber('id')->name('districts.destroy');
    Route::post('districts/apply', [\App\Http\Controllers\Crm\CrmSettingsController::class, 'applyDistrictRules'])->name('districts.apply');
  });
});


Route::get('refresh-csrf', function () {
    return response()->json(['token' => csrf_token()]);
})->name('csrf.refresh');

Route::get('administrator/login', [LoginController::class, 'showLoginForm'])->middleware('admin.login.headers')->name('login.administrator');
Route::get('administrator/login/code', [\App\Http\Controllers\Auth\AdminCodeController::class, 'show'])->middleware('admin.login.headers')->name('login.administrator.code');
Route::post('administrator/login/code', [\App\Http\Controllers\Auth\AdminCodeController::class, 'store'])->name('login.administrator.code.store');
Route::get('library/login', [LoginController::class, 'showAdminLoginForm'])->name('login.library');

Route::get('learner/login', [LoginController::class, 'showLearnerLoginForm'])->name('login.learner');
Route::post('login/store', [LoginController::class, 'login'])->name('login.store');
Route::get('library/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
// Auth routes
Auth::routes(['register' => false, 'login' => false, 'verify' => false]);
Route::post('logout', [LoginController::class, 'logout'])->name('logout')->withoutMiddleware('auth');

Route::group(['prefix' => 'library'], function () {
  Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request.library');
  Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email.library');


  Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset.library');
  Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update.library');
});

Route::get('/attendance/logs',[AttendanceController::class, 'logs'])->name('attendance.logs');
Route::get('/get-libraries', [MasterController::class, 'getLibraries'])->name('get-libraries');
Route::get('/email/verify', [LibraryController::class, 'emailVerification'])->name('verification.notice');
Route::post('/verify-otp', [LibraryController::class, 'verifyOtp'])->name('verify.otp');
Route::get('library/choose-plan-price', [LibraryController::class, 'getSubscriptionPrice'])->name('subscriptions.getSubscriptionPrice');
Route::get('cityGetStateWise', [MasterController::class, 'stateWiseCity'])->name('cityGetStateWise');
Route::post('library/store', [LibraryController::class, 'store'])->name('library.store');
Route::post('/fee/generate-receipt', [Controller::class, 'generateReceipt'])->name('fee.generateReceipt');
Route::get('library-managment-software', [SiteController::class, 'libraryManagmentLandingPage'])->name('library.managment.software');
Route::post('lead/store', [SiteController::class, 'leadstore'])->middleware('throttle:10,1')->name('lead.store');
Route::get('about-us', [SiteController::class, 'aboutUs'])->name('about-us');
Route::get('blog', [SiteController::class, 'blog'])->name('blog');
Route::get('contact-us', [SiteController::class, 'contactUs'])->name('contact-us');
Route::get('privacy-policy', [SiteController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('terms-and-condition', [SiteController::class, 'termAndCondition'])->name('term-and-condition');
Route::get('refund-policy', [SiteController::class, 'refundPolicy'])->name('refund-policy');
Route::get('delete-account', [SiteController::class, 'deleteAccount'])->name('delete-account');
Route::get('delete-account/learner', [SiteController::class, 'learnerDeleteAccount'])->name('learner.delete.account');
Route::get('delete-account/library', [SiteController::class, 'libraryDeleteAccount'])->name('library.delete.account');

Route::get('/search-libraries', [SiteController::class, 'searchLibrary'])->name('find-my-library');
Route::get('/', [SiteController::class, 'home'])->name('/');
Route::post('demo-request', [SiteController::class, 'demoRequestStore'])->middleware('throttle:10,1')->name('demo-request');
Route::post('/store/inquiry', [SiteController::class, 'Inquerystore'])->middleware('throttle:10,1')->name('submit.inquiry');
Route::post('/store-selected-plan', [SiteController::class, 'storeSelectedPlan'])->name('store.selected.plan');
Route::get('blog/{slug}', [SiteController::class, 'blogDetail'])->name('blog-detail');
Route::get('blog-sitemap.xml', [SiteController::class, 'blogSitemap'])->name('blog.sitemap');
Route::get('robots.txt', [SiteController::class, 'robotsTxt'])->name('robots');
Route::get('sitemap.xml', [SiteController::class, 'sitemapIndex'])->name('sitemap.index');
Route::get('pages-sitemap.xml', [SiteController::class, 'pagesSitemap'])->name('sitemap.pages');
Route::get('libraries-sitemap.xml', [\App\Http\Controllers\LibraryDirectoryController::class, 'sitemap'])->name('sitemap.libraries');
// SEO library directory (server-rendered). /search-libraries stays as the interactive search.
Route::get('libraries', [\App\Http\Controllers\LibraryDirectoryController::class, 'index'])->name('libraries.index');
Route::get('libraries/{city}', [\App\Http\Controllers\LibraryDirectoryController::class, 'city'])->name('libraries.city');
Route::get('libraries/{city}/{slugOrFilter}', [\App\Http\Controllers\LibraryDirectoryController::class, 'show'])->name('libraries.show');
Route::get('getLibrariesLocations', [SiteController::class, 'getLibrariesLocations'])->name('getLibrariesLocations');
Route::post('/submit-review', [SiteController::class, 'reviewstore'])->middleware('throttle:10,1')->name('submit.review');
Route::post('/store/library/inquiry', [SiteController::class, 'libraryInquerystore'])->name('submit.library.inquiry');
Route::get('/home/library_user', [DashboardController::class, 'librar_UserDashboard'])->name('library.user.login'); 
 //QR code feature
Route::get('/getPlanType/seatwise', [QrEntryController::class, 'getPlanTypeSeatWise'])->name('getPlantypeSeatwise');
Route::get('/getPlanType/seatWise', [QrEntryController::class, 'getPlanTypeForRenew'])->name('getPlanTypeForRenew');
Route::get('/qr/b/{uuid}', [QrEntryController::class, 'showOptions'])->name('qr.branch');
Route::get('/branch/{uuid}/book-seat', [QrEntryController::class, 'bookSeat'])->name('booking.form');
Route::get('/branch/{uuid}/renew-seat', [QrEntryController::class, 'renewSeat'])->name('renew.form');
Route::post('/get-plan-price', [QrEntryController::class, 'getPlanPrice'])->name('get.plan.price');
Route::post('/branch/{uuid}/book-seat', [QrEntryController::class, 'store'])->name('booking.store');
Route::get('/booking/{id}/payment-qr', [QrEntryController::class, 'showPaymentQR'])->middleware('signed')->name('booking.payment.qr');
Route::get('/booking/{id}/thank-you', [QrEntryController::class, 'showOfflineDetails'])->middleware('signed')->name('booking.offline.details');
Route::post('/renew/{uuid}/find', [QrEntryController::class, 'findCustomer'])->name('renew.find');
Route::post('/renew/{uuid}/store', [QrEntryController::class, 'renewStore'])->name('renew.store');
Route::post('/booking/{id}/upload-screenshot', [QrEntryController::class, 'uploadScreenshot'])->middleware('signed')->name('booking.upload.screenshot');
Route::post('/renew/{uuid}', [QrEntryController::class, 'renewStore'])->name('renew.store');
Route::get('/branch/{uuid}/qr-pdf', [QrEntryController::class, 'downloadBranchQR'])->name('branch.qr.pdf');
Route::get('/qr/attendance/link', [AttendanceController::class, 'showLink'])->name('qr.attendance.link');
Route::post('qr/attendance/scan', [AttendanceController::class, 'scanAttendance'])->name('store.scan.attendance');
Route::post('/attendance/verify-learner', [AttendanceController::class, 'verifyLearner'])->name('attendance.verify.learner');
Route::get('/attendance/success', [AttendanceController::class, 'markSuccess'])->name('attendance.success');
Route::get('/verify/learner/dashboard', [AttendanceController::class, 'dashboard'])->name('attendance.dashboard');
Route::post('/attendance/auto-verify', [AttendanceController::class,'autoVerify']);
Route::get('/attendance/instructions', [AttendanceController::class, 'view'])->name('attendance.instructions');
Route::get('/attendance/instructions/pdf', [AttendanceController::class, 'downloadPdf'])->name('attendance.instructions.pdf');


Route::get('/find-my-library', function () {
    return redirect()->route('find-my-library', [], 301);
});
Route::get('/receipt/signed/{transactionId}', [LearnerController::class, 'viewReceipt'])
    ->middleware('signed')
    ->name('receipt.signed');
Route::get('/receipt/mobile/signed/{transactionId}', [ReceiptController::class, 'mobile'])
    ->middleware('signed')
    ->name('receipt.mobile.signed');
Route::get('/receipt/library/signed/{transactionId}', [ReceiptController::class, 'library'])
    ->middleware('signed')
    ->name('receipt.library.signed');
Route::get('/receipt/other-payment/signed/{activityId}', [ReceiptController::class, 'otherPayment'])
    ->middleware('signed')
    ->name('receipt.other-payment.signed');
Route::get('/id-card/signed/pdf/{id}', [IdCardController::class, 'pdf'])
    ->middleware('signed')
    ->name('idCard.signed.pdf');
Route::get('/id-card/signed/mobile/{id}', [IdCardController::class, 'mobile'])
    ->middleware('signed')
    ->name('idCard.signed.mobile');
Route::get('/get-chargeable-days', [LearnerController::class, 'getChargeableDaysAjax'])->name('getChargeableDays');
// Routes for library users with 'auth:library' guard
Route::middleware(['auth.library_or_user', 'verified.library', 'library.plan', 'log.requests'])->group(function () {
 
  Route::post('/learner/receipt/download', [ReceiptController::class, 'learnerDownload'])->name('learner.receipt.download');
  Route::get('/booking/{id}/details', [QrEntryController::class, 'showBookingDetails'])->name('booking.details');
  Route::delete('/booking/{id}', [QrEntryController::class, 'destroy'])->name('booking.destroy')->middleware('staff.can:QR Seat Booking,General Seat Booking,Book Seat,Delete Seat');
  Route::post('/booking/approve', [QrEntryController::class, 'requestApproveEdit'])->name('booking.details.approve')->middleware('staff.can:QR Seat Booking,General Seat Booking,Book Seat');
  Route::get('/branch/index', [BranchController::class, 'index'])->name('branch.list');

  Route::middleware('library.owner')->group(function () {
    Route::delete('/branch/{id}', [BranchController::class, 'destroy'])->name('branch.destroy');
    Route::post('/branch', [BranchController::class, 'store'])->name('branch.store');
    Route::get('/branch/create', [BranchController::class, 'branchForm'])->name('branch.create');
    // Edit form
    Route::get('/branch/{id}/edit', [BranchController::class, 'branchForm'])->name('branch.edit');
    Route::put('/branch/{id}', [BranchController::class, 'update'])->name('branch.update');

    Route::get('/library-users', [LibraryUserController::class, 'index'])->name('library-users.index');
    Route::get('/library-users/create/{id?}', [LibraryUserController::class, 'create'])->name('library-users.create');
    Route::post('/library-users/store', [LibraryUserController::class, 'store'])->name('library-users.store');
    Route::post('/library-users/toggle-status/{id}', [LibraryUserController::class, 'toggleStatus']);
    Route::get('library-users/{user}/permissions', [LibraryUserController::class, 'editPermissions'])->name('library-users.permissions');
    Route::post('library-users/{user}/permissions', [LibraryUserController::class, 'updatePermissions'])->name('library-users.permissions.update');
  });


  Route::post('/library/master/upload', [Controller::class, 'uploadmastercsv'])->name('library.master.upload');
  Route::post('/dashboard/data', [DashboardController::class, 'getData'])->name('dashboard.data.get');
  Route::get('export-learners-csv', [Controller::class, 'exportLearnerCSV'])->name('learners.export-csv');
  
  Route::post('/csv/library/learner/upload', [Controller::class, 'uploadCsv'])->name('library.csv.upload');
  Route::get('/export-invalid-records/library', [Controller::class, 'exportCsv'])->name('library.export.invalid.records');
  Route::post('/clear-invalid-records/library', [Controller::class, 'clearSession'])->name('library.clear.session');
  Route::get('/renew/configration/library', [Controller::class, 'renewConfigration'])->name('renew.configration');

  Route::get('/learner/expire/{id?}', [LearnerController::class, 'learnerExpire'])->name('learner.expire');
  Route::put('/learner/expire/update/{id?}', [LearnerController::class, 'editLearnerExpire'])->name('learner.expire.update')->middleware('staff.can:Edit Seat,Renew Seat,Extend Seat');
  Route::get('/add/expense/list', [LibraryController::class, 'expenceList'])->name('add.expense.list');
  Route::get('/add/expense/list/page', [LibraryController::class, 'expenceListPage'])->name('add.expense.list.page');
  Route::get('/add/expense/list/fragment', [LibraryController::class, 'expenceListFragment'])->name('add.expense.list.fragment');
  Route::post('/add/expense/store', [LibraryController::class, 'expenceStore'])->name('daily.expense.store')->middleware('staff.can:Add Daily Expense,Add Expense');
  Route::delete('/add/expense/{id}', [LibraryController::class, 'expencedestroy'])->name('add.expenses.destroy')->middleware('staff.can:Add Daily Expense,Add Expense');

  //**LEARNER**//
  Route::get('library/learners', [LearnerController::class, 'index'])->name('seats');
  Route::post('library/learners/log', [LearnerController::class, 'learnerLog'])->name('learner.log');

  Route::prefix('library')->group(function () {
    // AI Chat Assistant routes
    Route::post('/ai-chat/send', [AiAssistantController::class, 'sendQuery'])->name('ai.chat.send');
    Route::get('/ai-chat/history', [AiAssistantController::class, 'getHistory'])->name('ai.chat.history');
    Route::post('/ai-chat/clear', [AiAssistantController::class, 'clearHistory'])->name('ai.chat.clear');

    Route::get('/choose-plan', [LibraryController::class, 'choosePlan'])->name('subscriptions.choosePlan')->middleware('library.owner');
    Route::post('/payment-store', [LibraryController::class, 'paymentStore'])->name('library.payment.store');
    Route::get('/payment/store', [LibraryController::class, 'payment'])->name('payment.show');

    Route::post('/payment/store', [LibraryController::class, 'payment'])->name('payment.store');
    Route::get('/branch/configure/create', [BranchController::class, 'branchConfigurForm'])->name('branch.configure.create')->middleware('library.owner');
    Route::post('/branch/configure', [BranchController::class, 'branchConfigure'])->name('branch.configure')->middleware('library.owner');
    Route::get('/configration', [LibraryController::class, 'masterConfigration'])->name('library.configration');
    Route::post('/master/configuration/store',[LibraryController::class, 'configrationStore'])->name('master.configuration.store');
    Route::get('/home', [DashboardController::class, 'libraryDashboard'])->name('library.home');
    Route::get('/transaction', [LibraryController::class, 'transaction'])->name('library.transaction');
    Route::get('/myplan', [LibraryController::class, 'myplan'])->name('library.myplan')->middleware('library.owner');
    Route::post('/plan-type/delete', [MasterController::class, 'deletePlanType'])->name('plan-type.delete')->middleware('staff.can:Add Plan Type Master,Add Plan Type');

    Route::get('/library-master', [MasterController::class, 'masterPlan'])->name('library.master');
    Route::get('/plantype', [MasterController::class, 'planTypeView'])->name('plantype.index');
    Route::get('/plantype/create/{id?}', [MasterController::class, 'planTypeCreate'])->name('planType.create');
    Route::get('/floors', [MasterController::class, 'floorView'])->name('floor.index');
    Route::get('/floor/create/{id?}', [MasterController::class, 'floorCreate'])->name('floor.create');
    Route::get('/plan/list', [MasterController::class, 'planView'])->name('plan.index');
    Route::get('/plan/create/{id?}', [MasterController::class, 'planCreate'])->name('plan.create');
    Route::get('/expense/list', [MasterController::class, 'expenseView'])->name('expense.index');
    Route::get('/expense/create/{id?}', [MasterController::class, 'expenseCreate'])->name('expense.create');
    Route::get('/exam/list', [MasterController::class, 'examView'])->name('exam.index');
    Route::get('/exam/create/{id?}', [MasterController::class, 'examCreate'])->name('exam.create');
    Route::get('/seat/create/{id?}', [MasterController::class, 'seatCreate'])->name('seat.create');
    Route::get('/hour/create/{id?}', [MasterController::class, 'hourCreate'])->name('hour.create');
    Route::get('/extendDay/create/{id?}', [MasterController::class, 'extendDayCreate'])->name('extendDay.create');
    Route::get('/locker/amount/create/{id?}', [MasterController::class, 'lockerAmountCreate'])->name('lockeramount.create');
    Route::get('/token/amount/create/{id?}', [MasterController::class, 'tokenAmountCreate'])->name('tokenAmount.create');
    Route::get('/planPrice/create/{id?}', [MasterController::class, 'planPriceCreate'])->name('planPrice.create');
    Route::get('/planPrice/list', [MasterController::class, 'planPriceView'])->name('planPrice.index');
    Route::get('/master/account', [LibraryController::class, 'sidebarRedirect'])->name('library.master.account');
    Route::get('/subscriptions/payment-add', [LibraryController::class, 'paymentProcess'])->name('subscriptions.payment')->middleware('library.owner');

    Route::post('/subscriptions/payment-add', [LibraryController::class, 'paymentProcess'])->name('subscriptions.payment')->middleware('library.owner');

    Route::get('/profile', [LibraryController::class, 'profile'])->name('profile');
    Route::post('/profile/update', [LibraryController::class, 'updateProfile'])->name('library.profile.update')->middleware('library.owner');
    Route::post('/payment/success', [LibraryController::class, 'handleSuccess'])->name('library.payment.success');
    Route::get('/payment/error', [LibraryController::class, 'handleError'])->name('library.payment.error');
    Route::get('/toggle/feature/list', [MasterController::class, 'toggleFeature'])->name('toggle.feature');
    Route::post('/branch/update/hidefield', [MasterController::class, 'updateHidefield'])->name('branch.update.hidefield');
    Route::get('/csv/upload', [Controller::class, 'showUploadForm'])->name('library.upload.form');

    Route::post('/master/store', [MasterController::class, 'storemaster'])->name('master.store');
    Route::get('/master/edit', [MasterController::class, 'masterEdit'])->name('master.edit');

    Route::post('/extend-day', [MasterController::class, 'extendDay'])->name('extendDay.store');

    Route::delete('/activeDeactive/{id}/toggle', [MasterController::class, 'activeDeactive'])->name('activeDeactive');
    Route::delete('/delete-master/{id}', [MasterController::class, 'deleteMaster'])->name('master.delete');


    //Report menu
    Route::get('monthly/create', [ReportController::class, 'monthlyReport'])->name('report.monthly');
    Route::get('report/expense/{year}/{month}', [ReportController::class, 'monthlyExpenseCreate'])->name('report.expense');
    Route::post('report/expense/store', [ReportController::class, 'monthlyExpenseStore'])->name('report.expense.store');
    Route::get('library/video-training', [LibraryController::class, 'videoTraining'])->name('library.video-training');

    // Other Pages Routes

    Route::get('monthly/payment/collection', [ReportController::class, 'monthlyPaymentCollection'])->name('monthly.payment.collection.report');
    Route::get('/monthly-payment-export', [ReportController::class, 'exportMonthlyPayment'])->name('monthly.payment.export');

    Route::get('pending/payment/report', [ReportController::class, 'pendingPayment'])->name('pending.payment.report');
    Route::get('activity/report', [ReportController::class, 'activity'])->name('activity.report');
    Route::get('activities', [DashboardController::class, 'allActivities'])->name('activities.all');
    Route::get('attendance/report', [ReportController::class, 'attendanceReport'])->name('attendance.report');
    Route::get('payment/collection/report', [ReportController::class, 'paymentCollection'])->name('payment.collection.report');
    Route::get('partial/payment/collection/report', [ReportController::class, 'partialPaymentCollection'])->name('partial.payment.collection.report');
    Route::get('learner/report', [ReportController::class, 'learnerReport'])->name('learner.report');
    Route::get('upcoming/payment/report', [ReportController::class, 'upcomingPayment'])->name('upcoming.payment.report');
    Route::get('expired/learner/report', [ReportController::class, 'expiredLearner'])->name('expired.learner.report');
    Route::post('increment-message-count', [LearnerController::class, 'incrementMessageCount'])->name('increment.message.count');
    Route::get('settings', [LibraryController::class, 'librarySetting'])->name('library.settings');
    Route::post('settings/store', [LibraryController::class, 'SettingStore'])->name('library.settings.store');
    Route::get('feedback', [LibraryController::class, 'libraryFeedback'])->name('library.feedback');
    Route::post('feedback/store', [LibraryController::class, 'feedbackStore'])->name('library.feedback.store');
    Route::get('list/notification', [NotificationController::class, 'show'])->name('list.notification');
    Route::post('/notifications/read', [NotificationController::class, 'markAsRead'])->name('notifications.markAsRead');
    Route::post('/notifications/unread', [NotificationController::class, 'markAsUnread'])->name('notifications.markAsUnread');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.markAllAsRead');
    Route::get('enquiry', [LibraryController::class, 'getEnquiry'])->name('library.enquiry');
    Route::delete('enquiry/{id}', [LibraryController::class, 'deleteEnquiry'])->name('library.enquiry.destroy');
    Route::post('branch/switch', [BranchController::class, 'switch'])->name('branch.switch');
    Route::get('book/category', [BookManagementController::class, 'categoryIndex'])->name('book.category.index');
    Route::get('book/category/create/{id?}', [BookManagementController::class, 'categoryCreate'])->name('book.category.create');

    Route::get('message-templates', [MessageTemplateController::class, 'index'])->name('message.templates');
    Route::post('message-templates/update', [MessageTemplateController::class, 'update'])->name('message.templates.update');

    Route::get('notifications/subscription', [NotificationSentController::class, 'index'])->name('notifications.subscription');
    Route::post('notifications/subscription/purchase', [NotificationSentController::class, 'purchase'])->name('notifications.subscription.purchase');
    Route::get('notifications/settings', [NotificationSentController::class, 'settingsForm'])->name('notifications.settings');
    Route::post('notifications/settings/store', [NotificationSentController::class, 'settingStore'])->name('notification.settings.save');
    

    Route::get('/notification/payment/verify', [NotificationSentController::class, 'verifyPayment'])->name('notification.payment.verify');
    Route::get('/notification/dashboard', [NotificationSentController::class, 'dashboard'])->name('notification.dashboard');
    Route::post('/notification/render-message', [NotificationSentController::class, 'renderMessage'])->name('notification.renderMessage');
    Route::post('/notification/send-message',[NotificationSentController::class, 'sendMessage'])->name('notification.sendMessage');
    Route::post('/get-learner-mobiles', [NotificationSentController::class, 'getLearnerMobiles'])->name('notification.getLearnerMobiles');

    Route::get('/how-to-use', [DashboardController::class, 'howToUse'])->name('library.how-to-use');
    Route::get('daily-dashboard',[ServiceController::class,'daily_dashboard'])->name('daily_dashboard');
    Route::get('/referral/dashboard', [LibraryReferralController::class, 'dashboard'])->name('referral.dashboard');
    Route::post('/library/redeem', [LibraryReferralController::class, 'redeem'])->name('library.redeem');
    Route::get('/attendance/apply', [AttendanceController::class, 'index'])->name('attendance.apply');
    Route::get('/attendance/qr', [AttendanceController::class, 'generate'])->name('attendance.qrcode');
    Route::post('/attendance/scan', [AttendanceController::class, 'scan'])->name('library.attendance.scan');
    
    Route::get('/library/daily-popup', [LibraryController::class, 'dailyPopup'])->name('library.daily-popup');

    Route::post('/library/daily-popup/confirm', [LibraryController::class, 'confirmDailyPopup'])->name('library.daily-popup.confirm');


  });

  Route::prefix('library/learners')->group(function () {
    Route::get('future/bookings', [LearnerController::class, 'learnerFuture'])->name('future.bookings');
    Route::post('/store', [LearnerController::class, 'learnerStore'])->name('learners.store')->middleware('staff.can:Book Seat,Seat Booking,General Seat Booking,QR Seat Booking');
    Route::post('/generallearner/store', [LearnerController::class, 'generallearnerStore'])->name('genral.learners.store')->middleware('staff.can:General Seat Booking,Book Seat,Seat Booking');
    Route::get('/list', [LearnerController::class, 'learnerList'])->name('learners');
    Route::post('/sync-status', [LearnerController::class, 'syncStatus'])->name('learners.sync.status');
    Route::get('/list/pdf', [LearnerController::class, 'learnerListPdf'])->name('learners.list.pdf');
    Route::get('/search', [LearnerController::class, 'learnerSearch'])->name('learner.search');
    Route::get('/renew-delete', [RenewDeleteController::class, 'index'])->name('create.renew.delete.index');
    Route::get('/renew-delete/{learner}/transaction', [RenewDeleteController::class, 'showTransaction'])->name('create.renew.delete.transaction');
    Route::post('/renew-delete/transactions/{transaction}/delete', [RenewDeleteController::class, 'destroy'])->name('create.renew.delete.destroy')->middleware('staff.can:Delete Seat');
    Route::get('/history/list', [LearnerController::class, 'learnerHistory'])->name('learnerHistory');
    Route::get('/booking-info/{id?}', [LearnerController::class, 'showLearner'])->name('learners.show');
    Route::get('/edit-plan/{id?}', [LearnerController::class, 'getUser'])->name('learners.edit.plan');
    Route::get('/edit/{id?}', [LearnerController::class, 'getUser'])->name('learners.edit');
    Route::put('/upgrade/update/{id?}', [LearnerController::class, 'userUpdate'])->name('learners.update.upgrade')->middleware('staff.can:Upgrade Seat Plan,Edit Seat');
    Route::post('/change/plan/update/{id?}', [LearnerController::class, 'changePlanUpdate'])->name('learners.update.changePlan')->middleware('staff.can:Change Plan');
    Route::put('/update/{id?}', [LearnerController::class, 'learnerUpdate'])->name('learners.update')->middleware('staff.can:Edit Seat,Learners Edit,Learner Edit');

    Route::get('/swap/{id?}', [LearnerController::class, 'getSwapUser'])->name('learners.swap');
    Route::put('/swap-seat', [LearnerController::class, 'swapSeat'])->name('learners.swap-seat')->middleware('staff.can:Swap Seat');
    Route::get('/change/plan/{id?}', [LearnerController::class, 'getLearner'])->name('learner.change.plan');
    Route::post('/close', [LearnerController::class, 'userclose'])->name('learners.close')->middleware('staff.can:Close Seat');
    Route::delete('/{Learner}', [LearnerController::class, 'destroy'])->name('learners.destroy')->middleware('staff.can:Delete Seat');
    Route::get('/{Learner}/settlement/details', [LearnerDeleteController::class, 'settlementDetails'])->name('learners.settlement.details');
    Route::get('/{Learner}/soft-delete-v2/details', [LearnerDeleteController::class, 'softDeleteV2Details'])->name('learners.soft.destroy.v2.details');
    // Route::post('/{Learner}/soft-delete-v2', [LearnerController::class, 'softDeleteV2'])->name('learners.soft.destroy.v2');
   

      Route::post('/{Learner}/soft-delete-v2', [LearnerDeleteController::class, 'prepare'])->name('learners.soft.destroy.v2')->middleware('staff.can:Delete Seat');
      Route::get('/settlement/{learnerId?}/{detailId?}', [LearnerController::class, 'settlementPage'])->name('learners.settlement.page');
      Route::post('/settlement/{id}', [LearnerController::class, 'settlement'])->name('learners.settlement')->middleware('staff.can:Close Seat,Delete Seat,Edit Seat,Pending Payment,Add Misllaneous Payment');
      Route::post('/execute/{id}', [LearnerDeleteController::class, 'delete'])->middleware('staff.can:Delete Seat');


    Route::get('/reactive/{id?}', [LearnerController::class, 'reactiveUser'])->name('learners.reactive');
    Route::put('/reactive/{id?}', [LearnerController::class, 'reactiveLearner'])->name('learner.reactive.store')->middleware('staff.can:Reactive Seat');
    Route::get('/payment/{id?}', [LearnerController::class, 'makePayment'])->name('learner.payment');
    Route::post('/payment/store', [LearnerController::class, 'paymentStore'])->name('learner.payment.store')->middleware('staff.can:Pending Payment,Add Misllaneous Payment,Renew Seat,Edit Seat');
    Route::get('/getTransactionDetail', [LearnerController::class, 'getTransactionDetail'])->name('getTransactionDetail');
    Route::get('/transactions-data/{learnerId}', [LearnerController::class, 'learnerTransactionsModalData'])->name('learners.transactions.modal');
    Route::get('/{learner}/transactions', [LearnerController::class, 'learnerTransactionSection'])->name('learners.transactions');
    Route::get('/transactions/{transaction}/edit', [LearnerController::class, 'editTransaction'])->name('learners.transactions.edit')->middleware('staff.can:Edit Seat');
    Route::put('/transactions/{transaction}', [LearnerController::class, 'updateTransaction'])->name('learners.transactions.update')->middleware('staff.can:Edit Seat');
    Route::delete('/transactions/{transaction}', [LearnerController::class, 'destroyTransaction'])->name('learners.transactions.destroy')->middleware('staff.can:Delete Seat');
    Route::delete('/transactions/activity/{activity}', [LearnerController::class, 'destroyTransactionActivity'])->name('learners.transactions.activity.destroy')->middleware('staff.can:Delete Seat');
    Route::get('pending/payment/{id?}', [LearnerController::class, 'pendingPayment'])->name('learner.pending.payment');
    Route::post('pending/payment/store', [LearnerController::class, 'pendingPaymentStore'])->name('learner.pending.payment.store')->middleware('staff.can:Pending Payment,Add Misllaneous Payment,Renew Seat,Edit Seat');
    Route::get('pending-payment/list', [LearnerController::class, 'pendingPaymentList'])->name('learner.pending.payment.list');

    Route::get('/seats/view', [DashboardController::class, 'viewSeats'])->name('learners.list.view');
    Route::get('/upgrade/{id?}', [LearnerController::class, 'getLearner'])->name('learners.upgrade');
    Route::get('/renew/{id?}', [LearnerController::class, 'getLearner'])->name('learner.renew.plan');
    Route::post('/upgrade/renew/store', [LearnerController::class, 'learnerUpgradeRenew'])->name('learner.upgrade.renew.store')->middleware('staff.can:Renew Seat,Upgrade Seat Plan');
    Route::get('/attendance', [LearnerController::class, 'learnerAttendence'])->name('attendance');
    Route::get('get/learner/attendance', [LearnerController::class, 'getLearnerAttendence'])->name('get.learner.attendance');
    Route::post('/update-attendance', [LearnerController::class, 'updateAttendance'])->name('update.attendance');
    Route::get('/complaints', [LibraryController::class, 'learnerComplaints'])->name('library.learner.complaints');
    Route::get('/suggestions', [LibraryController::class, 'learnerSuggestions'])->name('library.learner.suggestions');
    Route::get('/feedback', [LibraryController::class, 'learnerFeedback'])->name('library.learner.feedback');
    Route::post('/clarification/submit/status', [LibraryController::class, 'clarificationStatus'])->name('clarification.submit.status');
    Route::get('/library/transaction/view', [DashboardController::class, 'libraryTran'])->name('library.transaction.view');
    Route::get('other/payment/{id?}', [LearnerController::class, 'makeOtherPayment'])->name('learner.other.payment');
    Route::post('other/payment/store', [LearnerController::class, 'otherPaymentStore'])->name('learner.other.payment.store')->middleware('staff.can:Add Misllaneous Payment');
    Route::get('learner/checklist', [LearnerController::class, 'learnerChecklist'])->name('learner.checklist');
    Route::post('/learner/idcard/bulk', [LearnerController::class, 'printBulkIdCard'])->name('learner.idcard.bulk');
   
    Route::post('/learners/restore', [LearnerController::class, 'restore'])->name('learners.restore')->middleware('staff.can:Reactive Seat,Delete Seat');
    Route::post('/assign-gift-days', [LearnerController::class, 'giftDaysAssign'])->name('assign.gift.days')->middleware('staff.can:Gift Days');
    Route::post('/get-gift-days', [LearnerController::class, 'getGiftDays']) ->name('get.gift.days');
    Route::post('/freeze-unfreeze', [LearnerController::class, 'freezeUnfreeze'])->name('freeze.unfreeze')->middleware('staff.can:Freez Days');

    Route::get(
        '/attendance/{learner}',
        [AttendanceController::class, 'summary']
    )->name('attendance.summary');

    Route::get(
        '/attendance/{learner}/logs/{date}',
        [AttendanceController::class, 'logsPage']
    )->name('attendance.logs.page');

    Route::get('demo-users', [DemoUserController::class, 'index'])->name('demo-users.index');
    Route::post('demo-users/store', [DemoUserController::class, 'store'])->name('demo-users.store');
    Route::get('demo-users/create', [DemoUserController::class, 'create'])->name('demo-users.create');


  });
  Route::get('seat/history/list', [LearnerController::class, 'seatHistory'])->name('seats.history');
  Route::get('seats/history/{id?}', [LearnerController::class, 'history'])->name('seats.history.show');
  Route::get('general/seats/history', [LearnerController::class, 'generalSeathistory'])->name('general.seat.history');
  Route::post('change-password', [UserController::class, 'changePassword'])->name('change-password');
  Route::get('change/password', [UserController::class, 'changePasswordView'])->name('change.password');

  //condition base route
  Route::post('learner/renew/', [LearnerController::class, 'learnerRenew'])->name('learners.renew')->middleware('staff.can:Renew Seat');
  // Logic shared with API: App\Services\SeatAvailabilityService::getSwapSeatStatusCode
  Route::match(['get', 'post'], 'getSeatStatus', [LearnerController::class, 'getSeatStatus'])->name('getSeatStatus');
  Route::get('getPlanType', [LearnerController::class, 'getPlanType'])->name('gettypePlanwise');
  Route::get('getPlanTypeSeatWise', [LearnerController::class, 'getPlanTypeSeatWise'])->name('gettypeSeatwise');
  Route::get('getAvailableSeats', [LearnerController::class, 'getAvailableSeats'])->name('getAvailableSeats');
  Route::get('getPrice', [LearnerController::class, 'getPrice'])->name('getPricePlanwise');
  Route::get('getPrice/master', [MasterController::class, 'getPriceMaster'])->name('getPricePlanwiseMaster');
 

  Route::get('getPricePlanwiseUpgrade', [LearnerController::class, 'getPricePlanwiseUpgrade'])->name('getPricePlanwiseUpgrade');
  Route::post('generateIdCard', [LearnerController::class, 'generateIdCard'])->name('generateIdCard');
  Route::get('idCard/{id}', [LearnerController::class, 'learnerIdCard'])->name('idCard');
  Route::get('/locker-price', function (\Illuminate\Http\Request $req) {
    return response()->json([
      'price' => getLockerPrice($req->query('plan_id'),$req->query('plan_type_id'))
    ]);
  })->name('locker.price');

  Route::get('/locker-no', function (\Illuminate\Http\Request $req) {
    return response()->json([
      'learner' => myLearner($req->query('learner_id'))
    ]);
  })->name('locker.no');
});
 
// Routes for superadmin and admin users
Route::middleware(['auth:web', 'admin.active'])->group(function () {
  $can = fn (string $permission) => "can:has-permission,'{$permission}'"; // quoted: a bare word would be read as a route parameter
  Route::post('library/storedata', [\App\Http\Controllers\Admin\LibraryCreateController::class, 'store'])->middleware($can('add-libraries'))->name('library.storedata');
  Route::get('library/create', [\App\Http\Controllers\Admin\LibraryCreateController::class, 'create'])->middleware($can('add-libraries'))->name('library.create'); // admin Add library (was LibraryController@create, which posted to the public sign-up route)
  Route::post('library/create', [\App\Http\Controllers\Admin\LibraryCreateController::class, 'store'])->middleware($can('add-libraries'))->name('admin.library.create.store');

  Route::post('library/verify/otp', [AdminController::class, 'libraryVerify'])->middleware($can('edit-libraries'))->name('library.verify.otp');
  Route::get('/home', [DashboardController::class, 'index'])->name('home'); // Admin or superadmin home
  // how long this login still holds (GET only asks, POST = the admin is working, so it starts again)
  Route::get('administrator/session', [\App\Http\Controllers\Admin\LoginSecurityController::class, 'session'])->name('admin.session');
  Route::post('administrator/session', [\App\Http\Controllers\Admin\LoginSecurityController::class, 'session'])->name('admin.session.keep');
  // every admin: own password, 2-step login and recent logins
  Route::controller(\App\Http\Controllers\Admin\LoginSecurityController::class)->prefix('administrator/security')->group(function () {
    Route::get('/', 'index')->name('admin.security');
    Route::post('2-step/start', 'start')->name('admin.security.start');
    Route::post('2-step/cancel', 'cancel')->name('admin.security.cancel');
    Route::post('2-step/enable', 'enable')->name('admin.security.enable');
    Route::post('2-step/recovery', 'recovery')->name('admin.security.recovery');
    Route::post('2-step/disable', 'disable')->name('admin.security.disable');
    Route::post('2-step/disable/{id}', 'disableFor')->whereNumber('id')->middleware('role:superadmin')->name('admin.security.disable-for');
    Route::put('password', 'password')->name('admin.security.password');
  });
  Route::view('administrator/ui-components', 'administrator.ui-components')->middleware('role:superadmin')->name('admin.ui.components'); // admin design system reference (view only)

  // Masters hub: State + City CRUD (admin only)
  Route::prefix('administrator/masters')->middleware($can('manage-masters'))->controller(\App\Http\Controllers\Admin\MastersController::class)->group(function () use ($can) {
    Route::get('/', 'index')->name('admin.masters');
    Route::post('states', 'storeState')->middleware($can('add-states-cities'))->name('admin.masters.states.store');
    Route::put('states/{state}', 'updateState')->middleware($can('edit-states-cities'))->name('admin.masters.states.update');
    Route::patch('states/{state}/toggle', 'toggleState')->middleware($can('edit-states-cities'))->name('admin.masters.states.toggle');
    Route::delete('states/{state}', 'destroyState')->middleware($can('delete-states-cities'))->name('admin.masters.states.destroy');
    Route::post('cities', 'storeCity')->middleware($can('add-states-cities'))->name('admin.masters.cities.store');
    Route::put('cities/{city}', 'updateCity')->middleware($can('edit-states-cities'))->name('admin.masters.cities.update');
    Route::patch('cities/{city}/toggle', 'toggleCity')->middleware($can('edit-states-cities'))->name('admin.masters.cities.toggle');
    Route::delete('cities/{city}', 'destroyCity')->middleware($can('delete-states-cities'))->name('admin.masters.cities.destroy');
  });
  // Masters > How to use: help topics read by the library panel, the app and Limo AI
  Route::prefix('administrator/masters/how-to-use')->middleware($can('manage-how-to-use'))->controller(\App\Http\Controllers\Admin\HelpTopicController::class)->group(function () use ($can) {
    Route::get('/', 'index')->name('admin.masters.howto');
    Route::post('/', 'store')->middleware($can('add-help-topics'))->name('admin.masters.howto.store');
    Route::put('{id}', 'update')->whereNumber('id')->middleware($can('edit-help-topics'))->name('admin.masters.howto.update');
    Route::delete('{id}', 'destroy')->whereNumber('id')->middleware($can('delete-help-topics'))->name('admin.masters.howto.destroy');
  });

  // App Management (admin only): app settings, banners, festivals. The apps' API is not changed by these pages.
  Route::prefix('administrator/app')->group(function () use ($can) { // each page has its own permission
    Route::get('settings', [\App\Http\Controllers\Admin\AppSettingsController::class, 'index'])->middleware($can('manage-app'))->name('admin.app.settings');
    Route::put('settings/{app}', [\App\Http\Controllers\Admin\AppSettingsController::class, 'update'])->whereIn('app', ['library', 'learner'])->middleware($can('edit-app-settings'))->name('admin.app.settings.update');
    Route::post('settings/sample/{name}', [\App\Http\Controllers\Admin\AppSettingsController::class, 'replaceSample'])->whereIn('name', ['master.csv', 'learner.csv'])->middleware($can('edit-app-settings'))->name('admin.app.settings.sample');

    Route::get('banners', [\App\Http\Controllers\Admin\AppBannerController::class, 'index'])->middleware($can('manage-app-banners'))->name('admin.app.banners');
    Route::post('banners', [\App\Http\Controllers\Admin\AppBannerController::class, 'store'])->middleware($can('add-banners'))->name('admin.app.banners.store');
    Route::put('banners/{id}', [\App\Http\Controllers\Admin\AppBannerController::class, 'update'])->whereNumber('id')->middleware($can('edit-banners'))->name('admin.app.banners.update');
    Route::patch('banners/{id}/toggle', [\App\Http\Controllers\Admin\AppBannerController::class, 'toggle'])->whereNumber('id')->middleware($can('edit-banners'))->name('admin.app.banners.toggle');
    Route::delete('banners/{id}', [\App\Http\Controllers\Admin\AppBannerController::class, 'destroy'])->whereNumber('id')->middleware($can('delete-banners'))->name('admin.app.banners.destroy');

    Route::get('festivals', [\App\Http\Controllers\Admin\FestivalController::class, 'index'])->middleware($can('manage-festivals'))->name('admin.app.festivals');
    Route::post('festivals', [\App\Http\Controllers\Admin\FestivalController::class, 'store'])->middleware($can('add-festivals'))->name('admin.app.festivals.store');
    Route::post('festivals/copy-year', [\App\Http\Controllers\Admin\FestivalController::class, 'copyYear'])->middleware($can('add-festivals'))->name('admin.app.festivals.copy');
    Route::put('festivals/{id}', [\App\Http\Controllers\Admin\FestivalController::class, 'update'])->whereNumber('id')->middleware($can('edit-festivals'))->name('admin.app.festivals.update');
    Route::delete('festivals/{id}', [\App\Http\Controllers\Admin\FestivalController::class, 'destroy'])->whereNumber('id')->middleware($can('delete-festivals'))->name('admin.app.festivals.destroy');
  });
  Route::get('library/payment/{id}', [\App\Http\Controllers\Admin\LibraryBillingController::class, 'show'])->name('library.payment')->middleware($can('manage-library-payments')); // offline payment (was AdminController@libraryPayment)
  Route::get('get/subscription/fees', [AdminController::class, 'getSubscriptionFees'])->middleware($can('manage-libraries'))->name('get.subscription.fees');
  Route::post('admin/library/payment/store', [\App\Http\Controllers\Admin\LibraryBillingController::class, 'store'])->name('admin.library.payment.store')->middleware($can('manage-library-payments')); // (was AdminController@libraryPaymentStore)
  Route::put('library/{id}/manage/payments/{tx}', [\App\Http\Controllers\Admin\LibraryBillingController::class, 'update'])->name('library.manage.payment.update')->middleware([$can('manage-library-payments'), $can('view-financials')]); // edit payment details only
  // Each admin page needs its menu permission (superadmin always passes); risky pages stay superadmin-only.
  Route::group([], function () use ($can) {
    Route::post('library/dashboard/data', [DashboardController::class, 'libraryGetData'])->middleware($can('view-dashboard'))->name('library.dashboard.data.get');
    Route::delete('/activeDeactive/{id}/toggle', [MasterController::class, 'activeDeactive'])->middleware('role:superadmin')->name('admin.activeDeactive'); // own name: the library panel has its own "activeDeactive"
    Route::get('/csv/web/upload/{id?}', [Controller::class, 'showUploadForm'])->middleware('role:superadmin')->name('configration.upload');

    Route::get('/export-invalid-records/web', [Controller::class, 'exportCsv'])->middleware('role:superadmin')->name('web.export.invalid.records');
    Route::post('/clear-invalid-records/web', [Controller::class, 'clearSession'])->middleware('role:superadmin')->name('web.clear.session');

    Route::get('library', [AdminController::class, 'index'])->middleware($can('manage-libraries'))->name('library');

    Route::get('/subscriptions', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsIndex'])->middleware($can('view-subscriptions'))->name('admin.subscriptions');
    Route::get('subscription/master', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsIndex'])->middleware($can('view-subscriptions'))->name('subscription.master');
    Route::get('/subscriptions/create', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsCreate'])->middleware($can('add-subscriptions'))->name('admin.subscriptions.create');
    Route::post('/subscriptions/store/{id?}', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsStore'])->middleware('admin.save:add-subscriptions,edit-subscriptions')->name('subscriptions.store');
    Route::get('/subscriptions/edit/{id}', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsEdit'])->middleware($can('edit-subscriptions'))->name('subscriptions.edit');
    Route::get('/subscription/master/{id}', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsEdit'])->middleware($can('edit-subscriptions'))->name('subscriptions.edit.legacy');
    Route::delete('/subscriptions/delete/{id}', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsDestroy'])->middleware($can('delete-subscriptions'))->name('subscriptions.destroy');
    Route::patch('/subscriptions/toggle-status/{id}', [\App\Http\Controllers\SubscriptionManagementController::class, 'subscriptionsToggleStatus'])->middleware($can('edit-subscriptions'))->name('subscriptions.toggle-status');
    Route::get('subscriptions-permissions', [MasterController::class, 'index'])->middleware($can('manage-permissions'))->name('subscriptions.permissions');
    Route::get('planwise/permissions/{id}', [MasterController::class, 'showPlanwisePermission'])->middleware($can('manage-permissions'))->name('planwise.permissions');
    // Permission Categories Routes
    Route::get('/permission-categories', [MasterController::class, 'permissionCategoriesIndex'])->middleware($can('manage-permissions'))->name('permission-categories.index');
    Route::get('/permission-categories/create', [MasterController::class, 'permissionCategoryCreate'])->middleware($can('add-plan-permissions'))->name('permission-categories.create');
    Route::post('/permission-categories/store/{id?}', [MasterController::class, 'storeOrUpdateCategory'])->middleware('admin.save:add-plan-permissions,edit-plan-permissions')->name('permission-categories.store');
    Route::get('/permission-categories/edit/{id}', [MasterController::class, 'permissionCategoryEdit'])->middleware($can('edit-plan-permissions'))->name('permission-categories.edit');
    Route::delete('/permission-categories/delete/{id}', [MasterController::class, 'deleteCategory'])->middleware($can('delete-plan-permissions'))->name('permission-categories.delete');

    // Permissions Routes (Separate Add/Edit Pages)
    Route::get('/permissions', [MasterController::class, 'managePermissions'])->middleware($can('manage-permissions'))->name('permissions');
    Route::get('/permissions/create', [MasterController::class, 'permissionCreate'])->middleware($can('add-plan-permissions'))->name('permissions.create');
    Route::post('/permissions/store/{id?}', [MasterController::class, 'storeOrUpdatePermission'])->middleware('admin.save:add-plan-permissions,edit-plan-permissions')->name('permissions.store');
    Route::get('/permissions/edit/{id}', [MasterController::class, 'permissionEdit'])->middleware($can('edit-plan-permissions'))->name('permissions.edit');
    Route::delete('/permissions/delete/{id}', [MasterController::class, 'deletePermission'])->middleware($can('delete-plan-permissions'))->name('permissions.delete');
    Route::delete('subscriptionPermissions/{permissionId}', [MasterController::class, 'deleteSubscriptionPermission'])->middleware($can('delete-plan-permissions'))->name('subscriptionPermissions.delete');
    Route::get('library/show/{id?}', [\App\Http\Controllers\Admin\LibraryManageController::class, 'show'])->middleware($can('manage-libraries'))->name('library.show'); // admin library hub (was LibraryController@showLibrary)
    // Library hub: section-wise edits (admin panel only). Email and password are superadmin-only; the rest have their own permission (App\Support\AdminPermissions).
    Route::prefix('library/{id}/manage')->controller(\App\Http\Controllers\Admin\LibraryManageController::class)->group(function () use ($can) {
      Route::put('basic', 'updateBasic')->middleware($can('edit-libraries'))->name('library.manage.basic');
      Route::post('send-verification', 'sendVerification')->middleware($can('edit-libraries'))->name('library.manage.sendVerification');
      // renewal reminder drawer: text + history, then send by e-mail / record a WhatsApp
      Route::get('reminder', [\App\Http\Controllers\Admin\RenewalReminderController::class, 'show'])->whereNumber('id')->middleware($can('send-library-reminders'))->name('library.manage.reminder');
      Route::post('reminder', [\App\Http\Controllers\Admin\RenewalReminderController::class, 'send'])->whereNumber('id')->middleware([$can('send-library-reminders'), 'throttle:30,1'])->name('library.manage.reminder.send');
      Route::put('email', 'updateEmail')->middleware('role:superadmin')->name('library.manage.email');
      Route::put('password', 'updatePassword')->middleware('role:superadmin')->name('library.manage.password');
      Route::put('status', 'updateStatus')->middleware($can('change-library-status'))->name('library.manage.status');
      Route::delete('/', 'destroy')->middleware($can('delete-libraries'))->name('library.manage.destroy');
      Route::patch('restore', 'restore')->middleware($can('delete-libraries'))->name('library.manage.restore');
    });
    Route::post('library/{id}/generate-app-verification-code', [AdminController::class, 'generateAppVerificationCode'])->middleware($can('edit-libraries'))->name('library.generateAppVerificationCode');
    Route::post('library/{id}/toggle-app-verification', [AdminController::class, 'toggleAppVerification'])->middleware($can('edit-libraries'))->name('library.toggleAppVerification');
    Route::delete('library/learners/delete/{id?}', [LibraryController::class, 'destroyLearners'])->middleware('role:superadmin')->name('library.learners.destroy');
    Route::delete('library/masters/delete/{id?}', [LibraryController::class, 'destroyAllMasters'])->middleware('role:superadmin')->name('library.masters.destroy');

    Route::get('library/{id}/branches', [LibraryAdminController::class, 'branches'])->middleware($can('manage-libraries'))->name('library.branches');
    Route::get('library/{id}/branches/add', [LibraryAdminController::class, 'createBranch'])->middleware($can('add-branches'))->name('library.branch.create');
    Route::post('library/{id}/branches/add', [LibraryAdminController::class, 'storeBranch'])->middleware($can('add-branches'))->name('library.branch.store');
    Route::patch('library/branch/{branchId}/status', [LibraryAdminController::class, 'toggleBranch'])->middleware($can('edit-branches'))->name('library.branch.status');
    Route::delete('library/branch/{branchId}', [LibraryAdminController::class, 'deleteBranch'])->middleware($can('delete-branches'))->name('library.branch.destroy');
    Route::post('library/branch/{branchId}/floors/save', [LibraryAdminController::class, 'saveBranchFloors'])->middleware($can('edit-branches'))->name('library.branch.floors.save');

    Route::get('library/branch/{branchId}/plans', [LibraryAdminController::class, 'branchPlans'])->middleware($can('manage-branch-plans'))->name('library.branch.plans');
    Route::post('library/branch/{branchId}/plans/save', [LibraryAdminController::class, 'saveBranchPlan'])->middleware($can('manage-branch-plans'))->name('library.branch.plans.save');
    Route::delete('library/branch/plans/{planId}/delete', [LibraryAdminController::class, 'deleteBranchPlan'])->middleware($can('manage-branch-plans'))->name('library.branch.plans.delete');

    Route::get('library/branch/{branchId}/plan-types', [LibraryAdminController::class, 'branchPlanTypes'])->middleware($can('manage-branch-plans'))->name('library.branch.plantypes');
    Route::post('library/branch/{branchId}/plan-types/save', [LibraryAdminController::class, 'saveBranchPlanTypes'])->middleware($can('manage-branch-plans'))->name('library.branch.plantypes.save');
    Route::delete('library/branch/plan-types/{planTypeId}/delete', [LibraryAdminController::class, 'deleteBranchPlanType'])->middleware($can('manage-branch-plans'))->name('library.branch.plantypes.delete');

    Route::get('library/branch/{branchId}/prices', [LibraryAdminController::class, 'branchPrices'])->middleware($can('manage-branch-plans'))->name('library.branch.prices');
    Route::post('library/branch/{branchId}/prices/save', [LibraryAdminController::class, 'saveBranchPrice'])->middleware($can('manage-branch-plans'))->name('library.branch.prices.save');
    Route::delete('library/branch/prices/{priceId}/delete', [LibraryAdminController::class, 'deleteBranchPrice'])->middleware($can('manage-branch-plans'))->name('library.branch.prices.delete');

    Route::get('library/branch/{branchId}/seat-hour', [LibraryAdminController::class, 'branchSeatHour'])->middleware($can('edit-branches'))->name('library.branch.seatHour');
    Route::post('library/branch/{branchId}/seat-hour/save', [LibraryAdminController::class, 'saveBranchSeatHour'])->middleware($can('edit-branches'))->name('library.branch.seatHour.save');

    Route::get('library/branch/{branchId}/edit', [LibraryAdminController::class, 'editBranch'])->middleware($can('edit-branches'))->name('library.branch.edit');
    Route::put('library/branch/{branchId}/update', [LibraryAdminController::class, 'updateBranch'])->middleware($can('edit-branches'))->name('library.branch.update');
    // admin notifications (App Management): same URLs and names; library-panel notification routes above stay on NotificationController
    Route::get('notifications', [\App\Http\Controllers\Admin\AppNotificationController::class, 'index'])->middleware($can('manage-notifications'))->name('admin.notifications.index');
    Route::get('create/notification', [\App\Http\Controllers\Admin\AppNotificationController::class, 'create'])->middleware($can('send-notifications'))->name('create.notification');
    Route::get('edit/notification/{id?}', [\App\Http\Controllers\Admin\AppNotificationController::class, 'edit'])->middleware($can('edit-notifications'))->name('notifications.edit');
    Route::post('/notifications/send', [\App\Http\Controllers\Admin\AppNotificationController::class, 'send'])->middleware($can('send-notifications'))->name('notifications.send');
    Route::put('/notifications/update', [\App\Http\Controllers\Admin\AppNotificationController::class, 'update'])->middleware($can('edit-notifications'))->name('notifications.update');
    Route::delete('/notifications/{batchId}', [\App\Http\Controllers\Admin\AppNotificationController::class, 'destroy'])->middleware($can('delete-notifications'))->name('notifications.destroy');
    Route::get('/library/count/view', [DashboardController::class, 'libraryView'])->middleware($can('view-dashboard'))->name('library.count.view');
    Route::get('/features', [MasterController::class, 'featureCreate'])->middleware($can('manage-features'))->name('feature.create');
    Route::post('/features/store/{id?}', [MasterController::class, 'storeFeature'])->middleware('admin.save:add-features,edit-features')->name('feature.storeFeature');
    Route::get('/features/edit/{id}', [MasterController::class, 'featureEdit'])->middleware($can('edit-features'))->name('feature.edit');
    Route::delete('/features/delete/{id}', [MasterController::class, 'destroy'])->middleware($can('delete-features'))->name('feature.destroy');
    Route::get('/add-page', [SiteController::class, 'createpage'])->middleware($can('add-pages'))->name('add-page');
    Route::get('/page', [SiteController::class, 'listPage'])->middleware($can('manage-website-pages'))->name('page');
    Route::post('/page/store/{id?}', [SiteController::class, 'pageStore'])->middleware('admin.save:add-pages,edit-pages')->name('page.store');
    Route::get('/page/edit/{id}', [SiteController::class, 'editPage'])->middleware($can('edit-pages'))->name('page.edit');
    Route::delete('/page/delete/{id}', [SiteController::class, 'pageDestroy'])->middleware($can('delete-pages'))->name('page.destroy');
    Route::get('/add-blog', [SiteController::class, 'createBlog'])->middleware($can('add-blogs'))->name('add-blog');
    Route::post('/blog/store/{id?}', [SiteController::class, 'blogStore'])->middleware('admin.save:add-blogs,edit-blogs')->name('blog.store');
    Route::get('/blogs', [SiteController::class, 'listBlog'])->middleware($can('manage-blogs'))->name('blogs');
    Route::get('/blog/edit/{id}', [SiteController::class, 'editBlog'])->middleware($can('edit-blogs'))->name('blog.edit');
    Route::delete('/blog/delete/{id}', [SiteController::class, 'blogDestroy'])->middleware($can('delete-blogs'))->name('blog.destroy');
    Route::get('/inquery', [SiteController::class, 'inqueryShow'])->middleware($can('manage-inquiries'))->name('inquiry');
    Route::get('/demo', [SiteController::class, 'demoRequest'])->middleware($can('manage-demo-requests'))->name('demo');
  
    Route::get('menu/create', [DataController::class, 'create'])->middleware('role:superadmin')->name('menu.create');
    Route::post('menu/store', [DataController::class, 'store'])->middleware('role:superadmin')->name('menu.store');
    Route::get('menu/edit/{id?}', [DataController::class, 'edit'])->middleware('role:superadmin')->name('menu.edit');
    Route::put('menu/update', [DataController::class, 'update'])->middleware('role:superadmin')->name('menu.update');
    Route::delete('menu/destroy', [DataController::class, 'delete'])->middleware('role:superadmin')->name('menu.destroy');
    Route::get('inquery/get', [AdminController::class, 'contactInqueryGet'])->middleware($can('manage-inquiries'))->name('inquery.list');
    Route::get('demo/request/get', [AdminController::class, 'demoRequestGet'])->middleware($can('manage-demo-requests'))->name('demo.list');
    Route::get('library/upgrade/{id?}', [AdminController::class, 'libraryUpgrade'])->middleware('role:superadmin')->name('library.upgrade');

    Route::get('php', [SiteController::class, 'videoIndex'])->middleware($can('manage-videos'))->name('videos.index');
    Route::post('videos', [SiteController::class, 'videoStore'])->middleware($can('add-videos'))->name('videos.store');
    Route::delete('videos/{id}', [SiteController::class, 'videoDestroy'])->middleware($can('delete-videos'))->name('videos.destroy');

    // User Management Module Routes
    Route::get('/users', [\App\Http\Controllers\UserManagementController::class, 'usersIndex'])->middleware($can('view-users'))->name('admin.users');
    Route::get('/users/create', [\App\Http\Controllers\UserManagementController::class, 'usersCreate'])->middleware($can('add-users'))->name('admin.users.create');
    Route::post('/users/store/{id?}', [\App\Http\Controllers\UserManagementController::class, 'usersStore'])->middleware('admin.save:add-users,edit-users')->name('admin.users.store');
    Route::get('/users/edit/{id}', [\App\Http\Controllers\UserManagementController::class, 'usersEdit'])->middleware($can('edit-users'))->name('admin.users.edit');
    Route::get('/users/delete/{id}', [\App\Http\Controllers\UserManagementController::class, 'usersDestroy'])->middleware($can('delete-users'))->name('admin.users.destroy');
    Route::get('/users/toggle-status/{id}', [\App\Http\Controllers\UserManagementController::class, 'usersToggleStatus'])->middleware($can('edit-users'))->name('admin.users.toggle-status');

    Route::get('/roles', [\App\Http\Controllers\UserManagementController::class, 'rolesIndex'])->middleware($can('view-roles'))->name('admin.roles');
    Route::get('/roles/create', [\App\Http\Controllers\UserManagementController::class, 'rolesCreate'])->middleware($can('add-roles'))->name('admin.roles.create');
    Route::post('/roles/store/{id?}', [\App\Http\Controllers\UserManagementController::class, 'rolesStore'])->middleware('admin.save:add-roles,edit-roles')->name('admin.roles.store');
    Route::get('/roles/edit/{id}', [\App\Http\Controllers\UserManagementController::class, 'rolesEdit'])->middleware($can('edit-roles'))->name('admin.roles.edit');
    Route::get('/roles/delete/{id}', [\App\Http\Controllers\UserManagementController::class, 'rolesDestroy'])->middleware($can('delete-roles'))->name('admin.roles.destroy');

    Route::get('/admin-permissions', [\App\Http\Controllers\UserManagementController::class, 'permissionsIndex'])->middleware($can('view-permissions'))->name('admin-permissions');
    Route::get('/admin-permissions/create', [\App\Http\Controllers\UserManagementController::class, 'permissionsCreate'])->middleware($can('add-admin-permissions'))->name('admin-permissions.create');
    Route::post('/admin-permissions/store/{id?}', [\App\Http\Controllers\UserManagementController::class, 'permissionsStore'])->middleware('admin.save:add-admin-permissions,edit-admin-permissions')->name('admin-permissions.store');
    Route::get('/admin-permissions/edit/{id}', [\App\Http\Controllers\UserManagementController::class, 'permissionsEdit'])->middleware($can('edit-admin-permissions'))->name('admin-permissions.edit');
    Route::get('/admin-permissions/delete/{id}', [\App\Http\Controllers\UserManagementController::class, 'permissionsDestroy'])->middleware($can('delete-admin-permissions'))->name('admin-permissions.destroy');
    Route::post('/admin-permissions/assign', [\App\Http\Controllers\UserManagementController::class, 'permissionsAssign'])->middleware($can('edit-roles'))->name('admin-permissions.assign');
  });
});

Route::middleware(['auth:learner','enforce.guard:learner'])->group(function () {
  Route::get('learner/home', [DashboardController::class, 'learnerDashboard'])->name('learner.home'); //learner dashboard
  Route::get('learner/profile', [LearnerController::class, 'learnerProfile'])->name('learner.profile');
  Route::get('learner/request', [LearnerController::class, 'learnerRequest'])->name('learner.request');
  Route::get('learner/IdCard', [LearnerController::class, 'IdCard'])->name('my-library-id');
  Route::get('learner/support', [LearnerController::class, 'support'])->name('support');
  Route::get('learner/blog', [LearnerController::class, 'blog'])->name('learner.blog');
  
  Route::get('learner/blog/detail/show/{slug}', [LearnerController::class, 'blogDetailShow'])->name('blog.detail.show');
  
  Route::get('learner/feadback', [LearnerController::class, 'feadback'])->name('learner.feadback');
  Route::get('learner/suggestions', [LearnerController::class, 'suggestions'])->name('learner.suggestions');
  Route::get('learner/attendance', [LearnerController::class, 'attendance'])->name('my-attendance');
  Route::get('learner/complaints', [LearnerController::class, 'complaints'])->name('complaints');
  Route::get('learner/transactions', [LearnerController::class, 'transactions'])->name('my-transactions');
  Route::get('learner/books-library', [LearnerController::class, 'booksLibrary'])->name('books-library');
  Route::post('learner/request/store', [LearnerController::class, 'learnerRequestCreate'])->name('requaet.store');
  Route::post('learner/suggestions/store', [LearnerController::class, 'suggestionsStore'])->name('learner.suggestion.store');
  Route::post('learner/complaints/store', [LearnerController::class, 'complaintsStore'])->name('learner.complaint.store');
  Route::post('learner/feadback/store', [LearnerController::class, 'feadbackStore'])->name('learner.feedback.store');
});
Route::get('/{slug}', [SiteController::class, 'libraryDetail'])->name('libraryDetail');
// Route::get('updatetest', [LearnerController::class, 'dataTestStatus'])->name('updatetest');
