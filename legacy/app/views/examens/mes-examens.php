<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone violet"><?= sges_icone('presse-papiers', 24) ?></span>
    <div><h1><?= e($titre) ?></h1><p class="sous-titre">Suivi en temps reel de vos demandes d'examens et de leurs resultats.</p></div>
  </div>
</div>

<div class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps"><div class="champ champ-large">
    <label class="sges-label" for="rech-mes">Recherche (temps reel)</label>
    <input type="search" class="sges-input" id="rech-mes" placeholder="Patient, type, statut..." data-sges-filtre="#tableau-mes-examens" autocomplete="off">
  </div></div>
</div>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover" id="tableau-mes-examens">
      <thead><tr><th>Prescrit le</th><th>Patient</th><th>Type</th><th>Service</th><th>Statut</th><th>Conclusion</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
        <?php if ($examens === []): ?>
          <tr><td colspan="7"><div class="sges-vide"><?= sges_icone('presse-papiers', 32) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun examen prescrit</h4><p class="mb-0">Prescrivez un examen depuis une consultation.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($examens as $ex): ?>
          <tr>
            <td style="font-variant-numeric:tabular-nums;"><?= e(date('d/m/Y', strtotime($ex['date_prescription']))) ?></td>
            <td><div style="font-weight:600;"><?= e($ex['patient_prenom'] . ' ' . $ex['patient_nom']) ?></div><div class="text-secondary text-small"><?= e($ex['numero_patient'] ?? '-') ?></div></td>
            <td><?= e($types[$ex['type_examen']] ?? $ex['type_examen']) ?><?= ($ex['priorite'] ?? '') === 'urgente' ? ' <span class="sges-badge sges-badge-danger">Urgent</span>' : '' ?></td>
            <td><?= !empty($ex['service_nom']) ? e($ex['service_nom']) : '<span class="text-secondary">-</span>' ?></td>
            <td><span class="sges-badge <?= e($classesStatut[$ex['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$ex['statut']] ?? $ex['statut']) ?></span></td>
            <td><?= !empty($ex['resultat_conclusion']) ? e(mb_strimwidth($ex['resultat_conclusion'], 0, 60, '...')) : '<span class="text-secondary">-</span>' ?></td>
            <td class="text-end">
              <div class="d-inline-flex gap-1 justify-content-end">
                <a href="<?= e(url('/examens/' . $ex['id'])) ?>" class="sges-btn-icone primaire" title="Detail"><?= sges_icone('oeil') ?></a>
                <a href="<?= e(url('/examens/' . $ex['id'] . '/pdf')) ?>" class="sges-btn sges-btn-sm sges-btn-doux" title="Ordonnance PDF"><?= sges_icone('fichier', 14) ?>PDF</a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
