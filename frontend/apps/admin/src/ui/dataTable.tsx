import { nextSort, sortBy, toggleAll, type Sort, type SortValue } from '@crew/core';
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-react';
import { useMemo, useState, type ReactNode } from 'react';
import { cn } from './cn';
import { Panel } from './parts';

export interface Column<T> {
    key: string;
    title: string;
    render: (row: T) => ReactNode;
    /** Makes the column sortable. */
    sort?: (row: T) => SortValue;
    numeric?: boolean;
    className?: string;
    footer?: ReactNode;
    /** For columns without a visible title, such as actions. */
    hideTitle?: boolean;
}

interface Props<T> {
    label: string;
    rows: readonly T[];
    columns: readonly Column<T>[];
    rowKey: (row: T) => string;
    onOpen?: (row: T) => void;
    selection?: { selected: ReadonlySet<string>; onChange: (selected: Set<string>) => void };
    dimmed?: (row: T) => boolean;
}

/** One table for the whole panel: sorting, selection, totals. Wide content scrolls inside, the header stays. */
export function DataTable<T>({ label, rows, columns, rowKey, onOpen, selection, dimmed }: Props<T>) {
    const [sort, setSort] = useState<Sort | null>(null);
    const sorted = useMemo(() => {
        const valueOf = columns.find((column) => column.key === sort?.key)?.sort;
        return sort && valueOf ? sortBy(rows, valueOf, sort.descending) : rows;
    }, [rows, columns, sort]);
    const keys = rows.map(rowKey);
    const chosen = selection ? keys.filter((key) => selection.selected.has(key)).length : 0;
    const align = (column: Column<T>): string | false => column.numeric === true && 'text-right tabular-nums whitespace-nowrap';

    return (
        <Panel className="overflow-x-auto">
            <table aria-label={label} className="w-full border-collapse">
                <thead>
                    <tr className="border-b border-line text-[13px] text-muted">
                        {selection && (
                            <th scope="col" className="w-0 py-2 pl-4">
                                <input
                                    type="checkbox"
                                    aria-label="Обрати всі"
                                    className="block size-4 accent-ink"
                                    checked={chosen > 0 && chosen === keys.length}
                                    ref={(element) => { if (element) element.indeterminate = chosen > 0 && chosen < keys.length; }}
                                    onChange={() => { selection.onChange(toggleAll(selection.selected, keys)); }}
                                />
                            </th>
                        )}
                        {columns.map((column) => {
                            const active = sort?.key === column.key ? sort : null;
                            return (
                                <th
                                    key={column.key}
                                    scope="col"
                                    aria-sort={active ? (active.descending ? 'descending' : 'ascending') : undefined}
                                    className={cn('h-10 px-4 text-left font-medium whitespace-nowrap', align(column), column.className)}
                                >
                                    {column.hideTitle === true ? <span className="sr-only">{column.title}</span> : column.sort ? (
                                        <button type="button" onClick={() => { setSort(nextSort(sort, column.key)); }} className={cn('group -mx-1.5 inline-flex h-7 items-center gap-1 rounded-md px-1.5 hover:text-ink', active && 'text-ink', column.numeric === true && 'flex-row-reverse')}>
                                            {column.title}
                                            {active ? active.descending ? <ArrowDown className="size-3.5" /> : <ArrowUp className="size-3.5" /> : <ChevronsUpDown className="size-3.5 opacity-0 transition-opacity group-hover:opacity-60 group-focus-visible:opacity-60" />}
                                        </button>
                                    ) : column.title}
                                </th>
                            );
                        })}
                    </tr>
                </thead>
                <tbody>
                    {sorted.map((row) => {
                        const key = rowKey(row);
                        const isChosen = selection?.selected.has(key) === true;
                        return (
                            <tr
                                key={key}
                                onClick={onOpen && ((event) => { if (!(event.target as HTMLElement).closest('button, a, input, [role=menuitem]')) onOpen(row); })}
                                className={cn('border-b border-line transition-colors last:border-0', onOpen && 'cursor-pointer', isChosen ? 'bg-sunken' : 'hover:bg-bg', dimmed?.(row) === true && 'text-faint')}
                            >
                                {selection && (
                                    <td className="w-0 pl-4">
                                        <input
                                            type="checkbox"
                                            aria-label="Обрати рядок"
                                            className="block size-4 accent-ink"
                                            checked={isChosen}
                                            onChange={() => {
                                                const next = new Set(selection.selected);
                                                if (isChosen) next.delete(key);
                                                else next.add(key);
                                                selection.onChange(next);
                                            }}
                                        />
                                    </td>
                                )}
                                {columns.map((column) => <td key={column.key} className={cn('px-4 py-2.5', align(column), column.className)}>{column.render(row)}</td>)}
                            </tr>
                        );
                    })}
                </tbody>
                {columns.some((column) => column.footer !== undefined) && (
                    <tfoot>
                        <tr className="border-t border-line-strong font-semibold">
                            {selection && <td />}
                            {columns.map((column) => <td key={column.key} className={cn('px-4 py-3', align(column), column.className)}>{column.footer}</td>)}
                        </tr>
                    </tfoot>
                )}
            </table>
        </Panel>
    );
}
