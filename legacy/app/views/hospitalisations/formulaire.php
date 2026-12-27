<a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Dossier patient</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('lit', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Choisissez le service puis un lit disponible : l'admission passera le lit a l'etat Occupe.</p>
    </div>
  </div>
</div>

<?php if (isset($erreurs['patient'])): ?>
  <div class="sges-alert sges-alert-danger d-flex gap-2 mb-4" style="max-width: 860px;">
    <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
    <div><?= e($erreurs['patient']) ?></div>
  </div>
<?php endif; ?>

<form method="post" action="<?= e(url('/patients/' . $patient['id'] . '/hospitalisations')) ?>" class="form-sges">
  <?= csrf_field() ?>

  <div class="sges-card mb-4">
    <div class="sges-card-header">Lieu d'hospitalisation</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="service_id">Service *</label>
          <select class="sges-select" id="service_id" name="service_id"
                  onchange="this.form.action='<?= e(url('/patients/' . $patient['id'] . '/hospitalisations/creer')) ?>';this.form.method='get';this.form.submit();">
            <?php foreach ($services as $service): ?>
              <option value="<?= e((string) $service['id']) ?>" <?= $serviceChoisi === (int) $service['id'] ? 'selected' : '' ?>><?= e($service['nom']) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="sges-aide">Changer de service recharge la liste des lits disponibles.</div>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="lit_id">Lit disponible *</label>
          <select class="sges-select <?= isset($erreurs['lit_id']) ? 'is-invalid' : '' ?>" id="lit_id" name="lit_id" required>
            <option value="">Selectionner...</option>
            <?php foreach ($litsDisponibles as $lit): ?>
              <option value="<?= e((string) $lit['id']) ?>" <?= (string) ($donnees['lit_id'] ?? '') === (string) $lit['id'] ? 'selected' : '' ?>>
                <?= e($lit['chambre_nom'] . ' - ' . $lit['numero']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['lit_id'])): ?><div class="invalid-feedback"><?= e($erreurs['lit_id']) ?></div><?php endif; ?>
          <?php if ($litsDisponibles === []): ?><div class="sges-aide">Aucun lit libre dans ce service.</div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-header">Prise en charge</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="medecin_id">Medecin responsable *</label>
          <select class="sges-select" id="medecin_id" name="medecin_id" required>
            <option value="">Selectionner...</option>
            <?php foreach ($medecins as $medecin): ?>
              <option value="<?= e((string) $medecin['id']) ?>" <?= (string) ($donnees['medecin_id'] ?? '') === (string) $medecin['id'] ? 'selected' : '' ?>>
                Dr <?= e($medecin['prenom'] . ' ' . $medecin['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="date_sortie_prevue">Sortie prevue</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_sortie_prevue']) ? 'is-invalid' : '' ?>"
                 id="date_sortie_prevue" name="date_sortie_prevue" value="<?= e($donnees['date_sortie_prevue'] ?? '') ?>">
          <?php if (isset($erreurs['date_sortie_prevue'])): ?><div class="invalid-feedback"><?= e($erreurs['date_sortie_prevue']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="motif">Motif d'admission *</label>
          <textarea class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif" rows="2" required><?= e($donnees['motif'] ?? '') ?></textarea>
          <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback"><?= e($erreurs['motif']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-form-pied">
    <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('lit', 16) ?>Admettre le patient</button>
  </div>
</form>
