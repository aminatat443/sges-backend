<?php
$estModification = isset($document['id']);
$actionUrl = $estModification
    ? url('/patients/' . $patient['id'] . '/documents/' . $document['id'])
    : url('/patients/' . $patient['id'] . '/documents');
$valeurChamp = static fn (string $champ): string => e($document[$champ] ?? '');
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?></p>
    </div>
  </div>

  <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <?php if (!$estModification): ?>
          <div class="col-12">
            <label class="sges-label" for="fichier">Fichier (PDF, JPEG ou PNG, 10 Mo maximum) *</label>
            <input type="file" class="sges-input <?= isset($erreurs['fichier']) ? 'is-invalid' : '' ?>"
                   id="fichier" name="fichier" accept=".pdf,.jpg,.jpeg,.png" required>
            <?php if (isset($erreurs['fichier'])): ?><div class="invalid-feedback"><?= e($erreurs['fichier']) ?></div><?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="col-12 col-md-8">
          <label class="sges-label" for="titre">Nom du document *</label>
          <input type="text" class="sges-input <?= isset($erreurs['titre']) ? 'is-invalid' : '' ?>"
                 id="titre" name="titre" value="<?= $valeurChamp('titre') ?>" required>
          <?php if (isset($erreurs['titre'])): ?><div class="invalid-feedback"><?= e($erreurs['titre']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="categorie">Categorie *</label>
          <select class="sges-select <?= isset($erreurs['categorie']) ? 'is-invalid' : '' ?>" id="categorie" name="categorie" required>
            <?php foreach (['administratif', 'medical', 'biologique', 'imagerie', 'financier', 'personnalise'] as $categorie): ?>
              <option value="<?= e($categorie) ?>" <?= ($document['categorie'] ?? '') === $categorie ? 'selected' : '' ?>><?= e(ucfirst($categorie)) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['categorie'])): ?><div class="invalid-feedback"><?= e($erreurs['categorie']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="description">Description</label>
          <textarea class="sges-input" id="description" name="description" rows="2"><?= $valeurChamp('description') ?></textarea>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="date_document">Date *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_document']) ? 'is-invalid' : '' ?>"
                 id="date_document" name="date_document" value="<?= $valeurChamp('date_document') ?>" required>
          <?php if (isset($erreurs['date_document'])): ?><div class="invalid-feedback"><?= e($erreurs['date_document']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="heure">Heure</label>
          <input type="time" class="sges-input" id="heure" name="heure" value="<?= $valeurChamp('heure') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="niveau_confidentialite">Niveau de confidentialite</label>
          <select class="sges-select <?= isset($erreurs['niveau_confidentialite']) ? 'is-invalid' : '' ?>" id="niveau_confidentialite" name="niveau_confidentialite">
            <?php foreach (['public_interne', 'restreint', 'medical_sensible', 'tres_confidentiel'] as $niveau): ?>
              <option value="<?= e($niveau) ?>" <?= ($document['niveau_confidentialite'] ?? 'restreint') === $niveau ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($niveau))) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12">
          <label class="sges-label" for="mots_cles">Mots-cles</label>
          <input type="text" class="sges-input" id="mots_cles" name="mots_cles" value="<?= $valeurChamp('mots_cles') ?>" placeholder="separes par des virgules">
        </div>

        <div class="col-12">
          <label class="sges-label" for="commentaires">Commentaires</label>
          <textarea class="sges-input" id="commentaires" name="commentaires" rows="2"><?= $valeurChamp('commentaires') ?></textarea>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/documents')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : 'Ajouter le document' ?></button>
    </div>
  </form>
</div>
