<?php
class AdminUserController extends AdminController {
 public function index(): void { $this->view('admin/user/index',['pageTitle'=>'Quản lý người dùng','users'=>User::all('created_at DESC')]); }
 public function role(): void { if(Auth::role()!=='admin'){$this->deny();}verify_csrf($_POST['csrf_token']??'');$id=(int)($_POST['user_id']??0);$role=$_POST['role']??'';if($id===Auth::id()){flash('error','Không thể tự đổi vai trò của chính mình.');$this->redirect('admin/user');return;}if(!in_array($role,['admin','staff','customer'],true)){flash('error','Vai trò không hợp lệ.');$this->redirect('admin/user');return;}User::update($id,['role'=>$role]);flash('success','Đã cập nhật vai trò.');$this->redirect('admin/user'); }
 public function status(): void { verify_csrf($_POST['csrf_token']??'');$id=(int)($_POST['user_id']??0);$status=$_POST['status']??'';if($id===Auth::id()){flash('error','Không thể tự khóa tài khoản của chính mình.');$this->redirect('admin/user');return;}if(!in_array($status,['active','locked'],true)){flash('error','Trạng thái không hợp lệ.');$this->redirect('admin/user');return;}User::update($id,['status'=>$status]);flash('success','Đã cập nhật trạng thái tài khoản.');$this->redirect('admin/user'); }
 private function deny(): never { http_response_code(403);require __DIR__.'/../../views/errors/403.php';exit; }
}
