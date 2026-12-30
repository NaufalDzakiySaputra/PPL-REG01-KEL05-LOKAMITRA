<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { api, ApiError } from '@/lib/api';
import DetailEvent from '@/components/event/DetailEvent.vue';
import type { DetailEventData } from '@/types/event';

type ButirTugasAkademisi = {
    id: number;
    judul: string;
    deskripsi: string | null;
    deadline: string | null;
    status_tugas: 'belum_mulai' | 'berjalan' | 'selesai';
};

const props = defineProps<{
    event: DetailEventData & {
        tugas_akademisi?: ButirTugasAkademisi[];
    };
}>();

const tugasAkademisi = ref([...(props.event.tugas_akademisi ?? [])]);
const statusLoading = ref<number | null>(null);
const pesanSukses = ref('');
const pesanError = ref('');

async function perbaruiStatus(
    tugasId: number,
    status: ButirTugasAkademisi['status_tugas'],
) {
    statusLoading.value = tugasId;
    pesanSukses.value = '';
    pesanError.value = '';

    try {
        await api.patch(`/api/v1/akademisi/tugas/${tugasId}/status`, {
            status_tugas: status,
        });

        const tugas = tugasAkademisi.value.find((item) => item.id === tugasId);

        if (tugas) {
            tugas.status_tugas = status;
        }

        pesanSukses.value = 'Progres pendampingan berhasil diperbarui.';
    } catch (error) {
        pesanError.value =
            error instanceof ApiError
                ? error.message
                : 'Gagal memperbarui progres pendampingan.';
    } finally {
        statusLoading.value = null;
    }
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Informasi Event', href: '/akademisi/events' },
            { title: 'Detail Event', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="event.nama" />

    <div class="space-y-4">
        <DetailEvent
            :event="event"
            tautan-kembali="/akademisi/events"
            awalan="akademisi"
        />

        <div class="space-y-5 px-4 pb-6 md:px-6">
            <div
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"
            >
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Tugas Pendampingan
                </h2>

                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Lihat dan perbarui progres tugas pendampingan yang diberikan
                    kepada Anda.
                </p>

                <div
                    v-if="pesanSukses"
                    class="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-700"
                >
                    {{ pesanSukses }}
                </div>

                <div
                    v-if="pesanError"
                    class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700"
                >
                    {{ pesanError }}
                </div>

                <div
                    v-if="tugasAkademisi.length === 0"
                    class="mt-4 rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500"
                >
                    Belum ada tugas pendampingan yang diberikan kepada Anda.
                </div>

                <div v-else class="mt-4 space-y-4">
                    <div
                        v-for="tugas in tugasAkademisi"
                        :key="tugas.id"
                        class="rounded-lg border border-gray-200 p-4 dark:border-gray-700"
                    >
                        <h3 class="font-semibold text-gray-900 dark:text-white">
                            {{ tugas.judul }}
                        </h3>

                        <p
                            v-if="tugas.deskripsi"
                            class="mt-1 text-sm text-gray-600 dark:text-gray-300"
                        >
                            {{ tugas.deskripsi }}
                        </p>

                        <p
                            class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                        >
                            Deadline:
                            {{
                                tugas.deadline
                                    ? new Date(
                                          tugas.deadline,
                                      ).toLocaleDateString('id-ID')
                                    : '-'
                            }}
                        </p>

                        <div
                            class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center"
                        >
                            <label
                                :for="`status-tugas-${tugas.id}`"
                                class="text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                Status tugas
                            </label>

                            <select
                                :id="`status-tugas-${tugas.id}`"
                                :value="tugas.status_tugas"
                                :disabled="statusLoading === tugas.id"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                                @change="
                                    perbaruiStatus(
                                        tugas.id,
                                        ($event.target as HTMLSelectElement)
                                            .value as ButirTugasAkademisi['status_tugas'],
                                    )
                                "
                            >
                                <option value="belum_mulai">Belum Mulai</option>
                                <option value="berjalan">
                                    Sedang Berjalan
                                </option>
                                <option value="selesai">Selesai</option>
                            </select>

                            <span
                                v-if="statusLoading === tugas.id"
                                class="text-xs text-gray-500"
                            >
                                Menyimpan...
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
