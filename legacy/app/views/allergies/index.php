<?php
$libellesGravite = [
    'faible' => 'secondary',
    'moderee' => 'info',
    'elevee' => 'warning',
    'critique' => 'danger',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><a href="<?= e(url('/patients/' . $patient['id'] . '/allergies/creer')) ?>" class="sges-btn sges-btn-primary">Nouvelle allergie</a></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Allergene</th>
            <th>Categorie</th>
            <th>Gravite</th>
            <th>Reaction observee</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($allergies === []): ?>
            <tr>
              <td colspan="6"><div class="sges-vide">Aucune allergie enregistree.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($allergies as $allergie): ?>
            <tr>
              <td><?= e($allergie['nom_allergene']) ?></td>
              <td><?= e($allergie['categorie']) ?></td>
              <td><span class="badge text-bg-<?= e($libellesGravite[$allergie['niveau_gravite']] ?? 'secondary') ?>"><?= e($allergie['niveau_gravite']) ?></span></td>
              <td><?= e($allergie['reaction_observee'] ?: '-') ?></td>
              <td><?= e($allergie['statut']) ?></td>
              <td><div class="sges-actions-ligne">
                <?php if ($allergie['statut'] !== 'archive'): ?>
                  <a href="<?= e(url('/patients/' . $patient['id'] . '/allergies/' . $allergie['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/patients/' . $patient['id'] . '/allergies/' . $allergie['id'] . '/archiver')) ?>"
                          data-message="Archiver cette allergie ?">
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
