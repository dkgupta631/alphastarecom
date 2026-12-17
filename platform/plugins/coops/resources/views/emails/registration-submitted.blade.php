<p>Dear {{ $organization_name }},</p>
<p>Thank you for registering with AlphaStarEcom.</p>
<p>Your COOP/Association registration application has been successfully submitted and is currently under review.</p>
<p>Application Details:</p>
<ul>
    <li>Registration ID: {{ $registration_id }}</li>
    <li>Organization Type: {{ $organization_type }}</li>
    <li>Submitted On: {{ $submitted_on }}</li>
</ul>
<p>Our administration team will verify the submitted details and activate your account shortly.</p>
<p>You will receive another email once your registration is approved.</p>
<p>Regards,<br>AlphaStarEcom Support Team<br><a href="{{ url('/') }}">{{ url('/') }}</a></p>