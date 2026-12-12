<?php

use App\Http\Controllers\Admin\CatalogoController;
use App\Http\Controllers\Admin\ImportacaoController;
use App\Http\Controllers\Admin\PerfilController;
use App\Http\Controllers\Admin\UtilizadorController;
use App\Http\Controllers\AgendamentoController;
use App\Http\Controllers\AnaliseController;
use App\Http\Controllers\CancroRetalAnaliseController;
use App\Http\Controllers\CirurgiaController;
use App\Http\Controllers\ContaController;
use App\Http\Controllers\InternamentoController;
use App\Http\Controllers\PendentesController;
use App\Http\Controllers\QuadroController;
use App\Http\Controllers\ReferenciacaoAnaliseController;
use App\Http\Controllers\ReferenciacaoController;
use App\Http\Controllers\UtenteController;
use Illuminate\Support\Facades\Route;

/*
| Rotas da aplicação clínica.
| Carregadas por App\Providers\ClinicoServiceProvider com os middleware
| web, auth, clinico.ativo e clinico.password.
|
| As permissões são as que já existem na base de dados (spatie/laravel-permission).
*/

Route::get('conta/password', [ContaController::class, 'editarPassword'])->name('conta.password.editar');
Route::put('conta/password', [ContaController::class, 'atualizarPassword'])->name('conta.password.atualizar');

Route::middleware('can:show internamento')->group(function () {
    Route::get('quadro', QuadroController::class)->name('quadro');
    Route::get('pendentes', PendentesController::class)->name('pendentes');
    Route::get('cirurgias', [CirurgiaController::class, 'index'])->name('cirurgias.index');
    Route::get('pendentes/cirurgias/{bloco}', [PendentesController::class, 'cirurgia'])->whereNumber('bloco')->name('pendentes.cirurgia');
    Route::get('dashboard', AnaliseController::class)->name('dashboard');
    Route::get('quadro/imprimir', [QuadroController::class, 'imprimir'])->name('quadro.imprimir');
    Route::get('quadro/novo', [QuadroController::class, 'novo'])->middleware('can:create internamento')->name('quadro.novo');
    Route::get('quadro/novo-utente', [QuadroController::class, 'novoUtente'])->middleware('can:create internamento')->name('quadro.novo-utente');
    Route::get('quadro/cirurgias/{bloco}', [QuadroController::class, 'editarCirurgia'])->whereNumber('bloco')->name('quadro.cirurgia.editar');
    Route::get('quadro/{internamento}/cirurgias/nova', [QuadroController::class, 'novaCirurgia'])->whereNumber('internamento')->middleware('can:create internamento')->name('quadro.cirurgia.nova');
    Route::get('quadro/{internamento}', [QuadroController::class, 'editar'])->whereNumber('internamento')->name('quadro.editar');

    Route::get('utentes', [UtenteController::class, 'index'])->name('utentes.index');
    Route::get('utentes/pesquisa', [UtenteController::class, 'pesquisa'])->name('utentes.pesquisa');

    Route::get('internamentos', [InternamentoController::class, 'index'])->name('internamentos.index');
    Route::get('internamentos/seguimentos', [InternamentoController::class, 'seguimentos'])->name('internamentos.seguimentos');
    Route::get('internamentos/seguimentos/{internamento}', [InternamentoController::class, 'abrirNosSeguimentos'])->whereNumber('internamento')->name('internamentos.seguimentos.abrir');
    Route::get('internamentos/seguimentos/cirurgias/{bloco}', [InternamentoController::class, 'cirurgiaNosSeguimentos'])->whereNumber('bloco')->name('internamentos.seguimentos.cirurgia');
    Route::get('internamentos/seguimentos/{internamento}/cirurgias/nova', [InternamentoController::class, 'novaCirurgiaNosSeguimentos'])->whereNumber('internamento')->middleware('can:create internamento')->name('internamentos.seguimentos.cirurgia.nova');
});

// Análise do cancro retal: doentes referenciados ao centro de referência, com nome e processo.
Route::middleware(['can:show internamento', 'can:show referenciacao'])->group(function () {
    Route::get('analise/cancro-retal', CancroRetalAnaliseController::class)->name('analise.cancro-retal');
    Route::get('analise/cancro-retal/qualidade', [CancroRetalAnaliseController::class, 'qualidade'])->name('analise.cancro-retal.qualidade');
    Route::get('analise/cancro-retal/qualidade/internamentos/{internamento}', [CancroRetalAnaliseController::class, 'qualidadeComInternamento'])->whereNumber('internamento')->name('analise.cancro-retal.qualidade.internamento');
});

Route::middleware('can:create internamento')->group(function () {
    Route::get('utentes/novo', [UtenteController::class, 'create'])->name('utentes.create');
    Route::post('utentes', [UtenteController::class, 'store'])->name('utentes.store');

    Route::get('internamentos/novo', [InternamentoController::class, 'create'])->name('internamentos.create');
    Route::post('internamentos', [InternamentoController::class, 'store'])->name('internamentos.store');
});

Route::middleware('can:show internamento')->group(function () {
    Route::get('utentes/{utente}', [UtenteController::class, 'show'])->whereNumber('utente')->name('utentes.show');
    Route::get('internamentos/{internamento}', [InternamentoController::class, 'edit'])->whereNumber('internamento')->name('internamentos.edit');
    Route::get('internamentos/cirurgias/{bloco}/na-lista', [InternamentoController::class, 'cirurgiaNaLista'])->whereNumber('bloco')->name('internamentos.cirurgia-na-lista');
    Route::get('internamentos/{internamento}/cirurgias/nova/na-lista', [InternamentoController::class, 'novaCirurgiaNaLista'])->whereNumber('internamento')->middleware('can:create internamento')->name('internamentos.cirurgia-nova-na-lista');
    Route::get('internamentos/{internamento}/editar', [InternamentoController::class, 'editarNaLista'])->whereNumber('internamento')->name('internamentos.editar-na-lista');
});

Route::middleware('can:update internamento')->group(function () {
    Route::get('utentes/{utente}/editar', [UtenteController::class, 'edit'])->whereNumber('utente')->name('utentes.edit');
    Route::get('utentes/{utente}/dados', [UtenteController::class, 'dados'])->whereNumber('utente')->name('utentes.dados');
    Route::put('utentes/{utente}', [UtenteController::class, 'update'])->whereNumber('utente')->name('utentes.update');
    Route::put('internamentos/{internamento}', [InternamentoController::class, 'update'])->whereNumber('internamento')->name('internamentos.update');
    Route::post('internamentos/{internamento}/seguimento', [InternamentoController::class, 'registarSeguimento'])->whereNumber('internamento')->name('internamentos.seguimento');
});

Route::delete('internamentos/{internamento}', [InternamentoController::class, 'destroy'])
    ->whereNumber('internamento')
    ->middleware('can:delete internamento')
    ->name('internamentos.destroy');

// Cirurgias (bloco operatório)
Route::middleware('can:show internamento')->group(function () {
    Route::get('utentes/{utente}/cirurgias', [CirurgiaController::class, 'porUtente'])->whereNumber('utente')->name('utentes.cirurgias');
    Route::get('cirurgias/{bloco}', [CirurgiaController::class, 'edit'])->whereNumber('bloco')->name('cirurgias.edit');
});
Route::middleware('can:create internamento')->group(function () {
    Route::get('internamentos/{internamento}/cirurgias/nova', [CirurgiaController::class, 'create'])->whereNumber('internamento')->name('cirurgias.create');
    Route::post('internamentos/{internamento}/cirurgias', [CirurgiaController::class, 'store'])->whereNumber('internamento')->name('cirurgias.store');
});
Route::middleware('can:update internamento')->group(function () {
    Route::put('cirurgias/{bloco}', [CirurgiaController::class, 'update'])->whereNumber('bloco')->name('cirurgias.update');
});
Route::delete('cirurgias/{bloco}', [CirurgiaController::class, 'destroy'])->whereNumber('bloco')->middleware('can:delete internamento')->name('cirurgias.destroy');

// Administração
Route::middleware('clinico.admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('utilizadores', [UtilizadorController::class, 'index'])->name('utilizadores.index');
    Route::get('utilizadores/novo', [UtilizadorController::class, 'create'])->name('utilizadores.create');
    Route::post('utilizadores', [UtilizadorController::class, 'store'])->name('utilizadores.store');
    Route::get('utilizadores/{utilizador}', [UtilizadorController::class, 'edit'])->whereNumber('utilizador')->name('utilizadores.edit');
    Route::put('utilizadores/{utilizador}', [UtilizadorController::class, 'update'])->whereNumber('utilizador')->name('utilizadores.update');
    Route::put('utilizadores/{utilizador}/estado', [UtilizadorController::class, 'alterarEstado'])->whereNumber('utilizador')->name('utilizadores.estado');

    // Catálogos de diagnósticos e de intervenções.
    Route::prefix('catalogos/{catalogo}')->where(['catalogo' => 'diagnosticos|intervencoes|complicacoes|resolucoes'])->name('catalogos.')->group(function () {
        Route::get('/', [CatalogoController::class, 'index'])->name('index');
        Route::post('/', [CatalogoController::class, 'store'])->name('store');
        Route::put('{id}', [CatalogoController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('{id}', [CatalogoController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    // Importações por Excel (lista de espera e referenciações): simulação e confirmação.
    Route::prefix('importar/{tipo}')->where(['tipo' => 'lista-de-espera|referenciacoes'])->name('importar.')->group(function () {
        Route::get('/', [ImportacaoController::class, 'mostrar'])->name('mostrar');
        Route::post('/', [ImportacaoController::class, 'previsualizar'])->name('previsualizar');
        Route::post('confirmar', [ImportacaoController::class, 'aplicar'])->name('aplicar');
        Route::post('cancelar', [ImportacaoController::class, 'cancelar'])->name('cancelar');
    });

    // Perfis e permissões: só o superAdmin.
    Route::middleware('clinico.superadmin')->group(function () {
        Route::get('perfis', [PerfilController::class, 'index'])->name('perfis.index');
        Route::put('perfis', [PerfilController::class, 'update'])->name('perfis.update');
    });
});

// Agendamento cirúrgico
Route::get('agendamento/novo-utente', [AgendamentoController::class, 'novoUtente'])->middleware('can:create internamento')->name('agendamento.novo-utente');
Route::prefix('agendamento')->name('agendamento.')->group(function () {
    Route::middleware('can:show agendamento')->group(function () {
        Route::get('/', [AgendamentoController::class, 'agenda'])->name('agenda');
        Route::get('mapa', [AgendamentoController::class, 'mapa'])->name('mapa');
        Route::get('lista-de-espera', [AgendamentoController::class, 'listaDeEspera'])->name('espera');
        Route::get('lista-de-espera/exportar', [AgendamentoController::class, 'exportarLista'])->name('espera.exportar');
        Route::get('lista-de-espera/{espera}', [AgendamentoController::class, 'editarInscricao'])->whereNumber('espera')->name('espera.edit');
        Route::get('{agendamento}', [AgendamentoController::class, 'editarAgendamento'])->whereNumber('agendamento')->name('edit');
    });
    Route::middleware('can:create agendamento')->group(function () {
        Route::get('utentes/{utente}/inscrever', [AgendamentoController::class, 'criarInscricao'])->whereNumber('utente')->name('espera.create');
        Route::post('utentes/{utente}/inscrever', [AgendamentoController::class, 'guardarInscricao'])->whereNumber('utente')->name('espera.store');
        Route::get('lista-de-espera/{espera}/agendar', [AgendamentoController::class, 'criarAgendamento'])->whereNumber('espera')->name('create');
        Route::post('lista-de-espera/{espera}/agendar', [AgendamentoController::class, 'guardarAgendamento'])->whereNumber('espera')->name('store');
    });
    Route::middleware('can:update agendamento')->group(function () {
        Route::put('lista-de-espera/{espera}', [AgendamentoController::class, 'atualizarInscricao'])->whereNumber('espera')->name('espera.update');
        Route::post('lista-de-espera/{espera}/cancelar', [AgendamentoController::class, 'cancelarInscricao'])->whereNumber('espera')->name('espera.cancel');
        Route::post('ambulatorio/operados', [AgendamentoController::class, 'validarAmbulatorios'])->name('ambulatorio.operados');
        Route::post('ambulatorio/decisoes', [AgendamentoController::class, 'decidirAmbulatorios'])->name('ambulatorio.decisoes');
        Route::post('reordenar', [AgendamentoController::class, 'reordenar'])->name('reorder');
        Route::patch('{agendamento}/hora', [AgendamentoController::class, 'atualizarHora'])->whereNumber('agendamento')->name('hour');
        Route::patch('{agendamento}/sala', [AgendamentoController::class, 'atualizarSala'])->whereNumber('agendamento')->name('room');
        Route::patch('{agendamento}/mover', [AgendamentoController::class, 'moverAgendamento'])->whereNumber('agendamento')->name('move');
        Route::put('{agendamento}', [AgendamentoController::class, 'atualizarAgendamento'])->whereNumber('agendamento')->name('update');
    });
    Route::delete('{agendamento}', [AgendamentoController::class, 'apagarAgendamento'])->whereNumber('agendamento')->middleware('can:delete agendamento')->name('destroy');
});

// Referenciação ao centro de referência
Route::get('referenciacao/novo-utente', [ReferenciacaoController::class, 'novoUtente'])->middleware(['can:create internamento', 'can:create referenciacao'])->name('referenciacao.novo-utente');

Route::prefix('referenciacao')->name('referenciacao.')->group(function () {
    Route::middleware('can:show referenciacao')->group(function () {
        Route::get('/', [ReferenciacaoController::class, 'index'])->name('index');
        Route::get('analise', ReferenciacaoAnaliseController::class)->name('analise');
        Route::get('internamentos/{internamento}', [ReferenciacaoController::class, 'internamento'])->whereNumber('internamento')->name('internamento');
        Route::get('{referenciacao}', [ReferenciacaoController::class, 'editar'])->whereNumber('referenciacao')->name('edit');
    });
    Route::middleware('can:create referenciacao')->group(function () {
        Route::get('utentes/{utente}/nova', [ReferenciacaoController::class, 'criar'])->whereNumber('utente')->name('create');
        Route::post('utentes/{utente}', [ReferenciacaoController::class, 'guardar'])->whereNumber('utente')->name('store');
        Route::post('utentes/{utente}/sinalizar', [ReferenciacaoController::class, 'sinalizar'])->whereNumber('utente')->name('sinalizar');
        Route::post('{referenciacao}/decisoes', [ReferenciacaoController::class, 'guardarDecisao'])->whereNumber('referenciacao')->name('decisoes.store');
    });
    Route::middleware('can:update referenciacao')->group(function () {
        Route::put('decisoes/{decisao}', [ReferenciacaoController::class, 'atualizarDecisao'])->whereNumber('decisao')->name('decisoes.update');
        Route::put('{referenciacao}', [ReferenciacaoController::class, 'atualizar'])->whereNumber('referenciacao')->name('update');
    });
    Route::delete('{referenciacao}', [ReferenciacaoController::class, 'apagar'])->whereNumber('referenciacao')->middleware('can:delete referenciacao')->name('destroy');
});
