import type { Mark, Shift } from '@crew/api';
import { dayTitle, formatMinutes, kyivMonth, kyivTime, monthTitle, weekday } from '@crew/core';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, useParams } from '@tanstack/react-router';
import { CalendarX2, ChevronRight, Pencil, Plus, RotateCcw } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { toast } from 'sonner';
import { api, describeMark, presenceLabels, statusLabels, useIsOwner, type PersonSheet } from '../shared';
import { Badge, Button, cn, DataTable, Dialog, Empty, Failure, FormError, Loading, Page, Panel, ReasonDialog, Tooltip, type Column } from '../ui';
import { ShiftDialog } from './ShiftDialog';

export function PersonSheetPage() {
    const { month, personId } = useParams({ from: '/timesheets/$month/$personId' });
    const query = useQuery({ queryKey: ['timesheets', month, personId], queryFn: () => api.personSheet(month, personId) });
    if (query.data === undefined) return <Page title="Табель">{query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading />}</Page>;
    return <Sheet sheet={query.data} month={month} />;
}

function Sheet({ sheet, month }: { sheet: PersonSheet; month: string }) {
    const [editing, setEditing] = useState<Shift | 'new' | null>(null);
    const [photo, setPhoto] = useState<string | null>(null);
    const { status, note } = sheet.timesheet;
    const finished = sheet.shifts.filter((shift) => shift.minutes !== null);
    const minutes = finished.reduce((sum, shift) => sum + (shift.minutes ?? 0), 0);
    const marks = sheet.shifts.flatMap((shift) => [shift.start, shift.finish]).filter((mark): mark is Mark => mark !== null && mark.presence !== 'manual');
    const onSite = marks.filter((mark) => mark.presence === 'on_site').length;
    const editable = status === 'open';

    const columns: Column<Shift>[] = [
        {
            key: 'date', title: 'День', sort: (shift) => shift.startedAt, className: 'whitespace-nowrap',
            render: (shift) => <><span className="font-medium">{dayTitle(shift.date)}</span><span className="text-muted">, {weekday(shift.date)}</span></>,
        },
        {
            key: 'site', title: 'Об’єкт', sort: (shift) => shift.siteName, className: 'min-w-44',
            render: (shift) => <>{shift.siteName}{shift.correctionReason !== null && <span className="block text-[13px] text-muted">Виправлено: {shift.correctionReason}</span>}</>,
        },
        { key: 'time', title: 'Відмітки', className: 'min-w-64', render: (shift) => <Marks shift={shift} /> },
        { key: 'minutes', title: 'Час', numeric: true, sort: (shift) => shift.minutes, render: (shift) => (shift.minutes === null ? <Badge tone="ok">Триває</Badge> : <span className="font-medium">{formatMinutes(shift.minutes)}</span>) },
        {
            key: 'photos', title: 'Фото',
            render: (shift) => (shift.photos.length === 0 ? <span className="text-faint">немає</span> : (
                <span className="flex items-center gap-1">
                    {shift.photos.slice(0, 3).map((id) => (
                        <button key={id} type="button" aria-label="Відкрити фото" onClick={() => { setPhoto(id); }}><img src={`/api/admin/photos/${id}`} alt="" loading="lazy" className="size-9 rounded-md border border-line object-cover" /></button>
                    ))}
                    {shift.photos.length > 3 && <span className="text-[13px] text-muted">+{shift.photos.length - 3}</span>}
                </span>
            )),
        },
        {
            key: 'actions', title: 'Дії', hideTitle: true, className: 'w-0 py-1',
            render: (shift) => (editable ? <Button size="iconSmall" look="ghost" aria-label={`Виправити ${dayTitle(shift.date)}`} onClick={() => { setEditing(shift); }}><Pencil /></Button> : null),
        },
    ];

    return (
        <Page
            title={sheet.name}
            note={(
                <nav aria-label="Шлях" className="flex items-center gap-1">
                    <Link to="/timesheets" className="hover:text-ink">Табель</Link><ChevronRight className="size-3.5" aria-hidden />{monthTitle(month)}
                </nav>
            )}
            actions={<>{editable && <Button onClick={() => { setEditing('new'); }}><Plus />Внести зміну</Button>}<StatusActions sheet={sheet} month={month} /></>}
        >
            <Panel className="grid grid-cols-2 divide-line max-lg:[&>*:nth-child(n+3)]:border-t lg:grid-cols-4 lg:divide-x">
                <Fact label="Відпрацьовано">{formatMinutes(minutes)}</Fact>
                <Fact label="Змін">{sheet.shifts.length}<span className="ml-2 text-sm font-normal text-muted">у середньому {formatMinutes(finished.length === 0 ? 0 : Math.round(minutes / finished.length))}</span></Fact>
                <Fact label="Відмітки на об’єкті">{marks.length === 0 ? 'немає' : `${onSite} з ${marks.length}`}</Fact>
                <Fact label="Стан табеля"><Badge tone={statusLabels[status][0]}>{statusLabels[status][1]}</Badge></Fact>
            </Panel>
            {note !== null && <p className="flex items-start gap-2 rounded-lg bg-warn-soft px-4 py-2.5 text-warn"><RotateCcw className="mt-0.5 size-4 shrink-0" aria-hidden />Повернуто на виправлення: {note}</p>}
            {sheet.shifts.length === 0
                ? <Empty icon={CalendarX2} title="Змін немає">У цьому місяці людина не працювала.</Empty>
                : <DataTable label="Зміни за місяць" rows={sheet.shifts} columns={columns} rowKey={(shift) => shift.id} />}
            {editing !== null && <ShiftDialog shift={editing === 'new' ? null : editing} personId={sheet.personId} month={month} onClose={() => { setEditing(null); }} />}
            <Dialog title="Фото роботи" wide open={photo !== null} onClose={() => { setPhoto(null); }}>
                {photo !== null && <img src={`/api/admin/photos/${photo}`} alt="Фото роботи" className="w-full rounded-lg" />}
            </Dialog>
        </Page>
    );
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
    return <div className="border-line px-5 py-4"><p className="text-[13px] text-muted">{label}</p><p className="mt-1 text-lg font-semibold tabular-nums">{children}</p></div>;
}

/** Start and finish on one line, details of each mark on hover or focus. */
function Marks({ shift }: { shift: Shift }) {
    return (
        <span className="flex flex-wrap items-center gap-x-2 gap-y-1">
            <MarkTime at={shift.startedAt} mark={shift.start} />
            <span className="h-px w-5 bg-line-strong" aria-hidden />
            {shift.finishedAt !== null && shift.finish ? <MarkTime at={shift.finishedAt} mark={shift.finish} /> : <span className="text-muted">на зміні</span>}
        </span>
    );
}

const dots = { on_site: 'bg-ok', uncertain: 'bg-warn', off_site: 'bg-bad', manual: 'bg-line-strong' };

function MarkTime({ at, mark }: { at: string; mark: Mark }) {
    const [tone, label] = presenceLabels[mark.presence];
    const details = [
        `${label}, ${describeMark(mark)}`,
        mark.deferred ? `Відправлено без зв’язку, надійшло о ${kyivTime(mark.receivedAt)}` : null,
        mark.clockSuspect ? 'Годинник телефона помітно відрізняється від сервера' : null,
    ].filter((line) => line !== null);
    return (
        <Tooltip text={details.map((line) => <span key={line} className="block">{line}</span>)}>
            <span tabIndex={0} className="inline-flex items-center gap-1.5 rounded-md tabular-nums">
                <span className={cn('size-2 rounded-full', dots[mark.presence])} aria-hidden />{kyivTime(at)}
                {mark.presence === 'on_site' ? <span className="sr-only">{label}</span> : <Badge tone={tone}>{label}{mark.presence === 'off_site' && mark.distanceMeters !== null ? `, ${mark.distanceMeters} м` : ''}</Badge>}
                {mark.deferred && <Badge tone="quiet">Без зв’язку</Badge>}
                {mark.clockSuspect && <Badge tone="warn">Годинник</Badge>}
            </span>
        </Tooltip>
    );
}

function StatusActions({ sheet, month }: { sheet: PersonSheet; month: string }) {
    const client = useQueryClient();
    const isOwner = useIsOwner();
    const [asking, setAsking] = useState(false);
    const refresh = () => client.invalidateQueries({ queryKey: ['timesheets'] });
    const submit = useMutation({ mutationFn: () => api.submitSheet(month, sheet.personId), onSuccess: () => { toast.success('Табель подано'); }, onSettled: refresh });
    const approve = useMutation({ mutationFn: () => api.approveSheet(month, sheet.personId), onSuccess: () => { toast.success('Табель затверджено'); }, onSettled: refresh });
    const { status } = sheet.timesheet;

    return (
        <>
            <FormError error={submit.error ?? approve.error} />
            {status === 'open' && month < kyivMonth(new Date()) && <Button look="main" busy={submit.isPending} onClick={() => { submit.mutate(); }}>Подати на затвердження</Button>}
            {status !== 'open' && isOwner && <Button onClick={() => { setAsking(true); }}>{status === 'approved' ? 'Відкрити для виправлень' : 'Повернути'}</Button>}
            {status === 'submitted' && isOwner && <Button look="main" busy={approve.isPending} onClick={() => { approve.mutate(); }}>Затвердити</Button>}
            {asking && (
                <ReasonDialog
                    title={status === 'approved' ? 'Відкрити затверджений табель' : 'Повернути на виправлення'}
                    action={status === 'approved' ? 'Відкрити' : 'Повернути'}
                    save={(reason) => api.reopenSheet(month, sheet.personId, reason)}
                    onDone={() => { setAsking(false); void refresh(); }}
                    onClose={() => { setAsking(false); }}
                />
            )}
        </>
    );
}
