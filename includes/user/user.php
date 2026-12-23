<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

global $users_do;
$users_do = pbdb_data_object("users", array(
	'id'		 => array("type" => PBDB_DO::TYPE_BIGINT, "length" => 11, "ai" => true, "pk" => true, "comment" => "ID"),
	'user_pass' => array("type" => PBDB_DO::TYPE_VARCHAR, "length" => 100, "nn" => true, "comment" => "패스워드"),
	'user_login' => array("type" => PBDB_DO::TYPE_VARCHAR, "length" => 50, "nn" => true, "index" => true, "comment" => "로그인ID"),
	'user_email' => array("type" => PBDB_DO::TYPE_VARCHAR, "length" => 50, "nn" => true, "index" => true, "comment" => "이메일"),
	'user_name' => array("type" => PBDB_DO::TYPE_VARCHAR, "length" => 50, "nn" => true, "comment" => "사용자명"),
	'status' => array("type" => PBDB_DO::TYPE_VARCHAR, "length" => 5, "nn" => true, "index" => true, "comment" => "상태"),
	'findpass_vkey' => array("type" => PBDB_DO::TYPE_VARCHAR, "length" => 50, "index" => true, "comment" => "암호찾기 - 인증키"),
	'findpass_vkey_exp_date' => array("type" => PBDB_DO::TYPE_DATETIME, "comment" => "암호찾기 - 키만료일자"),
	'reg_date'	 => array("type" => PBDB_DO::TYPE_DATETIME, "comment" => "등록일자"),
	'mod_date'	 => array("type" => PBDB_DO::TYPE_DATETIME, "comment" => "수정일자"),
),"사용자");

$users_do->add_legacy_field_filter("pb_user_parse_fields", array()); // for legacy

function pb_user_statement($conditions_ = array()){
	global $users_do;

	$statement_ = $users_do->statement();

	$statement_->add_field(
		pb_query_gcode_dtl_name("U0001", "users.status")." status_name",
		"DATE_FORMAT(users.reg_date, '%Y.%m.%d %H:%i:%S') reg_date_ymdhis",
		"DATE_FORMAT(users.reg_date, '%Y.%m.%d %H:%i') reg_date_ymdhi",
		"DATE_FORMAT(users.reg_date, '%Y.%m.%d') reg_date_ymd",
		"DATE_FORMAT(users.mod_date, '%Y.%m.%d %H:%i:%S') mod_date_ymdhis",
		"DATE_FORMAT(users.mod_date, '%Y.%m.%d %H:%i') mod_date_ymdhi",
		"DATE_FORMAT(users.mod_date, '%Y.%m.%d') mod_date_ymd"
	);

	$statement_->add_legacy_field_filter('pb_user_list_select', '', $conditions_);
	$statement_->add_legacy_join_filter('pb_user_list_join', '', $conditions_);
	$statement_->add_legacy_where_filter('pb_user_list_where', '', $conditions_);

	$statement_->add_conditions_from_data($conditions_, array(
		'id' => array(PBDB_SS::COND_COMPARE, 'users.id', "=", PBDB::TYPE_NUMBER),
		'user_login' => array(PBDB_SS::COND_COMPARE, 'users.user_login', "=", PBDB::TYPE_STRING),
		'user_email' => array(PBDB_SS::COND_COMPARE, 'users.user_email', "=", PBDB::TYPE_STRING),
		'status' => array(PBDB_SS::COND_IN, "users.status"),
		'keyword' => array(PBDB_SS::COND_LIKE, array(
			'users.user_login',
			'users.user_email',
			'users.user_name',
		)),
	));

	return pb_hook_apply_filters('pb_user_statement', $statement_, $conditions_);
}
function pb_user_list($conditions_ = array()){
	$statement_ = pb_user_statement($conditions_);
	if(isset($conditions_['justcount']) && $conditions_['justcount'] === true){
		return $statement_->count();
    }

    $orderby_ = isset($conditions_['orderby']) ? $conditions_['orderby'] : null;
    $limit_ = isset($conditions_['limit']) ? $conditions_['limit'] : null;
    
	return pb_hook_apply_filters('pb_user_list', $statement_->select($orderby_, $limit_));
}

function pb_user_simply_statement($conditions_ = array()){
	$statement_ = pb_database_select_statement('users');

	$statement_->add_field(
		"users.id id",
		"users.user_login user_login",
		"users.user_email user_email",
		"users.user_name user_name",
		"users.user_pass user_pass",
		"users.status status"
	);

	$statement_->add_conditions_from_data($conditions_, array(
		'id' => array(PBDB_SS::COND_COMPARE, 'users.id', "=", PBDB::TYPE_NUMBER),
		'user_login' => array(PBDB_SS::COND_COMPARE, 'users.user_login', "=", PBDB::TYPE_STRING),
		'user_email' => array(PBDB_SS::COND_COMPARE, 'users.user_email', "=", PBDB::TYPE_STRING),
		'status' => array(PBDB_SS::COND_IN, "users.status"),
	));

	return pb_hook_apply_filters('pb_user_simply_statement', $statement_, $conditions_);
}
function pb_user_simply_data($user_id_){
	if(!isset($user_id_)) return pb_hook_apply_filters('pb_user_simply_data', null, $user_id_);

	$statement_ = pb_user_simply_statement(array('id' => $user_id_));
	return pb_hook_apply_filters('pb_user_simply_data', $statement_->get_first_row(), $user_id_);
}

//글·페이지 키워드 검색에 포함할 작성자 필드 — 관리자화면 접근 권한이 있을 때만 포함(그 외에는 제목 등 공개 내용만 검색)
function pb_user_keyword_search_fields(){
	if(!pb_user_has_authority_task(pb_current_user_id(), "access_adminpage")) return array();

	return array(
		"users.user_login",
		"users.user_email",
		"users.user_name",
	);
}

function pb_user_by($by_, $val_){
	//찾을 값이 있을 때만 조회
	if(!isset($val_)) return null;

	$data_ = pb_user_list(array($by_ => $val_));
	if(!isset($data_) || count($data_) <= 0) return null;
	return $data_[0];
}

function pb_user($id_){
	return pb_user_by("id", $id_);
}

function pb_user_by_user_login($user_login_){
	return pb_user_by("user_login", strtolower(trim($user_login_)));
}

function pb_user_by_user_email($user_email_){
	return pb_user_by("user_email", strtolower(trim($user_email_)));
}

function pb_user_add($raw_data_){
	$before_check_ = pb_hook_apply_filters("pb_user_before_add", $raw_data_);
	global $users_do;
	$inserted_id_ = $users_do->insert($raw_data_);
	pb_hook_do_action("pb_user_added", $inserted_id_);
	return $inserted_id_;
}
function _pb_user_before_add_common($raw_data_){
	$exists_check1_ = pb_user_by_user_login($raw_data_['user_login']);
	if(isset($exists_check1_)){
		return new PBError(-1, __("사용자추가실패"), __("이미 존재하는 사용자아이디입니다."));
	}

	$exists_check2_ = pb_user_by_user_email($raw_data_['user_email']);
	if(isset($exists_check2_)){
		return new PBError(-1, __("사용자추가실패"), __("이미 존재하는 이메일입니다."));
	}

	return $raw_data_;
}
pb_hook_add_filter('pb_user_before_add', "_pb_user_before_add_common");

function pb_user_update($id_, $raw_data_){
	$before_check_ = pb_hook_apply_filters("pb_user_before_update", $id_, $raw_data_);

	if(pb_is_error($before_check_)){
		return $before_check_;
	}

	global $users_do, $pbdb;
	$users_do->update($id_, $raw_data_);

	pb_hook_do_action("pb_user_updated", $id_);
}

function pb_user_delete($id_){
	$before_check_ = pb_hook_apply_filters("pb_user_before_delete", $id_);

	if(pb_is_error($before_check_)){
		return $before_check_;
	}

	global $users_do;
	$users_do->delete($id_);
	pb_hook_do_action("pb_user_deleted", $id_);
}

define('PB_USER_SESSION_KEY', "_PB_USER_SESSION_");

function pb_user_create_session($user_data_){
	if(!isset($user_data_)) return false;
	pb_session_put(PB_USER_SESSION_KEY, $user_data_['id']);
	pb_hook_do_action("pb_user_session_created", $user_data_);
	return true;
}
function pb_user_login($id_, $plain_password_){
	$user_data_ = pb_user_simply_data($id_);
	if(!isset($user_data_)) return new PBError(-1, __("로그인실패"), __("사용자정보가 없습니다."));

	$result_ = pb_hook_apply_filters('pb_user_check_login', true, $user_data_, $plain_password_);

	if(pb_is_error($result_)){
		return $result_;
	}

	return pb_user_create_session($user_data_);
}
function pb_user_login_by_both($both_, $plain_password_){
	if(!is_scalar($both_)) return new PBError(-1, __("로그인실패"), __("사용자정보가 없습니다."));
	$both_ = strtolower(trim((string)$both_));
	$user_statement_ = pb_user_simply_statement();
	$user_statement_->add_custom_condition("(users.user_login = ".PBDB_P." OR users.user_email = ".PBDB_P.")", array($both_, $both_), array(PBDB::TYPE_STRING, PBDB::TYPE_STRING));
	$user_data_ = $user_statement_->get_first_row();
	if(!isset($user_data_)){
		return new PBError(-1, __("로그인실패"), __("사용자정보가 없습니다."));
	}

	$result_ = pb_hook_apply_filters('pb_user_check_login', true, $user_data_, $plain_password_);

	if(pb_is_error($result_)){
		return $result_;
	}

	return pb_user_create_session($user_data_);
}
function _pb_user_check_login_common($result_, $user_data_, $plain_password_){
	if($user_data_['status'] !== PB_USER_STATUS::NORMAL){
		return new PBError(-2, __("로그인실패"), __("로그인할 수 없는 상태입니다."));
	}

	if(!pb_crypt_check_hash(trim($plain_password_), $user_data_['user_pass']) && !pb_hook_apply_filters('user_password_check', false, $plain_password_, $user_data_['user_pass'])){
		pb_hook_do_action('user_password_not_corrected', $user_data_);
		return new PBError(-1, __("로그인실패"), pb_hook_apply_filters('user_password_not_corrected_text', __("비밀번호가 정확하지 않습니다."), $user_data_));
	}

	return true;
}
pb_hook_add_filter('pb_user_check_login', "_pb_user_check_login_common");

function pb_user_logout(){
	if(!pb_is_user_logged_in()) return false;
	pb_session_put(PB_USER_SESSION_KEY, null);
	pb_hook_do_action("pb_user_session_removed", pb_user_simply_data(pb_current_user_id()));
	return true;
}

function pb_current_user($full_ = false){
	$user_id_ = pb_session_get(PB_USER_SESSION_KEY);
	if(!strlen($user_id_ ?? "")) return pb_hook_apply_filters('pb_current_user', null);

	if($full_){
		$user_data_ = pb_user($user_id_);
	}else{
		$user_data_ = pb_user_simply_data($user_id_);
	}

	return pb_hook_apply_filters('pb_current_user', $user_data_, $full_);
		
}
function pb_current_user_id(){
	$user_id_ = pb_session_get(PB_USER_SESSION_KEY);
	$user_id_ = pb_hook_apply_filters('pb_current_user_id', $user_id_);
	if(!strlen($user_id_ ?? "")) return -1;
	return $user_id_;
}

function pb_is_user_logged_in(){
	$current_user_ = pb_current_user();
	return (isset($current_user_));
}

//사용자 등록
function pb_user_register($data_ = array()){
	if(!isset($data_['user_login']) || !isset($data_['user_email']) || !isset($data_['user_name']) || !isset($data_['user_pass'])){
		return new PBError(-1, __("등록실패"), __("필수정보가 누락되었습니다."));
	}
	$data_['user_login'] = strtolower(trim($data_['user_login']));
	$data_['user_email'] = strtolower(trim($data_['user_email']));

	$data_['user_pass'] = pb_crypt_hash($data_['user_pass']);
	return pb_user_add($data_);
}


define("PB_USER_FINDPASS_VKEY_NOTVALID", -1);
define("PB_USER_FINDPASS_VKEY_EXPIRED", -2);
define("PB_USER_FINDPASS_VKEY_NOTFOUND", -3);

//암호변경용 키 메일 발송
function pb_user_send_email_for_findpass($user_email_){
	$user_data_ = pb_user_by_user_email($user_email_);

	if(!isset($user_data_) || empty($user_data_)){
		return new PBError(PB_USER_FINDPASS_VKEY_NOTFOUND, __('가입이력없음'), __('해당 이메일로 가입이력이 존재하지 않습니다.'));
	}

	$user_id_ = $user_data_['id'];
	$validation_key_ = pb_user_gen_findpass_validation_key($user_id_);

	$validation_url_ = pb_make_url(pb_home_url("admin/resetpass.php"), array(
		'user_email' => $user_email_,
		'vkey' => $validation_key_,

	));

	$mail_content_ = pb_hook_apply_filters('pb-user-findpass-email-content', "");

	if(!strlen($mail_content_)){
		$mail_content_ = '<a href="'.$validation_url_.'">'.__('새로운 비밀번호 설정').'</a>';
	}

	$mail_title_ = pb_hook_apply_filters('pb-user-findpass-email-title', sprintf(__("[%s] 비밀번호 재설정 안내"), pb_option_value('site_name')));

	return pb_mail_template_send($user_email_, $mail_title_, array(
		'content' => $mail_content_,
	));
}

//비밀번호 재설정 메일을 다시 보낼 수 있는지 — 마지막 발급 후 정해진 시간(기본 5분)이 지났는지 확인. pb_user_findpass_resend_interval 필터(초)로 조정, 0이면 제한 없음
function pb_user_findpass_can_resend($user_data_){
	$interval_ = max(0, (int)pb_hook_apply_filters('pb_user_findpass_resend_interval', 300, $user_data_));
	if($interval_ <= 0 || empty($user_data_['findpass_vkey']) || empty($user_data_['findpass_vkey_exp_date'])) return true;

	$expire_time_ = strtotime($user_data_['findpass_vkey_exp_date']);
	if($expire_time_ === false) return true;

	//키 만료일은 발급 1일 뒤이므로 발급시각을 거꾸로 계산
	return strtotime(pb_current_time()) >= strtotime('-1 days', $expire_time_) + $interval_;
}

function pb_user_gen_findpass_validation_key($user_id_){
	$validation_key_ = pb_random_string(20);
	$expire_datetime_ = date('Y-m-d H:i:s', strtotime(pb_current_time(). ' + 1 days'));

	pb_user_update($user_id_, array(
		"findpass_vkey" => $validation_key_,
		"findpass_vkey_exp_date" => $expire_datetime_,
	));

	return $validation_key_;
}

function pb_user_check_findpass_validation_key($user_id_, $validation_key_){
	$user_ = pb_user($user_id_);

	if(!isset($user_) || empty($user_)){
		return new PBError(PB_USER_FINDPASS_VKEY_NOTFOUND, __('가입이력없음'), __('해당 이메일로 가입이력이 존재하지 않습니다.'));
	}

	$stored_validation_key_ = isset($user_['findpass_vkey']) ? $user_['findpass_vkey'] : null;

	//빈 키(발급 안 됨·사용 후 삭제됨) 또는 빈 입력은 무조건 거부, 비교는 hash_equals(시간차 공격 방지)
	if(!is_string($stored_validation_key_) || !strlen($stored_validation_key_)
		|| !is_string($validation_key_) || !strlen($validation_key_)
		|| !hash_equals($stored_validation_key_, $validation_key_)){
		return new PBError(PB_USER_FINDPASS_VKEY_NOTVALID, __('잘못된 인증키'), __('비밀번호인증키가 잘못되었습니다.'));
	}

	//만료일 필수 — 없거나 읽을 수 없거나 지났으면 거부(키 발급 때와 같은 pb_current_time 기준으로 PHP 에서 비교)
	$expire_date_ = isset($user_['findpass_vkey_exp_date']) ? $user_['findpass_vkey_exp_date'] : null;
	$expire_time_ = (is_string($expire_date_) && strlen($expire_date_)) ? strtotime($expire_date_) : false;

	if($expire_time_ === false || $expire_time_ < strtotime(pb_current_time())){
		return new PBError(PB_USER_FINDPASS_VKEY_EXPIRED, __('만료된 인증키'), __('비밀번호인증키가 만료되었습니다.'));
	}

	return true;
}

function pb_user_remove_findpass_validation_key($user_id_){
	pb_user_update($user_id_, array(
		"findpass_vkey" => null,
		"findpass_vkey_exp_date" => null
	));
}

function pb_user_change_password($user_id_, $user_pass_){
	$user_pass_ = pb_crypt_hash($user_pass_);

	pb_user_update($user_id_, array(
		'user_pass' => $user_pass_,
	));

	pb_user_remove_findpass_validation_key($user_id_);
	pb_hook_do_action('pb_user_password_changed', $user_id_);
}

include(PB_DOCUMENT_PATH . 'includes/user/user-meta.php');
include(PB_DOCUMENT_PATH . 'includes/user/user-builtin.php');
include(PB_DOCUMENT_PATH . 'includes/user/user-authority.php');
__iinclude(PB_DOCUMENT_PATH . 'includes/user/user-adminpage.php');

?>