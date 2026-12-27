<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import { api } from '@/lib/api';

type TugasItem = {
    id: number;
    judul: string;
    deskripsi: string | null;
    tanggal_deadline: string;
    status: string;
    event: {
        id: number;
        nama: string;
    };
    penerima: {
        id: number;
        nama: string;
        role: string;
    };
};

type PaginationData = {
    data: TugasItem[];
    current_page: number;
    last_page: number;
    total: number;
};

type RingkasanTugas = {
    belum_mulai: number;
    berjalan: number;
    selesai: number;
};

const tugas = ref<PaginationData>({
    data: [],
    current_page: 1,
    last_page: 1,
    total: 0,
});

const ringkasan = ref<RingkasanTugas>({
    belum_mulai: 0,
    berjalan: 0,
    selesai: 0,
});

const loading = ref(true);
const error = ref('');

async function ambilTugas() {
    loading.value = true;
    error.value = '';

    try {
        const response = await api.get<{
            data: PaginationData;
            ringkasan: RingkasanTugas;
        }>('/api/v1/eo/tugas');

        tugas.value = response.data;
        ringkasan.value = response.ringkasan;
    } catch {
        error.value = 'Gagal mengambil daftar tugas.';
    } finally {
        loading.value = false;
    }
}

function formatStatus(status: string) {
    return status.replaceAll('_', ' ');
}

function warnaStatus(status: string) {
    const warna: Record<string, string> = {
        belum_mulai: 'bg-neutral-100 text-neutral-700 dark:bg-white/10 dark:text-neutral-200',
        berjalan: 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
        selesai: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
    };

    return warna[status] ?? 'bg-neutral-100 text-neutral-700';
}

function formatTanggal(tanggal: string) {
    return new Date(tanggal).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

onMounted(ambilTugas);

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tugas Operasional', href: '/eo/tugas' }],
    },
});
</script>

<template>
    <Head title="Tugas Operasional" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold">Tugas Operasional</h1>
                <p class="mt-1 text-sm text-neutral-600 dark:text-muted-foreground">
                    Kelola dan pantau tugas stakeholder pada event Anda.
                </p>
            </div>

            <Link
                href="/eo/tugas/buat"
                class="rounded-lg bg-[#17564C] px-5 py-2.5 text-sm font-semibold text-white transition hover:opacity-90"
            >
                + Berikan Tugas
            </Link>
        </header>

        <DashCard>
            <div class="mb-4">
                <h2 class="font-bold">Daftar Tugas Saya</h2>
                <p class="text-xs text-neutral-500">
                    {{ tugas.total }} tugas ditemukan
                </p>
            </div>

            <div v-if="loading" class="py-10 text-center text-sm text-neutral-500">
                Memuat daftar tugas...
            </div>

            <div v-else-if="error" class="py-10 text-center text-sm text-red-600">
                {{ error }}
                <button
                    type="button"
                    class="ml-2 font-semibold underline"
                    @click="ambilTugas"
                >
                    Coba lagi
                </button>
            </div>

            <div
                v-else-if="tugas.data.length === 0"
                class="flex flex-col items-center gap-2 py-12 text-center"
            >
                <div class="text-4xl">📋</div>
                <p class="font-semibold">Belum ada tugas</p>
                <p class="text-sm text-neutral-500">
                    Berikan tugas kepada stakeholder yang sudah diterima dalam event Anda.
                </p>
                <Link
                    href="/eo/tugas/buat"
                    class="mt-2 text-sm font-semibold text-[#17564C] hover:underline"
                >
                    Berikan Tugas
                </Link>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[900px] table-fixed text-left text-sm">
                    <thead>
                        <tr class="border-b text-xs text-neutral-500">
                            <th class="w-[30%] px-3 py-3 font-semibold">Judul Tugas</th>
                            <th class="w-[20%] px-3 py-3 font-semibold">Event</th>
                            <th class="w-[18%] px-3 py-3 font-semibold">Penerima</th>
                            <th class="w-[17%] px-3 py-3 font-semibold">Deadline</th>
                            <th class="w-[15%] px-3 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="item in tugas.data"
                            :key="item.id"
                            class="border-b last:border-0 hover:bg-neutral-50 dark:hover:bg-white/5"
                        >
                            <td class="px-3 py-4">
                                <p class="font-semibold">{{ item.judul }}</p>
                                <p class="mt-1 text-xs text-neutral-500">
                                    {{ item.deskripsi || 'Tidak ada deskripsi' }}
                                </p>
                            </td>
                            <td class="px-3 py-4">{{ item.event.nama }}</td>
                            <td class="px-3 py-4">
                                <p class="font-semibold">{{ item.penerima.nama }}</p>
                                <p class="whitespace-nowrap text-xs text-neutral-500 capitalize">
                                    {{ item.penerima.role }}
                                </p>
                            </td>
                            <td class="px-3 py-4">
                                {{ formatTanggal(item.tanggal_deadline) }}
                            </td>
                            <td class="px-3 py-4">
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-medium capitalize"
                                    :class="warnaStatus(item.status)"
                                >
                                    {{ formatStatus(item.status) }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <DashCard>
                <p class="text-sm text-neutral-500">Belum Dimulai</p>
                <p class="mt-2 text-3xl font-extrabold text-neutral-700 dark:text-neutral-200">
                    {{ ringkasan.belum_mulai }}
                </p>
                <p class="mt-1 text-xs text-neutral-500">Tugas menunggu dikerjakan</p>
            </DashCard>

            <DashCard>
                <p class="text-sm text-neutral-500">Sedang Berjalan</p>
                <p class="mt-2 text-3xl font-extrabold text-amber-600">
                    {{ ringkasan.berjalan }}
                </p>
                <p class="mt-1 text-xs text-neutral-500">Tugas dalam proses pengerjaan</p>
            </DashCard>

            <DashCard>
                <p class="text-sm text-neutral-500">Selesai</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-600">
                    {{ ringkasan.selesai }}
                </p>
                <p class="mt-1 text-xs text-neutral-500">Tugas telah diselesaikan</p>
            </DashCard>
        </div>
        </DashCard>
    </div>
</template>
