<script setup lang="ts">
import { onMounted, ref } from 'vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import { api, ApiError } from '@/lib/api';

type Entri = {
    id: string;
    kategori: 'diskusi' | 'tugas';
    aktivitas: string;
    pelaku: string | null;
    isi: string | null;
    status: string | null;
    waktu: string;
    lampiran: { id: number; nama_file: string; url: string }[];
};

const props = defineProps<{ eventId: number }>();

const riwayat = ref<Entri[]>([]);
const kategori = ref('');
const memuat = ref(true);
const galat = ref('');

async function muat(): Promise<void> {
    memuat.value = true;
    galat.value = '';

    try {
        const hasil = await api.get<{ data: Entri[] }>(
            `/api/v1/komunitas/events/${props.eventId}/riwayat?kategori=${kategori.value}`,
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
    <DashCard judul="Riwayat diskusi dan tugas">
        <select
            v-model="kategori"
            :disabled="memuat"
            aria-label="Filter kategori"
            class="mb-4 rounded-lg border bg-transparent px-3 py-2 text-sm"
            @change="muat"
        >
            <option value="">Semua riwayat</option>
            <option value="diskusi">Diskusi</option>
            <option value="tugas">Tugas</option>
        </select>

        <p v-if="memuat" class="text-sm text-neutral-500">Memuat riwayat...</p>
        <p v-else-if="galat" class="text-sm text-red-600">{{ galat }}</p>
        <p v-else-if="riwayat.length === 0" class="text-sm text-neutral-500">
            Belum ada riwayat.
        </p>

        <ol v-else class="divide-y rounded-lg border">
            <li v-for="entri in riwayat" :key="entri.id" class="p-3">
                <time :datetime="entri.waktu" class="text-xs text-neutral-500">
                    {{ formatWaktu(entri.waktu) }}
                </time>
                <p class="text-sm font-semibold">{{ entri.aktivitas }}</p>
                <p v-if="entri.pelaku" class="text-xs text-neutral-500">
                    Oleh {{ entri.pelaku }}
                </p>
                <p v-if="entri.status" class="text-xs capitalize">
                    Status saat ini: {{ entri.status }}
                </p>
                <p v-if="entri.isi" class="text-sm whitespace-pre-line">
                    {{ entri.isi }}
                </p>
                <a
                    v-for="file in entri.lampiran"
                    :key="file.id"
                    :href="file.url"
                    class="block text-xs font-semibold text-[#17564C] hover:underline"
                >
                    {{ file.nama_file }}
                </a>
            </li>
        </ol>
    </DashCard>
</template>
