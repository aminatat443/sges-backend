<a href="<?= e(url('/patients/' . $patient['id'] . '/traitements')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Traitements du patient</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone vert"><?= sges_icone('coeur-pouls', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Les actes (medicaments, perfusions, soins, surveillance...) s'ajoutent ensuite depuis la fiche du traitement.</p>
    </div>
  </div>
</div>

<form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/traitements')) ?>" class="form-sges">
  <?= csrf_field() ?>

  <div class="sges-card mb-4">
    <div class="sges-card-header">Prise en charge</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12">
          <label class="sges-label" for="libelle">Libelle du traitement *</label>
          <input type="text" class="sges-input <?= isset($erreurs['libelle']) ? 'is-invalid' : '' ?>"
                 id="libelle" name="libelle" value="<?= e($donnees['libelle'] ?? '') ?>"
                 placeholder="Traitement antipaludique, prise en charge post-operatoire..." required>
          <?php if (isset($erreurs['libelle'])): ?><div class="invalid-feedback"><?= e($erreurs['libelle']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-4">
          <label class="sges-label" for="date_debut">Debut *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_debut']) ? 'is-invalid' : '' ?>"
                 id="date_debut" name="date_debut" value="<?= e($donnees['date_debut'] ?? date('Y-m-d')) ?>" required>
          <?php if (isset($erreurs['date_debut'])): ?><div class="invalid-feedback"><?= e($erreurs['date_debut']) ?></div><?php endif; ?>
        </div>

        <div class="col-6 col-md-4">
          <label class="sges-label" for="date_fin_prevue">Fin prevue</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_fin_prevue']) ? 'is-invalid' : '' ?>"
                 id="date_fin_prevue" name="date_fin_prevue" value="<?= e($donnees['date_fin_prevue'] ?? '') ?>">
          <?php if (isset($erreurs['date_fin_prevue'])): ?><div class="invalid-feedback"><?= e($erreurs['date_fin_prevue']) ?></div><?php endif; ?>
          <div class="sges-aide">A la date depassee, le traitement passe automatiquement "A renouveler".</div>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="infirmier_referent_id">Infirmier referent</label>
          <select class="sges-select" id="infirmier_referent_id" name="infirmier_referent_id">
            <option value="">Aucun</option>
            <?php foreach ($infirmiers as $infirmier): ?>
              <option value="<?= e((string) $infirmier['id']) ?>" <?= (string) ($donnees['infirmier_referent_id'] ?? '') === (string) $infirmier['id'] ? 'selected' : '' ?>>
                <?= e($infirmier['prenom'] . ' ' . $infirmier['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12">
          <label class="sges-label" for="observations">Observations</label>
          <textarea class="sges-input" id="observations" name="observations" rows="2"><?= e($donnees['observations'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-form-pied">
    <a href="<?= e(url('/patients/' . $patient['id'] . '/traitements')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coeur-pouls', 16) ?>Prescrire le traitement</button>
  </div>
</form>
