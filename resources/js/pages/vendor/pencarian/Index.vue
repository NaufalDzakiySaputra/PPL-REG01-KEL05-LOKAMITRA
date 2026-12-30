<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Event {
    id: number;
    nama: string;
    deskripsi: string | null;
    lokasi: string | null;
    kategori: string | null;
    tanggal_mulai: string | null;
    tanggal_selesai: string | null;
    href: string;
}

interface Tugas {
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
        events: Event[];
        tugas: Tugas[];
    };
}>();

const kataKunci = ref(props.q);

const totalHasil = computed(
    () => props.hasil.events.length + props.hasil.tugas.length,
);

const cari = () => {
    router.get(
        '/vendor/pencarian',
        { q: kataKunci.value },
        {
            preserveState: true,
            preserveScroll: true,
        },
    );
};

const formatTanggal = (tanggal: string | null) => {
    if (!tanggal) return '-';

    return new Date(tanggal).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

const labelStatus = (status: string) => {
    const labels: Record<string, string> = {
        belum_mulai: 'Belum Dimulai',
        berjalan: 'Berjalan',
        selesai: 'Selesai',
    };

    return labels[status] ?? status;
};
</script>

<template>
    <Head title="Pencarian Event dan Tugas" />

    <div class="min-h-screen bg-gray-50 px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-6xl space-y-6">
            <div>
                <p class="text-sm text-gray-500">Dashboard / Pencarian</p>
                <h1 class="mt-2 text-2xl font-bold text-gray-900">
                    Pencarian Event dan Tugas
                </h1>
                <p class="mt-1 text-sm text-gray-600">
                    Temukan informasi event dan tugas yang dapat Anda akses
                    berdasarkan kata kunci.
                </p>
            </div>

            <form
                @submit.prevent="cari"
                class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:flex-row"
            >
                <input
                    v-model="kataKunci"
                    type="text"
                    placeholder="Cari nama event, lokasi, judul tugas..."
                    class="min-w-0 flex-1 rounded-lg border border-gray-300 px-4 py-3 text-sm outline-none focus:border-[#17564C] focus:ring-2 focus:ring-[#17564C]/20"
                />

                <button
                    type="submit"
                    class="rounded-lg bg-[#17564C] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#12463D]"
                >
                    Cari
                </button>
            </form>

            <template v-if="q">
                <p class="text-sm text-gray-600">
                    Ditemukan
                    <strong class="text-gray-900">{{ totalHasil }}</strong>
                    hasil untuk
                    <strong class="text-[#17564C]">"{{ q }}"</strong>
                </p>

                <section class="space-y-3">
                    <h2 class="text-lg font-bold text-gray-900">
                        Event ({{ hasil.events.length }})
                    </h2>

                    <div
                        v-if="hasil.events.length"
                        class="grid gap-4 md:grid-cols-2"
                    >
                        <article
                            v-for="event in hasil.events"
                            :key="event.id"
                            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                        >
                            <h3 class="font-semibold text-gray-900">
                                {{ event.nama }}
                            </h3>

                            <p class="mt-2 line-clamp-3 text-sm text-gray-600">
                                {{ event.deskripsi || 'Tidak ada deskripsi.' }}
                            </p>

                            <div class="mt-4 space-y-1 text-sm text-gray-500">
                                <p>Lokasi: {{ event.lokasi || '-' }}</p>
                                <p>Kategori: {{ event.kategori || '-' }}</p>
                                <p>
                                    Tanggal:
                                    {{ formatTanggal(event.tanggal_mulai) }}
                                    –
                                    {{ formatTanggal(event.tanggal_selesai) }}
                                </p>
                            </div>

                            <a
                                :href="event.href"
                                class="mt-4 inline-block text-sm font-semibold text-[#17564C] hover:underline"
                            >
                                Lihat Event →
                            </a>
                        </article>
                    </div>

                    <p
                        v-else
                        class="rounded-xl border border-dashed border-gray-300 bg-white p-5 text-sm text-gray-500"
                    >
                        Tidak ada event yang cocok dengan kata kunci.
                    </p>
                </section>

                <section class="space-y-3">
                    <h2 class="text-lg font-bold text-gray-900">
                        Tugas Saya ({{ hasil.tugas.length }})
                    </h2>

                    <div
                        v-if="hasil.tugas.length"
                        class="grid gap-4 md:grid-cols-2"
                    >
                        <article
                            v-for="tugas in hasil.tugas"
                            :key="tugas.id"
                            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                        >
                            <h3 class="font-semibold text-gray-900">
                                {{ tugas.judul }}
                            </h3>

                            <p class="mt-2 text-sm text-gray-600">
                                {{ tugas.deskripsi || 'Tidak ada deskripsi.' }}
                            </p>

                            <div class="mt-4 space-y-1 text-sm text-gray-500">
                                <p>Event: {{ tugas.event || '-' }}</p>
                                <p>Status: {{ labelStatus(tugas.status) }}</p>
                                <p>
                                    Deadline:
                                    {{ formatTanggal(tugas.deadline) }}
                                </p>
                            </div>

                            <a
                                :href="tugas.href"
                                class="mt-4 inline-block text-sm font-semibold text-[#17564C] hover:underline"
                            >
                                Lihat Detail Tugas →
                            </a>
                        </article>
                    </div>

                    <p
                        v-else
                        class="rounded-xl border border-dashed border-gray-300 bg-white p-5 text-sm text-gray-500"
                    >
                        Tidak ada tugas yang cocok dengan kata kunci.
                    </p>
                </section>
            </template>

            <div
                v-else
                class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center"
            >
                <h2 class="font-semibold text-gray-800">Mulai Pencarian</h2>
                <p class="mt-2 text-sm text-gray-500">
                    Masukkan kata kunci untuk mencari event dan tugas yang dapat
                    Anda akses.
                </p>
            </div>
        </div>
    </div>
</template>
