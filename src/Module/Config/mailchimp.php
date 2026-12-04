<?php
return [
    // account > profile > extras > api keys. NEWSLETTER_* are the names the 1.x package used
    'api_key' => env('MAILCHIMP_API_KEY', env('NEWSLETTER_API_KEY')),

    // default audience, overridden by a form's List ID setting
    'list_id' => env('MAILCHIMP_LIST_ID', env('NEWSLETTER_LIST_ID')),

    // where to send an alert when a submission fails to reach Mailchimp.
    // unset = no alert (the failure is still report()ed to the logs)
    'error_email' => env('MAILCHIMP_ERROR_EMAIL'),

    // extra member fields sent with every subscribe, e.g. ['status_if_new' => 'pending'] for double opt-in
    'options' => [],
];
