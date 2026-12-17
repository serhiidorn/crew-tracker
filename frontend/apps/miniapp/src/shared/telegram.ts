interface LocationData {
    latitude: number;
    longitude: number;
    horizontal_accuracy: number | null;
}

interface LocationManager {
    isInited: boolean;
    isLocationAvailable: boolean;
    isAccessRequested: boolean;
    isAccessGranted: boolean;
    init(done?: () => void): void;
    getLocation(done: (data: LocationData | null) => void): void;
    openSettings(): void;
}

export interface TelegramWebApp {
    initData: string;
    initDataUnsafe: { user?: { id: number } };
    colorScheme: 'light' | 'dark';
    isVersionAtLeast(version: string): boolean;
    onEvent(event: string, handler: () => void): void;
    ready(): void;
    expand(): void;
    setHeaderColor?(color: string): void;
    setBackgroundColor?(color: string): void;
    HapticFeedback?: { notificationOccurred(type: 'success' | 'error' | 'warning'): void };
    LocationManager?: LocationManager;
}

declare global {
    interface Window {
        Telegram?: { WebApp: TelegramWebApp };
    }
}

export const telegram = window.Telegram?.WebApp;

/** Who is using this phone. Only separates saved data, the server never trusts it. */
export const accountKey = String(telegram?.initDataUnsafe.user?.id ?? 'guest');

export function startTelegram(): void {
    const applyTheme = (): void => {
        const dark = telegram?.initData ? telegram.colorScheme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
        document.documentElement.dataset['theme'] = dark ? 'dark' : 'light';
        const background = getComputedStyle(document.documentElement).getPropertyValue('--bg').trim();
        if (telegram?.isVersionAtLeast('6.1')) {
            telegram.setHeaderColor?.(background);
            telegram.setBackgroundColor?.(background);
        }
    };
    applyTheme();
    telegram?.onEvent('themeChanged', applyTheme);
    telegram?.ready();
    telegram?.expand();
}

export function vibrate(type: 'success' | 'error' | 'warning'): void {
    if (telegram?.isVersionAtLeast('6.1')) telegram.HapticFeedback?.notificationOccurred(type);
}
