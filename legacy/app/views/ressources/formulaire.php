<?php
$estModification = isset($ressource['id']);
$actionUrl = $estModification ? url('/agenda/ressources/' . $ressource['id']) : url('/agenda/ressources');
$typeActuel = $ressource['type'] ?? 'professionnel';
// Le secretaire ne planifie que des professionnels : type force, selecteur de type masque.
$professionnelsUniquement = $professionnelsUniquement ?? false;
?>
<div class="container-sges py-4">
  <h1><?= e($titre) ?></h1>

  <form method="post" action="<?= e($actionUrl) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <?php if (!$estModification): ?>
          <?php if ($professionnelsUniquement): ?>
            <input type="hidden" name="type" value="professionnel">
          <?php else: ?>
            <div class="col-12 col-md-4">
              <label class="sges-label" for="type">Type *</label>
              <select class="sges-select <?= isset($erreurs['type']) ? 'is-invalid' : '' ?>" id="type" name="type" required onchange="document.getElementById('bloc-professionnel').classList.toggle('d-none', this.value !== 'professionnel')">
                <?php foreach (['professionnel' => 'Professionnel', 'salle' => 'Salle', 'equipement' => 'Equipement'] as $valeur => $libelle): ?>
                  <option value="<?= e($valeur) ?>" <?= $typeActuel === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($erreurs['type'])): ?><div class="invalid-feedback"><?= e($erreurs['type']) ?></div><?php endif; ?>
            </div>
          <?php endif; ?>

          <div class="col-12 <?= $professionnelsUniquement ? '' : 'col-md-8' ?> <?= (!$professionnelsUniquement && $typeActuel !== 'professionnel') ? 'd-none' : '' ?>" id="bloc-professionnel">
            <label class="sges-label" for="reference_id">Professionnel *</label>
            <select class="sges-select <?= isset($erreurs['reference_id']) ? 'is-invalid' : '' ?>" id="reference_id" name="reference_id">
              <option value="">-- Selectionner --</option>
              <?php foreach ($professionnels as $professionnel): ?>
                <option value="<?= e((string) $professionnel['id']) ?>" <?= (string) ($ressource['reference_id'] ?? '') === (string) $professionnel['id'] ? 'selected' : '' ?>>
                  <?= e($professionnel['prenom'] . ' ' . $professionnel['nom'] . ' (' . str_replace('_', ' ', $professionnel['role_nom']) . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['reference_id'])): ?><div class="invalid-feedback"><?= e($erreurs['reference_id']) ?></div><?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="col-12 col-md-8">
          <label class="sges-label" for="nom">Nom de la ressource *</label>
          <input type="text" class="sges-input <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                 id="nom" name="nom" value="<?= e($ressource['nom'] ?? '') ?>" required
                 placeholder="ex. Dr Ndiaye - RV 8h">
          <?php if (isset($erreurs['nom'])): ?><div class="invalid-feedback"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="duree_creneau_minutes">Duree de creneau par defaut (minutes)</label>
          <input type="number" min="5" max="480" class="sges-input <?= isset($erreurs['duree_creneau_minutes']) ? 'is-invalid' : '' ?>"
                 id="duree_creneau_minutes" name="duree_creneau_minutes" value="<?= e((string) ($ressource['duree_creneau_minutes'] ?? '')) ?>" placeholder="30">
          <?php if (isset($erreurs['duree_creneau_minutes'])): ?><div class="invalid-feedback"><?= e($erreurs['duree_creneau_minutes']) ?></div><?php endif; ?>
        </div>

      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/agenda/ressources')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : 'Creer la ressource' ?></button>
    </div>
  </form>
</div>
