<?php
$valeur = static fn (string $champ): string => e((string) ($donnees[$champ] ?? ''));
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">
    Patient : <?= e($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']) ?>.
    Saisie des constantes et observations uniquement (RCS-005) - le diagnostic et le traitement restent reserves au professionnel habilite.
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

  <form method="post" action="<?= e(url('/consultations/' . $consultation['id'] . '/constantes')) ?>" class="form-sges sges-card">
    <div class="sges-card-body">
      <?= csrf_field() ?>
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
          <div class="col-6 col-md-4">
            <label class="sges-label" for="<?= e($champ) ?>"><?= e($libelle) ?></label>
            <input type="text" class="sges-input <?= isset($erreurs[$champ]) ? 'is-invalid' : '' ?>"
                   id="<?= e($champ) ?>" name="<?= e($champ) ?>" value="<?= $valeur($champ) ?>" placeholder="<?= e($placeholder) ?>">
            <?php if (isset($erreurs[$champ])): ?><div class="invalid-feedback"><?= e($erreurs[$champ]) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <div class="col-12">
          <label class="sges-label" for="observations">Observations</label>
          <textarea class="sges-input" id="observations" name="observations" rows="3"><?= $valeur('observations') ?></textarea>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/consultations/' . $consultation['id'])) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary">Enregistrer les constantes</button>
    </div>
  </form>
</div>
