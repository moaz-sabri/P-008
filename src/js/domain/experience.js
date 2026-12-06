// The phase 1 demo experience and the pure rules around it.
export const EXPERIENCE = Object.freeze({
    target: "targets/target.png",
    phone: "10000000000" // Placeholder until a real WhatsApp number exists (international format, digits only).
});

export const whatsappUrl = (phone, text) => `https://wa.me/${phone.replace(/\D/g, "")}?text=${encodeURIComponent(text)}`;

/** Why the camera could not start: "denied" (permission) · "unavailable" (no usable camera) · "error". */
export function cameraFailure(error) {
    if (["NotAllowedError", "SecurityError"].includes(error?.name)) return "denied";
    if (["NotFoundError", "NotReadableError", "OverconstrainedError", "NotSupportedError"].includes(error?.name)) return "unavailable";
    return "error";
}
