<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DaftarMateriPromosiMedia from '@/components/event/DaftarMateriPromosiMedia.vue';
import DetailEvent from '@/components/event/DetailEvent.vue';
import type { DetailEventData } from '@/types/event';

// Detail event, rundown, dan kontak penyelenggara untuk Media (F-06 / PBI-042).
defineProps<{ event: DetailEventData }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Informasi Event', href: '/media/events' },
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
            tautan-kembali="/media/events"
            awalan="media"
            judul-kontak="Kontak penyelenggara"
        />

        <div class="px-4 pb-6 md:px-6">
            <DaftarMateriPromosiMedia
                :dapat-akses="event.dapat_akses_materi_promosi ?? false"
                :materi-promosi="event.materi_promosi ?? []"
            />
        </div>
    </div>
</template>
