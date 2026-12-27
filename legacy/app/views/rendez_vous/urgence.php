<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">
    Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?>.
    Prise en charge immediate : le rendez-vous est cree a l'instant courant, sans verification de conflit de planning
    (regle obligatoire, 3.5.18). Les rendez-vous impactes seront signales apres creation.
  </p>
    </div>
  </div>

  <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous/urgence')) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="professionnel_ressource_id">Professionnel sollicite *</label>
          <select class="sges-select <?= isset($erreurs['professionnel_ressource_id']) ? 'is-invalid' : '' ?>"
                  id="professionnel_ressource_id" name="professionnel_ressource_id" required>
            <option value="">Selectionner...</option>
            <?php foreach ($professionnels as $professionnel): ?>
              <option value="<?= e((string) $professionnel['id']) ?>" <?= ($donnees['professionnel_ressource_id'] ?? '') === (string) $professionnel['id'] ? 'selected' : '' ?>>
                <?= e($professionnel['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['professionnel_ressource_id'])): ?><div class="invalid-feedback"><?= e($erreurs['professionnel_ressource_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="gravite">Niveau de gravite percu *</label>
          <select class="sges-select <?= isset($erreurs['gravite']) ? 'is-invalid' : '' ?>" id="gravite" name="gravite" required>
            <option value="">Selectionner...</option>
            <?php foreach ($gravites as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($donnees['gravite'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['gravite'])): ?><div class="invalid-feedback"><?= e($erreurs['gravite']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="motif">Motif de l'urgence *</label>
          <textarea class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif" rows="2" required><?= e($donnees['motif'] ?? '') ?></textarea>
          <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback"><?= e($erreurs['motif']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="justification">Justification medicale de l'insertion prioritaire *</label>
          <textarea class="sges-input <?= isset($erreurs['justification']) ? 'is-invalid' : '' ?>" id="justification" name="justification" rows="2" required><?= e($donnees['justification'] ?? '') ?></textarea>
          <?php if (isset($erreurs['justification'])): ?><div class="invalid-feedback"><?= e($erreurs['justification']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/rendez-vous')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-danger">Creer le rendez-vous d'urgence</button>
    </div>
  </form>
</div>
