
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
        "Access denied. Only administrators can manage food suggestions.",
        "error"
    );

    header("Location: dashboard.php");
    exit;
}

// Get selected status filter
$status = trim($_GET["status"] ?? "");

$allowed_statuses = ["pending", "approved", "rejected"];

// Retrieve food suggestions
if (in_array($status, $allowed_statuses, true)) {

    $stmt = $pdo->prepare("
        SELECT
            fs.*,
            u.full_name,
            u.email
        FROM food_suggestions fs
        JOIN users u ON fs.user_id = u.id
        WHERE fs.status = :status
        ORDER BY fs.created_at DESC
    ");

    $stmt->execute(["status" => $status]);

} else {

    $stmt = $pdo->query("
        SELECT
            fs.*,
            u.full_name,
            u.email
        FROM food_suggestions fs
        JOIN users u ON fs.user_id = u.id
        ORDER BY fs.created_at DESC
    ");
}

$suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count suggestions by status
$counts_stmt = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'pending') AS pending,
        SUM(status = 'approved') AS approved,
        SUM(status = 'rejected') AS rejected
    FROM food_suggestions
");

$counts = $counts_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Food Suggestions | Nepalese Food Nutrition Tracker</title>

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

                <h1>Food Suggestions</h1>

                <p>
                    Review food suggestions submitted by users.
                </p>
            </div>

            <a href="dashboard.php" class="food-back-link">
                ← Back to Dashboard
            </a>

        </header>

        <section class="food-management-content">

            <div class="food-management-top">

                <div>
                    <h2>Suggestion Overview</h2>

                    <p>
                        Review, approve, or reject submitted food suggestions.
                    </p>
                </div>

            </div>

            <div class="suggestion-summary">

                <div>
                    <strong><?= (int) $counts["total"] ?></strong>
                    <span>Total Suggestions</span>
                </div>

                <div>
                    <strong><?= (int) $counts["pending"] ?></strong>
                    <span>Pending</span>
                </div>

                <div>
                    <strong><?= (int) $counts["approved"] ?></strong>
                    <span>Approved</span>
                </div>

                <div>
                    <strong><?= (int) $counts["rejected"] ?></strong>
                    <span>Rejected</span>
                </div>

            </div>

            <form method="GET" action="admin_suggestions.php"
                  class="food-search-form">

                <select name="status">
                    <option value="">All Suggestions</option>

                    <option value="pending"
                        <?= $status === "pending" ? "selected" : "" ?>>
                        Pending
                    </option>

                    <option value="approved"
                        <?= $status === "approved" ? "selected" : "" ?>>
                        Approved
                    </option>

                    <option value="rejected"
                        <?= $status === "rejected" ? "selected" : "" ?>>
                        Rejected
                    </option>
                </select>

                <button type="submit">Filter</button>

                <?php if ($status !== ""): ?>
                    <a href="admin_suggestions.php"
                       class="food-clear-search">
                        Clear Filter
                    </a>
                <?php endif; ?>

            </form>

            <div class="food-list-info">

                <p>
                    <?= $status !== ""
                        ? ucfirst($status) . " suggestions"
                        : "All submitted suggestions" ?>
                </p>

                <span>
                    Showing: <?= count($suggestions) ?>
                </span>

            </div>

            <div class="food-table-wrapper">

                <table class="food-management-table">

                    <thead>
                        <tr>
                            <th>Food Name</th>
                            <th>Category</th>
                            <th>Suggested By</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Submitted On</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($suggestions) > 0): ?>

                            <?php foreach ($suggestions as $suggestion): ?>

                                <tr>

                                    <td class="food-name-cell">
                                        <?= htmlspecialchars($suggestion["food_name"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($suggestion["category"] ?? "") ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($suggestion["full_name"]) ?>
                                        <br>
                                        <small>
                                            <?= htmlspecialchars($suggestion["email"]) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= nl2br(htmlspecialchars($suggestion["description"] ?? "")) ?>
                                    </td>

                                    <td>
                                        <span class="suggestion-status <?= htmlspecialchars($suggestion["status"]) ?>">
                                            <?= ucfirst(htmlspecialchars($suggestion["status"])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($suggestion["created_at"]) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="review_suggestion.php?id=<?= (int) $suggestion["id"] ?>"
                                            class="food-edit-link"
                                        >
                                            Review
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="food-no-results">
                                    No food suggestions found.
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
