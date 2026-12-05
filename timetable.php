
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$message = "";
$message_type = "";

// ADD TIMETABLE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add"])) {

    $subject = trim($_POST["subject"]);
    $day = $_POST["class_day"];
    $start = $_POST["start_time"];
    $end = $_POST["end_time"];
    $room = trim($_POST["room"]);

    if ($subject == "" || $start >= $end) {
        $message = "Please enter a valid subject and class time.";
        $message_type = "error";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO timetable
            (user_id, subject, class_day, start_time, end_time, room)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isssss", $user_id, $subject, $day, $start, $end, $room
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: timetable.php?added=1");
            exit;
        } else {
            $message = "Unable to add timetable.";
            $message_type = "error";
            $stmt->close();
        }
    }
}

if (isset($_GET["added"])) {
    $message = "Timetable added successfully!";
    $message_type = "success";
}

// DELETE TIMETABLE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["delete"])) {

    $id = (int)$_POST["id"];

    $stmt = $conn->prepare(
        "DELETE FROM timetable WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();
    $stmt->close();

    header("Location: timetable.php?deleted=1");
    exit;
}

if (isset($_GET["deleted"])) {
    $message = "Class schedule deleted successfully!";
    $message_type = "success";
}

// EDIT TIMETABLE
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["save_edit"])) {

    $id = (int)$_POST["id"];
    $subject = trim($_POST["subject"]);
    $day = $_POST["class_day"];
    $start = $_POST["start_time"];
    $end = $_POST["end_time"];
    $room = trim($_POST["room"]);

    if ($subject == "" || $start >= $end) {
        $message = "Please enter valid timetable details.";
        $message_type = "error";
    } else {

        $stmt = $conn->prepare(
            "UPDATE timetable
             SET subject = ?, class_day = ?,
                 start_time = ?, end_time = ?, room = ?
             WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param(
            "sssssii",
            $subject, $day, $start, $end, $room, $id, $user_id
        );

        if ($stmt->execute()) {
            $stmt->close();
            header("Location: timetable.php?updated=1");
            exit;
        }

        $stmt->close();
        $message = "Unable to update timetable.";
        $message_type = "error";
    }
}

if (isset($_GET["updated"])) {
    $message = "Timetable updated successfully!";
    $message_type = "success";
}

// GET DATA FOR EDITING
$edit_data = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $edit_stmt = $conn->prepare(
        "SELECT * FROM timetable
         WHERE id = ? AND user_id = ?"
    );

    $edit_stmt->bind_param("ii", $edit_id, $user_id);
    $edit_stmt->execute();

    $edit_data = $edit_stmt->get_result()->fetch_assoc();
    $edit_stmt->close();
}

// DISPLAY TIMETABLE
$stmt = $conn->prepare(
    "SELECT id, subject, class_day, start_time, end_time, room
     FROM timetable
     WHERE user_id = ?
     ORDER BY FIELD(class_day,
     'Monday','Tuesday','Wednesday','Thursday',
     'Friday','Saturday','Sunday'), start_time"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$total_classes = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Timetable | Smart Planner</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #fce4ec, #ede7f6, #e3f2fd);
            min-height: 100vh;
            padding: 35px 20px;
            color: #34405c;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .header {
            background: white;
            padding: 28px;
            border-radius: 18px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(80, 70, 130, 0.08);
        }

        .header h1 {
            color: #6653a5;
            font-size: 30px;
            margin-bottom: 8px;
        }

        .header p {
            color: #777;
        }

        .message {
            padding: 14px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .success {
            background: #e4f7ec;
            color: #287a4b;
        }

        .error {
            background: #ffe5e9;
            color: #c03955;
        }

        .form-section {
            background: white;
            padding: 30px;
            border-radius: 18px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(80, 70, 130, 0.08);
        }

        .section-title {
            color: #725db2;
            font-size: 22px;
            margin-bottom: 22px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .form-group label {
            font-weight: 600;
            color: #555d78;
        }

        .form-group input,
        .form-group select {
            padding: 13px;
            border: 1px solid #ddd6f2;
            border-radius: 9px;
            outline: none;
            background: #faf9ff;
            font-size: 15px;
            width: 100%;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #a48add;
            box-shadow: 0 0 5px #d8c9f5;
        }

        .add-btn {
            margin-top: 22px;
            padding: 14px 25px;
            background: linear-gradient(135deg, #9278d6, #b28bdc);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px #d5c4f0;
        }

        .schedule-section {
            background: white;
            padding: 30px;
            border-radius: 18px;
            box-shadow: 0 5px 20px rgba(80, 70, 130, 0.08);
        }

        .schedule-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 22px;
        }

        .count {
            background: #fce4ec;
            color: #b44e78;
            padding: 9px 15px;
            border-radius: 20px;
            font-weight: bold;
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
            background: #eee9fb;
            color: #6653a5;
            padding: 16px;
            text-align: left;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #f0edf7;
            color: #555;
        }

        tr:hover td {
            background: #faf8ff;
        }

        .subject {
            font-weight: bold;
            color: #8064bb;
        }

        .day {
            background: #e3f2fd;
            color: #347a9d;
            padding: 7px 12px;
            border-radius: 15px;
            display: inline-block;
            font-size: 13px;
            font-weight: bold;
        }

        .edit-btn {
            display: inline-block;
            background: #e9e3fa;
            color: #7058ad;
            text-decoration: none;
            padding: 9px 14px;
            border-radius: 8px;
            font-weight: bold;
            margin-right: 6px;
            margin-bottom: 6px;
        }

        .edit-btn:hover {
            background: #d9cef5;
        }

        .delete-btn {
            background: #ffe5ec;
            color: #d14e70;
            border: none;
            padding: 9px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .delete-btn:hover {
            background: #f8c6d4;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #999;
            background: #faf9ff;
            border-radius: 12px;
        }

        .back-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 20px;
            background: #e9e3fa;
            color: #7058ad;
            text-decoration: none;
            border-radius: 9px;
            font-weight: bold;
        }

        .back-btn:hover {
            background: #d9cef5;
        }

        @media(max-width: 650px) {

            body {
                padding: 15px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 24px;
            }

            .form-section,
            .schedule-section {
                padding: 20px;
            }
        }

    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>📅 My Timetable</h1>
        <p>Organize your classes and manage your daily schedule easily.</p>
    </div>

    <?php if ($message != ""): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="form-section">

        <h2 class="section-title">
            <?php echo $edit_data ? "✏️ Edit Class Schedule" : "✨ Add Class Schedule"; ?>
        </h2>

        <form method="POST"
              action="<?php echo $edit_data ? 'timetable.php?edit=' . (int)$edit_data['id'] : 'timetable.php'; ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Subject Name</label>
                    <input type="text" name="subject"
                           placeholder="Enter subject name"
                           value="<?php echo htmlspecialchars($edit_data['subject'] ?? ''); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Select Day</label>
                    <select name="class_day" required>
                        <option value="">Select Day</option>

                        <?php
                        $days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];

                        foreach ($days as $day):
                        ?>
                            <option value="<?php echo $day; ?>"
                                <?php echo ($edit_data && $edit_data['class_day'] == $day) ? 'selected' : ''; ?>>
                                <?php echo $day; ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Start Time</label>
                    <input type="time" name="start_time"
                           value="<?php echo htmlspecialchars(substr($edit_data['start_time'] ?? '', 0, 5)); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>End Time</label>
                    <input type="time" name="end_time"
                           value="<?php echo htmlspecialchars(substr($edit_data['end_time'] ?? '', 0, 5)); ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Classroom</label>
                    <input type="text" name="room"
                           placeholder="Enter classroom"
                           value="<?php echo htmlspecialchars($edit_data['room'] ?? ''); ?>">
                </div>

            </div>

            <?php if ($edit_data): ?>

                <input type="hidden" name="id"
                       value="<?php echo (int)$edit_data['id']; ?>">

                <button type="submit" name="save_edit" class="add-btn">
                    Update Timetable
                </button>

                <a href="timetable.php" class="back-btn">Cancel</a>

            <?php else: ?>

                <button type="submit" name="add" class="add-btn">
                    + Add Timetable
                </button>

            <?php endif; ?>

        </form>

    </div>

    <div class="schedule-section">

        <div class="schedule-header">

            <h2 class="section-title">📚 My Class Schedule</h2>

            <span class="count">
                Total Classes: <?php echo $total_classes; ?>
            </span>

        </div>

        <?php if ($total_classes > 0): ?>

            <div class="table-wrapper">

                <table>

                    <tr>
                        <th>Subject</th>
                        <th>Day</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Room</th>
                        <th>Action</th>
                    </tr>

                    <?php while ($row = $result->fetch_assoc()) { ?>

                        <tr>

                            <td class="subject">
                                <?php echo htmlspecialchars($row["subject"]); ?>
                            </td>

                            <td>
                                <span class="day">
                                    <?php echo htmlspecialchars($row["class_day"]); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo date("h:i A", strtotime($row["start_time"])); ?>
                            </td>

                            <td>
                                <?php echo date("h:i A", strtotime($row["end_time"])); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row["room"] ?? "Not specified"); ?>
                            </td>

                            <td>

                                <a href="timetable.php?edit=<?php echo (int)$row['id']; ?>"
                                   class="edit-btn">
                                    ✏️ Edit
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this class?');">

                                    <input type="hidden" name="id"
                                           value="<?php echo (int)$row["id"]; ?>">

                                    <button type="submit" name="delete"
                                            class="delete-btn">
                                        🗑 Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                <h3>📅 No Classes Added Yet!</h3>
                <p>Add your class schedule using the form above.</p>
            </div>

        <?php endif; ?>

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
