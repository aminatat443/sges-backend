<?php
$libellesType = ['professionnel' => 'Professionnel', 'salle' => 'Salle', 'equipement' => 'Equipement'];
$professionnelsUniquement = $professionnelsUniquement ?? false;
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone violet"><?= sges_icone('calendrier', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre"><?= $professionnelsUniquement ? "Agenda des professionnels de l'etablissement, avec leurs disponibilites." : 'Professionnels, salles et equipements planifiables, avec leurs disponibilites.' ?></p>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/agenda/ressources/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvelle ressource</a>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div class="sges-recherche-table" style="max-width:320px;">
        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <input type="search" id="rech-ressources" placeholder="Rechercher : nom, role..." aria-label="Rechercher une ressource" autocomplete="off">
      </div>
      <?php if (!$professionnelsUniquement): ?>
        <select class="sges-select" id="filtre-type-ressource" style="max-width:200px;" aria-label="Filtrer par type">
          <option value="">Tous les types</option>
          <?php foreach ($libellesType as $valeur => $libelle): ?>
            <option value="<?= e($valeur) ?>"><?= e($libelle) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="sges-table table-hover" id="tableau-ressources" data-no-filtre>
        <thead>
          <tr>
            <th>Nom</th>
            <th>Type</th>
            <th>Duree de creneau</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($ressources === []): ?>
            <tr><td colspan="5"><div class="sges-vide">Aucune ressource planifiable enregistree.</div></td></tr>
          <?php endif; ?>
          <?php foreach ($ressources as $ressource): ?>
            <tr data-type="<?= e($ressource['type']) ?>">
              <td>
                <a href="<?= e(url('/agenda/ressources/' . $ressource['id'])) ?>"><?= e($ressource['nom']) ?></a>
                <?php if ($ressource['type'] === 'professionnel' && $ressource['professionnel_role'] !== null): ?>
                  <span class="text-secondary text-small">(<?= e(str_replace('_', ' ', $ressource['professionnel_role'])) ?>)</span>
                <?php endif; ?>
              </td>
              <td><?= e($libellesType[$ressource['type']] ?? $ressource['type']) ?></td>
              <td><?= e($ressource['duree_creneau_minutes'] !== null ? $ressource['duree_creneau_minutes'] . ' min' : 'Defaut (30 min)') ?></td>
              <td><span class="badge text-bg-<?= $ressource['statut'] === 'actif' ? 'success' : 'secondary' ?>"><?= e(ucfirst($ressource['statut'])) ?></span></td>
              <td>
                <div class="sges-actions-ligne">
                  <?php if ($ressource['type'] === 'professionnel'): ?>
                    <a href="<?= e(url('/planning?ressource=' . $ressource['id'])) ?>" class="sges-btn-icone primaire" title="Planning & prise de rendez-vous" aria-label="Planning et prise de rendez-vous"><?= sges_icone('calendrier') ?></a>
                  <?php endif; ?>
                  <a href="<?= e(url('/agenda/ressources/' . $ressource['id'])) ?>" class="sges-btn-icone" title="Disponibilites" aria-label="Disponibilites"><?= sges_icone('horloge') ?></a>
                  <?php if ($ressource['statut'] === 'actif'): ?>
                    <a href="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                    <button type="button" class="sges-btn-icone danger" title="Archiver" aria-label="Archiver"
                            data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/archiver')) ?>"
                            data-message="Archiver cette ressource ?">
                      <?= sges_icone('archive') ?>
                    </button>
                  <?php else: ?>
                    <button type="button" class="sges-btn-icone" title="Reactiver" aria-label="Reactiver"
                            data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                            data-action="<?= e(url('/agenda/ressources/' . $ressource['id'] . '/reactiver')) ?>"
                            data-message="Reactiver cette ressource ?">
                      <?= sges_icone('rotation') ?>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>

<script>
  // Recherche + filtre par type en temps reel sur le tableau des ressources planifiables.
  (function () {
    var table = document.getElementById('tableau-ressources');
    if (!table) { return; }
    var champ = document.getElementById('rech-ressources');
    var selectType = document.getElementById('filtre-type-ressource');
    var lignes = Array.prototype.slice.call(table.querySelectorAll('tbody tr[data-type]'));

    function normaliser(texte) {
      return (texte || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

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
