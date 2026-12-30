<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import { api, ApiError } from '@/lib/api';

type Entri = {
    id: string;
    kategori: 'materi' | 'koordinasi';
    event: string;
    aktivitas: string;
    isi: string | null;
    waktu: string;
    unduh_url: string | null;
};

type Respons = {
    data: Entri[];
    meta: { events: { id: number; nama: string }[] };
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Riwayat Aktivitas', href: '/media/riwayat' }],
    },
});

const riwayat = ref<Entri[]>([]);
const events = ref<Respons['meta']['events']>([]);
const eventId = ref('');
const memuat = ref(true);
const galat = ref('');

const bagian = computed(() => [
    {
        judul: 'Pertukaran materi publikasi',
        data: riwayat.value.filter((entri) => entri.kategori === 'materi'),
    },
    {
        judul: 'Aktivitas koordinasi',
        data: riwayat.value.filter((entri) => entri.kategori === 'koordinasi'),
    },
]);

async function muat(): Promise<void> {
    memuat.value = true;
    galat.value = '';

    try {
        const query = eventId.value ? `?event_id=${eventId.value}` : '';
        const hasil = await api.get<Respons>(`/api/v1/media/riwayat${query}`);
        riwayat.value = hasil.data;
        events.value = hasil.meta.events;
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
    <Head title="Riwayat Aktivitas" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap gap-2">
            <select
                v-model="eventId"
                :disabled="memuat"
                aria-label="Filter event"
                class="rounded-lg border bg-transparent px-3 py-2 text-sm"
                @change="muat"
            >
                <option value="">Semua event</option>
                <option
                    v-for="event in events"
                    :key="event.id"
                    :value="String(event.id)"
                >
                    {{ event.nama }}
                </option>
            </select>
            <button
                type="button"
                :disabled="memuat"
                class="rounded-lg border px-3 py-2 text-sm font-semibold"
                @click="muat"
            >
                Muat ulang
            </button>
        </div>

        <p v-if="memuat" class="text-sm text-neutral-500">Memuat riwayat...</p>
        <p v-else-if="galat" class="text-sm text-red-600">{{ galat }}</p>

        <template v-else>
            <DashCard
                v-for="kelompok in bagian"
                :key="kelompok.judul"
                :judul="kelompok.judul"
            >
                <p
                    v-if="kelompok.data.length === 0"
                    class="text-sm text-neutral-500"
                >
                    Belum ada riwayat.
                </p>
                <ol v-else class="divide-y rounded-lg border">
                    <li
                        v-for="entri in kelompok.data"
                        :key="entri.id"
                        class="p-3"
                    >
                        <time
                            :datetime="entri.waktu"
                            class="text-xs text-neutral-500"
                        >
                            {{ formatWaktu(entri.waktu) }} · {{ entri.event }}
                        </time>
                        <p class="text-sm font-semibold">
                            {{ entri.aktivitas }}
                        </p>
                        <p v-if="entri.isi" class="text-sm whitespace-pre-line">
                            {{ entri.isi }}
                        </p>
                        <a
                            v-if="entri.unduh_url"
                            :href="entri.unduh_url"
                            class="text-xs font-semibold text-[#17564C] hover:underline"
                        >
                            Unduh materi
                        </a>
                    </li>
                </ol>
            </DashCard>
        </template>
    </div>
</template>
