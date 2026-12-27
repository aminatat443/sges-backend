<?php
$libellesConfidentialite = [
    'public_interne' => 'secondary',
    'restreint' => 'info',
    'medical_sensible' => 'warning',
    'tres_confidentiel' => 'danger',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><a href="<?= e(url('/patients/' . $patient['id'] . '/documents/creer')) ?>" class="sges-btn sges-btn-primary">Ajouter un document</a></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Categorie</th>
            <th>Date</th>
            <th>Auteur</th>
            <th>Confidentialite</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($documents === []): ?>
            <tr>
              <td colspan="7"><div class="sges-vide">Aucun document enregistre.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($documents as $document): ?>
            <tr>
              <td><?= e($document['titre']) ?></td>
              <td><?= e(ucfirst($document['categorie'])) ?></td>
              <td><?= e($document['date_document']) ?></td>
              <td><?= e($document['auteur_prenom'] . ' ' . $document['auteur_nom']) ?></td>
              <td><span class="badge text-bg-<?= e($libellesConfidentialite[$document['niveau_confidentialite']] ?? 'secondary') ?>"><?= e(str_replace('_', ' ', $document['niveau_confidentialite'])) ?></span></td>
              <td><span class="badge text-bg-<?= $document['statut'] === 'actif' ? 'success' : 'secondary' ?>"><?= e($document['statut']) ?></span></td>
              <td><div class="sges-actions-ligne">
                <a href="<?= e(url('/patients/' . $patient['id'] . '/documents/' . $document['id'] . '/telecharger')) ?>" class="sges-btn sges-btn-sm sges-btn-secondary" target="_blank" rel="noopener">Consulter</a>
                <?php if ($document['statut'] !== 'archive'): ?>
                  <a href="<?= e(url('/patients/' . $patient['id'] . '/documents/' . $document['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/patients/' . $patient['id'] . '/documents/' . $document['id'] . '/archiver')) ?>"
                          data-message="Archiver ce document ? Cette action utilise le Soft Delete (aucune suppression definitive) mais le document ne sera plus modifiable.">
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
