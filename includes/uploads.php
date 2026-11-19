<?php
declare(strict_types=1);

// Recipe photo uploads: check an uploaded file is a real image we allow,
// then save a clean copy of it under a name we choose.
// Written with help from Claude (AI). See README, "AI use".
//
// An upload is untrusted input. The file name and type the browser sends
// can say anything, so neither is used: the type comes from the file's
// actual content, and the saved file gets a random name with an extension
// picked by us.

// Largest upload accepted, in bytes (5 MB).
const PHOTO_MAX_BYTES = 5 * 1024 * 1024;

// Largest width or height accepted, in pixels (stops huge "image bombs").
const PHOTO_MAX_SIDE = 6000;

// Saved photos are scaled down to at most this width.
const PHOTO_SAVE_WIDTH = 1600;

// The allowlist: real image types we accept, and the extension each gets.
const PHOTO_TYPES = [
  'image/jpeg' => 'jpg',
  'image/png' => 'png',
  'image/webp' => 'webp',
];

// Folder the photos are saved in: alpha/uploads, whose .htaccess stops any
// file in it from running as code.
function photo_upload_dir(): string {
  return __DIR__ . '/../alpha/uploads';
}

// Validate one uploaded file (an entry from $_FILES) and save it.
// Returns ['path' => 'uploads/abc123.jpg', 'error' => null] on success,
// or ['path' => null, 'error' => 'message for the admin'] if it was refused.
function save_recipe_photo(array $file): array {
  // 1. Exactly one file, uploaded without errors.
  //    (An array here means someone sent several files under one name.)
  if (!isset($file['error'], $file['tmp_name']) || !is_int($file['error'])) {
    return ['path' => null, 'error' => 'Choose one image to upload.'];
  }

  if ($file['error'] === UPLOAD_ERR_NO_FILE) {
    return ['path' => null, 'error' => 'Choose an image to upload.'];
  }

  if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
    return ['path' => null, 'error' => 'That image is too large. The limit is 5 MB.'];
  }

  if ($file['error'] !== UPLOAD_ERR_OK) {
    return ['path' => null, 'error' => 'The upload didn\'t finish. Please try again.'];
  }

  // 2. The file really arrived through this form's upload, not some other path.
  $temp_path = $file['tmp_name'];
  if (!is_uploaded_file($temp_path)) {
    return ['path' => null, 'error' => 'The upload didn\'t finish. Please try again.'];
  }

  // 3. Size, measured on the server.
  if (filesize($temp_path) > PHOTO_MAX_BYTES) {
    return ['path' => null, 'error' => 'That image is too large. The limit is 5 MB.'];
  }

  // 4. The real type, read from the file's content (not its name or the
  //    browser's claim), must be on the allowlist.
  $real_type = mime_content_type($temp_path);
  if ($real_type === false || !isset(PHOTO_TYPES[$real_type])) {
    return ['path' => null, 'error' => 'Only JPEG, PNG and WebP images are allowed.'];
  }

  // 5. It must also read as an image with real dimensions of the same type.
  $image_info = getimagesize($temp_path);
  if (
    $image_info === false
    || $image_info['mime'] !== $real_type
    || $image_info[0] < 1
    || $image_info[1] < 1
  ) {
    return ['path' => null, 'error' => 'That file isn\'t a valid image.'];
  }

  if ($image_info[0] > PHOTO_MAX_SIDE || $image_info[1] > PHOTO_MAX_SIDE) {
    return ['path' => null, 'error' => 'That image is too big. Keep it under 6000 pixels on each side.'];
  }

  $extension = PHOTO_TYPES[$real_type];

  if ($extension === 'webp' && !function_exists('imagewebp')) {
    return ['path' => null, 'error' => 'This server can\'t save WebP images. Use a JPEG or PNG.'];
  }

  // 6. Decode the pixels and save a fresh copy. Only the picture survives:
  //    anything hidden in the original file (for example code tucked after
  //    the image data) is not copied.
  $image = imagecreatefromstring((string) file_get_contents($temp_path));
  if ($image === false) {
    return ['path' => null, 'error' => 'That file isn\'t a valid image.'];
  }

  if (imagesx($image) > PHOTO_SAVE_WIDTH) {
    $image = imagescale($image, PHOTO_SAVE_WIDTH);
  }

  // Keep transparency in PNG and WebP photos.
  imagealphablending($image, false);
  imagesavealpha($image, true);

  // 7. A random file name with our own extension, so the saved file can never
  //    be named something like shell.php.
  $file_name = bin2hex(random_bytes(16)) . '.' . $extension;
  $upload_dir = photo_upload_dir();

  if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
  }

  $destination = $upload_dir . '/' . $file_name;

  $saved = match ($extension) {
    'jpg' => imagejpeg($image, $destination, 85),
    'png' => imagepng($image, $destination, 6),
    'webp' => imagewebp($image, $destination, 85),
  };

  if (!$saved) {
    return ['path' => null, 'error' => 'The image couldn\'t be saved. Please try again.'];
  }

  return ['path' => 'uploads/' . $file_name, 'error' => null];
}

// Delete a photo this site uploaded, given its stored path ("uploads/...").
// The recipe images that came with the project ("images/...") are never touched.
// basename() keeps the delete inside the uploads folder.
function delete_uploaded_photo(string $stored_path): void {
  if (!str_starts_with($stored_path, 'uploads/')) {
    return;
  }

  $file = photo_upload_dir() . '/' . basename($stored_path);

  if (is_file($file)) {
    unlink($file);
  }
}
