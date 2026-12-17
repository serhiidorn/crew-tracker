import { telegram } from './telegram';

export interface Position {
    latitude: number;
    longitude: number;
    accuracy: number | null;
}

export class LocationError extends Error {
    constructor(message: string, readonly canOpenSettings = false) {
        super(message);
    }
}

const INIT_TIMEOUT_MS = 1500;
const READ_TIMEOUT_MS = 25_000;

/** The position is read once, at the moment of a mark. Telegram's own service first, the browser as a fallback. */
export async function readPosition(): Promise<Position> {
    const manager = await telegramLocation();
    return manager ? readFromTelegram(manager) : readFromBrowser();
}

export function openLocationSettings(): void {
    telegram?.LocationManager?.openSettings();
}

async function telegramLocation() {
    const manager = telegram?.LocationManager;
    if (!manager || telegram?.isVersionAtLeast('8.0') !== true) return null;
    if (!manager.isInited) {
        await Promise.race([
            new Promise<void>((done) => { manager.init(done); }),
            new Promise<void>((done) => { setTimeout(done, INIT_TIMEOUT_MS); }),
        ]);
    }
    return manager.isInited && manager.isLocationAvailable ? manager : null;
}

function readFromTelegram(manager: NonNullable<Awaited<ReturnType<typeof telegramLocation>>>): Promise<Position> {
    return new Promise((resolve, reject) => {
        const timer = setTimeout(() => { reject(new LocationError('Телефон не визначив місце. Вийдіть під відкрите небо та спробуйте ще раз')); }, READ_TIMEOUT_MS);
        manager.getLocation((data) => {
            clearTimeout(timer);
            if (data) resolve({ latitude: data.latitude, longitude: data.longitude, accuracy: data.horizontal_accuracy ?? null });
            else reject(new LocationError('Дозвольте Telegram доступ до геолокації, без неї відмітка неможлива', true));
        });
    });
}

function readFromBrowser(): Promise<Position> {
    return new Promise((resolve, reject) => {
        if (!('geolocation' in navigator)) {
            reject(new LocationError('Цей пристрій не вміє визначати місце'));
            return;
        }
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => { resolve({ latitude: coords.latitude, longitude: coords.longitude, accuracy: coords.accuracy }); },
            (error) => {
                reject(new LocationError(error.code === error.PERMISSION_DENIED
                    ? 'Дозвольте доступ до геолокації, без неї відмітка неможлива'
                    : 'Телефон не визначив місце. Вийдіть під відкрите небо та спробуйте ще раз'));
            },
            { enableHighAccuracy: true, timeout: READ_TIMEOUT_MS, maximumAge: 0 },
        );
    });
}
