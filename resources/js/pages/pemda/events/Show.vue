<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DetailEvent from '@/components/event/DetailEvent.vue';
import type { DetailEventData } from '@/types/event';
import PemdaProsesSuratIzin from '@/components/event/PemdaProsesSuratIzin.vue';

// Detail event dan regulasi Pemerintah Daerah
// beserta surat izin hasil pemrosesan PBI-057.
defineProps<{
    event: DetailEventData & {
        surat_izin?: {
            id: number;
            nama: string;
            diunggah_pada: string | null;
        }[];
    };
}>();
</script>

<template>
    <Head :title="event.nama" />

    <div class="space-y-4">
        <DetailEvent
            :event="event"
            tautan-kembali="/pemda/events"
            awalan="pemda"
        />

        <div class="px-4 pb-6 md:px-6">
            <PemdaProsesSuratIzin
                :event-id="event.id"
                :surat-izin-awal="event.surat_izin ?? []"
            />
        </div>
    </div>
</template>
