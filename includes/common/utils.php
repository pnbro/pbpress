<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

global $pb_config;

define('PB_RANDOM_STRING_ALL', "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ");
define('PB_RANDOM_STRING_NUMLOWER', "0123456789abcdefghijklmnopqrstuvwxyz");
define('PB_RANDOM_STRING_NUMUPPER', "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ");
define('PB_RANDOM_STRING_NUM', "0123456789");
define('PB_RANDOM_STRING_ALPHABET', "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ");
define('PB_RANDOM_STRING_LOWER', "abcdefghijklmnopqrstuvwxyz");
define('PB_RANDOM_STRING_UPPER', "ABCDEFGHIJKLMNOPQRSTUVWXYZ");

function rinclude($part_){
	$backtrace_ = debug_backtrace(DEBUG_BACKTRACE_PROVIDE_OBJECT, 2);
    $caller_dir_ = @dirname($backtrace_[0]['file']);
    include $caller_dir_.'/'.$part_.'.php';
}

function pb_random_string($length_ = 20, $characters_ = PB_RANDOM_STRING_ALL){
	$characters_length_ = iconv_strlen($characters_, 'UTF-8');
	if($characters_length_ <= 0) return "";
	$random_string_ = "";
	for($i_ = 0; $i_ < $length_; $i_++){
		$random_string_ .= mb_substr($characters_, random_int(0, $characters_length_ - 1), 1, 'UTF-8');
	}
	return $random_string_;
}


function pb_append_url($base_url_, $path_){

	$check_path_ = strpos($path_, "/");
	if($check_path_ !== false && $check_path_ == 0){
		$path_ = substr($path_, 1);
	}

	if((strrpos($base_url_, "/") + 1) >= iconv_strlen($base_url_)){
		$base_url_ .= $path_;
	}else{
		$base_url_ .= "/".$path_;
	}
	
	return $base_url_;
}
//IP 가 목록(정확한 IP 또는 IPv4/IPv6 CIDR)에 포함되는지
function pb_ip_in_list($ip_, $list_){
	if(!is_string($ip_) || filter_var($ip_, FILTER_VALIDATE_IP) === false) return false;
	$ip_bin_ = inet_pton($ip_);

	foreach((array)$list_ as $entry_){
		$entry_ = trim((string)$entry_);
		if(!strlen($entry_)) continue;

		if(strpos($entry_, '/') === false){
			if(filter_var($entry_, FILTER_VALIDATE_IP) !== false && inet_pton($entry_) === $ip_bin_) return true;
			continue;
		}

		$parts_ = explode('/', $entry_, 2);
		if(filter_var($parts_[0], FILTER_VALIDATE_IP) === false || !ctype_digit($parts_[1])) continue;
		$net_bin_ = inet_pton($parts_[0]);
		if(strlen($net_bin_) !== strlen($ip_bin_)) continue;

		$bits_ = (int)$parts_[1];
		if($bits_ > strlen($ip_bin_) * 8) continue;
		$full_bytes_ = (int)floor($bits_ / 8);
		$remain_bits_ = $bits_ % 8;

		if($full_bytes_ > 0 && substr($ip_bin_, 0, $full_bytes_) !== substr($net_bin_, 0, $full_bytes_)) continue;
		if($remain_bits_ > 0){
			$mask_ = (0xFF << (8 - $remain_bits_)) & 0xFF;
			if((ord($ip_bin_[$full_bytes_]) & $mask_) !== (ord($net_bin_[$full_bytes_]) & $mask_)) continue;
		}
		return true;
	}

	return false;
}

//접속자 IP — 기본은 REMOTE_ADDR. pb-config.php 의 PB_TRUSTED_PROXIES(배열 또는 쉼표 구분, IP·CIDR)에 REMOTE_ADDR 가 있을 때만
//X-Forwarded-For 를 오른쪽부터 읽어 신뢰 프록시가 아닌 첫 IP 를 사용(헤더 위조 방지)
function pb_request_client_ip(){
	$remote_addr_ = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : "";
	$ip_ = strlen($remote_addr_) ? $remote_addr_ : "unknown";

	if(defined('PB_TRUSTED_PROXIES') && strlen($remote_addr_) && isset($_SERVER['HTTP_X_FORWARDED_FOR'])){
		$trusted_ = is_array(PB_TRUSTED_PROXIES) ? PB_TRUSTED_PROXIES : explode(',', (string)PB_TRUSTED_PROXIES);
		if(pb_ip_in_list($remote_addr_, $trusted_)){
			$forwarded_ = array_reverse(array_map('trim', explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])));
			foreach($forwarded_ as $forwarded_ip_){
				if(filter_var($forwarded_ip_, FILTER_VALIDATE_IP) === false) break;
				$ip_ = $forwarded_ip_;
				if(!pb_ip_in_list($forwarded_ip_, $trusted_)) break;
			}
		}
	}

	return function_exists('pb_hook_apply_filters') ? pb_hook_apply_filters('pb_request_client_ip', $ip_) : $ip_;
}

function pb_make_url($base_url_, $params_ = array()){
	$concat_char_ = "?";

	foreach($params_ as $key_ => $value_){
		if(strpos($base_url_, "?") > 0)
			$concat_char_ = "&";
		else $concat_char_ = "?";

		$base_url_ .= $concat_char_.$key_."=".urlencode($value_ ?? "");			
	}

	return $base_url_;
}

function pb_current_time( $type = "mysql", $gmt = 0 ) {
	$gmt_offset_ = date('Z');
	switch ( $type ) {
		case 'mysql':
			return ( $gmt ) ? gmdate( 'Y-m-d H:i:s' ) : gmdate( 'Y-m-d H:i:s', ( time() + ( $gmt_offset_ ) ) );
		case 'timestamp':
			return ( $gmt ) ? time() : time() + ( $gmt_offset_ );
		default:
			return ( $gmt ) ? date( $type ) : date( $type, time() + ( $gmt_offset_ ) );
	}
}

function pb_selected($selected_, $current_ = true, $echo_ = true){
	if($selected_ !== $current_) return;
	if($echo_) echo "selected='selected'";
	return "selected='selected'";
}
function pb_checked($checked_, $current_ = true, $echo_ = true ){
	if($checked_ !== $current_) return;
	if($echo_) echo "checked='checked'";
	return "checked='checked'";
}
function pb_disabled($val_, $current_ = true, $echo_ = true ){
	if($val_ !== $current_) return;
	if($echo_) echo "disabled='disabled'";
	return "disabled='disabled'";
}

function pb_alphabet_sequence($length_, $sequence_){
	$alphabet_length_ = strlen(PB_RANDOM_STRING_LOWER);

	$temp_val_ = $length_;
	$digit_ = 1;

	while(true){
		$check_ = $temp_val_ - pow($alphabet_length_, $digit_) - ($alphabet_length_);
		
		if($check_ < 1.0){
			break;
		}
		
		++$digit_;
	}

	$count_ = 0;
	$result_ = null;
	while($count_ <= $sequence_){
		if($result_ === null) $result_ = "a";
		else ++$result_;
		++$count_;
	}

	return str_pad($result_, $digit_, "a", STR_PAD_LEFT);
}

function pb_slugify($slug_, $default_regexp_ = "/[ #\&\+%@=\/\\\:;,\.'\"\^`~|\!\?\*$#<>()\[\]\{\}]/i"){
	$search_ = array('Ș', 'Ț', 'ş', 'ţ', 'Ş', 'Ţ', 'ș', 'ț', 'î', 'â', 'ă', 'Î', 'Â', 'Ă', 'ë', 'Ë');
	$replace_ = array('s', 't', 's', 't', 's', 't', 's', 't', 'i', 'a', 'a', 'i', 'a', 'a', 'e', 'E');
	$slug_ = str_ireplace($search_, $replace_, strtolower(trim($slug_)));

	$slug_ = str_replace(' ', '-', $slug_);
	$slug_ = preg_replace('/\-{2,}/', '-', $slug_);
	$slug_ = preg_replace($default_regexp_, "", $slug_);
	return $slug_;
}

function pb_is_https(){
	$https_ = false;
	if(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on'){
		$https_ = true;
	}elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https' || !empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] == 'on'){
		$https_ = true;
	}
	return $https_;
}

global $_pb_safe_substr_func, $_pb_safe_strlen;

if(function_exists("mb_substr")){
	mb_internal_encoding($pb_config->charset);
	$_pb_safe_substr_func = "mb_substr";
	$_pb_safe_strlen = "mb_strlen";	
}else if(function_exists("iconv_substr")){
	$_pb_safe_substr_func = "iconv_substr";
	$_pb_safe_strlen = "iconv_strlen";
}else{
	$_pb_safe_substr_func = "substr";
	$_pb_safe_strlen = "strlen";
}

function pb_substr(){
	global $_pb_safe_substr_func;
	return call_user_func_array($_pb_safe_substr_func, func_get_args());
}
function pb_strlen(){
	global $_pb_safe_strlen;
	return call_user_func_array($_pb_safe_strlen, func_get_args());
}

define('PB_PARAM_PLAIN', 1);
define('PB_PARAM_INT', 3);
define('PB_PARAM_FLOAT', 5);
define('PB_PARAM_ARRAY', 7);
define('PB_PARAM_JSON', 9);

function _pb_param_from_($map_, $key_, $default_ = null, $type_ = PB_PARAM_PLAIN){
	if(!isset($map_[$key_])) return $default_;

	$param_value_ = $map_[$key_];

	switch($type_){
		case PB_PARAM_INT : 
			//PHP 8부터 배열 전달 시 strlen()이 TypeError를 발생하므로 기본값 처리(하위버젼과 동일 결과)
			if(is_array($param_value_) || !strlen($param_value_)) return $default_;
			return (int)$param_value_;

		break;
		case PB_PARAM_FLOAT : 
			if(is_array($param_value_) || !strlen($param_value_)) return $default_;
			return (float)$param_value_; 

		break;
		case PB_PARAM_ARRAY : 
			if(gettype($param_value_) === "array") return $param_value_;
			if(!strlen($param_value_)) return $default_;
			return explode(",", $param_value_);
		break;
		case PB_PARAM_JSON : 
			if(gettype($param_value_) !== "array"){
				return json_decode($param_value_, true);
			}

			return $param_value_;
		break;
		case PB_PARAM_PLAIN : 
		default : 
			if(gettype($param_value_) === "array" || gettype($param_value_) === "object") return $param_value_;
			
			if(!strlen($param_value_)) return $default_;
			return $param_value_;
		break;
	}
}

function _GET($key_, $default_ = null, $type_ = PB_PARAM_PLAIN){
	return _pb_param_from_($_GET, $key_, $default_, $type_);
}
function _POST($key_, $default_ = null, $type_ = PB_PARAM_PLAIN){
	return _pb_param_from_($_POST, $key_, $default_, $type_);	
}
function _REQUEST($key_, $default_ = null, $type_ = PB_PARAM_PLAIN){
	return _pb_param_from_($_REQUEST, $key_, $default_, $type_);
}
function _INPUT($key_, $default_ = null, $type_ = PB_PARAM_PLAIN){
	global $_PB_INPUT;
	if(isset($_PB_INPUT)){
		return $_PB_INPUT;
	}
	parse_str(file_get_contents("php://input"), $_PB_INPUT);

	return _pb_param_from_($_PB_INPUT, $key_, $default_, $type_);	
}

function pb_remove_protocol_from_url($url_){
	$parsed_url_ = parse_url($url_);
	$host_     = isset($parsed_url_['host']) ? $parsed_url_['host'] : '';
	$port_     = isset($parsed_url_['port']) ? ':' . $parsed_url_['port'] : '';
	$user_     = isset($parsed_url_['user']) ? $parsed_url_['user'] : '';
	$pass_     = isset($parsed_url_['pass']) ? ':' . $parsed_url_['pass']  : '';
	$pass_     = ($user_ || $pass_) ? "$pass_@" : '';
	$path_     = isset($parsed_url_['path']) ? $parsed_url_['path'] : '';
	$query_    = isset($parsed_url_['query']) ? '?' . $parsed_url_['query'] : '';
	$fragment_ = isset($parsed_url_['fragment']) ? '#' . $parsed_url_['fragment'] : '';
	return "$user_$pass_$host_$port_$path_$query_$fragment_";
}

// pb_parse_json_uploaded_file
function pb_decode_json_uploaded_file($file_data_){
	// 업로드 값은 3가지 형태로 들어온다: JSON 문자열 / 이미 디코딩된 배열·객체 / 단일 문자열(r_name)
	// PHP8 부터는 배열·null 을 strlen() 에 넘기면 죽으므로 타입별로 먼저 걸러낸다.
	if(is_array($file_data_) || is_object($file_data_)) return $file_data_;
	if(!isset($file_data_) || !strlen((string)$file_data_)) return null;

	$parsed_data_ = json_decode($file_data_, true);
	if(json_last_error() === JSON_ERROR_SYNTAX) return $file_data_;

	if(isset($parsed_data_)) return $parsed_data_;
	return null;
}
function pb_encode_json_uploaded_file($file_data_){
	if(!is_string($file_data_) && $file_data_ !== null){
		try {
			$file_data_ = json_encode($file_data_);
		}catch(Exception $ex_){
			return null;
		}

		return $file_data_;
		
	}else{
		return (strlen((string)$file_data_) ? $file_data_ : null);
	}
}

function pb_parse_uploaded_file_path($file_data_, $index_ = 0, $column_ = "r_name"){
	$file_data_ = pb_decode_json_uploaded_file($file_data_);
	if(!isset($file_data_)) return null;

	// 단일 문자열(r_name) 저장 방식 — 그대로 경로로 사용
	if(is_string($file_data_)) return strlen($file_data_) ? $file_data_ : null;

	if(is_object($file_data_)) $file_data_ = (array)$file_data_;
	if(!is_array($file_data_) || !isset($file_data_[$index_])) return null;

	$row_ = $file_data_[$index_];
	if(is_object($row_)) $row_ = (array)$row_;
	if(is_string($row_)) return strlen($row_) ? $row_ : null;

	return (is_array($row_) && isset($row_[$column_])) ? $row_[$column_] : null;
}


	
?>