<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Handshake, Check, X, Clock } from '@lucide/vue';
import { api, ApiError } from '@/lib/api';
import {
    labelStatus,
    type AjakanVendor,
    type StatusKerjaSama,
} from '@/types/kerjaSama';

// Daftar ajakan kerja sama yang diterima vendor (F-08 / PBI-051).
// Vendor menerima atau menolak ajakan setelah negosiasi dengan EO.
const ajakan = ref<AjakanVendor[]>([]);
const memuat = ref(false);
const memproses = ref<number | null>(null);
const catatan = ref<Record<number, string>>({});
const errorMessage = ref('');
const successMessage = ref('');

const filter = ref<'semua' | StatusKerjaSama>('semua');

async function ambilAjakan() {
    memuat.value = true;
    errorMessage.value = '';

    try {
        const query = filter.value === 'semua' ? '' : `?status=${filter.value}`;
        const response = await api.get<{ data: AjakanVendor[] }>(
            `/api/v1/vendor/partnership-requests${query}`,
        );

        ajakan.value = response.data;
    } catch (error) {
        errorMessage.value =
            error instanceof ApiError
                ? error.message
                : 'Gagal mengambil ajakan kerja sama.';
    } finally {
        memuat.value = false;
    }
}

async function putuskan(item: AjakanVendor, keputusan: 'terima' | 'tolak') {
    memproses.value = item.id;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        const response = await api.patch<{ message: string }>(
            `/api/v1/vendor/partnership-requests/${item.id}/keputusan`,
            {
                keputusan,
                catatan: catatan.value[item.id] || null,
            },
        );

        successMessage.value = response.message;
        delete catatan.value[item.id];
        await ambilAjakan();
    } catch (error) {
        errorMessage.value =
            error instanceof ApiError
                ? error.message
                : 'Gagal mengirim keputusan.';
    } finally {
        memproses.value = null;
    }
}

function pilihFilter(value: 'semua' | StatusKerjaSama) {
    filter.value = value;
    ambilAjakan();
}

onMounted(ambilAjakan);
</script>

<template>
    <div class="min-h-full space-y-6 p-4 md:p-6">
        <header>
            <h1 class="text-2xl font-extrabold">Ajakan Kerja Sama</h1>
            <p class="mt-1 text-sm text-neutral-600 dark:text-muted-foreground">
                Tinjau ajakan dari EO, lalu terima atau tolak setelah negosiasi.
            </p>
        </header>

        <div class="flex flex-wrap gap-2">
            <button
                v-for="opsi in [
                    { value: 'semua', label: 'Semua' },
                    { value: 'menunggu', label: 'Menunggu' },
                    { value: 'diterima', label: 'Diterima' },
                    { value: 'ditolak', label: 'Ditolak' },
                ]"
                :key="opsi.value"
                type="button"
                :class="[
                    'rounded-lg border px-4 py-2 text-sm font-semibold transition',
                    filter === opsi.value
                        ? 'border-[#17564C] bg-[#17564C] text-white'
                        : 'border-neutral-300 hover:bg-neutral-100 dark:border-border dark:hover:bg-muted',
                ]"
                @click="pilihFilter(opsi.value as 'semua' | StatusKerjaSama)"
            >
                {{ opsi.label }}
            </button>
        </div>

        <p v-if="errorMessage" class="text-sm text-red-600">
            {{ errorMessage }}
        </p>
        <p v-if="successMessage" class="text-sm font-semibold text-green-600">
            {{ successMessage }}
        </p>

        <p v-if="memuat" class="text-sm text-neutral-500">Memuat ajakan...</p>

        <p
            v-else-if="ajakan.length === 0"
            class="rounded-2xl border border-neutral-200 bg-white p-8 text-center text-sm text-neutral-500 dark:border-border dark:bg-card"
        >
            Belum ada ajakan kerja sama.
        </p>

        <section v-else class="space-y-4">
            <article
                v-for="item in ajakan"
                :key="item.id"
                class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-border dark:bg-card"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#17564C]/10 text-[#17564C]"
                        >
                            <Handshake class="size-5" />
                        </div>
                        <div>
                            <h2 class="font-bold">
                                {{ item.event?.nama ?? 'Event tidak tersedia' }}
                            </h2>
                            <p
                                v-if="item.event?.lokasi"
                                class="text-xs text-neutral-500"
                            >
                                {{ item.event.lokasi }}
                            </p>
                        </div>
                    </div>

                    <span
                        :class="[
                            'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold',
                            item.status === 'diterima'
                                ? 'bg-green-100 text-green-700'
                                : item.status === 'ditolak'
                                  ? 'bg-red-100 text-red-700'
                                  : 'bg-amber-100 text-amber-700',
                        ]"
                    >
                        <Clock
                            v-if="item.status === 'menunggu'"
                            class="size-3.5"
                        />
                        <Check
                            v-else-if="item.status === 'diterima'"
                            class="size-3.5"
                        />
                        <X v-else class="size-3.5" />
                        {{ labelStatus[item.status] }}
                    </span>
                </div>

                <p
                    v-if="item.pesan"
                    class="mt-4 rounded-xl bg-neutral-50 p-4 text-sm dark:bg-muted/20"
                >
                    {{ item.pesan }}
                </p>

                <p
                    v-if="item.catatan_respons"
                    class="mt-3 text-sm text-neutral-600 dark:text-muted-foreground"
                >
                    Catatan keputusan: {{ item.catatan_respons }}
                </p>

                <div v-if="item.status === 'menunggu'" class="mt-4 space-y-3">
                    <textarea
                        v-model="catatan[item.id]"
                        rows="2"
                        maxlength="1000"
                        placeholder="Catatan (opsional), mis. alasan penolakan atau hasil negosiasi..."
                        :disabled="memproses === item.id"
                        class="w-full rounded-xl border border-neutral-300 bg-white px-4 py-2.5 text-sm dark:border-border dark:bg-background"
                    />

                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            :disabled="memproses === item.id"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#17564C] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#12463e] disabled:opacity-50"
                            @click="putuskan(item, 'terima')"
                        >
                            <Check class="size-4" />
                            Terima
                        </button>

                        <button
                            type="button"
                            :disabled="memproses === item.id"
                            class="inline-flex items-center gap-2 rounded-xl border border-red-300 px-4 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50 disabled:opacity-50"
                            @click="putuskan(item, 'tolak')"
                        >
                            <X class="size-4" />
                            Tolak
                        </button>
                    </div>
                </div>
            </article>
        </section>
    </div>
</template>
