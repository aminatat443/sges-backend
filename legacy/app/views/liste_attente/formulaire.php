<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?></p>
    </div>
  </div>

  <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/liste-attente')) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="professionnel_ressource_id">Professionnel souhaite</label>
          <select class="sges-select <?= isset($erreurs['professionnel_ressource_id']) ? 'is-invalid' : '' ?>"
                  id="professionnel_ressource_id" name="professionnel_ressource_id">
            <option value="">Indifferent</option>
            <?php foreach ($professionnels as $professionnel): ?>
              <option value="<?= e((string) $professionnel['id']) ?>" <?= (string) ($_POST['professionnel_ressource_id'] ?? '') === (string) $professionnel['id'] ? 'selected' : '' ?>>
                <?= e($professionnel['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['professionnel_ressource_id'])): ?><div class="invalid-feedback"><?= e($erreurs['professionnel_ressource_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="specialite">Specialite</label>
          <input type="text" class="sges-input" id="specialite" name="specialite" value="<?= e($_POST['specialite'] ?? '') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="priorite">Priorite *</label>
          <select class="sges-select <?= isset($erreurs['priorite']) ? 'is-invalid' : '' ?>" id="priorite" name="priorite" required>
            <option value="normale" <?= ($_POST['priorite'] ?? 'normale') === 'normale' ? 'selected' : '' ?>>Normale</option>
            <option value="urgente" <?= ($_POST['priorite'] ?? '') === 'urgente' ? 'selected' : '' ?>>Urgente</option>
          </select>
          <?php if (isset($erreurs['priorite'])): ?><div class="invalid-feedback"><?= e($erreurs['priorite']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/liste-attente')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary">Inscrire</button>
    </div>
  </form>
</div>
