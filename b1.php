<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/*
 * Read one text field from the GET form.
 * If the field is missing or malformed, treat it as blank.
 */
function textInput(string $name): string
{
    $value = $_GET[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

/*
 * Read comma-separated text fields or checkbox groups.
 * Material and Clothing Line accept comma-separated values.
 * Gender and Size are checkbox arrays.
 */
function listInput(string $name, bool $checkbox = false): array
{
    $value = $_GET[$name] ?? '';

    if ($checkbox) {
        if (!is_array($value)) {
            return [];
        }

        $values = $value;
    } else {
        if (!is_string($value)) {
            return [];
        }

        $values = explode(',', $value);
    }

    $items = [];

    foreach ($values as $item) {
        if (is_string($item) && trim($item) !== '') {
            $items[] = trim($item);
        }
    }

    return $items;
}

$conditions = [];
$params = [];
$types = '';

/*
 * Add one placeholder and its value to the query.
 * The value goes into $params, separate from the SQL text.
 */
function addCondition(
    string $condition,
    array $values,
    string $valueTypes,
    array &$conditions,
    array &$params,
    string &$types
): void {
    $conditions[] = $condition;
    $types .= $valueTypes;

    foreach ($values as $value) {
        $params[] = $value;
    }
}

// Item number uses the integer bind type.
$itemNo = textInput('Item_No');

if ($itemNo !== '') {
    if (!ctype_digit($itemNo)) {
        exit('Item number must be a whole number.');
    }

    addCondition(
        'i.Item_No = ?',
        [(int) $itemNo],
        'i',
        $conditions,
        $params,
        $types
    );
}

// Price uses the double bind type.
$price = textInput('Price');

if ($price !== '') {
    if (!preg_match('/^\d+(?:\.\d+)?$/D', $price)) {
        exit('Enter a valid price, such as 26.99.');
    }

    addCondition(
        'i.Price = ?',
        [(float) $price],
        'd',
        $conditions,
        $params,
        $types
    );
}

// Current stock uses the integer bind type.
$currentStock = textInput('Current_Stock');

if ($currentStock !== '') {
    if (!ctype_digit($currentStock)) {
        exit('Current stock must be a whole number.');
    }

    addCondition(
        'i.Current_Stock = ?',
        [(int) $currentStock],
        'i',
        $conditions,
        $params,
        $types
    );
}

// Material can contain one or more comma-separated values.
$materials = listInput('Material');

if ($materials) {
    $placeholders = implode(', ', array_fill(0, count($materials), '?'));

    addCondition(
        "i.Material IN ($placeholders)",
        $materials,
        str_repeat('s', count($materials)),
        $conditions,
        $params,
        $types
    );
}

// Clothing lines are matched through the relationship table.
$clothingLines = listInput('CL_Name');

if ($clothingLines) {
    $placeholders = implode(', ', array_fill(0, count($clothingLines), '?'));

    addCondition(
        "EXISTS (
            SELECT 1
            FROM C_Line_Contains AS c
            WHERE c.Item_No = i.Item_No
              AND c.CL_Name IN ($placeholders)
        )",
        $clothingLines,
        str_repeat('s', count($clothingLines)),
        $conditions,
        $params,
        $types
    );
}

// Gender and Size are checkbox groups and can have multiple selections.
foreach (['Gender', 'Size'] as $field) {
    $values = listInput($field, true);

    if ($values) {
        $placeholders = implode(', ', array_fill(0, count($values), '?'));

        addCondition(
            "i.$field IN ($placeholders)",
            $values,
            str_repeat('s', count($values)),
            $conditions,
            $params,
            $types
        );
    }
}

// Require at least one search filter.
if (!$conditions) {
    exit('Please fill in at least one search field.');
}

// Build the SQL structure. User values are represented by ? placeholders.
$sql = 'SELECT i.Item_No, i.Gender, i.Size, i.Material, i.Price, i.Current_Stock
        FROM Clothing_Item AS i
        WHERE ' . implode(' AND ', $conditions) . '
        ORDER BY i.Item_No';

try {
    // Replace the password placeholder with your current local MySQL password.
    $db = new mysqli(
        'localhost',
        'root',
        'pass',
        'comet_apparel'
    );

    $db->set_charset('utf8mb4');

    // Step 1: Send the SQL structure to MySQL for preparation.
    $stmt = $db->prepare($sql);

    // Step 2: Bind each search value as data.
    // bind_param requires the values to be passed by reference.
    $bindArguments = [$types];

    foreach ($params as $index => &$value) {
        $bindArguments[] = &$value;
    }

    unset($value);

    call_user_func_array([$stmt, 'bind_param'], $bindArguments);

    // Step 3: Execute the prepared query.
    $stmt->execute();

    // Step 4: Bind the returned columns to PHP variables.
    $stmt->bind_result(
        $itemNoResult,
        $genderResult,
        $sizeResult,
        $materialResult,
        $priceResult,
        $stockResult
    );

    // Step 5: Fetch each result row for the HTML table.
    $rows = [];

    while ($stmt->fetch()) {
        $rows[] = [
            'Item_No' => $itemNoResult,
            'Gender' => $genderResult,
            'Size' => $sizeResult,
            'Material' => $materialResult,
            'Price' => $priceResult,
            'Current_Stock' => $stockResult
        ];
    }

    $stmt->close();
    $db->close();
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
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
            <p>No matching clothing items found.</p>
        <?php else: ?>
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
                            <?php foreach ($row as $value): ?>
                                <td><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>
</html>