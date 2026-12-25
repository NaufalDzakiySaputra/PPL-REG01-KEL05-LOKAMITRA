<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DetailEvent from '@/components/event/DetailEvent.vue';
import FormDokumenKesepakatanVendor from '@/components/event/FormDokumenKesepakatanVendor.vue';
import type { DetailEventData } from '@/types/event';

type ButirDokumenKesepakatan = {
    id: number;
    nama: string;
    diunggah_pada: string | null;
    unduh_url: string;
};

const props = defineProps<{
    event: DetailEventData & {
        dapat_unggah_kesepakatan: boolean;
        dokumen_kesepakatan: ButirDokumenKesepakatan[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Informasi Event', href: '/vendor/events' },
            { title: 'Detail Event', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="event.nama" />

    <div class="flex flex-col gap-4">
        <DetailEvent
            :event="event"
            tautan-kembali="/vendor/events"
            awalan="vendor"
        />

        <div class="px-4 pb-6 md:px-6">
            <FormDokumenKesepakatanVendor
                :event-id="event.id"
                :dapat-unggah="event.dapat_unggah_kesepakatan"
                :dokumen-kesepakatan="event.dokumen_kesepakatan"
            />
        </div>
    </div>
</template>
