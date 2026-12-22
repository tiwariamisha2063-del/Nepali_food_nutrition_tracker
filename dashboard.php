```php
<?php
session_start();

require_once "includes/notification.php";

// Check whether the user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_name = $_SESSION["user_name"];
$user_role = $_SESSION["user_role"] ?? "user";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Nepalese Food Nutrition Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="dashboard-page">

    <?php display_notification(); ?>

    <div class="dashboard-container">

        <header class="dashboard-header">
            <div class="dashboard-brand">
                <h1>Nepalese Food Nutrition Tracker</h1>
                <p>Your personal nutrition companion</p>
            </div>

            <a href="logout.php" class="dashboard-logout">
                Logout
            </a>
        </header>

        <main class="dashboard-main">

            <section class="dashboard-welcome">
                <div>
                    <p class="dashboard-label">YOUR DASHBOARD</p>

                    <h2>
                        Welcome, <?php echo htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8'); ?>!
                    </h2>

                    <p>
                        <?php if ($user_role === "admin"): ?>
                            Manage food information, review suggestions, and explore the nutrition tracking system.
                        <?php else: ?>
                            Track your daily nutrition and build healthier eating habits.
                        <?php endif; ?>
                    </p>
                </div>
            </section>

            <section class="dashboard-section">

                <h2>
                    <?php echo ($user_role === "admin") ? "Admin Dashboard" : "Your Nutrition Tools"; ?>
                </h2>

                <p class="dashboard-subtitle">
                    Choose what you would like to do today.
                </p>

                <div class="dashboard-grid">

                    <?php if ($user_role === "admin"): ?>

                        <a href="food.php" class="dashboard-card">
                            <div class="dashboard-card-icon">🍎</div>
                            <h3>Manage Food Items</h3>
                            <p>Add, edit, delete, and manage food information.</p>
                            <span class="dashboard-card-link">Manage Foods →</span>
                        </a>

                        <a href="admin_suggestions.php" class="dashboard-card">
                            <div class="dashboard-card-icon">📋</div>
                            <h3>Food Suggestions</h3>
                            <p>Review, approve, or reject food suggestions submitted by users.</p>
                            <span class="dashboard-card-link">Review Suggestions →</span>
                        </a>

                    <?php else: ?>

                        <a href="calculator.php" class="dashboard-card">
                            <div class="dashboard-card-icon">🧮</div>
                            <h3>Nutrition Calculator</h3>
                            <p>Calculate the nutritional value of your meals.</p>
                            <span class="dashboard-card-link">Calculate Nutrition →</span>
                        </a>

                        <a href="food_diary.php" class="dashboard-card">
                            <div class="dashboard-card-icon">📖</div>
                            <h3>My Food Diary</h3>
                            <p>Record your meals and track daily, weekly, and monthly nutrition.</p>
                            <span class="dashboard-card-link">Open Food Diary →</span>
                        </a>

                        <a href="nutrition_goals.php" class="dashboard-card nutrition-goals-card">
                            <div class="dashboard-card-icon">🎯</div>
                            <h3>Nutrition Goals</h3>
                            <p>Set your daily calorie and nutrient targets.</p>
                            <span class="dashboard-card-link">Manage Goals →</span>
                        </a>

                    <?php endif; ?>

                </div>

            </section>

        </main>

        <footer class="dashboard-footer">
            <p>© <?php echo date("Y"); ?> Nepalese Food Nutrition Tracker</p>
        </footer>

    </div>

</body>
</html>
