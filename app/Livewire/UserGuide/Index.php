<?php

namespace App\Livewire\UserGuide;

use App\Services\UserGuide;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url(as: 'q')]
    public $query = '';

    #[Url]
    public $topic = '';

    public function clearFilters(): void
    {
        $this->reset('query', 'topic');
    }

    public function render(): View
    {
        $guide = app(UserGuide::class);
        $topics = $guide->topics(auth()->user());
        $walkthroughs = $topics->whereNotNull('walkthrough')->map(fn (array $topic, string $key) => [
            ...$topic['walkthrough'],
            'url' => $guide->stepUrl($key, $topic['walkthrough']['steps'], 0),
        ]);

        $input = $this->query;
        $query = is_string($input) ? Str::substr(trim($input), 0, 120) : '';
        $words = preg_split('/\s+/', Str::lower($query), -1, PREG_SPLIT_NO_EMPTY);
        $topics = $topics->filter(fn (array $topic) => $topic['articles'] !== []);
        $filter = $this->topic;
        $selected = is_string($filter) && $topics->has($filter) ? $filter : '';

        $results = $topics
            ->filter(fn (array $topic, string $key) => $selected === '' || $key === $selected)
            ->map(function (array $topic) use ($words) {
                $topic['articles'] = array_filter($topic['articles'], fn (array $article) => Str::containsAll(
                    Str::lower(implode(' ', [$topic['title'], $article['title'], $article['summary'], ...$article['steps']])),
                    $words,
                ));

                return $topic;
            })
            ->filter(fn (array $topic) => $topic['articles'] !== []);

        return view('livewire.user-guide.index', [
            'topics' => $topics->map(fn (array $topic) => $topic['title']),
            'walkthroughs' => $walkthroughs,
            'results' => $results,
            'resultCount' => $results->sum(fn (array $topic) => count($topic['articles'])),
            'hasFilters' => $query !== '' || $selected !== '',
        ])->layout('layouts.master');
    }
}
