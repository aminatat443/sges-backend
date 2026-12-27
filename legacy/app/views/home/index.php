<?php
$libellesStatutRdv = [
    'en_attente' => ['En attente', 'sges-badge-warning'],
    'confirme' => ['Confirme', 'sges-badge-success'],
    'reporte' => ['Reporte', 'sges-badge-warning'],
    'arrive' => ['Arrive', 'sges-badge-info'],
    'en_consultation' => ['En consultation', 'sges-badge-info'],
    'termine' => ['Termine', 'sges-badge-neutral'],
];
$joursSemaine = ['Mon' => 'Lun', 'Tue' => 'Mar', 'Wed' => 'Mer', 'Thu' => 'Jeu', 'Fri' => 'Ven', 'Sat' => 'Sam', 'Sun' => 'Dim'];
$maxVolume = $volumeParJour === [] ? 0 : max($volumeParJour);
$moisFrancais = [1 => 'janvier', 'fevrier', 'mars', 'avril', 'mai', 'juin', 'juillet', 'aout', 'septembre', 'octobre', 'novembre', 'decembre'];
$dateLisible = (int) date('j', strtotime($dateDuJour)) . ' ' . $moisFrancais[(int) date('n', strtotime($dateDuJour))] . ' ' . date('Y', strtotime($dateDuJour));

$libellesActivite = [
    'connexion' => 'Connexion',
    'deconnexion' => 'Deconnexion',
    'creation' => 'Creation',
    'modification' => 'Modification',
    'consultation' => 'Consultation',
    'suppression' => 'Archivage',
];

// Dashboard infirmier : totaux des soins du jour, calcules en amont pour la banniere.
$estInfirmier = $soinsDuJour !== null;
$soinsTotalAttendus = 0;
$soinsTotalFaits = 0;
$soinsEnRetard = 0;
if ($estInfirmier && $soinsDuJour !== []) {
    $soinsTotalAttendus = array_sum(array_map(static fn (array $s): int => (int) $s['frequence_par_jour'], $soinsDuJour));
    $soinsTotalFaits = array_sum(array_map(static fn (array $s): int => min((int) $s['faits_du_jour'], (int) $s['frequence_par_jour']), $soinsDuJour));
    $soinsEnRetard = count(array_filter($soinsDuJour, static fn (array $s): bool => $s['etat'] === 'en_retard'));
}
$soinsRestants = max(0, $soinsTotalAttendus - $soinsTotalFaits);
// Le tableau "Soins du jour" du dashboard n'affiche que les soins encore a realiser (a faire),
// pas ceux deja termines - les cartes de stats, elles, comptent bien tout.
$soinsAFaire = $estInfirmier
    ? array_values(array_filter($soinsDuJour, static fn (array $s): bool => $s['etat'] !== 'termine'))
    : [];
$etatsSoin = [
    'a_faire' => ['A faire', 'sges-badge-warning'],
    'en_retard' => ['En retard', 'sges-badge-danger'],
    'termine' => ['Termine', 'sges-badge-success'],
];
// Split du dashboard chirurgien : l'accueil ne montre que la banniere + le planning operatoire ;
// tout le reste (indicateurs, cartes) est deplace vers le 2e dashboard "Tableau de bord" (/synthese).
$vueSynthese = $vueSynthese ?? false;
$estChirurgien = ($_SESSION['role'] ?? '') === 'chirurgien';
// Dashboard secretaire (17/07/2026) : raccourcis d'action + consultations du jour en premier ;
// pas de raccourci "Patient" (il ne cree pas de dossier), planning des examens en apercu.
$estSecretaire = in_array($_SESSION['role'] ?? '', ['secretaire', 'agent_accueil'], true);
// Urgentiste (medecin/infirmier) : le dashboard se concentre sur la file des urgences (patients,
// priorite, salle) ; on masque la rangee de stats generiques (Consultations, RDV, Salle d'attente).
$estUrgentiste = in_array($_SESSION['role'] ?? '', ['urgentiste', 'infirmier_urgentiste'], true);
$examensPlanning = $examensPlanning ?? null;
?>
<?php if ($vueSynthese): ?>
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone"><?= sges_icone('graphique', 24) ?></span>
      <div><h1>Activite</h1><p class="sous-titre">Synthese de l'activite : indicateurs, rendez-vous et cartes de suivi.</p></div>
    </div>
  </div>
<?php endif; ?>
<?php if (!$vueSynthese): ?>
<div class="sges-banniere">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('coeur-pouls', 26) ?></span>
    <div>
      <h1 style="font-size:26px;">Bonjour<?= $prenomUtilisateur !== '' ? e(' ' . $prenomUtilisateur) : '' ?></h1>
      <p class="sous-titre"><?= ($cantonne ?? false) ? 'Voici votre activite' : 'Voici l\'activite de votre etablissement' ?> aujourd'hui, <?= e($dateLisible) ?>.</p>
    </div>
  </div>
  <?php if ($estInfirmier): ?>
    <div class="sges-banniere-extra">
      <span class="sges-entete-icone orange" style="width:44px;height:44px;"><?= sges_icone('presse-papiers', 20) ?></span>
      <div>
        <div class="valeur" data-compter="<?= e((string) $soinsRestants) ?>"><?= e((string) $soinsRestants) ?></div>
        <div class="libelle">Soins a administrer aujourd'hui</div>
      </div>
    </div>
  <?php elseif (($operationCourante ?? null) !== null): ?>
    <?php
    $phasesOp = [
      'en_cours' => ['Operation en cours', 'coeur-pouls'],
      'effectue' => ['Operation effectuee', 'coche'],
      'a_venir' => ['Prochaine operation', 'seringue'],
    ];
    [$libellePhase, $iconePhase] = $phasesOp[$operationCourante['phase']] ?? $phasesOp['a_venir'];
    $quandOp = $operationCourante['phase'] === 'a_venir'
      ? date('d/m a H\hi', strtotime($operationCourante['date_prevue']))
      : ($operationCourante['patient_prenom'] . ' ' . $operationCourante['patient_nom']);
    ?>
    <a class="sges-banniere-extra" href="<?= e(url('/bloc/' . $operationCourante['id'])) ?>" style="text-decoration:none;color:inherit;" title="Ouvrir la fiche de suivi de l'operation">
      <span class="sges-entete-icone orange" style="width:44px;height:44px;"><?= sges_icone($iconePhase, 20) ?></span>
      <div>
        <div class="valeur" style="font-size:17px;line-height:1.25;"><?= e($operationCourante['intervention']) ?></div>
        <div class="libelle"><?= e($libellePhase) ?> · <?= e($quandOp) ?></div>
      </div>
      <span class="sges-btn-icone primaire" aria-hidden="true" style="margin-left:auto;"><?= sges_icone('oeil', 18) ?></span>
    </a>
  <?php elseif (($_SESSION['role'] ?? '') === 'chirurgien'): ?>
    <div class="sges-banniere-extra">
      <span class="sges-entete-icone orange" style="width:44px;height:44px;"><?= sges_icone('seringue', 20) ?></span>
      <div>
        <div class="valeur" style="font-size:17px;">Aucune</div>
        <div class="libelle">Aucune operation programmee</div>
      </div>
    </div>
  <?php elseif ($estUrgentiste && ($fileUrgences ?? null) !== null): ?>
    <div class="sges-banniere-extra">
      <span class="sges-entete-icone orange" style="width:44px;height:44px;"><?= sges_icone('coeur-pouls', 20) ?></span>
      <div>
        <div class="valeur" data-compter="<?= e((string) count($fileUrgences)) ?>"><?= e((string) count($fileUrgences)) ?></div>
        <div class="libelle">Patients en urgence</div>
      </div>
    </div>
  <?php elseif ($nbRendezVousJour !== null): ?>
    <div class="sges-banniere-extra">
      <span class="sges-entete-icone orange" style="width:44px;height:44px;"><?= sges_icone('calendrier', 20) ?></span>
      <div>
        <div class="valeur" data-compter="<?= e((string) $nbRendezVousJour) ?>"><?= e((string) $nbRendezVousJour) ?></div>
        <div class="libelle">Rendez-vous aujourd'hui</div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php if (($operationsPlanning ?? null) !== null): ?>
  <?php
  // Dashboard chirurgien : planning operatoire EN PREMIER, sous forme de TABLEAU.
  //  - La LIGNE ENTIERE est glissable : on la deplace (verticalement) pour reordonner
  //    (les creneaux horaires sont reaffectes dans le nouvel ordre).
  //  - Quand on commence a glisser une ligne, elle CHANGE DE COULEUR (blanc <-> orange).
  //  - Suppression via le bouton corbeille visible en bout de ligne (modale de confirmation).
  $statutsOp = \App\Models\PlanningOperatoire::STATUTS;
  $classesOp = ['planifie' => 'sges-badge-info', 'confirme' => 'sges-badge-success', 'en_cours' => 'sges-badge-warning', 'termine' => 'sges-badge-neutral', 'annule' => 'sges-badge-danger'];
  $peutGererBloc = (bool) ($peutGererBloc ?? false);
  ?>
  <div class="sges-card mb-4">
    <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
      <div class="d-flex align-items-center gap-3 flex-wrap">
        <span><?= sges_icone('seringue', 18) ?> Planning operatoire
          <?php if ($peutGererBloc && $operationsPlanning !== []): ?><span class="text-secondary text-small">— glissez une ligne pour la reordonner ; corbeille pour supprimer</span><?php endif; ?>
        </span>
        <?php if ($operationsPlanning !== []): ?>
          <div class="sges-recherche-table" style="max-width:260px;">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            <input type="search" id="rech-planning-op" placeholder="Patient, intervention, chirurgien..." aria-label="Rechercher une intervention" autocomplete="off">
          </div>
        <?php endif; ?>
      </div>
      <a href="<?= e(url('/bloc')) ?>" class="sges-btn sges-btn-sm sges-btn-secondary ms-auto">Ouvrir le bloc operatoire</a>
    </div>
    <?php if ($operationsPlanning === []): ?>
      <div class="sges-vide"><?= sges_icone('seringue', 30) ?><h4 class="mb-1" style="font-size:16px;">Aucune intervention programmee</h4><p class="mb-0">Les interventions a venir apparaitront ici.</p></div>
    <?php else: ?>
      <div class="planning-op" id="planning-op" data-gerer="<?= $peutGererBloc ? '1' : '0' ?>" data-url="<?= e(url('/bloc')) ?>" data-csrf="<?= e(csrf_token()) ?>">
        <div class="planning-op-entete">
          <span></span><span>Date</span><span>Intervention</span><span>Patient</span><span>Chirurgien</span><span>Salle</span><span></span>
        </div>
        <div class="planning-op-corps" id="planning-op-corps">
          <?php foreach ($operationsPlanning as $i => $op): ?>
            <div class="planning-op-ligne<?= $i % 2 === 1 ? ' ligne-orange' : '' ?>" data-id="<?= e((string) $op['id']) ?>" <?= $peutGererBloc ? 'draggable="true"' : '' ?>>
              <span class="planning-op-poignee" title="<?= $peutGererBloc ? 'Glissez la ligne pour la reordonner' : '' ?>">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>
              </span>
              <span style="font-variant-numeric:tabular-nums;"><?= e(date('d/m H:i', strtotime($op['date_prevue']))) ?></span>
              <span style="font-weight:600;"><?= e($op['intervention']) ?></span>
              <span><?= e($op['patient_prenom'] . ' ' . $op['patient_nom']) ?></span>
              <span><?= !empty($op['chirurgien_nom']) ? 'Dr ' . e($op['chirurgien_prenom'] . ' ' . $op['chirurgien_nom']) : '<span class="text-secondary">-</span>' ?></span>
              <span><?= !empty($op['salle']) ? e($op['salle']) : '<span class="text-secondary">-</span>' ?></span>
              <span class="planning-op-suppr-col">
                <?php if ($peutGererBloc): ?>
                  <button type="button" class="planning-op-suppr-btn" draggable="false" title="Supprimer cette intervention"
                          data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/bloc/' . $op['id'] . '/archiver')) ?>"
                          data-retour="/"
                          data-message="Supprimer l'intervention &laquo; <?= e($op['intervention']) ?> &raquo; du planning ? (archivage reversible)">
                    <?= sges_icone('corbeille', 16) ?>
                  </button>
                <?php endif; ?>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <style>
    .planning-op { border: 1px solid var(--sges-border); border-radius: var(--sges-radius-lg); overflow: hidden; }
    .planning-op-entete, .planning-op-ligne { display: grid; grid-template-columns: 26px 96px 1.6fr 1.2fr 1.2fr 1fr 40px; align-items: center; gap: 10px; padding: 12px 14px; }
    .planning-op-entete { font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: var(--sges-text-muted); background: var(--sges-surface-muted); border-bottom: 1px solid var(--sges-border); }
    .planning-op-ligne { border-bottom: 1px solid var(--sges-border); background: var(--sges-surface); font-size: 13.5px; color: var(--sges-text); transition: background .18s ease, box-shadow .12s ease; user-select: none; -webkit-user-select: none; }
    .planning-op-ligne:last-child { border-bottom: 0; }
    .planning-op-ligne.ligne-orange { background: var(--sges-warning-soft); }
    .planning-op[data-gerer="1"] .planning-op-ligne { cursor: grab; }
    .planning-op[data-gerer="1"] .planning-op-ligne:active { cursor: grabbing; }
    .planning-op-ligne.glisse-dessus { box-shadow: inset 0 3px 0 0 var(--sges-primary); }
    .planning-op-ligne.en-glissement { opacity: .55; }
    .planning-op-poignee { color: var(--sges-text-muted); display: inline-flex; align-items: center; }
    .planning-op-suppr-col { display: flex; justify-content: flex-end; }
    .planning-op-suppr-btn { border: 0; background: transparent; color: var(--sges-text-muted); cursor: pointer; padding: 4px; border-radius: var(--sges-radius-sm); display: inline-flex; }
    .planning-op-suppr-btn:hover { color: #fff; background: #EF4444; }
    @media (max-width: 720px) {
      .planning-op-entete, .planning-op-ligne { grid-template-columns: 22px 74px 1.4fr 1fr 36px; }
      .planning-op-entete span:nth-child(5), .planning-op-entete span:nth-child(6),
      .planning-op-ligne > span:nth-child(5), .planning-op-ligne > span:nth-child(6) { display: none; }
    }
  </style>
  <script>
    // Recherche temps reel du planning operatoire (le tableau est un div-list, pas un table.sges-table).
    (function () {
      var champ = document.getElementById('rech-planning-op');
      var corps = document.getElementById('planning-op-corps');
      if (!champ || !corps) { return; }
      var normaliser = function (t) { return (t || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
      champ.addEventListener('input', function () {
        var q = normaliser(champ.value.trim());
        corps.querySelectorAll('.planning-op-ligne').forEach(function (l) {
          l.style.display = (q === '' || normaliser(l.textContent).indexOf(q) !== -1) ? '' : 'none';
        });
      });
    })();
    (function () {
      var conteneur = document.getElementById('planning-op');
      if (!conteneur || conteneur.dataset.init || conteneur.getAttribute('data-gerer') !== '1') { return; }
      conteneur.dataset.init = '1';
      var corps = document.getElementById('planning-op-corps');
      var base = conteneur.getAttribute('data-url');
      var csrf = conteneur.getAttribute('data-csrf');
      var glissee = null;

      corps.addEventListener('dragstart', function (e) {
        // Ne pas demarrer un glisser depuis le bouton corbeille.
        if (e.target.closest('.planning-op-suppr-btn')) { e.preventDefault(); return; }
        var ligne = e.target.closest('.planning-op-ligne');
        if (!ligne) { e.preventDefault(); return; }
        glissee = ligne;
        ligne.classList.add('en-glissement');
        e.dataTransfer.effectAllowed = 'move';
        try { e.dataTransfer.setData('text/plain', ligne.getAttribute('data-id')); } catch (x) {}
      });
      corps.addEventListener('dragend', function () {
        if (glissee) { glissee.classList.remove('en-glissement'); }
        corps.querySelectorAll('.glisse-dessus').forEach(function (l) { l.classList.remove('glisse-dessus'); });
        glissee = null;
      });
      corps.addEventListener('dragover', function (e) {
        e.preventDefault();
        var cible = e.target.closest('.planning-op-ligne');
        corps.querySelectorAll('.glisse-dessus').forEach(function (l) { l.classList.remove('glisse-dessus'); });
        if (cible && cible !== glissee) { cible.classList.add('glisse-dessus'); }
      });
      corps.addEventListener('drop', function (e) {
        e.preventDefault();
        var cible = e.target.closest('.planning-op-ligne');
        if (cible) { cible.classList.remove('glisse-dessus'); }
        if (!glissee || !cible || cible === glissee) { return; }
        var rect = cible.getBoundingClientRect();
        var apres = (e.clientY - rect.top) > rect.height / 2;
        corps.insertBefore(glissee, apres ? cible.nextSibling : cible);
        reappliquerCouleurs();
        persister();
      });

      // Reapplique l'alternance blanc / orange selon la POSITION (les couleurs restent correctes
      // apres chaque reorganisation : 1re ligne blanche, 2e orange, 3e blanche, ...).
      function reappliquerCouleurs() {
        corps.querySelectorAll('.planning-op-ligne').forEach(function (l, i) {
          l.classList.toggle('ligne-orange', i % 2 === 1);
        });
      }

      function persister() {
        var ids = Array.prototype.map.call(corps.querySelectorAll('.planning-op-ligne'), function (l) { return l.getAttribute('data-id'); });
        var body = new URLSearchParams();
        body.set('ids', ids.join(','));
        body.set('_csrf', csrf);
        fetch(base + '/reordonner', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (!d || !d.ok) { alert((d && d.message) ? d.message : 'Reordonnancement impossible.'); return; }
            if (d.creneaux) {
              Object.keys(d.creneaux).forEach(function (id) {
                var ligne = corps.querySelector('.planning-op-ligne[data-id="' + id + '"]');
                if (ligne) { var c = ligne.querySelectorAll(':scope > span')[1]; if (c) { c.textContent = d.creneaux[id]; } }
              });
            }
          })
          .catch(function () { alert('Erreur reseau lors du reordonnancement.'); });
      }
    })();
  </script>
<?php endif; ?>
<?php endif; // fin banniere + planning operatoire (seuls elements de l'accueil du chirurgien) ?>

<?php if (!$estChirurgien || $vueSynthese): // le reste du dashboard : masque pour le chirurgien sur l'accueil, affiche dans /synthese ?>
<?php if ($estSecretaire): // raccourcis d'action du secretariat (pas de "Patient" : il ne cree pas de dossier) ?>
  <div class="d-flex gap-2 flex-wrap mb-4">
    <a href="<?= e(url('/consultations/nouvelle')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 17) ?>Nouvelle consultation</a>
    <a href="<?= e(url('/agenda/ressources')) ?>" class="sges-btn sges-btn-outline"><?= sges_icone('calendrier', 17) ?>Nouveau rendez-vous</a>
  </div>
<?php endif; ?>
<?php if (!$estInfirmier && !$estSecretaire && !$estUrgentiste): // secretaire/urgentiste : pas de rangee de stats generiques (le dashboard est centre sur leur activite dediee) ?>
  <div class="row g-3 mb-4">
    <?php if ($nbPatientsActifs !== null): ?>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="sges-stat">
          <div class="haut">
            <span class="sges-stat-icone"><?= sges_icone('utilisateur-plus', 22) ?></span>
            <div class="chiffres">
              <div class="valeur" data-compter="<?= e((string) $nbPatientsActifs) ?>"><?= e((string) $nbPatientsActifs) ?></div>
              <div class="precision">dossiers actifs</div>
            </div>
          </div>
          <div class="libelle">Patients</div>
          <a href="<?= e(url('/patients')) ?>" class="text-small">Voir les patients</a>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($nbRendezVousJour !== null): ?>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="sges-stat turquoise">
          <div class="haut">
            <span class="sges-stat-icone"><?= sges_icone('calendrier', 22) ?></span>
            <div class="chiffres">
              <div class="valeur" data-compter="<?= e((string) $nbRendezVousJour) ?>"><?= e((string) $nbRendezVousJour) ?></div>
              <div class="precision">planifies aujourd'hui</div>
            </div>
          </div>
          <div class="libelle">Rendez-vous du jour</div>
          <a href="<?= e(url('/rendez-vous')) ?>" class="text-small">Voir les rendez-vous</a>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($nbSalleAttente !== null): ?>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="sges-stat orange">
          <div class="haut">
            <span class="sges-stat-icone"><?= sges_icone('horloge', 22) ?></span>
            <div class="chiffres">
              <div class="valeur" data-compter="<?= e((string) $nbSalleAttente) ?>"><?= e((string) $nbSalleAttente) ?></div>
              <div class="precision">patients arrives</div>
            </div>
          </div>
          <div class="libelle">Salle d'attente</div>
          <a href="<?= e(url('/salle-attente')) ?>" class="text-small">Voir la salle d'attente</a>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($nbConsultationsDuJour !== null): ?>
      <div class="col-12 col-md-6 col-xl-3">
        <div class="sges-stat violet">
          <div class="haut">
            <span class="sges-stat-icone"><?= sges_icone('stethoscope', 22) ?></span>
            <div class="chiffres">
              <div class="valeur" data-compter="<?= e((string) $nbConsultationsDuJour) ?>"><?= e((string) $nbConsultationsDuJour) ?></div>
              <div class="precision">aujourd'hui</div>
            </div>
          </div>
          <div class="libelle">Consultations du jour</div>
          <a href="<?= e(url('/consultations')) ?>" class="text-small">Voir les consultations</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($estInfirmier): ?>
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
      <div class="sges-stat">
        <div class="haut">
          <span class="sges-stat-icone"><?= sges_icone('presse-papiers', 20) ?></span>
          <div class="chiffres"><div class="valeur" data-compter="<?= e((string) $soinsTotalAttendus) ?>"><?= e((string) $soinsTotalAttendus) ?></div></div>
        </div>
        <div class="libelle">Soins du jour a faire</div>
        <a href="<?= e(url('/soins')) ?>" class="text-small">Voir les soins</a>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
      <div class="sges-stat vert">
        <div class="haut">
          <span class="sges-stat-icone"><?= sges_icone('coche', 20) ?></span>
          <div class="chiffres"><div class="valeur" data-compter="<?= e((string) $soinsTotalFaits) ?>"><?= e((string) $soinsTotalFaits) ?></div></div>
        </div>
        <div class="libelle">Soins effectues</div>
        <a href="<?= e(url('/soins?etat=effectues')) ?>" class="text-small">Voir les soins</a>
      </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
      <div class="sges-stat orange">
        <div class="haut">
          <span class="sges-stat-icone"><?= sges_icone('horloge', 20) ?></span>
          <div class="chiffres"><div class="valeur" data-compter="<?= e((string) $soinsRestants) ?>"><?= e((string) $soinsRestants) ?></div></div>
        </div>
        <div class="libelle">Soins restants</div>
        <a href="<?= e(url('/soins')) ?>" class="text-small">Voir les soins a faire</a>
      </div>
    </div>
  </div>

  <div class="sges-card mb-4">
    <div class="sges-card-header d-flex justify-content-between align-items-center">
      <span>Soins a faire aujourd'hui</span>
      <a href="<?= e(url('/soins?etat=tous')) ?>" class="sges-btn sges-btn-sm sges-btn-secondary">Tous les soins</a>
    </div>
    <?php if ($soinsAFaire === []): ?>
      <div class="sges-vide">
        <?= sges_icone('coche', 30) ?>
        <h4 class="mb-1" style="font-size:16px;">Aucun soin a faire</h4>
        <p class="mb-0"><?= $soinsDuJour === [] ? 'Les actes des traitements en cours apparaitront ici chaque jour.' : 'Tous les soins du jour ont ete realises. Beau travail !' ?></p>
      </div>
    <?php else: ?>
      <div class="table-responsive sges-permet-menu">
        <table class="sges-table table-hover">
          <thead>
            <tr><th>Patient</th><th>Traitement</th><th>Medecin</th><th>Localisation</th><th>Heure prevue</th><th>Frequence</th><th>Avancement</th><th>Etat</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr>
          </thead>
          <tbody>
            <?php foreach (array_slice($soinsAFaire, 0, 8) as $soin): ?>
              <?php [$libelleEtat, $classeEtat] = $etatsSoin[$soin['etat']]; ?>
              <tr>
                <td>
                  <div class="sges-cellule-personne">
                    <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($soin['patient_prenom'], 0, 1) . mb_substr($soin['patient_nom'], 0, 1))) ?></span>
                    <div>
                      <div class="nom"><?= e($soin['patient_prenom'] . ' ' . $soin['patient_nom']) ?></div>
                      <div class="secondaire"><?= e($soin['numero_patient'] ?? '-') ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="font-weight:600;"><a href="<?= e(url('/traitements/' . $soin['traitement_id'])) ?>" class="text-reset"><?= e($soin['acte_libelle']) ?></a></div>
                  <?php $detailSoin = $soin['traitement_libelle'] . (!empty($soin['details']) ? ' - ' . $soin['details'] : ''); ?>
                  <div class="text-secondary text-small sges-cellule-detail" title="<?= e($detailSoin) ?>"><?= e($detailSoin) ?></div>
                </td>
                <td>Dr <?= e($soin['medecin_prenom'] . ' ' . $soin['medecin_nom']) ?></td>
                <td>
                  <?php if ($soin['chambre_nom'] !== null): ?>
                    <?= e($soin['service_nom'] . ' - ' . $soin['chambre_nom'] . ' - ' . $soin['lit_numero']) ?>
                  <?php else: ?>
                    <span class="text-secondary">Ambulatoire</span>
                  <?php endif; ?>
                </td>
                <td style="font-variant-numeric:tabular-nums;"><?= $soin['heure_prochaine'] !== null ? e($soin['heure_prochaine']) : ($soin['heure_debut'] !== null ? e(substr($soin['heure_debut'], 0, 5)) : '-') ?></td>
                <td style="font-variant-numeric:tabular-nums;"><?= $soin['frequence_par_jour'] !== null ? e($soin['frequence_par_jour'] . 'x / jour') : 'Ponctuel' ?></td>
                <td style="font-variant-numeric:tabular-nums;"><?= e($soin['faits_du_jour'] . ' / ' . $soin['frequence_par_jour']) ?></td>
                <td>
                  <?php if ($soin['etat'] !== 'termine'): ?>
                    <div class="sges-dropdown">
                      <button type="button" class="sges-badge-bouton <?= e($classeEtat) ?>" data-sges-dropdown-bouton
                              aria-haspopup="true" aria-expanded="false" title="Changer l'etat du soin">
                        <?= e($libelleEtat) ?><?= sges_icone('chevron-bas', 13) ?>
                      </button>
                      <div class="sges-dropdown-menu">
                        <span class="sges-dropdown-entete">Changer l'etat</span>
                        <form method="post" action="<?= e(url('/traitements/' . $soin['traitement_id'] . '/administrer')) ?>" class="m-0">
                          <?= csrf_field() ?>
                          <input type="hidden" name="acte_id" value="<?= e((string) $soin['acte_id']) ?>">
                          <input type="hidden" name="statut" value="administre">
                          <input type="hidden" name="retour" value="/">
                          <button type="submit"><?= sges_icone('coche', 15) ?>Marquer administre</button>
                        </form>
                        <button type="button" class="danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                                data-requiert-motif="1"
                                data-action="<?= e(url('/traitements/' . $soin['traitement_id'] . '/administrer?acte_id=' . $soin['acte_id'] . '&statut=probleme&retour=/')) ?>"
                                data-message="Signaler un probleme sur ce soin (<?= e($soin['acte_libelle']) ?>) ? Decrire le probleme rencontre.">
                          <?= sges_icone('alerte', 15) ?>Signaler un probleme
                        </button>
                      </div>
                    </div>
                  <?php else: ?>
                    <span class="sges-badge <?= e($classeEtat) ?>"><?= e($libelleEtat) ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="sges-actions-ligne">
                    <a href="<?= e(url('/traitements/' . $soin['traitement_id'])) ?>" class="sges-btn-icone"
                       title="Voir la fiche du traitement" aria-label="Voir la fiche du traitement"><?= sges_icone('oeil') ?></a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (($litsUrgences ?? null) !== null): // carte "Lits disponibles" en tete, avant "A trier" (interface infirmier urgentiste) ?>
  <?php $litsLibresTete = count(array_filter($litsUrgences, static fn (array $l): bool => $l['statut'] === 'libre')); ?>
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-4 col-xl-3">
      <div class="sges-stat vert">
        <div class="haut">
          <span class="sges-stat-icone"><?= sges_icone('lit', 22) ?></span>
          <div class="chiffres">
            <div class="valeur" data-compter="<?= e((string) $litsLibresTete) ?>"><?= e((string) $litsLibresTete) ?></div>
            <div class="precision">sur <?= e((string) count($litsUrgences)) ?> lits</div>
          </div>
        </div>
        <div class="libelle">Lits disponibles</div>
        <a href="<?= e(url('/hospitalisations?statut=disponible')) ?>" class="text-small">Voir les lits disponibles</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($fileUrgences !== null): // cockpit des urgences migre sur le dashboard (stats + file + recherche/filtre) ?>
  <?php include __DIR__ . '/../urgences/_cockpit.php'; ?>
<?php endif; ?>


<?php if (($litsUrgences ?? null) !== null): ?>
  <?php
  $classesLit = ['libre' => 'sges-badge-success', 'occupe' => 'sges-badge-danger', 'reserve' => 'sges-badge-warning', 'nettoyage' => 'sges-badge-info', 'maintenance' => 'sges-badge-neutral'];
  $litsOccupes = count(array_filter($litsUrgences, static fn (array $l): bool => $l['statut'] === 'occupe'));
  $litsLibres = count(array_filter($litsUrgences, static fn (array $l): bool => $l['statut'] === 'libre'));
  ?>
  <div class="sges-card mb-4">
    <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span>Salles et lits qui me sont affectes<?= $litsUrgences !== [] ? ' — ' . e((string) $litsOccupes) . ' occupe(s), ' . e((string) $litsLibres) . ' libre(s)' : '' ?></span>
      <div class="d-flex align-items-center gap-2">
        <div class="sges-recherche-table" style="max-width:260px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input type="search" placeholder="Rechercher : lit, chambre, patient..." data-sges-filtre="#tableau-lits-urgences" aria-label="Rechercher un lit" autocomplete="off">
        </div>
        <a href="<?= e(url('/hospitalisations')) ?>" class="sges-btn sges-btn-sm sges-btn-secondary">Gerer les lits</a>
      </div>
    </div>
    <?php if ($litsUrgences === []): ?>
      <div class="sges-vide">
        <?= sges_icone('lit', 30) ?>
        <h4 class="mb-1" style="font-size:16px;">Aucun lit rattache</h4>
        <p class="mb-0">Les lits de votre service apparaitront ici.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="sges-table table-hover" id="tableau-lits-urgences">
          <thead>
            <tr><th>Lit</th><th>Chambre</th><th>Service</th><th>Statut</th><th>Patient</th></tr>
          </thead>
          <tbody>
            <?php foreach ($litsUrgences as $lit): ?>
              <tr>
                <td style="font-weight:600;">Lit <?= e((string) $lit['numero']) ?></td>
                <td><?= e((string) ($lit['chambre_nom'] ?? '-')) ?></td>
                <td><?= e((string) ($lit['service_nom'] ?? '-')) ?></td>
                <td><span class="sges-badge <?= e($classesLit[$lit['statut']] ?? 'sges-badge-neutral') ?>"><?= e(ucfirst($lit['statut'])) ?></span></td>
                <td><?= !empty($lit['patient_nom']) ? e($lit['patient_prenom'] . ' ' . $lit['patient_nom']) : '<span class="text-secondary">-</span>' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if (($consultationsDuJour ?? null) !== null): ?>
  <?php $libellesStatutConsult = ['en_cours' => ['En cours', 'sges-badge-info'], 'cloturee' => ['Cloturee', 'sges-badge-success']]; ?>
  <div class="sges-card mb-4">
    <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span>Consultations du jour</span>
      <div class="sges-recherche-table" style="max-width:320px;">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="search" placeholder="Rechercher : patiente, medecin, motif..." data-sges-filtre="#tableau-consult-jour" aria-label="Rechercher une consultation" autocomplete="off">
      </div>
    </div>
    <?php if ($consultationsDuJour === []): ?>
      <div class="sges-vide">
        <?= sges_icone('stethoscope', 30) ?>
        <h4 class="mb-1" style="font-size:16px;">Aucune consultation aujourd'hui</h4>
        <p class="mb-0">Les consultations du jour de l'etablissement apparaitront ici.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="sges-table table-hover" id="tableau-consult-jour">
          <thead>
            <tr><th>Heure</th><th>Patiente</th><th>Medecin</th><th>Motif</th><th>Statut</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr>
          </thead>
          <tbody>
            <?php foreach ($consultationsDuJour as $consult): ?>
              <?php [$libStatutC, $clsStatutC] = $libellesStatutConsult[$consult['statut']] ?? [ucfirst($consult['statut']), 'sges-badge-neutral']; ?>
              <tr>
                <td style="font-variant-numeric:tabular-nums;"><?= e(date('H:i', strtotime($consult['heure_debut']))) ?></td>
                <td>
                  <div class="sges-cellule-personne">
                    <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($consult['patient_prenom'], 0, 1) . mb_substr($consult['patient_nom'], 0, 1))) ?></span>
                    <div>
                      <div class="nom"><?= e($consult['patient_prenom'] . ' ' . $consult['patient_nom']) ?></div>
                      <div class="secondaire"><?= e($consult['numero_patient'] ?? '-') ?></div>
                    </div>
                  </div>
                </td>
                <td>Dr <?= e($consult['professionnel_prenom'] . ' ' . $consult['professionnel_nom']) ?></td>
                <td><?= e(mb_strimwidth((string) $consult['motif'], 0, 50, '...')) ?></td>
                <td><span class="sges-badge <?= e($clsStatutC) ?>"><?= e($libStatutC) ?></span></td>
                <td class="text-end">
                  <a href="<?= e(url('/consultations/' . $consult['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($estSecretaire && $examensPlanning !== null): ?>
  <div class="sges-card mb-4">
    <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <span>Planning examen</span>
      <?php if ($examensPlanning !== []): ?>
        <div class="sges-recherche-table" style="max-width:320px;">
          <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
          <input type="search" placeholder="Rechercher : patiente, examen, service..." data-sges-filtre="#tableau-planning-examen" aria-label="Rechercher un examen" autocomplete="off">
        </div>
      <?php endif; ?>
    </div>
    <?php if ($examensPlanning === []): ?>
      <div class="sges-vide">
        <?= sges_icone('presse-papiers', 30) ?>
        <h4 class="mb-1" style="font-size:16px;">Aucun examen a suivre</h4>
        <p class="mb-0">Les examens prescrits et planifies de l'etablissement apparaitront ici.</p>
      </div>
    <?php else: ?>
      <div class="table-responsive">
        <table class="sges-table table-hover" id="tableau-planning-examen">
          <thead>
            <tr><th>Patiente</th><th>Examen</th><th>Service</th><th>Priorite</th><th>Statut</th></tr>
          </thead>
          <tbody>
            <?php foreach ($examensPlanning as $ex): ?>
              <?php $urgent = ($ex['priorite'] ?? '') === 'urgente'; ?>
              <tr>
                <td>
                  <div class="sges-cellule-personne">
                    <span class="sges-avatar-table"><?= e(strtoupper(mb_substr((string) $ex['patient_prenom'], 0, 1) . mb_substr((string) $ex['patient_nom'], 0, 1))) ?></span>
                    <div>
                      <div class="nom"><?= e($ex['patient_prenom'] . ' ' . $ex['patient_nom']) ?></div>
                      <div class="secondaire"><?= e($ex['numero_patient'] ?? '-') ?></div>
                    </div>
                  </div>
                </td>
                <td><?= e(\App\Models\Examen::TYPES[$ex['type_examen']] ?? ucfirst((string) $ex['type_examen'])) ?></td>
                <td><?= e($ex['service_nom'] ?? '-') ?></td>
                <td><span class="sges-badge <?= $urgent ? 'sges-badge-danger' : 'sges-badge-neutral' ?>"><?= $urgent ? 'Urgente' : 'Normale' ?></span></td>
                <td><span class="sges-badge <?= e(\App\Models\Examen::CLASSES_STATUT[$ex['statut']] ?? 'sges-badge-neutral') ?>"><?= e(\App\Models\Examen::STATUTS[$ex['statut']] ?? ucfirst((string) $ex['statut'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="row g-3">
  <?php if ($peutVoirRendezVous && $fileUrgences === null): ?>
    <div class="col-12 col-xl-5">
      <div class="sges-card h-100">
        <div class="sges-card-header">Rendez-vous des 7 derniers jours</div>
        <div class="sges-card-body">
          <?php if ($maxVolume === 0): ?>
            <div class="sges-vide">
              <?= sges_icone('graphique', 30) ?>
              <h4 class="mb-1" style="font-size:16px;">Aucune activite recente</h4>
              <p class="mb-0">Les rendez-vous des 7 derniers jours apparaitront ici.</p>
            </div>
          <?php else: ?>
            <div class="sges-barres">
              <?php foreach ($volumeParJour as $date => $nombre): ?>
                <div class="sges-barre" title="<?= e(date('d/m/Y', strtotime($date)) . ' : ' . $nombre) ?>">
                  <span class="nombre"><?= e((string) $nombre) ?></span>
                  <div class="colonne" style="height: <?= max(2, (int) round($nombre / $maxVolume * 100)) ?>%;"></div>
                  <span class="jour"><?= e($joursSemaine[date('D', strtotime($date))] ?? '') ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-12 col-xl-7">
      <div class="sges-card h-100">
        <div class="sges-card-header">Patients du jour</div>
        <?php if ($rendezVousDuJour === []): ?>
          <div class="sges-vide">
            <?= sges_icone('calendrier', 30) ?>
            <h4 class="mb-1" style="font-size:16px;">Journee libre</h4>
            <p class="mb-0">Aucun rendez-vous prevu aujourd'hui.</p>
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="sges-table table-hover">
              <thead>
                <tr>
                  <th>Heure</th>
                  <th>Patient</th>
                  <th>Professionnel</th>
                  <th>Statut</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rendezVousDuJour as $rdv): ?>
                  <?php [$libelleStatut, $classeStatut] = $libellesStatutRdv[$rdv['statut']] ?? [ucfirst($rdv['statut']), 'sges-badge-neutral']; ?>
                  <tr>
                    <td><?= e(substr($rdv['heure_rdv'], 0, 5)) ?></td>
                    <td>
                      <div class="sges-cellule-personne">
                        <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($rdv['patient_prenom'], 0, 1) . mb_substr($rdv['patient_nom'], 0, 1))) ?></span>
                        <div class="nom"><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></div>
                      </div>
                    </td>
                    <td><?= e($rdv['professionnel_nom']) ?></td>
                    <td><span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span></td>
                    <td class="text-end">
                      <a href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($monActivite !== []): ?>
    <div class="col-12">
      <div class="sges-card">
        <div class="sges-card-header">Mon activite recente</div>
        <?php foreach ($monActivite as $evenement): ?>
          <div class="sges-liste-item">
            <span class="sges-stat-icone" style="width:36px;height:36px;"><?= sges_icone('horloge', 15) ?></span>
            <div class="min-w-0">
              <div class="titre"><?= e($libellesActivite[$evenement['action']] ?? ucfirst(str_replace('_', ' ', $evenement['action']))) ?><?= $evenement['module'] !== null ? e(' - ' . str_replace('_', ' ', $evenement['module'])) : '' ?></div>
              <?php if (!empty($evenement['description'])): ?>
                <div class="description"><?= e(mb_strimwidth($evenement['description'], 0, 110, '...')) ?></div>
              <?php endif; ?>
            </div>
            <span class="date"><?= e(date('d/m H:i', strtotime($evenement['created_at']))) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php endif; // fin du reste du dashboard ?>

<?php if ($estInfirmier || (($operationsPlanning ?? null) !== null && ($peutGererBloc ?? false))): ?>
  <?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
<?php endif; ?>
