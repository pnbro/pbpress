<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

abstract class PBMailSender{
	abstract function send($to_, $subject_, $body_, $attachments_ = array(), $options_ = array());
}

$default_mail_sender_type_ = null;

if(version_compare(PHP_VERSION, '5.5.0') >= 0){
	require(PB_DOCUMENT_PATH."includes/common/mailsender-newer.php");
	$default_mail_sender_type_ = "newer";
}else{
	require(PB_DOCUMENT_PATH."includes/common/mailsender-older.php");
	$default_mail_sender_type_ = "older";
}

function pb_mail_sender_types(){
	return pb_hook_apply_filters("pb_mail_sender_types", array());
}

global $pb_mail_sender;
$mail_sender_types_ = pb_mail_sender_types();
$pb_mail_sender = new $mail_sender_types_[pb_hook_apply_filters('pb_mail_default_sender', $default_mail_sender_type_)]();

function pb_mail_send($to_, $subject_, $body_, $attachments_ = array(), $options_ = array()){
	global $pb_mail_sender;
	return $pb_mail_sender->send($to_, $subject_, $body_, $attachments_, $options_);
}
function pb_mail_template_send($to_, $subject_, $data_ = array(), $attachments_ = array(), $options_ = array()){
	$mail_template_upload_path_data_ = pb_clob_option_value('mail_template_upload', "");
	//PHP 8부터 문자열에 배열 오프셋 접근 시 TypeError가 발생하므로, 저장형태(빈값/JSON/배열)와 무관한 공통 파서 사용
	$mail_template_upload_path_ = pb_parse_uploaded_file_path($mail_template_upload_path_data_);

	if(strlen($mail_template_upload_path_ ?? "")){
		global $_pb_last_mail_template_path, $_pb_last_mail_template_file_content;

		if($_pb_last_mail_template_path === $mail_template_upload_path_){
			$mail_template_ = $_pb_last_mail_template_file_content;
		}else{
			$mail_template_read_result_ = pb_filebase_read($mail_template_upload_path_);
			if(!pb_is_error($mail_template_read_result_)){

				$_pb_last_mail_template_path = $mail_template_upload_path_;
				$_pb_last_mail_template_file_content = $mail_template_read_result_;
				
				$mail_template_ = $_pb_last_mail_template_file_content;
				
			}else{
				$mail_template_ = pb_clob_option_value('mail_template', "{content}");
			}
		}
	}else{
		$mail_template_ = pb_clob_option_value('mail_template', "{content}");
	}	

	$mail_body_ = $mail_template_;
	foreach($data_ as $key_ => $value_){
		$mail_body_ = str_replace("{".$key_."}",$value_,$mail_body_);
	}

	$result_ = pb_mail_send($to_, $subject_, $mail_body_, $attachments_, $options_);
	return pb_hook_apply_filters('pb_mail_sended', $result_, $to_, $subject_, $mail_body_, $attachments_, $options_);
}


function _pb_mail_hook_register_manage_site_menu_list($results_){
	$results_['mail'] = array(
		'name' => __('메일설정'),
		'renderer' => '_pb_mail_hook_render_manage_site',
	);
	return $results_;
}
pb_hook_add_filter('pb-admin-manage-site-menu-list', "_pb_mail_hook_register_manage_site_menu_list");

function _pb_mail_hook_render_manage_site($menu_data_){

	global $pb_config;

	$mail_template_upload_path_ = pb_clob_option_value("mail_template_upload");
	$mail_template_upload_path_ = isset($mail_template_upload_path_) ? json_encode($mail_template_upload_path_) : null;

	?>

	<div class="manage-site-form-panel panel panel-default">
		<div class="panel-heading">
			<h3 class="panel-title"><?=__('메일설정')?></h3>
		</div>
		<div class="panel-body">
				
				<div class="row">
					<div class="col-xs-12 col-sm-6">
						<div class="form-group">
							<label for="pb-manage-site-form-mail_sender"><?=__('발송메일주소')?></label>
							<input type="email" name="mail_sender" placeholder="메일주소 입력" id="pb-manage-site-form-mail_sender" class="form-control" value="<?=pb_option_value("mail_sender")?>">
							<div class="help-block with-errors"></div>
							<div class="clearfix"></div>
						</div>
					</div>
					<div class="col-xs-12 col-sm-6">
						<div class="form-group">
							<label for="pb-manage-site-form-mail_receipt"><?=__('수신메일주소')?></label>
							<input type="email" name="mail_receipt" placeholder="메일주소 입력" id="pb-manage-site-form-mail_receipt" class="form-control" value="<?=pb_option_value("mail_receipt")?>">
							<div class="help-block with-errors"></div>
							<div class="clearfix"></div>
						</div>
					</div>
				</div>
						

						

				<div class="form-group">
					

					<div class="row">
						<div class="col-xs-7">
							<label for="pb-manage-site-form-mail_smtp_host"><?=__('SMTP 호스트')?></label>
							<input type="text" name="mail_smtp_host" placeholder="호스트 입력" id="pb-manage-site-form-mail_smtp_host" class="form-control" value="<?=htmlspecialchars(pb_option_value("mail_smtp_host") ?? "", ENT_QUOTES)?>">
						</div>
						<div class="col-xs-5">
							<label for="pb-manage-site-form-mail_smtp_port"><?=__('SMTP 포트')?></label>
							<input type="text" name="mail_smtp_port" placeholder="포트번호 입력" id="pb-manage-site-form-mail_smtp_port" class="form-control" value="<?=htmlspecialchars(pb_option_value("mail_smtp_port") ?? "", ENT_QUOTES)?>">
						</div>
					</div>
					
					<div class="help-block with-errors"></div>
					<div class="clearfix"></div>
				</div>

				<div class="form-group">
					<label for="pb-manage-site-form-mail_smtp_secure"><?=__('SMTP 보안')?></label>
					<select class="form-control" name="mail_smtp_secure">
						<option value=""><?=__('사용하지 않음')?></option>
						<option value="ssl" <?=pb_selected(pb_option_value("mail_smtp_secure"), "ssl")?>>SSL</option>
						<option value="tls" <?=pb_selected(pb_option_value("mail_smtp_secure"), "tls")?>>TLS</option>
					</select>
					<div class="help-block with-errors"></div>
					<div class="clearfix"></div>
				</div>

				<div class="form-group">
					<label for="pb-manage-site-form-mail_smtp_auth"><?=__('SMTP 인증사용')?></label>
					
					<div>
						<label class="radio-inline"><input type="radio" name="mail_smtp_auth" value="Y" <?= pb_checked(pb_option_value("mail_smtp_auth"), "Y") ?>> <?=__('사용')?></label>
						<label class="radio-inline"><input type="radio" name="mail_smtp_auth" value="N" <?= pb_checked(pb_option_value("mail_smtp_auth"), "N") ?>> <?=__('미사용')?></label>
					</div>
						
										
					<div class="help-block with-errors"></div>
					<div class="clearfix"></div>
				</div>



				<div data-mail-smtp-auth-subdata>
					<div class="row">
						<div class="col-xs-12 col-sm-6">
							<div class="form-group">
								<label for="pb-manage-site-form-mail_smtp_user_id"><?=__('SMTP 사용자ID')?></label>
								<input type="text" name="mail_smtp_user_id" placeholder="사용자ID 입력" id="pb-manage-site-form-mail_smtp_user_id" class="form-control" value="<?=htmlspecialchars(pb_option_value("mail_smtp_user_id") ?? "", ENT_QUOTES)?>">
								<div class="help-block with-errors"></div>
								<div class="clearfix"></div>
							</div>
						</div>
						<div class="col-xs-12 col-sm-6">
							<div class="form-group">
								<label for="pb-manage-site-form-mail_smtp_user_pass"><?=__('SMTP 사용자 비밀번호')?></label>
								<?php //저장된 비밀번호는 화면에 내려보내지 않음 — 빈칸으로 저장하면 기존 값 유지, 삭제는 아래 체크 ?>
								<?php $mail_smtp_pass_saved_ = strlen((string)pb_clob_option_value("mail_smtp_user_pass")) > 0; ?>
								<input type="password" name="mail_smtp_user_pass" autocomplete="new-password" placeholder="<?=htmlspecialchars($mail_smtp_pass_saved_ ? __('저장됨 — 바꿀 때만 입력') : __('비밀번호 입력'), ENT_QUOTES)?>" id="pb-manage-site-form-mail_smtp_user_pass" class="form-control" value="" data-crypt-field="Y">
								<?php if($mail_smtp_pass_saved_){ ?>
								<div class="checkbox"><label><input type="checkbox" name="mail_smtp_user_pass_clear" value="Y"> <?=__('저장된 비밀번호 삭제')?></label></div>
								<?php } ?>
								<div class="help-block with-errors"></div>
								<div class="clearfix"></div>
							</div>
						</div>
					</div>
							

							
				</div>

				<div class="form-group">
					<label><?=__('메일서식')?></label>
					<textarea id="pb-manage-site-form-mail_template" name="mail_template"><?=stripslashes(pb_clob_option_value('mail_template', "{content}"))?></textarea>
					<div class="help-block with-errors"></div>
					<div class="clearfix"></div>
				</div>
				<div class="form-group">
					<label><?=__('메일서식업로드')?><br/><small class="help-block"><?=__('*메일서식을 업로드 시, 위 메일서식을 대체합니다.')?></small></label>

					<input type="text" name="mail_template_upload" value="<?=htmlentities($mail_template_upload_path_ ?? "")?>" class="hidden" id="pb-manage-site-form-mail_template_uploader" data-limit="1">
					
					<div class="help-block with-errors"></div>
					<div class="clearfix"></div>

					<script type="text/javascript">
					jQuery(document).ready(function(){$("#pb-manage-site-form-mail_template_uploader").pb_file_input({
						'accept' : ".html",
					});});
					</script>

				</div>
				<?php pb_editor_load_hugerte_library(); ?>

				<script type="text/javascript">
					jQuery(document).ready(function(){
						$("[name='mail_smtp_auth']").click(function(){
							var bool_ = $("[name='mail_smtp_auth']:checked").val() === "Y";
							$("[data-mail-smtp-auth-subdata]").toggle(bool_);
						});

						var bool_ = $("[name='mail_smtp_auth']:checked").val() === "Y";
						$("[data-mail-smtp-auth-subdata]").toggle(bool_);

						$("#pb-manage-site-form-mail_template").pb_wysiwyg_editor_hugerte({
							lang : "<?=pb_editor_hugerte_language(pb_current_locale())?>",
							base_url : "<?=PB_LIBRARY_URL?>editors/hugerte",
							content_css : "<?=pb_editor_hugerte_content_css_url()?>",
						});

						pb_add_filter('pb-manage-site-update-settings', function($setting_data_){
							return $setting_data_;
						});
					});
				</script>

		</div>
	</div>

	<?php 
}

function _pb_mail_hook_update_site_settings($settings_data_){
	pb_option_update("mail_sender", $settings_data_['mail_sender']);
	pb_option_update("mail_receipt", $settings_data_['mail_receipt']);
	pb_option_update("mail_smtp_host", $settings_data_['mail_smtp_host']);
	pb_option_update("mail_smtp_port", $settings_data_['mail_smtp_port']);
	pb_option_update("mail_smtp_auth", isset($settings_data_['mail_smtp_auth']) ? $settings_data_['mail_smtp_auth'] : "N");

	pb_option_update("mail_smtp_user_id", isset($settings_data_['mail_smtp_user_id']) ? $settings_data_['mail_smtp_user_id'] : null);
	//SMTP 비밀번호: 입력했을 때만 변경, 빈칸(또는 복호화 실패)이면 기존 값 유지, '삭제' 체크 시에만 비움
	$mail_smtp_user_pass_ = isset($settings_data_['mail_smtp_user_pass']) ? $settings_data_['mail_smtp_user_pass'] : null;
	if(isset($settings_data_['mail_smtp_user_pass_clear']) && $settings_data_['mail_smtp_user_pass_clear'] === "Y"){
		pb_clob_option_update("mail_smtp_user_pass", null, true);
	}else if(is_string($mail_smtp_user_pass_) && strlen($mail_smtp_user_pass_)){
		pb_clob_option_update("mail_smtp_user_pass", $mail_smtp_user_pass_, true);
	}
	pb_option_update("mail_smtp_secure", $settings_data_['mail_smtp_secure']);

	pb_clob_option_update("mail_template", $settings_data_['mail_template']);

	$settings_data_['mail_template_upload'] = isset($settings_data_['mail_template_upload']) ? $settings_data_['mail_template_upload'] : null;
	pb_clob_option_update("mail_template_upload", $settings_data_['mail_template_upload']);
	
}
pb_hook_add_action('pb-admin-update-site-settings', "_pb_mail_hook_update_site_settings");

?>
