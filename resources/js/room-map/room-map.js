import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { CSS2DObject, CSS2DRenderer } from 'three/addons/renderers/CSS2DRenderer.js';
import {
    BREWER_LABEL,
    COLORS,
    ENTRANCE,
    FURNITURE,
    PLANT,
    ROOM,
    SEAT_STYLES,
    SEATS,
    STATUS_LABELS,
    STOOL,
    WALL,
    WALLS,
    ZONE_NOTES,
} from './layout.js';
import { injectStyles } from './styles.js';

const UNIT = 1 / 100;
const SLAB = 0.08;
const DEFAULT_VIEW = { polar: 0.5, azimuth: 0, distance: 20 };
// Geser horizontal sebanding tinggi (proyeksi oblique ala Figma): sisi kiri benda ikut terlihat, tepi depan tetap datar.
const OBLIQUE_SHEAR = 0.2;
const COMPACT_BELOW = 520; // px lebar peta; di bawah ini label kursi disembunyikan (Figma mobile)
const MOVE_TOLERANCE = 6;

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const coarsePointer = window.matchMedia('(pointer: coarse)').matches;

/** Titik di lantai (y = 0) dari koordinat denah Figma. */
function floorPoint(x, z, y = 0) {
    return new THREE.Vector3((x - ROOM.width / 2) * UNIT, y, (z - ROOM.depth / 2) * UNIT);
}

function basic(color, options = {}) {
    return new THREE.MeshBasicMaterial({ color, polygonOffset: true, polygonOffsetFactor: 1, polygonOffsetUnits: 1, ...options });
}

function outline(geometry, color, thresholdAngle = 1) {
    return new THREE.LineSegments(new THREE.EdgesGeometry(geometry, thresholdAngle), new THREE.LineBasicMaterial({ color }));
}

/** Bayangan lembut (tekstur kanvas buram) di lantai, sedikit bergeser ke depan seperti di Figma. */
function softShadowTexture(shape) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 128;
    const context = canvas.getContext('2d');
    context.filter = 'blur(10px)';
    context.fillStyle = '#000';
    if (shape === 'circle') {
        context.beginPath();
        context.arc(64, 64, 40, 0, Math.PI * 2);
        context.fill();
    } else {
        context.fillRect(22, 22, 84, 84);
    }

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;

    return texture;
}

function label(className, text) {
    const wrapper = document.createElement('div');
    const element = document.createElement('div');
    element.className = className;
    element.textContent = text;
    wrapper.append(element);

    return { object: new CSS2DObject(wrapper), element };
}

/**
 * Room Map 3D: denah The Pause dengan 8 kursi yang diwarnai per status dari API, diperbarui tiap beberapa detik.
 *
 * Mode "select" (wizard): peta tidak menyimpan pilihan sendiri. Klik kursi mengirim event `room-map-toggle`
 * ({code}), kursi pilihan yang diambil orang lain mengirim `room-map-lost` ({codes}), dan pilihan terkini dibaca dari
 * atribut data-selected di kartu komponen (diikat Alpine). Jadi Alpine dan validasi server tetap sumber kebenaran.
 * Tombol kursi cadangan [data-room-map-seat] di kartu yang sama ikut diatur di sini (tetap jalan tanpa WebGL).
 * Mode "readonly" (dashboard admin): hanya tampil.
 */
export class RoomMap {
    constructor(root) {
        this.root = root;
        this.mode = root.dataset.mode === 'select' ? 'select' : 'readonly';
        this.url = root.dataset.url;
        this.max = Number(root.dataset.max) || Infinity;
        this.interval = Math.max(2000, Number(root.dataset.interval) || 5000);
        this.card = root.closest('[data-room-map-card]') ?? root.parentElement;
        this.buttons = new Map([...this.card.querySelectorAll('[data-room-map-seat]')].map((button) => [button.dataset.roomMapSeat, button]));
        this.statuses = this.parseStatuses(JSON.parse(root.dataset.initial || '[]'));
        this.selected = new Set();
        this.seats = new Map();
        this.hovered = null;
        this.dirty = true;
        this.visible = true;
        this.pollTimer = null;
        this.toastTimer = null;
        this.announcer = this.card.querySelector('[data-room-map-announcer]');
        // Dashboard admin: chip mode (reservasi, pembayaran, checkin, sesi) memilih label kursi dari `modes` di API.
        this.view = this.card.dataset.view || null;

        injectStyles();
        root.classList.add('rm-root');
        root.dataset.mode = this.mode;
        root.roomMap = this;

        this.has3d = this.createRenderer();
        if (this.has3d) {
            this.buildRoom();
            this.buildSeats();
            this.buildOverlay();
            this.bindCanvasEvents();
            this.resize();
            this.tick();
        } else {
            // Tanpa WebGL: tombol kursi cadangan jadi satu-satunya cara memilih, jadi tampilkan juga di layar lebar.
            this.card.querySelector('[data-room-map-buttons]')?.classList.remove('sm:sr-only');
        }

        this.bindSharedEvents();
        this.syncSelection();
        this.poll();
    }

    // ---- Setup -------------------------------------------------------------------------------------------------

    createRenderer() {
        try {
            this.renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        } catch {
            const hint = this.mode === 'select' ? ' Pakai tombol kursi di bawah.' : '';
            this.root.innerHTML = `<div class="rm-fallback">Peta 3D tidak bisa ditampilkan di perangkat ini.${hint}</div>`;
            this.root.style.aspectRatio = 'auto';

            return false;
        }

        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        this.renderer.setClearColor(0x000000, 0);
        this.renderer.domElement.setAttribute('aria-hidden', 'true');
        this.root.replaceChildren(this.renderer.domElement);

        this.labelRenderer = new CSS2DRenderer();
        this.labelRenderer.domElement.className = 'rm-labels';
        this.labelRenderer.domElement.setAttribute('aria-hidden', 'true');
        this.root.append(this.labelRenderer.domElement);

        this.scene = new THREE.Scene();
        this.world = new THREE.Group();
        this.world.matrixAutoUpdate = false;
        this.world.matrix.makeShear(0, 0, OBLIQUE_SHEAR, 0, 0, 0);
        this.scene.add(this.world);
        this.camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 100);
        const { polar, azimuth, distance } = DEFAULT_VIEW;
        this.camera.position.setFromSphericalCoords(distance, polar, azimuth);
        this.camera.lookAt(0, 0, 0);

        if (! coarsePointer) {
            this.controls = new OrbitControls(this.camera, this.renderer.domElement);
            Object.assign(this.controls, {
                enablePan: false,
                enableZoom: false,
                enableDamping: ! reducedMotion,
                dampingFactor: 0.12,
                rotateSpeed: 0.45,
                minPolarAngle: 0.15,
                maxPolarAngle: 1.05,
                minAzimuthAngle: azimuth - 0.7,
                maxAzimuthAngle: azimuth + 0.7,
            });
            this.controls.saveState();
            this.controls.addEventListener('change', () => {
                this.dirty = true;
                this.resetButton?.classList.toggle('is-visible', this.isRotated());
            });
        }

        return true;
    }

    buildRoom() {
        const room = new THREE.Group();
        this.world.add(room);

        // Lantai (slab tipis di bawah y = 0)
        this.addBox(room, { x: 0, z: 0, w: ROOM.width, d: ROOM.depth, h: SLAB }, {
            top: COLORS.floorTop, side: COLORS.floorSide, outline: COLORS.outline, baseY: -SLAB,
        });

        // Kerucut pandang dari pintu masuk, jalur pintu, dan penanda "IN"
        const cone = new THREE.Mesh(
            new THREE.CircleGeometry(1.7, 40, THREE.MathUtils.degToRad(14), THREE.MathUtils.degToRad(42)),
            new THREE.MeshBasicMaterial({ color: COLORS.cone, transparent: true, opacity: 0.75, depthWrite: false }),
        );
        cone.rotation.x = -Math.PI / 2;
        cone.position.copy(floorPoint(ENTRANCE.x, ENTRANCE.z, 0.002));
        room.add(cone);

        const marker = new THREE.Mesh(new THREE.CircleGeometry(0.055, 24), basic(0xf7f5f0));
        marker.rotation.x = -Math.PI / 2;
        marker.position.copy(floorPoint(ENTRANCE.x, ENTRANCE.z, 0.004));
        marker.add(outline(marker.geometry, COLORS.outline));
        room.add(marker);

        // Ayunan daun pintu: seperempat lingkaran dari engsel di ujung Curb left
        const swing = Array.from({ length: 25 }, (_, step) => {
            const angle = (-Math.PI / 2) * (step / 24);

            return floorPoint(85, 326, 0.004).add(new THREE.Vector3(Math.cos(angle) * 0.5, 0, Math.sin(angle) * 0.5));
        });
        room.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(swing), new THREE.LineBasicMaterial({ color: COLORS.outlineMuted })));

        const path = new THREE.Line(
            new THREE.BufferGeometry().setFromPoints([floorPoint(ENTRANCE.x + 6, ENTRANCE.z + 3, 0.004), floorPoint(200, 326, 0.004)]),
            new THREE.LineDashedMaterial({ color: COLORS.outlineMuted, dashSize: 0.05, gapSize: 0.04 }),
        );
        path.computeLineDistances();
        room.add(path);

        // Dinding dan bibir depan (pintu di antara Curb left dan Curb right)
        for (const wall of WALLS) {
            this.addBox(room, wall, { top: COLORS.wallTop, side: COLORS.wallSide, outline: COLORS.outline });
        }

        // Meja bersama dan Brewer Bar, dengan bayangan lembut
        const shadowTexture = softShadowTexture('rect');
        for (const item of FURNITURE) {
            this.addShadow(room, item, shadowTexture);
            this.addBox(room, item, { top: COLORS.furnitureTop, side: COLORS.furnitureSide, outline: COLORS.outline });
        }

        // Tanaman pot di dekat pintu
        const pot = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.09, 0.14, 28), [basic(COLORS.furnitureSide), basic(COLORS.furnitureTop), basic(COLORS.furnitureSide)]);
        pot.position.copy(floorPoint(PLANT.x, PLANT.z, 0.07));
        pot.add(outline(pot.geometry, COLORS.outline, 20));
        room.add(pot);

        const leafGeometry = new THREE.CircleGeometry(0.1, 24);
        leafGeometry.scale(0.7, 1.9, 1);
        [[-0.06, -0.5, 0.25], [0.07, 0.9, -0.35]].forEach(([offset, tilt, turn]) => {
            const leaf = new THREE.Mesh(leafGeometry, basic(COLORS.leaf, { side: THREE.DoubleSide }));
            leaf.position.copy(floorPoint(PLANT.x, PLANT.z, 0.3)).add(new THREE.Vector3(offset, 0, 0));
            leaf.rotation.set(0, turn, tilt);
            leaf.add(outline(leafGeometry, COLORS.outline));
            room.add(leaf);
        });

        this.room = room;
    }

    addBox(parent, { x, z, w, d, h }, { top, side, outline: outlineColor, baseY = 0 }) {
        const geometry = new THREE.BoxGeometry(w * UNIT, h, d * UNIT);
        const sideMaterial = basic(side);
        const mesh = new THREE.Mesh(geometry, [sideMaterial, sideMaterial, basic(top), sideMaterial, sideMaterial, sideMaterial]);
        mesh.position.copy(floorPoint(x + w / 2, z + d / 2, baseY + h / 2));
        mesh.add(outline(geometry, outlineColor));
        parent.add(mesh);

        return mesh;
    }

    addShadow(parent, { x, z, w, d }, texture) {
        const shadow = new THREE.Mesh(
            new THREE.PlaneGeometry((w / 0.66) * UNIT, (d / 0.66) * UNIT),
            new THREE.MeshBasicMaterial({ color: COLORS.shadow, map: texture, transparent: true, opacity: 0.16, depthWrite: false }),
        );
        shadow.rotation.x = -Math.PI / 2;
        shadow.position.copy(floorPoint(x + w / 2 + 6, z + d / 2 + 14, 0.001));
        parent.add(shadow);
    }

    buildSeats() {
        const geometry = new THREE.CylinderGeometry(STOOL.radius * UNIT, STOOL.radius * UNIT * 0.94, STOOL.height, 40);
        const edges = new THREE.EdgesGeometry(geometry, 20);
        const shadowGeometry = new THREE.PlaneGeometry(STOOL.radius * UNIT * 3.4, STOOL.radius * UNIT * 3.4);
        const shadowMaterial = new THREE.MeshBasicMaterial({
            color: COLORS.shadow, map: softShadowTexture('circle'), transparent: true, opacity: 0.22, depthWrite: false,
        });

        for (const seat of SEATS) {
            const group = new THREE.Group();
            group.position.copy(floorPoint(seat.x, seat.z));

            const shadow = new THREE.Mesh(shadowGeometry, shadowMaterial);
            shadow.rotation.x = -Math.PI / 2;
            shadow.position.set(0.03, 0.001, 0.06);
            group.add(shadow);

            const side = basic(SEAT_STYLES.available.side);
            const top = basic(SEAT_STYLES.available.top);
            const mesh = new THREE.Mesh(geometry, [side, top, side]);
            mesh.position.y = STOOL.height / 2;
            mesh.userData.code = seat.code;
            const line = new THREE.LineSegments(edges, new THREE.LineBasicMaterial({ color: SEAT_STYLES.available.outline }));
            mesh.add(line);
            group.add(mesh);

            const pill = label('rm-pill', seat.code);
            pill.object.position.set(0, 0.74, -0.1);
            pill.element.dataset.code = seat.code;
            group.add(pill.object);

            this.world.add(group);
            this.seats.set(seat.code, { ...seat, mesh, top, side, line, pill: pill.element, lift: 0 });
        }
    }

    buildOverlay() {
        const brewer = label('rm-brewer', 'The brewer');
        brewer.object.position.copy(floorPoint(BREWER_LABEL.x, BREWER_LABEL.z));
        this.world.add(brewer.object);

        const entrance = label('rm-in', 'IN');
        entrance.object.position.copy(floorPoint(ENTRANCE.label.x, ENTRANCE.label.z));
        this.world.add(entrance.object);

        this.notes = {};
        for (const [zone, note] of Object.entries(ZONE_NOTES)) {
            const element = label('rm-note', note.text);
            element.object.position.copy(floorPoint(note.x, note.z, note.y));
            element.object.visible = false;
            this.world.add(element.object);
            this.notes[zone] = element.object;
        }

        this.hud = document.createElement('div');
        this.hud.className = 'rm-hud';
        this.hud.innerHTML = '<span class="rm-live-dot"></span><span data-text>Memuat status…</span>';
        this.root.append(this.hud);

        this.toast = document.createElement('div');
        this.toast.className = 'rm-toast';
        this.toast.setAttribute('aria-hidden', 'true');
        this.root.append(this.toast);

        if (this.controls) {
            this.resetButton = document.createElement('button');
            this.resetButton.type = 'button';
            this.resetButton.className = 'rm-reset';
            this.resetButton.textContent = 'Tampilan awal';
            this.resetButton.tabIndex = -1;
            this.resetButton.addEventListener('click', () => this.resetView());
            this.root.append(this.resetButton);
        }
    }

    bindCanvasEvents() {
        new ResizeObserver(() => this.resize()).observe(this.root);

        new IntersectionObserver(([entry]) => {
            this.visible = entry.isIntersecting;
            if (this.visible) {
                this.tick();
            }
        }).observe(this.root);

        const canvas = this.renderer.domElement;
        let downAt = null;
        canvas.addEventListener('pointerdown', (event) => { downAt = { x: event.clientX, y: event.clientY }; });
        canvas.addEventListener('pointerup', (event) => {
            if (downAt && Math.hypot(event.clientX - downAt.x, event.clientY - downAt.y) < MOVE_TOLERANCE) {
                const code = this.pick(event);
                if (code) {
                    this.choose(code);
                }
            }
            downAt = null;
        });
        canvas.addEventListener('pointermove', (event) => {
            if (event.pointerType === 'mouse' && event.buttons === 0) {
                this.setHovered(this.pick(event));
            }
        });
        canvas.addEventListener('pointerleave', () => this.setHovered(null));
        canvas.addEventListener('dblclick', () => this.resetView());

        this.labelRenderer.domElement.addEventListener('click', (event) => {
            const code = event.target.closest('.rm-pill')?.dataset.code;
            if (code) {
                this.choose(code);
            }
        });

    }

    bindSharedEvents() {
        document.addEventListener('visibilitychange', () => {
            if (! document.hidden) {
                this.poll();
            }
        });

        for (const [code, button] of this.buttons) {
            button.addEventListener('click', () => this.choose(code));
        }

        // Pilihan berubah di Alpine (klik peta, tombol cadangan, atau chip "Kursi dipilih") → warnai ulang.
        // Mode label berubah (chip mode dashboard admin, atribut data-view) → ganti label dengan memudar.
        new MutationObserver((mutations) => {
            if (mutations.some((mutation) => mutation.attributeName === 'data-view')) {
                this.switchView(this.card.dataset.view || null);
            }
            if (mutations.some((mutation) => mutation.attributeName === 'data-selected')) {
                this.syncSelection();
            }
        }).observe(this.card, { attributes: true, attributeFilter: ['data-selected', 'data-view'] });
    }

    /**
     * Ganti mode label (dashboard admin) dengan memudarkan label sebentar, tanpa permintaan baru ke server.
     */
    switchView(view) {
        if (view === this.view) {
            return;
        }
        const labels = this.labelRenderer?.domElement;
        clearTimeout(this.viewTimer);
        labels?.classList.add('rm-labels--switching');
        this.viewTimer = setTimeout(() => {
            this.view = view;
            this.refresh();
            labels?.classList.remove('rm-labels--switching');
        }, matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 150);
    }

    // ---- Data --------------------------------------------------------------------------------------------------

    parseStatuses(seats) {
        const statuses = new Map();
        for (const seat of Array.isArray(seats) ? seats : []) {
            if (seat && typeof seat.code === 'string' && STATUS_LABELS[seat.status]) {
                statuses.set(seat.code, { status: seat.status, label: seat.label ?? null, tone: seat.tone ?? null, modes: seat.modes ?? null });
            }
        }

        return statuses;
    }

    async poll() {
        clearTimeout(this.pollTimer);
        if (! this.url) {
            this.refresh();

            return;
        }

        if (! document.hidden) {
            try {
                const response = await fetch(this.url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (! response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                const payload = await response.json();
                this.applyStatuses(this.parseStatuses(payload.data));
                this.setHud('live', `Live · ${new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}`);
            } catch {
                this.setHud('offline', 'Status belum diperbarui, mencoba lagi…');
            }
        }

        this.pollTimer = setTimeout(() => this.poll(), this.interval);
    }

    /**
     * Terapkan status baru. Kursi yang sedang dipilih tapi sudah diambil orang lain dilaporkan lewat event
     * `room-map-lost` agar Alpine melepasnya; server tetap mengecek ulang saat form dikirim.
     */
    applyStatuses(statuses) {
        this.statuses = statuses;
        const lost = [...this.selected].filter((code) => statuses.get(code)?.status !== 'available');

        if (lost.length) {
            this.selected = new Set([...this.selected].filter((code) => ! lost.includes(code)));
            this.emit('room-map-lost', { codes: lost });
            this.notify(`Kursi ${lost.join(', ')} baru saja diambil tamu lain. Silakan pilih kursi lain.`);
        }

        this.refresh();

        this.emit('room-map-update', { seats: Object.fromEntries([...statuses].map(([code, seat]) => [code, seat.status])) });
    }

    syncSelection() {
        this.selected = new Set((this.card.dataset.selected ?? '').split(',').map((code) => code.trim()).filter(Boolean));
        this.refresh();
    }

    emit(name, detail) {
        this.root.dispatchEvent(new CustomEvent(name, { bubbles: true, detail }));
    }

    // ---- Interaksi ---------------------------------------------------------------------------------------------

    pick(event) {
        const rect = this.renderer.domElement.getBoundingClientRect();
        const pointer = new THREE.Vector2(
            ((event.clientX - rect.left) / rect.width) * 2 - 1,
            -((event.clientY - rect.top) / rect.height) * 2 + 1,
        );
        const raycaster = new THREE.Raycaster();
        raycaster.setFromCamera(pointer, this.camera);
        const hit = raycaster.intersectObjects([...this.seats.values()].map((seat) => seat.mesh), false)[0];

        return hit?.object.userData.code ?? null;
    }

    isSelectable(code) {
        return this.mode === 'select' && this.statuses.get(code)?.status === 'available';
    }

    choose(code) {
        if (this.mode !== 'select') {
            return;
        }

        const status = this.statuses.get(code)?.status;

        if (! status) {
            this.notify(`Kursi ${code} tidak dipakai untuk layanan ini.`);

            return;
        }

        if (status !== 'available') {
            this.notify(`Kursi ${code} ${STATUS_LABELS[status].toLowerCase()}.`);

            return;
        }

        if (! this.selected.has(code) && this.selected.size >= this.max) {
            this.notify(`Maksimal ${this.max} kursi per reservasi. Batalkan satu kursi dulu.`);

            return;
        }

        this.emit('room-map-toggle', { code });
    }

    setHovered(code) {
        const next = code && this.isSelectable(code) ? code : null;
        this.renderer.domElement.style.cursor = next ? 'pointer' : '';
        if (next !== this.hovered) {
            this.hovered = next;
            this.refresh();
        }
    }

    resetView() {
        this.controls?.reset();
        this.dirty = true;
    }

    isRotated() {
        const { polar, azimuth } = DEFAULT_VIEW;

        return Math.abs(this.controls.getPolarAngle() - polar) > 0.03 || Math.abs(this.controls.getAzimuthalAngle() - azimuth) > 0.03;
    }

    // ---- Tampilan ----------------------------------------------------------------------------------------------

    displayStatus(code) {
        const status = this.statuses.get(code)?.status;
        if (! status) {
            return 'inactive';
        }
        if (status === 'available' && this.selected.has(code)) {
            return 'selected';
        }

        return status;
    }

    refresh() {
        for (const [code, button] of this.buttons) {
            const status = this.displayStatus(code);
            button.dataset.status = status;
            button.disabled = status !== 'selected' && ! this.isSelectable(code);
            button.setAttribute('aria-pressed', String(status === 'selected'));
            button.setAttribute('aria-label', `Kursi ${code}, ${STATUS_LABELS[status].toLowerCase()}`);
        }

        for (const [code, seat] of this.seats) {
            const status = this.displayStatus(code);
            const style = SEAT_STYLES[code === this.hovered && status === 'available' ? 'hover' : status];
            seat.top.color.setHex(style.top);
            seat.side.color.setHex(style.side);
            seat.line.material.color.setHex(style.outline);
            seat.targetLift = status === 'selected' ? 0.05 : code === this.hovered ? 0.025 : 0;

            const seatStatus = this.statuses.get(code);
            const detail = (this.view && seatStatus?.modes?.[this.view]) || seatStatus;
            seat.pill.dataset.status = status;
            seat.pill.dataset.tone = detail?.label ? (detail.tone ?? '') : '';
            seat.pill.toggleAttribute('data-selectable', this.isSelectable(code));
            seat.pill.toggleAttribute('data-detail', Boolean(detail?.label));
            seat.pill.title = `${code} · ${STATUS_LABELS[status]}`;
            seat.pill.replaceChildren();
            if (detail?.label) {
                const dot = document.createElement('span');
                dot.className = 'rm-dot';
                dot.dataset.tone = detail.tone ?? '';
                seat.pill.append(dot, `${code} · ${detail.label}`);
            } else {
                seat.pill.append(code);
            }
        }

        // Catatan "Bukan untuk sesi Omakase" muncul di zona yang tidak punya satu pun kursi di respons API.
        if (this.notes) {
            for (const [zone, note] of Object.entries(this.notes)) {
                note.visible = this.statuses.size > 0 && SEATS.filter((seat) => seat.zone === zone).every((seat) => ! this.statuses.has(seat.code));
            }
        }

        this.dirty = true;
    }

    setHud(state, text) {
        if (! this.hud) {
            return;
        }
        this.hud.dataset.state = state;
        this.hud.querySelector('[data-text]').textContent = text;
    }

    notify(message) {
        if (this.announcer) {
            this.announcer.textContent = message;
        }
        if (! this.toast) {
            return;
        }

        this.toast.textContent = message;
        this.toast.classList.add('is-visible');
        clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => this.toast.classList.remove('is-visible'), 3200);
    }

    /** Sesuaikan kamera ortografis agar seluruh ruangan pas di kotak peta (dihitung dari sudut pandang awal). */
    resize() {
        const width = this.root.clientWidth;
        const height = this.root.clientHeight;
        if (! width || ! height) {
            return;
        }

        this.renderer.setSize(width, height, false);
        this.labelRenderer.setSize(width, height);
        this.root.classList.toggle('rm-compact', width < COMPACT_BELOW);

        const probe = new THREE.OrthographicCamera();
        const { polar, azimuth, distance } = DEFAULT_VIEW;
        probe.position.setFromSphericalCoords(distance, polar, azimuth);
        probe.lookAt(0, 0, 0);
        probe.updateMatrixWorld();

        const halfW = (ROOM.width / 2) * UNIT;
        const halfD = (ROOM.depth / 2) * UNIT;
        const bounds = new THREE.Box3();
        for (const x of [-halfW, halfW]) {
            for (const z of [-halfD, halfD]) {
                for (const y of [-SLAB, WALL.height]) {
                    bounds.expandByPoint(new THREE.Vector3(x, y, z).applyMatrix4(this.world.matrix).applyMatrix4(probe.matrixWorldInverse));
                }
            }
        }

        const padding = width < COMPACT_BELOW ? 1.04 : 1.08;
        const contentW = (bounds.max.x - bounds.min.x) * padding;
        const contentH = (bounds.max.y - bounds.min.y) * padding;
        const aspect = width / height;
        const viewW = Math.max(contentW, contentH * aspect);
        const viewH = viewW / aspect;
        const centerX = (bounds.max.x + bounds.min.x) / 2;
        const centerY = (bounds.max.y + bounds.min.y) / 2;

        Object.assign(this.camera, { left: centerX - viewW / 2, right: centerX + viewW / 2, top: centerY + viewH / 2, bottom: centerY - viewH / 2 });
        this.camera.updateProjectionMatrix();
        this.dirty = true;
    }

    tick = () => {
        cancelAnimationFrame(this.frame);
        if (! this.visible) {
            return;
        }
        this.frame = requestAnimationFrame(this.tick);

        if (this.controls?.update()) {
            this.dirty = true;
        }

        for (const seat of this.seats.values()) {
            const target = seat.targetLift ?? 0;
            if (seat.lift !== target) {
                seat.lift = reducedMotion || Math.abs(target - seat.lift) < 0.001 ? target : seat.lift + (target - seat.lift) * 0.2;
                seat.mesh.position.y = STOOL.height / 2 + seat.lift;
                this.dirty = true;
            }
        }

        if (this.dirty) {
            this.renderer.render(this.scene, this.camera);
            this.labelRenderer.render(this.scene, this.camera);
            this.dirty = false;
        }
    };
}
