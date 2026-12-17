import { errorMessage } from '@crew/api';
import { useQuery } from '@tanstack/react-query';
import { Camera, LoaderCircle } from 'lucide-react';
import { useEffect, useMemo, useRef } from 'react';
import { api, Notice } from '../shared';
import { shrinkPhoto } from './shrinkPhoto';
import type { useShift } from './useShift';

export function Photos({ ids, shiftId, upload, offline }: { ids: string[]; shiftId: string; upload: ReturnType<typeof useShift>['photo']; offline: boolean }) {
    const input = useRef<HTMLInputElement>(null);

    const add = async (file: File | undefined): Promise<void> => {
        if (file) upload.mutate({ shiftId, blob: await shrinkPhoto(file).catch(() => file) });
        if (input.current) input.current.value = '';
    };

    return (
        <div className="grid gap-3">
            <div className="flex items-baseline justify-between">
                <h2 className="font-medium">Фото роботи</h2>
                <span className="text-sm text-white/60">{ids.length} з 20</span>
            </div>
            <div className="grid grid-cols-4 gap-2">
                <button
                    type="button"
                    aria-label="Додати фото"
                    disabled={offline || upload.isPending || ids.length >= 20}
                    onClick={() => input.current?.click()}
                    className="grid aspect-square place-items-center rounded-xl border-2 border-dashed border-white/25 text-white/70 disabled:opacity-50"
                >
                    {upload.isPending ? <LoaderCircle className="size-6 animate-spin" /> : <Camera className="size-6" />}
                </button>
                {[...ids].reverse().map((id) => <Photo key={id} id={id} />)}
            </div>
            <input ref={input} type="file" accept="image/*" capture="environment" hidden onChange={(event) => { void add(event.target.files?.[0]); }} />
            {offline && <p className="text-sm text-white/60">Фото можна додати, коли з’явиться зв’язок.</p>}
            {upload.isError && <Notice tone="bad">{errorMessage(upload.error)}</Notice>}
        </div>
    );
}

/** The file needs the Authorization header, so it cannot be a plain image address. */
function Photo({ id }: { id: string }) {
    const { data } = useQuery({ queryKey: ['photo', id], queryFn: () => api.photo(id), staleTime: Infinity, meta: { persist: false } });
    const url = useMemo(() => (data ? URL.createObjectURL(data) : null), [data]);
    useEffect(() => () => { if (url) URL.revokeObjectURL(url); }, [url]);
    return url
        ? <img src={url} alt="Фото роботи" className="aspect-square w-full rounded-xl object-cover" />
        : <div className="aspect-square animate-pulse rounded-xl bg-white/10" />;
}
