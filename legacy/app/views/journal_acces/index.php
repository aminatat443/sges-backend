<?php
$libellesAction = [
    'consultation' => 'info',
    'modification' => 'warning',
    'telechargement' => 'secondary',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Chaque consultation, modification ou telechargement du dossier est trace.</p>
    </div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th>Utilisateur</th>
            <th>Role</th>
            <th>Module</th>
            <th>Action</th>
            <th>Adresse IP</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($evenements === []): ?>
            <tr>
              <td colspan="6"><div class="sges-vide">Aucun acces enregistre.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($evenements as $evenement): ?>
            <tr>
              <td><?= e($evenement['created_at']) ?></td>
              <td><?= e($evenement['utilisateur_prenom'] . ' ' . $evenement['utilisateur_nom']) ?></td>
              <td><?= e(str_replace('_', ' ', $evenement['role_nom'])) ?></td>
              <td><?= e($evenement['module'] ?? '-') ?></td>
              <td><span class="badge text-bg-<?= e($libellesAction[$evenement['action']] ?? 'secondary') ?>"><?= e($evenement['action']) ?></span></td>
              <td><?= e($evenement['adresse_ip'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
