<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, LogIn } from '@lucide/vue';
import { computed } from 'vue';
import LokamitraLogo from '@/components/LokamitraLogo.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Toaster } from '@/components/ui/sonner';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useInitials } from '@/composables/useInitials';
import { login } from '@/routes';
import type { BreadcrumbItem } from '@/types';

// Kerangka halaman publik: tamu melihat tombol Masuk, pengguna yang sudah
// login melihat menu akun.
withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItem[] }>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();

const tahun = new Date().getFullYear();

const kolomFooter = [
    {
        judul: 'Jelajahi',
        tautan: [
            { label: 'Semua event', href: '/#event' },
            { label: 'Event terverifikasi', href: '/#event' },
            { label: 'Fitur Lokamitra', href: '/#fitur' },
            { label: 'Tentang platform', href: '/#tentang' },
        ],
    },
    {
        judul: 'Untuk Penyelenggara',
        tautan: [
            { label: 'Kelola event', href: '/login' },
            { label: 'Verifikasi event', href: '/login' },
            { label: 'Stakeholder', href: '/login' },
            { label: 'Forum diskusi', href: '/login' },
        ],
    },
    {
        judul: 'Bantuan',
        tautan: [
            { label: 'Masuk ke akun', href: '/login' },
            { label: 'Buat akun', href: '/register' },
            { label: 'Lupa kata sandi', href: '/forgot-password' },
            { label: 'Kebijakan privasi', href: '/#tentang' },
        ],
    },
];
</script>

<template>
    <div class="min-h-svh bg-background text-foreground">
        <header
            class="sticky top-0 z-40 border-b border-border/70 bg-background/85 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-[72px] max-w-[1200px] items-center justify-between gap-6 px-6"
            >
                <div class="flex min-w-0 items-center gap-10">
                    <Link
                        href="/"
                        class="flex shrink-0 items-center"
                        aria-label="Beranda Lokamitra"
                    >
                        <LokamitraLogo />
                    </Link>

                    <nav
                        class="hidden items-center gap-7 text-[15px] font-medium text-muted-foreground lg:flex"
                    >
                        <a
                            href="/#event"
                            class="transition-colors hover:text-primary"
                        >
                            Event
                        </a>
                        <a
                            href="/#fitur"
                            class="transition-colors hover:text-primary"
                        >
                            Fitur
                        </a>
                        <a
                            href="/#tentang"
                            class="transition-colors hover:text-primary"
                        >
                            Tentang
                        </a>
                    </nav>
                </div>

                <nav class="flex items-center gap-2 sm:gap-3">
                    <template v-if="user">
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <button
                                    type="button"
                                    class="flex size-9 items-center justify-center rounded-full bg-primary text-xs font-bold text-white"
                                    data-test="sidebar-menu-button"
                                >
                                    {{ getInitials(user.name) }}
                                </button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                class="min-w-56 rounded-lg"
                                align="end"
                                :side-offset="8"
                            >
                                <UserMenuContent :user="user" />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </template>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="inline-flex items-center gap-1.5 rounded-md px-3 py-2 text-sm font-semibold text-foreground transition-colors hover:text-primary"
                            data-test="tombol-masuk"
                        >
                            <LogIn class="size-4" /> Masuk
                        </Link>
                    </template>
                    <a
                        href="/#event"
                        class="inline-flex h-10 items-center gap-2 rounded-md bg-[#141414] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#2e2e2e] dark:bg-white dark:text-[#141414] dark:hover:bg-white/90"
                    >
                        <CalendarDays class="size-4" />
                        <span class="hidden sm:inline">Jelajahi Event</span>
                        <span class="sm:hidden">Event</span>
                    </a>
                </nav>
            </div>
        </header>

        <main>
            <slot />
        </main>

        <footer class="border-t border-border bg-secondary/50 dark:bg-card/40">
            <div class="mx-auto max-w-[1140px] px-6 py-16">
                <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-2">
                        <LokamitraLogo />
                        <p
                            class="mt-4 max-w-xs text-sm leading-relaxed text-muted-foreground"
                        >
                            Platform yang menghubungkan penyelenggara,
                            pemerintah daerah, vendor, komunitas, akademisi, dan
                            media dalam satu ruang kerja event.
                        </p>
                    </div>

                    <div
                        v-for="kolom in kolomFooter"
                        :key="kolom.judul"
                        class="text-sm"
                    >
                        <h4 class="mb-3.5 font-semibold text-foreground">
                            {{ kolom.judul }}
                        </h4>
                        <ul class="space-y-2.5 text-muted-foreground">
                            <li
                                v-for="tautan in kolom.tautan"
                                :key="tautan.label"
                            >
                                <a
                                    :href="tautan.href"
                                    class="transition-colors hover:text-foreground hover:underline"
                                >
                                    {{ tautan.label }}
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div
                    class="mt-12 flex flex-col gap-4 border-t border-border pt-6 text-[13px] text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
                >
                    <p>
                        &copy; {{ tahun }} Lokamitra &middot; Platform event
                        kota
                    </p>
                    <div class="flex flex-wrap items-center gap-5">
                        <a href="/#event" class="hover:text-foreground">
                            Event
                        </a>
                        <a href="/#fitur" class="hover:text-foreground">
                            Fitur
                        </a>
                        <a href="/#tentang" class="hover:text-foreground">
                            Tentang
                        </a>
                        <Link :href="login()" class="hover:text-foreground">
                            Masuk
                        </Link>
                    </div>
                </div>
            </div>
        </footer>

        <Toaster />
    </div>
</template>
