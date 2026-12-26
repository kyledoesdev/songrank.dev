<?php

namespace App\Actions\Spotify\Concerns;

use App\Models\User;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

trait InteractsWithSpotifyApi
{
    private const int MAX_ATTEMPTS = 3;

    private const int MAX_SECONDS_WAITING = 10;

    private int $secondsWaited = 0;

    private bool $rateLimited = false;

    public function wasRateLimited(): bool
    {
        return $this->rateLimited;
    }

    /**
     * Waits out a short rate limit and throws on any failed response. The waiting budget is
     * shared by every request the action makes.
     *
     * @param  array<string, mixed>  $query
     */
    private function get(User $user, string $url, array $query = []): Response
    {
        try {
            return Http::withHeaders([
                'Authorization' => 'Bearer '.$user->external_token,
                'Content-Type' => 'application/json',
            ])
                ->connectTimeout(3)
                ->timeout(10)
                ->retry(
                    self::MAX_ATTEMPTS,
                    fn (int $attempt, RequestException $exception): int => $this->spendWait($exception) * 1000,
                    fn (Throwable $exception): bool => $this->canWaitOut($exception),
                )
                ->get($url, $query);
        } catch (RequestException $exception) {
            $this->rateLimited = $exception->response->tooManyRequests();

            throw $exception;
        }
    }

    private function canWaitOut(Throwable $exception): bool
    {
        return $exception instanceof RequestException
            && $exception->response->tooManyRequests()
            && $this->secondsWaited + $this->retryAfter($exception) <= self::MAX_SECONDS_WAITING;
    }

    private function spendWait(RequestException $exception): int
    {
        $seconds = $this->retryAfter($exception);
        $this->secondsWaited += $seconds;

        return $seconds;
    }

    private function retryAfter(RequestException $exception): int
    {
        return max(1, (int) $exception->response->header('Retry-After'));
    }
}
