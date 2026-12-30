<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { onMounted, reactive, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import DashCard from '@/components/dashboard/DashCard.vue';
import InputError from '@/components/InputError.vue';
import { ApiError, api } from '@/lib/api';
import type { ApiResponse } from '@/types/api';

type EventItem = {
    id: number;
    nama_event: string;
    status: string;
};

type AnggotaItem = {
    id: number;
    nama: string;
    role: string;
};

const events = ref<EventItem[]>([]);
const anggota = ref<AnggotaItem[]>([]);

const loadingEvent = ref(true);
const loadingAnggota = ref(false);
const processing = ref(false);

const errors = ref<Record<string, string>>({});

const form = reactive({
    event_id: '',
    penerima_akun_id: '',
    judul: '',
    deskripsi: '',
    tanggal_deadline: '',
});

const hariIni = new Date(Date.now() - new Date().getTimezoneOffset() * 60000)
    .toISOString()
    .slice(0, 10);

const kelasInput =
    'w-full rounded-lg border border-input bg-background px-3 py-2 text-sm text-foreground outline-none transition focus-visible:ring-2 focus-visible:ring-ring aria-[invalid=true]:border-destructive';

async function ambilEvent(): Promise<void> {
    loadingEvent.value = true;

    try {
        const response = await api.get<{
            data: EventItem[];
        }>('/api/v1/eo/events');

        events.value = response.data;
    } catch {
        toast.error('Gagal mengambil daftar event.');
    } finally {
        loadingEvent.value = false;
    }
}

async function ambilAnggota(): Promise<void> {
    anggota.value = [];
    form.penerima_akun_id = '';

    if (!form.event_id) {
        return;
    }

    loadingAnggota.value = true;

    try {
        const response = await api.get<{
            data: AnggotaItem[];
        }>(`/api/v1/eo/events/${form.event_id}/anggota`);

        anggota.value = response.data;
    } catch {
        toast.error('Gagal mengambil daftar stakeholder event.');
    } finally {
        loadingAnggota.value = false;
    }
}

watch(() => form.event_id, ambilAnggota);

async function simpan(): Promise<void> {
    processing.value = true;
    errors.value = {};

    try {
        const response = await api.post<ApiResponse<unknown>>(
            '/api/v1/eo/tugas',
            {
                event_id: Number(form.event_id),
                penerima_akun_id: Number(form.penerima_akun_id),
                judul: form.judul,
                deskripsi: form.deskripsi || null,
                tanggal_deadline: form.tanggal_deadline,
            },
        );

        toast.success(response.message ?? 'Tugas berhasil dibuat.');
        router.visit('/eo/tugas');
    } catch (error) {
        if (error instanceof ApiError) {
            errors.value = error.fieldErrors;
            toast.error(error.message);
        } else {
            toast.error('Terjadi kesalahan saat menyimpan tugas.');
        }
    } finally {
        processing.value = false;
    }
}

function formatRole(role: string): string {
    return role.replaceAll('_', ' ');
}

onMounted(ambilEvent);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Tugas Operasional', href: '/eo/tugas' },
            { title: 'Berikan Tugas', href: '/eo/tugas/buat' },
        ],
    },
});
</script>

<template>
    <Head title="Berikan Tugas" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <header>
            <h1 class="text-2xl font-extrabold">Berikan Tugas</h1>
            <p class="text-sm text-neutral-600 dark:text-muted-foreground">
                Tetapkan tugas operasional kepada stakeholder yang sudah
                diterima dalam event Anda.
            </p>
        </header>

        <div class="grid items-start gap-4 lg:grid-cols-[3fr_2fr]">
            <DashCard judul="Informasi tugas">
                <form class="space-y-5" novalidate @submit.prevent="simpan">
                    <div class="space-y-2">
                        <label for="event_id" class="text-sm font-medium">
                            Pilih event
                            <span class="text-destructive">*</span>
                        </label>

                        <select
                            id="event_id"
                            v-model="form.event_id"
                            :class="kelasInput"
                            :disabled="loadingEvent"
                            :aria-invalid="Boolean(errors.event_id)"
                        >
                            <option value="" class="bg-white text-gray-900">
                                {{
                                    loadingEvent
                                        ? 'Memuat event...'
                                        : 'Pilih event'
                                }}
                            </option>

                            <option
                                v-for="event in events"
                                :key="event.id"
                                :value="String(event.id)"
                                class="bg-white text-gray-900"
                            >
                                {{ event.nama_event }}
                            </option>
                        </select>

                        <InputError :message="errors.event_id" />
                    </div>

                    <div class="space-y-2">
                        <label
                            for="penerima_akun_id"
                            class="text-sm font-medium"
                        >
                            Penerima tugas
                            <span class="text-destructive">*</span>
                        </label>

                        <select
                            id="penerima_akun_id"
                            v-model="form.penerima_akun_id"
                            :class="kelasInput"
                            :disabled="!form.event_id || loadingAnggota"
                            :aria-invalid="Boolean(errors.penerima_akun_id)"
                        >
                            <option value="">
                                {{
                                    loadingAnggota
                                        ? 'Memuat stakeholder...'
                                        : !form.event_id
                                          ? 'Pilih event terlebih dahulu'
                                          : 'Pilih penerima tugas'
                                }}
                            </option>

                            <option
                                v-for="item in anggota"
                                :key="item.id"
                                :value="String(item.id)"
                            >
                                {{ item.nama }} ({{ formatRole(item.role) }})
                            </option>
                        </select>

                        <InputError :message="errors.penerima_akun_id" />

                        <p
                            v-if="
                                form.event_id &&
                                !loadingAnggota &&
                                anggota.length === 0
                            "
                            class="text-xs text-neutral-500"
                        >
                            Belum ada stakeholder yang memenuhi syarat sebagai
                            penerima tugas pada event ini.
                        </p>
                    </div>

                    <div class="space-y-2">
                        <label for="judul" class="text-sm font-medium">
                            Judul tugas
                            <span class="text-destructive">*</span>
                        </label>

                        <input
                            id="judul"
                            v-model="form.judul"
                            type="text"
                            maxlength="255"
                            placeholder="Contoh: Menyiapkan perlengkapan acara"
                            :class="kelasInput"
                            :aria-invalid="Boolean(errors.judul)"
                        />

                        <InputError :message="errors.judul" />
                    </div>

                    <div class="space-y-2">
                        <label for="deskripsi" class="text-sm font-medium">
                            Deskripsi tugas
                        </label>

                        <textarea
                            id="deskripsi"
                            v-model="form.deskripsi"
                            rows="4"
                            placeholder="Jelaskan rincian tugas yang harus dilakukan."
                            :class="kelasInput"
                            :aria-invalid="Boolean(errors.deskripsi)"
                        />

                        <InputError :message="errors.deskripsi" />
                    </div>

                    <div class="space-y-2">
                        <label
                            for="tanggal_deadline"
                            class="text-sm font-medium"
                        >
                            Deadline
                            <span class="text-destructive">*</span>
                        </label>

                        <input
                            id="tanggal_deadline"
                            v-model="form.tanggal_deadline"
                            type="date"
                            :min="hariIni"
                            :class="kelasInput"
                            :aria-invalid="Boolean(errors.tanggal_deadline)"
                        />

                        <InputError :message="errors.tanggal_deadline" />
                    </div>

                    <div
                        class="flex flex-col-reverse gap-2 border-t pt-4 sm:flex-row sm:justify-end"
                    >
                        <Link
                            href="/eo/tugas"
                            class="inline-flex items-center justify-center rounded-lg border border-[#17564C] px-5 py-2.5 text-sm font-semibold text-[#17564C] hover:bg-[#17564C]/5"
                        >
                            Batal
                        </Link>

                        <button
                            type="submit"
                            :disabled="
                                processing ||
                                loadingEvent ||
                                loadingAnggota ||
                                !form.event_id ||
                                !form.penerima_akun_id
                            "
                            class="inline-flex items-center justify-center rounded-lg bg-[#17564C] px-5 py-2.5 text-sm font-semibold text-white hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {{ processing ? 'Menyimpan...' : 'Simpan tugas' }}
                        </button>
                    </div>
                </form>
            </DashCard>

            <DashCard judul="Ketentuan pemberian tugas">
                <ol class="space-y-4">
                    <li class="flex gap-3">
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#17564C] text-xs font-bold text-white"
                        >
                            1
                        </span>
                        <div>
                            <p class="text-sm font-semibold">Pilih event</p>
                            <p class="text-xs text-neutral-500">
                                Pilih event yang terdaftar pada akun EO Anda.
                            </p>
                        </div>
                    </li>

                    <li class="flex gap-3">
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#17564C] text-xs font-bold text-white"
                        >
                            2
                        </span>
                        <div>
                            <p class="text-sm font-semibold">
                                Tentukan penerima
                            </p>
                            <p class="text-xs text-neutral-500">
                                Penerima harus memiliki akun aktif, profil
                                disetujui, dan keanggotaan event diterima.
                            </p>
                        </div>
                    </li>

                    <li class="flex gap-3">
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full bg-[#17564C] text-xs font-bold text-white"
                        >
                            3
                        </span>
                        <div>
                            <p class="text-sm font-semibold">
                                Isi detail tugas
                            </p>
                            <p class="text-xs text-neutral-500">
                                Lengkapi judul, deskripsi, dan deadline tugas.
                            </p>
                        </div>
                    </li>

                    <li class="flex gap-3">
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-full bg-neutral-200 text-xs font-bold text-neutral-700"
                        >
                            4
                        </span>
                        <div>
                            <p class="text-sm font-semibold">Simpan tugas</p>
                            <p class="text-xs text-neutral-500">
                                Tugas akan tercatat dengan status belum mulai.
                            </p>
                        </div>
                    </li>
                </ol>
            </DashCard>
        </div>
    </div>
</template>
