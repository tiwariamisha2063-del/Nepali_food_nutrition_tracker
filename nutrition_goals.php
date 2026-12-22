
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

// Save nutrition goals
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $calories = filter_input(INPUT_POST, "calories_goal", FILTER_VALIDATE_FLOAT);
    $protein = filter_input(INPUT_POST, "protein_goal", FILTER_VALIDATE_FLOAT);
    $carbohydrates = filter_input(INPUT_POST, "carbohydrates_goal", FILTER_VALIDATE_FLOAT);
    $fat = filter_input(INPUT_POST, "fat_goal", FILTER_VALIDATE_FLOAT);

    if (
        $calories === false || $calories === null || $calories <= 0 ||
        $protein === false || $protein === null || $protein <= 0 ||
        $carbohydrates === false || $carbohydrates === null || $carbohydrates <= 0 ||
        $fat === false || $fat === null || $fat <= 0
    ) {

        $error = "Please enter valid positive values for all nutrition goals.";

        set_notification($error, "error");

    } else {

        $stmt = $pdo->prepare("
            INSERT INTO user_nutrition_goals
            (
                user_id,
                calories_goal,
                protein_goal,
                carbohydrates_goal,
                fat_goal
            )
            VALUES (?, ?, ?, ?, ?)

            ON DUPLICATE KEY UPDATE
                calories_goal = VALUES(calories_goal),
                protein_goal = VALUES(protein_goal),
                carbohydrates_goal = VALUES(carbohydrates_goal),
                fat_goal = VALUES(fat_goal)
        ");

        $stmt->execute([
            $user_id,
            $calories,
            $protein,
            $carbohydrates,
            $fat
        ]);

        set_notification(
            "Your nutrition goals have been saved to your account! You can view your progress in your Food Diary.",
            "success"
        );

        header("Location: nutrition_goals.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Nutrition Goals</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="diary-page">

<?php display_notification(8000); ?>

<main class="calculator-container">

    <!-- Page Header -->
    <section class="calculator-heading diary-page-heading">

        <div class="diary-page-heading-content">
            <p class="calculator-eyebrow">NEPALESE FOOD NUTRITION TRACKER</p>
            <h1>Daily Nutrition Goals</h1>
            <p>Set your personal daily nutrition targets.</p>
        </div>

        <a href="dashboard.php" class="diary-dashboard-link">
    ← Back to Dashboard
</a>

    </section>

    <!-- Nutrition Goals Form -->
    <section class="calculator-card">

        <h2>Set Your Goals</h2>

        <p class="calculator-description">
            Enter the amount of nutrition you want to target each day.
        </p>

        <div class="calculator-description">
            <strong>Where are your goals saved?</strong>

            <p>
                Your nutrition goals are saved securely in your account.
                You can view your daily progress in the Food Diary, where
                your consumed calories, protein, carbohydrates, and fat
                are compared with your saved goals.
            </p>
        </div>

        <form method="POST" class="calculator-form">

            <div class="calculator-field">
                <label for="calories_goal">
                    Daily Calories Goal (kcal)
                </label>

                <input
                    type="number"
                    name="calories_goal"
                    id="calories_goal"
                    min="0.1"
                    step="0.1"
                    placeholder="Example: 2000"
                    required
                >
            </div>

            <div class="calculator-field">
                <label for="protein_goal">
                    Daily Protein Goal (g)
                </label>

                <input
                    type="number"
                    name="protein_goal"
                    id="protein_goal"
                    min="0.1"
                    step="0.1"
                    placeholder="Example: 60"
                    required
                >
            </div>

            <div class="calculator-field">
                <label for="carbohydrates_goal">
                    Daily Carbohydrates Goal (g)
                </label>

                <input
                    type="number"
                    name="carbohydrates_goal"
                    id="carbohydrates_goal"
                    min="0.1"
                    step="0.1"
                    placeholder="Example: 250"
                    required
                >
            </div>

            <div class="calculator-field">
                <label for="fat_goal">
                    Daily Fat Goal (g)
                </label>

                <input
                    type="number"
                    name="fat_goal"
                    id="fat_goal"
                    min="0.1"
                    step="0.1"
                    placeholder="Example: 65"
                    required
                >
            </div>

            <button type="submit" class="calculator-button">
                Save Nutrition Goals
            </button>

        </form>

        <p>
    <a href="food_diary.php" class="diary-dashboard-link">
        View My Food Diary →
    </a>
</p>

    </section>

</main>

</body>
</html>
