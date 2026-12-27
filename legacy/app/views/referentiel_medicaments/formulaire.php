<?php
$valeur = static fn (string $champ): string => e((string) ($donnees[$champ] ?? ''));
$actionUrl = $medicament !== null ? url('/referentiel-medicaments/' . $medicament['id']) : url('/referentiel-medicaments');
?>
<div class="container-sges py-4">
  <h1><?= e($titre) ?></h1>

  <form method="post" action="<?= e($actionUrl) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="dci">DCI *</label>
          <input type="text" class="sges-input <?= isset($erreurs['dci']) ? 'is-invalid' : '' ?>" id="dci" name="dci" value="<?= $valeur('dci') ?>" required>
          <?php if (isset($erreurs['dci'])): ?><div class="invalid-feedback"><?= e($erreurs['dci']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="nom_commercial">Nom commercial</label>
          <input type="text" class="sges-input" id="nom_commercial" name="nom_commercial" value="<?= $valeur('nom_commercial') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="classe_therapeutique">Classe therapeutique</label>
          <input type="text" class="sges-input" id="classe_therapeutique" name="classe_therapeutique" value="<?= $valeur('classe_therapeutique') ?>">
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="statut_generique">Statut *</label>
          <select class="sges-select" id="statut_generique" name="statut_generique">
            <option value="generique" <?= ($donnees['statut_generique'] ?? '') === 'generique' ? 'selected' : '' ?>>Generique</option>
            <option value="princeps" <?= ($donnees['statut_generique'] ?? '') === 'princeps' ? 'selected' : '' ?>>Princeps</option>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="statut_controle">Controle *</label>
          <select class="sges-select" id="statut_controle" name="statut_controle">
            <option value="libre" <?= ($donnees['statut_controle'] ?? '') === 'libre' ? 'selected' : '' ?>>Libre</option>
            <option value="sur_ordonnance" <?= ($donnees['statut_controle'] ?? 'sur_ordonnance') === 'sur_ordonnance' ? 'selected' : '' ?>>Sur prescription</option>
            <option value="securise" <?= ($donnees['statut_controle'] ?? '') === 'securise' ? 'selected' : '' ?>>Securise / stupefiant</option>
          </select>
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="formes_disponibles">Formes disponibles</label>
          <input type="text" class="sges-input" id="formes_disponibles" name="formes_disponibles" value="<?= $valeur('formes_disponibles') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="dosages_disponibles">Dosages disponibles</label>
          <input type="text" class="sges-input" id="dosages_disponibles" name="dosages_disponibles" value="<?= $valeur('dosages_disponibles') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="contre_indications">Contre-indications</label>
          <textarea class="sges-input" id="contre_indications" name="contre_indications" rows="2"><?= $valeur('contre_indications') ?></textarea>
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="interactions_referencees">Interactions referencees</label>
          <textarea class="sges-input" id="interactions_referencees" name="interactions_referencees" rows="2"><?= $valeur('interactions_referencees') ?></textarea>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/referentiel-medicaments')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary">Enregistrer</button>
    </div>
  </form>
</div>
