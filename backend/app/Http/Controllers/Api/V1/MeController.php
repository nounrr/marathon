<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MeController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => new UserResource($request->user())]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:160'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'locale' => ['sometimes', Rule::in(config('deuxmers.locales'))],
            'country' => ['sometimes', 'nullable', 'string', 'size:2'],
            'notification_prefs' => ['sometimes', 'array'],
            'notification_prefs.marketing' => ['boolean'],
            'notification_prefs.chat' => ['boolean'],
            'notification_prefs.reminders' => ['boolean'],
        ]);

        if (array_key_exists('phone', $data) && $data['phone'] !== $user->phone) {
            $user->phone_verified_at = null;
        }
        if (isset($data['notification_prefs'])) {
            $data['notification_prefs'] = array_merge($user->notificationPrefs(), $data['notification_prefs']);
        }

        $user->fill($data)->save();

        return response()->json(['data' => new UserResource($user)]);
    }

    /**
     * Supprimer le compte : les données sont anonymisées, les données comptables sont gardées.
     */
    public function destroy(Request $request, AccountDeletionService $service): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => __('auth.password')]);
        }

        $service->delete($request->user());

        return response()->json(status: 204);
    }
}
