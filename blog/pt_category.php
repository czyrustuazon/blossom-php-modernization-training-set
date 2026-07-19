<?PHP 
/*
	What this page does:
		-	This script is used to allow the user to create new categories
			for them to file the posts into
		-	The user may create, update or delete categories that they created only		
		
	Features:
		~ 
		
	Future:
		- create reset functoin for display order
*/



// OFFICIALLY SANITIZED ON SEPT. 12, 2009
	// PASSWORD NOT SANITIZED
	// IP ADDERSS NOT SANITIZED
	// DATE NOT SANITIZED
	// USER ID NOT SANITIZED
	// DISPLAY ORDER (NEW) NOT SANITIZED
	// ID NOT SANITZIED
	
// User can still change display values when editing but since category_id isn't being updated, it's of no concern
	
require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
session_regenerate_id(true);
db_connect('blog');

if(!empty($_SESSION['user_id']))
{
	$user_id 			= $_SESSION['user_id'];

	if (!empty($_POST['delete_category']))
	{
		$selected_category_id 		= numbers_and_letters_only($_POST['original_category_id']);
		
		// delete the category associated with the User only
		db_query("delete  
		from blog_comment 
		where user_id='{$user_id}' AND category_id='{$selected_category_id}'");
		
		db_query("delete  
		from blog_post 
		where user_id='{$user_id}' 
		AND category_id='{$selected_category_id}'");	
		
		db_query("delete from blog_category where user_id='{$user_id}' AND id='{$selected_category_id}' limit 1");
		
		unset ($selected_category_id);
		redirect_to("../message.php?code=0022");
	}
	if (!empty($_POST['create_new_category_name']))
	{
		
		$generated_id = random_char_generator(ID_LENGTH);

		$generated_id = chk_rand_duplicate (random_char_generator(ID_LENGTH), 
				"SELECT id FROM blog_post WHERE id='{$generated_id}'");
			
		date_default_timezone_set  (DEFAULT_TIME_ZONE);
		$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
		
		// Find the highest display value currently associated with the user....
		$execution 			= db_query("SELECT display_order
											FROM blog_category 
											WHERE user_id='{$user_id}' ORDER BY display_order DESC LIMIT 1");
											
		$results 			= mysql_fetch_assoc($execution);
		$display_order 		= (int) numbers_only($results['display_order'] + 1);// ... Then add 1 to it to indicate a new entry

		$generated_id 		= numbers_and_letters_only($generated_id);
		$category			= max_length($_POST['category_name'], MAX_LENGTH_CATEGORY);
		$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
		$visible_value		= (int)numbers_only($_POST['visible']);
		
		
		db_query("Insert into blog_category 
				(id, category_name, user_id, ip_address, display_order, date_created, date_modified, visible)
				Values ('{$generated_id}','{$category}', '{$user_id}', '{$ip_address}', {$display_order}, '{$date_created}', '{$date_created}', {$visible_value})");
				
		unset ($generated_id, $date_created, $execution, $results, $display_order, $category, $ip_address, $visible_value);
		redirect_to("../message.php?code=0021");
		
	}
	if (!empty($_POST['edit_category']))
	{
		// Programmer note:
		// Incase the user stupidly changes the display order...
		// give them the option to reset everything, thus restoring their stupid mistake
		
		date_default_timezone_set  (DEFAULT_TIME_ZONE);
		$date_created				= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
				
		$ip_address					= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
		$new_visible_value			= numbers_only($_POST['new_visible_value']);
		$original_category_id		= numbers_and_letters_only($_POST['original_category_id']);
		$category_donor				= numbers_only($_POST['new_position']);
	
		// [oasd] - validate order first before contin
		$execution = db_query("SELECT display_order FROM blog_category WHERE user_id='{$user_id}' and display_order='{$category_donor}'");
		$donor_exists = mysql_num_rows($execution);
		
		$execution = db_query("SELECT id FROM blog_category WHERE user_id='{$user_id}' and id='{$original_category_id}'");
		$original_exists = mysql_num_rows($execution);
			
		if($donor_exists != 0 && $original_exists != 0)
		{
			// Step 1: 		Get the display position and name of the original first, incase the user doesn't want to alter it
			$execution 			= db_query("Select display_order, category_name 
													from blog_category
													where id='{$original_category_id}' and user_id='{$user_id}'");
								
			$original_value		= mysql_fetch_assoc ($execution);
		
			// Step 1.1: 	This checks whether or not the user want to rename the category
			// 				The value has to contain something and not be empty at the same time
			if (!empty($_POST['new_category_name']) && $_POST['new_category_name'] != NULL)
			{
				$category_name	= max_length($_POST['new_category_name'], MAX_LENGTH_CATEGORY);		// Get whatevers inside the post variable since something is in there
			}
			else
			{
				$category_name	= $original_value['category_name']; 	/* Nothing was inputted, so just take the original name 
																		 the MYSQL query produced */
			}
			
			// Step 2: 		find the existing display position of the one that's about to be replaced (DONOR)
			$execution 			= db_query("Select category_name 
													from blog_category
													where display_order='{$category_donor}' and user_id='{$user_id}'");
					
			$to_be_switched 	= mysql_fetch_assoc ($execution);
								
			// Step 3:		Apply the changes to the original display value and
			db_query("Update blog_category set
								category_name		= '{$category_name}',

								ip_address			= '{$ip_address}',
								display_order		= {$category_donor},
								date_modified		= '{$date_created}',
								visible				= {$new_visible_value}
																										
								Where id 			= '{$original_category_id}' and 
								user_id				= '{$user_id}'");

			// swtich the values of the DONOR with the original 
			db_query("Update blog_category set
								display_order		= {$original_value['display_order']},
								date_modified		= '{$date_created}'
																										
								Where category_name ='{$to_be_switched['category_name']}' and 
								user_id				= '{$user_id}'");
			
			unset ($date_created, $ip_address, $new_visible_value, $original_category_id, $category_donor, $execution, 
			$donor_exists, $execution, $original_exists, $original_value, $category_name, $to_be_switched);
		}
		else
		{
			echo "An error has occured </br>";
		}
	}
}
else // the user hasn't log in yet
{
	db_close();
	redirect_to(DEFAULT_REDIRECT);
}
html_head(SITE_TITLE, 

	'function deletePrompt()
	{
		var retVal = confirm("This will permenantly delete your category. Are you sure you want to continue?");
		if( retVal == true )
		{  
			return true;
		}
		else
		{
			return false;
		}
	}'

); 
?>


<form name="form1" method="post" action="">
  <table>
      <tr>
        <td width="98">New Category:</td>
        <td width="144"><input type="text" name="category_name" id="textfield" /></td>
    </tr>
      <tr>
        <td>Visible</td>
        <td>
          	<input type="radio" name="visible" id="radio" value="1" checked="checked"/>Yes
			<input type="radio" name="visible" id="radio2" value="0" />No
        </td>
    </tr>
      <tr>
        <td colspan="2">
        	<input type="submit" name="create_new_category_name" id="button" value="Submit" />
        </td>
    </tr>
    </table>
</form>



<form name="form2" method="post" action="">
  <table>
  	<tr>
  	  <td width="82">Category</td>
  	  <td width="141">
      <select name="original_category_id" id="select">
        <?PHP
		// Get all the existing Category Titles and assign them their corresponding id number
			$stored_values		= db_query("SELECT category_name, id 
													FROM blog_category 
													WHERE user_id='{$user_id}' 
													order by display_order ASC");
													
			$display_order		= mysql_num_rows($stored_values)+1; // because the count starts at zero
	
			while ($output 		= mysql_fetch_array($stored_values))
			{
				echo "<option value={$output['id']}>".$output['category_name'] ."</option>";
			}
		  
 	  ?>
      </select>
     </td>
    </tr>
  	<tr>
  	  <td>
      	Into
      </td>
  	  <td>
      	<input type="text" name="new_category_name" id="textfield2" />
      </td>
    </tr>    
  	<tr>
  	  <td>New Position</td>
  	  <td>
		<select name="new_position" id="select2">
		  <?PHP
		  // Get all the existing Category Titles and assign them their corresponding display number
				$stored_values	 	= db_query("SELECT category_name, display_order 
														FROM blog_category 
														WHERE user_id='{$user_id}' 
														order by display_order ASC");
				$i = 0;										
				while ($output		= mysql_fetch_array($stored_values))
				{
					$i++;
					echo "<option value={$output['display_order']}>". $i." - ".$output['category_name'] ."</option>";
				}
				db_close();
				
				global_unset();
			?>
        </select>
	  </td>
    </tr>    
	<tr>
  	  <td>Visible</td>
  	  <td>
		<input type="radio" name="new_visible_value" id="radio3" value="1" checked="checked"/>Yes
		<input type="radio" name="new_visible_value" id="radio4" value="0" />No
      </td>
    </tr>  
  	<tr>
  	  <td colspan="2">
		<input type="submit" name="edit_category" id="button2" value="Submit" />
        <input type="submit" name="delete_category" id="button3" value="Delete" onclick='return deletePrompt();'/>
      </td>
    </tr>    
  </table>
</form> 

</body>
</html>