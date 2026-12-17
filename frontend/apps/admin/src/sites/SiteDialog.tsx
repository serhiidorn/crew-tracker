import type { Site } from '@crew/api';
import { siteForm, type SiteForm } from '@crew/core';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useEffect, useRef, useState } from 'react';
import { useForm, useWatch } from 'react-hook-form';
import { toast } from 'sonner';
import { api } from '../shared';
import { createMap, drawZones, maplibregl } from '../shared/baseMap';
import { Button, Checkbox, Dialog, DialogActions, FormError, TextField } from '../ui';

const KYIV = { latitude: 50.4501, longitude: 30.5234 };

export function SiteDialog({ site, near, onClose }: { site: Site | null; near: Site | null; onClose: () => void }) {
    const client = useQueryClient();
    const [id] = useState(() => site?.id ?? crypto.randomUUID());
    const start = site ?? near ?? KYIV;
    const { register, handleSubmit, setValue, control, formState: { errors } } = useForm<SiteForm>({
        resolver: zodResolver(siteForm),
        defaultValues: {
            name: site?.name ?? '', address: site?.address ?? '', latitude: start.latitude, longitude: start.longitude,
            radiusMeters: site?.radiusMeters ?? 100, active: site?.active ?? true,
        },
    });
    const [latitude, longitude, radiusMeters] = useWatch({ control, name: ['latitude', 'longitude', 'radiusMeters'] });
    const save = useMutation({
        mutationFn: (form: SiteForm) => api.saveSite(id, form),
        onSuccess: () => {
            toast.success('Об’єкт збережено');
            void client.invalidateQueries({ queryKey: ['sites'] });
            void client.invalidateQueries({ queryKey: ['map'] });
            onClose();
        },
    });

    return (
        <Dialog title={site ? site.name : 'Новий об’єкт'} place="side" open onClose={onClose}>
            <form className="grid gap-4" noValidate onSubmit={(event) => { void handleSubmit((form) => { save.mutate(form); })(event); }}>
                <TextField label="Назва" error={errors.name?.message} {...register('name')} />
                <TextField label="Адреса" error={errors.address?.message} {...register('address')} />
                <div className="grid gap-1.5">
                    <p className="text-[13px] font-medium">Точка на карті</p>
                    <PointPicker
                        latitude={latitude}
                        longitude={longitude}
                        radiusMeters={Number.isFinite(radiusMeters) ? radiusMeters : 0}
                        onMove={(point) => { setValue('latitude', point.lat); setValue('longitude', point.lng); }}
                    />
                    <p className="text-[13px] text-muted">Натисніть на карту або перетягніть позначку.</p>
                </div>
                <TextField label="Радіус, м" type="number" min={30} max={2000} step={10} hint="Відмітка всередині кола вважається відміткою на об’єкті" error={errors.radiusMeters?.message} {...register('radiusMeters', { valueAsNumber: true })} />
                <Checkbox label="Об’єкт працює" {...register('active')} />
                <FormError error={save.error} />
                <DialogActions><Button onClick={onClose}>Не зберігати</Button><Button type="submit" look="main" busy={save.isPending}>Зберегти</Button></DialogActions>
            </form>
        </Dialog>
    );
}

interface PickerProps {
    latitude: number;
    longitude: number;
    radiusMeters: number;
    onMove: (point: maplibregl.LngLat) => void;
}

function PointPicker({ latitude, longitude, radiusMeters, onMove }: PickerProps) {
    const container = useRef<HTMLDivElement>(null);
    const map = useRef<maplibregl.Map | null>(null);
    const marker = useRef<maplibregl.Marker | null>(null);
    const move = useRef(onMove);
    const initial = useRef<[number, number]>([longitude, latitude]);
    const [ready, setReady] = useState(false);

    useEffect(() => { move.current = onMove; }, [onMove]);

    useEffect(() => {
        if (!container.current) return;
        const created = createMap(container.current, initial.current, 14.5);
        const pin = new maplibregl.Marker({ draggable: true, color: '#1a1c18' }).setLngLat(initial.current).addTo(created);
        pin.on('dragend', () => { move.current(pin.getLngLat()); });
        created.on('click', (event) => { move.current(event.lngLat); });
        created.on('load', () => { setReady(true); });
        map.current = created;
        marker.current = pin;
        return () => { setReady(false); created.remove(); };
    }, []);

    useEffect(() => {
        marker.current?.setLngLat([longitude, latitude]);
        if (ready && map.current) drawZones(map.current, [{ id: 'new', name: '', latitude, longitude, radiusMeters }]);
    }, [ready, latitude, longitude, radiusMeters]);

    return <div ref={container} role="region" aria-label="Вибір точки" className="h-72 overflow-hidden rounded-lg text-[#1a1c18]" />;
}
