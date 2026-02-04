<?php
date_default_timezone_set('UTC');
require '../database/database.php';

if(isset($_GET['matricule']))
	{ 

      $req = $con->prepare("WITH mois_annee AS (
    SELECT 1 AS mois_num, 'Janvier' AS mois_nom UNION ALL
    SELECT 2, 'Février' UNION ALL
    SELECT 3, 'Mars' UNION ALL
    SELECT 4, 'Avril' UNION ALL
    SELECT 5, 'Mai' UNION ALL
    SELECT 6, 'Juin' UNION ALL
    SELECT 7, 'Juillet' UNION ALL
    SELECT 8, 'Août' UNION ALL
    SELECT 9, 'Septembre' UNION ALL
    SELECT 10, 'Octobre' UNION ALL
    SELECT 11, 'Novembre' UNION ALL
    SELECT 12, 'Décembre'
)
SELECT 
    m.mois_num AS mois,
    m.mois_nom AS label,
    IFNULL(a.nombre_annonces, 0) AS value
FROM 
    mois_annee m
LEFT JOIN (
    SELECT 
        MONTH(date) AS mois,
        COUNT(*) AS nombre_annonces
    FROM 
        annonces
    WHERE 
        YEAR(date) = YEAR(CURDATE())
        AND utilisateur_id=:matricule
    GROUP BY 
        MONTH(date)
) a ON m.mois_num = a.mois
ORDER BY 
    m.mois_num");
              $req->bindParam(':matricule', $_GET['matricule']);
        $req->execute();
        $sol = $req->fetchAll();

        print_r(json_encode($sol));
      
}
      
 ?>
