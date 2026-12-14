<?php

use App\Livewire\Configurations\DocumentTypes\Index;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

test('document type search filters active entries and resets pagination', function () {
    $this->actingAs(User::factory()->create());
    Gate::define('configuration_document_types.view', fn (User $user) => true);
    DB::table('document_types')->insert([
        ['name' => 'Test supplier quotation', 'description' => 'Offer at 20% discount', 'deleted_at' => null],
        ['name' => 'Test invoice', 'description' => 'Payment request', 'deleted_at' => null],
        ['name' => 'Archived quote', 'description' => 'Offer at 20% discount', 'deleted_at' => now()],
    ]);

    $this->get(route('configurations.document-types.index'))->assertOk()->assertSeeLivewire(Index::class);
    $component = Livewire::test(Index::class)
        ->call('setPage', 2)->set('search', '20%')->call('applySearch')
        ->assertSet('paginators.page', 1)->assertSeeText('Test supplier quotation')
        ->assertDontSeeText('Test invoice')->assertDontSeeText('Archived quote')
        ->call('clearSearch')->assertSeeText('Invoice');

    Gate::before(fn (User $user, string $ability) => $ability === 'configuration_document_types.view' ? false : null);
    $this->get(route('configurations.document-types.index'))->assertForbidden();
    $component->call('applySearch')->assertForbidden();
});
