<div class="container-sges py-4">
  <h1><?= e($titre) ?></h1>

  <div class="sges-alert sges-alert-success">
    Rendez-vous d'urgence #<?= e((string) $rdv['id']) ?> cree pour <?= e($patient['prenom'] . ' ' . $patient['nom']) ?>
    avec <?= e($rdv['professionnel_nom']) ?>, le <?= e($rdv['date_rdv']) ?> a <?= e(substr($rdv['heure_rdv'], 0, 5)) ?>.
    Le patient peut etre enregistre immediatement (check-in) : il entrera en salle d'attente en priorite maximale.
  </div>

  <?php if ($conflits === []): ?>
    <p class="text-secondary">Aucun rendez-vous existant n'est impacte par cette insertion.</p>
  <?php else: ?>
    <div class="sges-card mb-3">
      <div class="sges-card-header">Rendez-vous impactes par cette insertion prioritaire (a reporter ou reorganiser, 3.5.18)</div>
      <div class="table-responsive">
        <table class="sges-table table-hover">
          <thead>
            <tr>
              <th>Date</th>
              <th>Heure</th>
              <th>Patient</th>
              <th>Statut</th>
              <th class="text-end">Traiter</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($conflits as $conflit): ?>
              <tr>
                <td><?= e($conflit['date_rdv']) ?></td>
                <td><?= e(substr($conflit['heure_rdv'], 0, 5)) ?></td>
                <td><?= e($conflit['patient_prenom'] . ' ' . $conflit['patient_nom']) ?> (<?= e($conflit['numero_patient'] ?? '-') ?>)</td>
                <td><?= e(ucfirst(str_replace('_', ' ', $conflit['statut']))) ?></td>
                <td class="text-end"><a href="<?= e(url('/rendez-vous/' . $conflit['id'])) ?>" class="sges-btn sges-btn-sm sges-btn-secondary">Ouvrir la fiche</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <div class="d-flex gap-2">
    <a href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" class="sges-btn sges-btn-primary">Ouvrir le rendez-vous d'urgence</a>
    <a href="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous')) ?>" class="sges-btn sges-btn-secondary">Rendez-vous du patient</a>
  </div>
</div>
