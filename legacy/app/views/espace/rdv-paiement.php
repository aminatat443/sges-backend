<?php
$err = static fn (string $c): string => isset($erreurs[$c]) ? '<div class="invalide">' . e($erreurs[$c]) . '</div>' : '';
$tarifFmt = number_format((float) $tarif, 0, ',', ' ');
?>
<div class="portail-espace">
  <div class="portail-conteneur" style="max-width:560px;">
    <div class="portail-alert portail-alert-succes" style="margin-bottom:18px;">
      <?= sges_icone('coche', 16) ?> Votre rendez-vous est enregistré. Le secrétariat a été notifié.
    </div>

    <div class="portail-carte">
      <h3>Récapitulatif du rendez-vous</h3>
      <div class="sges-fiche">
        <div><div class="libelle">Praticien</div><div class="valeur"><?= e($rdv['professionnel_nom'] ?? '—') ?></div></div>
        <div><div class="libelle">Date</div><div class="valeur"><?= e(date('d/m/Y', strtotime((string) $rdv['date_rdv']))) ?></div></div>
        <div><div class="libelle">Heure</div><div class="valeur"><?= e(substr((string) $rdv['heure_rdv'], 0, 5)) ?></div></div>
        <div><div class="libelle">Motif</div><div class="valeur"><?= e($rdv['motif'] ?? '—') ?></div></div>
      </div>
    </div>

    <div class="portail-carte">
      <h3>Ticket de consultation — <?= e($tarifFmt) ?> FCFA</h3>

      <?php if ($dejaPaye): ?>
        <div class="portail-alert portail-alert-succes" style="margin-bottom:0;">
          <?= sges_icone('coche', 16) ?> Ce ticket a déjà été payé. Présentez-vous à l'heure de votre rendez-vous.
        </div>
        <a href="<?= e(url('/espace/rendez-vous')) ?>" class="portail-btn portail-btn-primaire portail-btn-bloc portail-btn-lg" style="margin-top:16px;">Voir mes rendez-vous</a>
      <?php else: ?>
        <p style="color:var(--sges-text-secondary,#475569);font-size:14px;margin-bottom:16px;">Réglez votre ticket sans faire la queue. <strong>Paiement simulé</strong> pour la démonstration.</p>
        <form method="post" action="<?= e(url('/espace/rendez-vous/' . $rdv['id'] . '/payer')) ?>">
          <?= csrf_field() ?>
          <div class="portail-champ">
            <label>Moyen de paiement</label>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
              <label class="portail-moyen"><input type="radio" name="mode_paiement" value="wave" required><span><img src="<?= e(asset('images/wave.png')) ?>" alt="Wave" style="height:26px;width:auto;max-width:68px;object-fit:contain;"> Wave</span></label>
              <label class="portail-moyen"><input type="radio" name="mode_paiement" value="orange_money" required><span><img src="<?= e(asset('images/orange-money.png')) ?>" alt="Orange Money" style="height:26px;width:auto;max-width:68px;object-fit:contain;"> Orange Money</span></label>
            </div>
            <?= $err('mode_paiement') ?>
          </div>
          <button type="submit" class="portail-btn portail-btn-succes portail-btn-bloc portail-btn-lg">Payer <?= e($tarifFmt) ?> FCFA</button>
        </form>
        <a href="<?= e(url('/espace/rendez-vous')) ?>" style="display:block;text-align:center;margin-top:14px;color:var(--sges-text-secondary,#475569);text-decoration:none;">Payer plus tard</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
  .portail-moyen input { position:absolute; opacity:0; pointer-events:none; }
  .portail-moyen span { display:inline-flex; align-items:center; gap:8px; padding:12px 16px; border:1px solid var(--sges-border,#E2E8F0); border-radius:12px; font-weight:600; cursor:pointer; }
  .portail-moyen .pastille { width:12px; height:12px; border-radius:50%; display:inline-block; }
  .portail-moyen input:checked + span { border-color:var(--sges-primary,#3DB1E1); box-shadow:0 0 0 3px rgba(61,177,225,.2); }
</style>
