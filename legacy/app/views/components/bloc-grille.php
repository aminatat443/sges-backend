<?php
/**
 * Grille hebdomadaire drag-and-drop du bloc operatoire (composant reutilisable).
 * Utilisee par l'ecran /bloc et par le dashboard du chirurgien (planning en mode drag-and-drop).
 * Variables attendues :
 *   $jours (array<DateTimeImmutable>), $heureDebut (int), $heureFin (int),
 *   $operationsParCellule (array 'Y-m-d_H' => operations[]), $aujourdhui (string 'Y-m-d'),
 *   $peutGerer (bool), $statuts (array libelles de statut).
 * Le style et le JS ne sont emis qu'une fois par page (garde statique).
 */
$grilleZebre = $grilleZebre ?? false; // alternance blanc/orange des lignes d'heures (dashboard)
$joursLabelsGrille = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
$classesStatutGrille = [
    'planifie' => 'sges-badge-info', 'confirme' => 'sges-badge-success', 'en_cours' => 'sges-badge-warning',
    'termine' => 'sges-badge-neutral', 'annule' => 'sges-badge-danger',
];
static $blocGrilleStyleEmis = false;
?>
<?php if (!$blocGrilleStyleEmis): $blocGrilleStyleEmis = true; ?>
<style>
  .bloc-grille { display: grid; grid-template-columns: 56px repeat(7, minmax(140px, 1fr)); border: 1px solid var(--sges-border); border-radius: var(--sges-radius-lg); overflow: hidden; min-width: 900px; }
  .bloc-entete { background: var(--sges-surface-muted); border-bottom: 1px solid var(--sges-border); border-left: 1px solid var(--sges-border); padding: 8px; text-align: center; font-size: 12px; font-weight: 600; color: var(--sges-text); }
  .bloc-entete.coin { border-left: 0; }
  .bloc-entete.est-aujourdhui { background: var(--sges-primary-50); color: var(--sges-primary-700); }
  .bloc-heure { padding: 6px 4px; font-size: 11px; color: var(--sges-text-secondary); text-align: right; border-top: 1px solid var(--sges-border); background: var(--sges-surface-muted); }
  .bloc-cellule { border-top: 1px solid var(--sges-border); border-left: 1px solid var(--sges-border); min-height: 52px; padding: 4px; display: flex; flex-direction: column; gap: 4px; transition: background .12s ease; }
  .bloc-heure.rangee-orange, .bloc-cellule.rangee-orange { background: var(--sges-warning-soft); }
  .bloc-cellule.survol { background: var(--sges-primary-50); box-shadow: inset 0 0 0 2px var(--sges-primary); }
  .bloc-op { background: var(--sges-primary-50); border: 1px solid var(--sges-primary-200); border-left: 3px solid var(--sges-primary); border-radius: var(--sges-radius-sm); padding: 4px 6px; font-size: 12px; cursor: grab; }
  .bloc-op[draggable="true"]:active { cursor: grabbing; }
  .bloc-op.deplacable:hover { box-shadow: var(--sges-shadow-sm); }
  .bloc-op-titre { font-weight: 600; color: var(--sges-text); line-height: 1.2; }
  .bloc-op-meta { color: var(--sges-text-secondary); font-size: 11px; }
  .bloc-op-actions { display: flex; gap: 4px; margin-top: 2px; }
  .bloc-op-actions a, .bloc-op-actions button { padding: 1px 4px; }
</style>
<?php endif; ?>

<div class="table-responsive">
  <div class="bloc-grille" id="bloc-grille" data-peut-gerer="<?= $peutGerer ? '1' : '0' ?>">
    <div class="bloc-entete coin"></div>
    <?php foreach ($jours as $jour): ?>
      <?php $estAuj = $jour->format('Y-m-d') === $aujourdhui; ?>
      <div class="bloc-entete<?= $estAuj ? ' est-aujourdhui' : '' ?>">
        <?= e($joursLabelsGrille[(int) $jour->format('N')]) ?> <?= e($jour->format('j') . '/' . $jour->format('n')) ?>
      </div>
    <?php endforeach; ?>

    <?php for ($h = $heureDebut; $h < $heureFin; $h++): ?>
      <?php $rangeeOrange = $grilleZebre && (($h - $heureDebut) % 2 === 1) ? ' rangee-orange' : ''; ?>
      <div class="bloc-heure<?= $rangeeOrange ?>"><?= sprintf('%02d:00', $h) ?></div>
      <?php foreach ($jours as $jour): ?>
        <?php
        $dateStr = $jour->format('Y-m-d');
        $ops = $operationsParCellule[$dateStr . '_' . $h] ?? [];
        ?>
        <div class="bloc-cellule<?= $rangeeOrange ?>" data-date="<?= e($dateStr) ?>" data-heure="<?= e((string) $h) ?>">
          <?php foreach ($ops as $op): ?>
            <div class="bloc-op<?= $peutGerer ? ' deplacable' : '' ?>" <?= $peutGerer ? 'draggable="true"' : '' ?> data-id="<?= e((string) $op['id']) ?>">
              <div class="bloc-op-titre"><?= e(date('H:i', strtotime($op['date_prevue']))) ?> · <?= e($op['intervention']) ?></div>
              <div class="bloc-op-meta"><?= e($op['patient_prenom'] . ' ' . $op['patient_nom']) ?><?= !empty($op['salle']) ? ' · ' . e($op['salle']) : '' ?></div>
              <div class="bloc-op-meta">
                <?= !empty($op['chirurgien_nom']) ? 'Dr ' . e($op['chirurgien_prenom'] . ' ' . $op['chirurgien_nom']) : '<em>Chirurgien a definir</em>' ?>
                <span class="sges-badge <?= e($classesStatutGrille[$op['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$op['statut']] ?? $op['statut']) ?></span>
              </div>
              <?php if ($peutGerer): ?>
                <div class="bloc-op-actions">
                  <a href="<?= e(url('/bloc/' . $op['id'])) ?>" class="sges-btn sges-btn-doux sges-btn-sm" title="Suivi / compte-rendu"><?= sges_icone('oeil', 14) ?></a>
                  <a href="<?= e(url('/bloc/' . $op['id'] . '/modifier')) ?>" class="sges-btn sges-btn-doux sges-btn-sm" title="Modifier"><?= sges_icone('crayon', 14) ?></a>
                  <button type="button" class="sges-btn sges-btn-doux sges-btn-sm" title="Annuler l'intervention"
                          data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                          data-action="<?= e(url('/bloc/' . $op['id'] . '/archiver')) ?>"
                          data-message="Annuler et archiver l'intervention &laquo; <?= e($op['intervention']) ?> &raquo; ? (reversible)"><?= sges_icone('corbeille', 14) ?></button>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    <?php endfor; ?>
  </div>
</div>

<?php if ($peutGerer): ?>
<script>
  (function () {
    var grille = document.getElementById('bloc-grille');
    if (!grille || grille.getAttribute('data-peut-gerer') !== '1' || grille.dataset.dndInit) { return; }
    grille.dataset.dndInit = '1';
    var base = <?= json_encode(url('/bloc')) ?>;
    var csrf = <?= json_encode(csrf_token()) ?>;
    var enCours = null;

    grille.addEventListener('dragstart', function (e) {
      var op = e.target.closest('.bloc-op');
      if (!op) { return; }
      enCours = op;
      e.dataTransfer.setData('text/plain', op.getAttribute('data-id'));
      e.dataTransfer.effectAllowed = 'move';
    });

    grille.querySelectorAll('.bloc-cellule').forEach(function (cel) {
      cel.addEventListener('dragover', function (e) { e.preventDefault(); cel.classList.add('survol'); });
      cel.addEventListener('dragleave', function () { cel.classList.remove('survol'); });
      cel.addEventListener('drop', function (e) {
        e.preventDefault();
        cel.classList.remove('survol');
        if (!enCours) { return; }
        var id = enCours.getAttribute('data-id');
        var carte = enCours;
        var corps = new URLSearchParams();
        corps.set('date', cel.getAttribute('data-date'));
        corps.set('heure', cel.getAttribute('data-heure'));
        corps.set('_csrf', csrf);
        fetch(base + '/' + id + '/deplacer', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: corps.toString() })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (data && data.ok) {
              cel.appendChild(carte);
              var titre = carte.querySelector('.bloc-op-titre');
              if (titre) {
                var h = ('0' + cel.getAttribute('data-heure')).slice(-2);
                titre.textContent = titre.textContent.replace(/^\d{2}:\d{2}/, h + ':00');
              }
            } else {
              alert((data && data.message) ? data.message : 'Deplacement impossible.');
            }
          })
          .catch(function () { alert('Erreur reseau lors du deplacement.'); });
        enCours = null;
      });
    });
  })();
</script>
<?php endif; ?>
