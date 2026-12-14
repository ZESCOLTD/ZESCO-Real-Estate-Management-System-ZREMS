<?php

namespace App\Livewire\Configurations\WorkflowLookup;

use App\Services\WorkflowRoleLookup;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;
use PDOException;

class Index extends Component
{
    public $man_no = '';

    #[Locked]
    public string $manNumber = '';

    #[Locked]
    public ?array $employee = null;

    #[Locked]
    public array $assignments = [];

    #[Locked]
    public ?string $notice = null;

    public function boot(): void
    {
        Gate::authorize('configuration.manage');
    }

    public function clear(): void
    {
        $this->reset('man_no', 'manNumber', 'employee', 'assignments', 'notice');
        $this->resetValidation();
    }

    public function search(WorkflowRoleLookup $lookup): void
    {
        $this->reset('manNumber', 'employee', 'assignments', 'notice');
        $validated = $this->validate([
            'man_no' => ['required', 'string', 'max:30', 'regex:/\A[a-z0-9-]+\z/i'],
        ], [], ['man_no' => __('Man number')]);
        $this->man_no = $this->manNumber = strtoupper($validated['man_no']);

        try {
            $employees = $lookup->employees($this->manNumber);

            if ($employees->count() !== 1) {
                $this->notice = $employees->isEmpty()
                    ? __('No active employee was found for this Man Number.')
                    : __('Multiple active records match this Man Number. The position cannot be determined.');

                return;
            }

            $employee = $employees->first();
            $this->employee = ['name' => $employee->name, 'job_title' => $employee->job_title, 'functional_section' => $employee->functional_section];

            if ($employee->fsp_id === null) {
                $this->notice = __('No functional section position is recorded for this employee.');

                return;
            }

            $this->assignments = $lookup->assignments((string) $employee->fsp_id)->map(fn (object $assignment) => [
                'role_name' => $assignment->role_name,
                'position_id' => $assignment->position_id,
                'has_holder' => $assignment->holder_number !== null,
                'holder_name' => $assignment->holder_name,
                'holder_job_title' => $assignment->holder_job_title,
            ])->all();
        } catch (PDOException $exception) {
            $this->employee = null;
            Log::warning('Workflow role lookup could not read the HR reporting source.', ['code' => $exception->getCode()]);
            $this->notice = __('Workflow role lookup is unavailable. Please try again later or contact support.');
        }
    }

    public function render(): View
    {
        return view('livewire.configurations.workflow-lookup.index')->layout('layouts.master');
    }
}
