<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Page Not Found - Online Voting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .error-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 3rem;
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        .error-icon {
            font-size: 4rem;
            color: #ffc107;
            margin-bottom: 1rem;
        }
        .error-title {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 1rem;
        }
        .error-code {
            font-size: 6rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 1rem;
            line-height: 1;
        }
        .error-message {
            color: #666;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        .btn-home {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            font-size: 1rem;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .btn-home:hover {
            transform: translateY(-2px);
            color: white;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
        .btn-back {
            background: transparent;
            border: 2px solid #667eea;
            padding: 0.75rem 2rem;
            border-radius: 25px;
            color: #667eea;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-bottom: 0.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            font-size: 1rem;
            font-weight: 600;
        }
        .btn-back:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        
        /* Responsive button styles */
        @media (max-width: 576px) {
            .btn-home, .btn-back {
                width: 100%;
                margin-right: 0;
                margin-bottom: 1rem;
                padding: 1rem 1.5rem;
                font-size: 1.1rem;
                min-height: 52px;
            }
            .error-container {
                padding: 2rem 1.5rem;
            }
            .mt-4 {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
        }
        
        @media (min-width: 577px) and (max-width: 768px) {
            .btn-home, .btn-back {
                padding: 0.875rem 2.5rem;
                font-size: 1.05rem;
                margin-right: 1rem;
            }
        }
        
        @media (min-width: 769px) {
            .btn-home, .btn-back {
                padding: 1rem 3rem;
                font-size: 1.1rem;
                margin-right: 1.5rem;
            }
        }
        
        /* Touch-friendly improvements */
        @media (hover: none) and (pointer: coarse) {
            .btn-home, .btn-back {
                min-height: 52px;
                min-width: 52px;
                padding: 1rem 2rem;
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-code">404</div>
        <div class="error-icon">
            <i class="fas fa-search"></i>
        </div>
        <h1 class="error-title">Page Not Found</h1>
        <p class="error-message">
            The page you're looking for doesn't exist or has been moved.
            Please check the URL or navigate back to a safe page.
        </p>
        <div class="mt-4">
            <a href="/OVS/" class="btn btn-home">
                <i class="fas fa-home me-2"></i>
                Go Home
            </a>
            <a href="javascript:history.back()" class="btn btn-back">
                <i class="fas fa-arrow-left me-2"></i>
                Go Back
            </a>
        </div>
    </div>
</body>
</html>