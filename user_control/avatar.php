<?PHP
require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
//session_regenerate_id(true);
db_connect('user');
html_head(SITE_TITLE);
if(!empty($_SESSION['user_id']))
{
	$message = numbers_only(@$_GET['msg']);
	
	// Incase download.php fails to clear these field, I'll do it again
	$_SESSION['image_name'] = '';
	$_SESSION['image_name'] = null;
	$_SESSION['total_pics'] = '';
	$_SESSION['total_pics'] = null;
	unset($GLOBALS, $_SESSION['image_name'], $_SESSION['total_pics']);
	
	// These are just stand messages. The code never outputs the _GET data
	if ($message == '1')
	{
		$message = "Upload was successful.";
	}
	elseif ($message == '2')
	{
		$message = "The Program was restarted successfully.";
	}
	elseif ($message == '3')
	{
		$message = "The picture is not compatible with this uploader. \n\nPlease Try Again";
	}
	elseif ($message == '4')
	{
		$message = "The file size of the  picture you attempted to upload is too big. The limit is 7MB. Please resize your picture. Thank you.";
	}
	else
	{
		$message = '';
	}
}
else
{
	// Session ID is not set which means the user isn't authenticated
	redirect_to(DEFAULT_REDIRECT);

}

global_unset();
//db_close();


?>

	<div id="flashContent">
		<object classid="clsid:d27cdb6e-ae6d-11cf-96b8-444553540000" width="295" height="280" id="avatar" align="middle">
			<param name="movie" value="avatar.swf" />
			<param name="quality" value="high" />
			<param name="bgcolor" value="#ffffff" />
			<param name="play" value="true" />
			<param name="loop" value="true" />
			<param name="wmode" value="window" />
			<param name="scale" value="showall" />
			<param name="menu" value="true" />
			<param name="devicefont" value="false" />
			<param name="salign" value="" />
			<param name="allowScriptAccess" value="sameDomain" />
			<!--[if !IE]>-->
			<object type="application/x-shockwave-flash" data="avatar.swf" width="295" height="280">
				<param name="movie" value="avatar.swf" />
				<param name="quality" value="high" />
				<param name="bgcolor" value="#ffffff" />
				<param name="play" value="true" />
				<param name="loop" value="true" />
				<param name="wmode" value="window" />
				<param name="scale" value="showall" />
				<param name="menu" value="true" />
				<param name="devicefont" value="false" />
				<param name="salign" value="" />
				<param name="allowScriptAccess" value="sameDomain" />
			<!--<![endif]-->
				<a href="http://www.adobe.com/go/getflash">
					<img src="http://www.adobe.com/images/shared/download_buttons/get_flash_player.gif" alt="Get Adobe Flash player" />
				</a>
			<!--[if !IE]>-->
			</object>
			<!--<![endif]-->
		</object>
	</div>
		
<?PHP 

echo $message; 

html_foot();

?>


