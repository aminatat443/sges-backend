<?php
$libellesStatut = ['en_cours' => 'warning', 'cloturee' => 'success'];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
    <div class="actions"><?php if ($peutCreer): ?>
      <a href="<?= e(url('/consultations/nouvelle')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvelle consultation</a>
    <?php endif; ?></div>
  </div>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th>Professionnel</th>
            <th>Motif</th>
            <th>Diagnostic principal</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($consultations === []): ?>
            <tr>
              <td colspan="6"><div class="sges-vide">Aucune consultation enregistree.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($consultations as $consultation): ?>
            <tr>
              <td><?= e($consultation['date_consultation']) ?> <?= e(substr($consultation['heure_debut'], 11, 5)) ?></td>
              <td><?= e($consultation['professionnel_prenom'] . ' ' . $consultation['professionnel_nom']) ?></td>
              <td><?= e(mb_strimwidth($consultation['motif'], 0, 50, '...')) ?></td>
              <td><?= e($consultation['diagnostic_principal'] ?? '-') ?></td>
              <td><span class="badge text-bg-<?= e($libellesStatut[$consultation['statut']] ?? 'secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $consultation['statut']))) ?></span></td>
              <td><a href="<?= e(url('/consultations/' . $consultation['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
