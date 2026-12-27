<?php
$estModification = isset($patient['id']);
$actionUrl = $estModification ? url('/patients/' . $patient['id']) : url('/patients');
$valeurChamp = static fn (string $champ): string => e($patient[$champ] ?? '');
$classeChamp = static fn (string $champ, string $base): string => $base . (isset($erreurs[$champ]) ? ' is-invalid' : '');
?>
<a href="<?= e(url('/patients')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Patients</a>

<div class="sges-page-entete">
  <div>
    <h1><?= e($titre) ?></h1>
    <p class="sous-titre">
      <?= $estModification
          ? 'Mettez a jour les informations administratives du dossier patient.'
          : 'La recherche anti-doublon est effectuee automatiquement a l\'enregistrement.' ?>
    </p>
  </div>
</div>

<?php if ($doublons !== []): ?>
  <div class="sges-alert sges-alert-warning d-flex gap-2 mb-4" style="max-width: 860px;">
    <span class="mt-1 flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
    <div>
      <strong>Un patient similaire existe deja.</strong>
      <ul class="mb-2 mt-1">
        <?php foreach ($doublons as $doublon): ?>
          <li>
            <?= e($doublon['prenom'] . ' ' . $doublon['nom']) ?> - <?= e($doublon['date_naissance']) ?>
            (<?= e($doublon['numero_patient'] ?? 'sans numero') ?>)
            - <a href="<?= e(url('/patients/' . $doublon['id'])) ?>">Ouvrir son dossier</a>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="mb-0">Vous pouvez ouvrir le dossier existant ci-dessus, ou continuer malgre tout pour creer un nouveau patient distinct.</p>
    </div>
  </div>
<?php endif; ?>

<form method="post" action="<?= e($actionUrl) ?>" class="form-sges">
  <?= csrf_field() ?>
  <?php if ($doublons !== []): ?>
    <input type="hidden" name="forcer_creation" value="1">
  <?php endif; ?>

  <div class="sges-card mb-4">
    <div class="sges-card-header">Identite</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6">
          <label class="sges-label" for="prenom">Prenom *</label>
          <input type="text" class="<?= $classeChamp('prenom', 'sges-input') ?>"
                 id="prenom" name="prenom" value="<?= $valeurChamp('prenom') ?>" required>
          <?php if (isset($erreurs['prenom'])): ?><div class="invalid-feedback"><?= e($erreurs['prenom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="nom">Nom *</label>
          <input type="text" class="<?= $classeChamp('nom', 'sges-input') ?>"
                 id="nom" name="nom" value="<?= $valeurChamp('nom') ?>" required>
          <?php if (isset($erreurs['nom'])): ?><div class="invalid-feedback"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="date_naissance">Date de naissance *</label>
          <input type="date" class="<?= $classeChamp('date_naissance', 'sges-input') ?>"
                 id="date_naissance" name="date_naissance" value="<?= $valeurChamp('date_naissance') ?>" required>
          <?php if (isset($erreurs['date_naissance'])): ?><div class="invalid-feedback"><?= e($erreurs['date_naissance']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="sexe">Sexe *</label>
          <select class="<?= $classeChamp('sexe', 'sges-select') ?>" id="sexe" name="sexe" required>
            <option value="">Selectionner...</option>
            <option value="M" <?= ($patient['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>Masculin</option>
            <option value="F" <?= ($patient['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>Feminin</option>
          </select>
          <?php if (isset($erreurs['sexe'])): ?><div class="invalid-feedback"><?= e($erreurs['sexe']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="groupe_sanguin">Groupe sanguin</label>
          <select class="sges-select" id="groupe_sanguin" name="groupe_sanguin">
            <?php foreach (['inconnu', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $groupe): ?>
              <option value="<?= e($groupe) ?>" <?= ($patient['groupe_sanguin'] ?? 'inconnu') === $groupe ? 'selected' : '' ?>>
                <?= e($groupe === 'inconnu' ? 'Inconnu' : $groupe) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-header">Coordonnees</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12">
          <label class="sges-label" for="adresse">Adresse</label>
          <input type="text" class="sges-input" id="adresse" name="adresse" value="<?= $valeurChamp('adresse') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="telephone">Telephone</label>
          <input type="text" class="sges-input" id="telephone" name="telephone" value="<?= $valeurChamp('telephone') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="email">Email</label>
          <input type="email" class="<?= $classeChamp('email', 'sges-input') ?>"
                 id="email" name="email" value="<?= $valeurChamp('email') ?>">
          <?php if (isset($erreurs['email'])): ?><div class="invalid-feedback"><?= e($erreurs['email']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-form-pied">
    <a href="<?= e(url('/patients')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-primary">
      <?= $doublons !== [] ? 'Continuer malgre tout' : ($estModification ? 'Enregistrer les modifications' : 'Creer le patient') ?>
    </button>
  </div>
</form>
