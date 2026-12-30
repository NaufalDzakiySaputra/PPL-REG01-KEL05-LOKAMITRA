<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import {
    bukaTanggal,
    kelompokkanPerTanggal,
    labelBulan,
    kunciItem,
    labelDiperbarui,
    labelStatusTugas,
    labelWaktuItem,
    labelTanggalPanjang,
    namaHari,
    susunSelBulan,
} from '@/lib/jadwal';
import type { ItemJadwal } from '@/lib/jadwal';

// Kalender bulanan + daftar agenda. Dipakai EO untuk menyusun jadwal dan
// peran mitra untuk melihatnya. Slot "aksi" disediakan untuk tombol per agenda.
const props = defineProps<{
    items: ItemJadwal[];
    rentangMulai: string;
    rentangSelesai: string;
}>();

const perTanggal = computed(() => kelompokkanPerTanggal(props.items));

const tanggalAwal = [...perTanggal.value.keys()][0] ?? props.rentangMulai;
const bulanAktif = ref(
    new Date(
        bukaTanggal(tanggalAwal).getFullYear(),
        bukaTanggal(tanggalAwal).getMonth(),
        1,
    ),
);
const tanggalTerpilih = ref<string>(tanggalAwal);
const tampilkanSemua = ref(false);

const sel = computed(() => susunSelBulan(bulanAktif.value));

const agendaHariIni = computed(
    () => perTanggal.value.get(tanggalTerpilih.value) ?? [],
);

function dalamRentang(kunci: string): boolean {
    return kunci >= props.rentangMulai && kunci <= props.rentangSelesai;
}

function geserBulan(arah: number): void {
    bulanAktif.value = new Date(
        bulanAktif.value.getFullYear(),
        bulanAktif.value.getMonth() + arah,
        1,
    );
}

function pilihTanggal(kunci: string): void {
    tanggalTerpilih.value = kunci;
    tampilkanSemua.value = false;
}

// Dipanggil halaman induk, misalnya agar kalender menampilkan tanggal baru
// setelah agenda dipindah.
function lihatTanggal(kunci: string): void {
    const tanggal = bukaTanggal(kunci);

    bulanAktif.value = new Date(tanggal.getFullYear(), tanggal.getMonth(), 1);
    pilihTanggal(kunci);
}

defineExpose({ lihatTanggal });

function kelasWaktu(agenda: ItemJadwal): string {
    return agenda.jenis === 'tenggat'
        ? 'text-rose-700 dark:text-rose-400'
        : 'text-emerald-700 dark:text-emerald-400';
}

function adaTenggat(kunci: string): boolean {
    return (perTanggal.value.get(kunci) ?? []).some(
        (item) => item.jenis === 'tenggat',
    );
}

const kelasTab = 'rounded-full px-3 py-1 text-xs font-semibold transition';
</script>

<template>
    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
        <DashCard>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-bold capitalize">
                    {{ labelBulan(bulanAktif) }}
                </h2>
                <div class="flex gap-1">
                    <button
                        type="button"
                        class="rounded-lg border p-1.5 hover:bg-neutral-100 dark:hover:bg-accent"
                        aria-label="Bulan sebelumnya"
                        @click="geserBulan(-1)"
                    >
                        <ChevronLeft class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="rounded-lg border p-1.5 hover:bg-neutral-100 dark:hover:bg-accent"
                        aria-label="Bulan berikutnya"
                        @click="geserBulan(1)"
                    >
                        <ChevronRight class="size-4" />
                    </button>
                </div>
            </div>

            <div
                class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-neutral-500"
            >
                <span v-for="hari in namaHari" :key="hari" class="py-1">{{
                    hari
                }}</span>
            </div>

            <div class="mt-1 grid grid-cols-7 gap-1" data-test="kalender-grid">
                <button
                    v-for="item in sel"
                    :key="item.kunci"
                    type="button"
                    class="relative flex aspect-square flex-col items-center justify-center rounded-lg border text-sm transition"
                    :class="[
                        item.dalamBulan ? '' : 'opacity-40',
                        dalamRentang(item.kunci)
                            ? 'bg-emerald-50 dark:bg-emerald-950/30'
                            : 'bg-transparent',
                        tanggalTerpilih === item.kunci && !tampilkanSemua
                            ? 'border-emerald-600 ring-2 ring-emerald-600/40'
                            : 'border-transparent hover:border-neutral-300',
                    ]"
                    :aria-label="`${labelTanggalPanjang(item.kunci)}${perTanggal.get(item.kunci) ? `, ${perTanggal.get(item.kunci)!.length} agenda` : ''}`"
                    @click="pilihTanggal(item.kunci)"
                >
                    <span class="font-medium">{{ item.hari }}</span>
                    <span
                        v-if="perTanggal.get(item.kunci)"
                        class="mt-0.5 rounded-full bg-emerald-600 px-1.5 text-[10px] leading-4 font-bold text-white"
                    >
                        {{ perTanggal.get(item.kunci)!.length }}
                    </span>
                    <span
                        v-if="adaTenggat(item.kunci)"
                        class="absolute top-1 right-1 size-1.5 rounded-full bg-rose-500"
                        data-test="penanda-tenggat"
                    />
                </button>
            </div>

            <div
                class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-neutral-500"
            >
                <p class="flex items-center gap-2">
                    <span
                        class="inline-block size-3 rounded bg-emerald-100 ring-1 ring-emerald-300"
                    />
                    Rentang tanggal event
                </p>
                <p class="flex items-center gap-2">
                    <span
                        class="inline-block size-2 rounded-full bg-rose-500"
                    />
                    Ada tenggat
                </p>
            </div>
        </DashCard>

        <DashCard>
            <header
                class="mb-3 flex flex-wrap items-center justify-between gap-2"
            >
                <h2 class="text-base font-bold">
                    {{ tampilkanSemua ? 'Semua agenda' : 'Agenda' }}
                </h2>
                <div
                    class="flex gap-1 rounded-full bg-neutral-100 p-0.5 dark:bg-accent"
                >
                    <button
                        type="button"
                        :class="[
                            kelasTab,
                            !tampilkanSemua
                                ? 'bg-white shadow-sm dark:bg-background'
                                : 'text-neutral-500',
                        ]"
                        @click="tampilkanSemua = false"
                    >
                        Per tanggal
                    </button>
                    <button
                        type="button"
                        :class="[
                            kelasTab,
                            tampilkanSemua
                                ? 'bg-white shadow-sm dark:bg-background'
                                : 'text-neutral-500',
                        ]"
                        @click="tampilkanSemua = true"
                    >
                        Semua
                    </button>
                </div>
            </header>

            <template v-if="!tampilkanSemua">
                <p class="mb-3 text-sm text-neutral-500">
                    {{ labelTanggalPanjang(tanggalTerpilih) }}
                </p>
                <ul
                    v-if="agendaHariIni.length"
                    class="space-y-3"
                    data-test="agenda-hari"
                >
                    <li
                        v-for="agenda in agendaHariIni"
                        :key="kunciItem(agenda)"
                        class="rounded-xl border p-3"
                    >
                        <p
                            class="text-xs font-semibold"
                            :class="kelasWaktu(agenda)"
                        >
                            {{ labelWaktuItem(agenda) }}
                        </p>
                        <p class="font-semibold">{{ agenda.judul }}</p>
                        <p
                            v-if="agenda.jenis === 'tenggat' && agenda.status"
                            class="mt-1 inline-block rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold dark:bg-accent"
                            data-test="status-tugas"
                        >
                            {{
                                labelStatusTugas[agenda.status] ?? agenda.status
                            }}
                        </p>
                        <p
                            v-if="agenda.deskripsi"
                            class="mt-1 text-sm text-neutral-600 dark:text-neutral-300"
                        >
                            {{ agenda.deskripsi }}
                        </p>
                        <p
                            v-if="labelDiperbarui(agenda)"
                            class="mt-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800"
                            data-test="penanda-diperbarui"
                        >
                            {{ labelDiperbarui(agenda) }}
                        </p>
                        <slot name="aksi" :item="agenda" />
                    </li>
                </ul>
                <p
                    v-else
                    class="rounded-xl border border-dashed p-5 text-center text-sm text-neutral-500"
                >
                    Belum ada agenda pada tanggal ini.
                </p>
            </template>

            <template v-else>
                <div
                    v-if="perTanggal.size"
                    class="space-y-4"
                    data-test="agenda-semua"
                >
                    <section v-for="[kunci, daftar] in perTanggal" :key="kunci">
                        <h3 class="mb-2 text-sm font-bold">
                            {{ labelTanggalPanjang(kunci) }}
                        </h3>
                        <ul
                            class="space-y-2 border-l-2 border-emerald-200 pl-3"
                        >
                            <li
                                v-for="agenda in daftar"
                                :key="kunciItem(agenda)"
                            >
                                <p
                                    class="text-xs font-semibold"
                                    :class="kelasWaktu(agenda)"
                                >
                                    {{ labelWaktuItem(agenda) }}
                                </p>
                                <p class="font-medium">{{ agenda.judul }}</p>
                                <p
                                    v-if="labelDiperbarui(agenda)"
                                    class="inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800"
                                    data-test="penanda-diperbarui"
                                >
                                    {{ labelDiperbarui(agenda) }}
                                </p>
                                <slot name="aksi" :item="agenda" />
                            </li>
                        </ul>
                    </section>
                </div>
                <p
                    v-else
                    class="rounded-xl border border-dashed p-5 text-center text-sm text-neutral-500"
                >
                    Belum ada agenda yang tersusun.
                </p>
            </template>
        </DashCard>
    </div>
</template>
