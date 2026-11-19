<?php
declare(strict_types=1);

// Admin: upload a recipe's photo (photo.php?id=1).
// The checks on the file itself live in includes/uploads.php.
// Written with help from Claude (AI). See README, "AI use".

require __DIR__ . '/../../includes/helpers.php';
require __DIR__ . '/../../includes/theme.php';
require __DIR__ . '/../../includes/auth.php';

// Guard: visitors who aren't logged in go to the login page and stop here.
require_login('../login.php');

require __DIR__ . '/../../includes/recipe_queries.php';
require __DIR__ . '/../../includes/recipe_writes.php';
require __DIR__ . '/../../includes/uploads.php';

// Which recipe, from the link. Must be a whole number of 1 or more.
$recipe_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
  'options' => ['min_range' => 1],
]);

$recipe = null;
$upload_error = '';
$load_failed = false;

try {
  require __DIR__ . '/../../includes/db.php';

  if (is_int($recipe_id)) {
    $recipe = find_recipe($db, $recipe_id);
  }

  if ($recipe !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // A file bigger than PHP's post_max_size arrives as an empty POST
    // (no fields at all), so catch that before the token check.
    if ($_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
      $upload_error = 'That image is too large. The limit is 5 MB.';
    } else {
      if (!csrf_is_valid(post_value('csrf_token'))) {
        http_response_code(403);
        exit('Invalid form token. Go back, reload the page and try again.');
      }

      $result = save_recipe_photo($_FILES['photo'] ?? []);

      if ($result['error'] !== null) {
        $upload_error = $result['error'];
      } else {
        try {
          // Record the new photo (prepared statement), then remove the old
          // uploaded file so replaced photos don't pile up.
          update_recipe_photo($db, $recipe_id, $result['path']);
        } catch (mysqli_sql_exception $error) {
          // The database didn't record it, so don't keep the new file either.
          delete_uploaded_photo($result['path']);
          throw $error;
        }

        delete_uploaded_photo($recipe['main_image']);
        set_flash('Updated the photo for "' . $recipe['title'] . '".');

        header('Location: index.php');
        exit;
      }
    }

    http_response_code(422);
  }
} catch (mysqli_sql_exception $error) {
  error_log($error->getMessage());
  http_response_code(500);
  $load_failed = true;
}

if (!$load_failed && $recipe === null) {
  http_response_code(404);
}

$page_title = $recipe !== null ? 'Photo for ' . $recipe['title'] : 'Recipe not found';
$current_page = 'admin';
$base_path = '../';
$page_params = ['id' => is_int($recipe_id) ? $recipe_id : null];
$footer_label = 'Week 8 — File uploads';

require __DIR__ . '/../../templates/header.php';

?>

  <p class="eyebrow"><a class="back-link" href="index.php">&larr; Recipe admin</a></p>

  <?php if ($load_failed): ?>
    <h1>Recipe photo</h1>
    <p class="errors">The photo couldn't be saved. Please try again later.</p>
  <?php elseif ($recipe === null): ?>
    <h1>Recipe not found</h1>
    <p class="empty-state">That recipe doesn't exist. <a href="index.php">Back to recipe admin</a>.</p>
  <?php else: ?>
    <h1>Recipe photo</h1>
    <p class="count"><?= e($recipe['title']) ?></p>

    <?php if ($upload_error !== ''): ?>
      <p class="errors"><?= e($upload_error) ?></p>
    <?php endif; ?>

    <div class="photo-current">
      <?php if ($recipe['main_image'] !== ''): ?>
        <img src="<?= e('../' . $recipe['main_image']) ?>" alt="Current photo of <?= e($recipe['title']) ?>">
      <?php else: ?>
        <div class="photo-placeholder" aria-hidden="true">No photo yet</div>
      <?php endif; ?>
    </div>

    <form method="POST" enctype="multipart/form-data" class="photo-form">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <label for="photo">New photo</label>
      <input
        type="file"
        id="photo"
        name="photo"
        accept="image/jpeg,image/png,image/webp"
        aria-describedby="photo-help"
        required
      >
      <p class="field-help" id="photo-help">JPEG, PNG or WebP, up to 5 MB. It replaces the current photo.</p>

      <div class="form-actions">
        <input type="submit" value="Upload photo">
        <a class="back-link" href="index.php">Cancel</a>
      </div>
    </form>
  <?php endif; ?>

<?php require __DIR__ . '/../../templates/footer.php'; ?>
