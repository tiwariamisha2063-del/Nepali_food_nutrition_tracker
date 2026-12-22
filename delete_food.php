
<?php
session_start();

require_once "includes/db.php";
require_once "includes/notification.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    set_notification("Access denied. Only administrators can manage food items.", "error");
    header("Location: dashboard.php");
    exit;
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid food ID.");
}

$stmt = $pdo->prepare("SELECT * FROM foods WHERE id = :id");
$stmt->execute(["id" => $id]);
$food = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$food) {
    die("Food not found.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        // Protect existing diary records
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM food_logs WHERE food_id = :id"
        );
        $stmt->execute(["id" => $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            set_notification(
                "This food cannot be deleted because it is used in food diary records.",
                "error"
            );

            header("Location: food.php");
            exit;
        }

        $pdo->beginTransaction();

        // Remove associated serving options first
        $stmt = $pdo->prepare(
            "DELETE FROM food_servings WHERE food_id = :id"
        );
        $stmt->execute(["id" => $id]);

        // Delete the food
        $stmt = $pdo->prepare(
            "DELETE FROM foods WHERE id = :id"
        );
        $stmt->execute(["id" => $id]);

        $pdo->commit();

        set_notification("Food deleted successfully!", "success");
        header("Location: food.php");
        exit;

    } catch (PDOException $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        set_notification(
            "Unable to delete this food. It may be connected to other records.",
            "error"
        );

        header("Location: food.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Food - Nepalese Food Nutrition Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="delete-food-page">

<?php display_notification(); ?>

<div class="delete-food-container">

    <header class="delete-food-header">
        <div>
            <p class="delete-food-label">FOOD MANAGEMENT</p>
            <h1>Nepalese Food Nutrition Tracker</h1>
        </div>

        <a href="food.php" class="delete-food-back">Back to Food List</a>
    </header>

    <main class="delete-food-main">

        <div class="delete-food-card">

            <div class="delete-food-icon">!</div>

            <h2>Delete Food Item?</h2>

            <p class="delete-food-description">
                Are you sure you want to delete this food?
                This action cannot be undone.
            </p>

            <div class="delete-food-details">

                <p>
                    <strong>Food Name:</strong>
                    <?= htmlspecialchars($food["food_name"]) ?>
                </p>

                <p>
                    <strong>Serving Size:</strong>
                    <?= htmlspecialchars($food["serving_size"]) ?>
                </p>

            </div>

            <form method="POST"
                  action="delete_food.php?id=<?= (int) $id ?>"
                  onsubmit="return confirm('Are you sure you want to delete this food?');">

                <div class="delete-food-actions">

                    <a href="food.php" class="delete-food-cancel">
                        Cancel
                    </a>

                    <button type="submit" class="delete-food-submit">
                        Yes, Delete Food
                    </button>

                </div>

            </form>

        </div>

    </main>

    <footer class="delete-food-footer">
        Nepalese Food Nutrition Tracker
    </footer>

</div>

</body>
</html>
