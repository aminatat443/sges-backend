<?php
$err = static fn (string $c): string => isset($erreurs[$c]) ? '<div class="invalid-feedback d-block">' . e($erreurs[$c]) . '</div>' : '';
?>
<a href="<?= e(url('/espace/rendez-vous')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Mes rendez-vous</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('rotation', 24) ?></span>
    <div>
      <h1>Reporter le rendez-vous</h1>
      <p class="sous-titre">Choisissez une nouvelle date et un nouveau créneau avec le même praticien.</p>
    </div>
  </div>
</div>

<div class="sges-alert sges-alert-info d-flex gap-2 mb-4">
  <span class="flex-shrink-0"><?= sges_icone('calendrier', 18) ?></span>
  <div>Rendez-vous actuel : <strong><?= e($rdv['professionnel_nom'] ?? '—') ?></strong> — <?= e(date('d/m/Y', strtotime((string) $rdv['date_rdv']))) ?> à <?= e(substr((string) $rdv['heure_rdv'], 0, 5)) ?>.</div>
</div>

<form method="post" action="<?= e(url('/espace/rendez-vous/' . $rdv['id'] . '/reporter')) ?>" id="form-report"
      data-ressource="<?= e((string) $rdv['professionnel_ressource_id']) ?>"
      data-jours-url="<?= e(url('/espace/rendez-vous/jours')) ?>" data-creneaux-url="<?= e(url('/espace/rendez-vous/creneaux')) ?>">
  <?= csrf_field() ?>
  <input type="hidden" id="date_rdv" name="date_rdv" value="">
  <div class="sges-card" style="max-width:640px;">
    <div class="sges-card-header">Nouveau jour & créneau</div>
    <div class="sges-card-body">
      <div id="cal">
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
        <label class="sges-label">Créneaux libres</label>
        <div id="creneaux-zone"><p class="portail-cal-info">Sélectionnez un jour disponible.</p></div>
        <?= $err('heure_rdv') ?>
      </div>
      <div class="sges-form-pied mt-3">
        <a href="<?= e(url('/espace/rendez-vous')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?>Confirmer le report</button>
      </div>
    </div>
  </div>
</form>

<script>
(function () {
  var form = document.getElementById('form-report');
  if (!form) { return; }
  var ressource = form.getAttribute('data-ressource');
  var urlJours = form.getAttribute('data-jours-url');
  var urlCreneaux = form.getAttribute('data-creneaux-url');
  var calTitre = document.getElementById('cal-titre');
  var calGrille = document.getElementById('cal-grille');
  var btnPrev = document.getElementById('cal-prev');
  var btnNext = document.getElementById('cal-next');
  var inpDate = document.getElementById('date_rdv');
  var zone = document.getElementById('creneaux-zone');
  var moisFr = ['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
  var jourFr = ['L','M','M','J','V','S','D'];
  var vue = new Date(); vue.setDate(1);
  var moisMin = new Date(); moisMin.setDate(1);
  var dispo = {}, dateSel = '';

  function p2(n){ return (n < 10 ? '0' : '') + n; }
  function ymd(d){ return d.getFullYear() + '-' + p2(d.getMonth()+1) + '-' + p2(d.getDate()); }
  function auj(){ var d = new Date(); d.setHours(0,0,0,0); return d; }

  function chargerMois(){
    var debutMois = new Date(vue.getFullYear(), vue.getMonth(), 1);
    var finMois = new Date(vue.getFullYear(), vue.getMonth()+1, 0);
    var debut = (debutMois < auj()) ? auj() : debutMois;
    calGrille.classList.add('chargement');
    fetch(urlJours + '?ressource_id=' + encodeURIComponent(ressource) + '&debut=' + ymd(debut) + '&fin=' + ymd(finMois), { headers: { 'Accept': 'application/json' } })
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
    var decalage = (new Date(vue.getFullYear(), vue.getMonth(), 1).getDay() + 6) % 7;
    for (var i = 0; i < decalage; i++){ html += '<div></div>'; }
    var nbJours = new Date(vue.getFullYear(), vue.getMonth()+1, 0).getDate();
    var ajd = auj();
    for (var d = 1; d <= nbJours; d++){
      var date = new Date(vue.getFullYear(), vue.getMonth(), d), key = ymd(date);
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
    zone.innerHTML = html + '</div>';
  }
  function chargerCreneaux(date){
    zone.innerHTML = '<p class="portail-cal-info">Chargement…</p>';
    fetch(urlCreneaux + '?ressource_id=' + encodeURIComponent(ressource) + '&date=' + encodeURIComponent(date), { headers: { 'Accept': 'application/json' } })
      .then(function (r){ return r.json(); }).then(function (d){ rendreCreneaux(d.creneaux || []); })
      .catch(function (){ zone.innerHTML = '<p class="portail-cal-info">Impossible de charger les créneaux.</p>'; });
  }
  calGrille.addEventListener('click', function (e){
    var b = e.target.closest('[data-date]'); if (!b){ return; }
    dateSel = b.getAttribute('data-date'); inpDate.value = dateSel; rendreCal(); chargerCreneaux(dateSel);
  });
  btnPrev.addEventListener('click', function (){ vue.setMonth(vue.getMonth()-1); dateSel=''; inpDate.value=''; zone.innerHTML='<p class="portail-cal-info">Sélectionnez un jour.</p>'; chargerMois(); });
  btnNext.addEventListener('click', function (){ vue.setMonth(vue.getMonth()+1); dateSel=''; inpDate.value=''; zone.innerHTML='<p class="portail-cal-info">Sélectionnez un jour.</p>'; chargerMois(); });
  form.addEventListener('submit', function (e){ if (!inpDate.value){ e.preventDefault(); zone.innerHTML = '<p class="portail-cal-info" style="color:var(--sges-danger,#EF4444);">Choisissez un jour puis un créneau.</p>'; } });
  chargerMois();
})();
</script>
