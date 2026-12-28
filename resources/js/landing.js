const FLOORS = window.LANDING?.floors || [];

let THREE, OrbitControls;
let libsPromise = null;

function three() {
    libsPromise ??= Promise.all([
        import('three'),
        import('three/addons/controls/OrbitControls.js'),
    ]).then(([t, o]) => {
        THREE = t;
        OrbitControls = o.OrbitControls;
    });
    return libsPromise;
}

/* ---------------- helpers ---------------- */

function makeLabel(text, { w = 256, h = 80, fg = '#ffffff', bg = null, font = '800 44px system-ui' } = {}) {
    const c = document.createElement('canvas');
    c.width = w; c.height = h;
    const ctx = c.getContext('2d');
    if (bg) { ctx.fillStyle = bg; ctx.fillRect(0, 0, w, h); }
    ctx.font = font;
    ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = fg;
    ctx.fillText(text, w / 2, h / 2 + 2);
    const tex = new THREE.CanvasTexture(c);
    tex.anisotropy = 4;
    return tex;
}

function roundedRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

/* ---------------- 3D HOSPITAL TOWER ---------------- */

function hex(c) {
    return new THREE.Color(c);
}

function floorColor(i, n) {
    if (i === 0) return hex('#b91c1c');            // ground — emergency red
    const t = i / (n - 1);
    const a = hex('#0d9488'), b = hex('#8b5cf6');  // teal → violet
    return a.clone().lerp(b, t);
}

async function initTower() {
    const stage = document.getElementById('towerStage');
    if (!stage || !FLOORS.length) return;
    await three();

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 200);
    camera.position.set(13, 9, 15);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    stage.prepend(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.autoRotate = true;
    controls.autoRotateSpeed = 0.7;
    controls.minDistance = 7;
    controls.maxDistance = 34;
    controls.maxPolarAngle = Math.PI * 0.52;
    controls.target.set(0, 6.5, 0);
    controls.addEventListener('start', () => { controls.autoRotate = false; });

    scene.add(new THREE.HemisphereLight(0xbfe8ff, 0x1e293b, 1.1));
    const sun = new THREE.DirectionalLight(0xffffff, 2.0);
    sun.position.set(10, 18, 8);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    sun.shadow.camera.left = -16; sun.shadow.camera.right = 16;
    sun.shadow.camera.top = 20; sun.shadow.camera.bottom = -8;
    scene.add(sun);
    const rim = new THREE.PointLight(0x8b5cf6, 60, 60);
    rim.position.set(-12, 12, -10);
    scene.add(rim);

    /* ground */
    const ground = new THREE.Mesh(
        new THREE.CircleGeometry(30, 48),
        new THREE.MeshStandardMaterial({ color: 0x0b3b39, roughness: 1 })
    );
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    scene.add(ground);
    const grid = new THREE.GridHelper(60, 60, 0x14b8a6, 0x115e59);
    grid.position.y = 0.01;
    grid.material.transparent = true;
    grid.material.opacity = 0.25;
    scene.add(grid);

    /* building */
    const tower = new THREE.Group();
    scene.add(tower);

    const W = 9.5, D = 7.5, FH = 1.18, GAP = 0.14;
    const floors = [];
    const n = FLOORS.length;

    // podium
    const podium = new THREE.Mesh(
        new THREE.BoxGeometry(W + 2.4, 0.9, D + 2.4),
        new THREE.MeshStandardMaterial({ color: 0x134e4a, roughness: 0.7, metalness: 0.2 })
    );
    podium.position.y = 0.45;
    podium.castShadow = podium.receiveShadow = true;
    tower.add(podium);

    // entrance canopy
    const canopy = new THREE.Mesh(
        new THREE.BoxGeometry(W * 0.5, 0.16, 1.6),
        new THREE.MeshStandardMaterial({ color: 0xf8fafc, emissive: 0x5eead4, emissiveIntensity: 0.5 })
    );
    canopy.position.set(0, 1.35, D / 2 + 1.1);
    canopy.castShadow = true;
    tower.add(canopy);

    FLOORS.forEach((f, i) => {
        const color = floorColor(i, n);
        const isSel = false;
        const mat = new THREE.MeshStandardMaterial({
            color, roughness: 0.45, metalness: 0.25,
            emissive: color, emissiveIntensity: 0.12,
        });
        const h = i === 0 ? FH * 1.5 : FH;
        const mesh = new THREE.Mesh(new THREE.BoxGeometry(W, h, D), mat);
        mesh.position.y = 0.9 + h / 2 + i * (FH + GAP);
        mesh.castShadow = mesh.receiveShadow = true;
        mesh.userData = { floorIndex: i, material: mat, baseEmissive: 0.12 };
        tower.add(mesh);
        floors.push(mesh);

        // window strip
        const winMat = new THREE.MeshStandardMaterial({
            color: 0x0f172a, emissive: 0xbfe3ff, emissiveIntensity: 0.55,
            roughness: 0.2, metalness: 0.6,
        });
        [-1, 1].forEach(s => {
            const win = new THREE.Mesh(new THREE.BoxGeometry(W * 0.82, h * 0.42, 0.08), winMat);
            win.position.set(0, mesh.position.y, s * (D / 2 + 0.02));
            tower.add(win);
        });

        // floor number label (front face)
        const label = f.level === 'Ground' ? 'G' : f.level;
        const tex = makeLabel(label, { w: 128, h: 64, font: '800 40px system-ui' });
        const plate = new THREE.Mesh(
            new THREE.PlaneGeometry(0.9, 0.45),
            new THREE.MeshBasicMaterial({ map: tex, transparent: true })
        );
        plate.position.set(-W / 2 - 0.55, mesh.position.y, D / 2 + 0.4);
        plate.rotation.y = Math.PI / 2 - 0.0;
        tower.add(plate);
        const plate2 = plate.clone();
        plate2.position.x = W / 2 + 0.55;
        plate2.rotation.y = -Math.PI / 2;
        tower.add(plate2);
    });

    // roof crown + sign
    const crown = new THREE.Mesh(
        new THREE.BoxGeometry(W * 0.55, 0.7, D * 0.55),
        new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.4, metalness: 0.5, emissive: 0x7c3aed, emissiveIntensity: 0.15 })
    );
    crown.position.y = 0.9 + n * (FH + GAP) + 0.4;
    crown.castShadow = true;
    tower.add(crown);

    const signTex = makeLabel('✚ RAHAT ANWAR', { w: 1024, h: 128, font: '800 64px system-ui' });
    const sign = new THREE.Mesh(
        new THREE.PlaneGeometry(7.5, 0.94),
        new THREE.MeshBasicMaterial({ map: signTex, transparent: true, side: THREE.DoubleSide })
    );
    sign.position.set(0, crown.position.y + 1.15, 0);
    tower.add(sign);
    const signBack = sign.clone();
    signBack.rotation.y = Math.PI;
    tower.add(signBack);

    // antenna
    const ant = new THREE.Mesh(
        new THREE.CylinderGeometry(0.04, 0.04, 1.6),
        new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.9, roughness: 0.3 })
    );
    ant.position.y = crown.position.y + 1.9;
    tower.add(ant);
    const antTip = new THREE.Mesh(
        new THREE.SphereGeometry(0.12, 12, 12),
        new THREE.MeshStandardMaterial({ color: 0xef4444, emissive: 0xef4444, emissiveIntensity: 1.4 })
    );
    antTip.position.y = crown.position.y + 2.75;
    tower.add(antTip);

    /* selection */
    const panel = document.getElementById('floorPanel');
    const pt = document.getElementById('fpTitle');
    const ps = document.getElementById('fpServices');
    let selected = -1;

    function selectFloor(i, scroll = false) {
        if (i < 0 || i >= floors.length) return;
        selected = i;
        floors.forEach((m, j) => {
            const on = j === i;
            m.material.emissiveIntensity = on ? 0.85 : m.userData.baseEmissive;
            m.scale.setScalar(on ? 1.03 : 1);
        });
        const f = FLOORS[i];
        pt.textContent = `Floor ${f.level} — ${f.title}`;
        ps.innerHTML = f.services.map(s => `<span>${s}</span>`).join('');
        document.querySelectorAll('.fcard').forEach((c, j) => c.classList.toggle('on', j === i));
        if (scroll) document.getElementById('towerStage').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    window.selectTowerFloor = (i) => selectFloor(i);
    selectFloor(0);

    const ray = new THREE.Raycaster();
    const ptr = new THREE.Vector2();
    let downX = 0, downY = 0;
    renderer.domElement.addEventListener('pointerdown', e => { downX = e.clientX; downY = e.clientY; });
    renderer.domElement.addEventListener('pointerup', e => {
        if (Math.hypot(e.clientX - downX, e.clientY - downY) > 6) return; // was a drag
        const r = renderer.domElement.getBoundingClientRect();
        ptr.x = ((e.clientX - r.left) / r.width) * 2 - 1;
        ptr.y = -((e.clientY - r.top) / r.height) * 2 + 1;
        ray.setFromCamera(ptr, camera);
        const hit = ray.intersectObjects(floors, false)[0];
        if (hit) selectFloor(hit.object.userData.floorIndex);
    });

    function resize() {
        const w = stage.clientWidth, h = stage.clientHeight;
        if (!w || !h) return;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    }
    new ResizeObserver(resize).observe(stage);
    resize();

    (function loop() {
        requestAnimationFrame(loop);
        controls.update();
        antTip.material.emissiveIntensity = 1 + Math.sin(performance.now() / 300) * 0.7;
        renderer.render(scene, camera);
    })();
}

/* ---------------- 3D HUMAN BODY ---------------- */

const BN = window.LANDING?.lang === 'bn';
const L = (en, bn) => (BN ? bn : en);

const ORGANS = {
    brain:   { tag: L('Organ · Head', 'অঙ্গ · মস্তক'), name: L('Brain', 'মস্তিষ্ক'), desc: L('The body\u2019s control center — about 86 billion neurons processing everything you see, feel and decide.', 'দেহের নিয়ন্ত্রণ কেন্দ্র — আপনি যা দেখেন, অনুভব করেন ও সিদ্ধান্ত নেন তার সবকিছু প্রক্রিয়া করে প্রায় ৮৬ বিলিয়ন নিউরন।'), work: L('⚙ Controls thought, memory, senses, movement and every organ system via the nervous system.', '⚙ স্নায়ুতন্ত্রের মাধ্যমে চিন্তা, স্মৃতি, ইন্দ্রিয়, নড়াচড়া ও প্রতিটি অঙ্গ-তন্ত্র নিয়ন্ত্রণ করে।') },
    heart:   { tag: L('Organ · Chest', 'অঙ্গ · বুক'), name: L('Heart', 'হৃৎপিণ্ড'), desc: L('A fist-sized muscular pump that beats ~100,000 times a day, pushing blood to every cell in the body.', 'মুষ্টির আকারের পেশিবহুল পাম্প যা দিনে ~এক লক্ষবার স্পন্দিত হয়ে রক্ত দেহের প্রতিটি কোষে পৌঁছে দেয়।'), work: L('⚙ Pumps oxygenated blood through arteries and returns deoxygenated blood via veins.', '⚙ ধমনী দিয়ে অক্সিজেনযুক্ত রক্ত পাম্প করে এবং শিরা দিয়ে অবক্সিজেনযুক্ত রক্ত ফেরত আনে।') },
    lungs:   { tag: L('Organ · Chest', 'অঙ্গ · বুক'), name: L('Lungs', 'ফুসফুস'), desc: L('Two spongy organs that fill with air ~20,000 times a day, exchanging gases with every breath.', 'দুটি স্পঞ্জের মতো অঙ্গ যা দিনে ~২০ হাজারবার বাতাসে ভরে প্রতি শ্বাসে গ্যাস বিনিময় করে।'), work: L('⚙ Absorbs oxygen into the blood and expels carbon dioxide.', '⚙ রক্তে অক্সিজেন শোষণ করে এবং কার্বন ডাইঅক্সাইড বের করে দেয়।') },
    liver:   { tag: L('Organ · Abdomen', 'অঙ্গ · পেট'), name: L('Liver', 'যকৃত'), desc: L('The body\u2019s largest internal organ — a chemical factory weighing ~1.5 kg.', 'দেহের বৃহত্তম অভ্যন্তরীণ অঙ্গ — ~১.৫ কেজি ওজনের এক রাসায়নিক কারখানা।'), work: L('⚙ Detoxifies blood, produces bile, stores glycogen and synthesizes proteins.', '⚙ রক্ত বিশোধন করে, পিত্ত তৈরি করে, গ্লাইকোজেন সঞ্চয় ও প্রোটিন সংশ্লেষণ করে।') },
    stomach: { tag: L('Organ · Abdomen', 'অঙ্গ · পেট'), name: L('Stomach', 'পাকস্থলী'), desc: L('A muscular J-shaped pouch that churns food with acid and enzymes, starting digestion.', 'একটি পেশিবহুল J আকৃতির থলি যা এসিড ও এনজাইম দিয়ে খাদ্য নাড়াচাড়া করে হজম শুরু করে।'), work: L('⚙ Breaks food into chyme and releases it gradually into the small intestine.', '⚙ খাদ্যকে কাইমে ভেঙে ধীরে ধীরে ক্ষুদ্রান্ত্রে ছেড়ে দেয়।') },
    kidneys: { tag: L('Organ · Abdomen', 'অঙ্গ · পেট'), name: L('Kidneys', 'বৃক্ক'), desc: L('Two bean-shaped filters that process ~180 litres of blood every day.', 'দুটি শিমের আকৃতির ফিল্টার যা প্রতিদিন ~১৮০ লিটার রক্ত প্রক্রিয়া করে।'), work: L('⚙ Filter waste, balance fluids & electrolytes, and produce urine.', '⚙ বর্জ্য ফিল্টার করে, তরল ও ইলেকট্রোলাইটের ভারসাম্য রাখে এবং মূত্র তৈরি করে।') },
};

async function initBody() {
    const stage = document.getElementById('bodyStage');
    if (!stage) return;
    await three();

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(40, 1, 0.1, 100);
    camera.position.set(0, 2.1, 6.4);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    stage.prepend(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.enablePan = false;
    controls.minDistance = 3.4;
    controls.maxDistance = 9;
    controls.target.set(0, 2.0, 0);

    scene.add(new THREE.HemisphereLight(0xa7f3d0, 0x0f172a, 1.0));
    const key = new THREE.DirectionalLight(0xffffff, 1.6);
    key.position.set(4, 7, 5);
    scene.add(key);
    const glow = new THREE.PointLight(0x8b5cf6, 30, 12);
    glow.position.set(-3, 3, 3);
    scene.add(glow);

    const figure = new THREE.Group();
    scene.add(figure);

    const bone = new THREE.MeshStandardMaterial({ color: 0xe6dcc3, roughness: 0.75 });
    const boneDim = new THREE.MeshStandardMaterial({ color: 0xcfc4a8, roughness: 0.8 });
    const flesh = new THREE.MeshPhysicalMaterial({
        color: 0x14b8a6, transparent: true, opacity: 0.13,
        roughness: 0.25, metalness: 0, depthWrite: false,
    });
    const organMats = {};
    const clickables = [];

    function organMat(color, keyName) {
        const m = new THREE.MeshStandardMaterial({
            color, emissive: color, emissiveIntensity: 0.55,
            roughness: 0.35,
        });
        organMats[keyName] = m;
        return m;
    }
    function addOrgan(keyName, mesh) {
        mesh.userData.organ = keyName;
        clickables.push(mesh);
        figure.add(mesh);
        return mesh;
    }
    function mesh(geo, mat, x, y, z, rx = 0, ry = 0, rz = 0, s = 1) {
        const m = new THREE.Mesh(geo, mat);
        m.position.set(x, y, z);
        m.rotation.set(rx, ry, rz);
        if (typeof s === 'number') m.scale.setScalar(s); else m.scale.copy(s);
        m.castShadow = true;
        return m;
    }
    const sph = (r, ws = 20, hs = 14) => new THREE.SphereGeometry(r, ws, hs);
    const cap = (r, l) => new THREE.CapsuleGeometry(r, l, 6, 14);
    const box = (w, h, d) => new THREE.BoxGeometry(w, h, d);
    const cyl = (rt, rb, h, s = 12) => new THREE.CylinderGeometry(rt, rb, h, s);

    /* ---- translucent body shell ---- */
    const torsoShell = mesh(cap(0.46, 1.35), flesh, 0, 2.15, 0, 0, 0, 0, new THREE.Vector3(1, 1, 0.72));
    torsoShell.castShadow = false;
    figure.add(torsoShell);
    const headShell = mesh(sph(0.4), flesh, 0, 3.45, 0);
    headShell.castShadow = false;
    figure.add(headShell);
    const legL = mesh(cap(0.16, 0.8), flesh, -0.17, 0.72, 0, 0, 0, 0, new THREE.Vector3(1, 1, 0.8)); legL.castShadow = false; figure.add(legL);
    const legR = legL.clone(); legR.position.x = 0.17; figure.add(legR);
    const armL = mesh(cap(0.11, 0.75), flesh, -0.56, 2.35, 0, 0, 0, 0.35, new THREE.Vector3(1, 1, 0.8)); armL.castShadow = false; figure.add(armL);
    const armR = armL.clone(); armR.position.x = 0.56; armR.rotation.z = -0.35; figure.add(armR);

    /* ---- skeleton ---- */
    figure.add(mesh(sph(0.3), bone, 0, 3.5, 0));                                  // skull
    figure.add(mesh(box(0.16, 0.12, 0.14), boneDim, 0, 3.18, 0.04));              // jaw
    for (let i = 0; i < 9; i++) figure.add(mesh(sph(0.055), bone, 0, 3.05 - i * 0.19, -0.02)); // spine
    figure.add(mesh(box(0.4, 0.2, 0.26), bone, 0, 1.28, 0));                      // pelvis
    // ribs — front arcs
    for (let i = 0; i < 5; i++) {
        const rib = mesh(new THREE.TorusGeometry(0.4 - i * 0.015, 0.028, 8, 24, Math.PI), bone, 0, 2.62 - i * 0.2, 0.05, Math.PI / 2.3, 0, 0);
        figure.add(rib);
    }
    figure.add(mesh(sph(0.075), bone, -0.46, 2.95, 0)); figure.add(mesh(sph(0.075), bone, 0.46, 2.95, 0)); // shoulders
    figure.add(mesh(sph(0.06), bone, -0.68, 1.95, 0.06)); figure.add(mesh(sph(0.06), bone, 0.68, 1.95, 0.06)); // hands
    figure.add(mesh(sph(0.09), bone, -0.19, 0.12, 0.14)); figure.add(mesh(sph(0.09), bone, 0.19, 0.12, 0.14)); // feet
    figure.add(mesh(cyl(0.05, 0.05, 0.5), bone, -0.56, 2.5, 0, 0, 0, 0.4));      // upper arm L
    figure.add(mesh(cyl(0.045, 0.045, 0.5), bone, 0.56, 2.5, 0, 0, 0, -0.4));     // upper arm R
    figure.add(mesh(cyl(0.05, 0.05, 0.75), bone, -0.18, 0.75, 0));               // thigh L
    figure.add(mesh(cyl(0.05, 0.05, 0.75), bone, 0.18, 0.75, 0));                // thigh R
    figure.add(mesh(cyl(0.04, 0.04, 0.7), bone, -0.18, 0.28, 0.02));             // shin L
    figure.add(mesh(cyl(0.04, 0.04, 0.7), bone, 0.18, 0.28, 0.02));              // shin R

    /* ---- organs (clickable, glowing) ---- */
    addOrgan('brain', mesh(sph(0.19), organMat(0xf472b6, 'brain'), 0, 3.52, 0.05));
    addOrgan('heart', mesh(sph(0.15), organMat(0xef4444, 'heart'), -0.1, 2.5, 0.22, 0, 0, 0, new THREE.Vector3(1, 1.15, 0.9)));
    const lungL = addOrgan('lungs', mesh(sph(0.17), organMat(0xfb7185, 'lungs'), -0.2, 2.62, 0.16, 0, 0, 0, new THREE.Vector3(0.75, 1.25, 0.6)));
    const lungR = mesh(sph(0.17), organMat(0xfb7185, 'lungs'), 0.2, 2.62, 0.16, 0, 0, 0, new THREE.Vector3(0.75, 1.25, 0.6));
    lungR.userData.organ = 'lungs'; clickables.push(lungR); figure.add(lungR);
    addOrgan('liver', mesh(sph(0.18), organMat(0x92400e, 'liver'), 0.14, 2.32, 0.2, 0, 0, 0, new THREE.Vector3(1.3, 0.8, 0.7)));
    addOrgan('stomach', mesh(sph(0.13), organMat(0xfbbf24, 'stomach'), -0.16, 2.18, 0.22, 0, 0, 0, new THREE.Vector3(1, 0.85, 0.9)));
    const kidL = addOrgan('kidneys', mesh(sph(0.07), organMat(0x7c3aed, 'kidneys'), -0.15, 1.82, 0.22, 0, 0, 0, new THREE.Vector3(0.7, 1.5, 0.7)));
    const kidR = mesh(sph(0.07), organMat(0x7c3aed, 'kidneys'), 0.15, 1.82, 0.22, 0, 0, 0, new THREE.Vector3(0.7, 1.5, 0.7));
    kidR.userData.organ = 'kidneys'; clickables.push(kidR); figure.add(kidR);

    /* organ panel */
    const listEl = document.getElementById('organList');
    const tagEl = document.getElementById('ocTag');
    const nameEl = document.getElementById('ocName');
    const descEl = document.getElementById('ocDesc');
    const workEl = document.getElementById('ocWork');

    Object.entries(ORGANS).forEach(([k, o]) => {
        const b = document.createElement('button');
        b.textContent = o.name;
        b.dataset.organ = k;
        b.addEventListener('click', () => selectOrgan(k));
        listEl.appendChild(b);
    });

    function selectOrgan(key) {
        const o = ORGANS[key];
        if (!o) return;
        tagEl.textContent = o.tag;
        nameEl.textContent = o.name;
        descEl.textContent = o.desc;
        workEl.textContent = o.work;
        listEl.querySelectorAll('button').forEach(b => b.classList.toggle('on', b.dataset.organ === key));
        clickables.forEach(m => {
            const on = m.userData.organ === key;
            m.material.emissiveIntensity = on ? 1.4 : 0.55;
            m.scale.multiplyScalar(1); // keep scale; pulse handles emphasis
        });
        selectedOrgan = key;
    }
    let selectedOrgan = 'heart';
    selectOrgan('heart');

    const ray = new THREE.Raycaster();
    const ptr = new THREE.Vector2();
    let downX = 0, downY = 0;
    renderer.domElement.addEventListener('pointerdown', e => { downX = e.clientX; downY = e.clientY; });
    renderer.domElement.addEventListener('pointerup', e => {
        if (Math.hypot(e.clientX - downX, e.clientY - downY) > 6) return;
        const r = renderer.domElement.getBoundingClientRect();
        ptr.x = ((e.clientX - r.left) / r.width) * 2 - 1;
        ptr.y = -((e.clientY - r.top) / r.height) * 2 + 1;
        ray.setFromCamera(ptr, camera);
        const hit = ray.intersectObjects(clickables, false)[0];
        if (hit?.object.userData.organ) selectOrgan(hit.object.userData.organ);
    });

    function resize() {
        const w = stage.clientWidth, h = stage.clientHeight;
        if (!w || !h) return;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    }
    new ResizeObserver(resize).observe(stage);
    resize();

    (function loop() {
        requestAnimationFrame(loop);
        controls.update();
        const t = performance.now() / 400;
        // heartbeat pulse on selected organ
        clickables.forEach(m => {
            if (m.userData.organ === selectedOrgan) {
                const s = 1 + Math.sin(t) * 0.08;
                // pulse around base scale — store base on first pass
                if (!m.userData.baseScale) m.userData.baseScale = m.scale.clone();
                m.scale.copy(m.userData.baseScale).multiplyScalar(s);
            } else if (m.userData.baseScale) {
                m.scale.copy(m.userData.baseScale);
            }
        });
        figure.rotation.y += 0.0016;
        renderer.render(scene, camera);
    })();
}

/* ---------------- BOOKING STEPPER ---------------- */

function initBooking() {
    const form = document.getElementById('bookForm');
    if (!form) return;

    const steps = [...form.querySelectorAll('[data-step]')];
    const labels = [...form.querySelectorAll('.bstep')];
    const prev = document.getElementById('prevStep');
    const next = document.getElementById('nextStep');
    const submit = document.getElementById('submitBook');
    let cur = 0;

    const doctorInput = document.getElementById('fDoctor');
    const deptInput = document.getElementById('fDept');

    function show(i) {
        cur = i;
        steps.forEach((s, j) => s.classList.toggle('hidden', j !== i));
        labels.forEach((l, j) => {
            l.classList.toggle('on', j === i);
            l.classList.toggle('done', j < i);
        });
        prev.classList.toggle('hidden', i === 0);
        next.classList.toggle('hidden', i === steps.length - 1);
        submit.classList.toggle('hidden', i !== steps.length - 1);
        form.querySelectorAll('input,select,textarea').forEach(el => {
            if (['doctor_id', 'department_id'].includes(el.name)) return;
            el.disabled = true;
        });
        steps[i].querySelectorAll('input,select,textarea').forEach(el => { el.disabled = false; });
    }

    // doctor pick
    form.querySelectorAll('.pick[data-pick="doctor"]').forEach(p => {
        p.addEventListener('click', () => {
            form.querySelectorAll('.pick').forEach(x => x.classList.remove('on'));
            p.classList.add('on');
            doctorInput.value = p.dataset.value;
            deptInput.value = p.dataset.dept || '';
            setTimeout(() => next.click(), 280);
        });
    });

    next.addEventListener('click', () => {
        if (cur === 0 && !doctorInput.value) {
            form.querySelector('[data-step="1"]').animate(
                [{ transform: 'translateX(0)' }, { transform: 'translateX(-8px)' }, { transform: 'translateX(8px)' }, { transform: 'translateX(0)' }],
                { duration: 300 });
            return;
        }
        if (cur === 1) {
            const d = document.getElementById('fDate');
            if (d && !d.value) { d.reportValidity(); return; }
        }
        if (cur < steps.length - 1) show(cur + 1);
    });
    prev.addEventListener('click', () => { if (cur > 0) show(cur - 1); });

    // prefill doctor from ?doctor= or session errors
    const pre = new URLSearchParams(location.search).get('doctor');
    if (pre) {
        const p = form.querySelector(`.pick[data-value="${pre}"]`);
        if (p) p.click();
    }

    show(0);
}

/* ---------------- BOOT ---------------- */

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}

function boot() {
    try { initBooking(); } catch (e) { console.error('booking', e); }

    // Lazy-load Three.js scenes only when their stage nears the viewport
    const lazy = (id, init) => {
        const el = document.getElementById(id);
        if (!el) return;
        let started = false;
        const io = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !started) {
                    started = true;
                    obs.disconnect();
                    init().catch(err => {
                        console.error(id, err);
                        el.insertAdjacentHTML('beforeend',
                            '<div style="position:absolute;inset:0;display:grid;place-items:center;color:#94a3b8;font-size:14px;padding:20px;text-align:center">3D view unavailable on this device</div>');
                    });
                }
            });
        }, { rootMargin: '400px' });
        io.observe(el);
    };

    lazy('towerStage', initTower);
    lazy('bodyStage', initBody);
}
