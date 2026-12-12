<?php

namespace App\Console\Commands;

use App\Models\ListaDeEspera;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Limpa a lista de espera: as inscrições ainda «Proposto» ou «Pendente» que já têm um agendamento no bloco
 * (não cancelado e ainda não operado) passam a «Agendado».
 *
 * Por omissão só mostra o que mudaria; grava com --aplicar (e guarda um CSV do que mudou, para se poder repor).
 */
class MarcarEsperaAgendada extends Command
{
    protected $signature = 'lista-espera:marcar-agendados
        {--aplicar : Grava as alterações (sem isto só mostra o que mudaria)}';

    protected $description = 'Passa a «Agendado» as inscrições em lista de espera que já têm agendamento no bloco';

    public function handle(): int
    {
        $estadoDoAgendamento = 'coalesce(estado_de_agendamento_id, cast(estado_de_agendamento as unsigned))';

        $inscricoes = ListaDeEspera::query()
            ->whereIn('estado_lista_espera', [ListaDeEspera::ESTADO_PROPOSTO, ListaDeEspera::ESTADO_PENDENTE])
            ->whereHas('agendamentos', fn ($q) => $q->whereRaw($estadoDoAgendamento.' in (?, ?, ?)', [
                ListaDeEspera::ESTADO_PROPOSTO, ListaDeEspera::ESTADO_PENDENTE, ListaDeEspera::ESTADO_AGENDADO,
            ]))
            ->with('utente:id,numero_processo')
            ->orderBy('id')
            ->get();

        $this->info(sprintf('Inscrições com agendamento por operar que ainda não estão «Agendado»: %d', $inscricoes->count()));
        if ($inscricoes->isEmpty()) {
            return self::SUCCESS;
        }

        if (! $this->option('aplicar')) {
            foreach ($inscricoes->take(8) as $e) {
                $this->line(sprintf('  inscrição %d · processo %s · estado atual %s', $e->id, $e->utente?->numero_processo ?? '?', $e->estado_lista_espera));
            }
            $this->newLine();
            $this->comment('Só simulação: nada foi gravado. Faça um backup e volte a correr com --aplicar.');

            return self::SUCCESS;
        }

        $ficheiro = 'espera_agendada_'.now()->format('Ymd_His').'.csv';
        $csv = "lista_de_espera_id;processo;estado_anterior\n";
        foreach ($inscricoes as $e) {
            $csv .= implode(';', [$e->id, $e->utente?->numero_processo ?? '', $e->estado_lista_espera]).";\n";
        }
        Storage::disk('local')->put($ficheiro, $csv);

        ListaDeEspera::query()->whereIn('id', $inscricoes->pluck('id'))->update(['estado_lista_espera' => (string) ListaDeEspera::ESTADO_AGENDADO]);

        $this->info(sprintf('Gravado: %d inscrições passaram a «Agendado».', $inscricoes->count()));
        $this->line('Registo do que mudou: '.storage_path('app/private/'.$ficheiro));

        return self::SUCCESS;
    }
}
