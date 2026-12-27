<?php $val = static fn (string $c, $d = '') => e((string) ($donnees[$c] ?? $d)); ?>
<div class="container-sges py-4">
  <a href="<?= e(url('/consultations/' . $consultation['id'] . '/examens')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Examens de la consultation</a>
  <div class="sges-page-entete"><div><h1><?= e($titre) ?></h1>
    <p class="sous-titre">Patient : <strong><?= e($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']) ?></strong> (<?= e($consultation['numero_patient'] ?? '-') ?>)</p></div></div>

  <form method="post" action="<?= e(url('/consultations/' . $consultation['id'] . '/examens')) ?>" class="sges-card">
    <?= csrf_field() ?>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12 col-md-5">
          <label class="sges-label" for="type_examen">Type d'examen <span class="text-danger">*</span></label>
          <select class="sges-select" id="type_examen" name="type_examen">
            <option value="">- Choisir -</option>
            <?php foreach ($types as $val2 => $lib): ?>
              <option value="<?= e($val2) ?>" <?= ($donnees['type_examen'] ?? '') === $val2 ? 'selected' : '' ?>><?= e($lib) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($erreurs['type_examen'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['type_examen']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-4">
          <label class="sges-label" for="priorite">Priorite</label>
          <select class="sges-select" id="priorite" name="priorite">
            <option value="normale" <?= ($donnees['priorite'] ?? '') === 'normale' ? 'selected' : '' ?>>Normale</option>
            <option value="urgente" <?= ($donnees['priorite'] ?? '') === 'urgente' ? 'selected' : '' ?>>Urgente</option>
          </select>
        </div>
        <div class="col-12">
          <label class="sges-label" for="indication">Indication clinique <span class="text-danger">*</span></label>
          <input type="text" class="sges-input" id="indication" name="indication" value="<?= $val('indication') ?>" placeholder="Motif de l'examen (ex. suspicion de fracture...)">
          <?php if (!empty($erreurs['indication'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['indication']) ?></div><?php endif; ?>
        </div>
        <div class="col-12">
          <label class="sges-label" for="precisions">Precisions (facultatif)</label>
          <textarea class="sges-input" id="precisions" name="precisions" rows="2"><?= $val('precisions') ?></textarea>
        </div>
      </div>
    </div>
    <div class="sges-card-footer d-flex justify-content-end gap-2">
      <a href="<?= e(url('/consultations/' . $consultation['id'] . '/examens')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
      <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?>Prescrire et envoyer au secretariat</button>
    </div>
  </form>
</div>
