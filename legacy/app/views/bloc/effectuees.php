<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('seringue', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Interventions terminees durant le mois en cours, avec leur compte-rendu operatoire (telechargeable en PDF).</p>
    </div>
  </div>
  <div class="actions">
    <span class="sges-puce"><?= sges_icone('coche', 15) ?><?= e((string) count($operations)) ?> effectuee(s)</span>
  </div>
</div>

<div class="sges-card sges-filtres" role="search">
  <div class="sges-filtres-corps"><div class="champ champ-large">
    <label class="sges-label" for="rech-effectuees">Recherche (temps reel)</label>
    <input type="search" class="sges-input" id="rech-effectuees" placeholder="Patient, intervention, chirurgien..." data-sges-filtre="#tableau-effectuees" autocomplete="off">
  </div></div>
</div>

<div class="sges-card">
  <div class="table-responsive">
    <table class="sges-table table-hover" id="tableau-effectuees">
      <thead>
        <tr><th>Date</th><th>Intervention</th><th>Patient</th><th>Chirurgien</th><th>Salle</th><th>Compte-rendu</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($operations === []): ?>
          <tr><td colspan="7"><div class="sges-vide"><?= sges_icone('seringue', 32) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucune operation effectuee ce mois</h4><p class="mb-0">Les interventions terminees apparaitront ici.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($operations as $op): ?>
          <?php $cr = trim((string) ($op['compte_rendu'] ?? '')); ?>
          <tr>
            <td style="font-variant-numeric:tabular-nums;"><?= e(date('d/m/Y', strtotime($op['date_prevue']))) ?></td>
            <td style="font-weight:600;"><?= e($op['intervention']) ?></td>
            <td><?= e($op['patient_prenom'] . ' ' . $op['patient_nom']) ?><div class="text-secondary text-small"><?= e($op['numero_patient'] ?? '-') ?></div></td>
            <td><?= !empty($op['chirurgien_nom']) ? 'Dr ' . e($op['chirurgien_prenom'] . ' ' . $op['chirurgien_nom']) : '<span class="text-secondary">-</span>' ?></td>
            <td><?= !empty($op['salle']) ? e($op['salle']) : '<span class="text-secondary">-</span>' ?></td>
            <td>
              <?php if ($cr !== ''): ?>
                <span class="sges-badge sges-badge-success">Redige</span>
              <?php else: ?>
                <span class="sges-badge sges-badge-warning">Manquant</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <div class="d-inline-flex gap-1 justify-content-end">
                <a href="<?= e(url('/bloc/' . $op['id'])) ?>" class="sges-btn-icone primaire" title="Detail / compte-rendu"><?= sges_icone('oeil') ?></a>
                <?php if ($cr !== ''): ?>
                  <a href="<?= e(url('/bloc/' . $op['id'] . '/compte-rendu-pdf')) ?>" class="sges-btn sges-btn-sm sges-btn-doux" title="Telecharger le compte-rendu (PDF)"><?= sges_icone('fichier', 14) ?>Telecharger le CR</a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
