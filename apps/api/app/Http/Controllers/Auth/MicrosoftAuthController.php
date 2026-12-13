<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Settings\SystemSettingsService;
use App\Services\UserProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Microsoft\MicrosoftUser;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MicrosoftAuthController extends Controller
{
    public function redirect(SystemSettingsService $settings): RedirectResponse
    {
        $settings->applyMicrosoftRuntimeConfig();
        $cfg = $settings->microsoftConfig();
        if (! $cfg['enabled']) {
            throw new HttpException(503, 'Microsoft SSO is not configured.');
        }

        return Socialite::driver('microsoft')->redirect();
    }

    public function callback(
        Request $request,
        UserProvisioner $provisioner,
        AuditLogger $auditLogger,
        SystemSettingsService $settings,
    ): RedirectResponse {
        $settings->applyMicrosoftRuntimeConfig();

        /** @var MicrosoftUser $socialUser */
        $socialUser = Socialite::driver('microsoft')->user();
        $raw = $socialUser->getRaw();

        $email = $socialUser->getEmail()
            ?? data_get($raw, 'mail')
            ?? data_get($raw, 'userPrincipalName');

        if (! is_string($email) || $email === '') {
            throw new HttpException(422, 'Microsoft account did not return an email address.');
        }

        $oid = $socialUser->getId();
        if (! is_string($oid) || $oid === '') {
            throw new HttpException(422, 'Microsoft account did not return a stable user id.');
        }

        $jobTitle = $raw['jobTitle'] ?? $raw['job_title'] ?? null;
        $name = $socialUser->getName();

        $user = $provisioner->fromEntra(
            $oid,
            (is_string($name) && $name !== '') ? $name : $email,
            $email,
            is_string($jobTitle) ? $jobTitle : null,
        );

        if ($user->isDeactivated()) {
            throw new HttpException(403, 'Account deactivated.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $auditLogger->record(
            $user,
            'login',
            'user',
            $user->id,
            [],
            $request->ip(),
        );

        return redirect()->away(config('app.frontend_url'));
    }

    public function logout(Request $request): Response|RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->away(config('app.frontend_url'));
    }
}