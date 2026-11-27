export type ChartPoint = {
    x: number;
    y: number;
};

/**
 * Build a smooth cubic bezier path through the provided points.
 */
export function smoothPath(points: ChartPoint[]): string {
    if (points.length === 0) {
        return '';
    }

    if (points.length === 1) {
        return `M ${points[0].x} ${points[0].y}`;
    }

    return points.reduce((path, point, index, all) => {
        if (index === 0) {
            return `M ${point.x} ${point.y}`;
        }

        const previous = all[index - 1];
        const beforePrevious = all[index - 2] ?? previous;
        const next = all[index + 1] ?? point;

        const control1X = previous.x + (point.x - beforePrevious.x) / 6;
        const control1Y = previous.y + (point.y - beforePrevious.y) / 6;
        const control2X = point.x - (next.x - previous.x) / 6;
        const control2Y = point.y - (next.y - previous.y) / 6;

        return `${path} C ${control1X} ${control1Y}, ${control2X} ${control2Y}, ${point.x} ${point.y}`;
    }, '');
}

/**
 * Convert a series of values into evenly spaced chart points inside a box.
 */
export function toPoints(
    values: number[],
    width: number,
    height: number,
    padding = 0,
): ChartPoint[] {
    const max = Math.max(...values);
    const min = Math.min(...values);
    const range = max - min || 1;
    const usableHeight = height - padding * 2;
    const step = values.length > 1 ? width / (values.length - 1) : width;

    return values.map((value, index) => ({
        x: index * step,
        y: padding + usableHeight - ((value - min) / range) * usableHeight,
    }));
}
