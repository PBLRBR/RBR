<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../../helpers/cms.php';
wajibAdmin();
csrfRequireValid();
function cmsRespond(int $status, array $data): void {
    http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE); exit;
}
function cmsId($value, bool $optional = false): ?int {
    if ($optional && ($value === null || $value === '')) return null;
    if (!is_int($value) && (!is_string($value) || !preg_match('/^[1-9][0-9]*$/D',$value))) throw new InvalidArgumentException('ID tidak valid.');
    $id = filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    if ($id === false) throw new InvalidArgumentException('ID tidak valid.');
    return $id;
}
try {
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method,['GET','POST'],true)) cmsRespond(405,['success'=>false,'message'=>'Metode tidak didukung.']);
    $pdo = require __DIR__.'/../../config/database.php';
    $defaults = cmsDefaults();
    if ($method === 'GET') {
        $data = cmsRead($pdo);
        $data['blocks'] = array_values(array_map(static function ($default) use ($data) {
            $row = $data['blocks'][$default['kode_konten']] ?? null;
            if (!$row) throw new RuntimeException('Seed CMS belum lengkap.');
            return array_merge($row,['label'=>$default['label'],'has_image'=>$default['asset_path']!==null,'has_subtitle'=>$default['subjudul']!=='' ,'has_title'=>$default['judul']!=='','has_description'=>$default['deskripsi']!=='']);
        },$defaults['blocks']));
        $data['setting_fields'] = array_map(fn($s)=>$s[0],$defaults['settings']);
        $data['rooms'] = cmsRooms($pdo,false);
        $data['media'] = $pdo->query('SELECT m.id_media,m.nama_file,m.mime_type,m.ukuran_file,m.alt_text,m.asset_path, (EXISTS(SELECT 1 FROM public.konten_website k WHERE k.id_media=m.id_media) OR EXISTS(SELECT 1 FROM public.tempat t WHERE t.id_media=m.id_media)) AS dipakai FROM public.media m ORDER BY m.id_media DESC')->fetchAll();
        foreach ($data['media'] as &$m) $m['url'] = cmsMediaUrl($m['id_media'],$m['asset_path']);
        unset($m);
        cmsRespond(200,['success'=>true,'data'=>$data]);
    }
    $raw = file_get_contents('php://input',false,null,0,3000001);
    if ($raw === false || strlen($raw)>3000000) cmsRespond(413,['success'=>false,'message'=>'Request terlalu besar.']);
    $input = json_decode($raw,true,32,JSON_THROW_ON_ERROR);
    if (!is_array($input)) throw new InvalidArgumentException('Data tidak valid.');
    $user = (int)$_SESSION['user']['id_user'];
    switch ($input['action']??'') {
        case 'content':
            $key = $input['kode_konten']??'';
            $schema = is_string($key) ? (array_column($defaults['blocks'],null,'kode_konten')[$key]??null) : null;
            if (!$schema) throw new InvalidArgumentException('Konten tidak dikenal.');
            $title = $schema['judul']!=='' ? cmsString($input['judul']??null,255,true) : '';
            $description = $schema['deskripsi']!=='' ? cmsString($input['deskripsi']??null,12000,true) : '';
            $subtitle = $schema['subjudul']!=='' ? cmsString($input['subjudul']??null,255,true) : '';
            $media = $schema['asset_path']!==null ? cmsId($input['id_media']??null) : null;
            $stmt = $pdo->prepare('UPDATE public.konten_website SET judul=:judul,deskripsi=:isi,subjudul=:sub,id_media=:media,diubah_oleh=:usr,updated_at=now() WHERE kode_konten=:kode RETURNING id_konten');
            $stmt->execute(['judul'=>$title,'isi'=>$description,'sub'=>$subtitle,'media'=>$media,'usr'=>$user,'kode'=>$key]);
            break;
        case 'settings':
            $values = $input['values']??null;
            if (!is_array($values) || array_diff_key($values,$defaults['settings']) || array_diff_key($defaults['settings'],$values)) throw new InvalidArgumentException('Pengaturan tidak lengkap.');
            $clean = []; foreach ($values as $key=>$v) $clean[$key]=cmsSettingValue($key,$v);
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE public.pengaturan_website SET nilai_pengaturan=:v,diubah_oleh=:usr,updated_at=now() WHERE kode_pengaturan=:k');
            foreach ($clean as $key=>$v) { $stmt->execute(['v'=>$v,'usr'=>$user,'k'=>$key]); if ($stmt->rowCount()!==1) throw new RuntimeException('Seed pengaturan belum lengkap.'); }
            $pdo->commit();
            cmsRespond(200,['success'=>true,'data'=>['message'=>'Pengaturan disimpan.']]);
            break;
        case 'room':
            $capacity = cmsId($input['kapasitas']??null);
            if ($capacity>100000) throw new InvalidArgumentException('Kapasitas tidak valid.');
            $stmt = $pdo->prepare('UPDATE public.tempat SET nama_tempat=:nama,deskripsi=:isi,kapasitas=:kap,id_media=:media WHERE id_tempat=:id RETURNING id_tempat');
            $stmt->execute(['nama'=>cmsString($input['nama_tempat']??null,100,true),'isi'=>cmsString($input['deskripsi']??null,5000),'kap'=>$capacity,'media'=>cmsId($input['id_media']??null,true),'id'=>cmsId($input['id_tempat']??null)]);
            break;
        case 'upload':
            $img = cmsImageData($input['base64']??null);
            $name = cmsString($input['nama_file']??null,255,true);
            $alt = cmsString($input['alt_text']??'',255);
            $stmt = $pdo->prepare("INSERT INTO public.media(nama_file,mime_type,ukuran_file,alt_text,data_gambar,sha256,diunggah_oleh) VALUES(:nama,:mime,:size,:alt,decode(:data,'base64'),:hash,:usr) ON CONFLICT(sha256) DO UPDATE SET sha256=EXCLUDED.sha256 RETURNING id_media");
            $stmt->execute(['nama'=>$name,'mime'=>$img['mime'],'size'=>$img['size'],'alt'=>$alt,'data'=>$img['encoded'],'hash'=>$img['hash'],'usr'=>$user]);
            break;
        case 'delete_media':
            $stmt = $pdo->prepare('DELETE FROM public.media m WHERE id_media=:id AND asset_path IS NULL AND NOT EXISTS(SELECT 1 FROM public.konten_website k WHERE k.id_media=m.id_media) AND NOT EXISTS(SELECT 1 FROM public.tempat t WHERE t.id_media=m.id_media) RETURNING id_media');
            $stmt->execute(['id'=>cmsId($input['id_media']??null)]);
            if (!$stmt->fetchColumn()) cmsRespond(409,['success'=>false,'message'=>'Gambar bawaan, masih digunakan, atau sudah tidak tersedia.']);
            cmsRespond(200,['success'=>true,'data'=>['message'=>'Gambar dihapus.']]);
            break;
        default: throw new InvalidArgumentException('Aksi tidak dikenal.');
    }
    $id = $stmt->fetchColumn();
    if (!$id) cmsRespond(404,['success'=>false,'message'=>'Data tidak ditemukan.']);
    cmsRespond(200,['success'=>true,'data'=>['id'=>(int)$id,'message'=>'Perubahan disimpan.']]);
} catch (InvalidArgumentException | JsonException $e) {
    cmsRespond(422,['success'=>false,'message'=>$e instanceof JsonException?'JSON tidak valid.':$e->getMessage()]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('SIMART CMS: '.$e->getMessage());
    $state = $e instanceof PDOException ? $e->getCode() : '';
    if (in_array($state,['23503','23505'],true)) cmsRespond(409,['success'=>false,'message'=>'Data duplikat, gambar tidak tersedia, atau masih digunakan.']);
    cmsRespond(500,['success'=>false,'message'=>'Gagal memproses CMS. Pastikan migrasi 05_cms_website.sql sudah dijalankan.']);
}
