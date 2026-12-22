
<?php
session_start();

require_once "includes/db.php";
require_once "includes/notification.php";

// Check whether the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Allow only administrators
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {

    set_notification(
        "Access denied. Only administrators can manage food items.",
        "error"
    );

    header("Location: dashboard.php");
    exit;
}

$message = "";

// Get the food ID from the URL
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid food ID.");
}

// Retrieve the existing food record
$stmt = $pdo->prepare("SELECT * FROM foods WHERE id = :id");
$stmt->execute(["id" => $id]);

$food = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$food) {
    die("Food not found.");
}

// Update the food when the form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $food_name = trim($_POST["food_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $calories = trim($_POST["calories"] ?? "");

    // Set empty nutrition fields to zero
    $protein = trim($_POST["protein"] ?? "0");
    $carbohydrates = trim($_POST["carbohydrates"] ?? "0");
    $fat = trim($_POST["fat"] ?? "0");

    $protein = ($protein === "") ? "0" : $protein;
    $carbohydrates = ($carbohydrates === "") ? "0" : $carbohydrates;
    $fat = ($fat === "") ? "0" : $fat;

    $serving_size = trim($_POST["serving_size"] ?? "");

    if (
        $food_name === "" ||
        $calories === "" ||
        $serving_size === ""
    ) {
        $message = "Food name, calories, and serving size are required.";

    } elseif (
        !is_numeric($calories) ||
        !is_numeric($protein) ||
        !is_numeric($carbohydrates) ||
        !is_numeric($fat) ||
        $calories < 0 ||
        $protein < 0 ||
        $carbohydrates < 0 ||
        $fat < 0
    ) {
        $message = "Nutrition values must be valid, non-negative numbers.";

    } else {

        $sql = "UPDATE foods
                SET food_name = :food_name,
                    category = :category,
                    calories = :calories,
                    protein = :protein,
                    carbohydrates = :carbohydrates,
                    fat = :fat,
                    serving_size = :serving_size
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "food_name" => $food_name,
            "category" => $category,
            "calories" => $calories,
            "protein" => $protein,
            "carbohydrates" => $carbohydrates,
            "fat" => $fat,
            "serving_size" => $serving_size,
            "id" => $id
        ]);

        set_notification("Food updated successfully!", "success");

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

    <title>Edit Food - Nepalese Food Nutrition Tracker</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <?php display_notification(); ?>

    <h1>Nepalese Food Nutrition Tracker</h1>
    <h2>Edit Food</h2>

    <?php if ($message !== ""): ?>
        <p style="color: red;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="edit_food.php?id=<?= (int) $id ?>">

        <label for="food_name">Food Name:</label><br>

        <input
            type="text"
            id="food_name"
            name="food_name"
            value="<?= htmlspecialchars($food["food_name"]) ?>"
            required
        >

        <br><br>

        <label for="category">Category:</label><br>

        <input
            type="text"
            id="category"
            name="category"
            value="<?= htmlspecialchars($food["category"] ?? "") ?>"
        >

        <br><br>

        <label for="calories">Calories (kcal):</label><br>

        <input
            type="number"
            id="calories"
            name="calories"
            min="0"
            step="0.01"
            value="<?= htmlspecialchars((string) $food["calories"]) ?>"
            required
        >

        <br><br>

        <label for="protein">Protein (g):</label><br>

        <input
            type="number"
            id="protein"
            name="protein"
            min="0"
            step="0.01"
            value="<?= htmlspecialchars((string) $food["protein"]) ?>"
            class="nutrition-input"
            required
        >

        <br><br>

        <label for="carbohydrates">Carbohydrates (g):</label><br>

        <input
            type="number"
            id="carbohydrates"
            name="carbohydrates"
            min="0"
            step="0.01"
            value="<?= htmlspecialchars((string) $food["carbohydrates"]) ?>"
            class="nutrition-input"
            required
        >

        <br><br>

        <label for="fat">Fat (g):</label><br>

        <input
            type="number"
            id="fat"
            name="fat"
            min="0"
            step="0.01"
            value="<?= htmlspecialchars((string) $food["fat"]) ?>"
            class="nutrition-input"
            required
        >

        <br><br>

        <label for="serving_size">Serving Size:</label><br>

        <input
            type="text"
            id="serving_size"
            name="serving_size"
            value="<?= htmlspecialchars($food["serving_size"]) ?>"
            required
        >

        <br><br>

        <button type="submit">Update Food</button>

    </form>

    <p><a href="food.php">Back to Food List</a></p>

    <script>
        // Handle default zero in nutrition fields
        const nutritionInputs = document.querySelectorAll(".nutrition-input");

        nutritionInputs.forEach(function(input) {

            input.addEventListener("focus", function() {
                if (this.value === "0") {
                    this.value = "";
                }
            });

            input.addEventListener("blur", function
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

$message = "";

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

    $food_name = trim($_POST["food_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $calories = trim($_POST["calories"] ?? "");
    $protein = trim($_POST["protein"] ?? "0");
    $carbohydrates = trim($_POST["carbohydrates"] ?? "0");
    $fat = trim($_POST["fat"] ?? "0");
    $serving_size = trim($_POST["serving_size"] ?? "");

    $protein = ($protein === "") ? "0" : $protein;
    $carbohydrates = ($carbohydrates === "") ? "0" : $carbohydrates;
    $fat = ($fat === "") ? "0" : $fat;

    // Keep submitted values if validation fails
    $food["food_name"] = $food_name;
    $food["category"] = $category;
    $food["calories"] = $calories;
    $food["protein"] = $protein;
    $food["carbohydrates"] = $carbohydrates;
    $food["fat"] = $fat;
    $food["serving_size"] = $serving_size;

    if ($food_name === "" || $calories === "" || $serving_size === "") {
        $message = "Food name, calories, and serving size are required.";

    } elseif (
        !is_numeric($calories) ||
        !is_numeric($protein) ||
        !is_numeric($carbohydrates) ||
        !is_numeric($fat) ||
        $calories < 0 ||
        $protein < 0 ||
        $carbohydrates < 0 ||
        $fat < 0
    ) {
        $message = "Nutrition values must be valid, non-negative numbers.";

    } else {

        $sql = "UPDATE foods
                SET food_name = :food_name,
                    category = :category,
                    calories = :calories,
                    protein = :protein,
                    carbohydrates = :carbohydrates,
                    fat = :fat,
                    serving_size = :serving_size
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            "food_name" => $food_name,
            "category" => $category,
            "calories" => $calories,
            "protein" => $protein,
            "carbohydrates" => $carbohydrates,
            "fat" => $fat,
            "serving_size" => $serving_size,
            "id" => $id
        ]);

        set_notification("Food updated successfully!", "success");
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
    <title>Edit Food - Nepalese Food Nutrition Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="edit-food-page">

<?php display_notification(); ?>

<div class="edit-food-container">

    <header class="edit-food-header">
        <div>
            <p class="edit-food-label">FOOD MANAGEMENT</p>
            <h1>Nepalese Food Nutrition Tracker</h1>
        </div>

        <a href="food.php" class="edit-food-back">Back to Food List</a>
    </header>

    <main class="edit-food-main">

        <div class="edit-food-card">

            <div class="edit-food-heading">
                <h2>Edit Food Item</h2>
                <p>Update the food details and nutritional information.</p>
            </div>

            <?php if ($message !== ""): ?>
                <p class="edit-food-error">
                    <?= htmlspecialchars($message) ?>
                </p>
            <?php endif; ?>

            <form method="POST"
                  action="edit_food.php?id=<?= (int) $id ?>"
                  class="edit-food-form">

                <div class="edit-food-field">
                    <label for="food_name">Food Name</label>
                    <input type="text" id="food_name" name="food_name"
                           value="<?= htmlspecialchars((string) $food["food_name"]) ?>"
                           required>
                </div>

                <div class="edit-food-field">
                    <label for="category">Category</label>
                    <input type="text" id="category" name="category"
                           value="<?= htmlspecialchars((string) ($food["category"] ?? "")) ?>">
                </div>

                <div class="edit-food-divider"></div>

                <h3>Nutritional Information (per 100g)</h3>

                <div class="edit-food-grid">

                    <div class="edit-food-field">
                        <label for="calories">Calories (kcal)</label>
                        <input type="number" id="calories" name="calories"
                               min="0" step="0.01"
                               value="<?= htmlspecialchars((string) $food["calories"]) ?>"
                               required>
                    </div>

                    <div class="edit-food-field">
                        <label for="protein">Protein (g)</label>
                        <input type="number" id="protein" name="protein"
                               min="0" step="0.01"
                               value="<?= htmlspecialchars((string) $food["protein"]) ?>"
                               class="nutrition-input" required>
                    </div>

                    <div class="edit-food-field">
                        <label for="carbohydrates">Carbohydrates (g)</label>
                        <input type="number" id="carbohydrates" name="carbohydrates"
                               min="0" step="0.01"
                               value="<?= htmlspecialchars((string) $food["carbohydrates"]) ?>"
                               class="nutrition-input" required>
                    </div>

                    <div class="edit-food-field">
                        <label for="fat">Fat (g)</label>
                        <input type="number" id="fat" name="fat"
                               min="0" step="0.01"
                               value="<?= htmlspecialchars((string) $food["fat"]) ?>"
                               class="nutrition-input" required>
                    </div>

                </div>

                <div class="edit-food-field">
                    <label for="serving_size">Serving Size</label>
                    <input type="text" id="serving_size" name="serving_size"
                           value="<?= htmlspecialchars((string) $food["serving_size"]) ?>"
                           required>
                </div>

                <div class="edit-food-actions">
                    <a href="food.php" class="edit-food-cancel">Cancel</a>
                    <button type="submit" class="edit-food-submit">
                        Update Food
                    </button>
                </div>

            </form>
        </div>

    </main>

    <footer class="edit-food-footer">
        Nepalese Food Nutrition Tracker
    </footer>

</div>

<script>
const nutritionInputs = document.querySelectorAll(".nutrition-input");

nutritionInputs.forEach(function(input) {
    input.addEventListener("focus", function() {
        if (this.value === "0") {
            this.value = "";
        }
    });

    input.addEventListener("blur", function() {
        if (this.value.trim() === "") {
            this.value = "0";
        }
    });
});
</script>

</body>
</html>
() {
                if (this.value.trim() === "") {
                    this.value = "0";
                }
            });

        });
    </script>

</body>
</html>
