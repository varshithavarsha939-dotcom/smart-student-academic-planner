
<?php
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if ($name == "" || $email == "" || $password == "") {
        $message = "Please fill all fields.";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users (full_name, email, password_hash)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param("sss", $name, $email, $password_hash);

        if ($stmt->execute()) {
            $message = "Registration Successful!";
        } else {
            $message = "Registration failed. Email may already exist.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Registration</title>
</head>
<body>

    <h2>Smart Student Academic Planner</h2>
    <h3>Student Registration</h3>

    <form method="POST">
        <input type="text" name="full_name"
               placeholder="Enter Full Name" required>
        <br><br>

        <input type="email" name="email"
               placeholder="Enter Email" required>
        <br><br>

        <input type="password" name="password"
               placeholder="Enter Password" required>
        <br><br>

        <button type="submit">Register</button>
    </form>

    <p><?php echo htmlspecialchars($message); ?></p>

</body>
</html>
