<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'type' => $this->type,
            // Si la langue de l'utilisateur manque, le français est affiché.
            'title' => $this->title,
            'body' => $this->body,
            'image_url' => $this->image_path ? Storage::disk('public')->url($this->image_path) : null,
            'video_url' => $this->video_url,
            'link' => $this->link,
            'promo_code' => $this->promo_code,
            'sponsor_name' => $this->sponsor_name,
            'placement' => $this->placement,
            'published_at' => $this->published_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
