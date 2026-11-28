<?php
declare(strict_types=1);

// One recipe card: photo, category, servings, title and subtitle.
// Used by the home page and the recipe library. Written with help from
// Claude (AI). See README, "AI use".
//
// Set before including this file:
//   $recipe       a row from find_recipes() or featured_recipes()
//   $heading_tag  'h2' or 'h3', to fit the headings around the card

?>
<li class="recipe-card">
  <a class="recipe-link" href="<?= e(page_link('recipe.php', ['id' => (int) $recipe['recipe_id']])) ?>">
    <?php if ($recipe['main_image'] !== ''): ?>
      <img
        src="<?= e($recipe['main_image']) ?>"
        alt="<?= e($recipe['title']) ?>"
        loading="lazy"
      >
    <?php else: ?>
      <div class="photo-placeholder" aria-hidden="true">No photo yet</div>
    <?php endif; ?>
    <p class="recipe-meta">
      <?= e($recipe['category']) ?> &middot; Serves <?= e((string) $recipe['servings']) ?>
    </p>
    <<?= $heading_tag ?> class="recipe-card-title"><?= e($recipe['title']) ?></<?= $heading_tag ?>>
    <p class="recipe-subtitle"><?= e($recipe['subtitle']) ?></p>
  </a>
</li>
