import { dayTitle, kyivDate, kyivTime } from '@crew/core';
import { useInfiniteQuery } from '@tanstack/react-query';
import { History } from 'lucide-react';
import { api } from '../shared';
import { Avatar, Button, Empty, Failure, Loading, Page, Panel } from '../ui';

export function AuditPage() {
    const query = useInfiniteQuery({
        queryKey: ['audit', 'all'],
        queryFn: ({ pageParam }) => api.audit(pageParam),
        initialPageParam: null as number | null,
        getNextPageParam: (page) => (page.hasMore ? page.entries.at(-1)?.id : undefined),
    });
    const entries = query.data?.pages.flatMap((page) => page.entries) ?? [];
    const days = Map.groupBy(entries, (entry) => kyivDate(new Date(entry.at)));

    return (
        <Page title="Журнал змін" note="Хто, що й коли змінив. Записи не можна виправити чи видалити">
            {query.data === undefined
                ? query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading />
                : entries.length === 0 ? <Empty icon={History} title="Змін ще не було" /> : [...days].map(([day, list]) => (
                    <section key={day} className="grid gap-2">
                        <h2 className="text-[13px] font-medium text-muted">{dayTitle(day)}</h2>
                        <Panel>
                            <ol className="divide-y divide-line">
                                {list.map((entry) => (
                                    <li key={entry.id} className="flex items-start gap-3 px-5 py-3">
                                        <Avatar name={entry.actorName} small />
                                        <div className="min-w-0 flex-1"><p>{entry.summary}</p><p className="text-[13px] text-muted">{entry.actorName}</p></div>
                                        <time dateTime={entry.at} className="text-[13px] text-muted tabular-nums">{kyivTime(entry.at)}</time>
                                    </li>
                                ))}
                            </ol>
                        </Panel>
                    </section>
                ))}
            {query.hasNextPage && <Button className="justify-self-center" busy={query.isFetchingNextPage} onClick={() => void query.fetchNextPage()}>Показати давніші</Button>}
        </Page>
    );
}
