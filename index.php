<?PHP
/*
	What this page does:
		- The main page. Consider it a hub where the user always returns it
		
	Features:
		~ 
		
	Future:
		- 
*/

require_once("includes/text_filter.php"); 
require_once("includes/global_functions.php"); 
require_once("includes/db_commands.php"); 
require_once("includes/constants.php"); 

session_start();
//session_regenerate_id(true);
//db_connect();

if(!empty($_SESSION['user_id']))
{
	$user_id = numbers_and_letters_only($_SESSION['user_id']); // Change
	$status = $_SESSION['status']; // Assigned by the system during accoutn creation, so no need to sanitize
	$username = numbers_and_letters_only($_SESSION['username']); // Change
}

else
{
	// Session ID is not set which means the user isn't authenticated
}
html_head(SITE_TITLE, 

	"var phpPageLocation = new Array( 
	'',
	'user.php', 
	'content.php', 
	'gallery.php'); 

	function imgedit()
	{
		var destination 	= document.getElementById('post_category').selectedIndex;
		var values	 		= document.getElementById('input_text').value;
		var get_values_tail;

		if (destination == 1)
		{
			get_values_tail = '?user=' + values;
		}
		else
		{
			get_values_tail = '';
		}
	  
	  
	  document.getElementById('main_form').action = phpPageLocation[destination] + get_values_tail;
	}"

); 


?>



<form name="form1" method="post" id="main_form" action="">
<input type="textfield" name="search" id="input_text" onchange="imgedit();"/>
<select name="option" id="post_category" onchange="imgedit();">
<option value="">-- Select --</option>
<option value="user_search">User</option>
<option value="content_search">Site Content</option>
<option value="image_search">Art</option>
</select>
<input type="submit" name="find_it" value="Submit" />
</form>

</body>
</html>