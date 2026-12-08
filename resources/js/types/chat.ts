// Tipe bersama untuk Group Chat event (F-08 / PBI-049).

export type PenggunaChat = {
    id: number;
    name: string;
    role: string;
};

export type PesanChat = {
    id: number;
    isi_pesan: string;
    waktu_kirim: string;
    pengirim: PenggunaChat | null;
};

export type AnggotaChat = {
    id: number;
    nama: string;
    peran: string;
};

export type EventChat = {
    id: number;
    nama: string;
};

export type RuangChatRingkas = {
    id: number;
    nama: string;
    event: {
        id: number;
        nama: string;
    };
    anggota: number;
    pesan_terakhir: string | null;
    waktu_terakhir: string | null;
    href: string;
};

export type RuangChatDetail = {
    id: number;
    nama: string;
    event: {
        id: number;
        nama: string;
    };
    anggota: AnggotaChat[];
};

export type DaftarPesanChatRespons = {
    data: PesanChat[];
};

export type KirimPesanChatRespons = {
    message: string;
    data: PesanChat;
};
