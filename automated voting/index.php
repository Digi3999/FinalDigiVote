<?php 
require_once 'admin/dbcon.php'; 
include('head.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>DigiVote • Sign in</title>

<style>
/* ======== Absolute Center Login Panel (same design as admin index.php) ======== */
html, body {
    height: 100%;
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    overflow: hidden; /* prevent scroll pushing layout */
}

/* Full background (note: path is relative to THIS file) */
.bg {
    position: fixed;
    inset: 0;                 /* shorthand for top/right/bottom/left: 0 */
    background: url('images/malaybalay.jpg') no-repeat center center / cover;
}

/* True center using absolute + transform */
.center-wrapper {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

/* Login box styling (same look) */
.login-panel {
    background: rgba(255, 255, 255, 0.96);
    padding: 40px 32px;
    border-radius: 12px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.40);
    width: 380px;              /* fixed max width for neat card */
    text-align: left;
}

.panel-heading h2 {
    font-weight: 800;
    color: #003366;
    margin: 0 0 22px 0;
    text-align: center;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 6px;
}

.form-control {
    height: 44px;
    font-size: 15px;
    border-radius: 8px;
}

/* Button */
.btn-primary {
    background-color: #007bff;
    border: none;
    font-weight: 600;
    padding: 12px;
    transition: 0.2s ease-in-out;
}

.btn-primary:hover {
    background-color: #0056b3;
}

/* Note text */
.note {
    font-size: 13px;
    margin-top: 14px;
    color: #333;
    text-align: center;
}
</style>
</head>

<body>
<div class="bg">
  <div class="center-wrapper">
    <div class="login-panel panel panel-default">
      <div class="panel-heading">
        <h2>Welcome to DigiVote</h2>
      </div>

      <div class="panel-body">
        <form role="form" method="post" enctype="multipart/form-data">
          <fieldset>
            <div class="form-group">
              <label for="email">Email</label>
              <input id="email" class="form-control" placeholder="Please Enter Email" 
                     name="email" type="email" required autofocus>
            </div>

            <div class="form-group">
              <label for="password">Password</label>
              <input id="password" class="form-control" placeholder="Password" 
                     name="password" type="password" required>
            </div>

            <button class="btn btn-lg btn-primary btn-block" name="login">Login</button>
          </fieldset>

          <?php include('login_query.php'); ?>
        </form>

        <p class="note"><b>Note:</b> <i>One voter can only vote one time!!</i></p>
      </div>
    </div>
  </div>
</div>

<?php include('script.php'); ?>
</body>
</html>

