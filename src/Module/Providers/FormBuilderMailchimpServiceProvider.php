<?php

namespace RefinedDigital\Mailchimp\Module\Providers;

use Illuminate\Support\ServiceProvider;
use RefinedDigital\CMS\Modules\Core\Aggregates\FormBuilderIntegrationAggregate;
use RefinedDigital\Mailchimp\Commands\Install;
use RefinedDigital\Mailchimp\Module\Classes\Process;

class FormBuilderMailchimpServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/mailchimp.php', 'mailchimp');

        // registered in register() so anything reading the aggregate during boot sees it
        app(FormBuilderIntegrationAggregate::class)->register('mailchimp', [
            'name'        => 'Mailchimp',
            'description' => 'Subscribe submitters to a Mailchimp audience',
            'icon'        => $this->icon(),
            'processor'   => Process::class,
            // merge fields come from each field's Merge Field, so only the audience differs per form.
            // the config tab stays, so a sign up form can turn its notification email off
            'settings'    => [
                ['name' => 'list_id', 'label' => 'List ID (blank = MAILCHIMP_LIST_ID)', 'type' => 'text', 'required' => false],
            ],
            'sortable'    => false,
        ]);
    }

    public function boot()
    {
        $this->publishes([
            __DIR__.'/../Config/mailchimp.php' => config_path('mailchimp.php'),
        ], 'mailchimp-config');

        try {
            if ($this->app->runningInConsole()) {
                if (\DB::connection()->getDatabaseName() && !file_exists(config_path('mailchimp.php'))) {
                    $this->commands([
                        Install::class,
                    ]);
                }
            }
        } catch (\Exception $e) {}
    }

    /**
     * Mailchimp glyph (inline SVG, currentColor) shown in the integrations panel.
     */
    protected function icon(): string
    {
        return '<svg viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">'
            .'<path d="M3 6.5A2.5 2.5 0 0 1 5.5 4h13A2.5 2.5 0 0 1 21 6.5v11a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 17.5v-11Zm2.2.3 6.8 5.1 6.8-5.1a.5.5 0 0 0-.3-.3H5.5a.5.5 0 0 0-.3.3Zm13.8 2.5-6.4 4.8a1 1 0 0 1-1.2 0L5 9.3v8.2c0 .3.2.5.5.5h13c.3 0 .5-.2.5-.5V9.3Z"/>'
            .'</svg>';
    }
}
