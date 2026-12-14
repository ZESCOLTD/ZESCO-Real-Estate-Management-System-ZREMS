<?php

namespace Tests\Feature;

use App\Livewire\TenantRegister\Onboarding;
use App\Models\TenantOnboardingApplication;
use App\Models\User;
use App\Services\PhrisEmployeeLookup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class TenantOnboardingApplicantTypeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.tenant_onboarding_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
            'database.default' => 'tenant_onboarding_test',
            'database.connections.phris_connection' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        DB::purge('tenant_onboarding_test');
        DB::purge('phris_connection');

        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        (require database_path('migrations/2026_03_22_081542_create_permission_tables.php'))->up();

        Schema::create('tenant_registers', function (Blueprint $table): void {
            $table->id();
            $table->string('station_location')->nullable();
            $table->string('category')->nullable();
            $table->string('location')->nullable();
            $table->string('physical_address')->nullable();
            $table->integer('bedrooms')->nullable();
            $table->string('condition')->nullable();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_10_28_090000_create_tenant_onboarding_applications_table.php'))->up();
        (require database_path('migrations/2026_10_28_110000_create_tenant_documents_and_history_tables.php'))->up();
        Schema::connection('phris_connection')->create('ipa_phris_view', function (Blueprint $table): void {
            $table->string('con_per_no');
            $table->string('name')->nullable();
            $table->string('staff_email')->nullable();
            $table->string('mobile_no')->nullable();
            $table->string('bu_name')->nullable();
        });

        Gate::before(fn () => true);
        $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Test User']));
    }

    public function test_applicant_type_updates_visible_fields_and_individual_identity_appears_in_review(): void
    {
        Livewire::test(Onboarding::class)
            ->call('startNewTenant')
            ->assertSeeHtml('wire:model.live="form.tenant_type"')
            ->assertDontSee('NRC / Passport number')
            ->set('form.tenant_type', 'zesco_employee')
            ->assertSee('Man No.')
            ->assertDontSee('NRC / Passport number')
            ->set('form.tenant_type', 'organization')
            ->assertSee('Organization registration number')
            ->assertDontSee('Man No.')
            ->set('form.tenant_type', 'individual')
            ->assertSee('NRC / Passport number')
            ->assertDontSee('Organization registration number')
            ->set('form.identity_reference', '1234567/12/1')
            ->set('currentStep', 5)
            ->assertSee('NRC / Passport number')
            ->assertSee('1234567/12/1');
    }

    public function test_phris_lookup_populates_available_details_without_overwriting_manual_values(): void
    {
        DB::connection('phris_connection')->table('ipa_phris_view')->insert([
            'con_per_no' => 'M123', 'name' => 'Jane Employee', 'staff_email' => 'jane@example.test',
            'mobile_no' => '0970000000', 'bu_name' => 'Lusaka Business Unit',
        ]);

        Livewire::test(Onboarding::class)
            ->call('startNewTenant')
            ->set('form.tenant_type', 'zesco_employee')
            ->set('form.man_no', ' m123 ')
            ->set('form.email', 'manual@example.test')
            ->set('form.station_location', 'Requested location')
            ->call('lookupEmployee')
            ->assertHasNoErrors()
            ->assertSet('form.man_no', 'M123')
            ->assertSet('form.applicant_name', 'Jane Employee')
            ->assertSet('form.phone', '0970000000')
            ->assertSet('form.employer', 'Lusaka Business Unit')
            ->assertSet('form.email', 'manual@example.test')
            ->assertSet('form.station_location', 'Requested location')
            ->assertSee('Employee found')
            ->call('lookupEmployee')
            ->set('form.man_no', 'M456')
            ->assertSet('form.applicant_name', '')
            ->assertSet('form.phone', '')
            ->assertSet('form.email', 'manual@example.test');
    }

    public function test_lookup_handles_empty_missing_and_unavailable_phris_without_destroying_form_data(): void
    {
        Livewire::test(Onboarding::class)
            ->call('startNewTenant')
            ->set('form.tenant_type', 'zesco_employee')
            ->call('lookupEmployee')
            ->assertHasErrors(['form.man_no' => 'required'])
            ->set('form.man_no', 'UNKNOWN')
            ->set('form.applicant_name', 'Manually entered')
            ->call('lookupEmployee')
            ->assertSee('No employee was found')
            ->assertSet('form.applicant_name', 'Manually entered');

        $this->mock(PhrisEmployeeLookup::class)->shouldReceive('find')->once()->andThrow(new \RuntimeException('Unavailable'));
        Livewire::test(Onboarding::class)
            ->call('startNewTenant')
            ->set('form.tenant_type', 'zesco_employee')
            ->set('form.man_no', 'M123')
            ->set('form.applicant_name', 'Manually entered')
            ->call('lookupEmployee')
            ->assertSee('PHRIS is unavailable')
            ->assertSet('form.applicant_name', 'Manually entered');
    }

    public function test_lookup_does_not_run_for_non_employee_applicants(): void
    {
        $this->mock(PhrisEmployeeLookup::class)->shouldNotReceive('find');
        Livewire::test(Onboarding::class)
            ->call('startNewTenant')
            ->set('form.tenant_type', 'individual')
            ->set('form.man_no', 'M123')
            ->call('lookupEmployee')
            ->assertHasErrors(['form.tenant_type']);
    }

    public function test_fields_are_disabled_until_type_selection_and_employee_lookup(): void
    {
        DB::connection('phris_connection')->table('ipa_phris_view')->insert([
            'con_per_no' => 'M123', 'name' => 'Jane Employee', 'staff_email' => null,
            'mobile_no' => null, 'bu_name' => null,
        ]);

        $disabledName = 'wire:model="form.applicant_name" autocomplete="name" disabled';
        $disabledEmployer = 'wire:model="form.employer" disabled';

        Livewire::test(Onboarding::class)
            ->call('startNewTenant')
            ->assertSeeHtml($disabledName)
            ->call('nextStep')->assertHasErrors(['form.tenant_type'])
            ->set('form.tenant_type', 'individual')
            ->assertDontSeeHtml($disabledName)
            ->set('form.tenant_type', 'zesco_employee')
            ->assertSeeHtml($disabledName)
            ->assertSeeHtml($disabledEmployer)
            ->call('nextStep')->assertHasErrors(['form.tenant_type'])
            ->set('form.man_no', 'M123')
            ->call('lookupEmployee')
            ->assertSet('employeeLookupComplete', true)
            ->assertDontSeeHtml($disabledName)
            ->assertDontSeeHtml($disabledEmployer)
            ->set('form.man_no', 'M456')
            ->assertSet('employeeLookupComplete', false)
            ->assertSeeHtml($disabledName);
    }

    public function test_new_application_starts_with_tenant_choice_and_previous_tenant_is_disabled(): void
    {
        Livewire::test(Onboarding::class)
            ->assertSee('Choose a tenant')
            ->assertSee('New tenant')
            ->assertSeeHtml('class="btn btn-outline-secondary" disabled>Previous tenant')
            ->assertDontSee('Tenant information')
            ->call('startNewTenant')
            ->assertSee('Tenant information')
            ->set('form.applicant_name', 'Test applicant')
            ->call('backToTenantChoice')
            ->assertSee('Choose a tenant')
            ->call('startNewTenant')
            ->assertSet('form.applicant_name', 'Test applicant');
    }

    public function test_existing_draft_opens_directly_in_wizard(): void
    {
        $application = TenantOnboardingApplication::create([
            'tenant_type' => 'individual', 'applicant_name' => 'Existing draft',
            'status' => 'Draft',
        ]);

        Livewire::test(Onboarding::class, ['application' => $application])
            ->assertSet('onboardingStarted', true)
            ->assertSee('Tenant information')
            ->assertDontSee('Choose a tenant')
            ->assertSet('form.applicant_name', 'Existing draft');
    }

    public function test_new_tenant_must_be_selected_before_saving_or_searching(): void
    {
        Livewire::test(Onboarding::class)->call('saveDraft')->assertForbidden();
        Livewire::test(Onboarding::class)->call('lookupEmployee')->assertForbidden();
        $this->assertDatabaseCount('tenant_onboarding_applications', 0);
    }

    public function test_saved_employee_details_unlock_draft_and_returned_applications_without_lookup(): void
    {
        $this->mock(PhrisEmployeeLookup::class)->shouldNotReceive('find');

        foreach (['Draft', 'Returned for Correction'] as $status) {
            $application = TenantOnboardingApplication::create([
                'tenant_type' => 'zesco_employee', 'man_no' => '12345',
                'applicant_name' => 'Saved Employee', 'status' => $status,
            ]);

            Livewire::test(Onboarding::class, ['application' => $application])
                ->assertSet('employeeLookupComplete', false)
                ->assertSet('hasSavedEmployeeDetails', true)
                ->assertDontSeeHtml('wire:model="form.applicant_name" autocomplete="name" disabled')
                ->call('nextStep')->assertHasNoErrors()->assertSet('currentStep', 2)
                ->call('previousStep')
                ->set('form.man_no', '54321')
                ->assertSet('hasSavedEmployeeDetails', false)
                ->assertSeeHtml('wire:model="form.applicant_name" autocomplete="name" disabled')
                ->call('nextStep')->assertHasErrors(['form.tenant_type']);
        }
    }

    public function test_incomplete_employee_draft_still_requires_lookup(): void
    {
        $application = TenantOnboardingApplication::create([
            'tenant_type' => 'zesco_employee', 'man_no' => '12345', 'status' => 'Draft',
        ]);

        Livewire::test(Onboarding::class, ['application' => $application])
            ->assertSet('hasSavedEmployeeDetails', false)
            ->assertSeeHtml('wire:model="form.applicant_name" autocomplete="name" disabled')
            ->call('nextStep')->assertHasErrors(['form.tenant_type']);
    }

    public function test_housing_selection_cascades_and_blocks_dilapidated_units(): void
    {
        DB::table('tenant_registers')->insert([
            ['station_location' => 'KNB', 'category' => 'MESS FLATS', 'location' => 'Low cost flat', 'physical_address' => '08 A', 'bedrooms' => 1, 'condition' => 'Dilapidated'],
            ['station_location' => 'KNB', 'category' => 'MESS FLATS', 'location' => 'Low cost flat', 'physical_address' => '09 A', 'bedrooms' => 2, 'condition' => 'Good'],
            ['station_location' => 'KNB', 'category' => 'HIGH COST', 'location' => 'High cost', 'physical_address' => 'H1', 'bedrooms' => 3, 'condition' => 'Fair'],
            ['station_location' => 'Lusaka', 'category' => 'FLATS', 'location' => 'Flat', 'physical_address' => 'L1', 'bedrooms' => 2, 'condition' => 'Good'],
        ]);

        Livewire::test(Onboarding::class)
            ->call('startNewTenant')
            ->set('form.tenant_type', 'individual')
            ->set('currentStep', 3)
            ->set('form.station_location', 'KNB')
            ->assertSee('MESS FLATS')
            ->assertDontSeeHtml('>FLATS</option>')
            ->set('form.category', 'MESS FLATS')
            ->assertSeeHtml('title="Asset is dilapidated"')
            ->assertSee('1 of 2 units available')
            ->set('form.requested_unit_reference', '08 A')
            ->call('nextStep')
            ->assertHasErrors(['form.requested_unit_reference'])
            ->set('form.requested_unit_reference', '09 A')
            ->call('nextStep')
            ->assertHasNoErrors()
            ->assertSet('currentStep', 4)
            ->set('form.station_location', 'Lusaka')
            ->assertSet('form.category', '')
            ->assertSet('form.requested_unit_reference', '');
    }
}