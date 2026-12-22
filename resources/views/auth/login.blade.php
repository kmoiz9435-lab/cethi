<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · Sethi Brothers</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
</head>
<body class="guest-body">
    <div class="login-card">
        <div class="login-brand">
            <h1>Sethi Brothers</h1>
            <span>Business Management System</span>
        </div>

        @if($errors->any())
            <div class="alert alert-error">
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <div class="field">
                <label for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="admin@cethibrother.com">
            </div>
            <div class="field">
                <label for="password">Password <span class="req">*</span></label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
            </div>
            <div class="remember-row">
                <label><input type="checkbox" name="remember" value="1"> Remember me</label>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>

        <div class="login-foot">
            Transport · Port · Customers · Investors · Expenses · Staff · Job Orders
        </div>
    </div>
</body>
</html>
