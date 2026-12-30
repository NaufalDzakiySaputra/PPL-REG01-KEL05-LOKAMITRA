<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, reactive, ref } from 'vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import { api } from '@/lib/api';

type Log = {
    id: number;
    jenis: string;
    deskripsi: string;
    pelaku: string | null;
    peran: string | null;
    event: string | null;
    waktu: string | null;
};

defineProps<{
    daftarJenis: string[];
    daftarEvent: { event_id: number; nama_event: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Riwayat Aktivitas', href: '/admin/riwayat' }],
    },
});

const filter = reactive({ jenis: '', event_id: '', q: '' });
const logs = ref<Log[]>([]);
const halaman = ref(1);
const halamanAkhir = ref(1);
const memuat = ref(false);
const galat = ref('');

async function muat(page = 1): Promise<void> {
    memuat.value = true;
    galat.value = '';

    const params = new URLSearchParams({ page: String(page) });
    Object.entries(filter).forEach(([kunci, nilai]) => {
        if (nilai) params.set(kunci, String(nilai));
    });

    try {
        const res = await api.get<{
            data: Log[];
            current_page: number;
            last_page: number;
        }>(`/api/v1/admin/log-aktivitas?${params}`);
        logs.value = res.data;
        halaman.value = res.current_page;
        halamanAkhir.value = res.last_page;
    } catch {
        galat.value = 'Gagal memuat log aktivitas.';
    } finally {
        memuat.value = false;
    }
}

const label = (jenis: string) => jenis.replaceAll('_', ' ');
const waktu = (iso: string | null) =>
    iso ? new Date(iso).toLocaleString('id-ID') : '-';

onMounted(() => muat());
</script>

<template>
    <Head title="Riwayat Aktivitas" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <h1 class="text-2xl font-extrabold">Riwayat Aktivitas</h1>

        <form class="flex flex-wrap gap-2" @submit.prevent="muat()">
            <select
                v-model="filter.jenis"
                class="rounded-lg border bg-background px-3 py-2 text-sm"
            >
                <option value="">Semua jenis</option>
                <option v-for="j in daftarJenis" :key="j" :value="j">
                    {{ label(j) }}
                </option>
            </select>
            <select
                v-model="filter.event_id"
                class="rounded-lg border bg-background px-3 py-2 text-sm"
            >
                <option value="">Semua event</option>
                <option
                    v-for="e in daftarEvent"
                    :key="e.event_id"
                    :value="e.event_id"
                >
                    {{ e.nama_event }}
                </option>
            </select>
            <input
                v-model="filter.q"
                placeholder="Cari..."
                class="rounded-lg border bg-background px-3 py-2 text-sm"
            />
            <button
                class="rounded-lg bg-[#17564C] px-4 py-2 text-sm font-semibold text-white"
            >
                Terapkan
            </button>
        </form>

        <DashCard>
            <p v-if="memuat" class="py-6 text-center text-sm">Memuat...</p>
            <p v-else-if="galat" class="py-6 text-center text-sm text-red-600">
                {{ galat }}
            </p>
            <p v-else-if="!logs.length" class="py-6 text-center text-sm">
                Belum ada aktivitas.
            </p>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b">
                            <th class="p-2">Waktu</th>
                            <th class="p-2">Jenis</th>
                            <th class="p-2">Pelaku</th>
                            <th class="p-2">Event</th>
                            <th class="p-2">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="l in logs" :key="l.id" class="border-b">
                            <td class="p-2 whitespace-nowrap">
                                {{ waktu(l.waktu) }}
                            </td>
                            <td class="p-2 capitalize">{{ label(l.jenis) }}</td>
                            <td class="p-2">
                                {{ l.pelaku ?? '-' }}
                                <span v-if="l.peran">({{ l.peran }})</span>
                            </td>
                            <td class="p-2">{{ l.event ?? '-' }}</td>
                            <td class="p-2">{{ l.deskripsi }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-3 flex items-center justify-end gap-2 text-sm">
                <button
                    :disabled="memuat || halaman <= 1"
                    class="rounded border px-3 py-1 disabled:opacity-40"
                    @click="muat(halaman - 1)"
                >
                    Sebelumnya
                </button>
                <span>{{ halaman }} / {{ halamanAkhir }}</span>
                <button
                    :disabled="memuat || halaman >= halamanAkhir"
                    class="rounded border px-3 py-1 disabled:opacity-40"
                    @click="muat(halaman + 1)"
                >
                    Berikutnya
                </button>
            </div>
        </DashCard>
    </div>
</template>
