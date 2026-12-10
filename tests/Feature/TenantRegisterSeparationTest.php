<?php

namespace Tests\Feature;

use App\Imports\TenantRegisterImport;
use App\Jobs\ProcessTenantRegisterImportJob;
use App\Livewire\TenantRegister\Edit;
use App\Livewire\TenantRegister\Index;
use App\Models\ImportJob;
use App\Models\TenantRegister;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class TenantRegisterSeparationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.connections.tenant_separation_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true],
            'database.default' => 'tenant_separation_test',
            'cache.default' => 'array',
        ]);
        DB::purge('tenant_separation_test');

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_03_22_081542_create_permission_tables.php',
            '2026_04_28_141748_create_import_jobs_table.php',
            '2026_04_28_141803_create_import_errors_table.php',
            '2026_05_10_234818_create_support_tickets_table.php',
            '2026_05_10_234819_create_support_messages_table.php',
            '2026_10_22_100000_create_tenant_registers_table.php',
            '2026_10_28_090000_create_tenant_onboarding_applications_table.php',
            '2026_10_28_110000_create_tenant_documents_and_history_tables.php',
            '2026_12_10_000000_separate_tenant_register_types.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }

        Schema::create('service_department_people', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('hod_user_id')->nullable();
        });

        Gate::before(fn () => true);
        $user = (new User)->forceFill(['id' => 1, 'name' => 'Test User', 'email' => 'test@example.test', 'password' => 'password']);
        $user->save();
        $this->actingAs($user);
    }

    public function test_registers_isolate_listing_edits_and_imported_units(): void
    {
        $job = ImportJob::create(['file_path' => 'test.xlsx', 'status' => 'pending']);
        $row = fn (string $tenant) => collect([collect([
            'serial_no' => 1, 'station_location' => 'Lusaka', 'category' => 'Flat',
            'physical_address' => 'House 1', 'current_tenant' => $tenant,
        ])]);

        (new TenantRegisterImport($job))->collection($row('Existing occupant'));
        (new TenantRegisterImport($job, 1, TenantRegister::EXTERNAL))->collection($row('External occupant'));
        (new TenantRegisterImport($job, 1, TenantRegister::EXTERNAL))->collection($row('Updated external occupant'));

        $existing = TenantRegister::where('register_type', TenantRegister::EXISTING)->firstOrFail();
        $external = TenantRegister::where('register_type', TenantRegister::EXTERNAL)->firstOrFail();
        $this->assertSame($existing->unit_key, $external->unit_key);
        $this->assertDatabaseCount('tenant_registers', 2);
        $this->assertSame('Existing occupant', $existing->current_tenant);
        $this->assertSame('Updated external occupant', $external->current_tenant);

        $this->get(route('tenant-register.index'))->assertOk()->assertSee('Existing occupant')->assertDontSee('Updated external occupant');
        $this->get(route('external-tenant-register.index'))->assertOk()->assertSee('External Tenants Register')->assertSee('Updated external occupant')->assertDontSee('Existing occupant');
        $this->get(route('tenant-register.edit', $external))->assertNotFound();
        $this->get(route('external-tenant-register.edit', $existing))->assertNotFound();
        $this->get(route('external-tenant-register.edit', $external))->assertOk()->assertSee(route('external-tenant-register.index'));
        $this->get(route('external-tenant-register.import'))->assertOk()->assertSee(route('external-tenant-register.index'));
        Livewire::test(Edit::class, ['tenant' => $external, 'registerType' => TenantRegister::EXTERNAL])
            ->set('form.current_tenant', 'Edited external occupant')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('tenant_registers', ['id' => $external->id, 'current_tenant' => 'Edited external occupant']);
        $this->assertDatabaseHas('tenant_registers', ['id' => $existing->id, 'current_tenant' => 'Existing occupant']);

        $this->assertSame(TenantRegister::EXTERNAL, (new ProcessTenantRegisterImportJob($job->id, TenantRegister::EXTERNAL))->registerType);
        $this->assertSame(TenantRegister::EXISTING, (new ProcessTenantRegisterImportJob($job->id))->registerType);
    }

    public function test_register_context_is_locked(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Index::class)->set('registerType', TenantRegister::EXTERNAL);
    }
}