// CampusHub landing: a daytime diorama of Politeknik Negeri Bali.
// Modelled on photos of the campus: cream multi-storey buildings with white
// floor bands, dark carved-stone panels, black balcony railings and
// terracotta-red Balinese hipped roofs with spire finials; the white
// Saraswati statue riding a swan under a lotus arch; the blue
// "POLITEKNIK NEGERI BALI" letter sign; palms and frangipani.
//
// Like a product page, the campus sits on a round plinth and turns as you
// scroll; labels are pinned to the buildings each chapter talks about.
// Everything is procedural (no model files). Three.js r170 is vendored (MIT).

import * as THREE from '../../vendor/three/three.module.min.js';

const canvas = document.getElementById('campus-canvas');
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function webglAvailable() {
    try {
        const probe = document.createElement('canvas');
        return Boolean(window.WebGLRenderingContext && (probe.getContext('webgl2') || probe.getContext('webgl')));
    } catch {
        return false;
    }
}

if (canvas && webglAvailable()) {
    try {
        start();
    } catch (error) {
        console.warn('CampusHub 3D scene disabled:', error);
    }
}

function start() {
    const C = {
        wall: 0xf1e7cf,
        trim: 0xfbf7ee,
        roof: 0xc4442b,
        roofDark: 0x9e3322,
        stone: 0x3e4952,
        stoneLight: 0x8c9399,
        glass: 0x5a7287,
        rail: 0x1d1d1f,
        paving: 0xdcd5c6,
        road: 0x8a8f96,
        grass: 0x6ea24f,
        soil: 0x8a6a4c,
        statue: 0xf4f2ee,
        gold: 0xd9a426,
        signBlue: 0x3d8ee0,
        palm: 0x3f8f3a,
        trunk: 0x8a6d50,
        leaf: 0x3b7d3a,
        flower: 0xfff6ea,
    };

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: window.devicePixelRatio < 2, alpha: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.0;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.shadowMap.autoUpdate = false; // static scene: shadows are drawn once

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, 1, 1, 600);

    scene.add(new THREE.HemisphereLight(0xdcecff, 0x6b7a55, 1.25));
    const sun = new THREE.DirectionalLight(0xfff1dc, 2.6);
    sun.position.set(-45, 70, 40);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    Object.assign(sun.shadow.camera, { left: -45, right: 45, top: 45, bottom: -45, near: 10, far: 200 });
    sun.shadow.bias = -0.0006;
    scene.add(sun);

    const materials = new Map();
    const mat = (color, opts = {}) => {
        const key = color + JSON.stringify(opts);
        if (!materials.has(key)) {
            materials.set(key, new THREE.MeshStandardMaterial({ color, roughness: 0.85, metalness: 0, flatShading: true, ...opts }));
        }
        return materials.get(key);
    };
    const add = (parent, geometry, color, x, y, z, opts) => {
        const mesh = new THREE.Mesh(geometry, typeof color === 'number' ? mat(color, opts) : color);
        mesh.position.set(x, y, z);
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    };
    const box = (parent, w, h, d, color, x, y, z, opts) => add(parent, new THREE.BoxGeometry(w, h, d), color, x, y, z, opts);

    // Balinese hipped roof (limasan): square pyramid stretched to w x d,
    // topped with a small spire (murdha) and a gold ball.
    const roof = (parent, w, d, h, y, color = C.roof, finial = true) => {
        const holder = new THREE.Group();
        const cone = add(holder, new THREE.ConeGeometry(Math.SQRT1_2, 1, 4, 1), color, 0, 0.5, 0);
        cone.rotation.y = Math.PI / 4;
        holder.scale.set(w, h, d);
        holder.position.y = y;
        parent.add(holder);
        if (finial) {
            add(parent, new THREE.ConeGeometry(0.22, 1.6, 6), C.roofDark, 0, y + h + 0.6, 0).castShadow = false;
            add(parent, new THREE.SphereGeometry(0.22, 8, 6), C.gold, 0, y + h + 1.45, 0, { metalness: 0.4, roughness: 0.4 });
        }
        return holder;
    };

    // A PNB-style building: plinth, cream floors with white bands, window
    // rows, dark stone panels, optional balconies, one or more red roofs.
    const windowGeo = new THREE.PlaneGeometry(1, 1);
    const windowMat = new THREE.MeshStandardMaterial({ color: C.glass, roughness: 0.3, metalness: 0.2 });
    const building = ({ w, d, floors, floorH = 3.2, panels = 0, balconies = false, roofs = 1 }) => {
        const g = new THREE.Group();
        const h = floors * floorH;
        box(g, w + 1, 0.8, d + 1, C.stoneLight, 0, 0.4, 0);
        box(g, w, h, d, C.wall, 0, 0.8 + h / 2, 0);
        for (let f = 1; f <= floors; f++) {
            box(g, w + 0.7, 0.35, d + 0.7, C.trim, 0, 0.8 + f * floorH - 0.1, 0);
        }
        const cols = Math.max(2, Math.floor(w / 2.6));
        const windows = new THREE.InstancedMesh(windowGeo, windowMat, cols * floors * 2);
        const dummy = new THREE.Object3D();
        let i = 0;
        for (const side of [1, -1]) {
            for (let f = 0; f < floors; f++) {
                for (let c = 0; c < cols; c++) {
                    dummy.position.set(-w / 2 + (c + 0.5) * (w / cols), 0.8 + f * floorH + floorH * 0.5, side * (d / 2 + 0.02));
                    dummy.rotation.set(0, side === 1 ? 0 : Math.PI, 0);
                    dummy.scale.set(1.1, floorH * 0.42, 1);
                    dummy.updateMatrix();
                    windows.setMatrixAt(i++, dummy.matrix);
                }
            }
        }
        g.add(windows);
        for (let p = 0; p < panels; p++) {
            const x = -w / 2 + ((p + 1) * w) / (panels + 1);
            box(g, 1.6, h - 0.4, 0.4, C.stone, x, 0.8 + h / 2, d / 2 + 0.2);
        }
        if (balconies) {
            for (let f = 1; f < floors; f++) {
                const y = 0.8 + f * floorH;
                box(g, w * 0.9, 0.25, 1.4, C.trim, 0, y, d / 2 + 0.7);
                box(g, w * 0.9, 0.9, 0.08, C.rail, 0, y + 0.55, d / 2 + 1.38);
            }
        }
        const roofY = 0.8 + h + 0.15;
        if (roofs === 1) {
            roof(g, w + 2.2, d + 2.2, Math.min(w, d) * 0.3, roofY);
        } else {
            const seg = w / roofs;
            for (let r = 0; r < roofs; r++) {
                const part = new THREE.Group();
                part.position.x = -w / 2 + seg * (r + 0.5);
                g.add(part);
                roof(part, seg + 1.6, d + 2.2, d * 0.34, roofY);
            }
        }
        return g;
    };

    // Stair tower crowned with an open pavilion (bale) roof, as in the photos.
    const tower = (floors, floorH = 3.2) => {
        const g = new THREE.Group();
        const h = floors * floorH;
        box(g, 4.6, h, 4.6, C.trim, 0, 0.8 + h / 2, 0);
        for (let f = 1; f <= floors; f++) {
            box(g, 5.2, 0.3, 5.2, C.wall, 0, 0.8 + f * floorH, 0);
            box(g, 4.7, 0.8, 0.08, C.rail, 0, 0.8 + f * floorH - 1.2, 2.36);
        }
        const top = 0.8 + h;
        for (const [x, z] of [[-2, -2], [2, -2], [-2, 2], [2, 2]]) {
            box(g, 0.5, 2.6, 0.5, C.trim, x, top + 1.3, z);
        }
        roof(g, 6.4, 6.4, 2.2, top + 2.6);
        return g;
    };

    // ---- Plinth (diorama base) -------------------------------------------
    const R = 36;
    add(scene, new THREE.CylinderGeometry(R, R + 1.2, 4, 64), C.soil, 0, -2, 0).castShadow = false;
    add(scene, new THREE.CylinderGeometry(R, R, 0.6, 64), C.grass, 0, 0.3, 0).castShadow = false;
    const flat = (w, d, color, x, z) => {
        add(scene, new THREE.BoxGeometry(w, 0.08, d), color, x, 0.62, z).castShadow = false;
    };
    flat(46, 6, C.road, 0, 27);      // the street in front
    flat(7, 24, C.paving, 0, 12);    // main walkway
    flat(40, 5, C.paving, 0, 2);     // cross walkway
    add(scene, new THREE.CylinderGeometry(6.5, 6.5, 0.1, 40), C.paving, 0, 0.64, 15).castShadow = false;
    // blue-and-white kerb, as along the campus street
    for (let i = 0; i < 18; i++) {
        box(scene, 1.6, 0.3, 0.5, i % 2 ? C.signBlue : 0xffffff, -26 + i * 1.6, 0.75, 23.6).castShadow = false;
    }

    // ---- Buildings --------------------------------------------------------
    const main = building({ w: 30, d: 10, floors: 3, panels: 4, roofs: 3 });
    main.position.set(2, 0.6, -15);
    scene.add(main);

    const west = building({ w: 16, d: 10, floors: 3, balconies: true });
    west.position.set(-19, 0.6, -2);
    west.rotation.y = Math.PI / 2.6;
    scene.add(west);
    const westTower = tower(4);
    westTower.position.set(-12.5, 0.6, 5);
    westTower.rotation.y = Math.PI / 2.6;
    scene.add(westTower);

    const east = building({ w: 14, d: 9, floors: 2, panels: 2 });
    east.position.set(20, 0.6, 0);
    east.rotation.y = -Math.PI / 2.4;
    scene.add(east);

    // ---- Saraswati on the swan, under the lotus arch ------------------------
    const statue = new THREE.Group();
    statue.position.set(0, 0.6, 15);
    scene.add(statue);
    box(statue, 5, 1, 5, C.stoneLight, 0, 0.5, 0);
    box(statue, 3.6, 1.4, 3.6, C.trim, 0, 1.7, 0);
    const white = mat(C.statue, { roughness: 0.6 });
    add(statue, new THREE.SphereGeometry(1.4, 14, 10), white, 0, 3.4, 0.2).scale.set(1, 0.7, 1.6);
    for (const s of [-1, 1]) {
        const wing = add(statue, new THREE.ConeGeometry(1.1, 3.2, 4), white, s * 1.3, 4.3, -0.4);
        wing.rotation.set(-0.6, 0, s * -0.9);
        wing.scale.set(0.35, 1, 1);
    }
    const neck = new THREE.CatmullRomCurve3([
        new THREE.Vector3(0, 3.6, 1.8), new THREE.Vector3(0, 4.8, 2.6), new THREE.Vector3(0, 6.0, 2.2), new THREE.Vector3(0, 6.4, 3.0),
    ]);
    add(statue, new THREE.TubeGeometry(neck, 16, 0.28, 8), white, 0, 0, 0);
    add(statue, new THREE.SphereGeometry(0.45, 10, 8), white, 0, 6.5, 3.1);
    add(statue, new THREE.ConeGeometry(0.16, 0.7, 6), C.gold, 0, 6.45, 3.7, { metalness: 0.4 }).rotation.x = Math.PI / 2;
    add(statue, new THREE.CylinderGeometry(0.55, 0.9, 2.8, 10), white, 0, 5.5, -0.2);
    add(statue, new THREE.CylinderGeometry(0.42, 0.55, 1.6, 10), white, 0, 7.6, -0.2);
    add(statue, new THREE.SphereGeometry(0.42, 12, 10), white, 0, 8.75, -0.2);
    add(statue, new THREE.ConeGeometry(0.4, 1.1, 8), C.gold, 0, 9.6, -0.2, { metalness: 0.4, roughness: 0.4 });
    for (const s of [-1, 1]) {
        add(statue, new THREE.CapsuleGeometry(0.15, 1.4, 4, 8), white, s * 0.75, 7.9, 0.1).rotation.z = s * 2.4;
        add(statue, new THREE.CapsuleGeometry(0.13, 1.2, 4, 8), white, s * 0.95, 7.4, 0.5).rotation.set(-0.9, 0, s * 0.4);
    }
    add(statue, new THREE.CylinderGeometry(0.08, 0.08, 3.2, 6), C.gold, 0.2, 7.3, 0.6, { metalness: 0.3 }).rotation.z = 1.1;
    add(statue, new THREE.TorusGeometry(3.4, 0.28, 8, 40, Math.PI * 1.15), white, 0, 6.6, -1.4).rotation.z = -Math.PI * 0.075;
    add(statue, new THREE.TorusGeometry(3.75, 0.09, 6, 40, Math.PI * 1.15), C.gold, 0, 6.6, -1.4, { metalness: 0.4 }).rotation.z = -Math.PI * 0.075;

    // ---- "POLITEKNIK NEGERI BALI" letters on a blue base ------------------------
    const sign = new THREE.Group();
    sign.position.set(-13, 0.6, 21.5);
    sign.rotation.y = 0.12;
    scene.add(sign);
    box(sign, 17, 1.4, 1.6, C.signBlue, 0, 0.7, 0);
    box(sign, 17, 0.25, 1.7, 0xffffff, 0, 1.45, 0);
    const textCanvas = document.createElement('canvas');
    textCanvas.width = 2048;
    textCanvas.height = 256;
    const ctx = textCanvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.font = '800 170px "Plus Jakarta Sans", Arial, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('POLITEKNIK NEGERI BALI', 1024, 136);
    const textTex = new THREE.CanvasTexture(textCanvas);
    textTex.colorSpace = THREE.SRGBColorSpace;
    textTex.anisotropy = 4;
    const letters = new THREE.Mesh(
        new THREE.PlaneGeometry(17, 2.1),
        new THREE.MeshStandardMaterial({ map: textTex, transparent: true, alphaTest: 0.4, side: THREE.DoubleSide, roughness: 0.5 })
    );
    letters.position.set(0, 2.6, 0.2);
    letters.castShadow = true;
    sign.add(letters);
    const depth = letters.clone();
    depth.material = new THREE.MeshStandardMaterial({ map: textTex, color: 0xb9c2cc, transparent: true, alphaTest: 0.4, side: THREE.DoubleSide });
    depth.position.z = -0.15;
    sign.add(depth);

    // Candi bentar walls flanking the walkway at the street.
    for (const s of [-1, 1]) {
        const g = new THREE.Group();
        g.position.set(s * 6, 0.6, 22);
        scene.add(g);
        let y = 0;
        [[2.6, 1], [2.2, 1.1], [1.8, 1], [1.3, 0.9], [0.8, 0.8]].forEach(([size, h], i) => {
            box(g, size, h, size, i % 2 ? C.stoneLight : C.stone, s * i * 0.1, y + h / 2, 0);
            y += h;
        });
    }

    // ---- Palms and frangipani -------------------------------------------------
    const rand = mulberry32(11);
    const dummy = new THREE.Object3D();
    const palmSpots = [[-7, 9], [7, 9], [-7, 19], [7, 19], [-28, 8], [27, -12], [-25, -14], [14, -26], [-6, -26], [26, 12], [-30, -4], [16, 10]];
    const trunks = new THREE.InstancedMesh(new THREE.CylinderGeometry(0.2, 0.32, 7, 6), mat(C.trunk), palmSpots.length);
    const fronds = new THREE.InstancedMesh(new THREE.ConeGeometry(0.5, 4.2, 3), mat(C.palm), palmSpots.length * 7);
    palmSpots.forEach(([x, z], i) => {
        const lean = (rand() - 0.5) * 0.25;
        dummy.position.set(x, 4.1, z);
        dummy.rotation.set(lean, 0, lean);
        dummy.scale.setScalar(1);
        dummy.updateMatrix();
        trunks.setMatrixAt(i, dummy.matrix);
        for (let k = 0; k < 7; k++) {
            const a = (k / 7) * Math.PI * 2 + rand();
            dummy.position.set(x + Math.cos(a) * 1.6 + lean * 6, 7.4, z + Math.sin(a) * 1.6 + lean * 6);
            dummy.rotation.set(0, -a, Math.PI / 2 - 0.35);
            dummy.scale.set(1, 1, 0.25);
            dummy.updateMatrix();
            fronds.setMatrixAt(i * 7 + k, dummy.matrix);
        }
    });
    trunks.castShadow = fronds.castShadow = true;
    scene.add(trunks, fronds);

    const treeSpots = [];
    while (treeSpots.length < 16) {
        const a = rand() * Math.PI * 2;
        const r = 24 + rand() * 9;
        const x = Math.cos(a) * r;
        const z = Math.sin(a) * r;
        if (z < 20) treeSpots.push([x, z, 0.8 + rand() * 0.5]);
    }
    const crowns = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(2, 0), mat(C.leaf), treeSpots.length);
    const stems = new THREE.InstancedMesh(new THREE.CylinderGeometry(0.2, 0.3, 2.4, 5), mat(C.trunk), treeSpots.length);
    const blossoms = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(0.3, 0), mat(C.flower), treeSpots.length * 5);
    treeSpots.forEach(([x, z, s], i) => {
        dummy.rotation.set(0, 0, 0);
        dummy.scale.setScalar(s);
        dummy.position.set(x, 1.8 * s, z);
        dummy.updateMatrix();
        stems.setMatrixAt(i, dummy.matrix);
        dummy.position.set(x, 3.8 * s, z);
        dummy.rotation.set(rand(), rand(), rand());
        dummy.updateMatrix();
        crowns.setMatrixAt(i, dummy.matrix);
        for (let k = 0; k < 5; k++) {
            dummy.position.set(x + (rand() - 0.5) * 3 * s, (3.8 + rand() * 1.6) * s, z + (rand() - 0.5) * 3 * s);
            dummy.scale.setScalar(s);
            dummy.updateMatrix();
            blossoms.setMatrixAt(i * 5 + k, dummy.matrix);
        }
    });
    crowns.castShadow = stems.castShadow = true;
    scene.add(crowns, stems, blossoms);

    // ---- Camera tour ------------------------------------------------------------
    // One stop per chapter: orbit azimuth/elevation (deg), distance, look-at.
    const stops = [
        { az: 18, el: 26, dist: 150, look: [0, 4, 0], shift: 0.3 },   // hero: whole campus, below the headline
        { az: -8, el: 14, dist: 40, look: [0, 6, 15] },    // Saraswati and the sign
        { az: 34, el: 18, dist: 58, look: [2, 7, -15] },   // lecture building
        { az: -62, el: 20, dist: 52, look: [-16, 6, 0] },  // tower building
        { az: 70, el: 22, dist: 50, look: [20, 4, 0] },    // library
        { az: 200, el: 34, dist: 140, look: [0, 2, 0], shift: 0.22 }, // turn round and step back
    ];

    const pins = Array.from(document.querySelectorAll('[data-pin]')).map((el) => {
        const [x, y, z] = el.dataset.pin.split(',').map(Number);
        return { el, pos: new THREE.Vector3(x, y, z), chapter: Number(el.dataset.chapterPin) };
    });
    const chapters = Array.from(document.querySelectorAll('[data-chapter]'));
    const stage = document.querySelector('.lp-stage');

    const cur = { az: 0, el: 0, dist: 0, look: new THREE.Vector3(), shift: 0 };
    const want = { az: 0, el: 0, dist: 0, look: new THREE.Vector3(), shift: 0 };
    let progress = 0;
    const pointer = { x: 0, y: 0 };

    function tourProgress() {
        const mid = window.scrollY + window.innerHeight * 0.5;
        const centres = chapters.map((el) => el.offsetTop + el.offsetHeight / 2);
        if (mid <= centres[0]) return 0;
        for (let i = 0; i < centres.length - 1; i++) {
            if (mid < centres[i + 1]) return i + (mid - centres[i]) / Math.max(1, centres[i + 1] - centres[i]);
        }
        return centres.length - 1;
    }

    const ease = (t) => t * t * (3 - 2 * t);
    const lerp = (a, b, t) => a + (b - a) * t;

    function target() {
        progress = Math.min(stops.length - 1, Math.max(0, tourProgress()));
        const i = Math.min(stops.length - 2, Math.floor(progress));
        const t = ease(progress - i);
        const a = stops[i];
        const b = stops[i + 1];
        want.az = lerp(a.az, b.az, t) + pointer.x * 4;
        want.el = lerp(a.el, b.el, t) + pointer.y * 2;
        want.dist = lerp(a.dist, b.dist, t);
        want.shift = lerp(a.shift ?? 0, b.shift ?? 0, t);
        want.look.set(lerp(a.look[0], b.look[0], t), lerp(a.look[1], b.look[1], t), lerp(a.look[2], b.look[2], t));
    }

    function place() {
        const az = THREE.MathUtils.degToRad(cur.az);
        const el = THREE.MathUtils.degToRad(cur.el);
        camera.position.set(
            cur.look.x + Math.sin(az) * Math.cos(el) * cur.dist,
            cur.look.y + Math.sin(el) * cur.dist,
            cur.look.z + Math.cos(az) * Math.cos(el) * cur.dist
        );
        camera.lookAt(cur.look);
        // Move the campus down the screen where a headline needs the space.
        const { innerWidth: w, innerHeight: h } = window;
        camera.setViewOffset(w, h, 0, -cur.shift * h, w, h);
    }

    const projected = new THREE.Vector3();
    function updatePins() {
        const active = Math.round(progress);
        const w = window.innerWidth;
        const h = window.innerHeight;
        for (const pin of pins) {
            projected.copy(pin.pos).project(camera);
            const show = pin.chapter === active && projected.z < 1;
            pin.el.classList.toggle('is-visible', show);
            if (show) {
                pin.el.style.transform = `translate(${((projected.x + 1) / 2) * w}px, ${((1 - projected.y) / 2) * h}px)`;
            }
        }
    }

    function resize() {
        const { innerWidth: width, innerHeight: height } = window;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.fov = width < 700 ? 50 : 34;
        camera.updateProjectionMatrix();
    }

    let running = false;
    let visible = true;

    function frame() {
        running = false;
        if (!visible || document.hidden) return;
        target();
        const k = reduceMotion ? 1 : 0.075;
        cur.az = lerp(cur.az, want.az, k);
        cur.el = lerp(cur.el, want.el, k);
        cur.dist = lerp(cur.dist, want.dist, k);
        cur.shift = lerp(cur.shift, want.shift, k);
        cur.look.lerp(want.look, k);
        place();
        renderer.render(scene, camera);
        updatePins();
        // Render on demand: continue only while the camera is still easing.
        const moving = Math.abs(cur.az - want.az) > 0.02 || Math.abs(cur.el - want.el) > 0.02
            || Math.abs(cur.dist - want.dist) > 0.02 || cur.look.distanceToSquared(want.look) > 1e-4;
        if (moving) request();
    }

    function request() {
        if (!running) {
            running = true;
            requestAnimationFrame(frame);
        }
    }

    window.addEventListener('resize', () => { resize(); request(); }, { passive: true });
    window.addEventListener('scroll', request, { passive: true });
    window.addEventListener('pointermove', (event) => {
        if (reduceMotion || event.pointerType !== 'mouse') return;
        pointer.x = (event.clientX / window.innerWidth - 0.5) * 2;
        pointer.y = (event.clientY / window.innerHeight - 0.5) * -2;
        request();
    }, { passive: true });
    document.addEventListener('visibilitychange', request);

    // Pause once the stage has scrolled out of view.
    if (stage && 'IntersectionObserver' in window) {
        const pinLayer = document.querySelector('.lp-pins');
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            pinLayer?.classList.toggle('is-hidden', !visible);
            request();
        }).observe(stage);
    }

    resize();
    target();
    Object.assign(cur, { az: want.az, el: want.el, dist: want.dist, shift: want.shift });
    cur.look.copy(want.look);
    place();
    renderer.shadowMap.needsUpdate = true;
    // Redraw the letters once Inter has loaded.
    document.fonts?.load('800 170px "Plus Jakarta Sans"').then(() => {
        ctx.clearRect(0, 0, textCanvas.width, textCanvas.height);
        ctx.fillText('POLITEKNIK NEGERI BALI', 1024, 136);
        textTex.needsUpdate = true;
        request();
    }).catch(() => {});
    request();
    requestAnimationFrame(() => document.documentElement.classList.add('has-3d'));
    window.__campusScene = { renderer, scene, frames: () => renderer.info.render.frame };
}

function mulberry32(seed) {
    return function () {
        seed |= 0;
        seed = (seed + 0x6d2b79f5) | 0;
        let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}
