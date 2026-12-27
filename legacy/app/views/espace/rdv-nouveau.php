<?php
$err = static fn (string $c): string => isset($erreurs[$c]) ? '<div class="invalid-feedback d-block">' . e($erreurs[$c]) . '</div>' : '';
$sel = static fn (string $c): string => (string) ($donnees[$c] ?? '');
?>
<a href="<?= e(url('/espace/rendez-vous')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Mes rendez-vous</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('calendrier', 24) ?></span>
    <div>
      <h1>Prendre un rendez-vous</h1>
      <p class="sous-titre">Choisissez un praticien puis un jour disponible. Seuls les jours avec un créneau libre sont cliquables. Consultation de 30 min.</p>
    </div>
  </div>
</div>

<?php if (($professionnels ?? []) === []): ?>
  <div class="sges-card"><div class="sges-vide"><?= sges_icone('calendrier', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun praticien disponible</h4><p class="mb-0">La réservation en ligne n'est pas ouverte pour le moment.</p></div></div>
<?php else: ?>
<form method="post" action="<?= e(url('/espace/rendez-vous')) ?>" id="form-rdv"
      data-jours-url="<?= e(url('/espace/rendez-vous/jours')) ?>" data-creneaux-url="<?= e(url('/espace/rendez-vous/creneaux')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" id="date_rdv" name="date_rdv" value="<?= e($sel('date_rdv')) ?>">
  <div class="row g-4">
    <div class="col-12 col-lg-7">
      <div class="sges-card mb-4">
        <div class="sges-card-header">Praticien</div>
        <div class="sges-card-body">
          <label class="sges-label" for="professionnel_ressource_id">Choisir un praticien</label>
          <select class="sges-select <?= isset($erreurs['professionnel_ressource_id']) ? 'is-invalid' : '' ?>" id="professionnel_ressource_id" name="professionnel_ressource_id" required>
            <option value="">Sélectionnez un praticien…</option>
            <?php foreach ($professionnels as $pro): ?>
              <option value="<?= e((string) $pro['id']) ?>" data-tarif="<?= e((string) (int) $pro['tarif_consultation']) ?>" <?= $sel('professionnel_ressource_id') === (string) $pro['id'] ? 'selected' : '' ?>>
                <?= e($pro['nom']) ?> — <?= e(number_format((float) $pro['tarif_consultation'], 0, ',', ' ')) ?> FCFA
              </option>
            <?php endforeach; ?>
          </select>
          <?= $err('professionnel_ressource_id') ?>
        </div>
      </div>

      <div class="sges-card">
        <div class="sges-card-header">Jour & créneau</div>
        <div class="sges-card-body">
          <div id="cal" style="display:none;">
            <div class="portail-cal-tete">
              <button type="button" class="portail-cal-nav" id="cal-prev" aria-label="Mois précédent"><?= sges_icone('chevron-gauche', 18) ?></button>
              <strong id="cal-titre">—</strong>
              <button type="button" class="portail-cal-nav" id="cal-next" aria-label="Mois suivant"><?= sges_icone('chevron-droite', 18) ?></button>
            </div>
            <div class="portail-cal-grille" id="cal-grille"></div>
            <div class="portail-cal-legende">
              <span><span class="portail-cal-pastille" style="background:var(--sges-gray-100,#F1F5F9);"></span> Disponible</span>
              <span><span class="portail-cal-pastille" style="background:linear-gradient(135deg,#3DB1E1,#1E9AD1);"></span> Sélectionné</span>
              <span><span class="portail-cal-pastille" style="background:transparent;border:1px solid var(--sges-border,#E2E8F0);"></span> Indisponible</span>
            </div>
          </div>
          <div style="margin-top:16px;">
            <label class="sges-label">Créneaux libres <?= isset($erreurs['heure_rdv']) || isset($erreurs['date_rdv']) ? '' : '' ?></label>
            <div id="creneaux-zone"><p class="portail-cal-info">Sélectionnez d'abord un praticien.</p></div>
            <?= $err('date_rdv') ?><?= $err('heure_rdv') ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-5">
      <div class="sges-card">
        <div class="sges-card-header">Récapitulatif</div>
        <div class="sges-card-body">
          <div class="sges-fiche">
            <div><div class="libelle">Praticien</div><div class="valeur" id="recap-pro">—</div></div>
            <div><div class="libelle">Jour</div><div class="valeur" id="recap-jour">—</div></div>
            <div><div class="libelle">Créneau</div><div class="valeur" id="recap-heure">—</div></div>
            <div><div class="libelle">Durée</div><div class="valeur">30 min</div></div>
            <div><div class="libelle">Tarif</div><div class="valeur" id="tarif-affiche">—</div></div>
          </div>
          <div style="margin:6px 0 14px;">
            <label class="sges-label">Moyen de paiement</label>
            <div class="portail-moyens">
              <label class="portail-moyen">
                <input type="radio" name="mode_paiement" value="wave" <?= $sel('mode_paiement') === 'wave' ? 'checked' : '' ?> required>
                <span><img src="<?= e(asset('images/wave.png')) ?>" alt="Wave"> Wave</span>
              </label>
              <label class="portail-moyen">
                <input type="radio" name="mode_paiement" value="orange_money" <?= $sel('mode_paiement') === 'orange_money' ? 'checked' : '' ?>>
                <span><img src="<?= e(asset('images/orange-money.png')) ?>" alt="Orange Money"> Orange Money</span>
              </label>
            </div>
            <?= $err('mode_paiement') ?>
          </div>
          <div class="sges-alert sges-alert-info d-flex gap-2 mb-3">
            <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
            <div>Vous serez redirigé vers <strong>Wave / Orange Money</strong> pour régler, puis ramené sur votre <strong>reçu</strong>. Le secrétariat est notifié dès la réservation.</div>
          </div>
          <button type="submit" class="sges-btn sges-btn-primary sges-btn-lg w-100"><?= sges_icone('coche', 18) ?>Payer et confirmer</button>
        </div>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>

<script>
(function () {
  var form = document.getElementById('form-rdv');
  if (!form) { return; }
  var selPro = document.getElementById('professionnel_ressource_id');
  var cal = document.getElementById('cal');
  var calTitre = document.getElementById('cal-titre');
  var calGrille = document.getElementById('cal-grille');
  var btnPrev = document.getElementById('cal-prev');
  var btnNext = document.getElementById('cal-next');
  var inpDate = document.getElementById('date_rdv');
  var zone = document.getElementById('creneaux-zone');
  var tarifAff = document.getElementById('tarif-affiche');
  var recapPro = document.getElementById('recap-pro');
  var recapJour = document.getElementById('recap-jour');
  var recapHeure = document.getElementById('recap-heure');
  var urlJours = form.getAttribute('data-jours-url');
  var urlCreneaux = form.getAttribute('data-creneaux-url');
  var moisFr = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
  var jourFr = ['L','M','M','J','V','S','D'];

  var vue = new Date(); vue.setDate(1);
  var moisMin = new Date(); moisMin.setDate(1);
  var dispo = {}, dateSel = '';

  function p2(n){ return (n < 10 ? '0' : '') + n; }
  function ymd(d){ return d.getFullYear() + '-' + p2(d.getMonth()+1) + '-' + p2(d.getDate()); }
  function auj(){ var d = new Date(); d.setHours(0,0,0,0); return d; }

  function majTarif(){ var o = selPro.options[selPro.selectedIndex]; var t = o ? o.getAttribute('data-tarif') : ''; tarifAff.textContent = t ? (Number(t).toLocaleString('fr-FR') + ' FCFA') : '—'; recapPro.textContent = (o && o.value) ? o.textContent.split(' — ')[0].trim() : '—'; }

  function chargerMois(){
    if (!selPro.value){ cal.style.display = 'none'; return; }
    cal.style.display = '';
    var debutMois = new Date(vue.getFullYear(), vue.getMonth(), 1);
    var finMois = new Date(vue.getFullYear(), vue.getMonth()+1, 0);
    var debut = (debutMois < auj()) ? auj() : debutMois;
    calGrille.classList.add('chargement');
    fetch(urlJours + '?ressource_id=' + encodeURIComponent(selPro.value) + '&debut=' + ymd(debut) + '&fin=' + ymd(finMois), { headers: { 'Accept': 'application/json' } })
      .then(function (r){ return r.json(); })
      .then(function (d){ dispo = {}; (d.jours || []).forEach(function (j){ dispo[j] = true; }); rendreCal(); })
      .catch(function (){ dispo = {}; rendreCal(); });
  }

  function rendreCal(){
    calGrille.classList.remove('chargement');
    calTitre.textContent = moisFr[vue.getMonth()] + ' ' + vue.getFullYear();
    btnPrev.disabled = (vue.getFullYear() === moisMin.getFullYear() && vue.getMonth() === moisMin.getMonth());
    var html = '';
    jourFr.forEach(function (j){ html += '<div class="portail-cal-sem">' + j + '</div>'; });
    var premier = new Date(vue.getFullYear(), vue.getMonth(), 1);
    var decalage = (premier.getDay() + 6) % 7;
    for (var i = 0; i < decalage; i++){ html += '<div></div>'; }
    var nbJours = new Date(vue.getFullYear(), vue.getMonth()+1, 0).getDate();
    var ajd = auj();
    for (var d = 1; d <= nbJours; d++){
      var date = new Date(vue.getFullYear(), vue.getMonth(), d);
      var key = ymd(date);
      var libre = !!dispo[key] && date >= ajd;
      var cls = 'portail-cal-jour' + (libre ? '' : ' indispo') + (key === dateSel ? ' actif' : '') + (key === ymd(ajd) ? ' auj' : '');
      html += '<button type="button" class="' + cls + '"' + (libre ? ' data-date="' + key + '"' : ' disabled') + '>' + d + '</button>';
    }
    calGrille.innerHTML = html;
  }

  function rendreCreneaux(liste){
    if (!liste.length){ zone.innerHTML = '<p class="portail-cal-info">Aucun créneau libre ce jour.</p>'; return; }
    var html = '<div class="portail-creneaux">';
    liste.forEach(function (h){ html += '<label class="portail-creneau"><input type="radio" name="heure_rdv" value="' + h + '" required><span>' + h + '</span></label>'; });
    html += '</div>';
    zone.innerHTML = html;
  }

  function chargerCreneaux(date){
    zone.innerHTML = '<p class="portail-cal-info">Chargement des créneaux…</p>';
    fetch(urlCreneaux + '?ressource_id=' + encodeURIComponent(selPro.value) + '&date=' + encodeURIComponent(date), { headers: { 'Accept': 'application/json' } })
      .then(function (r){ return r.json(); })
      .then(function (d){ rendreCreneaux(d.creneaux || []); })
      .catch(function (){ zone.innerHTML = '<p class="portail-cal-info">Impossible de charger les créneaux.</p>'; });
  }

  function libelleJour(key){ var p = key.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }

  calGrille.addEventListener('click', function (e){
    var b = e.target.closest('[data-date]');
    if (!b){ return; }
    dateSel = b.getAttribute('data-date');
    inpDate.value = dateSel;
    recapJour.textContent = libelleJour(dateSel);
    recapHeure.textContent = '—';
    rendreCal();
    chargerCreneaux(dateSel);
  });
  zone.addEventListener('change', function (e){ if (e.target.name === 'heure_rdv'){ recapHeure.textContent = e.target.value; } });
  btnPrev.addEventListener('click', function (){ vue.setMonth(vue.getMonth()-1); dateSel = ''; inpDate.value = ''; recapJour.textContent = '—'; recapHeure.textContent = '—'; zone.innerHTML = '<p class="portail-cal-info">Sélectionnez un jour.</p>'; chargerMois(); });
  btnNext.addEventListener('click', function (){ vue.setMonth(vue.getMonth()+1); dateSel = ''; inpDate.value = ''; recapJour.textContent = '—'; recapHeure.textContent = '—'; zone.innerHTML = '<p class="portail-cal-info">Sélectionnez un jour.</p>'; chargerMois(); });
  selPro.addEventListener('change', function (){ majTarif(); dateSel = ''; inpDate.value = ''; recapJour.textContent = '—'; recapHeure.textContent = '—'; zone.innerHTML = '<p class="portail-cal-info">Sélectionnez un jour disponible.</p>'; chargerMois(); });

  form.addEventListener('submit', function (e){
    if (!inpDate.value){ e.preventDefault(); zone.innerHTML = '<p class="portail-cal-info" style="color:var(--sges-danger,#EF4444);">Choisissez un jour puis un créneau.</p>'; }
  });

  majTarif();
  if (selPro.value){ chargerMois(); }
})();
</script>
