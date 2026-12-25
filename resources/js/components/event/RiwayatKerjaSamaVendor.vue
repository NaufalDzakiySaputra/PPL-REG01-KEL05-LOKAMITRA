<script setup lang="ts">
import { Download } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import { api, ApiError } from '@/lib/api';

type Entri = {
    id: string;
    kategori: 'keputusan' | 'dokumen';
    aktivitas: string;
    status: string | null;
    keterangan: string | null;
    waktu: string;
    unduh_url: string | null;
};

const props = defineProps<{ eventId: number }>();

const riwayat = ref<Entri[]>([]);
const memuat = ref(true);
const galat = ref('');

async function muat(): Promise<void> {
    memuat.value = true;
    galat.value = '';

    try {
        const hasil = await api.get<{ data: Entri[] }>(
            `/api/v1/vendor/events/${props.eventId}/riwayat-kerja-sama`,
        );
        riwayat.value = hasil.data;
    } catch (error) {
        galat.value =
            error instanceof ApiError ? error.message : 'Riwayat gagal dimuat.';
    } finally {
        memuat.value = false;
    }
}

function formatWaktu(iso: string): string {
    return new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

onMounted(muat);
</script>

<template>
    <DashCard judul="Riwayat dokumen dan keputusan">
        <p v-if="memuat" class="py-6 text-center text-sm text-neutral-500">
            Memuat riwayat...
        </p>
        <p v-else-if="galat" class="py-6 text-center text-sm text-red-600">
            {{ galat }}
        </p>
        <p
            v-else-if="riwayat.length === 0"
            class="rounded-lg border border-dashed p-5 text-center text-sm text-neutral-500"
        >
            Belum ada riwayat pada event ini.
        </p>

        <ol
            v-else
            class="divide-y rounded-lg border"
            data-test="daftar-riwayat-kerja-sama"
        >
            <li
                v-for="entri in riwayat"
                :key="entri.id"
                class="flex flex-wrap items-center gap-3 p-3"
            >
                <div class="min-w-0 flex-1">
                    <time
                        :datetime="entri.waktu"
                        class="text-xs text-neutral-500"
                    >
                        {{ formatWaktu(entri.waktu) }}
                    </time>
                    <p class="text-sm font-semibold">{{ entri.aktivitas }}</p>
                    <p v-if="entri.status" class="text-xs capitalize">
                        Status: {{ entri.status }}
                    </p>
                    <p
                        v-if="entri.keterangan"
                        class="text-sm break-words text-neutral-600"
                    >
                        {{ entri.keterangan }}
                    </p>
                </div>
                <a
                    v-if="entri.unduh_url"
                    :href="entri.unduh_url"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-3 py-2 text-xs font-semibold text-white hover:opacity-90"
                >
                    <Download class="size-4" />
                    Unduh
                </a>
            </li>
        </ol>
    </DashCard>
</template>
