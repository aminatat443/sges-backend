<?php
$logoUrl = asset('images/logo.svg');
$val = static fn (string $cle, string $defaut = ''): string => e((string) ($donnees[$cle] ?? $defaut));
$err = static fn (string $cle): string => isset($erreurs[$cle]) ? '<div class="invalide">' . e($erreurs[$cle]) . '</div>' : '';
$prenom = (string) ($donnees['prenom'] ?? $profil['prenom'] ?? '');
$nom = (string) ($donnees['nom'] ?? $profil['nom'] ?? '');
$ddn = (string) ($donnees['date_naissance'] ?? $profil['date_naissance'] ?? '');
$sexe = (string) ($donnees['sexe'] ?? '');
?>
<div class="portail-auth-wrap">
  <div class="portail-auth" style="max-width:480px;">
    <div class="portail-auth-entete">
      <img src="<?= e($logoUrl) ?>" alt="CHU Novacare">
      <h1>Presque terminé !</h1>
      <p>Connecté avec Google en tant que <strong><?= e($profil['email']) ?></strong>. Complétez ces informations pour finaliser votre compte.</p>
    </div>

    <div class="portail-alert portail-alert-info" style="margin-bottom:16px;display:flex;gap:8px;align-items:flex-start;">
      <span style="flex-shrink:0;"><?= sges_icone('info', 18) ?></span>
      <div>Indiquez votre <strong>date de naissance</strong> exacte : elle nous permet de retrouver et de relier automatiquement votre <strong>dossier médical</strong> au CHU Novacare (consultations, examens, résultats).</div>
    </div>

    <form method="post" action="<?= e(url('/inscription/google')) ?>">
      <?= csrf_field() ?>
      <div class="portail-champs-2">
        <div class="portail-champ">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" value="<?= e($prenom) ?>" required>
          <?= $err('prenom') ?>
        </div>
        <div class="portail-champ">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" required>
          <?= $err('nom') ?>
        </div>
      </div>
      <div class="portail-champs-2">
        <div class="portail-champ">
          <label for="date_naissance">Date de naissance</label>
          <input type="date" id="date_naissance" name="date_naissance" value="<?= e($ddn) ?>" max="<?= e(date('Y-m-d')) ?>" required>
          <?= $err('date_naissance') ?>
        </div>
        <div class="portail-champ">
          <label for="sexe">Sexe</label>
          <select id="sexe" name="sexe" required>
            <option value="">—</option>
            <option value="M" <?= $sexe === 'M' ? 'selected' : '' ?>>Masculin</option>
            <option value="F" <?= $sexe === 'F' ? 'selected' : '' ?>>Féminin</option>
          </select>
          <?= $err('sexe') ?>
        </div>
      </div>
      <div class="portail-champ">
        <label for="telephone">Téléphone (facultatif)</label>
        <input type="tel" id="telephone" name="telephone" value="<?= $val('telephone') ?>" placeholder="+221 77 000 00 00">
      </div>
      <button type="submit" class="portail-btn portail-btn-primaire portail-btn-bloc portail-btn-lg" style="margin-top:6px;">Créer mon compte</button>
    </form>

    <div class="portail-auth-pied">
      <a href="<?= e(url('/connexion')) ?>">Annuler</a>
    </div>
  </div>
</div>
