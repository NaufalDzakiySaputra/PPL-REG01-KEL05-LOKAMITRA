<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import DashCard from '@/components/dashboard/DashCard.vue';

// Halaman daftar laporan evaluasi event untuk EO (F-13 / PBI-079).
type EventItem = {
    id: number;
    nama: string;
    kategori: string | null;
    lokasi: string | null;
    periode: string;
    status: string;
    punya_laporan: boolean;
    tanggal_disimpan: string | null;
};

defineProps<{
    events: EventItem[];
}>();

const labelStatus: Record<string, string> = {
    draft: 'Draft',
    menunggu_verifikasi: 'Menunggu verifikasi Admin',
    dipublikasikan: 'Terverifikasi Admin',
    ditutup: 'Ditutup',
    diarsipkan: 'Diarsipkan',
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Laporan', href: '/eo/laporan' }],
    },
});
</script>

<template>
    <Head title="Laporan Evaluasi Event" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header>
            <h1 class="text-2xl font-extrabold">Laporan Evaluasi Event</h1>
            <p class="mt-1 text-sm text-neutral-600 dark:text-muted-foreground">
                Tinjau laporan evaluasi event yang sudah Anda susun.
            </p>
        </header>

        <DashCard>
            <div class="mb-4">
                <h2 class="font-bold">Daftar Laporan</h2>
                <p class="text-xs text-neutral-500">
                    {{ events.length }} event ditemukan
                </p>
            </div>

            <div
                v-if="events.length === 0"
                class="flex flex-col items-center gap-2 py-12 text-center"
                data-test="laporan-kosong"
            >
                <div class="text-4xl">📊</div>
                <p class="font-semibold">Belum ada laporan</p>
                <p class="text-sm text-neutral-500">
                    Tutup event lalu susun laporan evaluasinya dari halaman
                    detail event.
                </p>
                <Link
                    href="/eo/events"
                    class="mt-2 text-sm font-semibold text-[#17564C] hover:underline"
                >
                    Lihat daftar event
                </Link>
            </div>

            <div v-else class="overflow-x-auto">
                <table
                    class="w-full min-w-[720px] text-left text-sm"
                    data-test="daftar-laporan-evaluasi"
                >
                    <thead>
                        <tr class="border-b text-xs text-neutral-500">
                            <th class="px-3 py-3 font-semibold">Nama Event</th>
                            <th class="px-3 py-3 font-semibold">Periode</th>
                            <th class="px-3 py-3 font-semibold">
                                Status Event
                            </th>
                            <th class="px-3 py-3 font-semibold">Laporan</th>
                            <th class="px-3 py-3 text-right font-semibold">
                                Aksi
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="event in events"
                            :key="event.id"
                            class="border-b last:border-0 hover:bg-neutral-50 dark:hover:bg-white/5"
                        >
                            <td class="px-3 py-4">
                                <p class="font-semibold">{{ event.nama }}</p>
                                <p class="text-xs text-neutral-500">
                                    {{ event.lokasi ?? '-' }}
                                </p>
                            </td>
                            <td class="px-3 py-4">{{ event.periode }}</td>
                            <td class="px-3 py-4">
                                <span
                                    class="rounded-full bg-neutral-100 px-3 py-1 text-xs font-medium text-neutral-700 dark:bg-white/10 dark:text-neutral-200"
                                >
                                    {{
                                        labelStatus[event.status] ??
                                        event.status
                                    }}
                                </span>
                            </td>
                            <td class="px-3 py-4">
                                <span
                                    v-if="event.punya_laporan"
                                    class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-800"
                                    data-test="status-laporan-tersedia"
                                >
                                    Tersedia
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800"
                                    data-test="status-laporan-belum"
                                >
                                    Belum disusun
                                </span>
                                <p
                                    v-if="event.tanggal_disimpan"
                                    class="mt-1 text-xs text-neutral-500"
                                >
                                    Disimpan {{ event.tanggal_disimpan }}
                                </p>
                            </td>
                            <td class="px-3 py-4 text-right">
                                <Link
                                    :href="`/eo/laporan/${event.id}`"
                                    class="font-semibold text-[#17564C] hover:underline"
                                    :data-test="`lihat-laporan-${event.id}`"
                                >
                                    Lihat laporan
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </DashCard>
    </div>
</template>
