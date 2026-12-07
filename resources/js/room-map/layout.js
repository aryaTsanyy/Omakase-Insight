/**
 * Denah ruangan The Pause untuk Room Map 3D (Figma: komponen "Room Map 3D", symbol 84:1323).
 *
 * Semua ukuran dalam piksel Figma dilihat dari atas (x ke kanan, z ke depan/pintu), lalu dibagi 100 saat dibangun,
 * jadi ruangan kira-kira 8,6 x 3,3 satuan. Tinggi (h) sudah dalam satuan three.js.
 * Kode kursi harus sama dengan kolom seats.code (B1–B3 Brewer Bar, T1–T5 meja bersama).
 */
export const ROOM = { width: 860, depth: 330 };

export const WALL = { height: 0.7, thickness: 8 };

/** Kotak padat: x/z = sudut kiri-belakang, w/d = lebar/dalam, h = tinggi. */
export const WALLS = [
    { name: 'Wall back', x: 0, z: 0, w: 860, d: 8, h: WALL.height },
    { name: 'Wall left', x: 0, z: 0, w: 8, d: 322, h: WALL.height },
    { name: 'Wall right', x: 852, z: 0, w: 8, d: 322, h: WALL.height },
    { name: 'Curb left', x: 0, z: 322, w: 85, d: 8, h: 0.1 },
    { name: 'Curb right', x: 205, z: 322, w: 655, d: 8, h: 0.1 },
];

/** Meja bersama (Daily café) dan Brewer Bar bentuk U yang terbuka ke depan. */
export const FURNITURE = [
    { name: 'Shared table', x: 14, z: 16, w: 450, d: 122, h: 0.3 },
    { name: 'Brewer bar left', x: 572, z: 16, w: 82, d: 228, h: 0.55 },
    { name: 'Brewer bar right', x: 764, z: 16, w: 80, d: 228, h: 0.55 },
    { name: 'Brewer bar back', x: 654, z: 16, w: 110, d: 56, h: 0.55 },
];

/** Pusat tiap kursi (stool bulat). */
export const SEATS = [
    { code: 'B1', zone: 'bar', x: 524, z: 66 },
    { code: 'B2', zone: 'bar', x: 524, z: 138 },
    { code: 'B3', zone: 'bar', x: 524, z: 210 },
    { code: 'T1', zone: 'table', x: 62, z: 178 },
    { code: 'T2', zone: 'table', x: 148, z: 178 },
    { code: 'T3', zone: 'table', x: 236, z: 178 },
    { code: 'T4', zone: 'table', x: 324, z: 178 },
    { code: 'T5', zone: 'table', x: 412, z: 178 },
];

export const STOOL = { radius: 21, height: 0.24 };

export const ENTRANCE = { x: 138, z: 300, label: { x: 138, z: 318 } };

export const PLANT = { x: 44, z: 290 };

export const BREWER_LABEL = { x: 709, z: 160 };

/** Catatan di atas zona yang tidak dipakai layanan ini (mis. meja bersama saat memilih kursi Omakase). */
export const ZONE_NOTES = {
    table: { text: 'Bukan untuk sesi Omakase', x: 239, z: 77, y: 0.3 },
    bar: { text: 'Khusus sesi Omakase', x: 709, z: 44, y: 0.55 },
};

/** Warna dari Figma (Foundations + komponen Room Map 3D). */
export const COLORS = {
    outline: 0x431d0d,
    outlineMuted: 0xb89c86,
    floorTop: 0xf5f1eb,
    floorSide: 0xe4d9ce,
    wallTop: 0xeee8e1,
    wallSide: 0xb89c86,
    furnitureTop: 0xded2c7,
    furnitureSide: 0xb89c86,
    shadow: 0x2b231f,
    cone: 0xded2c7,
    leaf: 0xe9dfd4,
};

/**
 * Tampilan kursi per status. "inactive" = kursi yang tidak ada di respons API (zona lain), "hover" hanya saat
 * kursi tersedia disorot di mode pilih.
 */
export const SEAT_STYLES = {
    available: { top: 0xf7f5f0, side: 0xb89c86, outline: 0x431d0d },
    hover: { top: 0xeee8e1, side: 0xb89c86, outline: 0x431d0d },
    selected: { top: 0x2b231f, side: 0x1c1613, outline: 0x2b231f },
    held: { top: 0xded2c7, side: 0xc9b8a8, outline: 0xb89c86 },
    booked: { top: 0xded2c7, side: 0xc9b8a8, outline: 0xb89c86 },
    blocked: { top: 0xe8e1d9, side: 0xd5c8bb, outline: 0xc9b8a8 },
    inactive: { top: 0xf5f1eb, side: 0xe4d9ce, outline: 0xc9b8a8 },
};

export const STATUS_LABELS = {
    available: 'Tersedia',
    selected: 'Dipilih',
    held: 'Ditahan',
    booked: 'Terisi',
    blocked: 'Ditutup',
    inactive: 'Tidak dipakai',
};
