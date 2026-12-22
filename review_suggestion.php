
<?php
session_start();

require_once "includes/db.php";
require_once "includes/notification.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Allow only administrators
if (!isset($_SESSION["user_role"]) || $_SESSION["user_role"] !== "admin") {
    set_notification("Access denied. Only administrators can review food suggestions.", "error");
    header("Location: dashboard.php");
    exit;
}

// Get suggestion ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    set_notification("Invalid food suggestion.", "error");
    header("Location: admin_suggestions.php");
    exit;
}

// Fetch suggestion
$stmt = $pdo->prepare("
    SELECT
        fs.*,
        u.full_name,
        u.email
    FROM food_suggestions fs
    JOIN users u ON fs.user_id = u.id
    WHERE fs.id = :id
");

$stmt->execute(["id" => $id]);
$suggestion = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$suggestion) {
    set_notification("Food suggestion not found.", "error");
    header("Location: admin_suggestions.php");
    exit;
}

$error = "";

// Process admin decision
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    if (!in_array($action, ["approved", "rejected"], true)) {
        $error = "Invalid review action.";
    } elseif ($suggestion["status"] !== "pending") {
        $error = "This suggestion has already been reviewed.";
    } else {

        try {
            $pdo->beginTransaction();

            if ($action === "approved") {

                // Check whether food already exists
                $check = $pdo->prepare("
                    SELECT id FROM foods
                    WHERE LOWER(food_name) = LOWER(:food_name)
                    LIMIT 1
                ");

                $check->execute([
                    "food_name" => $suggestion["food_name"]
                ]);

                if ($check->fetch()) {
                    $pdo->rollBack();
                    $error = "This food already exists in the food database. You cannot approve it again.";
                } else {

                    // Update suggestion status
                    $update = $pdo->prepare("
                        UPDATE food_suggestions
                        SET status = 'approved'
                        WHERE id = :id
                    ");

                    $update->execute(["id" => $id]);

                    $pdo->commit();

                    set_notification("Food suggestion approved successfully!", "success");
                    header("Location: admin_suggestions.php");
                    exit;
                }

            } else {

                // Reject suggestion
                $update = $pdo->prepare("
                    UPDATE food_suggestions
                    SET status = 'rejected'
                    WHERE id = :id
                ");

                $update->execute(["id" => $id]);

                $pdo->commit();

                set_notification("Food suggestion rejected.", "success");
                header("Location: admin_suggestions.php");
                exit;
            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = "Something went wrong while reviewing the suggestion.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Review Food Suggestion | Nepalese Food Nutrition Tracker</title>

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

                <h1>Review Food Suggestion</h1>

                <p>Review the submitted food information before making a decision.</p>
            </div>

            <a href="admin_suggestions.php" class="food-back-link">
                ← Back to Suggestions
            </a>

        </header>

        <section class="food-management-content">

            <div class="food-management-top">
                <div>
                    <h2><?= htmlspecialchars($suggestion["food_name"]) ?></h2>
                    <p>Review the details provided by the user.</p>
                </div>
            </div>

            <?php if ($error !== ""): ?>
                <div class="edit-food-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="suggestion-review-details">

                <p><strong>Food Name:</strong>
                    <?= htmlspecialchars($suggestion["food_name"]) ?>
                </p>

                <p><strong>Category:</strong>
                    <?= htmlspecialchars($suggestion["category"] ?? "Not provided") ?>
                </p>

                <p class="suggestion-description">
    <strong>Description:</strong>
    <span>
        <?= nl2br(htmlspecialchars($suggestion["description"] ?? "Not provided")) ?>
    </span>
</p>

                <p><strong>Suggested By:</strong>
                    <?= htmlspecialchars($suggestion["full_name"]) ?>
                </p>

                <p><strong>Email:</strong>
                    <?= htmlspecialchars($suggestion["email"]) ?>
                </p>

                <p><strong>Submitted On:</strong>
                    <?= htmlspecialchars($suggestion["created_at"]) ?>
                </p>

                <p><strong>Status:</strong>
                    <?= ucfirst(htmlspecialchars($suggestion["status"])) ?>
                </p>

            </div>

            <?php if ($suggestion["status"] === "pending"): ?>

                <form method="POST" class="edit-food-actions">

                    <button
                        type="submit"
                        name="action"
                        value="approved"
                        class="edit-food-submit"
                        onclick="return confirm('Are you sure you want to approve this suggestion?');"
                    >
                        Approve Suggestion
                    </button>

                    <button
                        type="submit"
                        name="action"
                        value="rejected"
                        class="food-delete-link"
                        onclick="return confirm('Are you sure you want to reject this suggestion?');"
                    >
                        Reject Suggestion
                    </button>

                </form>

            <?php else: ?>

                <p>This suggestion has already been reviewed.</p>

            <?php endif; ?>

        </section>

        <footer class="food-management-footer">
            © <?= date("Y") ?> Nepalese Food Nutrition Tracker
        </footer>

    </main>

</body>
</html>
