<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone vert"><?= sges_icone('pilule', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Referentiel national des medicaments prescriptibles (DCI, formes, dosages, statut de controle).</p>
      </div>
    </div>
    <div class="actions">
      <?php if (\App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'referentiel_medicaments', 'create')): ?>
        <a href="<?= e(url('/referentiel-medicaments/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouveau medicament</a>
      <?php endif; ?>
    </div>
  </div>

  <form method="get" action="<?= e(url('/referentiel-medicaments')) ?>" class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps">
      <div class="champ champ-large">
        <label class="sges-label" for="filtre-q">Recherche</label>
        <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche ?? '') ?>"
               placeholder="DCI, nom commercial, classe therapeutique...">
      </div>
      <div class="boutons">
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
        <a href="<?= e(url('/referentiel-medicaments')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
      </div>
    </div>
  </form>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr><th>DCI</th><th>Nom commercial</th><th>Classe</th><th>Dosages</th><th>Controle</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
          <?php if ($medicaments === []): ?>
            <tr><td colspan="6"><div class="sges-vide">Aucun medicament.</div></td></tr>
          <?php endif; ?>
          <?php foreach ($medicaments as $medicament): ?>
            <tr>
              <td><?= e($medicament['dci']) ?></td>
              <td><?= e($medicament['nom_commercial'] ?? '-') ?></td>
              <td><?= e($medicament['classe_therapeutique'] ?? '-') ?></td>
              <td><?= e($medicament['dosages_disponibles'] ?? '-') ?></td>
              <td><span class="badge text-bg-<?= $medicament['statut_controle'] === 'securise' ? 'danger' : ($medicament['statut_controle'] === 'libre' ? 'success' : 'secondary') ?>"><?= e(str_replace('_', ' ', $medicament['statut_controle'])) ?></span></td>
              <td>
                <?php if (\App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'referentiel_medicaments', 'update')): ?>
                  <a href="<?= e(url('/referentiel-medicaments/' . $medicament['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
