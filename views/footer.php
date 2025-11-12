<?php
// views/footer.php
// 1) Intentar leer la versión del SW desde el archivo
$sw_version = '';
$try_paths = [
  __DIR__ . '/../public/sw.js', // estructura local /public
  __DIR__ . '/../sw.js',        // estructura en hosting (sw en raíz)
  __DIR__ . '/sw.js',           // por si movieron vistas al mismo nivel
];
foreach ($try_paths as $p) {
  if (is_file($p)) {
    $txt = @file_get_contents($p);
    if ($txt && preg_match("/CACHE_VERSION\s*=\s*'([^']+)'/", $txt, $m)) {
      $sw_version = $m[1];
      break;
    }
  }
}
// 2) Respaldo desde config (opcional)
if (!$sw_version && isset($config['cache_version'])) {
  $sw_version = $config['cache_version'];
}
?>
<footer class="footer">
  © <?= date('Y') ?> ElectroDomus
  <?php if ($sw_version): ?>
    <small style="color:#64748b;"> <?= htmlspecialchars($sw_version) ?></small>
  <?php endif; ?>
</footer>

<script>
  // Exponer versión a JS (útil para soporte)
  window.ED_VERSION = <?= json_encode($sw_version) ?>;
</script>

<script>
(function(){
  if(!('serviceWorker' in navigator)) return;

  function showUpdateBanner(onConfirm){
    if (document.getElementById('pwa-update-bar')) return;
    const bar = document.createElement('div');
    bar.id = 'pwa-update-bar';
    bar.setAttribute('role','status');
    bar.setAttribute('aria-live','polite');
    bar.innerHTML = `
      <span class="ed-pill">ElectroDomus</span>
      <span>Hay una actualización disponible</span>
      <button id="pwa-update-apply" class="ed-btn ed-btn-apply" aria-label="Aplicar actualización y recargar">Actualizar</button>
      <button id="pwa-update-dismiss" class="ed-btn ed-btn-dismiss" aria-label="Cerrar aviso">Después</button>
    `;
    document.body.appendChild(bar);
    const applyBtn = document.getElementById('pwa-update-apply');
    if (applyBtn) applyBtn.focus();
    applyBtn.addEventListener('click', () => { onConfirm && onConfirm(); bar.remove(); });
    document.getElementById('pwa-update-dismiss').addEventListener('click', () => bar.remove());
  }

  let refreshing = false;
  navigator.serviceWorker.addEventListener('controllerchange', () => {
    if (refreshing) return;
    refreshing = true;
    window.location.reload();
  });

  // Añadimos ?v=VERSIÓN para evitar SW viejo en CDNs/cachés intermedios
  const swUrl = '<?= htmlspecialchars(base_url("sw.js")) ?>' + (window.ED_VERSION ? ('?v=' + encodeURIComponent(window.ED_VERSION)) : '');
  navigator.serviceWorker.register(swUrl).then(reg => {
    if (reg.waiting && navigator.serviceWorker.controller) {
      showUpdateBanner(() => reg.waiting.postMessage({ type: 'SKIP_WAITING' }));
    }
    reg.addEventListener('updatefound', () => {
      const nw = reg.installing;
      if (!nw) return;
      nw.addEventListener('statechange', () => {
        if (nw.state === 'installed' && navigator.serviceWorker.controller) {
          showUpdateBanner(() => nw.postMessage({ type: 'SKIP_WAITING' }));
        }
      });
    });
  }).catch(console.error);
})();
</script>

</body>
</html>

