<?php
declare(strict_types=1);
require_once __DIR__ . '/_common.php';

require_http_method('POST');
$input = read_json_input();
$customerInput = isset($input['customer']) && is_array($input['customer']) ? $input['customer'] : [];
$name = text_value($customerInput['name'] ?? '');
$email = text_value($customerInput['email'] ?? '');
$phone = text_value($customerInput['phone'] ?? '');
$address = text_value($customerInput['address'] ?? '');
$city = text_value($customerInput['city'] ?? '');
$payment = text_value($input['payment'] ?? 'cod');
$promoCode = strtoupper(text_value($input['promoCode'] ?? ''));
$items = $input['items'] ?? null;

$errors = [];
if (!preg_match("/^(?=.{3,80}$)[\\p{L}][\\p{L}\\s.'-]+$/u", $name)) {
    $errors['fullName'] = 'Enter a full name containing at least 3 letters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    $errors['email'] = 'Enter a valid email address.';
}
$normalizedPhone = preg_replace('/[\\s-]+/', '', $phone);
if (!preg_match('/^(\\+20|0020|0)?1[0125][0-9]{8}$/', $normalizedPhone)) {
    $errors['phone'] = 'Enter a valid Egyptian mobile number.';
}
if (strlen($address) < 8 || strlen($address) > 250) {
    $errors['address'] = 'Enter a delivery address of at least 8 characters.';
}
$allowedCities = [
    'Alexandria', 'Cairo', 'Giza', 'Mansoura', 'Tanta', 'Port Said',
    'Suez', 'Ismailia', 'Damanhour', 'Hurghada', 'Luxor', 'Aswan', 'Other'
];
if (!in_array($city, $allowedCities, true)) {
    $errors['city'] = 'Choose a valid city.';
}
if (!in_array($payment, ['cod', 'card'], true)) {
    $errors['payment'] = 'Choose a valid payment method.';
}
if ($promoCode !== '' && $promoCode !== 'BEAUTY10') {
    $errors['promoCode'] = 'The promo code is not valid.';
}
if (!is_array($items) || count($items) < 1 || count($items) > 50) {
    $errors['items'] = 'Your cart must contain at least one product.';
}

$cleanItems = [];
if (is_array($items)) {
    foreach ($items as $line) {
        if (!is_array($line)) {
            $errors['items'] = 'The cart contains an invalid item.';
            break;
        }
        $productId = filter_var($line['id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($line['qty'] ?? null, FILTER_VALIDATE_INT);
        if (!$productId || !$quantity || $productId < 1 || $quantity < 1 || $quantity > 10) {
            $errors['items'] = 'Each product must have a valid ID and a quantity from 1 to 10.';
            break;
        }
        $cleanItems[$productId] = ($cleanItems[$productId] ?? 0) + $quantity;
        if ($cleanItems[$productId] > 10) {
            $errors['items'] = 'A product quantity cannot exceed 10.';
            break;
        }
    }
}

if ($errors) {
    json_response([
        'success' => false,
        'message' => 'Please correct the highlighted information and try again.',
        'errors' => $errors,
    ], 422);
}

$pdo = database_or_error();

try {
    $ids = array_keys($cleanItems);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $productStatement = $pdo->prepare(
        "SELECT id, name, price, discount FROM products WHERE is_active = 1 AND id IN ({$placeholders})"
    );
    $productStatement->execute($ids);
    $productRows = $productStatement->fetchAll();
    $productsById = [];
    foreach ($productRows as $productRow) {
        $productsById[(int) $productRow['id']] = $productRow;
    }

    if (count($productsById) !== count($cleanItems)) {
        json_response(['success' => false, 'message' => 'One or more products are no longer available. Refresh your cart.'], 422);
    }

    $orderItems = [];
    $subtotal = 0;
    foreach ($cleanItems as $productId => $quantity) {
        $product = $productsById[$productId];
        $unitPrice = (int) round((float) $product['price'] * (1 - ((int) $product['discount'] / 100)));
        $subtotal += $unitPrice * $quantity;
        $orderItems[] = [
            'id' => (int) $productId,
            'name' => (string) $product['name'],
            'qty' => (int) $quantity,
            'price' => $unitPrice,
        ];
    }

    $discount = $promoCode === 'BEAUTY10' ? (int) round($subtotal * 0.10) : 0;
    $afterDiscount = $subtotal - $discount;
    $shipping = $afterDiscount === 0 || $afterDiscount >= 1000 ? 0 : 50;
    $total = $afterDiscount + $shipping;
    $itemCount = array_sum($cleanItems);
    $orderCode = 'BC-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $fullAddress = $address . ', ' . $city;

    $pdo->beginTransaction();

    $customerStatement = $pdo->prepare(
        'INSERT INTO customers (full_name, email, phone, address, city) VALUES (?, ?, ?, ?, ?)'
    );
    $customerStatement->execute([$name, $email, $normalizedPhone, $address, $city]);
    $customerId = (int) $pdo->lastInsertId();

    $orderStatement = $pdo->prepare(
        'INSERT INTO orders (order_code, customer_id, subtotal, discount_amount, shipping_fee, total_amount, promo_code, payment_method, order_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $storedPayment = $payment === 'card' ? 'card_demo' : 'cod';
    $orderStatement->execute([
        $orderCode, $customerId, $subtotal, $discount, $shipping, $total,
        $promoCode !== '' ? $promoCode : null, $storedPayment, 'pending'
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $itemStatement = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, line_total)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($orderItems as $line) {
        $itemStatement->execute([
            $orderId, $line['id'], $line['name'], $line['qty'],
            $line['price'], $line['price'] * $line['qty']
        ]);
    }

    $pdo->commit();

    $order = [
        'id' => $orderCode,
        'date' => date('d M Y, H:i'),
        'customer' => [
            'name' => $name,
            'email' => $email,
            'phone' => $normalizedPhone,
            'address' => $fullAddress,
        ],
        'payment' => $payment,
        'items' => $orderItems,
        'totals' => [
            'itemCount' => $itemCount,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => $total,
            'code' => $promoCode,
        ],
    ];

    json_response(['success' => true, 'message' => 'Order saved successfully.', 'order' => $order], 201);
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Beauty Shop create order error: ' . $error->getMessage());
    json_response(['success' => false, 'message' => 'The order could not be saved. Please try again.'], 500);
}
