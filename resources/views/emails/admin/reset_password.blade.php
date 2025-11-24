@component('mail::message')
# Reset Your Admin Password

Hello,

Please click the button below to reset your password.

@component('mail::button', ['url' => $link])
Reset Password
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent
