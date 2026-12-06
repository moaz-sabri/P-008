// Preparing and sending a new target: the image is compiled in the owner's browser, the server stores the result.
import { loadMindAr, modelLoader } from "../repositories/target-repository.js";

/** Reads the model file the way the visitors' browsers will; throws when it cannot be shown. */
export async function checkModel(file) {
    const MindAr = await loadMindAr();
    const loader = modelLoader(MindAr);
    try {
        await loader.parseAsync(await file.arrayBuffer(), "");
    } finally {
        loader.dracoLoader?.dispose();
    }
}

const MAX_SIDE = 1024; // enough to recognise a card or cover, and keeps the compiled file small

/** The image, scaled down to MAX_SIDE when it is larger. */
async function shrink(url) {
    const image = new Image();
    image.src = url;
    await image.decode();
    const scale = Math.min(1, MAX_SIDE / Math.max(image.naturalWidth, image.naturalHeight));
    if (scale === 1) return image;
    const canvas = document.createElement("canvas");
    canvas.width = Math.round(image.naturalWidth * scale);
    canvas.height = Math.round(image.naturalHeight * scale);
    canvas.getContext("2d").drawImage(image, 0, 0, canvas.width, canvas.height);
    const small = new Image();
    small.src = canvas.toDataURL("image/png");
    await small.decode();
    return small;
}

/** @returns {Promise<Blob>} the compiled target (.mind) of an image file */
export async function compileTarget(file, onProgress) {
    const MindAr = await loadMindAr();
    const url = URL.createObjectURL(file);
    try {
        const image = await shrink(url);
        const compiler = new MindAr.Compiler();
        await compiler.compileImageTargets([image], percent => onProgress(Math.round(percent)));
        return new Blob([await compiler.exportData()]);
    } finally {
        URL.revokeObjectURL(url);
    }
}

/** @returns {Promise<{ ok: boolean, status?: number, data?: { redirect: string }, error?: { message: string, fields?: Record<string,string> } }>} `status` is set when the answer was not JSON */
export async function sendTarget(url, formData) {
    const response = await fetch(url, { method: "POST", body: formData, headers: { Accept: "application/json" }, credentials: "same-origin" });
    try {
        return await response.json();
    } catch {
        // A proxy or PHP limit answered instead of the app (413 too large, 5xx...): the caller words it.
        return { ok: false, status: response.status, error: { message: "" } };
    }
}
