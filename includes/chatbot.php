<?php
/** includes/chatbot.php - Assistant (chatbot) flottant en bas à gauche. Inclus dans footer.php (frontoffice) et layout_admin.php.
 *  Aucun script inline (CSP) : tout est dans assets/js/chatbot.js. */
$cbLogged = !empty($_SESSION['user_id']) ? '1' : '0';
$cbAdmin  = (($_SESSION['role'] ?? '') === 'admin') ? '1' : '0';
?>
<link rel="stylesheet" href="assets/css/chatbot.css">
<div id="pk-chat" class="pk-chat" data-logged="<?= $cbLogged ?>" data-admin="<?= $cbAdmin ?>">
  <button type="button" class="pk-chat-fab" id="pk-chat-fab" aria-label="Open assistant" aria-expanded="false" aria-controls="pk-chat-panel">
    <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="currentColor" d="M12 2C6.48 2 2 5.92 2 10.75c0 2.5 1.2 4.74 3.12 6.33L4 21.5l4.3-2.1c1.1.3 2.3.46 3.7.46 5.52 0 10-3.92 10-8.75S17.52 2 12 2z"/></svg>
    <span class="pk-chat-fab-label">Aide</span>
  </button>
  <section class="pk-chat-panel" id="pk-chat-panel" role="dialog" aria-label="Parkini assistant" hidden>
    <header class="pk-chat-head">
      <div class="pk-chat-title"><span class="pk-chat-dot"></span><strong>Parkini Assistant</strong></div>
      <div class="pk-chat-lang" role="group" aria-label="Language">
        <button type="button" data-lang="fr">FR</button>
        <button type="button" data-lang="tn">TN</button>
        <button type="button" data-lang="en">EN</button>
      </div>
      <button type="button" class="pk-chat-close" id="pk-chat-close" aria-label="Close">&times;</button>
    </header>
    <div class="pk-chat-body" id="pk-chat-body" aria-live="polite"></div>
    <div class="pk-chat-chips" id="pk-chat-chips"></div>
    <form class="pk-chat-form" id="pk-chat-form" autocomplete="off">
      <input type="text" id="pk-chat-input" maxlength="200" aria-label="Message">
      <button type="submit" aria-label="Send">&#10148;</button>
    </form>
  </section>
</div>
<script src="assets/js/chatbot.js" defer></script>
