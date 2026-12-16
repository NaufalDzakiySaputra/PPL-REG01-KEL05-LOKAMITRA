<script setup lang="ts">
import { Download, FileText } from '@lucide/vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import type { ButirMateriPromosi } from '@/types/event';

defineProps<{
    dapatAkses: boolean;
    materiPromosi: ButirMateriPromosi[];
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
    <DashCard judul="Materi Promosi Event">
        <template v-if="dapatAkses">
            <p class="mb-4 text-sm text-neutral-600 dark:text-muted-foreground">
                Materi promosi yang dibagikan oleh EO untuk mendukung publikasi
                event ini.
            </p>

            <ul
                v-if="materiPromosi.length > 0"
                class="divide-y rounded-lg border"
                data-test="daftar-materi-promosi-media"
            >
                <li
                    v-for="dokumen in materiPromosi"
                    :key="dokumen.id"
                    class="flex flex-wrap items-center gap-3 p-3"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#17564C]/10 text-[#17564C]"
                    >
                        <FileText class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">
                            {{ dokumen.nama }}
                        </p>

                        <p class="text-xs text-neutral-500">
                            Diunggah {{ formatTanggal(dokumen.diunggah_pada) }}
                        </p>
                    </div>

                    <a
                        :href="dokumen.unduh_url"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-3 py-2 text-xs font-semibold text-white transition hover:opacity-90"
                        :data-test="`unduh-materi-promosi-${dokumen.id}`"
                    >
                        <Download class="size-4" />
                        Unduh
                    </a>
                </li>
            </ul>

            <p
                v-else
                class="rounded-lg border border-dashed p-5 text-center text-sm text-neutral-500"
                data-test="belum-ada-materi-promosi"
            >
                Belum ada materi promosi yang dibagikan oleh EO untuk event ini.
            </p>
        </template>

        <div
            v-else
            class="rounded-lg border border-dashed p-5 text-center"
            data-test="materi-promosi-terbatas"
        >
            <p class="text-sm font-semibold">Materi promosi terbatas.</p>

            <p class="mt-1 text-xs text-neutral-500">
                Materi promosi hanya tersedia bagi Media yang telah tergabung
                sebagai peserta event ini.
            </p>
        </div>
    </DashCard>
</template>
