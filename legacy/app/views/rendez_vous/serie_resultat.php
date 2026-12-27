<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">
    Serie #<?= e((string) $resultat['serie_id']) ?> pour <?= e($patient['prenom'] . ' ' . $patient['nom']) ?> :
    <?= e((string) count($resultat['creees'])) ?> occurrence(s) creee(s),
    <?= e((string) count($resultat['conflits'])) ?> en conflit.
  </p>
    </div>
  </div>

  <div class="sges-card mb-3">
    <div class="sges-card-header">Occurrences creees</div>
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Date</th>
            <th class="text-end">Fiche</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($resultat['creees'] as $occurrence): ?>
            <tr>
              <td><?= e($occurrence['date']) ?></td>
              <td class="text-end"><a href="<?= e(url('/rendez-vous/' . $occurrence['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if ($resultat['conflits'] !== []): ?>
    <div class="sges-card mb-3">
      <div class="sges-card-header">Occurrences en conflit (non creees, a resoudre individuellement)</div>
      <div class="table-responsive">
        <table class="sges-table table-hover">
          <thead>
            <tr>
              <th>Date</th>
              <th>Raison</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($resultat['conflits'] as $conflit): ?>
              <tr>
                <td><?= e($conflit['date']) ?></td>
                <td><?= e($conflit['raison']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <a href="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous')) ?>" class="sges-btn sges-btn-primary">Retour aux rendez-vous du patient</a>
</div>
