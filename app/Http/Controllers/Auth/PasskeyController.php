<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PasskeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use lbuchs\WebAuthn\WebAuthnException;

class PasskeyController extends Controller
{
    public function __construct(private readonly PasskeyService $passkeys) {}

    public function registrationOptions(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'password' => ['required', 'current_password:web']]);

        return response()->json($this->passkeys->registrationOptions($request, trim($data['name'])));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'credential_id' => ['required', 'string', 'max:4096'],
            'client_data' => ['required', 'string', 'max:16384'],
            'attestation' => ['required', 'string', 'max:65536'],
        ]);
        try {
            $this->passkeys->register($request, $data);
        } catch (WebAuthnException|\Illuminate\Database\UniqueConstraintViolationException) {
            $this->verificationFailed();
        }
        $request->session()->flash('success', 'Passkey added. You can now sign in with this device.');

        return response()->json(['redirect' => route('account.edit').'#passkeys']);
    }

    public function authenticationOptions(Request $request): JsonResponse
    {
        $request->validate(['conditional' => ['sometimes', 'boolean']]);

        return response()->json($this->passkeys->authenticationOptions($request));
    }

    public function authenticate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'credential_id' => ['required', 'string', 'max:4096'],
            'client_data' => ['required', 'string', 'max:16384'],
            'authenticator_data' => ['required', 'string', 'max:16384'],
            'signature' => ['required', 'string', 'max:16384'],
            'user_handle' => ['required', 'string', 'max:1024'],
            'conditional' => ['sometimes', 'boolean'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        try {
            $user = $this->passkeys->authenticate($request, $data);
        } catch (WebAuthnException) {
            $this->verificationFailed();
        }
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->forget('passkeys');
        $request->session()->regenerate();

        return response()->json(['redirect' => redirect()->intended(route('dashboard'))->getTargetUrl()]);
    }

    public function destroy(Request $request, string $passkey): RedirectResponse
    {
        $credential = $request->user()->passkeys()->findOrFail($passkey);
        $request->validateWithBag('passkeyDeletion', ['password' => ['required', 'current_password:web']]);
        $credential->delete();

        return redirect()->to(route('account.edit').'#passkeys')->with('success', 'Passkey removed.');
    }

    private function verificationFailed(): never
    {
        throw ValidationException::withMessages(['passkey' => 'Unable to verify this passkey. Try again or sign in with your password.']);
    }
}
