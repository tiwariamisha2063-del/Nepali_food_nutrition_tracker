
<?php
session_start();

require_once "includes/notification.php";
require_once "includes/db.php";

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
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $food_name = trim($_POST["food_name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $calories = $_POST["calories"] ?? "";

    // If nutrition fields are empty, use 0
    $protein = trim($_POST["protein"] ?? "0");
    $carbohydrates = trim($_POST["carbohydrates"] ?? "0");
    $fat = trim($_POST["fat"] ?? "0");

    $protein = ($protein === "") ? "0" : $protein;
    $carbohydrates = ($carbohydrates === "") ? "0" : $carbohydrates;
    $fat = ($fat === "") ? "0" : $fat;

    $serving_size = trim($_POST["serving_size"] ?? "");

    // Validate required fields
    if (
        $food_name === "" ||
        $calories === "" ||
        $serving_size === ""
    ) {
        $message = "Please fill in food name, calories, and serving size.";
        $message_type = "error";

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
        $message_type = "error";

    } else {

        try {

            $sql = "INSERT INTO foods
                    (food_name, category, calories, protein, carbohydrates, fat, serving_size)
                    VALUES
                    (:food_name, :category, :calories, :protein, :carbohydrates, :fat, :serving_size)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                "food_name" => $food_name,
                "category" => $category,
                "calories" => $calories,
                "protein" => $protein,
                "carbohydrates" => $carbohydrates,
                "fat" => $fat,
                "serving_size" => $serving_size
            ]);

            set_notification("Food added successfully!", "success");

            header("Location: add_food.php");
            exit;

        } catch (PDOException $e) {

            $message = "Unable to add food. Please try again.";
            $message_type = "error";
        }
    }

    // Show validation or database error notification
    if ($message !== "") {
        set_notification($message, $message_type);
        header("Location: add_food.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Food | Nepalese Food Nutrition Tracker</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="add-food-page">

    <?php display_notification(); ?>

    <main class="add-food-container">

        <header class="add-food-header">

            <div>
                <p class="add-food-label">
                    NEPALESE FOOD NUTRITION TRACKER
                </p>

                <h1>Add New Food</h1>

                <p>
                    Add a food item and its nutritional information to the database.
                </p>
            </div>

            <a href="food.php" class="add-food-back-link">
                ← Back to Food List
            </a>

        </header>

        <section class="add-food-card">

            <div class="add-food-card-heading">
                <h2>Food Information</h2>

                <p>
                    Enter nutritional values per the specified serving size.
                </p>
            </div>

            <form method="POST" action="add_food.php" class="add-food-form">

                <div class="add-food-field">
                    <label for="food_name">Food Name <span>*</span></label>

                    <input
                        type="text"
                        id="food_name"
                        name="food_name"
                        placeholder="Enter food name"
                        required
                    >
                </div>

                <div class="add-food-field">
                    <label for="category">Category</label>

                    <input
                        type="text"
                        id="category"
                        name="category"
                        placeholder="Example: Fruits, Grains, Vegetables"
                    >
                </div>

                <div class="add-food-divider"></div>

                <div class="add-food-section-heading">
                    <h3>Nutritional Information</h3>
                    <p>Enter the nutrition values for this food.</p>
                </div>

                <div class="add-food-nutrition-grid">

                    <div class="add-food-field">
                        <label for="calories">Calories (kcal) <span>*</span></label>

                        <input
                            type="number"
                            id="calories"
                            name="calories"
                            min="0"
                            step="0.01"
                            placeholder="0.00"
                            required
                        >
                    </div>

                    <div class="add-food-field">
                        <label for="protein">Protein (g)</label>

                        <input
                            type="number"
                            id="protein"
                            name="protein"
                            min="0"
                            step="0.01"
                            value="0"
                            class="nutrition-input"
                        >
                    </div>

                    <div class="add-food-field">
                        <label for="carbohydrates">Carbohydrates (g)</label>

                        <input
                            type="number"
                            id="carbohydrates"
                            name="carbohydrates"
                            min="0"
                            step="0.01"
                            value="0"
                            class="nutrition-input"
                        >
                    </div>

                    <div class="add-food-field">
                        <label for="fat">Fat (g)</label>

                        <input
                            type="number"
                            id="fat"
                            name="fat"
                            min="0"
                            step="0.01"
                            value="0"
                            class="nutrition-input"
                        >
                    </div>

                </div>

                <div class="add-food-divider"></div>

                <div class="add-food-field">
                    <label for="serving_size">Serving Size <span>*</span></label>

                    <div class="serving-input-wrapper">
                        <input
                            type="text"
                            id="serving_size"
                            name="serving_size"
                            placeholder="Enter serving size"
                            required
                        >

                        <span class="serving-hint">
                            Example: 100 grams, 1 cup, 1 small bowl
                        </span>
                    </div>
                </div>

                <p class="add-food-note">
                    * Required fields. Please ensure nutritional information is accurate.
                </p>

                <div class="add-food-actions">

                    <a href="food.php" class="add-food-cancel">
                        Cancel
                    </a>

                    <button type="submit" class="add-food-submit">
                        + Add Food
                    </button>

                </div>

            </form>

        </section>

        <footer class="add-food-footer">
            © <?= date("Y") ?> Nepalese Food Nutrition Tracker
        </footer>

    </main>

    <script>
        // Handle default zero in nutrition fields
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

        // Hide serving size hint when the user starts typing
        const servingInput = document.getElementById("serving_size");
        const servingWrapper = document.querySelector(".serving-input-wrapper");

        servingInput.addEventListener("input", function() {
            if (this.value.trim() !== "") {
                servingWrapper.classList.add("has-value");
            } else {
                servingWrapper.classList.remove("has-value");
            }
        });
    </script>

</body>
</html>
