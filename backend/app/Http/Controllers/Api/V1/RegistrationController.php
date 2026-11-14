<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\RegistrationResource;
use App\Models\Registration;
use App\Services\QrTokenService;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RegistrationController extends Controller
{
    /**
     * Mes inscriptions (les miennes et celles de mes enfants).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistrationResource::collection(
            Registration::where('user_id', $request->user()->id)
                ->whereNotIn('status', [RegistrationStatus::Draft, RegistrationStatus::Cancelled])
                ->with('race', 'participant', 'certificate', 'order')
                ->latest('id')->get(),
        );
    }

    /**
     * Une inscription, avec le dossard et le jeton de son QR code.
     */
    public function show(Registration $registration): RegistrationResource
    {
        Gate::authorize('view', $registration);

        return new RegistrationResource($registration->load('race', 'participant', 'certificate', 'order'));
    }

    /**
     * Envoyer le certificat médical (photo ou PDF, 5 Mo maximum).
     */
    public function uploadCertificate(Request $request, Registration $registration, RegistrationService $service): JsonResponse
    {
        Gate::authorize('update', $registration);

        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,pdf'],
            'health_data_consent' => ['accepted'],
        ]);

        abort_unless(in_array($registration->status, [RegistrationStatus::PendingPayment, RegistrationStatus::Paid], true), 409, __('order.certificate_locked'));

        $service->storeCertificate($registration, $request->file('file'));

        return (new RegistrationResource($registration->fresh(['race', 'participant', 'certificate', 'order'])))
            ->response()->setStatusCode(201);
    }

    /**
     * Retrait des dossards : un admin ou un bénévole habilité scanne le QR code pour marquer le kit comme remis.
     */
    public function scanBib(Request $request, QrTokenService $tokens): JsonResponse
    {
        abort_unless($request->user()->isAdmin() || $request->user()->can('scan bibs'), 403);

        $data = $request->validate(['token' => ['required', 'string']]);
        $ulid = $tokens->read($data['token'], 'bib');
        $registration = $ulid ? Registration::where('ulid', $ulid)->with('race', 'participant', 'certificate', 'order')->first() : null;

        if ($registration === null || ! $registration->isActive()) {
            return response()->json(['message' => __('order.bib_invalid')], 422);
        }
        if ($registration->kit_collected_at !== null) {
            return response()->json(['message' => __('order.kit_already_collected'), 'data' => new RegistrationResource($registration)], 409);
        }
        if ($registration->status !== RegistrationStatus::Confirmed) {
            return response()->json(['message' => __('order.bib_not_confirmed'), 'data' => new RegistrationResource($registration)], 409);
        }

        $registration->update(['kit_collected_at' => now(), 'kit_collected_by' => $request->user()->id]);

        return response()->json(['data' => new RegistrationResource($registration)]);
    }
}
