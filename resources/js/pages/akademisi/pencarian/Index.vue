<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Search } from '@lucide/vue';

interface DokumenItem {
    id: number;
    nama: string;
    jenis: string;
    event: string | null;
    tanggal: string | null;
    url: string | null;
}

interface KegiatanItem {
    id: number;
    nama: string;
    deskripsi: string | null;
    lokasi: string | null;
    kategori: string | null;
    tanggal_mulai: string | null;
    tanggal_selesai: string | null;
    href: string;
}

const props = defineProps<{
    q: string;
    hasil: {
        dokumen: DokumenItem[];
        kegiatan: KegiatanItem[];
    };
}>();

const kataKunci = ref(props.q);

const totalHasil = computed(
    () => props.hasil.dokumen.length + props.hasil.kegiatan.length,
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

function labelJenis(jenis: string): string {
    const labels: Record<string, string> = {
        layout: 'Layout',
        dokumen: 'Dokumen',
        kajian_akademisi: 'Kajian Akademisi',
    };

    return labels[jenis] ?? jenis;
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pencarian', href: '/akademisi/pencarian' }],
    },
});
</script>

<template>
    <Head title="Pencarian Dokumen dan Informasi Kegiatan" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-col gap-1">
            <p class="text-sm text-muted-foreground">Akademisi</p>
            <h1 class="text-2xl font-extrabold">Pencarian</h1>
            <p class="text-sm text-muted-foreground">
                Cari dokumen dan informasi kegiatan dari event yang dapat Anda
                akses.
            </p>
        </header>

        <form
            action="/akademisi/pencarian"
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
                    placeholder="Cari dokumen, kajian, atau event..."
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
            data-test="akademisi-pencarian-ringkasan"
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
                Masukkan kata kunci untuk mencari dokumen atau informasi
                kegiatan.
            </p>
        </div>

        <template v-else>
            <section class="space-y-3">
                <h2 class="text-lg font-bold">
                    Dokumen ({{ hasil.dokumen.length }})
                </h2>

                <p
                    v-if="hasil.dokumen.length === 0"
                    class="rounded-xl border border-dashed border-border bg-card p-5 text-sm text-muted-foreground"
                >
                    Tidak ada dokumen yang cocok dengan kata kunci.
                </p>

                <div
                    v-else
                    class="divide-y divide-border rounded-xl border border-border bg-card"
                >
                    <article
                        v-for="dokumen in hasil.dokumen"
                        :key="dokumen.id"
                        class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <h3 class="font-semibold">{{ dokumen.nama }}</h3>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ labelJenis(dokumen.jenis) }}
                                <span class="mx-1">·</span>
                                {{ dokumen.event || '-' }}
                                <span class="mx-1">·</span>
                                {{ formatTanggal(dokumen.tanggal) }}
                            </p>
                        </div>
                        <a
                            v-if="dokumen.url"
                            :href="dokumen.url"
                            class="shrink-0 text-sm font-semibold text-primary hover:underline"
                        >
                            Unduh Dokumen
                        </a>
                    </article>
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-bold">
                    Informasi Kegiatan ({{ hasil.kegiatan.length }})
                </h2>

                <p
                    v-if="hasil.kegiatan.length === 0"
                    class="rounded-xl border border-dashed border-border bg-card p-5 text-sm text-muted-foreground"
                >
                    Tidak ada informasi kegiatan yang cocok dengan kata kunci.
                </p>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <article
                        v-for="kegiatan in hasil.kegiatan"
                        :key="kegiatan.id"
                        class="rounded-xl border border-border bg-card p-5"
                    >
                        <h3 class="font-semibold">{{ kegiatan.nama }}</h3>
                        <p class="mt-2 text-sm text-muted-foreground">
                            {{ kegiatan.deskripsi || 'Tidak ada deskripsi.' }}
                        </p>
                        <div
                            class="mt-3 space-y-1 text-sm text-muted-foreground"
                        >
                            <p>Lokasi: {{ kegiatan.lokasi || '-' }}</p>
                            <p>Kategori: {{ kegiatan.kategori || '-' }}</p>
                            <p>
                                Tanggal:
                                {{ formatTanggal(kegiatan.tanggal_mulai) }} –
                                {{ formatTanggal(kegiatan.tanggal_selesai) }}
                            </p>
                        </div>
                        <Link
                            :href="kegiatan.href"
                            class="mt-3 inline-block text-sm font-semibold text-primary hover:underline"
                        >
                            Lihat Detail Kegiatan →
                        </Link>
                    </article>
                </div>
            </section>
        </template>
    </div>
</template>
