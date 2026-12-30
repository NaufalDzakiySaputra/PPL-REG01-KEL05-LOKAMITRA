<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Dokumen {
    id: number;
    nama: string;
    jenis: string;
    event: string | null;
    tanggal: string | null;
    url: string | null;
}

interface Tugas {
    id: number;
    judul: string;
    event: string | null;
    penerima: string | null;
    status: string;
    deadline: string | null;
}

interface Pesan {
    id: number;
    isi: string;
    event: string | null;
    grup: string | null;
    pengirim: string | null;
    tanggal: string | null;
}

const props = defineProps<{
    q: string;
    hasil: {
        dokumen: Dokumen[];
        tugas: Tugas[];
        pesan: Pesan[];
    };
}>();

const kataKunci = ref(props.q);

const totalHasil = computed(
    () =>
        props.hasil.dokumen.length +
        props.hasil.tugas.length +
        props.hasil.pesan.length,
);

function formatTanggal(tanggal: string | null): string {
    if (!tanggal) return '-';

    return new Date(tanggal).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

function labelJenis(jenis: string): string {
    const labels: Record<string, string> = {
        surat_izin: 'Surat Izin',
        kesepakatan: 'Dokumen Kesepakatan',
        kajian_akademisi: 'Kajian Akademisi',
        materi_promosi: 'Materi Promosi',
    };

    return labels[jenis] ?? jenis;
}

function labelStatus(status: string): string {
    const labels: Record<string, string> = {
        belum_mulai: 'Belum Mulai',
        berjalan: 'Berjalan',
        selesai: 'Selesai',
    };

    return labels[status] ?? status;
}
</script>

<template>
    <Head title="Pencarian" />

    <div class="min-h-screen bg-gray-50 p-4 md:p-6">
        <div class="mx-auto max-w-6xl space-y-6">
            <div>
                <p class="text-sm font-medium text-[#17564C]">EO / Pencarian</p>
                <h1 class="mt-2 text-2xl font-bold text-gray-800">Pencarian</h1>
                <p class="mt-1 text-sm text-gray-500">
                    Cari dokumen, tugas, dan riwayat pesan dari event yang dapat
                    kamu akses.
                </p>
            </div>

            <div
                class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm"
            >
                <form
                    action="/eo/pencarian"
                    method="GET"
                    class="flex flex-col gap-3 sm:flex-row"
                >
                    <input
                        v-model="kataKunci"
                        type="search"
                        name="q"
                        placeholder="Masukkan kata kunci pencarian..."
                        class="min-w-0 flex-1 rounded-lg border border-gray-300 px-4 py-3 text-sm transition outline-none focus:border-[#17564C] focus:ring-2 focus:ring-[#17564C]/20"
                    />

                    <button
                        type="submit"
                        class="rounded-lg bg-[#17564C] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#12463e]"
                    >
                        Cari
                    </button>
                </form>
            </div>

            <template v-if="q">
                <div class="text-sm text-gray-600">
                    Menampilkan hasil untuk
                    <span class="font-semibold text-gray-800"> "{{ q }}" </span>
                    <span class="ml-1 text-gray-400">
                        ({{ totalHasil }} hasil)
                    </span>
                </div>

                <div
                    v-if="totalHasil === 0"
                    class="rounded-xl border border-gray-100 bg-white px-5 py-12 text-center shadow-sm"
                >
                    <div class="text-3xl">🔎</div>
                    <h2 class="mt-3 font-semibold text-gray-800">
                        Hasil pencarian tidak ditemukan
                    </h2>
                    <p class="mt-1 text-sm text-gray-500">
                        Coba gunakan kata kunci yang berbeda.
                    </p>
                </div>

                <template v-else>
                    <!-- Dokumen -->
                    <section
                        class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm"
                    >
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="font-bold text-gray-800">Dokumen</h2>
                            <span
                                class="rounded-full bg-[#17564C]/10 px-3 py-1 text-xs font-semibold text-[#17564C]"
                            >
                                {{ hasil.dokumen.length }} hasil
                            </span>
                        </div>

                        <div
                            v-if="hasil.dokumen.length"
                            class="divide-y divide-gray-100"
                        >
                            <div
                                v-for="dokumen in hasil.dokumen"
                                :key="dokumen.id"
                                class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-800">
                                        {{ dokumen.nama }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ labelJenis(dokumen.jenis) }}
                                        <span class="mx-1">•</span>
                                        {{ dokumen.event ?? '-' }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-400">
                                        {{ formatTanggal(dokumen.tanggal) }}
                                    </p>
                                </div>

                                <a
                                    v-if="dokumen.url"
                                    :href="dokumen.url"
                                    class="shrink-0 text-sm font-semibold text-[#17564C] hover:underline"
                                >
                                    Unduh Dokumen
                                </a>
                                <span
                                    v-else
                                    class="shrink-0 text-xs text-gray-400"
                                >
                                    Tidak tersedia tautan unduhan
                                </span>
                            </div>
                        </div>

                        <p v-else class="py-4 text-sm text-gray-400">
                            Tidak ada dokumen yang cocok.
                        </p>
                    </section>

                    <!-- Tugas -->
                    <section
                        class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm"
                    >
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="font-bold text-gray-800">Tugas</h2>
                            <span
                                class="rounded-full bg-[#17564C]/10 px-3 py-1 text-xs font-semibold text-[#17564C]"
                            >
                                {{ hasil.tugas.length }} hasil
                            </span>
                        </div>

                        <div
                            v-if="hasil.tugas.length"
                            class="divide-y divide-gray-100"
                        >
                            <div
                                v-for="tugas in hasil.tugas"
                                :key="tugas.id"
                                class="py-4"
                            >
                                <p class="font-semibold text-gray-800">
                                    {{ tugas.judul }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Event: {{ tugas.event ?? '-' }}
                                    <span class="mx-1">•</span>
                                    Penerima: {{ tugas.penerima ?? '-' }}
                                </p>
                                <div
                                    class="mt-2 flex flex-wrap gap-3 text-xs text-gray-500"
                                >
                                    <span>
                                        Status: {{ labelStatus(tugas.status) }}
                                    </span>
                                    <span>
                                        Deadline:
                                        {{ formatTanggal(tugas.deadline) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p v-else class="py-4 text-sm text-gray-400">
                            Tidak ada tugas yang cocok.
                        </p>
                    </section>

                    <!-- Riwayat Pesan -->
                    <section
                        class="rounded-xl border border-gray-100 bg-white p-5 shadow-sm"
                    >
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="font-bold text-gray-800">
                                Riwayat Pesan
                            </h2>
                            <span
                                class="rounded-full bg-[#17564C]/10 px-3 py-1 text-xs font-semibold text-[#17564C]"
                            >
                                {{ hasil.pesan.length }} hasil
                            </span>
                        </div>

                        <div
                            v-if="hasil.pesan.length"
                            class="divide-y divide-gray-100"
                        >
                            <div
                                v-for="pesan in hasil.pesan"
                                :key="pesan.id"
                                class="py-4"
                            >
                                <p
                                    class="text-sm break-words whitespace-pre-wrap text-gray-800"
                                >
                                    {{ pesan.isi }}
                                </p>
                                <p class="mt-2 text-xs text-gray-500">
                                    {{ pesan.pengirim ?? '-' }}
                                    <span class="mx-1">•</span>
                                    {{ pesan.grup ?? '-' }}
                                    <span class="mx-1">•</span>
                                    {{ pesan.event ?? '-' }}
                                </p>
                                <p class="mt-1 text-xs text-gray-400">
                                    {{ formatTanggal(pesan.tanggal) }}
                                </p>
                            </div>
                        </div>

                        <p v-else class="py-4 text-sm text-gray-400">
                            Tidak ada riwayat pesan yang cocok.
                        </p>
                    </section>
                </template>
            </template>

            <div
                v-else
                class="rounded-xl border border-gray-100 bg-white px-5 py-12 text-center shadow-sm"
            >
                <div class="text-3xl">🔍</div>
                <h2 class="mt-3 font-semibold text-gray-800">
                    Mulai pencarian
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Masukkan kata kunci untuk mencari dokumen, tugas, atau
                    riwayat pesan.
                </p>
            </div>
        </div>
    </div>
</template>
