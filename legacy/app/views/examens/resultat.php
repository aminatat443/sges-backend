<?php
$modele = $modeles[$examen['type_examen']] ?? '';
$val = static fn (string $c, $d = '') => e((string) ($donnees[$c] ?? $d));
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/examens/travail')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Retour a la liste de travail</a>
  <div class="sges-page-entete"><div><h1><?= e($titre) ?></h1>
    <p class="sous-titre"><?= e($types[$examen['type_examen']] ?? $examen['type_examen']) ?> — <strong><?= e($examen['patient_prenom'] . ' ' . $examen['patient_nom']) ?></strong> (<?= e($examen['numero_patient'] ?? '-') ?>)</p></div></div>

  <div class="sges-card mb-3"><div class="sges-card-body">
    <div class="row g-3">
      <div class="col-12 col-md-6"><div class="text-secondary text-small">Indication clinique</div><div><?= e($examen['indication'] ?? '-') ?></div></div>
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Prescripteur</div><div><?= $examen['prescripteur_nom'] ? 'Dr ' . e($examen['prescripteur_prenom'] . ' ' . $examen['prescripteur_nom']) : '-' ?></div></div>
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Service</div><div><?= e($examen['service_nom'] ?? '-') ?></div></div>
    </div>
  </div></div>

  <form method="post" action="<?= e(url('/examens/' . $examen['id'] . '/resultat')) ?>" class="sges-card">
    <?= csrf_field() ?>
    <div class="sges-card-body">
      <div class="mb-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
          <label class="sges-label mb-0" for="conclusion">Conclusion / compte-rendu <span class="text-danger">*</span></label>
          <?php if ($modele !== ''): ?>
            <button type="button" class="sges-btn sges-btn-sm sges-btn-doux" id="btn-modele"><?= sges_icone('presse-papiers', 14) ?>Inserer un resultat type (simulation)</button>
          <?php endif; ?>
        </div>
        <textarea class="sges-input" id="conclusion" name="conclusion" rows="4" placeholder="Conclusion de l'examen..."><?= $val('conclusion') ?></textarea>
        <?php if (!empty($erreurs['conclusion'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['conclusion']) ?></div><?php endif; ?>
      </div>
      <div class="mb-0">
        <label class="sges-label" for="detail">Detail / observations (facultatif)</label>
        <textarea class="sges-input" id="detail" name="detail" rows="3"><?= $val('detail') ?></textarea>
      </div>
    </div>
    <div class="sges-card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/examens/travail')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?>Valider et notifier le medecin</button>
    </div>
  </form>
</div>

<script>
  (function () {
    var btn = document.getElementById('btn-modele');
    if (!btn) { return; }
    btn.addEventListener('click', function () {
      var ta = document.getElementById('conclusion');
      if (ta.value.trim() === '') { ta.value = <?= json_encode($modele) ?>; ta.focus(); }
    });
  })();
</script>
