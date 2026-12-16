<script setup lang="ts">
import { ref, watch } from 'vue';
import { Download, FileText, Upload } from '@lucide/vue';
import { toast } from 'vue-sonner';
import DashCard from '@/components/dashboard/DashCard.vue';
import InputError from '@/components/InputError.vue';
import { api, ApiError } from '@/lib/api';

type ButirKajian = {
    id: number;
    nama: string;
    pengunggah: string | null;
    diunggah_pada: string | null;
    unduh_url: string;
};

const props = withDefaults(
    defineProps<{
        eventId: number;
        dapatUnggah?: boolean;
        dokumenKajian: ButirKajian[];
    }>(),
    {
        dapatUnggah: false,
    },
);

const daftarKajian = ref([...props.dokumenKajian]);

watch(
    () => props.dokumenKajian,
    (nilaiBaru) => {
        daftarKajian.value = [...nilaiBaru];
    },
);

const namaDokumen = ref('');
const berkas = ref<File | null>(null);
const masukanFile = ref<HTMLInputElement | null>(null);

const memproses = ref(false);
const galat = ref<Record<string, string>>({});

const kelasInput =
    'w-full rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none transition focus-visible:ring-2 focus-visible:ring-ring aria-[invalid=true]:border-destructive';

function pilihBerkas(peristiwa: Event): void {
    const input = peristiwa.target as HTMLInputElement;
    berkas.value = input.files?.[0] ?? null;
}

function formatTanggal(iso: string | null): string {
    if (!iso) {
        return '-';
    }

    return new Date(iso).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

async function unggahKajian(): Promise<void> {
    galat.value = {};

    if (!namaDokumen.value.trim()) {
        galat.value = {
            nama_dokumen: 'Nama kajian wajib diisi.',
        };
        return;
    }

    if (!berkas.value) {
        galat.value = {
            file: 'Pilih berkas kajian terlebih dahulu.',
        };
        return;
    }

    memproses.value = true;

    try {
        const data = new FormData();

        data.append('nama_dokumen', namaDokumen.value.trim());
        data.append('file', berkas.value);

        const hasil = await api.post<{
            message: string;
            data: ButirKajian;
        }>(`/api/v1/akademisi/events/${props.eventId}/dokumen-kajian`, data);

        daftarKajian.value.unshift(hasil.data);

        namaDokumen.value = '';
        berkas.value = null;

        if (masukanFile.value) {
            masukanFile.value.value = '';
        }

        toast.success(hasil.message);
    } catch (error) {
        if (error instanceof ApiError) {
            galat.value = error.fieldErrors;
            toast.error(error.message || 'Gagal mengunggah data atau kajian.');
        } else {
            toast.error('Terjadi kesalahan saat mengunggah kajian.');
        }
    } finally {
        memproses.value = false;
    }
}
</script>

<template>
    <DashCard judul="Data dan Kajian Akademisi">
        <div v-if="props.dapatUnggah">
            <p class="mb-4 text-sm text-neutral-600 dark:text-muted-foreground">
                Unggah data atau kajian pendukung untuk membantu penyelenggaraan
                event. Dokumen akan tersimpan pada event terkait dan dapat
                diakses oleh stakeholder yang berwenang.
            </p>

            <form
                class="grid gap-4 sm:grid-cols-2"
                novalidate
                @submit.prevent="unggahKajian"
            >
                <div class="space-y-1">
                    <label
                        for="nama_kajian_akademisi"
                        class="text-xs font-medium"
                    >
                        Nama data atau kajian
                    </label>

                    <input
                        id="nama_kajian_akademisi"
                        v-model="namaDokumen"
                        type="text"
                        maxlength="255"
                        required
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.nama_dokumen)"
                        placeholder="Contoh: Kajian Potensi Wisata Daerah"
                        data-test="nama-kajian-akademisi"
                    />

                    <InputError :message="galat.nama_dokumen" />
                </div>

                <div class="space-y-1">
                    <label
                        for="file_kajian_akademisi"
                        class="text-xs font-medium"
                    >
                        Berkas kajian
                    </label>

                    <input
                        id="file_kajian_akademisi"
                        ref="masukanFile"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.file)"
                        data-test="file-kajian-akademisi"
                        @change="pilihBerkas"
                    />

                    <InputError :message="galat.file" />

                    <p class="text-xs text-neutral-500">
                        PDF, JPG, JPEG, atau PNG. Maksimal 5 MB.
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <button
                        type="submit"
                        :disabled="memproses"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-4 py-2.5 text-sm font-semibold text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                        data-test="unggah-kajian-akademisi"
                    >
                        <Upload class="size-4" />
                        {{ memproses ? 'Mengunggah...' : 'Unggah data/kajian' }}
                    </button>
                </div>
            </form>
        </div>

        <div
            v-else
            class="mb-4 rounded-lg border border-dashed p-4 text-sm text-neutral-500"
        >
            Data atau kajian yang diunggah Akademisi pada event ini.
        </div>

        <div class="mt-5 border-t pt-5">
            <h3 class="font-semibold">Daftar data dan kajian</h3>

            <ul
                v-if="daftarKajian.length > 0"
                class="mt-3 divide-y rounded-lg border"
                data-test="daftar-kajian-akademisi"
            >
                <li
                    v-for="dokumen in daftarKajian"
                    :key="dokumen.id"
                    class="flex flex-wrap items-center gap-3 p-3"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#17564C]/10 text-[#17564C]"
                    >
                        <FileText class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">
                            {{ dokumen.nama }}
                        </p>

                        <p class="text-xs text-neutral-500">
                            Pengunggah: {{ dokumen.pengunggah ?? '-' }}
                        </p>

                        <p class="text-xs text-neutral-500">
                            Diunggah {{ formatTanggal(dokumen.diunggah_pada) }}
                        </p>
                    </div>

                    <a
                        :href="dokumen.unduh_url"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-3 py-2 text-xs font-semibold text-white transition hover:opacity-90"
                        :data-test="`unduh-kajian-akademisi-${dokumen.id}`"
                    >
                        <Download class="size-4" />
                        Unduh
                    </a>
                </li>
            </ul>

            <p
                v-else
                class="mt-3 rounded-lg border border-dashed p-5 text-center text-sm text-neutral-500"
                data-test="belum-ada-kajian-akademisi"
            >
                Belum ada data atau kajian Akademisi yang diunggah.
            </p>
        </div>
    </DashCard>
</template>
