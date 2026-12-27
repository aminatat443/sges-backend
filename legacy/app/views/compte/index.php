<?php
$classesStatut = ['en_attente' => 'sges-badge-warning', 'traitee' => 'sges-badge-success', 'refusee' => 'sges-badge-danger'];
$u = $utilisateur ?? [];
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone turquoise"><?= sges_icone('utilisateur', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Consultez vos informations. Toute modification passe par une demande validee par un administrateur.</p>
    </div>
  </div>
</div>

<?php if (($ok ?? null) !== null): ?>
  <div class="sges-alert sges-alert-success"><?= sges_icone('coche', 16) ?> Votre demande a ete transmise a l'administrateur.</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-12 col-lg-6">
    <div class="sges-card">
      <div class="sges-card-header">Mes informations</div>
      <div class="sges-card-body">
        <div class="row g-3">
          <div class="col-6"><div class="text-secondary text-small">Prenom</div><div><?= e((string) ($u['prenom'] ?? '-')) ?></div></div>
          <div class="col-6"><div class="text-secondary text-small">Nom</div><div><?= e((string) ($u['nom'] ?? '-')) ?></div></div>
          <div class="col-12"><div class="text-secondary text-small">Adresse e-mail</div><div><?= e((string) ($u['email'] ?? '-')) ?></div></div>
          <div class="col-6"><div class="text-secondary text-small">Telephone</div><div><?= e((string) ($u['telephone'] ?? '-')) ?: '-' ?></div></div>
          <div class="col-6"><div class="text-secondary text-small">Role</div><div><?= e(ucfirst(str_replace('_', ' ', (string) ($_SESSION['role'] ?? '-')))) ?></div></div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-6">
    <div class="sges-card">
      <div class="sges-card-header">Demander une modification</div>
      <form method="post" action="<?= e(url('/compte/demande')) ?>">
        <div class="sges-card-body">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="sges-label" for="champ">Element a modifier</label>
            <select class="sges-select" id="champ" name="champ">
              <option value="">- Choisir -</option>
              <?php foreach ($champs as $valeur => $libelle): ?>
                <option value="<?= e($valeur) ?>" <?= ($donnees['champ'] ?? '') === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
              <?php endforeach; ?>
            </select>
            <?php if (!empty($erreurs['champ'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['champ']) ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label class="sges-label" for="valeur_souhaitee">Nouvelle valeur souhaitee</label>
            <input type="text" class="sges-input" id="valeur_souhaitee" name="valeur_souhaitee" value="<?= e((string) ($donnees['valeur_souhaitee'] ?? '')) ?>" placeholder="Ex. nouveau numero...">
            <?php if (!empty($erreurs['valeur_souhaitee'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['valeur_souhaitee']) ?></div><?php endif; ?>
          </div>
          <div class="mb-0">
            <label class="sges-label" for="motif">Motif / precisions</label>
            <textarea class="sges-input" id="motif" name="motif" rows="3" placeholder="Expliquez la raison de la demande..."><?= e((string) ($donnees['motif'] ?? '')) ?></textarea>
            <?php if (!empty($erreurs['motif'])): ?><div class="text-danger text-small mt-1"><?= e($erreurs['motif']) ?></div><?php endif; ?>
          </div>
        </div>
        <div class="sges-card-footer d-flex justify-content-end">
          <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('transfert', 16) ?>Envoyer la demande</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="sges-card mt-3">
  <div class="sges-card-header">Mes demandes</div>
  <div class="table-responsive">
    <table class="sges-table table-hover">
      <thead>
        <tr><th>Date</th><th>Element</th><th>Valeur souhaitee</th><th>Statut</th><th>Reponse</th></tr>
      </thead>
      <tbody>
        <?php if (($demandes ?? []) === []): ?>
          <tr><td colspan="5"><div class="sges-vide"><?= sges_icone('presse-papiers', 32) ?><p class="mb-0 mt-2">Aucune demande pour le moment.</p></div></td></tr>
        <?php endif; ?>
        <?php foreach ($demandes as $demande): ?>
          <tr>
            <td><?= e(date('d/m/Y', strtotime($demande['created_at']))) ?></td>
            <td><?= e($champs[$demande['champ']] ?? $demande['champ']) ?></td>
            <td><?= e((string) $demande['valeur_souhaitee']) ?></td>
            <td><span class="sges-badge <?= e($classesStatut[$demande['statut']] ?? 'sges-badge-neutral') ?>"><?= e($statuts[$demande['statut']] ?? $demande['statut']) ?></span></td>
            <td><?= !empty($demande['reponse_admin']) ? e($demande['reponse_admin']) : '<span class="text-secondary">-</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
