<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"/>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #f59e0b; color: #fff; padding: 16px 20px; border-radius: 6px 6px 0 0; }
        .body { background: #fff; border: 1px solid #e5e7eb; padding: 20px; }
        .footer { font-size: 12px; color: #9ca3af; text-align: center; padding: 12px 0; }
        .credential-box { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 4px; padding: 12px 16px; margin: 12px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2 style="margin:0;">Bienvenido al Sistema de Farmacia</h2>
    </div>
    <div class="body">
        <p>Hola <strong>{{ $user->name }}</strong>,</p>
        <p>Tu cuenta ha sido creada exitosamente en el Sistema de Farmacia.</p>

        <div class="credential-box">
            <p><strong>Email:</strong> {{ $user->email }}</p>
            @if ($temporaryPassword)
                <p><strong>Contraseña temporal:</strong> {{ $temporaryPassword }}</p>
                <p style="color:#ef4444; font-size:12px;">Por seguridad, cambia tu contraseña en el primer inicio de sesión.</p>
            @endif
        </div>

        <p>Puedes acceder al sistema en: <strong>{{ config('app.url') }}/admin</strong></p>
        <p>Si tienes alguna pregunta, contacta al administrador.</p>
    </div>
    <div class="footer">{{ config('app.name') }} &mdash; Sistema de Farmacia</div>
</div>
</body>
</html>
