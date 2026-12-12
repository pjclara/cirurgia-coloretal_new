<?php

namespace App\Console\Commands;

use App\Models\ListaDeEspera;
use App\Services\SincronizarOperados;
use App\Support\LeitorDeFolha;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Passa a «Operado» as inscrições em lista de espera indicadas numa folha (colunas Processo e Inscrição).
 *
 * A inscrição encontra-se pelo n.º de processo + data de inscrição (a data da lista de espera). Se houver
 * duas ou mais inscrições na mesma data (duplicados), passam todas a operadas; o que não encontra fica listado. Se a inscrição tem
 * agendamentos que não estejam cancelados, passam também a operados.
 *
 * Por omissão só mostra o que mudaria; grava com --aplicar (e guarda um CSV do que mudou, para se poder repor).
 */
class MarcarEsperaOperada extends Command
{
    /** Inscrições a passar a operadas quando não se indica uma folha: [n.º de processo, data de inscrição]. */
    private const INSCRICOES = [
        [14783, '2022-10-12'],
        [69116, '2025-09-03'],
        [89705, '2025-10-16'],
        [92774, '2025-11-26'],
        [118244, '2021-11-18'],
        [186035, '2026-04-07'],
        [229132, '2022-11-30'],
        [234085, '2024-09-18'],
        [318394, '2025-07-09'],
        [368901, '2023-02-28'],
        [370729, '2026-02-11'],
        [372590, '2022-06-30'],
        [1477533, '2022-08-16'],
        [1586199, '2023-03-31'],
        [17199, '2023-03-16'],
        [32654, '2026-02-09'],
        [110794, '2026-03-02'],
        [177319, '2026-01-21'],
        [219455, '2025-10-22'],
        [243447, '2022-11-04'],
        [269126, '2025-10-15'],
        [275187, '2025-07-15'],
        [307679, '2023-03-07'],
        [364222, '2024-12-18'],
        [2130052, '2026-03-16'],
        [27680, '2026-03-02'],
        [38700, '2024-12-04'],
        [148043, '2026-02-23'],
        [216242, '2025-02-04'],
        [226447, '2025-03-27'],
        [243744, '2026-02-23'],
        [250020, '2025-07-09'],
        [2095106, '2025-04-16'],
        [23296, '2022-06-24'],
        [219740, '2022-12-17'],
        [282598, '2022-06-24'],
        [4969, '2022-11-04'],
        [23447, '2023-01-06'],
        [354325, '2022-12-17'],
        [55263, '2023-03-10'],
        [100283, '2022-09-08'],
        [162512, '2025-06-26'],
        [6789, '2021-10-06'],
        [211764, '2022-12-22'],
        [276010, '2026-08-27'],
    ];

    protected $signature = 'lista-espera:marcar-operados
        {ficheiro? : Folha (.xlsx ou .csv) com as colunas Processo e Inscrição; sem ela usa a lista que vem no script}
        {--aplicar : Grava as alterações (sem isto só mostra o que mudaria)}';

    protected $description = 'Passa a «Operado» as inscrições em lista de espera indicadas numa folha (processo + data de inscrição)';

    public function handle(SincronizarOperados $operados): int
    {
        $inscricoes = collect();
        $semInscricao = [];
        $duplicadas = [];
        $jaOperadas = 0;
        $lidas = 0;

        $pares = $this->argument('ficheiro')
            ? (function () {
                foreach (LeitorDeFolha::linhas((string) $this->argument('ficheiro')) as $linha) {
                    yield [preg_replace('/\D/', '', (string) ($linha['Processo'] ?? '')), LeitorDeFolha::data($linha['Inscrição'] ?? null)];
                }
            })()
            : self::INSCRICOES;

        foreach ($pares as [$processo, $dia]) {
            $processo = (string) $processo;
            if ($processo === '' || $dia === null) {
                continue;
            }
            $lidas++;

            $candidatas = ListaDeEspera::query()
                ->whereHas('utente', fn ($u) => $u->where('numero_processo', (int) $processo))
                ->whereDate('data_de_lista', $dia)
                ->with(['agendamentos', 'utente:id,numero_processo'])
                ->get();

            if ($candidatas->isEmpty()) {
                $semInscricao[] = "$processo ($dia)";

                continue;
            }
            // Com duas ou mais inscrições na mesma data (duplicados) passam todas a operadas.
            if ($candidatas->count() > 1) {
                $duplicadas[] = "$processo ($dia): ".$candidatas->count();
            }
            foreach ($candidatas as $c) {
                if ((int) $c->estado_lista_espera === ListaDeEspera::ESTADO_OPERADO) {
                    $jaOperadas++;
                } else {
                    $inscricoes->push($c);
                }
            }
        }

        if ($lidas === 0) {
            $this->error('Não encontrei linhas com Processo e Inscrição: confirme o ficheiro e os cabeçalhos.');

            return self::FAILURE;
        }

        $this->line(sprintf('Linhas lidas: %d · já operadas: %d', $lidas, $jaOperadas));
        $this->info(sprintf('Passam a operadas: %d', $inscricoes->count()));
        $this->line(sprintf('  estados atuais: %s', $inscricoes->countBy(fn ($e) => (int) $e->estado_lista_espera)->sortKeys()->map(fn ($n, $e) => "estado $e: $n")->implode(' · ') ?: '—'));
        if ($semInscricao !== []) {
            $this->warn(sprintf('Sem inscrição encontrada (%d): %s', count($semInscricao), implode(', ', $semInscricao)));
        }
        if ($duplicadas !== []) {
            $this->line(sprintf('Com mais de uma inscrição na mesma data, todas incluídas (%d): %s', count($duplicadas), implode('; ', $duplicadas)));
        }

        if ($inscricoes->isEmpty()) {
            return self::SUCCESS;
        }
        if (! $this->option('aplicar')) {
            $this->newLine();
            $this->comment('Só simulação: nada foi gravado. Faça um backup e volte a correr com --aplicar.');

            return self::SUCCESS;
        }

        $ficheiro = 'espera_operada_'.now()->format('Ymd_His').'.csv';
        $csv = "lista_de_espera_id;processo;estado_anterior_lista;agendamentos_marcados\n";
        DB::transaction(function () use ($inscricoes, $operados, &$csv) {
            foreach ($inscricoes as $e) {
                $agendamentos = $e->agendamentos->reject(fn ($a) => $a->estado() === ListaDeEspera::ESTADO_CANCELADO)->values();
                $csv .= implode(';', [$e->id, $e->utente?->numero_processo, $e->estado_lista_espera, $agendamentos->pluck('id')->implode(',')]).";\n";
                if ($agendamentos->isEmpty()) {
                    $e->update(['estado_lista_espera' => (string) ListaDeEspera::ESTADO_OPERADO]);
                } else {
                    $operados->marcarOperados($agendamentos->each->setRelation('espera', $e));
                }
            }
        });
        Storage::disk('local')->put($ficheiro, $csv);

        $this->info(sprintf('Gravado: %d inscrições passaram a operadas.', $inscricoes->count()));
        $this->line('Registo do que mudou: '.storage_path('app/private/'.$ficheiro));

        return self::SUCCESS;
    }
}
