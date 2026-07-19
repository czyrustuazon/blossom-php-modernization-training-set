<?PHP
/*
    What this page does:
        - Allows a person to sign up for a new account
         
    Features:
        ~ Text
         
    Future:
        - Text
*/

require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

session_start();
//session_regenerate_id(true);
db_connect('user');

if(empty($_SESSION['username']))
{
	@$_SESSION['temp_session']++;
	$member_status = !empty($_SESSION['status']) ? $_SESSION['status'] : 'Guest_Only'; // Assigned by the system during accoutn creation, so no need to sanitize
	
	// Stored in a list to check later if any of the fields were left blank
	$post_data_list = array(@$_POST['login_name'],
		@$_POST['user_name'],
		@$_POST['user_pass'],
		@$_POST['repeat_user_pass'],
		@$_POST['email'],
		@$_POST['first_question'],
		@$_POST['first_answer']);
	$i = 0;
	$errors = 0;

	// This only happens if the users submits the form and their passwords match each other
	if (!empty($_POST['submit_form']) && (@$_POST['user_pass'] == @$_POST['repeat_user_pass']))
	{	
		// 1. Check if the user filled on the required fields
		while ($i != count($post_data_list))
		{
			if(empty($post_data_list[$i]))
			{
				$errors++;
			}
			$i++;
		}

		$login_name 		= sha1(PADDED_PASSWORD_FRONT.$_POST['login_name'].PADDED_PASSWORD_BACK);
		$user_name			= max_length($_POST['user_name'], MAX_LENGTH_USER);
		
		// 2. Check the database to see if these names provided by the user exists
		$execute = db_query("SELECT * FROM member_person where login_name ='{$login_name}'");
		$login_exists = mysql_num_rows ($execute);
		
		$execute = db_query("SELECT * FROM member_person where user_name ='{$user_name}'");
		$user_exists = mysql_num_rows ($execute);
		
		// 3. The check if the while loop above found any errors. While doing that, check if the login/user name exists
		if ($errors <= 0 && $login_exists <= 0 && $user_exists <= 0)
		{
			$generated_id 		= random_char_generator(ID_LENGTH);
			$generated_id 		= chk_rand_duplicate ($generated_id, "SELECT id FROM member_person WHERE id='{$generated_id}'");
			$activation_code	= random_char_generator(MAX_LENGTH_ACTIVATION);
			
			date_default_timezone_set  (DEFAULT_TIME_ZONE);
			$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
			$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
			
			$user_pass			= sha1(PADDED_PASSWORD_FRONT.$_POST['user_pass'].PADDED_PASSWORD_BACK);
			$email				= max_length($_POST['email'], MAX_LENGTH_EMAIL);
			$first_question		= max_length($_POST['first_question'], MAX_LENGTH_QA);
			$first_answer		= sha1('<zutto?'.$_POST['first_answer'].'?motto>');
			
			db_query("Insert into member_person (id, login_name, user_name, hash_password, email, ip_address) 	
			Values ('{$generated_id}', '{$login_name}', '{$user_name}', '{$user_pass}', '{$email}', '{$ip_address}')");
			
			db_query("Insert into member_security (user_id, secret_question, secret_answer)
			Values ('{$generated_id}', '{$first_question}', '{$first_answer}')");
			
			if (REQUIRE_ACTIVATION)
			{
				db_query("Insert into member_status (user_id, activation_code, date_created)
				Values ('{$generated_id}', '{$activation_code}', '{$date_created}')");
				
				// insert mail code here	
			}
			else
			{
				db_query("Insert into member_status (user_id, activation_code, status, date_created)
				Values ('{$generated_id}', '{$activation_code}', 'Member' , '{$date_created}')");	
			}
			
			$avatar_id 		= random_char_generator(ID_LENGTH);
			$avatar_id 		= chk_rand_duplicate ($avatar_id, "SELECT avatar FROM member_profile WHERE avatar='{$generated_id}'");
			
			db_query("Insert into member_profile (user_id, avatar)
			Values ('{$generated_id}', '{$avatar_id}.')");	// dot was added so that the validation check over at misc.php line 48 will work

			db_connect('media');
		
			$new_album 	= "Main Album"; // sanitize the name first
			
			create_new_album ($new_album, $generated_id);
		
			// Does the user need a confirmation email first before beginning?
			$_SESSION['temp_session'] = null; // Unset temp_session
			if (REQUIRE_ACTIVATION)
			{
				redirect_to("message.php?code=su000");			
			}
			else
			{
				redirect_to("message.php?code=su001");			
			}

		}
		else
		{
			if ($errors > 0)
			{
				$error_message = 'One or more fields are left blank.<br/>';
			}
			if ($login_exists > 0)
			{
				$error_message = 'That login name has been taken already. <br/>';		
			}
			if ($user_exists > 0)
			{
				$error_message = 'That user name has been taken already. <br/>';
			}
		}
	
	}
	else
	{
		if ($_SESSION['temp_session'] > 1)
		{
			$error_message = 'The Passwords you entered do not match.';
			$_SESSION['temp_session'] = null;
		}
	}
}
else
{
	// Session ID is not set which means the user isn't authenticated
	redirect_to(DEFAULT_REDIRECT);

}

global_unset();
//db_close();

html_head(SITE_TITLE);
echo @$error_message;
?>


<form id="form1" name="form1" method="post" action="">
<table>
<tr>
<td>Login Name</td>
<td>
  <input type="text" name="login_name" id="login_name" value="<?PHP echo @max_length($_POST['login_name'], MAX_LENGTH_USER);?>"/>
</td>
</tr>
<tr>
  <td>User Name</td>
  <td>
    <input type="text" name="user_name" id="user_name" value="<?PHP echo @max_length($_POST['user_name'], MAX_LENGTH_USER);?>"/>
     </td>
</tr>
<tr>
  <td>Password</td>
  <td>
      <input type="password" name="user_pass" id="user_pass" />
     </td>
</tr>
<tr>
  <td>Repeat Password</td>
  <td>
      <input type="password" name="repeat_user_pass" id="repeat_user_pass" />
     </td>
</tr>
<tr>
  <td>Email Address</td>
  <td>
      <input type="text" name="email" id="email" value="<?PHP echo @max_length($_POST['email'], MAX_LENGTH_EMAIL);?>"/>
      </td>
</tr>
<tr>
  <td>&nbsp;</td>
  <td>&nbsp;</td>
</tr>
<tr>
  <td>Secret Question</td>
  <td>
      <input type="text" name="first_question" id="first_question" value="<?PHP echo @max_length($_POST['first_question'], MAX_LENGTH_QA);?>"/>
     </td>
</tr>
<tr>
  <td>Secret Answer</td>
  <td>
      <input type="text" name="first_answer" id="first_answer" value="<?PHP echo @max_length($_POST['first_anwser'], MAX_LENGTH_QA)?>"/>
     </td>
</tr>
<tr>
  <td>&nbsp;</td>
  <td>
    <input type="submit" name="submit_form" id="sign_up" value="Sign Up" />
 </td>
</tr>
<tr>
  <td>&nbsp;</td>
  <td>&nbsp;</td>
</tr>
<tr>
  <td>&nbsp;</td>
  <td>&nbsp;</td>
</tr>
<tr>
<td>&nbsp;</td>
<td>&nbsp;</td>
</tr>
</table>
</form>

<?PHP

html_foot();
?>