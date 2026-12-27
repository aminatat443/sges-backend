<?php
$age = (new DateTime($patient['date_naissance']))->diff(new DateTime())->y;
$libellesGravite = ['faible' => 'secondary', 'moderee' => 'info', 'elevee' => 'warning', 'critique' => 'danger'];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Fiche detaillee</a>

  <div class="sges-page-entete">
    <div class="sges-entete-fiche">
      <span class="sges-avatar-grand"><?= e(strtoupper(mb_substr($patient['prenom'], 0, 1) . mb_substr($patient['nom'], 0, 1))) ?></span>
      <div class="min-w-0">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h1><?= e($patient['prenom'] . ' ' . $patient['nom']) ?></h1>
          <span class="sges-badge sges-badge-primary">Vue 360°</span>
        </div>
        <div class="meta">
          <span><?= e($patient['numero_patient'] ?? 'Sans numero') ?></span>
          <span class="point" aria-hidden="true"></span>
          <span><?= e((string) $age) ?> ans, <?= $patient['sexe'] === 'M' ? 'Masculin' : 'Feminin' ?></span>
          <?php if (($patient['groupe_sanguin'] ?? 'inconnu') !== 'inconnu'): ?>
            <span class="point" aria-hidden="true"></span>
            <span>Groupe <?= e($patient['groupe_sanguin']) ?></span>
          <?php endif; ?>
          <?php if (!empty($patient['telephone'])): ?>
            <span class="point" aria-hidden="true"></span>
            <span><?= e($patient['telephone']) ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/patients/' . $patient['id'] . '/timeline')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('horloge', 16) ?>Timeline Medical complet</a>
    </div>
  </div>

  <?php if ($alertesCritiques !== []): ?>
    <div class="sges-alert sges-alert-danger d-flex gap-2" role="alert">
      <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
      <div><strong>Alertes critiques :</strong> <?= e(implode(' - ', $alertesCritiques)) ?></div>
    </div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-12 col-md-6 col-lg-3">
      <div class="sges-card h-100">
        <div class="sges-card-header">Allergies actives</div>
        <div class="sges-card-body">
          <?php if ($allergiesActives === []): ?>
            <p class="text-secondary mb-0">Aucune.</p>
          <?php else: ?>
            <?php foreach ($allergiesActives as $allergie): ?>
              <p class="mb-1">
                <span class="badge text-bg-<?= e($libellesGravite[$allergie['niveau_gravite']] ?? 'secondary') ?>"><?= e($allergie['niveau_gravite']) ?></span>
                <?= e($allergie['nom_allergene']) ?>
              </p>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
      <div class="sges-card h-100">
        <div class="sges-card-header">Pathologies chroniques</div>
        <div class="sges-card-body">
          <?php if ($pathologiesChroniques === []): ?>
            <p class="text-secondary mb-0">Aucune.</p>
          <?php else: ?>
            <?php foreach ($pathologiesChroniques as $antecedent): ?>
              <p class="mb-1"><?= e($antecedent['libelle']) ?></p>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
      <div class="sges-card h-100">
        <div class="sges-card-header">Assurance principale</div>
        <div class="sges-card-body">
          <?php if ($assurancePrincipale === null): ?>
            <p class="text-secondary mb-0">Aucune assurance principale.</p>
          <?php else: ?>
            <p class="mb-1"><strong><?= e($assurancePrincipale['compagnie']) ?></strong></p>
            <p class="mb-1"><?= e(str_replace('_', ' ', $assurancePrincipale['statut'])) ?></p>
            <p class="mb-0 text-secondary text-small">Jusqu'au <?= e($assurancePrincipale['date_fin']) ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6 col-lg-3">
      <div class="sges-card h-100">
        <div class="sges-card-header">Documents recents</div>
        <div class="sges-card-body">
          <?php if ($documentsRecents === []): ?>
            <p class="text-secondary mb-0">Aucun document.</p>
          <?php else: ?>
            <?php foreach ($documentsRecents as $document): ?>
              <p class="mb-1"><?= e($document['titre']) ?></p>
            <?php endforeach; ?>
            <a href="<?= e(url('/patients/' . $patient['id'] . '/documents')) ?>" class="text-small">Voir tous les documents</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-card mt-3">
    <div class="sges-card-header d-flex justify-content-between align-items-center">
      <span>Timeline Medical (apercu)</span>
      <a href="<?= e(url('/patients/' . $patient['id'] . '/timeline')) ?>" class="sges-btn sges-btn-sm sges-btn-secondary">Voir tout</a>
    </div>
    <div class="sges-card-body">
      <?php if ($timelineApercu === []): ?>
        <p class="text-secondary mb-0">Aucun evenement.</p>
      <?php else: ?>
        <?php foreach ($timelineApercu as $evenement): ?>
          <p class="mb-2">
            <span class="badge text-bg-<?= e($evenement['couleur']) ?>"><?= e($evenement['date']) ?></span>
            <?php if ($evenement['lien'] !== null): ?>
              <a href="<?= e(url($evenement['lien'])) ?>"><?= e($evenement['titre']) ?></a>
            <?php else: ?>
              <?= e($evenement['titre']) ?>
            <?php endif; ?>
          </p>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
