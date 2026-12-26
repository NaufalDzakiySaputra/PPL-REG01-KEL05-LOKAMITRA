<script setup lang="ts">
import { ref } from 'vue';
import RiwayatKomunitas from '@/components/event/RiwayatKomunitas.vue';
import { Head } from '@inertiajs/vue3';
import DetailEvent from '@/components/event/DetailEvent.vue';
import type { DetailEventData } from '@/types/event';

// Detail event dan jadwal kegiatan untuk Komunitas Lokal (F-06 / PBI-040).
defineProps<{ event: DetailEventData & { punya_riwayat: boolean } }>();

const tab = ref<'detail' | 'riwayat'>('detail');

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Informasi Event', href: '/komunitas/events' },
            { title: 'Detail Event', href: '#' },
        ],
    },
});
</script>

<template>
    <Head :title="event.nama" />

    <div v-if="event.punya_riwayat" class="flex gap-4 px-4 pt-4 md:px-6">
        <button
            type="button"
            class="text-sm font-semibold"
            :class="tab === 'detail' ? 'text-[#17564C] underline' : ''"
            @click="tab = 'detail'"
        >
            Detail event
        </button>
        <button
            type="button"
            class="text-sm font-semibold"
            :class="tab === 'riwayat' ? 'text-[#17564C] underline' : ''"
            @click="tab = 'riwayat'"
        >
            Riwayat
        </button>
    </div>

    <div v-if="tab === 'riwayat'" class="p-4 md:px-6">
        <RiwayatKomunitas :event-id="event.id" />
    </div>

    <div v-show="tab === 'detail'">
        <DetailEvent
            :event="event"
            tautan-kembali="/komunitas/events"
            awalan="komunitas"
        />
    </div>
</template>