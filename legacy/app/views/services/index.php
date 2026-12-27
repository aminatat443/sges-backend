<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone violet"><?= sges_icone('batiment', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Services de votre etablissement : chaque service regroupe ses chambres et ses lits.</p>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/services/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouveau service</a>
    </div>
  </div>

  <?php if ($services !== []): ?>
    <div class="sges-card sges-filtres" role="search">
      <div class="sges-filtres-corps">
        <div class="champ champ-large">
          <label class="sges-label" for="filtre-service-recherche">Recherche (temps reel)</label>
          <input type="search" class="sges-input" id="filtre-service-recherche" placeholder="Nom du service, responsable..." data-sges-filtre="#tableau-services" autocomplete="off">
        </div>
      </div>
    </div>
  <?php endif; ?>

  <div class="sges-card">
    <?php if ($services === []): ?>
      <div class="sges-vide">
        <?= sges_icone('batiment', 36) ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun service</h4>
        <p class="mb-3">Creez vos services (Cardiologie, Pediatrie, Urgences...) puis leurs chambres et lits.</p>
        <a href="<?= e(url('/services/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouveau service</a>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="sges-table table-hover" id="tableau-services">
          <thead>
            <tr>
              <th>Service</th>
              <th>Chambres</th>
              <th>Lits</th>
              <th>Statut</th>
              <th class="text-end"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($services as $service): ?>
              <tr>
                <td>
                  <div class="nom" style="font-weight:600;"><?= e($service['nom']) ?></div>
                  <?php if (!empty($service['description'])): ?>
                    <div class="text-secondary text-small"><?= e($service['description']) ?></div>
                  <?php endif; ?>
                </td>
                <td><?= e((string) $service['nb_chambres']) ?></td>
                <td><?= e((string) $service['nb_lits']) ?></td>
                <td>
                  <span class="sges-badge <?= $service['statut'] === 'actif' ? 'sges-badge-success' : 'sges-badge-neutral' ?>">
                    <?= $service['statut'] === 'actif' ? 'Actif' : 'Archive' ?>
                  </span>
                </td>
                <td>
                  <div class="sges-actions-ligne">
                    <a href="<?= e(url('/services/' . $service['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                    <a href="<?= e(url('/services/' . $service['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
