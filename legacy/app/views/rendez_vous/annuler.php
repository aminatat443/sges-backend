<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Cette action est definitive : le rendez-vous ne pourra plus etre confirme, modifie ni reporte ensuite.</p>
    </div>
  </div>

  <div class="sges-card mb-3">
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Patient</div>
          <div><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Professionnel</div>
          <div><?= e($rdv['professionnel_nom']) ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Date</div>
          <div><?= e($rdv['date_rdv']) ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Heure</div>
          <div><?= e(substr($rdv['heure_rdv'], 0, 5)) ?></div>
        </div>
      </div>
    </div>
  </div>

  <form method="post" action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/annuler')) ?>" class="form-sges sges-card">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12">
          <label class="sges-label" for="motif_categorie">Motif de l'annulation *</label>
          <select class="sges-select <?= isset($erreurs['motif_categorie']) ? 'is-invalid' : '' ?>" id="motif_categorie" name="motif_categorie" required>
            <option value="">Selectionner...</option>
            <?php foreach ($motifs as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($_POST['motif_categorie'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['motif_categorie'])): ?><div class="invalid-feedback"><?= e($erreurs['motif_categorie']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="commentaire">Commentaire</label>
          <textarea class="sges-input <?= isset($erreurs['commentaire']) ? 'is-invalid' : '' ?>" id="commentaire" name="commentaire" rows="2"><?= e($_POST['commentaire'] ?? '') ?></textarea>
          <?php if (isset($erreurs['commentaire'])): ?><div class="invalid-feedback"><?= e($erreurs['commentaire']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" class="sges-btn sges-btn-secondary">Retour</a>
      <button type="submit" class="sges-btn sges-btn-danger">Confirmer l'annulation</button>
    </div>
  </form>
</div>
