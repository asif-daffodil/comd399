<?php
$conn = mysqli_connect("localhost", "root", "", "db399");

if (isset($_POST["addUser"])) {
    $name = $_POST["name"];
    $email = $_POST["email"];
    $city = $_POST["city"];
    $gender = $_POST["gender"];
    $password = $_POST["password"];
    $password = password_hash($password, PASSWORD_DEFAULT);

    $query = "INSERT INTO `users` (`name`, `email`, `city`, `gender`, `password`) VALUES ('$name', '$email', '$city', '$gender', '$password')";

    if ($conn->query($query)) {
        echo "<script>alert('Data added successfully!')</script>";
    } else {
        echo "<script>alert('Something went wrong!')</script>";
    }
}

$query = "SELECT * FROM users";
$result = $conn->query($query);
$select = $result->fetch_all(MYSQLI_ASSOC);

?>
<table border="" cellspacing="0" cellpadding="10">
    <tr>
        <td>ID</td>
        <td>Name</td>
        <td>Emai</td>
        <td>City</td>
        <td>Gender</td>
        <td>Password</td>
        <td>Created At</td>
    </tr>
    <?php foreach ($select as $data) { ?>
        <tr>
            <td><?= $data["id"] ?></td>
            <td><?= $data["name"] ?></td>
            <td><?= $data["email"] ?></td>
            <td><?= $data["city"] ?></td>
            <td><?= $data["gender"] ?></td>
            <td><?= $data["password"] ?></td>
            <td><?= $data["created_at"] ?></td>
        </tr>
    <?php } ?>
</table>

<form action="" method="post">
    <h2>Add User</h2>
    <input type="text" placeholder="User name" name="name" required>
    <br><br>
    <input type="email" placeholder="Email address" name="email" required>
    <br><br>
    <select name="city" required>
        <option value="">--Select City--</option>
        <option value="Dhaka">Dhaka</option>
        <option value="Rajshahi">Rajshahi</option>
        <option value="Khulna">Khulna</option>
        <option value="Rangpur">Rangpur</option>
        <option value="Bogura">Bogura</option>
        <option value="Barishal">Barishal</option>
        <option value="Others">Others</option>
    </select>
    <br><br>
    Gender :
    <label for="male">
        <input type="radio" name="gender" value="male" id="male" required> Male
    </label>
    <label for="female">
        <input type="radio" name="gender" value="female" id="female" required> Female
    </label>
    <label for="others">
        <input type="radio" name="gender" value="others" id="others" required> Others
    </label>
    <br><br>
    <input type="password" name="password" required placeholder="Password">
    <br><br>
    <button type="submit" name="addUser">Add user</button>
</form>