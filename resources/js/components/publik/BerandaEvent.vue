<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    ArrowUpRight,
    BadgeCheck,
    CalendarDays,
    FileText,
    MapPin,
    MessagesSquare,
    Search,
    ShieldCheck,
    Sparkles,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';

// Beranda event publik. Dipakai oleh homepage `/` dan beranda pengunjung
// yang sudah login, supaya keduanya punya pengalaman yang sama.
type KartuEvent = {
    id: number;
    nama: string;
    kategori: string | null;
    lokasi: string | null;
    stakeholder: number;
    warna: number;
    tanggal: { hari: string; bulan: string };
    href: string | null;
};

const props = withDefaults(
    defineProps<{
        events: {
            data: KartuEvent[];
            total: number;
            prev_page_url: string | null;
            next_page_url: string | null;
            current_page: number;
            last_page: number;
        };
        filter: { q: string; kategori: string; kota: string; urut: string };
        pilihan: { kategori: string[]; kota: string[] };
        tujuan: string;
        idJudul?: string;
    }>(),
    { idJudul: 'event-publik-title' },
);

const page = usePage();
const user = computed(() => page.props.auth.user);
const adalahPengunjung = computed(() => user.value?.role === 'pengunjung');

// Tamu diarahkan ke login; role lain yang sudah masuk diarahkan ke dashboard.
// Pengunjung tidak punya dashboard, jadi tombol ini disembunyikan untuk mereka.
const tautanUtama = computed(() => (user.value ? '/dashboard' : '/login'));
const labelUtama = computed(() => (user.value ? 'Buka dashboard' : 'Masuk'));
const tampilkanTautanUtama = computed(() => !adalahPengunjung.value);

// Foto Unsplash untuk kartu event; gradient di belakang kartu jadi fallback
// kalau gambar gagal dimuat (misalnya saat offline).
const fotoEvent = [
    'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?auto=format&fit=crop&w=900&q=80',
    'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=900&q=80',
];

const fitur = [
    {
        ikon: BadgeCheck,
        judul: 'Event terverifikasi',
        teks: 'Setiap event diperiksa admin sebelum tampil, jadi jadwal dan lokasinya bisa dipercaya.',
    },
    {
        ikon: Users,
        judul: 'Semua pihak terhubung',
        teks: 'Penyelenggara, pemerintah daerah, vendor, komunitas, akademisi, dan media dalam satu ruang.',
    },
    {
        ikon: FileText,
        judul: 'Dokumen & rundown',
        teks: 'Informasi acara, dokumen, dan susunan acara tersedia jelas untuk pengunjung.',
    },
    {
        ikon: MessagesSquare,
        judul: 'Forum diskusi',
        teks: 'Tanya jawab dan koordinasi tiap event terdokumentasi rapi di satu tempat.',
    },
    {
        ikon: ShieldCheck,
        judul: 'Transparan',
        teks: 'Status event dan keterlibatan stakeholder ditampilkan secara terbuka.',
    },
    {
        ikon: Sparkles,
        judul: 'Mudah ditemukan',
        teks: 'Cari event berdasarkan nama, kategori, dan kota tanpa perlu membuat akun.',
    },
];

const langkah = [
    {
        tag: 'Temukan',
        judul: 'Semua event kota dalam satu tempat',
        teks: 'Temukan festival, pameran, konferensi, dan acara komunitas yang sedang atau akan berlangsung di kotamu. Filter berdasarkan kategori dan kota, lalu buka detailnya.',
        aksi: 'Lihat daftar event',
        href: '#event',
        gambar: 'https://images.unsplash.com/photo-1531058020387-3be344556be6?auto=format&fit=crop&w=1200&q=80',
        alt: 'Keramaian pengunjung di sebuah festival',
    },
    {
        tag: 'Terhubung',
        judul: 'Penyelenggara dan stakeholder bertemu di sini',
        teks: 'Event bukan kerja satu pihak. Lokamitra menyatukan penyelenggara, pemerintah daerah, vendor, komunitas, akademisi, dan media agar koordinasi berjalan rapi.',
        aksi: 'Masuk ke Lokamitra',
        href: '/login',
        gambar: 'https://images.unsplash.com/photo-1517457373958-b7bdd4587205?auto=format&fit=crop&w=1200&q=80',
        alt: 'Beberapa orang berdiskusi dalam sebuah acara',
    },
];

const q = ref(props.filter.q);

// Terapkan filter ke server; parameter kosong tidak dikirim.
function terapkan(perubahan: Partial<typeof props.filter> = {}) {
    const params = { ...props.filter, q: q.value, ...perubahan };
    const bersih = Object.fromEntries(
        Object.entries(params).filter(([, v]) => v !== '' && v !== 'terdekat'),
    );

    router.get(props.tujuan, bersih, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}
</script>

<template>
    <!-- Hero -->
    <section class="relative overflow-hidden">
        <div
            class="pointer-events-none absolute -top-32 left-1/2 h-96 w-[42rem] -translate-x-1/2 rounded-full bg-[#EBF7EE] blur-3xl dark:bg-primary/10"
        ></div>

        <div
            class="relative mx-auto max-w-[1140px] px-6 pt-16 pb-10 text-center sm:pt-20"
        >
            <span
                class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-3.5 py-1.5 text-xs font-semibold text-muted-foreground"
            >
                <Sparkles class="size-3.5 text-primary" />
                Platform event kota
            </span>

            <h1
                class="mx-auto mt-5 max-w-3xl text-4xl leading-[1.08] font-bold tracking-[-1.5px] sm:text-5xl lg:text-6xl"
                :data-test="idJudul"
            >
                Temukan event kota,
                <span class="text-primary">satukan semua pihak</span>
            </h1>

            <p
                class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg"
            >
                Jadwal, lokasi, dan stakeholder tiap event sudah terverifikasi.
                Tanpa perlu akun, kamu bisa menjelajah dan menemukan acara yang
                tepat.
            </p>

            <div
                class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row"
            >
                <a
                    href="#event"
                    class="inline-flex h-12 items-center justify-center gap-2 rounded-md bg-primary px-7 text-base font-semibold text-white shadow-sm transition-colors hover:bg-[#008f26]"
                >
                    Jelajahi event
                    <ArrowRight class="size-4" />
                </a>
                <Link
                    v-if="tampilkanTautanUtama"
                    :href="tautanUtama"
                    class="inline-flex h-12 items-center justify-center rounded-md border border-[#c8c5be] px-7 text-base font-semibold text-foreground transition-colors hover:border-foreground hover:bg-card dark:border-input"
                >
                    {{ labelUtama }}
                </Link>
            </div>

            <p class="mt-4 text-sm text-muted-foreground">
                <template v-if="user">
                    Masuk sebagai
                    <span class="font-medium text-foreground">{{
                        user.name
                    }}</span
                    >.
                    <Link
                        v-if="!adalahPengunjung"
                        href="/dashboard"
                        class="font-medium text-foreground underline underline-offset-4"
                    >
                        Buka dashboard
                    </Link>
                </template>
                <template v-else>
                    Sudah punya akun?
                    <Link
                        href="/login"
                        class="font-medium text-foreground underline underline-offset-4"
                    >
                        Masuk di sini
                    </Link>
                </template>
            </p>
        </div>

        <!-- Banner visual -->
        <div class="relative mx-auto max-w-[1140px] px-6 pb-16">
            <div
                class="rounded-2xl border border-border bg-secondary p-3 sm:p-6"
            >
                <div
                    class="relative h-[220px] overflow-hidden rounded-xl bg-gradient-to-br from-[#0D443D] via-[#216B60] to-[#00A82D] sm:h-[320px]"
                >
                    <img
                        src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=1600&q=80"
                        alt="Keramaian pengunjung di sebuah festival"
                        class="absolute inset-0 h-full w-full object-cover"
                        @error="
                            ($event.target as HTMLImageElement).style.display =
                                'none'
                        "
                    />
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/25 to-transparent"
                    ></div>
                    <div
                        class="absolute inset-x-0 bottom-0 p-6 text-white sm:p-8"
                    >
                        <p
                            class="text-[11px] font-semibold tracking-[0.18em] text-white/70 uppercase"
                        >
                            Lokamitra
                        </p>
                        <p
                            class="mt-2 max-w-lg text-lg leading-snug font-semibold sm:text-2xl"
                        >
                            Satu ruang kerja untuk semua pihak di balik sebuah
                            event.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pencarian -->
    <section class="relative mx-auto -mt-8 max-w-[1140px] px-6">
        <form
            class="flex flex-col gap-3 rounded-2xl border border-border bg-card p-4 shadow-[0_12px_30px_rgba(20,20,20,0.08)] sm:flex-row sm:items-center"
            @submit.prevent="terapkan()"
        >
            <label class="relative flex-1">
                <Search
                    class="absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    v-model="q"
                    type="search"
                    placeholder="Cari nama event"
                    class="h-11 w-full rounded-md border border-border bg-background pr-4 pl-11 text-sm text-foreground outline-none placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20"
                />
            </label>
            <button
                type="submit"
                class="h-11 rounded-md bg-primary px-7 text-sm font-semibold text-white transition-colors hover:bg-[#008f26]"
            >
                Cari event
            </button>
        </form>
    </section>

    <!-- Statistik singkat -->
    <section class="mx-auto max-w-[1140px] px-6 pt-10">
        <div
            class="grid grid-cols-3 divide-x divide-border rounded-2xl border border-border bg-card py-6"
        >
            <div class="px-4 text-center">
                <p class="text-2xl font-bold text-foreground sm:text-3xl">
                    {{ events.total }}
                </p>
                <p class="mt-1 text-[11px] text-muted-foreground sm:text-xs">
                    Event terverifikasi
                </p>
            </div>
            <div class="px-4 text-center">
                <p class="text-2xl font-bold text-foreground sm:text-3xl">
                    {{ pilihan.kategori.length }}
                </p>
                <p class="mt-1 text-[11px] text-muted-foreground sm:text-xs">
                    Kategori acara
                </p>
            </div>
            <div class="px-4 text-center">
                <p class="text-2xl font-bold text-foreground sm:text-3xl">
                    {{ pilihan.kota.length }}
                </p>
                <p class="mt-1 text-[11px] text-muted-foreground sm:text-xs">
                    Kota terjangkau
                </p>
            </div>
        </div>
    </section>

    <!-- Daftar event -->
    <section id="event" class="mx-auto max-w-[1140px] scroll-mt-24 px-6 py-16">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <p
                    class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
                >
                    Agenda
                </p>
                <h2
                    class="mt-2 text-2xl font-bold tracking-[-0.8px] sm:text-3xl"
                >
                    Event mendatang
                </h2>
                <p class="mt-2 text-sm text-muted-foreground">
                    Menampilkan
                    <strong class="text-foreground">{{ events.total }}</strong>
                    event terverifikasi
                </p>
            </div>

            <div class="flex gap-2">
                <select
                    :value="filter.kota"
                    class="h-10 rounded-md border border-border bg-card px-3 text-xs font-medium text-foreground outline-none focus:border-primary"
                    @change="
                        terapkan({
                            kota: ($event.target as HTMLSelectElement).value,
                        })
                    "
                >
                    <option value="">Semua kota</option>
                    <option
                        v-for="kota in pilihan.kota"
                        :key="kota"
                        :value="kota"
                    >
                        {{ kota }}
                    </option>
                </select>
                <select
                    :value="filter.urut"
                    class="h-10 rounded-md border border-border bg-card px-3 text-xs font-medium text-foreground outline-none focus:border-primary"
                    @change="
                        terapkan({
                            urut: ($event.target as HTMLSelectElement).value,
                        })
                    "
                >
                    <option value="terdekat">Terdekat</option>
                    <option value="terbaru">Terbaru</option>
                </select>
            </div>
        </div>

        <!-- chip kategori -->
        <div class="mt-6 flex flex-wrap items-center gap-2">
            <button
                type="button"
                :class="[
                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                    filter.kategori === ''
                        ? 'border-primary bg-primary text-white'
                        : 'border-border bg-card text-muted-foreground hover:border-primary hover:text-primary',
                ]"
                @click="terapkan({ kategori: '' })"
            >
                Semua
            </button>
            <button
                v-for="k in pilihan.kategori"
                :key="k"
                type="button"
                :class="[
                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                    filter.kategori === k
                        ? 'border-primary bg-primary text-white'
                        : 'border-border bg-card text-muted-foreground hover:border-primary hover:text-primary',
                ]"
                @click="terapkan({ kategori: k })"
            >
                {{ k }}
            </button>
        </div>

        <!-- kosong -->
        <div
            v-if="events.data.length === 0"
            class="mt-8 rounded-2xl border border-dashed border-border bg-card py-20 text-center"
            data-test="event-kosong"
        >
            <div
                class="mx-auto flex size-16 items-center justify-center rounded-full bg-accent"
            >
                <Search class="size-7 text-primary" />
            </div>
            <p class="mt-4 font-semibold text-foreground">
                Belum ada event yang cocok
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
                Coba ubah kata kunci atau filter pencarian Anda.
            </p>
        </div>

        <!-- kartu event -->
        <ul
            v-else
            class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
            data-test="daftar-event"
        >
            <li
                v-for="e in events.data"
                :key="e.id"
                class="group overflow-hidden rounded-2xl border border-border bg-card shadow-[0_1px_2px_rgba(20,20,20,0.04)] transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_16px_40px_rgba(20,20,20,0.10)]"
            >
                <div
                    class="relative h-44 overflow-hidden bg-gradient-to-br from-[#0D443D] via-[#216B60] to-[#00A82D]"
                >
                    <img
                        :src="fotoEvent[e.warna % fotoEvent.length]"
                        alt=""
                        loading="lazy"
                        class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                        @error="
                            ($event.target as HTMLImageElement).style.display =
                                'none'
                        "
                    />
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent"
                    ></div>
                    <span
                        class="absolute top-3 left-3 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold tracking-wide text-[#007a21] uppercase"
                    >
                        {{ e.kategori }}
                    </span>
                    <div
                        class="absolute right-3 bottom-3 flex w-12 flex-col items-center rounded-xl bg-white px-1 py-1.5 leading-tight text-neutral-900 shadow-lg"
                    >
                        <span class="text-base font-extrabold">{{
                            e.tanggal.hari
                        }}</span>
                        <span
                            class="text-[10px] font-bold text-neutral-500 uppercase"
                            >{{ e.tanggal.bulan }}</span
                        >
                    </div>
                </div>

                <Link
                    :href="`/events/${e.id}`"
                    class="block p-5"
                    data-test="kartu-event"
                >
                    <h3
                        class="text-base leading-snug font-bold text-foreground transition-colors group-hover:text-primary"
                    >
                        {{ e.nama }}
                    </h3>
                    <p
                        class="mt-2 flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <MapPin class="size-3.5" /> {{ e.lokasi }}
                    </p>
                    <p class="mt-1 text-[11px] text-muted-foreground/80">
                        {{ e.stakeholder }} stakeholder terlibat
                    </p>
                    <span
                        class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-primary"
                    >
                        Lihat detail event
                        <ArrowRight
                            class="size-3.5 transition-transform group-hover:translate-x-0.5"
                        />
                    </span>
                </Link>
            </li>
        </ul>

        <!-- halaman -->
        <nav
            v-if="events.last_page > 1"
            class="mt-10 flex items-center justify-center gap-4 text-sm"
        >
            <Link
                v-if="events.prev_page_url"
                :href="events.prev_page_url"
                class="rounded-md border border-border bg-card px-4 py-2 font-semibold text-foreground transition-colors hover:border-primary hover:text-primary"
                preserve-scroll
            >
                &larr; Sebelumnya
            </Link>
            <span class="text-muted-foreground">
                Halaman {{ events.current_page }} dari {{ events.last_page }}
            </span>
            <Link
                v-if="events.next_page_url"
                :href="events.next_page_url"
                class="rounded-md border border-border bg-card px-4 py-2 font-semibold text-foreground transition-colors hover:border-primary hover:text-primary"
                preserve-scroll
            >
                Berikutnya &rarr;
            </Link>
        </nav>
    </section>

    <!-- Fitur -->
    <section
        id="fitur"
        class="scroll-mt-24 border-y border-border bg-secondary/40 py-20 dark:bg-card/30"
    >
        <div class="mx-auto max-w-[1140px] px-6">
            <div class="mx-auto max-w-2xl text-center">
                <p
                    class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
                >
                    Kenapa Lokamitra
                </p>
                <h2 class="mt-2 text-3xl font-bold tracking-[-1px] sm:text-4xl">
                    Satu platform, semua kebutuhan event
                </h2>
                <p class="mt-4 text-base text-muted-foreground">
                    Dari pencarian event sampai koordinasi antar pihak, semuanya
                    bisa dilakukan di tempat yang sama.
                </p>
            </div>

            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="f in fitur"
                    :key="f.judul"
                    class="rounded-xl border border-border bg-card p-6 transition-all duration-200 hover:-translate-y-1 hover:shadow-[0_10px_24px_rgba(20,20,20,0.06)]"
                >
                    <div
                        class="mb-4 flex size-10 items-center justify-center rounded-lg bg-accent text-primary"
                    >
                        <component :is="f.ikon" class="size-5" />
                    </div>
                    <h3 class="text-lg font-semibold">{{ f.judul }}</h3>
                    <p
                        class="mt-2 text-sm leading-relaxed text-muted-foreground"
                    >
                        {{ f.teks }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Showcase -->
    <section
        id="tentang"
        class="mx-auto max-w-[1140px] scroll-mt-24 px-6 py-20"
    >
        <div class="flex flex-col gap-10">
            <div
                v-for="(l, i) in langkah"
                :key="l.tag"
                class="grid items-center gap-8 rounded-2xl border border-border bg-card p-6 sm:p-10 lg:grid-cols-2 lg:gap-12"
            >
                <div :class="i === 1 ? 'lg:order-2' : ''">
                    <span
                        class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
                    >
                        {{ l.tag }}
                    </span>
                    <h3
                        class="mt-3 text-2xl font-bold tracking-[-0.6px] sm:text-3xl"
                    >
                        {{ l.judul }}
                    </h3>
                    <p
                        class="mt-4 text-sm leading-relaxed text-muted-foreground sm:text-base"
                    >
                        {{ l.teks }}
                    </p>
                    <a
                        :href="l.href"
                        class="mt-6 inline-flex h-10 items-center gap-2 rounded-md bg-[#141414] px-5 text-sm font-semibold text-white transition-colors hover:bg-[#2e2e2e] dark:bg-white dark:text-[#141414] dark:hover:bg-white/90"
                    >
                        {{ l.aksi }}
                        <ArrowUpRight class="size-4" />
                    </a>
                </div>

                <div
                    :class="[
                        'relative h-[220px] overflow-hidden rounded-xl bg-gradient-to-br from-[#0D443D] via-[#216B60] to-[#00A82D] sm:h-[300px]',
                        i === 1 ? 'lg:order-1' : '',
                    ]"
                >
                    <img
                        :src="l.gambar"
                        :alt="l.alt"
                        loading="lazy"
                        class="absolute inset-0 h-full w-full object-cover"
                        @error="
                            ($event.target as HTMLImageElement).style.display =
                                'none'
                        "
                    />
                </div>
            </div>
        </div>
    </section>

    <!-- CTA penutup -->
    <section class="mx-auto max-w-[1140px] px-6 pb-20">
        <div
            class="relative overflow-hidden rounded-2xl bg-[#141414] px-8 py-14 text-center text-white sm:px-12"
        >
            <div
                class="pointer-events-none absolute -top-24 -right-16 h-64 w-64 rounded-full bg-primary/25 blur-3xl"
            ></div>
            <div
                class="pointer-events-none absolute -bottom-24 -left-16 h-64 w-64 rounded-full bg-primary/15 blur-3xl"
            ></div>
            <div class="relative mx-auto max-w-2xl">
                <CalendarDays class="mx-auto size-8 text-primary" />
                <h2 class="mt-4 text-3xl font-bold tracking-[-1px] sm:text-4xl">
                    Siap membawa eventmu ke Lokamitra?
                </h2>
                <p class="mt-4 text-base text-white/70">
                    Masuk untuk mengelola event, berkoordinasi dengan
                    stakeholder, dan menjangkau lebih banyak pengunjung.
                </p>
                <div
                    class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row"
                >
                    <template v-if="user && !adalahPengunjung">
                        <Link
                            href="/dashboard"
                            class="inline-flex h-11 items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-white transition-colors hover:bg-[#008f26]"
                        >
                            Buka dashboard
                        </Link>
                    </template>
                    <template v-else-if="adalahPengunjung">
                        <a
                            href="#event"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-md bg-primary px-6 text-sm font-semibold text-white transition-colors hover:bg-[#008f26]"
                        >
                            Jelajahi event
                            <ArrowRight class="size-4" />
                        </a>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            class="inline-flex h-11 items-center justify-center rounded-md bg-primary px-6 text-sm font-semibold text-white transition-colors hover:bg-[#008f26]"
                        >
                            Masuk ke akun
                        </Link>
                        <Link
                            href="/register"
                            class="inline-flex h-11 items-center justify-center rounded-md border border-white/25 px-6 text-sm font-semibold text-white transition-colors hover:bg-white/10"
                        >
                            Buat akun baru
                        </Link>
                    </template>
                </div>
            </div>
        </div>
    </section>
</template>
