<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import DashCard from '@/components/dashboard/DashCard.vue';
import InputError from '@/components/InputError.vue';
import KalenderJadwal from '@/components/jadwal/KalenderJadwal.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { api, ApiError } from '@/lib/api';
import { kunciTanggal } from '@/lib/jadwal';
import type { ItemJadwal } from '@/lib/jadwal';

const props = defineProps<{
    events: { id: number; nama: string; periode: string }[];
    event: {
        id: number;
        nama: string;
        status: string;
        periode: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
        dapat_diubah: boolean;
    } | null;
    rundown: ItemJadwal[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Timeline & Kalender', href: '/eo/timeline' }],
    },
});

const labelStatus: Record<string, string> = {
    draft: 'Draft',
    menunggu_verifikasi: 'Menunggu verifikasi Admin',
    dipublikasikan: 'Terverifikasi Admin',
    ditutup: 'Ditutup',
    diarsipkan: 'Diarsipkan',
};

const kelasInput =
    'w-full rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none transition focus-visible:ring-2 focus-visible:ring-ring aria-[invalid=true]:border-destructive';

const form = reactive({
    judul_aktivitas: '',
    deskripsi: '',
    waktu_mulai: '',
    waktu_selesai: '',
});
const galat = ref<Record<string, string>>({});
const memproses = ref(false);

function gantiEvent(peristiwa: Event): void {
    const id = (peristiwa.target as HTMLSelectElement).value;

    router.get('/eo/timeline', { event: id }, { preserveScroll: true });
}

async function simpanRundown(): Promise<void> {
    if (!props.event) {
        return;
    }

    memproses.value = true;
    galat.value = {};

    try {
        const hasil = await api.post<{ message: string }>(
            `/api/v1/eo/events/${props.event.id}/rundown`,
            {
                judul_aktivitas: form.judul_aktivitas,
                deskripsi: form.deskripsi || null,
                waktu_mulai: form.waktu_mulai,
                waktu_selesai: form.waktu_selesai || null,
            },
        );

        form.judul_aktivitas = '';
        form.deskripsi = '';
        form.waktu_mulai = '';
        form.waktu_selesai = '';

        toast.success(hasil.message);
        // Muat ulang rundown dari server agar kalender memakai data tersimpan.
        router.reload({ only: ['rundown'] });
    } catch (error) {
        if (error instanceof ApiError) {
            galat.value = error.fieldErrors;
            toast.error(error.message || 'Gagal menyimpan rundown.');
        } else {
            toast.error('Gagal menyimpan rundown.');
        }
    } finally {
        memproses.value = false;
    }
}
// --- Ubah dan hapus agenda (PBI-070) ---
const kalender = ref<InstanceType<typeof KalenderJadwal> | null>(null);

const dialogUbah = ref(false);
const agendaDiubah = ref<ItemJadwal | null>(null);
const formUbah = reactive({
    judul_aktivitas: '',
    deskripsi: '',
    waktu_mulai: '',
    waktu_selesai: '',
});
const galatUbah = ref<Record<string, string>>({});
const memprosesUbah = ref(false);

function bukaUbah(agenda: ItemJadwal): void {
    agendaDiubah.value = agenda;
    formUbah.judul_aktivitas = agenda.judul;
    formUbah.deskripsi = agenda.deskripsi ?? '';
    formUbah.waktu_mulai = agenda.mulai;
    formUbah.waktu_selesai = agenda.selesai ?? '';
    galatUbah.value = {};
    dialogUbah.value = true;
}

async function simpanPerubahan(): Promise<void> {
    if (!props.event || !agendaDiubah.value) {
        return;
    }

    memprosesUbah.value = true;
    galatUbah.value = {};

    try {
        const hasil = await api.put<{ message: string }>(
            `/api/v1/eo/events/${props.event.id}/rundown/${agendaDiubah.value.id}`,
            {
                judul_aktivitas: formUbah.judul_aktivitas,
                deskripsi: formUbah.deskripsi || null,
                waktu_mulai: formUbah.waktu_mulai,
                waktu_selesai: formUbah.waktu_selesai || null,
            },
        );

        const tanggalBaru = kunciTanggal(formUbah.waktu_mulai);

        dialogUbah.value = false;
        toast.success(hasil.message);

        router.reload({
            only: ['rundown'],
            onSuccess: () => kalender.value?.lihatTanggal(tanggalBaru),
        });
    } catch (error) {
        if (error instanceof ApiError) {
            galatUbah.value = error.fieldErrors;
            toast.error(error.message || 'Gagal memperbarui agenda.');
        } else {
            toast.error('Gagal memperbarui agenda.');
        }
    } finally {
        memprosesUbah.value = false;
    }
}

const dialogHapus = ref(false);
const agendaDihapus = ref<ItemJadwal | null>(null);
const memprosesHapus = ref(false);

function bukaHapus(agenda: ItemJadwal): void {
    agendaDihapus.value = agenda;
    dialogHapus.value = true;
}

async function hapusAgenda(): Promise<void> {
    if (!props.event || !agendaDihapus.value) {
        return;
    }

    memprosesHapus.value = true;

    try {
        const hasil = await api.delete<{ message: string }>(
            `/api/v1/eo/events/${props.event.id}/rundown/${agendaDihapus.value.id}`,
        );

        dialogHapus.value = false;
        toast.success(hasil.message);
        router.reload({ only: ['rundown'] });
    } catch (error) {
        toast.error(
            error instanceof ApiError && error.message
                ? error.message
                : 'Gagal menghapus agenda.',
        );
    } finally {
        memprosesHapus.value = false;
    }
}
</script>

<template>
    <Head title="Timeline & Kalender" />

    <div class="flex flex-col gap-5 p-4 md:p-6">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold">Timeline & Kalender</h1>
                <p class="text-sm text-neutral-500">
                    Susun rundown dan jadwal kegiatan event Anda.
                </p>
            </div>

            <div v-if="events.length > 0" class="w-full sm:w-72">
                <label class="text-xs font-medium" for="pilih-event"
                    >Event</label
                >
                <select
                    id="pilih-event"
                    :value="event?.id"
                    :class="kelasInput"
                    data-test="pilih-event"
                    @change="gantiEvent"
                >
                    <option
                        v-for="item in events"
                        :key="item.id"
                        :value="item.id"
                    >
                        {{ item.nama }} ({{ item.periode }})
                    </option>
                </select>
            </div>
        </header>

        <DashCard v-if="!event">
            <div class="py-6 text-center">
                <p class="font-semibold">Anda belum memiliki event.</p>
                <p class="mt-1 text-sm text-neutral-500">
                    Buat event terlebih dahulu untuk mulai menyusun rundown.
                </p>
                <Button as-child class="mt-4">
                    <Link href="/eo/events/buat">Buat event</Link>
                </Button>
            </div>
        </DashCard>

        <template v-else>
            <DashCard>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ event.nama }}</p>
                        <p class="text-sm text-neutral-500">
                            {{ event.periode }}
                        </p>
                    </div>
                    <span
                        class="rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold dark:bg-accent"
                    >
                        {{ labelStatus[event.status] ?? event.status }}
                    </span>
                </div>
            </DashCard>

            <KalenderJadwal
                :key="event.id"
                ref="kalender"
                :items="rundown"
                :rentang-mulai="event.tanggal_mulai"
                :rentang-selesai="event.tanggal_selesai"
            >
                <template v-if="event.dapat_diubah" #aksi="{ item }">
                    <div class="mt-2 flex gap-2">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            data-test="ubah-agenda"
                            @click="bukaUbah(item)"
                        >
                            Ubah
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            class="text-destructive"
                            data-test="hapus-agenda"
                            @click="bukaHapus(item)"
                        >
                            Hapus
                        </Button>
                    </div>
                </template>
            </KalenderJadwal>

            <DashCard judul="Tambah rundown">
                <p
                    v-if="!event.dapat_diubah"
                    class="rounded-lg border border-dashed p-4 text-sm text-neutral-500"
                    data-test="jadwal-terkunci"
                >
                    Event ini sudah ditutup atau diarsipkan sehingga jadwalnya
                    tidak dapat diubah.
                </p>

                <form
                    v-else
                    class="grid gap-3 sm:grid-cols-2"
                    @submit.prevent="simpanRundown"
                >
                    <div class="space-y-1 sm:col-span-2">
                        <label class="text-xs font-medium" for="rundown-judul"
                            >Judul aktivitas</label
                        >
                        <input
                            id="rundown-judul"
                            v-model="form.judul_aktivitas"
                            type="text"
                            maxlength="255"
                            :class="kelasInput"
                            :aria-invalid="Boolean(galat.judul_aktivitas)"
                        />
                        <InputError :message="galat.judul_aktivitas" />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium" for="rundown-mulai"
                            >Waktu mulai</label
                        >
                        <input
                            id="rundown-mulai"
                            v-model="form.waktu_mulai"
                            type="datetime-local"
                            :min="`${event.tanggal_mulai}T00:00`"
                            :max="`${event.tanggal_selesai}T23:59`"
                            :class="kelasInput"
                            :aria-invalid="Boolean(galat.waktu_mulai)"
                        />
                        <InputError :message="galat.waktu_mulai" />
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium" for="rundown-selesai"
                            >Waktu selesai (opsional)</label
                        >
                        <input
                            id="rundown-selesai"
                            v-model="form.waktu_selesai"
                            type="datetime-local"
                            :min="`${event.tanggal_mulai}T00:00`"
                            :max="`${event.tanggal_selesai}T23:59`"
                            :class="kelasInput"
                            :aria-invalid="Boolean(galat.waktu_selesai)"
                        />
                        <InputError :message="galat.waktu_selesai" />
                    </div>

                    <div class="space-y-1 sm:col-span-2">
                        <label
                            class="text-xs font-medium"
                            for="rundown-deskripsi"
                            >Deskripsi (opsional)</label
                        >
                        <textarea
                            id="rundown-deskripsi"
                            v-model="form.deskripsi"
                            rows="3"
                            maxlength="5000"
                            :class="kelasInput"
                            :aria-invalid="Boolean(galat.deskripsi)"
                        />
                        <InputError :message="galat.deskripsi" />
                    </div>

                    <div class="sm:col-span-2">
                        <Button
                            type="submit"
                            :disabled="memproses"
                            data-test="simpan-rundown"
                        >
                            {{ memproses ? 'Menyimpan...' : 'Simpan rundown' }}
                        </Button>
                    </div>
                </form>
            </DashCard>
        </template>
        <Dialog v-model:open="dialogUbah">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Ubah agenda</DialogTitle>
                    <DialogDescription>
                        Anggota event akan menerima pemberitahuan jika judul
                        atau waktu agenda berubah.
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-3" @submit.prevent="simpanPerubahan">
                    <div class="space-y-1">
                        <label class="text-xs font-medium" for="ubah-judul"
                            >Judul aktivitas</label
                        >
                        <input
                            id="ubah-judul"
                            v-model="formUbah.judul_aktivitas"
                            type="text"
                            maxlength="255"
                            :class="kelasInput"
                            :aria-invalid="Boolean(galatUbah.judul_aktivitas)"
                        />
                        <InputError :message="galatUbah.judul_aktivitas" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label class="text-xs font-medium" for="ubah-mulai"
                                >Waktu mulai</label
                            >
                            <input
                                id="ubah-mulai"
                                v-model="formUbah.waktu_mulai"
                                type="datetime-local"
                                :min="`${event?.tanggal_mulai}T00:00`"
                                :max="`${event?.tanggal_selesai}T23:59`"
                                :class="kelasInput"
                                :aria-invalid="Boolean(galatUbah.waktu_mulai)"
                            />
                            <InputError :message="galatUbah.waktu_mulai" />
                        </div>
                        <div class="space-y-1">
                            <label
                                class="text-xs font-medium"
                                for="ubah-selesai"
                                >Waktu selesai (opsional)</label
                            >
                            <input
                                id="ubah-selesai"
                                v-model="formUbah.waktu_selesai"
                                type="datetime-local"
                                :min="`${event?.tanggal_mulai}T00:00`"
                                :max="`${event?.tanggal_selesai}T23:59`"
                                :class="kelasInput"
                                :aria-invalid="Boolean(galatUbah.waktu_selesai)"
                            />
                            <InputError :message="galatUbah.waktu_selesai" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-xs font-medium" for="ubah-deskripsi"
                            >Deskripsi (opsional)</label
                        >
                        <textarea
                            id="ubah-deskripsi"
                            v-model="formUbah.deskripsi"
                            rows="3"
                            maxlength="5000"
                            :class="kelasInput"
                            :aria-invalid="Boolean(galatUbah.deskripsi)"
                        />
                        <InputError :message="galatUbah.deskripsi" />
                    </div>

                    <DialogFooter class="gap-2">
                        <Button
                            type="button"
                            variant="secondary"
                            :disabled="memprosesUbah"
                            @click="dialogUbah = false"
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            :disabled="memprosesUbah"
                            data-test="simpan-perubahan"
                        >
                            {{
                                memprosesUbah
                                    ? 'Menyimpan...'
                                    : 'Simpan perubahan'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="dialogHapus">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus agenda ini?</DialogTitle>
                    <DialogDescription>
                        Agenda <strong>{{ agendaDihapus?.judul }}</strong> akan
                        dihapus dari timeline dan anggota event akan diberi tahu
                        bahwa agenda dibatalkan.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        :disabled="memprosesHapus"
                        @click="dialogHapus = false"
                    >
                        Batal
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="memprosesHapus"
                        data-test="konfirmasi-hapus-agenda"
                        @click="hapusAgenda"
                    >
                        {{ memprosesHapus ? 'Menghapus...' : 'Hapus agenda' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
