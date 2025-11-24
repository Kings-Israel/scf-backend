<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BankController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ExpenseManagementController;
use App\Http\Controllers\FetchBanksDocumentsController;
use App\Http\Controllers\FollowUpNoteController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MailingController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PermissionDataController;
use App\Http\Controllers\PipelineController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleTypeController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SourceAnalysisController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UploadDocumentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ConfigurationsController;
use App\Http\Controllers\IndustriesController;
use App\Http\Controllers\BaseRatesController;
use App\Http\Controllers\EmailTemplatesController;
use App\Http\Controllers\NoaTemplatesController;
use App\Http\Controllers\FaqsController;
use App\Http\Controllers\SystemCofigController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AdminInvoiceController;
use App\Http\Controllers\AdminReportsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\IndustryController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ModuleChangesController;
use App\Http\Controllers\TaskController;
use App\Jobs\SendSms;
use App\Models\Bank;

use App\Models\Company;
use App\Models\Pipeline;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\AccessRightGroup;
use App\Models\EmailConfiguration;
use Spatie\Permission\Models\Permission;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
 */

Route::post('/auth/UI/login', [AuthController::class, 'login'])->name('auth.UI.login');

Route::post('/crm/auth/UI/login', [AuthController::class, 'CrmLogin'])->name('auth.UI.CrmLogin');

Route::post('/admin/auth/UI/login', [AuthController::class, 'AdminLogin'])->name('auth.UI.AdminLogin');

Route::post('/crm/auth/UI/verify', [AuthController::class, 'verifyOtp'])->name('auth.UI.verifyOtp');

Route::post('/admin/auth/UI/verify', [AuthController::class, 'AdminverifyOtp'])->name('auth.UI.adminverifyOtp');

Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.UI.login');

// Route::post('/auth/UI/logout', [AuthController::class, 'login'])->name('auth.UI.login');

Route::post('/forgot/password', [AuthController::class, 'sendResetLink'])->name('auth.UI.sendResetLink');

Route::post('admin/forgot/password', [AuthController::class, 'adminSendResetLink'])->name('admin.auth.UI.sendResetLink');

Route::post('admin/reset/password', [AuthController::class, 'resetPasswordV2'])->name('admin.auth.UI.adminResetPassword');

Route::post('/crm/auth/UI/resend-otp', [AuthController::class, 'resendOtp'])->name('auth.UI.resendOtp');

Route::post('/reset/password', [AuthController::class, 'resetPasswordV2'])->name('auth.UI.resetPasswordV2');

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    $email_configuration = EmailConfiguration::where('user_id', $request->user()->id)->first();
    if (!$email_configuration) {
        EmailConfiguration::create([
            'user_id' => $request->user()->id
        ]);
    }

    return $request->user()->load('emailConfiguration');
});

Route::get('/get/uuid/document/{uuid}', [UploadDocumentController::class, 'getDocument'])->name('get.uuid.document');
Route::post('/post/uuid/document', [UploadDocumentController::class, 'postDocument'])->name('post.uuid.document');

Route::group(['middleware' => ['auth:sanctum']], function () {
    Route::get('/UI/user/me', [AuthController::class, 'getUserDetails'])->name('auth.UI.getUserDetails');
    Route::post('/UI/user/update', [AuthController::class, 'updateUserDetails'])->name('auth.UI.updateUserDetails');
    Route::put('/UI/user/change-password', [AuthController::class, 'changePassword'])->name('auth.UI.changePassword');
    Route::post('/auth/UI/logout', [AuthController::class, 'logout'])->name('auth.UI.logout');
    Route::get('/activities/recents', [ActivityController::class, 'getRecentActivities']);
    Route::get('/pipeline/activities/{id}', [ActivityController::class, 'getPerPipelineRecentActivities']);

    Route::get('/interactions/recents', [ActivityController::class, 'getRecentInteractions']);
    Route::get('/interactions/recents/{id}', [ActivityController::class, 'getRecentPerPipelineInteractions']);

    Route::geT('/pipelines-by-type/{type}', [PipelineController::class, 'pipelineByType']);

    Route::post('/new/UI/expenses', [ExpenseManagementController::class, 'store'])->name('UI.new.expense');
    Route::post('/new/UI/reimbursement', [ExpenseManagementController::class, 'storeReimbursement'])->name('UI.new.reimbursement');
    Route::post('/new/UI/reimbursement', [ExpenseManagementController::class, 'storeReimbursement'])->name('UI.new.reimbursement');
    Route::get('/expense/reimbursements', [ExpenseManagementController::class, 'getReimbursements'])->name('UI.reimbursements.management');
    Route::post('/close/UI/expense', [ExpenseManagementController::class, 'closeExpense'])->name('UI.close.expense.management');
    Route::post('/update/UI/expenses/status', [ExpenseManagementController::class, 'updateExpenseStatus'])->name('UI.update.expense.management');
    Route::post('/close/UI/reimbursement', [ExpenseManagementController::class, 'closeReimbursement'])->name('UI.close.expense.management');
    Route::post('/approve/UI/reimbursement', [ExpenseManagementController::class, 'updateReimbursement'])->name('UI.update.reimbursement');
    Route::post('/approve/UI/reimbursement/reject', [ExpenseManagementController::class, 'updateRejectReimbursement'])->name('UI.update.reimbursement');

    Route::get('admin/bank/dashboard/data', [AdminInvoiceController::class, 'bankDashboardData']);

    Route::get('/dashboard/opportunities', [OpportunityController::class, 'index'])->name('UI.dashboard.opportunities');
    Route::get('/app/bar/search', [SearchController::class, 'search'])->name('UI.app.bar.search');
    Route::get('/closed/deals', [OpportunityController::class, 'closedDeals'])->name('UI.dashboard.closed.deals');
    Route::get('/cold/deals', [OpportunityController::class, 'coldDeals'])->name('UI.dashboard.cold.deals');
    Route::get('/other/sourcing/channels', [SourceAnalysisController::class, 'sourceAnalysisChannel'])->name('UI.sourcing.channels');
    Route::get('/other/sourcing/channels/export', [SourceAnalysisController::class, 'sourceAnalysisChannelExport'])->name('UI.sourcing.channels.export');
    Route::get('/internal/referrals', [OpportunityController::class, 'internalReferrals'])->name('UI.internal.referrals');
    Route::get('/expense/management', [ExpenseManagementController::class, 'index'])->name('UI.expense.management');
    Route::get('/expense/management/export', [ExpenseManagementController::class, 'export'])->name('UI.expense.management.export');
    Route::post('/new/UI/expense', [ExpenseManagementController::class, 'store'])->name('UI.new.expense');
    Route::post('/approve/UI/expense', [ExpenseManagementController::class, 'update'])->name('UI.update.expense');
    Route::post('/reject/UI/expense', [ExpenseManagementController::class, 'updateReject'])->name('UI.update.expense.reject');
    Route::post('/auth/UI/add/user', [AuthController::class, 'addUser'])->name('auth.UI.save');
    Route::post('/auth/UI/edit/user', [AuthController::class, 'editUser2'])->name('auth.UI.edit');
    Route::post('/approve/user/changes', [AuthController::class, 'applyUserChanges'])->name('apply.user.changes');
    Route::post('/reject/user/changes', [AuthController::class, 'rejectUserChanges'])->name('rejectUserChanges.apply.user.changes');

    Route::post('/auth/UI/activate', [AuthController::class, 'activate'])->name('auth.UI.save');
    Route::post('/save/UI/opportunity', [OpportunityController::class, 'store'])->name('save.UI.opportunity');
    Route::post('/opportunities/UI/update/{id}', [OpportunityController::class, 'update'])->name('update.UI.opportunity');
    Route::post('/opportunities/UI/update/cold/{id}', [OpportunityController::class, 'updateCold'])->name('update.cold.UI.opportunity');

    //Reports
    Route::get('/reports/targets/performance', [ReportController::class, 'TargetPerformance'])->name('UI.targets.performance');
    Route::get('/reports/tasks/activities', [ReportController::class, 'TaskActivities'])->name('UI.task.activities');
    Route::get('/reports/customer/feedback', [ReportController::class, 'CustomerFeedback'])->name('UI.customer.feedback');
    Route::get('/reports/anchors', [ReportController::class, 'anchorReports'])->name('UI.reports.anchors');
    Route::get('/reports/vendors', [ReportController::class, 'vendorReports'])->name('UI.reports.vendors');

    // Tasks
    Route::get('/tasks/users', [TaskController::class, 'getUsers'])->name('tasks.users');
    Route::resource('tasks', TaskController::class);
    // Patch route to close task
    Route::patch('/tasks/{task}/close', [TaskController::class, 'close'])->name('tasks.close');

    Route::get('/get/schedule/{id}', [ScheduleController::class, 'show']);

    //Company
    Route::get('/company/detail/{id}', [CompanyController::class, 'show'])->name('UI.company.details');
    Route::post('/company/edit', [CompanyController::class, 'edit2'])->name('UI.company.edit');
    Route::get('/bank/documents/detail', [FetchBanksDocumentsController::class, 'getDocuments'])->name('bank.documents.details');
    Route::get('/details/UI/bank/documents', [FetchBanksDocumentsController::class, 'getBankDocuments'])->name('details.bank.documents');
    Route::get('/details/UI/bank/documents/{id}', [FetchBanksDocumentsController::class, 'getSpecificBankDocuments'])->name('details.bank.documents');

    Route::post('/company/approve-changes', [CompanyController::class, 'approveCompanyChanges'])->name('UI.company.approveCompanyChanges');
    Route::post('/company/reject-changes', [CompanyController::class, 'rejectCompanyChanges'])->name('UI.company.rejectCompanyChanges');

    Route::get('/company/names', function () {
        return response()->json(Company::pluck('name'));
    })->name('companies.name');
    Route::post('/approve/UI/company', [CompanyController::class, 'update'])->name('UI.update.company');

    Route::post('/store/UI/pipeline/data', [PipelineController::class, 'store'])->name('store.UI.pipeline.data');

    Route::post('/store/UI/pipeline/lead/data', [PipelineController::class, 'storeLead'])->name('store.UI.pipeline.lead.data');
    Route::post('/store/UI/pipeline/contact/data', [PipelineController::class, 'storeContact'])->name('store.UI.pipeline.contact.data');
    Route::post('/store/UI/pipeline/opportunity/data', [PipelineController::class, 'storeOpportunity'])->name('store.UI.pipeline.opportunity.data');
    Route::get('/get/UI/pipeline/feedback/data', [PipelineController::class, 'getFeedback'])->name('store.UI.pipeline.feedback.data');

    Route::post('/update/UI/pipeline/data/{id}', [PipelineController::class, 'updatePipeline'])->name('update.UI.pipeline.data.id');
    Route::post('/store/UI/pipeline/lead/data/{id}', [PipelineController::class, 'update'])->name('store.UI.pipeline.lead.data');
    Route::post('/update/UI/pipeline/lead/data/{id}', [PipelineController::class, 'updateLead'])->name('store.UI.pipeline.updateLead.data');
    Route::post('/update/UI/pipeline/opportunity/data/{id}', [PipelineController::class, 'updateOpportunity'])->name('store.UI.pipeline.updateOpportunity.data');
    Route::post('/store/UI/pipeline/opportunity/data/{id}', [PipelineController::class, 'update'])->name('store.UI.pipeline.opportunity.data');
    Route::get('/get/UI/pipeline/data', [PipelineController::class, 'index'])->name('get.UI.pipeline.data');
    Route::post('/post/UI/new/contact', [PipelineController::class, 'addNewContact'])->name('get.UI.pipeline.addNewContact');
    Route::get('/get/UI/pipeline/{id}', [PipelineController::class, 'getIDPipeline'])->name('get.UI.pipeline.getIDPipeline');
    Route::get('/get/UI/pipeline/widget/data', [PipelineController::class, 'getWidgetData'])->name('get.UI.pipeline.getWidgetData');
    Route::get('/get/UI/reports/widget/data', [PipelineController::class, 'getWidgetReportData'])->name('get.UI.pipeline.getWidgetData');
    Route::get('/get/UI/reports/widget/convertion/data', [PipelineController::class, 'getWidgetConvertionReportData'])->name('get.UI.pipeline.getWidgetConvertionReportData');

    Route::get('/get/top-performing-users', [PipelineController::class, 'getTopPerformingUsers']);
    Route::get('/get/performance-by-stage/{stage}', [PipelineController::class, 'getPipelinePerformance']);
    Route::get('/get/performance-by-stage/{stage}/export', [PipelineController::class, 'exportPipelinePerformance']);
    Route::get('/get/UI/reports/widget/products/data', [PipelineController::class, 'getWidgetProductReportData'])->name('get.UI.pipeline.getWidgetProductReportData');
    Route::get('/get/UI/report/widget/convertion/data', [PipelineController::class, 'getAverageTimeForEachStage'])->name('get.UI.pipeline.getAverageTimeForEachStage');

    Route::get('/get/UI/reports/pipeline/count', [PipelineController::class, 'getPipelineCount'])->name('get.UI.pipeline.getPipelineCount');
    Route::get('/get/UI/reports/conversion/analysis', [PipelineController::class, 'getCountPipelineWithinAPeriod'])->name('get.UI.pipeline.getCountPipelineWithinAPeriod');
    Route::get('/get/UI/pipelines/contacts', [PipelineController::class, 'contactDetails'])->name('get.UI.pipeline.contactDetails');
    Route::get('/get/UI/association/contacts', [PipelineController::class, 'getAssociationContacts'])->name('get.UI.pipeline.contactDetails');
    Route::get('/get/UI/associated/contacts', [PipelineController::class, 'getAssociatedContacts'])->name('get.UI.pipeline.getAssociatedContacts');
    Route::post('/post/UI/association/contacts', [PipelineController::class, 'postAssociationContacts'])->name('get.UI.pipeline.contactDetails');

    Route::get('/get/UI/pipelines/all', [PipelineController::class, 'allDetails'])->name('get.UI.pipeline.allDetails');

    Route::post('lead/documents/upload', [PipelineController::class, 'leadDocumentUpload'])->name('lead.documents.upload');

    Route::get('/get/UI/products/reports', [PipelineController::class, 'productReport'])->name('get.UI.pipeline.productReports');
    Route::get('/get/UI/activities/reports', [PipelineController::class, 'activityReport'])->name('get.UI.pipeline.activityReports');
    Route::get('/get/UI/activities/reports/admin/export', [PipelineController::class, 'exportActivityReport'])->name('get.UI.pipeline.activityReports.export');
    Route::get('/get/UI/activities/report/data', [PipelineController::class, 'CrmActivityReport'])->name('get.UI.pipeline.CrmActivityReport');

    Route::get('/get/UI/report/products/counts', [PipelineController::class, 'getProductCounts'])->name('get.UI.pipeline.getProductCounts');
    Route::get('/get/UI/report/pipeine/stages/counts', [PipelineController::class, 'getStageCounts'])->name('get.UI.pipeline.getStageCounts');

    Route::get('/get/UI/closed/deals/reports', [PipelineController::class, 'getClosedDealsReports'])->name('get.UI.pipeline.getClosedDealsReports');
    Route::get('/get/UI/pipelines/leads', [PipelineController::class, 'leadDetails'])->name('get.UI.pipeline.leadDetails');
    Route::get('/get/UI/pipelines/cold-leads', [PipelineController::class, 'ColdleadDetails'])->name('get.UI.pipeline.coldLeads');
    Route::get('/get/UI/pipelines/convertion-times', [PipelineController::class, 'ConvertionTime'])->name('get.UI.pipeline.ConvertionTime');

    Route::get('/get/UI/pipelines/reports/convertion/analysis', [PipelineController::class, 'getCumulativeStageTimes'])->name('get.UI.pipeline.getCumulativeStageTimes');
    Route::get('/get/UI/pipelines/wedget/convertion/analysis/data', [PipelineController::class, 'getTotalAverageConversionTime'])->name('get.UI.pipeline.getTotalAverageConversionTime');
    Route::get('/get/UI/pipeline/stages/{id}', [PipelineController::class, 'getPipelineStages'])->name('get.UI.pipeline.getPipelineStages');

    Route::get('/get/UI/pipelines/rejects', [PipelineController::class, 'rejectDetails'])->name('get.UI.pipeline.rejectDetails');
    Route::get('/get/UI/pipelines/opportunity', [PipelineController::class, 'opportunityDetails'])->name('get.UI.pipeline.leadDetails');
    Route::get('/get/UI/recent/pipeline/count', [PipelineController::class, 'countPipelineCreatedEachMonth'])->name('count.pipeline.createdd.each.month');
    Route::get('/get/UI/active/dashboard/pipeline', [PipelineController::class, 'activePipeline'])->name('count.active.pipeline');
    Route::get('/get/UI/count/each/stage', [PipelineController::class, 'countEachStageYearly'])->name('count.each.stage.yearly');
    Route::get('/get/UI/recent/prospects/dashboard', [PipelineController::class, 'recentDashboardProspect'])->name('get.UI.pipeline.recent.prospect.dashboard');
    Route::get('/get/UI/pipelines/closed', [PipelineController::class, 'closedDetails'])->name('get.UI.pipeline.leadDetails');
    Route::get('/get/UI/dashboard/lead/opportunity', [PipelineController::class, 'getLeadsOpportunityCount'])->name('get.UI.pipeline.lead.opportunity');
    Route::get('/get/UI/pipeline/cold', [PipelineController::class, 'coldDetails'])->name('get.UI.pipeline.coldDetails');
    Route::get('/get/UI/top/product', [PipelineController::class, 'getTopProduct'])->name('get.top.products');
    Route::get('/get/UI/leads/reports', [PipelineController::class, 'getLeadsReport'])->name('get.leads.reports.ui');
    Route::post('/check/email', [PipelineController::class, 'checkEmail'])->name('get.UI.check.email.exists');
    Route::get('/get/lead/names', function () {
        return response()->json(Pipeline::select('id', 'name', 'stage')->orderBy('name', 'DESC')->get());
    })->name('get.lead.names');

    Route::get('/get/specific/pipeline/{id}', [PipelineController::class, 'getSpecificPipeline'])->name('get.lead.names');

    Route::get('/get/pipelines/{stage}/owners', [PipelineController::class, 'getPipelineOwners'])
        ->name('get.UI.pipeline.getPipelineOwners');

    Route::get('/get/UI/specific/pipeline/{id}', [PipelineController::class, 'show'])->name('pipeline.show');
    Route::post('pipelines/reassign', [PipelineController::class, 'reassign'])->name('pipeline.reassign');
    Route::get('/pipeline/{id}/send-to-bank', [PipelineController::class, 'sendToBank']);

    Route::get('/get/users/{stage}', [PipelineController::class, 'activeUsers']);

    Route::get('get/UI/pipeline/can-manage-documents/{pipeline_id}', [PipelineController::class, 'canManageDocuments'])
        ->name('pipeline.canManageDocuments');
    Route::post('/pipeline/document/{document_id}/status/update', [PipelineController::class, 'updateDocumentStatus']);

    Route::post('/mark/UI/pipeline/hot/{id}', function ($id) {
        return Pipeline::whereId($id)->update(['status' => 'hot']);
    });
    Route::get('/get/UI/source/analysis', [SourceAnalysisController::class, 'sourceAnalysis'])->name('get.UI.pipeline.sourceAnalysis');
    Route::get('/get/UI/dashboard/source/analysis', [SourceAnalysisController::class, 'sourceAnalysisDashboardChannel'])->name('get.UI.pipeline.sourceAnalysis');
    Route::get('/test/email/service', [MailingController::class, 'test'])->name('sending.mail.org');
    Route::post('/generate/documents/link', [MailingController::class, 'generateLink'])->name('generate.document.link.org');

    Route::get('/compliance/uuid/documents/{id}', [UploadDocumentController::class, 'getCompliance'])->name('get.uuid.compliance.document');
    Route::post('/post/crm/documents/upload', [UploadDocumentController::class, 'crmPostDocument'])->name('post.crm.document.upload');
    Route::get('/invoice/UI/request', [InvoiceController::class, 'index'])->name('UI.dashboard.invoices.request');
    Route::get('/all/UI/program', [ProgramController::class, 'index'])->name('UI.dashboard.programs');
    Route::get('/all/UI/program/approved', [ProgramController::class, 'approvedPrograms'])->name('UI.dashboard.programs.approved');
    Route::get('/all/UI/program/{id}/details', [ProgramController::class, 'show'])->name('UI.dashboard.programs.details');
    Route::get('/all/UI/transactions', [TransactionController::class, 'index'])->name('UI.dashboard.transactions');
    Route::get('/get/vendors/program/{id}', [ProgramController::class, 'vendorsData'])->name('UI.dashboard.programs.vendorData');

    Route::get('/invoice/{invoice}/details', [InvoiceController::class, 'show']);
    Route::get('/invoice/{invoice}/pdf/download', [InvoiceController::class, 'download']);
    Route::get('/payment-instruction/{invoice}/pdf/download', [InvoiceController::class, 'downloadPaymentInstruction']);

    // Admin Invoices List
    Route::get('/admin/invoices', [AdminInvoiceController::class, 'index'])->name('admin.invoices');
    Route::get('/admin/invoices/export', [AdminInvoiceController::class, 'allInvoicesExport'])->name('admin.invoices.export');
    Route::get('/admin/requested/invoices', [AdminInvoiceController::class, 'requestedInvoices'])->name('admin.requestedInvoices');
    Route::get('/admin/requested-invoices/export', [AdminInvoiceController::class, 'requestedInvoicesExport'])->name('admin.requestedInvoices.export');
    Route::get('/admin/expired/invoices', [AdminInvoiceController::class, 'expiredInvoices'])->name('admin.expiredInvoices');
    Route::get('/admin/expired-invoices/export', [AdminInvoiceController::class, 'expiredInvoicesExport'])->name('admin.expiredInvoices.export');
    Route::get('/admin/dfrequests/invoices', [AdminInvoiceController::class, 'DFInvoices'])->name('admin.dfInvoices');
    Route::get('/admin/vfrequests/invoices', [AdminInvoiceController::class, 'VFInvoices'])->name('admin.vfInvoices');
    Route::get('/admin/requests/export', [AdminInvoiceController::class, 'paymentRequestsExport']);

    // Admin Reports
    Route::get('/admin/reports', [AdminReportsController::class, 'index'])->name('admin.reports');
    Route::get('/admin/reports/invoices', [AdminInvoiceController::class, 'invoiceReports'])->name('admin.reports.invoices');
    Route::get('/admin/reports/requests-tracker', [AdminInvoiceController::class, 'requestsTracker'])->name('admin.reports.requests-tracker');
    Route::get('/admin/reports/revenue', [AdminInvoiceController::class, 'revenue'])->name('admin.reports.revenue');
    Route::get('/admin/reports/anchors', [AdminInvoiceController::class, 'anchorReports'])->name('admin.reports.anchors');
    Route::get('/admin/dashboard/statistics', [AdminInvoiceController::class, 'statistics'])->name('admin.dashboard.statistics');
    Route::get('/admin/reports/earnings/{period}/{product_type}/{bank_id}', [AdminInvoiceController::class, 'earningReports'])->name('admin.earning.reports');

    // Programs
    Route::get('/programs/buyers-dealers/{role}', [AdminReportsController::class, 'buyersDealers'])->name('programs.buyers.dealers');
    Route::get('/programs/exhausted', [ProgramController::class, 'exhaustedPrograms'])->name('programs.exhausted');
    Route::get('/programs/changes', [ProgramController::class, 'checkForProgramChanges'])->name('programs.changes');
    Route::get('/programs/expired', [ProgramController::class, 'expiredPrograms'])->name('programs.expired');
    Route::post('/programs/activate', [ProgramController::class, 'activatePrograms'])->name('programs.activate');
    Route::post('/programs/admin/activate', [ProgramController::class, 'activateAdminPrograms'])->name('programs.admin.activate');
    Route::post('/programs/update', [ProgramController::class, 'update2'])->name('programs.update');
    Route::post('/program/approve-changes', [ProgramController::class, 'approveChanges']);
    Route::post('/program/reject-changes', [ProgramController::class, 'rejectChanges']);
    Route::post('/programs/deactivate/{id}', [ProgramController::class, 'Programdeactivate'])->name('programs.deactivate');
    Route::post('/programs/activate/{id}', [ProgramController::class, 'Programactivate'])->name('programs.activate');
    Route::post('/programs/approve', [ProgramController::class, 'Programapprove'])->name('programs.approve');
    Route::post('/programs/reject', [ProgramController::class, 'Programreject'])->name('programs.reject');

    Route::post('/program/update-account-status', [ProgramController::class, 'updateAccountStatus']);
    Route::post('/program/apply-changes', [ProgramController::class, 'applyProgramChanges']);

    //Schedules
    Route::get('/get/UI/invited/guest', [ScheduleController::class, 'getGuestList'])->name('UI.gets.invited');
    Route::get('/get/UI/meeting/daily/hours', [ScheduleController::class, 'getWeeklyCollectionMeeting'])->name('UI.gets.getWeeklyCollectionMeeting');
    Route::post('/post/UI/event', [ScheduleController::class, 'store'])->name('UI.gets.invited');
    Route::get('/all/UI/data/followups', [ScheduleController::class, 'index'])->name('UI.gets.followups.data.invited');
    Route::get('/recent/activity/dashboard', [ScheduleController::class, 'getRecentActivityDashboard'])->name('recent.activity.dashboard');
    Route::get('/schedule/six/monthly', [ScheduleController::class, 'getSixMonthSchedule'])->name('recent.six.month.dashboard');
    Route::get('/schedule/count/all', [ScheduleController::class, 'getScheduleCount'])->name('get.schedule.count');
    Route::get('/get/dashboard/schedule/count', [ScheduleController::class, 'getScheduleCounts'])->name('get.getScheduleCounts');
    Route::put('/apps/calendar/{id}', [ScheduleController::class, 'update']);
    Route::delete('/apps/calendar/{id}', [ScheduleController::class, 'destroy']);
    Route::get('/get/latest/schedule', function () {
        return response()->json(Schedule::orderBy('id', 'desc')->first());
    })->name('get.latest.schedule');

    //Users
    Route::get('/users/UI/list', [UserController::class, 'index'])->name('users.UI.list');
    Route::get('/users/UI/admin/list', [UserController::class, 'adminUsers'])->name('users.UI.list');
    Route::get('/users/UI/details/{id}', [UserController::class, 'show'])->name('users.UI.show');
    Route::get('/users/UI/roles', [UserController::class, 'AllRoles'])->name('users.UI.user.roles');
    Route::get('/users/UI/list/all', [UserController::class, 'allindex'])->name('users.UI.list.all');

    Route::post('/add/UI/user', [UserController::class, 'store'])->name('add.UI.user');
    Route::post('/user/deactivate/{id}', [UserController::class, 'deactivate'])->name('deactivate.UI.user');
    Route::post('/user/activate/{id}', [UserController::class, 'activate'])->name('activate.UI.user');

    Route::post('/post/user/approve', [UserController::class, 'approveUser'])->name('activate.UI.user.approve');
    Route::post('/post/user/reject', [UserController::class, 'rejectUser'])->name('activate.UI.user.reject');

    //Companies
    Route::get('/all/UI/companies', [CompanyController::class, 'index'])->name('UI.dashboard.companies');
    Route::get('/all/UI/companies/{id}/details', [CompanyController::class, 'show'])->name('UI.dashboard.companies.details');
    Route::post('/UI/companies/activate', [CompanyController::class, 'activate'])->name('UI.dashboard.companies.activate');
    Route::get('/UI/companies/changes', [CompanyController::class, 'changesCount'])->name('UI.dashboard.companies.changes');
    // Route::get('/get/UI/companies', [CompanyController::class, 'index'])->name('get.UI.companies');
    Route::get('/all/UI/companies/export', [CompanyController::class, 'export']);

    //Bank
    Route::get('/UI/get/banks', [BankController::class, 'index'])->name('UI.get.banks');
    Route::get('/UI/get/bank/{id}', [BankController::class, 'show'])->name('UI.get.banks.show');
    Route::get('/UI/get/banks/list', [BankController::class, 'BankList'])->name('UI.get.BankList');
    Route::post('/UI/bank/approve', [BankController::class, 'BankApproval'])->name('BankApproval');
    Route::post('/UI/bank/disable/request', [BankController::class, 'BankDisableRequest'])->name('BankDisableRequest');
    Route::post('/UI/bank/disable', [BankController::class, 'BankDisable'])->name('BankDisable');

    Route::post('/UI/bank/enable/request', [BankController::class, 'BankEnableRequest'])->name('BankEnableRequest');
    Route::post('/UI/bank/enable', [BankController::class, 'BankEnable'])->name('BankEnable');

    Route::get('/UI/get/bank/documents/{id}/{pipeline_id}', [BankController::class, 'bankDocuments'])->name('UI.get.bank.documents');
    Route::post('/UI/new/bank', [BankController::class, 'store'])->name('UI.new.bank');
    Route::post('/UI/banks/activate', [BankController::class, 'activateBank'])->name('UI.activate.bank');
    Route::post('/UI/banks/deactivate', [BankController::class, 'BankDeactivate'])->name('UI.BankDeactivate');

    Route::post('/UI/bank/email/check', [BankController::class, 'checkEmail'])->name('UI.bank.email.check');
    Route::get('/associated/users/bank', [BankController::class, 'associatedBankUser'])->name('bank.user.associatedUSer');
    Route::get('/get/bank/{id}', [BankController::class, 'getBankByID'])->name('get.bank.by.id');
    Route::get('/get/bank/users/{id}', [BankController::class, 'getBankUsers'])->name('get.bank.users');
    Route::post('/add/user/bank', [BankController::class, 'addUserToABank'])->name('add.user.bank');

    Route::post('/add/user/activate', [BankController::class, 'activateUserToABank'])->name('activate.user.bank');
    Route::post('/add/user/deactivate/{id}', [BankController::class, 'deactivateUserToABank'])->name('deactivate.user.bank');

    Route::get('/get/users/for/mapping/{id}', [BankController::class, 'getUserToMap'])->name('get.users.to.map');
    Route::post('/post/mapped/bank/user', [BankController::class, 'postMapBankUser'])->name('post.map.bank.user');
    Route::get('/get/user/data/for/mapping', function (Request $request) {
        if ($request->input('name')) {
            $user = User::where('name', $request->input('name'))->first();
            return response()->json($user);
        } else if ($request->input('id')) {
            $user = User::where('id', $request->input('id'))->first();
            return response()->json($user);
        }
    })->name('user.data.get.for.mapping');
    Route::post('/bank/role/assign', [BankController::class, 'assignRoleToUser'])->name('role.bank.assign');
    Route::get('/bank/documents/{bank_id}/{pipeline_id}', [FetchBanksDocumentsController::class, 'pipelineBankDocuments']);

    // Admin MasterList
    Route::get('/bank/masterlist', [BankController::class, 'bankMasterList'])->name('get.bankMasterList');
    Route::post('/post/bank/masterlist', [BankController::class, 'postBankMasterList'])->name('post.bankMasterList');
    Route::post('/delete/bank/masterlist/{id}', [BankController::class, 'deleteMBank'])->name('delete.bankMasterList');
    Route::post('/activate/bank/masterlist', [BankController::class, 'activateMBank'])->name('activate.bankMasterList');
    Route::post('/edit/bank/masterlist', [BankController::class, 'editMBank'])->name('edit.bankMasterList');

    Route::post('/post/bank/masterlist/approve', [BankController::class, 'postApproveBankMasterList'])->name('post.approve.bankMasterList');
    Route::post('/post/bank/masterlist/reject', [BankController::class, 'postRejectBankMasterList'])->name('post.approve.bankMasterList');

    Route::post('/post/bank/masterlist/enable', [BankController::class, 'postEnableBankMasterList'])->name('post.enable.bankMasterList');
    Route::post('/post/bank/masterlist/disable', [BankController::class, 'postDisableBankMasterList'])->name('post.disable.bankMasterList');
    Route::post('/post/bank/masterlist/activate', [BankController::class, 'postActivateBankMasterList'])->name('post.enable.activate.bankMasterList');
    Route::post('/post/bank/masterlist/deactivate', [BankController::class, 'postDeactivateBankMasterList'])->name('post.disable.deactivate.bankMasterList');

    //Roles
    Route::get('/UI/roles/permissions', [RoleTypeController::class, 'index'])->name('UI.roles.permissions');
    Route::get('/admin/UI/roles/permissions', [RoleTypeController::class, 'aIndex'])->name('UI.admin.roles.permissions');
    Route::get('/UI/roles/permissions/{id}', [RoleTypeController::class, 'getRoleData'])->name('UI.roles.permissions');
    Route::post('/UI/roles/permissions/data', [RoleTypeController::class, 'store'])->name('UI.roles.permissions.data');
    Route::post('/UI/roles/{id}/permissions/update', [RoleTypeController::class, 'update'])->name('UI.roles.permissions.update');
    Route::post('/UI/roles/{id}/rolename/update', [RoleTypeController::class, 'updateRoleName'])->name('UI.roles.permissions.update.role.name');
    Route::get('/UI/all/roles/data', [PermissionDataController::class, 'index'])->name('UI.all.permission.data');
    Route::get('/get/UI/user/roles', [RoleTypeController::class, 'userRoles'])->name('users.r-les');
    Route::get('/admin/get/UI/user/roles', [RoleTypeController::class, 'auserRoles'])->name('/admin/users.roles');
    Route::get('/get/UI/user/roles/{id}', [RoleTypeController::class, 'getUserRoles'])->name('get.users.roles');
    Route::get('/get/UI/user/{id}/pipelines', [PipelineController::class, 'userPipelines'])->name('get.user.pipelines');
    Route::post('/UI/delete/role', [RoleTypeController::class, 'deleteRole'])->name('delete.users.roles');
    Route::post('/post/role/approve', [PermissionDataController::class, 'approveRole'])->name('UI.all.permission.data.approve');
    Route::post('/post/role/reject', [PermissionDataController::class, 'rejectRole'])->name('UI.all.permission.data.reject');

    ///Interaction
    Route::post('/post/store/interaction', [InteractionController::class, 'store'])->name('interaction.store.contacts');
    Route::get('/get/stored/interaction', [InteractionController::class, 'index'])->name('interaction.index.contacts');

    //Follow Ups
    Route::post('/post/followup/meeting', [FollowUpNoteController::class, 'store'])->name('followup.store.notes');
    Route::get('/get/UI/followup/meeting', [FollowUpNoteController::class, 'index'])->name('followup.index.notes');
    Route::get('/import-cities', [CityController::class, 'importCities'])->name('import.cities');
    Route::get('/get/countries', [CityController::class, 'getCountries'])->name('get.country');
    Route::get('/get/counties/{country}', [CityController::class, 'getCounties'])->name('get.getCounties');
    Route::get('/get/country/city', [CityController::class, 'getCountryCities'])->name('get.getCounties.getCountryCities');

    Route::get('/get/UI/followup/meetings', [FollowUpNoteController::class, 'indexs'])->name('followup.indexs.notes');
    Route::get('/get/UI/followup/meeting/{id}', [FollowUpNoteController::class, 'getspecifimeeting'])->name('followup.indexs.getspecifimeeting');

    //Banks
    Route::get('/get/banks/names', function () {
        return response()->json(Bank::where('approval_status', 'approved')->pluck('name'));
    })->name('get.banks.name');

    Route::get('/get/UI/all/programs', [ProgramController::class, 'index'])->name('UI.programs.get');
    Route::get('/get/UI/all/programs/pending', [ProgramController::class, 'getPending'])->name('UI.programs.get-pending');
    Route::get('/get/UI/all/programs/exhausted', [ProgramController::class, 'getExhausted'])->name('UI.programs.get-exhaused');
    Route::get('/get/UI/all/programs/expired', [ProgramController::class, 'getExpired'])->name('UI.programs.get-expired');
    Route::get('/get/UI/all/programs/export', [ProgramController::class, 'export']);


    //Configurations
    Route::get('/UI/configurations/currencies', [ConfigurationsController::class, 'getCurrencies'])->name('UI.configs.currencies');
    Route::get('/UI/configurations/currency/rates', [ConfigurationsController::class, 'getConvertionRatesCurrencies'])->name('UI.configs.getConvertionRatesCurrencies');

    Route::get('/UI/configurations/currencies/{id}/approve', [ConfigurationsController::class, 'approveCurrency'])->name('UI.configs.currency.approve');

    Route::post('/UI/configurations/currency', [ConfigurationsController::class, 'storeCurrencies'])->name('UI.configs.addcurrencies');
    Route::post('/UI/configurations/edit/currency', [ConfigurationsController::class, 'editCurrencies'])->name('UI.configs.editcurrencies');
    Route::get('/UI/configurations/taxes', [ConfigurationsController::class, 'getTaxes'])->name('UI.configs.taxes');
    Route::post('/UI/configurations/activate/tax', [ConfigurationsController::class, 'activateTaxes'])->name('UI.configs.activate-addtax');
    // Route::post('/UI/configurations/tax', [ConfigurationsController::class, 'storeTaxes'])->name('UI.configs.addtax');

    // Creating tax
    Route::post('/UI/configurations/tax', [ConfigurationsController::class, 'storeTaxes'])->name('UI.configs.addtax');
    // Approving a tax
    Route::post('/UI/configurations/tax/approve', [ConfigurationsController::class, 'approveTaxes'])->name('UI.configs.addtax-approve');
    // Disabling a tax
    Route::post('/UI/configurations/tax/disable', [ConfigurationsController::class, 'disableTaxes'])->name('UI.configs.addtax-disable');
    // Initiating activation and deactivation
    Route::post('/UI/configurations/tax/initiate-activate', [ConfigurationsController::class, 'initiateActivate'])->name('UI.configs.initiate-activate');
    Route::post('/UI/configurations/tax/initiate-deactivate', [ConfigurationsController::class, 'initiateDeactivate'])->name('UI.configs.initiate-deactivate');
    // Approving pending action
    Route::post('/UI/configurations/tax/approve-action', [ConfigurationsController::class, 'approvePendingAction'])->name('UI.configs.approve-action');
    // Rejecting pending action (optional)
    Route::post('/UI/configurations/tax/reject-action', [ConfigurationsController::class, 'rejectPendingAction'])->name('UI.configs.reject-action');


    Route::get('/UI/configurations/industries', [IndustriesController::class, 'getIndustries'])->name('UI.configs.industries');
    Route::post('/UI/configurations/industry', [IndustriesController::class, 'storeIndustries'])->name('UI.configs.addindustry');
    Route::get('/UI/configurations/locations', [IndustriesController::class, 'getLocations'])->name('UI.configs.locations');
    Route::post('/UI/configurations/location', [IndustriesController::class, 'storeLocations'])->name('UI.configs.addlocation');
    Route::get('/UI/configurations/base-rates', [BaseRatesController::class, 'getRates'])->name('UI.configs.base-rates');
    Route::post('/UI/configurations/base-rate', [BaseRatesController::class, 'storeRates'])->name('UI.configs.base-rate');
    // Approving a Rate
    Route::post('/UI/configurations/base-rate/approve', [BaseRatesController::class, 'approveRates'])->name('UI.configs.addrate-approve');
    // Disabling a Rate
    Route::post('/UI/configurations/base-rate/disable', [BaseRatesController::class, 'disableRates'])->name('UI.configs.addrate-disable');
    Route::post('/UI/configurations/base-rate/initiate-activate', [BaseRatesController::class, 'initiateActivate'])->name('UI.configs.base-rates.initiate-activate');
    Route::post('/UI/configurations/base-rate/initiate-deactivate', [BaseRatesController::class, 'initiateDeactivate'])->name('UI.configs.base-rates.initiate-deactivate');

    Route::post('UI/configurations/activate/base-rates-configurations', [BaseRatesController::class, 'activateBaseRatesConfigs'])->name('UI.configs.activate-base-rates-configurations');
    Route::post('UI/configurations/edit/base-rates-configurations', [BaseRatesController::class, 'editBaseRatesConfigs'])->name('UI.configs.edit-base-rates-configurations');
    Route::post('UI/configurations/delete/base-rates-configurations/{id}', [BaseRatesController::class, 'deleteBaseRatesConfigs'])->name('UI.configs.delete-base-rates-configurations');
    //Email Template
    Route::get('/UI/configurations/email-templates', [EmailTemplatesController::class, 'getTemplates'])->name('UI.configs.email-templates');
    Route::get('/UI/configurations/email-templates/export', [EmailTemplatesController::class, 'exportTemplates'])->name('UI.configs.email-templates.export');

    // Route to approve an email template
    Route::post('/UI/configurations/email-templates/approve', [EmailTemplatesController::class, 'approveEmailTemplate'])->name('UI.configs.email-templates.approve');
    Route::post('/UI/configurations/email-templates/reject', [EmailTemplatesController::class, 'rejectEmailTemplate'])->name('UI.configs.email-templates.reject');
    Route::post('/UI/configurations/email-templates/enable', [EmailTemplatesController::class, 'initiateActivate'])->name('UI.configs.email-templates.initiateEnable');
    Route::post('/UI/configurations/email-templates/disable', [EmailTemplatesController::class, 'initiateDeactivate'])->name('UI.configs.email-templates.initiateDisable');

    Route::post('/UI/configurations/email-template', [EmailTemplatesController::class, 'storeTemplates'])->name('UI.configs.email-template');
    Route::post('/UI/configurations/activate/email-template', [EmailTemplatesController::class, 'activateTemplates'])->name('UI.configs.activate-email-template');
    Route::post('/UI/configurations/edit/email-template', [EmailTemplatesController::class, 'editTemplates'])->name('UI.configs.edit-email-template');
    Route::post('/UI/configurations/delete/email-template/{id}', [EmailTemplatesController::class, 'deleteTemplates'])->name('UI.configs.delete-email-template');
    // Faqs
    Route::get('get/UI/configurations/faqs', [FaqsController::class, 'getFaqs'])->name('UI.configs.faqs');
    Route::post('/UI/configurations/faq', [FaqsController::class, 'storeFaqs'])->name('UI.configs.faq');
    //NOA Template
    Route::get('get/UI/configurations/noa-templates', [NoaTemplatesController::class, 'getTemplates'])->name('UI.configs.noa-templates');
    Route::post('/UI/configurations/noa-template', [NoaTemplatesController::class, 'storeTemplates'])->name('UI.configs.add-noa-template');

    Route::post('/UI/configurations/noa-template/approve', [NoaTemplatesController::class, 'approveTemplates'])->name('UI.configs.add-noa-template-approveTemplates');
    Route::post('/UI/configurations/noa-template/reject', [NoaTemplatesController::class, 'rejectTemplates'])->name('UI.configs.add-noa-template-disableTemplates');
    Route::post('/UI/configurations/noa-template/enable/initiate', [NoaTemplatesController::class, 'initiateActivate'])->name('UI.configs.add-noa-template-initiateActivate');
    Route::post('/UI/configurations/noa-template/disable/initiate', [NoaTemplatesController::class, 'initiateDeactivate'])->name('UI.configs.add-noa-template-initiateDeactivate');

    Route::post('/UI/configurations/activate/noa-template', [NoaTemplatesController::class, 'activateTemplates'])->name('UI.configs.activate-noa-template');
    Route::post('/UI/configurations/edit/noa-template', [NoaTemplatesController::class, 'editTemplates'])->name('UI.configs.edit-noa-template');
    Route::post('/UI/configurations/delete/noa-template/{id}', [NoaTemplatesController::class, 'deleteTemplates'])->name('UI.configs.delete-noa-template');

    Route::get('/bank/all-access', [RoleTypeController::class, 'createBankAllAccessRole']);

    // System Configurations
    Route::get('get/UI/configurations/system-configurations', [SystemCofigController::class, 'getSystemConfigurations'])->name('UI.configs.system-configurations');
    Route::post('/UI/configurations/system-configuration', [SystemCofigController::class, 'storeSystemConfigurations'])->name('UI.configs.system-configuration');
    Route::post('/UI/configurations/user-manuals', [ConfigurationsController::class, 'adminUserManuals'])->name('UI.configs.user-manuals');
    Route::get('/UI/configurations/user-manuals', [ConfigurationsController::class, 'getAdminUserManuals'])->name('UI.configs.get-user-manuals');
    Route::get('/UI/configurations/terms-and-conditions', [ConfigurationsController::class, 'getTermsAndConditions'])->name('UI.configs.get-terms-and-conditions');
    Route::post('/UI/configurations/add/terms-and-conditions', [ConfigurationsController::class, 'postTermsAndConditions'])->name('UI.configs.post-terms-and-conditions');
    Route::post('/UI/configurations/edit/terms-and-conditions', [ConfigurationsController::class, 'editTermsAndConditions'])->name('UI.configs.edit-terms-and-conditions');
    Route::post('/UI/configurations/delete/terms-and-conditions/{id}', [ConfigurationsController::class, 'deleteTermsAndConditions'])->name('UI.configs.delete-terms-and-conditions');
    Route::post('/UI/configurations/activate/terms-and-conditions', [ConfigurationsController::class, 'activateTermsAndConditions'])->name('UI.configs.activate-terms-and-conditions');
    Route::get('/UI/configurations/terms/admin', [ConfigurationsController::class, 'getActiveAdminTerms']);
    Route::get('/UI/configurations/terms/crm', [ConfigurationsController::class, 'getActiveCrmTerms']);
    Route::get('user/terms/status', [ConfigurationsController::class, 'getTermsStatus']);
    Route::post('user/terms/accept', [ConfigurationsController::class, 'acceptTerms']);
    // Approve a user manual
    Route::post('/UI/configurations/user-manuals/{id}/approve', [ConfigurationsController::class, 'approveManual']);

    // Reject a user manual
    Route::post('/UI/configurations/user-manuals/{id}/reject', [ConfigurationsController::class, 'rejectManual']);

    Route::post('/UI/configurations/activate/terms-and-condition/aprrove', [ConfigurationsController::class, 'approveTermsAndConditions'])->name('UI.configs.approveTermsAndConditions');
    Route::post('/UI/configurations/activate/terms-and-condition/reject', [ConfigurationsController::class, 'rejectTermsAndConditions'])->name('UI.configs.reject-terms-and-conditions');
    Route::post('/UI/configurations/activate/terms-and-condition/enable', [ConfigurationsController::class, 'initiateActivateTermsAndConditions'])->name('UI.configs.initiate-activate-terms-and-condition');
    Route::post('/UI/configurations/activate/terms-and-condition/disable', [ConfigurationsController::class, 'initiateDeactivateTermsAndConditions'])->name('UI.configs.initiateDeactivateTermsAndConditions');

    // Bank Configs
    Route::get('get/UI/configurations/bank-configurations/{id}', [BankController::class, 'getBankConfigs'])->name('UI.configs.bank-configurations');
    Route::get('get/UI/configurations/bank-rates/{id}', [BankController::class, 'getBankRatesConfigs'])->name('UI.configs.bank-rates');
    Route::get('get/UI/configurations/bank-taxes/{id}', [BankController::class, 'getBankTaxesConfigs'])->name('UI.configs.bank-taxes');
    Route::post('edit/UI/configurations/bank-tax-rates-configurations', [BankController::class, 'editBankTaxesConfigs'])->name('UI.configs.edit-bank-taxes-configurations');
    Route::post('edit/UI/configurations/bank-configurations', [ConfigurationsController::class, 'editBankConfigs'])->name('UI.configs.edit-bank-configurations');
    Route::post('edit/UI/configurations/bank-appearance-configurations', [ConfigurationsController::class, 'editAppearanceConfigs'])->name('UI.configs.edit-bank-appearance-configurations');
    Route::post('edit/UI/configurations/bank-rates-configurations', [BankController::class, 'editRatesConfigs'])->name('UI.configs.edit-bank-rates-configurations');
    Route::post('edit/UI/configurations/bank-manuals-configurations', [ConfigurationsController::class, 'editManualsConfigs'])->name('UI.configs.edit-bank-manuals-configurations');
    Route::post('edit/UI/configurations/bank-terms-configurations', [ConfigurationsController::class, 'editTermsConfigs'])->name('UI.configs.edit-bank-terms-configurations');
    Route::post('UI/configurations/bank-rates-configurations', [BaseRatesController::class, 'storeBankRates'])->name('UI.configs.add-bank-rates-configurations');
    Route::post('UI/configurations/tax-rates-configurations', [ConfigurationsController::class, 'addTaxesConfigs'])->name('UI.configs.add-bank-taxes-configurations');
    Route::post('UI/configurations/edit/tax-rates-configurations', [ConfigurationsController::class, 'editTaxesConfigs'])->name('UI.configs.edit-taxes-configurations');
    Route::post('UI/configurations/delete/tax-rates-configurations/{id}', [ConfigurationsController::class, 'deleteTaxesConfigs'])->name('UI.configs.delete-taxes-configurations');

    Route::get('/get/UI/notifications/unread', [NotificationController::class, 'index']);
    Route::patch('/UI/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
    Route::get('/UI/notifications/admin/all/read', [NotificationController::class, 'markAllAdminNotificationsAsRead']);
    Route::get('/get/UI/notifications/all', [NotificationController::class, 'AllNotifications']);
    Route::post('/notifications/mark-read', [NotificationController::class, 'NotificationmarkRead']);
    Route::post('/notifications/mark/read', [NotificationController::class, 'SinglemarkAsRead']);
    Route::post('/notifications/mark-unread', [NotificationController::class, 'NotificationmarkUnread']);

    Route::get('/get/admin/UI/notifications/unread', [NotificationController::class, 'Aindex']);
    Route::get('/get/admin/UI/notifications/all', [NotificationController::class, 'AllAdminNotifications']);

    Route::apiResource('industries', IndustryController::class);
    Route::get('industries/active', [IndustryController::class, 'getActiveIndustries']);
    Route::post('industry/approve', [IndustryController::class, 'ApproveIndustry']);
    Route::post('industry/reject', [IndustryController::class, 'RejectIndustry']);
    Route::post('industry/initiate-activate', [IndustryController::class, 'initiateActivate']);
    Route::post('industry/initiate-deactivate', [IndustryController::class, 'initiateDeactivate']);


    Route::patch('industries/{industry}/activate', [IndustryController::class, 'activate']);
    Route::patch('industries/{industry}/deactivate', [IndustryController::class, 'deactivate']);

    Route::apiResource('locations', LocationController::class);
    Route::get('locations/active', [LocationController::class, 'getActiveLocations']);
    Route::post('location/approve', [LocationController::class, 'ApproveLocation']);
    Route::post('location/reject', [LocationController::class, 'RejectLocation']);
    Route::post('location/initiate-activate', [LocationController::class, 'initiateActivate']);
    Route::post('location/initiate-deactivate', [LocationController::class, 'initiateDeactivate']);

    Route::patch('locations/{location}/activate', [LocationController::class, 'activate']);
    Route::patch('locations/{location}/deactivate', [LocationController::class, 'deactivate']);

    Route::apiResource('countries', CountryController::class);
    Route::get('countries/active', [CountryController::class, 'getActiveCountries']);
    Route::post('country/approve', [CountryController::class, 'approveCountry']);
    Route::post('country/reject', [CountryController::class, 'rejectCountry']);
    Route::post('country/initiate-activate', [CountryController::class, 'initiateActivate']);
    Route::post('country/initiate-deactivate', [CountryController::class, 'initiateDeactivate']);
    Route::patch('countries/{country}/activate', [CountryController::class, 'activate']);
    Route::patch('countries/{country}/deactivate', [CountryController::class, 'deactivate']);

    Route::apiResource('cities', CityController::class);
    Route::get('cities/active', [CityController::class, 'getActiveCities']);
    Route::post('city/approve', [CityController::class, 'approveCity']);
    Route::post('city/reject', [CityController::class, 'rejectCity']);
    Route::post('city/initiate-activate', [CityController::class, 'initiateActivate']);
    Route::post('city/initiate-deactivate', [CityController::class, 'initiateDeactivate']);
    Route::patch('cities/{city}/activate', [CityController::class, 'activate']);
    Route::patch('cities/{city}/deactivate', [CityController::class, 'deactivate']);
    Route::get('/UI/get/module/changes', [ModuleChangesController::class, 'getChanges']);

});

// Route::post('/sms/test', function (Request $request) {
//     SendSms::dispatchAfterResponse($request->to, $request->text);
// });

// Route::get('/admin/dashboard/test', [PipelineController::class, 'countEachStageYearly']);
