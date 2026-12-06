// One AR session: permission → compile the target → track it → draw over it.
import { cameraFailure } from "../domain/experience.js";
import { loadCompiled, loadImage, loadMindAr } from "../repositories/target-repository.js";

// MindAR swallows getUserMedia errors, so permission is asked here first to know why it failed.
async function askCamera() {
    if (!navigator.mediaDevices?.getUserMedia) throw new DOMException("no camera API", "NotSupportedError");
    const stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: "environment" } });
    stream.getTracks().forEach(track => track.stop());
}

// Prepared targets stay in memory, so scanning again starts without the wait.
const prepared = new Map();

async function compile(MindAr, url, onProgress) {
    if (!prepared.has(url)) {
        const compiler = new MindAr.Compiler();
        await compiler.compileImageTargets([await loadImage(url)], onProgress);
        prepared.set(url, new Blob([await compiler.exportData()]));
    }
    return URL.createObjectURL(prepared.get(url));
}

/**
 * @param {{ container: HTMLElement, target: string, mind?: string, draw: (THREE: object, MindAr: object, renderer: object) => { object: object, environment?: object, tick: (ms: number) => void, appear: () => void, tap: () => void },
 *           onState: (state: string, percent?: number) => void }} options
 * @returns {{ stop: () => void, tap: () => void }}
 */
export function startAr({ container, target, mind, draw, onState }) {
    let stopped = false;
    let mindar = null;
    let running = false;
    let overlay = null;
    let lostAt = -Infinity;
    let found = false;
    // Each session draws into its own box, so a late cleanup never touches a newer session.
    const host = document.createElement("div");
    container.append(host);
    let targetUrl = null;

    const release = () => {
        if (targetUrl) URL.revokeObjectURL(targetUrl);
        targetUrl = null;
        if (mindar) {
            mindar.renderer.setAnimationLoop(null);
            // stop() throws when the camera never started.
            try { mindar.stop(); } catch { /* nothing to stop */ }
            mindar.renderer.dispose();
            mindar = null;
        }
        host.remove();
    };

    const run = async () => {
        onState("starting");
        await askCamera();
        const MindAr = await loadMindAr();
        // A compiled target (uploaded by its owner) starts at once; otherwise the image is compiled here.
        targetUrl = (mind && await loadCompiled(mind)) || await compile(MindAr, target, percent => { if (!stopped) onState("preparing", Math.round(percent)); });
        if (stopped) return release();
        onState("starting");

        mindar = new MindAr.MindARThree({ container: host, imageTargetSrc: targetUrl, uiLoading: "no", uiScanning: "no", uiError: "no" });
        const { renderer, scene, camera } = mindar;
        overlay = draw(MindAr.THREE, MindAr, renderer);
        scene.environment = overlay.environment ?? null;
        const anchor = mindar.addAnchor(0);
        anchor.group.add(overlay.object);
        anchor.onTargetFound = () => {
            // A short tracking drop does not replay the entrance.
            if (performance.now() - lostAt > 2000) overlay.appear();
            found = true;
            onState("found");
        };
        anchor.onTargetLost = () => {
            found = false;
            lostAt = performance.now();
            onState("searching");
        };
        await mindar.start();
        if (stopped) return release();
        running = true;

        renderer.setAnimationLoop(ms => { overlay.tick(ms); renderer.render(scene, camera); });
        onState("searching");
    };

    run().catch(error => {
        release();
        if (stopped) return;
        console.error(error);
        onState(cameraFailure(error));
    });

    return {
        tap: () => { if (found) overlay.tap(); },
        stop: () => {
            stopped = true;
            host.hidden = true;
            // While starting, run() releases after its current step: MindAR cannot stop halfway.
            if (running) release();
        }
    };
}
