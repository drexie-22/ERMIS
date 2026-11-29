<?php require_once(__DIR__ . '/../config.php') ?>
<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
 <?php require_once('inc/header.php') ?>
<body class="hold-transition ">
  <script>
    if (typeof start_loader !== 'function') {
      window.start_loader = function() {
        document.body.insertAdjacentHTML('afterbegin',
          '<div id="preloader"><div class="loader-holder"><div></div><div></div><div></div><div></div>');
      };
      window.end_loader = function() {
        var p = document.getElementById('preloader');
        if (p) p.remove();
      };
    }
    start_loader()
  </script>
  <style>
    html, body{
      height:100%;
      min-height:100vh;
      width:100%;
      margin:0;
    }
    body{
  background-image: url("<?php echo validate_image('uploads/bg_final.png') ?>");
  background-size:cover;
  background-position:center center;
  background-repeat:no-repeat;
  min-height:100vh;
} 
    #login{
  min-height:100vh;
  width:100%;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:0;
}

    
    .login-card-wrap{
  width:100%;
  display:flex;
  justify-content:center;
  align-items:center;
}

#login-card{
  flex:0 0 auto;
  width:360px;
  max-width:calc(100% - 32px);
  padding:28px 30px;
  border-radius:18px !important;
  box-sizing:border-box;
}

#login-card .card-header{
  padding:0;
  background:transparent;
  border:none;
}

#login-card .card-header h4{
  margin:0 0 14px;
}

#login-card .card-body{
  padding:0;
}

@media (max-width: 767.98px){
  #login-card{
    width:calc(100% - 32px);
    max-width:360px;
    padding:24px 20px;
  }
}

    /* Medium screens: reduce the right spacing slightly. */
    @media (min-width: 768px) and (max-width: 991.98px){
      #login{
        padding-right:4vw;
      }
    }

    /* Mobile / narrow: center the card, keep it inside the viewport. */
    @media (max-width: 767.98px){
      #login{
        justify-content:center;
        align-items:center;
        padding-right:0;
      }
      .login-card-wrap{
        width:100%;
        justify-content:center;
      }
      #login-card{
        width:calc(100% - 32px);
        max-width:360px;
        padding:24px 20px;
      }
    }
    #login-card{
      visibility: visible;
      opacity: 1;
      transform: none;
    }
    .login-tabs{
      display: flex;
      margin-bottom: 1rem;
      border-bottom: 2px solid #dee2e6;
    }
    .login-tab{
      flex: 1;
      text-align: center;
      padding: 0.5rem;
      cursor: pointer;
      border: none;
      background: transparent;
      color: #6c757d;
      font-weight: 500;
      transition: color 0.2s;
    }
    .login-tab.active{
      color: #007bff;
      border-bottom: 2px solid #007bff;
      margin-bottom: -2px;
    }
    .login-panel{
      display: none;
    }
    .login-panel.active{
      display: block;
    }
    .student-reg-link{
      font-size: 0.9rem;
      color: #007bff;
      cursor: pointer;
      text-decoration: none;
    }
    .student-reg-link:hover{
      text-decoration: underline;
    }
  </style>
  <div class="h-100 d-flex align-items-center w-100" id="login">
    <div class="login-card-wrap d-flex justify-content-center align-items-center">
        <div class="card col-sm-12 col-md-6 col-lg-3 card-outline card-primary rounded-0 shadow" id="login-card">
          <div class="card-header rounded-0">
            <h4 class="text-purle text-center"><b>Login</b></h4>
          </div>
              <div class="card-body rounded-0">
                <div class="login-tabs">
                  <button type="button" class="login-tab active" data-tab="personnel">Personnel</button>
                  <button type="button" class="login-tab" data-tab="student">Student</button>
                </div>

                <div class="login-panel active" id="panel-personnel">
                  <p class="text-center text-muted mb-3">Use your Username to login</p>
                  <form id="login-frm-personnel" action="" method="post">
                    <div class="input-group mb-3">
                      <input type="text" class="form-control" name="username" id="username-personnel" placeholder="Username" required>
                      <div class="input-group-append">
                        <div class="input-group-text">
                          <span class="fas fa-user"></span>
                        </div>
                      </div>
                    </div>
                    <div class="input-group mb-3">
                      <input type="password" class="form-control" name="password" id="password-personnel" placeholder="Password" required>
                      <div class="input-group-append">
                        <div class="input-group-text">
                          <span class="fas fa-lock"></span>
                        </div>
                      </div>
                    </div>
                    <div class="form-group show-password">
                      <input type="checkbox" id="showPassword-personnel">
                      <label for="showPassword-personnel">Show Password</label>
                      <button type="submit" class="btn btn-primary btn-block btn-flat">Sign In</button>
                    </div>
                  </form>
                   <div class="text-center mt-3">
                     <div class="text-muted mb-2" style="font-size:0.8rem;">New student?</div>
                     <a href="<?php echo base_url ?>student/apply_enrollment.php" class="btn btn-success btn-block btn-flat" style="font-size:1rem; font-weight:600;"><i class="fas fa-user-plus mr-2"></i>ENROLL NOW</a>
                     <div class="text-muted mt-2" style="font-size:0.8rem;">Personnel login on left</div>
                   </div>
                </div>

                <div class="login-panel" id="panel-student">
                  <p class="text-center text-muted mb-3">Use your Student ID to login</p>
                  <form id="login-frm-student" action="" method="post">
                    <div class="input-group mb-3">
                      <input type="text" class="form-control" name="username" id="username-student" placeholder="Student ID" required>
                      <div class="input-group-append">
                        <div class="input-group-text">
                          <span class="fas fa-user"></span>
                        </div>
                      </div>
                    </div>
                    <div class="input-group mb-3">
                      <input type="password" class="form-control" name="password" id="password-student" placeholder="Password" required>
                      <div class="input-group-append">
                        <div class="input-group-text">
                          <span class="fas fa-lock"></span>
                        </div>
                      </div>
                    </div>
                    <div class="form-group show-password">
                      <input type="checkbox" id="showPassword-student">
                      <label for="showPassword-student">Show Password</label>
                      <button type="submit" class="btn btn-primary btn-block btn-flat">Sign In</button>
                    </div>
                  </form>
                   <div class="text-center mt-3">
                     <a href="<?php echo base_url ?>student/apply_enrollment.php" class="btn btn-success btn-block btn-flat mb-2" style="font-size:1rem; font-weight:600;"><i class="fas fa-user-plus mr-2"></i>ENROLL NOW</a>
                     <small class="text-muted d-block mb-2">New to student portal? Use Enroll Now to create your account.</small>
                   </div>
                 </div>

               </div>
         </div>
       </div>
     </div>

  <!-- jQuery -->
<script src="<?php echo base_url ?>plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="<?php echo base_url ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="<?php echo base_url ?>dist/js/adminlte.min.js"></script>

<script>
  $(document).ready(function(){
    end_loader();
  })

   $('.login-tab').on('click', function(){
     var tab = $(this).data('tab');
     $('.login-tab').removeClass('active');
     $(this).addClass('active');
     $('.login-panel').removeClass('active');
     $('#panel-' + tab).addClass('active');
   })

   function togglePassword(checkboxId, inputId){
    $(checkboxId).on('change', function(){
      if(this.checked){
        $(inputId).attr('type', 'text');
      } else {
        $(inputId).attr('type', 'password');
      }
    });
  }
  togglePassword('#showPassword-personnel', '#password-personnel');
  togglePassword('#showPassword-student', '#password-student');

  $('#login-frm-personnel').submit(function(e){
    e.preventDefault();
    start_loader();
    $.ajax({
      url:_base_url_+"classes/Login.php?f=login",
      method:"POST",
      data:$(this).serialize(),
      dataType:"json",
      error:err=>{
        console.log(err)
        alert_toast("An error occurred while logging in.",'error');
        end_loader();
      },
      success:function(resp){
        if(resp.status == 'success'){
          location.href = _base_url_+'admin/index.php';
        }else if(resp.status == 'notverified'){
          alert_toast("Your account is not verified. Please contact the Registrar.",'error');
          end_loader();
        }else if(resp.status == 'incorrect'){
          alert_toast("Invalid username or password.",'error');
          end_loader();
        }else{
          alert_toast("An error occurred while logging in.",'error');
          end_loader();
        }
      }
    })
  })

  $('#login-frm-student').submit(function(e){
    e.preventDefault();
    start_loader();
    $.ajax({
      url:_base_url_+"classes/Login.php?f=student_login",
      method:"POST",
      data:$(this).serialize(),
      dataType:"json",
      error:err=>{
        console.log(err)
        alert_toast("An error occurred while logging in.",'error');
        end_loader();
      },
      success:function(resp){
        if(resp.status == 'success'){
          location.href = _base_url_+'student/index.php';
        }else{
          alert_toast(resp.msg || 'Invalid username or password.','error');
          end_loader();
        }
      }
    })
   })

</script>
</body>
</html>
