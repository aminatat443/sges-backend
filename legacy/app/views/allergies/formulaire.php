<?php
$estModification = isset($allergie['id']);
$actionUrl = $estModification
    ? url('/patients/' . $patient['id'] . '/allergies/' . $allergie['id'])
    : url('/patients/' . $patient['id'] . '/allergies');
$valeurChamp = static fn (string $champ): string => e($allergie[$champ] ?? '');
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?></p>
    </div>
  </div>

  <form method="post" action="<?= e($actionUrl) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="nom_allergene">Nom de l'allergene *</label>
          <input type="text" class="sges-input <?= isset($erreurs['nom_allergene']) ? 'is-invalid' : '' ?>"
                 id="nom_allergene" name="nom_allergene" value="<?= $valeurChamp('nom_allergene') ?>" required>
          <?php if (isset($erreurs['nom_allergene'])): ?><div class="invalid-feedback"><?= e($erreurs['nom_allergene']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="categorie">Categorie *</label>
          <select class="sges-select <?= isset($erreurs['categorie']) ? 'is-invalid' : '' ?>" id="categorie" name="categorie" required>
            <?php foreach (['medicamenteuse', 'alimentaire', 'environnementale', 'chimique', 'autre'] as $categorie): ?>
              <option value="<?= e($categorie) ?>" <?= ($allergie['categorie'] ?? '') === $categorie ? 'selected' : '' ?>><?= e(ucfirst($categorie)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="niveau_gravite">Niveau de gravite *</label>
          <select class="sges-select <?= isset($erreurs['niveau_gravite']) ? 'is-invalid' : '' ?>" id="niveau_gravite" name="niveau_gravite" required>
            <?php foreach (['faible', 'moderee', 'elevee', 'critique'] as $gravite): ?>
              <option value="<?= e($gravite) ?>" <?= ($allergie['niveau_gravite'] ?? '') === $gravite ? 'selected' : '' ?>><?= e(ucfirst($gravite)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12">
          <label class="sges-label" for="reaction_observee">Reaction observee</label>
          <textarea class="sges-input" id="reaction_observee" name="reaction_observee" rows="2"><?= $valeurChamp('reaction_observee') ?></textarea>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="date_decouverte">Date de decouverte</label>
          <input type="date" class="sges-input" id="date_decouverte" name="date_decouverte" value="<?= $valeurChamp('date_decouverte') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="origine_information">Origine de l'information</label>
          <input type="text" class="sges-input" id="origine_information" name="origine_information" value="<?= $valeurChamp('origine_information') ?>">
        </div>

        <div class="col-12">
          <label class="sges-label" for="commentaires">Commentaires</label>
          <textarea class="sges-input" id="commentaires" name="commentaires" rows="2"><?= $valeurChamp('commentaires') ?></textarea>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/allergies')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : "Creer l'allergie" ?></button>
    </div>
  </form>
</div>
