
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$message = "";
$edit_id = 0;

$edit_data = [
    "title" => "",
    "description" => "",
    "activity_date" => "",
    "start_time" => ""
];

// Add activity
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add"])) {

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $activity_date = $_POST["activity_date"] ?? "";
    $start_time = !empty($_POST["start_time"]) ? $_POST["start_time"] : null;

    if ($title == "" || $activity_date == "") {
        $message = "Please enter activity title and date.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO activities
            (user_id, title, description, activity_date, start_time)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issss",
            $user_id,
            $title,
            $description,
            $activity_date,
            $start_time
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: activities.php?added=1");
            exit;
        } else {
            $message = "Unable to add activity.";
            $stmt->close();
        }
    }
}

// Update activity
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update"])) {

    $edit_id = (int)($_POST["id"] ?? 0);

    $edit_data["title"] = trim($_POST["title"] ?? "");
    $edit_data["description"] = trim($_POST["description"] ?? "");
    $edit_data["activity_date"] = $_POST["activity_date"] ?? "";
    $edit_data["start_time"] = $_POST["start_time"] ?? "";

    $title = $edit_data["title"];
    $description = $edit_data["description"];
    $activity_date = $edit_data["activity_date"];
    $start_time = !empty($edit_data["start_time"])
        ? $edit_data["start_time"]
        : null;

    if ($title == "" || $activity_date == "") {
        $message = "Please enter activity title and date.";
    } else {

        $stmt = $conn->prepare(
            "UPDATE activities
             SET title = ?, description = ?,
                 activity_date = ?, start_time = ?
             WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param(
            "ssssii",
            $title,
            $description,
            $activity_date,
            $start_time,
            $edit_id,
            $user_id
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: activities.php?updated=1");
            exit;
        } else {
            $message = "Unable to update activity.";
            $stmt->close();
        }
    }
}

// Delete activity
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete"])) {

    $id = (int)$_POST["id"];

    $stmt = $conn->prepare(
        "DELETE FROM activities WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: activities.php");
    exit;
}

// Load activity for editing
if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT title, description, activity_date, start_time
         FROM activities
         WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();

    $result_edit = $stmt->get_result();

    if ($result_edit->num_rows > 0) {
        $edit_data = $result_edit->fetch_assoc();
    } else {
        $edit_id = 0;
        $message = "Activity not found.";
    }

    $stmt->close();
}

// Success messages
if (isset($_GET["added"])) {
    $message = "Activity added successfully!";
}

if (isset($_GET["updated"])) {
    $message = "Activity updated successfully!";
}

// Display activities
$stmt = $conn->prepare(
    "SELECT id, title, description, activity_date, start_time
     FROM activities
     WHERE user_id = ?
     ORDER BY activity_date ASC"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Activities | Smart Student Planner</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #fff0f5, #f0eaff, #eaf5ff);
            min-height: 100vh;
            padding: 35px 20px;
            color: #51445f;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #c45d91;
            font-size: 32px;
            margin-bottom: 8px;
        }

        .header p {
            color: #82748e;
            font-size: 15px;
        }

        .card {
            background: rgba(255, 255, 255, 0.9);
            padding: 28px;
            border-radius: 18px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(150, 110, 160, 0.10);
        }

        .card h2 {
            color: #a65e9a;
            margin-bottom: 22px;
            font-size: 22px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #71617e;
        }

        input, textarea {
            padding: 13px;
            border: 1px solid #ead6eb;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
            background: #fffaff;
            color: #51445f;
            width: 100%;
        }

        input:focus, textarea:focus {
            border-color: #d28ac0;
            box-shadow: 0 0 5px rgba(210, 138, 192, 0.3);
        }

        textarea {
            resize: vertical;
            min-height: 90px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .add-btn {
            background: #d98bbd;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: 0.3s;
        }

        .add-btn:hover {
            background: #bd6da5;
            transform: translateY(-2px);
        }

        .edit-btn {
            display: inline-block;
            background: #e9ddfa;
            color: #7657a8;
            border: none;
            padding: 9px 15px;
            border-radius: 8px;
            text-decoration: none;
            cursor: pointer;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .edit-btn:hover {
            background: #d9c7f2;
        }

        .delete-btn {
            background: #f7a5b5;
            color: white;
            border: none;
            padding: 9px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
        }

        .delete-btn:hover {
            background: #e7839a;
        }

        .message {
            background: #ffe7ef;
            color: #a33c70;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 18px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            background: #f3e6fa;
            color: #865d9b;
            padding: 15px;
            text-align: left;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #f0e5f1;
            color: #655a70;
        }

        tr:hover td {
            background: #fff8fc;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #96889e;
        }

        .back-btn {
            display: inline-block;
            background: #b9d9f5;
            color: #426b91;
            padding: 12px 22px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: 0.3s;
        }

        .back-btn:hover {
            background: #9fc9ed;
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 12px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .card {
                padding: 20px;
            }

            .header h1 {
                font-size: 26px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>🎯 My Activities</h1>
        <p>Organize your academic activities and stay productive!</p>
    </div>

    <div class="card">

        <h2>
            <?php echo $edit_id ? "✏️ Edit Activity" : "✨ Add New Activity"; ?>
        </h2>

        <?php if ($message != "") { ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <form method="POST">

            <?php if ($edit_id) { ?>
                <input type="hidden" name="id"
                       value="<?php echo $edit_id; ?>">
            <?php } ?>

            <div class="form-grid">

                <div class="form-group">
                    <label>Activity Title</label>
                    <input
                        type="text"
                        name="title"
                        placeholder="Enter activity title"
                        value="<?php echo htmlspecialchars($edit_data["title"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Activity Date</label>
                    <input
                        type="date"
                        name="activity_date"
                        value="<?php echo htmlspecialchars($edit_data["activity_date"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Activity Time</label>
                    <input
                        type="time"
                        name="start_time"
                        value="<?php echo htmlspecialchars($edit_data["start_time"] ?? ""); ?>"
                    >
                </div>

                <div class="form-group full-width">
                    <label>Description</label>
                    <textarea
                        name="description"
                        placeholder="Enter activity description"
                    ><?php echo htmlspecialchars($edit_data["description"]); ?></textarea>
                </div>

                <div class="full-width">

                    <button
                        type="submit"
                        name="<?php echo $edit_id ? 'update' : 'add'; ?>"
                        class="add-btn"
                    >
                        <?php echo $edit_id ? "Update Activity" : "+ Add Activity"; ?>
                    </button>

                    <?php if ($edit_id) { ?>
                        <a href="activities.php" class="edit-btn">
                            Cancel
                        </a>
                    <?php } ?>

                </div>

            </div>

        </form>

    </div>

    <div class="card">

        <h2>📝 My Activity List</h2>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Activity Date</th>
                    <th>Activity Time</th>
                    <th>Action</th>
                </tr>

                <?php if ($result->num_rows > 0) { ?>

                    <?php while ($row = $result->fetch_assoc()) { ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($row["title"]); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["description"] ?? ""); ?>
                            </td>

                            <td>
                                <?php echo date("d M Y", strtotime($row["activity_date"])); ?>
                            </td>

                            <td>
                                <?php
                                echo !empty($row["start_time"])
                                    ? date("h:i A", strtotime($row["start_time"]))
                                    : "Not set";
                                ?>
                            </td>

                            <td>

                                <a
                                    href="activities.php?edit=<?php echo (int)$row["id"]; ?>"
                                    class="edit-btn"
                                >
                                    ✏️ Edit
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this activity?');">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?php echo (int)$row["id"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete"
                                        class="delete-btn"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No activities added yet. Add your first activity!
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </div>

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>

<?php
$stmt->close();
?>
