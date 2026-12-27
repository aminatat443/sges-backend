<?php
$nom = trim(($demande['patient_prenom'] ?? '') . ' ' . ($demande['patient_nom'] ?? ''));
?>
<section class="portail-section">
  <div class="portail-conteneur" style="max-width:420px;">
    <div class="portail-carte" style="text-align:center;">
      <div style="width:78px;height:78px;border-radius:50%;display:grid;place-items:center;margin:6px auto 16px;background:rgba(68,179,116,.15);color:#2f8552;">
        <?= sges_icone('coche', 40) ?>
      </div>
      <h1 style="font-size:24px;color:#2f8552;margin-bottom:6px;">Paiement confirmé</h1>
      <p style="color:var(--sges-text-secondary,#475569);margin-bottom:18px;">
        Merci <?= e($nom) ?>. Votre paiement de <strong><?= e(number_format((float) $demande['montant'], 0, ',', ' ')) ?> FCFA</strong> a bien été reçu.
      </p>
      <div class="sges-alert sges-alert-info d-flex gap-2" style="text-align:left;">
        <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
        <div>Le caissier a été notifié automatiquement. Présentez-vous à l'accueil pour récupérer votre ticket de consultation.</div>
      </div>
    </div>
  </div>
</section>
