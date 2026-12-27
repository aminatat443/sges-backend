<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-body">
      <?php if ($candidats === []): ?>
        <p class="text-secondary mb-0">Aucun dossier similaire detecte pour ce patient (meme nom/prenom/date de naissance, ou meme telephone, ou meme email, dans le meme etablissement).</p>
      <?php else: ?>
        <p>Dossiers potentiellement en double, detectes automatiquement :</p>
        <div class="table-responsive">
          <table class="sges-table table-hover">
            <thead>
              <tr>
                <th>N° Patient</th>
                <th>Nom</th>
                <th>Date de naissance</th>
                <th>Telephone</th>
                <th>Email</th>
                <th class="text-end"><span class="visually-hidden">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($candidats as $candidat): ?>
                <tr>
                  <td><?= e($candidat['numero_patient'] ?? '-') ?></td>
                  <td><?= e($candidat['prenom'] . ' ' . $candidat['nom']) ?></td>
                  <td><?= e($candidat['date_naissance']) ?></td>
                  <td><?= e($candidat['telephone'] ?? '-') ?></td>
                  <td><?= e($candidat['email'] ?? '-') ?></td>
                  <td>
                    <a href="<?= e(url('/patients/' . $patient['id'] . '/fusion/comparer/' . $candidat['id'])) ?>" class="sges-btn sges-btn-sm sges-btn-primary">Comparer</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
