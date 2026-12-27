<?php
$enEdition = ($equipement ?? null) !== null;
$action = $enEdition ? url('/equipements/' . $equipement['id']) : url('/equipements');
$val = static fn (string $champ, $defaut = '') => e((string) ($donnees[$champ] ?? $defaut));
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/equipements')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Retour aux equipements</a>
  <div class="sges-page-entete">
    <div><h1><?= e($titre) ?></h1></div>
  </div>

  <form method="post" action="<?= e($action) ?>" class="sges-card">
    <?= csrf_field() ?>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-8">
          <label class="sges-label" for="nom">Nom de l'equipement <span class="text-danger">*</span></label>
          <input type="text" class="sges-input" id="nom" name="nom" value="<?= $val('nom') ?>" required>
          <?php if (!empty($erreurs['nom'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-4">
          <label class="sges-label" for="code">Code / numero de serie</label>
          <input type="text" class="sges-input" id="code" name="code" value="<?= $val('code') ?>">
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="localisation">Localisation</label>
          <input type="text" class="sges-input" id="localisation" name="localisation" value="<?= $val('localisation') ?>" placeholder="Bloc, service, salle...">
        </div>
        <div class="col-12 col-md-3">
          <label class="sges-label" for="statut">Statut</label>
          <select class="sges-select" id="statut" name="statut">
            <?php foreach ($statuts as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($donnees['statut'] ?? 'operationnel') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-md-3">
          <label class="sges-label" for="frequence_nettoyage_jours">Nettoyage tous les (jours)</label>
          <input type="number" min="0" class="sges-input" id="frequence_nettoyage_jours" name="frequence_nettoyage_jours" value="<?= $val('frequence_nettoyage_jours') ?>" placeholder="ex. 7">
        </div>
      </div>
    </div>
    <div class="sges-card-footer d-flex gap-2 justify-content-end">
      <a href="<?= e(url('/equipements')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?><?= $enEdition ? 'Enregistrer' : 'Enregistrer l\'equipement' ?></button>
    </div>
  </form>
</div>
