import type { Site } from '@crew/api';
import { circleRing } from '@crew/core';
import type { FeatureCollection } from 'geojson';
import * as maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';
import workerUrl from 'maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url';

maplibregl.setWorkerUrl(workerUrl);

/** OpenFreeMap: free tiles without a key. The attribution of the map authors must stay visible. */
const style = (): string => `https://tiles.openfreemap.org/styles/${document.documentElement.dataset['theme'] === 'dark' ? 'dark' : 'positron'}`;

export type ZoneSite = Pick<Site, 'id' | 'name' | 'latitude' | 'longitude' | 'radiusMeters'>;

export function createMap(container: HTMLElement, center: [number, number], zoom: number): maplibregl.Map {
    const map = new maplibregl.Map({ container, style: style(), center, zoom, attributionControl: false, dragRotate: false });
    map.addControl(new maplibregl.AttributionControl({ compact: false }), 'bottom-left');
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'bottom-left');
    map.on('style.load', () => { setUkrainianNames(map); });
    return map;
}

/** The style shows Latin and local names together, one Ukrainian name is easier to read. */
function setUkrainianNames(map: maplibregl.Map): void {
    for (const layer of map.getStyle().layers) {
        if (layer.type === 'symbol' && JSON.stringify(layer.layout?.['text-field'] ?? '').includes('name')) {
            map.setLayoutProperty(layer.id, 'text-field', ['coalesce', ['get', 'name:uk'], ['get', 'name']]);
        }
    }
}

/** Draws the zone of every site to scale. Safe to call again with new data. */
export function drawZones(map: maplibregl.Map, sites: readonly ZoneSite[]): void {
    const data: FeatureCollection = {
        type: 'FeatureCollection',
        features: sites.map((site) => ({
            type: 'Feature',
            properties: { name: site.name },
            geometry: { type: 'Polygon', coordinates: [circleRing(site.latitude, site.longitude, site.radiusMeters)] },
        })),
    };
    const source = map.getSource<maplibregl.GeoJSONSource>('zones');
    if (source) {
        source.setData(data);
        return;
    }
    map.addSource('zones', { type: 'geojson', data });
    map.addLayer({ id: 'zones-fill', type: 'fill', source: 'zones', paint: { 'fill-color': '#c8ee1e', 'fill-opacity': 0.28 } });
    map.addLayer({ id: 'zones-line', type: 'line', source: 'zones', paint: { 'line-color': '#6f8c00', 'line-width': 1.5 } });
}

export function boundsOf(points: readonly { latitude: number; longitude: number }[]): maplibregl.LngLatBounds {
    const bounds = new maplibregl.LngLatBounds();
    for (const point of points) bounds.extend([point.longitude, point.latitude]);
    return bounds;
}

export { maplibregl };
