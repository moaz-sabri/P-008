import test from "node:test";
import assert from "node:assert/strict";
import { cameraFailure, whatsappUrl } from "../src/js/domain/experience.js";

test("whatsapp url: digits only, encoded text", () => {
    assert.equal(whatsappUrl("+49 100-000", "a & b"), "https://wa.me/49100000?text=a%20%26%20b");
});

test("camera failure reasons", () => {
    assert.equal(cameraFailure({ name: "NotAllowedError" }), "denied");
    assert.equal(cameraFailure({ name: "NotFoundError" }), "unavailable");
    assert.equal(cameraFailure(new Error("x")), "error");
});
