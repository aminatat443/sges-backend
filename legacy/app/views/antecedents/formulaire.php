<?php
$estModification = isset($antecedent['id']);
$actionUrl = $estModification
    ? url('/patients/' . $patient['id'] . '/antecedents/' . $antecedent['id'])
    : url('/patients/' . $patient['id'] . '/antecedents');
$valeurChamp = static fn (string $champ): string => e($antecedent[$champ] ?? '');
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
        <div class="col-12">
          <label class="sges-label" for="libelle">Libelle *</label>
          <input type="text" class="sges-input <?= isset($erreurs['libelle']) ? 'is-invalid' : '' ?>"
                 id="libelle" name="libelle" value="<?= $valeurChamp('libelle') ?>" required>
          <?php if (isset($erreurs['libelle'])): ?><div class="invalid-feedback"><?= e($erreurs['libelle']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="categorie">Categorie *</label>
          <select class="sges-select <?= isset($erreurs['categorie']) ? 'is-invalid' : '' ?>" id="categorie" name="categorie" required>
            <?php foreach (['maladie_chronique', 'chirurgie', 'antecedent_familial', 'psychiatrique', 'obstetrical'] as $categorie): ?>
              <option value="<?= e($categorie) ?>" <?= ($antecedent['categorie'] ?? '') === $categorie ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($categorie))) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="gravite">Gravite *</label>
          <select class="sges-select <?= isset($erreurs['gravite']) ? 'is-invalid' : '' ?>" id="gravite" name="gravite" required>
            <?php foreach (['faible', 'moderee', 'importante', 'critique'] as $gravite): ?>
              <option value="<?= e($gravite) ?>" <?= ($antecedent['gravite'] ?? '') === $gravite ? 'selected' : '' ?>><?= e(ucfirst($gravite)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="statut">Statut *</label>
          <select class="sges-select <?= isset($erreurs['statut']) ? 'is-invalid' : '' ?>" id="statut" name="statut" required>
            <?php foreach (['actif', 'resolu', 'sous_surveillance', 'critique'] as $statut): ?>
              <option value="<?= e($statut) ?>" <?= ($antecedent['statut'] ?? 'actif') === $statut ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($statut))) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="date_debut">Date de debut</label>
          <input type="date" class="sges-input" id="date_debut" name="date_debut" value="<?= $valeurChamp('date_debut') ?>">
        </div>

        <div class="col-12">
          <label class="sges-label" for="commentaires">Commentaires</label>
          <textarea class="sges-input" id="commentaires" name="commentaires" rows="2"><?= $valeurChamp('commentaires') ?></textarea>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/antecedents')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : "Creer l'antecedent" ?></button>
    </div>
  </form>
</div>
