<?php
// Le secretaire ne cree pas de dossier medical : seuls les roles avec patients.create peuvent
// ouvrir une consultation pour une NOUVELLE patiente. Sinon, uniquement une patiente existante.
$peutCreerPatient = \App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'patients', 'create');
$mode = $peutCreerPatient ? ($donnees['mode_patient'] ?? 'existant') : 'existant';
?>
<a href="<?= e(url('/consultations')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Consultations</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('stethoscope', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Le secretariat ouvre la consultation ; le medecin completera le dossier a la consultation.<?php if (!$peutCreerPatient): ?> Si la patiente n'a pas de dossier medical, un medecin doit d'abord le creer.<?php endif; ?></p>
    </div>
  </div>
</div>

<form method="post" action="<?= e(url('/consultations/nouvelle')) ?>" class="sges-card" style="max-width:820px;">
  <?= csrf_field() ?>
  <div class="sges-card-body">
    <?php if ($peutCreerPatient): ?>
    <div class="mb-3">
      <label class="sges-label">Patiente</label>
      <div class="d-flex gap-2 flex-wrap">
        <label class="sges-choix-service"><input type="radio" name="mode_patient" value="existant" <?= $mode !== 'nouveau' ? 'checked' : '' ?> onclick="document.getElementById('bloc-existant').style.display='';document.getElementById('bloc-nouveau').style.display='none';"><span>Patiente existante</span></label>
        <label class="sges-choix-service"><input type="radio" name="mode_patient" value="nouveau" <?= $mode === 'nouveau' ? 'checked' : '' ?> onclick="document.getElementById('bloc-existant').style.display='none';document.getElementById('bloc-nouveau').style.display='';"><span>Nouvelle patiente (sans dossier)</span></label>
      </div>
    </div>
    <?php else: ?>
      <input type="hidden" name="mode_patient" value="existant">
    <?php endif; ?>

    <?php
    // Selection courante (preservee apres une erreur de validation) pour preremplir le combo.
    $patientSelId = (string) ($donnees['patient_id'] ?? '');
    $patientSelLabel = '';
    foreach ($patients as $pp) {
        if ((string) $pp['id'] === $patientSelId && $patientSelId !== '') {
            $ddnSel = !empty($pp['date_naissance']) ? date('d/m/Y', strtotime((string) $pp['date_naissance'])) : '';
            $patientSelLabel = $pp['prenom'] . ' ' . $pp['nom'] . ($ddnSel !== '' ? ' ' . $ddnSel : '') . ($pp['numero_patient'] ? ' (' . $pp['numero_patient'] . ')' : '');
            break;
        }
    }
    ?>
    <div id="bloc-existant" style="<?= $mode === 'nouveau' ? 'display:none;' : '' ?>">
      <div class="mb-3">
        <label class="sges-label" for="patient_recherche">Selectionner la patiente</label>
        <div class="sges-combo" data-combo>
          <input type="hidden" name="patient_id" value="<?= e($patientSelId) ?>">
          <input type="text" id="patient_recherche" class="sges-input sges-combo-input <?= isset($erreurs['patient_id']) ? 'is-invalid' : '' ?>" autocomplete="off"
                 placeholder="Rechercher : nom, date de naissance, numero..." value="<?= e($patientSelLabel) ?>">
          <div class="sges-combo-liste" hidden>
            <?php foreach ($patients as $p): ?>
              <?php $ddn = !empty($p['date_naissance']) ? date('d/m/Y', strtotime((string) $p['date_naissance'])) : ''; ?>
              <div class="sges-combo-option" data-value="<?= e((string) $p['id']) ?>" data-label="<?= e($p['prenom'] . ' ' . $p['nom'] . ' ' . $ddn . ' (' . ($p['numero_patient'] ?? '-') . ')') ?>">
                <?= e($p['prenom'] . ' ' . $p['nom']) ?> <span class="text-secondary text-small">(<?= e($p['numero_patient'] ?? '-') ?><?= $ddn !== '' ? ' &middot; ' . e($ddn) : '' ?>)</span>
              </div>
            <?php endforeach; ?>
            <div class="sges-combo-vide" hidden>Aucune patiente trouvee</div>
          </div>
        </div>
        <?php if (isset($erreurs['patient_id'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['patient_id']) ?></div><?php endif; ?>
      </div>
    </div>

    <div id="bloc-nouveau" style="<?= $mode === 'nouveau' ? '' : 'display:none;' ?>">
      <div class="row g-3 mb-3">
        <div class="col-6">
          <label class="sges-label" for="prenom">Prenom</label>
          <input type="text" class="sges-input <?= isset($erreurs['prenom']) ? 'is-invalid' : '' ?>" id="prenom" name="prenom" value="<?= e((string) ($donnees['prenom'] ?? '')) ?>">
          <?php if (isset($erreurs['prenom'])): ?><div class="invalid-feedback"><?= e($erreurs['prenom']) ?></div><?php endif; ?>
        </div>
        <div class="col-6">
          <label class="sges-label" for="nom">Nom</label>
          <input type="text" class="sges-input <?= isset($erreurs['nom']) ? 'is-invalid' : '' ?>" id="nom" name="nom" value="<?= e((string) ($donnees['nom'] ?? '')) ?>">
          <?php if (isset($erreurs['nom'])): ?><div class="invalid-feedback"><?= e($erreurs['nom']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 col-md-4">
          <label class="sges-label" for="date_naissance">Date de naissance</label>
          <input type="date" class="sges-input <?= isset($erreurs['date_naissance']) ? 'is-invalid' : '' ?>" id="date_naissance" name="date_naissance" value="<?= e((string) ($donnees['date_naissance'] ?? '')) ?>">
          <?php if (isset($erreurs['date_naissance'])): ?><div class="invalid-feedback"><?= e($erreurs['date_naissance']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="sexe">Sexe</label>
          <select class="sges-select <?= isset($erreurs['sexe']) ? 'is-invalid' : '' ?>" id="sexe" name="sexe">
            <option value="">-</option>
            <option value="F" <?= ($donnees['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>Feminin</option>
            <option value="M" <?= ($donnees['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>Masculin</option>
          </select>
          <?php if (isset($erreurs['sexe'])): ?><div class="invalid-feedback"><?= e($erreurs['sexe']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-5">
          <label class="sges-label" for="telephone">Telephone</label>
          <input type="text" class="sges-input" id="telephone" name="telephone" value="<?= e((string) ($donnees['telephone'] ?? '')) ?>">
        </div>
      </div>
    </div>

    <?php
    $medecinSelId = (string) ($donnees['medecin_id'] ?? '');
    $medecinSelLabel = '';
    foreach ($medecins as $mm) {
        if ((string) $mm['id'] === $medecinSelId && $medecinSelId !== '') {
            $medecinSelLabel = 'Dr ' . $mm['prenom'] . ' ' . $mm['nom'];
            break;
        }
    }
    $motifActuel = (string) ($donnees['motif'] ?? '');
    ?>
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label class="sges-label" for="medecin_recherche">Medecin</label>
        <div class="sges-combo" data-combo>
          <input type="hidden" name="medecin_id" value="<?= e($medecinSelId) ?>">
          <input type="text" id="medecin_recherche" class="sges-input sges-combo-input <?= isset($erreurs['medecin_id']) ? 'is-invalid' : '' ?>" autocomplete="off"
                 placeholder="Rechercher un medecin..." value="<?= e($medecinSelLabel) ?>">
          <div class="sges-combo-liste" hidden>
            <?php foreach ($medecins as $m): ?>
              <div class="sges-combo-option" data-value="<?= e((string) $m['id']) ?>" data-label="Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?>">Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></div>
            <?php endforeach; ?>
            <div class="sges-combo-vide" hidden>Aucun medecin trouve</div>
          </div>
        </div>
        <?php if (isset($erreurs['medecin_id'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['medecin_id']) ?></div><?php endif; ?>
      </div>
      <div class="col-12 col-md-6">
        <label class="sges-label" for="motif">Type de consultation</label>
        <select class="sges-select <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif">
          <option value="">Selectionner...</option>
          <?php foreach ($services as $service): ?>
            <?php if (preg_match('/hospitalisation|soins\s*intensif|urgence/i', (string) $service) === 1) { continue; } ?>
            <?php $libelleService = 'Consultation ' . $service; ?>
            <option value="<?= e($libelleService) ?>" <?= $motifActuel === $libelleService ? 'selected' : '' ?>><?= e($libelleService) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['motif']) ?></div><?php endif; ?>
      </div>
    </div>
  </div>
  <div class="card-footer d-flex justify-content-end gap-2">
    <a href="<?= e(url('/consultations')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Creer la consultation</button>
  </div>
</form>
