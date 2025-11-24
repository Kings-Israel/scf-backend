<?php

namespace App\Exports;

use App\Http\Resources\UserPipelinePerformance as ResourcesUserPipelinePerformance;
use App\Models\Pipeline;
use App\Models\User;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class UserPipelinePerformance implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize
{
    public function __construct(public string $stage)
    {

    }

    public function headings(): array
    {
        return [
            'Name',
            'Email',
            'Pipelines',
            'Contacts',
            'Leads',
            'Opportunities',
            'Closed',
            'Cold'
        ];
    }

    public function map($row): array
    {
        return [
            $row->name,
            $row->email,
            Pipeline::where('created_by', $row->id)->count(),
            Pipeline::where('stage', 'Contact')->where('status', '!=', 'cold')->where('created_by', $row->id)->count(),
            Pipeline::where('stage', 'Lead')->where('status', '!=', 'cold')->where('created_by', $row->id)->count(),
            Pipeline::where('stage', 'Opportunity')->where('status', '!=', 'cold')->where('created_by', $row->id)->count(),
            Pipeline::where('stage', 'Closed')->where('created_by', $row->id)->count(),
            Pipeline::where('status', 'cold')->where('created_by', $row->id)->count()
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        switch ($this->stage) {
            case 'pipelines':
                $data = User::select('id', 'name', 'email', 'phone_number')
                    ->withCount('pipelines')
                    ->has('pipelines')
                    ->orderByDesc('pipelines_count');
                break;
            case 'contacts':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Contact');
                    })
                    ->withCount(['pipelines as contacts_count' => function ($query) {
                        $query->where('stage', 'Contact');
                    }])
                    ->orderByDesc('contacts_count');
                break;
            case 'leads':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Lead');
                    })
                    ->withCount(['pipelines as leads_count' => function ($query) {
                        $query->where('stage', 'Lead');
                    }])
                    ->orderByDesc('leads_count');
                break;
            case 'opportunities':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Opportunity');
                    })
                    ->withCount(['pipelines as opportunities_count' => function ($query) {
                        $query->where('stage', 'Opportunity');
                    }])
                    ->orderByDesc('opportunities_count');
                break;
            case 'closed':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('stage', 'Closed');
                    })
                    ->withCount(['pipelines as closed_count' => function ($query) {
                        $query->where('stage', 'Closed');
                    }])
                    ->orderByDesc('closed_count');
                break;
            case 'cold':
                $data = User::whereHas('pipelines', function ($query) {
                        $query->where('status', 'cold');
                    })
                    ->withCount(['pipelines as cold_count' => function ($query) {
                        $query->where('status', 'cold');
                    }])
                    ->orderByDesc('cold_count');
                break;
            default:
                # code...
                break;
        }

        $pipeline_data = $data->get();

        return ResourcesUserPipelinePerformance::collection($pipeline_data);
    }
}
