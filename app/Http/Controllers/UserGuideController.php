<?php

namespace App\Http\Controllers;

use App\Services\UserGuide;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserGuideController extends Controller
{
    public function __invoke(Request $request, UserGuide $guide): View
    {
        $topics = $guide->topics($request->user());
        $walkthroughs = $topics->whereNotNull('walkthrough')->map(fn (array $topic, string $key) => [
            ...$topic['walkthrough'],
            'url' => $guide->stepUrl($key, $topic['walkthrough']['steps'], 0),
        ]);

        $input = $request->query('q');
        $query = is_string($input) ? Str::substr(trim($input), 0, 120) : '';
        $words = preg_split('/\s+/', Str::lower($query), -1, PREG_SPLIT_NO_EMPTY);
        $topics = $topics->filter(fn (array $topic) => $topic['articles'] !== []);
        $filter = $request->query('topic');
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

        return view('user-guide.index', [
            'topics' => $topics->map(fn (array $topic) => $topic['title']),
            'walkthroughs' => $walkthroughs,
            'results' => $results,
            'resultCount' => $results->sum(fn (array $topic) => count($topic['articles'])),
            'query' => $query,
            'selected' => $selected,
        ]);
    }
}
