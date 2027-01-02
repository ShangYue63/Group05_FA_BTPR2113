<?php
require __DIR__ . '/../config/db.php';
if(isset($_SESSION['user_id'])) { header('Location: ' . (($_SESSION['role']??'')==='admin' ? '../admin/dashboard.php' : '../index.php')); exit; }
$error=''; $email='';
if($_SERVER['REQUEST_METHOD']==='POST') { verify_csrf(); $email=trim($_POST['email']??''); $password=$_POST['password']??'';
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||$password==='') $error='Enter a valid email address and password.';
 else { $stmt=$pdo->prepare('SELECT user_id,name,email,password,role FROM users WHERE email=?'); $stmt->execute([$email]); $user=$stmt->fetch();
  if($user && password_verify($password,$user['password'])) { session_regenerate_id(true); $_SESSION['user_id']=(int)$user['user_id']; $_SESSION['name']=$user['name']; $_SESSION['role']=$user['role']; header('Location: '.($user['role']==='admin'?'../admin/dashboard.php':'../index.php')); exit; }
  $error='Incorrect email or password.';
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | FoodPreOrder</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light"><nav class="navbar navbar-dark bg-dark"><div class="container"><a class="navbar-brand" href="../index.php">🍱 FoodPreOrder</a></div></nav><main class="container" style="max-width:440px;margin-top:65px"><div class="card shadow-sm"><div class="card-body p-4"><h3 class="mb-4">Welcome Back</h3><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf_field()?><div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?=e($email)?>" autocomplete="email" required></div><div class="mb-3"><label class="form-label">Password</label><input class="form-control" type="password" name="password" autocomplete="current-password" required></div><button class="btn btn-primary w-100">Login</button></form><p class="text-center mt-3 mb-0">Don't have an account? <a href="register.php">Register</a></p><p class="text-center mt-3 mb-0"><a href="forgot_password.php">Forgot password?</a></p></div></div></main></body></html>
