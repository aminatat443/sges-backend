<?php
$estCorrection = !empty($correction);
$valeur = static fn (string $champ): string => e((string) ($donnees[$champ] ?? ''));
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">
    Patient : <?= e($patient['prenom'] . ' ' . $patient['nom']) ?>
    <?php if ($rdv !== null): ?> - demarree depuis le rendez-vous #<?= e((string) $rdv['id']) ?><?php endif; ?>
  </p>
    </div>
  </div>

  <?php if ($alertes !== []): ?>
    <div class="sges-alert sges-alert-danger">
      <strong>Alertes critiques (3.6.3) :</strong>
      <ul class="mb-0">
        <?php foreach ($alertes as $alerte): ?>
          <li><?= e($alerte) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($estCorrection): ?>
    <div class="sges-alert sges-alert-warning">
      Cette consultation est cloturee : toute correction exige un motif obligatoire et l'etat actuel sera
      conserve dans une version historisee consultable (RCS-003, 3.6.15). Rien n'est ecrase silencieusement.
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e($actionUrl) ?>" class="form-sges">
    <?= csrf_field() ?>

    <?php if ($estCorrection): ?>
      <div class="sges-card mb-3">
        <div class="sges-card-header">Motif de la correction</div>
        <div class="sges-card-body">
          <label class="sges-label" for="motif_correction">Motif obligatoire *</label>
          <textarea class="sges-input <?= isset($erreurs['motif_correction']) ? 'is-invalid' : '' ?>" id="motif_correction" name="motif_correction" rows="2" required><?= $valeur('motif_correction') ?></textarea>
          <?php if (isset($erreurs['motif_correction'])): ?><div class="invalid-feedback"><?= e($erreurs['motif_correction']) ?></div><?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="sges-card mb-3">
      <div class="sges-card-header">Motif et anamnese (3.6.6)</div>
      <div class="sges-card-body">
        <div class="row g-3">
          <div class="col-12 col-md-4">
            <label class="sges-label" for="type_consultation">Type de consultation *</label>
            <select class="sges-select <?= isset($erreurs['type_consultation']) ? 'is-invalid' : '' ?>" id="type_consultation" name="type_consultation" required>
              <option value="">Selectionner...</option>
              <?php foreach ($types as $valeurType => $libelle): ?>
                <option value="<?= e($valeurType) ?>" <?= ($donnees['type_consultation'] ?? '') === $valeurType ? 'selected' : '' ?>><?= e($libelle) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['type_consultation'])): ?><div class="invalid-feedback"><?= e($erreurs['type_consultation']) ?></div><?php endif; ?>
          </div>
          <div class="col-12 col-md-8">
            <label class="sges-label" for="motif">Motif de consultation *</label>
            <textarea class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif" rows="2" required><?= $valeur('motif') ?></textarea>
            <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback"><?= e($erreurs['motif']) ?></div><?php endif; ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="sges-label" for="histoire_maladie">Histoire de la maladie actuelle</label>
            <textarea class="sges-input" id="histoire_maladie" name="histoire_maladie" rows="2"><?= $valeur('histoire_maladie') ?></textarea>
          </div>
          <div class="col-12 col-md-6">
            <label class="sges-label" for="symptomes">Symptomes signales</label>
            <textarea class="sges-input" id="symptomes" name="symptomes" rows="2"><?= $valeur('symptomes') ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="sges-card mb-3">
      <div class="sges-card-header">Constantes medicales (3.6.5) - IMC calcule automatiquement</div>
      <div class="sges-card-body">
        <div class="row g-3">
          <?php
          $constantes = [
              'tension_arterielle' => ['Tension arterielle', 'ex. 120/80'],
              'frequence_cardiaque' => ['Frequence cardiaque (bpm)', ''],
              'temperature' => ['Temperature (°C)', ''],
              'frequence_respiratoire' => ['Frequence respiratoire', ''],
              'saturation_oxygene' => ['Saturation O2 (%)', ''],
              'poids' => ['Poids (kg)', ''],
              'taille' => ['Taille (cm)', ''],
              'glycemie' => ['Glycemie (g/L)', ''],
              'perimetre_cranien' => ['Perimetre cranien (cm)', 'nourrisson'],
          ];
          ?>
          <?php foreach ($constantes as $champ => [$libelle, $placeholder]): ?>
            <div class="col-6 col-md-3">
              <label class="sges-label" for="<?= e($champ) ?>"><?= e($libelle) ?></label>
              <input type="text" class="sges-input <?= isset($erreurs[$champ]) ? 'is-invalid' : '' ?>"
                     id="<?= e($champ) ?>" name="<?= e($champ) ?>" value="<?= $valeur($champ) ?>" placeholder="<?= e($placeholder) ?>">
              <?php if (isset($erreurs[$champ])): ?><div class="invalid-feedback"><?= e($erreurs[$champ]) ?></div><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="sges-card mb-3">
      <div class="sges-card-header">Examen clinique et observations (3.6.7)</div>
      <div class="sges-card-body">
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <label class="sges-label" for="examen_clinique">Examen clinique</label>
            <textarea class="sges-input" id="examen_clinique" name="examen_clinique" rows="3"><?= $valeur('examen_clinique') ?></textarea>
          </div>
          <div class="col-12 col-md-6">
            <label class="sges-label" for="observations">Observations</label>
            <textarea class="sges-input" id="observations" name="observations" rows="3"><?= $valeur('observations') ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="sges-card mb-3">
      <div class="sges-card-header">Diagnostic (3.6.8) et traitement</div>
      <div class="sges-card-body">
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <label class="sges-label" for="diagnostic_principal">Diagnostic principal <span class="text-secondary">(obligatoire pour cloturer, RCS-002)</span></label>
            <input type="text" class="sges-input <?= isset($erreurs['diagnostic_principal']) ? 'is-invalid' : '' ?>"
                   id="diagnostic_principal" name="diagnostic_principal" value="<?= $valeur('diagnostic_principal') ?>">
            <?php if (isset($erreurs['diagnostic_principal'])): ?><div class="invalid-feedback"><?= e($erreurs['diagnostic_principal']) ?></div><?php endif; ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="sges-label" for="certitude_diagnostic">Niveau de certitude</label>
            <select class="sges-select <?= isset($erreurs['certitude_diagnostic']) ? 'is-invalid' : '' ?>" id="certitude_diagnostic" name="certitude_diagnostic">
              <option value="">Non renseigne</option>
              <?php foreach ($certitudes as $valeurCertitude => $libelle): ?>
                <option value="<?= e($valeurCertitude) ?>" <?= ($donnees['certitude_diagnostic'] ?? '') === $valeurCertitude ? 'selected' : '' ?>><?= e($libelle) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (isset($erreurs['certitude_diagnostic'])): ?><div class="invalid-feedback"><?= e($erreurs['certitude_diagnostic']) ?></div><?php endif; ?>
          </div>
          <div class="col-12 col-md-6">
            <label class="sges-label" for="diagnostics_secondaires">Diagnostics secondaires</label>
            <textarea class="sges-input" id="diagnostics_secondaires" name="diagnostics_secondaires" rows="2"><?= $valeur('diagnostics_secondaires') ?></textarea>
          </div>
          <div class="col-12 col-md-6">
            <label class="sges-label" for="traitement">Traitement <span class="text-secondary">(texte libre ; pour une prescription medicamenteuse, creer une prescription depuis la fiche de la consultation)</span></label>
            <textarea class="sges-input" id="traitement" name="traitement" rows="2"><?= $valeur('traitement') ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2">
      <a href="<?= e($consultation !== null ? url('/consultations/' . $consultation['id']) : url('/patients/' . $patient['id'] . '/consultations')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary">
        <?= $estCorrection ? 'Enregistrer la correction' : ($consultation !== null ? 'Enregistrer le brouillon' : 'Demarrer la consultation') ?>
      </button>
    </div>
  </form>
</div>
