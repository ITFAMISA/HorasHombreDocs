<?php
// index.php
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Producción - FAMI</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff4757;
            --primary-color-rgb: 255, 71, 87;
            --animation-speed: 0.3s;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }

        /* Header */
        header {
            background-color: #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .logo a {
            display: flex;
            align-items: center;
            font-weight: 700;
            font-size: 1.5rem;
            color: #333;
            text-decoration: none;
        }

        .logo img {
            height: 40px;
            margin-right: 10px;
        }

        .admin-nav ul {
            display: flex;
            list-style: none;
        }

        .admin-nav li {
            margin-left: 20px;
        }

        .admin-nav a {
            padding: 8px 15px;
            border-radius: 4px;
            font-weight: 500;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
        }

        .admin-nav a i {
            margin-right: 8px;
        }

        .admin-nav a:hover {
            background-color: rgba(255, 71, 87, 0.1);
            color: var(--primary-color);
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, #ff5e62 100%);
            color: white;
            padding: 100px 30px;
            text-align: center;
            margin-bottom: 50px;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="white" fill-opacity="0.1" d="M0,160L48,176C96,192,192,224,288,224C384,224,480,192,576,176C672,160,768,160,864,181.3C960,203,1056,245,1152,245.3C1248,245,1344,203,1392,181.3L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-size: cover;
            opacity: 0.5;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0 auto;
        }

        .hero-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 20px;
            animation: fadeInUp 1s both;
        }

        .hero-subtitle {
            font-size: 1.5rem;
            margin-bottom: 30px;
            opacity: 0.9;
            animation: fadeInUp 1s 0.2s both;
        }

        /* Apps Section */
        .apps-section {
            padding: 50px 0;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-title {
            text-align: center;
            font-size: 2.2rem;
            margin-bottom: 50px;
            position: relative;
            padding-bottom: 15px;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: var(--primary-color);
        }

        .apps-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
        }

        .app-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
            width: 300px;
            margin: 0;
            padding: 0;
            transition: transform var(--animation-speed), box-shadow var(--animation-speed);
        }

        .app-card-link:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
            color: inherit;
        }

        .app-card {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.07);
            overflow: hidden;
            width: 100%;
            height: 350px;
            position: relative;
            display: flex;
            flex-direction: column;
            cursor: pointer;
        }

        .app-image {
            height: 160px;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, var(--primary-color), #ff5e62);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .app-image i {
            font-size: 4rem;
            color: white;
            opacity: 0.9;
        }

        .app-category {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: rgba(255, 255, 255, 0.9);
            padding: 5px 10px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
        }

        .app-category i {
            margin-right: 5px;
            font-size: 0.8rem;
            color: var(--primary-color);
        }

        .app-details {
            padding: 20px;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .app-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }

        .app-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .app-button {
            display: inline-block;
            padding: 8px 20px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 5px;
            font-weight: 500;
            align-self: flex-start;
            transition: all 0.3s ease;
        }

        .app-card-link:hover .app-button {
            background-color: #333;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(var(--primary-color-rgb), 0.4);
        }

        /* Footer */
        footer {
            background-color: #333;
            color: #fff;
            padding: 40px 0;
            margin-top: 50px;
        }

        .footer-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 30px;
            text-align: center;
        }

        .footer-container hr {
            border: none;
            height: 1px;
            background-color: #555;
            margin-bottom: 20px;
        }

        /* Animaciones */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            opacity: 0;
            animation: fadeInUp 0.6s forwards;
        }

        /* Mobile Responsive */
        .mobile-menu-toggle {
            display: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        @media (max-width: 768px) {
            .hero-title {
                font-size: 2.5rem;
            }

            .hero-subtitle {
                font-size: 1.2rem;
            }

            .app-card-link {
                width: 100%;
                max-width: 320px;
            }

            .apps-container {
                padding: 0 15px;
            }

            .admin-nav {
                display: none;
            }

            .mobile-menu-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-container">
            <div class="logo">
                <a href="index.php">
                    <i class="fas fa-industry"></i>
                    <span>FABRICACIONES Y MAQUINADOS</span>
                </a>
            </div>
            <nav class="admin-nav">
                <ul>
                    <li>
                        <a href="supervisor/reporte.php">
                            <i class="fas fa-clipboard-list"></i> Crear Reporte
                        </a>
                    </li>
                    <li>
                        <a href="admin/index.php">
                            <i class="fas fa-cog"></i> Administración
                        </a>
                    </li>
                </ul>
            </nav>
            <div class="mobile-menu-toggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <div class="hero-content">
                <h1 class="hero-title">Sistema de Reporte Diario de Producción</h1>
                <p class="hero-subtitle">Gestión eficiente de reportes de producción y supervisión</p>
            </div>
        </section>

        <section class="apps-section">
            <div class="container">
                <h2 class="section-title">Módulos del Sistema</h2>
                <div class="apps-container">
                    <a href="supervisor/reporte.php" class="app-card-link">
                        <div class="app-card">
                            <div class="app-image">
                                <i class="fas fa-clipboard-list"></i>
                                <div class="app-category">
                                    <i class="fas fa-user"></i>
                                    Supervisores
                                </div>
                            </div>
                            <div class="app-details">
                                <h3 class="app-name">Generar Reporte Diario</h3>
                                <p class="app-description">
                                    Crea un nuevo reporte diario de producción para tu cuadrilla. 
                                    Registra horas trabajadas, avance de proyectos y demoras de manera eficiente.
                                </p>
                                <div class="app-button">
                                    <i class="fas fa-plus-circle"></i> Crear Reporte
                                </div>
                            </div>
                        </div>
                    </a>

                    <a href="admin/index.php" class="app-card-link">
                        <div class="app-card">
                            <div class="app-image">
                                <i class="fas fa-cog"></i>
                                <div class="app-category">
                                    <i class="fas fa-shield-alt"></i>
                                    Administración
                                </div>
                            </div>
                            <div class="app-details">
                                <h3 class="app-name">Panel de Administración</h3>
                                <p class="app-description">
                                    Gestiona empleados, cuadrillas, órdenes de trabajo y visualiza 
                                    reportes generados. Control total del sistema de producción.
                                </p>
                                <div class="app-button">
                                    <i class="fas fa-cogs"></i> Acceder
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="footer-container">
            <hr>
            <p><strong>Fabricaciones y Maquinados para la Industria S.A. de C.V.</strong></p>
            <p class="small">Sistema de Reportes de Producción © 2025</p>
        </div>
    </footer>

    <script>
        // Animación de entrada
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.app-card');
            cards.forEach((card, index) => {
                card.classList.add('fade-in');
                card.style.animationDelay = `${index * 0.1}s`;
            });

            // Toggle mobile menu
            const mobileToggle = document.querySelector('.mobile-menu-toggle');
            const adminNav = document.querySelector('.admin-nav');
            
            if (mobileToggle) {
                mobileToggle.addEventListener('click', function() {
                    adminNav.classList.toggle('active');
                });
            }
        });
    </script>
</body>
</html>