import test from "node:test";
import assert from "node:assert/strict";
import { cameraFailure } from "../src/js/domain/experience.js";

test("camera failure reasons", () => {
    assert.equal(cameraFailure({ name: "NotAllowedError" }), "denied");
    assert.equal(cameraFailure({ name: "NotFoundError" }), "unavailable");
    assert.equal(cameraFailure(new Error("x")), "error");
});
