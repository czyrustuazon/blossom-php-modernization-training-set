<?PHP
/*
	What this page does:
		-	Update existing posts made to a user's blog
		
*/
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

	/* 	First things that gets displayed on page:
		The Categories the user previously created. When clicked, they display the posts 
		create by the user, with the option to delete, edit of view the comments 			*/
		
	$execution = db_query("Select 
	category_name, 
	id 
	from blog_category 
	where user_id = '{$user_id}' 
	order by display_order ASC");	
	
	$anything_there = mysql_num_rows($execution);

	

	// If the user has yet to create any categories, redirect to new category page
	if($anything_there <= 0)
	{
		redirect_to('../message.php?code=002');
	}
	else
	{
		html_head(SITE_TITLE); // creates the openning <html> tags on the page
		// something exists, so print out the categories
		while ($name_and_category = mysql_fetch_assoc($execution))
		{
			// Plug-in the values produced by the sql inquiry above
			$category 	= $name_and_category['category_name'];
			$id 		= $name_and_category['id'];
			
			// count how many post are made in the category and show them to the user
			$execute = db_query("SELECT id FROM blog_post where category_id = '{$id}'");
			$num_rows = mysql_num_rows($execute);
			
			// Then display the results to the user in a form of a button
			echo "<a href='pt_updel.php?id={$id}'>{$category}</a> ({$num_rows})<br/>";
		}
	
		retrieve_user_post($user_id);
		execute_edit_post($user_id, $user_name);
		display_editable_post($user_id);
		delete_user_post($user_id, $user_name);
		display_post_comment($user_id);
		edit_post_comment($user_id);
		delete_post_comment($user_id);
		
		execute_edit_comment($user_id);
	
		echo @$_GET['message'];
		unset($execution, $name_and_category, $category, $id);
	}
	global_unset(); // Lists of variables to unset
	html_foot();

}
else
{
	db_close();
	redirect_to(DEFAULT_REDIRECT);
}

function retrieve_user_post($user_id)
{
	if (!empty($_GET["id"]))
	{	
		$selected_category_id = numbers_and_letters_only($_GET["id"]); // Sanitze the value to garantee a number was inputted
		
		// This first checks to see if the cat_id is really associated with the user
		$execute = db_query("Select 
		id 
		from blog_category 
		where user_id='{$user_id}' and id='{$selected_category_id}'");
		
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// This gets the necessary items required to properly display the post originating from the user
			$execution = db_query("Select 
			category_id, 
			post_title, 
			post_content, 
			date_created, 
			id 
			from blog_post 
			where user_id = '{$user_id}' and category_id = '{$selected_category_id}'
			ORDER BY date_created DESC");
		
			// This prints out the post, along with the ability to Edit, Delete or View Comments
			while($results = mysql_fetch_assoc($execution))
			{
				$post_id = $results['id'];	
			
				echo db_output($results['post_title']), "<br/>";
				echo db_output($results['post_content']), "<br/>";
				echo db_output($results['date_created']), "<br/>";
				
				echo "<a href='pt_updel.php?edit={$post_id}'>Edit</a> ";
				echo "<a href='pt_updel.php?delete={$post_id}'>Delete</a> ";
				echo "<a href='pt_updel.php?comments={$post_id}'>View Comments</a> ";
			}
		}
		else
		{
			 $_GET['message'] = 'An Error has occured. category does not exists';
		}
		// This unsets the variables used in this block
		unset($selected_category_id, $execute, $execution, $results, $post_id);	
		db_close();
	}	
}

function execute_edit_post ($user_id, $user_name)
{
	if(!empty($_POST['edit_post_submit'])) // The user decides to edit their post
	{		
		// This is sanitized because user can manipulate this using TamperData for Firefox
		$category_id		= numbers_and_letters_only($_POST['post_category']);		
			
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id. 
		// This had to be done because the UPDATE statement (Line 183) only checks the userId and PostId
		// Not including this will allow the user to select a category that doesn't belong to them
		$execute = db_query("Select id from blog_category where user_id='{$user_id}' and id='{$category_id}'");

		$anything_returned = mysql_num_rows($execute);
	
		// Moved this up here to validate whether or not the user left the feilds blank
		$title				= max_length($_POST['post_title'], MAX_LENGTH_TITLE); 
		$content			= content_validation($_POST['post_content'], MAX_LENGTH_CONTENT);
		
		// This is the part where the progam authenticates the user using the password he entered
		$password			= sha1(PADDED_PASSWORD_FRONT.$_POST['password'].PADDED_PASSWORD_BACK);
		
		db_connect ('user'); // Must reconnect to get username table		
		$execution = db_query("SELECT hash_password FROM member_person WHERE hash_password='{$password}' AND id='{$user_id}'");
		$compare_password_to = mysql_fetch_array($execution);
			
		db_connect ('blog');	// then connect back to subissions db
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0' && $compare_password_to['hash_password'] == $password && !empty($_POST['post_title']) && !empty($_POST['post_content']))
		{			
			// These are values generated by the program
			date_default_timezone_set  (DEFAULT_TIME_ZONE);		
			$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
			$ip_address			= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
						
			// Get everything the user submitted on the edit form
			$comments_enabled	= (int) numbers_only($_POST['comments_enabled']);
			$visible			= (int) numbers_only($_POST['visible']);
			$post_id 			= numbers_and_letters_only($_POST['post_id']);
			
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
			
			db_query("Update blog_post set 
			post_title 		= '{$title}',
			post_content 	= '{$content}', 
			date_edited 	= '{$date_created}', 
			category_id		= '{$category_id}',
			user_id			= '{$user_id}',
			ip_address		= '{$ip_address}',
			comments_enabled = '{$comments_enabled}',								
			visible			=  {$visible}
			where user_id='{$user_id}' AND id='{$post_id}'");
				
			$file_name = sha1(md5('23vnf__fsdfd455'.$user_name.$user_id.'23dfdZSvbvh__vnff')).'.xml';
			rss_feed($user_id, $file_name);
				
			$_GET['message'] = 'Edit was successful';
		}
		else // If the password doesn't match
		{
			$message = 'Edit submission failed. Please Re-Check the Following:<br/>';
			$message .= (($compare_password_to['hash_password'] == $password) ? '' : 'Password incorrect<br/>');
	
			switch (empty($_POST['post_title']))
			{
				case 0:
					break;
				case 1:
					$message .= 'Title not set<br/>';
				default:
					break;
			}
			switch (empty($_POST['post_content']))
			{
				case 0:
					break;
				case 1:
					$message .= 'Content not set<br/>';
				default:
					break;
			}
			
			$_GET['message'] = $message;
		?>	
			<form name="form1" method="post" action="pt_updel.php">
				<table width="879">
				<tr>
				<td width="131">category: </td>
				<td width="736">
				<select name="post_category" id="select">
		<?PHP																
			
			$execution = db_query("SELECT 
			category_name, 
			visible, 
			id 
			FROM blog_category 
			WHERE user_id='{$user_id}'");
						
			// First output all the categories that were created by the user and select the one currently associated with the post
			while ($output =  mysql_fetch_assoc($execution))
			{
				if ($category_id == $output['id'])
				{	
					echo "<option value='{$output['id']}' selected>{$output['category_name']}</option>";
				}
				else
				{
					echo "<option value='{$output['id']}'>{$output['category_name']}</option>";
				}
			}
			?>
			
			</select> 
			<a href="pt_category.php">(Create New category)</a></td>
		</tr>
		<tr>
			<td>Title</td>
			<td>
				<input name="post_title" type="text" id="textfield" size="90" value="<?PHP echo $_POST['post_title']; ?>">
				<input type="hidden" name="post_id" id="hiddenField" value="<?PHP echo $_POST['post_id']; ?>"/>
		</td>
		</tr>
		<tr>
			<td>Content</td>
			<td><textarea name="post_content" id="post_content" cols="90" rows="10"><?PHP echo $_POST['post_content']; ?></textarea>		</td>
		</tr>
	
		<tr>
			<td>Comments Enabled?</td>
			<td>
			<?PHP
			// Select the value which the user choose initiatelly
			if ($_POST['comments_enabled'] == 1)
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" checked/>Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0"/>No';
			}
			else
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" />Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0" checked/>No';
			}
			?>
			</td>
			</tr>
		<tr>
			<td>&nbsp;</td>
			<td>&nbsp;</td>
		</tr>
		<tr>
			<td>Visible ?</td>
			<td>
			<?PHP 
				// Select the value which the user choose initiatelly   
				if ($_POST['visible'] == 1)
				{
					echo '<input type="radio" name="visible" id="radio7" value="1" checked>Yes';
					echo '<input type="radio" name="visible" id="radio8" value="0">No';
				}
				else
				{
					echo '<input type="radio" name="visible" id="radio7" value="1">Yes';
					echo '<input type="radio" name="visible" id="radio8" value="0" checked>No';
				}
               
			?>
			</td>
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
			<td colspan="2"><input type="submit" name="edit_post_submit" id="button" value="Submit"></td>
		</tr>
		</table>
		</form>
		<?PHP
		
		}
	unset($category_id, $password, $date_created, $ip_address, $execution, $compare_password_to, $execute, $results,
	$title,	$content, $comments_enabled, $visible, $post_id, $execution, $display_order);
	db_close();
	}
}
function display_editable_post ($user_id)
{
	if (!empty($_GET["edit"])) // This takes the user to page for editing posts they made
	{
							
		$post_id = numbers_and_letters_only($_GET["edit"]); // filters out all non-number values
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id

		$execute = db_query("Select id from blog_post where user_id='{$user_id}' and id='{$post_id}'");

		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{

			?>
   			<form name="form1" method="post" action="pt_updel.php">
		  	<table width="879">
			<tr>
			<td width="131">category: </td>
			<td width="736">
			<select name="post_category" id="select">
            <?PHP
			// Select all the post the user requested along with other values the user can edit
			$execution = db_query("Select 
			category_id, 
			post_title, 
			post_content, 
			date_created, 
			comments_enabled, 
			visible, 
			id 
			from blog_post
			where user_id = '{$user_id}' and id='{$post_id}'");
											
			$results = mysql_fetch_assoc($execution);
											
			// Then prepare them for editting by plugging them into these values
			$category_id 	= numbers_and_letters_only($results['category_id']);
			$post_title 	= prepare_for_edit($results['post_title']);
			$post_content 	= content_revert($results['post_content']);
			$date_created 	= prepare_for_edit($results['date_created']);
			$comments_enabled = numbers_only($results['comments_enabled']);			
			$visible 		= numbers_only($results['visible']);
			$post_id 		= numbers_and_letters_only($results['id']);
																		
			$execution = db_query("SELECT 
			category_name, 
			visible, 
			id 
			FROM blog_category 
			WHERE user_id='{$user_id}'");
						
			// First output all the categories that were created by the user and select the one currently associated with the post
			while ($output =  mysql_fetch_assoc($execution))
			{
				if ($category_id == $output['id'])
				{	
					echo "<option value='{$output['id']}' selected>{$output['category_name']}</option>";
				}
				else
				{
					echo "<option value='{$output['id']}'>{$output['category_name']}</option>";
				}
			}
			?>
				
			</select> 
			<a href="pt_category.php">(Create New category)</a></td>
			</tr>
			<tr>
			<td>Title</td>
			<td>
			<input name="post_title" type="text" id="textfield" size="90" value="<?PHP	echo $post_title; ?>">
			<input type="hidden" name="post_id" id="hiddenField" value="<?PHP echo $post_id ?>"/>
			</td>
			</tr>
			<tr>
			<td>Content</td>
			<td><textarea name="post_content" id="post_content" cols="90" rows="10"><?PHP echo $post_content; ?></textarea></td>
			</tr>
			<tr>
			<td>Comments Enabled?</td>
			<td>
			<?PHP
			// Select the value which the user choose initiatelly
			if ($comments_enabled == 1)
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" checked/>Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0"/>No';
			}
			else
			{
				echo '<input type="radio" name="comments_enabled" id="radio" value="1" />Yes';
				echo '<input type="radio" name="comments_enabled" id="radio2" value="0" checked/>No';
			}
			?>
			</td>
			</tr>
			<tr>
			<td>&nbsp;</td>
			<td>&nbsp;</td>
			</tr>
			<tr>
			<td>Visible ?</td>
			<td>
			<?PHP 
			// Select the value which the user choose initiatelly   
			if ($visible == 1)
			{
				echo '<input type="radio" name="visible" id="radio7" value="1" checked>Yes';
				echo '<input type="radio" name="visible" id="radio8" value="0">No';
			}
			else
			{
				echo '<input type="radio" name="visible" id="radio7" value="1">Yes';
				echo '<input type="radio" name="visible" id="radio8" value="0" checked>No';
			}
								
			?>
			</td>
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
			<td colspan="2"><input type="submit" name="edit_post_submit" id="button" value="Submit"></td>
			</tr>
		  	</table>
			</form>
		
			<?PHP											 
		}
		else  // if the user tried to change the category_id using something like tamperedit
		{
			$_GET['message'] = 'An Error has occured. The category cannot be found.';
		}
		// Then unset all the values used by this block
		unset($post_id, $execute, $execution, $results, $category_id, $post_title, $post_content, $date_created, $comments_enabled, $visible, $post_id);
		db_close();
		
	} // Closing tag of POST EDIT
}
function delete_user_post ($user_id, $user_name)
{
	if (!empty($_GET["delete"])) // This deletes the post made by the user
	{
		$delete_post =  numbers_and_letters_only($_GET["delete"]);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id
		$execute = db_query("Select id 
		from blog_post 
		where user_id='{$user_id}' and id='{$delete_post}'");
	
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Delete the post made by the user
			db_query("Delete from blog_post 
							where user_id = '{$user_id}' and id='{$delete_post}'");
			
			// and delete any comment made under that post
			db_query("Delete from blog_comment
							where user_id = '{$user_id}' 
							AND post_id_origin='{$delete_post}'");
							
			$file_name = sha1(md5('23vnf__fsdfd455'.$user_name.$user_id.'23dfdZSvbvh__vnff')).'.xml';
			rss_feed($user_id, $file_name);
		}
		else
		{
			$_GET['message'] = 'An error has occured. Post was not Deleted';
		}
		unset($delete_post, $execute);
		db_close();
	}
}
function display_post_comment($user_id)
{
	if (!empty($_GET["comments"])) // This prints out the post and comments associated with the user
	{
		$view_comments =  numbers_and_letters_only($_GET["comments"]);
	
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// category isn't associate with his user_id
		$execute = db_query("Select id from blog_post where user_id='{$user_id}' and id='{$view_comments}'");
		
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Output the Post created by the user first
			$execution = db_query("Select post_title, post_content, date_created, id
					from blog_post 
					where user_id = '{$user_id}' and id='{$view_comments}' LIMIT 1");
						
			while ($results = mysql_fetch_assoc($execution))
			{
				echo db_output($results['post_title']), "<br/>";
				echo db_output($results['post_content']), "<br/>";
				echo db_output($results['date_created']), "<br/>";							
			}
						
			$current_page = numbers_only(@$_GET['com']);
			$table_columns = 'blog_comment.comment_content, 
			blog_comment.date_created, 
			blog_comment.id,
			member_person.user_name, 
			blog_comment.date_edited';
			
			$tables = 'blog_comment, 
			member_person';
			
			$where_condition = "WHERE blog_comment.post_id_origin='".$view_comments ."'
			AND blog_comment.user_id = member_person.id ORDER BY blog_comment.date_created DESC";
			
			// Determine how many pages there are, at the same time print out the comments relating to the image
			// tables being used: comment, user and comment_votes
			$value = pagination_script (COMMENTS_PER_ROW, $current_page, $table_columns, $tables, $where_condition);
						
			echo "<div>";
			$i = 0;
			while ($results = mysql_fetch_assoc($value['execution']))
			{
				$i++;
				$comment_id = db_output($results['id']);
				echo "<A name='{$i}'><br/>Comment: ", db_output($results['comment_content'])."<br/></A>";
				echo "Date: ", db_output($results['date_created'])."<br/>";
				echo "User Name: ", db_output($results['user_name'])."<br/>";
				echo !empty($results['date_edited']) ? "Edited: ".db_output($results['date_edited'])."<br/>" : '';
				
				echo "<a href='pt_updel.php?edit_comment={$comment_id}'>Edit</a> ";
				echo "<a href='pt_updel.php?del_comment={$comment_id}'>Delete</a><br/>";
									
			}
		
			// Use the data obtained by pagination_script to print out pages for the comment produced
			numbered_pages ($value['total_pages'], $value['current_page'], 'com');				
					
			echo "</div>";
		}
		else
		{
			$_GET['message'] = 'An error has occured';
		}
		unset($view_comments, $execute, $execution, $results, $comment_id);
		db_close();		
	}
}

function edit_post_comment ($user_id)
{
	if (!empty($_GET['edit_comment']))
	{
		// This particular get value cannot contain any zeros or else, all parent comments will be deleted
		$comment_to_be_edited = numbers_and_letters_only($_GET['edit_comment']);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from blog_comment where user_id='{$user_id}' and id='{$comment_to_be_edited}'");

		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Select the comment the user chose to edit and plug in those values into the form
			$execution = db_query("Select comment_content from blog_comment 
											where user_id='{$user_id}' and id='{$comment_to_be_edited}'");
											
			$results = mysql_fetch_assoc($execution);
		
		?>
				<form id="form1" name="form1" method="post" action="pt_updel.php">
				  <label>
				  <textarea name="revised_comment" id="textarea" cols="45" rows="5"><?PHP echo $results['comment_content']; ?></textarea>
				  </label>
				  <label> 
				  <input type="hidden" name="comment_id" id="hiddenField2" value="<?PHP echo $comment_to_be_edited; ?>"/>
				  <br />
				  Leave edit by stamp 
				  <input type="checkbox" name="apply_trace_of_edit" id="checkbox" value="1" checked/>
				  <br />
				  <input type="submit" name="alter_comment" id="button" value="Submit" />
				  </label>
				</form>
	
	<?PHP	
		}
		
		else
		{
			$_GET['message'] = 'An error has occured. Comment cannot be found';
		}
		unset($comment_to_be_edited, $execute, $execution, $results);
		db_close();
	}

}

function delete_post_comment ($user_id)
{
	if (!empty($_GET['del_comment']))
	{
		// This particular get value cannot contain any zeros or else, all parent comments will be deleted
		$comment_to_be_deleted = numbers_and_letters_only($_GET['del_comment']);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from blog_comment where user_id='{$user_id}' and id='{$comment_to_be_deleted}'");
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
		
			//Find the mother_comment first, to avoid deleting comments from other unrelated posts
			$execution = db_query("Select is_mother, replying_to_comment 
											from blog_comment where user_id='{$user_id}' and id='{$comment_to_be_deleted}'");
			
			$results = mysql_fetch_assoc ($execution);
			
			// Only delete the comment the user selected
			db_query("Delete from blog_comment 
							where user_id = '{$user_id}' and id='{$comment_to_be_deleted}' LIMIT 1");
			
			/* If the is_mother value is zero and replying_to_comment is zero as well
				then that means, the comment is replying to the actual post itself.
				Making it a ROOT COMMENT
				
				Delete any comments that might've been made under it
				
				Comment root mother determine which post the comment was made in
			*/
			// It's not a mother and it's not replying to any comments
			if ($results['is_mother'] == 0 && $results['replying_to_comment'] == 0)
			{
				db_query("Delete from blog_comment 
								where user_id = '{$user_id}' and comment_root_mother='{$comment_to_be_deleted}' ");								
			}
			
			/* If the [is_mother] value is one and [replying_to_comment] is zero 
				then that means, it's a comment replying to another comment and it's the first one made
				
				Delete only the comments made under this one particular comment
				
				post
					-comment
						- reply to comment 1		X Selected for deletion
							- reply to comment 2	X Gets deleted
							- reply to comment 2	X Gets deleted
						- reply to comment 1
							- reply to comment 6	
							- reply to comment 6	
							- reply to comment 6	
							- reply to comment 6	
						- reply to comment 
					-comment
					-comment
					-comment
					


			*/
			else if($results['is_mother'] == 1 && $results['replying_to_comment'] != 0)
			{
				db_query("Delete from blog_comment 
								where user_id = '{$user_id}' and replying_to_comment={$results['replying_to_comment']} ");		
			}
		}
			
		else
		{
			$_GET['message'] = 'An error has occured. Comment was not deleted.';
		}
		unset($comment_to_be_deleted, $execute, $execution, $results);
		db_close();
	}

}
function execute_edit_comment($user_id)
{

	if (!empty($_POST['alter_comment']))
	{
		$comment_to_be_altered = numbers_and_letters_only($_POST['comment_id']);
		
		// This block makes sure that even if the user user tampers with the category_id, nothing will happen if the 
		// comment has no direct relationship to his user id
		$execute = db_query("Select id from blog_comment where user_id='{$user_id}' and id='{$comment_to_be_altered}'");
		
		$anything_returned = mysql_num_rows($execute);
		
		// If the query above returned something successfully, then it means the category_id belongs to the user	
		if($anything_returned != '0')
		{
			// Sanitize the revised text for the comment field
			$revised_comment = max_length($_POST['revised_comment'], MAX_LENGTH_COMMENT);
			// initiate the update_text value
			$update_text = "";
			// This allows the user to let people know they alter the comment
			$apply_trace_of_edit = numbers_only($_POST['apply_trace_of_edit']);
			
			// Gets the current date
			$current_date = DEFAULT_TIME. TIME_ZONE_PREFIX;
			
			// If the user chooses to let people know they editted their comment, do so
			if ($apply_trace_of_edit == 1)
			{
				$update_text = "<br/>Comment edited on: ". $current_date ;
			}
			else
			{
				$update_text ="";
			}
			
			// Update the comment entry
			db_query("Update blog_comment set 
							comment_content 		= '{$revised_comment}',
							date_edited				= '{$update_text}'
							
							where user_id='{$user_id}' AND id='{$comment_to_be_altered}'");
							
			$_GET['message'] = 'comment was edited successfully';
		}
		else
		{
			$_GET['message'] = 'An Error has occured. The comment does not exists';
		}
		unset($comment_id, $revised_comment, $update_text, $apply_trace_of_edit, $current_date);
		db_close();		
	}
	
}
?>
