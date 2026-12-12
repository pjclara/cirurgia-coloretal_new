<?php

use Inertia\Testing\AssertableInertia as Assert;

test('a página das intervenções realizadas abre e aceita filtros', function () {
    $utilizador = utilizadorClinico();

    $this->actingAs($utilizador)->get('/cirurgias?ano=2024&q=abc&intervencao=1')
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('cirurgias/realizadas')->has('lista.data')->has('anos')->has('intervencoes'));
});
