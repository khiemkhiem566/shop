<?php
class AccountController extends Controller {
 public function __construct(){Auth::requireLogin();}
 public function profile(): void { if($_SERVER['REQUEST_METHOD']==='POST'){$this->update();return;}$this->view('account/profile',['pageTitle'=>'Hồ sơ cá nhân','userRow'=>User::find(Auth::id())]); }
 protected function update(): void { verify_csrf($_POST['csrf_token']??'');$name=trim($_POST['full_name']??'');$phone=trim($_POST['phone']??'');$address=trim($_POST['address']??'');if($name===''){flash('error','Họ tên không được để trống.');$this->redirect('account/profile');return;}User::update(Auth::id(),['full_name'=>$name,'phone'=>$phone,'address'=>$address]);$_SESSION['user']['full_name']=$name;$new=$_POST['new_password']??'';if($new!==''){if(strlen($new)<6){flash('error','Đã lưu hồ sơ, nhưng mật khẩu mới phải có ít nhất 6 ký tự nên chưa đổi.');$this->redirect('account/profile');return;}User::update(Auth::id(),['password'=>password_hash($new,PASSWORD_DEFAULT)]);}flash('success','Cập nhật hồ sơ thành công.');$this->redirect('account/profile'); }
}
