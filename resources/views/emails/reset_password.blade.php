<x-mail::message>
# Hello

This email was sent by your request to reset your password.

Click on the link below to reset.

<p>
    <a href="{{ $url }}">Reset Password</a>
</p>

If you did not make this request no further action is required.

Regards,<br>
{{ config('app.name') }}
</x-mail::message>
