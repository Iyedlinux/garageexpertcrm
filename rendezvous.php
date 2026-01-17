<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prendre Rendez-vous - Garage Expert</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #1F2937 0%, #374151 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            padding: 60px 40px;
            text-align: center;
            animation: fadeIn 0.6s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
            font-size: 32px;
            font-weight: 800;
            color: #D32F2F;
        }
        
        .logo i {
            font-size: 48px;
        }
        
        h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1F2937;
            margin-bottom: 15px;
        }
        
        .subtitle {
            font-size: 18px;
            color: #6B7280;
            margin-bottom: 40px;
            line-height: 1.6;
        }
        
        .features {
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            margin-bottom: 40px;
            text-align: left;
        }
        
        .feature {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            padding: 20px;
            background: #F9FAFB;
            border-radius: 12px;
            transition: 0.3s;
        }
        
        .feature:hover {
            background: #F3F4F6;
            transform: translateX(5px);
        }
        
        .feature i {
            font-size: 24px;
            color: #D32F2F;
            margin-top: 3px;
        }
        
        .feature-content h3 {
            font-size: 16px;
            font-weight: 600;
            color: #1F2937;
            margin-bottom: 5px;
        }
        
        .feature-content p {
            font-size: 14px;
            color: #6B7280;
            line-height: 1.5;
        }
        
        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: #D32F2F;
            color: white;
            padding: 18px 40px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 18px;
            font-weight: 600;
            transition: 0.3s;
            box-shadow: 0 10px 30px rgba(211, 47, 47, 0.3);
        }
        
        .btn-primary:hover {
            background: #b71c1c;
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(211, 47, 47, 0.4);
        }
        
        .btn-primary i {
            font-size: 20px;
        }
        
        .contact-info {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #E5E7EB;
        }
        
        .contact-info h4 {
            font-size: 14px;
            color: #6B7280;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .contact-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .contact-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #374151;
            text-decoration: none;
            font-size: 14px;
            transition: 0.2s;
        }
        
        .contact-link:hover {
            color: #D32F2F;
        }
        
        .contact-link i {
            font-size: 16px;
        }
        
        @media (max-width: 640px) {
            .container {
                padding: 40px 30px;
            }
            
            .logo {
                font-size: 24px;
            }
            
            .logo i {
                font-size: 36px;
            }
            
            h1 {
                font-size: 24px;
            }
            
            .subtitle {
                font-size: 16px;
            }
            
            .btn-primary {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="logo">
            <i class="fa-solid fa-helmet-safety"></i>
            <span>Garage Expert</span>
        </div>
        
        <h1>Prenez Rendez-vous en Ligne</h1>
        <p class="subtitle">
            Planifiez facilement votre rencontre avec nos conseillers. 
            Choisissez la date et l'heure qui vous conviennent.
        </p>
        
        <div class="features">
            <div class="feature">
                <i class="fa-solid fa-calendar-check"></i>
                <div class="feature-content">
                    <h3>Réservation Instantanée</h3>
                    <p>Choisissez votre créneau parmi les disponibilités en temps réel</p>
                </div>
            </div>
            
            <div class="feature">
                <i class="fa-solid fa-envelope-circle-check"></i>
                <div class="feature-content">
                    <h3>Confirmation Automatique</h3>
                    <p>Recevez immédiatement un email de confirmation avec tous les détails</p>
                </div>
            </div>
            
            <div class="feature">
                <i class="fa-solid fa-user-tie"></i>
                <div class="feature-content">
                    <h3>Conseillers Expérimentés</h3>
                    <p>Rencontrez nos experts pour discuter de votre projet de garage</p>
                </div>
            </div>
        </div>
        
        <a href="prise_rdv.php" class="btn-primary">
            <i class="fa-solid fa-calendar-plus"></i>
            Prendre Rendez-vous
        </a>
        
        <div class="contact-info">
            <h4>Besoin d'aide ?</h4>
            <div class="contact-links">
                <a href="tel:+15148001234" class="contact-link">
                    <i class="fa-solid fa-phone"></i>
                    (514) 800-1234
                </a>
                <a href="mailto:info@garages.expert" class="contact-link">
                    <i class="fa-solid fa-envelope"></i>
                    info@garages.expert
                </a>
            </div>
        </div>
    </div>

</body>
</html>