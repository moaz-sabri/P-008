// Entry point: Foundation modules, the app shell, then the pages.
import { i18n, t } from "./i18n.js";
import { theme } from "./theme.js";
import { registerPwa } from "./foundation/pwa.js";
import { icon } from "./foundation/ui/icons.js";
import { card, empty, navLink, pageHead } from "./foundation/ui/components.js";
import { scanPage } from "./ui/scan-page.js";

const PAGES = { home: "home", settings: "settings" };
let page = null;

function render() {
    const name = location.hash.slice(1) in PAGES ? location.hash.slice(1) : "home";
    document.getElementById("nav").replaceChildren(...Object.entries(PAGES).map(([key, ic]) => navLink(`#${key}`, t(`nav.${key}`), icon(ic), key === name)));
    page?.destroy();
    page = name === "home" ? scanPage() : null;
    document.getElementById("main").replaceChildren(...(page?.nodes ?? [pageHead(t(`nav.${name}`)), card("", empty(t("app.empty")))]));
    page?.mounted();
}

i18n.setLang(i18n.detect());
i18n.apply();
theme.apply();
document.getElementById("theme-toggle").addEventListener("click", () => theme.toggle());
addEventListener("hashchange", render);
render();
registerPwa();
