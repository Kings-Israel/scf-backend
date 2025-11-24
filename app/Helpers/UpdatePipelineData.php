<?php

namespace App\Helpers;

use App\Models\Pipeline;

class UpdatePipelineData
{

    public static function updateLeadsDetails($data, $id)
    {
        $lead = Pipeline::findOrFail($id);

        $lead->update($data);

        $lead->update([
            'stage' => 'Lead',
        ]);

        $pipelineData = Pipeline::findOrFail($id);

        ActivityHelper::logCrmActivity([
            'subject_type' => "Converting to a Lead",
            "stage" => $pipelineData->stage,
            "section" => $pipelineData->stage,
            "pipeline_id" => $id,
            'user_id' => auth()->id(),
            'description' => "Converted the following to a lead",
            'properties' => $pipelineData->toArray(),
            'ip_address' => request()->ip(),
            'device_info' => [
                'ip' => request()->ip(),
                'device_info' => request()->userAgent(),
            ],
        ]);

        ActivityHelper::logAdminActivity([
            'subject_type' => "Converting to a Lead",
            "stage" => $pipelineData->stage,
            "section" => $pipelineData->stage,
            "pipeline_id" => $id,
            'user_id' => auth()->id(),
            'description' => "Converted the following to a lead",
            'properties' => $pipelineData->toArray(),
            'ip_address' => request()->ip(),
            'device_info' => [
                'ip' => request()->ip(),
                'device_info' => request()->userAgent(),
            ],
        ]);

        return response()->json(['message' => 'Opportunity created successfully'], 200);
    }

    public static function updateLeadsOpportunity($data, $id)
    {
        $lead = Pipeline::findOrFail($id);

        $lead->update($data);
        $pipeline = Pipeline::whereId($id)
            ->update([
                'stage' => 'Opportunity',
            ]);
        if ($pipeline) {
            $pipelineData = Pipeline::whereId($id)->first();

            ActivityHelper::logCrmActivity([
                'subject_type' => "Converting to a Lead",
                "stage" => $pipelineData->stage,
                "section" => $pipelineData->stage,
                "pipeline_id" => $id,
                'user_id' => auth()->id(),
                'description' => "Converted the following to a lead",
                'properties' => $pipelineData,
                'ip_address' => request()->ip(),
                'device_info' => [
                    'ip' => request()->ip(),
                    'device_info' => request()->userAgent(),
                ],
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Converting to a Lead",
                "stage" => $pipelineData->stage,
                "section" => $pipelineData->stage,
                "pipeline_id" => $id,
                'user_id' => auth()->id(),
                'description' => "Converted the following to a lead",
                'properties' => $pipelineData,
                'ip_address' => request()->ip(),
                'device_info' => [
                    'ip' => request()->ip(),
                    'device_info' => request()->userAgent(),
                ],
            ]);

            return response()->json(['message' => 'Opportunity created successfully'], 200);
        } else {
            // Log an error message or return an error response
            return response()->json(['message' => 'Error creating opportunity'], 500);
        }

    }
    public static function updateOpportunitysDetails($data, $id)
    {
        $pipeline = Pipeline::whereId($id)
            ->update([
                'stage' => 'Opportunity',
                'product' => 'vendor financing',
                'tatDays' => $data['tatDays'],
                'priority' => $data['priority'],
                'source' => $data['source'],
                'branch' => $data['branch'],
                'very_next_step' => $data['status'],
            ]);
        if ($pipeline) {
            $pipelineData = Pipeline::whereId($id)->first();

            ActivityHelper::logCrmActivity([
                'subject_type' => "Lead Conversion",
                "stage" => $pipelineData->stage,
                'section' => 'Pipeline Update',
                "pipeline_id" => $id,
                'user_id' => auth()->id(),
                'description' =>  "Converted pipeline  $pipelineData->company from stage Lead to Opprtunity.",
                'properties' => $pipelineData,
                'ip_address' => request()->ip(),
                'url' => config('app.crm_url') . '/pipeline/leads/Leads',
                'device_info' => [
                    'ip' => request()->ip(),
                    'device_info' => request()->userAgent(),
                ],
            ]);

            ActivityHelper::logAdminActivity([
                'subject_type' => "Lead Conversion",
                "stage" => $pipelineData->stage,
                'section' => 'Pipeline Update',
                "pipeline_id" => $id,
                'user_id' => auth()->id(),
                'description' =>  "Converted pipeline  $pipelineData->company from stage Lead to Opprtunity.",
                'properties' => $pipelineData,
                'ip_address' => request()->ip(),
                'url' => config('app.crm_url') . '/pipeline/leads/Leads',
                'device_info' => [
                    'ip' => request()->ip(),
                    'device_info' => request()->userAgent(),
                ],
            ]);

            return response()->json(['message' => 'Opportunity created successfully'], 201);
        } else {
            // Log an error message or return an error response
            return response()->json(['message' => 'Error creating opportunity'], 500);
        }

    }
}
