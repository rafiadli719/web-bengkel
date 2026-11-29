<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login_if_direct(__FILE__);
function OtomatisID()
{
    include "../config/koneksi.php";
	$querycount="SELECT count(notransaksi) as LastID FROM tblpembelian_header";
	$result=mysqli_query($koneksi,$querycount);
	if(!$result){
		return 0;
	}
	$row=mysqli_fetch_array($result);
	return isset($row['LastID']) ? (int)$row['LastID'] : 0;
}

function FormatNoTrans($num) {
            $thn_skr=date('Y');
            $thn=substr($thn_skr,2,2);
        $num=$num+1; switch (strlen($num))
        {                
        case 1 : $NoTrans = "BL".$thn."00000000".$num; break;    
        case 2 : $NoTrans = "BL".$thn."0000000".$num; break;    
        case 3 : $NoTrans = "BL".$thn."000000".$num; break;            
        case 4 : $NoTrans = "BL".$thn."00000".$num; break;                    
        case 5 : $NoTrans = "BL".$thn."0000".$num; break;
        case 6 : $NoTrans = "BL".$thn."000".$num; break;
        case 7 : $NoTrans = "BL".$thn."00".$num; break;
        case 8 : $NoTrans = "BL".$thn."0".$num; break;
        case 9 : $NoTrans = "BL".$thn.$num; break;
        default: $NoTrans = $num;          
        }          
        return $NoTrans;
}
?>