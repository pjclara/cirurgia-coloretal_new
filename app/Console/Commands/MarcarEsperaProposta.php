<?php

namespace App\Console\Commands;

use App\Models\ListaDeEspera;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Limpa a lista de espera: as inscrições que estão «Agendado» mas já não têm nenhum agendamento no bloco
 * (nem um que não esteja cancelado) voltam a «Proposto», para poderem ser agendadas de novo.
 *
 * Por omissão só mostra o que mudaria; grava com --aplicar (e guarda um CSV do que mudou, para se poder repor).
 */
class MarcarEsperaProposta extends Command
{
    protected $signature = 'lista-espera:marcar-propostos
        {--aplicar : Grava as alterações (sem isto só mostra o que mudaria)}';

    protected $description = 'Passa a «Proposto» as inscrições em lista de espera «Agendado» que já não têm agendamento no bloco';

    public function handle(): int
    {
        $estadoDoAgendamento = 'coalesce(estado_de_agendamento_id, cast(estado_de_agendamento as unsigned))';

        $inscricoes = ListaDeEspera::query()
            ->where('estado_lista_espera', ListaDeEspera::ESTADO_AGENDADO)
            ->whereDoesntHave('agendamentos', fn ($q) => $q->whereRaw('('.$estadoDoAgendamento.' is null or '.$estadoDoAgendamento.' <> ?)', [ListaDeEspera::ESTADO_CANCELADO]))
            ->with('utente:id,numero_processo')
            ->orderBy('id')
            ->get();

        $this->info(sprintf('Inscrições «Agendado» sem agendamento ativo no bloco: %d', $inscricoes->count()));
        if ($inscricoes->isEmpty()) {
            return self::SUCCESS;
        }

        if (! $this->option('aplicar')) {
            foreach ($inscricoes->take(8) as $e) {
                $this->line(sprintf('  inscrição %d · processo %s', $e->id, $e->utente?->numero_processo ?? '?'));
            }
            $this->newLine();
            $this->comment('Só simulação: nada foi gravado. Faça um backup e volte a correr com --aplicar.');

            return self::SUCCESS;
        }

        $ficheiro = 'espera_proposta_'.now()->format('Ymd_His').'.csv';
        $csv = "lista_de_espera_id;processo;estado_anterior\n";
        foreach ($inscricoes as $e) {
            $csv .= implode(';', [$e->id, $e->utente?->numero_processo ?? '', $e->estado_lista_espera]).";\n";
        }
        Storage::disk('local')->put($ficheiro, $csv);

        ListaDeEspera::query()->whereIn('id', $inscricoes->pluck('id'))->update(['estado_lista_espera' => (string) ListaDeEspera::ESTADO_PROPOSTO]);

        $this->info(sprintf('Gravado: %d inscrições passaram a «Proposto».', $inscricoes->count()));
        $this->line('Registo do que mudou: '.storage_path('app/private/'.$ficheiro));

        return self::SUCCESS;
    }
}
