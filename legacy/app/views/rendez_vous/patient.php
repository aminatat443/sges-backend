<?php
$libellesStatut = [
    'en_attente' => 'secondary',
    'confirme' => 'success',
    'reporte' => 'warning',
    'arrive' => 'primary',
    'en_consultation' => 'warning',
    'annule' => 'danger',
    'termine' => 'info',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouveau rendez-vous</a>
      <?php if ($peutCreerSerie): ?>
        <a href="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous/serie')) ?>" class="sges-btn sges-btn-secondary">Serie recurrente</a>
      <?php endif; ?>
      <?php if ($peutCreerUrgence): ?>
        <a href="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous/urgence')) ?>" class="sges-btn sges-btn-danger">Urgence</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th>Heure</th>
            <th>Professionnel</th>
            <th>Salle</th>
            <th>Type</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rendezVous === []): ?>
            <tr>
              <td colspan="7"><div class="sges-vide">Aucun rendez-vous enregistre.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($rendezVous as $rdv): ?>
            <tr>
              <td><?= e($rdv['date_rdv']) ?></td>
              <td><?= e(substr($rdv['heure_rdv'], 0, 5)) ?></td>
              <td><?= e($rdv['professionnel_nom']) ?></td>
              <td><?= e($rdv['salle_nom'] ?? '-') ?></td>
              <td><?= e(ucfirst(str_replace('_', ' ', $rdv['type_rendez_vous']))) ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$rdv['statut']] ?? 'secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $rdv['statut']))) ?></span></td>
              <td>
                <a href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
