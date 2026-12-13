<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Handshake, Check, X, Clock } from '@lucide/vue';
import { api, ApiError } from '@/lib/api';
import { labelStatus, type AjakanEo } from '@/types/kerjaSama';

// Daftar ajakan kerja sama yang dikirim EO beserta keputusan vendor
// (F-08 / PBI-051). EO bisa mencari vendor lain setelah ditolak.
const ajakan = ref<AjakanEo[]>([]);
const memuat = ref(false);
const errorMessage = ref('');

async function ambilAjakan() {
    memuat.value = true;
    errorMessage.value = '';

    try {
        const response = await api.get<{ data: AjakanEo[] }>(
            '/api/v1/eo/partnership-requests',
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

function tanggal(value: string | null): string {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

onMounted(ambilAjakan);
</script>

<template>
    <div class="min-h-full space-y-6 p-4 md:p-6">
        <header>
            <h1 class="text-2xl font-extrabold">Keputusan Kerja Sama</h1>
            <p class="mt-1 text-sm text-neutral-600 dark:text-muted-foreground">
                Pantau ajakan yang Anda kirim dan keputusan vendor. Bila
                ditolak, Anda dapat menawarkan kerja sama ke vendor lain dari
                direktori stakeholder.
            </p>
        </header>

        <p v-if="errorMessage" class="text-sm text-red-600">
            {{ errorMessage }}
        </p>
        <p v-if="memuat" class="text-sm text-neutral-500">Memuat ajakan...</p>

        <p
            v-else-if="ajakan.length === 0"
            class="rounded-2xl border border-neutral-200 bg-white p-8 text-center text-sm text-neutral-500 dark:border-border dark:bg-card"
        >
            Belum ada ajakan kerja sama yang dikirim.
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
                                {{
                                    item.stakeholder?.nama ??
                                    'Stakeholder tidak tersedia'
                                }}
                                <span
                                    v-if="item.stakeholder"
                                    class="ml-1 text-xs font-medium text-neutral-500"
                                >
                                    ({{ item.stakeholder.kategori }})
                                </span>
                            </h2>
                            <p class="text-xs text-neutral-500">
                                {{ item.event?.nama ?? 'Event tidak tersedia' }}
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

                <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-neutral-500">
                            Waktu keputusan
                        </dt>
                        <dd class="font-semibold">
                            {{ tanggal(item.tanggal_respons) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-neutral-500">Catatan vendor</dt>
                        <dd class="font-semibold">
                            {{ item.catatan_respons ?? '-' }}
                        </dd>
                    </div>
                </dl>
            </article>
        </section>
    </div>
</template>
