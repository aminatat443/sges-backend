<a href="<?= e(url('/services')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Services</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone violet"><?= sges_icone('batiment', 24) ?></span>
    <div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <h1><?= e($service['nom']) ?></h1>
        <span class="sges-badge <?= $service['statut'] === 'actif' ? 'sges-badge-success' : 'sges-badge-neutral' ?>">
          <?= $service['statut'] === 'actif' ? 'Actif' : 'Archive' ?>
        </span>
      </div>
      <?php if (!empty($service['description'])): ?>
        <p class="sous-titre"><?= e($service['description']) ?></p>
      <?php endif; ?>
    </div>
  </div>
  <div class="actions">
    <a href="<?= e(url('/services/' . $service['id'] . '/modifier')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('crayon', 16) ?>Modifier</a>
    <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
            data-action="<?= e(url('/services/' . $service['id'] . '/statut')) ?>"
            data-message="<?= $service['statut'] === 'actif'
                ? 'Archiver ce service ? Il n\'apparaitra plus dans les formulaires d\'admission (ses chambres et lits sont conserves).'
                : 'Reactiver ce service ?' ?>">
      <?= sges_icone($service['statut'] === 'actif' ? 'archive' : 'rotation', 16) ?>
      <?= $service['statut'] === 'actif' ? 'Archiver' : 'Reactiver' ?>
    </button>
  </div>
</div>

<div class="sges-card mb-4">
  <div class="sges-card-header">Chambres et lits</div>
  <?php if ($chambres === []): ?>
    <div class="sges-vide">
      <?= sges_icone('lit', 36) ?>
      <h4 class="mt-2 mb-1" style="font-size:17px;">Aucune chambre</h4>
      <p class="mb-0">Creez la premiere chambre de ce service avec le formulaire ci-dessous.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Chambre</th>
            <th>Type</th>
            <th>Etage</th>
            <th>Lits</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($chambres as $chambre): ?>
            <tr>
              <td style="font-weight:600;"><?= e($chambre['nom']) ?></td>
              <td><?= e($typesChambre[$chambre['type_chambre']] ?? $chambre['type_chambre']) ?></td>
              <td><?= e($chambre['etage'] ?? '-') ?></td>
              <td><?= e((string) $chambre['nb_lits']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="sges-card">
  <div class="sges-card-header">Ajouter une chambre</div>
  <div class="sges-card-body">
    <form method="post" action="<?= e(url('/services/' . $service['id'] . '/chambres')) ?>">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-12 col-md-4">
          <label class="sges-label" for="chambre-nom">Nom *</label>
          <input type="text" class="sges-input <?= isset($erreursChambre['nom']) ? 'is-invalid' : '' ?>"
                 id="chambre-nom" name="nom" placeholder="Chambre 101, Salle A..." required>
          <?php if (isset($erreursChambre['nom'])): ?><div class="invalid-feedback"><?= e($erreursChambre['nom']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="chambre-type">Type *</label>
          <select class="sges-select <?= isset($erreursChambre['type_chambre']) ? 'is-invalid' : '' ?>" id="chambre-type" name="type_chambre" required>
            <?php foreach ($typesChambre as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>"><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreursChambre['type_chambre'])): ?><div class="invalid-feedback"><?= e($erreursChambre['type_chambre']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 col-md-2">
          <label class="sges-label" for="chambre-etage">Etage</label>
          <input type="text" class="sges-input" id="chambre-etage" name="etage" placeholder="RDC, 1er...">
        </div>
        <div class="col-6 col-md-2">
          <label class="sges-label" for="chambre-lits">Nb de lits *</label>
          <input type="number" class="sges-input <?= isset($erreursChambre['nb_lits']) ? 'is-invalid' : '' ?>"
                 id="chambre-lits" name="nb_lits" min="1" max="30" value="2" required>
          <?php if (isset($erreursChambre['nb_lits'])): ?><div class="invalid-feedback"><?= e($erreursChambre['nb_lits']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 col-md-1 d-flex align-items-end">
          <button type="submit" class="sges-btn sges-btn-primary w-100" title="Creer la chambre et generer ses lits"><?= sges_icone('plus', 16) ?></button>
        </div>
      </div>
      <div class="sges-aide">Les lits « Lit 1..N » sont generes automatiquement a la creation, a l'etat Disponible.</div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
