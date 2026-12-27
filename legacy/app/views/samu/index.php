<?php
$totalLibres = array_sum(array_column($situation, 'libres'));
$nbSatures = count(array_filter($situation, static fn (array $e): bool => (bool) $e['saturee']));
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone rouge"><?= sges_icone('coeur-pouls', 24) ?></span>
    <div>
      <h1>Situation des urgences</h1>
      <p class="sous-titre">Vue temps reel pour la regulation SAMU &mdash; lits d'urgence disponibles et saturation par etablissement. Derniere mise a jour : <span id="samu-maj"><?= e(date('H:i:s')) ?></span>.</p>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-4"><div class="sges-stat"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('batiment', 20) ?></span><div class="chiffres"><div class="valeur"><?= count($situation) ?></div></div></div><div class="libelle">Etablissements avec urgences</div></div></div>
  <div class="col-6 col-md-4"><div class="sges-stat vert"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('lit', 20) ?></span><div class="chiffres"><div class="valeur" id="samu-total-libres"><?= (int) $totalLibres ?></div></div></div><div class="libelle">Lits d'urgence libres (total)</div></div></div>
  <div class="col-6 col-md-4"><div class="sges-stat rouge"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('alerte', 20) ?></span><div class="chiffres"><div class="valeur" id="samu-satures"><?= (int) $nbSatures ?></div></div></div><div class="libelle">Etablissements satures</div></div></div>
</div>

<!-- ===== Pre-alertes SAMU : patients annonces en route ===== -->
<div class="row g-3 mb-4">
  <div class="col-12 col-lg-5">
    <div class="sges-card h-100">
      <div class="sges-card-header"><?= sges_icone('cloche', 18) ?> Annoncer un patient en route</div>
      <div class="sges-card-body">
        <form method="post" action="<?= e(url('/samu/pre-alerte')) ?>" class="row g-3">
          <?= csrf_field() ?>
          <div class="col-12">
            <label class="sges-label" for="pa-motif">Motif / pathologie *</label>
            <input type="text" class="sges-input" id="pa-motif" name="motif" required maxlength="255" placeholder="Detresse respiratoire, traumatisme routier...">
          </div>
          <div class="col-12">
            <label class="sges-label" for="pa-niveau">Niveau de gravite *</label>
            <select class="sges-select" id="pa-niveau" name="niveau_triage" required>
              <?php foreach ($niveaux as $cle => $n): ?>
                <option value="<?= e($cle) ?>" <?= $cle === 'urgent' ? 'selected' : '' ?>><?= e($n[0]) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6"><label class="sges-label" for="pa-age">Age estime</label><input type="number" class="sges-input" id="pa-age" name="age_estime" min="0" max="130" placeholder="ans"></div>
          <div class="col-6"><label class="sges-label" for="pa-sexe">Sexe</label><select class="sges-select" id="pa-sexe" name="sexe"><option value="">&ndash;</option><option value="M">Masculin</option><option value="F">Feminin</option></select></div>
          <div class="col-7"><label class="sges-label" for="pa-transport">Moyen de transport</label><input type="text" class="sges-input" id="pa-transport" name="moyen_transport" maxlength="100" placeholder="Ambulance, VSAV..."></div>
          <div class="col-5"><label class="sges-label" for="pa-eta">Arrivee (min)</label><input type="number" class="sges-input" id="pa-eta" name="eta_minutes" min="0" max="600" placeholder="min"></div>
          <div class="col-12">
            <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('cloche', 16) ?>Prevenir les urgences</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-7">
    <div class="sges-card h-100">
      <div class="sges-card-header d-flex justify-content-between align-items-center">
        <span><?= sges_icone('coeur-pouls', 18) ?> Patients en route</span>
        <span class="samu-pa-compte" id="samu-pa-compte"><?= count($preAlertes) ?></span>
      </div>
      <div class="sges-card-body">
        <?php if ($preAlertes === []): ?>
          <div class="samu-pa-vide">Aucun patient annonce pour le moment. Les arrivees declarees ici notifient aussitot les urgences.</div>
        <?php else: ?>
          <div class="samu-pa-liste">
            <?php foreach ($preAlertes as $pa): ?>
              <?php $nv = $niveaux[$pa['niveau_triage']] ?? [$pa['niveau_triage']]; ?>
              <div class="samu-pa samu-pa-<?= e($pa['niveau_triage']) ?>">
                <div class="samu-pa-tete">
                  <span class="samu-pa-badge samu-pa-badge-<?= e($pa['niveau_triage']) ?>"><?= e($nv[0]) ?></span>
                  <?php if ($pa['eta_minutes'] !== null): ?><span class="samu-pa-eta"><?= sges_icone('horloge', 13) ?> ~<?= (int) $pa['eta_minutes'] ?> min</span><?php endif; ?>
                </div>
                <div class="samu-pa-motif"><?= e($pa['motif']) ?></div>
                <?php
                $bits = [];
                if ($pa['age_estime'] !== null) { $bits[] = (int) $pa['age_estime'] . ' ans'; }
                if ($pa['sexe'] !== null) { $bits[] = $pa['sexe'] === 'M' ? 'Homme' : 'Femme'; }
                if (!empty($pa['moyen_transport'])) { $bits[] = $pa['moyen_transport']; }
                ?>
                <?php if ($bits !== []): ?><div class="samu-pa-meta"><?= e(implode(' · ', $bits)) ?></div><?php endif; ?>
                <div class="samu-pa-actions">
                  <form method="post" action="<?= e(url('/samu/pre-alerte/' . $pa['id'] . '/statut')) ?>" class="m-0"><?= csrf_field() ?><input type="hidden" name="statut" value="arrive"><button type="submit" class="sges-btn sges-btn-sm sges-btn-primary"><?= sges_icone('coche', 14) ?>Arrive</button></form>
                  <form method="post" action="<?= e(url('/samu/pre-alerte/' . $pa['id'] . '/statut')) ?>" class="m-0"><?= csrf_field() ?><input type="hidden" name="statut" value="annule"><button type="submit" class="sges-btn sges-btn-sm sges-btn-secondary"><?= sges_icone('croix', 14) ?>Annuler</button></form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<h2 class="samu-sous-titre">Capacite des urgences</h2>
<div class="samu-grille" id="samu-cartes" data-flux="<?= e(url('/samu/flux')) ?>">
  <?php foreach ($situation as $e): ?>
    <?php
    $etat = $e['saturee'] ? 'saturee' : ($e['libres'] <= 2 ? 'tension' : 'ok');
    $libelleEtat = $e['saturee'] ? "SATURE — n'accepte plus" : ($etat === 'tension' ? 'Tension — places limitees' : 'Peut accueillir');
    ?>
    <div class="samu-carte samu-<?= $etat ?>">
      <div class="samu-carte-tete">
        <div>
          <div class="samu-etab"><?= e($e['nom']) ?></div>
          <div class="samu-lieu"><?= e(trim(($e['commune'] ?? '') . ($e['region'] ? ', ' . $e['region'] : ''), ', ')) ?: '&mdash;' ?></div>
        </div>
        <span class="samu-etat samu-etat-<?= $etat ?>"><?= e($libelleEtat) ?></span>
      </div>
      <div class="samu-chiffres">
        <div class="samu-libres"><span class="n"><?= (int) $e['libres'] ?></span><span class="l">lit(s) libre(s) / <?= (int) $e['total'] ?></span></div>
        <div class="samu-secondaire">
          <div><?= sges_icone('lit', 15) ?> <?= (int) $e['occupes'] ?> occupe(s)</div>
          <div><?= sges_icone('utilisateur', 15) ?> <?= (int) $e['patients'] ?> patient(s) aux urgences</div>
          <div class="<?= $e['critiques'] > 0 ? 'samu-critique' : '' ?>"><?= sges_icone('alerte', 15) ?> <?= (int) $e['critiques'] ?> critique(s)</div>
        </div>
      </div>
      <?php if (!empty($e['telephone'])): ?><div class="samu-tel"><?= sges_icone('cloche', 14) ?> <?= e($e['telephone']) ?></div><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<style>
  .samu-grille { display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:18px; }
  .samu-carte { background:var(--sges-surface,#fff); border:1px solid var(--sges-border,#E2E8F0); border-left-width:5px; border-radius:16px; padding:18px 20px; }
  .samu-ok { border-left-color:var(--sges-success,#44B374); }
  .samu-tension { border-left-color:var(--sges-warning,#F59E0B); }
  .samu-saturee { border-left-color:var(--sges-danger,#EF4444); }
  .samu-carte-tete { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:14px; }
  .samu-etab { font-weight:700; font-size:16px; color:var(--sges-text,#0F172A); }
  .samu-lieu { color:var(--sges-text-muted,#64748B); font-size:13px; margin-top:2px; }
  .samu-etat { font-size:11.5px; font-weight:700; padding:5px 10px; border-radius:999px; white-space:nowrap; }
  .samu-etat-ok { background:rgba(68,179,116,.15); color:#2f8552; }
  .samu-etat-tension { background:rgba(245,158,11,.16); color:#b45309; }
  .samu-etat-saturee { background:rgba(239,68,68,.14); color:#b91c1c; }
  .samu-chiffres { display:flex; align-items:center; gap:20px; flex-wrap:wrap; }
  .samu-libres .n { font-size:40px; font-weight:800; line-height:1; color:var(--sges-text,#0F172A); }
  .samu-libres .l { display:block; font-size:12.5px; color:var(--sges-text-muted,#64748B); margin-top:2px; }
  .samu-secondaire { font-size:13px; color:var(--sges-text-secondary,#475569); display:grid; gap:5px; }
  .samu-secondaire .samu-critique { color:#b91c1c; font-weight:600; }
  .samu-tel { margin-top:14px; padding-top:12px; border-top:1px solid var(--sges-border,#E2E8F0); font-size:13px; color:var(--sges-text-secondary,#475569); }
  .samu-carte.maj-flash { animation:samuFlash .6s ease; }
  @keyframes samuFlash { 0%{ box-shadow:0 0 0 3px rgba(61,177,225,.35); } 100%{ box-shadow:none; } }
  /* Pre-alertes SAMU (patients en route) */
  .samu-sous-titre { font-size:18px; font-weight:700; color:var(--sges-text,#0F172A); margin:0 0 14px; }
  .samu-pa-compte { min-width:26px; height:26px; padding:0 8px; border-radius:999px; background:rgba(239,68,68,.14); color:#b91c1c; font-weight:800; font-size:14px; display:inline-flex; align-items:center; justify-content:center; }
  .samu-pa-vide { color:var(--sges-text-muted,#64748B); font-size:14px; padding:6px 2px; line-height:1.5; }
  .samu-pa-liste { display:grid; gap:12px; }
  .samu-pa { border:1px solid var(--sges-border,#E2E8F0); border-left-width:5px; border-radius:12px; padding:12px 14px; background:var(--sges-surface,#fff); }
  .samu-pa-reanimation { border-left-color:#EF4444; }
  .samu-pa-tres_urgent { border-left-color:#F97316; }
  .samu-pa-urgent { border-left-color:#F59E0B; }
  .samu-pa-moins_urgent { border-left-color:#3B82F6; }
  .samu-pa-non_urgent { border-left-color:#44B374; }
  .samu-pa-tete { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:6px; }
  .samu-pa-badge { font-size:11px; font-weight:700; padding:4px 9px; border-radius:999px; white-space:nowrap; }
  .samu-pa-badge-reanimation { background:rgba(239,68,68,.14); color:#b91c1c; }
  .samu-pa-badge-tres_urgent { background:rgba(249,115,22,.15); color:#c2410c; }
  .samu-pa-badge-urgent { background:rgba(245,158,11,.16); color:#b45309; }
  .samu-pa-badge-moins_urgent { background:rgba(59,130,246,.14); color:#1d4ed8; }
  .samu-pa-badge-non_urgent { background:rgba(68,179,116,.15); color:#2f8552; }
  .samu-pa-eta { font-size:12.5px; font-weight:600; color:var(--sges-text-secondary,#475569); display:inline-flex; align-items:center; gap:4px; }
  .samu-pa-motif { font-weight:700; font-size:15px; color:var(--sges-text,#0F172A); }
  .samu-pa-meta { font-size:13px; color:var(--sges-text-secondary,#475569); margin-top:3px; }
  .samu-pa-actions { display:flex; gap:8px; margin-top:10px; }
</style>

<script>
(function () {
  var grille = document.getElementById('samu-cartes');
  if (!grille) { return; }
  var fluxUrl = grille.getAttribute('data-flux');
  var audioCtx = null;
  var saturesPrec = <?= json_encode(array_map(static fn (array $e): int => (int) $e['id'], array_filter($situation, static fn (array $e): bool => (bool) $e['saturee']))) ?>;

  function etat(e) { return e.saturee ? 'saturee' : (e.libres <= 2 ? 'tension' : 'ok'); }
  function libelle(e) { return e.saturee ? "SATURE — n'accepte plus" : (e.libres <= 2 ? 'Tension — places limitees' : 'Peut accueillir'); }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

  function alerte() {
    try {
      audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
      if (audioCtx.state === 'suspended') { audioCtx.resume(); }
      [0, 200].forEach(function (dep) {
        var o = audioCtx.createOscillator(), g = audioCtx.createGain();
        o.type = 'square'; o.frequency.value = 660;
        o.connect(g); g.connect(audioCtx.destination);
        var t = audioCtx.currentTime + dep / 1000;
        g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(0.4, t + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.18);
        o.start(t); o.stop(t + 0.19);
      });
    } catch (e) {}
  }

  function carte(e) {
    var et = etat(e);
    var lieu = [e.commune, e.region].filter(Boolean).join(', ') || '—';
    var tel = e.telephone ? '<div class="samu-tel">☎ ' + esc(e.telephone) + '</div>' : '';
    return '<div class="samu-carte samu-' + et + '">' +
      '<div class="samu-carte-tete"><div><div class="samu-etab">' + esc(e.nom) + '</div><div class="samu-lieu">' + esc(lieu) + '</div></div>' +
      '<span class="samu-etat samu-etat-' + et + '">' + esc(libelle(e)) + '</span></div>' +
      '<div class="samu-chiffres"><div class="samu-libres"><span class="n">' + e.libres + '</span><span class="l">lit(s) libre(s) / ' + e.total + '</span></div>' +
      '<div class="samu-secondaire"><div>' + e.occupes + ' occupe(s)</div><div>' + e.patients + ' patient(s) aux urgences</div>' +
      '<div class="' + (e.critiques > 0 ? 'samu-critique' : '') + '">' + e.critiques + ' critique(s)</div></div></div>' + tel + '</div>';
  }

  function rafraichir() {
    fetch(fluxUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var liste = (d && d.situation) || [];
        grille.innerHTML = liste.map(carte).join('');
        var maj = document.getElementById('samu-maj'); if (maj && d.maj) { maj.textContent = d.maj; }
        var tl = document.getElementById('samu-total-libres'); if (tl) { tl.textContent = liste.reduce(function (s, e) { return s + e.libres; }, 0); }
        var satures = liste.filter(function (e) { return e.saturee; });
        var st = document.getElementById('samu-satures'); if (st) { st.textContent = satures.length; }
        var pac = document.getElementById('samu-pa-compte'); if (pac && d.preAlertes) { pac.textContent = d.preAlertes.length; }
        // Alerte sonore si un NOUVEL etablissement vient de saturer.
        var idsSatures = satures.map(function (e) { return e.id; });
        var nouveau = idsSatures.filter(function (id) { return saturesPrec.indexOf(id) === -1; });
        if (nouveau.length) { alerte(); }
        saturesPrec = idsSatures;
      })
      .catch(function () {});
  }

  document.addEventListener('click', function amorce() { try { audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)(); } catch (e) {} document.removeEventListener('click', amorce); }, { once: true });
  setInterval(rafraichir, 10000);
})();
</script>
