<?php
$libellesStatut = [
    'en_attente' => 'warning',
    'accepte' => 'success',
    'refuse' => 'danger',
    'annule' => 'secondary',
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone turquoise"><?= sges_icone('transfert', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Transferts de dossiers entrants et sortants de votre etablissement.</p>
      </div>
    </div>
  </div>

  <div class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps">
      <div class="champ champ-large">
        <label class="sges-label" for="filtre-transfert-recherche">Recherche (temps reel)</label>
        <input type="search" class="sges-input" id="filtre-transfert-recherche" placeholder="Patient, service, statut..." data-sges-filtre="#tableau-transferts" autocomplete="off">
      </div>
    </div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover" id="tableau-transferts">
        <thead>
          <tr>
            <th>Patient</th>
            <th>Sens</th>
            <th>Origine</th>
            <th>Destinataire</th>
            <th>Motif</th>
            <th>Priorite</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($transferts === []): ?>
            <tr>
              <td colspan="8"><div class="sges-vide">Aucun transfert.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($transferts as $transfert): ?>
            <?php $estDestinataire = (int) $transfert['etablissement_destinataire_id'] === $monEtablissementId; ?>
            <tr>
              <td><?= e($transfert['patient_prenom'] . ' ' . $transfert['patient_nom']) ?> (<?= e($transfert['patient_date_naissance']) ?>)</td>
              <td><?= $estDestinataire ? 'Entrant' : 'Sortant' ?></td>
              <td><?= e($transfert['etablissement_source_nom']) ?></td>
              <td><?= e($transfert['etablissement_destinataire_nom']) ?></td>
              <td><?= e($transfert['motif']) ?></td>
              <td><?= e(ucfirst($transfert['priorite'])) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$transfert['statut']] ?? 'secondary') ?>"><?= e(str_replace('_', ' ', $transfert['statut'])) ?></span></td>
              <td>
                <div class="sges-actions-ligne">
                <?php if ($estDestinataire && $transfert['statut'] === 'en_attente'): ?>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/transferts/' . $transfert['id'] . '/accepter')) ?>"
                          data-message="Accepter ce transfert ? Le patient sera rattache a votre etablissement.">
                    Accepter
                  </button>
                  <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/transferts/' . $transfert['id'] . '/refuser')) ?>"
                          data-message="Refuser ce transfert ?" data-requiert-motif="1">
                    Refuser
                  </button>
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
