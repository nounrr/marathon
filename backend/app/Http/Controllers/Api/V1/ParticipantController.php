<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParticipantRequest;
use App\Http\Resources\ParticipantResource;
use App\Models\Participant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ParticipantController extends Controller
{
    /**
     * Moi et mes enfants.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return ParticipantResource::collection(
            $request->user()->participants()->orderByDesc('is_self')->orderBy('id')->get(),
        );
    }

    /**
     * Ajouter un enfant.
     */
    public function store(ParticipantRequest $request): JsonResponse
    {
        $participant = $request->user()->participants()->create($request->validated() + ['is_self' => false]);

        return (new ParticipantResource($participant))->response()->setStatusCode(201);
    }

    public function update(ParticipantRequest $request, Participant $participant): ParticipantResource
    {
        abort_unless($participant->user_id === $request->user()->id, 403);

        $participant->update($request->validated());

        return new ParticipantResource($participant);
    }
}
