<?php
$libelleMode = ['espece' => 'Espece', 'wave' => 'Wave', 'orange_money' => 'Orange Money'];
$classeMode = ['espece' => 'sges-badge-neutral', 'wave' => 'sges-badge-info', 'orange_money' => 'sges-badge-warning'];
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('carte', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Encaissement au guichet (Espece, Wave, Orange Money) avant admission de la patiente.</p>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="sges-stat">
      <div class="haut">
        <span class="sges-stat-icone"><?= sges_icone('carte', 20) ?></span>
        <div class="chiffres"><div class="valeur"><?= e(number_format((float) $stats['total'], 0, ',', ' ')) ?></div><div class="precision">FCFA aujourd'hui</div></div>
      </div>
      <div class="libelle">Total encaisse</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sges-stat vert">
      <div class="haut"><span class="sges-stat-icone"><?= sges_icone('coche', 20) ?></span><div class="chiffres"><div class="valeur"><?= e((string) $stats['par_mode']['espece']) ?></div></div></div>
      <div class="libelle">Especes (jour)</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sges-stat turquoise">
      <div class="haut"><span class="sges-stat-icone"><?= sges_icone('envoyer', 20) ?></span><div class="chiffres"><div class="valeur"><?= e((string) $stats['par_mode']['wave']) ?></div></div></div>
      <div class="libelle">Wave (jour)</div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="sges-stat orange">
      <div class="haut"><span class="sges-stat-icone"><?= sges_icone('envoyer', 20) ?></span><div class="chiffres"><div class="valeur"><?= e((string) $stats['par_mode']['orange_money']) ?></div></div></div>
      <div class="libelle">Orange Money (jour)</div>
    </div>
  </div>
</div>

<?php if ($peutCreer && ($consultationsAEncaisser ?? []) !== []): ?>
  <div class="sges-card mb-4">
    <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span>Consultations a encaisser</span>
      <span class="sges-puce"><?= sges_icone('stethoscope', 15) ?><?= e((string) count($consultationsAEncaisser)) ?></span>
    </div>
    <div class="table-responsive">
      <table class="sges-table table-hover sges-table-aere">
        <thead>
          <tr><th>Date</th><th>Patiente</th><th>Type de consultation</th><th>Medecin</th><th class="text-end">Prix</th><th class="text-end">Encaissement</th></tr>
        </thead>
        <tbody>
          <?php foreach ($consultationsAEncaisser as $c): ?>
            <?php $prix = ((float) ($c['tarif'] ?? 0)) > 0 ? (float) $c['tarif'] : 5000.0; ?>
            <tr>
              <td style="font-variant-numeric:tabular-nums;"><?= e(date('d/m', strtotime((string) $c['date_consultation']))) ?> <?= e(date('H:i', strtotime((string) $c['heure_debut']))) ?></td>
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr((string) $c['patient_prenom'], 0, 1) . mb_substr((string) $c['patient_nom'], 0, 1))) ?></span>
                  <div>
                    <div class="nom"><?= e($c['patient_prenom'] . ' ' . $c['patient_nom']) ?></div>
                    <div class="secondaire"><?= e($c['numero_patient'] ?? '-') ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($c['motif'] ?: 'Consultation') ?></td>
              <td>Dr <?= e($c['professionnel_prenom'] . ' ' . $c['professionnel_nom']) ?></td>
              <td class="text-end" style="font-variant-numeric:tabular-nums;font-weight:600;"><?= e(number_format($prix, 0, ',', ' ')) ?> FCFA</td>
              <td class="text-end">
                <div class="dropdown">
                  <button class="sges-btn sges-btn-primary sges-btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <?= sges_icone('carte', 15) ?>Marquer payé
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end">
                    <li><h6 class="dropdown-header">Mode de paiement encaissé</h6></li>
                    <?php foreach ($modes as $valeurMode => $libelleMode2): ?>
                      <li>
                        <form method="post" action="<?= e(url('/tickets')) ?>" class="m-0">
                          <?= csrf_field() ?>
                          <input type="hidden" name="consultation_id" value="<?= e((string) $c['id']) ?>">
                          <input type="hidden" name="mode_paiement" value="<?= e((string) $valeurMode) ?>">
                          <button type="submit" class="dropdown-item"><?= e($libelleMode2) ?> — <?= e(number_format($prix, 0, ',', ' ')) ?> FCFA</button>
                        </form>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php if ($peutCreer && ($enregistre ?? false)): ?>
  <div class="sges-alert sges-alert-success d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('coche', 18) ?></span><div>Consultation encaissée. Le ticket a été enregistré.</div></div>
<?php endif; ?>

<div class="sges-card">
  <div class="table-responsive">
    <style>.sges-table-aere td, .sges-table-aere th { padding-top: 15px; padding-bottom: 15px; }</style>
    <table class="sges-table table-hover sges-table-aere" id="tableau-tickets">
      <thead>
        <tr><th>Ticket</th><th>Patiente</th><th>Montant</th><th>Mode</th><th>Transaction</th><th>Guichetier</th><th>Date</th></tr>
      </thead>
      <tbody>
        <?php if ($tickets === []): ?>
          <tr><td colspan="7"><div class="sges-vide"><?= sges_icone('carte', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun ticket</h4><p class="mb-0">Les tickets d'admission encaisses apparaitront ici.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($tickets as $ticket): ?>
          <tr>
            <td style="font-variant-numeric:tabular-nums;"><?= e($ticket['numero_ticket']) ?></td>
            <td>
              <div class="sges-cellule-personne">
                <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($ticket['patient_prenom'], 0, 1) . mb_substr($ticket['patient_nom'], 0, 1))) ?></span>
                <div>
                  <div class="nom"><?= e($ticket['patient_prenom'] . ' ' . $ticket['patient_nom']) ?></div>
                  <div class="secondaire"><?= e($ticket['numero_patient'] ?? '-') ?></div>
                </div>
              </div>
            </td>
            <td style="font-variant-numeric:tabular-nums;font-weight:600;"><?= e(number_format((float) $ticket['montant'], 0, ',', ' ')) ?> FCFA</td>
            <td><span class="sges-badge <?= e($classeMode[$ticket['mode_paiement']] ?? 'sges-badge-neutral') ?>"><?= e($libelleMode[$ticket['mode_paiement']] ?? $ticket['mode_paiement']) ?></span></td>
            <td><?= $ticket['numero_transaction'] ? e($ticket['numero_transaction']) : '<span class="text-secondary">-</span>' ?></td>
            <td><?= $ticket['encaisseur_nom'] ? e($ticket['encaisseur_prenom'] . ' ' . $ticket['encaisseur_nom']) : '<span class="text-secondary">-</span>' ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($ticket['created_at']))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
