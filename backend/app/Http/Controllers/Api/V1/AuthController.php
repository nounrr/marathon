<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly OtpService $otp) {}

    /**
     * Créer un compte.
     *
     * @unauthenticated
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => trim($data['first_name'].' '.$data['last_name']),
                'email' => strtolower($data['email']),
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'locale' => $data['locale'] ?? app()->getLocale(),
                'country' => isset($data['country']) ? strtoupper($data['country']) : null,
                'terms_accepted_at' => now(),
                'notification_prefs' => ['marketing' => (bool) ($data['marketing'] ?? false), 'chat' => true, 'reminders' => true],
            ]);
            $user->assignRole(Role::Runner->value);
            $user->participants()->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'is_self' => true,
            ]);

            return $user;
        });

        $this->otp->send($user->email, 'email', 'verify', $user->locale);

        return $this->tokenResponse($user, 201);
    }

    /**
     * Se connecter par email et mot de passe.
     *
     * @unauthenticated
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => __('app.account_disabled')]);
        }

        return $this->tokenResponse($user, 200, $data['device_name'] ?? 'mobile');
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(status: 204);
    }

    /**
     * Envoyer un code à 6 chiffres pour vérifier l'email ou le téléphone du compte.
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['channel' => ['required', Rule::in(['email', 'phone'])]]);
        $user = $request->user();
        $identifier = $data['channel'] === 'email' ? $user->email : $user->phone;

        if (! $identifier) {
            throw ValidationException::withMessages(['channel' => __('app.phone_missing')]);
        }

        $this->otp->send($identifier, $data['channel'], 'verify', $user->locale);

        return response()->json(['message' => __('app.otp_sent')]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(['email', 'phone'])],
            'code' => ['required', 'digits:6'],
        ]);
        $user = $request->user();
        $identifier = $data['channel'] === 'email' ? $user->email : $user->phone;

        if (! $identifier || ! $this->otp->verify($identifier, 'verify', $data['code'])) {
            throw ValidationException::withMessages(['code' => __('app.otp_invalid')]);
        }

        $user->forceFill([$data['channel'].'_verified_at' => now()])->save();

        return response()->json(['data' => new UserResource($user)]);
    }

    /**
     * Mot de passe oublié : envoie un code par email (réponse identique que le compte existe ou non).
     *
     * @unauthenticated
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', strtolower($data['email']))->first();

        if ($user) {
            $this->otp->send($user->email, 'email', 'password_reset', $user->locale);
        }

        return response()->json(['message' => __('app.otp_sent')]);
    }

    /**
     * @unauthenticated
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', Password::min(8)],
        ]);
        $email = strtolower($data['email']);
        $user = User::where('email', $email)->first();

        if (! $user || ! $this->otp->verify($email, 'password_reset', $data['code'])) {
            throw ValidationException::withMessages(['code' => __('app.otp_invalid')]);
        }

        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();

        return response()->json(['message' => __('app.password_reset')]);
    }

    private function tokenResponse(User $user, int $status, string $device = 'mobile'): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'data' => new UserResource($user),
        ], $status);
    }
}
