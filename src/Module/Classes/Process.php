<?php

namespace RefinedDigital\Mailchimp\Module\Classes;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RefinedDigital\CMS\Modules\Core\Mail\Notification;
use RefinedDigital\FormBuilder\Module\Contracts\FormBuilderIntegrationInterface;

class Process implements FormBuilderIntegrationInterface
{
    /**
     * Add or update the submitter in a Mailchimp audience.
     *
     * The email comes from the field whose Merge Field is EMAIL, and every other
     * field with a Merge Field (FNAME, LNAME, PHONE…) is sent as that merge field.
     * The audience is the form's List ID setting, or MAILCHIMP_LIST_ID.
     *
     * Notifications are the form's responsibility, so this never sends them. A
     * Mailchimp failure is reported but never aborts the submission.
     */
    public function process($request, $form, $settings)
    {
        $config = $settings['config'] ?? [];
        $fields = $this->fields($request, $form, $config);
        $email = $fields['EMAIL'] ?? '';
        unset($fields['EMAIL']);

        if (! $email) {
            return null;
        }

        try {
            $this->subscribe($email, $fields, trim((string) ($config['list_id'] ?? '')) ?: config('mailchimp.list_id'));
        } catch (\Throwable $e) {
            // swallow so a Mailchimp outage never blocks the submission or the email
            report($e);
            $this->notifyFailure($e, $form);
        }

        return null;
    }

    /**
     * Upsert the member, so a repeat submission updates them instead of failing.
     */
    protected function subscribe(string $email, array $mergeFields, ?string $listId): void
    {
        $key = (string) config('mailchimp.api_key');
        if (! $key || ! $listId) {
            throw new \RuntimeException('MAILCHIMP_API_KEY and a List ID are required');
        }

        // the key ends in its data centre, e.g. "…-us21"
        $dc = substr(strrchr($key, '-') ?: '', 1);
        $url = 'https://'.$dc.'.api.mailchimp.com/3.0/lists/'.$listId.'/members/'.md5(strtolower($email));

        Http::withBasicAuth('refined', $key)
            ->put($url, array_merge([
                'email_address' => $email,
                'status_if_new' => 'subscribed',
                // an empty array would encode as a json list, which mailchimp rejects
                'merge_fields' => (object) $mergeFields,
            ], config('mailchimp.options') ?? []))
            ->throw();
    }

    /**
     * Map the submission to merge fields, honouring the per-field toggles saved
     * from the Configure modal. A form that was never configured sends every
     * field that has a merge field.
     */
    protected function fields($request, $form, array $config): array
    {
        $saved = $config['fields'] ?? null;
        $enabled = collect($saved)->where('enabled', true)->pluck('key')->all();

        $fields = [];
        foreach ($form->fields as $field) {
            $key = strtoupper(trim((string) $field->merge_field));
            if (! $key || ($saved && $key !== 'EMAIL' && ! in_array($field->field_name, $enabled, true))) {
                continue;
            }

            $value = $request->get($field->field_name);
            $fields[$key] = trim(is_array($value) ? implode(', ', $value) : (string) $value);
        }

        return $fields;
    }

    /**
     * Email whoever is set in mailchimp.error_email why the submission didn't
     * reach Mailchimp. Uses the CMS notification template so it matches the
     * site's other emails.
     */
    protected function notifyFailure(\Throwable $e, $form): void
    {
        $to = config('mailchimp.error_email');
        if (! $to) {
            return;
        }

        $name = $form->name ?? 'Unknown form';

        $settings = (object) [
            'subject'      => 'Mailchimp submission failed: '.$name,
            'body'         => '<p style="margin:0 0 16px 0;">A form submission could not be sent to Mailchimp. '
                .'The submission itself was not affected.</p>'
                .'<p style="margin:0 0 4px 0;"><strong>Form:</strong> '.e($name).'</p>'
                .'<p style="margin:16px 0 4px 0;"><strong>Reason:</strong> '.e($e->getMessage()).'</p>',
            'email_accent' => config('form-builder.email.accent_colour', '#1f2937'),
            'email_logo'   => config('form-builder.email.logo_url'),
        ];

        try {
            // sent directly rather than through EmailRepository, so the alert
            // doesn't need the database to land
            Mail::to($to)->send(new Notification($settings));
        } catch (\Throwable $mailError) {
            report($mailError);
        }
    }
}
