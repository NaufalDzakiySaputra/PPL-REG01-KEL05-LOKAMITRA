<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DaftarRuangChat from '@/components/chat/DaftarRuangChat.vue';
import type { EventChat, RuangChatRingkas } from '@/types/chat';

// Halaman daftar ruang chat event/divisi (F-08 / PBI-049).
// Satu komponen dipakai oleh enam peran.
defineProps<{
    events: EventChat[];
    ruang: RuangChatRingkas[];
    awalan: string;
    bolehBuatRuang: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Group Chat' }],
    },
});
</script>

<template>
    <Head title="Group Chat" />

    <DaftarRuangChat
        :events="events"
        :ruang="ruang"
        :awalan="awalan"
        :boleh-buat-ruang="bolehBuatRuang"
    />
</template>
