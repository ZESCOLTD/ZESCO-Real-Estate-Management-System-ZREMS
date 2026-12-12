<?php

use App\Livewire\Configurations\Workflows\WorkflowDefinition\DefinitionRoles;
use App\Livewire\Configurations\Workflows\WorkflowDefinition\Index;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowDefinition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Gate::define('configuration_workflow_definitions.update', fn (User $user) => true);
    Gate::define('configuration_workflow_definitions.create', fn (User $user) => true);
    Gate::define('configuration_workflow_definitions.delete', fn (User $user) => true);
    $this->actingAs(User::factory()->create());

    Schema::create('roles_phcms', function (Blueprint $table) {
        $table->string('id')->primary();
        $table->string('name');
    });
    DB::table('roles_phcms')->insert([
        ['id' => '101', 'name' => 'HEAD OF DEPARTMENT'],
        ['id' => '102', 'name' => 'CHIEF ACCOUNTANT'],
        ['id' => '103', 'name' => 'EXPENDITURE ACCOUNTANT'],
    ]);
});

test('workflow definition roles follow the step order and leave live approver fields unchanged', function () {
    $workflow = WorkflowDefinition::create(['name' => 'Lease approval processing', 'module' => 'future_lease']);
    $third = $workflow->steps()->create(['step_order' => 3, 'step_name' => 'Expenditure review', 'approver_type' => 'user']);
    $first = $workflow->steps()->create(['step_order' => 1, 'step_name' => 'Department review', 'approver_type' => 'role', 'approver_value' => 'Existing access role']);
    $second = $workflow->steps()->create(['step_order' => 2, 'step_name' => 'Accounting review', 'approver_type' => 'user']);

    $this->get(route('configurations.workflows.workflow_definitions.show', $workflow))
        ->assertOk()
        ->assertSeeHtml('data-open-on-load="true"')
        ->assertSeeText('Workflow definition roles');

    Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->assertSeeInOrder(['Department review', 'Accounting review', 'Expenditure review'])
        ->set("selectedRoles.{$first->id}", '101')->call('saveRole', $first->id)
        ->set("selectedRoles.{$second->id}", '102')->call('saveRole', $second->id)
        ->set("selectedRoles.{$third->id}", '103')->call('saveRole', $third->id)
        ->assertHasNoErrors();

    Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->assertSet("selectedRoles.{$first->id}", '101')
        ->assertSet("selectedRoles.{$second->id}", '102')
        ->assertSet("selectedRoles.{$third->id}", '103')
        ->set("selectedRoles.{$second->id}", '103')->call('saveRole', $second->id)
        ->set("selectedRoles.{$third->id}", '')->call('saveRole', $third->id)
        ->assertHasNoErrors();

    $this->assertDatabaseCount('workflow_definition_roles', 2);
    $this->assertDatabaseHas('workflow_definition_roles', ['workflow_step_id' => $second->id, 'phris_role_id' => '103']);
    $this->assertDatabaseHas('workflow_steps', [
        'id' => $first->id, 'step_order' => 1, 'approver_type' => 'role', 'approver_value' => 'Existing access role',
    ]);
    $this->assertDatabaseCount('workflow_instances', 0);
    $this->assertDatabaseCount('workflow_step_approvers', 0);

    $first->delete();
    $this->assertDatabaseMissing('workflow_definition_roles', ['workflow_step_id' => $first->id]);
});

test('workflow definitions share one workspace for creation, details, steps and role mappings', function () {
    $this->get(route('configurations.workflows.workflow_definitions.index'))
        ->assertOk()
        ->assertSeeHtml('aria-current="page">Workflow definitions</span>')
        ->assertSeeHtml('data-open-on-load="false"');

    $workspace = Livewire::test(Index::class)
        ->call('createWorkflow')
        ->assertDispatched('workflow-workspace-open')
        ->set('details.name', 'Future lease approval')
        ->set('details.module', 'future_lease')
        ->call('saveWorkflow')
        ->assertHasNoErrors()
        ->assertSeeText('Approval steps')
        ->assertSeeText('Workflow definition roles')
        ->call('addStep')
        ->assertSet('step.step_order', 1)
        ->set('step.step_name', 'Department review')
        ->set('step.approver_type', 'user')
        ->call('saveStep')
        ->assertHasNoErrors()
        ->assertSeeText('Department review');

    $workflow = WorkflowDefinition::where('name', 'Future lease approval')->sole();
    $step = $workflow->steps()->sole();

    $workspace->call('addStep')->set('step.step_order', 1)
        ->set('step.step_name', 'Second review')->set('step.approver_type', 'user')
        ->call('saveStep')->assertHasErrors('step.step_order')
        ->call('cancelStep')
        ->call('editStep', $step->id)->set('step.step_name', 'Department approval')
        ->call('saveStep')->assertHasNoErrors()
        ->assertSeeText('Department approval')
        ->call('deleteStep', $step->id)
        ->assertSeeText('No approval steps configured.')
        ->call('deleteWorkflow')
        ->assertDispatched('workflow-workspace-close');

    $this->assertSoftDeleted($workflow);
    $this->assertDatabaseMissing('workflow_steps', ['id' => $step->id]);
});

test('access role dropdown searches ZREMS web roles and saves the exact role name', function () {
    Role::create(['name' => 'Tenant Verifier', 'guard_name' => 'web']);
    Role::create(['name' => 'Finance Reviewer', 'guard_name' => 'web']);
    Role::create(['name' => 'API Reviewer', 'guard_name' => 'api']);
    $workflow = WorkflowDefinition::create(['name' => 'Future approval', 'module' => 'future']);

    Livewire::test(Index::class)
        ->call('openWorkflow', $workflow->id)
        ->call('addStep')
        ->set('step.approver_value', 'previous value')
        ->set('step.approver_type', 'role')
        ->assertSet('step.approver_value', '')
        ->assertSeeHtml('<option value="Tenant Verifier">Tenant Verifier</option>')
        ->assertSeeHtml('<option value="Finance Reviewer">Finance Reviewer</option>')
        ->assertDontSeeHtml('<option value="API Reviewer">')
        ->set('accessRoleSearch', 'vErIf')
        ->assertSeeHtml('<option value="Tenant Verifier">Tenant Verifier</option>')
        ->assertDontSeeHtml('<option value="Finance Reviewer">')
        ->set('step.step_name', 'Review')
        ->set('step.approver_value', 'HEAD OF DEPARTMENT')
        ->call('saveStep')->assertHasErrors('step.approver_value')
        ->set('step.approver_value', 'API Reviewer')
        ->call('saveStep')->assertHasErrors('step.approver_value')
        ->set('step.approver_value', 'Tenant Verifier')
        ->call('saveStep')->assertHasNoErrors();

    $this->assertDatabaseHas('workflow_steps', [
        'workflow_definition_id' => $workflow->id, 'approver_type' => 'role', 'approver_value' => 'Tenant Verifier',
    ]);
    $this->assertDatabaseCount('workflow_definition_roles', 0);
});

test('role mappings reject invalid roles and steps from other definitions', function () {
    $workflow = WorkflowDefinition::create(['name' => 'Future approval', 'module' => 'future']);
    $other = WorkflowDefinition::create(['name' => 'Other approval', 'module' => 'other']);
    $step = $workflow->steps()->create(['step_order' => 1, 'step_name' => 'Review']);
    $otherStep = $other->steps()->create(['step_order' => 1, 'step_name' => 'Review']);

    Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->set("selectedRoles.{$step->id}", 'not-in-phris')
        ->call('saveRole', $step->id)
        ->assertHasErrors("selectedRoles.{$step->id}")
        ->call('saveRole', $otherStep->id)
        ->assertNotFound();

    $this->assertDatabaseCount('workflow_definition_roles', 0);
});

test('workflow role dropdown reuses its cached catalog and refreshes after a day', function () {
    config([
        'cache.default' => 'serializing-array',
        'cache.stores.serializing-array' => ['driver' => 'array', 'serialize' => true],
        'cache.serializable_classes' => false,
    ]);

    $workflow = WorkflowDefinition::create(['name' => 'Future approval', 'module' => 'future']);
    $workflow->steps()->create(['step_order' => 1, 'step_name' => 'Review']);

    Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->assertSeeText('CHIEF ACCOUNTANT (102)');

    DB::table('roles_phcms')->where('id', '102')->update(['name' => 'FINANCE APPROVER']);

    Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->assertSeeText('CHIEF ACCOUNTANT (102)')
        ->assertDontSeeText('FINANCE APPROVER (102)');

    $this->travel(25)->hours();

    Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->assertSeeText('FINANCE APPROVER (102)')
        ->assertDontSeeText('CHIEF ACCOUNTANT (102)');
});

test('applicant preview uses saved PHRIS mappings without changing approval settings', function () {
    Schema::create('ipa_phris_view', function (Blueprint $table) {
        foreach (['con_per_no', 'fsp_id', 'name', 'job_title', 'functional_section', 'con_st_code', 'alt_per_no'] as $column) {
            $table->string($column)->nullable();
        }
    });
    Schema::create('hierarchies', function (Blueprint $table) {
        $table->string('functional_section_position_id');
        $table->string('role_position_id');
        $table->string('role_id');
    });
    foreach ([
        ['A012', '10', 'Applicant'],
        ['20', '20', 'Finance Holder One'],
        ['21', '20', 'Finance Holder Two'],
        ['30', '30', 'Other Applicant Holder'],
    ] as [$number, $position, $name]) {
        DB::table('ipa_phris_view')->insert([
            'con_per_no' => $number, 'fsp_id' => $position, 'name' => $name, 'con_st_code' => 'ACT',
        ]);
    }
    DB::table('hierarchies')->insert([
        ['functional_section_position_id' => '10', 'role_position_id' => '20', 'role_id' => '102'],
        ['functional_section_position_id' => '99', 'role_position_id' => '30', 'role_id' => '102'],
        ['functional_section_position_id' => '10', 'role_position_id' => '40', 'role_id' => '103'],
    ]);

    $workflow = WorkflowDefinition::create(['name' => 'Future approval', 'module' => 'future']);
    $first = $workflow->steps()->create(['step_order' => 1, 'step_name' => 'Head of department', 'approver_type' => 'user']);
    $second = $workflow->steps()->create(['step_order' => 2, 'step_name' => 'Expenditure review']);
    $workflow->steps()->create(['step_order' => 3, 'step_name' => 'Final review']);

    Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->set("selectedRoles.{$first->id}", '102')->call('saveRole', $first->id)
        ->set("selectedRoles.{$second->id}", '103')->call('saveRole', $second->id)
        ->set("selectedRoles.{$first->id}", '101')
        ->set('applicantManNumber', 'a012')->call('previewRoles')
        ->assertHasNoErrors()
        ->assertSeeTextInOrder(['Head of department', 'Finance Holder One', 'Finance Holder Two', 'Multiple holders found; none selected.', 'Expenditure review', 'No active holder found for this applicant.', 'Final review', 'No saved PHRIS role; uses the current approver setting.'])
        ->assertDontSeeText('Other Applicant Holder')
        ->set('applicantManNumber', 'unknown')
        ->assertDontSeeText('Finance Holder One')
        ->call('previewRoles')->assertHasErrors('applicantManNumber');

    $this->assertDatabaseHas('workflow_definition_roles', ['workflow_step_id' => $first->id, 'phris_role_id' => '102']);
    $this->assertDatabaseHas('workflow_steps', ['id' => $first->id, 'approver_type' => 'user']);
    $this->assertDatabaseCount('workflow_instances', 0);
});

test('role mapping writes recheck configuration permission', function () {
    $workflow = WorkflowDefinition::create(['name' => 'Future approval', 'module' => 'future']);
    $step = $workflow->steps()->create(['step_order' => 1, 'step_name' => 'Review']);
    $component = Livewire::test(DefinitionRoles::class, ['workflow' => $workflow])
        ->set("selectedRoles.{$step->id}", '101');

    Gate::before(fn (User $user, string $ability) => str_starts_with($ability, 'configuration') ? false : null);

    $component->call('saveRole', $step->id)->assertForbidden();
    $this->assertDatabaseCount('workflow_definition_roles', 0);
});
