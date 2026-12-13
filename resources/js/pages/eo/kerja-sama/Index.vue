<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DaftarAjakanEo from '@/components/kerja-sama/DaftarAjakanEo.vue';

// Halaman keputusan kerja sama untuk EO (F-08 / PBI-051).
defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Kerja Sama', href: '/eo/kerja-sama' }],
    },
});
</script>

<template>
    <Head title="Kerja Sama" />

    <DaftarAjakanEo />
</template>
