<?php
$estModification = isset($etablissement['id']);
$actionUrl = $estModification ? url('/etablissements/' . $etablissement['id']) : url('/etablissements');

$valeurChamp = static fn (string $champ): string => e($etablissement[$champ] ?? '');
?>
<div class="container-sges py-4">
  <h1><?= e($titre) ?></h1>

  <form method="post" action="<?= e($actionUrl) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="nom">Nom officiel *</label>
          <input type="text" class="sges-input <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                 id="nom" name="nom" value="<?= $valeurChamp('nom') ?>" required>
          <?php if (isset($erreurs['nom'])): ?><div class="invalid-feedback"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="code_etablissement">Code etablissement *</label>
          <input type="text" class="sges-input <?= isset($erreurs['code_etablissement']) ? 'is-invalid' : '' ?>"
                 id="code_etablissement" name="code_etablissement" value="<?= $valeurChamp('code_etablissement') ?>" required>
          <?php if (isset($erreurs['code_etablissement'])): ?><div class="invalid-feedback"><?= e($erreurs['code_etablissement']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="type_etablissement_id">Type d'etablissement *</label>
          <select class="sges-select <?= isset($erreurs['type_etablissement_id']) ? 'is-invalid' : '' ?>"
                  id="type_etablissement_id" name="type_etablissement_id" required>
            <option value="">Selectionner...</option>
            <?php foreach ($types as $type): ?>
              <option value="<?= e((string) $type['id']) ?>" <?= (string) ($etablissement['type_etablissement_id'] ?? '') === (string) $type['id'] ? 'selected' : '' ?>>
                <?= e($type['libelle']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['type_etablissement_id'])): ?><div class="invalid-feedback"><?= e($erreurs['type_etablissement_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="responsable">Responsable</label>
          <input type="text" class="sges-input" id="responsable" name="responsable" value="<?= $valeurChamp('responsable') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="region">Region *</label>
          <input type="text" class="sges-input <?= isset($erreurs['region']) ? 'is-invalid' : '' ?>"
                 id="region" name="region" value="<?= $valeurChamp('region') ?>" required>
          <?php if (isset($erreurs['region'])): ?><div class="invalid-feedback"><?= e($erreurs['region']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="departement">Departement *</label>
          <input type="text" class="sges-input <?= isset($erreurs['departement']) ? 'is-invalid' : '' ?>"
                 id="departement" name="departement" value="<?= $valeurChamp('departement') ?>" required>
          <?php if (isset($erreurs['departement'])): ?><div class="invalid-feedback"><?= e($erreurs['departement']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="commune">Commune *</label>
          <input type="text" class="sges-input <?= isset($erreurs['commune']) ? 'is-invalid' : '' ?>"
                 id="commune" name="commune" value="<?= $valeurChamp('commune') ?>" required>
          <?php if (isset($erreurs['commune'])): ?><div class="invalid-feedback"><?= e($erreurs['commune']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label" for="adresse">Adresse complete *</label>
          <input type="text" class="sges-input <?= isset($erreurs['adresse']) ? 'is-invalid' : '' ?>"
                 id="adresse" name="adresse" value="<?= $valeurChamp('adresse') ?>" required>
          <?php if (isset($erreurs['adresse'])): ?><div class="invalid-feedback"><?= e($erreurs['adresse']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="telephone">Telephone *</label>
          <input type="text" class="sges-input <?= isset($erreurs['telephone']) ? 'is-invalid' : '' ?>"
                 id="telephone" name="telephone" value="<?= $valeurChamp('telephone') ?>" required>
          <?php if (isset($erreurs['telephone'])): ?><div class="invalid-feedback"><?= e($erreurs['telephone']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="email">Email</label>
          <input type="email" class="sges-input <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>"
                 id="email" name="email" value="<?= $valeurChamp('email') ?>">
          <?php if (isset($erreurs['email'])): ?><div class="invalid-feedback"><?= e($erreurs['email']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/etablissements')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : "Creer l'etablissement" ?></button>
    </div>
  </form>
</div>
