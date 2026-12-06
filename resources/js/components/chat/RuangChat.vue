<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, MessageSquare, Send, Users } from '@lucide/vue';
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import StatCard from '@/components/dashboard/StatCard.vue';
import Button from '@/components/ui/button/Button.vue';
import Label from '@/components/ui/label/Label.vue';
import { ApiError, api } from '@/lib/api';
import type {
    DaftarPesanChatRespons,
    KirimPesanChatRespons,
    PesanChat,
    RuangChatDetail,
} from '@/types/chat';

// Detail ruang chat event/divisi (F-08 / PBI-049).
// Pesan baru diambil dengan polling ringan tiap lima detik.
const props = defineProps<{
    ruang: RuangChatDetail;
    pesan: PesanChat[];
    awalan: string;
    bolehKirim: boolean;
}>();

const page = usePage();
const penggunaId = computed(() => page.props.auth.user?.id ?? null);

const daftarPesan = ref<PesanChat[]>([...props.pesan]);
const isiPesan = ref('');
const mengirim = ref(false);
const pesanKesalahan = ref('');
const kesalahanBidang = ref<Record<string, string>>({});
const wadahPesan = ref<HTMLElement | null>(null);

let timer: number | undefined;

function formatWaktu(nilai: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(nilai));
}

function gulirKeBawah(): void {
    void nextTick(() => {
        const wadah = wadahPesan.value;

        if (wadah) {
            wadah.scrollTop = wadah.scrollHeight;
        }
    });
}

async function muatPesan(): Promise<void> {
    try {
        const respons = await api.get<DaftarPesanChatRespons>(
            `/api/v1/chat/${props.ruang.id}`,
        );

        const berubah =
            respons.data.length !== daftarPesan.value.length ||
            respons.data.at(-1)?.id !== daftarPesan.value.at(-1)?.id;

        if (berubah) {
            daftarPesan.value = respons.data;
            gulirKeBawah();
        }
    } catch {
        // Polling gagal sesaat tidak perlu mengganggu percakapan.
    }
}

async function kirimPesan(): Promise<void> {
    if (mengirim.value || isiPesan.value.trim() === '') {
        return;
    }

    mengirim.value = true;
    kesalahanBidang.value = {};
    pesanKesalahan.value = '';

    try {
        const respons = await api.post<KirimPesanChatRespons>(
            `/api/v1/chat/${props.ruang.id}/pesan`,
            { isi_pesan: isiPesan.value },
        );

        daftarPesan.value.push(respons.data);
        isiPesan.value = '';
        gulirKeBawah();
    } catch (error) {
        if (error instanceof ApiError) {
            kesalahanBidang.value = error.fieldErrors;
            pesanKesalahan.value = error.message;
        } else {
            pesanKesalahan.value = 'Pesan gagal dikirim.';
        }
    } finally {
        mengirim.value = false;
    }
}

onMounted(() => {
    gulirKeBawah();
    timer = window.setInterval(() => void muatPesan(), 5000);
});

onUnmounted(() => {
    if (timer !== undefined) {
        window.clearInterval(timer);
    }
});
</script>

<template>
    <div class="flex flex-col gap-4 p-4 md:p-6" data-test="ruang-chat">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <Link
                    :href="`/${props.awalan}/chat`"
                    class="inline-flex w-fit items-center gap-1.5 text-xs font-semibold text-[#245C3B] hover:underline dark:text-emerald-400"
                    data-test="kembali-chat"
                >
                    <ArrowLeft class="size-4" /> Kembali ke group chat
                </Link>
                <h1 class="mt-2 text-2xl font-extrabold">
                    {{ props.ruang.nama }}
                </h1>
                <p
                    class="mt-1 flex flex-wrap items-center gap-2 text-sm text-neutral-600 dark:text-muted-foreground"
                >
                    <span>{{ props.ruang.event.nama }}</span>
                    <span
                        v-if="props.ruang.divisi"
                        class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300"
                        data-test="badge-divisi"
                    >
                        Divisi {{ props.ruang.divisi }}
                    </span>
                </p>
            </div>
        </header>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <StatCard
                aksen="admin"
                label="Pesan"
                :nilai="daftarPesan.length"
                catatan="Pesan pada ruang ini"
            />
            <StatCard
                aksen="admin"
                label="Anggota ruang"
                :nilai="props.ruang.anggota.length"
                catatan="Peserta yang berhak membuka"
                nada-catatan="hijau"
            />
            <StatCard
                aksen="admin"
                label="Status ruang"
                :nilai="props.bolehKirim ? 'Aktif' : 'Ditutup'"
                catatan="Pengiriman pesan"
            />
        </section>

        <p
            v-if="pesanKesalahan"
            class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300"
            data-test="kesalahan-chat"
        >
            {{ pesanKesalahan }}
        </p>

        <DashCard judul="Percakapan">
            <template #aksi>
                <span
                    class="inline-flex items-center gap-1 text-xs text-neutral-500"
                >
                    <Users class="size-3.5" />
                    {{ props.ruang.anggota.length }} anggota
                </span>
            </template>

            <div
                ref="wadahPesan"
                class="max-h-[30rem] space-y-3 overflow-y-auto pr-1"
                data-test="daftar-pesan-chat"
            >
                <div
                    v-for="pesan in daftarPesan"
                    :key="pesan.id"
                    :class="[
                        'flex flex-col gap-1',
                        pesan.pengirim?.id === penggunaId
                            ? 'items-end'
                            : 'items-start',
                    ]"
                    data-test="pesan-chat"
                >
                    <div
                        class="flex flex-wrap items-center gap-2 text-xs text-neutral-500 dark:text-muted-foreground"
                    >
                        <span
                            class="font-semibold text-neutral-700 dark:text-neutral-300"
                        >
                            {{ pesan.pengirim?.name ?? 'Peserta' }}
                        </span>
                        <span
                            class="rounded-full bg-neutral-100 px-2 py-0.5 font-medium text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300"
                        >
                            {{ pesan.pengirim?.role ?? 'peserta' }}
                        </span>
                        <span>{{ formatWaktu(pesan.waktu_kirim) }}</span>
                    </div>
                    <p
                        :class="[
                            'max-w-[85%] rounded-2xl px-4 py-2 text-sm whitespace-pre-line',
                            pesan.pengirim?.id === penggunaId
                                ? 'bg-[#245C3B] text-white'
                                : 'bg-neutral-100 text-neutral-800 dark:bg-neutral-800 dark:text-neutral-100',
                        ]"
                    >
                        {{ pesan.isi_pesan }}
                    </p>
                </div>

                <p
                    v-if="daftarPesan.length === 0"
                    class="py-6 text-center text-sm text-neutral-500"
                    data-test="pesan-chat-kosong"
                >
                    Belum ada pesan. Mulai percakapan pada ruang ini.
                </p>
            </div>
        </DashCard>

        <DashCard v-if="props.bolehKirim" judul="Kirim pesan">
            <form class="flex flex-col gap-3" @submit.prevent="kirimPesan">
                <div class="flex flex-col gap-1.5">
                    <Label for="chat-isi-pesan">Pesan</Label>
                    <textarea
                        id="chat-isi-pesan"
                        v-model="isiPesan"
                        rows="3"
                        maxlength="2000"
                        placeholder="Tulis pesan untuk peserta ruang ini."
                        class="flex w-full rounded-md border border-neutral-200 bg-white px-3 py-2 text-sm shadow-sm"
                        data-test="isi-pesan-chat"
                    />
                    <InputError :message="kesalahanBidang.isi_pesan" />
                </div>

                <Button
                    type="submit"
                    class="w-fit bg-[#245C3B] text-white hover:bg-[#1c4a2f]"
                    :disabled="mengirim || isiPesan.trim() === ''"
                    data-test="kirim-pesan-chat"
                >
                    <Send class="size-4" />
                    {{ mengirim ? 'Mengirim...' : 'Kirim pesan' }}
                </Button>
            </form>
        </DashCard>

        <DashCard v-else judul="Ruang chat ditutup">
            <p
                class="flex items-center gap-2 text-sm text-neutral-600 dark:text-muted-foreground"
                data-test="chat-ditutup"
            >
                <MessageSquare class="size-4" />
                Event ini sudah ditutup, sehingga pesan baru tidak dapat
                dikirim. Percakapan lama tetap dapat dibaca.
            </p>
        </DashCard>
    </div>
</template>
