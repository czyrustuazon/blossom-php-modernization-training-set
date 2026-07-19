<?PHP
/*
	What this page does:
		- Allows the user to create Categories to organize their blog posting
	
	Features:
		~ Smart Textfields
			- If the user enters a wrong password, the info he entered in the textbox will still remain there
		
	Future:
		- Create a strikes system preventing the user from posting after entering an incorrect pasword after X num of times
		- Implement the antispam timer here.
*/
// OFFICIALLY SANITIZED ON SEPT. 12, 2009
	// PASSWORD NOT SANITIZED
	// IP ADDERSS NOT SANITIZED
	// DATE NOT SANITIZED
	// USER ID NOT SANITIZED

require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
session_regenerate_id(true);
db_connect('blog');

if(!empty($_SESSION['user_id']))
{
	$user_id			= $_SESSION['user_id']; // This is need to validate the user during MYSQL entries
	$user_name			= $_SESSION['username']; // Only used in the naming of the XML (rss feed) file 
	
	if(isset($_POST['post_submit']))
	{	
		// This is sanitized because user can manipulate this using TamperData for Firefox
		$category_id		= numbers_and_letters_only($_POST['post_category']);	

		if (empty($category_id))
		{
			redirect_to("../message.php?code=002");
		}			
			
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id. 
		// This had to be done because the UPDATE statement (Line 183) only checks the userId and PostId
		// Not including this will allow the user to select a category that doesn't belong to them
		$execute = db_query("Select id from blog_category where user_id='{$user_id}' and id='{$category_id}'");

		$anything_returned = mysql_num_rows($execute); // If not zero, then it proves it belongs to user

		$password			= sha1(PADDED_PASSWORD_FRONT.$_POST['password'].PADDED_PASSWORD_BACK);
		date_default_timezone_set  (DEFAULT_TIME_ZONE);
		$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
		$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
		
		// This part validates the password the user entered
		// Posting will fail if they don't match with whats in the database		
		$execution = db_query("SELECT hash_password FROM member_person WHERE hash_password='{$password}' AND id='{$user_id}'");
		$compare_password_to = mysql_fetch_assoc($execution);
		
		// Do this if the user enters their password correctly		
		if($compare_password_to['hash_password'] == $password && $anything_returned != 0)
		{	
			$generated_id 		= random_char_generator(ID_LENGTH);
			$generated_id 		= chk_rand_duplicate ($generated_id, "SELECT id FROM blog_post WHERE id='{$generated_id}'");

			$id					= numbers_and_letters_only($generated_id);
			$title				= max_length($_POST['post_title'], MAX_LENGTH_TITLE);
			$content			= content_validation($_POST['post_content'], MAX_LENGTH_CONTENT);
			$comments_enabled	= (int)max_length($_POST['comments_enabled'], MAX_LENGTH_SELECTION);
			$visible			= (int)max_length($_POST['visible'], MAX_LENGTH_SELECTION);
			
			// This validates the two buttons field on the form
			switch ($comments_enabled)
			{
				case '0':
					$comments_enabled = '0';
					break;
			
				case '1':
					$comments_enabled = '1';
					break;		
					
				default:
					$comments_enabled = '1';
					break;	
			}
		
			switch ($visible)
			{
				case '0':
					$visible = '0';
					break;
			
				case '1':
					$visible = '1';
					break;		
					
				default:
					$visible = '1';
					break;	
			}
			
			// Count the num of row and adds 1 for new display value
			$execution = db_query("SELECT * FROM blog_post WHERE user_id='{$user_id}' AND category_id='{$category_id}'");
			$display_order =  mysql_num_rows($execution)+1; 
			
			// Finally, do an insert operation for the new post	
			db_query("Insert into blog_post 
			(id, 
			post_title, 
			post_content, 
			date_created, 
			date_edited, 
			category_id, 
			user_id, 
			ip_address, 
			visible,
			comments_enabled) 
			
			Values (
			'{$id}',
			'{$title}', 
			'{$content}', 
			'{$date_created}',
			'{$date_created}',									 
			'{$category_id}',
			'{$user_id}',
			'{$ip_address}',
			'{$visible}',
			'{$comments_enabled}')");
												
			global_unset();
			
			// Update the rss file on the server
			$file_name = sha1(md5('23vnf__fsdfd455'.$user_name.$user_id.'23dfdZSvbvh__vnff')).'.xml';
			rss_feed($user_id, $file_name);
			
			redirect_to("../message.php?code=p001");
		}
		else
		{
			// Don't get rid of this, this makes it so that the textfield don't become emtpy after entering a wrong password
			$error_message = 'Posting did not succeed. Password entered was incorrect'; 
		}
	}
	else
	{

	}

}
else
{
	redirect_to(DEFAULT_REDIRECT);
}

html_head(SITE_TITLE);
echo @$error_message . '<br/>'

;?>
Create Post
<form name="form1" method="post" action="">
<table width="879">
    <tr>
      <td width="131">category: </td>
      <td width="736">
      <select name="post_category" id="select">
      <?PHP
		$execution = db_query("SELECT category_name, visible, id from blog_category WHERE user_id='{$user_id}'");
		$output = mysql_num_rows($execution);
		
		if ($output <= 0)
		{
			redirect_to("../message.php?code=002");
		}
	  
		$execution = db_query("SELECT category_name, visible, id from blog_category WHERE user_id='{$user_id}'");
		$i=0;
		while ($output =  mysql_fetch_array($execution))
		{
			$i++;
			/*
				If the category is set to visible, then no indication will appear
				otherwise, the title followed by a -- [Hidden] -- specifier will appear
			*/
			switch ($output['visible'])
			{
				case 1:
					echo "<option value='{$output['id']}'>{$output['category_name']}</option>";				
					break;
				case 0:
					echo "<option value='{$output['id']}'>{$output['category_name']} --- [HIDDEN] ---</option>";				
					break;
			}

		}
		
      ?>
      </select> 
      <a href="pt_category.php">(Create New category)		</a></td>
    </tr>
    <tr>
      <td>Title</td>
        <td><input name="post_title" type="text" id="textfield" size="90" value="<?PHP echo @$_POST['post_title']?>"></td>
    </tr>
    <tr>
      <td>Content</td>
        <td><textarea name="post_content" id="post_content" cols="90" rows="10"><?PHP echo @$_POST['post_content']?></textarea></td>
    </tr>
    <tr><td>Comments Enabled?</td>
        <td><input type="radio" name="comments_enabled" id="radio" value="1" CHECKED/>Yes
      <input type="radio" name="comments_enabled" id="radio2" value="0">No</td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
    </tr>
    <tr>
      <td>Visible ?</td>
        <td><input type="radio" name="visible" id="radio7" value="1" CHECKED/>Yes
          <input type="radio" name="visible" id="radio8" value="0">No</td>
    </tr>
    <tr>
      <td>Enter Password:</td>
      <td><input name="password" type="password" id="textfield3" size="30"></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
    </tr>    
    <tr>
      <td colspan="2"><input type="submit" name="post_submit" id="button" value="Submit"></td>
    </tr>
</table>
</form>
</body>
</html>
