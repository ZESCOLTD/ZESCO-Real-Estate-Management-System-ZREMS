<?php

namespace App\Livewire\TenantRegister;

use App\Models\TenantOnboardingApplication;
use App\Models\TenantRegister as TenantRecord;
use App\Services\PhrisEmployeeLookup;
use App\Services\TenantHistoryRecorder;
use App\Services\TenantOnboardingWorkflowService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Onboarding extends Component
{
    use WithFileUploads;

    public ?int $applicationId = null;
    public int $currentStep = 1;
    public array $supportingDocuments = [];
    public string $supportingDocumentType = 'Supporting document';
    public string $supportingDocumentExpiry = '';
    public string $employeeLookupMessage = '';
    public string $employeeLookupStatus = '';

    #[Locked]
    public array $phrisFilledFields = [];

    #[Locked]
    public bool $employeeLookupComplete = false;

    #[Locked]
    public bool $hasSavedEmployeeDetails = false;

    #[Locked]
    public bool $onboardingStarted = false;

    public array $form = [
        'tenant_type' => '',
        'applicant_name' => '',
        'identity_reference' => '',
        'man_no' => '',
        'employer' => '',
        'organization_registration_no' => '',
        'contact_person' => '',
        'phone' => '',
        'email' => '',
        'physical_address' => '',
        'postal_address' => '',
        'station_location' => '',
        'category' => '',
        'location_code' => '',
        'requested_unit_reference' => '',
        'occupants_count' => '',
        'requested_move_in_date' => '',
        'declaration_confirmed' => false,
    ];

    public function mount(?TenantOnboardingApplication $application = null): void
    {
        if ($application?->exists) {
            $this->applicationId = $application->id;
            $this->authorizeApplication($application);
            $this->onboardingStarted = true;
            foreach (array_keys($this->form) as $field) {
                $this->form[$field] = $application->{$field} ?? '';
            }
            $this->hasSavedEmployeeDetails = $application->tenant_type === 'zesco_employee'
                && filled($application->man_no)
                && filled($application->applicant_name);
        } else {
            $this->authorize('tenant_register.view');
        }
    }

    public function startNewTenant(): void
    {
        $this->authorizeCurrentForm();
        $this->onboardingStarted = true;
    }

    public function backToTenantChoice(): void
    {
        $this->authorizeCurrentForm();
        if ($this->applicationId === null) {
            $this->onboardingStarted = false;
            $this->currentStep = 1;
        }
    }

    public function nextStep(): void
    {
        $this->authorizeCurrentForm();
        abort_unless($this->onboardingStarted, 403);
        if (! $this->canEditApplicantDetails()) {
            $this->addError('form.tenant_type', $this->form['tenant_type'] === 'zesco_employee'
                ? 'Look up the employee before continuing.'
                : 'Select an applicant type before continuing.');

            return;
        }
        $this->validate($this->rulesForStep($this->currentStep));
        $this->currentStep = min(5, $this->currentStep + 1);
    }

    public function updatedForm(mixed $value, string $key): void
    {
        if ($key === 'station_location') {
            $this->form['category'] = '';
            $this->form['requested_unit_reference'] = '';
        } elseif ($key === 'category') {
            $this->form['requested_unit_reference'] = '';
        }

        if (in_array($key, ['man_no', 'tenant_type'], true)) {
            foreach ($this->phrisFilledFields as $field => $filledValue) {
                if (($this->form[$field] ?? null) === $filledValue) {
                    $this->form[$field] = '';
                }
            }
            $this->phrisFilledFields = [];
            $this->employeeLookupComplete = false;
            $this->hasSavedEmployeeDetails = false;
            $this->employeeLookupMessage = '';
            $this->employeeLookupStatus = '';
        }
    }

    public function lookupEmployee(PhrisEmployeeLookup $lookup): void
    {
        $this->authorizeCurrentForm();
        abort_unless($this->onboardingStarted, 403);
        $this->resetErrorBag('form.man_no');
        $this->resetErrorBag('form.tenant_type');
        $this->employeeLookupComplete = false;
        $this->employeeLookupMessage = '';
        $this->employeeLookupStatus = '';

        if ($this->form['tenant_type'] !== 'zesco_employee') {
            $this->addError('form.tenant_type', 'Select ZESCO employee before looking up an employee.');

            return;
        }

        $this->validate(['form.man_no' => ['required', 'string', 'max:80']]);
        $manNumber = Str::upper(trim($this->form['man_no']));
        if ($manNumber === '') {
            $this->addError('form.man_no', 'Enter a Man Number to look up the employee.');

            return;
        }

        try {
            $employee = $lookup->find($manNumber);
        } catch (\Throwable $exception) {
            Log::warning('Tenant onboarding PHRIS lookup failed.', ['exception_type' => $exception::class]);
            $this->employeeLookupStatus = 'warning';
            $this->employeeLookupMessage = 'PHRIS is unavailable. Try again later before continuing.';

            return;
        }

        if ($employee === null) {
            $this->employeeLookupStatus = 'warning';
            $this->employeeLookupMessage = 'No employee was found for this Man Number. Check the number and try again.';

            return;
        }

        $this->form['man_no'] = $manNumber;
        $previouslyFilledFields = $this->phrisFilledFields;
        $this->phrisFilledFields = [];
        foreach (['applicant_name', 'email', 'phone', 'employer'] as $field) {
            $value = trim((string) ($employee[$field] ?? ''));
            if (blank($this->form[$field]) && $value !== '') {
                $this->form[$field] = $value;
                $this->phrisFilledFields[$field] = $value;
            } elseif (isset($previouslyFilledFields[$field]) && $this->form[$field] === $previouslyFilledFields[$field]) {
                $this->phrisFilledFields[$field] = $previouslyFilledFields[$field];
            }
        }

        $this->employeeLookupStatus = 'success';
        $this->employeeLookupComplete = true;
        $this->employeeLookupMessage = 'Employee found. Available details were filled in; please review them and complete any missing contact and housing details.';
    }

    public function canEditApplicantDetails(): bool
    {
        return in_array($this->form['tenant_type'], ['zesco_employee', 'organization', 'individual'], true)
            && ($this->form['tenant_type'] !== 'zesco_employee' || $this->employeeLookupComplete || $this->hasSavedEmployeeDetails);
    }

    public function previousStep(): void
    {
        $this->authorizeCurrentForm();
        $this->currentStep = max(1, $this->currentStep - 1);
    }

    public function backToApplications(): void
    {
        $this->authorize('tenant_register.view');
        $this->redirectRoute('tenant-register.onboarding');
    }

    public function saveDraft(): void
    {
        $this->authorizeCurrentForm();
        abort_unless($this->onboardingStarted, 403);
        $application = $this->persist();

        session()->flash('success', 'Draft saved. You can return to it before submitting.');

        $this->redirectRoute('tenant-register.onboarding');
    }

    public function submitForVerification(): void
    {
        $this->authorizeCurrentForm();
        abort_unless($this->onboardingStarted, 403);
        if (! $this->canEditApplicantDetails()) {
            $this->addError('form.tenant_type', 'Select an applicant type and look up the employee if applicable before submitting.');

            return;
        }
        $this->validate($this->submissionRules());
        $application = $this->persist();
        app(TenantOnboardingWorkflowService::class)->submit($application);
        $application->refresh();

        session()->flash('success', "Application {$application->reference_no} submitted for verification.");

        $this->redirectRoute('tenant-register.onboarding');
    }

    public function render()
    {
        $application = $this->authorizeCurrentForm();
        $application?->load('documents');

        return view('livewire.tenant-register.onboarding', [
            'application' => $application,
            'stationOptions' => $this->currentStep === 3 ? $this->stationOptions() : collect(),
            'categoryOptions' => $this->currentStep === 3 ? $this->categoryOptions() : collect(),
            'unitOptions' => $this->currentStep === 3 ? $this->housingUnits() : collect(),
        ])->layout('layouts.master', ['title' => 'My Tenant Applications']);
    }

    private function stationOptions(): Collection
    {
        return TenantRecord::query()
            ->whereNotNull('station_location')
            ->distinct()
            ->orderBy('station_location')
            ->pluck('station_location');
    }

    private function categoryOptions(): Collection
    {
        if (blank($this->form['station_location'])) {
            return collect();
        }

        return TenantRecord::query()
            ->where('station_location', $this->form['station_location'])
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    private function housingUnits(): Collection
    {
        if (blank($this->form['station_location']) || blank($this->form['category'])) {
            return collect();
        }

        // The same unit can appear in both the existing and external registers.
        return TenantRecord::query()
            ->where('station_location', $this->form['station_location'])
            ->where('category', $this->form['category'])
            ->whereNotNull('physical_address')
            ->get(['location', 'physical_address', 'bedrooms', 'condition'])
            ->groupBy(fn (TenantRecord $record) => trim((string) $record->physical_address))
            ->map(fn (Collection $records, $reference) => [
                'reference' => (string) $reference,
                'location' => $records->pluck('location')->filter()->first(),
                'bedrooms' => $records->pluck('bedrooms')->filter()->first(),
                'dilapidated' => $records->contains(
                    fn (TenantRecord $record) => strcasecmp(trim((string) $record->condition), 'Dilapidated') === 0
                ),
            ])
            ->sortBy('reference', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function authorizeCurrentForm(): ?TenantOnboardingApplication
    {
        if (! $this->applicationId) {
            $this->authorize('tenant_register.create');

            return null;
        }

        $application = TenantOnboardingApplication::query()->findOrFail($this->applicationId);
        $this->authorizeApplication($application);

        return $application;
    }

    private function authorizeApplication(TenantOnboardingApplication $application): void
    {
        abort_unless(in_array($application->status, ['Draft', 'Returned for Correction'], true), 403);

        if ((int) $application->created_by === (int) auth()->id()) {
            $this->authorize('tenant_register.create');

            return;
        }

        $this->authorize('tenant_register.update');
    }

    private function persist(): TenantOnboardingApplication
    {
        $this->validate([
            'supportingDocuments' => ['nullable', 'array', 'max:10'],
            'supportingDocuments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'supportingDocumentType' => ['required', 'string', 'max:255'],
            'supportingDocumentExpiry' => ['nullable', 'date'],
        ]);

        $application = $this->applicationId
            ? TenantOnboardingApplication::query()
                ->whereKey($this->applicationId)
                ->whereIn('status', ['Draft', 'Returned for Correction'])
                ->firstOrFail()
            : new TenantOnboardingApplication();

        $isNew = ! $application->exists;
        $application->fill($this->form);
        $changedFields = array_keys($application->getDirty());
        $application->created_by ??= auth()->id();
        $application->status ??= 'Draft';
        $application->save();

        app(TenantHistoryRecorder::class)->record(
            $application,
            $isNew ? 'application_draft_created' : 'application_draft_updated',
            $isNew ? 'Tenant onboarding draft created.' : 'Tenant onboarding draft updated.',
            ['changed_fields' => $changedFields]
        );

        foreach ($this->supportingDocuments as $file) {
            $path = $file->store('tenant-onboarding/' . $application->reference_no, 'private');

            if ($path) {
                $document = $application->documents()->create([
                    'document_type' => $this->supportingDocumentType,
                    'original_name' => $file->getClientOriginalName(),
                    'storage_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'review_status' => 'Not Reviewed',
                    'expires_at' => $this->supportingDocumentExpiry ?: null,
                    'uploaded_by' => auth()->id(),
                    'uploaded_at' => now(),
                ]);

                app(TenantHistoryRecorder::class)->record(
                    $application,
                    'document_uploaded',
                    'A supporting document was uploaded.',
                    ['document_id' => $document->id, 'document_type' => $document->document_type]
                );
            }
        }

        $this->supportingDocuments = [];
        $this->supportingDocumentExpiry = '';
        $this->applicationId = $application->id;

        return $application->fresh();
    }

    private function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => [
                'form.tenant_type' => ['required', 'in:zesco_employee,organization,individual'],
                'form.applicant_name' => ['required', 'string', 'max:255'],
                'form.man_no' => ['nullable', 'required_if:form.tenant_type,zesco_employee', 'string', 'max:80'],
                'form.organization_registration_no' => ['nullable', 'string', 'max:100'],
                'form.contact_person' => ['nullable', 'required_if:form.tenant_type,organization', 'string', 'max:255'],
                'form.identity_reference' => ['nullable', 'string', 'max:120'],
                'form.employer' => ['nullable', 'string', 'max:255'],
            ],
            2 => [
                'form.phone' => ['required', 'string', 'max:60'],
                'form.email' => ['nullable', 'email', 'max:255'],
                'form.physical_address' => ['required', 'string', 'max:2000'],
                'form.postal_address' => ['nullable', 'string', 'max:2000'],
            ],
            3 => [
                'form.station_location' => ['required', 'string', 'max:255', Rule::in($this->stationOptions()->all())],
                'form.category' => ['required', 'string', 'max:255', Rule::in($this->categoryOptions()->all())],
                'form.location_code' => ['nullable', 'string', 'max:120'],
                'form.requested_unit_reference' => ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                    $unit = $this->housingUnits()->firstWhere('reference', $value);
                    if ($unit === null) {
                        $fail('Select a unit from the list.');
                    } elseif ($unit['dilapidated']) {
                        $fail('This unit is dilapidated and cannot be requested.');
                    }
                }],
                'form.occupants_count' => ['nullable', 'integer', 'min:1', 'max:100'],
                'form.requested_move_in_date' => ['nullable', 'date'],
            ],
            4 => [
                'supportingDocuments' => ['nullable', 'array', 'max:10'],
                'supportingDocuments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            ],
            default => [],
        };
    }

    private function submissionRules(): array
    {
        return [
            ...$this->rulesForStep(1),
            ...$this->rulesForStep(2),
            ...$this->rulesForStep(3),
            ...$this->rulesForStep(4),
            'form.declaration_confirmed' => ['accepted'],
        ];
    }
}