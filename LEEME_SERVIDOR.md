# Cómo subir AlmacenaTec al servidor

Hola, aquí les dejo los pasos para instalar el sistema en el servidor. Síganlos en orden y debería quedar en unos 20 minutos. 

## ✅ Antes de empezar

El servidor necesita:

- **Apache** con `.htaccess` activado (`AllowOverride All`), y los módulos `mod_rewrite` y `mod_headers`.
- **PHP 8.0 o más nuevo** (yo lo probé con 8.2), con las extensiones `pdo_mysql`, `curl`, `mbstring` y `openssl`.
- **MySQL 8 o MariaDB 10.4+**.
- **https** (certificado). Lo necesitan el login con Microsoft y la cámara para escanear códigos.

Archivos que les voy a pasar **por privado** (no están en git porque tienen contraseñas):

| Archivo | Para qué |
|---|---|
| `config_microsoft.php` | El login con correo institucional. Va en la raíz del proyecto. |

> El de la base de datos (`includes/config.php`) lo crean ustedes en el paso 3 con los datos del servidor.

---

## Paso 1 — Copiar el proyecto

Copien la carpeta completa al servidor, por ejemplo en `/var/www/html/ItsInventario2025`. Puede ir en la raíz del sitio o en una subcarpeta; el sistema detecta la ruta solo.

## Paso 2 — Crear la base de datos

Entren a MySQL y creen la base y un usuario solo para el sistema (no usen `root`):

```sql
CREATE DATABASE almacenatec CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'almacenatec_app'@'localhost' IDENTIFIED BY 'pongan-una-contraseña-fuerte';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES ON almacenatec.* TO 'almacenatec_app'@'localhost';
FLUSH PRIVILEGES;
```

> Le doy `CREATE` y `ALTER` porque el sistema agrega solo un par de columnas la primera vez que se usa.

Luego importen la estructura. Ya trae departamentos, unidades, categorías y la apariencia:

```bash
mysql -u almacenatec_app -p almacenatec < instalacion/almacenatec.sql
```

(o en phpMyAdmin: seleccionan la base › **Importar** › `instalacion/almacenatec.sql`)

## Paso 3 — Configurar la conexión

Copien `includes/config.sample.php` como `includes/config.php` y pongan los datos del paso 2:

```php
'DB_USER' => 'almacenatec_app',
'DB_PASS' => 'la-contraseña-que-pusieron',
'APP_ENV'   => 'production',   // así no se muestran errores en pantalla
'APP_DEBUG' => false,
```

## Paso 4 — Crear el primer administrador

Desde la terminal del servidor, en la carpeta del proyecto:

```bash
php instalacion/crear_admin.php
```

Les pregunta usuario, nombre y contraseña. Con ese usuario entran y desde **Administración › Usuarios** dan de alta a los demás.

## Paso 5 — Login con correo institucional

Sigan **[LEEME_LOGIN_MICROSOFT.md](LEEME_LOGIN_MICROSOFT.md)**. Básicamente es copiar `config_microsoft.php` y registrar la dirección del servidor en Azure.

## Paso 6 — Probar que todo esté bien

- [ ] Abrir la dirección del sitio: debe mandar al **login**.
- [ ] Entrar con el administrador del paso 4.
- [ ] Abrir **Activo Fijo**, **Almacén General** y **Productos**. Deben cargar sin errores.
- [ ] Abrir `https://su-servidor/…/includes/config.php`. Debe salir **403 Prohibido**, porque el `.htaccess` bloquea los archivos con contraseñas.
- [ ] Probar **Iniciar sesión con Microsoft 365**.

---

## 🆘 Si algo falla

| Lo que ven | Qué hacer |
|---|---|
| "Error de conexión a la base de datos." | Revisen `includes/config.php` (usuario, contraseña, nombre de la base). |
| Página en blanco o error 500 | Vean el log de Apache/PHP (p. ej. `/var/log/apache2/error.log`). En producción los errores no salen en pantalla. |
| Se pueden abrir `config.php` o los `.sql` desde el navegador | Apache no está leyendo el `.htaccess`: activen `AllowOverride All` para esa carpeta. |
| Los estilos o íconos no cargan | El servidor necesita internet: algunas fuentes e íconos vienen de `cdn.jsdelivr.net` y `fonts.googleapis.com`. |
| La cámara para escanear no abre | El sitio debe estar en **https**. |
| Problemas con el login de Microsoft | Viene en la tabla de [LEEME_LOGIN_MICROSOFT.md](LEEME_LOGIN_MICROSOFT.md). |

## 💾 Respaldos

Hagan un respaldo de la base seguido (por ejemplo, cada noche con `cron`):

```bash
mysqldump --single-transaction --no-tablespaces -u almacenatec_app -p almacenatec > respaldo_$(date +%F).sql
```

Guárdenlo fuera de la carpeta del sitio.
