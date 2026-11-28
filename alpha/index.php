<?php
declare(strict_types=1);

// Home page: introduction, search box, category tiles and a few featured recipes.
// Written with help from Claude (AI). See README, "AI use".

require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/theme.php';
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/recipe_queries.php';

$categories = [];
$featured = [];
$load_failed = false;

// Load the data (see includes/recipe_queries.php). If the database fails,
// log the real error privately and show a generic message instead.
try {
  require __DIR__ . '/../includes/db.php';

  $categories = categories_with_counts($db);
  $featured = featured_recipes($db);
} catch (mysqli_sql_exception $error) {
  error_log($error->getMessage());
  http_response_code(500);
  $load_failed = true;
}

$total_recipes = array_sum(array_column($categories, 'recipe_count'));

// The first featured recipe is the large photo at the top; the rest go in the grid.
$hero = $featured[0] ?? null;
$picks = array_slice($featured, 1);

$page_title = 'Home';
$current_page = 'home';
$main_class = 'wide';

require __DIR__ . '/../templates/header.php';

?>

  <section class="home-hero">
    <div class="home-hero-text">
      <?php if (!$load_failed): ?>
        <p class="eyebrow">[ <?= e((string) $total_recipes) ?> recipes &middot; <?= e((string) count($categories)) ?> categories ]</p>
      <?php endif; ?>
      <h1>Dinner, <em>sorted.</em></h1>
      <p class="home-lede">
        Home-cooked dinners with every ingredient and step laid out.
        Search for what's already in your fridge, or browse by category.
      </p>

      <form class="search-form home-search" action="recipes.php" method="get" role="search">
        <label for="q" class="visually-hidden">Search recipes</label>
        <input
          type="search"
          id="q"
          name="q"
          placeholder="Try &quot;garlic&quot; or &quot;pasta&quot;"
          maxlength="100"
        >
        <button type="submit">Search</button>
      </form>
    </div>

    <?php if ($hero !== null): ?>
      <a class="home-feature" href="<?= e(page_link('recipe.php', ['id' => (int) $hero['recipe_id']])) ?>">
        <img src="<?= e($hero['main_image']) ?>" alt="<?= e($hero['title']) ?>">
        <span class="home-feature-caption">
          <span class="recipe-meta">Tonight's pick &middot; <?= e($hero['category']) ?></span>
          <span class="home-feature-title"><?= e($hero['title']) ?></span>
        </span>
      </a>
    <?php endif; ?>
  </section>

  <?php if ($load_failed): ?>

    <p class="errors">The recipes couldn't be loaded. Please try again later.</p>

  <?php else: ?>

    <section class="home-section" aria-labelledby="categories-heading">
      <div class="section-head">
        <h2 id="categories-heading">Browse by category</h2>
      </div>
      <ul class="category-tiles">
        <?php foreach ($categories as $category): ?>
          <li>
            <a href="<?= e(page_link('recipes.php', ['category' => (int) $category['category_id']])) ?>">
              <?php if ($category['cover_image'] !== null): ?>
                <img src="<?= e($category['cover_image']) ?>" alt="" loading="lazy">
              <?php endif; ?>
              <span class="tile-name"><?= e($category['name']) ?></span>
              <span class="tile-count">
                <?= e((string) $category['recipe_count']) ?> <?= (int) $category['recipe_count'] === 1 ? 'recipe' : 'recipes' ?>
              </span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>

    <?php if ($picks !== []): ?>
      <section class="home-section" aria-labelledby="picks-heading">
        <div class="section-head">
          <h2 id="picks-heading">Fresh picks</h2>
          <a class="see-all" href="recipes.php">See all <?= e((string) $total_recipes) ?> recipes &rarr;</a>
        </div>
        <?php $heading_tag = 'h3'; ?>
        <ul class="recipe-grid">
          <?php foreach ($picks as $recipe): ?>
            <?php require __DIR__ . '/../templates/recipe_card.php'; ?>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

  <?php endif; ?>

<?php require __DIR__ . '/../templates/footer.php'; ?>
