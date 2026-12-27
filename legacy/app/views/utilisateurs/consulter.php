<?php
$libellesStatuts = [
    'actif' => ['Actif', 'sges-badge-success'],
    'suspendu' => ['Suspendu', 'sges-badge-warning'],
    'desactive' => ['Desactive', 'sges-badge-neutral'],
];
[$libelleStatut, $classeStatut] = $libellesStatuts[$utilisateur['statut']] ?? [$utilisateur['statut'], 'sges-badge-neutral'];
$initialesUtilisateur = strtoupper(mb_substr($utilisateur['prenom'], 0, 1) . mb_substr($utilisateur['nom'], 0, 1));
?>
<div class="container-sges py-4">
  <a href="<?= e(url('/utilisateurs')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Utilisateurs</a>

  <?php if ($motDePasseTemporaire !== null): ?>
    <div class="sges-alert sges-alert-warning d-flex gap-2 mb-4">
      <span class="flex-shrink-0"><?= sges_icone('bouclier', 18) ?></span>
      <div>
        <strong>Mot de passe temporaire (affiche une seule fois) :</strong>
        <code><?= e($motDePasseTemporaire) ?></code>
        <br>Transmettez-le a l'utilisateur par un canal securise. Il ne sera plus jamais affiche.
      </div>
    </div>
  <?php endif; ?>

  <div class="sges-page-entete">
    <div class="sges-entete-fiche">
      <span class="sges-avatar-grand"><?= e($initialesUtilisateur) ?></span>
      <div class="min-w-0">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <h1><?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?></h1>
          <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
        </div>
        <div class="meta">
          <span><?= e($utilisateur['role_nom']) ?></span>
          <?php if (!empty($utilisateur['etablissement_nom'])): ?>
            <span class="point" aria-hidden="true"></span>
            <span><?= e($utilisateur['etablissement_nom']) ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="actions">
      <a href="<?= e(url('/utilisateurs/' . $utilisateur['id'] . '/modifier')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('crayon', 16) ?>Modifier</a>

      <form method="post" action="<?= e(url('/utilisateurs/' . $utilisateur['id'] . '/reinitialiser-mot-de-passe')) ?>" class="d-inline m-0">
        <?= csrf_field() ?>
        <button type="submit" class="sges-btn sges-btn-secondary"><?= sges_icone('rotation', 16) ?>Reinitialiser le mot de passe</button>
      </form>

      <?php if ($utilisateur['statut'] === 'actif'): ?>
        <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-requiert-motif="1"
                data-action="<?= e(url('/utilisateurs/' . $utilisateur['id'] . '/suspendre')) ?>"
                data-message="Suspendre le compte de <?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?> ? Un motif est obligatoire.">
          <?= sges_icone('pause', 16) ?>Suspendre
        </button>
      <?php elseif ($utilisateur['statut'] === 'suspendu'): ?>
        <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-action="<?= e(url('/utilisateurs/' . $utilisateur['id'] . '/reactiver')) ?>"
                data-message="Reactiver le compte de <?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?> ?">
          <?= sges_icone('lecture', 16) ?>Reactiver
        </button>
      <?php endif; ?>

      <?php if ($utilisateur['statut'] !== 'desactive'): ?>
        <button type="button" class="sges-btn sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-requiert-motif="1"
                data-action="<?= e(url('/utilisateurs/' . $utilisateur['id'] . '/desactiver')) ?>"
                data-message="Desactiver definitivement le compte de <?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?> ? Cette action utilise le Soft Delete (aucune suppression physique) mais le compte ne sera plus utilisable. Un motif est obligatoire.">
          Desactiver
        </button>
      <?php endif; ?>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-header">Informations du compte</div>
    <div class="sges-card-body">
      <div class="sges-fiche">
        <div>
          <div class="libelle">Role</div>
          <div class="valeur"><?= e($utilisateur['role_nom']) ?></div>
        </div>
        <div>
          <div class="libelle">Etablissement</div>
          <div class="valeur <?= empty($utilisateur['etablissement_nom']) ? 'vide' : '' ?>"><?= e($utilisateur['etablissement_nom'] ?? 'Aucun') ?></div>
        </div>
        <div>
          <div class="libelle">Email</div>
          <div class="valeur"><?= e($utilisateur['email']) ?></div>
        </div>
        <div>
          <div class="libelle">Telephone</div>
          <div class="valeur <?= empty($utilisateur['telephone']) ? 'vide' : '' ?>"><?= e($utilisateur['telephone'] ?? 'Non renseigne') ?></div>
        </div>
        <div>
          <div class="libelle">Derniere connexion</div>
          <div class="valeur <?= empty($utilisateur['derniere_connexion']) ? 'vide' : '' ?>"><?= e($utilisateur['derniere_connexion'] ?? 'Jamais') ?></div>
        </div>
        <div>
          <div class="libelle">Double authentification</div>
          <div class="valeur">
            <?php if (((int) $utilisateur['deux_fa_active']) === 1): ?>
              <span class="sges-badge sges-badge-success">Activee</span>
            <?php else: ?>
              <span class="sges-badge sges-badge-neutral">Non activee</span>
            <?php endif; ?>
          </div>
        </div>
        <?php if (!empty($utilisateur['motif_statut'])): ?>
          <div style="grid-column: 1 / -1;">
            <div class="libelle">Motif du statut actuel</div>
            <div class="valeur"><?= e($utilisateur['motif_statut']) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
