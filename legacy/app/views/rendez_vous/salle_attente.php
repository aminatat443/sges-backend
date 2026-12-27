<?php
$libellesPriorite = [
    'normale' => 'secondary',
    'urgente' => 'warning',
    'tres_urgente' => 'danger',
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone orange"><?= sges_icone('horloge', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Patients arrives, tries par priorite puis heure d'arrivee. Le temps d'attente affiche reste une estimation.</p>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/rendez-vous')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('calendrier', 16) ?>Tous les rendez-vous</a>
    </div>
  </div>

  <?php if ($fileAttente === []): ?>
    <div class="sges-card">
      <div class="sges-vide">
        <?= sges_icone('horloge', 36) ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Salle d'attente vide</h4>
        <p class="mb-0">Aucun patient en salle d'attente actuellement.</p>
      </div>
    </div>
  <?php else: ?>
    <div class="sges-card">
      <div class="table-responsive">
        <table class="sges-table table-hover">
          <thead>
            <tr>
              <th>Priorite</th>
              <th>Patient</th>
              <th>Arrivee</th>
              <th>Attente</th>
              <th>Professionnel attendu</th>
              <th>Motif</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($fileAttente as $entree): ?>
              <tr>
                <td>
                  <span class="badge text-bg-<?= e($libellesPriorite[$entree['priorite_salle_attente']] ?? 'secondary') ?>">
                    <?= e(ucfirst(str_replace('_', ' ', (string) $entree['priorite_salle_attente']))) ?>
                  </span>
                </td>
                <td>
                  <a href="<?= e(url('/rendez-vous/' . $entree['id'])) ?>"><?= e($entree['patient_prenom'] . ' ' . $entree['patient_nom']) ?></a>
                  <div class="text-secondary text-small"><?= e($entree['numero_patient'] ?? '-') ?></div>
                </td>
                <td><?= e(substr((string) $entree['heure_arrivee'], 11, 5)) ?></td>
                <td><?= e((string) $entree['minutes_attente']) ?> min</td>
                <td><?= e($entree['professionnel_nom']) ?></td>
                <td><?= e($entree['motif']) ?></td>
                <td class="text-end">
                  <div class="d-flex justify-content-end gap-2 flex-wrap">
                    <?php if ($peutAppeler): ?>
                      <button type="button" class="sges-btn sges-btn-sm sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                              data-action="<?= e(url('/rendez-vous/' . $entree['id'] . '/appeler')) ?>"
                              data-message="Appeler <?= e($entree['patient_prenom'] . ' ' . $entree['patient_nom']) ?> en consultation ?">
                        Appeler
                      </button>
                    <?php endif; ?>
                    <?php if ($peutReorganiser): ?>
                      <a href="<?= e(url('/rendez-vous/' . $entree['id'] . '/reorganiser-priorite')) ?>" class="sges-btn sges-btn-sm sges-btn-secondary">Priorite</a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
