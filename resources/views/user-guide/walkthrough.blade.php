@inject('ui', 'App\Support\UiTypography')

<div class="user-guide__spotlight" id="guide-spotlight" aria-hidden="true" hidden>
    <span data-shade="top"></span>
    <span data-shade="bottom"></span>
    <span data-shade="left"></span>
    <span data-shade="right"></span>
    <span class="user-guide__focus-ring"></span>
    <svg class="user-guide__arrow" width="100%" height="100%" focusable="false">
        <defs>
            <marker id="guide-arrowhead" markerWidth="11" markerHeight="11" refX="9" refY="5.5"
                    orient="auto" markerUnits="userSpaceOnUse">
                <path d="M 1 1 L 10 5.5 L 1 10 Z" />
            </marker>
        </defs>
        <line marker-end="url(#guide-arrowhead)" />
    </svg>
</div>
<aside class="app-register user-guide__walkthrough" id="guide-walkthrough"
       data-guide-target="{{ $step['target'] }}" aria-labelledby="guide-step-title"
       aria-describedby="guide-step-description" tabindex="-1">
    <p class="small text-muted mb-1">Walkthrough &middot; Step {{ $step['number'] }} of {{ $step['total'] }}</p>
    <h2 class="h5" id="guide-step-title">{{ $ui->label($step['title']) }}</h2>
    <p id="guide-step-description">{{ $step['body'] }}</p>
    <p class="small text-muted" data-guide-missing hidden>The spotlight is unavailable in the current view. You can still read the instructions or continue.</p>
    <div class="app-register__filters">
        @if ($step['previous'])
            <a class="btn btn-sm app-register__button" href="{{ $step['previous'] }}">Back</a>
        @endif
        <a class="btn btn-sm app-register__button app-register__button--primary"
           href="{{ $step['next'] ?? route('user-guide.index') }}">{{ $ui->label($step['next'] ? 'Next step' : 'Finish') }}</a>
        <a class="btn btn-sm app-register__button" href="{{ route($step['route']) }}">{{ $ui->label('Exit walkthrough') }}</a>
    </div>
</aside>
