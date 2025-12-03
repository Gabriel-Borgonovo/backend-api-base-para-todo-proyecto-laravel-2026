@component('mail::message')
# Restablecimiento de Contraseña

Recibimos una solicitud para restablecer la contraseña de tu cuenta.

@component('mail::button', ['url' => $url])
Restablecer Contraseña
@endcomponent

Si no solicitaste un restablecimiento de contraseña, puedes ignorar este correo.

Saludos,<br>
{{ config('app.name') }}
@endcomponent