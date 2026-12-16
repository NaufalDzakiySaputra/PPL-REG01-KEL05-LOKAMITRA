<script setup lang="ts">
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { FileCheck, Upload } from '@lucide/vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import InputError from '@/components/InputError.vue';
import { api, ApiError } from '@/lib/api';

type ButirSuratIzin = {
    id: number;
    nama: string;
    diunggah_pada: string | null;
};

const props = defineProps<{
    eventId: number;
    suratIzinAwal: ButirSuratIzin[];
}>();

const suratIzin = ref<ButirSuratIzin[]>([
    ...props.suratIzinAwal,
]);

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

async function unggahSuratIzin(): Promise<void> {
    galat.value = {};

    if (!berkas.value) {
        galat.value = {
            file: 'Pilih berkas surat izin terlebih dahulu.',
        };

        return;
    }

    memproses.value = true;

    try {
        const data = new FormData();

        data.append('nama_dokumen', namaDokumen.value);
        data.append('file', berkas.value);

        const hasil = await api.post<{
            message: string;
            data: ButirSuratIzin;
        }>(
            `/api/v1/pemda/events/${props.eventId}/surat-izin`,
            data,
        );

        suratIzin.value.unshift(hasil.data);

        namaDokumen.value = '';
        berkas.value = null;

        if (masukanFile.value) {
            masukanFile.value.value = '';
        }

        toast.success(hasil.message);
    } catch (error) {
        if (error instanceof ApiError) {
            galat.value = error.fieldErrors;
            toast.error(
                error.message || 'Gagal mengunggah surat izin.',
            );
        } else {
            toast.error('Gagal mengunggah surat izin.');
        }
    } finally {
        memproses.value = false;
    }
}
</script>

<template>
    <DashCard judul="Pemrosesan Surat Izin">
        <p class="mb-4 text-sm text-neutral-600 dark:text-muted-foreground">
            Unggah surat izin hasil pemeriksaan dokumen pengajuan.
            Setelah tersimpan, surat izin dapat diakses dan diunduh
            oleh EO pemilik event.
        </p>

        <form
            class="grid gap-4 sm:grid-cols-2"
            novalidate
            @submit.prevent="unggahSuratIzin"
        >
            <div class="space-y-1">
                <label
                    for="nama_surat_izin"
                    class="text-xs font-medium"
                >
                    Nama surat izin
                </label>

                <input
                    id="nama_surat_izin"
                    v-model="namaDokumen"
                    type="text"
                    maxlength="255"
                    required
                    :class="kelasInput"
                    :aria-invalid="Boolean(galat.nama_dokumen)"
                    placeholder="Contoh: Surat Izin Kegiatan"
                    data-test="nama-surat-izin"
                />

                <InputError :message="galat.nama_dokumen" />
            </div>

            <div class="space-y-1">
                <label
                    for="file_surat_izin"
                    class="text-xs font-medium"
                >
                    Berkas surat izin
                </label>

                <input
                    id="file_surat_izin"
                    ref="masukanFile"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png"
                    required
                    :class="kelasInput"
                    :aria-invalid="Boolean(galat.file)"
                    @change="pilihBerkas"
                    data-test="file-surat-izin"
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
                    data-test="unggah-surat-izin"
                >
                    <Upload class="size-4" />
                    {{
                        memproses
                            ? 'Mengunggah surat izin...'
                            : 'Unggah surat izin'
                    }}
                </button>
            </div>
        </form>

        <div class="mt-6 border-t pt-5">
            <h3 class="font-semibold">
                Surat izin yang telah dikirim
            </h3>

            <ul
                v-if="suratIzin.length > 0"
                class="mt-3 divide-y rounded-lg border"
                data-test="daftar-surat-izin-pemda"
            >
                <li
                    v-for="dokumen in suratIzin"
                    :key="dokumen.id"
                    class="flex items-center gap-3 p-3"
                >
                    <span
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700"
                    >
                        <FileCheck class="size-5" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">
                            {{ dokumen.nama }}
                        </p>

                        <p class="text-xs text-neutral-500">
                            Diunggah
                            {{ formatTanggal(dokumen.diunggah_pada) }}
                        </p>
                    </div>

                    <span
                        class="rounded-full bg-emerald-100 px-2 py-1 text-[10px] font-semibold text-emerald-800"
                    >
                        Tersimpan
                    </span>
                </li>
            </ul>

            <p
                v-else
                class="mt-3 text-sm text-neutral-500"
                data-test="belum-ada-surat-izin"
            >
                Belum ada surat izin yang diunggah.
            </p>
        </div>
    </DashCard>
</template>