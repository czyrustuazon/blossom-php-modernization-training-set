<?PHP
/*
	What this page does:
		- Allows the user to change/update their passwords
		
	Features:
		- Anti-Spam Timer (related to global timer)
		- Both password have to match or nothing will happen
		- No blanks fields allowed
*/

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
	$username = numbers_and_letters_only($_SESSION['username']); // Change
	$ip_address = max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
	$password = sha1(PADDED_PASSWORD_FRONT.@$_POST['old_password'].PADDED_PASSWORD_BACK);


	// Are all the fields not empty and is this the first time the user submitted the form and both emails match each other
	if (!empty($_POST['submit']) && !empty($_POST['new_password']) && !empty($_POST['new_password_again']) && ($_POST['new_password_again'] == $_POST['new_password']) && (anti_spam_timer ($user_id, $member_status, $ip_address)))
	{
		// First : check if the password the users entered matches the one in the database
		$executed = db_query("Select id 
							from member_person  
							where user_name ='{$username}' and hash_password= '{$password}' LIMIT 1");
								

		$final_product = mysql_fetch_assoc($executed);
		
		// Did it match?
		if (mysql_num_rows($executed) == 1) 
		{			
			$new_password = sha1(PADDED_PASSWORD_FRONT.@$_POST['new_password'].PADDED_PASSWORD_BACK);
			
			// if it did, then go ahead and submit the user's query
			db_query("UPDATE member_person
				SET hash_password = '{$new_password}'
				WHERE id='{$user_id}'");
					
			redirect_to("../message.php?code=pw001");
		}
		else
		{
			echo 'The password entered is incorrect.';
		}
	}
	else // display an error from every field found blank
	{
		echo empty($_POST['new_password']) && !empty($_POST['submit']) ? 'The New Password field was left blank <br/>' : '';
		echo empty($_POST['new_password_again'])  && !empty($_POST['submit']) ? 'The second password field was left blank <br/>' : '';
		echo @$_POST['new_password'] != @$_POST['new_password_again']  && !empty($_POST['submit']) ? 'Both password do not match each other' : '';
		echo !anti_spam_timer ($user_id, $member_status, $ip_address)  && !empty($_POST['submit']) ? 'Please wait a few moments before attempting to submit the form again <br/>' : '';
	}
	// Get the user's original question
	$execute = db_query("SELECT secret_question from member_security where user_id = '{$user_id}'");
	$results = mysql_fetch_assoc($execute);
	$secret_question = $results['secret_question'];
	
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


<form name="form1" method="post" action="">

  Old Password: <input type="password" name="old_password" id="textfield"><br/>
  New Password: <input type="password" name="new_password" id="textfield"><br/>
  Repeat New Password: <input type="password" name="new_password_again" id="textfield"><br/>  
 
  <input type="submit" name="submit" id="button" value="Submit">
  <br/>  
</form>

<?PHP html_foot(); ?>


