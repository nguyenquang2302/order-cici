<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Database } from '@lucide/vue';
import { computed } from 'vue';
import { examples } from '@/lib/sessionTimeExamples';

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
