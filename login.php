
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

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        set_notification(
            "Please enter your email and password.",
            "error"
        );

    } else {

        $stmt = $pdo->prepare("
            SELECT id, full_name, email, password, role
            FROM users
            WHERE email = :email
        ");

        $stmt->execute(["email" => $email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["full_name"];
            $_SESSION["user_role"] = $user["role"];

            set_notification(
                "Login successful! Welcome back.",
                "success"
            );

            header("Location: dashboard.php");
            exit;

        } else {

            set_notification(
                "Invalid email or password.",
                "error"
            );
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Nepalese Food Nutrition Tracker</title>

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

                <h1>Welcome Back!</h1>

                <p>
                    Login to continue tracking your nutrition.
                </p>

            </div>

            <form method="POST" action="login.php" class="login-form">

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
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <button type="submit" class="login-button">
                    Login to Your Account
                </button>

            </form>

            <div class="login-register">

                <p>
                    Don't have an account?
                    <a href="signup.php">Register here</a>
                </p>

            </div>

        </section>

        <p class="login-footer">
            © <?php echo date("Y"); ?> Nepalese Food Nutrition Tracker
        </p>

    </main>

</body>
</html>
