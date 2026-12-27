/* Voiture 3D interactive (three.js r128, modèle 100 % procédural : aucun fichier .glb à acheter) */
(function () {
  var host = document.querySelector('[data-car3d]');
  if (!host || !window.THREE) return;
  var T = THREE, reduce = matchMedia('(prefers-reduced-motion:reduce)').matches;
  var renderer;
  try { renderer = new T.WebGLRenderer({ antialias: true, alpha: true }); }
  catch (e) { host.insertAdjacentHTML('beforeend', '<p class="car3d-fallback">Aperçu 3D indisponible (WebGL désactivé).</p>'); return; }
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2));
  renderer.outputEncoding = T.sRGBEncoding;
  var stage = host.querySelector('.car3d-stage');
  stage.appendChild(renderer.domElement);

  var scene = new T.Scene(), cam = new T.PerspectiveCamera(30, 1.6, 0.1, 100);
  cam.position.set(0, 2.7, 10.5); cam.lookAt(0, 0.7, 0);
  scene.add(new T.HemisphereLight(0xcfe4ff, 0x0b1a2e, 0.55));
  var key = new T.DirectionalLight(0xffffff, 0.8); key.position.set(5, 8, 6); scene.add(key);
  var rim = new T.DirectionalLight(0x4fe0a0, 0.8); rim.position.set(-6, 3, -5); scene.add(rim);
  var front = new T.PointLight(0x2f8cf0, 0.6, 20); front.position.set(6, 2, 0); scene.add(front);

  /* --- environnement lumineux (softboxes) : reflets réalistes sur la carrosserie --- */
  var envScene = new T.Scene();
  envScene.add(new T.Mesh(new T.SphereGeometry(30, 32, 16), new T.MeshBasicMaterial({ color: 0x0b1a2e, side: T.BackSide })));
  [[0, 12, 0, 18, 18, 0xffffff, 3], [14, 4, 2, 10, 5, 0xcfe4ff, 2.2], [-14, 4, -2, 10, 5, 0x9fffd2, 1.8], [0, 3, -14, 18, 4, 0xffffff, 1.6], [0, 3, 14, 18, 3, 0xffffff, 1.2]]
    .forEach(function (p) {
      var m = new T.Mesh(new T.PlaneGeometry(p[3], p[4]), new T.MeshBasicMaterial({ color: new T.Color(p[5]).multiplyScalar(p[6]), side: T.DoubleSide }));
      m.position.set(p[0], p[1], p[2]); m.lookAt(0, 0, 0); envScene.add(m);
    });
  var pm = new T.PMREMGenerator(renderer);
  scene.environment = pm.fromScene(envScene, 0.04).texture;
  pm.dispose();

  /* --- matériaux --- */
  var body = new T.MeshStandardMaterial({ color: 0x2f8cf0, metalness: 0.7, roughness: 0.22, envMapIntensity: 1.2 });
  var bodyMats = [body];
  var glass = new T.MeshStandardMaterial({ color: 0x0b1a2e, metalness: 0.9, roughness: 0.08, transparent: true, opacity: 0.88 });
  var dark = new T.MeshStandardMaterial({ color: 0x10151d, metalness: 0.3, roughness: 0.7 });
  var chrome = new T.MeshStandardMaterial({ color: 0xdfe7f2, metalness: 1, roughness: 0.2 });
  var lampF = new T.MeshStandardMaterial({ color: 0xfff1c0, emissive: 0xffe08a, emissiveIntensity: 1.4 });
  var lampR = new T.MeshStandardMaterial({ color: 0xff3b30, emissive: 0xff1a10, emissiveIntensity: 1.2 });

  function extrude(points, depth, mat, bevel) {
    var s = new T.Shape(); s.moveTo(points[0][0], points[0][1]);
    for (var i = 1; i < points.length; i++) s.lineTo(points[i][0], points[i][1]);
    var g = new T.ExtrudeGeometry(s, { depth: depth, bevelEnabled: true, bevelSize: bevel, bevelThickness: bevel, bevelSegments: 5, curveSegments: 12 });
    g.translate(0, 0, -depth / 2);
    return new T.Mesh(g, mat);
  }
  function box(w, h, d, mat, x, y, z) { var m = new T.Mesh(new T.BoxGeometry(w, h, d), mat); m.position.set(x, y, z); return m; }

  var car = new T.Group(), pivot = new T.Group(); pivot.add(car); scene.add(pivot);
  /* caisse (profil vu de côté, la voiture regarde vers +X) */
  car.add(extrude([[-2.1, 0.32], [2.1, 0.32], [2.18, 0.62], [1.75, 0.9], [0.75, 0.98], [-1.7, 0.98], [-2.12, 0.82]], 1.7, body, 0.09));
  /* habitacle vitré + toit */
  car.add(extrude([[-1.35, 0.96], [-0.95, 1.55], [0.45, 1.55], [1.05, 0.96]], 1.45, glass, 0.05));
  car.add(box(1.5, 0.07, 1.5, body, -0.25, 1.6, 0));
  /* feux, calandre, rétroviseurs, pare-chocs */
  [-1, 1].forEach(function (s) {
    car.add(box(0.07, 0.17, 0.4, lampF, 2.22, 0.72, s * 0.55));
    car.add(box(0.07, 0.15, 0.4, lampR, -2.17, 0.78, s * 0.55));
    car.add(box(0.2, 0.1, 0.07, body, 0.95, 1.0, s * 0.95));
  });
  car.add(box(0.07, 0.18, 0.7, dark, 2.2, 0.58, 0));
  car.add(box(0.12, 0.12, 1.75, chrome, 2.2, 0.38, 0));
  car.add(box(0.12, 0.12, 1.75, chrome, -2.15, 0.38, 0));
  /* roues */
  var wheels = [];
  [[1.3, 0.93], [1.3, -0.93], [-1.3, 0.93], [-1.3, -0.93]].forEach(function (p) {
    var w = new T.Group();
    var tire = new T.Mesh(new T.CylinderGeometry(0.44, 0.44, 0.32, 32), dark); tire.rotation.x = Math.PI / 2;
    var rimM = new T.Mesh(new T.CylinderGeometry(0.28, 0.28, 0.34, 10), chrome); rimM.rotation.x = Math.PI / 2;
    var hub = new T.Mesh(new T.CylinderGeometry(0.08, 0.08, 0.36, 12), dark); hub.rotation.x = Math.PI / 2;
    w.add(tire, rimM, hub); w.position.set(p[0], 0.44, p[1]); car.add(w); wheels.push(w);
  });
  /* ombre au sol + halo vert */
  var cv = document.createElement('canvas'); cv.width = cv.height = 128;
  var cx = cv.getContext('2d'), gr = cx.createRadialGradient(64, 64, 4, 64, 64, 62);
  gr.addColorStop(0, 'rgba(0,0,0,.65)'); gr.addColorStop(1, 'rgba(0,0,0,0)'); cx.fillStyle = gr; cx.fillRect(0, 0, 128, 128);
  var shadow = new T.Mesh(new T.PlaneGeometry(7.5, 4.2), new T.MeshBasicMaterial({ map: new T.CanvasTexture(cv), transparent: true, depthWrite: false }));
  shadow.rotation.x = -Math.PI / 2; shadow.position.y = 0.01; scene.add(shadow);
  var halo = new T.Mesh(new T.RingGeometry(3.3, 3.42, 64), new T.MeshBasicMaterial({ color: 0x4fe0a0, transparent: true, opacity: 0.55, side: T.DoubleSide }));
  halo.rotation.x = -Math.PI / 2; halo.position.y = 0.02; scene.add(halo);

  /* --- modèle réaliste (fichier .glb gratuit) : remplace la voiture procédurale s'il est présent --- */
  if (T.GLTFLoader) {
    car.visible = false; /* on n'affiche pas la voiture de secours pendant le chargement de ta BMW */
    new T.GLTFLoader().load('assets/models/car-hero.glb?v=2', function (g) {
      var m = g.scene, box = new T.Box3().setFromObject(m), size = box.getSize(new T.Vector3()), c = box.getCenter(new T.Vector3());
      var s = 5.7 / Math.max(size.x, size.z), wrap = new T.Group();
      m.scale.setScalar(s); m.position.set(-c.x * s, -box.min.y * s, -c.z * s);
      wrap.add(m); if (size.z > size.x) wrap.rotation.y = Math.PI / 2;
      var coloriable = false;
      m.traverse(function (o) {
        if (!o.isMesh || !o.material) return;
        if (o.material.name === 'body') { coloriable = true; bodyMats.push(o.material); o.material.color.set(body.color); o.material.envMapIntensity = 1.1; }
        else if (o.material.map) { /* texture déjà éclairée (image → 3D) : matériau doux, peu métallique */
          o.material.metalness = 0.1; o.material.roughness = 0.55; o.material.envMapIntensity = 0.6;
        }
      });
      /* un modèle à texture unique ne peut pas changer de couleur proprement : on masque les pastilles */
      if (!coloriable) { var cs = host.querySelector('.car3d-colors'); if (cs) cs.hidden = true; }
      car.visible = false; wheels.length = 0; pivot.add(wrap);
    }, undefined, function (err) { console.error('Chargement de car-hero.glb impossible :', err); car.visible = true; /* fichier absent : voiture procédurale de secours */ });
  }

  /* --- interaction : glisser pour tourner, inertie, rotation auto, flèches du clavier --- */
  var rotY = -0.6, rotX = 0.12, vel = 0, drag = false, lastX = 0, lastY = 0, idle = 0, visible = true;
  stage.addEventListener('pointerdown', function (e) { drag = true; lastX = e.clientX; lastY = e.clientY; stage.setPointerCapture(e.pointerId); stage.classList.add('grabbing'); });
  stage.addEventListener('pointermove', function (e) {
    if (!drag) return;
    var dx = e.clientX - lastX, dy = e.clientY - lastY; lastX = e.clientX; lastY = e.clientY;
    vel = dx * 0.012; rotY += vel; rotX = Math.max(-0.1, Math.min(0.5, rotX + dy * 0.006)); idle = 0;
  });
  function end() { drag = false; stage.classList.remove('grabbing'); }
  stage.addEventListener('pointerup', end); stage.addEventListener('pointercancel', end);
  stage.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft') { vel = -0.12; idle = 0; e.preventDefault(); }
    if (e.key === 'ArrowRight') { vel = 0.12; idle = 0; e.preventDefault(); }
  });
  host.querySelectorAll('[data-color]').forEach(function (b) {
    b.addEventListener('click', function () {
      bodyMats.forEach(function (m) { m.color.set(b.getAttribute('data-color')); });
      host.querySelectorAll('[data-color]').forEach(function (o) { o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
    });
  });

  function size() {
    var w = stage.clientWidth || 600, h = stage.clientHeight || 380;
    renderer.setSize(w, h, false); cam.aspect = w / h; cam.updateProjectionMatrix();
  }
  if (window.ResizeObserver) new ResizeObserver(size).observe(stage); else addEventListener('resize', size);
  size();
  if (window.IntersectionObserver) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }).observe(host);

  var t0 = performance.now();
  (function loop(now) {
    requestAnimationFrame(loop);
    if (!visible || document.hidden) return;
    if (!drag) {
      rotY += vel; vel *= 0.94; idle += 1;
      if (!reduce && idle > 150) rotY += 0.006;
    }
    pivot.rotation.y = rotY; pivot.rotation.x = 0;
    cam.position.y = 2.7 + rotX * 6; cam.lookAt(0, 0.7, 0);
    wheels.forEach(function (w) { w.rotation.z = rotY * 2; });
    car.position.y = Math.sin((now - t0) / 900) * 0.025;
    halo.rotation.z += 0.004;
    renderer.render(scene, cam);
  })(t0);
})();
