@component('mail::message')
# Welcome to YofInvoice Admin

Hello {{ $name }},

Your YofInvoice Admin account has been successfully created.

You will receive a link shortly to reset your password and login.

We look forward to working with you.

Thanks,<br>
{{ config('app.name') }}
@endcomponent
