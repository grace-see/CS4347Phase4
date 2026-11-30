<?php

    ini_set('display_errors', '0');

    function exit_with_error($message) {
        $res = array("message" => $message);
        header('Content-Type: application/json; charset=utf-8');
        http_response_code('400');
        echo json_encode($res);
        exit();
    }

    set_exception_handler(function ($e) {
        error_log($e);
        $friendly = array(
            1452 => "That refers to a record that doesn't exist. Check the IDs you entered.",
            1451 => "That record is still used by other records, so it can't be changed or deleted.",
            1062 => "A record with that ID already exists.",
            1048 => "A required value is missing.",
            1366 => "One of the values is missing or not valid.",
            1292 => "One of the values (such as a date) is not valid.",
            1406 => "One of the values is too long.",
            2002 => "Can't connect to the database. Is MySQL running?",
            1045 => "Can't connect to the database (wrong username or password).",
        );
        $code = ($e instanceof mysqli_sql_exception) ? $e->getCode() : 0;
        exit_with_error($friendly[$code] ?? "Something went wrong with the database. Please check your input and try again.");
    });

?>