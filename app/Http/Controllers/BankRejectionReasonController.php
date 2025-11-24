<?php

namespace App\Http\Controllers;

use App\Models\BankRejectionReason;
use App\Http\Requests\StoreBankRejectionReasonRequest;
use App\Http\Requests\UpdateBankRejectionReasonRequest;

class BankRejectionReasonController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBankRejectionReasonRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(BankRejectionReason $bankRejectionReason)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BankRejectionReason $bankRejectionReason)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBankRejectionReasonRequest $request, BankRejectionReason $bankRejectionReason)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BankRejectionReason $bankRejectionReason)
    {
        //
    }
}
