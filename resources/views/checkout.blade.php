<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bakong KHQR Payment Checkout</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- QR Code Generator Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <!-- FontAwesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --bg-gradient: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #311042 100%);
            --glass-bg: rgba(30, 30, 50, 0.45);
            --glass-border: rgba(255, 255, 255, 0.08);
            --accent-pink: #d946ef;
            --accent-purple: #8b5cf6;
            --accent-cyan: #22d3ee;
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --success-color: #10b981;
            --success-bg: rgba(16, 185, 129, 0.15);
            --pending-color: #f59e0b;
            --pending-bg: rgba(245, 158, 11, 0.15);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg-gradient);
            background-attachment: fixed;
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 40px 20px;
            overflow-x: hidden;
        }

        header {
            text-align: center;
            margin-bottom: 40px;
            animation: fadeInDown 0.8s ease;
        }

        header h1 {
            font-size: 2.8rem;
            font-weight: 800;
            background: linear-gradient(to right, #38bdf8, var(--accent-pink), #fbbf24);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }

        header p {
            color: var(--text-secondary);
            font-size: 1.1rem;
            font-weight: 400;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 30px;
            align-items: start;
            animation: fadeInUp 0.8s ease;
        }

        @media (max-width: 900px) {
            .container {
                grid-template-columns: 1fr;
            }
        }

        /* Glassmorphism Card Style */
        .glass-card {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-card:hover {
            box-shadow: 0 24px 50px rgba(139, 92, 246, 0.15);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding-bottom: 15px;
        }

        .section-title i {
            color: var(--accent-cyan);
        }

        /* Products Grid */
        .products-grid {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .product-card {
            display: flex;
            gap: 20px;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.03);
            border-radius: 16px;
            padding: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: transparent;
            transition: background 0.3s ease;
        }

        .product-card.selected {
            background: rgba(139, 92, 246, 0.08);
            border-color: rgba(139, 92, 246, 0.3);
        }

        .product-card.selected::before {
            background: var(--accent-purple);
        }

        .product-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.05);
        }

        .product-image {
            width: 100px;
            height: 100px;
            border-radius: 12px;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .product-details {
            display: flex;
            flex-direction: column;
            justify-content: center;
            flex-grow: 1;
        }

        .product-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--text-primary);
        }

        .product-desc {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .product-price {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--accent-cyan);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Order Summary Card */
        .summary-details {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 1rem;
            color: var(--text-secondary);
        }

        .summary-row.total {
            font-size: 1.35rem;
            font-weight: 700;
            color: var(--text-primary);
            border-top: 1px dashed rgba(255, 255, 255, 0.1);
            padding-top: 15px;
            margin-top: 10px;
        }

        .summary-row.total span:last-child {
            color: var(--accent-pink);
        }

        /* Currency Selector */
        .currency-selector {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }

        .currency-btn {
            flex: 1;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 12px;
            color: var(--text-secondary);
            font-family: inherit;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .currency-btn.active {
            background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink));
            color: var(--text-primary);
            border-color: transparent;
            box-shadow: 0 4px 15px rgba(217, 70, 239, 0.3);
        }

        .pay-button {
            width: 100%;
            background: linear-gradient(90deg, #0ea5e9, #2563eb);
            color: var(--text-primary);
            border: none;
            border-radius: 16px;
            padding: 16px;
            font-family: inherit;
            font-size: 1.15rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 8px 24px rgba(37, 99, 235, 0.25);
        }

        .pay-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(37, 99, 235, 0.4);
            filter: brightness(1.1);
        }

        .pay-button:active {
            transform: translateY(0);
        }

        .pay-button:disabled {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.2);
            box-shadow: none;
            cursor: not-allowed;
            transform: none;
        }

        /* Modal Backdrop */
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s ease;
        }

        .modal-backdrop.show {
            opacity: 1;
            pointer-events: auto;
        }

        .modal-content {
            width: 90%;
            max-width: 480px;
            transform: scale(0.9);
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .modal-backdrop.show .modal-content {
            transform: scale(1);
        }

        /* QR Frame styling */
        .qr-card {
            background: #ffffff;
            color: #0f172a;
            border-radius: 28px;
            padding: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            position: relative;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .qr-header {
            width: 100%;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 15px;
        }

        /* KHQR Logo simulation */
        .khqr-logo-container {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .khqr-logo-box {
            background: #e11d48;
            color: white;
            font-size: 0.9rem;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 6px;
            letter-spacing: 0.5px;
        }

        .khqr-tagline {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 600;
        }

        .qr-close-btn {
            background: #f1f5f9;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            transition: all 0.2s ease;
        }

        .qr-close-btn:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .qr-code-wrapper {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 20px;
            padding: 20px;
            display: inline-block;
            margin-bottom: 20px;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.06);
            position: relative;
        }

        .qr-code-wrapper img {
            display: block;
        }

        .qr-amount {
            font-size: 1.8rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .qr-ref {
            font-size: 0.85rem;
            color: #64748b;
            font-family: monospace;
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: inline-block;
        }

        /* Status message indicator */
        .status-indicator {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: #f59e0b;
            background: #fef3c7;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.9rem;
            animation: pulse 2s infinite ease-in-out;
        }

        /* Confetti Canvas Simulation styling */
        .success-animation {
            display: none;
            text-align: center;
            padding: 20px 0;
        }

        .checkmark-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #d1fae5;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            color: #10b981;
            font-size: 2.5rem;
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.2);
            animation: scaleIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .success-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: #065f46;
            margin-bottom: 8px;
        }

        .success-text {
            font-size: 0.95rem;
            color: #374151;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .success-receipt {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 16px;
            text-align: left;
            width: 100%;
            margin-bottom: 25px;
        }

        .receipt-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            color: #4b5563;
            margin-bottom: 8px;
        }

        .receipt-row:last-child {
            margin-bottom: 0;
            border-top: 1px dashed #e5e7eb;
            padding-top: 8px;
            font-weight: 700;
            color: #111827;
        }

        .done-btn {
            background: #10b981;
            color: white;
            border: none;
            padding: 12px 30px;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 700;
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            transition: all 0.2s;
            width: 100%;
        }

        .done-btn:hover {
            filter: brightness(1.05);
            transform: translateY(-1px);
        }

        /* Webhook Simulator Panel */
        .simulator-panel {
            margin-top: 25px;
            background: rgba(245, 158, 11, 0.05);
            border: 1px dashed rgba(245, 158, 11, 0.25);
            border-radius: 16px;
            padding: 16px;
            text-align: left;
        }

        .simulator-header {
            font-size: 0.85rem;
            font-weight: 700;
            color: #f59e0b;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .simulator-header i {
            font-size: 0.95rem;
        }

        .simulator-desc {
            font-size: 0.78rem;
            color: var(--text-secondary);
            line-height: 1.4;
            margin-bottom: 12px;
        }

        .simulate-btn {
            background: rgba(245, 158, 11, 0.15);
            border: 1px solid rgba(245, 158, 11, 0.3);
            color: #fbbf24;
            padding: 8px 12px;
            font-size: 0.82rem;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .simulate-btn:hover {
            background: rgba(245, 158, 11, 0.25);
            color: white;
            border-color: rgba(245, 158, 11, 0.5);
        }

        /* Loading spinner */
        .spinner {
            width: 14px;
            height: 14px;
            border: 2px solid transparent;
            border-top-color: currentColor;
            border-right-color: currentColor;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            display: inline-block;
        }

        /* Animations */
        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.85; transform: scale(0.98); }
        }

        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes scaleIn {
            from { transform: scale(0.6); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        .confetti {
            position: absolute;
            width: 8px;
            height: 8px;
            background: #ffd700;
            border-radius: 50%;
            animation: confetti-fall 2.5s ease-out infinite;
            pointer-events: none;
            opacity: 0;
        }

        @keyframes confetti-fall {
            0% {
                transform: translateY(-50px) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(400px) rotate(360deg);
                opacity: 0;
            }
        }
    </style>
</head>
<body>

    <header>
        <h1><i class="fa-solid fa-qrcode"></i> Bakong Pay Gate</h1>
        <p>Integrate pay money seamlessly with Bakong KHQR</p>
    </header>

    <div class="container">
        <!-- Products Left Section -->
        <div class="glass-card">
            <h2 class="section-title"><i class="fa-solid fa-bag-shopping"></i> Choose a Product</h2>
            <div class="products-grid">
                @foreach($products as $product)
                <div class="product-card @if($loop->first) selected @endif" data-id="{{ $product['id'] }}" data-name="{{ $product['name'] }}" data-price="{{ $product['price'] }}">
                    <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" class="product-image">
                    <div class="product-details">
                        <h3 class="product-title">{{ $product['name'] }}</h3>
                        <p class="product-desc">{{ $product['description'] }}</p>
                        <div class="product-price">
                            <span>${{ number_format($product['price'], 2) }}</span>
                            <i class="fa-solid fa-circle-check" style="opacity: 0; transition: opacity 0.2s;"></i>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Checkout Summary Right Section -->
        <div class="glass-card">
            <h2 class="section-title"><i class="fa-solid fa-wallet"></i> Order Summary</h2>
            
            <div class="summary-details">
                <div class="summary-row">
                    <span>Product Name</span>
                    <span id="summary-product-name">Product Name</span>
                </div>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span id="summary-subtotal">$0.00</span>
                </div>
                <div class="summary-row">
                    <span>Service Fee</span>
                    <span>Free</span>
                </div>
                
                <h3 style="font-size: 1rem; margin-top: 15px; margin-bottom: 10px; font-weight: 600; color: var(--text-secondary);">Select Currency</h3>
                <div class="currency-selector">
                    <button class="currency-btn active" data-currency="USD">
                        <i class="fa-solid fa-dollar-sign"></i> USD
                    </button>
                    <button class="currency-btn" data-currency="KHR">
                        <i class="fa-solid fa-money-bill-1-wave"></i> KHR
                    </button>
                </div>

                <div class="summary-row total">
                    <span>Total Amount</span>
                    <span id="summary-total">$0.00</span>
                </div>
            </div>

            <button class="pay-button" id="checkout-btn">
                <span>Checkout with Bakong KHQR</span>
                <i class="fa-solid fa-arrow-right"></i>
            </button>
        </div>
    </div>

    <!-- Modal Backdrop -->
    <div class="modal-backdrop" id="qr-modal">
        <div class="modal-content">
            
            <!-- Standard scan frame -->
            <div class="qr-card" id="qr-scan-frame">
                <div class="qr-header">
                    <div class="khqr-logo-container">
                        <span class="khqr-logo-box">KHQR</span>
                        <span class="khqr-tagline">Bakong Open API</span>
                    </div>
                    <button class="qr-close-btn" id="close-modal-btn">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                
                <div class="qr-code-wrapper" id="qr-canvas-container">
                    <!-- Dynamic QR generated here -->
                </div>
                
                <!-- Format Selector Dropdown -->
                <div style="margin-bottom: 15px; width: 100%; max-width: 260px; text-align: left;">
                    <label for="qr-format-select" style="font-size: 0.75rem; font-weight: 700; color: #475569; margin-bottom: 6px; display: block;">QR Code Format Variant:</label>
                    <select id="qr-format-select" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid #cbd5e1; background: #f8fafc; font-size: 0.85rem; font-weight: 600; color: #334155; cursor: pointer; outline: none;">
                        <option value="2" selected>Individual + Bank Routing (Recommended)</option>
                        <option value="1">Individual Simple</option>
                        <option value="3">Merchant Simple</option>
                        <option value="4">Merchant + Bank Routing</option>
                    </select>
                </div>
                
                <div class="qr-amount" id="modal-display-amount">$0.00</div>
                <div class="qr-ref" id="modal-display-ref">TXN_XXXXXXXXX</div>
                
                <div class="status-indicator">
                    <span class="spinner"></span>
                    <span>Waiting for Payment...</span>
                </div>

                <!-- Deep Link Button (Visible on mobile/when deeplink is loaded) -->
                <div id="deeplink-container" style="display: none; width: 100%; margin-top: 15px;">
                    <a href="#" id="bakong-deeplink-btn" target="_blank" class="pay-button" style="background: linear-gradient(90deg, #e11d48, #be123c); text-decoration: none; box-shadow: 0 4px 15px rgba(225, 29, 72, 0.3);">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                        <span>Open in Bakong Wallet</span>
                    </a>
                </div>

                <!-- Simulation Tools Card -->
                <div class="simulator-panel">
                    <div class="simulator-header">
                        <i class="fa-solid fa-vial-virus"></i>
                        <span>Sandbox Webhook Simulator</span>
                    </div>
                    <p class="simulator-desc">
                        Simulate the Bakong payment success notification (webhook). This executes your server-side webhook endpoint and triggers real-time confirmation.
                    </p>
                    <button class="simulate-btn" id="trigger-simulation-btn">
                        <i class="fa-solid fa-bolt"></i>
                        <span>Simulate Webhook Success</span>
                    </button>
                </div>
            </div>

            <!-- Success frame -->
            <div class="qr-card success-animation" id="qr-success-frame">
                <div class="checkmark-circle">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div class="success-title">Payment Successful!</div>
                <div class="success-text">Your payment has been processed and confirmed instantly. Thank you for your purchase!</div>
                
                <div class="success-receipt">
                    <div class="receipt-row">
                        <span>Product</span>
                        <span id="receipt-product">Product Name</span>
                    </div>
                    <div class="receipt-row">
                        <span>Ref ID</span>
                        <span id="receipt-ref" style="font-family: monospace;">TXN_XXXXX</span>
                    </div>
                    <div class="receipt-row">
                        <span>Date</span>
                        <span id="receipt-date">July 5, 2026</span>
                    </div>
                    <div class="receipt-row">
                        <span>Amount Paid</span>
                        <span id="receipt-amount">$0.00</span>
                    </div>
                </div>

                <button class="done-btn" id="success-done-btn">Back to Shop</button>
            </div>

        </div>
    </div>

    <!-- Hidden form for CSRF token -->
    <input type="hidden" id="csrf-token" value="{{ csrf_token() }}">

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const productCards = document.querySelectorAll('.product-card');
            const summaryProductName = document.getElementById('summary-product-name');
            const summarySubtotal = document.getElementById('summary-subtotal');
            const summaryTotal = document.getElementById('summary-total');
            const currencyButtons = document.querySelectorAll('.currency-btn');
            const checkoutBtn = document.getElementById('checkout-btn');
            const qrModal = document.getElementById('qr-modal');
            const closeModalBtn = document.getElementById('close-modal-btn');
            const qrCanvasContainer = document.getElementById('qr-canvas-container');
            const modalDisplayAmount = document.getElementById('modal-display-amount');
            const modalDisplayRef = document.getElementById('modal-display-ref');
            const triggerSimulationBtn = document.getElementById('trigger-simulation-btn');
            const successDoneBtn = document.getElementById('success-done-btn');
            const deeplinkContainer = document.getElementById('deeplink-container');
            const bakongDeeplinkBtn = document.getElementById('bakong-deeplink-btn');
            const qrFormatSelect = document.getElementById('qr-format-select');
            
            const qrScanFrame = document.getElementById('qr-scan-frame');
            const qrSuccessFrame = document.getElementById('qr-success-frame');
            
            const receiptProduct = document.getElementById('receipt-product');
            const receiptRef = document.getElementById('receipt-ref');
            const receiptDate = document.getElementById('receipt-date');
            const receiptAmount = document.getElementById('receipt-amount');
            const csrfToken = document.getElementById('csrf-token').value;

            let selectedProduct = {
                name: '',
                price: 0,
                id: null
            };
            let selectedCurrency = 'USD';
            let currentOrderId = null;
            let pollingInterval = null;
            let qrcodeInstance = null;
            let currentQrPayloads = {};

            // Initialize product selection
            function selectProduct(card) {
                productCards.forEach(c => {
                    c.classList.remove('selected');
                    c.querySelector('.fa-circle-check').style.opacity = '0';
                });
                
                card.classList.add('selected');
                card.querySelector('.fa-circle-check').style.opacity = '1';
                
                selectedProduct.id = card.dataset.id;
                selectedProduct.name = card.dataset.name;
                selectedProduct.price = parseFloat(card.dataset.price);
                
                updateSummary();
            }

            productCards.forEach(card => {
                card.addEventListener('click', () => selectProduct(card));
            });

            // Select default product
            if (productCards.length > 0) {
                selectProduct(productCards[0]);
            }

            // Currency selection
            currencyButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    currencyButtons.forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    selectedCurrency = btn.dataset.currency;
                    updateSummary();
                });
            });

            function updateSummary() {
                summaryProductName.innerText = selectedProduct.name;
                
                let displayPrice = selectedProduct.price;
                let symbol = '$';
                
                if (selectedCurrency === 'KHR') {
                    // Quick conversion factor (e.g. 1 USD = 4100 KHR)
                    displayPrice = Math.round(selectedProduct.price * 4100);
                    symbol = '៛';
                    summarySubtotal.innerText = displayPrice.toLocaleString('en-US') + ' ' + symbol;
                    summaryTotal.innerText = displayPrice.toLocaleString('en-US') + ' ' + symbol;
                } else {
                    summarySubtotal.innerText = '$' + displayPrice.toFixed(2);
                    summaryTotal.innerText = '$' + displayPrice.toFixed(2);
                }
            }

            // Initialize Payment Process
            checkoutBtn.addEventListener('click', async () => {
                checkoutBtn.disabled = true;
                checkoutBtn.innerHTML = '<span>Processing...</span> <span class="spinner"></span>';
                
                let orderPrice = selectedProduct.price;
                if (selectedCurrency === 'KHR') {
                    orderPrice = Math.round(selectedProduct.price * 4100);
                }

                try {
                    const response = await fetch('/checkout', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            product_name: selectedProduct.name,
                            total_price: orderPrice,
                            currency: selectedCurrency
                        })
                    });

                    const result = await response.json();
                    
                    if (result.success) {
                        currentOrderId = result.order.id;
                        currentQrPayloads = result.qr_payloads;

                        // Set dropdown to option 2 (default)
                        qrFormatSelect.value = "2";
                        
                        // Clear canvas and generate new QR Code using default format 2
                        qrCanvasContainer.innerHTML = '';
                        qrcodeInstance = new QRCode(qrCanvasContainer, {
                            text: currentQrPayloads[2],
                            width: 220,
                            height: 220,
                            colorDark: '#0f172a',
                            colorLight: '#ffffff',
                            correctLevel: QRCode.CorrectLevel.M
                        });

                        // Set modal text details
                        const formattedPrice = selectedCurrency === 'USD' 
                            ? '$' + parseFloat(result.order.total_price).toFixed(2)
                            : parseFloat(result.order.total_price).toLocaleString('en-US') + ' ៛';

                        modalDisplayAmount.innerText = formattedPrice;
                        modalDisplayRef.innerText = result.order.external_ref;

                        // Set deeplink if available
                        if (result.deeplink) {
                            bakongDeeplinkBtn.href = result.deeplink;
                            deeplinkContainer.style.display = 'block';
                        } else {
                            deeplinkContainer.style.display = 'none';
                        }

                        // Open payment modal
                        qrScanFrame.style.display = 'flex';
                        qrSuccessFrame.style.display = 'none';
                        qrModal.classList.add('show');

                        // Start status polling
                        startPolling(currentOrderId);
                    } else {
                        alert('Error initiating checkout. Please try again.');
                    }
                } catch (error) {
                    console.error('Error during checkout request:', error);
                    alert('Network error. Failed to connect to server.');
                } finally {
                    checkoutBtn.disabled = false;
                    checkoutBtn.innerHTML = '<span>Checkout with Bakong KHQR</span> <i class="fa-solid fa-arrow-right"></i>';
                }
            });

            // QR Format Selector change listener
            qrFormatSelect.addEventListener('change', () => {
                const selectedVal = qrFormatSelect.value;
                const payload = currentQrPayloads[selectedVal];
                if (payload) {
                    qrCanvasContainer.innerHTML = '';
                    qrcodeInstance = new QRCode(qrCanvasContainer, {
                        text: payload,
                        width: 220,
                        height: 220,
                        colorDark: '#0f172a',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                    console.log(`Switched to QR Format Variant ${selectedVal}:`, payload);
                }
            });

            // Start polling order status
            function startPolling(orderId) {
                if (pollingInterval) clearInterval(pollingInterval);
                
                pollingInterval = setInterval(async () => {
                    try {
                        const response = await fetch(`/order/${orderId}/status`);
                        const result = await response.json();
                        
                        if (result.success && result.order.status === 'paid') {
                            clearInterval(pollingInterval);
                            showSuccessScreen(result.order);
                        }
                    } catch (e) {
                        console.error('Error polling status:', e);
                    }
                }, 2000);
            }

            // Webhook Simulation
            triggerSimulationBtn.addEventListener('click', async () => {
                if (!currentOrderId) return;
                triggerSimulationBtn.disabled = true;
                triggerSimulationBtn.innerHTML = '<span>Simulating Webhook...</span> <span class="spinner"></span>';
                
                try {
                    const response = await fetch('/simulate-webhook', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            order_id: currentOrderId
                        })
                    });
                    
                    const result = await response.json();
                    if (!result.success) {
                        alert('Simulation failed: ' + result.message);
                        triggerSimulationBtn.disabled = false;
                        triggerSimulationBtn.innerHTML = '<i class="fa-solid fa-bolt"></i> <span>Simulate Webhook Success</span>';
                    }
                } catch (error) {
                    console.error('Simulation error:', error);
                    alert('Error sending webhook simulation.');
                    triggerSimulationBtn.disabled = false;
                    triggerSimulationBtn.innerHTML = '<i class="fa-solid fa-bolt"></i> <span>Simulate Webhook Success</span>';
                }
            });

            // Show Success Frame & Fire Confetti
            function showSuccessScreen(order) {
                const formattedPrice = order.currency === 'USD' 
                    ? '$' + parseFloat(order.total_price).toFixed(2)
                    : parseFloat(order.total_price).toLocaleString('en-US') + ' ៛';

                // Setup receipt details
                receiptProduct.innerText = order.product_name;
                receiptRef.innerText = order.external_ref;
                receiptAmount.innerText = formattedPrice;
                
                const now = new Date(order.updated_at);
                receiptDate.innerText = now.toLocaleString();

                // Swapping layout
                qrScanFrame.style.display = 'none';
                qrSuccessFrame.style.display = 'flex';
                
                triggerSimulationBtn.disabled = false;
                triggerSimulationBtn.innerHTML = '<i class="fa-solid fa-bolt"></i> <span>Simulate Webhook Success</span>';
                
                // Confetti fall animation
                createConfetti();
            }

            // Create colorful confetti particles
            function createConfetti() {
                for (let i = 0; i < 40; i++) {
                    const confetti = document.createElement('div');
                    confetti.classList.add('confetti');
                    confetti.style.left = Math.random() * 100 + '%';
                    confetti.style.backgroundColor = ['#f43f5e', '#ec4899', '#d946ef', '#a855f7', '#8b5cf6', '#3b82f6', '#06b6d4', '#10b981', '#fbbf24', '#f97316'][Math.floor(Math.random() * 10)];
                    confetti.style.animationDelay = Math.random() * 2 + 's';
                    confetti.style.animationDuration = Math.random() * 2.5 + 1.5 + 's';
                    confetti.style.transform = `scale(${Math.random() * 0.8 + 0.5})`;
                    
                    qrSuccessFrame.appendChild(confetti);
                    
                    // Remove particle after fall finished
                    setTimeout(() => confetti.remove(), 4000);
                }
            }

            // Close Modal button
            function closeModal() {
                qrModal.classList.remove('show');
                if (pollingInterval) {
                    clearInterval(pollingInterval);
                    pollingInterval = null;
                }
                currentOrderId = null;
            }

            closeModalBtn.addEventListener('click', closeModal);
            successDoneBtn.addEventListener('click', closeModal);

            // Close modal when clicking outside content area
            qrModal.addEventListener('click', (e) => {
                if (e.target === qrModal) {
                    closeModal();
                }
            });
        });
    </script>
</body>
</html>
