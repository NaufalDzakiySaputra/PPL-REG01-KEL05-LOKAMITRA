<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Search } from '@lucide/vue';
import DashCard from '@/components/dashboard/DashCard.vue';

interface EventItem {
    id: number;
    nama: string;
    kategori: string | null;
    lokasi: string | null;
    eo: string | null;
    status: string;
    tanggal_mulai: string | null;
    tanggal_selesai: string | null;
    href: string;
}

interface AktivitasItem {
    id: number;
    jenis: string;
    deskripsi: string;
    pelaku: string | null;
    event_id: number | null;
    event: string | null;
    waktu: string | null;
}

const props = defineProps<{
    q: string;
    hasil: {
        events: EventItem[];
        aktivitas: AktivitasItem[];
    };
}>();

const kataKunci = ref(props.q);

const totalHasil = computed(
    () => props.hasil.events.length + props.hasil.aktivitas.length,
);

const labelStatus: Record<string, string> = {
    draft: 'Draft',
    menunggu_verifikasi: 'Menunggu verifikasi Admin',
    dipublikasikan: 'Terverifikasi Admin',
    ditutup: 'Ditutup',
    diarsipkan: 'Diarsipkan',
};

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

function labelJenis(jenis: string): string {
    return jenis.replaceAll('_', ' ');
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pencarian', href: '/admin/pencarian' }],
    },
});
</script>

<template>
    <Head title="Pencarian Event dan Aktivitas" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-col gap-1">
            <p class="text-sm text-muted-foreground">Pengelolaan platform</p>
            <h1 class="text-2xl font-extrabold">Pencarian</h1>
            <p class="text-sm text-muted-foreground">
                Cari data event dan aktivitas pengguna berdasarkan kata kunci.
            </p>
        </header>

        <DashCard>
            <form
                action="/admin/pencarian"
                method="GET"
                class="flex flex-col gap-3 sm:flex-row"
            >
                <label class="relative flex-1">
                    <Search
                        class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        v-model="kataKunci"
                        type="search"
                        name="q"
                        placeholder="Cari nama event, EO, lokasi, atau aktivitas..."
                        class="w-full rounded-lg border border-input bg-background py-2.5 pr-3 pl-9 text-sm transition outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    />
                </label>
                <button
                    type="submit"
                    class="rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition hover:opacity-90"
                >
                    Cari
                </button>
            </form>
        </DashCard>

        <div
            v-if="q"
            class="text-sm text-muted-foreground"
            data-test="admin-pencarian-ringkasan"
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
                Masukkan kata kunci untuk mencari data event dan aktivitas.
            </p>
        </div>

        <template v-else>
            <DashCard judul="Event">
                <template #aksi>
                    <span class="text-xs text-muted-foreground">
                        {{ hasil.events.length }} hasil
                    </span>
                </template>

                <p
                    v-if="hasil.events.length === 0"
                    class="py-2 text-sm text-muted-foreground"
                >
                    Tidak ada event yang cocok dengan kata kunci.
                </p>

                <div v-else class="divide-y divide-border">
                    <article
                        v-for="event in hasil.events"
                        :key="event.id"
                        class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <h3 class="font-semibold">{{ event.nama }}</h3>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ event.kategori || '-' }}
                                <span class="mx-1">·</span>
                                {{ event.lokasi || '-' }}
                                <span class="mx-1">·</span>
                                EO: {{ event.eo || '-' }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ formatTanggal(event.tanggal_mulai) }} –
                                {{ formatTanggal(event.tanggal_selesai) }}
                                <span class="mx-1">·</span>
                                {{ labelStatus[event.status] ?? event.status }}
                            </p>
                        </div>
                        <Link
                            :href="event.href"
                            class="shrink-0 text-sm font-semibold text-primary hover:underline"
                        >
                            Lihat Detail Event →
                        </Link>
                    </article>
                </div>
            </DashCard>

            <DashCard judul="Aktivitas">
                <template #aksi>
                    <span class="text-xs text-muted-foreground">
                        {{ hasil.aktivitas.length }} hasil
                    </span>
                </template>

                <p
                    v-if="hasil.aktivitas.length === 0"
                    class="py-2 text-sm text-muted-foreground"
                >
                    Tidak ada aktivitas yang cocok dengan kata kunci.
                </p>

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead
                            class="border-b border-border text-xs text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-3 py-3 font-medium">Waktu</th>
                                <th class="px-3 py-3 font-medium">Jenis</th>
                                <th class="px-3 py-3 font-medium">Pelaku</th>
                                <th class="px-3 py-3 font-medium">Event</th>
                                <th class="px-3 py-3 font-medium">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr
                                v-for="aktivitas in hasil.aktivitas"
                                :key="aktivitas.id"
                            >
                                <td class="px-3 py-3 whitespace-nowrap">
                                    {{ formatWaktu(aktivitas.waktu) }}
                                </td>
                                <td class="px-3 py-3">
                                    {{ labelJenis(aktivitas.jenis) }}
                                </td>
                                <td class="px-3 py-3">
                                    {{ aktivitas.pelaku || '-' }}
                                </td>
                                <td class="px-3 py-3">
                                    {{ aktivitas.event || '-' }}
                                </td>
                                <td class="px-3 py-3">
                                    {{ aktivitas.deskripsi }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </DashCard>
        </template>
    </div>
</template>
