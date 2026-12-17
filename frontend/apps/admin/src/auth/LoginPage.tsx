import { useMutation, useQueryClient } from '@tanstack/react-query';
import { api } from '../shared';
import { Button, FormError, TextField } from '../ui';

export function LoginPage() {
    const client = useQueryClient();
    const login = useMutation({
        mutationFn: (form: FormData) => api.login(String(form.get('login')), String(form.get('password'))),
        onSuccess: () => client.resetQueries(),
    });

    return (
        <main className="grid min-h-dvh lg:grid-cols-2">
            <section className="relative hidden overflow-hidden bg-[#101214] p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <p className="font-display text-sm font-semibold">Сьомий ярус</p>
                <Tiers />
                <p className="max-w-md text-[26px] leading-snug font-medium text-balance">Хто на об’єкті, скільки відпрацював і скільки йому винні. Без дзвінків і паперових табелів.</p>
            </section>
            <section className="grid place-items-center p-6">
                <form className="grid w-full max-w-sm gap-5" onSubmit={(event) => { event.preventDefault(); login.mutate(new FormData(event.currentTarget)); }}>
                    <div>
                        <p className="font-display mb-8 text-sm font-semibold lg:hidden">Сьомий ярус</p>
                        <h1 className="text-2xl font-semibold">Вхід до панелі</h1>
                        <p className="mt-1 text-muted">Для власника та виконробів</p>
                    </div>
                    <TextField label="Логін" name="login" autoComplete="username" autoCapitalize="none" required autoFocus className="h-11" />
                    <TextField label="Пароль" name="password" type="password" autoComplete="current-password" required className="h-11" />
                    <FormError error={login.error} />
                    <Button type="submit" look="main" busy={login.isPending} className="h-11">Увійти</Button>
                    <p className="text-[13px] text-muted">Робітники відмічаються в Telegram, пароль їм не потрібен.</p>
                </form>
            </section>
        </main>
    );
}

/** Seven floor slabs, the seventh is the company name. */
function Tiers() {
    return (
        <svg viewBox="0 0 400 300" className="absolute inset-x-12 top-1/2 w-[calc(100%-6rem)] max-w-xl -translate-y-[62%]" aria-hidden>
            {Array.from({ length: 7 }, (_, index) => {
                const y = 250 - index * 34;
                const top = index === 6;
                return <path key={index} d={`M200 ${y - 44} L350 ${y} L200 ${y + 44} L50 ${y} Z`} fill={top ? '#c8ee1e' : '#101214'} stroke={top ? '#c8ee1e' : 'rgb(255 255 255 / 0.22)'} strokeWidth="1.5" strokeLinejoin="round" />;
            })}
        </svg>
    );
}
