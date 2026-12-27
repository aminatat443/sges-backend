<?php
$estModification = isset($vaccination['id']);
$actionUrl = $estModification
    ? url('/patients/' . $patient['id'] . '/vaccinations/' . $vaccination['id'])
    : url('/patients/' . $patient['id'] . '/vaccinations');
$valeurChamp = static fn (string $champ): string => e($vaccination[$champ] ?? '');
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
        <div class="col-12 col-md-4">
          <label class="sges-label" for="type_vaccination">Type *</label>
          <select class="sges-select <?= isset($erreurs['type_vaccination']) ? 'is-invalid' : '' ?>" id="type_vaccination" name="type_vaccination" required>
            <?php foreach (['pev' => 'PEV', 'voyage' => 'Voyage', 'professionnelle' => 'Professionnelle', 'personnalisee' => 'Personnalisee'] as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($vaccination['type_vaccination'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-8">
          <label class="sges-label" for="vaccin">Nom du vaccin *</label>
          <input type="text" class="sges-input <?= isset($erreurs['vaccin']) ? 'is-invalid' : '' ?>"
                 id="vaccin" name="vaccin" value="<?= $valeurChamp('vaccin') ?>" required>
          <?php if (isset($erreurs['vaccin'])): ?><div class="invalid-feedback"><?= e($erreurs['vaccin']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="dose">Dose *</label>
          <input type="text" class="sges-input <?= isset($erreurs['dose']) ? 'is-invalid' : '' ?>"
                 id="dose" name="dose" value="<?= $valeurChamp('dose') ?>" placeholder="ex. 0.5 mL" required>
          <?php if (isset($erreurs['dose'])): ?><div class="invalid-feedback"><?= e($erreurs['dose']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-2">
          <label class="sges-label" for="numero_dose">N° de dose</label>
          <input type="number" min="1" class="sges-input" id="numero_dose" name="numero_dose" value="<?= $valeurChamp('numero_dose') ?>">
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="date_administration">Date *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_administration']) ? 'is-invalid' : '' ?>"
                 id="date_administration" name="date_administration" value="<?= $valeurChamp('date_administration') ?>" required>
          <?php if (isset($erreurs['date_administration'])): ?><div class="invalid-feedback"><?= e($erreurs['date_administration']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="heure">Heure</label>
          <input type="time" class="sges-input" id="heure" name="heure" value="<?= $valeurChamp('heure') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="professionnel_id">Professionnel vaccinateur *</label>
          <select class="sges-select <?= isset($erreurs['professionnel_id']) ? 'is-invalid' : '' ?>" id="professionnel_id" name="professionnel_id" required>
            <option value="">-- Selectionner --</option>
            <?php foreach ($professionnels as $professionnel): ?>
              <option value="<?= e((string) $professionnel['id']) ?>" <?= (string) ($vaccination['professionnel_id'] ?? '') === (string) $professionnel['id'] ? 'selected' : '' ?>>
                <?= e($professionnel['prenom'] . ' ' . $professionnel['nom'] . ' (' . str_replace('_', ' ', $professionnel['role_nom']) . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['professionnel_id'])): ?><div class="invalid-feedback"><?= e($erreurs['professionnel_id']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="numero_lot">Numero de lot *</label>
          <input type="text" class="sges-input <?= isset($erreurs['numero_lot']) ? 'is-invalid' : '' ?>"
                 id="numero_lot" name="numero_lot" value="<?= $valeurChamp('numero_lot') ?>" required>
          <?php if (isset($erreurs['numero_lot'])): ?><div class="invalid-feedback"><?= e($erreurs['numero_lot']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="fabricant">Fabricant</label>
          <input type="text" class="sges-input" id="fabricant" name="fabricant" value="<?= $valeurChamp('fabricant') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="date_expiration_lot">Date d'expiration du lot</label>
          <input type="date" class="sges-input" id="date_expiration_lot" name="date_expiration_lot" value="<?= $valeurChamp('date_expiration_lot') ?>">
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="voie_administration">Voie d'administration</label>
          <select class="sges-select" id="voie_administration" name="voie_administration">
            <option value="">-- Non precisee --</option>
            <?php foreach (['intramusculaire', 'sous_cutanee', 'intradermique', 'orale', 'intranasale', 'autre'] as $voie): ?>
              <option value="<?= e($voie) ?>" <?= ($vaccination['voie_administration'] ?? '') === $voie ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($voie))) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12 col-md-6">
          <label class="sges-label" for="site_injection">Site d'injection</label>
          <input type="text" class="sges-input" id="site_injection" name="site_injection" value="<?= $valeurChamp('site_injection') ?>" placeholder="ex. Bras droit">
        </div>

        <div class="col-12">
          <label class="sges-label" for="observations">Observations</label>
          <textarea class="sges-input" id="observations" name="observations" rows="2"><?= $valeurChamp('observations') ?></textarea>
        </div>

        <div class="col-12">
          <label class="sges-label" for="effets_secondaires">Effets secondaires</label>
          <textarea class="sges-input" id="effets_secondaires" name="effets_secondaires" rows="2"><?= $valeurChamp('effets_secondaires') ?></textarea>
        </div>

        <?php if ($estModification): ?>
          <div class="col-12 col-md-4">
            <div class="text-secondary text-small">Statut</div>
            <div><?= e(str_replace('_', ' ', $vaccination['statut'])) ?> <span class="text-secondary text-small">(modifiable depuis la liste)</span></div>
          </div>
        <?php else: ?>
          <div class="col-12 col-md-4">
            <label class="sges-label" for="statut">Statut *</label>
            <select class="sges-select <?= isset($erreurs['statut']) ? 'is-invalid' : '' ?>" id="statut" name="statut" required>
              <?php foreach (['planifiee', 'administree', 'reportee', 'annulee', 'incident_vaccinal'] as $statut): ?>
                <option value="<?= e($statut) ?>" <?= ($vaccination['statut'] ?? 'planifiee') === $statut ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($statut))) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['statut'])): ?><div class="invalid-feedback"><?= e($erreurs['statut']) ?></div><?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/vaccinations')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : 'Creer la vaccination' ?></button>
    </div>
  </form>
</div>
