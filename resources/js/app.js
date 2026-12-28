import Alpine from 'alpinejs';
import checkIn from './check-in.js';
import homeMotion from './home-motion.js';
import siteNavbar from './site-navbar.js';

window.Alpine = Alpine;

Alpine.data('checkIn', checkIn);
Alpine.data('siteNavbar', siteNavbar);

Alpine.start();

homeMotion();

// three.js cukup besar, jadi baru diunduh saat <x-room-map> hampir terlihat.
const roomMaps = document.querySelectorAll('[data-room-map]');
const roomMapObserver = new IntersectionObserver((entries) => {
    if (entries.some((entry) => entry.isIntersecting)) {
        roomMapObserver.disconnect();
        import('./room-map/index.js').then(({ mountRoomMaps }) => mountRoomMaps());
    }
}, { rootMargin: '600px' });

roomMaps.forEach((map) => roomMapObserver.observe(map));
