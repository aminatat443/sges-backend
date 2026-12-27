<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone violet"><?= sges_icone('calendrier', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Répartissez la capacité quotidienne de chaque service entre les consultations réservables en ligne et celles réservées aux patients qui achètent leur ticket au guichet.</p>
      </div>
    </div>
  </div>

  <?php if (!empty($enregistre)): ?>
    <div class="sges-alert sges-alert-success d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('coche', 18) ?></span><div>Les quotas ont été enregistrés.</div></div>
  <?php endif; ?>

  <div class="sges-alert sges-alert-info d-flex gap-2 mb-4">
    <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
    <div>Quand le quota <strong>en ligne</strong> d'un service est atteint pour un jour, la réservation en ligne de ce jour est bloquée : les places restantes sont réservées au guichet. Les quotas sont quotidiens et s'appliquent à chaque jour d'ouverture.</div>
  </div>

  <div class="sges-card">
    <?php if (($quotas ?? []) === []): ?>
      <div class="sges-vide">
        <?= sges_icone('calendrier', 36) ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun service à quota</h4>
        <p class="mb-0">Les services de consultation en ligne apparaîtront ici.</p>
      </div>
    <?php else: ?>
      <form method="post" action="<?= e(url('/quotas')) ?>">
        <?= csrf_field() ?>
        <div class="table-responsive">
          <table class="sges-table">
            <thead>
              <tr>
                <th>Service</th>
                <th style="width:180px;">Réservables en ligne</th>
                <th style="width:180px;">Réservées au guichet</th>
                <th style="width:140px;">Capacité / jour</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($quotas as $q): ?>
                <?php $total = (int) $q['quota_en_ligne'] + (int) $q['quota_sur_place']; ?>
                <tr>
                  <td>
                    <strong><?= e($q['service_libelle']) ?></strong><br>
                    <span class="text-secondary text-small"><?= e($q['service_slug']) ?></span>
                  </td>
                  <td>
                    <input type="number" min="0" step="1" name="quota[<?= (int) $q['id'] ?>][en_ligne]" value="<?= e((string) (int) $q['quota_en_ligne']) ?>" class="sges-input" style="max-width:130px;" aria-label="Places en ligne pour <?= e($q['service_libelle']) ?>">
                  </td>
                  <td>
                    <input type="number" min="0" step="1" name="quota[<?= (int) $q['id'] ?>][sur_place]" value="<?= e((string) (int) $q['quota_sur_place']) ?>" class="sges-input" style="max-width:130px;" aria-label="Places au guichet pour <?= e($q['service_libelle']) ?>">
                  </td>
                  <td><span class="sges-badge sges-badge-info"><?= e((string) $total) ?> / jour</span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="d-flex justify-content-end mt-3">
          <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?>Enregistrer les quotas</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
