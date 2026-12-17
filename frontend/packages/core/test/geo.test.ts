import { expect, it } from 'vitest';
import { circleRing, initials } from '../src';

it('draws a closed circle of the right size', () => {
    const ring = circleRing(50, 30, 111_195, 4);
    expect(ring).toHaveLength(5);
    expect(ring[0]).toEqual(ring[4]);
    expect(ring[0]?.[1]).toBeCloseTo(51, 6);
    expect(ring[1]?.[0]).toBeCloseTo(30 + 1 / Math.cos((50 * Math.PI) / 180), 6);
});

it('takes initials from any spacing', () => {
    expect([initials('Андрій  Косар'), initials('ірина'), initials('')]).toEqual(['АК', 'І', '']);
});
