@component('mail::message')
# Welcome to CRM

Hello {{ $name }},

Your YofInvoice CRM account has been successfully created.

You will receive a link shortly to reset your password and login.

We look forward to working with you.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
