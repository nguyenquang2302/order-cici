// Fixed synthetic QA fixtures only. No real data import, storage or export.
const SECOND = 1_000_000;
const HOUR = 3600 * SECOND;
type Point = number | null;
type Points = [number, Point, Point];
type Fixture = [string, Points];

const fixtures: Fixture[] = [
    ['Sáng sớm', [7 * HOUR + 123456, 9 * HOUR + 123456, 9 * HOUR - SECOND + 123456]],
    ['Trong khung', [9 * HOUR, 12 * HOUR, 12 * HOUR]],
    ['Kết thúc muộn', [20 * HOUR, 23 * HOUR, 23 * HOUR - SECOND]],
    ['Qua nửa đêm', [23 * HOUR, 26 * HOUR, 26 * HOUR - SECOND]],
    ['Dài hơn 14 giờ', [6 * HOUR, 21 * HOUR, 21 * HOUR]],
    ['Đang hoạt động', [10 * HOUR, null, null]],
    ['Không có mốc cuối', [6 * HOUR, 7 * HOUR, null]],
    ['Đúng 14 giờ', [7 * HOUR, 21 * HOUR, 21 * HOUR]],
];

function format(point: Point): string | null {
    if (point === null) return null;
    const day = Math.floor(point / (24 * HOUR)) + 1;
    const hour = Math.floor(point / HOUR) % 24;
    const minute = Math.floor(point / (60 * SECOND)) % 60;
    const second = Math.floor(point / SECOND) % 60;
    const micro = point % SECOND;
    const pad = (value: number, length = 2) => String(value).padStart(length, '0');
    return pad(day) + '/01 ' + pad(hour) + ':' + pad(minute) + ':' + pad(second) + '.' + pad(micro, 6);
}

function duration(points: Points): string | null {
    const [start, end] = points;
    return end === null ? null : ((end - start) / SECOND).toFixed(6);
}

export function examples() {
    return fixtures.map(([name, before]) => {
        const [start, end, last] = before;
        let after: Points | null = null;
        let status = 'Đang hoạt động – bỏ qua';
        if (end !== null) {
            const points = last === null ? [start, end] : [start, end, last];
            const lower = 8 * HOUR - Math.min(...points);
            const upper = 22 * HOUR - Math.max(...points);
            if (lower > upper) {
                status = 'Không vừa khung – bỏ qua';
            } else {
                const shift = Math.min(Math.max(0, lower), upper);
                after = [start + shift, end + shift, last === null ? null : last + shift];
                status = shift === 0 ? 'Giữ nguyên' : 'Mô phỏng dịch chuyển';
            }
        }
        return {
            name,
            before: before.map(format),
            after: after?.map(format) ?? null,
            duration: duration(before),
            newDuration: after === null ? null : duration(after),
            status,
        };
    });
}
