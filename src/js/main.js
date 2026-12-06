// Entry point: pages are rendered by Twig; each page adds what it needs, chosen by <body data-page>.
import { i18n, t } from "./i18n.js";
import { theme } from "./theme.js";
import { registerPwa } from "./foundation/pwa.js";
import { toast } from "./foundation/ui/components.js";
import { mountScan } from "./ui/scan-page.js";
import { mountTargetForm } from "./ui/target-form.js";
import { toggleQr } from "./ui/qr.js";

i18n.setLang(document.documentElement.lang);
theme.apply();
document.getElementById("theme-toggle")?.addEventListener("click", () => theme.toggle());

const page = document.body.dataset.page;
if (page === "scan") mountScan(document.getElementById("scan-root"));
if (page === "target-new" || page === "target-edit") mountTargetForm(document.getElementById("target-form"));

// Copy the link next to the button; confirm before a delete form is sent.
document.addEventListener("click", async event => {
    const qr = event.target.closest("[data-qr]");
    if (qr) return void toggleQr(qr);
    const button = event.target.closest("[data-copy]");
    if (!button) return;
    const field = button.closest(".item").querySelector(".link-field");
    field.select();
    try {
        await navigator.clipboard.writeText(field.value);
        toast(t("targets.copied"));
    } catch { /* the link stays selected for a manual copy */ }
});
document.addEventListener("submit", event => {
    const message = event.target.dataset?.confirm;
    if (message && !confirm(message)) event.preventDefault();
});

// The bundle lives in assets/, so this also works under APP_BASE_PATH and on nested pages.
registerPwa({ url: new URL("../sw.js", import.meta.url).href, scope: new URL("../", import.meta.url).pathname });
