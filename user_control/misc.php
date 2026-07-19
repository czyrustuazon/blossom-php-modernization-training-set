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

	$user_id = numbers_and_letters_only($_SESSION['user_id']); // Change
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only'; // Assigned by the system during accoutn creation, so no need to sanitize
	$ip_address = max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
	$password = @sha1(PADDED_PASSWORD_FRONT.$_POST['password'].PADDED_PASSWORD_BACK);

	// Are all the fields not empty and is this the first time the user submitted the form
	if (!empty($_POST['submit']) && (anti_spam_timer ($user_id, $member_status, $ip_address)))
	{
		// First : check if the password the users entered matches the one in the database
		$executed = db_query("Select * 
							from member_person  
							where id ='{$user_id}' and hash_password= '{$password}' LIMIT 1");
								
		$final_product = mysql_fetch_assoc($executed);
		
		// Did it match?
		if (mysql_num_rows($executed) == 1) 
		{			
			$about_me = max_length($_POST['about_me'], MAX_LENGTH_ABOUT_ME);
			$signature = max_length($_POST['signature'], MAX_LENGTH_SIGNATURE);
		
			db_query("UPDATE member_profile
			SET signature = '{$signature}', about_me = '{$about_me}'
				WHERE user_id='{$user_id}'");
					
			echo 'Post is a success';

		}
		else
		{
			echo 'The password entered is incorrect.';
		}
	}
	else // display an error from every field found blank
	{
		echo !anti_spam_timer ($user_id, $member_status, $ip_address) ? 'Please wait a few moments before attempting to submit the form again <br/>' : '';
	}
	// Get the user's original avatar pic, about me info, and signature
	$execute = db_query("SELECT avatar, about_me, signature from member_profile where user_id = '{$user_id}'");
	$results = mysql_fetch_assoc($execute);
	
	$avatar = $results['avatar'];
	$about_me = $results['about_me'];	
	$signature = $results['signature'];
	
	echo @$_GET['message'];	// Output any message intented for the user
	
	global_unset();
}
else
{
	// Session ID is not set which means the user isn't authenticated
	redirect_to(DEFAULT_REDIRECT);

}

global_unset();
//db_close();


?>

<form name="form1" method="post" action="" >
  Your Signature: <textarea name="signature" id="textarea" cols="45" rows="5"></textarea><br/>
  About You: <textarea name="about_me" id="textarea" cols="45" rows="5"></textarea><br/>


  
  Enter Your current password before confirming your changes: <input type="password" name="password" id="textfield"><br/>
  <input type="submit" name="submit" id="button" value="Submit">
  <br/>  
</form>

<?PHP
 
html_foot();

?>
