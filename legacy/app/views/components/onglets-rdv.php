<?php
/**
 * Barre d'onglets Rendez-vous / Liste d'attente (#3). La liste d'attente n'a plus d'entree de
 * menu dediee : elle est integree comme onglet de l'ecran Rendez-vous. Les onglets ne s'affichent
 * que si l'utilisateur a acces aux deux modules. Definir $ongletActif avant l'inclusion.
 */
$roleIdOnglet = (int) ($_SESSION['role_id'] ?? 0);
$peutRdvOnglet = \App\Models\MatriceRbac::estAutorise($roleIdOnglet, 'rendez_vous', 'view');
$peutListeOnglet = \App\Models\MatriceRbac::estAutorise($roleIdOnglet, 'liste_attente', 'view');
$ongletActif = $ongletActif ?? 'rendez_vous';
?>
<?php if ($peutRdvOnglet && $peutListeOnglet): ?>
  <div class="sges-tabs mb-4">
    <a href="<?= e(url('/rendez-vous')) ?>" class="<?= $ongletActif === 'rendez_vous' ? 'active' : '' ?>">Rendez-vous</a>
    <a href="<?= e(url('/liste-attente')) ?>" class="<?= $ongletActif === 'liste_attente' ? 'active' : '' ?>">Liste d'attente</a>
  </div>
<?php endif; ?>
