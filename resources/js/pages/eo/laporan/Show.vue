<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle2, FileText, Info } from '@lucide/vue';
import DashCard from '@/components/dashboard/DashCard.vue';

// Halaman tampilan laporan evaluasi satu event untuk EO (F-13 / PBI-079).
type EventInfo = {
    id: number;
    nama: string;
    kategori: string | null;
    lokasi: string | null;
    periode: string;
    status: string;
    tanggal_ditutup: string | null;
};

type EoInfo = {
    id: number | null;
    nama_organisasi: string | null;
    nama_akun: string | null;
};

type LaporanEvaluasi = {
    id: number;
    event_id: number;
    eo_id: number;
    ringkasan: string;
    evaluasi: string;
    kendala: string | null;
    rekomendasi: string | null;
    tanggal_disimpan: string | null;
    tanggal_disimpan_format: string | null;
};

const props = defineProps<{
    event: EventInfo;
    eo: EoInfo;
    laporan: LaporanEvaluasi | null;
}>();

const labelStatus: Record<string, string> = {
    draft: 'Draft',
    menunggu_verifikasi: 'Menunggu verifikasi Admin',
    dipublikasikan: 'Terverifikasi Admin',
    ditutup: 'Ditutup',
    diarsipkan: 'Diarsipkan',
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Laporan', href: '/eo/laporan' }],
    },
});
</script>

<template>
    <Head :title="`Laporan Evaluasi - ${props.event.nama}`" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <Link
                    href="/eo/laporan"
                    class="mb-2 inline-flex items-center gap-1 text-xs font-semibold text-[#17564C] hover:underline"
                    data-test="kembali-daflar-laporan"
                >
                    <ArrowLeft class="size-3.5" />
                    Daftar laporan
                </Link>
                <h1
                    class="text-2xl font-extrabold"
                    data-test="laporan-nama-event"
                >
                    Laporan Evaluasi Event
                </h1>
                <p
                    class="mt-1 text-sm text-neutral-600 dark:text-muted-foreground"
                >
                    {{ props.event.nama }}
                </p>
            </div>

            <Link
                :href="`/eo/events/${props.event.id}`"
                class="inline-flex rounded-lg border border-neutral-200 px-4 py-2.5 text-sm font-semibold hover:bg-neutral-50 dark:border-border dark:hover:bg-white/5"
                data-test="ke-detail-event"
            >
                Buka detail event
            </Link>
        </header>

        <DashCard judul="Informasi Event">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-neutral-500">Nama event</dt>
                    <dd class="text-sm font-medium">
                        {{ props.event.nama }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Status event</dt>
                    <dd
                        class="text-sm font-medium"
                        data-test="laporan-status-event"
                    >
                        {{
                            labelStatus[props.event.status] ??
                            props.event.status
                        }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Periode</dt>
                    <dd class="text-sm font-medium">
                        {{ props.event.periode }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Lokasi</dt>
                    <dd class="text-sm font-medium">
                        {{ props.event.lokasi ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Kategori</dt>
                    <dd class="text-sm font-medium">
                        {{ props.event.kategori ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Tanggal ditutup</dt>
                    <dd class="text-sm font-medium">
                        {{ props.event.tanggal_ditutup ?? '-' }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-neutral-500">EO penyusun</dt>
                    <dd class="text-sm font-medium" data-test="laporan-eo">
                        {{ props.eo.nama_organisasi ?? '-' }}
                        <span
                            v-if="props.eo.nama_akun"
                            class="font-normal text-neutral-500"
                        >
                            ({{ props.eo.nama_akun }})
                        </span>
                    </dd>
                </div>
            </dl>
        </DashCard>

        <DashCard
            v-if="!props.laporan"
            judul="Laporan Evaluasi"
            data-test="laporan-belum-tersedia"
        >
            <div
                class="flex items-start gap-3 rounded-lg border border-dashed border-amber-300 bg-amber-50 p-4 text-sm text-amber-900"
                role="status"
                data-test="laporan-kosong-pesan"
            >
                <Info class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-semibold">
                        Laporan evaluasi belum tersedia untuk event ini.
                    </p>
                    <p class="mt-1 text-xs">
                        Laporan evaluasi dapat disusun pada halaman detail event
                        setelah event berstatus ditutup.
                    </p>
                </div>
            </div>

            <div class="mt-4">
                <Link
                    :href="`/eo/events/${props.event.id}`"
                    class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90"
                    data-test="susun-laporan"
                >
                    <FileText class="size-4" />
                    Buka halaman detail event
                </Link>
            </div>
        </DashCard>

        <DashCard v-else judul="Laporan Evaluasi">
            <div
                class="mb-4 flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"
                role="status"
                data-test="laporan-tersimpan-info"
            >
                <CheckCircle2 class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-semibold">Laporan evaluasi tersimpan.</p>
                    <p class="mt-1 text-xs" data-test="laporan-tanggal">
                        Disimpan pada
                        {{
                            props.laporan.tanggal_disimpan_format ??
                            props.laporan.tanggal_disimpan ??
                            '-'
                        }}
                    </p>
                </div>
            </div>

            <dl class="flex flex-col gap-4">
                <div data-test="laporan-ringkasan">
                    <dt class="text-xs text-neutral-500">Ringkasan laporan</dt>
                    <dd class="mt-1 text-sm font-semibold">
                        {{ props.laporan.ringkasan }}
                    </dd>
                </div>

                <div data-test="laporan-evaluasi">
                    <dt class="text-xs text-neutral-500">
                        Evaluasi pelaksanaan
                    </dt>
                    <dd class="mt-1 text-sm whitespace-pre-line">
                        {{ props.laporan.evaluasi }}
                    </dd>
                </div>

                <div data-test="laporan-kendala">
                    <dt class="text-xs text-neutral-500">Kendala</dt>
                    <dd class="mt-1 text-sm whitespace-pre-line">
                        {{ props.laporan.kendala || '-' }}
                    </dd>
                </div>

                <div data-test="laporan-rekomendasi">
                    <dt class="text-xs text-neutral-500">Rekomendasi</dt>
                    <dd class="mt-1 text-sm whitespace-pre-line">
                        {{ props.laporan.rekomendasi || '-' }}
                    </dd>
                </div>
            </dl>

            <div class="mt-5 border-t pt-4">
                <Link
                    :href="`/eo/events/${props.event.id}`"
                    class="text-sm font-semibold text-[#17564C] hover:underline"
                    data-test="ubah-laporan"
                >
                    Perbarui laporan di halaman detail event
                </Link>
            </div>
        </DashCard>
    </div>
</template>
