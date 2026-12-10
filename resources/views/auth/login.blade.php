<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Staff sign in · {{ $companyName }}</title>
    <link href="{{ parse_url(asset('css/fonts.css'), PHP_URL_PATH) }}" rel="stylesheet">
    <link href="{{ parse_url(asset('vendor/bootstrap/css/bootstrap.min.css'), PHP_URL_PATH) }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ parse_url(asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css'), PHP_URL_PATH) }}">
    <link href="{{ parse_url(asset('css/animations.css'), PHP_URL_PATH) }}" rel="stylesheet">
    <style>
        body {
            background: #F8F9FA;
            color: #344767;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font: 14px/1.55 "Plus Jakarta Sans", "Inter", "Noto Nastaliq Urdu", "Noto Naskh Arabic", Tahoma, "Segoe UI", Arial, sans-serif;
            padding: 20px;
        }
        .login {
            width: min(440px, 100%);
            padding: 36px;
            border: 0;
            border-radius: 16px;
            background: #FFFFFF;
            box-shadow: 0 20px 27px 0 rgba(0, 0, 0, 0.05);
        }
        .mark {
            width: 48px; height: 48px;
            display: grid; place-items: center;
            background: linear-gradient(135deg, #7928CA 0%, #FF0080 100%);
            color: #fff; border-radius: 12px; font-size: 20px;
            box-shadow: 0 8px 18px rgba(121, 40, 202, 0.25);
        }
        .login h1 { font-size: 24px; font-weight: 800; color: #344767; letter-spacing: -0.02em; }
        .login p, .login small { color: #67748E !important; }
        .form-label { font-size: 12px; font-weight: 700; color: #344767; margin-bottom: 6px; }
        .form-control {
            min-height: 44px; border: 1px solid #D2D6DA; border-radius: 12px;
            padding: 10px 14px; color: #344767; font-size: 13.5px;
        }
        .form-control:focus { border-color: #7928CA; box-shadow: 0 0 0 3px rgba(121, 40, 202, 0.14); }
        .btn-primary {
            min-height: 44px; border-radius: 12px; border: 0; font-weight: 700; font-size: 13.5px;
            background: linear-gradient(135deg, #7928CA 0%, #FF0080 100%);
            box-shadow: 0 6px 16px rgba(121, 40, 202, 0.25);
        }
        .btn-primary:hover { background: linear-gradient(135deg, #6820B3 0%, #E00070 100%); }
        .alert-danger { background: #FEE2E2; color: #991B1B; border: 0; border-radius: 12px; font-weight: 600; font-size: 13px; }
        .login-toast-container { position: fixed; top: 1rem; right: 1rem; z-index: 3000; width: min(460px, calc(100vw - 2rem)); }
        .login-toast { width: 100%; border: 0; border-radius: 4px; background: #E51C23; color: #fff; box-shadow: 0 8px 22px rgba(15,23,42,.22); }
        .login-toast .toast-body { display: flex; align-items: center; gap: 14px; padding: 18px 20px; font-weight: 600; font-size: 14px; }
        .login-toast .btn-close { filter: invert(1) grayscale(100%) brightness(200%); opacity: .85; }
    </style>
</head>
<body>
    <main class="login{{ $errors->any() ? ' has-validation-errors' : '' }}">
        <div class="mark mb-3"><i class="bi bi-buildings"></i></div>
        <h1 class="mb-1">Staff sign in</h1>
        <p class="mb-4">Use your {{ $companyName }} staff account to continue.</p>
        <form method="post" action="{{route('login.submit')}}">
            @csrf
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input class="form-control" name="email" type="email" autocomplete="username" value="{{old('email')}}" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" name="password" type="password" autocomplete="current-password" required>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" name="remember" type="checkbox" id="remember">
                <label class="form-check-label" for="remember" style="color:#67748E;font-size:13px">Remember me</label>
            </div>
            <button class="btn btn-primary w-100">Sign in</button>
        </form>
        <small class="d-block mt-4">Ask the administrator to provision your staff account.</small>
    </main>
    @if($errors->any())
        <div class="login-toast-container" aria-live="assertive" aria-atomic="true">
            <div class="toast login-toast" role="alert" data-bs-delay="9000">
                <div class="d-flex align-items-start">
                    <div class="toast-body"><i class="bi bi-x-circle-fill" style="font-size:23px" aria-hidden="true"></i><span>{{$errors->first()}}</span></div>
                    <button type="button" class="btn-close me-3" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>
    @endif
    <script src="{{ parse_url(asset('vendor/bootstrap/js/bootstrap.bundle.min.js'), PHP_URL_PATH) }}"></script>
    @if($errors->any())
        <script>bootstrap.Toast.getOrCreateInstance(document.querySelector('.login-toast')).show();</script>
    @endif
    <script src="{{ parse_url(asset('js/animations.js'), PHP_URL_PATH) }}"></script>
</body>
</html>
