<?php $champ = static fn (?string $v): string => $v !== null && $v !== '' ? nl2br(e($v)) : '<span class="text-secondary">-</span>'; ?>
<div class="container-sges py-4">
  <a href="<?= e(url('/examens/mes-examens')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Retour</a>
  <div class="sges-page-entete">
    <div><h1><?= e($titre) ?></h1></div>
    <div class="actions">
      <a href="<?= e(url('/examens/' . $examen['id'] . '/pdf')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('fichier', 16) ?>Ordonnance PDF</a>
      <?php if (($peutRealiser ?? false) && in_array($examen['statut'], ['planifie', 'en_cours'], true)): ?>
        <a href="<?= e(url('/examens/' . $examen['id'] . '/resultat')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('crayon', 16) ?>Saisir le resultat</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="sges-card mb-3"><div class="sges-card-body">
    <div class="row g-3">
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Type</div><div style="font-weight:600;"><?= e($types[$examen['type_examen']] ?? $examen['type_examen']) ?></div></div>
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Statut</div><div><span class="sges-badge <?= e($classesStatut[$examen['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$examen['statut']] ?? $examen['statut']) ?></span></div></div>
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Priorite</div><div><?= ($examen['priorite'] ?? '') === 'urgente' ? '<span class="sges-badge sges-badge-danger">Urgente</span>' : 'Normale' ?></div></div>
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Service</div><div><?= e($examen['service_nom'] ?? '-') ?></div></div>
      <div class="col-12 col-md-6"><div class="text-secondary text-small">Patient</div><div><?= e($examen['patient_prenom'] . ' ' . $examen['patient_nom']) ?> (<?= e($examen['numero_patient'] ?? '-') ?>)</div></div>
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Prescripteur</div><div><?= $examen['prescripteur_nom'] ? 'Dr ' . e($examen['prescripteur_prenom'] . ' ' . $examen['prescripteur_nom']) : '-' ?></div></div>
      <div class="col-12 col-md-3"><div class="text-secondary text-small">Prescrit le</div><div><?= e(date('d/m/Y H:i', strtotime($examen['date_prescription']))) ?></div></div>
      <div class="col-12"><div class="text-secondary text-small">Indication clinique</div><div><?= $champ($examen['indication']) ?></div></div>
      <?php if (!empty($examen['precisions'])): ?><div class="col-12"><div class="text-secondary text-small">Precisions</div><div><?= $champ($examen['precisions']) ?></div></div><?php endif; ?>
    </div>
  </div></div>

  <div class="sges-card">
    <div class="sges-card-header">Resultat</div>
    <div class="sges-card-body">
      <?php if ($examen['statut'] === 'resultat_disponible'): ?>
        <div class="row g-3">
          <div class="col-12 col-md-6"><div class="text-secondary text-small">Realise par</div><div><?= $examen['realisateur_nom'] ? e($examen['realisateur_prenom'] . ' ' . $examen['realisateur_nom']) : '-' ?></div></div>
          <div class="col-12 col-md-6"><div class="text-secondary text-small">Date du resultat</div><div><?= !empty($examen['date_resultat']) ? e(date('d/m/Y H:i', strtotime($examen['date_resultat']))) : '-' ?></div></div>
          <div class="col-12"><div class="text-secondary text-small">Conclusion</div><div style="font-weight:600;"><?= $champ($examen['resultat_conclusion']) ?></div></div>
          <div class="col-12"><div class="text-secondary text-small">Detail</div><div><?= $champ($examen['resultat_detail']) ?></div></div>
        </div>
      <?php else: ?>
        <div class="sges-vide"><?= sges_icone('horloge', 30) ?><p class="mb-0 mt-2">Resultat non encore disponible (<?= e($statuts[$examen['statut']] ?? $examen['statut']) ?>).</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>
