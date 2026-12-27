<?php
$estModification = isset($contact['id']);
$actionUrl = $estModification
    ? url('/patients/' . $patient['id'] . '/contacts-urgence/' . $contact['id'])
    : url('/patients/' . $patient['id'] . '/contacts-urgence');
$valeurChamp = static fn (string $champ): string => e($contact[$champ] ?? '');
$estPrincipal = isset($contact['priorite']) && (int) $contact['priorite'] === 1;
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
          <label class="sges-label" for="nom">Nom *</label>
          <input type="text" class="sges-input <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                 id="nom" name="nom" value="<?= $valeurChamp('nom') ?>" required>
          <?php if (isset($erreurs['nom'])): ?><div class="invalid-feedback"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="prenom">Prenom *</label>
          <input type="text" class="sges-input <?= isset($erreurs['prenom']) ? 'is-invalid' : '' ?>"
                 id="prenom" name="prenom" value="<?= $valeurChamp('prenom') ?>" required>
          <?php if (isset($erreurs['prenom'])): ?><div class="invalid-feedback"><?= e($erreurs['prenom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="lien_parente">Lien avec le patient *</label>
          <select class="sges-select <?= isset($erreurs['lien_parente']) ? 'is-invalid' : '' ?>" id="lien_parente" name="lien_parente" required>
            <?php foreach (['pere', 'mere', 'conjoint', 'epoux', 'epouse', 'frere', 'soeur', 'fils', 'fille', 'oncle', 'tante', 'cousin', 'ami', 'voisin', 'tuteur', 'employeur', 'autre'] as $lien): ?>
              <option value="<?= e($lien) ?>" <?= ($contact['lien_parente'] ?? '') === $lien ? 'selected' : '' ?>><?= e(ucfirst($lien)) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['lien_parente'])): ?><div class="invalid-feedback"><?= e($erreurs['lien_parente']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="telephone_principal">Telephone principal *</label>
          <input type="text" class="sges-input <?= isset($erreurs['telephone_principal']) ? 'is-invalid' : '' ?>"
                 id="telephone_principal" name="telephone_principal" value="<?= $valeurChamp('telephone_principal') ?>" required>
          <?php if (isset($erreurs['telephone_principal'])): ?><div class="invalid-feedback"><?= e($erreurs['telephone_principal']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="telephone_secondaire">Telephone secondaire</label>
          <input type="text" class="sges-input" id="telephone_secondaire" name="telephone_secondaire" value="<?= $valeurChamp('telephone_secondaire') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="whatsapp">WhatsApp</label>
          <input type="text" class="sges-input" id="whatsapp" name="whatsapp" value="<?= $valeurChamp('whatsapp') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="email">Email</label>
          <input type="email" class="sges-input <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>"
                 id="email" name="email" value="<?= $valeurChamp('email') ?>">
          <?php if (isset($erreurs['email'])): ?><div class="invalid-feedback"><?= e($erreurs['email']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="langue_parlee">Langue parlee</label>
          <input type="text" class="sges-input" id="langue_parlee" name="langue_parlee" value="<?= $valeurChamp('langue_parlee') ?>">
        </div>

        <div class="col-12">
          <label class="sges-label" for="adresse">Adresse</label>
          <input type="text" class="sges-input" id="adresse" name="adresse" value="<?= $valeurChamp('adresse') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="profession">Profession</label>
          <input type="text" class="sges-input" id="profession" name="profession" value="<?= $valeurChamp('profession') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="entreprise">Entreprise</label>
          <input type="text" class="sges-input" id="entreprise" name="entreprise" value="<?= $valeurChamp('entreprise') ?>">
        </div>

        <div class="col-12">
          <label class="sges-label" for="commentaires">Commentaires</label>
          <textarea class="sges-input" id="commentaires" name="commentaires" rows="2"><?= $valeurChamp('commentaires') ?></textarea>
        </div>

        <div class="col-12">
          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="principal" name="principal" value="1" <?= $estPrincipal ? 'checked' : '' ?>>
            <label class="form-check-label" for="principal">Definir comme contact principal</label>
          </div>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/contacts-urgence')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : 'Creer le contact' ?></button>
    </div>
  </form>
</div>
