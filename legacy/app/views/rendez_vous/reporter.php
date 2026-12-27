<?php
$heureValeur = isset($rdv['heure_rdv']) ? substr($rdv['heure_rdv'], 0, 5) : '';
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Le patient, le professionnel, la salle et le motif restent inchanges : seules la date et l'heure sont deplacees.</p>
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
          <div class="text-secondary text-small">Date actuelle</div>
          <div><?= e($rdv['date_rdv']) ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Heure actuelle</div>
          <div><?= e(substr($rdv['heure_rdv'], 0, 5)) ?></div>
        </div>
      </div>
    </div>
  </div>

  <form method="post" action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/reporter')) ?>" class="form-sges sges-card">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-4">
          <label class="sges-label" for="date_rdv">Nouvelle date *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_rdv']) ? 'is-invalid' : '' ?>"
                 id="date_rdv" name="date_rdv" value="<?= e($rdv['date_rdv']) ?>" required>
          <?php if (isset($erreurs['date_rdv'])): ?><div class="invalid-feedback"><?= e($erreurs['date_rdv']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="heure_rdv">Nouvelle heure *</label>
          <input type="time" class="sges-input <?= isset($erreurs['heure_rdv']) ? 'is-invalid' : '' ?>"
                 id="heure_rdv" name="heure_rdv" value="<?= e($heureValeur) ?>" required>
          <?php if (isset($erreurs['heure_rdv'])): ?><div class="invalid-feedback"><?= e($erreurs['heure_rdv']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="motif_categorie">Motif du report *</label>
          <select class="sges-select <?= isset($erreurs['motif_categorie']) ? 'is-invalid' : '' ?>" id="motif_categorie" name="motif_categorie" required>
            <option value="">Selectionner...</option>
            <?php foreach ($motifs as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($rdv['motif_categorie'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['motif_categorie'])): ?><div class="invalid-feedback"><?= e($erreurs['motif_categorie']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="commentaire">Commentaire</label>
          <textarea class="sges-input <?= isset($erreurs['commentaire']) ? 'is-invalid' : '' ?>" id="commentaire" name="commentaire" rows="2"><?= e($rdv['commentaire'] ?? '') ?></textarea>
          <?php if (isset($erreurs['commentaire'])): ?><div class="invalid-feedback"><?= e($erreurs['commentaire']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" class="sges-btn sges-btn-secondary">Retour</a>
      <button type="submit" class="sges-btn sges-btn-primary">Confirmer le report</button>
    </div>
  </form>
</div>
