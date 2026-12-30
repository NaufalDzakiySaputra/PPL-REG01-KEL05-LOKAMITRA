<script setup lang="ts">
import { Download, FileCheck } from '@lucide/vue';
import DashCard from '@/components/dashboard/DashCard.vue';

type ButirSuratIzin = {
    id: number;
    nama: string;
    diunggah_pada: string | null;
    unduh_url: string;
};

defineProps<{
    suratIzin: ButirSuratIzin[];
}>();

function formatTanggal(iso: string | null): string {
    if (!iso) {
        return '-';
    }

    return new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}
</script>

<template>
    <DashCard judul="Surat Izin dari Pemerintah Daerah">
        <p class="mb-4 text-sm text-neutral-600 dark:text-muted-foreground">
            Surat izin berikut merupakan hasil pemrosesan Pemerintah Daerah
            untuk event ini.
        </p>

        <ul
            v-if="suratIzin.length > 0"
            class="divide-y rounded-lg border"
            data-test="daftar-surat-izin-eo"
        >
            <li
                v-for="dokumen in suratIzin"
                :key="dokumen.id"
                class="flex flex-wrap items-center gap-3 p-3"
            >
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"
                >
                    <FileCheck class="size-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">
                        {{ dokumen.nama }}
                    </p>

                    <p class="text-xs text-neutral-500">
                        Diterbitkan/diunggah
                        {{ formatTanggal(dokumen.diunggah_pada) }}
                    </p>
                </div>

                <a
                    :href="dokumen.unduh_url"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-3 py-2 text-xs font-semibold text-white transition hover:opacity-90"
                    :data-test="`unduh-surat-izin-${dokumen.id}`"
                >
                    <Download class="size-4" />
                    Unduh
                </a>
            </li>
        </ul>

        <p
            v-else
            class="rounded-lg border border-dashed p-5 text-center text-sm text-neutral-500"
            data-test="belum-ada-surat-izin-eo"
        >
            Belum ada surat izin dari Pemerintah Daerah untuk event ini.
        </p>
    </DashCard>
</template>
