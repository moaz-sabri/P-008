// The scan screen: a start card, and a full-screen camera view with loading, aiming and order layers.
// The server renders <div id="scan-root" data-target data-mind data-model data-greeting data-model-url data-action data-action-label>.
import { t } from "../i18n.js";
import { startAr } from "../services/ar-service.js";
import { h } from "../foundation/ui/dom.js";
import { card } from "../foundation/ui/components.js";
import { modelLoader } from "../repositories/target-repository.js";
import { drawOverlay } from "./overlay.js";

const ACTIVE = new Set(["starting", "preparing", "searching", "found"]);
// With no action link (the owner chose no button) the buttons are never built.
const actionLink = (href, label, extra) => !href ? null : h(`a.btn.btn-primary.btn-lg.w-100${extra}`, {
    href, target: "_blank", rel: "noopener", hidden: true
}, label);

/** Builds the scan UI inside root; the camera opens by itself. @returns {() => void} a function that releases it */
export function mountScan(root) {
    const { target, mind, model, greeting, modelUrl, action, actionLabel } = root.dataset;
    let session = null;

    // The start card: what is shown before, after, and when the camera fails.
    const message = h("p.text-center.mb-3", { role: "status" }, t("scan.idle"));
    const open = h("button.btn.btn-primary.btn-lg.w-100", { type: "button", onclick: () => openView() }, t("scan.start"));
    const cardOrder = actionLink(action, actionLabel, ".mt-2");

    // The camera view. Always dark: its controls sit on top of live video.
    // MindAR positions its video and canvases itself: the stage never mirrors.
    const stage = h("div.scan-stage", { dir: "ltr", onpointerdown: () => session?.tap() });
    const percentText = h("span");
    const loader = h("div.scan-loader", { "aria-hidden": "true" }, percentText);
    const status = h("p.scan-status", { role: "status", "aria-live": "polite" });
    const viewOrder = actionLink(action, actionLabel, ".scan-order");
    const view = h("dialog.scan-view", { "data-bs-theme": "dark", "aria-label": t("app.title"), onclose: () => stop() },
        stage,
        h("button.round-link.scan-close", { type: "button", "aria-label": t("scan.close"), onclick: () => view.close() }, "✕"),
        loader,
        h("div.scan-frame", { "aria-hidden": "true" }),
        h("div.scan-bottom", {}, ...[status, viewOrder].filter(Boolean)));

    function stop() {
        session?.stop();
        session = null;
    }

    const show = (state, percent) => {
        if (!ACTIVE.has(state)) {
            session = null;
            view.close();
            message.textContent = t(`scan.${state}`);
            open.textContent = t("scan.retry");
            return;
        }
        view.dataset.state = state;
        status.textContent = t(state === "found" && model !== "burger" ? "scan.foundModel" : `scan.${state}`, { n: percent ?? 0 });
        percentText.textContent = state === "preparing" ? `${percent}%` : "";
        loader.style.setProperty("--p", percent ?? 25);
        // Stays after the first recognition, so it can be tapped without holding the camera still.
        if (state === "found" && viewOrder) viewOrder.hidden = cardOrder.hidden = false;
    };

    function run() {
        stop();
        session = startAr({
            container: stage, target, mind, onState: show,
            draw: (THREE, MindAr, renderer) => drawOverlay(THREE, greeting, model, {
                environment: model === "file" && MindAr.RoomEnvironment ? new THREE.PMREMGenerator(renderer).fromScene(new MindAr.RoomEnvironment(), 0.04).texture : null,
                loader: model === "file" ? modelLoader(MindAr) : null, modelUrl,
                onModelError: error => { console.error("The 3D model could not be loaded", error); status.textContent = t("scan.modelFailed"); }
            })
        });
    }

    function openView() {
        message.textContent = t("scan.idle");
        open.textContent = t("scan.start");
        if (viewOrder) viewOrder.hidden = true;
        view.dataset.state = "starting";
        // Opened first: MindAR sizes the video from the visible stage.
        view.showModal();
        run();
    }

    // The camera is released in the background (opening WhatsApp does that) and resumes on return.
    const onVisibility = () => {
        if (document.hidden) stop();
        else if (view.open && !session) run();
    };
    document.addEventListener("visibilitychange", onVisibility);

    root.replaceChildren(card("", ...[message, open, cardOrder].filter(Boolean)), view);
    // The camera opens by itself; if it cannot, the card shows why and offers a retry.
    openView();
    return () => { document.removeEventListener("visibilitychange", onVisibility); stop(); };
}
