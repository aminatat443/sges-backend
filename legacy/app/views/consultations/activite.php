<?php
// Suivi secretaire "Activite" : consultations + rendez-vous du mois, fusionnes. Lecture seule.
$libellesStatut = [
    // Consultations
    'en_cours' => ['En cours', 'sges-badge-info'],
    'cloturee' => ['Cloturee', 'sges-badge-success'],
    // Rendez-vous
    'planifie' => ['Planifie', 'sges-badge-info'],
    'confirme' => ['Confirme', 'sges-badge-info'],
    'arrive' => ['Arrive', 'sges-badge-warning'],
    'en_consultation' => ['En consultation', 'sges-badge-warning'],
    'termine' => ['Termine', 'sges-badge-success'],
    'reporte' => ['Reporte', 'sges-badge-neutral'],
    'annule' => ['Annule', 'sges-badge-danger'],
    'annulee' => ['Annulee', 'sges-badge-danger'],
];
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone('graphique', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre"><?= e($moisLisible) ?> : <?= e((string) $nbConsultations) ?> consultation(s), <?= e((string) $nbRendezVous) ?> rendez-vous.</p>
    </div>
  </div>
</div>

<div class="sges-card sges-filtres mb-3" role="search">
  <div class="sges-filtres-corps">
    <form method="get" action="<?= e(url('/activite')) ?>" class="champ">
      <label class="sges-label" for="mois">Mois</label>
      <select class="sges-select" id="mois" name="mois" onchange="this.form.submit()">
        <?php foreach ($optionsMois as $cle => $libelle): ?>
          <option value="<?= e($cle) ?>" <?= $cle === $mois ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button type="submit" class="sges-btn sges-btn-primary mt-2">Afficher</button></noscript>
    </form>
    <?php if ($activites !== []): ?>
      <div class="champ">
        <label class="sges-label" for="filtre-type-activite">Type</label>
        <select class="sges-select" id="filtre-type-activite" aria-label="Filtrer par type">
          <option value="">Tout afficher</option>
          <option value="consultation">Consultations</option>
          <option value="rdv">Rendez-vous</option>
        </select>
      </div>
      <div class="champ champ-large">
        <label class="sges-label" for="rech-activite">Recherche (temps réel)</label>
        <input type="search" class="sges-input" id="rech-activite" placeholder="Patiente, intervenant, motif..." autocomplete="off">
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="sges-card">
  <?php if ($activites === []): ?>
    <div class="sges-vide">
      <?= sges_icone('graphique', 30) ?>
      <h4 class="mb-1" style="font-size:16px;">Aucune activite pour <?= e($moisLisible) ?></h4>
      <p class="mb-0">Choisissez un autre mois pour consulter l'activite correspondante.</p>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="sges-table table-hover" id="tableau-activite" data-no-filtre>
        <thead>
          <tr><th>Type</th><th>Date</th><th>Heure</th><th>Patiente</th><th>Intervenant</th><th>Motif</th><th>Statut</th><th class="text-end"><span class="visually-hidden">Actions</span></th></tr>
        </thead>
        <tbody>
          <?php foreach ($activites as $a): ?>
            <?php [$libStatut, $clsStatut] = $libellesStatut[$a['statut']] ?? [ucfirst(str_replace('_', ' ', $a['statut'])), 'sges-badge-neutral']; ?>
            <tr data-type="<?= e($a['type']) ?>">
              <td>
                <?php if ($a['type'] === 'consultation'): ?>
                  <span class="sges-badge sges-badge-info">Consultation</span>
                <?php else: ?>
                  <span class="sges-badge sges-badge-accent">Rendez-vous</span>
                <?php endif; ?>
              </td>
              <td style="font-variant-numeric:tabular-nums;"><?= e(date('d/m/Y', strtotime($a['date']))) ?></td>
              <td style="font-variant-numeric:tabular-nums;"><?= e($a['heure']) ?></td>
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr((string) $a['patient_prenom'], 0, 1) . mb_substr((string) $a['patient_nom'], 0, 1))) ?></span>
                  <div>
                    <div class="nom"><?= e($a['patient_prenom'] . ' ' . $a['patient_nom']) ?></div>
                    <div class="secondaire"><?= e($a['numero_patient'] ?? '-') ?></div>
                  </div>
                </div>
              </td>
              <td><?= e($a['intervenant']) ?></td>
              <td><?= e(mb_strimwidth($a['motif'], 0, 50, '...')) ?></td>
              <td><span class="sges-badge <?= e($clsStatut) ?>"><?= e($libStatut) ?></span></td>
              <td class="text-end">
                <a href="<?= e(url($a['url'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
  // Filtre combine (type + recherche) en temps reel sur le tableau d'activite.
  (function () {
    var table = document.getElementById('tableau-activite');
    if (!table) { return; }
    var champ = document.getElementById('rech-activite');
    var selectType = document.getElementById('filtre-type-activite');
    var lignes = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-type]'));

    function normaliser(t) { return (t || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }

    function appliquer() {
      var terme = normaliser(champ ? champ.value.trim() : '');
      var type = selectType ? selectType.value : '';
      lignes.forEach(function (ligne) {
        var okTexte = terme === '' || normaliser(ligne.textContent).indexOf(terme) !== -1;
        var okType = type === '' || ligne.getAttribute('data-type') === type;
        ligne.style.display = (okTexte && okType) ? '' : 'none';
      });
    }

    if (champ) { champ.addEventListener('input', appliquer); }
    if (selectType) { selectType.addEventListener('change', appliquer); }
  })();
</script>
