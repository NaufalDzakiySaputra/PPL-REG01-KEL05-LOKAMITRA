// Tipe bersama untuk keputusan kerja sama EO-vendor (F-08 / PBI-051).

export type StatusKerjaSama = 'menunggu' | 'diterima' | 'ditolak';

// Ajakan yang dilihat vendor.
export type AjakanVendor = {
    id: number;
    event: {
        id: number;
        nama: string;
        lokasi: string | null;
    } | null;
    pesan: string | null;
    status: StatusKerjaSama;
    tanggal_respons: string | null;
    catatan_respons: string | null;
};

// Ajakan yang dilihat EO beserta keputusan vendor.
export type AjakanEo = {
    id: number;
    event: {
        id: number;
        nama: string;
    } | null;
    stakeholder: {
        id: number;
        nama: string;
        kategori: string;
    } | null;
    pesan: string | null;
    status: StatusKerjaSama;
    tanggal_respons: string | null;
    catatan_respons: string | null;
};

export const labelStatus: Record<StatusKerjaSama, string> = {
    menunggu: 'Menunggu keputusan',
    diterima: 'Diterima',
    ditolak: 'Ditolak',
};
