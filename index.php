<?php
declare(strict_types=1);

// The project's top folder has no pages of its own: send visitors to the
// cookbook's home page in alpha/.
// Written with help from Claude (AI). See README, "AI use".

header('Location: alpha/index.php');
exit;
