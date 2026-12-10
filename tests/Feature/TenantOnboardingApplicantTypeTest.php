<?php

namespace Tests\Feature;

use App\Livewire\TenantRegister\Onboarding;
use App\Models\User;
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
        ]);
        DB::purge('tenant_onboarding_test');

        (require database_path('migrations/2026_03_22_081542_create_permission_tables.php'))->up();

        Schema::create('tenant_registers', function (Blueprint $table): void {
            $table->id();
            $table->string('station_location')->nullable();
            $table->string('category')->nullable();
            $table->softDeletes();
        });

        Gate::before(fn () => true);
        $this->actingAs((new User)->forceFill(['id' => 1, 'name' => 'Test User']));
    }

    public function test_applicant_type_updates_visible_fields_and_individual_identity_appears_in_review(): void
    {
        Livewire::test(Onboarding::class)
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
}