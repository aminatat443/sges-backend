<?php $msg = ['demarre' => 'Examen demarre.', 'resultat' => 'Resultat enregistre et medecin notifie.']; ?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('presse-papiers', 24) ?></span>
    <div><h1><?= e($titre) ?></h1><p class="sous-titre">Examens de votre/vos service(s), planifies par le secretariat. Realisez-les et saisissez les resultats.</p></div>
  </div>
</div>

<?php if (($ok ?? null) !== null && isset($msg[$ok])): ?>
  <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> <?= e($msg[$ok]) ?></div>
<?php endif; ?>

<?php if ($aucunService): ?>
  <div class="sges-card"><div class="sges-vide"><?= sges_icone('alerte', 32) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun service rattache</h4><p class="mb-0">Demandez a un administrateur de vous rattacher a un service (Radiologie, IRM ou Laboratoire).</p></div></div>
<?php else: ?>
<div class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps"><div class="champ champ-large">
    <label class="sges-label" for="rech-travail">Recherche (temps reel)</label>
    <input type="search" class="sges-input" id="rech-travail" placeholder="Patient, type, medecin..." data-sges-filtre="#tableau-travail" autocomplete="off">
  </div></div>
</div>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover" id="tableau-travail">
      <thead><tr><th>Planifie</th><th>Patient</th><th>Type</th><th>Service</th><th>Indication</th><th>Priorite</th><th>Statut</th><th class="text-end">Action</th></tr></thead>
      <tbody>
        <?php if ($examens === []): ?>
          <tr><td colspan="8"><div class="sges-vide"><?= sges_icone('coche', 32) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun examen a realiser</h4><p class="mb-0">Les examens planifies pour votre service apparaitront ici.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($examens as $ex): ?>
          <tr>
            <td style="font-variant-numeric:tabular-nums;"><?= !empty($ex['date_planifiee']) ? e(date('d/m H:i', strtotime($ex['date_planifiee']))) : '<span class="text-secondary">-</span>' ?></td>
            <td><div style="font-weight:600;"><?= e($ex['patient_prenom'] . ' ' . $ex['patient_nom']) ?></div><div class="text-secondary text-small"><?= e($ex['numero_patient'] ?? '-') ?></div></td>
            <td><?= e($types[$ex['type_examen']] ?? $ex['type_examen']) ?></td>
            <td><?= e($ex['service_nom'] ?? '-') ?></td>
            <td><?= e($ex['indication'] ?? '-') ?></td>
            <td><?= ($ex['priorite'] ?? '') === 'urgente' ? '<span class="sges-badge sges-badge-danger">Urgente</span>' : '<span class="text-secondary">Normale</span>' ?></td>
            <td><span class="sges-badge <?= e($classesStatut[$ex['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$ex['statut']] ?? $ex['statut']) ?></span></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1 justify-content-end">
                <?php if ($ex['statut'] === 'planifie'): ?>
                  <form method="post" action="<?= e(url('/examens/' . $ex['id'] . '/demarrer')) ?>" class="m-0"><?= csrf_field() ?><button type="submit" class="sges-btn sges-btn-sm sges-btn-doux"><?= sges_icone('coche', 14) ?>Demarrer</button></form>
                <?php endif; ?>
                <?php if (in_array($ex['statut'], ['planifie', 'en_cours'], true)): ?>
                  <a href="<?= e(url('/examens/' . $ex['id'] . '/resultat')) ?>" class="sges-btn sges-btn-sm sges-btn-primary"><?= sges_icone('crayon', 14) ?>Resultat</a>
                <?php else: ?>
                  <a href="<?= e(url('/examens/' . $ex['id'])) ?>" class="sges-btn-icone primaire" title="Voir"><?= sges_icone('oeil') ?></a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
