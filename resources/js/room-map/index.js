import { RoomMap } from './room-map.js';

export function mountRoomMaps(scope = document) {
    for (const element of scope.querySelectorAll('[data-room-map]')) {
        if (! element.roomMap) {
            new RoomMap(element);
        }
    }
}

export { RoomMap };
