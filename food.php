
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

// Get search input
$search = trim($_GET["search"] ?? "");

// Retrieve foods
if ($search !== "") {

    $stmt = $pdo->prepare("
        SELECT *
        FROM foods
        WHERE food_name LIKE :search
        ORDER BY food_name ASC
    ");

    $stmt->execute([
        "search" => "%" . $search . "%"
    ]);

} else {

    $stmt = $pdo->query("
        SELECT *
        FROM foods
        ORDER BY food_name ASC
    ");
}

$foods = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Food Management | Nepalese Food Nutrition Tracker</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="food-management-page">

    <?php display_notification(); ?>

    <main class="food-management-container">

        <header class="food-management-header">

            <div class="food-management-brand">
                <p class="food-management-label">
                    NEPALESE FOOD NUTRITION TRACKER
                </p>

                <h1>Food Management</h1>

                <p>
                    Manage food items and their nutritional information.
                </p>
            </div>

            <a href="dashboard.php" class="food-back-link">
                ← Back to Dashboard
            </a>

        </header>

        <section class="food-management-content">

            <div class="food-management-top">

                <div>
                    <h2>Food List</h2>

                    <p>
                        View, search, edit, and delete registered food items.
                    </p>
                </div>

                <a href="add_food.php" class="food-add-button">
                    + Add New Food
                </a>

            </div>

            <form method="GET" action="food.php" class="food-search-form">

                <input
                    type="text"
                    name="search"
                    placeholder="Search food by name..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <button type="submit">Search</button>

                <?php if ($search !== ""): ?>
                    <a href="food.php" class="food-clear-search">
                        Clear Search
                    </a>
                <?php endif; ?>

            </form>

            <div class="food-list-info">

                <p>
                    <?php if ($search !== ""): ?>
                        Search results for:
                        <strong><?= htmlspecialchars($search) ?></strong>
                    <?php else: ?>
                        All registered food items
                    <?php endif; ?>
                </p>

                <span>
                    Total foods: <?= count($foods) ?>
                </span>

            </div>

            <div class="food-table-wrapper">

                <table class="food-management-table">

                    <thead>
                        <tr>
                            <th>Food Name</th>
                            <th>Category</th>
                            <th>Calories</th>
                            <th>Protein (g)</th>
                            <th>Carbohydrates (g)</th>
                            <th>Fat (g)</th>
                            <th>Serving Size</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($foods) > 0): ?>

                            <?php foreach ($foods as $food): ?>

                                <tr>

                                    <td class="food-name-cell">
                                        <?= htmlspecialchars($food["food_name"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($food["category"] ?? "") ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars((string) $food["calories"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars((string) ($food["protein"] ?? "N/A")) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars((string) ($food["carbohydrates"] ?? "N/A")) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars((string) ($food["fat"] ?? "N/A")) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($food["serving_size"] ?? "") ?>
                                    </td>

                                    <td class="food-action-cell">

                                        <a
                                            href="edit_food.php?id=<?= (int) $food["id"] ?>"
                                            class="food-edit-link"
                                        >
                                            Edit
                                        </a>

                                        <a
                                            href="delete_food.php?id=<?= (int) $food["id"] ?>"
                                            class="food-delete-link"
                                        >
                                            Delete
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8" class="food-no-results">
                                    No food items found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="food-management-footer">
            © <?= date("Y") ?> Nepalese Food Nutrition Tracker
        </footer>

    </main>

</body>
</html>
