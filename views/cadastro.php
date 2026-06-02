<?php
// Cadastro page now merged into the login page (index.php)
// Redirect to login page with cadastro parameter to auto-show the register panel
header('Location: login?cadastro=1');
exit;
