// The content shown above the target: a burger that assembles itself, a ring and a greeting.
import { bounce, clamp01, pop, pulse } from "../domain/animation.js";
import { burgerLayers } from "./burger.js";

function greeting(THREE, label) {
    const canvas = document.createElement("canvas");
    canvas.width = 512;
    canvas.height = 192;
    const g = canvas.getContext("2d");
    // Translucent dark pill with a fine light edge, like the app's glass surfaces.
    g.fillStyle = "rgb(18 18 18 / 68%)";
    g.strokeStyle = "rgb(255 255 255 / 45%)";
    g.lineWidth = 4;
    g.beginPath();
    g.roundRect(2, 2, 508, 188, 94);
    g.fill();
    g.stroke();
    g.fillStyle = "#fff";
    g.font = "bold 72px system-ui, sans-serif";
    g.textAlign = "center";
    g.textBaseline = "middle";
    g.direction = document.documentElement.dir === "rtl" ? "rtl" : "ltr";
    g.fillText(label, 256, 100, 460);

    const map = new THREE.CanvasTexture(canvas);
    map.colorSpace = THREE.SRGBColorSpace;
    return new THREE.Mesh(new THREE.PlaneGeometry(0.48, 0.18),
        new THREE.MeshBasicMaterial({ map, transparent: true, depthTest: false }));
}

const MODEL_SIZE = 0.42; // the longest side of an uploaded model, in the target's width units

/** Loads an uploaded .glb into `holder`, centred and scaled to MODEL_SIZE. Resolves with its animation mixer (or null). */
async function loadModel(THREE, loader, url, holder) {
    const gltf = await loader.loadAsync(url);
    // The soft room is dim for fully metallic surfaces: lift what they reflect.
    gltf.scene.traverse(o => { if (o.material?.isMeshStandardMaterial) o.material.envMapIntensity = 3; });
    const box = new THREE.Box3().setFromObject(gltf.scene);
    const size = box.getSize(new THREE.Vector3());
    const scale = MODEL_SIZE / (Math.max(size.x, size.y, size.z) || 1);
    gltf.scene.position.sub(box.getCenter(new THREE.Vector3()));
    const fit = new THREE.Group();
    fit.scale.setScalar(scale);
    fit.add(gltf.scene);
    holder.add(fit);
    if (!gltf.animations.length) return null;
    const mixer = new THREE.AnimationMixer(gltf.scene);
    gltf.animations.forEach(clip => mixer.clipAction(clip).play());
    return mixer;
}

/**
 * @param {object} THREE
 * @param {string} label text above the image ("" for none)
 * @param {string} model "burger" | "badge" | "file"
 * @param {{ loader?: object, modelUrl?: string, environment?: object, onModelError?: (error: Error) => void }} extras
 * @returns {{ object: object, tick: (ms: number) => void, appear: () => void, tap: () => void }}
 * appear() replays the entrance; tap() takes the burger apart and puts it back.
 */
export function drawOverlay(THREE, label, model = "burger", { loader, modelUrl, environment, onModelError } = {}) {
    let now = 0, born = null, tapped = -Infinity, last = null;
    const layers = model === "burger" ? burgerLayers(THREE) : [];
    const burger = new THREE.Group();
    for (const layer of layers) burger.add(layer);

    // Tilted halfway, so it reads well on a flat menu card and on an upright screen.
    const stand = new THREE.Group();
    stand.rotation.x = 0.55;
    stand.position.set(0, -0.14, 0.18);
    stand.add(burger);

    const ring = new THREE.Mesh(new THREE.TorusGeometry(0.42, 0.006, 8, 96),
        new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.75 }));
    const dots = new THREE.Group();
    const dot = new THREE.SphereGeometry(0.014, 10, 8);
    for (let i = 0; i < 10; i++) {
        const mesh = new THREE.Mesh(dot, new THREE.MeshBasicMaterial({ color: 0xffffff }));
        const angle = (i / 10) * Math.PI * 2;
        mesh.position.set(Math.cos(angle) * 0.42, Math.sin(angle) * 0.42, 0.02 + (i % 3) * 0.04);
        dots.add(mesh);
    }

    // An uploaded model appears when it has loaded; until then (and if it fails) only the ring and text show.
    const upload = new THREE.Group();
    upload.visible = false;
    stand.add(upload);
    let mixer = null, loadedAt = null;
    if (model === "file" && modelUrl && loader) {
        loadModel(THREE, loader, modelUrl, upload).then(m => { mixer = m; upload.visible = true; loadedAt = now; }, onModelError);
    }

    const sign = label ? greeting(THREE, label) : null;
    sign?.position.set(0, model === "badge" ? 0 : 0.5, 0.3);

    const sun = new THREE.DirectionalLight(0xffffff, 3);
    sun.position.set(0.6, 1, 1.2);

    const object = new THREE.Group();
    object.add(new THREE.HemisphereLight(0xffffff, 0x998877, 3.4), sun, ring, dots, stand);
    if (sign) object.add(sign);

    return {
        object,
        // Metallic materials (the glTF default) look black without something to reflect: uploaded models get a soft room.
        environment: model === "file" ? environment ?? null : null,
        appear: () => { born = null; tapped = -Infinity; },
        tap: () => { if (now - tapped > 1600) tapped = now; },
        tick: ms => {
            const delta = last === null ? 0 : (ms - last) / 1000;
            last = ms;
            now = ms;
            born ??= ms;
            const age = (ms - born) / 1000;
            const apart = pulse((ms - tapped) / 1600);

            // Layers drop one after another, then spread apart on a tap.
            layers.forEach((layer, i) => {
                const fall = clamp01((age - i * 0.16) / 0.7);
                layer.visible = fall > 0;
                layer.position.y = layer.userData.y + (1 - bounce(fall)) * 0.7 + apart * i * 0.075;
            });
            burger.rotation.y = ms / 1400 + apart * Math.PI * 2;
            burger.position.y = Math.sin(ms / 600) * 0.012;

            if (upload.visible) {
                mixer?.update(delta);
                upload.scale.setScalar(Math.max(0.001, pop((ms - loadedAt) / 700)));
                upload.rotation.y = ms / 1800 + apart * Math.PI * 2;
                upload.position.y = Math.sin(ms / 600) * 0.012;
            }

            ring.scale.setScalar(pop(age / 0.6) * (1 + Math.sin(ms / 400) * 0.04));
            dots.scale.setScalar(pop(age / 0.9) * (1 + apart * 0.35));
            dots.rotation.z = ms / 2200;
            sign?.scale.setScalar(Math.max(0.001, pop((age - 1.1) / 0.5)));
        }
    };
}
