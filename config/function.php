<?php

function upload_image($index, $destination, $maxsize = 1048576, $extensions = array('png', 'gif', 'jpg', 'jpeg', 'bmp')) {
    //Test1: fichier correctement uploadé
    if (!isset($_FILES[$index]) OR $_FILES[$index]['error'] > 0)
        return FALSE;
    //Test2: taille limite
    if ($maxsize !== FALSE AND $_FILES[$index]['size'] > $maxsize)
        return FALSE;
    //Test3: extension
    $ext = strtolower(substr(strrchr($_FILES[$index]['name'], '.'), 1));
    if ($extensions !== FALSE AND ! in_array($ext, $extensions))
        return FALSE;
    //Déplacement
    return move_uploaded_file($_FILES[$index]['tmp_name'], $destination);
}

function upload_document($index, $destination, $maxsize = 1048576, $extensions = array('png', 'gif', 'jpg', 'jpeg', 'bmp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx')) {
    //Test1: fichier correctement uploadé
    if (!isset($_FILES[$index]) OR $_FILES[$index]['error'] > 0)
        return FALSE;
    //Test2: taille limite
    if ($maxsize !== FALSE AND $_FILES[$index]['size'] > $maxsize)
        return FALSE;
    //Test3: extension
    $ext = strtolower(substr(strrchr($_FILES[$index]['name'], '.'), 1));
    if ($extensions !== FALSE AND ! in_array($ext, $extensions))
        return FALSE;
    //Déplacement
    return move_uploaded_file($_FILES[$index]['tmp_name'], $destination);
}

function date_notif($date_de_publication) {
    $da1 = new DateTime(date('Y-m-d H:i:s'));
    $da2 = new DateTime($date_de_publication);
    $dif = date_diff($da1, $da2);
    if ($dif->format('%y') != 0) {
        $difff = '<br> Il y\'a ' . $dif->format('%y an(s)');
    } elseif ($dif->format('%m') != 0) {
        $difff = '<br> Il y\'a ' . $dif->format('%m mois');
    } elseif ($dif->format('%d') != 0) {
        $difff = '<br> Il y\'a ' . $dif->format('%d jours');
    } elseif ($dif->format('%h') != 0) {
        $difff = '<br> Il y\'a ' . $dif->format('%h heure(s)');
        if ($dif->format('%i') > 0) {
            $difff .= ' ' . $dif->format('%i minutes');
        }
    } elseif ($dif->format('%i') > 1) {
        $difff = '<br> Il y\'a ' . $dif->format('%i minutes');
    } else {
        $difff = " <br> A l'instant";
    }
    return $difff;
}

 function diff_time($t2 , $t1){
     //Heures au format (hh:mm:ss) la plus grande puis le plus petite 
      
       $tab=explode(":", $t1); 
       $tab2=explode(":", $t2); 
       
       $h=$tab[0]; 
       $m=$tab[1]; 
       $s=$tab[2]; 
       $h2=$tab2[0]; 
       $m2=$tab2[1]; 
       $s2=$tab2[2];  
      
       if ($h2>$h) { 
       $h=$h+24; 
       }  
       if ($m2>$m) { 
       $m=$m+60; 
       $h2++; 
       } 
       if ($s2>$s) { 
       $s=$s+60; 
       $m2++; 
       } 
       
       $ht=$h-$h2; 
       $mt=$m-$m2; 
       $st=$s-$s2; 
       if (strlen($ht)==1) { 
       $ht="0".$ht; 
       }  
       if (strlen($mt)==1) { 
       $mt="0".$mt; 
       }  
       if (strlen($st)==1) { 
       $st="0".$st; 
       }  
       return $ht.":".$mt.":".$st;  
      
    }

?>