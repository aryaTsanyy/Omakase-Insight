import { RoomMap } from './room-map.js';

/**
 * Pasang Room Map 3D ke setiap elemen [data-room-map] di halaman (dibuat oleh komponen Blade <x-room-map>).
 * Dimuat terpisah dari app.js (dynamic import), jadi three.js hanya diunduh di halaman yang punya peta.
 */
export function mountRoomMaps(scope = document) {
    for (const element of scope.querySelectorAll('[data-room-map]')) {
        if (! element.roomMap) {
            new RoomMap(element);
        }
    }
}

export { RoomMap };
