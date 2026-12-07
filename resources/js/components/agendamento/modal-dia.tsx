import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { CATEGORIAS, NOMES_DIA, type Categoria } from '../../clinico/agendamento';
import { formatarData } from '../../clinico/formato';
import type { Opcao } from '../../clinico/tipos';
import { Botao } from '../clinico/campos';
import { EtiquetaCr } from '../clinico/etiqueta-cr';
import { NumeroProcesso } from '../clinico/numero-processo';

export type ItemDoDia = {
    id: number;
    utente: { id: number | null; nome: string | null; numero_processo: number | null; cr: boolean };
    intervencoes: string[];
    hora: string | null;
    sala: string | null;
    categoria: Categoria;
    estado: number | null;
    responsavel: string | null;
};

/** Sem hora vai para o fim; o resto por hora (HH:MM). */
const porHora = (a: ItemDoDia, b: ItemDoDia) => (a.hora ?? '99:99').localeCompare(b.hora ?? '99:99');

/** Doentes de um dia agrupados por sala, com a ordem ajustável arrastando (ou por hora). */
export function ModalDia({
    data,
    itens,
    salas: opcoesDeSala,
    podeOrdenar,
    aoFechar,
}: {
    data: string;
    itens: ItemDoDia[];
    salas: Opcao[];
    podeOrdenar: boolean;
    aoFechar: () => void;
}) {
    const [arrastado, setArrastado] = useState<number | null>(null);
    /** Pedidos em curso: enquanto houver algum, o modal mostra «A atualizar…» e fica bloqueado. */
    const [pendentes, setPendentes] = useState(0);
    const aAtualizar = pendentes > 0;
    const pedir = (metodo: 'patch' | 'post', url: string, dados: Record<string, unknown>) =>
        router[metodo](url, dados as never, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setPendentes((n) => n + 1),
            onFinish: () => setPendentes((n) => n - 1),
        });
    const mudarSala = (id: number, salaId: number) => pedir('patch', `/agendamento/${id}/sala`, { sala_id: salaId });
    const d = new Date(data + 'T00:00:00');

    // A ordem do dia vem do servidor; as salas aparecem pela ordem em que surgem.
    const salas = [...Map.groupBy(itens, (a) => a.sala ?? '')];

    /** Guarda a ordem do dia inteiro, trocando só as posições ocupadas pelos doentes desta sala. */
    const guardar = (sala: string, novaOrdem: ItemDoDia[]) => {
        const fila = [...novaOrdem];
        const ids = itens.map((a) => ((a.sala ?? '') === sala ? fila.shift()!.id : a.id));
        pedir('post', '/agendamento/reordenar', { data, ids });
    };
    const largar = (sala: string, doentes: ItemDoDia[], destino: number) => {
        if (arrastado === null || arrastado === destino) return;
        const origem = doentes.find((a) => a.id === arrastado);
        if (!origem) return;
        const nova = doentes.filter((a) => a.id !== arrastado);
        nova.splice(nova.findIndex((a) => a.id === destino) + (doentes.indexOf(origem) < doentes.findIndex((a) => a.id === destino) ? 1 : 0), 0, origem);
        guardar(sala, nova);
    };

    return (
        <Dialog open onOpenChange={(aberto) => !aberto && aoFechar()}>
            <DialogContent className="flex max-h-[90vh] max-w-3xl flex-col gap-3 bg-white text-slate-900">
                <DialogHeader>
                    <DialogTitle>
                        {NOMES_DIA[d.getDay()]}, {formatarData(data)}
                    </DialogTitle>
                    <DialogDescription>
                        {itens.length} {itens.length === 1 ? 'doente' : 'doentes'}
                        {podeOrdenar && ' · arraste as linhas para mudar a ordem dentro de cada sala'}
                        {aAtualizar && (
                            <span role="status" className="ml-2 inline-flex items-center gap-1.5 font-medium text-[#a3213e]">
                                <span className="size-3 animate-spin rounded-full border-2 border-current border-t-transparent" aria-hidden="true" />
                                A atualizar…
                            </span>
                        )}
                    </DialogDescription>
                </DialogHeader>

                <div aria-busy={aAtualizar} className={`min-h-0 flex-1 space-y-4 overflow-y-auto pr-1 transition-opacity ${aAtualizar ? 'pointer-events-none opacity-60' : ''}`}>
                    {itens.length === 0 && <p className="text-sm text-slate-500">Sem cirurgias agendadas neste dia.</p>}
                    {salas.map(([sala, doentes]) => (
                        <section key={sala}>
                            <div className="mb-1 flex items-center justify-between border-b border-slate-300 pb-1">
                                <h3 className="text-sm font-semibold">{sala ? `Sala ${sala}` : 'Sem sala'}</h3>
                                {podeOrdenar && doentes.length > 1 && (
                                    <Botao variante="secundario" onClick={() => guardar(sala, [...doentes].sort(porHora))}>
                                        Ordenar por hora
                                    </Botao>
                                )}
                            </div>
                            <ul className="space-y-1">
                                {doentes.map((a, n) => (
                                    <li
                                        key={a.id}
                                        draggable={podeOrdenar}
                                        onDragStart={() => setArrastado(a.id)}
                                        onDragEnd={() => setArrastado(null)}
                                        onDragOver={(e) => arrastado !== null && e.preventDefault()}
                                        onDrop={(e) => {
                                            e.preventDefault();
                                            largar(sala, doentes, a.id);
                                            setArrastado(null);
                                        }}
                                        className={`flex items-baseline gap-3 rounded border-l-4 bg-white px-3 py-2 text-sm ring-1 ring-slate-200 ${CATEGORIAS[a.categoria].faixa} ${
                                            podeOrdenar ? 'cursor-grab' : ''
                                        } ${arrastado === a.id ? 'opacity-40' : ''} ${a.estado === 4 ? 'opacity-60' : ''}`}
                                    >
                                        <span className="w-5 shrink-0 text-xs text-slate-500 tabular-nums">{n + 1}.</span>
                                        {podeOrdenar ? (
                                            <input
                                                type="time"
                                                key={`${a.id}-${a.hora ?? ''}`}
                                                defaultValue={a.hora ?? ''}
                                                aria-label="Hora"
                                                draggable={false}
                                                onBlur={(e) =>
                                                    e.target.value !== (a.hora ?? '') &&
                                                    pedir('patch', `/agendamento/${a.id}/hora`, { hora: e.target.value || null })
                                                }
                                                className="w-24 shrink-0 rounded border border-slate-300 px-1 py-0.5 text-xs tabular-nums"
                                            />
                                        ) : (
                                            <span className="w-12 shrink-0 text-xs text-slate-600 tabular-nums">{a.hora ?? '—'}</span>
                                        )}
                                        <div className={`min-w-0 flex-1 ${a.estado === 5 ? 'line-through decoration-2 opacity-70' : ''}`}>
                                            <span className="font-semibold">{a.utente.nome ?? 'Utente sem ficha'}</span>
                                            {a.utente.cr && <EtiquetaCr />}
                                            <span className="ml-2 text-xs text-slate-600 tabular-nums">
                                                <NumeroProcesso valor={a.utente.numero_processo} />
                                            </span>
                                            <p className="text-xs text-slate-600">
                                                {[a.intervencoes.join(', ') || 'Sem intervenção', a.responsavel].filter(Boolean).join(' · ')}
                                            </p>
                                        </div>
                                        {podeOrdenar && (
                                            <select
                                                aria-label="Sala"
                                                value={opcoesDeSala.find((s) => s.nome === a.sala)?.id ?? ''}
                                                onChange={(e) => mudarSala(a.id, Number(e.target.value))}
                                                className="shrink-0 rounded border border-slate-300 bg-white px-1 py-0.5 text-xs"
                                            >
                                                {!opcoesDeSala.some((s) => s.nome === a.sala) && <option value="">Sem sala</option>}
                                                {opcoesDeSala.map((s) => (
                                                    <option key={s.id} value={s.id}>
                                                        Sala {s.nome}
                                                    </option>
                                                ))}
                                            </select>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    ))}
                </div>
            </DialogContent>
        </Dialog>
    );
}
