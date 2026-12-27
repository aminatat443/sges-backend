<?php
$libellesCategorie = [
    'patient' => 'Dossier',
    'allergie' => 'Allergie',
    'antecedent' => 'Antecedent',
    'vaccination' => 'Vaccination',
    'document' => 'Document',
    'contact_urgence' => "Contact d'urgence",
    'assurance' => 'Assurance',
    'carte' => 'Carte patient',
    'transfert' => 'Transfert',
    'fusion' => 'Fusion',
    'acces' => 'Acces au dossier',
    'consultation' => 'Consultation',
    'traitement' => 'Traitement',
];
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/patients/' . $patient['id'] . '/360')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Vue 360°</a>

  <div class="sges-page-entete">
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Historique chronologique unifie de tous les evenements du dossier medical.</p>
    </div>
  </div>

  <form method="get" action="<?= e(url('/patients/' . $patient['id'] . '/timeline')) ?>" class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps">
      <div class="champ champ-large">
        <label class="sges-label" for="filtre-q">Recherche</label>
        <input type="search" class="sges-input" id="filtre-q" name="q" placeholder="Rechercher un evenement..." value="<?= e($recherche) ?>">
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-categorie">Categorie</label>
        <select class="sges-select" id="filtre-categorie" name="categorie">
          <option value="">Toutes les categories</option>
          <?php foreach ($categoriesDisponibles as $categorie): ?>
            <option value="<?= e($categorie) ?>" <?= $categorieFiltre === $categorie ? 'selected' : '' ?>>
              <?= e($libellesCategorie[$categorie] ?? $categorie) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="boutons">
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
        <a href="<?= e(url('/patients/' . $patient['id'] . '/timeline')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
      </div>
    </div>
  </form>

  <div class="sges-card">
    <div class="sges-card-body">
      <?php if ($evenements === []): ?>
        <div class="sges-vide">
          <?= sges_icone('horloge', 36) ?>
          <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun evenement</h4>
          <p class="mb-0">Les evenements du dossier apparaitront ici au fil de l'eau.</p>
        </div>
      <?php else: ?>
        <div class="sges-timeline">
          <?php
          $jourCourant = null;
          foreach ($evenements as $evenement):
              $jour = (new DateTime($evenement['date']))->format('d/m/Y');
              if ($jour !== $jourCourant):
                  $jourCourant = $jour;
          ?>
            <div class="sges-timeline-jour"><?= e($jourCourant) ?></div>
          <?php endif; ?>
            <div class="sges-timeline-item">
              <span class="badge text-bg-<?= e($evenement['couleur']) ?>"><?= e($libellesCategorie[$evenement['categorie']] ?? $evenement['categorie']) ?></span>
              <?php if ($evenement['lien'] !== null): ?>
                <a href="<?= e(url($evenement['lien'])) ?>"><?= e($evenement['titre']) ?></a>
              <?php else: ?>
                <span><?= e($evenement['titre']) ?></span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
