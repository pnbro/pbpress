<?php
	
include(dirname( __FILE__ ) . "/includes.php");

function _pb_admin_logout_request_value($key_){
	$value_ = isset($_POST[$key_]) ? $_POST[$key_] : (isset($_GET[$key_]) ? $_GET[$key_] : null);
	return is_string($value_) ? $value_ : null;
}

//로그아웃 후 이동 주소는 같은 사이트만 허용(오픈 리다이렉트 방지), 아니면 로그인 화면
$redirect_url_ = pb_same_site_redirect_url(_pb_admin_logout_request_value("redirect_url"), pb_admin_login_url());

//로그인 상태가 아니면 바로 이동
if(!pb_is_user_logged_in()){
	pb_redirect($redirect_url_);
	pb_admin_end();
}

//요청토큰(POST 또는 로그아웃 링크의 _pb_logout_token)이 맞을 때만 로그아웃 — 다른 사이트가 링크·이미지로 강제 로그아웃시키는 것 방지
$logout_token_ = _pb_admin_logout_request_value("_pb_logout_token");
if(strlen($logout_token_ ?? "") && pb_verify_request_token("pb_admin_logout", $logout_token_)){
	pb_user_logout();
	pb_redirect($redirect_url_);
	pb_admin_end();
}

//토큰이 없거나 틀리면(예전 형식 링크 등) 확인 화면을 보여 주고 POST 로 로그아웃
$logout_title_ = __("로그아웃");

?><!DOCTYPE html>
<html>
<head>
	<title><?=htmlspecialchars($logout_title_, ENT_QUOTES)?></title>
	<meta charset="utf8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
	<meta name="robots" content="noindex">
	<?php pb_admin_head(); ?>
	<link rel="stylesheet" type="text/css" href="<?=PB_LIBRARY_URL?>css/pages/admin/login.css?v=<?=PB_SCRIPT_VERSION?>">
</head>
<body class="page-pbpress-login">
	<div class="container"><div class="login-wrapper">
		<div class="login-form-panel panel panel-default">
			<div class="panel-heading">
				<h3 class="panel-title"><?=htmlspecialchars($logout_title_, ENT_QUOTES)?></h3>
			</div>
			<div class="panel-body">
				<form id="pb-logout-form" method="POST" action="<?=htmlspecialchars(pb_admin_url("logout.php"), ENT_QUOTES)?>">
					<input type="hidden" name="redirect_url" value="<?=htmlspecialchars($redirect_url_, ENT_QUOTES)?>">
					<input type="hidden" name="_pb_logout_token" value="<?=htmlspecialchars(pb_request_token("pb_admin_logout"), ENT_QUOTES)?>">
					<p><?=__('로그아웃 하시겠습니까?')?></p>
					<hr>
					<button type="submit" class="btn btn-primary btn-block btn-lg"><?=__('로그아웃')?></button>
					<div class="bottom-frame text-center">
						<a href="<?=htmlspecialchars(pb_admin_url(), ENT_QUOTES)?>"><?=__('취소')?></a>
					</div>
				</form>
			</div>
		</div>
	</div></div>
</body>
</html>
<?php pb_admin_end(); ?>
