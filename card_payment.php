<?php
session_start();
include "config.php";

// Check user access
if(!isset($_SESSION['user']) || $_SESSION['user']['role'] != "user"){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];

// Check if there's a pending payment
$pending_order_id = $_SESSION['pending_order_id'] ?? null;
$pending_order_ids = $_SESSION['pending_order_ids'] ?? null;
$payment_amount = $_SESSION['payment_amount'] ?? 0;

if(!$pending_order_id && !$pending_order_ids){
    header("Location: user.php");
    exit();
}

// Process card payment
if(isset($_POST['process_payment'])){
    $card_holder_name = mysqli_real_escape_string($conn, $_POST['card_holder_name']);
    $card_number = preg_replace('/\s+/', '', $_POST['card_number']);
    $card_expiry = mysqli_real_escape_string($conn, $_POST['card_expiry']);
    $card_cvv = mysqli_real_escape_string($conn, $_POST['card_cvv']);
    
    // Validate card details
    $errors = [];
    
    if(empty($card_holder_name)){
        $errors[] = "Emri në kartë është i detyrueshëm";
    }
    
    if(strlen($card_number) < 13 || strlen($card_number) > 19){
        $errors[] = "Numri i kartës duhet të ketë 13-19 shifra";
    }
    
    if(!preg_match('/^(0[1-9]|1[0-2])\/([0-9]{2})$/', $card_expiry)){
        $errors[] = "Data e skadencës duhet të jetë në formatin MM/YY";
    } else {
        // Check if card is expired
        $expiry_parts = explode('/', $card_expiry);
        $expiry_month = $expiry_parts[0];
        $expiry_year = '20' . $expiry_parts[1];
        $current_date = new DateTime();
        $expiry_date = new DateTime($expiry_year . '-' . $expiry_month . '-01');
        $expiry_date->modify('+1 month');
        if($current_date > $expiry_date){
            $errors[] = "Karta ka skaduar";
        }
    }
    
    if(strlen($card_cvv) < 3 || strlen($card_cvv) > 4){
        $errors[] = "CVV/CVC duhet të ketë 3 ose 4 shifra";
    }
    
    if(empty($errors)){
        // Process single order
        if($pending_order_id){
            $order_check = mysqli_query($conn, "SELECT * FROM orders WHERE id=$pending_order_id AND user_id=$user_id AND status='Pending'");
            if(mysqli_num_rows($order_check) > 0){
                $order = mysqli_fetch_assoc($order_check);
                
                // Save card payment
                mysqli_query($conn, "INSERT INTO card_payments (order_id, user_id, card_holder_name, card_number, card_expiry, card_cvv, amount, status) 
                                    VALUES ($pending_order_id, $user_id, '$card_holder_name', '$card_number', '$card_expiry', '$card_cvv', '$payment_amount', 'completed')");
                
                // Update order status
                mysqli_query($conn, "UPDATE orders SET status='Approved' WHERE id=$pending_order_id");
                
                // Create notification
                mysqli_query($conn, "INSERT INTO notifications (user_id, title, message, type) 
                                    VALUES ($user_id, 'Pagesa u krye', 'Pagesa për porosinë #$pending_order_id u krye me sukses!', 'success')");
                
                unset($_SESSION['pending_order_id']);
                unset($_SESSION['payment_amount']);
                
                $_SESSION['message'] = "Pagesa u krye me sukses! Porosia juaj është pranuar.";
                $_SESSION['msg_type'] = "success";
                header("Location: user.php#orders");
                exit();
            }
        }
        
        // Process multiple orders (from cart)
        if($pending_order_ids && is_array($pending_order_ids)){
            $all_success = true;
            $total_amount = 0;
            
            foreach($pending_order_ids as $order_id){
                $order_check = mysqli_query($conn, "SELECT * FROM orders WHERE id=$order_id AND user_id=$user_id AND status='Pending'");
                if(mysqli_num_rows($order_check) > 0){
                    $order = mysqli_fetch_assoc($order_check);
                    $total_amount += $order['total_price'] + $order['shipping_cost'];
                    
                    // Save card payment for each order
                    mysqli_query($conn, "INSERT INTO card_payments (order_id, user_id, card_holder_name, card_number, card_expiry, card_cvv, amount, status) 
                                        VALUES ($order_id, $user_id, '$card_holder_name', '$card_number', '$card_expiry', '$card_cvv', '{$order['total_price']}', 'completed')");
                    
                    // Update order status
                    mysqli_query($conn, "UPDATE orders SET status='Approved' WHERE id=$order_id");
                    
                    // Create notification for each order
                    mysqli_query($conn, "INSERT INTO notifications (user_id, title, message, type) 
                                        VALUES ($user_id, 'Pagesa u krye', 'Pagesa për porosinë #$order_id u krye me sukses!', 'success')");
                } else {
                    $all_success = false;
                }
            }
            
            if($all_success){
                unset($_SESSION['pending_order_ids']);
                unset($_SESSION['payment_amount']);
                
                $_SESSION['message'] = "Pagesa u krye me sukses! " . count($pending_order_ids) . " porosi u pranuan.";
                $_SESSION['msg_type'] = "success";
                header("Location: user.php#orders");
                exit();
            }
        }
    }
    
    // If there are errors, store them in session and redirect back
    if(!empty($errors)){
        $_SESSION['payment_errors'] = $errors;
        header("Location: card_payment.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagesa me Kartë - StyleStore</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .payment-container {
            max-width: 500px;
            width: 100%;
            margin: 0 auto;
        }

        .payment-card {
            background: white;
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.2);
            transition: transform 0.3s;
        }

        .payment-card:hover {
            transform: translateY(-5px);
        }

        .payment-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .payment-header i {
            font-size: 4rem;
            color: #667eea;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .payment-header h1 {
            font-size: 1.8rem;
            color: #2d3748;
            margin-top: 10px;
        }

        .payment-header p {
            color: #718096;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .amount-info {
            background: #f8fafc;
            padding: 20px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 25px;
            border: 2px solid #e2e8f0;
        }

        .amount-info .label {
            color: #718096;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .amount-info .amount {
            font-size: 2rem;
            font-weight: bold;
            color: #48bb78;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2d3748;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .form-group label i {
            margin-right: 8px;
            color: #667eea;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }

        .card-number-input {
            letter-spacing: 2px;
            font-family: monospace;
            font-size: 1.1rem;
        }

        .card-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .card-icons {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            justify-content: flex-end;
        }

        .card-icons i {
            font-size: 1.5rem;
            color: #cbd5e0;
            transition: color 0.3s;
        }

        .card-icons i.active {
            color: #667eea;
        }

        .btn-pay {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-pay:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102,126,234,0.3);
        }

        .btn-pay:active {
            transform: translateY(0);
        }

        .btn-cancel {
            width: 100%;
            padding: 12px;
            background: transparent;
            border: 2px solid #e2e8f0;
            color: #718096;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 15px;
            text-decoration: none;
        }

        .btn-cancel:hover {
            background: #f8fafc;
            border-color: #f56565;
            color: #f56565;
        }

        .security-badge {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            color: #a0aec0;
            font-size: 0.8rem;
        }

        .security-badge i {
            margin-right: 5px;
            color: #48bb78;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: #fed7d7;
            color: #742a2a;
            border-left: 5px solid #f56565;
        }

        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border-left: 5px solid #48bb78;
        }

        .alert i {
            font-size: 1.2rem;
        }

        .error-list {
            margin-top: 10px;
            padding-left: 20px;
        }

        .error-list li {
            margin: 5px 0;
        }

        @media (max-width: 768px) {
            .payment-card {
                padding: 25px;
            }
            .card-row {
                grid-template-columns: 1fr;
            }
            .payment-header h1 {
                font-size: 1.5rem;
            }
            .amount-info .amount {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="payment-card">
            <div class="payment-header">
                <i class="fas fa-credit-card"></i>
                <h1>Pagesa me Kartë</h1>
                <p>Plotësoni të dhënat e kartës suaj</p>
            </div>

            <div class="amount-info">
                <div class="label">Shuma për t'u paguar</div>
                <div class="amount">$<?php echo number_format($payment_amount, 2); ?></div>
            </div>

            <?php if(isset($_SESSION['payment_errors']) && !empty($_SESSION['payment_errors'])): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <div>
                    <strong>Gabime në pagesë:</strong>
                    <ul class="error-list">
                        <?php foreach($_SESSION['payment_errors'] as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php unset($_SESSION['payment_errors']); endif; ?>

            <form method="POST" id="paymentForm">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Emri në Kartë</label>
                    <input type="text" name="card_holder_name" class="form-control" placeholder="Emri siç shfaqet në kartë" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-credit-card"></i> Numri i Kartës</label>
                    <input type="text" name="card_number" id="cardNumber" class="form-control card-number-input" placeholder="1234 5678 9012 3456" maxlength="19" required>
                    <div class="card-icons">
                        <i class="fab fa-cc-visa" id="visaIcon"></i>
                        <i class="fab fa-cc-mastercard" id="mastercardIcon"></i>
                        <i class="fab fa-cc-amex" id="amexIcon"></i>
                        <i class="fab fa-cc-discover" id="discoverIcon"></i>
                    </div>
                </div>

                <div class="card-row">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Data e Skadencës</label>
                        <input type="text" name="card_expiry" class="form-control" placeholder="MM/YY" maxlength="5" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> CVV/CVC</label>
                        <input type="text" name="card_cvv" class="form-control" placeholder="123" maxlength="4" required>
                    </div>
                </div>

                <button type="submit" name="process_payment" class="btn-pay">
                    <i class="fas fa-check-circle"></i> Paguaj $<?php echo number_format($payment_amount, 2); ?>
                </button>
                
                <a href="user.php" class="btn-cancel">
                    <i class="fas fa-arrow-left"></i> Anulo dhe Kthehu
                </a>
            </form>

            <div class="security-badge">
                <i class="fas fa-shield-alt"></i> Pagesa juaj është e sigurt dhe e koduar
                <br>
                <small>Ne nuk ruajmë të dhënat e kartës suaj</small>
            </div>
        </div>
    </div>

    <script>
        // Format card number with spaces
        const cardNumberInput = document.getElementById('cardNumber');
        if(cardNumberInput){
            cardNumberInput.addEventListener('input', function(e) {
                let value = this.value.replace(/\s/g, '');
                if(value.length > 0){
                    value = value.match(/.{1,4}/g).join(' ');
                }
                this.value = value;
                
                // Detect card type
                detectCardType(value.replace(/\s/g, ''));
            });
        }

        function detectCardType(cardNumber){
            const visaIcon = document.getElementById('visaIcon');
            const mastercardIcon = document.getElementById('mastercardIcon');
            const amexIcon = document.getElementById('amexIcon');
            const discoverIcon = document.getElementById('discoverIcon');
            
            // Reset all icons
            [visaIcon, mastercardIcon, amexIcon, discoverIcon].forEach(icon => {
                if(icon) icon.style.color = '#cbd5e0';
            });
            
            if(cardNumber.startsWith('4')){
                if(visaIcon) visaIcon.style.color = '#667eea';
            } else if(cardNumber.startsWith('5')){
                if(mastercardIcon) mastercardIcon.style.color = '#667eea';
            } else if(cardNumber.startsWith('3')){
                if(amexIcon) amexIcon.style.color = '#667eea';
            } else if(cardNumber.startsWith('6')){
                if(discoverIcon) discoverIcon.style.color = '#667eea';
            }
        }

        // Format expiry date
        const expiryInput = document.querySelector('input[name="card_expiry"]');
        if(expiryInput){
            expiryInput.addEventListener('input', function(e) {
                let value = this.value.replace(/\D/g, '');
                if(value.length >= 2){
                    value = value.substring(0,2) + '/' + value.substring(2,4);
                }
                this.value = value;
            });
        }

        // Format CVV
        const cvvInput = document.querySelector('input[name="card_cvv"]');
        if(cvvInput){
            cvvInput.addEventListener('input', function(e) {
                this.value = this.value.replace(/\D/g, '').substring(0,4);
            });
        }

        // Form validation
        const form = document.getElementById('paymentForm');
        if(form){
            form.addEventListener('submit', function(e) {
                const cardNumber = document.querySelector('input[name="card_number"]').value.replace(/\s/g, '');
                const expiry = document.querySelector('input[name="card_expiry"]').value;
                const cvv = document.querySelector('input[name="card_cvv"]').value;
                let hasError = false;
                
                // Validate card number
                if(cardNumber.length < 13 || cardNumber.length > 19){
                    alert('Numri i kartës duhet të ketë 13-19 shifra');
                    hasError = true;
                }
                
                // Validate expiry
                if(!/^(0[1-9]|1[0-2])\/([0-9]{2})$/.test(expiry)){
                    alert('Data e skadencës duhet të jetë në formatin MM/YY');
                    hasError = true;
                }
                
                // Validate CVV
                if(cvv.length < 3 || cvv.length > 4){
                    alert('CVV/CVC duhet të ketë 3 ose 4 shifra');
                    hasError = true;
                }
                
                if(hasError){
                    e.preventDefault();
                }
            });
        }
    </script>
</body>
</html>