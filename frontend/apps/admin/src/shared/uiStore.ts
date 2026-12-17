import { kyivMonth, noFilter, type TimesheetFilter } from '@crew/core';
import { create } from 'zustand';

export type Theme = 'light' | 'dark';
const THEME_KEY = 'theme';

interface UiState {
    /** One month for the timesheet and payroll pages, so switching between them keeps the place. */
    month: string;
    filter: TimesheetFilter;
    theme: Theme;
    setMonth: (month: string) => void;
    setFilter: (change: Partial<TimesheetFilter>) => void;
    setTheme: (theme: Theme) => void;
}

function savedTheme(): Theme {
    const saved = localStorage.getItem(THEME_KEY);
    if (saved === 'light' || saved === 'dark') return saved;
    return matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

export function applyTheme(theme: Theme): void {
    document.documentElement.dataset['theme'] = theme;
}

/** Interface state only. Everything that came from the server lives in TanStack Query. */
export const useUiStore = create<UiState>()((set) => ({
    month: kyivMonth(new Date()),
    filter: noFilter,
    theme: savedTheme(),
    setMonth: (month) => { set({ month }); },
    setFilter: (change) => { set((state) => ({ filter: { ...state.filter, ...change } })); },
    setTheme: (theme) => {
        localStorage.setItem(THEME_KEY, theme);
        applyTheme(theme);
        set({ theme });
    },
}));
