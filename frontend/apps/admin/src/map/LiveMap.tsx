import type { Site } from '@crew/api';
import { initials, kyivTime } from '@crew/core';
import { useEffect, useRef, useState } from 'react';
import { describeMark, presenceLabels, type MapData } from '../shared';
import { boundsOf, createMap, drawZones, maplibregl } from '../shared/baseMap';

export type OnShift = MapData['people'][number];
export type Target = { kind: 'person' | 'site'; id: string };

interface Props {
    data: MapData;
    target: Target | null;
    onSelect: (target: Target) => void;
}

/** From this zoom on people are shown one by one, before it only sites with a count. */
const PEOPLE_ZOOM = 13.5;
const CLOSE_ZOOM = 15.5;
/** The list of people lies over the right side of the map on wide screens. */
const PANEL_WIDTH = 340;
const markerColors = { on_site: '#14171a', uncertain: '#8a5300', off_site: '#b3261e', manual: '#59616c' };

export function LiveMap({ data, target, onSelect }: Props) {
    const container = useRef<HTMLDivElement>(null);
    const map = useRef<maplibregl.Map | null>(null);
    const markers = useRef(new Map<string, maplibregl.Marker>());
    const initial = useRef(data);
    const [ready, setReady] = useState(false);

    useEffect(() => {
        const element = container.current;
        if (!element) return;
        const known = markers.current;
        const created = createMap(element, [30.52, 50.45], 10);
        map.current = created;
        if (initial.current.sites.length > 0) {
            const side = element.clientWidth > 900 ? 400 : 60;
            created.fitBounds(boundsOf(initial.current.sites), { padding: { top: 70, bottom: 110, left: 130, right: side }, duration: 0, maxZoom: 15 });
        }
        const showLevel = (): void => {
            const near = created.getZoom() >= PEOPLE_ZOOM;
            element.classList.toggle('map-near', near);
            element.classList.toggle('map-far', !near);
        };
        created.on('zoom', showLevel);
        created.on('load', () => { showLevel(); setReady(true); });
        return () => {
            known.clear();
            setReady(false);
            created.remove();
        };
    }, []);

    useEffect(() => {
        if (ready && map.current) drawZones(map.current, data.sites);
    }, [ready, data.sites]);

    useEffect(() => {
        const current = map.current;
        if (!ready || !current) return;
        const seen = new Set<string>();
        const place = (key: string, position: [number, number], create: () => HTMLElement, options: maplibregl.MarkerOptions = {}): HTMLElement => {
            seen.add(key);
            let marker = markers.current.get(key);
            if (!marker) {
                marker = new maplibregl.Marker({ ...options, element: create() }).setLngLat(position).addTo(current);
                markers.current.set(key, marker);
            }
            marker.setLngLat(position);
            return marker.getElement();
        };

        for (const site of data.sites) {
            const count = data.people.filter((person) => person.shift.siteId === site.id).length;
            // The label sits below the point, so a person next to the site does not cover the name.
            const element = place(`site:${site.id}`, [site.longitude, site.latitude], () => button('site-marker flex h-8 items-center gap-2 rounded-full border border-black/10 bg-white pr-1 pl-3 text-[13px] font-medium text-[#14171a] shadow-high', () => { onSelect({ kind: 'site', id: site.id }); }), { anchor: 'top', offset: [0, 8] });
            element.replaceChildren(text(site.name), badge(count));
        }
        for (const person of data.people) {
            const position = positionOf(person, data.sites);
            if (!position) continue;
            const element = place(`person:${person.personId}`, position, () => button('person-marker grid size-8 place-items-center rounded-full border-2 border-white text-[11px] font-semibold text-white shadow-high', () => { onSelect({ kind: 'person', id: person.personId }); }));
            element.textContent = initials(person.name);
            element.setAttribute('aria-label', person.name);
            element.style.backgroundColor = markerColors[person.shift.start.presence];
            element.toggleAttribute('data-alert', person.shift.start.presence === 'off_site');
        }
        for (const [key, marker] of markers.current) {
            if (seen.has(key)) continue;
            marker.remove();
            markers.current.delete(key);
        }
    }, [ready, data, onSelect]);

    useEffect(() => {
        const current = map.current;
        if (!ready || !current || !target) return;
        const panel = current.getContainer().clientWidth > 900 ? PANEL_WIDTH : 0;
        if (target.kind === 'site') {
            const site = data.sites.find((item) => item.id === target.id);
            if (site) current.flyTo({ center: [site.longitude, site.latitude], zoom: CLOSE_ZOOM, duration: 900, offset: [-panel / 2, 0] });
            return;
        }
        const person = data.people.find((item) => item.personId === target.id);
        const position = person && positionOf(person, data.sites);
        if (!position) return;
        const site = data.sites.find((item) => item.id === person.shift.siteId);
        if (person.shift.start.presence === 'off_site' && site) {
            // Both the person and the site have to be seen, otherwise the distance means nothing.
            const bounds = boundsOf([{ latitude: position[1], longitude: position[0] }, site]);
            current.fitBounds(bounds, { padding: { top: 150, bottom: 130, left: 100, right: panel + 60 }, maxZoom: CLOSE_ZOOM, duration: 900 });
        } else {
            current.flyTo({ center: position, zoom: Math.max(current.getZoom(), CLOSE_ZOOM), duration: 900, offset: [-panel / 2, 0] });
        }
        const popup = new maplibregl.Popup({ offset: 20, closeButton: false, className: 'text-[#14171a]' }).setLngLat(position).setDOMContent(popupContent(person)).addTo(current);
        return () => { popup.remove(); };
        // Moving the camera on every data refresh would be annoying, so only a new choice counts.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [ready, target]);

    return <div ref={container} role="region" aria-label="Карта об’єктів і людей" className="map-far size-full" />;
}

/** The place of the last mark. Entered by hand or erased by age: the centre of the site. */
function positionOf(person: OnShift, sites: readonly Site[]): [number, number] | null {
    const { latitude, longitude } = person.shift.start;
    if (latitude !== null && longitude !== null) return [longitude, latitude];
    const site = sites.find((item) => item.id === person.shift.siteId);
    return site ? [site.longitude, site.latitude] : null;
}

function button(className: string, onClick: () => void): HTMLButtonElement {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = className;
    element.addEventListener('click', (event) => { event.stopPropagation(); onClick(); });
    return element;
}

function text(value: string, style = ''): HTMLElement {
    const element = document.createElement('span');
    element.textContent = value;
    element.style.cssText = style;
    return element;
}

function badge(count: number): HTMLElement {
    const element = text(String(count));
    element.className = `grid h-6 min-w-6 place-items-center rounded-full px-1.5 text-xs font-semibold tabular-nums ${count > 0 ? 'bg-hivis text-hivis-ink' : 'bg-[#eef0f2] text-[#59616c]'}`;
    return element;
}

function popupContent(person: OnShift): HTMLElement {
    const root = document.createElement('div');
    const { start, startedAt } = person.shift;
    root.append(
        text(person.name, 'display:block;font-weight:600;font-size:14px'),
        text(`${presenceLabels[start.presence][1]}, на зміні з ${kyivTime(startedAt)}`, 'display:block;font-size:13px'),
        text(describeMark(start), 'display:block;font-size:13px;color:#59616c'),
    );
    return root;
}
