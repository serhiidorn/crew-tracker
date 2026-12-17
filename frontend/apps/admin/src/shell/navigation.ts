import { Building2, CalendarDays, History, LayoutDashboard, Map, Table2, Users, Wallet } from 'lucide-react';

/** The single list of sections: the sidebar and the command palette are both built from it. */
export const navigation = [
    {
        group: 'Робота',
        links: [
            { to: '/', label: 'Огляд', icon: LayoutDashboard, ownerOnly: false },
            { to: '/map', label: 'Карта', icon: Map, ownerOnly: false },
            { to: '/timesheets', label: 'Табель', icon: Table2, ownerOnly: false },
            { to: '/absences', label: 'Вихідні', icon: CalendarDays, ownerOnly: false },
        ],
    },
    { group: 'Фінанси', links: [{ to: '/payroll', label: 'Зарплата', icon: Wallet, ownerOnly: true }] },
    {
        group: 'Компанія',
        links: [
            { to: '/sites', label: 'Об’єкти', icon: Building2, ownerOnly: false },
            { to: '/people', label: 'Люди', icon: Users, ownerOnly: false },
            { to: '/audit', label: 'Журнал змін', icon: History, ownerOnly: true },
        ],
    },
] as const;

export function sectionsFor(isOwner: boolean) {
    return navigation
        .map(({ group, links }) => ({ group, links: links.filter((link) => isOwner || !link.ownerOnly) }))
        .filter(({ links }) => links.length > 0);
}
