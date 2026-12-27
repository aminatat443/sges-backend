<div class="container-sges py-5 d-flex justify-content-center">
  <div class="sges-card" style="max-width: 480px; width: 100%;">
    <div class="sges-card-body">
      <h1 class="h3 mb-1">Configurer la double authentification</h1>
      <?php if ($obligatoire): ?>
        <div class="sges-alert sges-alert-warning">La double authentification est obligatoire pour votre role et doit etre activee avant de continuer.</div>
      <?php endif; ?>

      <p class="text-secondary">Scannez ce lien avec une application d'authentification (Google Authenticator, Authy...), ou saisissez la cle manuellement :</p>

      <div class="mb-3">
        <label class="sges-label">Cle secrete (saisie manuelle)</label>
        <input type="text" class="sges-input" value="<?= e($secret) ?>" readonly>
      </div>

      <div class="mb-3">
        <label class="sges-label">URI de provisionnement</label>
        <textarea class="sges-input" rows="2" readonly><?= e($uriProvisionnement) ?></textarea>
      </div>

      <?php if ($erreur !== null): ?>
        <div class="sges-alert sges-alert-danger"><?= e($erreur) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('/parametres/2fa/activer')) ?>">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="sges-label" for="code">Code genere par l'application</label>
          <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" class="sges-input" id="code" name="code" required autofocus
                 autocomplete="one-time-code" style="text-align:center;font-size:22px;letter-spacing:0.4em;font-variant-numeric:tabular-nums;">
        </div>
        <button type="submit" class="sges-btn sges-btn-primary w-100">Activer la double authentification</button>
      </form>
    </div>
  </div>
</div>
