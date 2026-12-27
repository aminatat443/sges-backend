<?php
$err = static fn (string $c): string => isset($erreurs[$c]) ? '<div class="invalid-feedback d-block">' . e($erreurs[$c]) . '</div>' : '';
$jourChoisi = (string) ($donnees['date_admission'] ?? '');
$modeChoisi = (string) ($donnees['mode_paiement'] ?? '');
$placesJour = $placesParJour ?? [];
$q = $quota ?? null;
$moisFr = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$formatJour = static function (string $ymd) use ($moisFr): string {
    $t = strtotime($ymd);
    return $t === false ? $ymd : (int) date('j', $t) . ' ' . $moisFr[(int) date('n', $t)] . ' ' . date('Y', $t);
};
?>
<a href="<?= e(url('/service/' . $service['slug'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?><?= e($service['titre']) ?></a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone($service['icone'], 24) ?></span>
    <div>
      <h1>Ticket d'admission</h1>
      <p class="sous-titre"><?= e($service['titre']) ?> — consultation sans rendez-vous. Choisissez le jour, réglez, et présentez votre reçu au vigile.</p>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-12 col-lg-7">
    <form method="post" action="<?= e(url('/espace/admission/' . $service['slug'] . '/payer')) ?>">
      <?= csrf_field() ?>
      <div class="sges-card mb-4">
        <div class="sges-card-header">Jour d'admission</div>
        <div class="sges-card-body">
          <p class="text-secondary mb-3">Établissement ouvert du <strong>lundi au vendredi, 08h00 – 13h00</strong>. Seuls les jours ouvrés sont proposés (le week-end est désactivé).</p>

          <?php if (!empty($jourComplet)): ?>
            <div class="sges-alert sges-alert-warning d-flex gap-2 mb-3">
              <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
              <div>Les consultations en ligne pour le <strong><?= e($formatJour((string) $jourComplet)) ?></strong> sont <strong>complètes</strong>. Choisissez un autre jour, ou présentez-vous au guichet<?= $q ? ' (' . e((string) (int) $q['quota_sur_place']) . ' places réservées sur place)' : '' ?>.</div>
            </div>
          <?php endif; ?>

          <?php if ($q !== null): ?>
            <div class="sges-alert sges-alert-info d-flex gap-2 mb-3">
              <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
              <div><strong><?= e((string) (int) $q['quota_en_ligne']) ?> consultations</strong> réservables en ligne par jour pour ce service ; <strong><?= e((string) (int) $q['quota_sur_place']) ?></strong> autres sont réservées aux patients qui achètent leur ticket sur place.</div>
            </div>
          <?php endif; ?>

          <label class="sges-label" for="date_admission">Choisir un jour *</label>
          <select class="sges-select <?= isset($erreurs['date_admission']) ? 'is-invalid' : '' ?>" id="date_admission" name="date_admission" required>
            <option value="">Sélectionner un jour…</option>
            <?php foreach ($jours as $j): ?>
              <?php
              $places = $placesJour[$j['valeur']] ?? null;
              $complet = $places !== null && $places <= 0;
              $suffixe = $places === null ? '' : ' — ' . ($complet ? 'complet en ligne' : $places . ' place' . ($places > 1 ? 's' : '') . ' en ligne');
              ?>
              <option value="<?= e($j['valeur']) ?>" <?= $jourChoisi === $j['valeur'] ? 'selected' : '' ?> <?= $complet ? 'disabled' : '' ?>><?= e($j['libelle'] . $suffixe) ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('date_admission') ?>
        </div>
      </div>

      <div class="sges-card mb-4">
        <div class="sges-card-header">Paiement</div>
        <div class="sges-card-body">
          <div class="sges-choix-triage mb-3">
            <label>
              <input type="radio" name="mode_paiement" value="wave" <?= $modeChoisi === 'wave' ? 'checked' : '' ?> required>
              <img src="<?= e(asset('images/wave.png')) ?>" alt="Wave" style="height:34px;width:auto;max-width:84px;object-fit:contain;">
              <span>Wave</span>
            </label>
            <label>
              <input type="radio" name="mode_paiement" value="orange_money" <?= $modeChoisi === 'orange_money' ? 'checked' : '' ?>>
              <img src="<?= e(asset('images/orange-money.png')) ?>" alt="Orange Money" style="height:34px;width:auto;max-width:84px;object-fit:contain;">
              <span>Orange Money</span>
            </label>
          </div>
          <?= $err('mode_paiement') ?>
          <div class="sges-aide mt-2">Vous serez redirigé vers l'application <strong>Wave / Orange Money</strong> pour régler, puis ramené sur votre reçu.</div>
        </div>
      </div>

      <button type="submit" class="sges-btn sges-btn-primary sges-btn-lg"><?= sges_icone('coche', 18) ?>Payer <?= e(number_format($tarif, 0, ',', ' ')) ?> FCFA</button>
    </form>
  </div>

  <div class="col-12 col-lg-5">
    <div class="sges-card">
      <div class="sges-card-header">Récapitulatif</div>
      <div class="sges-card-body">
        <div class="sges-fiche">
          <div><div class="libelle">Service</div><div class="valeur"><?= e($service['titre']) ?></div></div>
          <div><div class="libelle">Type</div><div class="valeur">Sans rendez-vous</div></div>
          <div><div class="libelle">Horaires</div><div class="valeur">Lun – Ven, 08h – 13h</div></div>
          <div><div class="libelle">Montant</div><div class="valeur"><?= e(number_format($tarif, 0, ',', ' ')) ?> FCFA</div></div>
        </div>
        <div class="sges-alert sges-alert-info d-flex gap-2 mt-3 mb-0">
          <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
          <div>Après paiement, vous obtiendrez un <strong>reçu</strong> à présenter au vigile pour accéder directement au médecin.</div>
        </div>
      </div>
    </div>
  </div>
</div>
