import { formatMinutesShort, formatMoney } from '@crew/core';
import { useQuery } from '@tanstack/react-query';
import { Download, Users } from 'lucide-react';
import { useState } from 'react';
import { api, MonthSwitch, useUiStore, type PayrollRow } from '../shared';
import { Button, cn, DataTable, Empty, Failure, Loading, Page, Panel, PersonCell, type Column } from '../ui';
import { PersonMoney } from './PersonMoney';

type Field = 'opening' | 'accrued' | 'advances' | 'payouts' | 'closing' | 'minutes';

export function PayrollPage() {
    const { month } = useUiStore();
    const query = useQuery({ queryKey: ['payroll', month], queryFn: () => api.payroll(month) });
    const [openId, setOpenId] = useState<string | null>(null);
    const open = query.data?.find((row) => row.personId === openId) ?? null;

    return (
        <Page title="Зарплата" note="Натисніть на рядок, щоб видати гроші або змінити ставку" actions={<><MonthSwitch /><Button onClick={() => { location.assign(`/api/admin/payroll/${month}/export`); }}><Download />Excel</Button></>}>
            {query.data === undefined
                ? query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading rows={10} />
                : query.data.length === 0 ? <Empty icon={Users} title="Ще немає людей">Додайте їх у розділі «Люди».</Empty> : <Report rows={query.data} onOpen={(row) => { setOpenId(row.personId); }} />}
            {open && <PersonMoney key={open.personId} row={open} month={month} onClose={() => { setOpenId(null); }} />}
        </Page>
    );
}

function Report({ rows, onOpen }: { rows: PayrollRow[]; onOpen: (row: PayrollRow) => void }) {
    const total = (field: Field): number => rows.reduce((sum, row) => sum + row.statement[field], 0);
    const money = (key: Field, title: string, className?: string): Column<PayrollRow> => ({
        key, title, numeric: true, sort: (row) => row.statement[key], render: (row) => formatMoney(row.statement[key]), footer: formatMoney(total(key)), ...(className === undefined ? {} : { className }),
    });
    const columns: Column<PayrollRow>[] = [
        { key: 'name', title: 'Працівник', sort: (row) => row.name, render: (row) => <PersonCell name={row.name} note={row.crewName} />, footer: 'Разом' },
        { key: 'minutes', title: 'Години', numeric: true, sort: (row) => row.statement.minutes, render: (row) => formatMinutesShort(row.statement.minutes), footer: formatMinutesShort(total('minutes')) },
        { key: 'hourly', title: 'Ставка', numeric: true, sort: (row) => row.statement.hourly, render: ({ statement }) => (statement.hourly === null ? <span className="text-bad">немає</span> : formatMoney(statement.hourly)) },
        money('opening', 'На початок', 'text-muted'),
        money('accrued', 'Нараховано'),
        money('advances', 'Аванси'),
        money('payouts', 'Виплати'),
        { ...money('closing', 'До виплати'), render: ({ statement }) => <span className={cn('font-semibold', statement.closing < 0 && 'text-bad')}>{formatMoney(statement.closing)}</span> },
    ];
    const debts = rows.filter((row) => row.statement.closing < 0);

    return (
        <>
            <Panel className="grid divide-line max-sm:divide-y sm:grid-cols-3 sm:divide-x">
                <Total label="До виплати" value={rows.reduce((sum, row) => sum + Math.max(0, row.statement.closing), 0)} note={debts.length === 0 ? 'боргів працівників немає' : `винні компанії: ${debts.length}`} />
                <Total label="Нараховано за місяць" value={total('accrued')} note={`${formatMinutesShort(total('minutes'))} годин`} />
                <Total label="Видано за місяць" value={total('advances') + total('payouts')} note={`з них аванси ${formatMoney(total('advances'))}`} />
            </Panel>
            <DataTable label="Зарплата за місяць" rows={rows} columns={columns} rowKey={(row) => row.personId} onOpen={onOpen} />
        </>
    );
}

function Total({ label, value, note }: { label: string; value: number; note: string }) {
    return (
        <div className="px-5 py-4">
            <p className="text-muted">{label}</p>
            <p className="mt-1 text-2xl font-semibold tracking-tight tabular-nums">{formatMoney(value)}</p>
            <p className="mt-0.5 text-[13px] text-muted">{note}</p>
        </div>
    );
}
