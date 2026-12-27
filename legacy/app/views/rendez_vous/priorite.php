<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Toute reorganisation manuelle de la file d'attente est journalisee avec sa justification (regle obligatoire, 3.5.14).</p>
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
          <div class="text-secondary text-small">Arrivee</div>
          <div><?= e($rdv['heure_arrivee'] ?? '-') ?></div>
        </div>
        <div class="col-12 col-md-6">
          <div class="text-secondary text-small">Priorite actuelle</div>
          <div><?= e(ucfirst(str_replace('_', ' ', (string) $rdv['priorite_salle_attente']))) ?></div>
        </div>
      </div>
    </div>
  </div>

  <form method="post" action="<?= e(url('/rendez-vous/' . $rdv['id'] . '/reorganiser-priorite')) ?>" class="form-sges sges-card">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12">
          <label class="sges-label" for="priorite_salle_attente">Nouvelle priorite *</label>
          <select class="sges-select <?= isset($erreurs['priorite_salle_attente']) ? 'is-invalid' : '' ?>" id="priorite_salle_attente" name="priorite_salle_attente" required>
            <option value="">Selectionner...</option>
            <?php foreach ($priorites as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($_POST['priorite_salle_attente'] ?? $rdv['priorite_salle_attente']) === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['priorite_salle_attente'])): ?><div class="invalid-feedback"><?= e($erreurs['priorite_salle_attente']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="justification">Justification *</label>
          <textarea class="sges-input <?= isset($erreurs['justification']) ? 'is-invalid' : '' ?>" id="justification" name="justification" rows="2" required><?= e($_POST['justification'] ?? '') ?></textarea>
          <?php if (isset($erreurs['justification'])): ?><div class="invalid-feedback"><?= e($erreurs['justification']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/salle-attente')) ?>" class="sges-btn sges-btn-secondary">Retour</a>
      <button type="submit" class="sges-btn sges-btn-primary">Enregistrer la priorite</button>
    </div>
  </form>
</div>
