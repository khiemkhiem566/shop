<?php
class ImageService {
 public static function validate(array $f): array {
  $errors=[];$code=$f['error']??UPLOAD_ERR_NO_FILE;if($code!==UPLOAD_ERR_OK)return [self::uploadErrorMessage($code)];
  $ext=strtolower(pathinfo($f['name']??'',PATHINFO_EXTENSION));if(!in_array($ext,UPLOAD_ALLOWED_EXT,true))$errors[]='Định dạng tệp không được hỗ trợ (chỉ nhận jpg, jpeg, png, webp).';
  if(($f['size']??0)>UPLOAD_MAX_SIZE)$errors[]='Dung lượng vượt quá 2 MB.';
  if(!is_uploaded_file($f['tmp_name']??''))$errors[]='Tệp tải lên không hợp lệ.';
  else { $fi=new finfo(FILEINFO_MIME_TYPE);$mime=$fi->file($f['tmp_name']);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))$errors[]='Tệp không phải ảnh hợp lệ.';$dim=@getimagesize($f['tmp_name']);if($dim===false)$errors[]='Không đọc được ảnh, tệp có thể bị hỏng hoặc không phải ảnh.';else{$short=min($dim[0],$dim[1]);$long=max($dim[0],$dim[1]);if($short<UPLOAD_MIN_SIDE)$errors[]='Ảnh quá nhỏ (cạnh ngắn tối thiểu 300px).';if($long>UPLOAD_MAX_SIDE)$errors[]='Ảnh quá lớn (cạnh dài tối đa 5000px).';} }
  return $errors;
 }
 public static function processAndSave(array $f): array { $raw=file_get_contents($f['tmp_name']);$src=$raw===false?false:@imagecreatefromstring($raw);if(!$src)throw new RuntimeException('Không xử lý được ảnh.');$w=imagesx($src);$h=imagesy($src);$name=bin2hex(random_bytes(16)).'.jpg';try{self::saveResized($src,$w,$h,IMAGE_MAIN_WIDTH,self::mainPath($name));self::saveResized($src,$w,$h,IMAGE_THUMB_WIDTH,self::thumbPath($name));}catch(Throwable $e){self::deleteFiles($name);throw $e;}finally{imagedestroy($src);}return ['file_name'=>$name,'original_name'=>basename($f['name'])]; }
 private static function saveResized($src,int $sw,int $sh,int $tw,string $destPath): void { $ratio=min(1,$tw/$sw);$dw=max(1,(int)round($sw*$ratio));$dh=max(1,(int)round($sh*$ratio));$dst=imagecreatetruecolor($dw,$dh);$white=imagecolorallocate($dst,255,255,255);imagefill($dst,0,0,$white);imagecopyresampled($dst,$src,0,0,0,0,$dw,$dh,$sw,$sh);if(!imagejpeg($dst,$destPath,85)){imagedestroy($dst);throw new RuntimeException('Không lưu được ảnh.');}imagedestroy($dst); }
 public static function deleteFiles(string $name): void { foreach([self::mainPath($name),self::thumbPath($name)] as $path)if(is_file($path)&&!@unlink($path))error_log('Không xóa được ảnh: '.$path); }
 private static function uploadErrorMessage(int $c): string { return match($c){UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE=>'Tệp vượt quá dung lượng cho phép của máy chủ.',UPLOAD_ERR_PARTIAL=>'Tệp chỉ tải lên được một phần.',UPLOAD_ERR_NO_FILE=>'Chưa chọn tệp.',UPLOAD_ERR_NO_TMP_DIR,UPLOAD_ERR_CANT_WRITE,UPLOAD_ERR_EXTENSION=>'Lỗi hệ thống khi lưu tệp.',default=>'Lỗi tải tệp không xác định.'}; }
 public static function mainPath(string $n): string { return __DIR__.'/../../public/uploads/products/'.$n; }
 public static function thumbPath(string $n): string { return __DIR__.'/../../public/uploads/products/thumbs/'.$n; }
}
