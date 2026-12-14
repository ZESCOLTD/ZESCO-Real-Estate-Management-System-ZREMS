<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class UserGuide
{
    public function topics(User $user): Collection
    {
        $gate = Gate::forUser($user);
        $allowed = fn (array $item): bool => ! isset($item['ability']) || $gate->allows($item['ability']);

        return collect(config('user-guide'))
            ->filter($allowed)
            ->map(function (array $topic) use ($allowed) {
                $topic['articles'] = array_values(array_filter($topic['articles'], $allowed));

                if (isset($topic['walkthrough']) && ! $allowed($topic['walkthrough'])) {
                    unset($topic['walkthrough']);
                }

                return $topic;
            })
            ->filter(fn (array $topic) => $topic['articles'] !== [] || isset($topic['walkthrough']));
    }

    public function stepUrl(string $key, array $steps, int $index): string
    {
        return route($steps[$index]['route'], ['guide' => $key, 'guide_step' => $index + 1]);
    }

    public function activeStep(Request $request): ?array
    {
        $key = $request->query('guide');
        $number = $request->query('guide_step');
        $user = $request->user();

        if (! is_string($key) || ! is_string($number) || ! ctype_digit($number) || ! $user instanceof User) {
            return null;
        }

        $steps = $this->topics($user)->get($key)['walkthrough']['steps'] ?? [];
        $index = (int) $number - 1;
        $step = $steps[$index] ?? null;

        if ($step === null || ! $request->routeIs($step['route'])) {
            return null;
        }

        return [
            ...$step,
            'number' => $index + 1,
            'total' => count($steps),
            'previous' => $index > 0 ? $this->stepUrl($key, $steps, $index - 1) : null,
            'next' => isset($steps[$index + 1]) ? $this->stepUrl($key, $steps, $index + 1) : null,
        ];
    }
}
