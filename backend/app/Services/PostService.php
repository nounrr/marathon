<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Jobs\SendPushJob;
use App\Models\Post;
use App\Models\PostEvent;
use App\Models\Registration;
use App\Models\User;
use App\Models\VolunteerProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Publications : ciblage, programmation, envoi des notifications et statistiques.
 */
class PostService
{
    /** Ciblages « qui » (combinés par OU). Les autres (langue, pays) sont des filtres (ET). */
    private const SEGMENTS = ['all', 'race', 'parents', 'volunteers', 'group'];

    /** Catégorie de notification de chaque type de publication. */
    private const CATEGORIES = ['news' => 'marketing', 'sponsor' => 'marketing', 'reminder' => 'reminders', 'alert' => 'urgent'];

    /**
     * Comptes ciblés par une publication.
     *
     * @return Builder<User>
     */
    public function audience(Post $post): Builder
    {
        $targets = $post->targets()->get()->groupBy('target_type')->map->pluck('target_id');
        $segments = $targets->only(self::SEGMENTS);
        $active = [RegistrationStatus::Paid, RegistrationStatus::Confirmed];

        return User::query()->where('is_active', true)
            ->when($segments->isNotEmpty() && ! $segments->has('all'), fn (Builder $query) => $query->where(function (Builder $where) use ($segments, $active) {
                if ($segments->has('race')) {
                    $where->orWhereIn('id', Registration::whereIn('status', $active)
                        ->whereHas('race', fn ($race) => $race->whereIn('ulid', $segments['race']))->select('user_id'));
                }
                if ($segments->has('parents')) {
                    $where->orWhereIn('id', Registration::whereIn('status', $active)
                        ->whereHas('participant', fn ($participant) => $participant->where('is_self', false))->select('user_id'));
                }
                if ($segments->has('volunteers')) {
                    $where->orWhereIn('id', VolunteerProfile::whereIn('status', ['approved', 'assigned'])->select('user_id'));
                }
                if ($segments->has('group')) {
                    $where->orWhereIn('id', VolunteerProfile::whereHas('groups', fn ($group) => $group->whereIn('ulid', $segments['group']))->select('user_id'));
                }
            }))
            ->when($targets->has('locale'), fn (Builder $query) => $query->whereIn('locale', $targets['locale']))
            ->when($targets->has('country'), fn (Builder $query) => $query->whereIn('country', $targets['country']->map(fn ($code) => strtoupper((string) $code))));
    }

    public function recipientsCount(Post $post): int
    {
        return $this->audience($post)->count();
    }

    /**
     * Publie maintenant : visible dans l'app et, si demandé, envoyée en notification push.
     * Une annonce urgente est toujours envoyée en push prioritaire.
     */
    public function publish(Post $post): void
    {
        $ids = $this->audience($post)->pluck('id');

        $post->update([
            'status' => 'published',
            'published_at' => now(),
            'recipients_count' => $ids->count(),
        ]);

        if ($post->type !== 'alert' && ! $post->send_push) {
            return;
        }

        $content = [
            'titles' => $post->getTranslations('title'),
            'bodies' => array_map(fn ($body) => str(strip_tags((string) $body))->squish()->limit(140)->toString(), $post->getTranslations('body')),
        ];

        foreach ($ids->chunk(500) as $chunk) {
            SendPushJob::dispatch($chunk->values()->all(), $content, ['type' => 'post', 'post_id' => $post->ulid], self::CATEGORIES[$post->type], $post->id);
        }
    }

    /**
     * Tâche planifiée : publie les publications programmées et archive celles qui ont expiré.
     */
    public function publishDue(): int
    {
        Post::where('status', 'published')->whereNotNull('expires_at')->where('expires_at', '<=', now())->update(['status' => 'archived']);

        return Post::where('status', 'scheduled')->where('publish_at', '<=', now())->get()
            ->each(fn (Post $post) => $this->publish($post))->count();
    }

    /**
     * @param  list<int>  $userIds
     */
    public function recordDelivered(int $postId, array $userIds): void
    {
        PostEvent::insert(array_map(fn (int $userId) => [
            'post_id' => $postId, 'user_id' => $userId, 'event' => 'delivered', 'created_at' => now(),
        ], $userIds));
    }

    public function recordEvent(Post $post, ?User $user, string $event): void
    {
        // Une vue est comptée une seule fois par compte ; chaque clic est compté.
        if ($event === 'viewed' && $user && $post->events()->where('user_id', $user->id)->where('event', 'viewed')->exists()) {
            return;
        }

        $post->events()->create(['user_id' => $user?->id, 'event' => $event, 'created_at' => now()]);
    }

    public function isVisibleTo(Post $post, ?User $user, string $locale): bool
    {
        if ($user !== null) {
            return $this->audience($post)->whereKey($user->id)->exists();
        }

        // Visiteur non connecté : seulement les publications pour tout le monde.
        $targets = $post->targets->groupBy('target_type')->map->pluck('target_id');
        $segments = $targets->only(self::SEGMENTS);

        return ($segments->isEmpty() || $segments->has('all'))
            && ! $targets->has('country')
            && (! $targets->has('locale') || $targets['locale']->contains($locale));
    }

    /**
     * Fil d'accueil : annonce urgente active, actualités et pubs sponsors.
     * Au plus 2 pubs sponsors par écran.
     *
     * @return array{alert: Post|null, items: EloquentCollection<int, Post>, banners: Collection<array-key, EloquentCollection<int, Post>>}
     */
    public function feed(?User $user, string $locale): array
    {
        $visible = Post::where('status', 'published')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereIn('type', ['news', 'alert', 'sponsor'])
            ->with('targets')->orderByDesc('published_at')->limit(100)->get()
            ->filter(fn (Post $post) => $this->isVisibleTo($post, $user, $locale))->values();

        $sponsors = $visible->where('type', 'sponsor');
        $homeBanners = $sponsors->where('placement', 'banner')->where('banner_screen', 'home')->take(2);
        $cards = $sponsors->where('placement', 'feed')->take(2 - $homeBanners->count())->pluck('id');

        return [
            'alert' => $visible->firstWhere('type', 'alert'),
            'items' => $visible->filter(fn (Post $post) => $post->type === 'news' || $cards->contains($post->id))->take(30)->values(),
            'banners' => $sponsors->where('placement', 'banner')->groupBy('banner_screen')->map(fn ($posts) => $posts->take(2)->values()),
        ];
    }
}
