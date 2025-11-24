<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Resources\DashboardInvoiceRequestResource;
use App\Http\Resources\InvoiceDetailsResource;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $searchQuery = $request->query('q');
        $selectedStatus = $request->query('status');
        $itemsPerPage = $request->query('itemsPerPage', 15);
        $page = $request->query('page', 1);
        $sortBy = $request->query('sortBy', 'id');
        $orderBy = $request->query('orderBy', 'asc');

        $query = Invoice::with('program', 'company');

        if (!is_null($searchQuery)) {
            $query->search('%' . $searchQuery . '%');
        }

        if (!is_null($selectedStatus)) {
            $query->where('status', $selectedStatus);
        }

        $query->orderBy($sortBy, $orderBy);

        $invoices = $query->paginate($itemsPerPage, ['*'], 'page', $page);
        // return $invoices;
        $response = [
            'data' => DashboardInvoiceRequestResource::collection($invoices),
            'total' => $invoices->total(),
            'currentPage' => $invoices->currentPage(),
            'lastPage' => $invoices->lastPage(),
        ];
        return response()->json($response);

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
    public function store(StoreInvoiceRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice)
    {
        sleep(1);
        return response()->json(new InvoiceDetailsResource(
            $invoice->load(
                'program.anchor',
                'company',
                'invoiceItems',
                'invoiceFees',
                'invoiceTaxes',
                'invoiceDiscounts',
                'purchaseOrder.purchaseOrderItems'
          )), 200);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Invoice $invoice)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Invoice $invoice)
    {
        //
    }

    public function download(Invoice $invoice)
    {
        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
            'items' => $invoice->invoiceItems,
            'taxes' => $invoice->invoiceTaxes,
            'fees' => $invoice->invoiceFees,
            'discount' => $invoice->total_invoice_discount,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Invoice_' . $invoice->invoice_number . '.pdf');
    }

    public function downloadPaymentInstruction(Invoice $invoice)
    {
        $pdf = Pdf::loadView('pdf.payment-instruction', [
            'invoice' => $invoice,
            'items' => $invoice->invoiceItems,
            'taxes' => $invoice->invoiceTaxes,
            'fees' => $invoice->invoiceFees,
            'discount' => $invoice->total_invoice_discount,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Invoice_' . $invoice->invoice_number . '.pdf');
    }
}
