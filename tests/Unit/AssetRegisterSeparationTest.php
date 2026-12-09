<?php

namespace Tests\Unit;

use App\Imports\OfficialAssetRegisterImport;
use App\Jobs\ProcessOfficialAssetRegisterImportJob;
use App\Livewire\AssetRegister\Edit;
use App\Livewire\AssetRegister\Import;
use App\Livewire\AssetRegister\Index;
use App\Models\AssetRegister;
use App\Models\AssetRegisterConfiguration;
use App\Models\ImportJob;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AssetRegisterSeparationTest extends TestCase
{
    private User $testUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Never migrate, refresh, or connect to the configured application database.
        config(['database.connections.asset_register_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'database.default' => 'asset_register_test', 'cache.default' => 'array']);
        DB::purge('asset_register_test');

        foreach ([
            '0001_01_01_000000_create_users_table.php',
            '2026_03_22_081542_create_permission_tables.php',
            '2026_04_28_141748_create_import_jobs_table.php',
            '2026_04_28_141803_create_import_errors_table.php',
            '2026_05_17_090000_create_asset_registers_table.php',
            '2026_10_21_150000_extend_asset_register_for_official_sheet.php',
        ] as $migration) {
            (require database_path('migrations/' . $migration))->up();
        }

        DB::table('asset_registers')->insert(['asset_number' => 'LEGACY', 'description' => 'Existing employee']);
        $this->typeMigration()->up();

        $this->assertTrue(config('app.authorization_enabled'), 'Authorization must be enabled for permission tests.');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->testUser = new User;
        $this->testUser->forceFill(['id' => 42, 'name' => 'Test User', 'email' => 'test@example.test', 'email_verified_at' => now()]);
        $this->testUser->save();
        foreach (['asset_register.view', 'asset_register.create', 'asset_register.update'] as $ability) {
            Permission::create(['name' => $ability, 'guard_name' => 'web']);
        }
        $this->actingAs($this->testUser);
    }

    private function typeMigration(): object
    {
        return require database_path('migrations/2026_12_09_000000_separate_asset_register_types.php');
    }

    private function permit(string ...$abilities): void
    {
        $this->testUser->syncPermissions($abilities);
    }

    public function test_migration_preserves_existing_rows_and_enforces_composite_uniqueness(): void
    {
        $this->assertDatabaseHas('asset_registers', ['asset_number' => 'LEGACY', 'register_type' => 'employee']);
        AssetRegister::create(['asset_number' => 'LEGACY', 'register_type' => AssetRegister::EXTERNAL_TENANT]);

        try {
            $this->typeMigration()->down();
            $this->fail('Rollback must refuse duplicate asset numbers.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('duplicated', $exception->getMessage());
        }
        $this->assertDatabaseCount('asset_registers', 2);

        $this->expectException(QueryException::class);
        AssetRegister::create(['asset_number' => 'LEGACY', 'register_type' => AssetRegister::EXTERNAL_TENANT]);
    }

    public function test_migration_can_rollback_without_duplicate_numbers(): void
    {
        $this->typeMigration()->down();
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('asset_registers', 'register_type'));
        $this->assertDatabaseHas('asset_registers', ['asset_number' => 'LEGACY', 'description' => 'Existing employee']);
    }

    public function test_routes_listing_statistics_options_and_links_are_isolated(): void
    {
        $this->permit('asset_register.view', 'asset_register.create');
        $employee = AssetRegister::where('asset_number', 'LEGACY')->firstOrFail();
        $employee->update(['location' => 'Employee location', 'major_category' => 'Employee category']);
        $external = AssetRegister::create(['asset_number' => 'EXT-1', 'register_type' => AssetRegister::EXTERNAL_TENANT, 'description' => 'External only', 'location' => 'External location', 'major_category' => 'External category']);
        AssetRegisterConfiguration::create(['field_key' => 'location', 'value' => 'Shared configured', 'is_active' => true, 'sort_order' => 0]);

        $this->get(route('asset-register.index'))->assertOk()->assertSee('ZESCO Employees Asset Register')->assertSee('Existing employee')->assertDontSee('External only')->assertSee(route('asset-register.edit', $employee));
        $this->get(route('external-tenant-asset-register.index'))->assertOk()->assertSee('External Tenants Asset Register')->assertSee('External only')->assertDontSee('Existing employee')->assertSee(route('external-tenant-asset-register.edit', $external))->assertSee(route('external-tenant-asset-register.import'));
        $this->get(route('external-tenant-asset-register.import'))->assertOk()->assertSee(route('external-tenant-asset-register.index'));

        Livewire::test(Index::class)->assertViewHas('stats', ['total' => 1, 'locations' => 1])->assertViewHas('locations', fn ($values) => $values->contains('Employee location') && ! $values->contains('External location') && $values->contains('Shared configured'));
        Livewire::test(Index::class, ['registerType' => AssetRegister::EXTERNAL_TENANT])->assertViewHas('stats', ['total' => 1, 'locations' => 1])->assertViewHas('locations', fn ($values) => $values->contains('External location') && ! $values->contains('Employee location') && $values->contains('Shared configured'))->assertViewHas('categoryCounts', fn ($values) => $values->count() === 1 && $values->first()->major_category === 'External category');
    }

    public function test_edit_is_confined_to_its_route_and_can_save_with_update_permission(): void
    {
        $this->permit('asset_register.view', 'asset_register.update');
        $employee = AssetRegister::where('asset_number', 'LEGACY')->firstOrFail();
        $external = AssetRegister::create(['register_type' => AssetRegister::EXTERNAL_TENANT, 'asset_number' => 'EXT-1']);

        $this->get(route('asset-register.edit', $external))->assertNotFound();
        $this->get(route('external-tenant-asset-register.edit', $employee))->assertNotFound();
        $this->get(route('external-tenant-asset-register.edit', $external))->assertOk()->assertSee(route('external-tenant-asset-register.index'));
        Livewire::test(Edit::class, ['asset' => $external, 'registerType' => AssetRegister::EXTERNAL_TENANT])->set('form.description', 'Updated external')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('asset_registers', ['id' => $external->id, 'description' => 'Updated external']);
        $this->assertDatabaseHas('asset_registers', ['id' => $employee->id, 'description' => 'Existing employee']);
    }

    public function test_register_context_is_locked_against_livewire_updates(): void
    {
        $this->permit('asset_register.view');
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(Index::class)->set('registerType', AssetRegister::EXTERNAL_TENANT);
    }

    public function test_permissions_are_shared_and_enforced_for_both_registers(): void
    {
        $this->permit();
        foreach (['asset-register.index', 'external-tenant-asset-register.index', 'asset-register.import', 'external-tenant-asset-register.import'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->permit('asset_register.view');
        $this->get(route('asset-register.index'))->assertOk();
        $this->get(route('external-tenant-asset-register.index'))->assertOk();
        $this->get(route('external-tenant-asset-register.import'))->assertForbidden();
    }

    public function test_import_upserts_within_type_and_legacy_import_defaults_to_employee(): void
    {
        $job = ImportJob::create(['file_path' => 'test.xlsx', 'status' => 'pending']);
        $rows = fn (string $description) => collect([collect(['asset_number' => 'LEGACY', 'description' => $description])]);
        (new OfficialAssetRegisterImport($job, AssetRegister::EXTERNAL_TENANT))->collection($rows('External import'));
        (new OfficialAssetRegisterImport($job, AssetRegister::EXTERNAL_TENANT))->collection($rows('External update'));
        $this->assertDatabaseHas('asset_registers', ['asset_number' => 'LEGACY', 'register_type' => 'employee', 'description' => 'Existing employee']);
        $this->assertDatabaseHas('asset_registers', ['asset_number' => 'LEGACY', 'register_type' => 'external_tenant', 'description' => 'External update']);
        (new OfficialAssetRegisterImport($job))->collection($rows('Employee update'));
        $this->assertDatabaseHas('asset_registers', ['asset_number' => 'LEGACY', 'register_type' => 'employee', 'description' => 'Employee update']);
        $this->assertDatabaseCount('asset_registers', 2);
    }

    public function test_import_dispatch_and_job_pass_the_register_type_and_old_serialized_jobs_default_to_employee(): void
    {
        $this->permit('asset_register.create');
        Queue::fake();
        Storage::fake();
        Livewire::test(Import::class, ['registerType' => AssetRegister::EXTERNAL_TENANT])
            ->set('file', UploadedFile::fake()->create('register.xlsx', 10, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'))
            ->call('processImport')->assertHasNoErrors();
        Queue::assertPushed(ProcessOfficialAssetRegisterImportJob::class, fn ($job) => $job->registerType === AssetRegister::EXTERNAL_TENANT);

        $job = ImportJob::create(['file_path' => 'test.xlsx', 'status' => 'pending']);
        Excel::shouldReceive('toCollection')->once()->andReturn(collect([collect([['header'], ['row']])]));
        Excel::shouldReceive('import')->once()->withArgs(function ($import) use ($job) {
            $this->assertSame(AssetRegister::EXTERNAL_TENANT, $import->registerType);
            $import->collection(collect([collect(['asset_number' => 'JOB-ASSET'])]));
            return true;
        });
        (new ProcessOfficialAssetRegisterImportJob($job->id, AssetRegister::EXTERNAL_TENANT))->handle();
        $this->assertDatabaseHas('asset_registers', ['asset_number' => 'JOB-ASSET', 'register_type' => AssetRegister::EXTERNAL_TENANT]);
        $legacy = unserialize('O:' . strlen(ProcessOfficialAssetRegisterImportJob::class) . ':"' . ProcessOfficialAssetRegisterImportJob::class . '":1:{s:11:"importJobId";i:1;}');
        $this->assertSame(AssetRegister::EMPLOYEE, $legacy->registerType);
    }
}