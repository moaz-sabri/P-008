// Loads the vendored tracking library and target images.
export const loadMindAr = () => import(new URL("vendor/mindar.js", document.baseURI).href);

export async function loadImage(url) {
    const image = new Image();
    image.src = url;
    await image.decode();
    return image;
}
