<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Search, History, Clock, FileText } from '@lucide/vue';
import { api } from '@/lib/api';

interface RiwayatAktivitas {
    id: string;
    event_id: number;
    event: string | null;
    jenis: string;
    deskripsi: string;
    waktu: string | null;
}

const props = defineProps<{
    eventId: number;
}>();

const riwayat = ref<RiwayatAktivitas[]>([]);
const pencarian = ref('');
const loading = ref(false);
const errorMessage = ref('');

async function muatRiwayat(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const params = new URLSearchParams({
            event_id: String(props.eventId),
        });

        if (pencarian.value.trim()) {
            params.set('q', pencarian.value.trim());
        }

        const response = await api.get<{ data: RiwayatAktivitas[] }>(
            `/api/v1/pemda/riwayat-aktivitas?${params.toString()}`,
        );

        riwayat.value = response.data;
    } catch {
        errorMessage.value = 'Riwayat aktivitas gagal dimuat.';
    } finally {
        loading.value = false;
    }
}

function formatJenis(jenis: string): string {
    const labels: Record<string, string> = {
        permohonan_izin_diunggah: 'Permohonan izin diunggah',
        surat_izin_diunggah: 'Surat izin diterbitkan',
        dokumen_diperbarui: 'Dokumen diperbarui',
    };

    return labels[jenis] ?? jenis.replaceAll('_', ' ');
}

function formatWaktu(waktu: string | null): string {
    if (!waktu) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
    }).format(new Date(waktu));
}

onMounted(() => {
    void muatRiwayat();
});
</script>

<template>
    <section class="rounded-xl border bg-card p-5 shadow-sm">
        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <History class="h-5 w-5 text-primary" />
                    <h2 class="text-lg font-semibold">
                        Riwayat Aktivitas Perizinan
                    </h2>
                </div>

                <p class="mt-1 text-sm text-muted-foreground">
                    Catatan aktivitas pengajuan dan pemrosesan izin event.
                </p>
            </div>

            <span class="text-sm text-muted-foreground">
                {{ riwayat.length }} aktivitas
            </span>
        </div>

        <form
            class="mb-5 flex flex-col gap-2 sm:flex-row"
            @submit.prevent="muatRiwayat"
        >
            <div class="relative flex-1">
                <Search
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                />

                <input
                    v-model="pencarian"
                    type="search"
                    placeholder="Cari jenis aktivitas..."
                    class="w-full rounded-lg border bg-background py-2 pr-3 pl-9 text-sm"
                />
            </div>

            <button
                type="submit"
                :disabled="loading"
                class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
            >
                Cari
            </button>
        </form>

        <div
            v-if="loading"
            class="py-8 text-center text-sm text-muted-foreground"
        >
            Memuat riwayat aktivitas...
        </div>

        <div
            v-else-if="errorMessage"
            class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
            {{ errorMessage }}
        </div>

        <div
            v-else-if="riwayat.length === 0"
            class="rounded-lg border border-dashed p-8 text-center"
        >
            <FileText class="mx-auto mb-3 h-8 w-8 text-muted-foreground" />

            <p class="font-medium">
                Belum ada riwayat aktivitas perizinan
            </p>

            <p class="mt-1 text-sm text-muted-foreground">
                Aktivitas pengajuan dan pemrosesan izin akan muncul di sini.
            </p>
        </div>

        <div v-else class="relative space-y-5">
            <div
                v-for="(item, index) in riwayat"
                :key="item.id"
                class="relative flex gap-4"
            >
                <div class="flex flex-col items-center">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"
                    >
                        <FileText class="h-4 w-4" />
                    </div>

                    <div
                        v-if="index !== riwayat.length - 1"
                        class="mt-2 min-h-8 w-px flex-1 bg-border"
                    />
                </div>

                <div class="min-w-0 flex-1 pb-3">
                    <p class="font-medium capitalize">
                        {{ formatJenis(item.jenis) }}
                    </p>

                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ item.deskripsi }}
                    </p>

                    <div
                        class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground"
                    >
                        <span class="inline-flex items-center gap-1">
                            <Clock class="h-3.5 w-3.5" />
                            {{ formatWaktu(item.waktu) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>