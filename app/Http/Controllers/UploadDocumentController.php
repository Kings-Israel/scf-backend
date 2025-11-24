<?php

namespace App\Http\Controllers;

use App\Helpers\ActivityHelper;
use App\Http\Resources\ComplianceDocumentResource;
use App\Jobs\SendMail;
use App\Mail\DocumentUploadedSuccessfullyMail;
use App\Mail\NotificationBankUploadedDocuments;
use App\Models\Bank;
use App\Models\Document;
use App\Models\Pipeline;
use App\Models\UploadDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UploadDocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function getDocument($uuid)
    {
        // Check number of required
        $required_documents = UploadDocument::where('slug', $uuid)->first();

        if ($required_documents) {
            $not_uploaded_documents = [];
            foreach (json_decode($required_documents->documents) as $document) {
                $uploaded = Document::where('pipeline_id', $required_documents->pipeline_id)
                    ->where('document_name', $document)
                    ->latest()
                    ->first();
                if (!$uploaded || ($uploaded && ($uploaded->status == 'rejected' || $uploaded->crm_approval_status == 'rejected'))) {
                    array_push($not_uploaded_documents, $document);
                }
            }

            if (count($not_uploaded_documents) == 0) {
                return response()->json(['message' => 'Documents already uploaded'], 200);
            }

            return response()->json([
                'data' => $not_uploaded_documents,
            ]);
        }

        return response()->json(['message' => 'Invalid Link'], 404);
    }

    public function getCompliance($id)
    {
        $uuid = UploadDocument::where('pipeline_id', $id)->latest()->value('slug');

        $documents = Document::where('uuid', $uuid)->get();

        $required_documents = UploadDocument::where('pipeline_id', $id)->latest()->first();

        if ($required_documents) {
            $not_uploaded_documents = [];
            foreach (json_decode($required_documents->documents) as $document) {
                $uploaded = Document::where('pipeline_id', $required_documents->pipeline_id)
                    ->where('document_name', $document)
                    ->latest()
                    ->first();
                if (!$uploaded || ($uploaded && $uploaded->status == 'rejected')) {
                    array_push($not_uploaded_documents, $document);
                }
            }
        }

        return response()->json([
            'data' => ComplianceDocumentResource::collection($documents),
            'required_documents' => $required_documents ? $not_uploaded_documents : null,
        ]);
    }

    public function postDocument(Request $request)
    {
        $request->validate([
            'files.*' => 'required|file',
        ]);

        $uuid = $request->input('uuid');
        $uploadedDocuments = UploadDocument::where('slug', $uuid)->first();
        $pipeline = Pipeline::where('id', $uploadedDocuments->pipeline_id)->first();
        $bank = Bank::whereId($pipeline->bank_id)->first();
        $uploaded_documents = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file_name => $file) {
                $hash = Str::random(40);
                $extension = $file->getClientOriginalExtension();

                $path = pathinfo($file->storeAs('public/documents', $hash . '.' . $extension), PATHINFO_BASENAME);
                Document::create([
                    'original_name' => $file->getClientOriginalName(),
                    'path' => 'documents/' . $path,
                    'pipeline_id' => $uploadedDocuments->pipeline_id,
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'uuid' => $uuid,
                    'document_name' => $file_name,
                ]);

                array_push($uploaded_documents, $file_name);
            }
        }

        $user = User::where('email', $pipeline->email)->first();

        if ($user) {
            ActivityHelper::logCrmActivity([
                'subject_type' => "Document Upload",
                "stage" => "Uploading Documents",
                "section" => "Document",
                "pipeline_id" => $pipeline->id,
                'user_id' => $user->id,
                'description' => "Uploaded Documents for lead name: " . $pipeline->company,
                'properties' => $uploadedDocuments,
                'url' => config('app.crm_url'),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            ]);
        } else {
            ActivityHelper::logCrmActivity([
                'subject_type' => "Document Upload",
                "stage" => "Uploading Documents",
                "section" => "Document",
                "pipeline_id" => $pipeline->id,
                // 'user_id' => $user->id,
                'description' => "Uploaded Documents for lead name: " . $pipeline->company,
                'properties' => $uploadedDocuments,
                'url' => config('app.crm_url'),
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            ]);
        }

        // Check if all required documents are uploaded
        $required_documents = UploadDocument::where('slug', $uuid)->first();
        $uploaded_all_documents = false;
        if ($required_documents) {
            $not_uploaded_documents = [];
            foreach (json_decode($required_documents->documents) as $document) {
                $uploaded = Document::where('pipeline_id', $required_documents->pipeline_id)
                    ->where('document_name', $document)
                    ->latest()
                    ->first();
                if (!$uploaded || ($uploaded && ($uploaded->status == 'rejected' || $uploaded->crm_approval_status == 'rejected'))) {
                    array_push($not_uploaded_documents, $document);
                }
            }
            if (count($not_uploaded_documents) == 0) {
                $uploaded_all_documents = true;
            }
        }

        // Notify the crm user who owns the pipeline
        SendMail::dispatchAfterResponse(
            $pipeline->user->email,
            'DocumentUploadedSuccessfullyMail',
            [
                'company' => $pipeline->name,
                'documents' => $uploaded_documents,
            ]
        );

        SendMail::dispatchAfterResponse(
            $uploadedDocuments->email,
            'DocumentUploadedSuccessfullyMail',
            [
                'company' => $pipeline->name,
                'documents' => $uploaded_documents,
            ]
        );

        if ($uploaded_all_documents && !$pipeline->user->hasPermissionTo("Manage KYC Documents")) {
            // Send to Bank
            $uploadedDocuments->update(['sent_to_bank' => true]);
            // Notify all users associated with the bank
            foreach ($bank->users as $user) {
                SendMail::dispatchAfterResponse(
                    $user->email,
                    'NotificationBankUploadedDocuments',
                    [
                        'company' => $pipeline->name,
                        'documents' => $uploaded_documents,
                    ]
                );
            }

            // Notify the bank email
            SendMail::dispatchAfterResponse(
                $bank->email,
                'NotificationBankUploadedDocuments',
                [
                    'company' => $pipeline->name,
                    'documents' => $uploaded_documents,
                ]
            );
        }

        return response()->json([
            'message' => 'Files uploaded successfully',
        ], 200);
    }

    public function crmPostDocument(Request $request)
    {
        $request->validate([
            'files.*' => 'required|file',
        ]);

        $pipeline_id = $request->input('pipeline_id');
        $uploadedDocuments = UploadDocument::where('pipeline_id', $pipeline_id)->first();

        $pipeline = Pipeline::where('id', $uploadedDocuments->pipeline_id)->first();
        $bank = Bank::whereId($pipeline->bank_id)->first();
        $uploaded_documents = [];
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file_name => $file) {
                $hash = Str::random(40);
                $extension = $file->getClientOriginalExtension();

                $path = pathinfo($file->storeAs('public/documents', $hash . '.' . $extension), PATHINFO_BASENAME);
                Document::create([
                    'original_name' => $file->getClientOriginalName(),
                    'path' => 'documents/' . $path,
                    'pipeline_id' => $uploadedDocuments->pipeline_id,
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                    'uuid' => $uploadedDocuments->slug,
                    'document_name' => $file_name,
                    'crm_approval_status' => 'approved'
                ]);

                array_push($uploaded_documents, $file_name);
            }
        }

        $user = auth()->user();

        if ($user) {
            ActivityHelper::logCrmActivity([
                'subject_type' => "Document Upload",
                "stage" => "Uploading Documents",
                "section" => "Document",
                "pipeline_id" => $pipeline->id,
                'user_id' => $user->id,
                'description' => "Uploaded Documents for lead name: " . $pipeline->company,
                'properties' => $uploadedDocuments,
                'url' => $user->module == 'CRM' ? config('app.crm_url') . '/pipeline/view/pipeline/' . $pipeline->id . '/documents' : config('app.admin_url') . '/pipeline/view/pipeline/' . $pipeline->id . '/documents',
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            ]);
        } else {
            ActivityHelper::logCrmActivity([
                'subject_type' => "Document Upload",
                "stage" => "Uploading Documents",
                "section" => "Document",
                "pipeline_id" => $pipeline->id,
                // 'user_id' => $user->id,
                'description' => "Uploaded Documents for lead name: " . $pipeline->company,
                'properties' => $uploadedDocuments,
                'url' => $user->module == 'CRM' ? config('app.crm_url') . '/pipeline/view/pipeline/' . $pipeline->id . '/documents' : config('app.admin_url') . '/pipeline/view/pipeline/' . $pipeline->id . '/documents',
                'device_info' => ['ip' => request()->ip(), 'device_info' => request()->userAgent()],
            ]);
        }

        // // Notify bank
        // SendMail::dispatchAfterResponse(
        //     $bank->email,
        //     'NotificationBankUploadedDocuments',
        //     [
        //         'company' => $pipeline->name,
        //         'documents' => $uploaded_documents,
        //     ]
        // );

        // // Notify the user who uploaded the documents
        // SendMail::dispatchAfterResponse(
        //     $uploadedDocuments->email,
        //     'DocumentUploadedSuccessfullyMail',
        //     [
        //         'company' => $pipeline->name,
        //         'documents' => $uploaded_documents,
        //     ]
        // );

        // Notify crm user
        SendMail::dispatchAfterResponse(
            $pipeline->user->email,
            'DocumentUploadedSuccessfullyMail',
            [
                'company' => $pipeline->name,
                'documents' => $uploaded_documents,
            ]
        );

        // // Notify all users associated with the bank
        // foreach ($bank->users as $user) {
        //     SendMail::dispatchAfterResponse(
        //         $user->email,
        //         'NotificationBankUploadedDocuments',
        //         [
        //             'company' => $pipeline->name,
        //             'documents' => $uploaded_documents,
        //             'id' => $pipeline->id
        //         ]
        //     );
        // }

        return response()->json([
            'message' => 'Files uploaded successfully',
        ], 200);
    }
}
