import { addMonths, kyivMonth, monthTitle } from '@crew/core';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useUiStore } from './uiStore';

export function MonthSwitch() {
    const { month, setMonth } = useUiStore();
    const arrow = 'grid size-[34px] place-items-center text-muted hover:bg-bg hover:text-ink disabled:opacity-35';
    return (
        <div className="flex h-9 items-center overflow-hidden rounded-lg border border-line bg-surface shadow-low">
            <button type="button" aria-label="Попередній місяць" className={arrow} onClick={() => { setMonth(addMonths(month, -1)); }}><ChevronLeft className="size-4" /></button>
            <span className="min-w-32 border-x border-line px-3 text-center font-medium" aria-live="polite">{monthTitle(month)}</span>
            <button type="button" aria-label="Наступний місяць" className={arrow} disabled={month >= kyivMonth(new Date())} onClick={() => { setMonth(addMonths(month, 1)); }}><ChevronRight className="size-4" /></button>
        </div>
    );
}
