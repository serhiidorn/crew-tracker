import type { Absence, Mark, Presence, Role } from '@crew/api';
import type { TimesheetStatus } from '@crew/core';
import type { Tone } from '../ui';

export const presenceLabels: Record<Presence, [Tone, string]> = {
    on_site: ['ok', 'На об’єкті'],
    uncertain: ['warn', 'Сумнівно'],
    off_site: ['bad', 'Поза об’єктом'],
    manual: ['quiet', 'Вручну'],
};

export const statusLabels: Record<TimesheetStatus, [Tone, string]> = {
    open: ['quiet', 'Відкритий'],
    submitted: ['warn', 'Подано'],
    approved: ['ok', 'Затверджено'],
};

export const absenceLabels: Record<Absence['status'], [Tone, string]> = {
    pending: ['warn', 'Очікує'],
    approved: ['ok', 'Погоджено'],
    rejected: ['bad', 'Відхилено'],
    cancelled: ['quiet', 'Скасовано'],
};

export const roleLabels: Record<Role, string> = { worker: 'Робітник', foreman: 'Виконроб', owner: 'Власник' };

/** "412 м від центру, точність 15 м" */
export function describeMark(mark: Mark): string {
    if (mark.distanceMeters === null) return 'без геолокації';
    const accuracy = mark.accuracyMeters === null ? 'точність невідома' : `точність ${mark.accuracyMeters} м`;
    return `${mark.distanceMeters} м від центру, ${accuracy}`;
}
