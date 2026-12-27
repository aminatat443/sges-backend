<?php
$joursLabels = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
$moisLabels = [1 => 'janvier', 2 => 'fevrier', 3 => 'mars', 4 => 'avril', 5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'aout', 9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'decembre'];

$statutsRdv = [
    'en_attente' => ['En attente', 'sges-badge-warning'],
    'confirme' => ['Confirme', 'sges-badge-success'],
    'reporte' => ['Reporte', 'sges-badge-warning'],
    'arrive' => ['Arrive', 'sges-badge-info'],
    'en_consultation' => ['En consultation', 'sges-badge-info'],
    'annule' => ['Annule', 'sges-badge-danger'],
    'termine' => ['Termine', 'sges-badge-neutral'],
];

/** @var \DateTimeImmutable $lundi */
$dimanche = $lundi->modify('+6 days');
$libelleSemaine = 'Semaine du ' . $lundi->format('j') . ' ' . ($moisLabels[(int) $lundi->format('n')])
    . ($lundi->format('n') !== $dimanche->format('n') ? '' : '')
    . ' au ' . $dimanche->format('j') . ' ' . ($moisLabels[(int) $dimanche->format('n')]) . ' ' . $dimanche->format('Y');

$lienSemaine = static function (string $date) use ($ressourceId, $cantonne): string {
    $params = ['semaine' => $date];
    if (!$cantonne && $ressourceId > 0) {
        $params['ressource'] = $ressourceId;
    }
    return url('/planning') . '?' . http_build_query($params);
};

$nbRdvSemaine = 0;
foreach ($rdvParJour as $liste) {
    $nbRdvSemaine += count($liste);
}
?>
<style>
  .planning-grille { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 10px; }
  .planning-jour { background: var(--sges-surface); border: 1px solid var(--sges-border); border-radius: var(--sges-radius-lg); overflow: hidden; display: flex; flex-direction: column; }
  .planning-jour.est-aujourdhui { border-color: var(--sges-primary); box-shadow: 0 0 0 1px var(--sges-primary); }
  .planning-jour-entete { padding: 8px 10px; background: var(--sges-surface-muted); border-bottom: 1px solid var(--sges-border); }
  .planning-jour.est-aujourdhui .planning-jour-entete { background: var(--sges-primary-50); }
  .planning-jour-nom { font-weight: 600; font-size: 13px; color: var(--sges-text); }
  .planning-jour-date { font-size: 12px; color: var(--sges-text-secondary); }
  .planning-jour-corps { padding: 8px; display: flex; flex-direction: column; gap: 6px; flex: 1; }
  .planning-rdv { display: block; text-decoration: none; color: inherit; background: var(--sges-primary-50); border: 1px solid var(--sges-primary-200); border-radius: var(--sges-radius); padding: 6px 8px; transition: box-shadow .15s ease; }
  .planning-rdv:hover { box-shadow: var(--sges-shadow-sm); }
  .planning-rdv-heure { font-weight: 700; font-size: 12px; color: var(--sges-primary-700); }
  .planning-rdv-patient { font-size: 13px; color: var(--sges-text); margin: 2px 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .planning-libres { margin-top: 4px; display: flex; flex-wrap: wrap; gap: 4px; }
  .planning-libre { font-size: 11px; padding: 2px 6px; border-radius: var(--sges-radius-full); background: var(--sges-success-soft); color: var(--sges-success-text); border: 1px solid transparent; }
  a.planning-libre-lien { text-decoration: none; cursor: pointer; transition: background .12s ease, box-shadow .12s ease; }
  a.planning-libre-lien:hover { background: var(--sges-success); color: #0F172A; box-shadow: var(--sges-shadow-sm); }
  .planning-op-item { display: block; text-decoration: none; color: inherit; background: var(--sges-accent-soft, #F3EEFF); border: 1px solid var(--sges-accent, #8B5CF6); border-radius: var(--sges-radius); padding: 6px 8px; margin-top: 2px; }
  .planning-op-item:hover { box-shadow: var(--sges-shadow-sm); }
  .planning-op-heure { font-weight: 700; font-size: 12px; color: var(--sges-accent, #8B5CF6); }
  .planning-vide { font-size: 12px; color: var(--sges-text-muted); text-align: center; padding: 10px 4px; }
  .planning-libres-titre { font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: var(--sges-text-muted); margin-top: 6px; }
  @media (max-width: 1100px) { .planning-grille { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
  @media (max-width: 720px) { .planning-grille { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 480px) { .planning-grille { grid-template-columns: 1fr; } }
</style>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('calendrier', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">
        <?php if ($cantonne): ?>
          Votre agenda de la semaine. Les creneaux libres sont deduits de vos disponibilites.
        <?php else: ?>
          Planning de tous les praticiens : selectionnez un praticien pour voir ses rendez-vous et ses creneaux libres.
        <?php endif; ?>
      </p>
    </div>
  </div>
  <div class="actions">
    <span class="sges-puce"><?= sges_icone('calendrier', 15) ?><?= e((string) $nbRdvSemaine) ?> rendez-vous</span>
  </div>
</div>

<form method="get" action="<?= e(url('/planning')) ?>" class="sges-card sges-filtres">
  <div class="sges-filtres-corps">
    <input type="hidden" name="semaine" value="<?= e($lundi->format('Y-m-d')) ?>">
    <?php if (!$cantonne): ?>
      <div class="champ champ-large">
        <label class="sges-label" for="ressource">Praticien</label>
        <select class="sges-select" id="ressource" name="ressource" onchange="this.form.submit()">
          <?php if ($ressources === []): ?>
            <option value="0">Aucun praticien planifiable</option>
          <?php endif; ?>
          <?php foreach ($ressources as $r): ?>
            <?php
            $nomAffiche = trim(($r['professionnel_prenom'] ?? '') . ' ' . ($r['professionnel_nom'] ?? ''));
            $nomAffiche = $nomAffiche !== '' ? $nomAffiche : ($r['nom'] ?? 'Ressource');
            $roleAffiche = $r['professionnel_role'] ?? '';
            ?>
            <option value="<?= e((string) $r['id']) ?>" <?= (int) $r['id'] === $ressourceId ? 'selected' : '' ?>>
              <?= e($nomAffiche) ?><?= $roleAffiche !== '' ? ' — ' . e(ucfirst(str_replace('_', ' ', $roleAffiche))) : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="champ champ-large">
      <label class="sges-label" for="planning-recherche">Recherche patient (temps reel)</label>
      <input type="search" class="sges-input" id="planning-recherche" placeholder="Nom, prenom ou numero de patient..." autocomplete="off">
    </div>
    <div class="boutons">
      <a href="<?= e($lienSemaine($semainePrecedente)) ?>" class="sges-btn sges-btn-doux" title="Semaine precedente"><?= sges_icone('chevron-gauche', 16) ?>Precedente</a>
      <a href="<?= e($lienSemaine($aujourdhui)) ?>" class="sges-btn sges-btn-secondary">Cette semaine</a>
      <a href="<?= e($lienSemaine($semaineSuivante)) ?>" class="sges-btn sges-btn-doux" title="Semaine suivante">Suivante<?= sges_icone('chevron-droite', 16) ?></a>
    </div>
  </div>
  <div class="sges-filtres-corps" style="padding-top:0;">
    <div class="champ"><span class="text-secondary text-small"><?= e($libelleSemaine) ?><?= $ressource !== null ? ' · ' . e(trim(($ressource['professionnel_prenom'] ?? '') . ' ' . ($ressource['professionnel_nom'] ?? '')) ?: (string) ($ressource['nom'] ?? '')) : '' ?></span></div>
  </div>
</form>

<?php if ($ressourceId <= 0): ?>
  <div class="sges-card">
    <div class="sges-vide">
      <?= sges_icone('calendrier', 36) ?>
      <?php if ($cantonne): ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun agenda rattache a votre compte</h4>
        <p class="mb-0">Aucune ressource planifiable n'est associee a votre profil. Demandez a un administrateur de creer votre agenda depuis <em>Agenda &gt; Ressources</em>.</p>
      <?php else: ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun praticien selectionne</h4>
        <p class="mb-0">Selectionnez un praticien pour afficher son planning hebdomadaire.</p>
      <?php endif; ?>
    </div>
  </div>
<?php else: ?>
  <div class="planning-grille" id="planning-grille">
    <?php foreach ($jours as $jour): ?>
      <?php
      $dateStr = $jour->format('Y-m-d');
      $jourSemaine = (int) $jour->format('N');
      $rdvsDuJour = $rdvParJour[$dateStr] ?? [];
      $libresDuJour = $creneauxParJour[$dateStr] ?? [];
      $estAujourdhui = $dateStr === $aujourdhui;
      ?>
      <div class="planning-jour<?= $estAujourdhui ? ' est-aujourdhui' : '' ?>">
        <div class="planning-jour-entete">
          <div class="planning-jour-nom"><?= e($joursLabels[$jourSemaine]) ?></div>
          <div class="planning-jour-date"><?= e($jour->format('j') . ' ' . $moisLabels[(int) $jour->format('n')]) ?></div>
        </div>
        <div class="planning-jour-corps">
          <?php
          $opsDuJour = ($operationsParJour ?? [])[$dateStr] ?? [];
          $consultsDuJour = ($consultationsParJour ?? [])[$dateStr] ?? [];
          $examensDuJour = ($examensParJour ?? [])[$dateStr] ?? [];
          $aActivite = $rdvsDuJour !== [] || $opsDuJour !== [] || $consultsDuJour !== [] || $examensDuJour !== [];
          ?>
          <?php if (!$aActivite): ?>
            <div class="planning-vide" data-planning-vide>Aucune activite</div>
          <?php endif; ?>

          <?php if ($rdvsDuJour !== []): ?>
            <div class="planning-libres-titre">Rendez-vous</div>
            <?php foreach ($rdvsDuJour as $rdv): ?>
              <?php
              [$libelleStatut, $classeStatut] = $statutsRdv[$rdv['statut']] ?? [$rdv['statut'], 'sges-badge-neutral'];
              $nomPatient = trim(($rdv['patient_prenom'] ?? '') . ' ' . ($rdv['patient_nom'] ?? ''));
              $cible = ($nomPatient . ' ' . ($rdv['numero_patient'] ?? ''));
              ?>
              <a class="planning-rdv" href="<?= e(url('/rendez-vous/' . $rdv['id'])) ?>" data-planning-nom="<?= e(mb_strtolower($cible)) ?>">
                <span class="planning-rdv-heure"><?= e(substr((string) $rdv['heure_rdv'], 0, 5)) ?></span>
                <div class="planning-rdv-patient"><?= e($nomPatient !== '' ? $nomPatient : 'Patient') ?></div>
                <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php if ($consultsDuJour !== []): ?>
            <div class="planning-libres-titre">Consultations</div>
            <?php foreach ($consultsDuJour as $c): ?>
              <?php $nomC = trim(($c['patient_prenom'] ?? '') . ' ' . ($c['patient_nom'] ?? '')); ?>
              <a class="planning-op-item" href="<?= e(url('/consultations/' . $c['id'])) ?>" data-planning-nom="<?= e(mb_strtolower($nomC . ' ' . ($c['numero_patient'] ?? ''))) ?>">
                <span class="planning-op-heure"><?= e(!empty($c['heure_debut']) ? substr((string) $c['heure_debut'], 0, 5) : '—') ?></span>
                <div class="planning-rdv-patient"><?= e($nomC !== '' ? $nomC : 'Patient') ?></div>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php if ($opsDuJour !== []): ?>
            <div class="planning-libres-titre">Operations</div>
            <?php foreach ($opsDuJour as $op): ?>
              <a class="planning-op-item" href="<?= e(url('/bloc/' . $op['id'])) ?>">
                <span class="planning-op-heure"><?= e(date('H:i', strtotime((string) $op['date_prevue']))) ?></span>
                <div class="planning-rdv-patient"><?= e(trim(($op['patient_prenom'] ?? '') . ' ' . ($op['patient_nom'] ?? '')) ?: 'Operation') ?></div>
                <?php if (!empty($op['salle'])): ?><span class="text-secondary text-small"><?= e($op['salle']) ?></span><?php endif; ?>
              </a>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php if ($examensDuJour !== []): ?>
            <div class="planning-libres-titre">Examens</div>
            <?php foreach ($examensDuJour as $ex): ?>
              <?php $nomE = trim(($ex['patient_prenom'] ?? '') . ' ' . ($ex['patient_nom'] ?? '')); ?>
              <div class="planning-op-item" data-planning-nom="<?= e(mb_strtolower($nomE . ' ' . ($ex['service_nom'] ?? ''))) ?>">
                <span class="planning-op-heure"><?= e(date('H:i', strtotime((string) $ex['date_planifiee']))) ?></span>
                <div class="planning-rdv-patient"><?= e($nomE !== '' ? $nomE : 'Patient') ?> <span class="text-secondary text-small">(<?= e($ex['service_nom'] ?? (string) $ex['type_examen']) ?>)</span></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php if ($libresDuJour !== []): ?>
            <div class="planning-libres-titre">Creneaux libres</div>
            <div class="planning-libres">
              <?php foreach ($libresDuJour as $heureLibre): ?>
                <?php if ($peutReserver ?? false): ?>
                  <a class="planning-libre planning-libre-lien"
                     href="<?= e(url('/planning/reserver?ressource=' . $ressourceId . '&date=' . $dateStr . '&heure=' . $heureLibre)) ?>"
                     title="Placer un rendez-vous ou une consultation a <?= e($heureLibre) ?>"><?= e($heureLibre) ?></a>
                <?php else: ?>
                  <span class="planning-libre"><?= e($heureLibre) ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
  (function () {
    var champ = document.getElementById('planning-recherche');
    if (!champ) { return; }
    var normaliser = function (texte) {
      return (texte || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    };
    champ.addEventListener('input', function () {
      var requete = normaliser(champ.value.trim());
      document.querySelectorAll('.planning-jour').forEach(function (colonne) {
        var rdvs = colonne.querySelectorAll('.planning-rdv');
        var visibles = 0;
        rdvs.forEach(function (item) {
          var correspond = requete === '' || normaliser(item.getAttribute('data-planning-nom')).indexOf(requete) !== -1;
          item.style.display = correspond ? '' : 'none';
          if (correspond) { visibles++; }
        });
        var vide = colonne.querySelector('[data-planning-vide]');
        if (vide && rdvs.length > 0) { vide.style.display = 'none'; }
      });
    });
  })();
</script>
