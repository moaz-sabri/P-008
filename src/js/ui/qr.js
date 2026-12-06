// A QR code of a target's link, drawn in the browser (nothing is sent anywhere) and downloadable as an SVG.
import qrcode from "qrcode-generator";
import { t } from "../i18n.js";

/** Shows (or hides) the QR code of the link in the item's box. */
export function toggleQr(button) {
    const item = button.closest(".item");
    const existing = item.querySelector(".qr-box");
    if (existing) return void existing.remove();

    const qr = qrcode(0, "M");
    qr.addData(item.querySelector(".link-field").value);
    qr.make();
    const svg = qr.createSvgTag({ cellSize: 6, margin: 4, scalable: true });
    const box = document.createElement("div");
    box.className = "qr-box mt-2";
    box.innerHTML = svg; // generated here from the link, not from user HTML
    const download = document.createElement("a");
    download.className = "btn btn-sm btn-outline-secondary mt-2";
    download.textContent = t("targets.qrDownload");
    download.download = `${item.querySelector(".fw-medium").textContent.trim().replace(/[^\p{L}\p{N}]+/gu, "-") || "target"}.svg`;
    download.href = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
    box.append(download);
    button.closest(".d-flex").after(box);
}
