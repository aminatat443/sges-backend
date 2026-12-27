<?php
$libellesStatut = [
    'administree' => 'success',
    'planifiee' => 'info',
    'reportee' => 'warning',
    'annulee' => 'secondary',
    'incident_vaccinal' => 'danger',
];

$libellesTransition = [
    'administree' => 'Marquer comme administree',
    'planifiee' => 'Replanifier',
    'reportee' => 'Reporter',
    'annulee' => 'Annuler',
    'incident_vaccinal' => 'Declarer un incident vaccinal',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><a href="<?= e(url('/patients/' . $patient['id'] . '/vaccinations/creer')) ?>" class="sges-btn sges-btn-primary">Nouvelle vaccination</a></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Vaccin</th>
            <th>Dose</th>
            <th>Date</th>
            <th>Professionnel</th>
            <th>Lot</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($vaccinations === []): ?>
            <tr>
              <td colspan="7"><div class="sges-vide">Aucune vaccination enregistree.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($vaccinations as $vaccination): ?>
            <tr>
              <td><?= e($vaccination['vaccin']) ?></td>
              <td><?= e($vaccination['dose']) ?><?= $vaccination['numero_dose'] !== null ? ' (dose ' . e((string) $vaccination['numero_dose']) . ')' : '' ?></td>
              <td><?= e($vaccination['date_administration']) ?></td>
              <td><?= e($vaccination['professionnel_prenom'] . ' ' . $vaccination['professionnel_nom']) ?></td>
              <td><?= e($vaccination['numero_lot']) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$vaccination['statut']] ?? 'secondary') ?>"><?= e(str_replace('_', ' ', $vaccination['statut'])) ?></span></td>
              <td><div class="sges-actions-ligne">
                <a href="<?= e(url('/patients/' . $patient['id'] . '/vaccinations/' . $vaccination['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                <?php if ($peutModifierStatut): ?>
                  <?php foreach ($vaccination['transitions_possibles'] as $cible): ?>
                    <button type="button" class="sges-btn sges-btn-sm sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-action="<?= e(url('/patients/' . $patient['id'] . '/vaccinations/' . $vaccination['id'] . '/statut/' . $cible)) ?>"
                            data-message="<?= e($libellesTransition[$cible] ?? $cible) ?> pour cette vaccination ?">
                      <?= e($libellesTransition[$cible] ?? $cible) ?>
                    </button>
                  <?php endforeach; ?>
                <?php endif; ?>
                <?php if ($peutArchiver): ?>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/patients/' . $patient['id'] . '/vaccinations/' . $vaccination['id'] . '/archiver')) ?>"
                          data-message="Archiver cette vaccination ? Cette action utilise le Soft Delete (aucune suppression definitive) mais l'enregistrement ne sera plus consultable ensuite.">
                    Archiver
                  </button>
                <?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
