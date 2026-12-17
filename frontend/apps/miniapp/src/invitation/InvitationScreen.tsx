import { errorMessage } from '@crew/api';
import { useMutation } from '@tanstack/react-query';
import { useState } from 'react';
import { api, Button, Card, Notice, Title } from '../shared';

export function InvitationScreen({ accepted }: { accepted: () => void }) {
    const [code, setCode] = useState('');
    const accept = useMutation({ mutationFn: api.acceptInvitation, onSuccess: accepted });

    return (
        <Card className="mt-8 grid gap-4 !p-5">
            <Title>Ви ще не підключені</Title>
            <p className="text-muted">Введіть код із запрошення. Його дає власник компанії, діє він один раз.</p>
            <form className="grid gap-4" onSubmit={(event) => { event.preventDefault(); accept.mutate(code); }}>
                <input
                    aria-label="Код запрошення"
                    autoComplete="off"
                    autoCapitalize="characters"
                    maxLength={20}
                    value={code}
                    onChange={(event) => { setCode(event.target.value.toUpperCase()); }}
                    className="h-14 font-semibold w-full rounded-xl border border-line bg-bg px-4 text-center text-xl tracking-widest"
                />
                {accept.isError && <Notice tone="bad">{errorMessage(accept.error)}</Notice>}
                <Button type="submit" busy={accept.isPending} disabled={code.trim() === ''}>Підключитися</Button>
            </form>
        </Card>
    );
}
