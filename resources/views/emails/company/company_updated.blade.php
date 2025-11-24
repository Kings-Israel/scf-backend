<!DOCTYPE html>
<html>
<head>
    <title>Company Details Updated</title>
</head>
<body>
    <h1>Company Details Updated</h1>
    <p>The details for the company {{ $company->name }} have been updated. Here are the updated details:</p>
    <ul>
        <li>Company Name: {{ $company->name }}</li>
        <li>Top Level Borrower Limit: {{ $company->top_level_borrower_limit }}</li>
        <li>Limit Expiry Date: {{ $company->limit_expiry_date }}</li>
        <li>Unique Identification Number: {{ $company->unique_identification_number }}</li>
        <li>Branch Code: {{ $company->branch_code }}</li>
        <li>Business Identification Number: {{ $company->business_identification_number }}</li>
        <li>Organization Type: {{ $company->organization_type }}</li>
        <li>Customer Type: {{ $company->customer_type }}</li>
        <li>KRA PIN: {{ $company->kra_pin }}</li>
        <li>Cust ANCODE: {{ $company->cust_ancode }}</li>
        <li>City: {{ $company->city }}</li>
        <li>Postal Code: {{ $company->postal_code }}</li>
        <li>Address: {{ $company->address }}</li>
    </ul>
</body>
</html>
