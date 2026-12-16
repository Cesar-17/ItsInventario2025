# Login con correo institucional (Microsoft 365)

Esto es lo que hace funcionar el botón **"Iniciar sesión con Microsoft 365"** del login. Ya está programado; en el servidor solo hay que hacer **2 cosas**. Tardan unos 5 minutos.

> Si se saltan esto no pasa nada grave: el botón de Microsoft no aparece y se puede entrar con usuario y contraseña.

---

## 1️⃣ Copiar `config_microsoft.php`

Yo les paso este archivo **por privado** porque tiene la clave secreta. Va en la **raíz del proyecto**, junto a `login.php`:

```
ItsInventario2025/
├── login.php
├── callback.php
├── config_microsoft.php   ← aquí
└── ...
```

⚠️ No lo suban a git ni lo manden por un grupo. Ya está en el `.gitignore` y el `.htaccess` impide abrirlo desde el navegador.

<details>
<summary>¿No lo tienen? Así se crea desde cero</summary>

1. Copien `config_microsoft.sample.php` como `config_microsoft.php`.
2. Entren a [portal.azure.com](https://portal.azure.com) › **Registros de aplicaciones** › **Almacenatec** y copien:

| En el archivo | En Azure |
|---|---|
| `tenantId` | Información esencial › **Id. de directorio (inquilino)** |
| `clientId` | Información esencial › **Id. de aplicación (cliente)** |
| `clientSecret` | **Certificados y secretos** › columna **Valor**. ⚠️ Es el *Valor*, no el *Id. de secreto*. Solo se ve al crearlo; si no lo tienen, creen uno nuevo. |

</details>

## 2️⃣ Registrar la dirección del servidor en Azure

Microsoft solo regresa a direcciones que tenga registradas. Si falta esto, al iniciar sesión sale *"La dirección de regreso no está registrada en Azure"*.

1. Entren a [portal.azure.com](https://portal.azure.com) › **Registros de aplicaciones** › **Almacenatec** › **Autenticación**.
2. En la plataforma **Web**, den clic en **Agregar URI** y pongan la dirección del sitio terminada en `callback.php`:

| Si el sistema está… | La URI es |
|---|---|
| en la raíz del dominio | `https://su-dominio.mx/callback.php` |
| en una carpeta | `https://su-dominio.mx/ItsInventario2025/callback.php` |

3. Den clic en **Guardar**.

Tiene que ser **exactamente igual**: con `https`, con la carpeta si hay, y sin `/` al final. No borren la de `http://localhost/ItsInventario2025/callback.php`, que es la que uso para probar.

> 💡 ¿No saben cuál es la dirección exacta? Den clic en el botón de Microsoft en el servidor. Si sale el error, la dirección que espera aparece en la barra del navegador, en el parámetro `redirect_uri=`.

---

## ✅ Probar

1. Abran el login del servidor y den clic en **Iniciar sesión con Microsoft 365**.
2. Entren con su correo institucional.
3. La **primera vez** el sistema los registra **sin rol** y les muestra una pantalla de espera.
4. El administrador les asigna rol y departamento en **Administración › Usuarios**. Su usuario aparece con su correo.
5. Vuelvan a entrar y ya ven sus módulos.

## 🆘 Mensajes de error y qué hacer

| Mensaje en el login | Solución |
|---|---|
| *La dirección de regreso no está registrada en Azure* | Falta el paso 2, o la URI no es idéntica. |
| *La clave secreta de Microsoft no es válida o ya venció* | Creen un secreto nuevo en Azure (Certificados y secretos) y peguen su **Valor** en `clientSecret`. |
| *Esa cuenta no pertenece a la institución* | Entraron con un correo personal. Usen el institucional. |
| *Tu cuenta está desactivada* | El administrador debe activarla en Usuarios. |
| *El servidor no pudo comunicarse con Microsoft* | El servidor no tiene salida a internet, o falta la extensión `curl` de PHP. |
| *La sesión de inicio expiró…* | Tardaron mucho o abrieron el login en dos pestañas. Vuelvan a dar clic en el botón. |
| No aparece el botón de Microsoft | Falta `config_microsoft.php` o tiene los datos de ejemplo (paso 1). |

Los detalles técnicos de cada error quedan en el log de PHP del servidor.

## 📅 Ojo: la clave secreta vence

En Azure › **Certificados y secretos** se ve la fecha en que vence. Cuando se acerque:

1. Creen un secreto nuevo.
2. Copien su **Valor** a `clientSecret` en `config_microsoft.php`.
3. Borren el viejo.

## ⚙️ Opciones (no son necesarias)

Dentro de `config_microsoft.php`:

- `redirectUri`: déjenlo vacío y se calcula solo. Escríbanlo fijo solo si el servidor está detrás de un proxy y la dirección automática no coincide con Azure.
- `dominiosPermitidos`: para aceptar solo ciertos correos, p. ej. `['saltillo.tecnm.mx']`.
