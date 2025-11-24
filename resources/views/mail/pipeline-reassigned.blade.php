<x-mail::message>
# Hello

@if ($pipeline->user->email == $email)
    This is to notify you that you have been assigned the Pipeline, {{ $pipeline->name }} which is at {{ $pipeline->stage }} stage
@else
    This is to notify you that the pipeline {{ $pipeline->name }} has been reassigned.
@endif

Regards,<br>
{{ config('app.name') }}
</x-mail::message>
