<script setup lang="ts">
import { ref } from 'vue';
import { Download, FileText, Upload } from '@lucide/vue';
import { toast } from 'vue-sonner';
import DashCard from '@/components/dashboard/DashCard.vue';
import InputError from '@/components/InputError.vue';
import { api, ApiError } from '@/lib/api';

type ButirDokumenKesepakatan = {
    id: number;
    nama: string;
    diunggah_pada: string | null;
    unduh_url: string;
};

const props = defineProps<{
    eventId: number;
    dapatUnggah: boolean;
    dokumenKesepakatan: ButirDokumenKesepakatan[];
}>();

const daftarDokumen = ref([
    ...props.dokumenKesepakatan,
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

async function unggahDokumen(): Promise<void> {
    galat.value = {};

    if (!namaDokumen.value.trim()) {
        galat.value = {
            nama_dokumen: 'Nama dokumen wajib diisi.',
        };

        return;
    }

    if (!berkas.value) {
        galat.value = {
            file: 'Pilih dokumen kesepakatan terlebih dahulu.',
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
            data: ButirDokumenKesepakatan;
        }>(
            `/api/v1/vendor/events/${props.eventId}/dokumen-kesepakatan`,
            data,
        );

        daftarDokumen.value.unshift(hasil.data);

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
                error.message || 'Gagal mengunggah dokumen kesepakatan.',
            );
        } else {
            toast.error('Terjadi kesalahan saat mengunggah dokumen.');
        }
    } finally {
        memproses.value = false;
    }
}
</script>

<template>
    <DashCard judul="Dokumen Kesepakatan Kerja Sama">
        <template v-if="dapatUnggah">
            <p class="mb-4 text-sm text-neutral-600 dark:text-muted-foreground">
                Unggah dokumen kesepakatan setelah kerja sama dengan EO
                disetujui. Dokumen akan tersimpan pada event terkait dan
                dapat diakses oleh EO pemilik event.
            </p>

            <form
                class="grid gap-4 sm:grid-cols-2"
                novalidate
                @submit.prevent="unggahDokumen"
            >
                <div class="space-y-1">
                    <label
                        for="nama_dokumen_kesepakatan"
                        class="text-xs font-medium"
                    >
                        Nama dokumen
                    </label>

                    <input
                        id="nama_dokumen_kesepakatan"
                        v-model="namaDokumen"
                        type="text"
                        maxlength="255"
                        required
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.nama_dokumen)"
                        placeholder="Contoh: Perjanjian Kerja Sama.pdf"
                        data-test="nama-dokumen-kesepakatan"
                    />

                    <InputError :message="galat.nama_dokumen" />
                </div>

                <div class="space-y-1">
                    <label
                        for="file_dokumen_kesepakatan"
                        class="text-xs font-medium"
                    >
                        Berkas dokumen
                    </label>

                    <input
                        id="file_dokumen_kesepakatan"
                        ref="masukanFile"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.file)"
                        data-test="file-dokumen-kesepakatan"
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
                        data-test="unggah-dokumen-kesepakatan"
                    >
                        <Upload class="size-4" />
                        {{
                            memproses
                                ? 'Mengunggah...'
                                : 'Unggah dokumen kesepakatan'
                        }}
                    </button>
                </div>
            </form>

            <div class="mt-6 border-t pt-5">
                <h3 class="font-semibold">
                    Dokumen yang telah diunggah
                </h3>

                <ul
                    v-if="daftarDokumen.length > 0"
                    class="mt-3 divide-y rounded-lg border"
                    data-test="daftar-dokumen-kesepakatan-vendor"
                >
                    <li
                        v-for="dokumen in daftarDokumen"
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
                                Diunggah
                                {{ formatTanggal(dokumen.diunggah_pada) }}
                            </p>
                        </div>

                        <a
                            :href="dokumen.unduh_url"
                            class="inline-flex items-center gap-2 text-xs font-semibold text-[#17564C] hover:underline"
                        >
                            <Download class="size-4" />
                            Unduh
                        </a>
                    </li>
                </ul>

                <p
                    v-else
                    class="mt-3 text-sm text-neutral-500"
                    data-test="belum-ada-dokumen-kesepakatan-vendor"
                >
                    Belum ada dokumen kesepakatan yang diunggah.
                </p>
            </div>
        </template>

        <div
            v-else
            class="rounded-lg border border-dashed p-5 text-center"
            data-test="belum-disepakati"
        >
            <p class="text-sm font-semibold">
                Kerja sama belum disepakati.
            </p>

            <p class="mt-1 text-xs text-neutral-500">
                Formulir unggah dokumen kesepakatan akan tersedia setelah
                Vendor menerima ajakan kerja sama dari EO.
            </p>
        </div>
    </DashCard>
</template>