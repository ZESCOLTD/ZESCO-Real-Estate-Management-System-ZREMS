@inject('ui', 'App\Support\UiTypography')

<div class="app-register workflow-definitions">
    <x-slot name="title">{{ $ui->label('Workflow definitions') }}</x-slot>

    @push('custom-styles')
        <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
    @endpush

    <x-page-header
        :title="$ui->label('Workflow definitions')"
        :description="__('Configure workflows, ordered approval steps, and PHRIS role mappings.')"
        :breadcrumbs="[['label' => $ui->label('Dashboard'), 'href' => route('dashboard')]]"
    >
        <x-slot name="actions">
            @if ($this->canConfigure('create'))
                <button type="button" class="btn app-register__button app-register__button--primary"
                        wire:click="createWorkflow" wire:loading.attr="disabled" wire:target="createWorkflow, openWorkflow"
                        aria-haspopup="dialog" aria-controls="workflow-workspace">
                    <i class="fas fa-plus mr-1" aria-hidden="true"></i> {{ $ui->label('New workflow') }}
                </button>
            @endif
        </x-slot>
    </x-page-header>

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    <section class="card app-register__surface" aria-labelledby="workflow-register-title">
        <div class="card-header app-register__toolbar">
            <h2 id="workflow-register-title" tabindex="-1">{{ $ui->label('Workflow register') }}</h2>
            <div class="app-register__filters">
                <label class="app-register__search mb-0">
                    <span class="sr-only">{{ __('Search by workflow name or module') }}</span>
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" maxlength="255" placeholder="{{ __('Search workflows...') }}"
                           wire:model.live.debounce.350ms="search">
                </label>
                <span wire:loading wire:target="search, openWorkflow, createWorkflow" role="status">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span class="sr-only">{{ __('Loading workflows') }}</span>
                </span>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover app-register__table mb-0" aria-labelledby="workflow-register-title">
                <thead>
                    <tr>
                        @foreach (['Workflow', 'Module', 'Steps', 'Status', 'Created by', 'Created', 'Actions'] as $heading)
                            <th scope="col">{{ $ui->label($heading) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($workflows as $workflow)
                        <tr wire:key="workflow-row-{{ $workflow->id }}">
                            <th scope="row">
                                <span class="app-register__name">{{ $workflow->name }}</span>
                                @if ($workflow->description)
                                    <small class="d-block text-muted">{{ Str::limit($workflow->description, 90) }}</small>
                                @endif
                            </th>
                            <td>{{ $workflow->module }}</td>
                            <td>{{ $workflow->steps_count }}</td>
                            <td>
                                <span class="app-register__status @unless ($workflow->is_active) app-register__status--banned @endunless">
                                    {{ $ui->label($workflow->is_active ? 'Active' : 'Inactive') }}
                                </span>
                                @if ($workflow->is_default)
                                    <span class="badge badge-light border">{{ $ui->label('Default') }}</span>
                                @endif
                            </td>
                            <td>{{ $workflow->creator?->name ?? __('System') }}</td>
                            <td class="text-nowrap">{{ $workflow->created_at?->format('d M Y') }}</td>
                            <td>
                                <button type="button" class="btn btn-sm app-register__button text-nowrap"
                                        wire:click="openWorkflow({{ $workflow->id }})" wire:loading.attr="disabled" wire:target="openWorkflow, createWorkflow"
                                        aria-haspopup="dialog" aria-controls="workflow-workspace"
                                        aria-label="{{ __('Open workflow: :name', ['name' => $workflow->name]) }}">
                                    {{ $ui->label('Open workflow') }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                {{ filled($search) ? __('No workflows match your search.') : __('No workflow definitions have been created.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer app-register__footer">
            <small class="text-muted">{{ trans_choice(':count workflow|:count workflows', $workflows->total()) }}</small>
            @if ($workflows->hasPages())
                {{ $workflows->links() }}
            @endif
        </div>
    </section>

    @include('livewire.configurations.workflows.workflow-definitions.workspace')
</div>

@script
<script>
    const modal = $($wire.$el.querySelector('#workflow-workspace'));
    let trigger;

    $wire.$el.addEventListener('click', (event) => {
        const control = event.target.closest('[aria-controls="workflow-workspace"]');
        if (control) trigger = control;
    }, true);

    $wire.on('workflow-workspace-open', () => modal.modal('show'));
    $wire.on('workflow-workspace-close', () => modal.modal('hide'));
    $wire.on('workflow-step-editor-open', () => requestAnimationFrame(() => {
        const editor = $wire.$el.querySelector('#workflow-step-editor-title');
        editor?.focus();
    }));
    modal.on('shown.bs.modal', () => $wire.$el.querySelector('#workflow-workspace-title')?.focus());
    modal.on('hidden.bs.modal', () => {
        const fallback = $wire.$el.querySelector('[aria-controls="workflow-workspace"], #workflow-register-title');
        (trigger?.isConnected ? trigger : fallback)?.focus();
    });
    if (modal[0].dataset.openOnLoad === 'true') modal.modal('show');
</script>
@endscript
