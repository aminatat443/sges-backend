<?php
$estModification = isset($assurance['id']);
$actionUrl = $estModification
    ? url('/patients/' . $patient['id'] . '/assurances/' . $assurance['id'])
    : url('/patients/' . $patient['id'] . '/assurances');
$valeurChamp = static fn (string $champ): string => e($assurance[$champ] ?? '');
$estPrincipale = !empty($assurance['principale']);
$autorisationRequise = !empty($assurance['autorisation_requise']);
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
          <label class="sges-label" for="type_couverture">Type de couverture *</label>
          <select class="sges-select <?= isset($erreurs['type_couverture']) ? 'is-invalid' : '' ?>" id="type_couverture" name="type_couverture" required>
            <?php foreach (['assurance_privee', 'mutuelle', 'ipm', 'cmu', 'convention_entreprise', 'gratuite', 'paiement_personnel'] as $type): ?>
              <option value="<?= e($type) ?>" <?= ($assurance['type_couverture'] ?? '') === $type ? 'selected' : '' ?>><?= e(str_replace('_', ' ', ucfirst($type))) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['type_couverture'])): ?><div class="invalid-feedback"><?= e($erreurs['type_couverture']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="compagnie">Compagnie *</label>
          <input type="text" class="sges-input <?= isset($erreurs['compagnie']) ? 'is-invalid' : '' ?>"
                 id="compagnie" name="compagnie" value="<?= $valeurChamp('compagnie') ?>" required>
          <?php if (isset($erreurs['compagnie'])): ?><div class="invalid-feedback"><?= e($erreurs['compagnie']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="numero_assure">Numero d'assure *</label>
          <input type="text" class="sges-input <?= isset($erreurs['numero_assure']) ? 'is-invalid' : '' ?>"
                 id="numero_assure" name="numero_assure" value="<?= $valeurChamp('numero_assure') ?>" required>
          <?php if (isset($erreurs['numero_assure'])): ?><div class="invalid-feedback"><?= e($erreurs['numero_assure']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="numero_adherent">Numero d'adherent</label>
          <input type="text" class="sges-input" id="numero_adherent" name="numero_adherent" value="<?= $valeurChamp('numero_adherent') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="numero_police">Numero de police</label>
          <input type="text" class="sges-input" id="numero_police" name="numero_police" value="<?= $valeurChamp('numero_police') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="titulaire">Titulaire (si different du patient)</label>
          <input type="text" class="sges-input" id="titulaire" name="titulaire" value="<?= $valeurChamp('titulaire') ?>">
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="date_debut">Date de debut *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_debut']) ? 'is-invalid' : '' ?>"
                 id="date_debut" name="date_debut" value="<?= $valeurChamp('date_debut') ?>" required>
          <?php if (isset($erreurs['date_debut'])): ?><div class="invalid-feedback"><?= e($erreurs['date_debut']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="date_fin">Date de fin *</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_fin']) ? 'is-invalid' : '' ?>"
                 id="date_fin" name="date_fin" value="<?= $valeurChamp('date_fin') ?>" required>
          <?php if (isset($erreurs['date_fin'])): ?><div class="invalid-feedback"><?= e($erreurs['date_fin']) ?></div><?php endif; ?>
        </div>

        <?php if ($estModification): ?>
          <div class="col-12 col-md-3">
            <div class="text-secondary text-small">Statut</div>
            <div><?= e(str_replace('_', ' ', $assurance['statut'])) ?> <span class="text-secondary text-small">(modifiable depuis la liste)</span></div>
          </div>
        <?php endif; ?>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="pourcentage_couverture">Pourcentage de couverture</label>
          <input type="number" min="0" max="100" class="sges-input <?= isset($erreurs['pourcentage_couverture']) ? 'is-invalid' : '' ?>"
                 id="pourcentage_couverture" name="pourcentage_couverture" value="<?= $valeurChamp('pourcentage_couverture') ?>">
          <?php if (isset($erreurs['pourcentage_couverture'])): ?><div class="invalid-feedback"><?= e($erreurs['pourcentage_couverture']) ?></div><?php endif; ?>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="plafond_annuel">Plafond annuel (FCFA)</label>
          <input type="number" step="0.01" class="sges-input" id="plafond_annuel" name="plafond_annuel" value="<?= $valeurChamp('plafond_annuel') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="plafond_restant">Plafond restant (FCFA)</label>
          <input type="number" step="0.01" class="sges-input" id="plafond_restant" name="plafond_restant" value="<?= $valeurChamp('plafond_restant') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="franchise">Franchise (FCFA)</label>
          <input type="number" step="0.01" class="sges-input" id="franchise" name="franchise" value="<?= $valeurChamp('franchise') ?>">
        </div>

        <div class="col-12">
          <label class="sges-label" for="conditions_particulieres">Conditions particulieres</label>
          <textarea class="sges-input" id="conditions_particulieres" name="conditions_particulieres" rows="2"><?= $valeurChamp('conditions_particulieres') ?></textarea>
        </div>

        <div class="col-12">
          <label class="sges-label" for="commentaires">Commentaires</label>
          <textarea class="sges-input" id="commentaires" name="commentaires" rows="2"><?= $valeurChamp('commentaires') ?></textarea>
        </div>

        <div class="col-12">
          <hr>
          <h2 class="h6">Organisme payeur</h2>
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="nom_organisme">Nom de l'organisme</label>
          <input type="text" class="sges-input" id="nom_organisme" name="nom_organisme" value="<?= $valeurChamp('nom_organisme') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="telephone_organisme">Telephone</label>
          <input type="text" class="sges-input" id="telephone_organisme" name="telephone_organisme" value="<?= $valeurChamp('telephone_organisme') ?>">
        </div>

        <div class="col-12 col-md-4">
          <label class="sges-label" for="email_organisme">Email</label>
          <input type="email" class="sges-input <?= isset($erreurs['email_organisme']) ? 'is-invalid' : '' ?>"
                 id="email_organisme" name="email_organisme" value="<?= $valeurChamp('email_organisme') ?>">
          <?php if (isset($erreurs['email_organisme'])): ?><div class="invalid-feedback"><?= e($erreurs['email_organisme']) ?></div><?php endif; ?>
        </div>

        <div class="col-12">
          <hr>
          <h2 class="h6">Autorisation prealable</h2>
        </div>

        <div class="col-12">
          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="autorisation_requise" name="autorisation_requise" value="1" <?= $autorisationRequise ? 'checked' : '' ?>>
            <label class="form-check-label" for="autorisation_requise">Autorisation prealable requise</label>
          </div>
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="autorisation_numero">Numero d'autorisation</label>
          <input type="text" class="sges-input" id="autorisation_numero" name="autorisation_numero" value="<?= $valeurChamp('autorisation_numero') ?>">
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="autorisation_date">Date</label>
          <input type="date" class="sges-input" id="autorisation_date" name="autorisation_date" value="<?= $valeurChamp('autorisation_date') ?>">
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="autorisation_validite">Validite jusqu'au</label>
          <input type="date" class="sges-input" id="autorisation_validite" name="autorisation_validite" value="<?= $valeurChamp('autorisation_validite') ?>">
        </div>

        <div class="col-12 col-md-3">
          <label class="sges-label" for="autorisation_montant">Montant autorise (FCFA)</label>
          <input type="number" step="0.01" class="sges-input" id="autorisation_montant" name="autorisation_montant" value="<?= $valeurChamp('autorisation_montant') ?>">
        </div>

        <div class="col-12">
          <div class="form-check">
            <input type="checkbox" class="form-check-input" id="principale" name="principale" value="1" <?= $estPrincipale ? 'checked' : '' ?>>
            <label class="form-check-label" for="principale">Definir comme assurance principale</label>
          </div>
        </div>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/assurances')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= $estModification ? 'Enregistrer les modifications' : 'Creer l\'assurance' ?></button>
    </div>
  </form>
</div>
