<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat de Reconnaissance - HTML/CSS</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;800;900&family=Great+Vibes&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold: #c6934a; /* Teinte or extraite de votre code PHP */
            --paper: #fefcf9;
            --text-gray: #323232;
        }

        body {
            background-color: #d1d1d1;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            font-family: 'Montserrat', sans-serif;
        }

        h2{
          margin: 0px;
          padding: 0px;
        }

        /* Format A4 Paysage simulé */
        .cert-container {
            width: 1122px; /* Largeur A4 en pixels */
            height: 793px; /* Hauteur A4 en pixels */
            background-color: var(--paper);
            border: 10px solid var(--gold);
            position: relative;
            box-sizing: border-box;
            padding: 40px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        /* Bordure intérieure (le cadre de 8,8 dans votre PHP) */
        .inner-frame {
            position: absolute;
            top: 20px;
            left: 20px;
            right: 20px;
            bottom: 20px;
            border: 2px solid var(--gold);
            pointer-events: none;
        }

        /* --- MOTIF DES COINS SVG --- */
        .corner {
            position: absolute;
            width: 160px;
            height: 160px;
            z-index: 2;
        }

        .tl { top: 25px; left: 25px; }
        .tr { top: 25px; right: 25px; transform: scaleX(-1); }
        .bl { bottom: 25px; left: 25px; transform: scaleY(-1); }
        .br { bottom: 25px; right: 25px; transform: scale(-1, -1); }

        /* --- LOGOS --- */
        .logos-container {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 80px;
            margin-top: 20px;
            z-index: 3;
        }

        img {
            margin: 40px 60px 20px 60px;
            width: 100px;
            height: 100px;
            background-color: #eee;
            border: 1px dashed #ccc;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #999;
        }

        /* --- CONTENU TEXTUEL --- */
        .title-main {
            color: var(--gold);
            font-weight: 900;
            font-size: 3rem;
            margin-top: -20px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .recipient-info {
            color: var(--text-gray);
            font-size: 1.4rem;
            margin: 0px 0;
            line-height: 1.6;
        }

        .course-title {
            color: var(--gold);
            font-weight: 800;
            font-size: 2.8rem;
            margin: 0px 0;
            text-transform: uppercase;
        }

        .description {
            color: var(--text-gray);
            font-size: 1.25rem;
            max-width: 850px;
            line-height: 1.5;
            margin: 0 auto;
        }

        .validity-text {
            font-weight: 700;
            font-size: 1.3rem;
            margin-top: 20px;
            color: #000;
        }

        /* --- PIED DE PAGE --- */
        .footer {
            margin: 0;
            position: absolute;
            bottom: 100px;
            left: 100px;
            right: 100px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .date-info {
            font-size: 1.2rem;
            font-weight: 500;
        }

        .signature-section {
            text-align: center;
            width: 250px;
        }

        .signature-label {
            font-weight: 800;
            font-size: 1.1rem;
            margin-bottom: 10px;
        }

        .signature-name {
            font-family: 'Great Vibes', cursive;
            font-size: 1.5rem;
            color: #1a237e; /* Le bleu foncé de votre code */
            border-bottom: 2px solid #333;
            padding: 0 40px;
            display: inline-block;
        }
    </style>
</head>
<body>

<div class="cert-container">
    <div class="inner-frame"></div>

    <div class="corner tl">
        <svg viewBox="0 0 100 100" fill="none" stroke="#c6934a" stroke-width="2">
            <rect x="10" y="10" width="15" height="15" />
            <rect x="20" y="20" width="15" height="15" />
            <rect x="10" y="30" width="15" height="15" />
            <path d="M25,15 H90" />
            <path d="M35,25 H75" />
            <path d="M25,35 H60" />
            <path d="M15,25 V90" />
            <path d="M25,35 V75" />
            <path d="M35,25 V60" />
        </svg>
    </div>
    <div class="corner tr"><svg viewBox="0 0 100 100"><use href="#pattern"/></svg></div>
    <div class="corner bl"><svg viewBox="0 0 100 100"><use href="#pattern"/></svg></div>
    <div class="corner br"><svg viewBox="0 0 100 100"><use href="#pattern"/></svg></div>

    <svg style="display:none;">
        <g id="pattern" fill="none" stroke="#c6934a" stroke-width="2">
            <rect x="10" y="10" width="15" height="15" />
            <rect x="20" y="20" width="15" height="15" />
            <rect x="10" y="30" width="15" height="15" />
            <path d="M25,15 H90" /><path d="M35,25 H75" /><path d="M25,35 H60" />
            <path d="M15,25 V90" /><path d="M25,35 V75" /><path d="M35,25 V60" />
        </g>
    </svg>

    <div class="logos-container">
      <img src="log.jpg" width="100" height="100">
    <h2 class="title-main">Certificat de Reconnaissance</h2>

      <img src="logo1.png" width="100" height="100">

    </div>

    <div class="recipient-info">
        <strong>Ehie Aman Richard</strong><br>
        [Né(e) le 02/02/1885 à Tiebissou]<br>
        Matricule : 78945151551 - Niveau : Professionnel
    </div>

    <div class="course-title">Développement Mobile en React Native</div>

    <p class="description">
        Pour son leadership inspirant et son encadrement exceptionnel. Nous vous remercions pour l'environ-nement d'apprentissage précieux que vous nous of-frez et votre soutien continu.
    </p>

    <div class="validity-text">
        En foi de quoi, nous lui délivrons le présent certificat pour servir et valoir ce que de droit !
    </div>

    <div class="footer">
        <div class="date-info">fait le 9 Octobre 2025</div>
        <div class="signature-section">
            <div class="signature-label">Signature</div>
            <div class="signature-name">Eric Koffi</div>
        </div>
    </div>
</div>

</body>
</html>