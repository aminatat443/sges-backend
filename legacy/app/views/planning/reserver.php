<?php
$nomPro = trim(($ressource['professionnel_prenom'] ?? '') . ' ' . ($ressource['professionnel_nom'] ?? ''));
$nomPro = $nomPro !== '' ? $nomPro : (string) ($ressource['nom'] ?? 'Professionnel');
$dateRdv = (string) ($donnees['date_rdv'] ?? '');
$heureRdv = substr((string) ($donnees['heure_rdv'] ?? ''), 0, 5);
$dateLisible = $dateRdv !== '' ? date('d/m/Y', strtotime($dateRdv)) : '';
$typeReservation = ($donnees['type_reservation'] ?? 'rdv') === 'consultation' ? 'consultation' : 'rdv';
$motifActuel = (string) ($donnees['motif'] ?? '');

// Selection patient courante (preservee apres erreur).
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
<a href="<?= e(url('/planning?ressource=' . (int) $ressource['id'] . '&semaine=' . e($dateRdv))) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Planning</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('calendrier', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Creneau du <strong><?= e($dateLisible) ?> a <?= e($heureRdv) ?></strong> pour <strong><?= e($nomPro) ?></strong>.</p>
    </div>
  </div>
</div>

<form method="post" action="<?= e(url('/planning/reserver')) ?>" class="sges-card" style="max-width:760px;">
  <?= csrf_field() ?>
  <input type="hidden" name="ressource_id" value="<?= e((string) $ressource['id']) ?>">
  <input type="hidden" name="date_rdv" value="<?= e($dateRdv) ?>">
  <input type="hidden" name="heure_rdv" value="<?= e($heureRdv) ?>">
  <div class="sges-card-body">

    <div class="mb-3">
      <label class="sges-label">Type</label>
      <div class="d-flex gap-2 flex-wrap">
        <label class="sges-choix-service"><input type="radio" name="type_reservation" value="rdv" <?= $typeReservation !== 'consultation' ? 'checked' : '' ?>><span>Rendez-vous</span></label>
        <label class="sges-choix-service"><input type="radio" name="type_reservation" value="consultation" <?= $typeReservation === 'consultation' ? 'checked' : '' ?>><span>Consultation</span></label>
      </div>
    </div>

    <div class="mb-3">
      <label class="sges-label" for="patient_recherche">Patiente</label>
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

    <div class="mb-3">
      <label class="sges-label" for="motif">Type de consultation</label>
      <select class="sges-select <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif">
        <option value="">Selectionner...</option>
        <?php foreach ($services as $service): ?>
          <?php $libelleService = 'Consultation ' . $service; ?>
          <option value="<?= e($libelleService) ?>" <?= $motifActuel === $libelleService ? 'selected' : '' ?>><?= e($libelleService) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['motif']) ?></div><?php endif; ?>
    </div>

    <?php foreach (['professionnel_ressource_id', 'heure_rdv', 'date_rdv', 'creneau'] as $cle): ?>
      <?php if (isset($erreurs[$cle])): ?><div class="sges-alert sges-alert-danger mb-2"><?= e($erreurs[$cle]) ?></div><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="card-footer d-flex justify-content-end gap-2">
    <a href="<?= e(url('/planning?ressource=' . (int) $ressource['id'] . '&semaine=' . e($dateRdv))) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Placer sur le creneau</button>
  </div>
</form>
