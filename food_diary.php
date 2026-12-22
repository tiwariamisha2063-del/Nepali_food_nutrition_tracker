
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "includes/db.php";
require_once "includes/notification.php";

$user_id = $_SESSION["user_id"];
$error = "";

// Fetch all foods
$stmt = $pdo->query("
    SELECT id, food_name
    FROM foods
    ORDER BY food_name
");
$foods = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Add food to diary
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $food_id = filter_input(INPUT_POST, "food_id", FILTER_VALIDATE_INT);
    $serving_id = $_POST["serving_id"] ?? "";
    $total_grams = null;

    // Verify selected food exists
    $stmt = $pdo->prepare("
        SELECT id
        FROM foods
        WHERE id = :food_id
    ");

    $stmt->execute(["food_id" => $food_id]);
    $food_exists = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$food_id || !$food_exists) {
        $error = "Please select a valid food.";
    } else {

        // Custom serving selected
        if ($serving_id === "custom") {

            $manual_grams = filter_input(
                INPUT_POST,
                "manual_grams",
                FILTER_VALIDATE_FLOAT
            );

            if (
                $manual_grams === false ||
                $manual_grams === null ||
                $manual_grams <= 0
            ) {
                $error = "Please enter a valid serving size in grams.";
            } else {
                $total_grams = $manual_grams;
            }

        } else {

            // Existing database serving selected
            $serving_id = filter_var(
                $serving_id,
                FILTER_VALIDATE_INT
            );

            $quantity = filter_input(
                INPUT_POST,
                "quantity",
                FILTER_VALIDATE_FLOAT
            );

            if (
                !$serving_id ||
                $quantity === false ||
                $quantity === null ||
                $quantity <= 0
            ) {
                $error = "Please select a serving size and valid quantity.";
            } else {

                // Verify serving belongs to selected food
                $stmt = $pdo->prepare("
                    SELECT serving_grams
                    FROM food_servings
                    WHERE id = :serving_id
                    AND food_id = :food_id
                ");

                $stmt->execute([
                    "serving_id" => $serving_id,
                    "food_id" => $food_id
                ]);

                $serving = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$serving) {
                    $error = "Invalid food or serving selection.";
                } else {
                    $total_grams = $serving["serving_grams"] * $quantity;
                }
            }
        }
    }

    // Save food if validation succeeded
    if ($error === "" && $total_grams !== null) {

        $stmt = $pdo->prepare("
            INSERT INTO food_logs (user_id, food_id, quantity)
            VALUES (:user_id, :food_id, :quantity)
        ");

        $stmt->execute([
            "user_id" => $user_id,
            "food_id" => $food_id,
            "quantity" => $total_grams
        ]);

        set_notification(
            "Food added to your diary successfully!",
            "success"
        );

        header("Location: food_diary.php");
        exit;

    } else {

        set_notification($error, "error");

        header("Location: food_diary.php");
        exit;
    }
}


// Fetch diary entries
$stmt = $pdo->prepare("
    SELECT
        foods.food_name,
        food_logs.quantity,
        foods.calories * food_logs.quantity / 100 AS total_calories,
        foods.protein * food_logs.quantity / 100 AS total_protein,
        foods.carbohydrates * food_logs.quantity / 100 AS total_carbohydrates,
        foods.fat * food_logs.quantity / 100 AS total_fat,
        food_logs.consumed_at
    FROM food_logs
    INNER JOIN foods ON food_logs.food_id = foods.id
    WHERE food_logs.user_id = :user_id
    ORDER BY food_logs.consumed_at DESC
");

$stmt->execute(["user_id" => $user_id]);
$diary_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Today's nutrition totals
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(foods.calories * food_logs.quantity / 100), 0) AS total_calories,
        COALESCE(SUM(foods.protein * food_logs.quantity / 100), 0) AS total_protein,
        COALESCE(SUM(foods.carbohydrates * food_logs.quantity / 100), 0) AS total_carbohydrates,
        COALESCE(SUM(foods.fat * food_logs.quantity / 100), 0) AS total_fat
    FROM food_logs
    INNER JOIN foods ON food_logs.food_id = foods.id
    WHERE food_logs.user_id = :user_id
    AND DATE(food_logs.consumed_at) = CURDATE()
");

$stmt->execute(["user_id" => $user_id]);
$daily_totals = $stmt->fetch(PDO::FETCH_ASSOC);


// Fetch the logged-in user's nutrition goals
$stmt = $pdo->prepare("
    SELECT
        calories_goal,
        protein_goal,
        carbohydrates_goal,
        fat_goal
    FROM user_nutrition_goals
    WHERE user_id = :user_id
");

$stmt->execute(["user_id" => $user_id]);
$nutrition_goals = $stmt->fetch(PDO::FETCH_ASSOC);


// Prepare daily nutrition progress
$nutrition_progress = [];

if ($nutrition_goals) {

    $nutrition_progress = [
        [
            "label" => "Calories",
            "consumed" => (float)$daily_totals["total_calories"],
            "goal" => (float)$nutrition_goals["calories_goal"],
            "unit" => "kcal"
        ],
        [
            "label" => "Protein",
            "consumed" => (float)$daily_totals["total_protein"],
            "goal" => (float)$nutrition_goals["protein_goal"],
            "unit" => "g"
        ],
        [
            "label" => "Carbohydrates",
            "consumed" => (float)$daily_totals["total_carbohydrates"],
            "goal" => (float)$nutrition_goals["carbohydrates_goal"],
            "unit" => "g"
        ],
        [
            "label" => "Fat",
            "consumed" => (float)$daily_totals["total_fat"],
            "goal" => (float)$nutrition_goals["fat_goal"],
            "unit" => "g"
        ]
    ];
}


// This week's nutrition totals (Monday to Sunday)
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(foods.calories * food_logs.quantity / 100), 0) AS total_calories,
        COALESCE(SUM(foods.protein * food_logs.quantity / 100), 0) AS total_protein,
        COALESCE(SUM(foods.carbohydrates * food_logs.quantity / 100), 0) AS total_carbohydrates,
        COALESCE(SUM(foods.fat * food_logs.quantity / 100), 0) AS total_fat
    FROM food_logs
    INNER JOIN foods ON food_logs.food_id = foods.id
    WHERE food_logs.user_id = :user_id
    AND YEARWEEK(food_logs.consumed_at, 1) = YEARWEEK(CURDATE(), 1)
");

$stmt->execute(["user_id" => $user_id]);
$weekly_totals = $stmt->fetch(PDO::FETCH_ASSOC);


// This month's nutrition totals
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(foods.calories * food_logs.quantity / 100), 0) AS total_calories,
        COALESCE(SUM(foods.protein * food_logs.quantity / 100), 0) AS total_protein,
        COALESCE(SUM(foods.carbohydrates * food_logs.quantity / 100), 0) AS total_carbohydrates,
        COALESCE(SUM(foods.fat * food_logs.quantity / 100), 0) AS total_fat
    FROM food_logs
    INNER JOIN foods ON food_logs.food_id = foods.id
    WHERE food_logs.user_id = :user_id
    AND YEAR(food_logs.consumed_at) = YEAR(CURDATE())
    AND MONTH(food_logs.consumed_at) = MONTH(CURDATE())
");

$stmt->execute(["user_id" => $user_id]);
$monthly_totals = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Food Diary</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="calculator-page">

<?php display_notification(); ?>

<main class="calculator-container">

    <section class="calculator-heading">
        <p class="calculator-eyebrow">NEPALESE FOOD NUTRITION TRACKER</p>
        <h1>My Food Diary</h1>
        <p>Keep track of the food you eat and your daily nutrition.</p>
    </section>

    <!-- Add Food -->
    <section class="calculator-card">

        <h2>Add Food to Your Diary</h2>

        <p class="calculator-description">
            Search for what you ate and enter the quantity.
        </p>

        <form method="POST" class="calculator-form">

            <div class="calculator-field">

                <label for="food_search">Search Food</label>

                <input
                    type="text"
                    id="food_search"
                    placeholder="Search for a food..."
                    autocomplete="off"
                    required
                >

                <div
                    id="food_results"
                    class="food-search-results"
                ></div>

                <input
                    type="hidden"
                    name="food_id"
                    id="food_id"
                    required
                >

            </div>

            <div class="calculator-field">

                <label for="serving_id">Serving Size</label>

                <select
                    name="serving_id"
                    id="serving_id"
                    required
                    disabled
                >
                    <option value="">-- Select Food First --</option>
                </select>

            </div>

            <div
                class="calculator-field"
                id="manual_serving_field"
                hidden
            >

                <label for="manual_grams">
                    Enter Custom Amount (grams)
                </label>

                <input
                    type="number"
                    name="manual_grams"
                    id="manual_grams"
                    min="0.1"
                    step="0.1"
                    placeholder="Example: 150"
                    disabled
                >

                <small>
                    Enter the total amount of food you consumed in grams.
                </small>

            </div>

            <div
                class="calculator-field"
                id="quantity_field"
            >

                <label for="quantity">Number of Servings</label>

                <input
                    type="number"
                    name="quantity"
                    id="quantity"
                    min="0.1"
                    step="0.1"
                    value="1"
                    required
                >

            </div>

            <button type="submit" class="calculator-button">
                Add to Diary
            </button>

        </form>

    </section>


    <!-- Daily Nutrition Summary -->
    <section class="nutrition-results">

        <h2>Today's Nutrition Summary</h2>

        <p class="calculator-description">
            Your total nutrition intake for today.
        </p>

        <div class="nutrition-grid">

            <div class="nutrient-card calories-card">
                <span>Calories</span>
                <strong>
                    <?php echo number_format((float)$daily_totals["total_calories"], 2); ?>
                </strong>
                <small>kcal</small>
            </div>

            <div class="nutrient-card">
                <span>Protein</span>
                <strong>
                    <?php echo number_format((float)$daily_totals["total_protein"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

            <div class="nutrient-card">
                <span>Carbohydrates</span>
                <strong>
                    <?php echo number_format((float)$daily_totals["total_carbohydrates"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

            <div class="nutrient-card">
                <span>Fat</span>
                <strong>
                    <?php echo number_format((float)$daily_totals["total_fat"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

        </div>

    </section>


    <!-- Daily Nutrition Goal Progress -->
    <section class="nutrition-results">

        <h2>Daily Nutrition Goal Progress</h2>

        <p class="calculator-description">
            Track how much of your daily nutrition goals you have achieved.
        </p>

        <?php if ($nutrition_goals): ?>

            <div class="goal-progress-container">

                <?php foreach ($nutrition_progress as $item): ?>

                    <?php
                        $percentage = ($item["consumed"] / $item["goal"]) * 100;
                        $bar_percentage = min($percentage, 100);
                    ?>

                    <div class="goal-progress-item">

                        <div class="goal-progress-heading">

                            <strong>
                                <?php echo htmlspecialchars($item["label"]); ?>
                            </strong>

                            <span>
                                <?php echo number_format($item["consumed"], 2); ?>
                                /
                                <?php echo number_format($item["goal"], 2); ?>
                                <?php echo htmlspecialchars($item["unit"]); ?>
                            </span>

                        </div>

                        <div
                            class="goal-progress-track"
                            role="progressbar"
                            aria-label="<?php echo htmlspecialchars($item["label"]); ?> goal progress"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="<?php echo min($percentage, 100); ?>"
                        >

                            <div
                                class="goal-progress-fill"
                                style="width: <?php echo $bar_percentage; ?>%;"
                            ></div>

                        </div>

                        <p class="goal-progress-percentage">
                            <?php echo number_format($percentage, 1); ?>% of daily goal
                        </p>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p>
                You haven't set your nutrition goals yet.
                <a href="nutrition_goals.php">Set Your Nutrition Goals</a>
            </p>

        <?php endif; ?>

    </section>


    <!-- Weekly Nutrition Summary -->
    <section class="nutrition-results">

        <h2>This Week's Nutrition Summary</h2>

        <p class="calculator-description">
            Your total nutrition intake from Monday to Sunday.
        </p>

        <div class="nutrition-grid">

            <div class="nutrient-card calories-card">
                <span>Calories</span>
                <strong>
                    <?php echo number_format((float)$weekly_totals["total_calories"], 2); ?>
                </strong>
                <small>kcal</small>
            </div>

            <div class="nutrient-card">
                <span>Protein</span>
                <strong>
                    <?php echo number_format((float)$weekly_totals["total_protein"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

            <div class="nutrient-card">
                <span>Carbohydrates</span>
                <strong>
                    <?php echo number_format((float)$weekly_totals["total_carbohydrates"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

            <div class="nutrient-card">
                <span>Fat</span>
                <strong>
                    <?php echo number_format((float)$weekly_totals["total_fat"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

        </div>

    </section>


    <!-- Monthly Nutrition Summary -->
    <section class="nutrition-results">

        <h2>This Month's Nutrition Summary</h2>

        <p class="calculator-description">
            Your total nutrition intake for the current month.
        </p>

        <div class="nutrition-grid">

            <div class="nutrient-card calories-card">
                <span>Calories</span>
                <strong>
                    <?php echo number_format((float)$monthly_totals["total_calories"], 2); ?>
                </strong>
                <small>kcal</small>
            </div>

            <div class="nutrient-card">
                <span>Protein</span>
                <strong>
                    <?php echo number_format((float)$monthly_totals["total_protein"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

            <div class="nutrient-card">
                <span>Carbohydrates</span>
                <strong>
                    <?php echo number_format((float)$monthly_totals["total_carbohydrates"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

            <div class="nutrient-card">
                <span>Fat</span>
                <strong>
                    <?php echo number_format((float)$monthly_totals["total_fat"], 2); ?>
                </strong>
                <small>grams</small>
            </div>

        </div>

    </section>


    <!-- Diary Entries -->
    <section class="nutrition-results">

        <h2>My Diary Entries</h2>

        <?php if (count($diary_entries) > 0): ?>

            <div class="diary-table-wrapper">

                <table class="diary-table">

                    <thead>
                        <tr>
                            <th>Food</th>
                            <th>Quantity (g)</th>
                            <th>Calories</th>
                            <th>Protein</th>
                            <th>Carbs</th>
                            <th>Fat</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($diary_entries as $entry): ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($entry["food_name"]); ?>
                                </td>

                                <td>
                                    <?php echo number_format((float)$entry["quantity"], 2); ?>
                                </td>

                                <td>
                                    <?php echo $entry["total_calories"] !== null
                                        ? number_format((float)$entry["total_calories"], 2)
                                        : "N/A"; ?>
                                </td>

                                <td>
                                    <?php echo $entry["total_protein"] !== null
                                        ? number_format((float)$entry["total_protein"], 2)
                                        : "N/A"; ?>
                                </td>

                                <td>
                                    <?php echo $entry["total_carbohydrates"] !== null
                                        ? number_format((float)$entry["total_carbohydrates"], 2)
                                        : "N/A"; ?>
                                </td>

                                <td>
                                    <?php echo $entry["total_fat"] !== null
                                        ? number_format((float)$entry["total_fat"], 2)
                                        : "N/A"; ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($entry["consumed_at"]); ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p>No food entries yet. Add your first food above!</p>

        <?php endif; ?>

    </section>

    <p style="text-align:center;">
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

</main>


<script>

// Food data from database
const foods = <?php echo json_encode($foods); ?>;

const foodSearch = document.getElementById("food_search");
const foodResults = document.getElementById("food_results");
const foodSelect = document.getElementById("food_id");
const servingSelect = document.getElementById("serving_id");

const manualServingField = document.getElementById("manual_serving_field");
const manualGrams = document.getElementById("manual_grams");

const quantityField = document.getElementById("quantity_field");
const quantityInput = document.getElementById("quantity");


// Reset serving inputs
function resetServingInputs() {

    servingSelect.innerHTML =
        '<option value="">-- Select Food First --</option>';

    servingSelect.disabled = true;

    manualServingField.hidden = true;
    manualGrams.disabled = true;
    manualGrams.required = false;
    manualGrams.value = "";

    quantityField.hidden = false;
    quantityInput.required = true;
}


// Search foods
foodSearch.addEventListener("input", function () {

    const searchText = this.value.toLowerCase().trim();

    foodResults.innerHTML = "";
    foodSelect.value = "";

    resetServingInputs();

    if (searchText === "") {
        return;
    }

    const matchingFoods = foods.filter(food =>
        food.food_name.toLowerCase().includes(searchText)
    );

    matchingFoods.forEach(food => {

        const option = document.createElement("button");

        option.type = "button";
        option.textContent = food.food_name;
        option.className = "food-search-option";

        option.addEventListener("click", function () {

            foodSearch.value = food.food_name;
            foodSelect.value = food.id;

            foodResults.innerHTML = "";

            loadServings(food.id);

        });

        foodResults.appendChild(option);

    });

    if (matchingFoods.length === 0) {
        foodResults.textContent = "No food found.";
    }

});


// Load serving sizes
async function loadServings(foodId) {

    servingSelect.innerHTML =
        '<option value="">Loading servings...</option>';

    servingSelect.disabled = true;

    try {

        const response = await fetch(
            "get_servings.php?food_id=" + encodeURIComponent(foodId),
            {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                },
                cache: "no-store"
            }
        );

        if (!response.ok) {
            throw new Error("Server error: " + response.status);
        }

        const responseText = await response.text();

        const servings = JSON.parse(
            responseText.replace(/^\uFEFF/, "").trim()
        );

        servingSelect.innerHTML =
            '<option value="">-- Select Serving --</option>';

        if (!Array.isArray(servings)) {
            throw new Error("Invalid serving data received.");
        }

        servings.forEach(function(serving) {

            const option = document.createElement("option");

            option.value = serving.id;

            option.textContent =
                serving.serving_name + " (" +
                serving.serving_grams + " g)";

            servingSelect.appendChild(option);

        });

        // Add custom serving option
        const customOption = document.createElement("option");

        customOption.value = "custom";
        customOption.textContent = "Custom Amount (grams)";

        servingSelect.appendChild(customOption);

        servingSelect.disabled = false;

    } catch (error) {

        console.error("Serving loading error:", error);

        servingSelect.innerHTML =
            '<option value="">Could not load servings</option>';

    }

}


// Handle serving selection
servingSelect.addEventListener("change", function () {

    if (this.value === "custom") {

        manualServingField.hidden = false;
        manualGrams.disabled = false;
        manualGrams.required = true;

        quantityField.hidden = true;
        quantityInput.required = false;

        manualGrams.focus();

    } else {

        manualServingField.hidden = true;
        manualGrams.disabled = true;
        manualGrams.required = false;
        manualGrams.value = "";

        quantityField.hidden = false;
        quantityInput.required = true;
    }

});

</script>

</body>
</html>
