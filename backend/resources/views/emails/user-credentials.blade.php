// Create the email template view:
// resources/views/emails/user-credentials.blade.php
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f9f9f9;
        }
        .header {
            background-color: #4CAF50;
            color: white;
            padding: 20px;
            text-align: center;
        }
        .content {
            background-color: white;
            padding: 30px;
            margin-top: 20px;
        }
        .credentials {
            background-color: #f0f0f0;
            padding: 15px;
            margin: 20px 0;
            border-left: 4px solid #4CAF50;
        }
        .credentials p {
            margin: 10px 0;
        }
        .credentials strong {
            display: inline-block;
            width: 180px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 12px;
        }
        .warning {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome to Project Manager!</h1>
        </div>
        
        <div class="content">
            <h2>Hello {{ $user->name }},</h2>
            
            <p>Your account has been created successfully. Below are your login credentials:</p>
            
            <div class="credentials">
                <p><strong>Email/Username:</strong> {{ $user->email }}</p>
                <p><strong>Temporary Password:</strong> {{ $temporaryPassword }}</p>
                <p><strong>Role:</strong> {{ ucfirst(str_replace('_', ' ', $user->role)) }}</p>
            </div>

            <div class="warning">
                <strong>⚠️ Important:</strong>
                <ul>
                    <li>This is a temporary password</li>
                    <li>You will be required to change your password on first login</li>
                    <li>Please keep these credentials secure</li>
                    <li>Do not share your password with anyone</li>
                </ul>
            </div>
            
            <center>
                <a href="{{ config('app.url') }}/login" class="button">Login Now</a>
            </center>
            
            <p>If you have any questions or need assistance, please contact your administrator.</p>
            
            <p>Best regards,<br>Project Manager Team</p>
        </div>
        
        <div class="footer">
            <p>This is an automated email. Please do not reply to this message.</p>
            <p>&copy; {{ date('Y') }} Project Manager. All rights reserved.</p>
        </div>
    </div>
</body>
</html>