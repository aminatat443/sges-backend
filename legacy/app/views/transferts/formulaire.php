<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?></p>
    </div>
  </div>

  <form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/transferts')) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="etablissement_destinataire_id">Etablissement destinataire *</label>
          <select class="sges-select <?= isset($erreurs['etablissement_destinataire_id']) ? 'is-invalid' : '' ?>"
                  id="etablissement_destinataire_id" name="etablissement_destinataire_id" required>
            <option value="">-- Selectionner --</option>
            <?php foreach ($etablissements as $etablissement): ?>
              <option value="<?= e((string) $etablissement['id']) ?>" <?= (string) ($_POST['etablissement_destinataire_id'] ?? '') === (string) $etablissement['id'] ? 'selected' : '' ?>>
                <?= e($etablissement['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['etablissement_destinataire_id'])): ?><div class="invalid-feedback"><?= e($erreurs['etablissement_destinataire_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="priorite">Priorite *</label>
          <select class="sges-select <?= isset($erreurs['priorite']) ? 'is-invalid' : '' ?>" id="priorite" name="priorite" required>
            <?php foreach (['normale', 'rapide', 'urgente', 'critique'] as $priorite): ?>
              <option value="<?= e($priorite) ?>"><?= e(ucfirst($priorite)) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['priorite'])): ?><div class="invalid-feedback"><?= e($erreurs['priorite']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="motif">Motif *</label>
          <textarea class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif" rows="2" required></textarea>
          <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback"><?= e($erreurs['motif']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="observations">Observations</label>
          <textarea class="sges-input" id="observations" name="observations" rows="2"></textarea>
        </div>

        <div class="col-12">
          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="consentement_donne" name="consentement_donne" value="1">
            <label class="form-check-label" for="consentement_donne">Consentement du patient recueilli</label>
          </div>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/transferts')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary">Creer le transfert</button>
    </div>
  </form>
</div>
