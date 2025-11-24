<?php

namespace App\Http\Controllers;

use App\Http\Resources\BankDocumentsResource;
use App\Models\Bank;
use App\Models\Pipeline;
use App\Models\BankDocument;
use App\Models\PipelineProduct;
use App\Models\ProgramType;
use App\Policies\PipelinePolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class FetchBanksDocumentsController extends Controller
{
    public function getDocuments()
    {
        $response = Http::get('https://yofinvoice.deveint.live/bank/api/banks');
        $data = $response->json();

        foreach ($data['data'] as $bankData) {
            $bank = Bank::create([
                'name' => $bankData['name'],
                'url' => $bankData['url'],
                'email' => $bankData['email'],
                'contact_person_id' => $bankData['contact_person_id'],
            ]);
            foreach ($bankData['required_documents'] as $document) {
                BankDocument::create([
                    'bank_id' => $bank->id,
                    'name' => $document['name'],
                    'requires_expiry_date' => $document['requires_expiry_date'],
                ]);

            }
        }

        return response()->json($response->json());
    }

    public function getBankDocuments(Request $request)
    {
        $pipeline_id = $request->query('pipeline_id');

        if ($pipeline_id) {
            // Get Products selected for the pipeline
            $selected_products = PipelineProduct::where('pipeline_id', $pipeline_id)->get();
            $bankDocuments = Bank::where('approval_status', 'approved')->with(['requiredDocuments' => function ($q) use ($selected_products) {
                $q->where(function ($query) use ($selected_products) {
                    $query->whereIn('product_type_id', $selected_products->pluck('product_type_id'))
                            ->whereIn('product_code_id', $selected_products->pluck('product_code_id'));
                    })->orWhere(function ($query) {
                        $query->whereNull('product_code_id')
                              ->whereNull('product_type_id');
                    });
            }])->orderBy('name', 'asc')->get();
        } else {
            $bankDocuments = Bank::where('approval_status', 'approved')->with('requiredDocuments')->orderBy('name', 'asc')->get();
        }

        return response()->json([
            'data' => BankDocumentsResource::collection($bankDocuments),
        ]);
    }

    public function getSpecificBankDocuments($id)
    {
        $pipeline = Pipeline::findOrFail($id);

        $bankDocuments = Bank::with('requiredDocuments')
                            ->where('id', $pipeline->bank_id)
                            ->get();

        return response()->json([
            'data' => BankDocumentsResource::collection($bankDocuments),
        ]);
    }

    public function pipelineBankDocuments($bank_id, $pipeline_id)
    {
        $selected_products = PipelineProduct::where('pipeline_id', $pipeline_id)->get();

        $bank_documents = [];

        $required_documents = BankDocument::where('bank_id', $bank_id)
            ->whereNull('product_code_id')
            ->whereNull('product_type_id')
            ->get();

        foreach ($required_documents as $required_document) {
            array_push($bank_documents, $required_document);
        }

        if ($selected_products->count() > 0) {
            foreach ($selected_products as $selected_product) {
                $required_documents = BankDocument::with('productType', 'productCode')
                    ->where('bank_id', $bank_id)
                    ->where('product_type_id', $selected_product->product_type_id)
                    ->where('product_code_id', $selected_product->product_code_id)
                    ->get();
                foreach ($required_documents as $required_document) {
                    array_push($bank_documents, $required_document);
                }
            }
        } else {
            $bank_documents = BankDocument::where('bank_id', $bank_id)->get();
        }

        $bank_documents = collect($bank_documents)->unique()->filter(function ($value) { return !is_null($value); })->groupBy('productType.name');

        return response()->json($bank_documents, 200);
    }
}
