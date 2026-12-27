<?php
$iconeType = static function (string $type): string {
    return match ($type) {
        'rappel_rdv' => 'calendrier',
        'rappel_consultation' => 'stethoscope',
        'rappel_examen' => 'presse-papiers',
        default => 'cloche',
    };
};
$nonLues = array_filter($notifications ?? [], static fn (array $n): bool => $n['statut'] === 'non_lu');
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('cloche', 24) ?></span>
    <div>
      <h1>Mes notifications</h1>
      <p class="sous-titre">Rappels de vos rendez-vous, consultations et examens a venir.</p>
    </div>
  </div>
  <?php if ($nonLues !== []): ?>
    <div class="actions">
      <form method="post" action="<?= e(url('/espace/notifications/tout-lire')) ?>" class="m-0">
        <?= csrf_field() ?>
        <button type="submit" class="sges-btn sges-btn-secondary"><?= sges_icone('coche', 16) ?>Tout marquer comme lu</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<div class="sges-card">
  <div class="sges-card-body">
    <?php if (($notifications ?? []) === []): ?>
      <div class="portail-vide">
        <span class="portail-vide-ico"><?= sges_icone('cloche', 30) ?></span>
        <p class="mb-0">Aucune notification pour le moment. Vos rappels de rendez-vous, consultations et examens apparaitront ici.</p>
      </div>
    <?php else: ?>
      <div class="portail-notifs">
        <?php foreach ($notifications as $n): ?>
          <?php $lu = $n['statut'] === 'lu'; ?>
          <form method="post" action="<?= e(url('/espace/notifications/' . (int) $n['id'] . '/lire')) ?>" class="portail-notif <?= $lu ? 'lu' : 'non-lu' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="lien" value="<?= e((string) ($n['lien'] ?? '/espace/notifications')) ?>">
            <button type="submit" class="portail-notif-btn">
              <span class="portail-notif-ico"><?= sges_icone($iconeType((string) $n['type']), 20) ?></span>
              <span class="portail-notif-corps">
                <span class="portail-notif-titre"><?= e((string) $n['titre']) ?><?php if (!$lu): ?><span class="portail-notif-point" aria-label="Non lu"></span><?php endif; ?></span>
                <span class="portail-notif-msg"><?= e((string) $n['message']) ?></span>
                <span class="portail-notif-date"><?= e(date('d/m/Y \a H:i', strtotime((string) $n['created_at']))) ?></span>
              </span>
              <span class="portail-notif-fleche"><?= sges_icone('chevron-droite', 16) ?></span>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
