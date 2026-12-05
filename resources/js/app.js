

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Room Map 3D (Arya): three.js hanya diunduh di halaman yang memakai komponen <x-room-map>.
if (document.querySelector('[data-room-map]')) {
    import('./room-map/index.js').then(({ mountRoomMaps }) => mountRoomMaps());
}
