// The new-target form: compiles the chosen image in the browser, then sends everything in one request.
import { t } from "../i18n.js";
import { compileTarget, sendTarget } from "../services/target-service.js";

export function mountTargetForm(form) {
    const status = form.querySelector("#target-status");
    const submit = form.querySelector("[type=submit]");
    const imageError = form.querySelector("[data-error=image]");

    const fail = (message, field) => {
        status.textContent = message;
        if (field && imageError) {
            imageError.textContent = message;
            imageError.previousElementSibling?.classList.add("is-invalid");
        }
        submit.disabled = false;
    };

    form.addEventListener("submit", async event => {
        event.preventDefault();
        const image = form.elements.image.files[0];
        if (!image) return fail(t("target.image_required"), true);
        submit.disabled = true;
        imageError?.previousElementSibling?.classList.remove("is-invalid");
        status.textContent = t("target.preparing", { n: 0 });
        try {
            const body = new FormData(form);
            body.set("mind", await compileTarget(image, n => { status.textContent = t("target.preparing", { n }); }), "target.mind");
            status.textContent = t("target.uploading");
            const result = await sendTarget(form.action, body);
            if (result.ok) return void (location.href = result.data.redirect);
            const unknown = result.status === 413 ? t("target.tooLarge") : result.status ? t("target.serverError") : "";
            fail(result.error?.message || unknown || t("target.failed"), Boolean(result.error?.fields?.image));
        } catch (error) {
            console.error(error);
            fail(t("target.failed"), true);
        }
    });
}
