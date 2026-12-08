<?php
class AdminAuthController extends Controller {
 public function login(): void { if(Auth::check()&&in_array(Auth::role(),['admin','staff'],true)){$this->redirect('admin/dashboard');return;}if($_SERVER['REQUEST_METHOD']==='POST'){$this->handleLogin();return;}$this->view('admin/login',['pageTitle'=>'Đăng nhập quản trị'],false); }
 protected function handleLogin(): void { verify_csrf($_POST['csrf_token']??'');$email=trim($_POST['email']??'');$pass=$_POST['password']??'';$u=User::findByEmail($email);if(!$u||!in_array($u['role'],['admin','staff'],true)||!password_verify($pass,$u['password'])){flash('error','Thông tin đăng nhập không đúng hoặc tài khoản không có quyền quản trị.');$this->redirect('admin/auth/login');return;}if($u['status']!=='active'){flash('error','Tài khoản đã bị khóa.');$this->redirect('admin/auth/login');return;}Auth::login($u);$this->redirect('admin/dashboard'); }
 public function logout(): void { Auth::logout();$this->redirect('admin/auth/login'); }
}
