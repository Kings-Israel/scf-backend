@component('mail::message')
<h1>Hello, {{ $user->name }}</h1>
<p>Your expense request for {{ $expense->amount }} has been approved.</p>
<p>Details:</p>
<ul>
    <li>Type: {{ $expense->type }}</li>
    <li>Activity: {{ $expense->activity }}</li>
    <li>Amount: {{ $expense->amount }}</li>
    <li>Request Date: {{ Carbon\Carbon::parse($expense->request_date)->format('d M Y') }}</li>
    <li>Approval Date: {{ Carbon\Carbon::parse($expense->approval_date)->format('d M Y') }}</li>
</ul>
@endcomponent
