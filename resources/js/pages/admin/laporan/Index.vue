<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { onMounted, reactive, ref } from 'vue';
import { RefreshCw, ShieldAlert } from '@lucide/vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import StatCard from '@/components/dashboard/StatCard.vue';
import { api, ApiError } from '@/lib/api';

// Halaman tinjauan laporan aktivitas keseluruhan untuk Pengelola Platform
// (Admin) pada F-13 / PBI-080.
type Filter = {
    dari: string;
    sampai: string;
    jenis: string;
    event_id: string;
    status_event: string;
    urutan: string;
    arah: string;
};

type Ringkasan = {
    total_event: number;
    total_laporan_evaluasi: number;
    event_dengan_laporan: number;
    event_tanpa_laporan: number;
    persentase_laporan: number;
    total_aktivitas: number;
    total_akun: number;
    total_eo: number;
    aktivitas_terakhir: string | null;
};

type PerStatusEvent = {
    status: string;
    label: string;
    jumlah: number;
};

type PerJenisAktivitas = {
    jenis: string;
    label: string;
    jumlah: number;
};

type LaporanItem = {
    id: number;
    event_id: number;
    event: string | null;
    status_event: string | null;
    eo: string | null;
    ringkasan: string;
    tanggal_disimpan: string | null;
};

type AktivitasItem = {
    id: number;
    jenis: string;
    deskripsi: string;
    pelaku: string | null;
    peran: string | null;
    event_id: number | null;
    event: string | null;
    status_event: string | null;
    waktu: string | null;
};

type Paginasi<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
};

type Respons = {
    filter: {
        dari: string | null;
        sampai: string | null;
        jenis: string | null;
        event_id: number | null;
        status_event: string | null;
        urutan: string;
        arah: string;
    };
    ringkasan: Ringkasan;
    per_status_event: PerStatusEvent[];
    per_jenis_aktivitas: PerJenisAktivitas[];
    laporan_evaluasi: Paginasi<LaporanItem>;
    aktivitas: Paginasi<AktivitasItem>;
};

defineProps<{
    daftarJenis: string[];
    daftarEvent: {
        event_id: number;
        nama_event: string;
        status_event: string;
    }[];
    daftarStatusEvent: string[];
    urutanAwal: string[];
    totalAktivitasTercatat: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Laporan Aktivitas', href: '/admin/laporan' }],
    },
});

const labelStatus: Record<string, string> = {
    draft: 'Draft',
    menunggu_verifikasi: 'Menunggu verifikasi Admin',
    dipublikasikan: 'Terverifikasi Admin',
    ditutup: 'Ditutup',
    diarsipkan: 'Diarsipkan',
};

const labelUrutan: Record<string, string> = {
    waktu: 'Waktu aktivitas',
    event: 'Nama event',
    jenis: 'Jenis aktivitas',
    pelaku: 'Pelaku',
};

const form = reactive<Filter>({
    dari: '',
    sampai: '',
    jenis: '',
    event_id: '',
    status_event: '',
    urutan: 'waktu',
    arah: 'desc',
});

const filterTerapan = reactive<Filter>({ ...form });

const ringkasan = ref<Ringkasan | null>(null);
const perStatus = ref<PerStatusEvent[]>([]);
const perJenis = ref<PerJenisAktivitas[]>([]);
const laporan = ref<Paginasi<LaporanItem>>({
    data: [],
    current_page: 1,
    last_page: 1,
    total: 0,
});
const aktivitas = ref<Paginasi<AktivitasItem>>({
    data: [],
    current_page: 1,
    last_page: 1,
    total: 0,
});

const memuat = ref(true);
const galat = ref('');
const galatKolom = ref<Record<string, string>>({});
const ditolak = ref(false);

function buatQuery(
    filter: Filter,
    halamanAktivitas = 1,
    halamanLaporan = 1,
): string {
    const params = new URLSearchParams();

    if (filter.dari) params.set('dari', filter.dari);
    if (filter.sampai) params.set('sampai', filter.sampai);
    if (filter.jenis) params.set('jenis', filter.jenis);
    if (filter.event_id) params.set('event_id', filter.event_id);
    if (filter.status_event) params.set('status_event', filter.status_event);
    if (filter.urutan) params.set('urutan', filter.urutan);
    if (filter.arah) params.set('arah', filter.arah);
    params.set('page', String(halamanAktivitas));
    params.set('laporan_page', String(halamanLaporan));

    return params.toString();
}

async function muat(halamanAktivitas = 1, halamanLaporan = 1): Promise<void> {
    memuat.value = true;
    galat.value = '';
    galatKolom.value = {};
    ditolak.value = false;

    try {
        const hasil = await api.get<Respons>(
            `/api/v1/admin/laporan-aktivitas?${buatQuery(filterTerapan, halamanAktivitas, halamanLaporan)}`,
        );

        ringkasan.value = hasil.ringkasan;
        perStatus.value = hasil.per_status_event;
        perJenis.value = hasil.per_jenis_aktivitas;
        laporan.value = hasil.laporan_evaluasi;
        aktivitas.value = hasil.aktivitas;
    } catch (error) {
        if (error instanceof ApiError) {
            if (error.status === 403) {
                ditolak.value = true;
            } else if (error.status === 422) {
                galatKolom.value = error.fieldErrors;
                galat.value = error.message || 'Data filter tidak valid.';
            } else {
                galat.value =
                    error.message ||
                    'Gagal memuat laporan aktivitas keseluruhan.';
            }
        } else {
            galat.value = 'Gagal memuat laporan aktivitas keseluruhan.';
        }
    } finally {
        memuat.value = false;
    }
}

function terapkanFilter(): void {
    Object.assign(filterTerapan, form);
    void muat(1, 1);
}

function resetFilter(): void {
    form.dari = '';
    form.sampai = '';
    form.jenis = '';
    form.event_id = '';
    form.status_event = '';
    form.urutan = 'waktu';
    form.arah = 'desc';
    terapkanFilter();
}

function muatHalamanAktivitas(halaman: number): void {
    if (halaman < 1 || halaman > aktivitas.value.last_page) return;
    void muat(halaman, laporan.value.current_page);
}

function muatHalamanLaporan(halaman: number): void {
    if (halaman < 1 || halaman > laporan.value.last_page) return;
    void muat(aktivitas.value.current_page, halaman);
}

function formatWaktu(iso: string | null): string {
    if (!iso) return '-';

    return new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function labelJenis(jenis: string): string {
    return jenis.replaceAll('_', ' ');
}

function labelPeran(peran: string | null): string {
    if (!peran) return '-';

    return peran.charAt(0).toUpperCase() + peran.slice(1);
}

const kelasInput =
    'rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none transition focus-visible:ring-2 focus-visible:ring-ring';

onMounted(() => muat());
</script>

<template>
    <Head title="Laporan Aktivitas Keseluruhan" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1
                    class="text-2xl font-extrabold"
                    data-test="laporan-aktivitas-judul"
                >
                    Laporan Aktivitas Keseluruhan
                </h1>
                <p
                    class="mt-1 text-sm text-neutral-600 dark:text-muted-foreground"
                >
                    Tinjau aktivitas dan hasil pengelolaan seluruh event di
                    platform Lokamitra, termasuk laporan evaluasi event yang
                    sudah tersimpan.
                </p>
            </div>

            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg border border-neutral-200 px-4 py-2.5 text-sm font-semibold hover:bg-neutral-50 disabled:opacity-50 dark:border-border dark:hover:bg-white/5"
                :disabled="memuat"
                data-test="muat-ulang-laporan"
                @click="muat(aktivitas.current_page, laporan.current_page)"
            >
                <RefreshCw class="size-4" :class="{ 'animate-spin': memuat }" />
                Muat ulang
            </button>
        </header>

        <!-- Panel penolakan akses untuk pengguna yang tidak berhak -->
        <DashCard v-if="ditolak" data-test="laporan-aktivitas-ditolak">
            <div
                class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
                role="alert"
            >
                <ShieldAlert class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-semibold">Akses ditolak.</p>
                    <p class="mt-1">
                        Anda tidak memiliki akses ke laporan aktivitas
                        keseluruhan. Halaman ini khusus untuk Pengelola Platform
                        (Admin).
                    </p>
                    <Link
                        href="/dashboard"
                        class="mt-2 inline-block font-semibold underline"
                        data-test="kembali-dashboard"
                    >
                        Kembali ke dashboard
                    </Link>
                </div>
            </div>
        </DashCard>

        <template v-else>
            <!-- Panel filter dan pengurutan -->
            <DashCard judul="Filter dan Pengurutan Laporan">
                <form
                    class="grid gap-3 md:grid-cols-2 xl:grid-cols-4"
                    novalidate
                    data-test="form-filter-laporan"
                    @submit.prevent="terapkanFilter"
                >
                    <div class="space-y-1">
                        <label
                            for="filter_dari"
                            class="text-xs font-medium text-neutral-600 dark:text-muted-foreground"
                        >
                            Dari tanggal
                        </label>
                        <input
                            id="filter_dari"
                            v-model="form.dari"
                            type="date"
                            :class="[kelasInput, 'w-full']"
                            :aria-invalid="Boolean(galatKolom.dari)"
                            data-test="filter-dari"
                        />
                        <p v-if="galatKolom.dari" class="text-xs text-red-600">
                            {{ galatKolom.dari }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="filter_sampai"
                            class="text-xs font-medium text-neutral-600 dark:text-muted-foreground"
                        >
                            Sampai tanggal
                        </label>
                        <input
                            id="filter_sampai"
                            v-model="form.sampai"
                            type="date"
                            :class="[kelasInput, 'w-full']"
                            :aria-invalid="Boolean(galatKolom.sampai)"
                            data-test="filter-sampai"
                        />
                        <p
                            v-if="galatKolom.sampai"
                            class="text-xs text-red-600"
                        >
                            {{ galatKolom.sampai }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="filter_jenis"
                            class="text-xs font-medium text-neutral-600 dark:text-muted-foreground"
                        >
                            Jenis aktivitas
                        </label>
                        <select
                            id="filter_jenis"
                            v-model="form.jenis"
                            :class="[kelasInput, 'w-full']"
                            data-test="filter-jenis"
                        >
                            <option value="">Semua jenis aktivitas</option>
                            <option
                                v-for="jenis in daftarJenis"
                                :key="jenis"
                                :value="jenis"
                            >
                                {{ labelJenis(jenis) }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="filter_event"
                            class="text-xs font-medium text-neutral-600 dark:text-muted-foreground"
                        >
                            Event
                        </label>
                        <select
                            id="filter_event"
                            v-model="form.event_id"
                            :class="[kelasInput, 'w-full']"
                            data-test="filter-event"
                        >
                            <option value="">Semua event</option>
                            <option
                                v-for="event in daftarEvent"
                                :key="event.event_id"
                                :value="String(event.event_id)"
                            >
                                {{ event.nama_event }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="filter_status"
                            class="text-xs font-medium text-neutral-600 dark:text-muted-foreground"
                        >
                            Status event
                        </label>
                        <select
                            id="filter_status"
                            v-model="form.status_event"
                            :class="[kelasInput, 'w-full']"
                            data-test="filter-status-event"
                        >
                            <option value="">Semua status event</option>
                            <option
                                v-for="status in daftarStatusEvent"
                                :key="status"
                                :value="status"
                            >
                                {{ labelStatus[status] ?? status }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="filter_urutan"
                            class="text-xs font-medium text-neutral-600 dark:text-muted-foreground"
                        >
                            Urutkan berdasarkan
                        </label>
                        <select
                            id="filter_urutan"
                            v-model="form.urutan"
                            :class="[kelasInput, 'w-full']"
                            data-test="filter-urutan"
                        >
                            <option
                                v-for="kolom in urutanAwal"
                                :key="kolom"
                                :value="kolom"
                            >
                                {{ labelUrutan[kolom] ?? kolom }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label
                            for="filter_arah"
                            class="text-xs font-medium text-neutral-600 dark:text-muted-foreground"
                        >
                            Arah urutan
                        </label>
                        <select
                            id="filter_arah"
                            v-model="form.arah"
                            :class="[kelasInput, 'w-full']"
                            data-test="filter-arah"
                        >
                            <option value="desc">Terbaru / menurun</option>
                            <option value="asc">Terlama / menaik</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <button
                            type="submit"
                            :disabled="memuat"
                            class="rounded-lg bg-[#17564C] px-4 py-2.5 text-sm font-semibold text-white transition hover:opacity-90 disabled:opacity-50"
                            data-test="terapkan-filter"
                        >
                            Terapkan filter
                        </button>
                        <button
                            type="button"
                            :disabled="memuat"
                            class="rounded-lg border border-neutral-200 px-4 py-2.5 text-sm font-semibold hover:bg-neutral-50 disabled:opacity-50 dark:border-border dark:hover:bg-white/5"
                            data-test="reset-filter"
                            @click="resetFilter"
                        >
                            Reset
                        </button>
                    </div>
                </form>

                <p
                    v-if="galat"
                    class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                    role="alert"
                    data-test="galat-laporan"
                >
                    {{ galat }}
                </p>
            </DashCard>

            <p
                v-if="memuat && !ringkasan"
                class="py-8 text-center text-sm text-neutral-500"
                data-test="laporan-memuat"
            >
                Memuat laporan aktivitas...
            </p>

            <template v-if="ringkasan">
                <!-- Kartu ringkasan agregat -->
                <section
                    class="grid gap-4 md:grid-cols-2 xl:grid-cols-4"
                    data-test="ringkasan-laporan"
                >
                    <StatCard
                        aksen="admin"
                        label="Total event"
                        :nilai="ringkasan.total_event"
                        :catatan="`${ringkasan.event_dengan_laporan} event sudah memiliki laporan evaluasi`"
                    />
                    <StatCard
                        aksen="admin"
                        label="Laporan evaluasi tersimpan"
                        :nilai="ringkasan.total_laporan_evaluasi"
                        :catatan="`Cakupan ${ringkasan.persentase_laporan}% dari event`"
                        nada-catatan="hijau"
                    />
                    <StatCard
                        aksen="admin"
                        label="Aktivitas tercatat"
                        :nilai="ringkasan.total_aktivitas"
                        :catatan="`Terakhir: ${formatWaktu(ringkasan.aktivitas_terakhir)}`"
                    />
                    <StatCard
                        aksen="admin"
                        label="Total akun"
                        :nilai="ringkasan.total_akun"
                        :catatan="`${ringkasan.total_eo} akun Event Organizer`"
                    />
                </section>

                <!-- Agregasi event per status dan aktivitas per jenis -->
                <section class="grid gap-4 lg:grid-cols-2">
                    <DashCard judul="Event per Status">
                        <ul class="space-y-2" data-test="per-status-event">
                            <li
                                v-for="item in perStatus"
                                :key="item.status"
                                class="flex items-center justify-between rounded-lg border border-neutral-200/80 px-3 py-2 text-sm dark:border-border"
                            >
                                <span class="font-medium">
                                    {{ item.label }}
                                </span>
                                <span class="font-bold text-[#17564C]">
                                    {{ item.jumlah }}
                                </span>
                            </li>
                        </ul>
                    </DashCard>

                    <DashCard judul="Aktivitas per Jenis">
                        <p
                            v-if="perJenis.length === 0"
                            class="py-6 text-center text-sm text-neutral-500"
                            data-test="per-jenis-kosong"
                        >
                            Belum ada aktivitas yang sesuai filter.
                        </p>
                        <ul
                            v-else
                            class="space-y-2"
                            data-test="per-jenis-aktivitas"
                        >
                            <li
                                v-for="item in perJenis"
                                :key="item.jenis"
                                class="flex items-center justify-between rounded-lg border border-neutral-200/80 px-3 py-2 text-sm dark:border-border"
                            >
                                <span class="font-medium capitalize">
                                    {{ item.label }}
                                </span>
                                <span class="font-bold text-[#17564C]">
                                    {{ item.jumlah }}
                                </span>
                            </li>
                        </ul>
                    </DashCard>
                </section>

                <!-- Laporan evaluasi event yang tersimpan -->
                <DashCard judul="Laporan Evaluasi Event Tersimpan">
                    <template #aksi>
                        <span class="text-xs text-neutral-500">
                            {{ laporan.total }} laporan
                        </span>
                    </template>

                    <p
                        v-if="laporan.data.length === 0"
                        class="py-6 text-center text-sm text-neutral-500"
                        data-test="laporan-evaluasi-kosong"
                    >
                        Belum ada laporan evaluasi event yang tersimpan untuk
                        filter ini.
                    </p>

                    <div v-else class="overflow-x-auto">
                        <table
                            class="w-full min-w-[760px] text-left text-sm"
                            data-test="daftar-laporan-evaluasi-admin"
                        >
                            <thead>
                                <tr class="border-b text-xs text-neutral-500">
                                    <th class="px-3 py-3 font-semibold">
                                        Event
                                    </th>
                                    <th class="px-3 py-3 font-semibold">EO</th>
                                    <th class="px-3 py-3 font-semibold">
                                        Ringkasan
                                    </th>
                                    <th class="px-3 py-3 font-semibold">
                                        Disimpan
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in laporan.data"
                                    :key="item.id"
                                    class="border-b last:border-0"
                                    :data-test="`baris-laporan-${item.id}`"
                                >
                                    <td class="px-3 py-3">
                                        <p class="font-semibold">
                                            {{ item.event ?? '-' }}
                                        </p>
                                        <p class="text-xs text-neutral-500">
                                            {{
                                                item.status_event
                                                    ? (labelStatus[
                                                          item.status_event
                                                      ] ?? item.status_event)
                                                    : '-'
                                            }}
                                        </p>
                                    </td>
                                    <td class="px-3 py-3">
                                        {{ item.eo ?? '-' }}
                                    </td>
                                    <td class="px-3 py-3">
                                        {{ item.ringkasan }}
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        {{ formatWaktu(item.tanggal_disimpan) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="laporan.last_page > 1"
                        class="mt-4 flex items-center justify-between border-t pt-3 text-xs text-neutral-500"
                    >
                        <span>
                            Halaman {{ laporan.current_page }} dari
                            {{ laporan.last_page }}
                        </span>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="rounded-md border px-3 py-1.5 disabled:opacity-40"
                                :disabled="memuat || laporan.current_page <= 1"
                                data-test="laporan-sebelumnya"
                                @click="
                                    muatHalamanLaporan(laporan.current_page - 1)
                                "
                            >
                                Sebelumnya
                            </button>
                            <button
                                type="button"
                                class="rounded-md border px-3 py-1.5 disabled:opacity-40"
                                :disabled="
                                    memuat ||
                                    laporan.current_page >= laporan.last_page
                                "
                                data-test="laporan-berikutnya"
                                @click="
                                    muatHalamanLaporan(laporan.current_page + 1)
                                "
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </DashCard>

                <!-- Riwayat aktivitas keseluruhan -->
                <DashCard judul="Riwayat Aktivitas Keseluruhan">
                    <template #aksi>
                        <span class="text-xs text-neutral-500">
                            {{ aktivitas.total }} aktivitas
                        </span>
                    </template>

                    <p
                        v-if="memuat"
                        class="py-6 text-center text-sm text-neutral-500"
                    >
                        Memuat aktivitas...
                    </p>

                    <p
                        v-else-if="aktivitas.data.length === 0"
                        class="py-6 text-center text-sm text-neutral-500"
                        data-test="aktivitas-kosong"
                    >
                        Belum ada aktivitas yang sesuai filter.
                    </p>

                    <div v-else class="overflow-x-auto">
                        <table
                            class="w-full min-w-[860px] text-left text-sm"
                            data-test="tabel-aktivitas-keseluruhan"
                        >
                            <thead>
                                <tr class="border-b text-xs text-neutral-500">
                                    <th class="px-3 py-3 font-semibold">
                                        Waktu
                                    </th>
                                    <th class="px-3 py-3 font-semibold">
                                        Jenis
                                    </th>
                                    <th class="px-3 py-3 font-semibold">
                                        Pelaku
                                    </th>
                                    <th class="px-3 py-3 font-semibold">
                                        Event
                                    </th>
                                    <th class="px-3 py-3 font-semibold">
                                        Deskripsi
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in aktivitas.data"
                                    :key="item.id"
                                    class="border-b last:border-0"
                                    :data-test="`baris-aktivitas-${item.id}`"
                                >
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        {{ formatWaktu(item.waktu) }}
                                    </td>
                                    <td class="px-3 py-3 capitalize">
                                        {{ labelJenis(item.jenis) }}
                                    </td>
                                    <td class="px-3 py-3">
                                        {{ item.pelaku ?? '-' }}
                                        <span
                                            v-if="item.peran"
                                            class="text-xs text-neutral-500"
                                        >
                                            ({{ labelPeran(item.peran) }})
                                        </span>
                                    </td>
                                    <td class="px-3 py-3">
                                        {{ item.event ?? '-' }}
                                    </td>
                                    <td class="px-3 py-3">
                                        {{ item.deskripsi }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="aktivitas.last_page > 1"
                        class="mt-4 flex items-center justify-between border-t pt-3 text-xs text-neutral-500"
                    >
                        <span>
                            Halaman {{ aktivitas.current_page }} dari
                            {{ aktivitas.last_page }}
                        </span>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="rounded-md border px-3 py-1.5 disabled:opacity-40"
                                :disabled="
                                    memuat || aktivitas.current_page <= 1
                                "
                                data-test="aktivitas-sebelumnya"
                                @click="
                                    muatHalamanAktivitas(
                                        aktivitas.current_page - 1,
                                    )
                                "
                            >
                                Sebelumnya
                            </button>
                            <button
                                type="button"
                                class="rounded-md border px-3 py-1.5 disabled:opacity-40"
                                :disabled="
                                    memuat ||
                                    aktivitas.current_page >=
                                        aktivitas.last_page
                                "
                                data-test="aktivitas-berikutnya"
                                @click="
                                    muatHalamanAktivitas(
                                        aktivitas.current_page + 1,
                                    )
                                "
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </DashCard>
            </template>
        </template>
    </div>
</template>
