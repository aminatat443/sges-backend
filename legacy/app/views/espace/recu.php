<?php
$logoUrl = asset('images/logo.svg');
$modeLib = ($ticket['mode_paiement'] ?? '') === 'wave' ? 'Wave' : 'Orange Money';
$joursFr = ['Monday' => 'Lundi', 'Tuesday' => 'Mardi', 'Wednesday' => 'Mercredi', 'Thursday' => 'Jeudi', 'Friday' => 'Vendredi', 'Saturday' => 'Samedi', 'Sunday' => 'Dimanche'];
$estRdv = !empty($ticket['date_rdv']);
$jourSource = $estRdv ? $ticket['date_rdv'] : ($ticket['date_admission'] ?? null);
$jour = !empty($jourSource) ? strtr(date('l d/m/Y', strtotime((string) $jourSource)), $joursFr) : '—';
$heureRdv = $estRdv ? substr((string) $ticket['heure_rdv'], 0, 5) : '';
$nomPatient = trim((string) (($ticket['patient_prenom'] ?? '') . ' ' . ($ticket['patient_nom'] ?? '')));
?>
<?php if (($_GET['paye'] ?? '') === 'ok'): ?>
  <div class="sges-alert sges-alert-success d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('coche', 18) ?></span><div>Paiement effectué. Voici votre reçu — présentez-le au vigile pour accéder directement au médecin.</div></div>
<?php else: ?>
  <div class="sges-alert sges-alert-info d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('bouclier', 18) ?></span><div>Présentez ce ticket au vigile pour accéder directement au médecin. Vous pouvez aussi le télécharger.</div></div>
<?php endif; ?>

<div class="recu-ticket" id="recu-ticket">
  <div class="recu-entete">
    <img src="<?= e($logoUrl) ?>" alt="CHU Novacare" style="height:54px;">
    <div class="recu-statut"><?= sges_icone('coche', 14) ?> Payé</div>
  </div>
  <div class="recu-titre">TICKET D'ADMISSION</div>
  <div class="recu-sous">Reçu de consultation — à présenter à l'entrée</div>

  <div class="recu-num">N° <?= e($ticket['numero_ticket']) ?></div>

  <div class="recu-lignes">
    <div><span>Patient</span><strong><?= e($nomPatient) ?></strong></div>
    <div><span>N° dossier</span><strong><?= e($ticket['numero_patient'] ?? '—') ?></strong></div>
    <div><span>Service</span><strong><?= e($ticket['service_libelle'] ?? 'Consultation') ?></strong></div>
    <?php if ($estRdv): ?>
      <?php if (!empty($ticket['praticien_nom'])): ?><div><span>Praticien</span><strong><?= e($ticket['praticien_nom']) ?></strong></div><?php endif; ?>
      <div><span>Rendez-vous</span><strong><?= e($jour) ?></strong></div>
      <div><span>Heure</span><strong><?= e($heureRdv) ?></strong></div>
    <?php else: ?>
      <div><span>Jour d'admission</span><strong><?= e($jour) ?></strong></div>
      <div><span>Horaires</span><strong>08h00 – 13h00</strong></div>
    <?php endif; ?>
    <div><span>Montant</span><strong><?= e(number_format((float) $ticket['montant'], 0, ',', ' ')) ?> FCFA</strong></div>
    <div><span>Paiement</span><strong><?= e($modeLib) ?></strong></div>
    <div><span>Référence</span><strong><?= e($ticket['numero_transaction'] ?? '—') ?></strong></div>
    <div><span>Émis le</span><strong><?= e(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?></strong></div>
  </div>

  <?php if (!empty($urlVerification)): ?>
    <div class="recu-qr">
      <div class="recu-qr-img" id="recu-qr" data-url="<?= e($urlVerification) ?>"></div>
    </div>
  <?php endif; ?>

  <div class="recu-pied">CHU Novacare · Ce reçu vaut preuve de paiement.</div>
</div>

<?php if (!empty($urlVerification)): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
  (function () {
    var el = document.getElementById('recu-qr');
    if (!el || typeof qrcode === 'undefined') { return; }
    var qr = qrcode(0, 'M');
    qr.addData(el.getAttribute('data-url'));
    qr.make();
    el.innerHTML = qr.createImgTag(4, 0);
  })();
</script>
<?php endif; ?>

<div class="d-flex gap-2 mt-4 recu-cacher-impression">
  <a href="<?= e(url('/espace/tickets/' . $ticket['id'] . '/recu-pdf')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('telecharger', 16) ?>Télécharger le reçu</a>
  <a href="<?= e(url('/espace/rendez-vous')) ?>" class="sges-btn sges-btn-secondary">Retour à mon espace</a>
</div>

<style>
  .recu-ticket { max-width: 440px; margin: 0 auto; background: #fff; border: 1px solid var(--sges-border,#E2E8F0); border-radius: 18px; padding: 26px 28px; box-shadow: var(--sges-shadow-md, 0 10px 30px rgba(15,23,42,.08)); position: relative; }
  :root[data-theme="dark"] .recu-ticket { background: #111827; }
  .recu-entete { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; }
  .recu-statut { display: inline-flex; align-items: center; gap: 5px; background: rgba(68,179,116,.15); color: #2f8552; font-weight: 700; font-size: 12.5px; padding: 5px 11px; border-radius: 999px; }
  .recu-titre { font-size: 20px; font-weight: 800; letter-spacing: 1px; color: var(--sges-text,#0F172A); }
  .recu-sous { color: var(--sges-text-muted,#64748B); font-size: 13px; margin-bottom: 16px; }
  .recu-num { font-size: 22px; font-weight: 800; color: #197EAD; letter-spacing: 1px; padding: 12px 0; border-top: 2px dashed var(--sges-border,#E2E8F0); border-bottom: 2px dashed var(--sges-border,#E2E8F0); margin-bottom: 14px; text-align: center; }
  .recu-lignes { display: grid; gap: 9px; }
  .recu-lignes > div { display: flex; justify-content: space-between; gap: 14px; font-size: 14px; }
  .recu-lignes span { color: var(--sges-text-secondary,#475569); }
  .recu-lignes strong { color: var(--sges-text,#0F172A); text-align: right; }
  .recu-qr { margin-top: 18px; padding-top: 16px; border-top: 2px dashed var(--sges-border,#E2E8F0); text-align: center; }
  .recu-qr-img { display: inline-block; padding: 8px; background: #fff; border: 1px solid var(--sges-border,#E2E8F0); border-radius: 12px; }
  .recu-qr-img img { display: block; width: 118px; height: 118px; image-rendering: pixelated; }
  .recu-qr-txt { margin-top: 8px; font-size: 12px; color: var(--sges-text-secondary,#475569); display: inline-flex; align-items: center; gap: 6px; }
  .recu-vigile { margin-top: 18px; padding: 12px 14px; border-radius: 12px; background: rgba(61,177,225,.12); color: #197EAD; font-weight: 600; font-size: 13.5px; display: flex; align-items: center; gap: 8px; }
  .recu-pied { margin-top: 14px; font-size: 11px; color: var(--sges-text-muted,#94A3B8); text-align: center; }
  @media print {
    body * { visibility: hidden !important; }
    #recu-ticket, #recu-ticket * { visibility: visible !important; }
    #recu-ticket { position: absolute; left: 0; top: 0; box-shadow: none; border: 1px solid #ccc; }
    .recu-cacher-impression { display: none !important; }
  }
</style>
