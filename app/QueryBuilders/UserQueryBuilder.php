<?php

namespace App\QueryBuilders;

use App\Models\Artist;
use App\Models\Ranking;
use App\Models\Review;
use App\Models\Tierlist;
use Illuminate\Database\Eloquent\Builder;

class UserQueryBuilder extends Builder
{
    /**
     * Only the columns the board shows, because the leaderboard caches these rows.
     */
    public function topCreators(int $limit = 10): static
    {
        return $this->newQuery()
            ->select(['users.id', 'users.name', 'users.avatar', 'users.spotify_id', 'users.is_pro', 'users.pro_since'])
            ->whereHas('rankings', fn (Builder $query) => $query->public()->completed())
            ->withCount(['rankings' => fn (Builder $query) => $query->public()->completed()])
            ->orderByDesc('rankings_count')
            ->orderBy('name')
            ->limit($limit);
    }

    /**
     * The people behind an artist's public rankings, tier lists and reviews, with only what an avatar needs.
     */
    public function forArtistPageContributors(Artist $artist, int $limit): static
    {
        return $this->newQuery()
            ->select(['users.id', 'users.name', 'users.avatar', 'users.spotify_id'])
            ->where(fn (Builder $query) => $query
                ->whereIn('users.id', Ranking::query()->forArtistPage($artist)->reorder()->select('user_id'))
                ->orWhereIn('users.id', Tierlist::query()->forArtistPage($artist)->reorder()->select('user_id'))
                ->orWhereIn('users.id', Review::query()->forArtistPage($artist)->reorder()->select('user_id')))
            ->orderBy('name')
            ->orderBy('id')
            ->limit($limit);
    }

    /**
     * The latest users by one of their dates, for the lists behind the admin dashboard's user stats.
     */
    public function forAdminPopover(string $dateColumn, int $limit): static
    {
        return $this->select(['users.id', 'users.name', 'users.avatar', 'users.created_at', 'users.deleted_at'])
            ->latest($dateColumn)
            ->latest('id')
            ->limit($limit);
    }

    public function forGrantPicker(string $search): static
    {
        return $this->whereAny(['name', 'email', 'spotify_id'], 'like', "%{$search}%")
            ->orderBy('name')
            ->limit(25);
    }

    public function wherePreviouslyDeleted(string $spotifyId): static
    {
        return $this->newQuery()
            ->withTrashed()
            ->where('spotify_id', $spotifyId)
            ->whereNotNull('deleted_at');
    }

    public function whereEmailBelongsToAnotherUser(string $email, int $userId): static
    {
        return $this->newQuery()
            ->withTrashed()
            ->where('email', $email)
            ->whereKeyNot($userId);
    }

    public function roundedUserCount(): int
    {
        return (int) (round($this->newQuery()->count() / 50) * 50);
    }
}
