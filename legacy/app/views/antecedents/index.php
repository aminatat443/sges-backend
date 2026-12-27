<?php
$libellesStatut = [
    'actif' => 'primary',
    'resolu' => 'success',
    'sous_surveillance' => 'warning',
    'critique' => 'danger',
    'archive' => 'secondary',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><a href="<?= e(url('/patients/' . $patient['id'] . '/antecedents/creer')) ?>" class="sges-btn sges-btn-primary">Nouvel antecedent</a></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Libelle</th>
            <th>Categorie</th>
            <th>Gravite</th>
            <th>Statut</th>
            <th>Date de debut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($antecedents === []): ?>
            <tr>
              <td colspan="6"><div class="sges-vide">Aucun antecedent enregistre.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($antecedents as $antecedent): ?>
            <tr>
              <td>
                <?= e($antecedent['libelle']) ?>
                <?php if (!empty($antecedent['consultation_id'])): ?>
                  <div class="text-secondary text-small">
                    Issu de la <a href="<?= e(url('/consultations/' . $antecedent['consultation_id'])) ?>">consultation #<?= e((string) $antecedent['consultation_id']) ?></a>
                  </div>
                <?php endif; ?>
              </td>
              <td><?= e(str_replace('_', ' ', $antecedent['categorie'])) ?></td>
              <td><?= e($antecedent['gravite']) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$antecedent['statut']] ?? 'secondary') ?>"><?= e(str_replace('_', ' ', $antecedent['statut'])) ?></span></td>
              <td><?= e($antecedent['date_debut'] ?? '-') ?></td>
              <td><div class="sges-actions-ligne">
                <?php if ($antecedent['statut'] !== 'archive'): ?>
                  <a href="<?= e(url('/patients/' . $patient['id'] . '/antecedents/' . $antecedent['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/patients/' . $patient['id'] . '/antecedents/' . $antecedent['id'] . '/archiver')) ?>"
                          data-message="Archiver cet antecedent ?">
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
