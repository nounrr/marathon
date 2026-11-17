<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\RaceResource;
use App\Models\Edition;
use App\Models\PromoCode;
use App\Models\Race;
use App\Services\WaitlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class RaceController extends Controller
{
    /**
     * Édition en cours.
     *
     * @unauthenticated
     */
    public function currentEdition(): JsonResponse
    {
        $edition = Edition::current();
        abort_if($edition === null, 404);

        return response()->json(['data' => [
            'id' => $edition->ulid,
            'name' => $edition->name,
            'year' => $edition->year,
            'starts_on' => $edition->starts_on->toDateString(),
            'ends_on' => $edition->ends_on->toDateString(),
            'venue' => $edition->venue,
            'timezone' => $edition->timezone,
            'image_url' => $edition->image_path ? Storage::disk('public')->url($edition->image_path) : null,
        ]]);
    }

    /**
     * Courses de l'édition en cours, avec le prix actuel et les places restantes.
     *
     * @unauthenticated
     */
    public function index(): AnonymousResourceCollection
    {
        $edition = Edition::current();

        return RaceResource::collection(
            $edition ? $edition->races()->with('prices')->orderBy('starts_at')->orderByDesc('distance_m')->get() : collect(),
        );
    }

    /**
     * @unauthenticated
     */
    public function show(Race $race): RaceResource
    {
        return new RaceResource($race->load('prices'));
    }

    /**
     * S'inscrire sur la liste d'attente d'une course complète.
     */
    public function joinWaitlist(Request $request, Race $race, WaitlistService $waitlist): JsonResponse
    {
        $data = $request->validate(['participant_id' => ['required', 'string']]);
        $participant = $request->user()->participants()->where('ulid', $data['participant_id'])->first();
        abort_if($participant === null, 403);

        $entry = $waitlist->join($request->user(), $race, $participant);

        return response()->json(['data' => [
            'id' => $entry->ulid,
            'status' => $entry->status,
            'position' => $entry->position,
            'expires_at' => $entry->expires_at?->toIso8601String(),
        ]], $entry->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Vérifier un code promo avant de créer le panier.
     */
    public function checkPromo(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'race_ids' => ['nullable', 'array'],
            'race_ids.*' => ['string'],
        ]);

        $promo = PromoCode::where('code', strtoupper(trim($data['code'])))->first();
        $races = Race::whereIn('ulid', $data['race_ids'] ?? [])->get();
        $valid = $promo !== null && $promo->isUsable()
            && ($races->isEmpty() || $races->contains(fn (Race $race) => $promo->appliesTo($race)));

        if (! $valid) {
            return response()->json(['message' => __('order.promo_invalid'), 'errors' => ['code' => [__('order.promo_invalid')]]], 422);
        }

        return response()->json(['data' => [
            'code' => $promo->code,
            'type' => $promo->type,
            'value' => $promo->value,
            'race_ids' => $races->filter(fn (Race $race) => $promo->appliesTo($race))->pluck('ulid')->values(),
        ]]);
    }
}
