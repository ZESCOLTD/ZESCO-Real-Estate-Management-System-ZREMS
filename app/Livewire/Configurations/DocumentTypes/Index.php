<?php

namespace App\Livewire\Configurations\DocumentTypes;

use App\Models\DocumentType;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public $search = '';

    public function boot(): void
    {
        Gate::authorize('configuration_document_types.view');
    }

    public function applySearch(): void
    {
        $this->validate(['search' => ['nullable', 'string', 'max:100']]);
        $this->resetPage();
    }

    public function clearSearch(): void
    {
        $this->reset('search');
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(): View
    {
        $search = is_string($this->search) ? Str::substr(trim($this->search), 0, 100) : '';
        $query = DocumentType::query()->orderBy('name')->orderBy('id');

        if ($search !== '') {
            $pattern = '%'.strtr(Str::lower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $documentTypes = $query->paginate(20, ['id', 'name', 'description']);

        return view('livewire.configurations.document-types.index', ['documentTypes' => $documentTypes, 'hasSearch' => $search !== ''])
            ->layout('layouts.master');
    }
}
