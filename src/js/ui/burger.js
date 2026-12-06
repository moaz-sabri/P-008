// A burger built from code (no model files). Units: 1 = the target's width.
const RADIUS = 0.24;

/** @returns {object[]} the layers, bottom to top, each with its resting height in userData.y */
export function burgerLayers(THREE) {
    const material = (color, roughness = 0.7) => new THREE.MeshStandardMaterial({ color, roughness });
    const disc = (radius, height, color, roughness) =>
        new THREE.Mesh(new THREE.CylinderGeometry(radius, radius * 0.94, height, 40), material(color, roughness));

    const bottom = disc(RADIUS, 0.07, 0xd9903f);

    const patty = disc(RADIUS * 1.02, 0.065, 0x4a2413, 0.9);

    const cheese = new THREE.Mesh(new THREE.BoxGeometry(RADIUS * 1.65, 0.018, RADIUS * 1.65), material(0xffc21f, 0.45));
    cheese.rotation.y = Math.PI / 4;

    const tomato = disc(RADIUS * 0.96, 0.035, 0xd9362b, 0.4);

    // Lettuce: a disc with a wavy rim.
    const leaf = new THREE.CylinderGeometry(RADIUS * 1.1, RADIUS * 1.1, 0.022, 64);
    const points = leaf.attributes.position;
    for (let i = 0; i < points.count; i++) {
        const angle = Math.atan2(points.getZ(i), points.getX(i));
        if (Math.hypot(points.getX(i), points.getZ(i)) > RADIUS) points.setY(i, points.getY(i) + Math.sin(angle * 11) * 0.018);
    }
    leaf.computeVertexNormals();
    const lettuce = new THREE.Mesh(leaf, material(0x58a83a));

    const top = new THREE.Group();
    const dome = new THREE.Mesh(new THREE.SphereGeometry(RADIUS, 40, 20, 0, Math.PI * 2, 0, Math.PI / 2), material(0xe29a45, 0.55));
    dome.scale.y = 0.62;
    const base = new THREE.Mesh(new THREE.CircleGeometry(RADIUS, 40), material(0xf0c987));
    base.rotation.x = Math.PI / 2;
    top.add(dome, base);
    const seed = new THREE.SphereGeometry(0.012, 8, 6);
    const seedColor = material(0xfff0cf, 0.5);
    for (let i = 0; i < 26; i++) {
        // Golden-angle spiral: an even scatter without randomness.
        const angle = i * 2.39996, tilt = 0.15 + (i / 26) * 0.85;
        const sesame = new THREE.Mesh(seed, seedColor);
        sesame.position.set(Math.sin(tilt) * Math.cos(angle) * RADIUS, Math.cos(tilt) * RADIUS * 0.62, Math.sin(tilt) * Math.sin(angle) * RADIUS);
        sesame.scale.y = 0.6;
        top.add(sesame);
    }

    const layers = [bottom, patty, cheese, tomato, lettuce, top];
    [0, 0.07, 0.112, 0.14, 0.172, 0.19].forEach((y, i) => {
        layers[i].userData.y = y;
        layers[i].position.y = y;
    });
    return layers;
}
