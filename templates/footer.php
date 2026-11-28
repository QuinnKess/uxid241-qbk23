<?php
declare(strict_types=1);

// Page bottom: closes <main> and adds the site footer.
// Written with help from Claude (AI). See README, "AI use".

?>
</main>

<footer class="site-footer">
  <span>&copy; <?= e(date('Y')) ?> <?= e(SITE_NAME) ?></span>
  <span>Quinn Kessler &middot; IDM 232 &middot; Drexel University</span>
</footer>

</body>
</html>
