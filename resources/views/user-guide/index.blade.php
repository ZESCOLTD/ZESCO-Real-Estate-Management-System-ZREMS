@inject('ui', 'App\Support\UiTypography')

@push('custom-styles')
    <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
    <link href="{{ asset('assets-dashboard/css/user-guide.css') }}" rel="stylesheet">
@endpush

@component('layouts.master')
    <x-slot name="title">{{ $ui->label('User guide') }}</x-slot>

    <main class="app-register user-guide">
        <x-page-header
            :title="$ui->label('User guide')"
            description="Find step-by-step help and walkthroughs for the ZREMS features you can access."
            :breadcrumbs="[['label' => 'Dashboard', 'href' => route('dashboard')]]"
        />

        <section class="card app-register__surface" aria-labelledby="guide-articles-title">
            <div class="card-header app-register__toolbar">
                <h2 id="guide-articles-title">{{ $ui->label('Help articles') }}</h2>
            </div>
            <div class="card-body">
                <form class="user-guide__filters" method="get" action="{{ route('user-guide.index') }}"
                      role="search" aria-label="Search help articles">
                    <div>
                        <label for="guide-search">{{ $ui->label('Search articles') }}</label>
                        <input class="form-control" id="guide-search" name="q" type="search" maxlength="120"
                               value="{{ $query }}" placeholder="e.g. tenant verification">
                    </div>
                    <div>
                        <label for="guide-topic">Topic</label>
                        <select class="custom-select" id="guide-topic" name="topic">
                            <option value="">{{ $ui->label('All topics') }}</option>
                            @foreach ($topics as $key => $label)
                                <option value="{{ $key }}" @selected($selected === $key)>{{ $ui->label($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn app-register__button app-register__button--primary" type="submit">Search</button>
                    @if ($query !== '' || $selected !== '')
                        <a class="btn app-register__button" href="{{ route('user-guide.index') }}">{{ $ui->label('Clear filters') }}</a>
                    @endif
                </form>
                <p class="small text-muted mt-3 mb-0">
                    {{ $resultCount }} {{ Str::plural('article', $resultCount) }}
                </p>
            </div>
        </section>

        <div class="user-guide__layout">
            <div>
                @forelse ($results as $key => $topic)
                    <section class="card app-register__surface" aria-labelledby="guide-{{ $key }}">
                        <div class="card-header app-register__toolbar">
                            <h2 id="guide-{{ $key }}"><i class="fas {{ $topic['icon'] }} mr-1" aria-hidden="true"></i> {{ $ui->label($topic['title']) }}</h2>
                        </div>
                        @foreach ($topic['articles'] as $article)
                            <details class="user-guide__article" @if ($resultCount === 1) open @endif>
                                <summary>
                                    <span class="font-weight-bold">{{ $ui->label($article['title']) }}</span>
                                    <span class="user-guide__summary">{{ $article['summary'] }}</span>
                                </summary>
                                <div class="user-guide__steps">
                                    <ol>
                                        @foreach ($article['steps'] as $step)
                                            <li>{{ $step }}</li>
                                        @endforeach
                                    </ol>
                                    <a href="{{ route($article['route']) }}" aria-label="Open page: {{ $article['title'] }}">{{ $ui->label('Open page') }} <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></a>
                                </div>
                            </details>
                        @endforeach
                    </section>
                @empty
                    <section class="card app-register__surface card-body">
                        <h2 class="h5">{{ $ui->label('No articles found') }}</h2>
                        <p class="text-muted">Try a shorter search or choose a different topic.</p>
                        <a href="{{ route('user-guide.index') }}">{{ $ui->label('Browse all articles') }}</a>
                    </section>
                @endforelse
            </div>

            <section class="card app-register__surface" aria-labelledby="guide-walkthroughs-title">
                <div class="card-header app-register__toolbar">
                    <h2 id="guide-walkthroughs-title">{{ $ui->label('Interactive walkthroughs') }}</h2>
                </div>
                <div class="card-body">
                    <p class="text-muted">Find controls on live pages. Walkthroughs do not change records or settings.</p>
                    @foreach ($walkthroughs as $tour)
                        <div class="user-guide__tour">
                            <h3>{{ $ui->label($tour['title']) }}</h3>
                            <p>{{ $tour['summary'] }}</p>
                            <a class="btn btn-sm app-register__button" rel="nofollow" href="{{ $tour['url'] }}"
                               aria-label="Start walkthrough: {{ $tour['title'] }}">{{ $ui->label('Start walkthrough') }}</a>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </main>
@endcomponent
