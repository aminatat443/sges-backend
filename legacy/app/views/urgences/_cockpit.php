<?php
// Cockpit des urgences (reutilisable) : indicateurs + file d'attente triee + passages clos du jour.
// Inclus par la page /urgences (admin) et par le dashboard du medecin/infirmier urgentiste.
// Variables attendues : $fileUrgences, $closDuJour, $enAttenteTriage, $enAttente, $enCours,
// $critiques, $attenteMoyenne, $niveaux, $statuts, $peutEnregistrer, $peutTrier, $peutPrendreEnCharge.
?>
<?php
$capacite = $capaciteUrgences ?? ['total' => 0, 'occupes' => 0, 'libres' => 0, 'saturee' => false];
$moiId = (int) ($_SESSION['utilisateur_id'] ?? 0);
// Alerte du medecin : patientes qui LUI sont affectees et pas encore prises en charge (en_attente).
$alerteUrgence = array_values(array_filter($fileUrgences, static fn (array $p): bool => (int) ($p['medecin_id'] ?? 0) === $moiId && $p['statut'] === 'en_attente'));
?>
<?php if ($capacite['saturee']): ?>
  <div class="sges-alert sges-alert-danger d-flex gap-2 mb-3" role="alert">
    <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
    <div><strong>Urgences saturees :</strong> les <?= e((string) $capacite['total']) ?> places sont toutes occupees. L'admission de nouveaux patients est suspendue tant qu'une place ne se libere pas (pas de file d'attente).</div>
  </div>
<?php endif; ?>

<div id="urgence-alerte-zone" data-flux-url="<?= e(url('/urgences/flux')) ?>" data-csrf="<?= e(csrf_token()) ?>" data-url-urgences="<?= e(rtrim(url('/urgences'), '/')) ?>">
  <?php if ($alerteUrgence !== []): ?>
    <div class="sges-alert sges-alert-danger mb-3" role="alert" data-alerte-urgence>
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="flex-shrink-0"><?= sges_icone('coeur-pouls', 18) ?></span>
        <strong>Patiente(s) affectee(s) &mdash; a prendre en charge immediatement</strong>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <?php foreach ($alerteUrgence as $p): ?>
          <form method="post" action="<?= e(url('/urgences/' . $p['id'] . '/prendre-en-charge')) ?>" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="sges-btn sges-btn-sm sges-btn-primary"><?= sges_icone('stethoscope', 15) ?><?= e($p['patient_prenom'] . ' ' . $p['patient_nom']) ?> &mdash; Prendre en charge</button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php if ($peutEnregistrer): ?>
  <div class="d-flex justify-content-end mb-3">
    <?php if ($capacite['saturee']): ?>
      <span class="sges-btn sges-btn-secondary" style="opacity:.6;cursor:not-allowed;" title="Urgences saturees"><?= sges_icone('alerte', 16) ?>Admission suspendue (saturee)</span>
    <?php else: ?>
      <a href="<?= e(url('/urgences/arrivee')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvelle arrivee</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl">
    <div class="sges-stat">
      <div class="haut">
        <span class="sges-stat-icone"><?= sges_icone('alerte', 20) ?></span>
        <div class="chiffres"><div class="valeur" data-stat="aTrier" data-compter="<?= e((string) $enAttenteTriage) ?>"><?= e((string) $enAttenteTriage) ?></div></div>
      </div>
      <div class="libelle">A trier</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="sges-stat orange">
      <div class="haut">
        <span class="sges-stat-icone"><?= sges_icone('horloge', 20) ?></span>
        <div class="chiffres"><div class="valeur" data-compter="<?= e((string) $enAttente) ?>"><?= e((string) $enAttente) ?></div></div>
      </div>
      <div class="libelle">En attente medecin</div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl">
    <div class="sges-stat turquoise">
      <div class="haut">
        <span class="sges-stat-icone"><?= sges_icone('stethoscope', 20) ?></span>
        <div class="chiffres"><div class="valeur" data-compter="<?= e((string) $enCours) ?>"><?= e((string) $enCours) ?></div></div>
      </div>
      <div class="libelle">En cours</div>
    </div>
  </div>
</div>

<div class="sges-card mb-4">
  <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <span>Patients
      <?php if ($capacite['total'] > 0): ?>
        <span id="urgence-capacite-badge" class="sges-badge sges-badge-<?= $capacite['saturee'] ? 'danger' : 'success' ?>" style="margin-left:6px;">Places : <?= e((string) $capacite['libres']) ?>/<?= e((string) $capacite['total']) ?></span>
      <?php endif; ?>
    </span>
    <?php if ($fileUrgences !== []): ?>
      <div class="d-flex align-items-center gap-2">
        <select class="sges-select" id="filtre-statut-urgence" style="max-width:190px;" aria-label="Filtrer par statut">
          <option value="">Tous les statuts</option>
          <option value="en_attente_triage">A trier</option>
          <option value="en_attente">En attente medecin</option>
          <option value="en_cours">En cours</option>
        </select>
        <div class="sges-recherche-table" style="max-width:300px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input type="search" id="rech-urgence" placeholder="Rechercher : patient, motif..." aria-label="Rechercher dans la file" autocomplete="off">
        </div>
      </div>
    <?php endif; ?>
  </div>
  <?php if ($fileUrgences === []): ?>
    <div class="sges-vide">
      <?= sges_icone('coeur-pouls', 36) ?>
      <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun patient aux urgences</h4>
      <p class="mb-0">Les nouvelles arrivees apparaitront ici, triees par priorite medicale.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="sges-table table-hover" id="tableau-urgence" data-no-filtre>
        <thead>
          <tr>
            <th>Patient</th><th>Priorite</th><th>Statut</th><th>Motif</th><th>Salle / Lit</th><th>Medecin</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($fileUrgences as $passage): ?>
            <?php
            [$libelleStatut, $classeStatut] = $statuts[$passage['statut']];
            $critique = $passage['statut'] !== 'en_cours' && in_array($passage['niveau_triage'], ['reanimation', 'tres_urgent'], true);
            $recherche = mb_strtolower($passage['patient_prenom'] . ' ' . $passage['patient_nom'] . ' ' . ($passage['numero_patient'] ?? '') . ' ' . $passage['motif']);
            ?>
            <tr data-statut="<?= e($passage['statut']) ?>" data-recherche="<?= e($recherche) ?>" <?= $critique ? 'style="box-shadow: inset 3px 0 0 var(--sges-danger);"' : '' ?>>
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($passage['patient_prenom'], 0, 1) . mb_substr($passage['patient_nom'], 0, 1))) ?></span>
                  <div>
                    <div class="nom"><?= e($passage['patient_prenom'] . ' ' . $passage['patient_nom']) ?></div>
                    <div class="secondaire"><?= e($passage['numero_patient'] ?? '-') ?></div>
                  </div>
                </div>
              </td>
              <td>
                <?php if ($passage['niveau_triage'] !== null): ?>
                  <?php [$libelleNiveau, $classeNiveau] = $niveaux[$passage['niveau_triage']]; ?>
                  <span class="sges-badge <?= e($classeNiveau) ?>"><?= e($libelleNiveau) ?></span>
                <?php else: ?>
                  <span class="sges-badge sges-badge-neutral">Non trie</span>
                <?php endif; ?>
              </td>
              <td><span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span></td>
              <td><?= e(mb_strimwidth($passage['motif'], 0, 45, '...')) ?></td>
              <td><?= $passage['lit_id'] !== null ? e($passage['chambre_nom'] . ' - ' . $passage['lit_numero']) : '-' ?></td>
              <td><?= $passage['medecin_id'] !== null ? 'Dr ' . e($passage['medecin_prenom'] . ' ' . $passage['medecin_nom']) : '-' ?></td>
              <td>
                <div class="sges-actions-ligne">
                  <?php if ($passage['statut'] === 'en_attente_triage' && $peutTrier): ?>
                    <a href="<?= e(url('/urgences/' . $passage['id'] . '/trier')) ?>" class="sges-btn sges-btn-sm sges-btn-primary">Trier</a>
                  <?php elseif ($passage['statut'] === 'en_attente' && $peutPrendreEnCharge): ?>
                    <form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/prendre-en-charge')) ?>" class="m-0">
                      <?= csrf_field() ?>
                      <button type="submit" class="sges-btn sges-btn-sm sges-btn-primary">Prendre en charge</button>
                    </form>
                  <?php endif; ?>
                  <a href="<?= e(url('/urgences/' . $passage['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div class="sges-vide" id="urgence-aucun-resultat" hidden style="padding:24px;">Aucun passage ne correspond a la recherche.</div>
    </div>
  <?php endif; ?>
</div>

<?php if ($closDuJour !== []): ?>
  <div class="sges-card">
    <div class="sges-card-header">Passages clos aujourd'hui</div>
    <div class="table-responsive">
      <table class="sges-table table-hover" data-no-filtre>
        <thead>
          <tr><th>Patient</th><th>Priorite</th><th>Issue</th><th>Arrivee</th><th>Cloture</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($closDuJour as $passage): ?>
            <?php [$libelleStatut, $classeStatut] = $statuts[$passage['statut']]; ?>
            <tr>
              <td><?= e($passage['patient_prenom'] . ' ' . $passage['patient_nom']) ?></td>
              <td>
                <?php if ($passage['niveau_triage'] !== null): ?>
                  <?php [$libelleNiveau, $classeNiveau] = $niveaux[$passage['niveau_triage']]; ?>
                  <span class="sges-badge <?= e($classeNiveau) ?>"><?= e($libelleNiveau) ?></span>
                <?php else: ?>-<?php endif; ?>
              </td>
              <td><span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span></td>
              <td><?= e(date('H:i', strtotime($passage['heure_arrivee']))) ?></td>
              <td><?= $passage['heure_sortie'] !== null ? e(date('H:i', strtotime($passage['heure_sortie']))) : '-' ?></td>
              <td>
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/urgences/' . $passage['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<script>
  // Filtre combine (statut + recherche) en temps reel sur la file des urgences.
  (function () {
    var table = document.getElementById('tableau-urgence');
    if (!table) { return; }
    var champ = document.getElementById('rech-urgence');
    var selectStatut = document.getElementById('filtre-statut-urgence');
    var aucun = document.getElementById('urgence-aucun-resultat');
    var lignes = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-recherche]'));

    function normaliser(t) { return (t || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

    function appliquer() {
      var terme = normaliser(champ ? champ.value.trim() : '');
      var statut = selectStatut ? selectStatut.value : '';
      var visibles = 0;
      lignes.forEach(function (ligne) {
        var okTexte = terme === '' || normaliser(ligne.getAttribute('data-recherche')).indexOf(terme) !== -1;
        var okStatut = statut === '' || ligne.getAttribute('data-statut') === statut;
        var visible = okTexte && okStatut;
        ligne.style.display = visible ? '' : 'none';
        if (visible) { visibles++; }
      });
      if (aucun) { aucun.hidden = visibles !== 0; }
    }

    if (champ) { champ.addEventListener('input', appliquer); }
    if (selectStatut) { selectStatut.addEventListener('change', appliquer); }
  })();

  // Alerte urgence : son FORT en BOUCLE tant qu'une patiente affectee n'est pas prise en charge, +
  // rafraichissement temps reel (polling) du flux pour declencher/arreter l'alerte sans recharger.
  (function () {
    var zone = document.getElementById('urgence-alerte-zone');
    if (!zone) { return; }
    var fluxUrl = zone.getAttribute('data-flux-url');
    var csrf = zone.getAttribute('data-csrf');
    var urlBase = zone.getAttribute('data-url-urgences');

    var Ctx = window.AudioContext || window.webkitAudioContext;
    var ctx = Ctx ? new Ctx() : null;
    var sonInterval = null;

    function biper() {
      if (!ctx) { return; }
      var t = ctx.currentTime;
      [0, 0.4].forEach(function (o) {
        var osc = ctx.createOscillator(), gain = ctx.createGain();
        osc.type = 'square';
        osc.frequency.value = 988;
        gain.gain.setValueAtTime(0.0001, t + o);
        gain.gain.exponentialRampToValueAtTime(0.9, t + o + 0.02); // volume fort
        gain.gain.exponentialRampToValueAtTime(0.0001, t + o + 0.32);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(t + o);
        osc.stop(t + o + 0.34);
      });
    }
    function demarrerSon() {
      if (sonInterval || !ctx) { return; }
      if (ctx.state === 'suspended') { ctx.resume(); }
      biper();
      sonInterval = window.setInterval(biper, 1600); // boucle tant que l'alerte dure
    }
    function arreterSon() {
      if (sonInterval) { window.clearInterval(sonInterval); sonInterval = null; }
    }

    function construireAlerte(alertes) {
      if (!alertes || alertes.length === 0) { zone.innerHTML = ''; return; }
      var html = '<div class="sges-alert sges-alert-danger mb-3" role="alert" data-alerte-urgence>'
        + '<div class="d-flex align-items-center gap-2 mb-2"><strong>Patiente(s) affectee(s) &mdash; a prendre en charge immediatement</strong></div>'
        + '<div class="d-flex flex-wrap gap-2">';
      alertes.forEach(function (a) {
        html += '<form method="post" action="' + urlBase + '/' + a.id + '/prendre-en-charge" class="m-0">'
          + '<input type="hidden" name="_csrf" value="' + csrf + '">'
          + '<button type="submit" class="sges-btn sges-btn-sm sges-btn-primary">'
          + (a.nom || '').replace(/</g, '&lt;') + ' &mdash; Prendre en charge</button></form>';
      });
      zone.innerHTML = html + '</div></div>';
    }

    function majStats(d) {
      var set = function (stat, val) { var el = document.querySelector('[data-stat="' + stat + '"]'); if (el && val !== undefined) { el.textContent = val; } };
      set('aTrier', d.aTrier); set('enAttente', d.enAttente); set('enCours', d.enCours);
      var badge = document.getElementById('urgence-capacite-badge');
      if (badge && d.capacite) { badge.textContent = 'Places : ' + d.capacite.libres + '/' + d.capacite.total; }
    }

    function poll() {
      fetch(fluxUrl, { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          majStats(d);
          construireAlerte(d.alertes);
          if (zone.querySelector('[data-alerte-urgence]')) { demarrerSon(); } else { arreterSon(); }
        })
        .catch(function () { /* silencieux */ });
    }

    // Autoplay bloque : reprendre le son au 1er geste si une alerte est presente.
    document.addEventListener('click', function reprise() {
      if (ctx && ctx.state === 'suspended') { ctx.resume(); }
      if (zone.querySelector('[data-alerte-urgence]')) { demarrerSon(); }
      document.removeEventListener('click', reprise);
    });

    if (zone.querySelector('[data-alerte-urgence]')) { demarrerSon(); }
    window.setInterval(poll, 8000);
  })();
</script>
