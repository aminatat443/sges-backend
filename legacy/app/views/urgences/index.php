<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone rouge"><?= sges_icone('coeur-pouls', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">File d'attente triee par priorite medicale puis heure d'arrivee. Chaque etape du passage est horodatee.</p>
    </div>
  </div>
</div>

<?php if (!empty($preAlertes)): ?>
  <div class="urg-prealertes">
    <div class="urg-prealertes-tete"><?= sges_icone('cloche', 16) ?> Patients en route (annonces par le SAMU) &mdash; <?= count($preAlertes) ?></div>
    <div class="urg-prealertes-liste">
      <?php foreach ($preAlertes as $pa): ?>
        <?php $nv = $niveaux[$pa['niveau_triage']] ?? [$pa['niveau_triage']]; ?>
        <div class="urg-prealerte urg-prealerte-<?= e($pa['niveau_triage']) ?>">
          <div class="urg-prealerte-h">
            <span class="urg-prealerte-badge"><?= e($nv[0]) ?></span>
            <?php if ($pa['eta_minutes'] !== null): ?><span class="urg-prealerte-eta">~<?= (int) $pa['eta_minutes'] ?> min</span><?php endif; ?>
          </div>
          <div class="urg-prealerte-motif"><?= e($pa['motif']) ?></div>
          <?php
          $bits = [];
          if ($pa['age_estime'] !== null) { $bits[] = (int) $pa['age_estime'] . ' ans'; }
          if ($pa['sexe'] !== null) { $bits[] = $pa['sexe'] === 'M' ? 'Homme' : 'Femme'; }
          if (!empty($pa['moyen_transport'])) { $bits[] = $pa['moyen_transport']; }
          ?>
          <?php if ($bits !== []): ?><div class="urg-prealerte-meta"><?= e(implode(' · ', $bits)) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <style>
    .urg-prealertes { border:1px solid rgba(239,68,68,.25); background:rgba(239,68,68,.04); border-radius:16px; padding:14px 16px; margin-bottom:18px; }
    .urg-prealertes-tete { font-weight:700; color:#b91c1c; display:flex; align-items:center; gap:8px; margin-bottom:10px; font-size:14.5px; }
    .urg-prealertes-liste { display:flex; gap:12px; flex-wrap:wrap; }
    .urg-prealerte { flex:1 1 180px; min-width:170px; max-width:280px; border:1px solid var(--sges-border,#E2E8F0); border-left-width:5px; border-radius:12px; padding:10px 12px; background:var(--sges-surface,#fff); }
    .urg-prealerte-reanimation { border-left-color:#EF4444; }
    .urg-prealerte-tres_urgent { border-left-color:#F97316; }
    .urg-prealerte-urgent { border-left-color:#F59E0B; }
    .urg-prealerte-moins_urgent { border-left-color:#3B82F6; }
    .urg-prealerte-non_urgent { border-left-color:#44B374; }
    .urg-prealerte-h { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:4px; }
    .urg-prealerte-badge { font-size:10.5px; font-weight:700; color:var(--sges-text-secondary,#475569); }
    .urg-prealerte-eta { font-size:12px; font-weight:700; color:#b45309; white-space:nowrap; }
    .urg-prealerte-motif { font-weight:700; font-size:14px; color:var(--sges-text,#0F172A); }
    .urg-prealerte-meta { font-size:12.5px; color:var(--sges-text-secondary,#475569); margin-top:2px; }
  </style>
<?php endif; ?>

<?php include __DIR__ . '/_cockpit.php'; ?>
