<?php

    require_once 'exit_with_error_func.php';

    $cl_name = $_POST['CL_Name'];
    $type = $_POST['Type'];
    $first_available = $_POST['First_Available'];
    $last_available = ($_POST['Last_Available'] === '') ? null : $_POST['Last_Available'];
    $sale = $_POST['On_Sale'] / 100;
    $price_tier = $_POST['Price_Tier'];
    $description = $_POST['Description'];

    $message = "ok";

    $conn = new mysqli("localhost", "root", "pass", "comet_apparel");

    if (!$conn) {
        die("Connection failed: "
            . mysqli_connect_error());
    }

    $check_cl = "SELECT * FROM Clothing_Line WHERE CL_Name = ? LIMIT 1";


    if ($stmt = $conn->prepare($check_cl)) {
        if ($stmt->bind_param("s", $cl_name)) {
            $stmt->execute();
            $stmt->store_result();
            $cl_exists = $stmt->num_rows;
            if ($cl_exists > 0) {
                $conn->close();
                exit_with_error("Clothing Line with the same name already exists.");
            }
        } else {
            $conn->close();
            exit_with_error("Issue with adding clothing item.");
        }
        $stmt->close();
    }

    $sql = "INSERT INTO Clothing_Line
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        if ($stmt->bind_param("ssssdss", $cl_name, $type, $first_available, $last_available, $sale, $price_tier, $description)) {
            $stmt->execute();
        } else {
            $conn->close();
            exit_with_error("Issue with adding clothing line.");
        }
        $stmt->close();
    }

    $conn->close();

    header('Content-Type: application/json; charset=utf-8');
    $res = array("message" => $message);
    echo json_encode($res);
?>