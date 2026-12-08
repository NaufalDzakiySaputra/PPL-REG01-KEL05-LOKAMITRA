<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import RuangChat from '@/components/chat/RuangChat.vue';
import type { PesanChat, RuangChatDetail } from '@/types/chat';

// Halaman detail ruang chat (F-08 / PBI-049). Dipakai bersama enam peran.
defineProps<{
    ruang: RuangChatDetail;
    pesan: PesanChat[];
    awalan: string;
    bolehKirim: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Group Chat' }, { title: 'Ruang Chat' }],
    },
});
</script>

<template>
    <Head :title="`Group Chat - ${ruang.nama}`" />

    <RuangChat
        :ruang="ruang"
        :pesan="pesan"
        :awalan="awalan"
        :boleh-kirim="bolehKirim"
    />
</template>
