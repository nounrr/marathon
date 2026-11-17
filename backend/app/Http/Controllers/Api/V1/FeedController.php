<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeedController extends Controller
{
    public function __construct(private readonly PostService $posts) {}

    /**
     * Fil d'accueil : actualités, annonce urgente active, pubs sponsors.
     *
     * @unauthenticated
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth('sanctum')->user();
        $feed = $this->posts->feed($user instanceof User ? $user : null, app()->getLocale());

        return response()->json(['data' => [
            'alert' => $feed['alert'] ? new PostResource($feed['alert']) : null,
            'items' => PostResource::collection($feed['items']),
            'banners' => $feed['banners']->map(fn ($posts) => PostResource::collection($posts)),
        ]]);
    }

    /**
     * Enregistrer une vue ou un clic (statistiques pour les sponsors).
     */
    public function event(Request $request, Post $post): JsonResponse
    {
        $data = $request->validate(['event' => ['required', Rule::in(['viewed', 'clicked'])]]);
        abort_unless($post->status === 'published' && $this->posts->isVisibleTo($post->load('targets'), $request->user(), app()->getLocale()), 404);

        $this->posts->recordEvent($post, $request->user(), $data['event']);

        return response()->json(status: 204);
    }
}
