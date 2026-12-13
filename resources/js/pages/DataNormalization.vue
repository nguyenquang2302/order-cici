<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Database } from '@lucide/vue';
import { computed, ref } from 'vue';
import { examples } from '@/lib/sessionTimeExamples';

type AuditRow = {
    Id: string;
    MachineId: string;
    StartedAtVn: string;
    EndedAtVn: string | null;
    LastTimedPlayEndVn: string | null;
    BilledMinutes: number | string;
    ReportedPlayedSeconds: number | string;
    TotalBilledVnd: number | string;
    ActiveSlot: number | null;
    duration_us: number | string | null;
};
type AuditResult = {
    summary: Record<string, number | string>;
    rows: AuditRow[];
    page: number;
    last_page: number;
};
const from = ref('');
const to = ref('');
const audit = ref<AuditResult | null>(null);
const busy = ref(false);
const error = ref('');
const testResult = ref<{ total: number; verified: number; skipped: number; unchanged: number; rolled_back: boolean; message: string } | null>(null);
const fixtureResult = ref<{ ids: string[]; run_id: string; committed: boolean; message: string } | null>(null);
const metrics = [
    ['total', 'Tổng phiên'],
    ['outside_window', 'Ngoài khung giờ'],
    ['active', 'Chưa chốt'],
    ['billed_minutes', 'Phút tính tiền'],
    ['played_seconds', 'Giây sử dụng'],
    ['billed_vnd', 'Tổng tiền tính (đ)'],
    ['reversed_time', 'Kết thúc trước bắt đầu'],
];
const formatNumber = (value: number | string | undefined) =>
    value === undefined ? '—' : new Intl.NumberFormat('vi-VN').format(Number(value));

async function loadAudit(page = 1) {
    if (busy.value) return;
    busy.value = true;
    error.value = '';
    try {
        const params = new URLSearchParams({ page: String(page) });
        if (from.value) params.set('from', from.value);
        if (to.value) params.set('to', to.value);
        const response = await fetch('/session-audit?' + params.toString(), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message ?? 'Không đọc được dữ liệu.');
        audit.value = data as AuditResult;
    } catch (cause) {
        audit.value = null;
        error.value = cause instanceof Error ? cause.message : 'Không đọc được dữ liệu.';
    } finally {
        busy.value = false;
    }
}

async function runUpdateTest() {
    if (busy.value) return;
    if (!window.confirm('Chạy kiểm thử UPDATE giữ nguyên giá trị và rollback?')) return;
    busy.value = true;
    error.value = '';
    testResult.value = null;
    try {
        const response = await fetch('/session-audit/test-update', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ from: from.value || null, to: to.value || null }),
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message ?? 'Kiểm thử thất bại.');
        testResult.value = data;
    } catch (cause) {
        error.value = cause instanceof Error ? cause.message : 'Kiểm thử thất bại.';
    } finally {
        busy.value = false;
    }
}

async function runFixtures() {
    if (busy.value) return;
    if (!window.confirm('Tạo và COMMIT 4 phiên QA ngày 01/01/2000 trong cici_order.member_sessions? Không thay đổi các phiên hiện có.')) return;
    busy.value = true;
    error.value = '';
    fixtureResult.value = null;
    try {
        const response = await fetch('/session-audit/run-fixtures', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '',
            },
        });
        const data = await response.json();
        if (!response.ok) throw new Error(data.message ?? 'Chạy QA thất bại.');
        fixtureResult.value = data;
    } catch (cause) {
        error.value = cause instanceof Error ? cause.message : 'Chạy QA thất bại.';
    } finally {
        busy.value = false;
    }
}

const rows = computed(() => examples());
const moved = computed(() => rows.value.filter((row) => row.status === 'Mô phỏng dịch chuyển').length);
const skipped = computed(() => rows.value.filter((row) => row.after === null).length);
</script>

<template>
    <Head title="Chuẩn hóa dữ liệu" />
    <div class="flex flex-col gap-5 p-5">
        <header class="flex items-center gap-3">
            <div class="rounded-xl bg-red-600 p-3 text-white">
                <Database class="size-6" />
            </div>
            <div>
                <h1 class="text-xl font-bold">Chuẩn hóa dữ liệu</h1>
                <p class="text-sm text-muted-foreground">Mô phỏng khung giờ phiên chơi</p>
            </div>
        </header>
        <section class="rounded-xl border bg-card p-4">
            <h2 class="font-semibold">Kiểm tra member_sessions · cici_order</h2>
            <p class="mt-2 text-sm text-muted-foreground">
                Đọc dữ liệu hiện có; không sửa giờ, số phút hoặc số tiền.
                Bộ lọc theo ngày bắt đầu phiên (giờ Việt Nam).
            </p>
            <form class="mt-4 flex flex-wrap items-end gap-3" @submit.prevent="loadAudit()">
                <label class="grid gap-1 text-sm">
                    Từ ngày
                    <input v-model="from" type="date" class="rounded-md border bg-background p-2" />
                </label>
                <label class="grid gap-1 text-sm">
                    Đến ngày
                    <input v-model="to" type="date" class="rounded-md border bg-background p-2" />
                </label>
                <button type="submit" :disabled="busy" class="rounded-md bg-primary px-4 py-2 text-primary-foreground disabled:opacity-50">
                    {{ busy ? 'Đang xử lý...' : 'Kiểm tra dữ liệu' }}
                </button>
                <button type="button" :disabled="busy" class="rounded-md border px-4 py-2 disabled:opacity-50" @click="runUpdateTest()">
                    Kiểm thử UPDATE &amp; rollback
                </button>
                <button type="button" :disabled="busy" class="rounded-md bg-red-600 px-4 py-2 font-medium text-white disabled:opacity-50" @click="runFixtures()">
                    Thực chạy QA (COMMIT)
                </button>
            </form>
            <p v-if="error" role="alert" class="mt-3 text-sm text-red-500">{{ error }}</p>
            <div v-if="testResult" class="mt-4 rounded-lg border p-3 text-sm">
                <p class="font-semibold">{{ testResult.message }}</p>
                <p>Đã kiểm tra: {{ testResult.verified }} / {{ testResult.total }} phiên · Bỏ qua: {{ testResult.skipped }}</p>
                <p>Phiên thử UPDATE không đổi giá trị: {{ testResult.unchanged }} · Rollback: {{ testResult.rolled_back ? 'Có' : 'Không' }}</p>
            </div>
            <div v-if="fixtureResult" class="mt-4 rounded-lg border p-3 text-sm">
                <p class="font-semibold">{{ fixtureResult.message }}</p>
                <p>COMMIT: {{ fixtureResult.committed ? 'Có' : 'Không' }} · Số phiên QA: {{ fixtureResult.ids.length }}</p>
                <p class="mt-2">Mã đợt QA: <code>{{ fixtureResult.run_id }}</code></p>
                <p class="mt-2 font-medium">Kiểm tra trong HeidiSQL:</p>
                <pre class="mt-1 overflow-x-auto rounded bg-muted p-2">SELECT * FROM cici_order.member_sessions
WHERE EndReason = 'qa_fixture'
AND ClientInstanceId = '{{ fixtureResult.run_id }}';</pre>
                <div v-for="id in fixtureResult.ids" :key="id" class="font-mono text-xs">{{ id }}</div>
            </div>
            <template v-if="audit">
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div v-for="[key, label] in metrics" :key="key" class="rounded-lg border p-3">
                        <p class="text-sm text-muted-foreground">{{ label }}</p>
                        <p class="text-xl font-semibold">{{ formatNumber(audit.summary[key]) }}</p>
                    </div>
                </div>
                <h3 class="mt-5 font-semibold">Phiên ngoài khung 08:00–22:00</h3>
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-muted">
                            <tr>
                                <th class="p-2">Mã phiên / máy</th>
                                <th class="p-2">Bắt đầu / kết thúc / mốc cuối</th>
                                <th class="p-2">Thời lượng thực (µs)</th>
                                <th class="p-2">Giây báo cáo / phút tính</th>
                                <th class="p-2">Tiền (đ)</th>
                                <th class="p-2">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in audit.rows" :key="row.Id" class="border-t align-top">
                                <td class="p-2 font-mono text-xs">{{ row.Id }}<br />{{ row.MachineId }}</td>
                                <td class="p-2 whitespace-nowrap">{{ row.StartedAtVn }}<br />{{ row.EndedAtVn ?? '—' }}<br />{{ row.LastTimedPlayEndVn ?? '—' }}</td>
                                <td class="p-2">{{ row.duration_us ?? '—' }}</td>
                                <td class="p-2">{{ row.ReportedPlayedSeconds }} / {{ row.BilledMinutes }}</td>
                                <td class="p-2">{{ formatNumber(row.TotalBilledVnd) }}</td>
                                <td class="p-2">{{ row.ActiveSlot !== null ? 'Chưa chốt' : 'Đã kết thúc' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="!audit.rows.length" class="p-3 text-sm text-muted-foreground">Không có phiên ngoài khung trong trang này.</p>
                </div>
                <div class="mt-3 flex items-center justify-end gap-3 text-sm">
                    <button type="button" class="rounded border px-3 py-1 disabled:opacity-50" :disabled="busy || audit.page <= 1" @click="loadAudit(audit.page - 1)">Trước</button>
                    Trang {{ audit.page }} / {{ audit.last_page }}
                    <button type="button" class="rounded border px-3 py-1 disabled:opacity-50" :disabled="busy || audit.page >= audit.last_page" @click="loadAudit(audit.page + 1)">Sau</button>
                </div>
            </template>
        </section>
        <section class="rounded-xl border bg-card p-4">
            <h2 class="font-semibold">Dữ liệu giả lập · 08:00–22:00</h2>
            <p class="mt-2 text-sm text-muted-foreground">
                Chỉ dùng tình huống mẫu ngày 01/01/2000, không kết nối hoặc sửa
                database thật. Không sử dụng các mốc giả lập làm lịch sử hoạt động.
                Dịch cùng một khoảng cho cả ba mốc, giữ nguyên thời lượng đến micro giây.
            </p>
        </section>
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Tình huống mẫu</p>
                <p class="text-2xl font-bold">{{ rows.length }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Dịch chuyển giả lập</p>
                <p class="text-2xl font-bold">{{ moved }}</p>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <p class="text-sm text-muted-foreground">Bỏ qua</p>
                <p class="text-2xl font-bold">{{ skipped }}</p>
            </div>
        </div>
        <section class="overflow-x-auto rounded-xl border bg-card">
            <table class="w-full text-left text-sm">
                <thead class="bg-muted text-muted-foreground">
                    <tr>
                        <th class="p-3">Tình huống</th>
                        <th class="p-3">Mốc mẫu ban đầu</th>
                        <th class="p-3">Mốc giả lập</th>
                        <th class="p-3">Thời lượng (giây)</th>
                        <th class="p-3">Kết quả</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="row in rows" :key="row.name" class="border-t align-top">
                        <td class="p-3 font-medium">{{ row.name }}</td>
                        <td class="p-3 whitespace-nowrap">
                            <div v-for="(point, i) in row.before" :key="i">
                                {{ ['Bắt đầu', 'Kết thúc', 'Mốc cuối'][i] }}: {{ point ?? '—' }}
                            </div>
                        </td>
                        <td class="p-3 whitespace-nowrap">
                            <template v-if="row.after">
                                <div v-for="(point, i) in row.after" :key="i">
                                    {{ ['Bắt đầu', 'Kết thúc', 'Mốc cuối'][i] }}: {{ point ?? '—' }}
                                </div>
                            </template>
                            <span v-else>—</span>
                        </td>
                        <td class="p-3 font-mono">{{ row.duration ?? '—' }}</td>
                        <td class="p-3">
                            {{ row.status }}
                            <div v-if="row.after" class="text-muted-foreground">
                                {{ row.duration === row.newDuration ? 'Thời lượng không đổi' : 'Lỗi thời lượng' }}
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
