<?php
$urlPage = function (int $numeroPage) use ($recherche, $filtres, $tri, $direction): string {
    $params = array_filter([
        'page' => $numeroPage,
        'q' => $recherche,
        'role' => $filtres['role_id'] ?? null,
        'etablissement' => $filtres['etablissement_id'] ?? null,
        'statut' => $filtres['statut'] ?? null,
        'tri' => $tri,
        'direction' => $direction,
    ], static fn ($valeur) => $valeur !== null && $valeur !== '');

    return url('/utilisateurs') . '?' . http_build_query($params);
};

$libellesStatuts = [
    'actif' => ['Actif', 'success'],
    'suspendu' => ['Suspendu', 'warning'],
    'desactive' => ['Desactive', 'secondary'],
];
?>
<div class="container-sges py-4">
  <div class="sges-page-entete">
    <div class="sges-entete-titre">
      <span class="sges-entete-icone"><?= sges_icone('utilisateur', 24) ?></span>
      <div>
        <h1><?= e($titre) ?></h1>
        <p class="sous-titre">Comptes du personnel, roles et acces a la plateforme.</p>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/utilisateurs/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Nouvel utilisateur</a>
    </div>
  </div>

  <form method="get" action="<?= e(url('/utilisateurs')) ?>" class="sges-card sges-filtres" role="search">
    <div class="sges-filtres-corps">
      <div class="champ champ-large">
        <label class="sges-label" for="filtre-q">Recherche</label>
        <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche) ?>"
               placeholder="Nom, prenom, email, telephone...">
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-role">Role</label>
        <select class="sges-select" id="filtre-role" name="role">
          <option value="">Tous les roles</option>
          <?php foreach ($roles as $role): ?>
            <option value="<?= e((string) $role['id']) ?>" <?= (string) ($filtres['role_id'] ?? '') === (string) $role['id'] ? 'selected' : '' ?>>
              <?= e($role['nom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if (!$estAdministrateurEtablissement): ?>
        <div class="champ">
          <label class="sges-label" for="filtre-etablissement">Etablissement</label>
          <select class="sges-select" id="filtre-etablissement" name="etablissement">
            <option value="">Tous les etablissements</option>
            <?php foreach ($etablissements as $etablissement): ?>
              <option value="<?= e((string) $etablissement['id']) ?>" <?= (string) ($filtres['etablissement_id'] ?? '') === (string) $etablissement['id'] ? 'selected' : '' ?>>
                <?= e($etablissement['nom']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="champ">
        <label class="sges-label" for="filtre-statut">Statut</label>
        <select class="sges-select" id="filtre-statut" name="statut">
          <option value="">Tous les statuts</option>
          <?php foreach ($libellesStatuts as $valeur => [$libelle, $couleur]): ?>
            <option value="<?= e($valeur) ?>" <?= ($filtres['statut'] ?? '') === $valeur ? 'selected' : '' ?>>
              <?= e($libelle) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="boutons">
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Filtrer</button>
        <a href="<?= e(url('/utilisateurs')) ?>" class="sges-btn sges-btn-doux" title="Effacer les filtres"><?= sges_icone('rotation', 16) ?>Reinitialiser</a>
      </div>
    </div>
  </form>

  <div class="sges-card">
    <div class="table-responsive">
      <table class="sges-table table-hover">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Role</th>
            <th>Etablissement</th>
            <th>Email</th>
            <th>Derniere connexion</th>
            <th>Statut</th>
            <th class="text-end"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php if ($utilisateurs === []): ?>
            <tr>
              <td colspan="7"><div class="sges-vide">Aucun utilisateur trouve.</div></td>
            </tr>
          <?php endif; ?>
          <?php foreach ($utilisateurs as $utilisateur): ?>
            <?php [$libelleStatut, $couleurStatut] = $libellesStatuts[$utilisateur['statut']] ?? [$utilisateur['statut'], 'secondary']; ?>
            <tr>
              <td>
                <div class="sges-cellule-personne">
                  <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($utilisateur['prenom'], 0, 1) . mb_substr($utilisateur['nom'], 0, 1))) ?></span>
                  <div class="nom"><?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></div>
                </div>
              </td>
              <td><?= e($utilisateur['role_nom']) ?></td>
              <td><?= e($utilisateur['etablissement_nom']) ?></td>
              <td><?= e($utilisateur['email']) ?></td>
              <td><?= e($utilisateur['derniere_connexion'] ?? 'Jamais') ?></td>
              <td><span class="badge text-bg-<?= e($couleurStatut) ?>"><?= e($libelleStatut) ?></span></td>
              <td>
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/utilisateurs/' . $utilisateur['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir" aria-label="Ouvrir"><?= sges_icone('oeil') ?></a>
                  <a href="<?= e(url('/utilisateurs/' . $utilisateur['id'] . '/modifier')) ?>" class="sges-btn-icone" title="Modifier" aria-label="Modifier"><?= sges_icone('crayon') ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-4">
    <?php include __DIR__ . '/../components/pagination.php'; ?>
  </div>
</div>
