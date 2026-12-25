<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DetailEvent from '@/components/event/DetailEvent.vue';
import type { DetailEventData } from '@/types/event';
import PemdaProsesSuratIzin from '@/components/event/PemdaProsesSuratIzin.vue';
import PemdaRiwayatAktivitas from '@/components/event/PemdaRiwayatAktivitas.vue';

defineProps<{
    event: DetailEventData & {
        surat_izin?: {
            id: number;
            nama: string;
            diunggah_pada: string | null;
        }[];
        dapat_melihat_riwayat?: boolean;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Informasi Event', href: '/pemda/events' },
        ],
    },
});
</script>

<template>
    <Head :title="event.nama" />

    <div class="space-y-4">
        <DetailEvent
            :event="event"
            tautan-kembali="/pemda/events"
            awalan="pemda"
        />

        <div class="space-y-5 px-4 pb-6 md:px-6">
            <PemdaProsesSuratIzin
                :event-id="event.id"
                :surat-izin-awal="event.surat_izin ?? []"
            />

            <PemdaRiwayatAktivitas
                v-if="event.dapat_melihat_riwayat"
                :event-id="event.id"
            />
        </div>
    </div>
</template>