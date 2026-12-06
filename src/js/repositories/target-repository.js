// Loads the vendored tracking library and target images.
export const loadMindAr = () => import(new URL("/vendor/mindar.js", location.origin).href);

/** A compiled target (.mind file) as an object URL, or null when the file is missing. */
export async function loadCompiled(url) {
    const response = await fetch(url);
    return response.ok ? URL.createObjectURL(await response.blob()) : null;
}

export async function loadImage(url) {
    const image = new Image();
    image.src = url;
    await image.decode();
    return image;
}

/** A glTF loader that also reads Draco- and meshopt-compressed models (decoders are served from /vendor/). */
export function modelLoader(MindAr) {
    const loader = new MindAr.GLTFLoader();
    loader.setDRACOLoader(new MindAr.DRACOLoader().setDecoderPath(new URL("/vendor/draco/", location.origin).href));
    loader.setMeshoptDecoder(MindAr.MeshoptDecoder);
    return loader;
}
