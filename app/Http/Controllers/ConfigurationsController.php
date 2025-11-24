<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Currencies;
use App\Models\Taxes;
use App\Models\AdminBankConfigurations;
use App\Models\BankBaseRates;
use App\Models\BankTaxRates;
use App\Models\CurrencyConversionRate;
use App\Models\UserManuals;
use App\Models\TermsConditionsConfig;
use PDF;
use Illuminate\Support\Facades\Storage;
use App\Helpers\NotificationHelper;
use App\Models\Bank;
use Illuminate\Support\Facades\Auth;

class ConfigurationsController extends Controller
{
    public function getCurrencies(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $status = $request->query('status'); // Fetch status from query parameters
        $orderBy = $request->query('orderBy', 'desc');

        $query = Currencies::query();

        if ($searchQuery) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('name', 'like', "%$searchQuery%")
                    ->orWhere('code', 'like', "%$searchQuery%");
            });
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        $query->orderBy($sortBy, $orderBy);

        if ($itemsPerPage) {
            $currencies = $query->paginate($itemsPerPage, ['*'], 'page', $page);
        }

        if (!$itemsPerPage) {
            $currencies = $query->where('status', 'active')->get();
        }

        return $currencies;
    }

    public function getConvertionRatesCurrencies(Request $request)
    {
        $searchQuery = $request->query('q');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'desc');

        $query = CurrencyConversionRate::query();

        if ($searchQuery) {
            $query->where('from_currency', 'like', "%$searchQuery%")
                ->orWhere('to_currency', 'like', "%$searchQuery%");
        }

        $query->orderBy($sortBy, $orderBy);

        $currencies = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        return $currencies;
    }

    public function approveCurrency($id)
    {
        $currency = Currencies::find($id);
        if ($currency) {
            $currency->status = 'active';
            $currency->save();
            return response()->json(['message' => 'Currency approved successfully', 'success' => true], 200);
        }

        return response()->json(['message' => 'Currency not found'], 404);
    }

    public function storeCurrencies(Request $request)
    {
        $request->validate(
            [
                'code' => 'required',
                'symbol' => 'required',
            ]
        );

        $currency = new Currencies;
        $currency->code = $request->code;
        $currency->symbol = $request->symbol;
        $currency->decimals = $request->decimals;
        $currency->exchange_rate = $request->exchange_rate;
        $currency->save();

        if ($currency) {
            return response()->json(['message' => 'Currency added successfully'], 201);
        }
    }

    public function editCurrencies(Request $request)
    {
        $request->validate(
            [
                'name' => 'required',
                'symbol' => 'required',
            ]
        );

        $currency = Currencies::where('id', $request->input('currency_id'))->first();
        if ($currency) {
            $currency->name = $request->name;
            $currency->symbol = $request->symbol;
            $currency->status = $request->status;
            $currency->save();
            return response()->json(['message' => 'Currency updated successfully'], 201);
        }
    }
    // Taxes
    // public function getTaxes(Request $request)
    // {
    //     $searchQuery = $request->query('q');
    //     $itemsPerPage = $request->query('itemsPerPage', 15);
    //     $page = $request->query('page', 1);
    //     $sortBy = $request->query('sortBy', 'id');
    //     $orderBy = $request->query('orderBy', 'asc');

    //     $taxes = Taxes::paginate($itemsPerPage, ['*'], 'page', $page);

    //     $currentUserId = Auth::id();

    //     $taxes->getCollection()->transform(function ($tax) use ($currentUserId) {
    //         $tax->checker_status = ($tax->created_by !== $currentUserId);
    //         return $tax;
    //     });

    //     return response()->json($taxes);
    // }

    public function getTaxes(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage');
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        $query = Taxes::query();

        if ($searchQuery) {
            $query->where('name', 'like', '%' . $searchQuery . '%');
        }

        if ($selectedStatus) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        if ($itemsPerPage) {
            $taxes = $query->paginate($itemsPerPage, ['*'], 'page', $page);

            $currentUserId = Auth::id();

            $taxes->getCollection()->transform(function ($tax) use ($currentUserId) {
                $tax->checker_status = ($tax->created_by !== $currentUserId);

                if ($tax->pending_action === 'activate' || $tax->pending_action === 'deactivate') {
                    $tax->status = 'waiting_checker_approval';
                }

                return $tax;
            });
        } else {
            $taxes = $query->where('status', 'active')->get();
        }

        return response()->json($taxes);
    }

    public function storeTaxes(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'percentage' => 'required',
        ]);

        if (!Auth::check()) {
            return response()->json(['message' => 'User is not authenticated'], 401);
        }

        try {
            $taxes = Taxes::create([
                'name' => $request->name,
                'percentage' => $request->percentage,
                'account_no' => $request->account_no,
                'pending_action' => 'Tax Created - Waiting Checker Approval',
                'status' => 'waiting_checker_approval',
                'created_by' => Auth::id(),
            ]);

            return response()->json(['message' => 'Tax added successfully'], 201);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }


    public function approveTaxes(Request $request)
    {
        $request->validate([
            'tax_id' => 'required|exists:taxes,id',
        ]);

        try {
            $tax = Taxes::findOrFail($request->tax_id);

            // Check if the current user is not the one who created the tax
            if ($tax->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve a tax that you created'], 403);
            }

            // Update the status to active
            $tax->status = 'active';
            $tax->created_by = null;
            $tax->pending_action = null;
            $tax->save();

            return response()->json(['message' => 'Tax approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function disableTaxes(Request $request)
    {
        $request->validate([
            'tax_id' => 'required|exists:taxes,id',
        ]);

        try {
            $tax = Taxes::findOrFail($request->tax_id);

            // Check if the current user is not the one who created the tax
            if ($tax->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot deactivate a tax that you created'], 403);
            }

            // Update the status to inactive
            $tax->status = 'inactive';
            $tax->created_by = null;
            $tax->pending_action = null;
            $tax->save();

            return response()->json(['message' => 'Tax deactivated successfully'], 200);
        } catch (\Throwable $th) {
            // Return a more informative message if available
            return response()->json(['message' => $th->getMessage() ?: 'Something went wrong'], 500);
        }
    }


    public function initiateActivate(Request $request)
    {
        $request->validate([
            'tax_id' => 'required|exists:taxes,id',
        ]);

        try {
            $tax = Taxes::findOrFail($request->tax_id);

            // Check if there is already a pending action
            if ($tax->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this tax'], 403);
            }

            // Update the tax qewiowith a pending activation action
            $tax->pending_action = 'activate';
            $tax->created_by = Auth::id();
            $tax->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function initiateDeactivate(Request $request)
    {
        $request->validate([
            'tax_id' => 'required|exists:taxes,id',
        ]);

        try {
            $tax = Taxes::findOrFail($request->tax_id);

            // Check if there is already a pending action
            if ($tax->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this tax'], 403);
            }

            // Update the tax with a pending deactivation action
            $tax->pending_action = 'deactivate';
            $tax->created_by = Auth::id();
            $tax->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function approvePendingAction(Request $request)
    {
        $request->validate([
            'tax_id' => 'required|exists:taxes,id',
        ]);

        try {
            $tax = Taxes::findOrFail($request->tax_id);

            if (!$tax->pending_action) {
                return response()->json(['message' => 'There is no pending action for this tax'], 403);
            }

            if ($tax->pending_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve an action you initiated'], 403);
            }

            if ($tax->pending_action === 'activate') {
                $tax->status = 'active';
            } elseif ($tax->pending_action === 'deactivate') {
                $tax->status = 'inactive';
            }

            $tax->pending_action = null;
            $tax->pending_by = null;
            $tax->save();

            return response()->json(['message' => 'Action approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function rejectPendingAction(Request $request)
    {
        $request->validate([
            'tax_id' => 'required|exists:taxes,id',
        ]);

        try {
            $tax = Taxes::findOrFail($request->tax_id);

            // Check if there is a pending action
            if (!$tax->pending_action) {
                return response()->json(['message' => 'There is no pending action for this tax'], 403);
            }

            // Check if the current user is not the one who initiated the pending action
            if ($tax->pending_by === Auth::id()) {
                return response()->json(['message' => 'You cannot reject an action you initiated'], 403);
            }

            // Clear the pending action without changing the status
            $tax->pending_action = null;
            $tax->pending_by = null;
            $tax->save();

            return response()->json(['message' => 'Action rejected successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function activateTaxes(Request $request)
    {
        $ids = $request->ids;
        $pendingAction = $request->pending_action;

        foreach ($ids as $id) {
            $tax = Taxes::find($id);

            if ($pendingAction == 'activate') {
                $tax->status = 'active';
            } else if ($pendingAction == 'deactivate') {
                $tax->status = 'inactive';
            } else {
                if ($tax->pending_action == 'deactivate') {
                    $tax->status = 'inactive';
                } else if ($tax->pending_action == 'activate') {
                    $tax->status = 'active';
                }
            }

            $tax->pending_action = null;
            $tax->created_by = null;

            $tax->save();
        }

        return response()->json([
            'message' => 'Taxe(s) updated successfully',
        ]);
    }

    public function editBankConfigs(Request $request)
    {
        $bank_id = $request->input('bank_id');
        $bank = Bank::find($bank_id);
        $configs = AdminBankConfigurations::where('bank_id', $bank_id)->first();
        if ($configs) {
            $configs->page_title = $request->input('page_title');
            $configs->date_format = $request->input('date_format');
            $configs->help_contact_email = $request->input('help_contact_email');
            $configs->help_contact_number = $request->input('help_contact_number');
            $configs->languages = $request->input('languages');
            $configs->offdays = $request->input('offdays');
            $configs->selectedCurrencyIds = json_encode($request->input('selectedCurrencyIds'));
            $configs->defaultCurrency = $request->input('defaultCurrencyId');

            $configs->save();
            NotificationHelper::createAdminNotification(
                'Bank Config Update',
                "Configs for bank {$bank->name} has been updated successfully"
            );
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        } else {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function editTermsConfigs(Request $request)
    {
        $bank_id = $request->input('bank_id');
        $bank = Bank::find($bank_id);
        $configs = AdminBankConfigurations::where('bank_id', $bank_id)->first();
        if ($configs) {
            $configs->terms_and_conditions = $request->input('terms_and_conditions');
            $configs->terms_and_conditions_vendors = $request->input('terms_and_conditions_vendors');
            $configs->terms_and_conditions_companies = $request->input('terms_and_conditions_companies');
            $configs->save();
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        } else {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function editAppearanceConfigs(Request $request)
    {
        $bank_id = $request->input('bank_id');
        $bank = Bank::find($bank_id);
        $configs = AdminBankConfigurations::where('bank_id', $bank_id)->first();
        if ($configs) {
            if ($request->hasFile('logo')) {
                $configs->logo = $request->file('logo')->store('web_settings');
            }
            if ($request->hasFile('favicon')) {
                $configs->favicon = $request->file('favicon')->store('web_settings');
            }
            $configs->primary_color = $request->input('primary_color');
            $configs->secondary_color = $request->input('secondary_color');

            $configs->save();

            NotificationHelper::createAdminNotification(
                'Bank Appearance Update',
                "Appearance for bank {$bank->name} has been updated successfully"
            );
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        } else {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function adminUserManuals(Request $request)
    {
        $manual = UserManuals::first();
        // $bank = Bank::find($bank_id);
        if ($manual == null) {
            $manual = new UserManuals;
        }
        if ($request->hasFile('bank_user_manual')) {
            $manual->bank_user_manual = $request->file('bank_user_manual')->store('public/manuals');
        }
        if ($request->hasFile('anchor_user_manual')) {
            $manual->anchor_user_manual = $request->file('anchor_user_manual')->store('public/manuals');
        }
        if ($request->hasFile('vendor_user_manual')) {
            $manual->vendor_user_manual = $request->file('vendor_user_manual')->store('public/manuals');
        }
        if ($request->hasFile('dealer_user_manual')) {
            $manual->dealer_user_manual = $request->file('dealer_user_manual')->store('public/manuals');
        }
        $manual->status = 'waiting_checker_approval';
        $manual->pending_action = 'Manual Creation - Waiting Checker Approval';
        $manual->created_by = auth()->id(); // Ensure to get the authenticated user's ID
        $manual->save();

        if ($manual) {
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        } else {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function getAdminUserManuals()
    {
        // Retrieve the first UserManuals record
        $manual = UserManuals::first();

        // Check if a manual exists
        if ($manual) {
            $manual->bank_user_manual = $manual->bank_user_manual ? url('storage/' . trim($manual->bank_user_manual, 'public/')) : null;
            $manual->anchor_user_manual = $manual->anchor_user_manual ? url('storage/' . trim($manual->anchor_user_manual, 'public/')) : null;
            $manual->vendor_user_manual = $manual->vendor_user_manual ? url('storage/' . trim($manual->vendor_user_manual, 'public/')) : null;
            $manual->dealer_user_manual = $manual->dealer_user_manual ? url('storage/' . trim($manual->dealer_user_manual, 'public/')) : null;

            $manual->checker_status = ($manual->created_by != auth()->id());

            if ($manual->pending_action === 'activate' || $manual->pending_action === 'deactivate') {
                $manual->status = 'waiting_checker_approval';
            }

            return response()->json($manual);
        }

    }

    public function approveManual($id)
    {
        try {
            $manual = UserManuals::findOrFail($id);
            $manual->status = 'active';
            $manual->pending_action = null;
            $manual->created_by = null;
            $manual->save();

            return response()->json([
                'message' => 'User manual approved successfully',
                'manual' => $manual
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to approve the user manual',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // Reject a user manual and clear the record
    public function rejectManual($id)
    {
        $manual = UserManuals::find($id);

        if ($manual) {
            $manual->delete();

            return response()->json([
                'message' => 'User manual rejected and record cleared successfully'
            ]);
        }

        return response()->json([
            'error' => 'User manual not found'
        ], 404);
    }


    public function editManualsConfigs(Request $request)
    {
        $bank_id = $request->input('bank_id');
        $configs = AdminBankConfigurations::where('bank_id', $bank_id)->first();
        if ($configs) {
            if ($request->hasFile('bank_user_manual')) {
                $configs->bank_user_manual = $request->file('bank_user_manual')->store('public/manuals');
            }
            if ($request->hasFile('anchor_user_manual')) {
                $configs->anchor_user_manual = $request->file('anchor_user_manual')->store('public/manuals');
            }
            if ($request->hasFile('vendor_user_manual')) {
                $configs->vendor_user_manual = $request->file('vendor_user_manual')->store('public/manuals');
            }
            if ($request->hasFile('dealer_user_manual')) {
                $configs->dealer_user_manual = $request->file('dealer_user_manual')->store('public/manuals');
            }

            $configs->save();
            return response()->json(['message' => 'Configuration updated successfully'], 201);
        } else {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function addTaxesConfigs(Request $request)
    {
        $request->validate(
            [
                'name' => 'required',
                'percentage' => 'required',
            ]
        );

        try {
            $taxes = BankTaxRates::create([
                'bank_id' => $request->input('bank_id'),
                'tax_name' => $request->name,
                'value' => $request->percentage,
                'account_no' => $request->account_no,
                'status' => $request->status ?? 'active',
            ]);
            return response()->json(['message' => 'Tax added successfully'], 201);
        } catch (\Throwable $th) {
            return $th;
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function editTaxesConfigs(Request $request)
    {
        $taxid = $request->input('tax_id');
        $tax = Taxes::where('id', $taxid)->first();
        if ($tax) {
            $tax->name = $request->input('name');
            $tax->percentage = $request->input('percentage');
            $tax->account_no = $request->input('account_no');
            $tax->status = $request->input('status');
            $tax->save();
            return response()->json(['message' => 'Taxes updated successfully'], 201);
        } else {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function deleteTaxesConfigs($id)
    {
        $tax = Taxes::where('id', $id)->first();
        if ($tax) {
            $tax->delete();
            return response()->json(['message' => 'Taxes deleted successfully'], 201);
        } else {
            return response()->json(['message' => 'Something went wrong'], 500);
        }
    }

    public function postTermsAndConditions(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'section' => 'required|string',
            'body' => 'required|string',
            'product_type' => 'nullable|string', // Optional field
        ]);

        try {
            \DB::beginTransaction();

            TermsConditionsConfig::where('section', $request->section)
                ->where('status', 'active')
                ->update(['status' => 'inactive']);

            // Create a new Terms and Conditions entry
            $yofconfig = new TermsConditionsConfig();
            $yofconfig->name = $request->name;
            $yofconfig->product_type = $request->product_type;
            $yofconfig->section = $request->section;
            $yofconfig->terms_conditions = $request->body;
            $yofconfig->pending_action = 'Terms and Condition Created - Waiting Checker Approval';
            $yofconfig->status = 'active';
            $yofconfig->created_by = Auth::id();

            $yofconfig->save();

            // Commit the transaction after a successful save
            \DB::commit();

            return response()->json(['message' => 'Terms and Conditions saved successfully'], 201);
        } catch (\Exception $e) {
            // Rollback the transaction if there's an error
            \DB::rollBack();

            return response()->json([
                'message' => 'An error occurred while saving the Terms and Conditions.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getActiveAdminTerms()
    {
        $terms = TermsConditionsConfig::where('section', 'admin')
            ->where('status', 'active')
            ->get();

        return response()->json($terms);
    }

    public function getActiveCrmTerms()
    {
        $terms = TermsConditionsConfig::where('section', 'crm')
            ->where('status', 'active')
            ->get();

        return response()->json($terms);
    }

    public function getTermsStatus()
    {
        $user = Auth::user();
        return response()->json([
            'accepted_terms' => $user->accepted_terms,
        ]);
    }

    public function acceptTerms(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'accepted_terms' => 'required|boolean',
        ]);

        $user->accepted_terms = $request->accepted_terms;
        $user->save();

        return response()->json(['message' => 'Terms updated successfully']);
    }

    public function getTermsAndConditions(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        // Build the query with search and filter conditions
        $query = TermsConditionsConfig::query()->where('bank_id', NULL);

        // Apply search filter if a query is provided
        if ($searchQuery) {
            $query->where('name', 'like', '%' . $searchQuery . '%');
        }

        // Apply status filter if a status is selected
        if ($selectedStatus) {
            $query->where('status', $selectedStatus);
        }

        // Sort the results by the specified column and order
        $query->orderBy($sortBy, $orderBy);

        // Paginate the results
        $tc = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        // Generate PDFs and attach URLs
        foreach ($tc as $term) {
            if (!is_null($term->terms_conditions)) {
                $pdf = PDF::loadHTML($term->terms_conditions);
                $pdfName = $term->name . '-' . $term->id . '.pdf';
                Storage::put('public/terms/' . $pdfName, $pdf->output());
                $term->pdf = url('storage/terms/' . $pdfName);
            } else {
                $term->pdf = null;
            }
        }

        $currentUserId = Auth::id();

        // Transform each template to set checker status and custom status
        $tc->getCollection()->transform(function ($template) use ($currentUserId) {
            $template->checker_status = ($template->created_by !== $currentUserId);

            if ($template->pending_action === 'activate' || $template->pending_action === 'deactivate') {
                $template->status = 'waiting_checker_approval';
            }

            return $template;
        });

        return response()->json($tc);
    }

    public function approveTermsAndConditions(Request $request)
    {
        $request->validate([
            'terms_id' => 'required|exists:terms_conditions_config,id',
        ]);

        try {
            $terms = TermsConditionsConfig::findOrFail($request->terms_id);

            if ($terms->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot approve terms and conditions that you created'], 403);
            }

            $terms->status = 'active';
            $terms->pending_action = null;
            $terms->created_by = null;
            $terms->save();

            return response()->json(['message' => 'Terms and Conditions approved successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }

    public function rejectTermsAndConditions(Request $request)
    {
        $request->validate([
            'terms_id' => 'required|exists:terms_conditions_configs,id',
        ]);

        try {
            $terms = TermsConditionsConfig::findOrFail($request->terms_id);

            if ($terms->created_by === Auth::id()) {
                return response()->json(['message' => 'You cannot reject terms and conditions that you created'], 403);
            }

            $terms->status = 'inactive';
            $terms->created_by = null;
            $terms->pending_action = null;
            $terms->save();

            return response()->json(['message' => 'Terms and Conditions rejected successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }

    public function initiateActivateTermsAndConditions(Request $request)
    {
        $request->validate([
            'terms_id' => 'required|exists:terms_conditions_configs,id',
        ]);

        try {
            $terms = TermsConditionsConfig::findOrFail($request->terms_id);

            if ($terms->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this terms and conditions'], 403);
            }

            $terms->pending_action = 'activate';
            $terms->created_by = Auth::id();
            $terms->save();

            return response()->json(['message' => 'Activation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }

    public function initiateDeactivateTermsAndConditions(Request $request)
    {
        $request->validate([
            'terms_id' => 'required|exists:terms_conditions_configs,id',
        ]);

        try {
            $terms = TermsConditionsConfig::findOrFail($request->terms_id);

            if ($terms->pending_action) {
                return response()->json(['message' => 'There is already a pending action for this terms and conditions'], 403);
            }

            $terms->pending_action = 'deactivate';
            $terms->created_by = Auth::id();
            $terms->save();

            return response()->json(['message' => 'Deactivation initiated successfully'], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'Something went wrong', 'error' => $th->getMessage()], 500);
        }
    }


    public function editTermsAndConditions(Request $request)
    {
        $request->validate(
            [
                'name' => 'required',
                'product_type' => 'required',
                'body' => 'required'
            ]
        );
        $taxes = TermsConditionsConfig::where('id', $request->id)->update([
            'name' => $request->name,
            'product_type' => $request->product_type,
            'terms_conditions' => $request->body,
            'status' => $request->status ?? 'active',
        ]);
        return response()->json(['message' => 'T/C updated successfully'], 201);
    }

    public function activateTermsAndConditions(Request $request)
    {
        $ids = $request->ids;
        $pendingAction = $request->pending_action;

        foreach ($ids as $id) {
            $tc = TermsConditionsConfig::find($id);
            if (!$tc) {
                continue;
            }

            if ($pendingAction === 'activate') {
                $tc->status = 'active';
            } elseif ($pendingAction === 'deactivate') {
                $tc->status = 'inactive';
            } else {
                if ($tc->pending_action === 'deactivate') {
                    $tc->status = 'inactive';
                } elseif ($tc->pending_action === 'activate') {
                    $tc->status = 'active';
                }
            }

            $tc->pending_action = null;
            $tc->created_by = null;

            $tc->save();
        }

        return response()->json([
            'message' => 'Terms & Conditions updated successfully',
        ]);
    }

    public function deleteTermsAndConditions($id)
    {
        $tc = TermsConditionsConfig::where('id', $id)->delete();
        return response()->json(['message' => 'Terms & Conditions deleted successfully'], 201);
    }
}
