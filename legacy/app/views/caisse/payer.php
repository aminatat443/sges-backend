<?php
$estWave = ($demande['mode_paiement'] ?? '') === 'wave';
$modeLib = $estWave ? 'Wave' : 'Orange Money';
$c1 = $estWave ? '#1FC3D6' : '#FF7900';
$c2 = $estWave ? '#12A5B8' : '#E56A00';
$nom = trim(($demande['patient_prenom'] ?? '') . ' ' . ($demande['patient_nom'] ?? ''));
$dejaPaye = ($demande['statut'] ?? '') !== 'en_attente';
?>
<section class="portail-section">
  <div class="portail-conteneur" style="max-width:420px;">
    <div class="payqr">
      <div class="payqr-tete" style="background:linear-gradient(135deg,<?= $c1 ?>,<?= $c2 ?>);">
        <img src="<?= e(asset('images/' . ($estWave ? 'wave.png' : 'orange-money.png'))) ?>" alt="<?= e($modeLib) ?>" style="height:40px;width:auto;max-width:120px;object-fit:contain;background:rgba(255,255,255,.9);border-radius:10px;padding:5px 10px;">
        <div class="f"><?= e($modeLib) ?></div>
        <div class="s">Paiement sécurisé</div>
      </div>
      <div class="payqr-corps">
        <?php if ($dejaPaye): ?>
          <div class="sges-alert sges-alert-success d-flex gap-2"><span><?= sges_icone('coche', 18) ?></span><div>Ce paiement a déjà été confirmé.</div></div>
        <?php else: ?>
          <div class="payqr-marchand">Paiement à <strong>CHU Novacare</strong></div>
          <div class="payqr-montant"><?= e(number_format((float) $demande['montant'], 0, ',', ' ')) ?> <small>FCFA</small></div>
          <div class="payqr-detail">Ticket de consultation — <?= e($nom) ?></div>
          <form method="post" action="<?= e(url('/payer/' . $code . '/confirmer')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="payqr-btn" style="background:linear-gradient(135deg,<?= $c1 ?>,<?= $c2 ?>);">Payer <?= e(number_format((float) $demande['montant'], 0, ',', ' ')) ?> FCFA</button>
          </form>
          <p class="payqr-sim"><b>Paiement simulé</b> pour la démonstration.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<style>
  .payqr { background: var(--sges-surface, #fff); border-radius: 20px; overflow: hidden; box-shadow: 0 20px 50px rgba(15,23,42,.18); }
  .payqr-tete { color: #fff; padding: 24px; text-align: center; }
  .payqr-tete .f { margin-top: 10px; font-weight: 800; font-size: 20px; }
  .payqr-tete .s { opacity: .9; font-size: 13px; }
  .payqr-corps { padding: 24px; }
  .payqr-marchand { color: var(--sges-text-secondary, #475569); font-size: 14px; text-align: center; }
  .payqr-montant { font-size: 34px; font-weight: 800; text-align: center; color: var(--sges-text, #0F172A); margin: 6px 0; }
  .payqr-montant small { font-size: 16px; font-weight: 600; color: var(--sges-text-secondary, #475569); }
  .payqr-detail { text-align: center; color: var(--sges-text-secondary, #475569); font-size: 13.5px; margin-bottom: 18px; }
  .payqr-btn { width: 100%; border: 0; border-radius: 999px; padding: 14px; color: #fff; font-weight: 700; font-size: 15px; cursor: pointer; }
  .payqr-sim { text-align: center; font-size: 11.5px; color: #94A3B8; margin: 14px 0 0; }
</style>
