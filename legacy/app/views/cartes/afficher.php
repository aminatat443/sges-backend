<?php
$libellesStatut = [
    'active' => 'success',
    'suspendue' => 'warning',
    'desactivee' => 'secondary',
    'expiree' => 'secondary',
];
$lienVerification = $carte !== null ? url('/cartes/verifier') . '?jeton=' . rawurlencode($carte['qr_code']) : null;
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
  </div>

  <?php if ($carte === null): ?>
    <div class="sges-alert sges-alert-warning">Aucune carte active pour ce patient.</div>
  <?php else: ?>
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <div class="sges-card">
          <div class="sges-card-header d-flex justify-content-between align-items-center">
            <span>Carte patient - <?= e($carte['numero_carte']) ?></span>
            <span class="badge text-bg-<?= e($libellesStatut[$carte['statut']] ?? 'secondary') ?>"><?= e(ucfirst($carte['statut'])) ?></span>
          </div>
          <div class="sges-card-body">
            <p class="mb-1"><strong><?= e($patient['prenom'] . ' ' . $patient['nom']) ?></strong></p>
            <p class="mb-1">N° patient : <?= e($patient['numero_patient'] ?? '-') ?></p>
            <p class="mb-1">Date de naissance : <?= e($patient['date_naissance']) ?></p>
            <p class="mb-1">Sexe : <?= $patient['sexe'] === 'M' ? 'Masculin' : 'Feminin' ?></p>
            <p class="mb-1">Groupe sanguin : <?= e($patient['groupe_sanguin'] === 'inconnu' ? 'Inconnu' : $patient['groupe_sanguin']) ?></p>
            <?php $contact = $contactUrgence ?? null; ?>
            <p class="mb-1">Contact d'urgence :
              <?php if ($contact !== null): ?>
                <?= e(trim($contact['prenom'] . ' ' . $contact['nom'])) ?> (<?= e(str_replace('_', ' ', $contact['lien_parente'])) ?>) &mdash; <?= e($contact['telephone_principal']) ?>
              <?php else: ?>
                <span class="text-secondary">Non renseigne</span>
              <?php endif; ?>
            </p>
            <?php if ($peutVoirAllergies ?? false): // allergies masquees pour les roles sans acces medical (ex. secretaire) ?>
              <?php $allergiesNoms = array_map(static fn (array $a): string => $a['nom_allergene'] . ' (' . $a['niveau_gravite'] . ')', $allergies ?? []); ?>
              <p class="mb-1">Allergies : <?= $allergiesNoms !== [] ? e(implode(', ', $allergiesNoms)) : 'Aucune connue' ?></p>
            <?php endif; ?>
            <p class="mb-1">Version : <?= e((string) $carte['version']) ?></p>
            <p class="mb-1">Emise le : <?= e($carte['date_emission']) ?></p>
            <hr>
            <p class="text-secondary text-small mb-1">Jeton QR Code (ne contient aucune donnee medicale, identifiant chiffre uniquement) :</p>
            <div class="p-2 bg-light text-break font-monospace text-small border rounded"><?= e($carte['qr_code']) ?></div>
            <?php if ($carte['statut'] === 'active'): ?>
              <a href="<?= e($lienVerification) ?>" class="sges-btn sges-btn-sm sges-btn-secondary mt-2" target="_blank" rel="noopener">Simuler le scan</a>
            <?php endif; ?>
          </div>
          <div class="card-footer d-flex gap-2 flex-wrap">
            <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/carte/renouveler')) ?>" class="m-0">
              <?= csrf_field() ?>
              <button type="submit" class="sges-btn sges-btn-sm sges-btn-primary">Renouveler (perte/vol/deterioration)</button>
            </form>
            <?php if ($carte['statut'] === 'active'): ?>
              <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/carte/suspendre')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="sges-btn sges-btn-sm sges-btn-secondary">Suspendre</button>
              </form>
            <?php elseif ($carte['statut'] === 'suspendue'): ?>
              <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/carte/reactiver')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="sges-btn sges-btn-sm sges-btn-secondary">Reactiver</button>
              </form>
            <?php endif; ?>
            <?php if (in_array($carte['statut'], ['active', 'suspendue'], true)): ?>
              <button type="button" class="sges-btn sges-btn-sm sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                      data-action="<?= e(url('/patients/' . $patient['id'] . '/carte/desactiver')) ?>"
                      data-message="Desactiver definitivement cette carte ?">
                Desactiver
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6">
        <div class="sges-card h-100">
          <div class="sges-card-header">Historique des cartes</div>
          <div class="sges-card-body">
            <div class="table-responsive">
              <table class="sges-table table-sm mb-0">
                <thead>
                  <tr>
                    <th>Version</th>
                    <th>N° Carte</th>
                    <th>Statut</th>
                    <th>Emise le</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($historique as $ligne): ?>
                    <tr>
                      <td><?= e((string) $ligne['version']) ?></td>
                      <td><?= e($ligne['numero_carte']) ?></td>
                      <td><span class="badge text-bg-<?= e($libellesStatut[$ligne['statut']] ?? 'secondary') ?>"><?= e(ucfirst($ligne['statut'])) ?></span></td>
                      <td><?= e($ligne['date_emission']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
