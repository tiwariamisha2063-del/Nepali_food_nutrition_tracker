<?php
require_once "includes/db.php";

header("Content-Type: application/json");

$food_id = filter_input(INPUT_GET, "food_id", FILTER_VALIDATE_INT);

if (!$food_id) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, serving_name, serving_grams, is_default
    FROM food_servings
    WHERE food_id = ?
    ORDER BY is_default DESC, serving_grams ASC
");

$stmt->execute([$food_id]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));