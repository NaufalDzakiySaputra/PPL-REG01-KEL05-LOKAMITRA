// Pembantu tampilan jadwal (timeline/kalender) yang dipakai bersama semua peran.
// Waktu dari server berbentuk "YYYY-MM-DDTHH:mm" tanpa zona waktu, jadi
// dipecah sebagai teks agar tidak bergeser oleh zona waktu browser.

export type ItemJadwal = {
    id: number;
    judul: string;
    deskripsi: string | null;
    mulai: string;
    selesai: string | null;
    // Waktu agenda terakhir diubah EO; null jika belum pernah diubah.
    diperbarui?: string | null;
    // 'rundown' (agenda event, bawaan) atau 'tenggat' (tugas milik akun).
    jenis?: 'rundown' | 'tenggat';
    // Status tugas, hanya untuk jenis 'tenggat'.
    status?: string | null;
};

export type SelKalender = {
    kunci: string;
    hari: number;
    dalamBulan: boolean;
};

const dua = (angka: number): string => String(angka).padStart(2, '0');

export const namaHari = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

export function kunciTanggal(waktu: string): string {
    return waktu.slice(0, 10);
}

export function jamDari(waktu: string): string {
    return waktu.slice(11, 16);
}

export function bukaTanggal(kunci: string): Date {
    const [tahun, bulan, hari] = kunci.split('-').map(Number);

    return new Date(tahun, bulan - 1, hari);
}

export function kunciDariDate(tanggal: Date): string {
    return `${tanggal.getFullYear()}-${dua(tanggal.getMonth() + 1)}-${dua(tanggal.getDate())}`;
}

export function labelTanggalPanjang(kunci: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(bukaTanggal(kunci));
}

export function labelTanggalPendek(kunci: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
    }).format(bukaTanggal(kunci));
}

export function labelBulan(tanggal: Date): string {
    return new Intl.DateTimeFormat('id-ID', {
        month: 'long',
        year: 'numeric',
    }).format(tanggal);
}

// "Diperbarui 14 Des, 09:12" untuk agenda yang pernah diubah.
export function labelDiperbarui(item: ItemJadwal): string | null {
    return item.diperbarui
        ? `Diperbarui ${labelTanggalPendek(kunciTanggal(item.diperbarui))}, ${jamDari(item.diperbarui)}`
        : null;
}

export const labelStatusTugas: Record<string, string> = {
    belum_mulai: 'Belum mulai',
    berjalan: 'Berjalan',
    selesai: 'Selesai',
};

export function kunciItem(item: ItemJadwal): string {
    return `${item.jenis ?? 'rundown'}-${item.id}`;
}

// Teks waktu di atas judul: jam agenda, atau "Tenggat 16:00" untuk tugas.
export function labelWaktuItem(item: ItemJadwal): string {
    return item.jenis === 'tenggat'
        ? `Tenggat ${jamDari(item.mulai)}`
        : labelJam(item);
}

// "08:00 - 09:00", atau "08:00" bila tidak ada waktu selesai.
export function labelJam(item: ItemJadwal): string {
    if (!item.selesai) {
        return jamDari(item.mulai);
    }

    return kunciTanggal(item.selesai) === kunciTanggal(item.mulai)
        ? `${jamDari(item.mulai)} - ${jamDari(item.selesai)}`
        : `${jamDari(item.mulai)} - ${labelTanggalPendek(kunciTanggal(item.selesai))} ${jamDari(item.selesai)}`;
}

export function kelompokkanPerTanggal(
    items: ItemJadwal[],
): Map<string, ItemJadwal[]> {
    const peta = new Map<string, ItemJadwal[]>();
    const urut = [...items].sort((a, b) => a.mulai.localeCompare(b.mulai));

    for (const item of urut) {
        const kunci = kunciTanggal(item.mulai);
        peta.set(kunci, [...(peta.get(kunci) ?? []), item]);
    }

    return peta;
}

// Sel kalender untuk satu bulan, minggu dimulai hari Senin.
export function susunSelBulan(bulanAktif: Date): SelKalender[] {
    const tahun = bulanAktif.getFullYear();
    const bulan = bulanAktif.getMonth();
    const hariPertama = new Date(tahun, bulan, 1);
    const awalan = (hariPertama.getDay() + 6) % 7;
    const jumlahHari = new Date(tahun, bulan + 1, 0).getDate();
    const total = Math.ceil((awalan + jumlahHari) / 7) * 7;

    return Array.from({ length: total }, (_, indeks) => {
        const tanggal = new Date(tahun, bulan, indeks - awalan + 1);

        return {
            kunci: kunciDariDate(tanggal),
            hari: tanggal.getDate(),
            dalamBulan: tanggal.getMonth() === bulan,
        };
    });
}
