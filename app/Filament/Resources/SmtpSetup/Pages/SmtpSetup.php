<?php

namespace App\Filament\Resources\SmtpSetup\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;

class SmtpSetup extends Page
{
    protected static ?string $title = 'Email Configuration';

    protected static ?string $navigationLabel = 'Email Configuration';

    protected static ?int $navigationSort = 6;

    protected static string $routePath = 'smtp-setup';

    protected string $view = 'filament.resources.smtp-setup.smtp-setup';

    // Form fields
    public $mailer = 'smtp';
    public $host = '';
    public $port = '587';
    public $encryption = 'tls';
    public $username = '';
    public $password = '';
    public $fromAddress = '';
    public $fromName = '';

    // Alert properties
    public $alertMessage = '';
    public $alertType = '';

    // Use custom layout
    public function getLayout(): string
    {
        return 'layouts.filament-master';
    }

    // Only allow Admin to access
    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && $user->hasRole('INST_REG_ADMIN');
    }

    public function mount(): void
    {
        // Check permissions
        if (!static::canAccess()) {
            abort(403);
        }

        // Load current configuration from .env
        $this->mailer = config('mail.default', 'smtp');
        $this->host = config('mail.mailers.smtp.host', '');
        $this->port = config('mail.mailers.smtp.port', '587');
        $this->encryption = config('mail.mailers.smtp.encryption', 'tls');
        $this->username = config('mail.mailers.smtp.username', '');
        $this->password = config('mail.mailers.smtp.password', '');
        $this->fromAddress = config('mail.from.address', '');
        $this->fromName = config('mail.from.name', '');
    }

    public function save(): void
    {
        // Validate
        $this->validate([
            'mailer' => 'required|string|in:smtp,sendmail,mailgun,ses,postmark,log,array',
            'host' => 'required_if:mailer,smtp|string|max:255',
            'port' => 'required_if:mailer,smtp|integer|min:1|max:65535',
            'encryption' => 'nullable|string|in:tls,ssl',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:255',
            'fromAddress' => 'required|email|max:255',
            'fromName' => 'required|string|max:255',
        ], [
            'mailer.required' => 'Mailer is required.',
            'host.required_if' => 'Host is required for SMTP.',
            'port.required_if' => 'Port is required for SMTP.',
            'fromAddress.required' => 'From address is required.',
            'fromAddress.email' => 'From address must be a valid email.',
            'fromName.required' => 'From name is required.',
        ]);

        try {
            // Update .env file
            $envPath = base_path('.env');
            
            if (!File::exists($envPath)) {
                $this->alertType = 'error';
                $this->alertMessage = '.env file not found.';
                return;
            }

            $envContent = File::get($envPath);
            
            // Update mail configuration
            $envContent = $this->updateEnvValue($envContent, 'MAIL_MAILER', $this->mailer);
            $envContent = $this->updateEnvValue($envContent, 'MAIL_HOST', $this->host);
            $envContent = $this->updateEnvValue($envContent, 'MAIL_PORT', $this->port);
            $envContent = $this->updateEnvValue($envContent, 'MAIL_USERNAME', $this->username);
            $envContent = $this->updateEnvValue($envContent, 'MAIL_PASSWORD', $this->password);
            $envContent = $this->updateEnvValue($envContent, 'MAIL_ENCRYPTION', $this->encryption);
            $envContent = $this->updateEnvValue($envContent, 'MAIL_FROM_ADDRESS', $this->fromAddress);
            $envContent = $this->updateEnvValue($envContent, 'MAIL_FROM_NAME', $this->fromName);

            // Write back to .env
            File::put($envPath, $envContent);

            // Clear config cache
            Artisan::call('config:clear');

            $this->alertType = 'success';
            $this->alertMessage = 'Email configuration saved successfully.';
        } catch (\Exception $e) {
            \Log::error('Failed to save email configuration: ' . $e->getMessage());
            $this->alertType = 'error';
            $this->alertMessage = 'Failed to save email configuration: ' . $e->getMessage();
        }
    }

    private function updateEnvValue($content, $key, $value): string
    {
        // Escape special characters in value
        $escapedValue = preg_replace('/([\\$`])/', '\\\\$1', $value);
        
        // Check if key exists
        if (preg_match("/^{$key}=.*/m", $content)) {
            // Update existing value
            return preg_replace("/^{$key}=.*/m", "{$key}=\"{$escapedValue}\"", $content);
        } else {
            // Add new key-value pair
            return $content . "\n{$key}=\"{$escapedValue}\"";
        }
    }

    public function testConnection(): void
    {
        // Validate required fields
        if (empty($this->host) || empty($this->port) || empty($this->fromAddress)) {
            $this->alertType = 'error';
            $this->alertMessage = 'Please fill in all required fields before testing.';
            return;
        }

        try {
            // Temporarily set config for testing
            Config::set('mail.default', $this->mailer);
            Config::set('mail.mailers.smtp.host', $this->host);
            Config::set('mail.mailers.smtp.port', $this->port);
            Config::set('mail.mailers.smtp.encryption', $this->encryption);
            Config::set('mail.mailers.smtp.username', $this->username);
            Config::set('mail.mailers.smtp.password', $this->password);
            Config::set('mail.from.address', $this->fromAddress);
            Config::set('mail.from.name', $this->fromName);

            // Try to send a test email
            Mail::raw('This is a test email from Email Configuration.', function ($message) {
                $message->to($this->fromAddress)
                    ->subject('Email Configuration Test Email');
            });

            $this->alertType = 'success';
            $this->alertMessage = 'Test email sent successfully! Please check your inbox.';
        } catch (\Exception $e) {
            \Log::error('Email configuration test failed: ' . $e->getMessage());
            $this->alertType = 'error';
            $this->alertMessage = 'Email configuration test failed: ' . $e->getMessage();
        }
    }

    public function closeAlert(): void
    {
        $this->alertMessage = '';
        $this->alertType = '';
    }
}

