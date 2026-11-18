<?php

class PBDatabase_connection_mysqli extends PBDatabase_connection{

	private $_connection = null;
	private $_last_error_no = 0;
	private $_last_error_message = null;
	private $_last_error_trace = null;

	private $_host = null;
	private $_port = null;
	private $_db_name = null;
	private $_charset = null;
	private $_username = null;
	private $_userpass = null;

	public function host(){
		return $this->_host;
	}
	public function port(){
		return $this->_port;
	}
	public function db_name(){
		return $this->_db_name;
	}
	public function charset(){
		return $this->_charset;
	}
	public function username(){
		return $this->_username;
	}
	public function userpass(){
		return $this->_userpass;
	}


	function __construct(){
		parent::__construct("mysqli");
	}

	public function connect($options_ = array()){
		if(!function_exists("mysqli_connect")){
			die("MySQLi not supported");
		}

		global $pb_config;

		$this->_host = @strlen($options_['host']) ? $options_['host'] : $pb_config->db_host;
		$this->_port = @strlen($options_['port']) ? $options_['port'] : $pb_config->db_port;
		$this->_db_name = @strlen($options_['db_name']) ? $options_['db_name'] : $pb_config->db_name;
		$this->_charset = @strlen($options_['charset']) ? $options_['charset'] : $pb_config->db_charset;
		$this->_username = @strlen($options_['username']) ? $options_['username'] : $pb_config->db_username;
		$this->_userpass = @strlen($options_['userpass']) ? $options_['userpass'] : $pb_config->db_userpass;

		//PHP 8.1부터 mysqli 기본값이 예외발생이므로, 하위버젼과 동일하게 반환값으로 에러를 판정하도록 고정
		mysqli_report(MYSQLI_REPORT_OFF);

		$this->_connection = @mysqli_connect($this->_host, $this->_username, $this->_userpass, $this->_db_name, $this->_port) Or die("Error On DB Connection : MYSQLI");
		mysqli_set_charset($this->_connection, $this->_charset);
		return isset($this->_connection);
	}

	public  function escape_string($str_){
		return mysqli_real_escape_string($this->_connection, $str_);
	}

	public function query($query_, $values_ = array(), $types_ = array()){
		$this->set_last_query($query_);
		$this->set_last_query_parameters(array('values' => $values_, 'types' => $types_));
		
		//치환한 값 뒤에서부터 다음 자리표시자를 찾는다
		//(처음부터 다시 찾으면 이미 넣은 값 안의 자리표시자 문자열까지 치환되어 따옴표 구조가 깨짐)
		$param_index_ = 0;
		$search_offset_ = 0;
		$param_map_length_ = strlen(PBDB_PARAM_MAP_STR);
		while(($last_pos_ = strpos($query_, PBDB_PARAM_MAP_STR, $search_offset_)) !== false){
			$column_value_ = (is_array($values_) && array_key_exists($param_index_, $values_)) ? $values_[$param_index_] : null;
			$column_type_ = isset($types_[$param_index_]) ? $types_[$param_index_] : PBDB::TYPE_STRING;

			$column_value_ = $this->format_bind_value($column_value_, $column_type_);

			$query_ = substr_replace($query_, $column_value_, $last_pos_, $param_map_length_);
			$search_offset_ = $last_pos_ + strlen($column_value_);
			++$param_index_;
		}

		$result_ =  mysqli_query($this->_connection, $query_);

		$this->_last_error_no = mysqli_errno($this->_connection);
		$this->_last_error_message = mysqli_error($this->_connection);
		$this->_last_error_trace = $this->_last_error_no === 0 ? null : debug_backtrace();

		return $result_;
	}
	public  function inserted_id(){
		return mysqli_insert_id($this->_connection);
	}
	public function last_error(){
		if($this->_last_error_no === 0) return false;
		return new PBError($this->_last_error_no, 'MYSQLi ERROR',$this->_last_error_message);	
	}
	public function last_error_trace(){
		if($this->_last_error_no === 0) return null;
		return $this->_last_error_trace;
	}

	public function num_rows($resource_){
		//PHP 8부터 실패한 쿼리결과(false) 전달 시 TypeError가 발생하므로 결과객체만 처리
		if(!($resource_ instanceof mysqli_result)) return null;
		return @mysqli_num_rows($resource_); 
	}
	public function fetch_array($resource_, $option_ = null){
		//PHP 8부터 실패한 쿼리결과(false) 전달 시 TypeError가 발생하므로 결과객체만 처리
		if(!($resource_ instanceof mysqli_result)) return null;
		switch($option_){
			case PB_MYSQL_NUM :
				$option_ = MYSQLI_NUM;	
				break;
			case PB_MYSQL_BOTH :
				$option_ = MYSQLI_BOTH;
				break;
			case PB_MYSQL_ASSOC : 
			default : 
				$option_ = MYSQLI_ASSOC;
				break;
		}

		return mysqli_fetch_array($resource_, $option_);
	}

	public function autocommit($bool_){
		mysqli_autocommit($this->_connection, $bool_);
	}

	public function commit(){
		mysqli_query($this->_connection, "commit");
	}
	public function rollback(){
		mysqli_query($this->_connection, "rollback");
	}
	public function close_connection(){
		@mysqli_close($this->_connection);
	}
}

function _pb_database_mysqli_add_connection_type($results_){
	$results_["mysqli"] = array(
		'name' => 'MySQLi',
		'connection_class' => "PBDatabase_connection_mysqli",
	);
	return $results_;
}
pb_hook_add_filter('pb_database_connection_types', "_pb_database_mysqli_add_connection_type");

?>