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

interface MateriItem {
    id: number;
    nama: string;
    event: string | null;
    tanggal: string | null;
    url: string | null;
}

const props = defineProps<{
    q: string;
    hasil: {
        events: EventItem[];
        materi_publikasi: MateriItem[];
    };
}>();

const kataKunci = ref(props.q);

const totalHasil = computed(
    () => props.hasil.events.length + props.hasil.materi_publikasi.length,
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

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pencarian', href: '/media/pencarian' }],
    },
});
</script>

<template>
    <Head title="Pencarian Informasi Event dan Materi Publikasi" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-col gap-1">
            <p class="text-sm text-muted-foreground">Media</p>
            <h1 class="text-2xl font-extrabold">Pencarian</h1>
            <p class="text-sm text-muted-foreground">
                Cari informasi event dan materi publikasi yang dapat Anda akses.
            </p>
        </header>

        <form
            action="/media/pencarian"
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
                    placeholder="Cari event atau materi publikasi..."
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
            data-test="media-pencarian-ringkasan"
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
                Masukkan kata kunci untuk mencari informasi event atau materi
                publikasi.
            </p>
        </div>

        <template v-else>
            <section class="space-y-3">
                <h2 class="text-lg font-bold">
                    Informasi Event ({{ hasil.events.length }})
                </h2>

                <p
                    v-if="hasil.events.length === 0"
                    class="rounded-xl border border-dashed border-border bg-card p-5 text-sm text-muted-foreground"
                >
                    Tidak ada informasi event yang cocok dengan kata kunci.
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
                    Materi Publikasi ({{ hasil.materi_publikasi.length }})
                </h2>

                <p
                    v-if="hasil.materi_publikasi.length === 0"
                    class="rounded-xl border border-dashed border-border bg-card p-5 text-sm text-muted-foreground"
                >
                    Tidak ada materi publikasi yang cocok dengan kata kunci.
                </p>

                <div
                    v-else
                    class="divide-y divide-border rounded-xl border border-border bg-card"
                >
                    <article
                        v-for="materi in hasil.materi_publikasi"
                        :key="materi.id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <h3 class="font-semibold">{{ materi.nama }}</h3>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ materi.event || '-' }}
                                <span class="mx-1">·</span>
                                {{ formatTanggal(materi.tanggal) }}
                            </p>
                        </div>
                        <a
                            v-if="materi.url"
                            :href="materi.url"
                            class="shrink-0 text-sm font-semibold text-primary hover:underline"
                        >
                            Unduh Materi
                        </a>
                    </article>
                </div>
            </section>
        </template>
    </div>
</template>
