import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { formatarData } from '../../clinico/formato';
import type { Opcao, PropsPartilhadas } from '../../clinico/tipos';
import { CaixaPesquisa } from '../../components/clinico/caixa-pesquisa';
import { estiloEntrada } from '../../components/clinico/campos';
import { NumeroProcesso } from '../../components/clinico/numero-processo';
import ClinicoLayout from '../../layouts/clinico-layout';

type Linha = {
    id: number;
    data: string | null;
    utente: { id: number | null; nome: string | null; numero_processo: number | null };
    tipo: string | null;
    abordagem: string | null;
    intervencoes: string[];
};

type Props = {
    lista: { data: Linha[]; links: { url: string | null; label: string; active: boolean }[]; total: number };
    filtros: { q: string; ano: number | null; intervencao: number | null };
    anos: number[];
    intervencoes: Opcao[];
};

/** Todas as intervenções realizadas (cirurgias do bloco operatório), da mais recente para a mais antiga. */
export default function CirurgiasRealizadas({ lista, filtros, anos, intervencoes }: Props) {
    const { permissoes } = usePage<PropsPartilhadas>().props.clinico;
    const podeAbrir = permissoes.includes('show internamento');
    const [q, setQ] = useState(filtros.q);
    const filtrar = (novos: Record<string, unknown>) => router.get('/cirurgias', { ...filtros, ...novos }, { preserveState: true, replace: true });

    return (
        <ClinicoLayout titulo="Intervenções realizadas" subtitulo={`${lista.total} cirurgias`} largura="larga">
            <div className="mb-4 flex flex-wrap items-center gap-2">
                <CaixaPesquisa
                    id="q"
                    termo={q}
                    aoEscrever={setQ}
                    aoPesquisar={() => filtrar({ q })}
                    rotulo="Procurar utente"
                    placeholder="Nome ou processo"
                    className="w-56"
                />
                <select
                    value={filtros.ano ?? ''}
                    onChange={(e) => filtrar({ ano: e.target.value || null })}
                    className={`${estiloEntrada} w-auto min-w-0`}
                    aria-label="Ano da cirurgia"
                >
                    <option value="">Todos os anos</option>
                    {anos.map((a) => (
                        <option key={a} value={a}>
                            {a}
                        </option>
                    ))}
                </select>
                <select
                    value={filtros.intervencao ?? ''}
                    onChange={(e) => filtrar({ intervencao: e.target.value || null })}
                    className={`${estiloEntrada} w-auto min-w-0 max-w-xs`}
                    aria-label="Intervenção"
                >
                    <option value="">Todas as intervenções</option>
                    {intervencoes.map((i) => (
                        <option key={i.id} value={i.id}>
                            {i.nome}
                        </option>
                    ))}
                </select>
            </div>

            <div className="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-slate-200 bg-slate-50 text-xs text-slate-600">
                        <tr>
                            <th className="px-4 py-2 font-medium">Data</th>
                            <th className="px-4 py-2 font-medium">Utente</th>
                            <th className="px-4 py-2 font-medium">Intervenção</th>
                            <th className="px-4 py-2 font-medium">Tipo</th>
                            <th className="px-4 py-2 font-medium">Abordagem</th>
                            <th className="px-4 py-2" />
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100">
                        {lista.data.map((c) => (
                            <tr key={c.id}>
                                <td className="px-4 py-2 whitespace-nowrap tabular-nums">{c.data ? formatarData(c.data) : '—'}</td>
                                <td className="px-4 py-2">
                                    {c.utente.id ? (
                                        <Link href={`/utentes/${c.utente.id}`} className="font-medium text-slate-900 hover:underline">
                                            {c.utente.nome ?? 'Utente sem nome'}
                                        </Link>
                                    ) : (
                                        (c.utente.nome ?? '—')
                                    )}
                                    <span className="block text-xs text-slate-600 tabular-nums">
                                        <NumeroProcesso valor={c.utente.numero_processo} />
                                    </span>
                                </td>
                                <td className="px-4 py-2">{c.intervencoes.length > 0 ? c.intervencoes.join(', ') : '—'}</td>
                                <td className="px-4 py-2">{c.tipo ?? '—'}</td>
                                <td className="px-4 py-2">{c.abordagem ?? '—'}</td>
                                <td className="px-4 py-2 text-right">
                                    {podeAbrir && (
                                        <Link href={`/cirurgias/${c.id}`} className="text-slate-600 hover:underline">
                                            Abrir
                                        </Link>
                                    )}
                                </td>
                            </tr>
                        ))}
                        {lista.data.length === 0 && (
                            <tr>
                                <td colSpan={6} className="px-4 py-6 text-center text-slate-600">
                                    Nenhuma cirurgia encontrada.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            {lista.links.length > 3 && (
                <nav className="mt-4 flex flex-wrap gap-1" aria-label="Páginas">
                    {lista.links.map((l, n) => (
                        <Link
                            key={n}
                            href={l.url ?? '#'}
                            preserveScroll
                            className={`rounded px-3 py-1 text-sm ${l.active ? 'bg-[#a3213e] text-white' : 'border border-slate-300 bg-white'} ${!l.url ? 'pointer-events-none opacity-40' : ''}`}
                            dangerouslySetInnerHTML={{ __html: l.label.replace('Previous', 'Anterior').replace('Next', 'Seguinte') }}
                        />
                    ))}
                </nav>
            )}
        </ClinicoLayout>
    );
}

CirurgiasRealizadas.layout = (pagina: React.ReactNode) => pagina;
