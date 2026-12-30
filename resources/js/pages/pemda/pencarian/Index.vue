<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

interface Dokumen {
    id: number;
    nama: string;
    jenis: string;
    event: string | null;
    tanggal: string | null;
    url: string | null;
}

interface Event {
    id: number;
    nama: string;
    lokasi: string | null;
    kategori: string | null;
    tanggal_mulai: string | null;
    tanggal_selesai: string | null;
    href: string;
}

const props = defineProps<{
    q: string;
    hasil: {
        dokumen: Dokumen[];
        events: Event[];
    };
}>();

const totalHasil = computed(
    () => props.hasil.dokumen.length + props.hasil.events.length,
);

function formatTanggal(tanggal: string | null): string {
    if (!tanggal) return '-';

    return new Date(tanggal).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function labelJenis(jenis: string): string {
    return jenis === 'permohonan_izin' ? 'Permohonan Izin' : 'Surat Izin';
}

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pencarian', href: '/pemda/pencarian' }],
    },
});
</script>

<template>
    <Head title="Pencarian Dokumen dan Event" />

    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Pencarian Dokumen dan Informasi Event
            </h1>
            <p class="mt-1 text-sm text-gray-600">
                Temukan dokumen perizinan dan informasi event berdasarkan kata
                kunci.
            </p>
        </div>

        <form
            action="/pemda/pencarian"
            method="GET"
            class="flex flex-col gap-3 sm:flex-row"
        >
            <input
                type="search"
                name="q"
                :value="q"
                placeholder="Cari nama dokumen, event, lokasi, atau kategori..."
                class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm focus:border-[#17564C] focus:ring-1 focus:ring-[#17564C] focus:outline-none"
            />

            <button
                type="submit"
                class="rounded-lg bg-[#17564C] px-6 py-3 text-sm font-semibold text-white hover:bg-[#12473F]"
            >
                Cari
            </button>
        </form>

        <div v-if="q" class="text-sm text-gray-600">
            Ditemukan <strong>{{ totalHasil }}</strong> hasil untuk "<strong>{{
                q
            }}</strong
            >".
        </div>

        <div
            v-if="!q"
            class="rounded-xl border border-dashed border-gray-300 p-8 text-center"
        >
            <h2 class="font-semibold text-gray-800">Mulai pencarian</h2>
            <p class="mt-2 text-sm text-gray-500">
                Masukkan kata kunci untuk mencari dokumen perizinan atau
                informasi event.
            </p>
        </div>

        <template v-else>
            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-gray-900">
                    Dokumen Perizinan
                </h2>

                <div
                    v-if="hasil.dokumen.length === 0"
                    class="rounded-lg border border-gray-200 p-5 text-sm text-gray-500"
                >
                    Tidak ada dokumen perizinan yang cocok.
                </div>

                <div
                    v-for="dokumen in hasil.dokumen"
                    :key="dokumen.id"
                    class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <h3 class="font-semibold text-gray-900">
                            {{ dokumen.nama }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ labelJenis(dokumen.jenis) }}
                            <span v-if="dokumen.event">
                                · {{ dokumen.event }}</span
                            >
                        </p>
                        <p class="mt-1 text-xs text-gray-500">
                            Diunggah: {{ formatTanggal(dokumen.tanggal) }}
                        </p>
                    </div>

                    <a
                        v-if="dokumen.url"
                        :href="dokumen.url"
                        class="inline-flex items-center justify-center rounded-lg bg-[#17564C] px-4 py-2 text-sm font-medium text-white hover:bg-[#12473F]"
                    >
                        Unduh Dokumen
                    </a>

                    <span v-else class="text-xs text-gray-500">
                        Tautan unduhan belum tersedia
                    </span>
                </div>
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-gray-900">
                    Informasi Event
                </h2>

                <div
                    v-if="hasil.events.length === 0"
                    class="rounded-lg border border-gray-200 p-5 text-sm text-gray-500"
                >
                    Tidak ada informasi event yang cocok.
                </div>

                <div
                    v-for="event in hasil.events"
                    :key="event.id"
                    class="rounded-xl border border-gray-200 bg-white p-4"
                >
                    <h3 class="font-semibold text-gray-900">
                        {{ event.nama }}
                    </h3>

                    <div class="mt-2 space-y-1 text-sm text-gray-600">
                        <p>Lokasi: {{ event.lokasi || '-' }}</p>
                        <p>Kategori: {{ event.kategori || '-' }}</p>
                        <p>
                            Tanggal:
                            {{ formatTanggal(event.tanggal_mulai) }}
                            -
                            {{ formatTanggal(event.tanggal_selesai) }}
                        </p>
                    </div>

                    <a
                        :href="event.href"
                        class="mt-3 inline-block text-sm font-semibold text-[#17564C] hover:underline"
                    >
                        Lihat Detail Event
                    </a>
                </div>
            </section>
        </template>
    </div>
</template>
