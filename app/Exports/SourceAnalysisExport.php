<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SourceAnalysisExport implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize
{
    public function headings(): array
    {
        return [
            'Source',
            'Contact',
            'Lead',
            'Opportunity',
            'Cold',
            'Reject',
        ];
    }

    public function map($row): array
    {
        return [
            $row->source,
            $row->contact_count,
            $row->lead_count,
            $row->opportunity_count,
            $row->cold_count,
            $row->reject_count,
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $queryResult = DB::table('pipelines')
            ->select([
                'source',
                DB::raw('count(case when stage = "Contact" then 1 end) as contact_count'),
                DB::raw('count(case when stage = "Lead" then 1 end) as lead_count'),
                DB::raw('count(case when stage = "Opportunity" then 1 end) as opportunity_count'),
                DB::raw('count(case when stage = "Cold" then 1 end) as cold_count'),
                DB::raw('count(case when stage = "Reject" then 1 end) as reject_count'),
            ])
            ->when(auth()->check() && auth()->user()->module === 'CRM', function ($query) {
                $query->where('created_by', auth()->id());
            })
            ->groupBy('source')
            ->get();

        return $queryResult;
    }
}
