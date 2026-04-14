<?php
$host = "localhost";
$user = "root";
$pass = "";

// CONNECT TO MYSQL
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// CREATE DATABASE IF NOT EXISTS
$conn->query("CREATE DATABASE IF NOT EXISTS employee_db");
$conn->select_db("employee_db");

// CREATE DEPARTMENT TABLE IF NOT EXISTS
$conn->query("CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dept_name VARCHAR(100) NOT NULL,
    dept_description TEXT
)");

// CREATE EMPLOYEES TABLE IF NOT EXISTS
$conn->query("CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    gender VARCHAR(20) NOT NULL,
    department_id INT,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
)");

// DEFAULT VALUES
$id = "";
$dept_name = "";
$dept_description = "";
$edit_mode = false;

// DELETE
if (isset($_GET['delete'])) {
    $delete_id = (int) $_GET['delete'];
    $conn->query("DELETE FROM departments WHERE id = $delete_id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// EDIT
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $result_edit = $conn->query("SELECT * FROM departments WHERE id = $edit_id");

    if ($result_edit && $result_edit->num_rows > 0) {
        $row = $result_edit->fetch_assoc();
        $id = $row['id'];
        $dept_name = $row['dept_name'];
        $dept_description = $row['dept_description'];
        $edit_mode = true;
    }
}

// SAVE
if (isset($_POST['save'])) {
    $dept_name = $conn->real_escape_string($_POST['dept_name']);
    $dept_description = $conn->real_escape_string($_POST['dept_description']);

    $conn->query("INSERT INTO departments (dept_name, dept_description)
                  VALUES ('$dept_name', '$dept_description')");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// UPDATE
if (isset($_POST['update'])) {
    $id = (int) $_POST['id'];
    $dept_name = $conn->real_escape_string($_POST['dept_name']);
    $dept_description = $conn->real_escape_string($_POST['dept_description']);

    $conn->query("UPDATE departments 
                  SET dept_name='$dept_name',
                      dept_description='$dept_description'
                  WHERE id=$id");
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// FETCH DEPARTMENTS
$result = $conn->query("SELECT * FROM departments ORDER BY id DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Department System</title>
</head>
<body>

<h2>Department Registration</h2>

<form method="POST">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($id); ?>">

    Department Name:<br>
    <input type="text" name="dept_name" required value="<?php echo htmlspecialchars($dept_name); ?>"><br><br>

    Department Description:<br>
    <textarea name="dept_description" rows="3" cols="40"><?php echo htmlspecialchars($dept_description); ?></textarea><br><br>

    <?php if ($edit_mode) { ?>
        <button type="submit" name="update">Update</button>
        <a href="<?php echo $_SERVER['PHP_SELF']; ?>">Cancel</a>
    <?php } else { ?>
        <button type="submit" name="save">Save</button>
    <?php } ?>
</form>

<hr>

<h2>Department List</h2>

<div style="max-height:400px; overflow-y:auto;">
    <table border="1" cellpadding="10" width="100%">
        <tr>
            <th>ID</th>
            <th>Department Name</th>
            <th>Description</th>
            <th>Action</th>
        </tr>

        <?php
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['dept_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['dept_description']) . "</td>";
                echo "<td>
                        <a href='?edit=" . $row['id'] . "'>Update</a> |
                        <a href='?delete=" . $row['id'] . "' onclick=\"return confirm('Are you sure you want to delete this department?')\">Delete</a>
                       </td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='4'>No departments found</td><td";
        }
        ?>
    </table>
</div>

<br>
<a href="index.html">Back to Main Menu</a>

</body>
</html>