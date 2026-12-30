<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Search } from '@lucide/vue';

interface EventItem {
    id: number;
    nama: string;
    deskripsi: string | null;
    lokasi: string | null;
    kategori: string | null;
    tanggal_mulai: string | null;
    tanggal_selesai: string | null;
    href: string;
}

interface JadwalItem {
    id: number;
    judul: string;
    deskripsi: string | null;
    event: string | null;
    waktu_mulai: string | null;
    waktu_selesai: string | null;
    href: string;
}

interface TugasItem {
    id: number;
    judul: string;
    deskripsi: string | null;
    event: string | null;
    status: string;
    deadline: string | null;
    href: string;
}

const props = defineProps<{
    q: string;
    hasil: {
        events: EventItem[];
        jadwal: JadwalItem[];
        tugas: TugasItem[];
    };
}>();

const kataKunci = ref(props.q);

const totalHasil = computed(
    () =>
        props.hasil.events.length +
        props.hasil.jadwal.length +
        props.hasil.tugas.length,
);

const kelasInput =
    'w-full rounded-lg border border-input bg-background px-4 py-2.5 text-sm outline-none transition focus-visible:ring-2 focus-visible:ring-ring';

function formatTanggal(tanggal: string | null): string {
    if (!tanggal) return '-';

    return new Date(tanggal).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatWaktu(iso: string | null): string {
    if (!iso) return '-';

    return new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function labelStatus(status: string): string {
    const labels: Record<string, string> = {
        belum_mulai: 'Belum Mulai',
        berjalan: 'Berjalan',
        selesai: 'Selesai',
    };

    return labels[status] ?? status;
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pencarian', href: '/komunitas/pencarian' }],
    },
});
</script>

<template>
    <Head title="Pencarian Event, Jadwal, dan Tugas" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-col gap-1">
            <p class="text-sm text-muted-foreground">Komunitas Lokal</p>
            <h1 class="text-2xl font-extrabold">Pencarian</h1>
            <p class="text-sm text-muted-foreground">
                Cari informasi event, jadwal, dan tugas dari event yang Anda
                ikuti.
            </p>
        </header>

        <form
            action="/komunitas/pencarian"
            method="GET"
            class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4 sm:flex-row"
        >
            <label class="relative flex-1">
                <Search
                    class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    v-model="kataKunci"
                    type="search"
                    name="q"
                    placeholder="Cari event, jadwal, atau tugas..."
                    :class="[kelasInput, 'pl-9']"
                />
            </label>
            <button
                type="submit"
                class="rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition hover:opacity-90"
            >
                Cari
            </button>
        </form>

        <div
            v-if="q"
            class="text-sm text-muted-foreground"
            data-test="komunitas-pencarian-ringkasan"
        >
            Ditemukan
            <strong class="text-foreground">{{ totalHasil }}</strong> hasil
            untuk "<strong class="text-foreground">{{ q }}</strong
            >".
        </div>

        <div
            v-if="!q"
            class="rounded-xl border border-dashed border-border bg-card px-6 py-12 text-center"
        >
            <h2 class="font-semibold">Mulai pencarian</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Masukkan kata kunci untuk mencari event, jadwal, atau tugas.
            </p>
        </div>

        <template v-else>
            <section class="space-y-3">
                <h2 class="text-lg font-bold">
                    Event ({{ hasil.events.length }})
                </h2>

                <p
                    v-if="hasil.events.length === 0"
                    class="rounded-xl border border-dashed border-border bg-card p-5 text-sm text-muted-foreground"
                >
                    Tidak ada event yang cocok dengan kata kunci.
                </p>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="event in hasil.events"
                        :key="event.id"
                        class="rounded-xl border border-border bg-card p-5"
                    >
                        <h3 class="font-semibold">{{ event.nama }}</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            {{ event.deskripsi || 'Tidak ada deskripsi.' }}
                        </p>
                        <div
                            class="mt-3 space-y-1 text-sm text-muted-foreground"
                        >
                            <p>Lokasi: {{ event.lokasi || '-' }}</p>
                            <p>Kategori: {{ event.kategori || '-' }}</p>
                            <p>
                                Tanggal:
                                {{ formatTanggal(event.tanggal_mulai) }} –
                                {{ formatTanggal(event.tanggal_selesai) }}
                            </p>
                        </div>
                        <Link
                            :href="event.href"
                            class="mt-3 inline-block text-sm font-semibold text-primary hover:underline"
                        >
                            Lihat Detail Event →
                        </Link>
                    </article>
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-bold">
                    Jadwal ({{ hasil.jadwal.length }})
                </h2>

                <p
                    v-if="hasil.jadwal.length === 0"
                    class="rounded-xl border border-dashed border-border bg-card p-5 text-sm text-muted-foreground"
                >
                    Tidak ada jadwal yang cocok dengan kata kunci.
                </p>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="jadwal in hasil.jadwal"
                        :key="jadwal.id"
                        class="rounded-xl border border-border bg-card p-5"
                    >
                        <h3 class="font-semibold">{{ jadwal.judul }}</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            {{ jadwal.deskripsi || 'Tidak ada deskripsi.' }}
                        </p>
                        <div
                            class="mt-3 space-y-1 text-sm text-muted-foreground"
                        >
                            <p>Event: {{ jadwal.event || '-' }}</p>
                            <p>Mulai: {{ formatWaktu(jadwal.waktu_mulai) }}</p>
                            <p>
                                Selesai:
                                {{ formatWaktu(jadwal.waktu_selesai) }}
                            </p>
                        </div>
                        <Link
                            :href="jadwal.href"
                            class="mt-3 inline-block text-sm font-semibold text-primary hover:underline"
                        >
                            Lihat Detail Event →
                        </Link>
                    </article>
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-bold">
                    Tugas ({{ hasil.tugas.length }})
                </h2>

                <p
                    v-if="hasil.tugas.length === 0"
                    class="rounded-xl border border-dashed border-border bg-card p-5 text-sm text-muted-foreground"
                >
                    Tidak ada tugas yang cocok dengan kata kunci.
                </p>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="tugas in hasil.tugas"
                        :key="tugas.id"
                        class="rounded-xl border border-border bg-card p-5"
                    >
                        <h3 class="font-semibold">{{ tugas.judul }}</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            {{ tugas.deskripsi || 'Tidak ada deskripsi.' }}
                        </p>
                        <div
                            class="mt-3 space-y-1 text-sm text-muted-foreground"
                        >
                            <p>Event: {{ tugas.event || '-' }}</p>
                            <p>Status: {{ labelStatus(tugas.status) }}</p>
                            <p>Deadline: {{ formatTanggal(tugas.deadline) }}</p>
                        </div>
                        <Link
                            :href="tugas.href"
                            class="mt-3 inline-block text-sm font-semibold text-primary hover:underline"
                        >
                            Lihat Detail Event →
                        </Link>
                    </article>
                </div>
            </section>
        </template>
    </div>
</template>
