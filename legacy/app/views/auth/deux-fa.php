<div class="container-sges py-5 d-flex justify-content-center">
  <div class="sges-card" style="max-width: 420px; width: 100%;">
    <div class="sges-card-body">
      <div class="d-flex justify-content-center mb-3">
        <span class="sges-stat-icone" style="width:52px;height:52px;border-radius:14px;"><?= sges_icone('bouclier', 24) ?></span>
      </div>
      <h1 class="h3 text-center mb-1">Verification en deux etapes</h1>
      <p class="text-secondary text-center mb-4">Saisissez le code a 6 chiffres de votre application d'authentification.</p>

      <?php if ($erreur !== null): ?>
        <div class="sges-alert sges-alert-danger"><?= e($erreur) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('/connexion/2fa')) ?>">
        <?= csrf_field() ?>

        <div class="mb-3">
          <label class="sges-label" for="code">Code</label>
          <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" class="sges-input" id="code" name="code" required autofocus
                 autocomplete="one-time-code" style="text-align:center;font-size:22px;letter-spacing:0.4em;font-variant-numeric:tabular-nums;">
        </div>

        <button type="submit" class="sges-btn sges-btn-primary w-100">Verifier</button>
      </form>
    </div>
  </div>
</div>
