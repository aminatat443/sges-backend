<?php
$libellesStatut = [
    'active' => 'success',
    'suspendue' => 'warning',
    'en_attente_activation' => 'info',
    'expiree' => 'secondary',
    'refusee' => 'danger',
    'archivee' => 'secondary',
];

$libellesTransition = [
    'active' => 'Activer',
    'suspendue' => 'Suspendre',
    'en_attente_activation' => 'Remettre en attente',
    'expiree' => 'Marquer comme expiree',
    'refusee' => 'Refuser',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><a href="<?= e(url('/patients/' . $patient['id'] . '/assurances/creer')) ?>" class="sges-btn sges-btn-primary">Nouvelle assurance</a></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Compagnie</th>
            <th>Type</th>
            <th>N° assure</th>
            <th>Validite</th>
            <th>Principale</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($assurances === []): ?>
            <tr>
              <td colspan="7"><div class="sges-vide">Aucune assurance enregistree.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($assurances as $assurance): ?>
            <tr>
              <td><?= e($assurance['compagnie']) ?></td>
              <td><?= e(str_replace('_', ' ', $assurance['type_couverture'])) ?></td>
              <td><?= e($assurance['numero_assure']) ?></td>
              <td><?= e($assurance['date_debut']) ?> au <?= e($assurance['date_fin']) ?></td>
              <td><?= ((int) $assurance['principale']) === 1 ? '<span class="sges-badge sges-badge-primary">Principale</span>' : '-' ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$assurance['statut']] ?? 'secondary') ?>"><?= e(str_replace('_', ' ', $assurance['statut'])) ?></span></td>
              <td><div class="sges-actions-ligne">
                <?php if ($assurance['statut'] !== 'archivee'): ?>
                  <a href="<?= e(url('/patients/' . $patient['id'] . '/assurances/' . $assurance['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                  <?php if ($peutModifierStatut): ?>
                    <?php foreach ($assurance['transitions_possibles'] as $cible): ?>
                      <button type="button" class="sges-btn sges-btn-sm sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                              data-action="<?= e(url('/patients/' . $patient['id'] . '/assurances/' . $assurance['id'] . '/statut/' . $cible)) ?>"
                              data-message="<?= e($libellesTransition[$cible] ?? $cible) ?> pour cette assurance ?">
                        <?= e($libellesTransition[$cible] ?? $cible) ?>
                      </button>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  <?php if ($peutArchiver): ?>
                    <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-action="<?= e(url('/patients/' . $patient['id'] . '/assurances/' . $assurance['id'] . '/archiver')) ?>"
                            data-message="Archiver cette assurance ?">
                      Archiver
                    </button>
                  <?php endif; ?>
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
