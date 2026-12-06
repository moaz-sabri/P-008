// Why the camera could not start: "denied" (permission) · "unavailable" (no usable camera) · "error".
export function cameraFailure(error) {
    if (["NotAllowedError", "SecurityError"].includes(error?.name)) return "denied";
    if (["NotFoundError", "NotReadableError", "OverconstrainedError", "NotSupportedError"].includes(error?.name)) return "unavailable";
    return "error";
}
