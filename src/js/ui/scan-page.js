// The scan screen: a start card, and a full-screen camera view with loading, aiming and order layers.
import { t } from "../i18n.js";
import { EXPERIENCE, whatsappUrl } from "../domain/experience.js";
import { startAr } from "../services/ar-service.js";
import { h } from "../foundation/ui/dom.js";
import { card, pageHead } from "../foundation/ui/components.js";
import { drawOverlay } from "./overlay.js";

const ACTIVE = new Set(["starting", "preparing", "searching", "found"]);
// The camera opens by itself once, when the app is launched.
let launched = false;

const orderLink = extra => h(`a.btn.btn-primary.btn-lg.w-100${extra}`, {
    href: whatsappUrl(EXPERIENCE.phone, t("scan.orderText")), target: "_blank", rel: "noopener", hidden: true
}, t("scan.order"));

/** @returns {{ nodes: Node[], mounted: () => void, destroy: () => void }} mounted() is called once the nodes are in the page. */
export function scanPage() {
    let session = null;

    // The start card: what is shown before, after, and when the camera fails.
    const message = h("p.text-center.mb-3", { role: "status" }, t("scan.idle"));
    const open = h("button.btn.btn-primary.btn-lg.w-100", { type: "button", onclick: () => openView() }, t("scan.start"));
    const cardOrder = orderLink(".mt-2");

    // The camera view. Always dark: its controls sit on top of live video.
    // MindAR positions its video and canvases itself: the stage never mirrors.
    const stage = h("div.scan-stage", { dir: "ltr", onpointerdown: () => session?.tap() });
    const percentText = h("span");
    const loader = h("div.scan-loader", { "aria-hidden": "true" }, percentText);
    const status = h("p.scan-status", { role: "status", "aria-live": "polite" });
    const viewOrder = orderLink(".scan-order");
    const view = h("dialog.scan-view", { "data-bs-theme": "dark", "aria-label": t("app.title"), onclose: () => stop() },
        stage,
        h("button.round-link.scan-close", { type: "button", "aria-label": t("scan.close"), onclick: () => view.close() }, "✕"),
        loader,
        h("div.scan-frame", { "aria-hidden": "true" }),
        h("div.scan-bottom", {}, status, viewOrder));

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
        status.textContent = t(`scan.${state}`, { n: percent ?? 0 });
        percentText.textContent = state === "preparing" ? `${percent}%` : "";
        loader.style.setProperty("--p", percent ?? 25);
        // Stays after the first recognition, so it can be tapped without holding the camera still.
        if (state === "found") viewOrder.hidden = cardOrder.hidden = false;
    };

    function run() {
        stop();
        session = startAr({
            container: stage, target: EXPERIENCE.target, onState: show,
            draw: THREE => drawOverlay(THREE, t("scan.overlay"))
        });
    }

    function openView() {
        message.textContent = t("scan.idle");
        open.textContent = t("scan.start");
        viewOrder.hidden = true;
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

    const demo = h("a.d-block.text-center.small.mt-3", { href: EXPERIENCE.target, target: "_blank", rel: "noopener" }, t("scan.demoTarget"));
    return {
        nodes: [pageHead(t("nav.home")), card("", message, open, cardOrder, demo), view],
        mounted: () => {
            if (!launched) openView();
            launched = true;
        },
        destroy: () => { document.removeEventListener("visibilitychange", onVisibility); stop(); }
    };
}
