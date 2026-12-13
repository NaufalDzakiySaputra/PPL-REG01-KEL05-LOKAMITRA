<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { MessageSquare, Plus, Trash2, Users } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import DashCard from '@/components/dashboard/DashCard.vue';
import StatCard from '@/components/dashboard/StatCard.vue';
import Button from '@/components/ui/button/Button.vue';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import type { EventChat, RuangChatRingkas } from '@/types/chat';

// Daftar ruang chat per event (F-08 / PBI-049). Komponen ini dipakai
// bersama oleh enam peran; hanya EO yang mendapat formulir pembuatan ruang.
const props = defineProps<{
    events: EventChat[];
    ruang: RuangChatRingkas[];
    awalan: string;
    bolehBuatRuang: boolean;
}>();

const eventTerpilihId = ref<number | null>(props.events[0]?.id ?? null);

const form = useForm({
    event_id: props.events[0]?.id ?? 0,
    nama_grup: '',
});

watch(eventTerpilihId, (nilai) => {
    form.event_id = nilai ?? 0;
});

function buatRuang(): void {
    form.post('/eo/chat', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('nama_grup');
        },
    });
}

const hapusForm = useForm({});

function hapusRuang(item: RuangChatRingkas): void {
    if (
        !window.confirm(
            `Hapus ruang "${item.nama}"? Semua pesan di dalamnya ikut terhapus.`,
        )
    ) {
        return;
    }

    hapusForm.delete(`/eo/chat/${item.id}`, { preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col gap-4 p-4 md:p-6" data-test="chat-index">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold">Group Chat</h1>
                <p class="text-sm text-neutral-600 dark:text-muted-foreground">
                    Ruang koordinasi event. Pilih ruang untuk membaca dan
                    mengirim pesan.
                </p>
            </div>
        </header>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <StatCard
                aksen="admin"
                label="Ruang chat"
                :nilai="props.ruang.length"
                catatan="Ruang yang bisa Anda buka"
            />
            <StatCard
                aksen="admin"
                label="Event dikelola"
                :nilai="props.events.length"
                catatan="Event yang bisa dibuatkan ruang"
            />
        </section>

        <div class="grid gap-4 lg:grid-cols-[3fr_2fr]">
            <DashCard judul="Daftar ruang">
                <template #aksi>
                    <span class="text-xs text-neutral-500">
                        {{ props.ruang.length }} ruang
                    </span>
                </template>

                <ul
                    v-if="props.ruang.length > 0"
                    class="divide-y divide-neutral-200/80"
                    data-test="daftar-ruang-chat"
                >
                    <li
                        v-for="item in props.ruang"
                        :key="item.id"
                        class="flex items-start justify-between gap-3 py-3"
                    >
                        <Link
                            :href="item.href"
                            class="group flex min-w-0 flex-1 items-start gap-3"
                            :data-test="`ruang-chat-${item.id}`"
                        >
                            <span
                                class="mt-0.5 rounded-lg bg-[#245C3B]/10 p-2 text-[#245C3B] dark:text-emerald-400"
                            >
                                <MessageSquare class="size-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span
                                    class="flex flex-wrap items-center gap-2 font-bold group-hover:underline"
                                >
                                    {{ item.nama }}
                                </span>
                                <span
                                    class="mt-0.5 line-clamp-1 block text-sm text-neutral-600 dark:text-muted-foreground"
                                >
                                    {{
                                        item.pesan_terakhir ??
                                        'Belum ada pesan.'
                                    }}
                                </span>
                                <span
                                    class="mt-1 flex flex-wrap items-center gap-2 text-xs text-neutral-500 dark:text-muted-foreground"
                                >
                                    <span>{{ item.event.nama }}</span>
                                    <span>&middot;</span>
                                    <span
                                        class="inline-flex items-center gap-1"
                                    >
                                        <Users class="size-3.5" />
                                        {{ item.anggota }} anggota
                                    </span>
                                    <span v-if="item.waktu_terakhir">
                                        &middot; {{ item.waktu_terakhir }}
                                    </span>
                                </span>
                            </span>
                        </Link>
                        <Button
                            v-if="props.bolehBuatRuang"
                            variant="ghost"
                            size="icon-sm"
                            class="text-destructive hover:text-destructive"
                            :disabled="hapusForm.processing"
                            :aria-label="`Hapus ruang ${item.nama}`"
                            :data-test="`hapus-ruang-chat-${item.id}`"
                            @click="hapusRuang(item)"
                        >
                            <Trash2 class="size-4" />
                        </Button>
                    </li>
                </ul>

                <p
                    v-else
                    class="py-6 text-center text-sm text-neutral-500"
                    data-test="ruang-kosong"
                >
                    Belum ada ruang chat yang bisa Anda buka.
                </p>
            </DashCard>

            <div class="flex flex-col gap-4">
                <DashCard
                    v-if="props.bolehBuatRuang"
                    judul="Buat ruang chat"
                    data-test="buat-ruang-chat"
                >
                    <form
                        v-if="props.events.length > 0"
                        class="flex flex-col gap-3"
                        @submit.prevent="buatRuang"
                    >
                        <div
                            v-if="form.hasErrors"
                            class="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
                            data-test="ringkasan-error-chat"
                        >
                            <p class="font-medium">Periksa kembali formulir:</p>
                            <ul class="mt-1 list-inside list-disc">
                                <li
                                    v-for="(pesan, bidang) in form.errors"
                                    :key="bidang"
                                >
                                    {{ bidang }}: {{ pesan }}
                                </li>
                            </ul>
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="chat-event">Event</Label>
                            <select
                                id="chat-event"
                                v-model.number="eventTerpilihId"
                                class="flex h-9 w-full rounded-md border border-neutral-200 bg-white px-3 py-1 text-sm shadow-sm"
                                data-test="pilih-event-chat"
                            >
                                <option
                                    v-for="event in props.events"
                                    :key="event.id"
                                    :value="event.id"
                                >
                                    {{ event.nama }}
                                </option>
                            </select>
                            <InputError :message="form.errors.event_id" />
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label for="chat-nama">Nama ruang</Label>
                            <Input
                                id="chat-nama"
                                v-model="form.nama_grup"
                                placeholder="Contoh: Koordinasi panggung"
                                maxlength="100"
                                data-test="nama-ruang-chat"
                            />
                            <InputError :message="form.errors.nama_grup" />
                        </div>

                        <Button
                            type="submit"
                            class="w-fit bg-[#245C3B] text-white hover:bg-[#1c4a2f]"
                            :disabled="form.processing"
                            data-test="simpan-ruang-chat"
                        >
                            <Plus class="size-4" />
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : 'Buat ruang chat'
                            }}
                        </Button>
                    </form>

                    <p
                        v-else
                        class="py-6 text-center text-sm text-neutral-500"
                        data-test="belum-ada-event-chat"
                    >
                        Belum ada event terpublikasi yang bisa dibuatkan ruang
                        chat.
                    </p>
                </DashCard>

                <DashCard v-else judul="Tentang group chat">
                    <p
                        class="text-sm text-neutral-600 dark:text-muted-foreground"
                    >
                        Group chat dipakai untuk koordinasi peserta event.
                    </p>
                </DashCard>
            </div>
        </div>
    </div>
</template>
