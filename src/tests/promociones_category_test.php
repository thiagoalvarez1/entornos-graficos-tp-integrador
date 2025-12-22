<?php
function getCategoryOrder()
{
    return ['Inicial' => 1, 'Medium' => 2, 'Premium' => 3];
}
function normalizeCategory($cat)
{
    if (!$cat) return null;
    $cat = trim($cat);
    return mb_convert_case($cat, MB_CASE_TITLE, "UTF-8");
}
function isCategorySufficient($userCat, $requiredCat, $orderMap = null)
{
    if ($requiredCat === null) return true;
    $orderMap = $orderMap ?: getCategoryOrder();
    $u = $orderMap[$userCat] ?? $orderMap['Inicial'];
    $r = $orderMap[$requiredCat] ?? $orderMap['Inicial'];
    return $u >= $r;
}
function assertCase($label, $cond, $msg = '')
{
    echo ($cond ? "[OK] " : "[FAIL] ") . $label . ($msg ? " - $msg" : "") . "\n";
}

$order = getCategoryOrder();

$tests = [
    ['user' => 'Premium', 'req' => 'Medium', true],
    ['user' => 'Medium', 'req' => 'Inicial', true],
    ['user' => 'Inicial', 'req' => 'Medium', false],
    ['user' => 'Premium', 'req' => null, true],
    ['user' => null, 'req' => 'Inicial', true], // usuario sin categoría -> Inicial por defecto
    ['user' => null, 'req' => 'Premium', false],
    ['user' => 'medium', 'req' => 'premium', false], // normalización
];

foreach ($tests as $t) {
    $u = normalizeCategory($t['user']);
    $r = normalizeCategory($t['req']);
    $ok = isCategorySufficient($u ?: 'Inicial', $r, $order);
    assertCase("user={$t['user']} req={$t['req']}", $ok === $t[2]);
}

// Jerarquía personalizable (invertida para prueba)
$custom = ['Inicial' => 3, 'Medium' => 2, 'Premium' => 1];
assertCase('Custom hierarchy Premium>=Medium?', isCategorySufficient('Premium', 'Medium', $custom) === false);
assertCase('Custom hierarchy Inicial>=Premium?', isCategorySufficient('Inicial', 'Premium', $custom) === true);
