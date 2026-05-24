<?php
// FILE: feedms/checkout_success.php
session_start();

if (!isset($_GET['total'])) {
    header("Location: customer_home.php");
    exit();
}

$total_amount = floatval($_GET['total']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Successful - SENGAM FEEDS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .success-container {
            max-width: 700px;
            width: 100%;
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-card {
            background: white;
            border-radius: 25px;
            padding: 50px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .success-icon {
            width: 120px;
            height: 120px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #27ae60, #229954);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: white;
            animation: scaleIn 0.6s ease-out 0.3s both;
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
            }
            to {
                transform: scale(1);
            }
        }

        .checkmark {
            animation: checkmark 0.8s ease-in-out 0.8s both;
        }

        @keyframes checkmark {
            0% {
                transform: scale(0) rotate(0deg);
            }
            50% {
                transform: scale(1.2) rotate(180deg);
            }
            100% {
                transform: scale(1) rotate(360deg);
            }
        }

        .total-amount {
            font-size: 2.5rem;
            color: #27ae60;
            font-weight: 900;
            margin: 20px 0;
        }

        .btn-action {
            padding: 14px 40px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1.05rem;
            transition: all 0.3s ease;
            margin: 10px;
        }

        .confetti {
            position: fixed;
            width: 10px;
            height: 10px;
            background: #27ae60;
            position: absolute;
            animation: confetti-fall 3s ease-out forwards;
        }

        @keyframes confetti-fall {
            to {
                transform: translateY(100vh) rotate(360deg);
                opacity: 0;
            }
        }
    </style>
</head>
<body>

    <div class="success-container">
        <div class="success-card">
            <div class="success-icon">
                <i class="fas fa-check checkmark"></i>
            </div>

            <h1 class="display-5 fw-bold text-success mb-3">Order Placed Successfully! 🎉</h1>
            <p class="lead text-muted mb-4">
                Thank you for your order. We'll process it shortly and keep you updated.
            </p>

            <div class="alert alert-success">
                <h5 class="fw-bold mb-2">
                    <i class="fas fa-box me-2"></i>Order Confirmation
                </h5>
                <p class="mb-0">
                    Your order has been received and is being processed. You will receive a confirmation call shortly.
                </p>
            </div>

            <div class="total-amount">₹<?php echo number_format($total_amount, 2); ?></div>
            <p class="text-muted mb-4">Total Order Value</p>

            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                <strong>What's Next?</strong> Our team will verify your order and contact you for delivery confirmation.
            </div>

            <div class="mt-4">
                <a href="customer_home.php" class="btn btn-success btn-action">
                    <i class="fas fa-tachometer-alt me-2"></i> View My Orders
                </a>
                <a href="products.php" class="btn btn-outline-success btn-action">
                    <i class="fas fa-shopping-bag me-2"></i> Continue Shopping
                </a>
            </div>

            <div class="mt-4 pt-4 border-top">
                <h6 class="fw-bold mb-3">Need Help?</h6>
                <p class="text-muted mb-2">
                    <i class="fas fa-phone me-2"></i> +91 93449 20420<br>
                    <i class="fas fa-envelope me-2"></i> sengamfeeds@gmail.com
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Create confetti effect
        for (let i = 0; i < 50; i++) {
            setTimeout(() => {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.backgroundColor = ['#27ae60', '#FFD700', '#3498db', '#e74c3c'][Math.floor(Math.random() * 4)];
                confetti.style.animationDelay = Math.random() * 0.5 + 's';
                document.body.appendChild(confetti);
                
                setTimeout(() => confetti.remove(), 3000);
            }, i * 50);
        }
    </script>
</body>
</html>