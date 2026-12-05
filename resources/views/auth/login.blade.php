<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar · licita-kit</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f4f5f7; color: #1f2933; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        form { background: #fff; padding: 2rem; border-radius: 12px; width: min(360px, 90vw); box-shadow: 0 1px 3px rgba(0,0,0,.08); }
        h1 { font-size: 1.25rem; margin: 0 0 1.5rem; }
        label { display: block; font-size: .875rem; margin-bottom: .25rem; }
        input[type=email], input[type=password] { width: 100%; box-sizing: border-box; padding: .6rem; border: 1px solid #cbd2d9; border-radius: 8px; margin-bottom: 1rem; font-size: 1rem; }
        button { width: 100%; padding: .7rem; border: 0; border-radius: 8px; background: #1f4e8c; color: #fff; font-size: 1rem; cursor: pointer; }
        .error { color: #b42318; font-size: .875rem; margin-bottom: 1rem; }
        .remember { display: flex; gap: .5rem; align-items: center; margin-bottom: 1rem; font-size: .875rem; }
    </style>
</head>
<body>
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <h1>licita-kit</h1>

        @error('email')
            <p class="error">{{ $message }}</p>
        @enderror

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">

        <label for="password">Senha</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">

        <label class="remember"><input type="checkbox" name="remember"> Manter conectado</label>

        <button type="submit">Entrar</button>
    </form>
</body>
</html>
