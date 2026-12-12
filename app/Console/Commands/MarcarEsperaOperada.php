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
    protected $signature = 'lista-espera:marcar-operados
        {ficheiro : Folha (.xlsx ou .csv) com as colunas Processo e Inscrição}
        {--aplicar : Grava as alterações (sem isto só mostra o que mudaria)}';

    protected $description = 'Passa a «Operado» as inscrições em lista de espera indicadas numa folha (processo + data de inscrição)';

    public function handle(SincronizarOperados $operados): int
    {
        $inscricoes = collect();
        $semInscricao = [];
        $duplicadas = [];
        $jaOperadas = 0;
        $lidas = 0;

        foreach (LeitorDeFolha::linhas((string) $this->argument('ficheiro')) as $linha) {
            $processo = preg_replace('/\D/', '', (string) ($linha['Processo'] ?? ''));
            $dia = LeitorDeFolha::data($linha['Inscrição'] ?? null);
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
