<x-mail::message>
# Hello

To reset your password, click the link below

<x-mail::button :url="$link">
Click Here to Reset your Password
</x-mail::button>

Note: This link is valid for 60 minutes

Regards,<br>
{{ config('app.name') }}
</x-mail::message>
