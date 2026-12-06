import test from "node:test";
import assert from "node:assert/strict";
import { bounce, pop, pulse } from "../src/js/domain/animation.js";

test("easing starts and ends where it should", () => {
    assert.equal(bounce(0), 0);
    assert.ok(Math.abs(bounce(1) - 1) < 1e-9);
    assert.equal(bounce(5), bounce(1));
    assert.ok(Math.abs(pop(0)) < 1e-9);
    assert.equal(pop(1), 1);
    assert.equal(pulse(0.5), 1);
    assert.ok(pulse(2) < 1e-9);
});
