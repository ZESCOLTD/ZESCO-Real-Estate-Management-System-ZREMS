<?php

namespace App\Livewire\TenantRegister;

use App\Jobs\ProcessTenantRegisterImportJob;
use App\Models\ImportError;
use App\Models\ImportJob;
use App\Models\TenantRegister;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Import extends Component
{
    use HasRegisterContext;
    use WithFileUploads;

    public $file;
    #[Locked]
    public ?int $jobId = null;

    public function mount(string $registerType = TenantRegister::EXISTING): void
    {
        $this->authorize('tenant_register.create');
        $this->setRegisterContext($registerType);
    }

    public function processImport(): void
    {
        $this->authorize('tenant_register.create');
        $validated = $this->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:51200']]);
        $path = $validated['file']->store('tenant-register-imports');
        $job = ImportJob::create([
            'file_path' => $path,
            'status' => 'pending',
            'total_rows' => 0,
            'processed_rows' => 0,
            'failed_rows' => 0,
        ]);

        $this->jobId = $job->id;
        ProcessTenantRegisterImportJob::dispatch($job->id, $this->registerType);
        $this->reset('file');
    }

    public function getJobProperty(): ?ImportJob
    {
        return $this->jobId ? ImportJob::find($this->jobId) : null;
    }

    public function getErrorsProperty()
    {
        return $this->jobId
            ? ImportError::query()->where('import_job_id', $this->jobId)->orderBy('id')->get()
            : collect();
    }

    public function render()
    {
        $this->authorize('tenant_register.create');
        return view('livewire.tenant-register.import')
            ->layout('layouts.master', ['title' => 'Import ' . $this->registerTitle()]);
    }
}