<?php
date_default_timezone_set('Asia/Jakarta');
const DB_HOST='localhost', DB_NAME='absensi_upah', DB_USER='root', DB_PASS='';
const NAMA_USAHA='SPICE SOLUTION INDONESIA'; // tampil di judul cetakan
function db(){ static $p; if(!$p){ $p=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,
 [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); } return $p; }
