<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import BerandaEvent from '@/components/publik/BerandaEvent.vue';
import AppPublikLayout from '@/layouts/app/AppPublikLayout.vue';

// Beranda Pengunjung: tampilan dan isi sama dengan homepage publik, tetapi
// pengunjung tetap mendarat di route /pengunjung/dashboard setelah login.
type KartuEvent = {
    id: number;
    nama: string;
    kategori: string | null;
    lokasi: string | null;
    stakeholder: number;
    warna: number;
    tanggal: { hari: string; bulan: string };
    href: string | null;
};

defineProps<{
    events: {
        data: KartuEvent[];
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        current_page: number;
        last_page: number;
    };
    filter: { q: string; kategori: string; kota: string; urut: string };
    pilihan: { kategori: string[]; kota: string[] };
}>();
</script>

<template>
    <Head title="Beranda Pengunjung" />

    <AppPublikLayout>
        <BerandaEvent
            :events="events"
            :filter="filter"
            :pilihan="pilihan"
            tujuan="/pengunjung/dashboard"
            id-judul="pengunjung-title"
        />
    </AppPublikLayout>
</template>
