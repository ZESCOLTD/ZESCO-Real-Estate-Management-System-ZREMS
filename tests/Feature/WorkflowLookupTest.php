<?php

use App\Livewire\Configurations\WorkflowLookup\Index;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Gate::define('configuration.manage', fn (User $user) => true);
    $this->actingAs(User::factory()->create());

    Schema::create('ipa_phris_view', function (Blueprint $table) {
        foreach (['con_per_no', 'fsp_id', 'name', 'job_title', 'functional_section', 'con_st_code', 'alt_per_no'] as $column) {
            $table->string($column)->nullable();
        }
    });

    foreach ([
        ['A012', '10', 'Test Employee', 'Engineer', 'ACT', null],
        ['102', '20', 'Department Lead', 'Engineering Manager', 'ACT', null],
        ['103', '30', 'Finance Holder One', 'Chief Accountant', 'ACT', null],
        ['104', '30', 'Finance Holder Two', 'Management Accountant', 'ACT', null],
        ['105', '30', 'Former Holder', 'Accountant', 'INA', null],
        ['106', '30', 'Alternate Record', 'Accountant', 'ACT', '103'],
    ] as [$number, $position, $name, $title, $status, $alternate]) {
        DB::table('ipa_phris_view')->insert([
            'con_per_no' => $number, 'fsp_id' => $position, 'name' => $name, 'job_title' => $title,
            'functional_section' => 'Test section', 'con_st_code' => $status, 'alt_per_no' => $alternate,
        ]);
    }
});

test('workflow lookup lists all eligible holders, configured roles and unfilled positions', function () {
    Schema::create('roles_phcms', function (Blueprint $table) {
        $table->integer('id')->primary();
        $table->string('name');
    });
    Schema::create('hierarchies', function (Blueprint $table) {
        $table->string('functional_section_position_id');
        $table->string('role_position_id');
        $table->integer('role_id');
    });
    DB::table('roles_phcms')->insert([
        ['id' => 1, 'name' => 'HEAD OF DEPARTMENT'],
        ['id' => 2, 'name' => 'CHIEF ACCOUNTANT'],
        ['id' => 3, 'name' => 'DIRECTOR'],
    ]);
    foreach ([['10', '20', 1], ['10', '30', 2], ['10', '30', 2], ['10', '40', 3]] as [$source, $target, $role]) {
        DB::table('hierarchies')->insert([
            'functional_section_position_id' => $source, 'role_position_id' => $target, 'role_id' => $role,
        ]);
    }

    $page = $this->get(route('configurations.workflow-lookup.index'))
        ->assertOk()
        ->assertSeeLivewire(Index::class)
        ->assertSeeHtml('<p>Workflow lookup</p>')
        ->assertSeeHtml('aria-current="page">Workflow lookup</span>');
    expect($page->headers->hasCacheControlDirective('no-store'))->toBeTrue();

    Livewire::test(Index::class)->set('man_no', 'a012')->call('search')
        ->assertSet('manNumber', 'A012')
        ->assertSeeTextInOrder(['Test Employee', 'CHIEF ACCOUNTANT', 'Finance Holder One', 'Finance Holder Two', 'DIRECTOR', 'No active holder found', 'HEAD OF DEPARTMENT', 'Department Lead'])
        ->assertDontSeeText('Former Holder')
        ->assertDontSeeText('Alternate Record')
        ->call('clear')->assertSet('man_no', '')->assertDontSeeText('Finance Holder One');
});

test('workflow lookup distinguishes unknown employees and unavailable mappings', function () {
    Livewire::test(Index::class)->set('man_no', '999')->call('search')
        ->assertSeeText('No active employee was found');

    Livewire::test(Index::class)->set('man_no', 'A012')->call('search')
        ->assertSeeText('Workflow role lookup is unavailable')
        ->assertDontSeeText('SQLSTATE');
});

test('workflow lookup validates the man number and requires configuration management access', function () {
    $component = Livewire::test(Index::class)->set('man_no', ['invalid'])->call('search')->assertHasErrors(['man_no' => 'string']);
    $component->set('man_no', 'bad!')->call('search')->assertHasErrors(['man_no' => 'regex']);

    Gate::before(fn (User $user, string $ability) => $ability === 'configuration.manage' ? false : null);

    $this->get(route('configurations.workflow-lookup.index'))->assertForbidden();
    $component->call('search')->assertForbidden();
});
