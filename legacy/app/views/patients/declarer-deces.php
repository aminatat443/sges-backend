<a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>

<div class="sges-page-entete">
  <div>
    <h1><?= e($titre) ?></h1>
    <p class="sous-titre">Cette action est irreversible : le dossier devient protege et ne peut plus etre modifie.</p>
  </div>
</div>

<form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/declarer-deces')) ?>" class="form-sges">
  <?= csrf_field() ?>

  <div class="sges-card">
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-4">
          <label class="sges-label" for="date_deces">Date du deces *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_deces']) ? 'is-invalid' : '' ?>"
                 id="date_deces" name="date_deces" value="<?= e(date('Y-m-d')) ?>" required>
          <?php if (isset($erreurs['date_deces'])): ?><div class="invalid-feedback"><?= e($erreurs['date_deces']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-form-pied">
    <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-danger">Confirmer le deces</button>
  </div>
</form>
