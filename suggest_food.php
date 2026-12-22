
<?php
session_start();

require_once "includes/db.php";
require_once "includes/notification.php";

// Only logged-in users can suggest foods
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$message = "";

// Get food name from search URL
$food_name = trim($_GET["food_name"] ?? "");
$food_name = substr($food_name, 0, 150);

$category = "";
$description = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $food_name = trim($_POST["food_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($food_name === "") {

        $message = "Please enter the food name.";

    } elseif (strlen($food_name) > 150) {

        $message = "Food name must not exceed 150 characters.";

    } elseif (strlen($category) > 100) {

        $message = "Category must not exceed 100 characters.";

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO food_suggestions
            (user_id, food_name, category, description)
            VALUES (:user_id, :food_name, :category, :description)
        ");

        $stmt->execute([
            "user_id" => $_SESSION["user_id"],
            "food_name" => $food_name,
            "category" => $category,
            "description" => $description
        ]);

        set_notification(
            "Your food suggestion has been submitted for admin review!",
            "success"
        );

        header("Location: suggest_food.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Suggest Food - Nepalese Food Nutrition Tracker</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="suggest-food-page">

    <?php display_notification(); ?>

    <main class="suggest-food-container">

        <header class="suggest-food-header">
            <div>
                <p class="suggest-food-label">CONTRIBUTE TO OUR DATABASE</p>
                <h1>Nepalese Food Nutrition Tracker</h1>
            </div>

            <a href="dashboard.php" class="suggest-food-back">
                Back to Dashboard
            </a>
        </header>

        <section class="suggest-food-card">

            <div class="suggest-food-heading">
                <h2>Suggest a Food</h2>

                <p>
                    Can't find a Nepalese food in our database?
                    Suggest it here for administrator review.
                </p>
            </div>

            <?php if ($message !== ""): ?>
                <p class="suggest-food-error">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="suggest_food.php"
                  class="suggest-food-form">

                <div class="suggest-food-field">
                    <label for="food_name">Food Name *</label>

                    <input
                        type="text"
                        id="food_name"
                        name="food_name"
                        maxlength="150"
                        placeholder="Enter the food name"
                        value="<?= htmlspecialchars($food_name, ENT_QUOTES, 'UTF-8') ?>"
                        required
                    >
                </div>

                <div class="suggest-food-field">
                    <label for="category">Food Category</label>

                    <input
                        type="text"
                        id="category"
                        name="category"
                        maxlength="100"
                        placeholder="Example: Traditional, Snacks, Fruits"
                        value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="suggest-food-field">
                    <label for="description">Additional Information</label>

                    <textarea
                        id="description"
                        name="description"
                        rows="5"
                        placeholder="Describe the food or provide any useful information..."
                    ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <p class="suggest-food-note">
                    Your suggestion will be reviewed by an administrator
                    before it can be added to the food database.
                </p>

                <button type="submit" class="suggest-food-submit">
                    Submit Food Suggestion
                </button>

            </form>

        </section>

        <footer class="suggest-food-footer">
            Nepalese Food Nutrition Tracker
        </footer>

    </main>

</body>
</html>
