<?php
// public/progreso.php
session_start();
require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/db.php';

$user = auth_user();
if (!$user) { header('Location: '.base_url('login.php')); exit; }

$pdo = db();
$uid = (int)$user['id'];

/* -------- Progreso de contenidos -------- */
$totalCont = (int)$pdo->query("SELECT COUNT(*) FROM contenidos")->fetchColumn();
$vistos    = 0;
if ($totalCont > 0) {
  $st = $pdo->prepare("SELECT COUNT(*) FROM contenidos_vistos WHERE usuario_id=?");
  $st->execute([$uid]);
  $vistos = (int)$st->fetchColumn();
}
$cont_pct = $totalCont>0 ? round($vistos*100.0/$totalCont, 1) : 0.0;

/* -------- Progreso de evaluaciones -------- */
/* total de evaluaciones “válidas” (con preguntas) */
$totalEval = (int)$pdo->query("
  SELECT COUNT(*) FROM evaluaciones e
  WHERE EXISTS (SELECT 1 FROM preguntas p WHERE p.evaluacion_id=e.id)
")->fetchColumn();

/* evaluaciones intentadas (distintas) por el usuario */
$intentadas = 0;
if ($totalEval > 0) {
  $st = $pdo->prepare("
    SELECT COUNT(DISTINCT i.evaluacion_id)
    FROM intentos i
    JOIN evaluaciones e ON e.id=i.evaluacion_id
    WHERE i.usuario_id=? AND EXISTS (SELECT 1 FROM preguntas p WHERE p.evaluacion_id=e.id)
  ");
  $st->execute([$uid]);
  $intentadas = (int)$st->fetchColumn();
}
$eval_comp_pct = $totalEval>0 ? round($intentadas*100.0/$totalEval, 1) : 0.0;

/* dominio: mejor % por evaluación y promedio */
$st = $pdo->prepare("
  SELECT i.evaluacion_id, MAX( (i.puntaje*100.0)/NULLIF(i.total_preguntas,0) ) AS best_pct
  FROM intentos i
  WHERE i.usuario_id=?
  GROUP BY i.evaluacion_id
");
$st->execute([$uid]);
$best = $st->fetchAll();
$dominio_pct = 0.0;
if ($best) {
  $sum = 0.0; $n=0;
  foreach ($best as $b) { if ($b['best_pct']!==null) { $sum += (float)$b['best_pct']; $n++; } }
  if ($n>0) $dominio_pct = round($sum/$n, 1);
}

/* -------- Progreso de simulaciones -------- */
$sim_total = 4; // foco, toma, bomba, 3way
$st = $pdo->prepare("SELECT COUNT(DISTINCT sim_key) FROM simulaciones_uso WHERE user_id=?");
$st->execute([$uid]);
$sim_usadas = (int)$st->fetchColumn();
$sim_pct = $sim_total>0 ? round($sim_usadas*100.0/$sim_total, 1) : 0.0;

/* -------- Ponderación (ajústala si quieres) --------
   40% contenidos, 40% evaluaciones (completadas), 20% simulaciones
   El dominio es informativo aparte.
*/
$global_pct = round(($cont_pct*0.4) + ($eval_comp_pct*0.4) + ($sim_pct*0.2), 1);

include __DIR__.'/../views/header.php';
include __DIR__.'/../views/nav.php';
?>
<div class="container" style="display:flex; flex-direction:column; gap:16px;">

  <!-- Encabezado -->
  <div class="card" style="display:flex; align-items:center; justify-content:space-between;">
    <div>
      <h2 style="margin:0;">Mi progreso</h2>
      <p class="muted" style="margin:4px 0 0;">Resumen de aprendizaje en ElectroDomus</p>
    </div>
    <img src="<?= htmlspecialchars(base_url('assets/img/logo.png')) ?>" alt="ElectroDomus" width="56" height="56" style="border-radius:12px;object-fit:contain;">
  </div>

  <!-- Progreso global -->
  <div class="card">
    <h3 style="margin-top:0;">Progreso global: <?= $global_pct ?>%</h3>
    <div style="height:12px; background:#e5e7eb; border-radius:999px; overflow:hidden;">
      <div style="height:100%; width:<?= $global_pct ?>%; background:#0ea5e9;"></div>
    </div>
    <small class="muted">Ponderación: 40% contenidos, 40% evaluaciones, 20% simulaciones.</small>
  </div>

  <!-- Tarjetas por dimensión -->
  <div class="grid" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:12px;">
    <div class="card">
      <h3 style="margin:0 0 8px;">📚 Contenidos</h3>
      <p class="muted" style="margin:0 0 6px;">Vistos: <strong><?= $vistos ?>/<?= $totalCont ?></strong> (<?= $cont_pct ?>%)</p>
      <div style="height:10px; background:#e5e7eb; border-radius:999px; overflow:hidden;">
        <div style="height:100%; width:<?= $cont_pct ?>%; background:#0ea5e9;"></div>
      </div>
      <p style="margin-top:10px;"><a class="btn" href="<?= htmlspecialchars(base_url('contenidos.php')) ?>">Ir a contenidos</a></p>
    </div>

    <div class="card">
      <h3 style="margin:0 0 8px;">📝 Evaluaciones</h3>
      <p class="muted" style="margin:0 0 6px;">Intentadas: <strong><?= $intentadas ?>/<?= $totalEval ?></strong> (<?= $eval_comp_pct ?>%)</p>
      <div style="height:10px; background:#e5e7eb; border-radius:999px; overflow:hidden;">
        <div style="height:100%; width:<?= $eval_comp_pct ?>%; background:#0ea5e9;"></div>
      </div>
      <p class="muted" style="margin:10px 0 0;">Dominio (mejor intento/promedio): <strong><?= $dominio_pct ?>%</strong></p>
      <p style="margin-top:10px;"><a class="btn" href="<?= htmlspecialchars(base_url('evaluaciones.php')) ?>">Ir a evaluaciones</a></p>
    </div>

    <div class="card">
      <h3 style="margin:0 0 8px;">🧪 Simulaciones</h3>
      <p class="muted" style="margin:0 0 6px;">Usadas: <strong><?= $sim_usadas ?>/<?= $sim_total ?></strong> (<?= $sim_pct ?>%)</p>
      <div style="height:10px; background:#e5e7eb; border-radius:999px; overflow:hidden;">
        <div style="height:100%; width:<?= $sim_pct ?>%; background:#0ea5e9;"></div>
      </div>
      <p style="margin-top:10px;"><a class="btn" href="<?= htmlspecialchars(base_url('simulaciones.php')) ?>">Ir a simulaciones</a></p>
    </div>
  </div>

  <!-- Consejos (opcionales) -->
  <div class="card">
    <h3 style="margin-top:0;">Sugerencias</h3>
    <ul style="margin:0 0 0 18px;">
      <?php if ($cont_pct < 100): ?><li>Completa los contenidos pendientes para subir tu progreso global.</li><?php endif; ?>
      <?php if ($eval_comp_pct < 100): ?><li>Intenta las evaluaciones que aún no has realizado.</li><?php endif; ?>
      <?php if ($dominio_pct < 80): ?><li>Repite evaluaciones con puntaje bajo para mejorar tu dominio.</li><?php endif; ?>
      <?php if ($sim_pct < 100): ?><li>Abre y prueba todas las simulaciones para completar esta sección.</li><?php endif; ?>
    </ul>
  </div>

</div>
<?php include __DIR__.'/../views/footer.php'; ?>
