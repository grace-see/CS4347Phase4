<?php
    require_once 'exit_with_error_func.php';
    $status = $_GET['status'];
    $cl_name = $_GET['CL_Name'];
    $gender = $_GET['Gender'];
    $sort = $_GET['sort'];

    $data = [];
    $message = "";

    $conn = new mysqli("localhost", "root", "pass", "comet_apparel");

    if (!$conn) {
        die("Connection failed: "
            . mysqli_connect_error());
    }

    $sortBy = "Current_Stock ASC";
    if ($sort == "stock_asc") {
        $sortBy = "Current_Stock ASC";
    }
    else if ($sort == "stock_desc") {
        $sortBy = "Current_Stock DESC";
    }
    else if ($sort == "price_asc") {
        $sortBy = "Price ASC";
    }
    else if ($sort == "price_desc") {
        $sortBy = "Price DESC";
    }

    $name_empty = 0;
    if (empty($cl_name)) {
        $name_empty = 1;
    }

    $gender_empty = 0;
    if (empty($gender)) {
        $gender_empty = 1;
    }   

    if ($status == "all") {
        $sql = "SELECT Item_No, Size, Material, Gender, Current_Stock, Price, CL_Name, Last_Available
                FROM Clothing_Item LEFT JOIN C_Line_Contains USING (Item_No) LEFT JOIN Clothing_Line USING (CL_Name)
                WHERE (Gender = ? OR ?) AND (CL_Name LIKE ? OR ?)
                ORDER BY ".$sortBy."";
    }
    else if ($status == "in") {
        $sql = "SELECT Item_No, Size, Material, Gender, Current_Stock, Price, CL_Name, Last_Available
                FROM Clothing_Item LEFT JOIN C_Line_Contains USING (Item_No) LEFT JOIN Clothing_Line USING (CL_Name)
                WHERE (Gender = ? OR ?) AND (CL_Name LIKE ? OR ?) AND (Current_Stock > 0)
                ORDER BY ".$sortBy."";
    }
    else if ($status == "out") {
        $sql = "SELECT Item_No, Size, Material, Gender, Current_Stock, Price, CL_Name, Last_Available
                FROM Clothing_Item LEFT JOIN C_Line_Contains USING (Item_No) LEFT JOIN Clothing_Line USING (CL_Name)
                WHERE (Gender = ? OR ?) AND (CL_Name LIKE ? OR ?) AND (Current_Stock = 0)
                ORDER BY ".$sortBy."";
    }
    else if ($status == "discontinued") {
        $sql = "SELECT Item_No, Size, Material, Gender, Current_Stock, Price, CL_Name, Last_Available
                FROM Clothing_Item LEFT JOIN C_Line_Contains USING (Item_No) LEFT JOIN Clothing_Line USING (CL_Name)
                WHERE (Gender = ? OR ?) AND (CL_Name LIKE ? OR ?) AND (Last_Available < CURDATE())
                ORDER BY ".$sortBy. "";
    }


    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sisi", $gender, $gender_empty, $cl_name, $name_empty);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $current_status = "In Stock"; 
            if (!is_null($row['Last_Available']) && $row['Last_Available'] < date('Y-m-d')) {
                $current_status = "Discontinued";
            } else if ($row['Current_Stock'] == 0) {
                $current_status = "Out of Stock";
            }
            if (array_key_exists($row['Item_No'], $data)) {
                $data[$row['Item_No']]['CL_Name'] = $data[$row['Item_No']]['CL_Name'] . ", " . $row['CL_Name'];
            } else {
                $data[$row['Item_No']] = array(
                    "Item_No" => $row['Item_No'],
                    "CL_Name" => $row['CL_Name'],
                    "Gender" => $row['Gender'],
                    "Size" => $row['Size'],
                    "Material" => $row['Material'],
                    "Price" => $row['Price'],
                    "Current_Stock" => $row['Current_Stock'],
                    "Current_Status" => $current_status
                );
            }
        }
        $message = "ok";
    }
    else {
        $message = "No results found.";
    }

    $stmt->close();
    $conn->close();

    header('Content-Type: application/json; charset=utf-8');
    $res = array("message" => $message, "data" => array_values($data));
    echo json_encode($res);
?>
