import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../layouts/app-layout';
import { useTranslation } from '../../hooks/use-translation';

interface Actor { id: number; name: string; username: string; }
interface ActivityRecord {
    id: number; event: string; description: string | null; actor: Actor | null;
    subject_type: string | null; subject_id: number | null;
    properties: Record<string, unknown> | null; ip_address: string | null;
    user_agent: string | null; created_at: string;
}
interface PaginationLink { url: string | null; label: string; active: boolean; }
interface ActivityLogsPageProps {
    logs: { data: ActivityRecord[]; links: PaginationLink[]; from: number | null; to: number | null; total: number; };
    filters: { search: string; event: string; actor_id: string; date_from: string; date_to: string; };
    events: string[]; actors: Actor[];
    summary: { total: number; today: number; this_week: number; failed_logins: number; };
    event_counts: { event: string; total: number }[];
}

const eventLabels: Record<string, string> = {
    'auth.login_succeeded': 'Login Succeeded',
    'auth.login_failed': 'Login Failed',
    'auth.logout': 'Logout',
    'employee.updated': 'Employee Updated',
    'employee.deactivated': 'Employee Deactivated',
    'employee.reactivated': 'Employee Reactivated',
    'employee.permissions_updated': 'Employee Permissions Updated',
    'employee.invitation.accepted': 'Invitation Accepted',
    'role.created': 'Role Created',
    'role.updated': 'Role Updated',
    'role.permissions_updated': 'Role Permissions Updated',
    'role.deleted': 'Role Deleted',
};
function prettyEvent(event: string, t: (value: string) => string) {
    return t(eventLabels[event] ?? event.replaceAll('.', ' ').replaceAll('_', ' '));
}
function formatDate(value: string) {
    return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value));
}
function DetailValue({ value }: { value: unknown }) {
    if (value === null || value === undefined) return <span className="text-gray-400">—</span>;
    if (typeof value === 'object') {
        return <pre className="max-h-72 overflow-auto whitespace-pre-wrap break-words rounded-lg bg-gray-50 p-3 text-xs text-gray-700 dark:bg-gray-950 dark:text-gray-300">{JSON.stringify(value, null, 2)}</pre>;
    }
    return <span className="break-words">{String(value)}</span>;
}

export default function ActivityLogsIndex({ logs, filters, events, actors, summary, event_counts }: ActivityLogsPageProps) {
    const { t, direction } = useTranslation();
    const [search, setSearch] = useState(filters.search);
    const [event, setEvent] = useState(filters.event);
    const [actorId, setActorId] = useState(filters.actor_id);
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);
    const [selectedLog, setSelectedLog] = useState<ActivityRecord | null>(null);

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/activity-logs', { search, event, actor_id: actorId, date_from: dateFrom, date_to: dateTo }, {
            preserveState: true, preserveScroll: true, replace: true,
        });
    };
    const resetFilters = () => {
        setSearch(''); setEvent(''); setActorId(''); setDateFrom(''); setDateTo('');
        router.get('/activity-logs', {}, { preserveState: true, replace: true });
    };

    const cards = [
        { label: 'Total Events', value: summary.total, icon: '📋' },
        { label: 'Today', value: summary.today, icon: '📅' },
        { label: 'This Week', value: summary.this_week, icon: '📈' },
        { label: 'Failed Logins (7 days)', value: summary.failed_logins, icon: '🔐' },
    ];

    return (
        <AppLayout title={t('Activity Log')}>
            <Head title={t('Activity Log')} />
            <div className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{t('Activity Log')}</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{t('Review system activity and audit history')}</p>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {cards.map((card) => (
                        <div key={card.label} className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                            <div className="flex items-center justify-between">
                                <p className="text-sm font-medium text-gray-500 dark:text-gray-400">{t(card.label)}</p>
                                <span className="text-xl">{card.icon}</span>
                            </div>
                            <p className="mt-3 text-3xl font-bold text-gray-900 dark:text-white">{card.value.toLocaleString()}</p>
                        </div>
                    ))}
                </div>

                <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                    <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900 xl:col-span-2">
                        <h2 className="mb-4 text-lg font-semibold text-gray-900 dark:text-white">{t('Top Events')}</h2>
                        {event_counts.length === 0 ? <p className="text-sm text-gray-500">{t('No activity records found')}</p> : (
                            <div className="space-y-4">
                                {event_counts.map((item) => {
                                    const max = Math.max(...event_counts.map((entry) => entry.total), 1);
                                    return <div key={item.event}>
                                        <div className="mb-1 flex items-center justify-between gap-3 text-sm">
                                            <span className="truncate text-gray-700 dark:text-gray-300">{prettyEvent(item.event, t)}</span>
                                            <span className="font-semibold text-gray-900 dark:text-white">{item.total.toLocaleString()}</span>
                                        </div>
                                        <div className="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                            <div className="h-full rounded-full bg-blue-600" style={{ width: Math.max((item.total / max) * 100, 3) + '%' }} />
                                        </div>
                                    </div>;
                                })}
                            </div>
                        )}
                    </section>
                    <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                        <h2 className="mb-2 text-lg font-semibold text-gray-900 dark:text-white">{t('Audit Protection')}</h2>
                        <p className="text-sm leading-6 text-gray-600 dark:text-gray-400">{t('Activity records are read-only. They cannot be edited or deleted from this screen.')}</p>
                        <div className="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-300">✓ {t('Read-only audit history')}</div>
                    </section>
                </div>

                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <form onSubmit={applyFilters} className="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
                        <input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={t('Search activity...')} className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 outline-none focus:border-blue-500 dark:border-gray-700 dark:bg-gray-950 dark:text-white xl:col-span-2" />
                        <select value={event} onChange={(e) => setEvent(e.target.value)} className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                            <option value="">{t('All Events')}</option>
                            {events.map((item) => <option key={item} value={item}>{prettyEvent(item, t)}</option>)}
                        </select>
                        <select value={actorId} onChange={(e) => setActorId(e.target.value)} className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                            <option value="">{t('All Employees')}</option>
                            {actors.map((actor) => <option key={actor.id} value={actor.id}>{actor.name} (@{actor.username})</option>)}
                        </select>
                        <input type="date" aria-label={t('From Date')} value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950" />
                        <input type="date" aria-label={t('To Date')} value={dateTo} onChange={(e) => setDateTo(e.target.value)} className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950" />
                        <div className="flex flex-wrap gap-2 md:col-span-2 xl:col-span-6">
                            <button type="submit" className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">{t('Apply Filters')}</button>
                            <button type="button" onClick={resetFilters} className="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">{t('Reset')}</button>
                        </div>
                    </form>
                </section>

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-5 py-4 dark:border-gray-800">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white">{t('Activity Log')}</h2>
                        <p className="text-sm text-gray-500 dark:text-gray-400">{logs.from ?? 0}–{logs.to ?? 0} {t('of records')} {logs.total.toLocaleString()}</p>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[900px] text-start text-sm">
                            <thead className="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-950 dark:text-gray-400">
                                <tr>
                                    <th className="px-5 py-3">{t('Event')}</th>
                                    <th className="px-5 py-3">{t('Performed By')}</th>
                                    <th className="px-5 py-3">{t('Date & Time')}</th>
                                    <th className="px-5 py-3">{t('IP Address')}</th>
                                    <th className="px-5 py-3">{t('Details')}</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {logs.data.map((log) => (
                                    <tr key={log.id} className="align-top hover:bg-gray-50/70 dark:hover:bg-gray-800/40">
                                        <td className="px-5 py-4">
                                            <span className="inline-flex rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-300">{prettyEvent(log.event, t)}</span>
                                            {log.description && <p className="mt-2 max-w-xs text-xs text-gray-500 dark:text-gray-400">{log.description}</p>}
                                        </td>
                                        <td className="px-5 py-4">{log.actor ? <><p className="font-medium text-gray-900 dark:text-white">{log.actor.name}</p><p className="text-xs text-gray-500">@{log.actor.username}</p></> : <span className="text-gray-500">{t('System')}</span>}</td>
                                        <td className="whitespace-nowrap px-5 py-4 text-gray-600 dark:text-gray-300">{formatDate(log.created_at)}</td>
                                        <td className="px-5 py-4 font-mono text-xs text-gray-600 dark:text-gray-300">{log.ip_address ?? '—'}</td>
                                        <td className="px-5 py-4"><button type="button" onClick={() => setSelectedLog(log)} className="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:text-blue-300 dark:hover:bg-blue-950">{t('View Details')}</button></td>
                                    </tr>
                                ))}
                                {logs.data.length === 0 && <tr><td colSpan={5} className="px-5 py-12 text-center text-gray-500">{t('No activity records found')}</td></tr>}
                            </tbody>
                        </table>
                    </div>
                    {logs.links.length > 3 && <div className="flex flex-wrap items-center justify-center gap-1 border-t border-gray-200 p-4 dark:border-gray-800">
                        {logs.links.map((link, index) => <Link key={index} href={link.url ?? '#'} preserveScroll className={'rounded-lg px-3 py-2 text-sm ' + (link.active ? 'bg-blue-600 text-white' : 'border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800') + (!link.url ? ' pointer-events-none opacity-40' : '')}>{link.label.replace('&laquo;', '‹').replace('&raquo;', '›')}</Link>)}
                    </div>}
                </section>
            </div>

            {selectedLog && <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="presentation" onMouseDown={(e) => { if (e.target === e.currentTarget) setSelectedLog(null); }}>
                <div role="dialog" aria-modal="true" aria-labelledby="activity-detail-title" dir={direction} className="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900">
                    <div className="flex items-start justify-between gap-4">
                        <div><h2 id="activity-detail-title" className="text-xl font-bold text-gray-900 dark:text-white">{t('Activity Details')}</h2><p className="mt-1 text-sm text-gray-500">{prettyEvent(selectedLog.event, t)} · {formatDate(selectedLog.created_at)}</p></div>
                        <button type="button" onClick={() => setSelectedLog(null)} className="rounded-lg border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">{t('Close')}</button>
                    </div>
                    <div className="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div className="rounded-lg bg-gray-50 p-3 dark:bg-gray-950"><p className="mb-1 text-xs text-gray-500">{t('Performed By')}</p><p className="font-medium">{selectedLog.actor?.name ?? t('System')}</p><p className="text-xs text-gray-500">{selectedLog.actor ? '@' + selectedLog.actor.username : ''}</p></div>
                        <div className="rounded-lg bg-gray-50 p-3 dark:bg-gray-950"><p className="mb-1 text-xs text-gray-500">{t('IP Address')}</p><p className="font-mono text-sm">{selectedLog.ip_address ?? '—'}</p></div>
                        <div className="rounded-lg bg-gray-50 p-3 dark:bg-gray-950"><p className="mb-1 text-xs text-gray-500">{t('Subject')}</p><p className="break-all text-sm">{selectedLog.subject_type ?? '—'} {selectedLog.subject_id ? '#' + selectedLog.subject_id : ''}</p></div>
                        <div className="rounded-lg bg-gray-50 p-3 dark:bg-gray-950"><p className="mb-1 text-xs text-gray-500">{t('Browser / Device')}</p><p className="break-words text-xs">{selectedLog.user_agent ?? '—'}</p></div>
                    </div>
                    {selectedLog.description && <p className="mt-4 text-sm text-gray-600 dark:text-gray-300">{selectedLog.description}</p>}
                    <div className="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div><h3 className="mb-2 font-semibold text-gray-900 dark:text-white">{t('Old Values')}</h3><DetailValue value={selectedLog.properties?.old ?? null} /></div>
                        <div><h3 className="mb-2 font-semibold text-gray-900 dark:text-white">{t('New Values')}</h3><DetailValue value={selectedLog.properties?.new ?? null} /></div>
                    </div>
                    {selectedLog.properties && !('old' in selectedLog.properties) && !('new' in selectedLog.properties) && <div className="mt-5"><h3 className="mb-2 font-semibold text-gray-900 dark:text-white">{t('Properties')}</h3><DetailValue value={selectedLog.properties} /></div>}
                </div>
            </div>}
        </AppLayout>
    );
}
