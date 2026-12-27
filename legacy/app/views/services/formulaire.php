<?php
$estModification = isset($service['id']);
$actionUrl = $estModification ? url('/services/' . $service['id']) : url('/services');
?>
<a href="<?= e(url('/services')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Services</a>

<div class="sges-page-entete">
  <div>
    <h1><?= e($titre) ?></h1>
    <p class="sous-titre">Les chambres et les lits se creent ensuite depuis la fiche du service.</p>
  </div>
</div>

<form method="post" action="<?= e($actionUrl) ?>" class="form-sges">
  <?= csrf_field() ?>

  <div class="sges-card">
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="nom">Nom du service *</label>
          <input type="text" class="sges-input <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                 id="nom" name="nom" value="<?= e($service['nom'] ?? '') ?>" placeholder="Cardiologie, Pediatrie, Urgences..." required>
          <?php if (isset($erreurs['nom'])): ?><div class="invalid-feedback"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="description">Description</label>
          <input type="text" class="sges-input" id="description" name="description" value="<?= e($service['description'] ?? '') ?>">
        </div>
      </div>
    </div>
  </div>

  <div class="sges-form-pied">
    <a href="<?= e(url('/services')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : 'Creer le service' ?></button>
  </div>
</form>
