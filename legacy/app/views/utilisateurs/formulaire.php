<?php
$estModification = isset($utilisateur['id']);
$actionUrl = $estModification ? url('/utilisateurs/' . $utilisateur['id']) : url('/utilisateurs');
$valeurChamp = static fn (string $champ): string => e($utilisateur[$champ] ?? '');
?>
<div class="container-sges py-4">
  <h1><?= e($titre) ?></h1>

  <form method="post" action="<?= e($actionUrl) ?>" class="form-sges sges-card mt-4">
    <div class="sges-card-body">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="prenom">Prenom *</label>
          <input type="text" class="sges-input <?= isset($erreurs['prenom']) ? 'is-invalid' : '' ?>"
                 id="prenom" name="prenom" value="<?= $valeurChamp('prenom') ?>" required>
          <?php if (isset($erreurs['prenom'])): ?><div class="invalid-feedback"><?= e($erreurs['prenom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="nom">Nom *</label>
          <input type="text" class="sges-input <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>"
                 id="nom" name="nom" value="<?= $valeurChamp('nom') ?>" required>
          <?php if (isset($erreurs['nom'])): ?><div class="invalid-feedback"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="email">Email professionnel *</label>
          <input type="email" class="sges-input <?= isset($erreurs['email']) ? 'is-invalid' : '' ?>"
                 id="email" name="email" value="<?= $valeurChamp('email') ?>" required>
          <?php if (isset($erreurs['email'])): ?><div class="invalid-feedback"><?= e($erreurs['email']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="telephone">Telephone</label>
          <input type="text" class="sges-input" id="telephone" name="telephone" value="<?= $valeurChamp('telephone') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="role_id">Role principal *</label>
          <select class="sges-select <?= isset($erreurs['role_id']) ? 'is-invalid' : '' ?>" id="role_id" name="role_id" required>
            <option value="">Selectionner...</option>
            <?php foreach ($roles as $role): ?>
              <option value="<?= e((string) $role['id']) ?>" <?= (string) ($utilisateur['role_id'] ?? '') === (string) $role['id'] ? 'selected' : '' ?>>
                <?= e($role['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['role_id'])): ?><div class="invalid-feedback"><?= e($erreurs['role_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="etablissement_id">Etablissement de rattachement *</label>
          <?php if ($etablissementImpose !== null): ?>
            <?php
              $nomEtablissementImpose = '';
              foreach ($etablissements as $etablissementOption) {
                  if ((int) $etablissementOption['id'] === $etablissementImpose) {
                      $nomEtablissementImpose = $etablissementOption['nom'];
                      break;
                  }
              }
            ?>
            <input type="text" class="sges-input" value="<?= e($nomEtablissementImpose) ?>" disabled>
            <input type="hidden" name="etablissement_id" value="<?= e((string) $etablissementImpose) ?>">
          <?php else: ?>
            <select class="sges-select <?= isset($erreurs['etablissement_id']) ? 'is-invalid' : '' ?>" id="etablissement_id" name="etablissement_id" required>
              <option value="">Selectionner...</option>
              <?php foreach ($etablissements as $etablissement): ?>
                <option value="<?= e((string) $etablissement['id']) ?>" <?= (string) ($utilisateur['etablissement_id'] ?? '') === (string) $etablissement['id'] ? 'selected' : '' ?>>
                  <?= e($etablissement['nom']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>
          <?php if (isset($erreurs['etablissement_id'])): ?><div class="invalid-feedback"><?= e($erreurs['etablissement_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <label class="sges-label">Services couverts</label>
          <?php if (($services ?? []) === []): ?>
            <div class="sges-aide">Aucun service disponible pour cet etablissement (a rattacher depuis la fiche apres creation).</div>
          <?php else: ?>
            <div class="sges-aide mb-2">Rattachez l'utilisateur a un ou plusieurs services. Un infirmier / une secretaire ne voit alors que les lits de ses services ; en cas de sous-effectif, cochez-en plusieurs pour couvrir plusieurs services a la fois.</div>
            <div class="d-flex flex-wrap gap-2">
              <?php $servicesCoches = array_map('intval', $servicesSelectionnes ?? []); ?>
              <?php foreach ($services as $svc): ?>
                <label class="sges-choix-service">
                  <input type="checkbox" name="services[]" value="<?= e((string) $svc['id']) ?>" <?= in_array((int) $svc['id'], $servicesCoches, true) ? 'checked' : '' ?>>
                  <span><?= e($svc['nom']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!$estModification): ?>
        <div class="sges-alert sges-alert-info mt-3">
          Un mot de passe temporaire sera genere automatiquement et affiche une seule fois apres la creation (l'envoi automatique par email n'est pas encore disponible).
        </div>
      <?php endif; ?>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/utilisateurs')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : "Creer l'utilisateur" ?></button>
    </div>
  </form>
</div>
