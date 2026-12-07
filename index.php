<?php
session_start(); require 'config.php';
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function rp($n){return 'Rp '.number_format($n,0,',','.');}
function q($sql,$a=[]){$s=db()->prepare($sql);$s->execute($a);return $s;}
function csrf(){return $_SESSION['t']??($_SESSION['t']=bin2hex(random_bytes(16)));}
function f(){return '<input type=hidden name=t value="'.csrf().'">';}
function go($u){header("Location: $u");exit;}
$p=$_GET['p']??(($_SESSION['role']??'admin')==='admin'?'dashboard':'absen'); $msg='';
if($_SERVER['REQUEST_METHOD']==='POST' && $p!=='login' && !hash_equals(csrf(),$_POST['t']??'')) die('Token tidak valid');

foreach([['users','role',"ALTER TABLE users ADD role VARCHAR(10) NOT NULL DEFAULT 'admin'"],['users','pekerja_id','ALTER TABLE users ADD pekerja_id INT NULL'],['absensi','jam_masuk','ALTER TABLE absensi ADD jam_masuk TIME NULL']] as $m) if(!q("SHOW COLUMNS FROM $m[0] LIKE '$m[1]'")->fetch()) q($m[2]);
// ---------- LOGIN ----------
if($p==='logout'){session_destroy();go('?p=login');}
if($p==='login'){
  if(!q("SELECT COUNT(*) c FROM users")->fetch()['c']) // akun awal: admin / admin123
    q("INSERT INTO users(username,password,nama) VALUES('admin',?,'Administrator')",[password_hash('admin123',PASSWORD_DEFAULT)]);
  if($_POST){ $u=q("SELECT * FROM users WHERE username=?",[$_POST['username']])->fetch();
    if($u && password_verify($_POST['password'],$u['password'])){session_regenerate_id(true);$_SESSION['u']=$u['nama'];$_SESSION['role']=$u['role'];$_SESSION['pid']=$u['pekerja_id'];$_SESSION['uid']=$u['id'];go('?p=dashboard');}
    $msg='Username/password salah'; }
  echo '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Login</title><style>*{box-sizing:border-box}body{margin:0;font-family:Inter,system-ui,sans-serif;display:flex;min-height:100vh}.l{flex:1;background:linear-gradient(145deg,#0f172a,#7c2d12 70%,#ea580c);color:#fff;padding:60px;display:flex;flex-direction:column;justify-content:center}.l h1{font-size:34px;margin:18px 0 8px;letter-spacing:.03em}.l p{color:#fed7aa;max-width:380px}.lg{width:56px;height:56px;border-radius:14px;background:linear-gradient(135deg,#f97316,#dc2626);display:grid;place-items:center;font-size:26px;font-weight:800}.r{flex:1;display:grid;place-items:center;background:#f8fafc;padding:24px}form{width:100%;max-width:340px}form h2{margin:0 0 4px}label{font-size:13px;color:#475569;display:block;margin-top:14px}input{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:10px;margin-top:6px;font:inherit}input:focus{outline:2px solid #fed7aa;border-color:#ea580c}button{width:100%;margin-top:22px;padding:13px;border:0;border-radius:10px;background:#ea580c;color:#fff;font:inherit;font-weight:600;cursor:pointer}.e{color:#dc2626;font-size:14px;margin-top:12px}@media(max-width:800px){.l{display:none}}</style><div class=l><div class=lg>S</div><h1>'.h(NAMA_USAHA).'</h1><p>Sistem absensi dan rekap upah karyawan.</p></div><div class=r><form method=post><h2>Selamat datang 👋</h2><small style=color:#64748b>Masuk untuk melanjutkan</small><label>Username</label><input name=username required autofocus><label>Password</label><input type=password name=password required><button>Masuk</button><div class=e>'.h($msg).'</div></form></div>';
  exit;
}
if(empty($_SESSION['u'])||empty($_SESSION['role'])) go('?p=login');
if($_SESSION['role']!=='admin'&&!in_array($p,['absen','logout'])) go('?p=absen');
if(!q("SHOW COLUMNS FROM pekerja LIKE 'upah_minggu'")->fetch()) q("ALTER TABLE pekerja ADD upah_minggu INT NOT NULL DEFAULT 0 AFTER upah_harian");

// ---------- LAYOUT ----------
function head($t){ global $p; $m=($_SESSION['role']??'')==='admin'?['dashboard'=>'📊 Dashboard','pekerja'=>'👷 Pekerja','absensi'=>'✅ Absensi','kasbon'=>'💵 Kasbon','rekap'=>'🧾 Rekap Upah','pengguna'=>'👤 Pengguna']:['absen'=>'🕒 Absen Hari Ini'];
 echo '<!doctype html><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>'.h($t).'</title><style>:root{--pri:#ea580c;--pri2:#c2410c;--bg:#f5f6fa;--fg:#0f172a;--mut:#64748b;--line:#e5e7eb}
*{box-sizing:border-box}body{display:flex;font-family:Inter,system-ui,-apple-system,Segoe UI,sans-serif;margin:0;background:var(--bg);color:var(--fg)}
nav{width:250px;flex:none;height:100vh;position:sticky;top:0;background:linear-gradient(180deg,#0f172a,#1e293b);padding:20px 14px;display:flex;flex-direction:column;gap:4px}
.brand{display:flex;align-items:center;gap:10px;color:#fff;font-size:13px;line-height:1.25;letter-spacing:.04em;margin:0 6px 22px}
.logo{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#f97316,#dc2626);display:grid;place-items:center;font-weight:800;font-size:18px;flex:none}
nav a{color:#cbd5e1;text-decoration:none;padding:11px 14px;border-radius:10px;font-size:14px;font-weight:500}nav a:hover{background:#ffffff14;color:#fff}nav a.on{background:var(--pri);color:#fff;box-shadow:0 4px 12px #ea580c55}
.user{margin-top:auto;color:#94a3b8;font-size:13px;padding:12px 8px 0;border-top:1px solid #ffffff1f}.user a{display:inline;padding:0;color:#fdba74}.user a:hover{background:none}
main{flex:1;min-width:0;padding:30px 32px;max-width:1200px}h2{margin:0 0 20px;font-size:24px;font-weight:700}
.card{background:#fff;border-radius:16px;padding:20px;margin-bottom:18px;border:1px solid var(--line);box-shadow:0 1px 2px #0f172a0a,0 6px 18px #0f172a08;overflow-x:auto}
table{border-collapse:separate;border-spacing:0;width:100%}th,td{border-bottom:1px solid var(--line);padding:11px 10px;text-align:left;font-size:14px}
th{background:#f8fafc;color:var(--mut);font-size:12px;text-transform:uppercase;letter-spacing:.05em}tr:hover td{background:#fff7ed}td.r,th.r{text-align:right}
input,select{padding:9px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;background:#fff;margin:2px 0}input:focus,select:focus{outline:2px solid #fed7aa;border-color:var(--pri)}
button,.btn{background:var(--pri);color:#fff;border:0;padding:10px 18px;border-radius:10px;cursor:pointer;text-decoration:none;font:inherit;font-size:14px;font-weight:600;display:inline-block}button:hover,.btn:hover{background:var(--pri2)}
.red{background:#ef4444}.gray{background:#64748b}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-bottom:18px}
.grid .card{margin:0;border-top:4px solid var(--pri)}.big{font-size:28px;font-weight:800;margin-top:6px}.ok{color:#15803d;font-weight:600}
.wk .c{text-align:center}.wk input[type=checkbox]{width:22px;height:22px;accent-color:#16a34a;cursor:pointer;padding:0}.today{background:#ffedd5}.wk th.mgg{color:#dc2626;background:#fee2e2}.tot{font-weight:800;color:var(--pri);font-size:16px}
.hero{text-align:center;padding:40px 20px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#fff;border:0}.clock{font-size:56px;font-weight:800;letter-spacing:.04em}.tgl{color:#cbd5e1;margin-bottom:26px}
.absen-btn{font-size:20px;padding:18px 48px;border-radius:999px;background:linear-gradient(135deg,#f97316,#dc2626);box-shadow:0 10px 26px #ea580c66}.done{display:inline-block;background:#16a34a33;color:#4ade80;padding:13px 24px;border-radius:999px;font-weight:700}
.chips{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}.chip{text-align:center;padding:12px 2px;border-radius:12px;background:#f1f5f9;font-size:12px;color:var(--mut)}.chip b{display:block;font-size:20px;margin:4px 0}.chip.ok{background:#dcfce7;color:#15803d}.chip.now{outline:2px solid var(--pri)}
.badge{padding:3px 10px;border-radius:99px;font-size:12px;font-weight:600;background:#e0e7ff;color:#4338ca}.badge.k{background:#ffedd5;color:#c2410c}
.only-print{display:none}@media(max-width:820px){body{display:block}nav{width:auto;height:auto;position:static;flex-direction:row;flex-wrap:wrap;padding:10px}.brand{width:100%;margin:0 0 6px}.user{margin:0 0 0 auto;border:0;padding:8px}main{padding:16px}.clock{font-size:42px}}
@media print{.no-print,nav{display:none!important}.only-print{display:block}body{background:#fff}main{padding:0}.card{box-shadow:none;padding:0;border:0;border-radius:0}th,td{font-size:12px;border:1px solid #999}}
</style><nav class=no-print><div class=brand><div class=logo>S</div><div>'.h(NAMA_USAHA).'</div></div>';
 foreach($m as $k=>$v) echo '<a class="'.($p===$k?'on':'').'" href="?p='.$k.'">'.$v.'</a>';
 echo '<span class=user>'.h($_SESSION['u']).' ('.h($_SESSION['role']).') · <a href="?p=logout">Keluar</a></span></nav><main>'; }
function foot(){echo '</main>';}

// ---------- DATA REKAP ----------
function rekap($d,$s,$id=0){
 $sql="SELECT p.*,COALESCE(SUM(a.status='hadir' AND DAYOFWEEK(a.tanggal)<>1),0) hadir,COALESCE(SUM(a.status='hadir' AND DAYOFWEEK(a.tanggal)=1),0) mgg,(SELECT COALESCE(SUM(jam),0) FROM lembur_mingguan lm WHERE lm.pekerja_id=p.id AND lm.minggu_mulai BETWEEN ? AND ?) lembur,
 (SELECT COALESCE(SUM(jumlah),0) FROM kasbon k WHERE k.pekerja_id=p.id AND k.tanggal BETWEEN ? AND ?) kasbon
 FROM pekerja p LEFT JOIN absensi a ON a.pekerja_id=p.id AND a.tanggal BETWEEN ? AND ? WHERE ".($id?'p.id=?':"p.status='aktif'")." GROUP BY p.id ORDER BY p.nama";
 $a=[$d,$s,$d,$s,$d,$s]; if($id)$a[]=$id; $r=q($sql,$a)->fetchAll();
 foreach($r as &$x){$x['gaji']=$x['hadir']*$x['upah_harian']+$x['mgg']*($x['upah_minggu']?:$x['upah_harian']);$x['upl']=$x['lembur']*$x['upah_lembur'];$x['total']=$x['gaji']+$x['upl']-$x['kasbon'];} return $r; }
$dari=$_GET['dari']??date('Y-m-d',strtotime('-'.((date('N')+2)%7).' day')); $sampai=$_GET['sampai']??date('Y-m-d');

// ---------- DASHBOARD ----------
if($p==='dashboard'){ head('Dashboard'); $tg=date('Y-m-d');
 $n=q("SELECT COUNT(*) c FROM pekerja WHERE status='aktif'")->fetch()['c'];
 $st=q("SELECT status,COUNT(*) c FROM absensi WHERE tanggal=? GROUP BY status",[$tg])->fetchAll(PDO::FETCH_KEY_PAIR);
 $tot=array_sum(array_column(rekap($dari,date('Y-m-d',strtotime('+6 day',strtotime($dari)))),'total'));
 echo '<h2>Dashboard</h2><div class=grid>';
 foreach([['Pekerja aktif',$n],['Hadir hari ini',$st['hadir']??0],['Belum hadir hari ini',$n-($st['hadir']??0)],['Estimasi upah minggu ini',rp($tot)]] as $c)
  echo '<div class=card>'.h($c[0]).'<div class=big>'.h($c[1]).'</div></div>';
 echo '</div><div class=card>Mulai dari menu <b>Pekerja</b> → <b>Absensi</b> harian → <b>Rekap Upah</b> untuk cetak PDF.</div>'; foot(); exit; }

// ---------- PEKERJA ----------
if($p==='pekerja'){
 if($_POST){ try{
  if(isset($_POST['hapus'])) q("DELETE FROM pekerja WHERE id=?",[$_POST['hapus']]);
  else{ $v=[$_POST['kode'],$_POST['nama'],$_POST['jabatan'],$_POST['no_hp'],(int)$_POST['upah_harian'],(int)$_POST['upah_minggu'],(int)$_POST['upah_lembur'],$_POST['status']];
   if($_POST['id']) q("UPDATE pekerja SET kode=?,nama=?,jabatan=?,no_hp=?,upah_harian=?,upah_minggu=?,upah_lembur=?,status=? WHERE id=?",[...$v,$_POST['id']]);
   else q("INSERT INTO pekerja(kode,nama,jabatan,no_hp,upah_harian,upah_minggu,upah_lembur,status) VALUES(?,?,?,?,?,?,?,?)",$v);}
  go('?p=pekerja'); }catch(Exception $e){$msg='Gagal: kode mungkin sudah dipakai.';} }
 $e=isset($_GET['edit'])?q("SELECT * FROM pekerja WHERE id=?",[$_GET['edit']])->fetch():[]; $e+=['id'=>'','kode'=>'','nama'=>'','jabatan'=>'','no_hp'=>'','upah_harian'=>'','upah_minggu'=>'','upah_lembur'=>'','status'=>'aktif'];
 head('Pekerja'); echo '<h2>Data Pekerja</h2><p style=color:red>'.h($msg).'</p><div class=card><form method=post>'.f().'<input type=hidden name=id value="'.h($e['id']).'">
 <input name=kode placeholder=Kode required value="'.h($e['kode']).'"> <input name=nama placeholder="Nama" required value="'.h($e['nama']).'"> <input name=jabatan placeholder=Jabatan value="'.h($e['jabatan']).'"> <input name=no_hp placeholder="No HP" value="'.h($e['no_hp']).'">
 <input type=number name=upah_harian placeholder="Upah harian" required value="'.h($e['upah_harian']).'"> <input type=number name=upah_minggu placeholder="Upah hari Minggu (0 = sama)" value="'.h($e['upah_minggu']).'"> <input type=number name=upah_lembur placeholder="Upah lembur/jam" value="'.h($e['upah_lembur']).'">
 <select name=status><option>aktif<option'.($e['status']==='nonaktif'?' selected':'').'>nonaktif</select> <button>Simpan</button></form></div><div class=card><table><tr><th>Kode<th>Nama<th>Jabatan<th class=r>Upah/hari<th class=r>Upah Minggu<th class=r>Lembur/jam<th>Status<th></tr>';
 foreach(q("SELECT * FROM pekerja ORDER BY nama") as $r) echo '<tr><td>'.h($r['kode']).'<td>'.h($r['nama']).'<td>'.h($r['jabatan']).'<td class=r>'.rp($r['upah_harian']).'<td class=r>'.rp($r['upah_minggu']?:$r['upah_harian']).'<td class=r>'.rp($r['upah_lembur']).'<td>'.$r['status'].'<td><a class=btn href="?p=pekerja&edit='.$r['id'].'">Edit</a> <form method=post style=display:inline onsubmit="return confirm(\'Hapus beserta absensinya?\')">'.f().'<button class="red" name=hapus value='.$r['id'].'>Hapus</button></form></tr>';
 echo '</table></div>'; foot(); exit; }

// ---------- ABSENSI (CEKLIS MINGGUAN: JUMAT - KAMIS) ----------
if($p==='absensi'){
 function awal($t){$ts=strtotime($t);return date('Y-m-d',strtotime('-'.((date('N',$ts)+2)%7).' day',$ts));}
 $mulai=awal($_POST['mulai']??($_GET['tgl']??date('Y-m-d')));
 $hari=[];for($i=0;$i<7;$i++)$hari[]=date('Y-m-d',strtotime("+$i day",strtotime($mulai)));
 if($_POST){
  if(isset($_POST['clear'])){ q("DELETE FROM absensi WHERE tanggal BETWEEN ? AND ?",[$hari[0],$hari[6]]); q("DELETE FROM lembur_mingguan WHERE minggu_mulai=?",[$mulai]); go('?p=absensi&tgl='.$mulai.'&cl=1'); }
  foreach(($_POST['w']??[]) as $id){
   
   foreach($hari as $i=>$d){ if(isset($_POST['c'][$id][$i])) q("INSERT IGNORE INTO absensi(pekerja_id,tanggal,status) VALUES(?,?,'hadir')",[$id,$d]); else q("DELETE FROM absensi WHERE pekerja_id=? AND tanggal=?",[$id,$d]); }
   q("INSERT INTO lembur_mingguan(pekerja_id,minggu_mulai,jam) VALUES(?,?,?) ON DUPLICATE KEY UPDATE jam=VALUES(jam)",[$id,$mulai,(float)($_POST['lb'][$id]??0)]);
  } go('?p=absensi&tgl='.$mulai.'&ok=1'); }
 $nm=['Jum','Sab','Min','Sen','Sel','Rab','Kam']; $ab=[];
 foreach(q("SELECT pekerja_id,tanggal FROM absensi WHERE tanggal BETWEEN ? AND ? AND status='hadir'",[$hari[0],$hari[6]]) as $r)$ab[$r['pekerja_id']][$r['tanggal']]=1;
 $lb=q("SELECT pekerja_id,jam FROM lembur_mingguan WHERE minggu_mulai=?",[$mulai])->fetchAll(PDO::FETCH_KEY_PAIR);
 head('Absensi');
 echo '<h2>Absensi Mingguan <small style="color:#64748b;font-size:14px">(Jumat – Kamis)</small></h2>'.(isset($_GET['ok'])?'<p class=ok>Tersimpan ✔</p>':'').(isset($_GET['cl'])?'<p class=ok>Semua ceklis minggu ini sudah dikosongkan ✔</p>':'').
 '<div class="card no-print" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><a class="btn gray" href="?p=absensi&tgl='.date('Y-m-d',strtotime('-7 day',strtotime($mulai))).'">‹ Minggu lalu</a><b>'.date('d M Y',strtotime($hari[0])).' – '.date('d M Y',strtotime($hari[6])).'</b><a class="btn gray" href="?p=absensi&tgl='.date('Y-m-d',strtotime('+7 day',strtotime($mulai))).'">Minggu depan ›</a>
 <form method=get style="margin-left:auto"><input type=hidden name=p value=absensi><input type=date name=tgl value="'.$mulai.'" onchange=this.form.submit()></form><form method=post onsubmit="return confirm(\'Kosongkan SEMUA ceklis dan lembur minggu ini? Data minggu ini akan terhapus dan tidak bisa dikembalikan.\')">'.f().'<input type=hidden name=mulai value="'.$mulai.'"><button class=red name=clear value=1>🗑 Clear All</button></form></div>
 <form method=post class=card>'.f().'<input type=hidden name=mulai value="'.$mulai.'"><table class=wk><tr><th>Nama';
 foreach($hari as $i=>$d) echo '<th class="c'.($d===date('Y-m-d')?' today':'').(date('w',strtotime($d))==0?' mgg':'').'">'.$nm[$i].'<br><small>'.date('d/m',strtotime($d)).'</small>';
 echo '<th class=c>Total hari<th class=c>Lembur (jam)</tr>';
 foreach(q("SELECT id,nama FROM pekerja WHERE status='aktif' ORDER BY nama") as $r){ $id=$r['id'];
  echo '<tr><td><b>'.h($r['nama']).'</b><input type=hidden name="w[]" value='.$id.'>';
  foreach($hari as $i=>$d) echo '<td class=c><input type=checkbox name="c['.$id.']['.$i.']" '.(isset($ab[$id][$d])?'checked':'').' onchange=hit(this)>';
  echo '<td class="c tot">'.count($ab[$id]??[]).'<td class=c><input type=number step=0.5 min=0 style=width:80px name="lb['.$id.']" value="'.h($lb[$id]??0).'"></tr>'; }
 echo '</table><p><button>💾 Simpan Absensi</button></p></form><script>function hit(e){var r=e.closest("tr");r.querySelector(".tot").textContent=r.querySelectorAll("input[type=checkbox]:checked").length}</script>';
 foot(); exit; }

// ---------- ABSEN KARYAWAN ----------
if($p==='absen'){
 $pid=(int)($_SESSION['pid']??0); $tg=date('Y-m-d');
 if($_POST && $pid){ q("INSERT IGNORE INTO absensi(pekerja_id,tanggal,status,jam_masuk) VALUES(?,?,'hadir',?)",[$pid,$tg,date('H:i:s')]); go('?p=absen&ok=1'); }
 $mulai=date('Y-m-d',strtotime('-'.((date('N')+2)%7).' day')); $nm=['Jum','Sab','Min','Sen','Sel','Rab','Kam']; $ab=[];
 foreach(q("SELECT tanggal,jam_masuk FROM absensi WHERE pekerja_id=? AND status='hadir' AND tanggal BETWEEN ? AND ?",[$pid,$mulai,date('Y-m-d',strtotime('+6 day',strtotime($mulai)))]) as $r)$ab[$r['tanggal']]=$r['jam_masuk'];
 $hr=['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];$bl=[1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
 head('Absen'); echo '<h2>Halo, '.h($_SESSION['u']).' 👋</h2><div class="card hero"><div class=clock id=clk>'.date('H:i:s').'</div><div class=tgl>'.$hr[date('w')].', '.date('j').' '.$bl[(int)date('n')].' '.date('Y').'</div>';
 if(!$pid) echo '<div class=tgl>Akun Anda belum dihubungkan ke data pekerja. Hubungi admin.</div>';
 elseif(isset($ab[$tg])) echo '<div class=done>✔ Sudah absen hari ini'.($ab[$tg]?' pukul '.substr($ab[$tg],0,5):'').'</div>';
 else echo '<form method=post>'.f().'<button class=absen-btn>ABSEN HARI INI</button></form>';
 echo '</div><div class=card><b>Kehadiran minggu ini</b> <small style=color:#64748b>(Jumat – Kamis)</small><br><br><div class=chips>';
 for($i=0;$i<7;$i++){$d=date('Y-m-d',strtotime("+$i day",strtotime($mulai))); echo '<div class="chip'.(isset($ab[$d])?' ok':'').($d===$tg?' now':'').'">'.$nm[$i].'<b>'.(isset($ab[$d])?'✓':'–').'</b>'.date('d/m',strtotime($d)).'</div>';}
 echo '</div></div><script>setInterval(function(){document.getElementById("clk").textContent=new Date().toLocaleTimeString("id-ID",{hour12:false}).replace(/\./g,":")},1000)</script>'; foot(); exit; }

// ---------- PENGGUNA (ADMIN) ----------
if($p==='pengguna'){
 if($_POST){ try{
  if(isset($_POST['hapus'])){ if($_POST['hapus']!=$_SESSION['uid']) q("DELETE FROM users WHERE id=?",[$_POST['hapus']]); }
  elseif(!empty($_POST['reset'])) q("UPDATE users SET password=? WHERE id=?",[password_hash($_POST['pw'],PASSWORD_DEFAULT),$_POST['reset']]);
  else q("INSERT INTO users(username,password,nama,role,pekerja_id) VALUES(?,?,?,?,?)",[$_POST['username'],password_hash($_POST['password'],PASSWORD_DEFAULT),$_POST['nama'],$_POST['role'],$_POST['pekerja_id']?:null]);
  go('?p=pengguna'); }catch(Exception $e){$msg='Gagal: username sudah dipakai.';} }
 head('Pengguna'); echo '<h2>Manajemen Pengguna</h2><p style=color:#dc2626>'.h($msg).'</p><div class=card><form method=post>'.f().'<input name=username placeholder=Username required> <input type=password name=password placeholder=Password required> <input name=nama placeholder="Nama lengkap" required> <select name=role><option value=karyawan>Karyawan<option value=admin>Admin</select> <select name=pekerja_id><option value="">— hubungkan ke data pekerja —';
 foreach(q("SELECT id,nama FROM pekerja WHERE status='aktif' ORDER BY nama") as $r) echo '<option value='.$r['id'].'>'.h($r['nama']);
 echo '</select> <button>Tambah User</button></form></div><div class=card><table><tr><th>Username<th>Nama<th>Role<th>Pekerja<th>Reset password<th></tr>';
 foreach(q("SELECT u.*,p.nama pn FROM users u LEFT JOIN pekerja p ON p.id=u.pekerja_id ORDER BY u.role,u.username") as $r) echo '<tr><td>'.h($r['username']).'<td>'.h($r['nama']).'<td><span class="badge'.($r['role']==='admin'?'':' k').'">'.h($r['role']).'</span><td>'.h($r['pn']).'<td><form method=post style="display:flex;gap:6px">'.f().'<input type=hidden name=reset value='.$r['id'].'><input name=pw placeholder="Password baru" required><button class=gray>Ubah</button></form><td>'.($r['id']==$_SESSION['uid']?'':'<form method=post onsubmit="return confirm(\'Hapus user?\')">'.f().'<button class=red name=hapus value='.$r['id'].'>Hapus</button></form>').'</tr>';
 echo '</table></div>'; foot(); exit; }

// ---------- KASBON ----------
if($p==='kasbon'){
 if($_POST){ if(isset($_POST['hapus'])) q("DELETE FROM kasbon WHERE id=?",[$_POST['hapus']]); else q("INSERT INTO kasbon(pekerja_id,tanggal,jumlah,ket) VALUES(?,?,?,?)",[$_POST['pekerja_id'],$_POST['tanggal'],(int)$_POST['jumlah'],$_POST['ket']]); go('?p=kasbon'); }
 head('Kasbon'); echo '<h2>Kasbon / Potongan</h2><div class=card><form method=post>'.f().'<select name=pekerja_id>'; foreach(q("SELECT id,nama FROM pekerja WHERE status='aktif' ORDER BY nama") as $r) echo '<option value='.$r['id'].'>'.h($r['nama']);
 echo '</select> <input type=date name=tanggal value='.date('Y-m-d').'> <input type=number name=jumlah placeholder=Jumlah required> <input name=ket placeholder=Keterangan> <button>Tambah</button></form></div><div class=card><table><tr><th>Tanggal<th>Nama<th class=r>Jumlah<th>Ket<th></tr>';
 foreach(q("SELECT k.*,p.nama FROM kasbon k JOIN pekerja p ON p.id=k.pekerja_id ORDER BY k.tanggal DESC LIMIT 100") as $r) echo '<tr><td>'.$r['tanggal'].'<td>'.h($r['nama']).'<td class=r>'.rp($r['jumlah']).'<td>'.h($r['ket']).'<td><form method=post>'.f().'<button class=red name=hapus value='.$r['id'].'>x</button></form></tr>';
 echo '</table></div>'; foot(); exit; }

// ---------- REKAP / CSV ----------
if($p==='rekap'){ $ts=strtotime($_GET['tgl']??date('Y-m-d')); $dari=date('Y-m-d',strtotime('-'.((date('N',$ts)+2)%7).' day',$ts)); $sampai=date('Y-m-d',strtotime('+6 day',strtotime($dari))); $rows=rekap($dari,$sampai);
 if(isset($_GET['csv'])){ header('Content-Type:text/csv');header('Content-Disposition:attachment;filename=rekap_'.$dari.'_'.$sampai.'.csv'); $o=fopen('php://output','w');
  fputcsv($o,['Kode','Nama','Hari Biasa','Hari Minggu','Lembur','Upah','Upah Lembur','Kasbon','Total']); foreach($rows as $r) fputcsv($o,[$r['kode'],$r['nama'],$r['hadir'],$r['mgg'],$r['lembur'],$r['gaji'],$r['upl'],$r['kasbon'],$r['total']]); exit; }
 head('Rekap Upah'); echo '<h2 class=no-print>Rekap Upah</h2><div class="card no-print" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><a class="btn gray" href="?p=rekap&tgl='.date('Y-m-d',strtotime('-7 day',strtotime($dari))).'">‹ Minggu lalu</a><b>'.date('d M Y',strtotime($dari)).' – '.date('d M Y',strtotime($sampai)).'</b><a class="btn gray" href="?p=rekap&tgl='.date('Y-m-d',strtotime('+7 day',strtotime($dari))).'">Minggu depan ›</a><form method=get style="margin-left:auto"><input type=hidden name=p value=rekap><input type=date name=tgl value="'.$dari.'" onchange=this.form.submit()></form><button type=button class=gray onclick="window.print()">🖨 Cetak PDF</button><a class=btn href="?p=rekap&csv=1&tgl='.$dari.'">Unduh CSV</a></div>
 <div class=card><div class=only-print><h2 style=margin:0>'.h(NAMA_USAHA).'</h2></div><h3>Rekap Upah Pekerja: '.date('d/m/Y',strtotime($dari)).' – '.date('d/m/Y',strtotime($sampai)).'</h3>
 <table><tr><th>No<th>Nama<th class=c>Hari Biasa<th class=c>Hari Minggu<th>Lembur (jam)<th class=r>Upah<th class=r>Lembur<th class=r>Kasbon<th class=r>Total<th class=no-print></tr>'; $g=0;$i=0;
 foreach($rows as $r){$g+=$r['total']; echo '<tr><td>'.++$i.'<td>'.h($r['nama']).'<td>'.$r['hadir'].'<td>'.$r['mgg'].'<td>'.$r['lembur'].'<td class=r>'.rp($r['gaji']).'<td class=r>'.rp($r['upl']).'<td class=r>'.rp($r['kasbon']).'<td class=r><b>'.rp($r['total']).'</b><td class=no-print><a class=btn target=_blank href="?p=slip&id='.$r['id'].'&dari='.$dari.'&sampai='.$sampai.'">Slip</a></tr>';}
 echo '<tr><th colspan=8 class=r>TOTAL<th class=r>'.rp($g).'<th class=no-print></tr></table><p class=only-print style="margin-top:50px;text-align:right">Dicetak: '.date('d/m/Y').'<br><br><br>( ____________ )</p></div>'; foot(); exit; }

// ---------- SLIP GAJI ----------
if($p==='slip'){ $r=rekap($dari,$sampai,(int)$_GET['id'])[0]??die('Tidak ditemukan'); head('Slip');
 echo '<div class="card no-print"><button onclick="window.print()">🖨 Cetak PDF</button></div><div class=card style="max-width:560px"><h2 style=margin:0>'.h(NAMA_USAHA).'</h2><h3>Slip Upah</h3>
 <p>Nama: <b>'.h($r['nama']).'</b> ('.h($r['kode']).')<br>Jabatan: '.h($r['jabatan']).'<br>Periode: '.date('d/m/Y',strtotime($dari)).' – '.date('d/m/Y',strtotime($sampai)).'</p><table>
 <tr><td>Hari biasa<td>'.$r['hadir'].' hari × '.rp($r['upah_harian']).'<td class=r>'.rp($r['hadir']*$r['upah_harian']).'</tr><tr><td>Hari Minggu<td>'.$r['mgg'].' hari × '.rp($r['upah_minggu']?:$r['upah_harian']).'<td class=r>'.rp($r['mgg']*($r['upah_minggu']?:$r['upah_harian'])).'</tr><tr><td>Lembur<td>'.$r['lembur'].' jam × '.rp($r['upah_lembur']).'<td class=r>'.rp($r['upl']).'</tr>
 <tr><td>Kasbon<td><td class=r>- '.rp($r['kasbon']).'</tr><tr><th colspan=2>Total diterima<th class=r>'.rp($r['total']).'</tr></table><br><br><p style=text-align:right>( ____________ )</p></div>'; foot(); exit; }
go('?p=dashboard');