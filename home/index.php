<?php
// home/index.php
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location:' . BASE_PATH . 'login.php');
    exit;
}

$nombre = htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario');
$rol = $_SESSION['usuario_rol'] ?? 'usuario';
$departamento = $_SESSION['usuario_departamento'] ?? null;

$rolesRestringidos = ['almacenista', 'mantenimiento'];
$soloProductos = in_array($rol, $rolesRestringidos);

$esActivoFijo = ($rol === 'activo_fijo');
$esAlmacenGeneral = ($rol === 'almacen_general');
$esFinanzas = ($rol === 'finanzas');
$esCompras = ($rol === 'compras');
$esJefe = esJefeDepartamento();
$esAdmin = ($rol === 'admin');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AlmacenaTec — TecNM Campus Saltillo</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        :root {
            --c-primary: #1B396A;
            --c-primary-dk: #12274A;
            --c-gold: #E6D194;
            --c-gold-dk: #A57F2C;
            --c-accent: #9B2247;
            --c-bg: #F4F6F9;
            --c-surface: #FFFFFF;
            --c-border: #E2E8F0;
            --c-text: #161A1D;
            --c-text-md: #475569;
            --c-text-muted: #807E82;
            --radius-sm: 6px;
            --radius: 10px;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }

        .home-layout {
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            min-height: 100vh;
        }

        .home-hero {
            position: relative;
            background: linear-gradient(150deg, var(--c-primary) 0%, var(--c-primary-dk) 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 60px 56px;
            overflow: hidden;
        }
        .home-hero::before {
            content: '';
            position: absolute; inset: 0;
         background: url('<?= BASE_PATH ?>media/its_fondo.jpg_large') center/cover no-repeat;
            opacity: .08;
        }
        .hero-circle {
            position: absolute; border-radius: 50%;
            background: rgba(255,255,255,.04);
        }
        .hero-circle-1 { width: 420px; height: 420px; top: -120px; right: -120px; }
        .hero-circle-2 { width: 260px; height: 260px; bottom: -80px; left: -80px; }
        .hero-circle-3 { width: 140px; height: 140px; bottom: 160px; right: 60px; background: rgba(155,34,71,.16); }

        .hero-badge {
            position: relative;
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 30px;
            padding: 5px 14px;
            font-size: 11.5px; font-weight: 600;
            color: rgba(255,255,255,.85);
            letter-spacing: .5px;
            text-transform: uppercase;
            margin-bottom: 28px;
        }
        .hero-badge i { color: var(--c-gold); font-size: 13px; }

        .hero-title {
            position: relative;
            font-family: 'Poppins', sans-serif;
            font-size: clamp(36px, 4.5vw, 52px);
            font-weight: 800;
            color: #fff;
            line-height: 1.1;
            margin-bottom: 18px;
        }
        .hero-title span { color: var(--c-gold); }

        .hero-desc {
            position: relative;
            font-size: 14.5px;
            color: rgba(255,255,255,.65);
            line-height: 1.7;
            max-width: 380px;
            margin-bottom: 40px;
        }

        .hero-stats {
            position: relative;
            display: flex; gap: 32px;
        }
        .hero-stat { text-align: left; }
        .hero-stat-num {
            font-family: 'Poppins', sans-serif;
            font-size: 26px; font-weight: 700;
            color: var(--c-gold);
        }
        .hero-stat-label {
            font-size: 11px; color: rgba(255,255,255,.5);
            text-transform: uppercase; letter-spacing: .5px;
        }

        .home-panel {
            background: var(--c-bg);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 48px 40px;
        }
        .home-box {
            width: 100%;
            max-width: 480px;
        }

        .home-logo {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 30px;
        }
        .home-logo-mark {
            width: 44px; height: 44px; border-radius: 10px;
            background: var(--c-primary);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Poppins', sans-serif;
            font-weight: 800; font-size: 16px;
            color: #fff; letter-spacing: -1px;
            flex-shrink: 0;
        }
        .home-logo-text { display: flex; flex-direction: column; }
        .home-logo-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 700; font-size: 18px;
            color: var(--c-text);
            line-height: 1;
        }
        .home-logo-name span { color: var(--c-primary); }
        .home-logo-sub {
            font-size: 11px; color: var(--c-text-muted);
            margin-top: 3px;
        }

        .home-title {
            font-family: 'Poppins', sans-serif;
            font-size: 22px; font-weight: 700;
            color: var(--c-text);
            margin-bottom: 4px;
        }
        .home-subtitle {
            font-size: 13.5px; color: var(--c-text-muted);
            margin-bottom: 28px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
            background: var(--c-surface);
            padding: 12px 20px;
            border-radius: var(--radius);
            border: 1px solid var(--c-border);
            margin-bottom: 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,.05);
        }
        .user-info .avatar {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: var(--c-primary);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 18px;
            flex-shrink: 0;
        }
        .user-info .user-details { flex: 1; }
        .user-info .user-details .name { font-weight: 600; font-size: 15px; color: var(--c-text); }
        .user-info .user-details .role {
            font-size: 12px;
            color: var(--c-text-muted);
            display: inline-block;
            background: var(--c-bg);
            padding: 1px 12px;
            border-radius: 20px;
            margin-top: 2px;
        }
        .user-info .logout-btn {
            background: var(--c-accent);
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background .15s;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .user-info .logout-btn:hover { background: #611232; }

        .module-cards {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .module-card {
            display: flex;
            align-items: center;
            gap: 14px;
            background: var(--c-surface);
            border: 1px solid var(--c-border);
            border-radius: var(--radius);
            padding: 14px 18px;
            text-decoration: none;
            color: var(--c-text);
            transition: all .2s ease;
            cursor: pointer;
        }
        .module-card:hover {
            border-color: var(--c-primary);
            box-shadow: 0 4px 16px rgba(0,0,0,.08);
            transform: translateY(-2px);
        }
        .module-card.disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
        }
        .module-card.disabled:hover {
            transform: none;
            box-shadow: none;
        }
        .module-icon {
            width: 44px; height: 44px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .module-icon.blue { background: rgba(27,57,106,.1); color: var(--c-primary); }
        .module-icon.red { background: rgba(155,34,71,.1); color: var(--c-accent); }
        .module-icon.gold { background: rgba(230,209,148,.40); color: var(--c-gold-dk); }
        .module-icon.green { background: rgba(5,150,105,.1); color: #059669; }
        .module-icon.gray { background: rgba(100,100,100,.1); color: #999; }
        .module-icon.darkblue { background: rgba(27,57,106,.1); color: #1B396A; }

        .module-info { flex: 1; }
        .module-info h3 { font-size: 14px; font-weight: 600; color: var(--c-text); margin-bottom: 2px; }
        .module-info p { font-size: 12px; color: var(--c-text-muted); margin: 0; }
        .module-arrow {
            color: var(--c-text-muted);
            font-size: 18px;
            transition: transform .2s ease;
        }
        .module-card:hover .module-arrow {
            transform: translateX(4px);
            color: var(--c-primary);
        }
        .module-card-grupo { flex-direction: column; align-items: stretch; gap: 0; padding: 0; cursor: default; }
        .module-card-grupo:hover { transform: none; }
        .module-card-principal { display: flex; align-items: center; gap: 14px; padding: 14px 18px; text-decoration: none; color: var(--c-text); }
        .module-card-principal:hover .module-arrow { transform: translateX(4px); color: var(--c-primary); }
        .module-atajos { display: flex; flex-wrap: wrap; gap: 6px; padding: 0 18px 14px 76px; }
        .module-atajos a { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; background: #F1F5F9; color: #334155; font-size: 12px; text-decoration: none; transition: background .15s, color .15s; }
        .module-atajos a:hover { background: var(--c-primary); color: #fff; }
        @media (max-width: 520px) { .module-atajos { padding-left: 18px; } }
        .module-card .lock {
            font-size: 14px;
            color: #999;
        }

        .home-footer {
            margin-top: 32px;
            padding-top: 20px;
            border-top: 1px solid var(--c-border);
            font-size: 11px;
            color: var(--c-text-muted);
            text-align: center;
        }

        .admin-section {
            margin-top: 10px;
            padding-top: 14px;
            border-top: 1px solid rgba(0,0,0,.07);
        }
        .admin-section .admin-label {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #aaa;
            margin-bottom: 8px;
        }

        @media (max-width: 820px) {
            .home-layout { grid-template-columns: 1fr; }
            .home-hero { display: none; }
            .home-panel { padding: 32px 20px; }
            .home-box { max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="home-layout">

    <!-- ══ Hero Panel ══ -->
    <div class="home-hero">
        <div class="hero-circle hero-circle-1"></div>
        <div class="hero-circle hero-circle-2"></div>
        <div class="hero-circle hero-circle-3"></div>

        <div class="hero-badge">
            <i class="bi bi-geo-alt-fill"></i> TecNM · Campus Saltillo
        </div>

        <h1 class="hero-title">Almacena<span>Tec</span></h1>
        <p class="hero-desc">
            Sistema de gestión de inventario institucional para el Tecnológico Nacional de México, Campus Saltillo.
        </p>

        <div class="hero-stats">
            <div class="hero-stat">
                <div class="hero-stat-num">AF</div>
                <div class="hero-stat-label">Activo Fijo</div>
            </div>
            <div class="hero-stat">
                <div class="hero-stat-num">AG</div>
                <div class="hero-stat-label">Almacén General</div>
            </div>
            <div class="hero-stat">
                <div class="hero-stat-num">INV</div>
                <div class="hero-stat-label">Inventario</div>
            </div>
        </div>
    </div>

    <!-- ══ Panel derecho ══ -->
    <div class="home-panel">
        <div class="home-box">

            <div class="home-logo">
                <div class="home-logo-mark">AT</div>
                <div class="home-logo-text">
                    <span class="home-logo-name">Almacena<span>Tec</span></span>
                    <span class="home-logo-sub">TecNM Campus Saltillo</span>
                </div>
            </div>

            <h2 class="home-title">Bienvenido, <?= $nombre ?> 👋</h2>
            <p class="home-subtitle">Selecciona el módulo que deseas gestionar</p>

            <!-- Información del usuario -->
            <div class="user-info">
                <div class="avatar"><?= strtoupper(substr($nombre, 0, 1)) ?></div>
                <div class="user-details">
                    <div class="name"><?= $nombre ?></div>
                    <span class="role"><?= ucfirst($rol) ?></span>
                </div>
                <a href="<?= BASE_PATH ?>logout.php" class="logout-btn">
                    <i class="bi bi-box-arrow-right"></i> Salir
                </a>
            </div>

            <!-- Módulos: los mismos del menú lateral (includes/menu.php), solo los que este usuario puede abrir -->
            <div class="module-cards">
                <?php $menuInicio = menuDelUsuario(); ?>
                <?php foreach ($menuInicio as $claveModulo => $modulo): $primera = $modulo['opciones'][0]; ?>
                <div class="module-card module-card-grupo">
                    <a href="<?= menuEnlace($primera[2]) ?>" class="module-card-principal">
                        <div class="module-icon <?= $modulo['color'] ?>"><i class="bi <?= $modulo['icono'] ?>"></i></div>
                        <div class="module-info">
                            <h3><?= htmlspecialchars($modulo['titulo']) ?></h3>
                            <p><?= $claveModulo === 'jefe' ? htmlspecialchars($departamento ?? 'Sin departamento') : htmlspecialchars($modulo['descripcion']) ?></p>
                        </div>
                        <div class="module-arrow"><i class="bi bi-chevron-right"></i></div>
                    </a>
                    <?php if (count($modulo['opciones']) > 1): ?>
                    <div class="module-atajos">
                        <?php foreach ($modulo['opciones'] as $o): ?>
                        <a href="<?= menuEnlace($o[2]) ?>"><i class="bi <?= $o[1] ?>"></i><?= htmlspecialchars($o[0]) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php if (!$menuInicio): ?>
                <p class="home-subtitle">Tu usuario todavía no tiene módulos asignados. Pide al administrador que te asigne un rol.</p>
                <?php endif; ?>
            </div>

            <div class="home-footer">
                <i class="bi bi-geo-alt-fill" style="color: var(--c-accent)"></i>
                Tecnológico Nacional de México &nbsp;·&nbsp; Campus Saltillo
            </div>

        </div>
    </div>

</div>

<?php if (puedeVerProductos()): ?>
<script src="../js/alertas_stock.js"></script>
<script>
    AlertasStock.init({ endpoint: '<?= BASE_PATH ?>includes/get_inventario.php', inventarioUrl: '<?= BASE_PATH ?>productos/inventario.php' });
</script>
<?php endif; ?>

</body>
</html>