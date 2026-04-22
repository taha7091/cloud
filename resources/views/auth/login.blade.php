<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ERP POS System - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header h1 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .login-header p {
            color: #666;
            font-size: 0.9rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .error-message {
            background: #fee;
            color: #c33;
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            border-left: 4px solid #c33;
        }
        
        .login-btn {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .remember-me input {
            width: auto;
            margin-right: 0.5rem;
        }
        
        .loading {
            display: none;
            text-align: center;
            margin-top: 1rem;
            color: #666;
        }

        .login-secondary-action {
            margin-top: 1rem;
            text-align: center;
        }

        .link-button {
            background: none;
            border: none;
            color: #667eea;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .link-button:hover {
            text-decoration: underline;
        }

        .forgot-password-panel {
            display: none;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e1e5e9;
        }

        .forgot-password-panel.active {
            display: block;
        }

        .forgot-password-title {
            color: #333;
            margin-bottom: 0.5rem;
            font-size: 1rem;
            font-weight: 700;
        }

        .forgot-password-copy {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            line-height: 1.5;
        }

        .delivery-methods {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .delivery-option {
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            background: #fff;
            color: #333;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .delivery-option.active {
            border-color: #667eea;
            background: #eef1ff;
            color: #4a5ed1;
        }

        .secondary-btn {
            width: 100%;
            padding: 0.75rem;
            background: #f5f7fb;
            color: #333;
            border: 1px solid #d7ddea;
            border-radius: 5px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
        }

        .status-message {
            padding: 0.75rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            display: none;
        }

        .status-message.active {
            display: block;
        }

        .status-message.success {
            background: #edf9f1;
            color: #17663a;
            border-left: 4px solid #21a45d;
        }

        .status-message.error {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>ERP POS System</h1>
            <p>Sign in to your account</p>
        </div>

        @if ($errors->has('login'))
            <div class="error-message">
                {{ $errors->first('login') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" id="loginForm">
            @csrf
            
            <div class="form-group">
                <label for="company_id">Company ID <small>(Leave empty for Master Admin)</small></label>
                <input type="text" name="company_id" id="company_id" value="{{ old('company_id') }}" placeholder="Enter Company ID (leave empty for Master Admin)" pattern="[0-9]*">
                @error('company_id')
                    <small style="color: #c33;">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" value="{{ old('email') }}" required>
                @error('email')
                    <small style="color: #c33;">{{ $message }}</small>
                @enderror
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" required>
                @error('password')
                    <small style="color: #c33;">{{ $message }}</small>
                @enderror
            </div>

            <div class="remember-me">
                <input type="checkbox" name="remember" id="remember">
                <label for="remember">Remember me</label>
            </div>

            <button type="submit" class="login-btn">Sign In</button>
            
            <div class="loading" id="loading">
                Signing in...
            </div>
        </form>

        <div class="login-secondary-action">
            <button type="button" class="link-button" id="toggleForgotPassword">Forgot password?</button>
        </div>

        <div class="forgot-password-panel" id="forgotPasswordPanel">
            <div class="forgot-password-title">Reset your password</div>
            <div class="forgot-password-copy">
                Send a 6-digit reset code to the user email or WhatsApp number, then set a new password here.
            </div>

            <div class="status-message" id="forgotPasswordStatus"></div>

            <form id="requestResetCodeForm">
                <div class="form-group">
                    <label for="reset_company_id">Company ID <small>(use the same company as login)</small></label>
                    <input type="text" id="reset_company_id" placeholder="Enter Company ID if needed" pattern="[0-9]*">
                </div>

                <div class="form-group">
                    <label for="reset_identifier">Email or WhatsApp Number</label>
                    <input type="text" id="reset_identifier" placeholder="user@company.com or +961xxxxxxxx" required>
                </div>

                <div class="delivery-methods">
                    <button type="button" class="delivery-option active" data-method="email">Email</button>
                    <button type="button" class="delivery-option" data-method="whatsapp">WhatsApp</button>
                </div>

                <button type="submit" class="secondary-btn" id="requestResetCodeBtn">Send Reset Code</button>
            </form>

            <form id="resetPasswordForm" style="margin-top: 1rem;">
                <div class="form-group">
                    <label for="reset_code">Reset Code</label>
                    <input type="text" id="reset_code" placeholder="Enter 6-digit code" maxlength="6" required>
                </div>

                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" placeholder="Minimum 6 characters" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="new_password_confirmation">Confirm New Password</label>
                    <input type="password" id="new_password_confirmation" placeholder="Repeat the new password" minlength="6" required>
                </div>

                <button type="submit" class="login-btn" id="resetPasswordBtn">Reset Password</button>
            </form>
        </div>
    </div>

    <script>
        const loginForm = document.getElementById('loginForm');
        const loading = document.getElementById('loading');
        const toggleForgotPassword = document.getElementById('toggleForgotPassword');
        const forgotPasswordPanel = document.getElementById('forgotPasswordPanel');
        const forgotPasswordStatus = document.getElementById('forgotPasswordStatus');
        const requestResetCodeForm = document.getElementById('requestResetCodeForm');
        const resetPasswordForm = document.getElementById('resetPasswordForm');
        const requestResetCodeBtn = document.getElementById('requestResetCodeBtn');
        const resetPasswordBtn = document.getElementById('resetPasswordBtn');
        const deliveryOptions = document.querySelectorAll('.delivery-option');
        const companyIdInput = document.getElementById('company_id');
        const emailInput = document.getElementById('email');
        const resetCompanyIdInput = document.getElementById('reset_company_id');
        const resetIdentifierInput = document.getElementById('reset_identifier');
        let selectedDeliveryMethod = 'email';

        loginForm.addEventListener('submit', function() {
            loading.style.display = 'block';
        });

        toggleForgotPassword.addEventListener('click', function() {
            const isActive = forgotPasswordPanel.classList.toggle('active');
            if (isActive) {
                resetCompanyIdInput.value = companyIdInput.value;
                resetIdentifierInput.value = emailInput.value;
            }
        });

        deliveryOptions.forEach(function(option) {
            option.addEventListener('click', function() {
                selectedDeliveryMethod = option.dataset.method;
                deliveryOptions.forEach(function(button) {
                    button.classList.remove('active');
                });
                option.classList.add('active');
            });
        });

        function showForgotPasswordStatus(message, type) {
            forgotPasswordStatus.textContent = message;
            forgotPasswordStatus.className = 'status-message active ' + type;
        }

        requestResetCodeForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            requestResetCodeBtn.disabled = true;
            requestResetCodeBtn.textContent = 'Sending...';

            try {
                const response = await fetch('/api/auth/forgot-password/request-code', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        company_id: resetCompanyIdInput.value || null,
                        identifier: resetIdentifierInput.value,
                        delivery_method: selectedDeliveryMethod
                    })
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Failed to send reset code.');
                }

                showForgotPasswordStatus(
                    data.masked_destination
                        ? 'Reset code sent to ' + data.masked_destination + '.'
                        : (data.message || 'If the account exists, a reset code has been sent.'),
                    'success'
                );
            } catch (error) {
                showForgotPasswordStatus(error.message || 'Failed to send reset code.', 'error');
            } finally {
                requestResetCodeBtn.disabled = false;
                requestResetCodeBtn.textContent = 'Send Reset Code';
            }
        });

        resetPasswordForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            resetPasswordBtn.disabled = true;
            resetPasswordBtn.textContent = 'Resetting...';

            try {
                const response = await fetch('/api/auth/forgot-password/reset', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        company_id: resetCompanyIdInput.value || null,
                        identifier: resetIdentifierInput.value,
                        code: document.getElementById('reset_code').value,
                        password: document.getElementById('new_password').value,
                        password_confirmation: document.getElementById('new_password_confirmation').value
                    })
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Failed to reset password.');
                }

                showForgotPasswordStatus(data.message || 'Password reset successful. You can sign in now.', 'success');
                document.getElementById('password').value = '';
                document.getElementById('reset_code').value = '';
                document.getElementById('new_password').value = '';
                document.getElementById('new_password_confirmation').value = '';
            } catch (error) {
                showForgotPasswordStatus(error.message || 'Failed to reset password.', 'error');
            } finally {
                resetPasswordBtn.disabled = false;
                resetPasswordBtn.textContent = 'Reset Password';
            }
        });
    </script>
</body>
</html>
