<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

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

    $this->get(route('configurations.workflow-lookup.index'))
        ->assertOk()
        ->assertSee('assets-dashboard/js/workflow-lookup.js')
        ->assertSeeHtml('data-lookup-loading hidden')
        ->assertSeeHtml('<p>Workflow lookup</p>')
        ->assertSeeHtml('aria-current="page">Workflow lookup</span>');

    $result = $this->post(route('configurations.workflow-lookup.search'), ['man_no' => 'a012'])
        ->assertOk()
        ->assertSeeTextInOrder(['Test Employee', 'CHIEF ACCOUNTANT', 'Finance Holder One', 'Finance Holder Two', 'DIRECTOR', 'No active holder found', 'HEAD OF DEPARTMENT', 'Department Lead'])
        ->assertDontSeeText('Former Holder')
        ->assertDontSeeText('Alternate Record');

    expect($result->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and(substr_count($result->getContent(), 'Finance Holder One'))->toBe(1);

    $partial = $this->postJson(route('configurations.workflow-lookup.search'), ['man_no' => 'A012'])->assertOk();

    expect($partial->json('html'))->toContain('Finance Holder One', 'Finance Holder Two')
        ->not->toContain('workflow-lookup-form', 'main-sidebar')
        ->and($partial->headers->hasCacheControlDirective('no-store'))->toBeTrue();
});

test('workflow lookup distinguishes unknown employees and unavailable mappings', function () {
    $this->post(route('configurations.workflow-lookup.search'), ['man_no' => '999'])
        ->assertOk()
        ->assertSeeText('No active employee was found');

    $this->post(route('configurations.workflow-lookup.search'), ['man_no' => 'A012'])
        ->assertStatus(503)
        ->assertSeeText('Workflow role lookup is unavailable')
        ->assertDontSeeText('SQLSTATE');

    expect($this->postJson(route('configurations.workflow-lookup.search'), ['man_no' => '999'])->assertOk()->json('html'))
        ->toContain('No active employee was found');
    expect($this->postJson(route('configurations.workflow-lookup.search'), ['man_no' => 'A012'])->assertStatus(503)->json('html'))
        ->toContain('Workflow role lookup is unavailable')->not->toContain('SQLSTATE');
});

test('workflow lookup validates the man number and requires configuration management access', function () {
    $this->from(route('configurations.workflow-lookup.index'))
        ->post(route('configurations.workflow-lookup.search'), ['man_no' => ['invalid']])
        ->assertSessionHasErrors('man_no');

    $this->postJson(route('configurations.workflow-lookup.search'), ['man_no' => 'bad!'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('man_no');

    Gate::before(fn (User $user, string $ability) => $ability === 'configuration.manage' ? false : null);

    $this->get(route('configurations.workflow-lookup.index'))->assertForbidden();
    $this->post(route('configurations.workflow-lookup.search'), ['man_no' => 'A012'])->assertForbidden();
    $this->postJson(route('configurations.workflow-lookup.search'), ['man_no' => 'A012'])->assertForbidden();
});
