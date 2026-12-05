// CampusHub landing: a stylised, low-poly Politeknik Negeri Bali at dusk.
// The camera tours the campus as the page scrolls: Saraswati statue,
// library, main building. Everything is procedural (no model files), so the
// whole scene is a few hundred draw-cheap meshes and loads instantly.
//
// Three.js r170 is vendored in /public/assets/vendor/three (MIT), so the page
// works offline (Laragon) and under a strict Content-Security-Policy.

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
        // The SVG illustration stays visible; the page works without 3D.
        console.warn('CampusHub 3D scene disabled:', error);
    }
}

function start() {
    const COLORS = {
        stone: 0xe9e4d8,
        paras: 0xb9ae98,
        parasDark: 0x8e816b,
        brick: 0xa4553b,
        roof: 0x3a2b2b,
        wall: 0xf6efe2,
        grass: 0x2c5446,
        grassLight: 0x3c6a55,
        path: 0xd8cfb9,
        water: 0x2a8a8a,
        gold: 0xf2a900,
        window: 0xffcf7a,
        leaf: 0x2f6b4b,
        flower: 0xfff4e6,
        trunk: 0x5b4636,
    };

    const renderer = new THREE.WebGLRenderer({
        canvas,
        antialias: window.devicePixelRatio < 2,
        powerPreference: 'high-performance',
    });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;

    const scene = new THREE.Scene();
    scene.fog = new THREE.Fog(0x4a4568, 45, 150);

    const camera = new THREE.PerspectiveCamera(42, 1, 0.5, 400);

    // Sky dome: night indigo above, warm sunset at the horizon.
    const sky = new THREE.Mesh(
        new THREE.SphereGeometry(300, 32, 16),
        new THREE.ShaderMaterial({
            side: THREE.BackSide,
            depthWrite: false,
            fog: false,
            uniforms: {
                top: { value: new THREE.Color(0x13203a) },
                middle: { value: new THREE.Color(0x4a4568) },
                bottom: { value: new THREE.Color(0xe8955a) },
            },
            vertexShader: `varying vec3 vPos; void main(){ vPos = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.0); }`,
            fragmentShader: `uniform vec3 top; uniform vec3 middle; uniform vec3 bottom; varying vec3 vPos;
                void main(){ float h = vPos.y; vec3 c = h > 0.12 ? mix(middle, top, smoothstep(0.12, 0.6, h)) : mix(bottom, middle, smoothstep(-0.05, 0.12, h));
                gl_FragColor = vec4(c, 1.0); }`,
        })
    );
    scene.add(sky);

    const sun = new THREE.Mesh(new THREE.CircleGeometry(9, 32), new THREE.MeshBasicMaterial({ color: 0xffd27a, fog: false }));
    sun.position.set(-150, 12, -220);
    sun.lookAt(0, 14, 0);
    scene.add(sun);

    scene.add(new THREE.HemisphereLight(0xcfc8e6, 0x2a3a2c, 0.85));
    const sunLight = new THREE.DirectionalLight(0xffc08a, 2.8);
    sunLight.position.set(-60, 35, -70);
    scene.add(sunLight);
    const fill = new THREE.DirectionalLight(0x8fa8ff, 0.6);
    fill.position.set(-40, 30, 60);
    scene.add(fill);

    const mat = (color, extra = {}) => new THREE.MeshLambertMaterial({ color, flatShading: true, ...extra });
    const box = (w, h, d, color, x, y, z, parent = scene) => {
        const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), typeof color === 'number' ? mat(color) : color);
        mesh.position.set(x, y, z);
        parent.add(mesh);
        return mesh;
    };

    // Balinese hipped roof: a 4-sided pyramid stretched to the building.
    const hippedRoof = (w, d, h, color, parent, y) => {
        // A unit square pyramid (rotated cone) inside a holder scaled to w x d.
        const roof = new THREE.Mesh(new THREE.ConeGeometry(Math.SQRT1_2, 1, 4, 1), mat(color));
        roof.rotation.y = Math.PI / 4;
        roof.scale.set(1, h, 1);
        roof.position.y = h / 2;
        const holder = new THREE.Group();
        holder.add(roof);
        holder.scale.set(w, 1, d);
        holder.position.y = y;
        parent.add(holder);
        return holder;
    };

    // Ground ------------------------------------------------------------------
    const ground = new THREE.Mesh(new THREE.CircleGeometry(140, 48), mat(COLORS.grass));
    ground.rotation.x = -Math.PI / 2;
    scene.add(ground);

    const path = new THREE.Mesh(new THREE.PlaneGeometry(4, 40), mat(COLORS.path));
    path.rotation.x = -Math.PI / 2;
    path.position.set(0, 0.03, 16);
    scene.add(path);

    const plaza = new THREE.Mesh(new THREE.RingGeometry(7, 9.5, 40), mat(COLORS.path));
    plaza.rotation.x = -Math.PI / 2;
    plaza.position.y = 0.03;
    scene.add(plaza);

    const pond = new THREE.Mesh(
        new THREE.RingGeometry(3.4, 7, 40),
        new THREE.MeshPhongMaterial({ color: COLORS.water, shininess: 90, specular: 0xffd9a8, flatShading: true })
    );
    pond.rotation.x = -Math.PI / 2;
    pond.position.y = 0.05;
    scene.add(pond);

    // Saraswati statue (stylised): stepped base, lotus, seated figure with
    // a vina and a golden halo. Saraswati is the Balinese patron of knowledge.
    const statue = new THREE.Group();
    scene.add(statue);
    box(6.4, 0.6, 6.4, COLORS.paras, 0, 0.3, 0, statue);
    box(4.8, 0.6, 4.8, COLORS.parasDark, 0, 0.9, 0, statue);
    box(3.6, 0.5, 3.6, COLORS.paras, 0, 1.45, 0, statue);
    const petalMat = mat(0xf3e7df);
    for (let i = 0; i < 14; i++) {
        const petal = new THREE.Mesh(new THREE.ConeGeometry(0.35, 1.1, 5), petalMat);
        const a = (i / 14) * Math.PI * 2;
        petal.position.set(Math.cos(a) * 1.25, 2.05, Math.sin(a) * 1.25);
        petal.rotation.set(Math.sin(a) * 0.5, 0, -Math.cos(a) * 0.5);
        statue.add(petal);
    }
    const stoneMat = mat(COLORS.stone);
    const robe = new THREE.Mesh(new THREE.CylinderGeometry(0.55, 1.15, 1.3, 10), stoneMat);
    robe.position.y = 2.45;
    statue.add(robe);
    const torso = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.55, 1.35, 10), stoneMat);
    torso.position.y = 3.75;
    statue.add(torso);
    const head = new THREE.Mesh(new THREE.IcosahedronGeometry(0.4, 1), stoneMat);
    head.position.y = 4.75;
    statue.add(head);
    const crown = new THREE.Mesh(new THREE.ConeGeometry(0.3, 0.75, 8), mat(COLORS.gold, { emissive: 0x4a3000 }));
    crown.position.y = 5.35;
    statue.add(crown);
    for (const side of [-1, 1]) {
        const arm = new THREE.Mesh(new THREE.CapsuleGeometry(0.13, 0.9, 3, 6), stoneMat);
        arm.position.set(side * 0.62, 3.6, 0.2);
        arm.rotation.z = side * 0.6;
        arm.rotation.x = -0.6;
        statue.add(arm);
    }
    const vina = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.06, 2.6, 6), mat(0x7a4b2a));
    vina.position.set(0.1, 3.5, 0.65);
    vina.rotation.z = 1.0;
    statue.add(vina);
    const gourd = new THREE.Mesh(new THREE.SphereGeometry(0.3, 10, 8), mat(0x7a4b2a));
    gourd.position.set(-0.95, 2.95, 0.65);
    statue.add(gourd);
    const halo = new THREE.Mesh(
        new THREE.TorusGeometry(1.05, 0.08, 8, 40),
        new THREE.MeshLambertMaterial({ color: COLORS.gold, emissive: 0x8a5a00 })
    );
    halo.position.set(0, 4.65, -0.45);
    statue.add(halo);

    // Library (perpustakaan): colonnade under a two-tier Balinese roof.
    const library = new THREE.Group();
    library.position.set(-17, 0, -11);
    library.rotation.y = 0.45;
    scene.add(library);
    box(14, 0.8, 9, COLORS.paras, 0, 0.4, 0, library);
    box(12, 4.2, 7, COLORS.wall, 0, 2.9, 0, library);
    const columnMat = mat(COLORS.brick);
    for (let i = 0; i < 7; i++) {
        const col = new THREE.Mesh(new THREE.BoxGeometry(0.55, 4.2, 0.55), columnMat);
        col.position.set(-6 + i * 2, 2.9, 4);
        library.add(col);
    }
    box(13, 0.45, 9.2, COLORS.brick, 0, 5.2, 0, library);
    hippedRoof(14.5, 10.5, 2.2, COLORS.roof, library, 5.4);
    box(6.5, 1.0, 4.2, COLORS.wall, 0, 7.4, 0, library);
    hippedRoof(8, 5.5, 2.0, COLORS.roof, library, 7.9);

    // Main building (gedung): three floors of lit windows.
    const hall = new THREE.Group();
    hall.position.set(18, 0, -16);
    hall.rotation.y = -0.4;
    scene.add(hall);
    box(24, 0.8, 10, COLORS.paras, 0, 0.4, 0, hall);
    box(22, 9, 8, COLORS.wall, 0, 5.3, 0, hall);
    for (const y of [3.6, 6.6]) {
        box(22.6, 0.35, 8.6, COLORS.brick, 0, y, 0, hall);
    }
    hippedRoof(24.5, 10.5, 3.4, COLORS.roof, hall, 9.8);
    const windowGeo = new THREE.PlaneGeometry(1.1, 1.5);
    const windowMat = new THREE.MeshBasicMaterial({ color: COLORS.window });
    const windows = new THREE.InstancedMesh(windowGeo, windowMat, 3 * 9);
    const dummy = new THREE.Object3D();
    let w = 0;
    for (let floor = 0; floor < 3; floor++) {
        for (let i = 0; i < 9; i++) {
            dummy.position.set(-9.6 + i * 2.4, 2.2 + floor * 3, 4.02);
            dummy.updateMatrix();
            windows.setMatrixAt(w, dummy.matrix);
            // A few rooms are dark: the building looks lived in, not lit up.
            windows.setColorAt(w, new THREE.Color((floor * 9 + i) % 4 === 1 ? 0x2d3550 : COLORS.window));
            w++;
        }
    }
    hall.add(windows);

    // Candi bentar: the split gate that opens most Balinese campuses.
    const gate = new THREE.Group();
    gate.position.set(0, 0, 34);
    scene.add(gate);
    for (const side of [-1, 1]) {
        const tower = new THREE.Group();
        tower.position.x = side * 3.6;
        gate.add(tower);
        const tiers = [[3.2, 1.2], [2.8, 1.4], [2.4, 1.2], [2.0, 1.1], [1.5, 1.0], [1.0, 0.9], [0.5, 0.8]];
        let y = 0;
        tiers.forEach(([size, h], index) => {
            box(size, h, size, index % 2 === 0 ? COLORS.brick : COLORS.paras, side * (index * 0.12), y + h / 2, 0, tower);
            y += h;
        });
    }

    // Frangipani (kamboja) trees and path lamps, instanced for speed.
    const treeSpots = [];
    const rand = mulberry32(7);
    while (treeSpots.length < 26) {
        const a = rand() * Math.PI * 2;
        const r = 12 + rand() * 32;
        const x = Math.cos(a) * r;
        const z = Math.sin(a) * r;
        const nearBuilding = (Math.hypot(x + 17, z + 11) < 11) || (Math.hypot(x - 18, z + 16) < 15) || (Math.abs(x) < 4 && z > 0);
        if (!nearBuilding) {
            treeSpots.push([x, z, 0.8 + rand() * 0.6]);
        }
    }
    const trunks = new THREE.InstancedMesh(new THREE.CylinderGeometry(0.18, 0.3, 2.4, 6), mat(COLORS.trunk), treeSpots.length);
    const crowns = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(1.4, 0), mat(COLORS.leaf), treeSpots.length * 3);
    const blossoms = new THREE.InstancedMesh(new THREE.IcosahedronGeometry(0.28, 0), mat(COLORS.flower, { emissive: 0x332a22 }), treeSpots.length * 6);
    treeSpots.forEach(([x, z, s], i) => {
        dummy.position.set(x, 1.2 * s, z);
        dummy.scale.setScalar(s);
        dummy.rotation.set(0, 0, 0);
        dummy.updateMatrix();
        trunks.setMatrixAt(i, dummy.matrix);
        for (let k = 0; k < 3; k++) {
            dummy.position.set(x + (rand() - 0.5) * 1.6 * s, (2.6 + rand() * 0.8) * s, z + (rand() - 0.5) * 1.6 * s);
            dummy.scale.setScalar(s * (0.7 + rand() * 0.4));
            dummy.rotation.set(rand(), rand(), rand());
            dummy.updateMatrix();
            crowns.setMatrixAt(i * 3 + k, dummy.matrix);
        }
        for (let k = 0; k < 6; k++) {
            dummy.position.set(x + (rand() - 0.5) * 2.4 * s, (3.1 + rand() * 0.9) * s, z + (rand() - 0.5) * 2.4 * s);
            dummy.scale.setScalar(s);
            dummy.updateMatrix();
            blossoms.setMatrixAt(i * 6 + k, dummy.matrix);
        }
    });
    scene.add(trunks, crowns, blossoms);

    const lampCount = 10;
    const poles = new THREE.InstancedMesh(new THREE.CylinderGeometry(0.06, 0.08, 2.4, 5), mat(0x2b2b33), lampCount);
    const bulbs = new THREE.InstancedMesh(new THREE.SphereGeometry(0.22, 8, 6), new THREE.MeshBasicMaterial({ color: 0xffd58a }), lampCount);
    for (let i = 0; i < lampCount; i++) {
        const side = i % 2 === 0 ? -1 : 1;
        const z = 11 + Math.floor(i / 2) * 5;
        dummy.scale.setScalar(1);
        dummy.rotation.set(0, 0, 0);
        dummy.position.set(side * 2.8, 1.2, z);
        dummy.updateMatrix();
        poles.setMatrixAt(i, dummy.matrix);
        dummy.position.set(side * 2.8, 2.5, z);
        dummy.updateMatrix();
        bulbs.setMatrixAt(i, dummy.matrix);
    }
    scene.add(poles, bulbs);

    // Camera tour: one keyframe per chapter in the page.
    const stops = [
        { pos: [-6, 14, 66], look: [-15, 3, 4] },      // hero: campus sits right of the headline
        { pos: [7.5, 5.2, 11], look: [0, 3.8, 0] },    // Saraswati
        { pos: [-4, 9, 9], look: [-11, 4, -15] },      // library (left of the panel)
        { pos: [4, 10, 8], look: [12, 5, -16] },      // main building (right of the panel)
        { pos: [0, 42, 44], look: [0, 0, -4] },        // rise above for the event list
    ].map(({ pos, look }) => ({ pos: new THREE.Vector3(...pos), look: new THREE.Vector3(...look) }));

    const chapters = Array.from(document.querySelectorAll('[data-chapter]'));
    const eventsSection = document.getElementById('event');

    const wantPos = new THREE.Vector3();
    const wantLook = new THREE.Vector3();
    const curPos = stops[0].pos.clone();
    const curLook = stops[0].look.clone();
    const pointer = { x: 0, y: 0 };

    function tourProgress() {
        // Map scroll to 0..stops.length-1 using each chapter's real position.
        const anchors = chapters.map((el) => el.offsetTop);
        if (eventsSection) {
            anchors.push(eventsSection.offsetTop);
        }
        const y = window.scrollY;
        if (y <= anchors[0]) return 0;
        for (let i = 0; i < anchors.length - 1; i++) {
            if (y < anchors[i + 1]) {
                return i + (y - anchors[i]) / Math.max(1, anchors[i + 1] - anchors[i]);
            }
        }
        return anchors.length - 1;
    }

    const ease = (t) => t * t * (3 - 2 * t);

    function target() {
        const p = Math.min(stops.length - 1, Math.max(0, tourProgress()));
        const i = Math.min(stops.length - 2, Math.floor(p));
        const t = ease(p - i);
        wantPos.lerpVectors(stops[i].pos, stops[i + 1].pos, t);
        wantLook.lerpVectors(stops[i].look, stops[i + 1].look, t);
        wantPos.x += pointer.x * 1.2;
        wantPos.y += pointer.y * 0.6;
    }

    function resize() {
        const { innerWidth: width, innerHeight: height } = window;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        // Narrow phones: pull back so buildings stay in frame.
        camera.fov = width < 700 ? 58 : 42;
        // On phones the headline sits on top, so centre the campus.
        stops[0].look.set(width < 700 ? -3 : -15, 3, 4);
        stops[0].pos.set(width < 700 ? 0 : -6, 14, 66);
        camera.updateProjectionMatrix();
    }

    let visible = true;
    let running = false;
    const clock = new THREE.Clock();

    function frame() {
        running = false;
        if (!visible || document.hidden) return;

        target();
        const damping = reduceMotion ? 1 : 0.08;
        curPos.lerp(wantPos, damping);
        curLook.lerp(wantLook, damping);
        camera.position.copy(curPos);
        camera.lookAt(curLook);

        const moving = curPos.distanceToSquared(wantPos) > 1e-4 || curLook.distanceToSquared(wantLook) > 1e-4;
        if (!reduceMotion) {
            halo.rotation.z = clock.getElapsedTime() * 0.15;
        }
        renderer.render(scene, camera);

        // Render on demand: keep going only while the camera is still easing.
        // When the page is idle the GPU is idle too (battery-friendly).
        if (moving) {
            request();
        }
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

    // Stop rendering once the solid event list covers the scene
    // (its top edge has passed under the fixed navigation bar).
    const nav = document.querySelector('.lp-nav');
    const updateVisibility = () => {
        if (!eventsSection) return;
        // The section keeps a small scroll margin under the nav, so allow a band.
        const covered = eventsSection.getBoundingClientRect().top <= (nav ? nav.offsetHeight : 0) + 48;
        if (visible === covered) {
            visible = !covered;
            request();
        }
    };
    window.addEventListener('scroll', updateVisibility, { passive: true });
    updateVisibility();

    resize();
    target();
    curPos.copy(wantPos);
    curLook.copy(wantLook);
    request();
    requestAnimationFrame(() => document.documentElement.classList.add('has-3d'));
    window.__campusScene = { renderer, scene, frames: () => renderer.info.render.frame };
}

// Small deterministic PRNG so the trees land in the same place every visit.
function mulberry32(seed) {
    return function () {
        seed |= 0;
        seed = (seed + 0x6d2b79f5) | 0;
        let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
        t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}
