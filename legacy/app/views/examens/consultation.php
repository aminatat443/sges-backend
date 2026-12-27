<div class="container-sges py-4">
  <a href="<?= e(url('/consultations/' . $consultation['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Retour a la consultation</a>
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone violet"><?= sges_icone('presse-papiers', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Patient : <strong><?= e($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']) ?></strong> (<?= e($consultation['numero_patient'] ?? '-') ?>)</p>
      </div>
    </div>
    <?php if ($peutPrescrire): ?>
      <div class="actions">
        <a href="<?= e(url('/consultations/' . $consultation['id'] . '/examens/prescrire')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Prescrire un examen</a>
      </div>
    <?php endif; ?>
  </div>

  <?php if (($ok ?? null) === 'prescrit'): ?>
    <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> Examen prescrit et envoye au secretariat pour planification.</div>
  <?php endif; ?>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead><tr><th>Type</th><th>Indication</th><th>Service</th><th>Priorite</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php if ($examens === []): ?>
            <tr><td colspan="6"><div class="sges-vide"><?= sges_icone('presse-papiers', 32) ?><p class="mb-0 mt-2">Aucun examen prescrit pour cette consultation.</p></div></td></tr>
          <?php endif; ?>
          <?php foreach ($examens as $ex): ?>
            <tr>
              <td style="font-weight:600;"><?= e($types[$ex['type_examen']] ?? $ex['type_examen']) ?></td>
              <td><?= e($ex['indication'] ?? '-') ?></td>
              <td><?= !empty($ex['service_nom']) ? e($ex['service_nom']) : '<span class="text-secondary">-</span>' ?></td>
              <td><?= ($ex['priorite'] ?? '') === 'urgente' ? '<span class="sges-badge sges-badge-danger">Urgente</span>' : '<span class="text-secondary">Normale</span>' ?></td>
              <td><span class="sges-badge <?= e($classesStatut[$ex['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$ex['statut']] ?? $ex['statut']) ?></span></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= e(url('/examens/' . $ex['id'])) ?>" class="sges-btn-icone primaire" title="Detail / resultat"><?= sges_icone('oeil') ?></a>
                  <a href="<?= e(url('/examens/' . $ex['id'] . '/pdf')) ?>" class="sges-btn sges-btn-sm sges-btn-doux" title="Ordonnance PDF"><?= sges_icone('fichier', 14) ?>PDF</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
