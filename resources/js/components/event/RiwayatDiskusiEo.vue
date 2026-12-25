<script setup lang="ts">
import { Paperclip } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import { api, ApiError } from '@/lib/api';

type Entri = {
    id: string;
    jenis: 'topik_dibuat' | 'tanggapan';
    judul_topik: string;
    isi: string | null;
    pelaku: { name: string | null; role: string | null };
    waktu: string;
    lampiran: { id: number; nama_file: string; url: string }[];
};

type Respons = {
    data: Entri[];
    meta: { total: number; topik: { id: number; judul: string }[] };
};

const props = defineProps<{ eventId: number }>();

const riwayat = ref<Entri[]>([]);
const daftarTopik = ref<Respons['meta']['topik']>([]);
const cari = ref('');
const forumId = ref('');
const urutan = ref('terlama');
const memuat = ref(true);
const galat = ref('');

// Mencegah respons lama menimpa hasil filter yang lebih baru.
let permintaanTerakhir = 0;

async function muat(): Promise<void> {
    const nomor = ++permintaanTerakhir;
    memuat.value = true;
    galat.value = '';

    const params = new URLSearchParams({ urutan: urutan.value });

    if (cari.value.trim()) {
        params.set('cari', cari.value.trim());
    }

    if (forumId.value) {
        params.set('forum_id', forumId.value);
    }

    try {
        const hasil = await api.get<Respons>(
            `/api/v1/eo/events/${props.eventId}/riwayat-diskusi?${params}`,
        );

        if (nomor === permintaanTerakhir) {
            riwayat.value = hasil.data;
            daftarTopik.value = hasil.meta.topik;
        }
    } catch (error) {
        if (nomor === permintaanTerakhir) {
            galat.value =
                error instanceof ApiError
                    ? error.message
                    : 'Riwayat diskusi gagal dimuat.';
        }
    } finally {
        if (nomor === permintaanTerakhir) {
            memuat.value = false;
        }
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
    <DashCard judul="Riwayat diskusi">
        <form class="mb-4 flex flex-wrap gap-2" @submit.prevent="muat">
            <input
                v-model="cari"
                type="search"
                maxlength="100"
                placeholder="Cari isi pesan, pengirim, atau berkas"
                aria-label="Cari riwayat diskusi"
                class="min-w-0 flex-1 rounded-lg border px-3 py-2 text-sm"
                data-test="cari-riwayat"
            />
            <select
                v-model="forumId"
                aria-label="Filter topik"
                class="rounded-lg border bg-transparent px-3 py-2 text-sm"
                @change="muat"
            >
                <option value="">Semua topik</option>
                <option
                    v-for="topik in daftarTopik"
                    :key="topik.id"
                    :value="String(topik.id)"
                >
                    {{ topik.judul }}
                </option>
            </select>
            <select
                v-model="urutan"
                aria-label="Urutan waktu"
                class="rounded-lg border bg-transparent px-3 py-2 text-sm"
                @change="muat"
            >
                <option value="terlama">Terlama dulu</option>
                <option value="terbaru">Terbaru dulu</option>
            </select>
            <button
                type="submit"
                class="rounded-lg bg-[#17564C] px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
            >
                Cari
            </button>
        </form>

        <p v-if="memuat" class="py-6 text-center text-sm text-neutral-500">
            Memuat riwayat diskusi...
        </p>
        <p v-else-if="galat" class="py-6 text-center text-sm text-red-600">
            {{ galat }}
        </p>
        <p
            v-else-if="riwayat.length === 0"
            class="rounded-lg border border-dashed p-5 text-center text-sm text-neutral-500"
        >
            Tidak ada riwayat diskusi yang ditemukan.
        </p>

        <ol
            v-else
            class="divide-y rounded-lg border"
            data-test="daftar-riwayat"
        >
            <li v-for="entri in riwayat" :key="entri.id" class="p-3">
                <p class="text-xs text-neutral-500">
                    <time :datetime="entri.waktu">
                        {{ formatWaktu(entri.waktu) }}
                    </time>
                    · {{ entri.judul_topik }}
                </p>
                <p class="text-sm font-semibold">
                    {{ entri.pelaku.name ?? 'Pengguna' }}
                    <span class="font-normal text-neutral-500">
                        ({{ entri.pelaku.role ?? '-' }})
                        {{
                            entri.jenis === 'topik_dibuat'
                                ? 'membuat topik'
                                : 'mengirim tanggapan'
                        }}
                    </span>
                </p>
                <p v-if="entri.isi" class="mt-1 text-sm whitespace-pre-line">
                    {{ entri.isi }}
                </p>
                <a
                    v-for="file in entri.lampiran"
                    :key="file.id"
                    :href="file.url"
                    class="mt-1 flex items-center gap-1 text-xs font-semibold text-[#17564C] hover:underline"
                >
                    <Paperclip class="size-3" />
                    {{ file.nama_file }}
                </a>
            </li>
        </ol>
    </DashCard>
</template>
