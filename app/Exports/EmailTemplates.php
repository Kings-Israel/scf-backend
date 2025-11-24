<?php

namespace App\Exports;

use App\Models\EmailTemplates as ModelsEmailTemplates;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class EmailTemplates implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public $template_name;
    public $status;

    public function __construct($template_name = '', $status = '')
    {
        $this->template_name = $template_name;
        $this->status = $status;
    }

    public function headings(): array
    {
        return [
            'Template Name',
            'Subject',
            'Header',
            'Body',
            'Footer',
            'Signature',
            'Status',
        ];
    }

    public function map($row): array
    {
        return [
            $row->name,
            $row->subject,
            $row->header,
            $row->body,
            $row->footer,
            $row->signature,
            $row->status
        ];
    }

    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return ModelsEmailTemplates::when($this->template_name && $this->template_name != '', function ($query) {
            $query->where('name', 'LIKE', '%' . $this->template_name . '%');
        })
        ->when($this->status && $this->status != '', function ($query) {
            $query->where('status', $this->status);
        })
        ->get();
    }
}
