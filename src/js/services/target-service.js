// Preparing and sending a new target: the image is compiled in the owner's browser, the server stores the result.
import { loadMindAr } from "../repositories/target-repository.js";

/** @returns {Promise<Blob>} the compiled target (.mind) of an image file */
export async function compileTarget(file, onProgress) {
    const MindAr = await loadMindAr();
    const url = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = url;
        await image.decode();
        const compiler = new MindAr.Compiler();
        await compiler.compileImageTargets([image], percent => onProgress(Math.round(percent)));
        return new Blob([await compiler.exportData()]);
    } finally {
        URL.revokeObjectURL(url);
    }
}

/** @returns {Promise<{ ok: boolean, data?: { redirect: string }, error?: { message: string, fields?: Record<string,string> } }>} */
export async function sendTarget(url, formData) {
    const response = await fetch(url, { method: "POST", body: formData, headers: { Accept: "application/json" }, credentials: "same-origin" });
    try {
        return await response.json();
    } catch {
        return { ok: false, error: { message: "" } };
    }
}
