<?php
$urlPage = function (int $numeroPage) use ($recherche, $filtres, $tri, $direction): string {
    $params = array_filter([
        'page' => $numeroPage,
        'q' => $recherche,
        'type' => $filtres['type_etablissement_id'] ?? null,
        'region' => $filtres['region'] ?? null,
        'statut' => $filtres['statut'] ?? null,
        'tri' => $tri,
        'direction' => $direction,
    ], static fn ($valeur) => $valeur !== null && $valeur !== '');

    return url('/etablissements') . '?' . http_build_query($params);
};

$libellesStatuts = [
    'actif' => ['Actif', 'success'],
    'suspendu' => ['Suspendu', 'warning'],
    'maintenance' => ['Maintenance', 'info'],
    'archive' => ['Archive', 'secondary'],
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone info"><?= sges_icone('batiment', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Hopitaux, cliniques, centres de sante et cabinets enregistres sur la plateforme.</p>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/etablissements/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvel etablissement</a>
    </div>
  </div>

  <form method="get" action="<?= e(url('/etablissements')) ?>" class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps">
      <div class="champ champ-large">
        <label class="sges-label" for="filtre-q">Recherche</label>
        <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche) ?>"
               placeholder="Nom, code, telephone, email, responsable...">
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-type">Type</label>
        <select class="sges-select" id="filtre-type" name="type">
          <option value="">Tous les types</option>
          <?php foreach ($types as $type): ?>
            <option value="<?= e((string) $type['id']) ?>" <?= (string) ($filtres['type_etablissement_id'] ?? '') === (string) $type['id'] ? 'selected' : '' ?>>
              <?= e($type['libelle']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-region">Region</label>
        <select class="sges-select" id="filtre-region" name="region">
          <option value="">Toutes les regions</option>
          <?php foreach ($regions as $region): ?>
            <option value="<?= e($region) ?>" <?= ($filtres['region'] ?? '') === $region ? 'selected' : '' ?>>
              <?= e($region) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-statut">Statut</label>
        <select class="sges-select" id="filtre-statut" name="statut">
          <option value="">Tous les statuts</option>
          <?php foreach ($libellesStatuts as $valeur => [$libelle, $couleur]): ?>
            <option value="<?= e($valeur) ?>" <?= ($filtres['statut'] ?? '') === $valeur ? 'selected' : '' ?>>
              <?= e($libelle) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="boutons">
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
        <a href="<?= e(url('/etablissements')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
      </div>
    </div>
  </form>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Code</th>
            <th>Nom</th>
            <th>Type</th>
            <th>Region</th>
            <th>Commune</th>
            <th>Telephone</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($etablissements === []): ?>
            <tr>
              <td colspan="8"><div class="sges-vide">Aucun etablissement trouve.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($etablissements as $etablissement): ?>
            <?php [$libelleStatut, $couleurStatut] = $libellesStatuts[$etablissement['statut']] ?? [$etablissement['statut'], 'secondary']; ?>
            <tr>
              <td><?= e($etablissement['code_etablissement']) ?></td>
              <td><?= e($etablissement['nom']) ?></td>
              <td><?= e($etablissement['type_libelle']) ?></td>
              <td><?= e($etablissement['region']) ?></td>
              <td><?= e($etablissement['commune']) ?></td>
              <td><?= e($etablissement['telephone']) ?></td>
              <td><span class="badge text-bg-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span></td>
              <td>
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/etablissements/' . $etablissement['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                  <a href="<?= e(url('/etablissements/' . $etablissement['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                  <?php if ($etablissement['statut'] === 'actif'): ?>
                    <button type="button" class="sges-btn-icone danger" title="Desactiver" aria-label="Desactiver"
                            data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-action="<?= e(url('/etablissements/' . $etablissement['id'] . '/desactiver')) ?>"
                            data-message="Suspendre <?= e($etablissement['nom']) ?> ? Les connexions seront bloquees ; les donnees resteront accessibles aux administrateurs autorises.">
                      <?= sges_icone('pause') ?>
                    </button>
                  <?php elseif ($etablissement['statut'] === 'suspendu'): ?>
                    <button type="button" class="sges-btn-icone" title="Reactiver" aria-label="Reactiver"
                            data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-action="<?= e(url('/etablissements/' . $etablissement['id'] . '/reactiver')) ?>"
                            data-message="Reactiver <?= e($etablissement['nom']) ?> ?">
                      <?= sges_icone('lecture') ?>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-4">
    <?php include __DIR__ . '/../components/pagination.php'; ?>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
