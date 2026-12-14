@props(['title', 'description' => null, 'breadcrumbs' => []])

<header {{ $attributes->class('app-page-header') }}>
    <nav aria-label="{{ __('Breadcrumb') }}">
        <ol class="app-page-header__trail">
            @foreach ($breadcrumbs as $breadcrumb)
                <li>
                    <a href="{{ $breadcrumb['href'] }}">{{ $breadcrumb['label'] }}</a>
                </li>
            @endforeach
            <li><span aria-current="page">{{ $title }}</span></li>
        </ol>
    </nav>

    <div class="app-page-header__row">
        <div>
            <h1>{{ $title }}</h1>
            @if ($description)
                <p>{{ $description }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="app-page-header__actions">{{ $actions }}</div>
        @endisset
    </div>
</header>
