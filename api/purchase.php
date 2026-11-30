<?php

    require_once 'exit_with_error_func.php';

    $customer = $_POST['CustomerID'];
    $all_item_no = $_POST['Item_No'];
    $all_qty = $_POST['Sale_Quantity'];

    $size = sizeof($all_item_no);
    date_default_timezone_set('America/Los_Angeles');
    $date = date('Y-m-d', time());

    $item_exists = 1;

    $message = "ok";

    $conn = new mysqli("localhost", "root", "pass", "comet_apparel");

    if (!$conn) {
        die("Connection failed: "
            . mysqli_connect_error());
    }

    $conn->begin_transaction();

    $check_customer = "SELECT * FROM Customer WHERE CustomerID=? LIMIT 1";
    if ($customer !== null) {
        $stmt = $conn->prepare($check_customer);
        $stmt->bind_param("i", $customer);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows == 0) {
            $conn->close();
            exit_with_error("Customer ID " . $customer . " doesn't exist. Sign up first to get a Customer ID.");
        }
        $stmt->close();
    }

    $check_item_exists = "SELECT * FROM Clothing_Item WHERE Item_No=? LIMIT 1";

    $most_recent_entry = "SELECT TransactionID FROM Sale ORDER BY TransactionID DESC LIMIT 1";

    $get_item_cost = "SELECT Price, COALESCE(On_Sale, 0)
                      FROM Clothing_Item
                      LEFT JOIN C_Line_Contains USING (Item_No)
                      LEFT JOIN Clothing_Line USING (CL_Name)
                      WHERE Item_No=?
                      ORDER BY On_Sale DESC
                      LIMIT 1";

    $insert_sale = "INSERT INTO Sale (CustomerID, Date, Cost)
                    VALUES (?, ?, ?)";
    
    $insert_sales_line = "INSERT INTO Sales_Line (TransactionID, Item_No, Sale_Quantity)
                          VALUES (?, ?, ?)";
    
    $deduct_item_qty = "UPDATE Clothing_Item
                        SET Current_Stock = Current_Stock - ?
                        WHERE Item_No=?";

    for ($i = 0; $i < $size; $i++) {
        if ($all_item_no[$i] === "") continue;
        if (intval($all_qty[$i]) < 1) {
            $conn->close();
            exit_with_error("Item " . $all_item_no[$i] . " needs a quantity of at least 1.");
        }
        if (count(array_keys($all_item_no, $all_item_no[$i])) > 1) {
            $conn->close();
            exit_with_error("Item " . $all_item_no[$i] . " is listed more than once. Put the total quantity in one row.");
        }
        if ($stmt = $conn->prepare($check_item_exists)) {
            if ($stmt->bind_param("i", $all_item_no[$i])) {
                $stmt->execute();
                $stmt->store_result();
                $item_exists = $stmt->num_rows;
                if (!($item_exists > 0)) {
                    $conn->close();
                    exit_with_error("One or more items listed do not exist.");
                }
            }
        }
    }

    /***** CALCULATE TOTAL COST OF SALE *****/
    $total_cost = 0.0;

    for ($i = 0; $i < $size; $i++) {
        if ($all_item_no[$i] === "") continue;
        if ($stmt = $conn->prepare($get_item_cost)) {
            if ($stmt->bind_param("i", $all_item_no[$i])) {
                $stmt->execute();
                $stmt->store_result();
                $stmt->bind_result($item_price, $sale_amt);
                $stmt->fetch();
                $total_cost += round(($item_price * floatval(1 - $sale_amt) * floatval($all_qty[$i])), 2);
            } else {
                $conn->close();
                exit_with_error("Issue processing order.");
            }
            $stmt->close();
        }
    }
        
        if ($stmt = $conn->prepare($insert_sale)) {
            if ($stmt->bind_param("isd", $customer, $date, $total_cost)) {
                $stmt->execute();
            } else {
                $conn->close();
                exit_with_error("Issue processing order.");
            }
            $stmt->close();
        }

        //get id to insert in sales_line
        $result = $conn->query($most_recent_entry);
        $row = $result->fetch_assoc();
        $transaction = $row['TransactionID'];

        if ($stmt = $conn->prepare($insert_sales_line)) {
            for ($i = 0; $i < $size; $i++) {
                if ($all_item_no[$i] === "") continue;
                if ($stmt->bind_param("iii", $transaction, $all_item_no[$i], $all_qty[$i])) {
                    $stmt->execute();
                } else {
                    $conn->close();
                    exit_with_error("Issue processing order.");
                }
            }
            $stmt->close();
        }

        if ($stmt = $conn->prepare($deduct_item_qty)) {
            for ($i = 0; $i < $size; $i++) {
                if ($all_item_no[$i] === "") continue;
                if ($stmt->bind_param("ii", $all_qty[$i], $all_item_no[$i])) {
                    $stmt->execute();
                } else {
                    $conn->close();
                    exit_with_error("Issue processing order.");
                }
            }
            $stmt->close();
        }

    $conn->commit();
    $conn->close();

    header('Content-Type: application/json; charset=utf-8');
    $res = array("message" => $message);
    echo json_encode($res);

?>