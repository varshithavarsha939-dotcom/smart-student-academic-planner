
<?php
session_start();
require_once "db.php";
require_once "email_helper.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id, full_name, password_hash FROM users WHERE email = ?"
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $stmt->bind_result($id, $full_name, $password_hash);

    if ($stmt->fetch() && password_verify($password, $password_hash)) {

        $stmt->close();

        session_regenerate_id(true);

        $_SESSION["user_id"] = $id;
        $_SESSION["full_name"] = $full_name;
        $_SESSION["email"] = $email;

        // Send login notification email
        $subject = "Login Alert - Smart Student Academic Planner";

        $body = "
            <h2>Hello " . htmlspecialchars($full_name) . "!</h2>
            <p>You have successfully logged in to your Smart Student Academic Planner.</p>
            <p><strong>Login time:</strong> " . date("d-m-Y h:i:s A") . "</p>
            <p>If this wasn't you, please secure your account.</p>
            <br>
            <p>Regards,<br>Smart Student Academic Planner</p>
        ";

        sendNotificationEmail("varshithavarsha939@gmail.com", $full_name, $subject, $body);

        header("Location: dashboard.php");
        exit;

    } else {

        $stmt->close();
        $message = "Invalid email or password. Please try again.";

    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Smart Student Academic Planner</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Arial, sans-serif;
}

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 25px;
    background: linear-gradient(135deg, #eef0f8, #f8f8fc);
}

.login-container {
    width: 100%;
    max-width: 1050px;
    min-height: 600px;
    display: flex;
    background: #ffffff;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 15px 50px rgba(38, 54, 95, 0.13);
}

.welcome-section {
    width: 48%;
    background: linear-gradient(145deg, #26365f, #394c7d);
    color: white;
    padding: 50px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.welcome-section::before {
    content: "";
    position: absolute;
    width: 350px;
    height: 350px;
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 50%;
    top: -150px;
    right: -100px;
}

.welcome-section::after {
    content: "";
    position: absolute;
    width: 280px;
    height: 280px;
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 50%;
    bottom: -140px;
    left: -100px;
}

.brand {
    position: absolute;
    top: 35px;
    left: 40px;
    font-size: 17px;
    font-weight: 700;
    letter-spacing: 1px;
}

.welcome-content {
    position: relative;
    z-index: 1;
}

.logo {
    width: 90px;
    height: 90px;
    border-radius: 22px;
    background: rgba(255,255,255,0.13);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 45px;
    margin-bottom: 30px;
}

.welcome-content h1 {
    font-size: 35px;
    line-height: 1.3;
    margin-bottom: 18px;
}

.welcome-content p {
    color: #e1e5f2;
    font-size: 15px;
    line-height: 1.9;
    max-width: 350px;
}

.login-section {
    width: 52%;
    padding: 65px 75px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-section h2 {
    color: #26365f;
    font-size: 32px;
    margin-bottom: 10px;
}

.subtitle {
    color: #85899a;
    font-size: 14px;
    margin-bottom: 38px;
}

.input-group {
    margin-bottom: 24px;
}

.input-group label {
    display: block;
    color: #333d59;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 10px;
}

.input-group input {
    width: 100%;
    height: 52px;
    padding: 0 15px;
    border: 1px solid #dedfee;
    border-radius: 9px;
    background: #fafaff;
    font-size: 14px;
    outline: none;
    transition: 0.3s;
}

.input-group input:focus {
    border-color: #7770b6;
    background: #ffffff;
    box-shadow: 0 0 0 4px rgba(119,112,182,0.12);
}

.input-group input::placeholder {
    color: #a2a4b2;
}

.login-btn {
    width: 100%;
    height: 52px;
    background: #344875;
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.login-btn:hover {
    background: #26365f;
    transform: translateY(-2px);
    box-shadow: 0 7px 18px rgba(38,54,95,0.2);
}

.error-message {
    background: #fff0f0;
    color: #c0394b;
    border-radius: 8px;
    padding: 12px;
    margin-bottom: 20px;
    font-size: 13px;
}

.register-text {
    text-align: center;
    margin-top: 28px;
    color: #85899a;
    font-size: 14px;
}

.register-text a {
    color: #625c9d;
    font-weight: 700;
    text-decoration: none;
}

.register-text a:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #a0a3b1;
    font-size: 12px;
    margin-top: 45px;
}

@media (max-width: 750px) {

    body {
        padding: 15px;
    }

    .login-container {
        flex-direction: column;
        max-width: 460px;
    }

    .welcome-section,
    .login-section {
        width: 100%;
    }

    .welcome-section {
        min-height: 280px;
        padding: 65px 30px 35px;
    }

    .brand {
        top: 25px;
        left: 30px;
    }

    .logo {
        width: 65px;
        height: 65px;
        font-size: 32px;
        margin-bottom: 18px;
    }

    .welcome-content h1 {
        font-size: 27px;
    }

    .welcome-section p {
        font-size: 13px;
    }

    .login-section {
        padding: 40px 28px;
    }

    .login-section h2 {
        font-size: 28px;
    }

    .footer {
        margin-top: 28px;
    }
}

</style>
</head>

<body>

<div class="login-container">

    <div class="welcome-section">

        <div class="brand">🎓 SMART PLANNER</div>

        <div class="welcome-content">

            <div class="logo">📚</div>

            <h1>Welcome to Your<br>Academic Journey</h1>

            <p>
                Stay organized, plan your studies and
                achieve your academic goals.
                Everything you need for a smarter
                student life, all in one place.
            </p>

        </div>

    </div>

    <div class="login-section">

        <h2>Welcome Back!</h2>

        <p class="subtitle">
            Sign in to continue to your academic planner.
        </p>

        <?php if (!empty($message)): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="input-group">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    autocomplete="username"
                    required>

            </div>

            <div class="input-group">

                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required>

            </div>

            <button type="submit" class="login-btn">
                Sign In →
            </button>

        </form>

        <p class="register-text">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

        <p class="footer">
            © 2026 Smart Student Academic Planner
        </p>

    </div>

</div>

</body>
</html>
