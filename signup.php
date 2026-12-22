
<?php
session_start();

require_once "includes/db.php";
require_once "includes/notification.php";

// Redirect already logged-in users
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($full_name) || empty($email) || empty($password)) {

        set_notification("Please fill in all fields.", "error");

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        set_notification("Please enter a valid email address.", "error");

    } elseif (strlen($password) < 8) {

        set_notification(
            "Password must be at least 8 characters long.",
            "error"
        );

    } else {

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {

            $stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password)
                VALUES (:full_name, :email, :password)
            ");

            $stmt->execute([
                "full_name" => $full_name,
                "email" => $email,
                "password" => $hashed_password
            ]);

            set_notification(
                "Registration successful! Please log in.",
                "success"
            );

            header("Location: login.php");
            exit;

        } catch (PDOException $e) {

            if ($e->getCode() === "23000") {
                set_notification(
                    "This email is already registered.",
                    "error"
                );
            } else {
                set_notification(
                    "Something went wrong. Please try again.",
                    "error"
                );
            }
        }
    }

    header("Location: signup.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | Nepalese Food Nutrition Tracker</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="login-page">

    <?php display_notification(); ?>

    <main class="login-container">

        <section class="login-card">

            <div class="login-heading">

                <div class="login-icon">🥗</div>

                <p class="login-eyebrow">
                    NEPALESE FOOD NUTRITION TRACKER
                </p>

                <h1>Create an Account</h1>

                <p>
                    Join us and start tracking your nutrition.
                </p>

            </div>

            <form method="POST" action="signup.php" class="login-form">

                <div class="login-field">

                    <label for="full_name">Full Name</label>

                    <input
                        type="text"
                        name="full_name"
                        id="full_name"
                        placeholder="Enter your full name"
                        autocomplete="name"
                        required
                    >

                </div>

                <div class="login-field">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        placeholder="Enter your email"
                        autocomplete="email"
                        required
                    >

                </div>

                <div class="login-field">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Create a password (minimum 8 characters)"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >

                </div>

                <button type="submit" class="login-button">
                    Create Account
                </button>

            </form>

            <div class="login-register">

                <p>
                    Already have an account?
                    <a href="login.php">Login here</a>
                </p>

            </div>

        </section>

        <p class="login-footer">
            © <?php echo date("Y"); ?> Nepalese Food Nutrition Tracker
        </p>

    </main>

</body>
</html>
