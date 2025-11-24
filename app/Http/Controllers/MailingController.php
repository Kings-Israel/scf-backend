<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityHelper;
use App\Mail\DocumentsUploadMail;
use App\Models\BankDocument;
use App\Models\Pipeline;
use App\Models\PipelineProduct;
use App\Models\UploadDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MailingController extends Controller
{
    public function generateLink(Request $request)
    {
        $bankID = $request->input('bank');
        $pipelineID = $request->input('pipeline');
        $associatedUserID = $request->input('associated_user');
        $pipeline = Pipeline::whereId($pipelineID)->first();
        $associatedUser = Pipeline::where('id', $associatedUserID)->first();
        // $documents = BankDocument::where('bank_id', $bankID)->pluck('name');
        $email = $associatedUser->email ?? $pipeline->email;
        $checkSlug = UploadDocument::where('email', $email)->orderBy('id', 'desc')->first();

        $selected_products = PipelineProduct::where('pipeline_id', $pipelineID)->get();

        $documents = [];

        $required_documents = BankDocument::where('bank_id', $bankID)
            ->whereNull('product_code_id')
            ->whereNull('product_type_id')
            ->get();

        foreach ($required_documents as $required_document) {
            array_push($documents, $required_document);
        }

        if ($selected_products->count() > 0) {
            foreach ($selected_products as $selected_product) {
                $required_document = BankDocument::where('bank_id', $bankID)
                    ->where('product_type_id', $selected_product->product_type_id)
                    ->where('product_code_id', $selected_product->product_code_id)
                    ->first();
                array_push($documents, $required_document);
            }
        } else {
            $documents = BankDocument::where('bank_id', $bankID)->get();
        }

        $documents = collect($documents)->unique()->filter(function ($value) { return !is_null($value); });

        if ($checkSlug) {
            $checkSlug->update([
                'documents' => json_encode($documents->pluck('name')),
            ]);

            $url = config('app.crm_url') . '/documents/' . $checkSlug->slug;

            $pipeline->update([
                'bank_id' => $bankID,
                'contact_send_email_id' => $associatedUserID,
            ]);
        } else {
            $uploadDocument = UploadDocument::create([
                'slug' => Str::uuid(),
                'email' => $email,
                'pipeline_id' => $pipelineID,
                'documents' => json_encode($documents->pluck('name')),
            ]);

            $url = config('app.crm_url') . '/documents/' . $uploadDocument->slug;

            $pipeline->update([
                'bank_id' => $bankID,
                'contact_send_email_id' => $associatedUserID,
            ]);

            ActivityHelper::logCrmActivity([
                'subject_type' => "Document",
                'subject_id' => $uploadDocument->id,
                'stage' => "Emailing Documents Link",
                'section' => "Emailing Documents",
                'pipeline_id' => $pipelineID,
                'user_id' => auth()->id(),
                'description' => "Request for Documents for lead name: " . $pipeline->company,
                'properties' => $uploadDocument->toArray(),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
                'ip_address' => $request->ip(),
                'url' => $request->fullUrl(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Mail::to($email)->send(new DocumentsUploadMail($pipeline->name, $url, $documents, $pipeline->id));

        return response()->json([
            "url" => $url,
            'message' => "Uploaded",
        ]);
    }
}
