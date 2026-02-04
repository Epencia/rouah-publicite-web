<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat de Reconnaissance</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body {
            background-color: #f8f8f8;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .certificate {
            width: 800px;
            height: 600px;
            background-color: white;
            border: 5px solid #d4a017; /* Gold color */
            position: relative;
            padding: 40px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .decor-top-left, .decor-top-right, .decor-bottom-left, .decor-bottom-right {
            position: absolute;
            width: 100px;
            height: 100px;
            border: 3px solid #d4a017;
        }
        .decor-top-left {
            top: -5px;
            left: -5px;
            border-right: none;
            border-bottom: none;
        }
        .decor-top-right {
            top: -5px;
            right: -5px;
            border-left: none;
            border-bottom: none;
        }
        .decor-bottom-left {
            bottom: -5px;
            left: -5px;
            border-right: none;
            border-top: none;
        }
        .decor-bottom-right {
            bottom: -5px;
            right: -5px;
            border-left: none;
            border-top: none;
        }
        .title {
            text-align: center;
            font-size: 36px;
            font-weight: bold;
            color: #333;
        }
        .subtitle {
            text-align: center;
            font-size: 20px;
            color: #555;
            margin-top: 20px;
        }
        .to {
            text-align: center;
            font-size: 20px;
            color: #555;
            margin-top: 20px;
        }
        .name {
            text-align: center;
            font-size: 48px;
            font-weight: bold;
            color: #d4a017;
            margin-top: 10px;
        }
        .body-text {
            text-align: center;
            font-size: 18px;
            color: #333;
            margin-top: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        .wish {
            text-align: center;
            font-size: 18px;
            color: #333;
            margin-top: 20px;
        }
        .date {
            position: absolute;
            bottom: 40px;
            left: 60px;
            font-size: 16px;
            color: #333;
        }
        .signature {
            position: absolute;
            bottom: 40px;
            right: 60px;
            font-size: 16px;
            color: #333;
        }
        .signature-line {
            width: 200px;
            border-bottom: 1px solid #333;
            margin-bottom: 5px;
        }
        .seal {
            position: absolute;
            bottom: 100px;
            right: 100px;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid #d4a017;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 40px;
            color: #d4a017;
            background-color: white;
        }
        .ribbon {
            position: absolute;
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 20px solid transparent;
            border-right: 20px solid transparent;
            border-top: 40px solid #d4a017;
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="decor-top-left"></div>
        <div class="decor-top-right"></div>
        <div class="decor-bottom-left"></div>
        <div class="decor-bottom-right"></div>
        
        <div class="title">CERTIFICAT de RECONNAISSANCE</div>
        
        <div class="subtitle">Présenté par l'Équipe des Stagiaires<br>[Promotion Omega 2025]</div>
        
        <div class="to">à</div>
        
        <div class="name">MANDIGO</div>
        
        <div class="body-text">
            Pour son leadership inspirant et son encadrement exceptionnel. Nous vous remercions pour l'environnement d'apprentissage précieux que vous nous offrez et votre soutien continu.
        </div>
        
        <div class="wish">Joyeux Anniversaire et voeux de succès futur !</div>
        
        <div class="seal">O<div class="ribbon"></div></div>
        
        <div class="date">fait le 9 Octobre 2025</div>
        
        <div class="signature">
            <div class="signature-line"></div>
            Signature
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script>
        // Optional JS for any interactivity, e.g., print button
        function printCertificate() {
            window.print();
        }
        // You can add a button if needed: <button onclick="printCertificate()">Imprimer</button>
    </script>
</body>
</html>