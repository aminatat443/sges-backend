<?php
$enEdition = ($article ?? null) !== null;
$action = $enEdition ? url('/stock/' . $article['id']) : url('/stock');
$val = static fn (string $champ, $defaut = '') => e((string) ($donnees[$champ] ?? $defaut));
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/stock')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Retour au stock</a>
  <div class="sges-page-entete">
    <div><h1><?= e($titre) ?></h1></div>
  </div>

  <form method="post" action="<?= e($action) ?>" class="sges-card">
    <?= csrf_field() ?>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-8">
          <label class="sges-label" for="nom">Nom de l'article <span class="text-danger">*</span></label>
          <input type="text" class="sges-input" id="nom" name="nom" value="<?= $val('nom') ?>" required>
          <?php if (!empty($erreurs['nom'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-4">
          <label class="sges-label" for="code">Code / reference</label>
          <input type="text" class="sges-input" id="code" name="code" value="<?= $val('code') ?>">
        </div>
        <div class="col-12 col-md-4">
          <label class="sges-label" for="categorie">Categorie <span class="text-danger">*</span></label>
          <select class="sges-select" id="categorie" name="categorie">
            <?php foreach ($categories as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($donnees['categorie'] ?? 'consommable') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($erreurs['categorie'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['categorie']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-4">
          <label class="sges-label" for="unite">Unite</label>
          <input type="text" class="sges-input" id="unite" name="unite" value="<?= $val('unite', 'unite') ?>" placeholder="boite, comprime, ml...">
        </div>
        <div class="col-12 col-md-4">
          <label class="sges-label" for="seuil_alerte">Seuil d'alerte</label>
          <input type="number" min="0" class="sges-input" id="seuil_alerte" name="seuil_alerte" value="<?= $val('seuil_alerte', '0') ?>">
        </div>
        <?php if (!$enEdition): ?>
          <div class="col-12 col-md-4">
            <label class="sges-label" for="quantite">Quantite initiale</label>
            <input type="number" min="0" class="sges-input" id="quantite" name="quantite" value="<?= $val('quantite', '0') ?>">
          </div>
        <?php else: ?>
          <div class="col-12">
            <div class="sges-alert sges-alert-info mb-0"><?= sges_icone('alerte', 16) ?> La quantite (<?= e((string) $article['quantite']) ?> <?= e($article['unite']) ?>) se modifie uniquement via les entrees/sorties depuis la liste du stock.</div>
          </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="sges-card-footer d-flex gap-2 justify-content-end">
      <a href="<?= e(url('/stock')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?><?= $enEdition ? 'Enregistrer' : 'Ajouter au stock' ?></button>
    </div>
  </form>
</div>
