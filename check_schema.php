<?php
$content = file_get_contents('controllers/BudgetController.php');
preg_match_all('/public function ([a-zA-Z0-9_]+)/', $content, $matches);
print_r($matches[1]);
?>
