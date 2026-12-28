<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { CheckCircle2, Save } from '@lucide/vue';
import { toast } from 'vue-sonner';
import DashCard from '@/components/dashboard/DashCard.vue';
import InputError from '@/components/InputError.vue';
import { api, ApiError } from '@/lib/api';

// Laporan evaluasi event untuk EO (F-13 / PBI-078).
// Hanya dapat disusun setelah event berstatus ditutup.
type LaporanEvaluasi = {
    id: number;
    ringkasan: string;
    evaluasi: string;
    kendala: string | null;
    rekomendasi: string | null;
    tanggal_disimpan: string | null;
};

const props = defineProps<{
    eventId: number;
    eventDitutup: boolean;
    laporanAwal: LaporanEvaluasi | null;
}>();

const laporan = ref<LaporanEvaluasi | null>(props.laporanAwal);
const tersimpan = ref<boolean>(props.laporanAwal !== null);
const memproses = ref(false);
const galat = ref<Record<string, string>>({});

const form = reactive({
    ringkasan: props.laporanAwal?.ringkasan ?? '',
    evaluasi: props.laporanAwal?.evaluasi ?? '',
    kendala: props.laporanAwal?.kendala ?? '',
    rekomendasi: props.laporanAwal?.rekomendasi ?? '',
});

const terakhirDisimpan = computed(() => {
    if (!laporan.value?.tanggal_disimpan) {
        return '-';
    }

    return new Date(laporan.value.tanggal_disimpan).toLocaleString('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
    });
});

const kelasInput =
    'w-full rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none transition focus-visible:ring-2 focus-visible:ring-ring aria-[invalid=true]:border-destructive';

async function simpan(): Promise<void> {
    galat.value = {};
    memproses.value = true;

    try {
        const hasil = await api.post<{
            message: string;
            data: LaporanEvaluasi;
        }>(`/api/v1/eo/events/${props.eventId}/laporan-evaluasi`, {
            ringkasan: form.ringkasan,
            evaluasi: form.evaluasi,
            kendala: form.kendala || null,
            rekomendasi: form.rekomendasi || null,
        });

        laporan.value = hasil.data;
        tersimpan.value = true;
        toast.success(hasil.message);
    } catch (error) {
        if (error instanceof ApiError) {
            galat.value = error.fieldErrors;
            toast.error(error.message || 'Laporan evaluasi gagal disimpan.');
        } else {
            toast.error('Terjadi kesalahan saat menyimpan laporan evaluasi.');
        }
    } finally {
        memproses.value = false;
    }
}
</script>

<template>
    <DashCard judul="Laporan Evaluasi Event">
        <p class="mb-4 text-sm text-neutral-600 dark:text-muted-foreground">
            Susun laporan evaluasi setelah event selesai. Laporan dapat disimpan
            setelah event berstatus ditutup dan akan terkait dengan event ini.
        </p>

        <div
            v-if="!props.eventDitutup"
            class="rounded-lg border border-dashed p-4 text-sm text-neutral-500"
            data-test="laporan-evaluasi-belum-bisa"
        >
            Laporan evaluasi hanya dapat disusun untuk event yang sudah ditutup.
            Tutup event terlebih dahulu.
        </div>

        <template v-else>
            <div
                v-if="tersimpan"
                class="mb-4 flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900"
                role="status"
                data-test="laporan-evaluasi-konfirmasi"
            >
                <CheckCircle2 class="mt-0.5 size-5 shrink-0" />
                <div>
                    <p class="font-semibold">
                        Laporan evaluasi berhasil disimpan.
                    </p>
                    <p class="mt-1 text-xs">
                        Disimpan pada {{ terakhirDisimpan }}. Anda tetap dapat
                        memperbarui isi laporan di bawah ini.
                    </p>
                </div>
            </div>

            <form class="grid gap-4" novalidate @submit.prevent="simpan">
                <div class="space-y-1">
                    <label for="ringkasan_evaluasi" class="text-xs font-medium">
                        Ringkasan laporan
                    </label>

                    <input
                        id="ringkasan_evaluasi"
                        v-model="form.ringkasan"
                        type="text"
                        maxlength="255"
                        required
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.ringkasan)"
                        placeholder="Contoh: Festival berjalan lancar dengan 2.000 pengunjung."
                        data-test="ringkasan-evaluasi"
                    />

                    <InputError :message="galat.ringkasan" />
                </div>

                <div class="space-y-1">
                    <label for="evaluasi_event" class="text-xs font-medium">
                        Evaluasi pelaksanaan
                    </label>

                    <textarea
                        id="evaluasi_event"
                        v-model="form.evaluasi"
                        rows="4"
                        maxlength="5000"
                        required
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.evaluasi)"
                        placeholder="Jelaskan hasil pelaksanaan event, capaian, dan hal yang perlu ditinjau."
                        data-test="evaluasi-event"
                    ></textarea>

                    <InputError :message="galat.evaluasi" />
                </div>

                <div class="space-y-1">
                    <label for="kendala_event" class="text-xs font-medium">
                        Kendala (opsional)
                    </label>

                    <textarea
                        id="kendala_event"
                        v-model="form.kendala"
                        rows="3"
                        maxlength="5000"
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.kendala)"
                        placeholder="Kendala yang dihadapi selama persiapan atau pelaksanaan."
                        data-test="kendala-event"
                    ></textarea>

                    <InputError :message="galat.kendala" />
                </div>

                <div class="space-y-1">
                    <label for="rekomendasi_event" class="text-xs font-medium">
                        Rekomendasi (opsional)
                    </label>

                    <textarea
                        id="rekomendasi_event"
                        v-model="form.rekomendasi"
                        rows="3"
                        maxlength="5000"
                        :class="kelasInput"
                        :aria-invalid="Boolean(galat.rekomendasi)"
                        placeholder="Saran perbaikan untuk pelaksanaan event berikutnya."
                        data-test="rekomendasi-event"
                    ></textarea>

                    <InputError :message="galat.rekomendasi" />
                </div>

                <div>
                    <button
                        type="submit"
                        :disabled="memproses"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#17564C] px-4 py-2.5 text-sm font-semibold text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                        data-test="simpan-laporan-evaluasi"
                    >
                        <Save class="size-4" />
                        {{
                            memproses
                                ? 'Menyimpan...'
                                : 'Simpan laporan evaluasi'
                        }}
                    </button>
                </div>
            </form>
        </template>
    </DashCard>
</template>
