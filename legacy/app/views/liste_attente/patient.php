<?php
$libellesStatut = [
    'en_attente' => 'secondary',
    'propose' => 'warning',
    'satisfait' => 'success',
    'expire' => 'danger',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><a href="<?= e(url('/patients/' . $patient['id'] . '/liste-attente/creer')) ?>" class="sges-btn sges-btn-primary">Nouvelle inscription</a></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Professionnel</th>
            <th>Specialite</th>
            <th>Priorite</th>
            <th>Inscrit le</th>
            <th>Statut</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($inscriptions === []): ?>
            <tr>
              <td colspan="5"><div class="sges-vide">Aucune inscription en liste d'attente.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($inscriptions as $inscription): ?>
            <tr>
              <td><?= e($inscription['professionnel_nom'] ?? 'Indifferent') ?></td>
              <td><?= e($inscription['specialite'] ?? '-') ?></td>
              <td><span class="badge text-bg-<?= $inscription['priorite'] === 'urgente' ? 'danger' : 'secondary' ?>"><?= e(ucfirst($inscription['priorite'])) ?></span></td>
              <td><?= e($inscription['date_inscription']) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$inscription['statut']] ?? 'secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $inscription['statut']))) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
