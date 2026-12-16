<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\AuditLogger;
use App\Domain\Communications\MicrosoftMailException;
use App\Domain\Communications\MicrosoftMailOAuth;
use App\Http\Controllers\Controller;
use App\Models\IntegrationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class MicrosoftMailConnectionController extends Controller
{
    private function setting(Request $request): IntegrationSetting
    {
        abort_unless($request->user()?->hasRole('Developer') && $request->user()->can('settings.manage'), 403);

        return IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->firstOrFail();
    }

    public function connect(Request $request, MicrosoftMailOAuth $oauth)
    {
        $setting = $this->setting($request);
        if (($setting->public_metadata['authentication_method'] ?? '') !== 'microsoft') {
            return back()->with('email_test_result', ['protocol' => 'smtp', 'success' => false, 'message' => 'Select Microsoft OAuth2 and save the settings first.']);
        }
        $state = Str::random(64);
        $verifier = Str::random(96);
        try {
            $url = $oauth->authorizeUrl($setting, $state, $verifier);
        } catch (MicrosoftMailException $error) {
            return back()->with('email_test_result', ['protocol' => 'smtp', 'success' => false, 'message' => $error->getMessage()]);
        }
        $request->session()->put('microsoft_mail_pending', [
            'state' => $state, 'verifier' => $verifier, 'actor_id' => $request->user()->id,
            'setting_id' => $setting->id, 'binding' => $oauth->binding($setting), 'expires_at' => time() + 600,
        ]);

        return Inertia::location($url);
    }

    public function callback(Request $request, MicrosoftMailOAuth $oauth, AuditLogger $auditLogger)
    {
        $setting = $this->setting($request);
        $pending = $request->session()->get('microsoft_mail_pending');
        abort_unless(is_array($pending) && isset($pending['state'], $pending['verifier'], $pending['actor_id'], $pending['setting_id'], $pending['expires_at'], $pending['binding'])
            && is_string($pending['state']) && is_string($pending['binding']) && is_string($request->query('state'))
            && ($setting->public_metadata['authentication_method'] ?? '') === 'microsoft'
            && hash_equals($pending['state'], $request->query('state'))
            && $pending['actor_id'] === $request->user()->id && $pending['setting_id'] === $setting->id
            && $pending['expires_at'] > time() && hash_equals($pending['binding'], $oauth->binding($setting)), 403);
        $request->session()->forget('microsoft_mail_pending');
        if ($request->has('error')) {
            return redirect()->route('admin.integrations.index')->with('email_test_result', [
                'protocol' => 'smtp', 'success' => false, 'message' => 'Microsoft sign-in or consent was cancelled. No email connection was changed.',
            ]);
        }
        $code = $request->query('code');
        if (! is_string($code) || $code === '' || strlen($code) > 4096) {
            return redirect()->route('admin.integrations.index')->with('email_test_result', ['protocol' => 'smtp', 'success' => false, 'message' => 'Microsoft did not return a valid authorization code. Connect again.']);
        }
        try {
            $oauth->exchange($setting, $code, $pending['verifier']);
        } catch (MicrosoftMailException $error) {
            return redirect()->route('admin.integrations.index')->with('email_test_result', [
                'protocol' => 'smtp', 'success' => false, 'message' => $error->getMessage(),
            ]);
        }
        $auditLogger->log('integration.email_microsoft_authorized', IntegrationSetting::class, $setting->id, null, ['authentication_method' => 'microsoft'], $request->user());

        return redirect()->route('admin.integrations.index')->with('email_notice', 'Microsoft authorization saved securely. Run the saved SMTP and IMAP tests to verify mailbox access.');
    }

    public function disconnect(Request $request, AuditLogger $auditLogger)
    {
        $setting = $this->setting($request);
        $credentials = $setting->encrypted_config ?? [];
        foreach (MicrosoftMailOAuth::TOKEN_KEYS as $key) {
            unset($credentials[$key]);
        }
        $metadata = $setting->public_metadata ?? [];
        unset($metadata['connection_checks']);
        $setting->update(['encrypted_config' => $credentials, 'public_metadata' => $metadata]);
        $request->session()->forget('microsoft_mail_pending');
        $auditLogger->log('integration.email_microsoft_disconnected', IntegrationSetting::class, $setting->id, null, null, $request->user());

        return back()->with('email_notice', 'Microsoft tokens removed from FINEX. Existing email credentials were retained. You can also revoke consent in your Microsoft account.');
    }
}
