import { useId, useRef, useState } from 'react';

export interface ReferralStat {
    source: string;
    campaign: string;
    visits: number;
}

const tagPattern = /^[a-z0-9][a-z0-9._-]{0,79}$/;
const fieldClass = 'w-full rounded-lg border border-white/10 bg-slate-950 px-3 py-2 text-sm text-slate-100';

export default function BlogReferrals({ url, stats }: { url?: string | null; stats: ReferralStat[] | null }) {
    const id = useId();
    const resultRef = useRef<HTMLInputElement>(null);
    const [source, setSource] = useState('');
    const [campaign, setCampaign] = useState('');
    const [feedback, setFeedback] = useState('');

    const sourceTag = source.trim().toLowerCase();
    const campaignTag = campaign.trim().toLowerCase();
    const validSource = tagPattern.test(sourceTag);
    const validCampaign = campaignTag === '' || tagPattern.test(campaignTag);
    const link = url && stats !== null && validSource && validCampaign ? new URL(url) : null;
    if (link) {
        link.searchParams.set('utm_source', sourceTag);
        if (campaignTag) link.searchParams.set('utm_campaign', campaignTag);
    }

    async function copyLink() {
        if (!link) return;

        try {
            await navigator.clipboard.writeText(link.href);
            setFeedback('Ссылка скопирована.');
        } catch {
            resultRef.current?.focus();
            resultRef.current?.select();
            setFeedback('Ссылка выделена. Скопируйте её вручную.');
        }
    }

    return (
        <details className="mb-6 rounded-xl border border-white/10 bg-slate-900/60 px-4 py-3 text-sm text-slate-300">
            <summary className="cursor-pointer font-semibold text-sky-300">Ссылки для размещения и переходы</summary>
            {stats === null ? (
                <p className="mt-3">Статистика переходов недоступна.</p>
            ) : (
                <>
                    {url && (
                        <div className="mt-4 space-y-3">
                            <p id={`${id}-hint`}>Укажите площадку и скопируйте ссылку. Для меток используйте до 80 символов: латинские буквы, цифры, точки, дефисы и подчёркивания. Начните с буквы или цифры.</p>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <label className="grid gap-1">
                                    Площадка
                                    <input
                                        className={fieldClass} placeholder="habr" value={source} maxLength={80}
                                        aria-describedby={`${id}-hint`} aria-invalid={sourceTag !== '' && !validSource}
                                        onChange={(e) => { setSource(e.target.value); setFeedback(''); }}
                                    />
                                </label>
                                <label className="grid gap-1">
                                    Кампания (необязательно)
                                    <input
                                        className={fieldClass} placeholder="spring-release" value={campaign} maxLength={80}
                                        aria-describedby={`${id}-hint`} aria-invalid={!validCampaign}
                                        onChange={(e) => { setCampaign(e.target.value); setFeedback(''); }}
                                    />
                                </label>
                            </div>
                            <div className="grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto]">
                                <input ref={resultRef} readOnly aria-label="Ссылка для размещения" className={fieldClass} value={link?.href ?? ''} />
                                <button
                                    type="button" disabled={!link} onClick={copyLink}
                                    className="rounded-lg bg-sky-300 px-4 py-2 font-semibold text-slate-950 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    Скопировать ссылку
                                </button>
                            </div>
                            <p role="status">{feedback}</p>
                        </div>
                    )}
                    {stats.length > 0 ? (
                        <div className="mt-4 overflow-x-auto">
                            <table className="w-full text-left">
                                <caption className="pb-2 text-left text-slate-400">Переходы по меткам за всё время · до 50 строк</caption>
                                <thead className="border-b border-white/10 text-slate-400">
                                    <tr><th scope="col" className="py-2 pr-4">Площадка</th><th scope="col" className="pr-4">Кампания</th><th scope="col" className="text-right">Переходы</th></tr>
                                </thead>
                                <tbody>
                                    {stats.map(({ source, campaign, visits }) => (
                                        <tr key={`${source}/${campaign}`} className="border-b border-white/5">
                                            <td className="py-2 pr-4">{source}</td><td className="pr-4">{campaign || '—'}</td><td className="text-right tabular-nums">{visits}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <p className="mt-3 text-slate-400">Переходов по ссылкам с метками пока нет.</p>
                    )}
                </>
            )}
        </details>
    );
}
