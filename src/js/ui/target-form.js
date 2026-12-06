// The target form (new and edit): shows the fields of the chosen button template, checks the 3D model the way
// visitors' browsers will read it, and — for a new target — compiles the image in the browser and sends everything in one request.
import { t } from "../i18n.js";
import { checkModel, compileTarget, sendTarget } from "../services/target-service.js";

const MODEL_MESSAGES = [[/KTX2|basis/i, "target.modelKtx2"]];

export function mountTargetForm(form) {
    const isNew = !form.hasAttribute("data-edit");
    const status = form.querySelector("#target-status");
    const submit = form.querySelector("[type=submit]");
    const imageError = form.querySelector("[data-error=image]");
    const modelError = form.querySelector("[data-error=model_file]");
    const type = form.querySelector("[data-action-type]");

    // Only the fields of the chosen template are shown; "no button" hides its text too.
    const syncAction = () => {
        form.querySelectorAll("[data-action-fields]").forEach(box => { box.hidden = box.dataset.actionFields !== type.value; });
        form.querySelector("[data-action-label]").hidden = type.value === "none";
    };
    type.addEventListener("change", syncAction);
    syncAction();

    const mark = (error, message) => {
        status.textContent = message;
        if (error) {
            error.textContent = message;
            error.previousElementSibling?.classList.add("is-invalid");
        }
        submit.disabled = false;
    };
    const clear = error => error?.previousElementSibling?.classList.remove("is-invalid");

    /** Returns false (and says why) when the chosen model file cannot be shown. */
    async function modelOk() {
        const file = form.elements.model_file.files[0];
        if (form.elements.model.value !== "file" || !file) return true;
        try {
            await checkModel(file);
            return true;
        } catch (error) {
            console.error("The 3D model cannot be read", error);
            const known = MODEL_MESSAGES.find(([pattern]) => pattern.test(error?.message ?? ""));
            mark(modelError, known ? t(known[1]) : t("target.modelUnreadable", { reason: String(error?.message ?? error).slice(0, 120) }));
            return false;
        }
    }

    /** The server drops the whole request when it is larger than its limit: say so here, with the real numbers. */
    function fitsServer() {
        const max = Number(form.dataset.maxUpload) || 0;
        const files = [form.elements.image.files[0], form.elements.model.value === "file" ? form.elements.model_file.files[0] : null];
        const size = files.reduce((sum, file) => sum + (file?.size ?? 0), 0) + 400 * 1024; // + the compiled target
        if (!max || size <= max) return true;
        const mb = bytes => (bytes / 1048576).toFixed(1);
        mark(modelError, t("target.serverLimit", { size: mb(size), max: mb(max) }));
        return false;
    }

    form.addEventListener("submit", async event => {
        event.preventDefault();
        submit.disabled = true;
        clear(imageError);
        clear(modelError);
        status.textContent = "";
        if (!(await modelOk())) return;
        if (!fitsServer()) return;
        const image = form.elements.image.files[0];
        if (!isNew && !image) return void form.submit(); // editing without a new image: the server saves the form as it is
        if (!image) return mark(imageError, t("target.image_required"));
        status.textContent = t("target.preparing", { n: 0 });
        try {
            const body = new FormData(form);
            body.set("mind", await compileTarget(image, n => { status.textContent = t("target.preparing", { n }); }), "target.mind");
            status.textContent = t("target.uploading");
            const result = await sendTarget(form.action, body);
            if (result.ok) return void (location.href = result.data.redirect);
            const unknown = result.status === 413 ? t("target.tooLarge") : result.status ? t("target.serverError") : "";
            mark(result.error?.fields?.image ? imageError : result.error?.fields?.model_file ? modelError : null, result.error?.message || unknown || t("target.failed"));
        } catch (error) {
            console.error(error);
            mark(imageError, t("target.failed"));
        }
    });
}
