<?php
// config_microsoft.sample.php  →  cópialo como config_microsoft.php y llena los datos.
// Inicio de sesión con la cuenta institucional (Microsoft Entra ID / Azure AD).
// ¡NO SUBAS ESTE ARCHIVO A GIT NI LO COMPARTAS! Contiene la clave secreta.
// Plantilla sin secretos: config_microsoft.sample.php   ·   Código que lo usa: includes/microsoft.php

return [
    // Azure › Registros de aplicaciones › Almacenatec › Información esencial
    'tenantId'     => 'TU_TENANT_ID_AQUI',   // Id. de directorio (inquilino)
    'clientId'     => 'TU_CLIENT_ID_AQUI',   // Id. de aplicación (cliente)
    'clientSecret' => 'TU_CLIENT_SECRET_AQUI',   // Certificados y secretos › el VALOR del secreto (no el "Id. de secreto")

    // Dirección a la que Microsoft regresa. Vacío = se calcula sola con la dirección del sitio + /callback.php
    // (incluye la carpeta, p. ej. https://servidor/ItsInventario2025/callback.php).
    // Escríbela fija si el servidor está detrás de un proxy y la automática no coincide.
    // Sea cual sea, debe estar dada de alta EXACTAMENTE igual en Azure › Autenticación › URI de redirección (Web).
    'redirectUri'  => '',

    // Opcional: solo deja entrar correos de estos dominios, p. ej. ['saltillo.tecnm.mx']. Vacío = cualquier
    // cuenta de la organización (la app ya es "Solo mi organización").
    'dominiosPermitidos' => [],

    'scopes'       => 'openid profile email User.Read',
];
