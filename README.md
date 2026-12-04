# Form Builder — Mailchimp

A Mailchimp integration for [RefinedCMS Form Builder](https://gitlab.com/refineddigital/cms-form-builder). On submit, the submitter is added to (or updated in) a Mailchimp audience. No SDK: it calls the Mailchimp Marketing API with Laravel's HTTP client.

## Install

```bash
composer require refineddigital/cms-form-builder-mailchimp
php artisan refinedCMS:install-form-builder-mailchimp
```

The install command publishes the config (`config/mailchimp.php`) and appends `MAILCHIMP_API_KEY=`, `MAILCHIMP_LIST_ID=` and `MAILCHIMP_ERROR_EMAIL=` to `.env` if they aren't there.

- `MAILCHIMP_API_KEY`: Mailchimp → Profile → Extras → API keys. The key ends in its data centre (`…-us21`), which sets the API host.
- `MAILCHIMP_LIST_ID`: the default audience. Audience → Settings → Audience name and defaults → Audience ID.

Sites upgrading from 1.3 keep working: `NEWSLETTER_API_KEY` and `NEWSLETTER_LIST_ID` are read when the `MAILCHIMP_` names aren't set, and `spatie/laravel-newsletter` is no longer needed.

## Connecting a form

1. Edit the form, open **Integrations** and toggle **Mailchimp** on.
2. Set the email field's **Merge Field** to `EMAIL`, and any others to their audience merge tags: `FNAME`, `LNAME`, `PHONE`…
3. Optional, in **Configure → Config**:
   - **List ID** sends this form to a different audience than `MAILCHIMP_LIST_ID`.
   - **Send Email** off stops the form's notification emails, for a newsletter-only sign up form.

1.3 forms used the form's callback, which this version ignores, so each form needs step 1 after upgrading.

## Behaviour

- **Upsert.** New submitters are added as `subscribed`, existing ones have their merge fields updated. For double opt-in, set `'options' => ['status_if_new' => 'pending']` in `config/mailchimp.php`. Anything in `options` is sent with every request.
- **Configure.** Fields toggled off in the Configure modal aren't sent. `EMAIL` is always sent. A form whose modal was never saved sends every mapped field.
- **Checkbox / multi-select** values are joined with `, `.
- **No email address, no request.**
- **Failures never block a submission.** API errors are `report()`ed. If `MAILCHIMP_ERROR_EMAIL` is set, an alert with the form name and reason goes there.
- **No email.** Notifications are the form's own **Email Notifications**. The integration never sends them.
