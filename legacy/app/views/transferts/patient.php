<?php
$libellesStatut = [
    'en_attente' => 'warning',
    'accepte' => 'success',
    'refuse' => 'danger',
    'annule' => 'secondary',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><?php if ($patient['statut'] === 'actif'): ?>
      <a href="<?= e(url('/patients/' . $patient['id'] . '/transferts/creer')) ?>" class="sges-btn sges-btn-primary">Nouveau transfert</a>
    <?php endif; ?></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Destinataire</th>
            <th>Motif</th>
            <th>Priorite</th>
            <th>Date de demande</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($transferts === []): ?>
            <tr>
              <td colspan="6"><div class="sges-vide">Aucun transfert enregistre.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($transferts as $transfert): ?>
            <tr>
              <td><?= e($transfert['etablissement_destinataire_nom']) ?></td>
              <td><?= e($transfert['motif']) ?></td>
              <td><?= e(ucfirst($transfert['priorite'])) ?></td>
              <td><?= e($transfert['date_demande']) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$transfert['statut']] ?? 'secondary') ?>"><?= e(str_replace('_', ' ', $transfert['statut'])) ?></span></td>
              <td>
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/transferts/' . $transfert['id'] . '/imprimer')) ?>" target="_blank" rel="noopener"
                     class="sges-btn sges-btn-sm sges-btn-secondary" title="Fiche a signer sur papier par le medecin"><?= sges_icone('imprimer', 15) ?>Fiche a signer</a>
                  <a href="<?= e(url('/transferts/' . $transfert['id'] . '/pdf')) ?>"
                     class="sges-btn sges-btn-sm sges-btn-secondary" title="Telecharger la fiche de transfert au format PDF"><?= sges_icone('fichier', 15) ?>PDF</a>
                  <?php if ($transfert['statut'] === 'en_attente'): ?>
                    <button type="button" class="sges-btn-icone danger" title="Annuler" aria-label="Annuler"
                            data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-action="<?= e(url('/patients/' . $patient['id'] . '/transferts/' . $transfert['id'] . '/annuler')) ?>"
                            data-message="Annuler ce transfert ?">
                      <?= sges_icone('croix') ?>
                    </button>
                  <?php elseif ($transfert['statut'] === 'refuse'): ?>
                    <span class="text-secondary text-small"><?= e($transfert['motif_refus'] ?? '') ?></span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
