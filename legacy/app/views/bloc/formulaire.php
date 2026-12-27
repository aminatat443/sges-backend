<?php
$enEdition = ($operation ?? null) !== null;
$action = $enEdition ? url('/bloc/' . $operation['id']) : url('/bloc');

// Valeurs par defaut : soit reprise du POST (date/heure), soit decomposition de date_prevue.
$dateDefaut = $donnees['date'] ?? (!empty($donnees['date_prevue']) ? substr((string) $donnees['date_prevue'], 0, 10) : date('Y-m-d'));
$heureDefaut = $donnees['heure'] ?? (!empty($donnees['date_prevue']) ? substr((string) $donnees['date_prevue'], 11, 5) : '08:00');
$val = static fn (string $champ, $defaut = '') => e((string) ($donnees[$champ] ?? $defaut));
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/bloc')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Retour au bloc operatoire</a>
  <div class="sges-page-entete">
    <div><h1><?= e($titre) ?></h1></div>
  </div>

  <form method="post" action="<?= e($action) ?>" class="sges-card">
    <?= csrf_field() ?>
    <div class="sges-card-body">
      <div class="row g-3">
        <?php
        $patientSelId = (int) ($donnees['patient_id'] ?? 0);
        $patientSelLabel = '';
        foreach ($patients as $p) {
            if ((int) $p['id'] === $patientSelId) {
                $ddnSel = !empty($p['date_naissance']) ? ' ' . date('d/m/Y', strtotime((string) $p['date_naissance'])) : '';
                $patientSelLabel = $p['prenom'] . ' ' . $p['nom'] . $ddnSel . ' (' . ($p['numero_patient'] ?? '-') . ')';
            }
        }
        $chirSelId = (int) ($donnees['chirurgien_id'] ?? 0);
        $chirSelLabel = '';
        foreach ($chirurgiens as $c) {
            if ((int) $c['id'] === $chirSelId) {
                $chirSelLabel = 'Dr ' . $c['prenom'] . ' ' . $c['nom'];
            }
        }
        ?>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="patient_recherche">Patient <span class="text-danger">*</span></label>
          <div class="sges-combo" data-combo>
            <input type="hidden" name="patient_id" value="<?= e((string) ($patientSelId ?: '')) ?>">
            <input type="text" id="patient_recherche" class="sges-input sges-combo-input" autocomplete="off"
                   placeholder="Rechercher : nom, date de naissance, numero..." value="<?= e($patientSelLabel) ?>">
            <div class="sges-combo-liste" hidden>
              <?php foreach ($patients as $p): ?>
                <?php $ddn = !empty($p['date_naissance']) ? date('d/m/Y', strtotime((string) $p['date_naissance'])) : ''; ?>
                <div class="sges-combo-option" data-value="<?= e((string) $p['id']) ?>" data-label="<?= e($p['prenom'] . ' ' . $p['nom'] . ' ' . $ddn . ' (' . ($p['numero_patient'] ?? '-') . ')') ?>">
                  <?= e($p['prenom'] . ' ' . $p['nom']) ?> <span class="text-secondary text-small">(<?= e($p['numero_patient'] ?? '-') ?><?= $ddn !== '' ? ' &middot; ' . e($ddn) : '' ?>)</span>
                </div>
              <?php endforeach; ?>
              <div class="sges-combo-vide" hidden>Aucun patient trouve</div>
            </div>
          </div>
          <?php if (!empty($erreurs['patient_id'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['patient_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="chirurgien_recherche">Chirurgien</label>
          <div class="sges-combo" data-combo>
            <input type="hidden" name="chirurgien_id" value="<?= e((string) ($chirSelId ?: '')) ?>">
            <input type="text" id="chirurgien_recherche" class="sges-input sges-combo-input" autocomplete="off"
                   placeholder="Rechercher un chirurgien..." value="<?= e($chirSelLabel) ?>">
            <div class="sges-combo-liste" hidden>
              <div class="sges-combo-option" data-value="" data-label="A definir">- A definir -</div>
              <?php foreach ($chirurgiens as $c): ?>
                <div class="sges-combo-option" data-value="<?= e((string) $c['id']) ?>" data-label="Dr <?= e($c['prenom'] . ' ' . $c['nom']) ?>">Dr <?= e($c['prenom'] . ' ' . $c['nom']) ?></div>
              <?php endforeach; ?>
              <div class="sges-combo-vide" hidden>Aucun chirurgien trouve</div>
            </div>
          </div>
        </div>
        <div class="col-12 col-md-8">
          <label class="sges-label" for="intervention">Intervention <span class="text-danger">*</span></label>
          <input type="text" class="sges-input" id="intervention" name="intervention" value="<?= $val('intervention') ?>" placeholder="Cesarienne programmee, myomectomie...">
          <?php if (!empty($erreurs['intervention'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['intervention']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-4">
          <label class="sges-label" for="salle">Salle</label>
          <input type="text" class="sges-input" id="salle" name="salle" value="<?= $val('salle') ?>" placeholder="Bloc obstetrical 1">
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="date">Date <span class="text-danger">*</span></label>
          <input type="date" class="sges-input" id="date" name="date" value="<?= e($dateDefaut) ?>">
          <?php if (!empty($erreurs['date'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['date']) ?></div><?php endif; ?>
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="heure">Heure</label>
          <input type="time" class="sges-input" id="heure" name="heure" value="<?= e($heureDefaut) ?>">
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="duree_minutes">Duree (min)</label>
          <input type="number" min="0" step="15" class="sges-input" id="duree_minutes" name="duree_minutes" value="<?= $val('duree_minutes', '60') ?>">
        </div>
        <div class="col-6 col-md-3">
          <label class="sges-label" for="statut">Statut</label>
          <select class="sges-select" id="statut" name="statut">
            <?php foreach ($statuts as $valeur => $libelle): ?>
              <option value="<?= e($valeur) ?>" <?= ($donnees['statut'] ?? 'planifie') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
    <div class="sges-card-footer d-flex gap-2 justify-content-end">
      <a href="<?= e(url('/bloc')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?><?= $enEdition ? 'Enregistrer' : 'Planifier l\'intervention' ?></button>
    </div>
  </form>
</div>
