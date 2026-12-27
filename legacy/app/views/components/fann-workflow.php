<?php
/**
 * Indicateur visuel du workflow clinique - module demo CHU Novacare.
 * Construit avec le Design System SGES (classes .sges-*, jetons --sges-*), PAS avec Tailwind,
 * afin de NE PAS modifier l'identite visuelle de SGES.
 *
 * Variables attendues :
 *   $etapeCourante (int 0..5) : derniere etape atteinte du dossier.
 *   $verrouille (bool)        : true si le dossier a recu le visa (lecture seule).
 *
 * Etapes : [Ticket paye] -> [Secretaire: RDV] -> [Interne/Sage-femme: Saisie]
 *          -> [Infirmier en Chef: Soins & Lit] -> [Infirmier de salle: Execution]
 *          -> 🔒 [Visa Specialiste/Chirurgien].
 */
$etapesWorkflow = [
    ['Ticket paye', 'Wave / Orange Money / Especes', 'carte'],
    ['Secretaire : RDV', 'Accueil, agenda, liste d\'attente', 'calendrier'],
    ['Interne / Sage-femme : Saisie', 'Anamnese, observation (brouillon)', 'crayon'],
    ['Infirmier en Chef : Soins & Lit', 'Affectation des soins, attribution du lit', 'lit'],
    ['Infirmier de salle : Execution', 'Realisation et validation des soins', 'coche'],
    ['Visa Specialiste / Chirurgien', 'Cloture, signature et envoi DPU', 'cadenas'],
];
$etapeActive = (int) ($etapeCourante ?? 0);
$dossierVerrouille = (bool) ($verrouille ?? false);
$derniere = count($etapesWorkflow) - 1;
?>
<div class="sges-workflow" role="list" aria-label="Progression du dossier patient">
  <?php foreach ($etapesWorkflow as $index => [$titre, $description, $icone]): ?>
    <?php
    $etat = $index < $etapeActive ? 'fait' : ($index === $etapeActive ? 'actif' : 'attente');
    $estVisa = $index === $derniere;
    if ($estVisa && $dossierVerrouille) { $etat = 'fait'; }
    $iconeAffichee = $etat === 'fait' ? 'coche' : ($estVisa ? 'cadenas' : $icone);
    ?>
    <div class="sges-workflow-etape <?= e($etat) ?> <?= $estVisa ? 'visa' : '' ?>" role="listitem">
      <span class="sges-workflow-puce"><?= sges_icone($iconeAffichee, 16) ?></span>
      <div class="sges-workflow-txt">
        <div class="titre"><?= e($titre) ?><?= $estVisa ? ' <span aria-hidden="true">🔒</span>' : '' ?></div>
        <div class="desc"><?= e($description) ?></div>
      </div>
    </div>
  <?php endforeach; ?>
</div>
