<?php
$joursLabels = [1 => 'Lun', 2 => 'Mar', 3 => 'Mer', 4 => 'Jeu', 5 => 'Ven', 6 => 'Sam', 7 => 'Dim'];
$moisLabels = [1 => 'janv', 2 => 'fevr', 3 => 'mars', 4 => 'avr', 5 => 'mai', 6 => 'juin', 7 => 'juil', 8 => 'aout', 9 => 'sept', 10 => 'oct', 11 => 'nov', 12 => 'dec'];
$classesStatut = [
    'planifie' => 'sges-badge-info',
    'confirme' => 'sges-badge-success',
    'en_cours' => 'sges-badge-warning',
    'termine' => 'sges-badge-neutral',
    'annule' => 'sges-badge-danger',
];
$messagesOk = ['cree' => 'Intervention planifiee.', 'modifie' => 'Intervention mise a jour.', 'archive' => 'Intervention annulee.'];
$lienSemaine = static fn (string $date): string => url('/bloc') . '?semaine=' . $date;
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('seringue', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre"><?= $peutGerer ? 'Glissez-deposez une intervention pour la replanifier. ' : '' ?>Planning hebdomadaire des interventions.</p>
    </div>
  </div>
  <div class="actions">
    <span class="sges-puce"><?= sges_icone('seringue', 15) ?><?= e((string) $nbOperations) ?> cette semaine</span>
    <?php if ($peutCreer): ?>
      <a href="<?= e(url('/bloc/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvelle intervention</a>
    <?php endif; ?>
  </div>
</div>

<?php if (($ok ?? null) !== null && isset($messagesOk[$ok])): ?>
  <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> <?= e($messagesOk[$ok]) ?></div>
<?php endif; ?>

<div class="sges-card sges-filtres">
  <div class="sges-filtres-corps">
    <div class="champ"><span class="text-secondary text-small">Semaine du <?= e($lundi->format('j') . ' ' . $moisLabels[(int) $lundi->format('n')] . ' ' . $lundi->format('Y')) ?></span></div>
    <div class="boutons">
      <a href="<?= e($lienSemaine($semainePrecedente)) ?>" class="sges-btn sges-btn-doux"><?= sges_icone('chevron-gauche', 16) ?>Precedente</a>
      <a href="<?= e($lienSemaine($aujourdhuiLien)) ?>" class="sges-btn sges-btn-secondary">Cette semaine</a>
      <a href="<?= e($lienSemaine($semaineSuivante)) ?>" class="sges-btn sges-btn-doux">Suivante<?= sges_icone('chevron-droite', 16) ?></a>
    </div>
  </div>
</div>

<div class="sges-card">
  <?php include __DIR__ . '/../components/bloc-grille.php'; ?>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
