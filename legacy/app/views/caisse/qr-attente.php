<?php
$modeLib = ($demande['mode_paiement'] ?? '') === 'wave' ? 'Wave' : 'Orange Money';
$nom = trim(($demande['patient_prenom'] ?? '') . ' ' . ($demande['patient_nom'] ?? ''));
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/tickets')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Retour aux encaissements</a>

  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone violet"><?= sges_icone('carte', 24) ?></span>
      <div>
        <h1>Paiement par QR</h1>
        <p class="sous-titre">Le patient scanne le QR avec son téléphone et règle via <?= e($modeLib) ?>. La confirmation arrive automatiquement.</p>
      </div>
    </div>
  </div>

  <div class="row g-4" style="max-width:820px;">
    <div class="col-12 col-md-6">
      <div class="sges-card" id="carte-qr">
        <div class="sges-card-body text-center">
          <div id="qr-attente-bloc">
            <div class="qr-cadre" id="qr-code" data-url="<?= e($urlPaiement) ?>" style="display:inline-block;padding:12px;background:#fff;border:1px solid var(--sges-border,#E2E8F0);border-radius:16px;"></div>
            <p class="text-secondary mt-3 mb-0">Faites scanner ce code au patient.</p>
            <div class="sges-attente mt-3" style="display:inline-flex;align-items:center;gap:8px;color:#197EAD;font-weight:600;">
              <span class="sges-spinner" style="width:16px;height:16px;border:2px solid rgba(61,177,225,.3);border-top-color:#197EAD;border-radius:50%;display:inline-block;animation:sges-spin .8s linear infinite;"></span>
              En attente du paiement…
            </div>
          </div>
          <div id="qr-succes-bloc" style="display:none;">
            <span style="width:72px;height:72px;border-radius:50%;display:grid;place-items:center;margin:0 auto 14px;background:rgba(68,179,116,.15);color:#2f8552;"><?= sges_icone('coche', 38) ?></span>
            <h3 style="color:#2f8552;">Paiement confirmé</h3>
            <p class="text-secondary mb-3">Le ticket a été créé et enregistré en caisse.</p>
            <a href="<?= e(url('/tickets')) ?>" class="sges-btn sges-btn-primary">Nouvel encaissement</a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-md-6">
      <div class="sges-card">
        <div class="sges-card-header">Récapitulatif</div>
        <div class="sges-card-body">
          <div class="sges-fiche">
            <div><div class="libelle">Patiente</div><div class="valeur"><?= e($nom) ?></div></div>
            <div><div class="libelle">N° dossier</div><div class="valeur"><?= e($demande['numero_patient'] ?? '—') ?></div></div>
            <div><div class="libelle">Montant</div><div class="valeur"><?= e(number_format((float) $demande['montant'], 0, ',', ' ')) ?> FCFA</div></div>
            <div><div class="libelle">Mode</div><div class="valeur"><?= e($modeLib) ?></div></div>
          </div>
          <div class="sges-alert sges-alert-info d-flex gap-2 mt-3 mb-0">
            <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
            <div>Inutile de saisir un numéro de transaction : le paiement est confirmé automatiquement dès que le patient a réglé.</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>@keyframes sges-spin { to { transform: rotate(360deg); } }</style>
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
(function () {
  var el = document.getElementById('qr-code');
  if (el && typeof qrcode !== 'undefined') {
    var qr = qrcode(0, 'M');
    qr.addData(el.getAttribute('data-url'));
    qr.make();
    el.innerHTML = qr.createImgTag(5, 0);
    el.querySelector('img').style.width = '190px';
    el.querySelector('img').style.height = '190px';
  }

  var code = <?= json_encode($demande['code'], JSON_UNESCAPED_SLASHES) ?>;
  var urlStatut = <?= json_encode(url('/caisse/paiement/'), JSON_UNESCAPED_SLASHES) ?> + code + '/statut';
  var minute = 0;
  var timer = setInterval(function () {
    minute++;
    if (minute > 120) { clearInterval(timer); return; } // ~6 min max
    fetch(urlStatut, { headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.statut === 'paye') {
          clearInterval(timer);
          document.getElementById('qr-attente-bloc').style.display = 'none';
          document.getElementById('qr-succes-bloc').style.display = '';
        }
      }).catch(function () { /* silencieux */ });
  }, 3000);
})();
</script>
