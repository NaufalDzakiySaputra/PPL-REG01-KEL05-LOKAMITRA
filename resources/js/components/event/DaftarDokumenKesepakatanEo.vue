<script setup lang="ts">
import { Download, FileText } from '@lucide/vue';
import DashCard from '@/components/dashboard/DashCard.vue';

type ButirDokumenKesepakatan = {
    id: number;
    nama: string;
    vendor: string;
    diunggah_pada: string | null;
    unduh_url: string;
};

defineProps<{
    dokumen: ButirDokumenKesepakatan[];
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
    <DashCard judul="Dokumen Kesepakatan Vendor">
        <p class="mb-4 text-sm text-neutral-600 dark:text-muted-foreground">
            Dokumen kesepakatan yang diunggah oleh Vendor/UMKM dengan kerja sama
            yang telah diterima pada event ini.
        </p>

        <ul
            v-if="dokumen.length > 0"
            class="divide-y rounded-lg border"
            data-test="daftar-dokumen-kesepakatan-eo"
        >
            <li
                v-for="item in dokumen"
                :key="item.id"
                class="flex flex-wrap items-center gap-3 p-3"
            >
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#17564C]/10 text-[#17564C]"
                >
                    <FileText class="size-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">
                        {{ item.nama }}
                    </p>

                    <p class="text-xs text-neutral-500">
                        Pengunggah: {{ item.vendor }}
                    </p>

                    <p class="text-xs text-neutral-500">
                        Diunggah {{ formatTanggal(item.diunggah_pada) }}
                    </p>
                </div>

                <a
                    :href="item.unduh_url"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-3 py-2 text-xs font-semibold text-white transition hover:opacity-90"
                    :data-test="`unduh-kesepakatan-${item.id}`"
                >
                    <Download class="size-4" />
                    Unduh
                </a>
            </li>
        </ul>

        <p
            v-else
            class="rounded-lg border border-dashed p-5 text-center text-sm text-neutral-500"
            data-test="belum-ada-kesepakatan-eo"
        >
            Belum ada dokumen kesepakatan yang diunggah oleh Vendor.
        </p>
    </DashCard>
</template>
