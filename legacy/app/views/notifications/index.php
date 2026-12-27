<?php
$iconesType = [
    'transfert' => 'transfert',
    'rendez_vous' => 'calendrier',
    'liste_attente' => 'liste',
    'securite' => 'bouclier',
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone orange"><?= sges_icone('cloche', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Notifications internes : transferts, rappels et evenements de votre etablissement.</p>
      </div>
    </div>
  </div>

  <div class="sges-card">
    <?php if ($notifications === []): ?>
      <div class="sges-vide">
        <?= sges_icone('cloche', 36) ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Aucune notification</h4>
        <p class="mb-0">Vous serez notifie ici des evenements qui vous concernent.</p>
      </div>
    <?php else: ?>
      <?php foreach ($notifications as $notification): ?>
        <?php $nonLue = $notification['statut'] === 'non_lu'; ?>
        <div class="sges-liste-item">
          <span class="sges-stat-icone <?= $nonLue ? '' : 'sges-icone-neutre' ?>" style="width:38px;height:38px;<?= $nonLue ? '' : 'background:var(--sges-gray-100);color:var(--sges-gray-500);' ?>">
            <?= sges_icone($iconesType[$notification['type']] ?? 'cloche', 17) ?>
          </span>
          <div class="min-w-0">
            <div class="titre">
              <?= e($notification['titre']) ?>
              <?php if ($nonLue): ?><span class="sges-badge sges-badge-primary ms-1">Nouveau</span><?php endif; ?>
            </div>
            <?php if (!empty($notification['message'])): ?>
              <div class="description"><?= e($notification['message']) ?></div>
            <?php endif; ?>
          </div>
          <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
            <span class="date"><?= e(date('d/m/Y H:i', strtotime($notification['created_at']))) ?></span>
            <?php if (!empty($notification['lien'])): ?>
              <form method="post" action="<?= e(url('/notifications/' . $notification['id'] . '/lire')) ?>" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="lien" value="<?= e((string) $notification['lien']) ?>">
                <button type="submit" class="sges-btn sges-btn-secondary" style="padding:6px 12px;">Voir<?= sges_icone('chevron-droite', 14) ?></button>
              </form>
            <?php elseif ($nonLue): ?>
              <form method="post" action="<?= e(url('/notifications/' . $notification['id'] . '/lire')) ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="sges-btn-icone primaire" title="Marquer comme lu" aria-label="Marquer comme lu"><?= sges_icone('coche') ?></button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>
