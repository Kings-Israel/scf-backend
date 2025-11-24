@component('mail::message')
<h1>Expense Management Entry Created</h1>
<p>A new expense management entry has been created with the following details:</p>
<ul>
    <li>Lead Name: {{ $expense->lead_name }}</li>
    <li>Type: {{ $expense->type }}</li>
    <li>Activity: {{ $expense->activity }}</li>
    <li>Request Date: {{ $expense->request_date }}</li>
    <li>Amount: {{ $expense->amount }}</li>
    <li>Notes: {{ $expense->notes }}</li>
</ul>
@endcomponent
