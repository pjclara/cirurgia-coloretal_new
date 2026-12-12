<?php

use App\Models\ListaDeEspera;
use App\Support\LeitorDeFolha;

test('exporta para Excel só as inscrições proposto e pendente', function () {
    $utilizador = utilizadorClinico();
    $pendente = novaEspera(novoUtente(['nome' => 'Ana Pendente']), $utilizador);
    $proposta = novaEspera(novoUtente(['nome' => 'Rui Proposto']), $utilizador);
    $proposta->update(['estado_lista_espera' => (string) ListaDeEspera::ESTADO_PROPOSTO]);
    $operada = novaEspera(novoUtente(['nome' => 'Eva Operada']), $utilizador);
    $operada->update(['estado_lista_espera' => (string) ListaDeEspera::ESTADO_OPERADO]);

    $resposta = $this->actingAs($utilizador)->get('/agendamento/lista-de-espera/exportar');
    $resposta->assertOk();

    $ficheiro = $resposta->baseResponse->getFile()->getPathname();
    copy($ficheiro, $copia = tempnam(sys_get_temp_dir(), 'x').'.xlsx');
    $linhas = iterator_to_array(LeitorDeFolha::linhas($copia), false);
    $nomes = array_column($linhas, 'Nome');

    expect($nomes)->toContain('Ana Pendente', 'Rui Proposto')->not->toContain('Eva Operada');
    expect(collect($linhas)->firstWhere('Nome', 'Rui Proposto')['Estado'])->toBe('Proposto');
});

test('cancelar uma inscrição a partir da lista volta à lista com os mesmos filtros', function () {
    $utilizador = utilizadorClinico();
    $espera = novaEspera(novoUtente(), $utilizador);

    $this->actingAs($utilizador)
        ->post("/agendamento/lista-de-espera/{$espera->id}/cancelar", ['origem' => 'lista', 'retorno' => '/agendamento/lista-de-espera?estado=abertas&page=2'])
        ->assertRedirect('/agendamento/lista-de-espera?estado=abertas&page=2');

    expect((int) $espera->fresh()->estado_lista_espera)->toBe(ListaDeEspera::ESTADO_CANCELADO);
});
