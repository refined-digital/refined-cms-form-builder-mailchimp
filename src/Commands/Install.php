<?php

namespace RefinedDigital\Mailchimp\Commands;

use Illuminate\Console\Command;

class Install extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'refinedCMS:install-form-builder-mailchimp';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Installs the form builder mailchimp module';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $this->updateEnvFile();
        $this->publishConfig();
        $this->info('Mailchimp Form Builder has been successfully installed. Set MAILCHIMP_API_KEY and MAILCHIMP_LIST_ID in .env');
    }

    protected function updateEnvFile()
    {
        $env = app()->environmentFilePath();
        $file = file_get_contents($env);

        // only add the keys that aren't already present
        $vars = ['MAILCHIMP_API_KEY', 'MAILCHIMP_LIST_ID', 'MAILCHIMP_ERROR_EMAIL'];
        $missing = array_filter($vars, fn ($var) => ! preg_match('/^'.$var.'=/m', $file));

        if ($missing) {
            $file .= "\n\n".implode("\n", array_map(fn ($var) => $var.'=', $missing));
            file_put_contents($env, $file);
        }
    }

    protected function publishConfig()
    {
        \Artisan::call('vendor:publish', [
            '--tag' => 'mailchimp-config',
        ]);
    }
}
