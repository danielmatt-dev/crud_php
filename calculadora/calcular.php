<?php
$result = '';
$num1 = '';
$num2 = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $num1 = isset($_POST['num1']) ? floatval($_POST['num1']) : 0;
    $num2 = isset($_POST['num2']) ? floatval($_POST['num2']) : 0;
    $result = $num1 + $num2;
}
?>

<form method="post">
    <label>Resultado:</label>
    <input type="text" readonly value="<?php echo htmlspecialchars($result); ?>">
</form>