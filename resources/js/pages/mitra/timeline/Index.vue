<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import DashCard from '@/components/dashboard/DashCard.vue';
import KalenderJadwal from '@/components/jadwal/KalenderJadwal.vue';
import { Button } from '@/components/ui/button';
import type { ItemJadwal } from '@/lib/jadwal';

// Halaman Timeline & Kalender untuk peran mitra (hanya melihat). Dipakai
// bersama oleh Komunitas, Pemda, Vendor, Akademisi, dan Media.
const props = defineProps<{
    path: string;
    alamatEvent: string | null;
    events: { id: number; nama: string; periode: string }[];
    event: {
        id: number;
        nama: string;
        lokasi: string | null;
        periode: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
    } | null;
    jadwal: ItemJadwal[];
    ringkasan: { agenda: number; tenggat: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Timeline & Kalender', href: '#' }],
    },
});

const kelasInput =
    'w-full rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none transition focus-visible:ring-2 focus-visible:ring-ring';

function gantiEvent(peristiwa: Event): void {
    const id = (peristiwa.target as HTMLSelectElement).value;

    router.get(props.path, { event: id }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Timeline & Kalender" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold">Timeline & Kalender</h1>
                <p class="text-sm text-neutral-500">
                    Jadwal kegiatan dan tenggat untuk event yang Anda ikuti.
                </p>
            </div>

            <div v-if="events.length > 1" class="w-full sm:w-72">
                <label class="text-xs font-medium" for="pilih-event"
                    >Event</label
                >
                <select
                    id="pilih-event"
                    :value="event?.id"
                    :class="kelasInput"
                    data-test="pilih-event"
                    @change="gantiEvent"
                >
                    <option
                        v-for="item in events"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.nama }} ({{ item.periode }})
                    </option>
                </select>
            </div>
        </header>

        <DashCard v-if="!event">
            <div class="py-6 text-center" data-test="belum-ikut-event">
                <p class="font-semibold">Anda belum mengikuti event.</p>
                <p class="mt-1 text-sm text-neutral-500">
                    Jadwal dan tenggat akan tampil setelah Anda menjadi anggota
                    sebuah event.
                </p>
                <Button v-if="alamatEvent" as-child class="mt-4">
                    <Link :href="alamatEvent">Lihat daftar event</Link>
                </Button>
            </div>
        </DashCard>

        <template v-else>
            <DashCard>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ event.nama }}</p>
                        <p class="text-sm text-neutral-500">
                            {{ event.periode
                            }}<template v-if="event.lokasi">
                                · {{ event.lokasi }}</template
                            >
                        </p>
                    </div>
                    <div class="flex gap-2 text-xs font-semibold">
                        <span
                            class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800"
                            data-test="jumlah-agenda"
                        >
                            {{ ringkasan.agenda }} agenda
                        </span>
                        <span
                            class="rounded-full bg-rose-100 px-3 py-1 text-rose-800"
                            data-test="jumlah-tenggat"
                        >
                            {{ ringkasan.tenggat }} tenggat
                        </span>
                    </div>
                </div>
            </DashCard>

            <KalenderJadwal
                :key="event.id"
                :items="jadwal"
                :rentang-mulai="event.tanggal_mulai"
                :rentang-selesai="event.tanggal_selesai"
            />
        </template>
    </div>
</template>
