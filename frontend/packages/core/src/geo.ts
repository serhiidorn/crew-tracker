const METERS_PER_DEGREE = 111_195;

/** Closed ring [longitude, latitude] around a point, ready for a GeoJSON polygon. */
export function circleRing(latitude: number, longitude: number, radiusMeters: number, points = 64): [number, number][] {
    const latitudeStep = radiusMeters / METERS_PER_DEGREE;
    const longitudeStep = latitudeStep / Math.cos((latitude * Math.PI) / 180);
    return Array.from({ length: points + 1 }, (_, index) => {
        const angle = (2 * Math.PI * (index % points)) / points;
        return [longitude + longitudeStep * Math.sin(angle), latitude + latitudeStep * Math.cos(angle)];
    });
}

/** "Андрій Косар" -> "АК" */
export function initials(name: string): string {
    return name.split(/\s+/).filter(Boolean).slice(0, 2).map((word) => word.charAt(0).toLocaleUpperCase('uk')).join('');
}
