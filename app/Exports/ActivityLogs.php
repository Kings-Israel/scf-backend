<?php

namespace App\Exports;

use App\Models\Activity;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ActivityLogs implements FromCollection, WithMapping, WithHeadings, ShouldAutoSize
{
    public $searchQuery;
    public $user;
    public $dateRange;
    public $fromdate;
    public $todate;

    public function __construct($searchQuery = '', $user = '', $dateRange = '', $fromdate = '', $todate)
    {
        $this->searchQuery = $searchQuery;
        $this->user = $user;
        $this->dateRange = $dateRange;
        $this->fromdate = $fromdate;
        $this->todate = $todate;
    }

    public function headings(): array
    {
        return [
            'User',
            'Description',
            'Subject Type',
            'Device Info',
            'IP Address',
            'Date & Time'
        ];
    }

    public function map($row): array
    {
        return [
            $row->user->name,
            $row->description,
            $row->subject_type,
            json_decode($row->device_info)->device_info,
            $row->ip_address,
            Carbon::parse($row->updated_at)->format('d M Y H:i A')
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        $searchQuery = $this->searchQuery;
        $dateRange = $this->dateRange;
        $user = $this->user;
        $fromdate = $this->fromdate;
        $todate = $this->todate;

        $query = Activity::where('module', 'Admin')->with(['user', 'pipeline'])
            ->orderBy('created_at', 'desc');

        if (!is_null($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('description', 'like', '%' . $searchQuery . '%')
                    ->orWhere('stage', 'like', '%' . $searchQuery . '%')
                    ->orWhere('section', 'like', '%' . $searchQuery . '%')
                    ->orWhereHas('user', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    })
                    ->orWhereHas('pipeline', function ($q) use ($searchQuery) {
                        $q->where('name', 'like', '%' . $searchQuery . '%');
                    });
            });
        }

        if (!is_null($user)) {
            $query->where('user_id', $user);
        }

        if (!is_null($dateRange) && is_array($dateRange) && count($dateRange) === 2) {
            $startDate = $dateRange[0];
            $endDate = $dateRange[1];

            if ($startDate && $endDate) {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            }
        }

        if (!is_null($fromdate) && !is_null($todate)) {
            $query->whereBetween('created_at', [$fromdate, $todate]);
        }

        $summary = $query->get();

        return $summary;
    }
}
