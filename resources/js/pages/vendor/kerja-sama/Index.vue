<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DaftarAjakanVendor from '@/components/kerja-sama/DaftarAjakanVendor.vue';

// Halaman ajakan kerja sama untuk Vendor/UMKM (F-08 / PBI-051).
defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Kerja Sama', href: '/vendor/kerja-sama' }],
    },
});
</script>

<template>
    <Head title="Kerja Sama" />

    <DaftarAjakanVendor />
</template>
