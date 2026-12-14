@inject('ui', 'App\Support\UiTypography')

@push('custom-styles')
    <link href="{{ asset('assets-dashboard/css/app-register.css') }}" rel="stylesheet">
@endpush

    <div class="app-register">
        <x-slot name="title">{{ $ui->label('Document types') }}</x-slot>
        <x-page-header
            :title="$ui->label('Document types')"
            :description="__('Browse the active document types available for attachments, including furniture quotations.')"
            :breadcrumbs="[['label' => $ui->label('Dashboard'), 'href' => route('dashboard')]]"
        />

        <section class="card app-register__surface" aria-labelledby="document-types-register">
            <div class="card-header app-register__toolbar">
                <h2 id="document-types-register">{{ $ui->label('Active document types') }}</h2>
                <form wire:submit="applySearch" class="app-register__filters">
                    <label class="sr-only" for="document-types-search">{{ $ui->label('Search document types') }}</label>
                    <input class="form-control" id="document-types-search" type="search" wire:model="search" maxlength="100"
                           placeholder="{{ $ui->label('Search name or description') }}">
                    <button class="btn app-register__button" type="submit">{{ $ui->label('Search') }}</button>
                    @if ($hasSearch)
                        <button class="btn app-register__button" type="button" wire:click="clearSearch">{{ $ui->label('Clear search') }}</button>
                    @endif
                </form>
            </div>
            @error('search') <p class="text-danger px-3 pt-2" role="alert">{{ $message }}</p> @enderror

            <div class="table-responsive">
                <table class="table table-hover mb-0 app-register__table" aria-labelledby="document-types-register">
                    <thead>
                        <tr>
                            <th scope="col">{{ $ui->label('Name') }}</th>
                            <th scope="col">{{ $ui->label('Description') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documentTypes as $documentType)
                            <tr>
                                <th scope="row">{{ $documentType->name }}</th>
                                <td>{{ $documentType->description ?? __('No description') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-4">
                                    {{ $hasSearch ? __('No document types match your search.') : __('No active document types are available.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer app-register__footer">
                <small class="text-muted">{{ trans_choice(':count document type|:count document types', $documentTypes->total()) }}</small>
                {{ $documentTypes->links('livewire::bootstrap') }}
            </div>
        </section>
    </div>
