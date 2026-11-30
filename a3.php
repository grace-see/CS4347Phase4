<?php
// Show MySQL errors as exceptions so the catch block can handle them.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/*
 * Read one text field from the form.
 * The form uses GET, so submitted values are available in $_GET.
 * Return an empty string if the field was not provided.
 */
function textInput(string $name): string
{
    $value = $_GET[$name] ?? '';

    // A normal text box submits one string.
    // Return blank for unexpected input types.
    return is_string($value) ? trim($value) : '';
}

/*
 * Read fields that can contain more than one value.
 *
 * Text boxes such as Material and Clothing Line accept comma-separated
 * values. Checkbox groups such as Gender and Size submit arrays.
 */
function listInput(string $name, bool $checkbox = false): array
{
    $value = $_GET[$name] ?? '';

    if ($checkbox) {
        // Checkbox input should arrive as an array, for example Gender[].
        if (!is_array($value)) {
            return [];
        }

        $values = $value;
    } else {
        // Text input should arrive as one string.
        if (!is_string($value)) {
            return [];
        }

        // Allow a user to enter multiple values separated by commas.
        $values = explode(',', $value);
    }

    // Remove spaces around each value and ignore empty entries.
    $items = [];

    foreach ($values as $item) {
        if (is_string($item) && trim($item) !== '') {
            $items[] = trim($item);
        }
    }

    return $items;
}

/*
 * Build a list of conditions for the SQL WHERE clause.
 * Empty form fields are skipped, so users can search using only some fields.
 */
$conditions = [];

// Read the single-value fields.
$itemNo = textInput('Item_No');
$price = textInput('Price');
$currentStock = textInput('Current_Stock');
$material = textInput('Material');

// Add an item-number condition only when the box has a value.
if ($itemNo !== '') {
    $conditions[] = "i.Item_No = '$itemNo'";
}

// Add a price condition only when the box has a value.
if ($price !== '') {
    $conditions[] = "i.Price = '$price'";
}

// Add a current-stock condition only when the box has a value.
if ($currentStock !== '') {
    $conditions[] = "i.Current_Stock = '$currentStock'";
}

// Allow one or more comma-separated material values.
if ($material !== '') {
    $materials = listInput('Material');
    $materialValues = [];

    foreach ($materials as $value) {
        // Put each text value into SQL quotes for this demo query.
        $materialValues[] = "'$value'";
    }

    $conditions[] = 'i.Material IN (' . implode(', ', $materialValues) . ')';
}

/*
 * Clothing line names are stored in C_Line_Contains, which links clothing
 * items to their clothing lines. EXISTS checks whether an item has one of
 * the requested clothing-line names.
 */
$clothingLines = listInput('CL_Name');

if ($clothingLines) {
    $lineValues = [];

    foreach ($clothingLines as $value) {
        $lineValues[] = "'$value'";
    }

    $conditions[] = 'EXISTS (
        SELECT 1
        FROM C_Line_Contains AS c
        WHERE c.Item_No = i.Item_No
          AND c.CL_Name IN (' . implode(', ', $lineValues) . ')
    )';
}

/*
 * Gender and Size are checkbox groups.
 * If the user checks multiple options, IN lets the query match any selected
 * value for that field.
 */
foreach (['Gender', 'Size'] as $field) {
    $values = listInput($field, true);

    if ($values) {
        $quotedValues = [];

        foreach ($values as $value) {
            $quotedValues[] = "'$value'";
        }

        $conditions[] = 'i.' . $field . ' IN (' . implode(', ', $quotedValues) . ')';
    }
}

// Do not run a search if the user left every field blank.
if (!$conditions) {
    exit('Please fill in at least one search field.');
}

try {
    // CHANGE PASSWORD HERE to your local MySQL password.
    $db = new mysqli(
        'localhost',
        'root',
        'pass',
        'comet_apparel'
    );

    // Use UTF-8 for data sent between PHP and MySQL.
    $db->set_charset('utf8mb4');

    /*
     * Part A demonstration query.
     * The form values are inserted directly into the SQL text.
     * This is intentionally vulnerable for the local class demonstration.
     * Part B should use prepared statements to keep input separate from SQL.
     */
    $sql = 'SELECT i.Item_No, i.Gender, i.Size, i.Material, i.Price, i.Current_Stock '
         . 'FROM Clothing_Item AS i '
         . 'WHERE ' . implode(' AND ', $conditions)
         . ' ORDER BY i.Item_No';

    // Send the completed SQL statement to MySQL.
    $result = $db->query($sql);

    // Store all matching rows so the HTML below can display them.
    $rows = $result->fetch_all(MYSQLI_ASSOC);

    // Free the result data and close the database connection.
    $result->free();
    $db->close();
} catch (mysqli_sql_exception $error) {
    // Write the detailed error to the PHP server log for troubleshooting.
    error_log($error->getMessage());

    // Return a general error to the browser.
    http_response_code(500);
    exit('Search failed. Check the database settings and PHP error log.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clothing Item Search Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main>
        <h1>Clothing Item Search Results</h1>

        <?php if (empty($rows)): ?>
            <!-- Show this message when no database rows matched. -->
            <p>No matching clothing items found.</p>
        <?php else: ?>
            <!-- Display each matching clothing item in a table. -->
            <table>
                <thead>
                    <tr>
                        <th>Item No.</th>
                        <th>Gender</th>
                        <th>Size</th>
                        <th>Material</th>
                        <th>Price</th>
                        <th>Current Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <!-- Escape output so database text is displayed safely as HTML. -->
                            <td><?= htmlspecialchars((string) $row['Item_No'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['Gender'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['Size'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['Material'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['Price'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['Current_Stock'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>